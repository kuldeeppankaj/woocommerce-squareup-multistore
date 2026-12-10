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

register_shutdown_function( 'cleanup' );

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
