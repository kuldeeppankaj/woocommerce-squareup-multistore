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
	check( 'the order number / item line and the "share your feedback" line are not shown', false === strpos( $html, 'mor-c__order' ) && false === strpos( $html, 'class="mor-c__sub"' ) && false === strpos( $html, 'Share your feedback about your order.' ) && false === strpos( $html, '#' . $o->get_order_number() ) );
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

test( 'R09', 'The inline section on the thank-you and order pages', function () {
	list( $reg ) = spare_orders( 1, true );
	$owner_id    = (int) $reg->get_customer_id();

	// Signed-in owner: the form, no key in it.
	wp_set_current_user( $owner_id );
	$html = Manoush_OR_Compact::inline( $reg );
	check( 'owner: the form is in the page', false !== strpos( $html, 'class="mor-inline"' ) && false !== strpos( $html, 'data-mor-form' ) );
	check( 'owner: no key is sent', false === strpos( $html, 'name="manoush_key"' ) );
	check( 'owner: the section can be linked to (#review)', false !== strpos( $html, 'id="review"' ) );

	// Not signed in (the page was reached with the order key): the key goes with the form.
	wp_set_current_user( 0 );
	$html = Manoush_OR_Compact::inline( $reg );
	check( 'visitor with the key: the key goes with the form', false !== strpos( $html, 'value="' . $reg->get_order_key() . '"' ) );

	$post = request_from( $html, 5 );
	check( 'what the form sends carries the order key', $reg->get_order_key() === $post['key'] );

	// Not picked up yet: nothing at all.
	$open = wc_get_orders( array( 'status' => 'processing', 'limit' => 1 ) );
	if ( $open ) {
		check( 'an order that is not picked up shows nothing', '' === Manoush_OR_Compact::inline( $open[0] ) );
	}

	// Reviewed: the customer's own review replaces the form.
	Manoush_OR_Review::create( $reg, 5, 'Lovely' );
	$reg  = wc_get_order( $reg->get_id() );
	$html = Manoush_OR_Compact::inline( $reg );
	check( 'reviewed: the form is gone and the review is shown', false === strpos( $html, 'data-mor-form' ) && false !== strpos( $html, 'Lovely' ) && false !== strpos( $html, 'mor-inline' ) );

	check( 'not an order: nothing', '' === Manoush_OR_Compact::inline( null ) );
} );

/** Pretend the current request is the Order Received page opened from a link. */
function open_link( $order_id, $key, $extra = array() ) {
	$_GET = array_merge( array( 'mor' => '1', 'key' => $key ), $extra );
	set_query_var( 'order-received', (int) $order_id );
}

function close_link() {
	$_GET = array();
	set_query_var( 'order-received', 0 );
}

test( 'R10', 'The email link: opens the thank-you page, no login, only for a picked-up order with the right key', function () {
	list( $o ) = spare_orders( 1, true );
	$key       = $o->get_order_key();

	$url = Manoush_OR_Link::url( $o, 4 );
	check( 'the link is the order\'s own thank-you page', false !== strpos( $url, '/order-received/' . $o->get_id() ) && false !== strpos( $url, 'key=' . $key ) );
	check( 'it carries the marker, the chosen star and the #review anchor', false !== strpos( $url, 'mor=1' ) && false !== strpos( $url, 'rating=4' ) && '#review' === substr( $url, -7 ) );
	check( 'no star: no rating in the link', false === strpos( Manoush_OR_Link::url( $o ), 'rating=' ) );
	check( 'a star out of range is dropped', false === strpos( Manoush_OR_Link::url( $o, 9 ), 'rating=' ) );
	check( 'the email uses it', false !== strpos( Manoush_OR_Request::review_url( $o, 2 ), 'rating=2' ) );

	wp_set_current_user( 0 );

	open_link( $o->get_id(), $key );
	check( 'valid link: recognised', $o->get_id() === ( Manoush_OR_Link::request_order() ? Manoush_OR_Link::request_order()->get_id() : 0 ) );
	check( 'valid link: the login prompt is skipped', false === Manoush_OR_Link::filter_known_shoppers( true ) );
	check( 'valid link: the email check is skipped for this order', false === Manoush_OR_Link::filter_email_check( true, $o, 'order-received' ) );
	check( 'valid link: not for another context', true === Manoush_OR_Link::filter_email_check( true, $o, 'order-pay' ) );
	check( 'valid link, visitor: the limited view', true === Manoush_OR_Link::is_limited_view( $o ) );

	$other = spare_orders( 2, true );
	$other = $other[1];
	check( 'valid link: the email check is NOT skipped for a different order', true === Manoush_OR_Link::filter_email_check( true, $other, 'order-received' ) );

	open_link( $o->get_id(), 'wc_order_wrong' );
	check( 'wrong key: not recognised, nothing skipped', null === Manoush_OR_Link::request_order() && true === Manoush_OR_Link::filter_known_shoppers( true ) && true === Manoush_OR_Link::filter_email_check( true, $o, 'order-received' ) );

	open_link( $o->get_id(), '' );
	check( 'no key: not recognised', null === Manoush_OR_Link::request_order() );

	$_GET = array( 'key' => $key );
	set_query_var( 'order-received', $o->get_id() );
	check( 'no marker: the normal checks stay', null === Manoush_OR_Link::request_order() && true === Manoush_OR_Link::filter_known_shoppers( true ) );

	$open = wc_get_orders( array( 'status' => 'processing', 'limit' => 1 ) );
	if ( $open ) {
		open_link( $open[0]->get_id(), $open[0]->get_order_key() );
		check( 'an order that is not picked up: the normal checks stay', null === Manoush_OR_Link::request_order() && true === Manoush_OR_Link::filter_known_shoppers( true ) );
	}

	// The signed-in owner passes WooCommerce's check anyway and gets the full page, not the limited one.
	wp_set_current_user( (int) $o->get_customer_id() );
	open_link( $o->get_id(), $key );
	check( 'signed-in owner: full page, not the limited view', false === Manoush_OR_Link::is_limited_view( $o ) );

	wp_set_current_user( 0 );
	close_link();
} );

test( 'R11', 'The limited view shows the form and the items, never the billing details', function () {
	list( $o ) = spare_orders( 1, true );
	wp_set_current_user( 0 );

	$html = Manoush_OR_Link::limited_html( $o );
	check( 'the form is there', false !== strpos( $html, 'data-mor-form' ) );
	check( 'the order is shown by its picture (photo of the first item), not by a text line', false !== strpos( $html, 'mor-c__media' ) && false === strpos( $html, 'class="mor-c__order"' ) );

	$private = array_filter( array( $o->get_billing_email(), $o->get_billing_phone(), $o->get_billing_address_1(), $o->get_billing_last_name(), $o->get_payment_method_title(), strip_tags( $o->get_formatted_order_total() ) ) );
	$leaked  = array();
	foreach ( $private as $p ) {
		if ( false !== stripos( $html, (string) $p ) ) {
			$leaked[] = $p;
		}
	}
	check( 'no email, phone, address, payment method or total in it', ! $leaked, $leaked );
	check( 'a link to the full order (which keeps the login check)', false !== strpos( $html, 'View your order details' ) );

	// A star picked in the email is pre-selected, and only that.
	$_GET = array( 'rating' => '4' );
	$with = Manoush_OR_Compact::inline( $o );
	check( 'rating=4 pre-selects four stars', (bool) preg_match( '/value="4"[^>]*checked/', $with ) && ! preg_match( '/value="5"[^>]*checked/', $with ) );
	check( 'the word for four stars is shown', false !== strpos( $with, 'Very good' ) );
	check( 'opening the link saved nothing', null === Manoush_OR_Review::get_for_order( wc_get_order( $o->get_id() ) ) );

	$_GET = array( 'rating' => '99' );
	check( 'a silly rating selects nothing', ! preg_match( '/value="\d"[^>]*checked/', Manoush_OR_Compact::inline( $o ) ) );
	$_GET = array();
} );

test( 'R12', 'The review email: five tappable stars and the button', function () {
	list( $o ) = spare_orders( 1, true );
	$emails    = WC()->mailer()->get_emails();
	$email     = $emails['Manoush_OR_Email_Request'];
	$email->object = $o;

	$html = wc_get_template_html(
		$email->template_html,
		array( 'order' => $o, 'review_url' => Manoush_OR_Request::review_url( $o ), 'email_heading' => 'How was your order?', 'additional_content' => '', 'sent_to_admin' => false, 'plain_text' => false, 'email' => $email ),
		'',
		$email->template_base
	);

	$all = true;
	for ( $i = 1; $i <= 5; $i++ ) {
		$all = $all && false !== strpos( $html, 'rating=' . $i );
	}
	check( 'five links, one per star', $all );
	check( 'the button is still there', false !== strpos( $html, 'Rate Your Order' ) );
	check( 'every link goes to the thank-you page', 0 === preg_match( '#href="[^"]*/rate-order/#', $html ) && false !== strpos( $html, '/order-received/' ) );

	$plain = wc_get_template_html(
		$email->template_plain,
		array( 'order' => $o, 'review_url' => Manoush_OR_Request::review_url( $o ), 'email_heading' => 'How was your order?', 'additional_content' => '', 'sent_to_admin' => false, 'plain_text' => true, 'email' => $email ),
		'',
		$email->template_base
	);
	check( 'the plain-text email has the thank-you page link', false !== strpos( $plain, '/order-received/' ) );
} );

test( 'R13', 'The standalone review page uses the compact form and still works without JavaScript', function () {
	list( $o ) = spare_orders( 1, false ); // A guest order: the key is the only proof.
	if ( ! $o ) {
		list( $o ) = spare_orders( 1 );
	}
	wp_set_current_user( 0 );
	$key = $o->get_order_key();

	$_GET = array( 'order' => $o->get_id(), 'key' => $key );
	$page = Manoush_OR_Form::render();
	check( 'the compact form is on the page', false !== strpos( $page, 'data-mor-form' ) && false !== strpos( $page, 'How was your experience?' ) );
	check( 'the old form is gone', false === strpos( $page, 'class="mor-form"' ) );

	// A plain post (no JavaScript) with no stars: the page comes back with the message and keeps what was typed.
	$f = form_fields( $page );
	sleep( 3 );
	$_POST = array(
		'manoush_or_submit'            => '1',
		'manoush_or_nonce'             => $f['manoush_or_nonce'],
		Manoush_OR_Form::FIELD_TS      => $f[ Manoush_OR_Form::FIELD_TS ],
		Manoush_OR_Form::FIELD_COMMENT => 'Nice and hot',
	);
	$res = Manoush_OR_Form::process_submission();
	check( 'no stars: refused with a message', empty( $res['done'] ) && ! empty( $res['errors'] ), $res );
	check( 'the typed comment is kept', 'Nice and hot' === $res['values']['comment'] );

	$_POST[ Manoush_OR_Form::FIELD_RATING ] = '5';
	$res = Manoush_OR_Form::process_submission();
	check( 'with stars: the review is saved', ! empty( $res['done'] ), $res );
	$_POST = array();

	$page = Manoush_OR_Form::render();
	check( 'afterwards the page shows the customer\'s own review', false !== strpos( $page, 'Nice and hot' ) && false === strpos( $page, 'data-mor-form' ) );

	$_GET = array( 'order' => $o->get_id(), 'key' => 'wrong' );
	check( 'a wrong key: one generic message', false !== strpos( Manoush_OR_Form::render(), 'not valid' ) );
	$_GET = array();
} );

test( 'R14', 'A cart is not lost when the review link is opened', function () {
	if ( ! function_exists( 'wc_load_cart' ) ) {
		check( 'WooCommerce cart available', false );
		return;
	}

	wc_load_cart();
	list( $o ) = spare_orders( 1, true );
	$added     = false;

	foreach ( wc_get_products( array( 'limit' => 15, 'status' => 'publish', 'return' => 'ids' ) ) as $pid ) {
		if ( WC()->cart->add_to_cart( $pid, 2 ) ) {
			$added = true;
			break;
		}
		wc_clear_notices();
	}

	if ( ! $added ) {
		echo "     (skipped: no product could be added to the cart here)\n";
		return;
	}

	WC()->cart->set_session();
	open_link( $o->get_id(), $o->get_order_key() );
	Manoush_OR_Link::save_cart( $o->get_id() );
	wc_empty_cart(); // What WooCommerce does when the thank-you page opens.
	check( 'WooCommerce emptied it', 0 === WC()->cart->get_cart_contents_count() );
	Manoush_OR_Link::restore_cart();
	check( 'it is back', 2 === WC()->cart->get_cart_contents_count() );

	WC()->cart->empty_cart( true );
	close_link();
	Manoush_OR_Link::restore_cart();
	check( 'nothing is restored when no link was opened', 0 === WC()->cart->get_cart_contents_count() );
} );

test( 'R15', 'The redesigned form: photo, title, counter, Cancel and Submit Review; the same for the thank-you state', function () {
	list( $o ) = spare_orders( 1 );
	$html      = Manoush_OR_Compact::form_html( $o, $o->get_order_key() );

	check( 'the title is there, with no line under it', false !== strpos( $html, 'How was your experience?' ) && false === strpos( $html, 'Share your feedback about your order.' ) );
	check( 'a picture column (photo or drawing), marked decorative', false !== strpos( $html, 'mor-c__media' ) && false !== strpos( $html, 'aria-hidden="true"' ) );
	check( 'it has either the first item photo or the drawing', false !== strpos( $html, '<img src=' ) || false !== strpos( $html, 'mor-c__media--art' ) );
	check( 'the placeholder asks what they enjoyed', false !== strpos( $html, 'What did you enjoy? Share your experience' ) );
	check( 'the counter starts at 0 / 250', 1 === preg_match( '/data-mor-count[^>]*>0 \/ 250</', $html ), substr( $html, strpos( $html, 'data-mor-count' ), 120 ) );
	check( 'Cancel and "Submit Review" are there', false !== strpos( $html, 'data-mor-cancel' ) && 1 === preg_match( '/data-mor-submit>Submit Review (&rarr;|→)</', $html ) );
	check( 'the note says approved reviews also show on the products', false !== strpos( $html, 'Approved reviews also show on the products in your order' ) );

	$typed = Manoush_OR_Compact::form_html( $o, '', array( 'comment' => 'Lovely food' ) );
	check( 'a typed comment is kept and counted (11 / 250)', false !== strpos( $typed, 'Lovely food' ) && 1 === preg_match( '/data-mor-count[^>]*>11 \/ 250</', $typed ) );

	// The picture shows "+N more" when the order has other items.
	$lines = count( $o->get_items( 'line_item' ) );
	check( 'a "+N more item(s)" tag appears exactly when the order has more than one item', ( $lines > 1 ) === ( false !== strpos( $html, 'mor-c__more' ) ), $lines );

	$review = get_post( Manoush_OR_Review::create( $o, 4, 'Great' ) );
	$done   = Manoush_OR_Compact::done_html( $o, $review, true );
	check( 'the thank-you state has the picture too, the title, the stars and the text', false !== strpos( $done, 'mor-c__media' ) && false !== strpos( $done, 'Thank you for your review!' ) && false !== strpos( $done, 'Great' ) );
	check( 'and the Done button is still only a pop-up button (class kept)', false !== strpos( $done, 'mor-c__done-btn' ) );
} );

test( 'R16', 'Thank-you page: after pickup the review replaces the progress bar and the heading changes; before it, the bar stays', function () {
	$render = static function ( $order ) {
		ob_start();
		wc_get_template( 'checkout/thankyou.php', array( 'order' => $order ) );
		return (string) ob_get_clean();
	};

	// A picked-up pickup order without a review (signed in as its owner, so the full page shows).
	$done = null;

	foreach ( wc_get_orders( array( 'status' => 'completed', 'limit' => 60, 'orderby' => 'ID', 'order' => 'DESC' ) ) as $o ) {
		if ( $o->get_customer_id() && '' !== (string) $o->get_meta( '_wqms_store_id' ) && ! $o->get_meta( Manoush_OR_Review::ORDER_META ) && null === Manoush_OR_Review::get_for_order( $o, true ) ) {
			$done = track( $o );
			break;
		}
	}

	if ( ! $done ) {
		echo "      (no picked-up pickup order of a registered customer without a review: skipped)\n";
		return;
	}

	wp_set_current_user( (int) $done->get_customer_id() );
	$html = $render( $done );

	check( 'completed: the heading says the order was delivered', false !== strpos( $html, 'Thank you, your order has been delivered!' ) && false === strpos( $html, 'your order is confirmed' ), substr( wp_strip_all_tags( $html ), 0, 120 ) );
	check( 'completed: no status panel and no progress bar', false === strpos( $html, 'manoush-steps' ) && false === strpos( $html, 'manoush-thankyou__status' ) );
	check( 'completed: the review form is there', false !== strpos( $html, 'data-mor-form' ) && false !== strpos( $html, 'How was your experience?' ) );

	$form = strpos( $html, 'mor-inline' );
	$meta = strpos( $html, 'manoush-thankyou__meta' );
	$grid = strpos( $html, 'manoush-thankyou__grid' );
	check( 'the review sits between the order summary row and the order cards', $meta > 0 && $form > $meta && $grid > $form, array( $meta, $form, $grid ) );
	check( 'it is printed once', 1 === substr_count( $html, 'data-mor-form' ) );
	check( 'the order details are still there', false !== strpos( $html, 'Order details' ) && false !== strpos( $html, 'Billing details' ) );
	check( 'the old Rate Your Order button is not on the page', false === strpos( $html, 'manoush_rate' ) && false === strpos( $html, 'mor-card__btn' ) );

	// After the customer reviews it, their own review shows in the same place.
	Manoush_OR_Review::create( $done, 5, 'Really good' );
	$html = $render( wc_get_order( $done->get_id() ) );
	check( 'reviewed: their review replaces the form, still in place of the progress bar', false === strpos( $html, 'data-mor-form' ) && false !== strpos( $html, 'Really good' ) && false === strpos( $html, 'manoush-steps' ) );
	check( 'the line under the heading invites feedback, not "picked up"', false !== strpos( $html, "We'd love to hear how it was" ) || false !== strpos( $html, 'We&#039;d love to hear how it was' ) || false !== strpos( $html, "We&rsquo;d love" ) );

	// An order still in progress keeps the old page: heading, status and progress bar, no review.
	$open = null;

	foreach ( wc_get_orders( array( 'status' => array( 'processing', 'prepared' ), 'limit' => 40 ) ) as $o ) {
		if ( '' !== (string) $o->get_meta( '_wqms_store_id' ) ) {
			$open = $o;
			break;
		}
	}

	if ( $open ) {
		wp_set_current_user( (int) $open->get_customer_id() );
		$html = $render( $open );
		check( 'in progress: the heading is the one for its stage, not the delivered one', false === strpos( $html, 'has been delivered' ) && false === strpos( $html, 'Thanks, your order is confirmed!' ) );
		check( 'in progress: the status and the progress bar show', false !== strpos( $html, 'manoush-steps' ) && false !== strpos( $html, 'manoush-thankyou__status' ) );
		check( 'in progress: no review section', false === strpos( $html, 'data-mor-form' ) && false === strpos( $html, 'mor-inline' ) );
	}

	wp_set_current_user( 0 );
} );

test( 'R17', 'The thank-you heading follows the order stage, like the progress bar', function () {
	$title = static function ( $status ) {
		$o = new WC_Order();
		$o->set_status( $status );
		return manoush_ty_title( $o );
	};

	check( 'waiting for payment: "we are confirming your order"', 'Thanks, we are confirming your order!' === $title( 'pending' ) && 'Thanks, we are confirming your order!' === $title( 'on-hold' ), array( $title( 'pending' ), $title( 'on-hold' ) ) );
	check( 'processing: "being prepared"', 'Thanks, your order is being prepared!' === $title( 'processing' ), $title( 'processing' ) );
	check( 'ready for pickup', 'Your order is ready for pickup!' === $title( 'prepared' ), $title( 'prepared' ) );
	check( 'picked up: "delivered"', 'Thank you, your order has been delivered!' === $title( 'completed' ), $title( 'completed' ) );
	check( 'no stage still says "is confirmed"', false === strpos( implode( ' ', array_map( $title, array( 'pending', 'on-hold', 'processing', 'prepared', 'completed' ) ) ), 'is confirmed' ) );

	// The heading is the one the page prints, and it matches the status text under it.
	$pairs = array( 'prepared' => 'Ready for pickup', 'processing' => 'Preparing' );
	foreach ( wc_get_orders( array( 'status' => array_keys( $pairs ), 'limit' => 40 ) ) as $o ) {
		if ( '' === (string) $o->get_meta( '_wqms_store_id' ) ) {
			continue;
		}

		wp_set_current_user( (int) $o->get_customer_id() );
		ob_start();
		wc_get_template( 'checkout/thankyou.php', array( 'order' => $o ) );
		$html = (string) ob_get_clean();
		wp_set_current_user( 0 );

		$want = manoush_ty_title( $o );
		check( 'order #' . $o->get_id() . ' (' . $o->get_status() . '): the page prints "' . $want . '"', false !== strpos( $html, esc_html( $want ) ) || false !== strpos( $html, str_replace( "'", '&#039;', esc_html( $want ) ) ), substr( wp_strip_all_tags( $html ), 0, 100 ) );
		check( '  and not the old fixed heading', false === strpos( $html, 'Thanks, your order is confirmed!' ) );
	}

	add_filter( 'manoush_ty_title', static function () { return 'Custom'; } );
	check( 'the heading can be changed with the manoush_ty_title filter', 'Custom' === $title( 'processing' ) );
	remove_all_filters( 'manoush_ty_title' );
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
