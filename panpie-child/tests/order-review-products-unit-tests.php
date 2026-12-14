<?php
/**
 * Unit tests: an approved order review is copied to the products in the order (WooCommerce product reviews).
 *
 * How to run (from the theme folder, with the site's PHP):
 *
 *     php tests/order-review-products-unit-tests.php          all tests
 *     php tests/order-review-products-unit-tests.php P03      one test (or several: P03 P04)
 *     php tests/order-review-products-unit-tests.php -v       also list every check that passed
 *
 * Safety: command line only, development copy of the site only. It creates its own PENDING test orders (no payment,
 * nothing sent to Square, every email blocked), adds test order reviews to them, and removes the orders, the reviews and
 * every product review it caused when it finishes (also if a test fails).
 *
 * @package panpie-child
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 'This file runs from the command line only.' );
}

define( 'WP_USE_THEMES', false );
define( 'DISABLE_WP_CRON', true ); // A scheduled job must not fire in the middle of a test run.
$_SERVER['HTTP_HOST']      = getenv( 'WQMS_HOST' ) ? getenv( 'WQMS_HOST' ) : 'manoshandco.test';
$_SERVER['REQUEST_URI']    = '/';
$_SERVER['REQUEST_SCHEME'] = 'http';

require getenv( 'WQMS_WP_LOAD' ) ? getenv( 'WQMS_WP_LOAD' ) : dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! class_exists( 'Manoush_OR_Product_Sync' ) ) {
	exit( "The order review to product sync is not loaded on this site.\n" );
}

/* =============================================================================
 * Tiny test harness
 * ========================================================================== */

$T = array( 'tests' => array(), 'current' => null, 'verbose' => in_array( '-v', $argv, true ) );

function test( $id, $name, $fn ) {
	global $T;
	$T['tests'][ $id ] = array( 'name' => $name, 'fn' => $fn );
}

function check( $label, $ok, $actual = null ) {
	global $T;
	$T['current']['checks']++;

	if ( $ok ) {
		if ( $T['verbose'] ) {
			echo "      ok   $label\n";
		}

		return;
	}

	$T['current']['failures'][] = $label . ( null !== $actual ? ' (got: ' . substr( str_replace( "\n", ' ', var_export( $actual, true ) ), 0, 300 ) . ')' : '' );
}

/* =============================================================================
 * Safety, fixtures and clean-up
 * ========================================================================== */

add_filter( 'pre_wp_mail', '__return_true' );
remove_action( 'manoush_or_review_created', array( 'Manoush_OR_Request', 'notify_admin' ), 10 );

$GLOBALS['t_orders']   = array();
$GLOBALS['t_reviews']  = array();
$GLOBALS['t_products'] = array();

function cleanup() {
	foreach ( $GLOBALS['t_reviews'] as $id ) {
		if ( get_post( $id ) ) {
			wp_delete_post( $id, true ); // Removes its product reviews too.
		}
	}

	foreach ( $GLOBALS['t_orders'] as $id ) {
		$order = wc_get_order( $id );

		if ( $order ) {
			foreach ( $order->get_refunds() as $refund ) {
				$refund->delete( true );
			}
			$order->delete( true );
		}
	}

	// Anything a failed run left behind on the products we used.
	foreach ( $GLOBALS['t_products'] as $pid ) {
		foreach ( get_comments( array( 'post_id' => $pid, 'type' => 'review', 'meta_key' => Manoush_OR_Product_Sync::COMMENT_META, 'status' => 'all', 'fields' => 'ids' ) ) as $cid ) {
			wp_delete_comment( $cid, true );
		}

		WC_Comments::clear_transients( $pid );
	}

	wp_set_current_user( 0 );
}

// What the run must put back: the popularity scores, the "last worked out" note and the scheduled recalculation.
global $wpdb;
$GLOBALS['t_pop_had']  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", Manoush_OR_Popularity::META ) );
$GLOBALS['t_pop_last'] = get_option( Manoush_OR_Popularity::LAST_OPTION, false );
$GLOBALS['t_pop_cron'] = wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE );

function cleanup_popularity() {
	global $wpdb;

	if ( 0 === $GLOBALS['t_pop_had'] ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s", Manoush_OR_Popularity::META ) );
	}

	if ( false === $GLOBALS['t_pop_last'] ) {
		delete_option( Manoush_OR_Popularity::LAST_OPTION );
	}

	if ( false === $GLOBALS['t_pop_cron'] ) {
		wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );
	}
}

register_shutdown_function( 'cleanup' );
register_shutdown_function( 'cleanup_popularity' );

/** Simple, published products with a price: $n of them. */
function some_products( $n ) {
	$out = array();

	foreach ( wc_get_products( array( 'status' => 'publish', 'type' => 'simple', 'limit' => 60, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $product ) {
		if ( '' === $product->get_price() || $product->get_review_count( 'edit' ) > 0 ) {
			continue;
		}

		$out[] = $product;
		$GLOBALS['t_products'][ $product->get_id() ] = $product->get_id();

		if ( count( $out ) >= $n ) {
			break;
		}
	}

	return $out;
}

/** A pending order with these products (one line each, quantity 2). */
function make_order( array $products ) {
	$order = wc_create_order( array( 'status' => 'pending' ) );

	foreach ( $products as $product ) {
		$order->add_product( $product, 2 );
	}

	$order->set_billing_first_name( 'Test' );
	$order->set_billing_last_name( 'Customer' );
	$order->calculate_totals();
	$order->save();
	$GLOBALS['t_orders'][ $order->get_id() ] = $order->get_id();

	return $order;
}

/** An order review for an order, created the way a customer's is (Pending), then moved to $status the way moderation does. */
function make_review( $order, $rating, $comment, $status = 'pending' ) {
	$id = wp_insert_post( array(
		'post_type'    => Manoush_OR_Review::POST_TYPE,
		'post_status'  => 'pending',
		'post_title'   => 'Test review for #' . $order->get_id(),
		'post_content' => $comment,
	) );

	$GLOBALS['t_reviews'][ $id ] = $id;

	update_post_meta( $id, '_order_id', $order->get_id() );
	update_post_meta( $id, '_rating', $rating );
	update_post_meta( $id, '_order_type', 'normal' );
	update_post_meta( $id, '_customer_name', 'Test C.' );
	$order->update_meta_data( Manoush_OR_Review::ORDER_META, $id );
	$order->save_meta_data();

	if ( 'pending' !== $status ) {
		Manoush_OR_Review::set_status( $id, $status );
	}

	return $id;
}

/** The product reviews (comments) a product carries from order reviews. */
function copies( $product_id ) {
	return get_comments( array( 'post_id' => $product_id, 'type' => 'review', 'meta_key' => Manoush_OR_Product_Sync::COMMENT_META, 'status' => 'all' ) );
}

/** What WooCommerce reports for a product, read fresh. */
function stats( $product_id ) {
	$p = wc_get_product( $product_id );

	return array( 'count' => (int) $p->get_review_count( 'edit' ), 'avg' => (float) $p->get_average_rating( 'edit' ), 'ratings' => $p->get_rating_counts( 'edit' ) );
}

function ids( $products ) {
	return array_map( static function ( $p ) { return $p->get_id(); }, $products );
}

/* =============================================================================
 * Tests
 * ========================================================================== */

test( 'P01', 'Approving an order review puts a product review on every product in the order', function () {
	$products = some_products( 3 );

	if ( count( $products ) < 3 ) {
		throw new RuntimeException( 'Needs three simple products without reviews on this site.' );
	}

	$order = make_order( $products );
	$id    = make_review( $order, 4, 'Everything was delicious and well packed.', 'publish' );

	foreach ( $products as $p ) {
		$c = copies( $p->get_id() );
		check( $p->get_name() . ': one product review', 1 === count( $c ), count( $c ) );

		if ( $c ) {
			$c = $c[0];
			check( '  is a review, approved', 'review' === $c->comment_type && '1' === $c->comment_approved, array( $c->comment_type, $c->comment_approved ) );
			check( '  rating 4', 4 === (int) get_comment_meta( $c->comment_ID, 'rating', true ) );
			check( '  same text', 'Everything was delicious and well packed.' === $c->comment_content, $c->comment_content );
			check( '  display name only, no email or IP stored', 'Test C.' === $c->comment_author && '' === $c->comment_author_email && '' === $c->comment_author_IP, array( $c->comment_author, $c->comment_author_email ) );
			check( '  marked as a verified order and tied to the review and order', 1 === (int) get_comment_meta( $c->comment_ID, 'verified', true ) && $id === (int) get_comment_meta( $c->comment_ID, Manoush_OR_Product_Sync::COMMENT_META, true ) && $order->get_id() === (int) get_comment_meta( $c->comment_ID, '_manoush_order_id', true ) );
		}

		$s = stats( $p->get_id() );
		check( '  WooCommerce counts 1 review, average 4.00, one 4-star', 1 === $s['count'] && 4.0 === $s['avg'] && array( 4 => 1 ) === $s['ratings'], $s );
	}
} );

test( 'P02', 'Editing the stars or the text updates the product reviews; running it again changes nothing', function () {
	$products = some_products( 2 );
	$order    = make_order( $products );
	$id       = make_review( $order, 4, 'Good.', 'publish' );

	update_post_meta( $id, '_rating', 2 );
	wp_update_post( array( 'ID' => $id, 'post_content' => 'Not what I hoped.' ) );

	foreach ( $products as $p ) {
		$c = copies( $p->get_id() );
		check( $p->get_name() . ': still one copy, new text and stars', 1 === count( $c ) && 'Not what I hoped.' === $c[0]->comment_content && 2 === (int) get_comment_meta( $c[0]->comment_ID, 'rating', true ), $c ? $c[0]->comment_content : null );
		$s = stats( $p->get_id() );
		check( '  average now 2.00', 2.0 === $s['avg'] && 1 === $s['count'], $s );
	}

	$again = Manoush_OR_Product_Sync::sync( $id );
	check( 'a second sync changes nothing', array( 'created' => 0, 'updated' => 0, 'removed' => 0 ) === $again, $again );
} );

test( 'P03', 'Pending, Rejected or trashed takes the product reviews away; Approved brings them back', function () {
	$products = some_products( 2 );
	$order    = make_order( $products );
	$id       = make_review( $order, 5, 'Great.', 'publish' );
	$pid      = $products[0]->get_id();

	foreach ( array( 'pending', 'rejected' ) as $status ) {
		Manoush_OR_Review::set_status( $id, $status );
		check( "$status: no product review left", 0 === count( copies( $pid ) ) && 0 === count( copies( $products[1]->get_id() ) ) );
		$s = stats( $pid );
		check( "$status: the product's rating is back to nothing", 0 === $s['count'] && 0.0 === $s['avg'], $s );

		Manoush_OR_Review::set_status( $id, 'publish' );
		check( "approved again after $status: copies are back", 1 === count( copies( $pid ) ) && 1 === stats( $pid )['count'] );
	}

	wp_trash_post( $id );
	check( 'trashed: no product review left', 0 === count( copies( $pid ) ) && 0 === stats( $pid )['count'] );
} );

test( 'P04', 'A stars-only review still counts towards the rating (and carries no text)', function () {
	$products = some_products( 1 );
	$order    = make_order( $products );
	make_review( $order, 3, '', 'publish' );

	$c = copies( $products[0]->get_id() );
	check( 'one copy with no text', 1 === count( $c ) && '' === $c[0]->comment_content, $c );
	$s = stats( $products[0]->get_id() );
	check( 'it counts: 1 rating, average 3.00', 1 === $s['count'] && 3.0 === $s['avg'], $s );
} );

test( 'P05', 'Unticking a product on the review screen keeps the review off it; ticking it again puts it back', function () {
	$products = some_products( 3 );
	$order    = make_order( $products );
	$id       = make_review( $order, 4, 'Nice.', 'publish' );
	$ids      = ids( $products );

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	wp_set_current_user( (int) $admins[0] );

	// The edit screen sends the ticked boxes: the middle product is unticked.
	$_POST = array(
		'manoush_or_prod_nonce' => wp_create_nonce( 'manoush_or_prod_' . $id ),
		'manoush_or_products'   => array( (string) $ids[0], (string) $ids[2] ),
	);
	wp_update_post( array( 'ID' => $id, 'post_content' => 'Nice.' ) );
	$_POST = array();

	check( 'ticked products keep it', 1 === count( copies( $ids[0] ) ) && 1 === count( copies( $ids[2] ) ) );
	check( 'the unticked product loses it', 0 === count( copies( $ids[1] ) ) && 0 === stats( $ids[1] )['count'] );
	check( 'the choice is remembered', array( $ids[1] ) === array_map( 'intval', (array) get_post_meta( $id, Manoush_OR_Product_Sync::EXCLUDED_META, true ) ) );
	check( 'a plain re-sync does not put it back', 0 === Manoush_OR_Product_Sync::sync( $id )['created'] && 0 === count( copies( $ids[1] ) ) );

	$_POST = array(
		'manoush_or_prod_nonce' => wp_create_nonce( 'manoush_or_prod_' . $id ),
		'manoush_or_products'   => array_map( 'strval', $ids ),
	);
	wp_update_post( array( 'ID' => $id, 'post_content' => 'Nice.' ) );
	$_POST = array();

	check( 'all ticked again: it is back on every product', 1 === count( copies( $ids[0] ) ) && 1 === count( copies( $ids[1] ) ) && 1 === count( copies( $ids[2] ) ) );

	// Without the nonce nothing changes.
	$_POST = array( 'manoush_or_products' => array() );
	wp_update_post( array( 'ID' => $id, 'post_content' => 'Nice.' ) );
	$_POST = array();
	check( 'a save without the form fields leaves the choice alone', 1 === count( copies( $ids[1] ) ) );
} );

test( 'P06', 'A product review removed by hand stays removed', function () {
	$products = some_products( 2 );
	$order    = make_order( $products );
	$id       = make_review( $order, 5, 'Lovely.', 'publish' );
	$a        = $products[0]->get_id();
	$b        = $products[1]->get_id();

	$c = copies( $a );
	wp_delete_comment( $c[0]->comment_ID, true ); // As an administrator would under Products > Reviews.

	check( 'that product is now left out', in_array( $a, array_map( 'intval', (array) get_post_meta( $id, Manoush_OR_Product_Sync::EXCLUDED_META, true ) ), true ) );
	Manoush_OR_Product_Sync::sync( $id );
	check( 'a later sync does not recreate it', 0 === count( copies( $a ) ) );
	check( 'the other product is untouched', 1 === count( copies( $b ) ) );

	// Un-approving a copy by hand does the same.
	$c = copies( $b );
	wp_set_comment_status( $c[0]->comment_ID, 'hold' );
	Manoush_OR_Product_Sync::sync( $id );
	$left = get_comment( $c[0]->comment_ID );
	check( 'a copy set to pending by hand is left out too: never shown again, not re-approved', ( ! $left || '1' !== $left->comment_approved ) && 0 === stats( $b )['count'] && in_array( $b, array_map( 'intval', (array) get_post_meta( $id, Manoush_OR_Product_Sync::EXCLUDED_META, true ) ), true ) );
} );

test( 'P07', 'A refunded product does not keep the review', function () {
	$products = some_products( 3 );
	$order    = make_order( $products );
	$id       = make_review( $order, 4, 'Mostly good.', 'publish' );
	$items    = array_values( $order->get_items() );
	$gone     = (int) $items[1]->get_product_id();

	check( 'before the refund all three have it', 3 === count( array_filter( ids( $products ), static function ( $pid ) { return 1 === count( copies( $pid ) ); } ) ) );

	$refund = wc_create_refund( array(
		'order_id'       => $order->get_id(),
		'amount'         => (float) $items[1]->get_total(),
		'reason'         => 'test',
		'refund_payment' => false,
		'line_items'     => array( $items[1]->get_id() => array( 'qty' => 2, 'refund_total' => (float) $items[1]->get_total(), 'refund_tax' => array() ) ),
	) );

	check( 'the refund was made', ! is_wp_error( $refund ), is_wp_error( $refund ) ? $refund->get_error_message() : null );
	check( 'the refunded product lost the review', 0 === count( copies( $gone ) ) );
	check( 'the other two kept it', 2 === count( array_filter( ids( $products ), static function ( $pid ) use ( $gone ) { return $pid !== $gone && 1 === count( copies( $pid ) ); } ) ) );
} );

test( 'P08', 'Deleting the review deletes its product reviews, and the order is never changed', function () {
	$products = some_products( 2 );
	$order    = make_order( $products );
	$before   = array( $order->get_status(), $order->get_total(), count( $order->get_items() ), count( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) ) );

	$id = make_review( $order, 5, 'Perfect.', 'publish' );
	$after = wc_get_order( $order->get_id() );
	check( 'approving changes nothing on the order (status, total, items, notes)', $before === array( $after->get_status(), $after->get_total(), count( $after->get_items() ), count( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) ) ) );

	wp_delete_post( $id, true );
	check( 'no product review left', 0 === count( copies( $products[0]->get_id() ) ) && 0 === count( copies( $products[1]->get_id() ) ) );
	check( 'ratings are back to nothing', 0 === stats( $products[0]->get_id() )['count'] && 0 === stats( $products[1]->get_id() )['count'] );
} );

test( 'P09', 'A variation counts under its parent product', function () {
	$variation = null;

	foreach ( wc_get_products( array( 'status' => 'publish', 'type' => 'variable', 'limit' => 30 ) ) as $parent ) {
		$kids = $parent->get_children();

		if ( $kids && 0 === $parent->get_review_count( 'edit' ) ) {
			$variation = wc_get_product( $kids[0] );
			break;
		}
	}

	if ( ! $variation ) {
		echo "      (no variable product on this site: variation check skipped)\n";
		return;
	}

	$parent_id = $variation->get_parent_id();
	$GLOBALS['t_products'][ $parent_id ] = $parent_id;

	$order = wc_create_order( array( 'status' => 'pending' ) );
	$order->add_product( $variation, 1 );
	$order->calculate_totals();
	$order->save();
	$GLOBALS['t_orders'][ $order->get_id() ] = $order->get_id();

	make_review( $order, 5, 'Great.', 'publish' );
	check( 'the review is on the parent product, not the variation', 1 === count( copies( $parent_id ) ) && 0 === count( copies( $variation->get_id() ) ) );
} );

test( 'P10', 'Only real, existing products are used: no products in the order means nothing to copy', function () {
	$order = wc_create_order( array( 'status' => 'pending' ) );
	$order->save();
	$GLOBALS['t_orders'][ $order->get_id() ] = $order->get_id();

	$id = make_review( $order, 4, 'Hello.', 'publish' );
	check( 'an order with no products creates nothing and does not fail', array() === Manoush_OR_Product_Sync::target_products( $id ) && array() === (array) get_post_meta( $id, Manoush_OR_Product_Sync::APPLIED_META, true ) || '' === get_post_meta( $id, Manoush_OR_Product_Sync::APPLIED_META, true ) );
} );

/* -----------------------------------------------------------------------------
 * Phase 2: the product page
 * -------------------------------------------------------------------------- */

/** Render a callable with $product set as the global, return its HTML. */
function render_for( $product, $callable ) {
	global $post;
	$GLOBALS['product'] = $product;
	ob_start();
	call_user_func( $callable );
	return (string) ob_get_clean();
}

/** Four-star..one-star reviews for one product from $n orders: ratings and texts given. */
function seed_reviews( $product, array $rows ) {
	$ids = array();

	foreach ( $rows as $i => $row ) {
		$order = make_order( array( $product ) );
		$id    = make_review( $order, $row[0], $row[1], 'pending' );
		wp_update_post( array( 'ID' => $id, 'edit_date' => true, 'post_date' => gmdate( 'Y-m-d H:i:s', time() - 3600 * ( $i + 1 ) ), 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 3600 * ( $i + 1 ) ) ) );
		Manoush_OR_Review::set_status( $id, 'publish' );
		$ids[] = $id;
	}

	return $ids;
}

test( 'P11', 'The review keeps the day the customer wrote it, and the product review carries that day', function () {
	$order = null;

	foreach ( wc_get_orders( array( 'status' => 'completed', 'limit' => 40, 'orderby' => 'ID', 'order' => 'DESC' ) ) as $o ) {
		if ( ! $o->get_meta( Manoush_OR_Review::ORDER_META ) && null === Manoush_OR_Review::get_for_order( $o, true ) && Manoush_OR_Product_Sync::order_products( $o ) ) {
			$order = $o;
			break;
		}
	}

	if ( ! $order ) {
		echo "      (no completed order without a review here: skipped)\n";
		return;
	}

	$id = Manoush_OR_Review::create( $order, 5, 'Date check.' );
	$GLOBALS['t_reviews'][ $id ] = $id;
	$post = get_post( $id );
	check( 'a Pending review has a real GMT date from the start', '0000-00-00 00:00:00' !== $post->post_date_gmt && '' !== $post->post_date_gmt, $post->post_date_gmt );

	// Pretend it was written three days ago, then approve it later.
	$then = gmdate( 'Y-m-d H:i:s', time() - 3 * DAY_IN_SECONDS );
	wp_update_post( array( 'ID' => $id, 'edit_date' => true, 'post_date' => get_date_from_gmt( $then ), 'post_date_gmt' => $then ) );
	Manoush_OR_Review::set_status( $id, 'publish' );

	check( 'approving does not change the date', $then === get_post( $id )->post_date_gmt, get_post( $id )->post_date_gmt );

	$pid = array_key_first( Manoush_OR_Product_Sync::order_products( $order ) );
	$GLOBALS['t_products'][ $pid ] = $pid;
	$c = copies( $pid );
	$mine = array_values( array_filter( $c, static function ( $x ) use ( $id ) { return (int) get_comment_meta( $x->comment_ID, Manoush_OR_Product_Sync::COMMENT_META, true ) === $id; } ) );
	check( 'the product review shows that same day', $mine && $then === $mine[0]->comment_date_gmt, $mine ? $mine[0]->comment_date_gmt : null );
} );

test( 'P12', 'Product page numbers: average, 5-to-1 star spread, compact counts', function () {
	$products = some_products( 1 );
	$p        = $products[0];
	seed_reviews( $p, array( array( 5, 'a' ), array( 5, 'b' ), array( 4, 'c' ), array( 3, 'd' ) ) );

	$s = Manoush_OR_Product_Page::summary( wc_get_product( $p->get_id() ) );
	check( '4 ratings, average 4.25', 4 === $s['count'] && 4.25 === round( $s['avg'], 2 ), $s );
	check( 'spread: 5 stars 50%, 4 stars 25%, 3 stars 25%, 2 and 1 stars 0%', array( 50, 25, 25, 0, 0 ) === array_column( $s['rows'], 'pct' ) && array( 5, 4, 3, 2, 1 ) === array_column( $s['rows'], 'stars' ), $s['rows'] );

	foreach ( array( array( 0, '0' ), array( 7, '7' ), array( 999, '999' ), array( 1000, '1K' ), array( 1234, '1.2K' ), array( 22400, '22.4K' ), array( 1500000, '1.5M' ) ) as $c ) {
		check( $c[0] . ' shows as ' . $c[1], $c[1] === Manoush_OR_Product_Page::compact_number( $c[0] ), Manoush_OR_Product_Page::compact_number( $c[0] ) );
	}
} );

test( 'P13', 'The badge and the block appear only when the product has ratings', function () {
	$products = some_products( 2 );
	$with     = $products[0];
	$without  = $products[1];
	seed_reviews( $with, array( array( 4, 'Nice.' ) ) );

	$GLOBALS['wp_query']->is_product = false;

	$badge = render_for( wc_get_product( $with->get_id() ), array( 'Manoush_OR_Product_Page', 'badge' ) );
	check( 'badge shows 4.0 and "1 Customer Rating"', false !== strpos( $badge, '4.0' ) && false !== strpos( $badge, '1 Customer Rating' ) && false === strpos( $badge, 'Ratings' ), $badge );

	$section = render_for( wc_get_product( $with->get_id() ), array( 'Manoush_OR_Product_Page', 'section' ) );
	check( 'the block shows with the title, the note and the review', false !== strpos( $section, 'Customer Reviews' ) && false !== strpos( $section, 'Reviews come from customers who ordered' ) && false !== strpos( $section, 'Nice.' ), substr( $section, 0, 200 ) );
	check( 'there is no "Write a Review" button or form', false === stripos( $section, 'write a review' ) && false === stripos( $section, '<form' ) && false === stripos( $section, '<textarea' ) );

	check( 'a product with no ratings shows no badge', '' === trim( render_for( wc_get_product( $without->get_id() ), array( 'Manoush_OR_Product_Page', 'badge' ) ) ) );
	check( 'and no block', '' === trim( render_for( wc_get_product( $without->get_id() ), array( 'Manoush_OR_Product_Page', 'section' ) ) ) );
} );

test( 'P14', 'The list: written reviews only, newest first, four a page, safe text', function () {
	$products = some_products( 1 );
	$p        = $products[0];
	seed_reviews( $p, array(
		array( 5, 'First.' ), array( 4, '' ), array( 5, 'Second <b>bold</b> & "quoted"' ), array( 3, "Line one\nLine two" ),
		array( 5, 'Fourth.' ), array( 2, 'Fifth.' ),
	) );

	$s = Manoush_OR_Product_Page::summary( wc_get_product( $p->get_id() ) );
	check( 'all six stars count, including the stars-only one', 6 === $s['count'], $s['count'] );

	$r1 = Manoush_OR_Product_Page::reviews( $p->get_id(), 1 );
	check( 'five written reviews in total, two pages', 5 === $r1['total'] && 2 === $r1['pages'], array( $r1['total'], $r1['pages'] ) );
	check( 'page 1 has four, newest first', 4 === count( $r1['items'] ) && 'First.' === $r1['items'][0]['text'], array_column( $r1['items'], 'text' ) );
	check( 'the stars-only review is not in the list', ! in_array( '', array_column( $r1['items'], 'text' ), true ) );

	$r2 = Manoush_OR_Product_Page::reviews( $p->get_id(), 2 );
	check( 'page 2 has the last one', 1 === count( $r2['items'] ) && 'Fifth.' === $r2['items'][0]['text'], array_column( $r2['items'], 'text' ) );
	check( 'a page past the end gives the last page', 2 === Manoush_OR_Product_Page::reviews( $p->get_id(), 99 )['page'] );

	$html = Manoush_OR_Product_Page::items_html( $r1['items'] );
	check( 'text is escaped, never raw HTML', false === strpos( $html, '<b>bold</b>' ) && false !== strpos( $html, '&lt;b&gt;bold&lt;/b&gt;' ), substr( $html, 0, 300 ) );
	check( 'a line break is kept', false !== strpos( $html, 'Line one<br />' ) );
	check( 'the initials and name show', false !== strpos( $html, '>TC<' ) && false !== strpos( $html, 'Test C.' ) );
} );

test( 'P15', 'Load more: public, read-only, and refuses what is not a product', function () {
	$products = some_products( 1 );
	$p        = $products[0];
	seed_reviews( $p, array( array( 5, 'A' ), array( 5, 'B' ), array( 5, 'C' ), array( 5, 'D' ), array( 5, 'E' ) ) );

	add_filter( 'wp_doing_ajax', '__return_true' );
	add_filter( 'wp_die_ajax_handler', static function () { return static function () { throw new RuntimeException( 'ajax-end' ); }; } );

	$call = static function ( $post ) {
		$_POST = $post;
		ob_start();
		try {
			Manoush_OR_Product_Page::ajax();
		} catch ( RuntimeException $e ) {
			// Finished.
		}
		$json = ob_get_clean();
		$_POST = array();
		return json_decode( $json, true );
	};

	$res = $call( array( 'product' => $p->get_id(), 'page' => 2 ) );
	check( 'page 2 answers with the fifth review and no next page', ! empty( $res['success'] ) && false !== strpos( $res['data']['html'], 'E' ) && 0 === $res['data']['next'], $res );

	$res = $call( array( 'product' => $p->get_id(), 'page' => 1 ) );
	check( 'page 1 says there is a page 2', ! empty( $res['success'] ) && 2 === $res['data']['next'], $res );

	$res = $call( array( 'product' => 999999999, 'page' => 1 ) );
	check( 'an unknown product is refused', empty( $res['success'] ), $res );

	$order_id = array_key_first( $GLOBALS['t_orders'] );
	$res      = $call( array( 'product' => $order_id, 'page' => 1 ) );
	check( 'an order ID is not a product', empty( $res['success'] ), $res );
} );

test( 'P16', 'Reviews come from orders only: no review tab, no review form; the rest of the site is untouched', function () {
	$products = some_products( 1 );
	$pid      = $products[0]->get_id();

	check( 'the review tab is removed', ! isset( Manoush_OR_Product_Page::remove_reviews_tab( array( 'reviews' => array(), 'description' => array() ) )['reviews'] ) && isset( Manoush_OR_Product_Page::remove_reviews_tab( array( 'reviews' => array(), 'description' => array() ) )['description'] ) );
	check( 'comments are closed on a product page for visitors (no form, and a post to wp-comments-post.php is refused)', false === comments_open( $pid ) );

	$page_id = (int) get_option( 'page_on_front' ) ?: (int) get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids' ) )[0];
	check( 'other content types keep their comment setting', Manoush_OR_Product_Page::close_product_comments( true, $page_id ) === true );

	require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
	require_once ABSPATH . 'wp-admin/includes/screen.php';
	set_current_screen( 'dashboard' );
	check( 'the admin screens are not affected', Manoush_OR_Product_Page::close_product_comments( true, $pid ) === true );
	unset( $GLOBALS['current_screen'] );

	check( 'the block is placed before upsells and related products', has_action( 'woocommerce_after_single_product_summary', array( 'Manoush_OR_Product_Page', 'section' ) ) === 12 );
	check( 'the badge is placed right after the price', has_action( 'woocommerce_single_product_summary', array( 'Manoush_OR_Product_Page', 'badge' ) ) === 11 );
} );

test( 'P17', 'The rating badge on product cards: only with ratings, right numbers, a link to the reviews; every card template uses it safely', function () {
	$products = some_products( 2 );
	$with     = $products[0];
	$without  = $products[1];

	check( 'a product with no ratings has no badge', '' === Manoush_OR_Product_Page::card_badge( wc_get_product( $without->get_id() ) ) );

	seed_reviews( $with, array( array( 5, 'a' ), array( 4, 'b' ), array( 4, '' ) ) );
	$badge = Manoush_OR_Product_Page::card_badge( wc_get_product( $with->get_id() ) );

	check( 'it shows the average (4.3) and a star', false !== strpos( $badge, '4.3' ) && false !== strpos( $badge, '&#9733;' ), $badge );
	check( 'it shows the count with the word "Reviews" (3 reviews, stars-only ones included)', false !== strpos( $badge, '(3' ) && false !== strpos( $badge, 'Reviews' ), $badge );
	check( 'it links to the reviews on the product page', false !== strpos( $badge, '#reviews' ) && false !== strpos( $badge, get_permalink( $with->get_id() ) ), $badge );
	check( 'a screen reader gets a full sentence', false !== strpos( $badge, 'aria-label="Rated 4.3 out of 5, 3 reviews"' ), $badge );

	// A single rating reads "Review", not "Reviews".
	$GLOBALS['product'] = wc_get_product( $without->get_id() );
	seed_reviews( $without, array( array( 5, 'only' ) ) );
	$one = Manoush_OR_Product_Page::card_badge( wc_get_product( $without->get_id() ) );
	check( 'one rating: "(1 Review)"', false !== strpos( $one, '(1<span class="mor-card-badge__word"> Review</span>)' ), $one );

	// The global product is used when none is passed (that is how the templates call it).
	$GLOBALS['product'] = wc_get_product( $with->get_id() );
	check( 'with no argument it uses the current product', false !== strpos( Manoush_OR_Product_Page::card_badge(), '4.3' ) );

	check( 'the compact count is used for big numbers', '22.4K' === Manoush_OR_Product_Page::compact_number( 22400 ) );

	// Every card template prints it, and the namespaced one calls the class from the root namespace.
	$dir = get_stylesheet_directory() . '/';
	foreach ( array( 'woocommerce/custom/product-block/block-panpiestyle4.php', 'elementor-custom/views/woo-layout-3.php' ) as $file ) {
		$src = file_get_contents( $dir . $file );
		check( $file . ' prints the badge', false !== strpos( $src, 'card_badge( $product )' ) );
	}
	$ns = file_get_contents( $dir . 'elementor-custom/views/woo-layout-3.php' );
	check( 'the namespaced home template calls \Manoush_OR_Product_Page (leading backslash)', false !== strpos( $ns, 'echo \Manoush_OR_Product_Page::card_badge' ) && false === strpos( $ns, 'echo Manoush_OR_Product_Page::card_badge' ) );
	$out = trim( (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $dir . 'elementor-custom/views/woo-layout-3.php' ) . ' 2>&1' ) );
	check( 'both card templates have no syntax errors', false !== strpos( $out, 'No syntax errors' ) && false !== strpos( (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $dir . 'woocommerce/custom/product-block/block-panpiestyle4.php' ) . ' 2>&1' ), 'No syntax errors' ), $out );

	unset( $GLOBALS['product'] );
} );

/* -----------------------------------------------------------------------------
 * Phase B: most popular first
 * -------------------------------------------------------------------------- */

/** Run $fn with the popularity setting forced on or off, then put the saved settings back. */
function with_popularity( $on, $fn ) {
	$saved = get_option( Manoush_OR_Settings::OPTION, null );
	$all   = (array) $saved;
	$all['popularity_sort'] = $on ? 'yes' : 'no';
	update_option( Manoush_OR_Settings::OPTION, $all );

	try {
		return $fn();
	} finally {
		if ( null === $saved ) {
			delete_option( Manoush_OR_Settings::OPTION );
		} else {
			update_option( Manoush_OR_Settings::OPTION, $saved );
		}
	}
}

test( 'P18', 'The popularity score: sales and ratings mixed, reviews weighted by how many there are', function () {
	$s = static function ( $orders, $max, $n, $avg ) {
		return Manoush_OR_Popularity::score_for( $orders, $max, $n, $avg );
	};

	check( 'nothing sold, no reviews: 0', 0.0 === $s( 0, 10, 0, 0 ) && 0.0 === $s( 0, 0, 0, 0 ), array( $s( 0, 10, 0, 0 ), $s( 0, 0, 0, 0 ) ) );
	check( 'the best seller with no reviews: the sales part only (0.6)', abs( $s( 10, 10, 0, 0 ) - 0.6 ) < 0.0001, $s( 10, 10, 0, 0 ) );
	check( 'one 5-star review is worth little (about 0.085)', abs( $s( 0, 10, 1, 5 ) - 0.085 ) < 0.001, $s( 0, 10, 1, 5 ) );
	check( 'twelve reviews at 4.67 are worth much more than one 5-star review', $s( 0, 10, 12, 4.67 ) > 3 * $s( 0, 10, 1, 5 ), array( $s( 0, 10, 12, 4.67 ), $s( 0, 10, 1, 5 ) ) );
	check( 'a 4.7 with 200 reviews beats a 5.0 with 2', $s( 0, 10, 200, 4.7 ) > $s( 0, 10, 2, 5 ) );
	check( 'a poor rating scores below a good one with the same number of reviews', $s( 0, 10, 20, 2.0 ) < $s( 0, 10, 20, 4.5 ) );
	check( 'more orders score higher', $s( 8, 10, 0, 0 ) > $s( 2, 10, 0, 0 ) );
	check( 'sales and ratings add up, and never pass 1', $s( 10, 10, 500, 5 ) > $s( 10, 10, 0, 0 ) && $s( 10, 10, 500, 5 ) <= 1.0, $s( 10, 10, 500, 5 ) );
	check( 'a few orders still beat nothing even when one product sells a lot (log scale)', $s( 1, 100, 0, 0 ) > 0 );

	add_filter( 'manoush_or_popularity_params', static function ( $p ) { $p['sales_weight'] = 1.0; $p['rating_weight'] = 0.0; return $p; } );
	check( 'the weights can be changed with a filter', abs( $s( 10, 10, 500, 5 ) - 1.0 ) < 0.0001, $s( 10, 10, 500, 5 ) );
	remove_all_filters( 'manoush_or_popularity_params' );
} );

test( 'P19', 'Counting sales: paid orders in the window only, catering and unpaid orders left out', function () {
	global $wpdb;

	if ( ! ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) ) {
		echo "      (the orders table is not in use here: skipped)\n";
		return;
	}

	$prods = some_products( 4 );
	list( $a, $b, $c, $d ) = $prods;

	$set = static function ( $order, $status, $date = null ) use ( $wpdb ) {
		$data = array( 'status' => $status );
		if ( $date ) {
			$data['date_created_gmt'] = $date;
		}
		$wpdb->update( $wpdb->prefix . 'wc_orders', $data, array( 'id' => $order->get_id() ) );
	};

	$base90  = Manoush_OR_Popularity::recent_orders( 90 );
	$base365 = Manoush_OR_Popularity::recent_orders( 365 );

	$o1 = make_order( array( $a ) ); $set( $o1, 'wc-processing' );
	$o2 = make_order( array( $a, $b ) ); $set( $o2, 'wc-completed' );
	$o3 = make_order( array( $a ) ); $set( $o3, 'wc-completed', gmdate( 'Y-m-d H:i:s', time() - 200 * DAY_IN_SECONDS ) ); // Too old.
	$o4 = make_order( array( $c ) ); // Pending: not counted.
	$o5 = make_order( array( $d ) ); $set( $o5, 'wc-processing' );
	$o5 = wc_get_order( $o5->get_id() ); $o5->update_meta_data( '_wqms_catering', 'yes' ); $o5->save_meta_data(); // Catering: not counted.
	$o6 = make_order( array( $b ) ); $set( $o6, 'wc-cancelled' ); // Cancelled: not counted.
	$o7 = make_order( array( $a ) ); $set( $o7, 'wc-refunded' ); // Refunded: not counted.

	$n = Manoush_OR_Popularity::recent_orders( 90 );
	// The local products have real orders of their own, so compare with the counts from before.
	$g = static function ( $p ) use ( $n, $base90 ) { return ( isset( $n[ $p->get_id() ] ) ? $n[ $p->get_id() ] : 0 ) - ( isset( $base90[ $p->get_id() ] ) ? $base90[ $p->get_id() ] : 0 ); };

	check( 'A: two more orders in the window (processing + completed); the old and refunded ones are not counted', 2 === $g( $a ), $g( $a ) );
	check( 'B: one more order (the completed one); the cancelled one is not counted', 1 === $g( $b ), $g( $b ) );
	check( 'C: a pending order does not count', 0 === $g( $c ), $g( $c ) );
	check( 'D: a catering order does not count', 0 === $g( $d ), $g( $d ) );

	$n365 = Manoush_OR_Popularity::recent_orders( 365 );
	check( 'a longer window brings the old order in', 3 === ( ( $n365[ $a->get_id() ] ?? 0 ) - ( $base365[ $a->get_id() ] ?? 0 ) ), ( $n365[ $a->get_id() ] ?? 0 ) - ( $base365[ $a->get_id() ] ?? 0 ) );
} );

test( 'P20', 'Ordering: best score first, then the manual order, then the name; products with no score last', function () {
	$prods = some_products( 4 );
	$ids   = ids( $prods );

	foreach ( $ids as $i => $id ) {
		wp_update_post( array( 'ID' => $id, 'menu_order' => 0 ) );
	}

	update_post_meta( $ids[0], Manoush_OR_Popularity::META, 0.2 );
	update_post_meta( $ids[1], Manoush_OR_Popularity::META, 0.5 );
	update_post_meta( $ids[3], Manoush_OR_Popularity::META, 0.5 );
	delete_post_meta( $ids[2], Manoush_OR_Popularity::META ); // Never scored.

	$run = static function () use ( $ids ) {
		$q = new WP_Query( array( 'post_type' => 'product', 'post__in' => $ids, 'posts_per_page' => -1, 'mor_popularity' => 1, 'fields' => 'ids' ) );
		return array_map( 'intval', $q->posts );
	};

	// The two 0.5 products tie and come first (the database decides between them by title), then 0.2, then the unscored one.
	$got = $run();
	check( 'best score first: the two 0.5 products, then 0.2, then the one with no score', array( $ids[1], $ids[3] ) === array_slice( array_intersect( $got, array( $ids[1], $ids[3] ) ), 0, 2 ) || array( $ids[3], $ids[1] ) === array_slice( array_intersect( $got, array( $ids[1], $ids[3] ) ), 0, 2 ), $got );
	check( '  with the tied pair in the first two places', in_array( $got[0], array( $ids[1], $ids[3] ), true ) && in_array( $got[1], array( $ids[1], $ids[3] ), true ) && $ids[0] === $got[2] && $ids[2] === $got[3], $got );
	$tied = array( $ids[1], $ids[3] );

	// A manual order breaks a tie before the title does.
	wp_update_post( array( 'ID' => $tied[1], 'menu_order' => -5 ) );
	check( 'a lower menu order wins a tie', $run()[0] === $tied[1], $run() );

	// A query that is not marked is left alone.
	$plain = new WP_Query( array( 'post_type' => 'product', 'post__in' => $ids, 'posts_per_page' => -1, 'fields' => 'ids' ) );
	check( 'a query without the mark is not touched', false === strpos( $plain->request, 'mor_pop' ), $plain->request );

	foreach ( $ids as $id ) {
		delete_post_meta( $id, Manoush_OR_Popularity::META );
		wp_update_post( array( 'ID' => $id, 'menu_order' => 0 ) );
	}
} );

test( 'P21', 'Which pages are ranked: the default sorting and popularity, never search or the other sorts', function () {
	$marked = static function ( $get = array(), $search = false ) {
		$_GET = $get;
		$q    = new WP_Query();
		if ( $search ) {
			$q->is_search = true;
		}
		Manoush_OR_Popularity::on_product_query( $q );
		$_GET = array();
		return (bool) $q->get( 'mor_popularity' );
	};

	with_popularity( true, static function () use ( $marked ) {
		check( 'default sorting (no choice made): ranked', true === $marked() );
		check( 'orderby=menu_order: ranked', true === $marked( array( 'orderby' => 'menu_order' ) ) );
		check( 'orderby=popularity (an old link): ranked', true === $marked( array( 'orderby' => 'popularity' ) ) );
		check( 'orderby=price: not touched', false === $marked( array( 'orderby' => 'price' ) ) );
		check( 'orderby=rating: not touched', false === $marked( array( 'orderby' => 'rating' ) ) );
		check( 'orderby=date: not touched', false === $marked( array( 'orderby' => 'date' ) ) );
		check( 'a search keeps its relevance order', false === $marked( array(), true ) );
	} );

	with_popularity( false, static function () use ( $marked ) {
		check( 'switched off: nothing is ranked', false === $marked() && false === $marked( array( 'orderby' => 'popularity' ) ) );
		$o = array( 'menu_order' => 'Default sorting', 'popularity' => 'Sort by popularity', 'rating' => 'Sort by average rating' );
		check( 'switched off: the dropdown is as WooCommerce has it', $o === Manoush_OR_Popularity::orderby_labels( $o ) );
	} );

	with_popularity( true, static function () {
		$o = Manoush_OR_Popularity::orderby_labels( array( 'menu_order' => 'Default sorting', 'popularity' => 'Sort by popularity', 'rating' => 'Sort by average rating', 'price' => 'Price' ) );
		check( 'switched on: the dropdown says "Most popular first" and drops the duplicate popularity choice', 'Most popular first' === $o['menu_order'] && ! isset( $o['popularity'] ) && isset( $o['rating'], $o['price'] ), $o );
	} );
} );

test( 'P22', 'Related products: the best of the related ones first, not shuffled (and as before when switched off)', function () {
	// A category with at least five visible products.
	$cat = null;
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $term ) {
		$list = array_filter( wc_get_products( array( 'status' => 'publish', 'category' => array( $term->slug ), 'limit' => 12 ) ), static function ( $p ) { return ! WQMS_Catering_Visibility::is_catering_product( $p->get_id() ); } );
		if ( count( $list ) >= 6 ) {
			$cat = array( $term, array_values( $list ) );
			break;
		}
	}

	if ( ! $cat ) {
		echo "      (no category with six products: skipped)\n";
		return;
	}

	list( $term, $list ) = $cat;
	$self    = $list[0];
	$others  = array_slice( $list, 1, 5 );
	$scores  = array( 0.9, 0.1, 0.7, 0.3, 0.5 );
	foreach ( $others as $i => $p ) {
		update_post_meta( $p->get_id(), Manoush_OR_Popularity::META, $scores[ $i ] );
		$GLOBALS['t_products'][ $p->get_id() ] = $p->get_id();
	}

	$store = WC_Data_Store::load( 'product' );
	$get   = static function () use ( $store, $term, $self, $others ) {
		$exclude = array_merge( array( $self->get_id() ), array_map( static function ( $p ) { return $p->get_id(); }, array_diff( array_slice( wc_get_products( array( 'status' => 'publish', 'category' => array( $term->slug ), 'limit' => 12 ) ), 0 ), array_merge( array( $self ), $others ) ) ) );
		return array_map( 'intval', $store->get_related_products( array( $term->term_id ), array(), $exclude, 5, $self->get_id() ) );
	};

	with_popularity( true, static function () use ( $get, $others ) {
		$want = array();
		foreach ( array( 0, 2, 4, 3, 1 ) as $i ) { // By score: 0.9, 0.7, 0.5, 0.3, 0.1.
			$want[] = $others[ $i ]->get_id();
		}
		check( 'the related products come back best score first', $want === array_slice( $get(), 0, 5 ), $get() );
		check( 'WooCommerce is told not to shuffle them', false === apply_filters( 'woocommerce_product_related_posts_shuffle', true ) );
	} );

	with_popularity( false, static function () {
		check( 'switched off: WooCommerce shuffles as before', true === apply_filters( 'woocommerce_product_related_posts_shuffle', true ) );
	} );

	foreach ( $others as $p ) {
		delete_post_meta( $p->get_id(), Manoush_OR_Popularity::META );
	}
} );

test( 'P23', 'Keeping it fresh: one recalculation is scheduled however many changes happen; settings stay in bounds', function () {
	wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );

	with_popularity( true, static function () {
		Manoush_OR_Popularity::schedule();
		Manoush_OR_Popularity::schedule();
		Manoush_OR_Popularity::schedule();
		check( 'three changes schedule one run', 1 === count( array_filter( _get_cron_array(), static function ( $hooks ) { return isset( $hooks[ Manoush_OR_Popularity::CRON_ONCE ] ); } ) ) );
		wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );

		Manoush_OR_Popularity::on_order_status( 1, 'pending', 'processing' );
		check( 'an order becoming paid schedules a run', false !== wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE ) );
		wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );

		Manoush_OR_Popularity::on_order_status( 1, 'completed', 'cancelled' );
		check( 'a paid order being cancelled schedules a run', false !== wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE ) );
		wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );

		Manoush_OR_Popularity::on_order_status( 1, 'processing', 'completed' );
		Manoush_OR_Popularity::on_order_status( 1, 'pending', 'on-hold' );
		check( 'moves between statuses that do not change what counts schedule nothing', false === wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE ) );

		do_action( 'manoush_or_product_ratings_changed', array( 1 ) );
		check( 'a review being approved schedules a run', false !== wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE ) );
		wp_clear_scheduled_hook( Manoush_OR_Popularity::CRON_ONCE );
	} );

	with_popularity( false, static function () {
		Manoush_OR_Popularity::schedule();
		check( 'switched off: nothing is scheduled', false === wp_next_scheduled( Manoush_OR_Popularity::CRON_ONCE ) );
	} );

	$s = Manoush_OR_Settings::sanitize( array( 'popularity_sort' => 'yes', 'popularity_days' => 3 ) );
	check( 'the window is kept between 7 and 365 days', 7 === $s['popularity_days'] && 365 === Manoush_OR_Settings::sanitize( array( 'popularity_days' => 9999 ) )['popularity_days'] );
	check( 'the checkbox saves yes / no, and the older settings are kept', 'yes' === $s['popularity_sort'] && 'no' === Manoush_OR_Settings::sanitize( array() )['popularity_sort'] && isset( $s['send_requests'], $s['max_age_days'] ) );
} );

test( 'P24', 'Recalculating stores the scores, shows the top products, and changes nothing the second time', function () {
	global $wpdb;
	$prev    = get_option( Manoush_OR_Popularity::LAST_OPTION, false );
	$had     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", Manoush_OR_Popularity::META ) );
	$prods = some_products( 2 );
	seed_reviews( $prods[0], array( array( 5, 'a' ), array( 5, 'b' ), array( 4, 'c' ) ) );

	$r = Manoush_OR_Popularity::recalculate();
	$id = $prods[0]->get_id();

	check( 'the reviewed product has a score', (float) get_post_meta( $id, Manoush_OR_Popularity::META, true ) > 0, get_post_meta( $id, Manoush_OR_Popularity::META, true ) );
	check( 'the other one (no orders in the window, no reviews) has 0 or the sales it really has', is_numeric( get_post_meta( $prods[1]->get_id(), Manoush_OR_Popularity::META, true ) ) );
	check( 'every published product got a score value', $r['products'] > 0 && 0 === (int) ( new WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => Manoush_OR_Popularity::META, 'compare' => 'NOT EXISTS' ) ) ) ) )->found_posts );
	check( 'the result lists the top products with their numbers', ! empty( $r['top'] ) && isset( $r['top'][0]['name'], $r['top'][0]['score'], $r['top'][0]['orders'], $r['top'][0]['reviews'] ) );
	check( 'it is remembered for the settings screen', ! empty( get_option( Manoush_OR_Popularity::LAST_OPTION )['time'] ) );

	$before = get_post_meta( $id, Manoush_OR_Popularity::META, true );
	Manoush_OR_Popularity::recalculate();
	check( 'a second run gives the same score', $before === get_post_meta( $id, Manoush_OR_Popularity::META, true ) );

	// Approving more reviews lifts the score after the next run.
	seed_reviews( $prods[0], array( array( 5, 'd' ), array( 5, 'e' ), array( 5, 'f' ) ) );
	Manoush_OR_Popularity::recalculate();
	check( 'more good reviews raise the score', (float) get_post_meta( $id, Manoush_OR_Popularity::META, true ) > (float) $before );

	// The settings screen renders without errors.
	ob_start();
	$m = new ReflectionMethod( 'Manoush_OR_Settings', 'render_popularity' );
	$m->setAccessible( true );
	$m->invoke( null );
	$html = (string) ob_get_clean();
	check( 'the settings section shows the button and the table', false !== strpos( $html, 'Recalculate now' ) && false !== strpos( $html, '<table' ), substr( wp_strip_all_tags( $html ), 0, 120 ) );

	// Put things back: a recalculation scores every product, so if there were no scores before, remove them all again.
	if ( 0 === $had ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s", Manoush_OR_Popularity::META ) );
	}
	if ( false === $prev ) {
		delete_option( Manoush_OR_Popularity::LAST_OPTION );
	} else {
		update_option( Manoush_OR_Popularity::LAST_OPTION, $prev, false );
	}
} );

/* =============================================================================
 * Run
 * ========================================================================== */

$wanted = array_values( array_filter( array_slice( $argv, 1 ), function ( $a ) { return 0 === strpos( $a, 'P' ); } ) );
$pass   = 0;
$fail   = 0;
$start  = microtime( true );

echo "\nOrder review to product reviews unit tests (development copy only)\n";
echo str_repeat( '-', 72 ) . "\n";

foreach ( $T['tests'] as $id => $t ) {
	if ( $wanted && ! in_array( $id, $wanted, true ) ) {
		continue;
	}

	$T['current'] = array( 'checks' => 0, 'failures' => array() );
	$status       = 'PASS';

	try {
		call_user_func( $t['fn'] );
	} catch ( Throwable $e ) {
		$status = 'FAIL';
		$T['current']['failures'][] = 'Exception: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')';
	}

	if ( $T['current']['failures'] ) {
		$status = 'FAIL';
	}

	'PASS' === $status ? $pass++ : $fail++;

	printf( "%s  %s  %s  [%d checks]\n", $status, $id, $t['name'], $T['current']['checks'] );

	foreach ( $T['current']['failures'] as $f ) {
		echo "      FAILED: $f\n";
	}
}

echo str_repeat( '-', 72 ) . "\n";
printf( "%d passed, %d failed in %.1fs.\n\n", $pass, $fail, microtime( true ) - $start );
