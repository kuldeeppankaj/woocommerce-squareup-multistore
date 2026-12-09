<?php
/**
 * Unit tests: order reviews, the compact form, the pop-up's AJAX endpoints.
 *
 * How to run (from the theme folder, with the site's PHP):
 *
 *     php tests/order-reviews-unit-tests.php           all tests
 *     php tests/order-reviews-unit-tests.php R04       one test (or several: R03 R04)
 *     php tests/order-reviews-unit-tests.php -v        also list every check that passed
 *
 * Safety: command line only. It borrows a few real completed orders of the local site, adds test reviews to them, and
 * removes every review and every pointer it added when it finishes (also if a test fails). Every email is blocked, nothing
 * goes to Square. Run it on a development copy of the site, never on the live one.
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

if ( ! class_exists( 'Manoush_OR_Compact' ) ) {
	exit( "The order reviews module is not loaded on this site.\n" );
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
 * Safety and clean-up
 * ========================================================================== */

add_filter( 'pre_wp_mail', '__return_true' );
remove_action( 'manoush_or_review_created', array( 'Manoush_OR_Request', 'notify_admin' ), 10 );

$GLOBALS['t_reviews'] = array(); // Review post IDs this run created.
$GLOBALS['t_orders']  = array(); // Order IDs this run touched.

function track( $order ) {
	$GLOBALS['t_orders'][ $order->get_id() ] = $order->get_id();
	delete_transient( 'manoush_or_rl_' . $order->get_id() );

	return $order;
}

function cleanup() {
	foreach ( $GLOBALS['t_orders'] as $id ) {
		$order = wc_get_order( $id );

		if ( $order ) {
			$post_id = (int) $order->get_meta( Manoush_OR_Review::ORDER_META );

			if ( $post_id ) {
				wp_delete_post( $post_id, true );
			}

			$order->delete_meta_data( Manoush_OR_Review::ORDER_META );
			$order->save_meta_data();
		}

		// Reviews found by order, in case a pointer was never written.
		foreach ( get_posts( array( 'post_type' => Manoush_OR_Review::POST_TYPE, 'post_status' => 'any', 'meta_key' => '_order_id', 'meta_value' => $id, 'numberposts' => -1, 'fields' => 'ids' ) ) as $rid ) {
			wp_delete_post( $rid, true );
		}

		delete_transient( 'manoush_or_rl_' . $id );
	}

	wp_set_current_user( 0 );
}

register_shutdown_function( 'cleanup' );

/** Completed orders that have no review yet: $n of them. */
function spare_orders( $n, $registered = null ) {
	$args = array( 'status' => 'completed', 'limit' => 60, 'orderby' => 'ID', 'order' => 'DESC' );
	$out  = array();

	foreach ( wc_get_orders( $args ) as $order ) {
		if ( $order->get_meta( Manoush_OR_Review::ORDER_META ) || Manoush_OR_Review::get_for_order( $order, true ) ) {
			continue;
		}

		if ( true === $registered && ! $order->get_customer_id() ) {
			continue;
		}

		if ( false === $registered && $order->get_customer_id() ) {
			continue;
		}

		$out[] = track( $order );

		if ( count( $out ) >= $n ) {
			break;
		}
	}

	return $out;
}

/** The hidden values of a rendered form, as a browser would send them. */
function form_fields( $html ) {
	$out = array();

	if ( preg_match_all( '/<input[^>]+type="hidden"[^>]*>/i', $html, $inputs ) ) {
		foreach ( $inputs[0] as $input ) {
			if ( preg_match( '/name="([^"]+)"/', $input, $n ) && preg_match( '/value="([^"]*)"/', $input, $v ) ) {
				$out[ $n[1] ] = html_entity_decode( $v[1] );
			}
		}
	}

	return $out;
}

/** What the form sends: its hidden values plus a rating and a comment. */
function request_from( $html, $rating, $comment = '', $extra = array() ) {
	$f = form_fields( $html );

	return array_merge(
		array(
			'order'   => isset( $f['manoush_order'] ) ? (int) $f['manoush_order'] : 0,
			'key'     => isset( $f['manoush_key'] ) ? $f['manoush_key'] : '',
			'rating'  => $rating,
			'comment' => $comment,
			'nonce'   => isset( $f['manoush_or_nonce'] ) ? $f['manoush_or_nonce'] : '',
			'ts'      => isset( $f[ Manoush_OR_Form::FIELD_TS ] ) ? $f[ Manoush_OR_Form::FIELD_TS ] : '',
			'trap'    => false,
		),
		$extra
	);
}

/** Call an AJAX endpoint and return its JSON. wp_send_json_* normally ends the request: here it throws instead. */
function call_ajax( $callable, array $post ) {
	$_POST = $post;
	add_filter( 'wp_doing_ajax', '__return_true' );
	add_filter(
		'wp_die_ajax_handler',
		static function () {
			return static function () {
				throw new RuntimeException( 'ajax-end' );
			};
		}
	);

	ob_start();

	try {
		call_user_func( $callable );
	} catch ( RuntimeException $e ) {
		// The endpoint finished.
	}

	$json = ob_get_clean();
	$_POST = array();

	return json_decode( $json, true );
}

/* =============================================================================
 * Tests
 * ========================================================================== */

test( 'R01', 'A review needs stars only: the comment is optional', function () {
	list( $o1, $o2 ) = spare_orders( 2 );

	$id = Manoush_OR_Review::create( $o1, 4, '' );
	check( 'stars only: accepted', is_int( $id ) && $id > 0, $id );
	check( 'stored as Pending', is_int( $id ) && Manoush_OR_Review::STATUS_PENDING === get_post_status( $id ) );
	check( 'the rating is stored', is_int( $id ) && 4 === (int) get_post_meta( $id, '_rating', true ) );
	check( 'the comment is empty', is_int( $id ) && '' === get_post( $id )->post_content );

	$id2 = Manoush_OR_Review::create( $o2, 5, 'Yum' );
	check( 'a three-letter comment is fine', is_int( $id2 ), $id2 );
} );

test( 'R02', 'Still refused: no stars, too many stars, too long, not picked up, a second review', function () {
	list( $o ) = spare_orders( 1 );

	check( 'no stars', is_wp_error( Manoush_OR_Review::create( $o, 0, 'ok' ) ) );
	check( 'six stars', is_wp_error( Manoush_OR_Review::create( $o, 6, 'ok' ) ) );
	check( 'a comment over the limit', is_wp_error( Manoush_OR_Review::create( $o, 5, str_repeat( 'a', Manoush_OR_Review::MAX_COMMENT + 1 ) ) ) );

	$pending = clone $o;
	$pending->set_status( 'processing' ); // In memory only.
	check( 'an order not picked up', is_wp_error( Manoush_OR_Review::create( $pending, 5, 'ok' ) ) );

	check( 'nothing was saved by the refusals', null === Manoush_OR_Review::get_for_order( $o, true ) );

	$first = Manoush_OR_Review::create( $o, 5, 'Great' );
	check( 'the first review is accepted', is_int( $first ) );
	$again = Manoush_OR_Review::create( wc_get_order( $o->get_id() ), 3, 'Again' );
	check( 'a second review for the same order is refused', is_wp_error( $again ) && 'manoush_or_exists' === $again->get_error_code() );
} );

test( 'R03', 'The website shows only reviews with text; a stars-only review is left out', function () {
	list( $o1, $o2 ) = spare_orders( 2 );

	$plain = Manoush_OR_Review::create( $o1, 5, '' );
	$text  = Manoush_OR_Review::create( $o2, 5, 'TEST-ONLY review text' );
	Manoush_OR_Review::set_status( $plain, Manoush_OR_Review::STATUS_APPROVED );
	Manoush_OR_Review::set_status( $text, Manoush_OR_Review::STATUS_APPROVED );

	$ids = wp_list_pluck( Manoush_OR_Review::approved( array( 'limit' => 50 ) ), 'id' );
	check( 'the review with text is shown', in_array( $text, $ids, true ) );
	check( 'the stars-only review is not shown', ! in_array( $plain, $ids, true ) );
} );

test( 'R04', 'Submitting: who may review, and the protections still work', function () {
	list( $o ) = spare_orders( 1 );
	$key       = $o->get_order_key();

	$html = Manoush_OR_Compact::form_html( $o, $key );
	$wrong = request_from( Manoush_OR_Compact::form_html( $o, 'wrong-key' ), 5, 'x' );
	$f     = form_fields( $html );

	sleep( 3 ); // The speed check: a form sent sooner than this is a bot.

	$bad = Manoush_OR_Form::process_submission( $wrong );
	check( 'a wrong key is refused', empty( $bad['done'] ) && ! $bad['order'] );

	$nostars = Manoush_OR_Form::process_submission( request_from( $html, 0, 'hello' ) );
	check( 'no stars: a message, nothing saved', empty( $nostars['done'] ) && ! empty( $nostars['errors'] ) && null === Manoush_OR_Review::get_for_order( $o, true ), $nostars['errors'] );

	$bot = Manoush_OR_Form::process_submission( request_from( $html, 5, 'spam', array( 'trap' => true ) ) );
	check( 'the spam trap: looks like success, saves nothing', ! empty( $bot['done'] ) && null === Manoush_OR_Review::get_for_order( $o, true ) );

	$badnonce = Manoush_OR_Form::process_submission( request_from( $html, 5, 'hi', array( 'nonce' => 'nope' ) ) );
	check( 'a bad form token is refused', empty( $badnonce['done'] ) );

	$badts = Manoush_OR_Form::process_submission( request_from( $html, 5, 'hi', array( 'ts' => '1.abc' ) ) );
	check( 'a forged timestamp is refused', empty( $badts['done'] ) );

	$ok = Manoush_OR_Form::process_submission( request_from( $html, 4, '' ) );
	check( 'stars only with the right key: saved', ! empty( $ok['done'] ), $ok['errors'] );
	check( 'it is Pending', Manoush_OR_Review::STATUS_PENDING === get_post_status( Manoush_OR_Review::get_for_order( wc_get_order( $o->get_id() ) )->ID ) );

	$twice = Manoush_OR_Form::process_submission( request_from( $html, 5, 'again' ) );
	check( 'a second submit for the same order is refused', empty( $twice['done'] ) );
} );

test( 'R05', 'A signed-in owner needs no key; someone else cannot review their order', function () {
	$registered = spare_orders( 1, true );

	if ( ! $registered ) {
		check( 'a registered customer order is available (skipped)', true );

		return;
	}

	$o     = $registered[0];
	$owner = (int) $o->get_customer_id();

	wp_set_current_user( $owner );
	$html = Manoush_OR_Compact::form_html( $o, '' );
	check( 'no key is put in the form for the owner', false === strpos( $html, 'name="manoush_key"' ) );

	$other = $owner + 100000;
	wp_set_current_user( $other );
	$access = Manoush_OR_Form::resolve_access( $o->get_id(), '' );
	check( 'a different signed-in user has no access', null === $access['order'] );

	wp_set_current_user( 0 );
	$access = Manoush_OR_Form::resolve_access( $o->get_id(), '' );
	check( 'a visitor without the key has no access', null === $access['order'] );

	wp_set_current_user( $owner );
	$html = Manoush_OR_Compact::form_html( $o, '' );
	sleep( 3 );
	$res = Manoush_OR_Form::process_submission( request_from( $html, 5, 'Lovely' ) );
	check( 'the owner can review without a key', ! empty( $res['done'] ), $res['errors'] );
} );

test( 'R06', 'The compact form: five stars, optional comment, hidden protections, no required comment', function () {
	list( $o ) = spare_orders( 1 );
	$html      = Manoush_OR_Compact::form_html( $o, $o->get_order_key() );

	check( 'five star radios', 5 === preg_match_all( '/type="radio"/', $html ) );
	check( 'ratings 1 to 5', 5 === preg_match_all( '/name="manoush_rating" value="[1-5]"/', $html ) );
	check( 'no radio is pre-selected', false === strpos( $html, 'checked' ) );
	check( 'the comment is not required', ! preg_match( '/<textarea[^>]*\brequired\b/', $html ) );
	check( 'the comment is limited to 250', false !== strpos( $html, 'maxlength="250"' ) );
	check( 'the spam trap is there', false !== strpos( $html, Manoush_OR_Form::FIELD_TRAP ) );

	$f = form_fields( $html );
	check( 'order, key, timestamp and token travel with the form', isset( $f['manoush_order'], $f['manoush_key'], $f['manoush_or_nonce'], $f[ Manoush_OR_Form::FIELD_TS ] ) );
	check( 'the order is the right one', (int) $f['manoush_order'] === $o->get_id() );

	$owner_html = Manoush_OR_Compact::form_html( $o, '' );
	check( 'without a key, no key is in the form', false === strpos( $owner_html, 'manoush_key' ) );

	check( 'it posts to the standalone page when JavaScript is off', false !== strpos( $html, 'method="post"' ) && false !== strpos( $html, 'rate-order' ) );
	check( 'the order and its items are named', false !== strpos( $html, '#' . $o->get_order_number() ) );
} );

test( 'R07', 'The thank-you state and the Reviewed chip', function () {
	list( $o ) = spare_orders( 1 );

	check( 'no chip before a review', '' === Manoush_OR_Compact::reviewed_chip( $o ) );

	$id     = Manoush_OR_Review::create( $o, 4, 'Tasty <b>food</b>' );
	$o      = wc_get_order( $o->get_id() );
	$review = Manoush_OR_Review::get_for_order( $o );
	$html   = Manoush_OR_Compact::done_html( $o, $review, true );

	check( 'thank-you title', false !== strpos( $html, 'Thank you for your review' ) );
	check( 'the stars are shown', false !== strpos( $html, "\u{2605}\u{2605}\u{2605}\u{2605}\u{2606}" ) );
	check( 'the comment is shown, escaped', false !== strpos( $html, 'Tasty ' ) && false === strpos( $html, '<b>' ) );
	check( 'it says the team checks it first', false !== strpos( $html, 'approved' ) );

	$later = Manoush_OR_Compact::done_html( $o, $review, false );
	check( 'opened later: "already reviewed"', false !== strpos( $later, 'already reviewed' ) );

	$chip = Manoush_OR_Compact::reviewed_chip( $o );
	check( 'the chip shows the stars and "Reviewed"', false !== strpos( $chip, 'Reviewed' ) && false !== strpos( $chip, "\u{2605}\u{2605}\u{2605}\u{2605}" ) );

	$stars_only = Manoush_OR_Compact::done_html( $o, null, true, 3 );
	check( 'no review post: still thanks, with the rating sent', false !== strpos( $stars_only, "\u{2605}\u{2605}\u{2605}\u{2606}\u{2606}" ) );
} );

test( 'R08', 'The pop-up endpoints answer with JSON', function () {
	list( $o1 ) = spare_orders( 1 );
	$key        = $o1->get_order_key();

	// Asking for the form.
	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_form' ), array( 'order' => $o1->get_id(), 'key' => $key ) );
	check( 'the form is returned for the key', ! empty( $res['success'] ) && 'form' === $res['data']['state'] && false !== strpos( $res['data']['html'], 'data-mor-form' ), $res );

	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_form' ), array( 'order' => $o1->get_id(), 'key' => 'wrong' ) );
	check( 'a wrong key gets one generic message', empty( $res['success'] ) && ! empty( $res['data']['message'] ), $res );

	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_form' ), array( 'order' => 99999999, 'key' => 'x' ) );
	check( 'an order that does not exist gets the same message', empty( $res['success'] ) && ! empty( $res['data']['message'] ) );

	// Sending it.
	$html = Manoush_OR_Compact::form_html( $o1, $key );
	sleep( 3 );
	$post = array(
		'manoush_order'                  => $o1->get_id(),
		'manoush_key'                    => $key,
		Manoush_OR_Form::FIELD_RATING    => 5,
		Manoush_OR_Form::FIELD_COMMENT   => 'Great pizza',
		'manoush_or_nonce'               => form_fields( $html )['manoush_or_nonce'],
		Manoush_OR_Form::FIELD_TS        => form_fields( $html )[ Manoush_OR_Form::FIELD_TS ],
	);

	$none = $post;
	unset( $none[ Manoush_OR_Form::FIELD_RATING ] );
	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_submit' ), $none );
	check( 'no stars: an error message comes back', empty( $res['success'] ) && ! empty( $res['data']['message'] ), $res );

	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_submit' ), $post );
	check( 'a good review is saved and the thank-you comes back', ! empty( $res['success'] ) && 5 === (int) $res['data']['rating'] && false !== strpos( $res['data']['html'], 'Thank you for your review' ), $res );
	check( 'the review exists, Pending', null !== Manoush_OR_Review::get_for_order( wc_get_order( $o1->get_id() ) ) );

	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_submit' ), $post );
	check( 'sending it again does not make a second review', empty( $res['success'] ) );

	$res = call_ajax( array( 'Manoush_OR_Compact', 'ajax_form' ), array( 'order' => $o1->get_id(), 'key' => $key ) );
	check( 'asking again shows "already reviewed" instead of the form', ! empty( $res['success'] ) && 'done' === $res['data']['state'], $res );
} );

/* =============================================================================
 * Run
 * ========================================================================== */

$only = array_values( array_filter( array_slice( $argv, 1 ), static function ( $arg ) {
	return 0 === strpos( $arg, 'R' );
} ) );
$fail = 0;

foreach ( $T['tests'] as $id => $test ) {
	if ( $only && ! in_array( $id, $only, true ) ) {
		continue;
	}

	$T['current'] = array( 'id' => $id, 'checks' => 0, 'failures' => array() );

	try {
		call_user_func( $test['fn'] );
	} catch ( Throwable $e ) {
		$T['current']['failures'][] = 'threw ' . get_class( $e ) . ': ' . $e->getMessage() . ' at ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}

	$bad   = count( $T['current']['failures'] );
	$fail += $bad ? 1 : 0;
	printf( "%s %s  %s (%d checks)\n", $bad ? 'FAIL' : 'ok  ', $id, $test['name'], $T['current']['checks'] );

	foreach ( $T['current']['failures'] as $line ) {
		echo "      - $line\n";
	}

	cleanup(); // Each test starts clean.
}

echo $fail ? "\n$fail test(s) FAILED.\n" : "\nAll tests passed.\n";
exit( $fail ? 1 : 0 );
