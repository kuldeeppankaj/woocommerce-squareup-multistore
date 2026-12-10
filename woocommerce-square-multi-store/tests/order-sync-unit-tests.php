<?php
/**
 * Unit tests: a WooCommerce order going to Square (normal pickup orders and catering orders).
 *
 * What this is
 * ------------
 * 20 tests of WQMS_Order_Sync (the code that sends a paid order to Square, builds what Square is sent, and applies what
 * Square sends back). Square is SIMULATED: every call to connect.squareup*.com is answered by a fake inside this file,
 * so nothing real is called, no credentials are needed and nothing is charged. A fake store with a fake token stands in
 * for a connected Square store.
 *
 * How to run (from the plugin folder, with the site's PHP):
 *
 *     php tests/order-sync-unit-tests.php            all tests
 *     php tests/order-sync-unit-tests.php T11        one test (or several: T11 T12)
 *     php tests/order-sync-unit-tests.php -v         also list every check that passed
 *
 * Environment variables (only if the defaults do not suit): WQMS_WP_LOAD (path to wp-load.php), WQMS_HOST (site host).
 *
 * Safety: it runs only from the command line. It creates its own WooCommerce orders and deletes them at the end; it
 * writes nothing else (settings, stores and Square are replaced for this run only, through filters). It sends no email.
 * Exit code: 0 when every test passes, 1 otherwise.
 *
 * See docs/ORDER-SYNC-UNIT-TESTS.md for what each test proves.
 *
 * @package WooCommerce_Square_Multi_Store
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 'This file runs from the command line only.' );
}

define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST']      = getenv( 'WQMS_HOST' ) ? getenv( 'WQMS_HOST' ) : 'manoshandco.test';
$_SERVER['REQUEST_URI']    = '/';
$_SERVER['REQUEST_SCHEME'] = 'http';

require getenv( 'WQMS_WP_LOAD' ) ? getenv( 'WQMS_WP_LOAD' ) : dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! class_exists( 'WQMS_Order_Sync' ) ) {
	exit( "The Square Multi-Store plugin is not active on this site.\n" );
}

/*
 * The fake store's fake token is stored the way the plugin stores real ones (encrypted), which needs an encryption key.
 * A site that has none (a fresh local site) gets a throwaway key for this run only: it is never saved anywhere, and a
 * site that has its own key keeps it. The plugin caches "no key" early, so that cache is cleared.
 */
if ( ! defined( 'WQMS_ENCRYPTION_KEY' ) ) {
	define( 'WQMS_ENCRYPTION_KEY', 'unit-test-only-key-not-a-secret-0123456789' );

	$wqms_cache = new ReflectionProperty( 'WQMS', 'key_cache' );
	$wqms_cache->setAccessible( true );
	$wqms_cache->setValue( null, null );
}

/* =============================================================================
 * Tiny test harness
 * ========================================================================== */

$T = array(
	'tests'   => array(),
	'current' => null,
	'results' => array(),
	'verbose' => in_array( '-v', $argv, true ),
	'orders'  => array(),
);

/**
 * Register a test.
 *
 * @param string   $id   Short ID, e.g. T01.
 * @param string   $name What it proves.
 * @param callable $fn   The test.
 */
function test( $id, $name, $fn ) {
	global $T;
	$T['tests'][ $id ] = array( 'name' => $name, 'fn' => $fn );
}

/**
 * One assertion inside the running test.
 *
 * @param string $label  What is being checked.
 * @param bool   $ok     Whether it holds.
 * @param mixed  $actual Shown when it does not.
 */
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

function skip_test( $reason ) {
	throw new WQMS_Test_Skip( $reason );
}

class WQMS_Test_Skip extends Exception {}

/* =============================================================================
 * Test settings, a fake store and a fake Square (all in memory, this run only)
 * ========================================================================== */

$GLOBALS['t_settings'] = array();

/**
 * Plugin settings for the next tests. Defaults: order sync on, linked orders on, receipt orders on.
 */
function settings( array $over = array() ) {
	// Receipt orders are off in the plugin (a filter, default false); the tests that cover them switch the filter on.
	$GLOBALS['t_receipts_on'] = ! isset( $over['catering_payment_receipts'] ) || 'yes' === $over['catering_payment_receipts'];
	unset( $over['catering_payment_receipts'] );

	$GLOBALS['t_settings'] = array_merge(
		array(
			'order_sync'                => 'yes',
			'order_sync_link'           => 'yes',
			'order_sync_customers'      => 'no',
			'order_sync_poll'           => 'no',
			'environment'               => 'sandbox',
			'sync_log'                  => 'no',
			'logging'                   => 'no',
		),
		$over
	);
	WQMS::flush_settings_cache();
}

add_filter(
	'pre_option_' . WQMS::SETTINGS_OPTION,
	function () {
		return array_merge( WQMS::default_settings(), $GLOBALS['t_settings'] );
	}
);

add_filter(
	'wqms_catering_receipts_enabled',
	function ( $on ) {
		return ! empty( $GLOBALS['t_receipts_on'] ) ? true : $on; // Untouched (the plugin's own default, off) when a test turns it off.
	}
);

const T_STORE    = 'test-store';
const T_LOCATION = 'LOC-TEST';
const T_TOKEN    = 'TEST_TOKEN';

/**
 * A connected fake store (sandbox), with an encrypted fake token. False when the site cannot encrypt.
 */
function fake_store_ready() {
	return WQMS::encryption_available() && T_TOKEN === WQMS::decrypt( WQMS::encrypt( T_TOKEN ) );
}

add_filter(
	'pre_option_' . WQMS_Store::OPTION,
	function () {
		return array(
			T_STORE => array(
				'name'        => 'Test Store',
				'enabled'     => true,
				'connections' => array(
					'sandbox' => array(
						'merchant_id'   => 'MERCHANT-TEST',
						'location_id'   => T_LOCATION,
						'access_token'  => fake_store_ready() ? WQMS::encrypt( T_TOKEN ) : '',
						'refresh_token' => '',
						'expires_at'    => time() + 20 * DAY_IN_SECONDS,
						'status'        => WQMS_Store::STATUS_CONNECTED,
					),
				),
			),
		);
	}
);

// No email leaves this script, and none is counted on.
add_filter( 'pre_wp_mail', '__return_true' );

$FAKE = array();

function fake_reset() {
	global $FAKE;
	$FAKE = array(
		'calls'  => array(),   // Every request Square received.
		'script' => array(),   // Answers to give instead of the default: array( match, code, data ).
		'orders' => array(),   // The fake Square's orders.
		'seq'    => 0,
		'total'  => null,      // Force the total of the next created order (minor units).
	);
}

fake_reset();

/**
 * Make the next request matching "METHOD /path" (a regex) get this answer instead of the default.
 */
function fake_answer( $match, $code, array $data, $times = 1 ) {
	global $FAKE;
	$FAKE['script'][] = array( 'match' => $match, 'code' => $code, 'data' => $data, 'times' => $times );
}

function fake_error( $match, $code, $category, $error_code, $detail ) {
	fake_answer( $match, $code, array( 'errors' => array( array( 'category' => $category, 'code' => $error_code, 'detail' => $detail ) ) ) );
}

/**
 * Requests the fake Square received, optionally only those matching "METHOD /path" (a regex).
 */
function fake_calls( $match = null ) {
	global $FAKE;

	return array_values(
		array_filter(
			$FAKE['calls'],
			function ( $call ) use ( $match ) {
				return null === $match || preg_match( '#^' . $match . '$#', $call['method'] . ' ' . $call['path'] );
			}
		)
	);
}

add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		global $FAKE;

		if ( false === strpos( $url, 'squareup' ) ) {
			return $pre;
		}

		$method = strtoupper( $args['method'] );
		$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
		$body   = isset( $args['body'] ) ? json_decode( $args['body'], true ) : array();
		$key    = $method . ' ' . $path;

		$FAKE['calls'][] = array(
			'method' => $method,
			'path'   => $path,
			'body'   => is_array( $body ) ? $body : array(),
			'auth'   => isset( $args['headers']['Authorization'] ) ? $args['headers']['Authorization'] : '',
		);

		$reply = function ( $code, $data ) {
			return array( 'headers' => array(), 'body' => wp_json_encode( $data ), 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array(), 'filename' => null );
		};

		foreach ( $FAKE['script'] as $i => $step ) {
			if ( $step['times'] > 0 && preg_match( '#^' . $step['match'] . '$#', $key ) ) {
				$FAKE['script'][ $i ]['times']--;

				return $reply( $step['code'], $step['data'] );
			}
		}

		// Create an order: Square answers with the order it made. Its total is the lines (or what a test forces).
		if ( 'POST /v2/orders' === $key ) {
			$order = isset( $body['order'] ) ? $body['order'] : array();
			$FAKE['seq']++;
			$id    = 'SQ' . $FAKE['seq'];
			$total = 0;

			foreach ( (array) ( $order['line_items'] ?? array() ) as $line ) {
				$total += (int) $line['base_price_money']['amount'] * (int) $line['quantity'];
			}

			$order['id']          = $id;
			$order['version']     = 1;
			$order['state']       = 'OPEN';
			$order['total_money'] = array( 'amount' => null !== $FAKE['total'] ? (int) $FAKE['total'] : $total, 'currency' => 'AUD' );

			foreach ( $order['fulfillments'] as $n => $f ) {
				$order['fulfillments'][ $n ]['uid'] = 'F' . $FAKE['seq'];
			}

			$FAKE['orders'][ $id ] = $order;

			return $reply( 200, array( 'order' => $order ) );
		}

		if ( preg_match( '#^/v2/orders/([^/]+)$#', $path, $m ) && isset( $FAKE['orders'][ $m[1] ] ) ) {
			if ( 'GET' === $method ) {
				return $reply( 200, array( 'order' => $FAKE['orders'][ $m[1] ] ) );
			}

			if ( 'PUT' === $method ) {
				$o = &$FAKE['orders'][ $m[1] ];
				$o['version']++;

				if ( ! empty( $body['order']['state'] ) ) {
					$o['state'] = $body['order']['state'];
				}

				return $reply( 200, array( 'order' => $o ) );
			}
		}

		return $reply( 404, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'NOT_FOUND', 'detail' => 'Not handled by the fake Square: ' . $key ) ) ) );
	},
	10,
	3
);

/* =============================================================================
 * Order builders (real WooCommerce orders, deleted at the end)
 * ========================================================================== */

/**
 * Make and save an order.
 *
 * Options: status, gateway, store (id or ''), items (array of array(name, qty, unit price ex tax)), tax_pct, tax_label,
 * tax_declared (false: the tax line has no rate, so Square's rate is worked out), discount (ex tax), fee, shipping,
 * phone, note, test (bool), catering (array: total of paid rows etc. see catering_order()), age (seconds).
 */
function make_order( array $a = array() ) {
	global $T;

	$a += array(
		'status'       => 'pending',
		'gateway'      => WQMS::GATEWAY_ID,
		'store'        => T_STORE,
		'items'        => array( array( 'Chicken Burger', 2, 10.00 ), array( 'Fries', 1, 4.50 ) ),
		'tax_pct'      => 10,
		'tax_label'    => 'GST',
		'tax_declared' => true,
		'discount'     => 0,
		'fee'          => 0,
		'shipping'     => 0,
		'first'        => 'Jane',
		'last'         => 'Tester',
		'email'        => 'jane.tester@example.com',
		'phone'        => '0412345678',
		'note'         => '',
		'test'         => false,
		'age'          => 60,
	);

	$o = new WC_Order();
	$o->set_currency( 'AUD' );
	$o->set_created_via( 'wqms-unit-test' );
	$o->set_payment_method( $a['gateway'] );
	$o->set_billing_first_name( $a['first'] );
	$o->set_billing_last_name( $a['last'] );
	$o->set_billing_email( $a['email'] );
	$o->set_billing_phone( $a['phone'] );
	$o->set_billing_country( 'AU' );
	$o->set_customer_note( $a['note'] );
	$o->set_date_created( time() - (int) $a['age'] );

	$subtotal = 0.0;

	foreach ( $a['items'] as $row ) {
		$line = (float) $row[1] * (float) $row[2];
		$item = new WC_Order_Item_Product();
		$item->set_name( $row[0] );
		$item->set_quantity( $row[1] );
		$item->set_subtotal( $line );
		$item->set_total( $line );
		$o->add_item( $item );
		$subtotal += $line;
	}

	$taxable = max( 0.0, $subtotal - (float) $a['discount'] );
	$tax     = round( $taxable * (float) $a['tax_pct'] / 100, 2 );

	if ( $tax > 0 ) {
		$t = new WC_Order_Item_Tax();
		$t->set_label( $a['tax_label'] );
		$t->set_rate_percent( $a['tax_declared'] ? (float) $a['tax_pct'] : 0 );
		$t->set_tax_total( $tax );
		$o->add_item( $t );
	}

	if ( $a['fee'] > 0 ) {
		$f = new WC_Order_Item_Fee();
		$f->set_name( 'Card fee' );
		$f->set_total( (float) $a['fee'] );
		$o->add_item( $f );
	}

	$o->set_discount_total( (float) $a['discount'] );
	$o->set_shipping_total( (float) $a['shipping'] );
	$o->set_total( round( $taxable + $tax + (float) $a['fee'] + (float) $a['shipping'], 2 ) );

	$o->update_meta_data( '_wqms_store_id', $a['store'] );
	$o->update_meta_data( '_wqms_environment', 'sandbox' );
	$o->update_meta_data( '_wqms_square_location_id', T_LOCATION );

	if ( $a['test'] ) {
		$o->update_meta_data( WQMS_Test_Mode::ORDER_META, '1' );
	}

	$o->set_status( $a['status'] );
	$o->save();

	$T['orders'][] = $o->get_id();

	return wc_get_order( $o->get_id() );
}

/**
 * A catering order: the normal builder, plus the catering markers, a deposit and a ledger of payments.
 *
 * Extra options: deposit (default half the total), payments (array of array(amount, status, receipt)), pickup_at (timestamp).
 */
function make_catering( array $a = array() ) {
	$a += array(
		'gateway'  => 'cod',
		'items'    => array( array( 'Party Platter', 2, 50.00 ) ), // 100 + 10 GST = 110.00
		'payments' => array(),
	);

	$deposit  = array_key_exists( 'deposit', $a ) ? $a['deposit'] : null;
	$payments = $a['payments'];
	$pickup   = isset( $a['pickup_at'] ) ? (int) $a['pickup_at'] : 0;

	unset( $a['deposit'], $a['payments'], $a['pickup_at'] );

	$o = make_order( $a );
	$o->update_meta_data( WQMS_Catering::META_FLAG, 'yes' );
	$o->update_meta_data( WQMS_Catering::META_REF, 'CAT-REF-' . $o->get_id() );
	$o->update_meta_data( WQMS_Catering_Admin::META_DEPOSIT, null === $deposit ? number_format( (float) $o->get_total() / 2, 2, '.', '' ) : $deposit );
	$o->update_meta_data( WQMS_Catering_Admin::META_APPROVED_AT, (string) time() ); // Locks the deposit at the saved figure.

	$rows = array();

	foreach ( $payments as $i => $p ) {
		$row = array(
			'amount' => (float) $p[0],
			'status' => $p[1],
			'method' => isset( $p[3] ) ? $p[3] : 'square',
			'id'     => 'PAY-' . $o->get_id() . '-' . $i,
			'kind'   => 0 === $i ? 'deposit' : 'balance',
			'time'   => time(),
			'user'   => 0,
		);

		if ( ! empty( $p[2] ) ) {
			$row['receipt'] = $p[2];
		}

		$rows[] = $row;
	}

	if ( $rows ) {
		$o->update_meta_data( WQMS_Catering_Payment::META_PAYMENTS, $rows );
	}

	if ( $pickup ) {
		$o->update_meta_data( WQMS_Catering_Pickup::META_AT, $pickup );
	}

	$o->save();

	return wc_get_order( $o->get_id() );
}

function payload( WC_Order $o ) {
	return WQMS_Order_Sync::build_order_payload( $o, T_LOCATION );
}

function number( WC_Order $o ) {
	return (string) $o->get_order_number();
}

function meta( WC_Order $o, $key ) {
	return (string) wc_get_order( $o->get_id() )->get_meta( $key, true );
}

function notes( WC_Order $o ) {
	return array_map(
		function ( $n ) {
			return wp_strip_all_tags( $n->content );
		},
		wc_get_order_notes( array( 'order_id' => $o->get_id(), 'limit' => 50 ) )
	);
}

function any_note_matches( WC_Order $o, $regex ) {
	foreach ( notes( $o ) as $n ) {
		if ( preg_match( $regex, $n ) ) {
			return true;
		}
	}

	return false;
}

function line( array $payload, $name ) {
	foreach ( $payload['line_items'] as $l ) {
		if ( 0 === strpos( $l['name'], $name ) ) {
			return $l;
		}
	}

	return null;
}

function pickup( array $payload ) {
	return $payload['fulfillments'][0]['pickup_details'];
}

function future_ts( $days = 3 ) {
	return time() + $days * DAY_IN_SECONDS;
}

/* The plugin's own hooks that would queue background jobs are not wanted while building test orders. */
remove_action( 'woocommerce_payment_complete', array( 'WQMS_Order_Sync', 'queue_push' ), 30 );
remove_action( 'woocommerce_order_status_changed', array( 'WQMS_Order_Sync', 'maybe_queue_status_push' ), 20 );

/* =============================================================================
 * NORMAL ORDERS (website order -> Square)
 * ========================================================================== */

test( 'T01', 'Which orders are sent to Square, and which are queued', function () {
	settings();

	$normal = make_order();
	check( 'a fresh order paid through the Square gateway, with a store, is expected in Square', WQMS_Order_Sync::expects_square_start( $normal ) );

	check( 'no store on the order: not synced', ! WQMS_Order_Sync::expects_square_start( make_order( array( 'store' => '' ) ) ) );
	check( 'paid some other way (not catering): not synced', ! WQMS_Order_Sync::expects_square_start( make_order( array( 'gateway' => 'cod' ) ) ) );
	check( 'placed three hours ago and never sent: not held back waiting for Square', ! WQMS_Order_Sync::expects_square_start( make_order( array( 'age' => 3 * HOUR_IN_SECONDS ) ) ) );

	settings( array( 'order_sync' => 'no' ) );
	check( 'sync switched off: not expected', ! WQMS_Order_Sync::expects_square_start( $normal ) );

	$in_square = make_order();
	$in_square->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQ-EXISTING' );
	$in_square->save();
	check( 'already in Square: still followed even with sync off', WQMS_Order_Sync::expects_square_start( wc_get_order( $in_square->get_id() ) ) );

	// Queueing: a job is queued only for an eligible, not-yet-sent order and only while sync is on.
	settings();
	$q = make_order();
	WQMS_Order_Sync::queue_push( $q->get_id() );
	check( 'an eligible order is queued (sync state pending)', 'pending' === meta( $q, WQMS_Order_Sync::META_SYNC_STATE ) );

	$q2 = make_order( array( 'store' => '' ) );
	WQMS_Order_Sync::queue_push( $q2->get_id() );
	check( 'an order without a store is not queued', '' === meta( $q2, WQMS_Order_Sync::META_SYNC_STATE ) );

	$q3 = make_order();
	$q3->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQ-EXISTING' );
	$q3->save();
	WQMS_Order_Sync::queue_push( $q3->get_id() );
	check( 'an order already in Square is not queued again', '' === meta( $q3, WQMS_Order_Sync::META_SYNC_STATE ) );

	settings( array( 'order_sync' => 'no' ) );
	$q4 = make_order();
	WQMS_Order_Sync::queue_push( $q4->get_id() );
	check( 'sync off: nothing is queued', '' === meta( $q4, WQMS_Order_Sync::META_SYNC_STATE ) );
	settings();
} );

test( 'T02', 'The Square order carries the right identifiers (location, reference, ticket name, source, metadata)', function () {
	settings();
	$o = make_order();
	$p = payload( $o );
	$n = number( $o );

	check( 'location is the store\'s Square location', T_LOCATION === $p['location_id'] );
	check( 'reference_id is the website order number', $n === $p['reference_id'], $p['reference_id'] );
	check( 'ticket name is "#N PAID ONLINE"', '#' . $n . ' PAID ONLINE' === $p['ticket_name'], $p['ticket_name'] );
	check( 'ticket name fits Square\'s 30 characters', mb_strlen( $p['ticket_name'] ) <= 30 );
	check( 'source shows as "Website"', 'Website' === $p['source']['name'] );
	check( 'metadata: order type is pickup', 'pickup' === $p['metadata']['wqms_order_type'] );
	check( 'metadata: marked paid online', 'yes' === $p['metadata']['wqms_paid_online'] );
	check( 'metadata: website order id and number', (string) $o->get_id() === $p['metadata']['wqms_order_id'] && $n === $p['metadata']['wqms_order_number'] );
	check( 'metadata: store id', T_STORE === $p['metadata']['wqms_store_id'] );
	check( 'metadata is within Square\'s 10-entry limit', count( $p['metadata'] ) <= 10 );
	check( 'no Square customer attached when customer sync is off', ! isset( $p['customer_id'] ) );
} );

test( 'T03', 'Line items: names, quantities and prices in cents; an uneven unit price is sent as one whole line', function () {
	settings();
	$o = make_order( array( 'items' => array( array( 'Chicken Burger', 2, 10.00 ), array( 'Fries', 1, 4.50 ), array( 'Cookie', 3, 10.00 / 3 ) ) ) );
	$p = payload( $o );

	check( 'one Square line per website line', 3 === count( $p['line_items'] ), count( $p['line_items'] ) );

	$burger = line( $p, 'Chicken Burger' );
	check( 'burger: quantity "2"', '2' === $burger['quantity'], $burger['quantity'] );
	check( 'burger: unit price is 1000 cents AUD', 1000 === $burger['base_price_money']['amount'] && 'AUD' === $burger['base_price_money']['currency'] );
	check( 'burger: shown as the "Regular" variation', 'Regular' === $burger['variation_name'] );

	$fries = line( $p, 'Fries' );
	check( 'fries: 450 cents', 450 === $fries['base_price_money']['amount'] );

	// 3 cookies for 10.00: 3.33 each would make 9.99, so the line is sent whole to keep Square\'s total exact.
	$cookie = line( $p, 'Cookie' );
	check( 'uneven price: sent as one whole line of quantity 1', '1' === $cookie['quantity'] && 1000 === $cookie['base_price_money']['amount'], $cookie );
	check( 'uneven price: the quantity stays visible in the name', false !== strpos( $cookie['name'], '× 3' ), $cookie['name'] );
} );

test( 'T04', 'Discounts are sent ex-tax as a fixed order discount', function () {
	settings();
	$with = payload( make_order( array( 'discount' => 2.00 ) ) );

	check( 'one discount', isset( $with['discounts'] ) && 1 === count( $with['discounts'] ) );
	check( 'it is a fixed amount of 200 cents', 'FIXED_AMOUNT' === $with['discounts'][0]['type'] && 200 === $with['discounts'][0]['amount_money']['amount'], $with['discounts'] ?? null );
	check( 'it applies to the whole order', 'ORDER' === $with['discounts'][0]['scope'] );
	check( 'no discount block when there is no discount', ! isset( payload( make_order() )['discounts'] ) );
} );

test( 'T05', 'Tax: the order\'s own rate goes to Square as additive tax; a missing rate is worked out', function () {
	settings();
	$declared = payload( make_order() );

	check( 'one tax', isset( $declared['taxes'] ) && 1 === count( $declared['taxes'] ) );
	check( 'rate 10 percent, named GST', '10' === $declared['taxes'][0]['percentage'] && 'GST' === $declared['taxes'][0]['name'], $declared['taxes'][0] ?? null );
	check( 'additive and applied to the order', 'ADDITIVE' === $declared['taxes'][0]['type'] && 'ORDER' === $declared['taxes'][0]['scope'] );

	// The tax line carries no rate: Square\'s rate is worked out from the amount (2.45 on 24.50 = 10).
	$worked = payload( make_order( array( 'tax_declared' => false ) ) );
	check( 'no declared rate: worked out as 10 percent', isset( $worked['taxes'] ) && '10' === $worked['taxes'][0]['percentage'], $worked['taxes'] ?? null );

	check( 'no tax lines: no tax block', ! isset( payload( make_order( array( 'tax_pct' => 0 ) ) )['taxes'] ) );
} );

test( 'T06', 'Fees and shipping are sent as service charges; zero ones are left out', function () {
	settings();
	$p = payload( make_order( array( 'fee' => 3.00, 'shipping' => 5.00 ) ) );

	check( 'two service charges', isset( $p['service_charges'] ) && 2 === count( $p['service_charges'] ), $p['service_charges'] ?? null );

	$by_name = array();

	foreach ( $p['service_charges'] ?? array() as $c ) {
		$by_name[ $c['name'] ] = $c;
	}

	check( 'card fee: 300 cents, untaxed, at the total phase', isset( $by_name['Card fee'] ) && 300 === $by_name['Card fee']['amount_money']['amount'] && 'TOTAL_PHASE' === $by_name['Card fee']['calculation_phase'] && false === $by_name['Card fee']['taxable'], $by_name['Card fee'] ?? null );
	check( 'shipping: 500 cents', isset( $by_name['Shipping'] ) && 500 === $by_name['Shipping']['amount_money']['amount'], $by_name['Shipping'] ?? null );
	check( 'nothing to charge: no service charges block', ! isset( payload( make_order() )['service_charges'] ) );
} );

test( 'T07', 'Pickup: the customer is the recipient, the phone is sent only when Square can read it', function () {
	settings();
	$o = make_order();
	$p = payload( $o );
	$f = $p['fulfillments'][0];

	check( 'a pickup, left New (PROPOSED) for the store to start', 'PICKUP' === $f['type'] && 'PROPOSED' === $f['state'] );
	check( 'ASAP pickup for a normal order', 'ASAP' === $f['pickup_details']['schedule_type'] && ! isset( $f['pickup_details']['pickup_at'] ) );
	check( 'recipient name', 'Jane Tester' === $f['pickup_details']['recipient']['display_name'] );
	check( 'recipient email', 'jane.tester@example.com' === $f['pickup_details']['recipient']['email_address'] );
	check( 'a local number becomes international (+61)', '+61412345678' === ( $f['pickup_details']['recipient']['phone_number'] ?? '' ), $f['pickup_details']['recipient'] );
	check( 'note says PAID ONLINE and names the order', 0 === strpos( $f['pickup_details']['note'], 'PAID ONLINE' ) && false !== strpos( $f['pickup_details']['note'], 'Website order ' . number( $o ) ), $f['pickup_details']['note'] );

	// A number Square would refuse must not reject the whole order: it goes in the note instead.
	$bad = payload( make_order( array( 'phone' => '12' ) ) );
	check( 'unreadable phone: not sent as a field', ! isset( pickup( $bad )['recipient']['phone_number'] ) );
	check( 'unreadable phone: kept in the note', false !== strpos( pickup( $bad )['note'], 'Phone: 12' ), pickup( $bad )['note'] );
} );

test( 'T08', 'The customer\'s own note reaches the pickup note and the 500-character limit holds', function () {
	settings();
	$short = pickup( payload( make_order( array( 'note' => '<b>No onions</b> please' ) ) ) )['note'];
	check( 'the customer note is added, with tags removed', false !== strpos( $short, 'CUSTOMER NOTE: No onions please' ), $short );

	$long = pickup( payload( make_order( array( 'note' => str_repeat( 'lots of words ', 200 ) ) ) ) )['note'];
	check( 'a very long note is cut to 500 characters or fewer', mb_strlen( $long ) <= 500, mb_strlen( $long ) );
	check( 'the fixed text stays whole when the note is cut', 0 === strpos( $long, 'PAID ONLINE' ) );
	check( 'an empty note adds nothing', false === strpos( pickup( payload( make_order() ) )['note'], 'CUSTOMER NOTE' ) );
} );

test( 'T09', 'Test-mode orders are marked [TEST] so they are never mistaken for real ones', function () {
	settings();
	$t = make_order( array( 'test' => true ) );
	$p = payload( $t );

	check( 'ticket name starts with [TEST]', 0 === strpos( $p['ticket_name'], '[TEST] #' ), $p['ticket_name'] );
	check( 'ticket name still fits 30 characters', mb_strlen( $p['ticket_name'] ) <= 30 );
	check( 'metadata says test mode', '1' === ( $p['metadata']['wqms_test_mode'] ?? '' ) );
	check( 'pickup note says TEST ORDER', 0 === strpos( pickup( $p )['note'], '[TEST ORDER]' ), pickup( $p )['note'] );

	$real = payload( make_order() );
	check( 'a real order has none of these markers', false === strpos( $real['ticket_name'], 'TEST' ) && ! isset( $real['metadata']['wqms_test_mode'] ) );
} );

test( 'T10', 'The idempotency key is stable per order, and the payload filter can adjust what is sent', function () {
	settings();
	$a = make_order();
	$b = make_order();

	$k1 = WQMS_Order_Sync::order_idempotency_key( $a );
	check( 'same order, same key (a retry cannot make a second Square order)', $k1 === WQMS_Order_Sync::order_idempotency_key( $a ) );
	check( 'different orders, different keys', $k1 !== WQMS_Order_Sync::order_idempotency_key( $b ) );
	check( 'key is at most 45 characters (Square\'s limit)', strlen( $k1 ) <= 45, strlen( $k1 ) );

	$filter = function ( $payload ) {
		$payload['ticket_name'] = 'CHANGED';

		return $payload;
	};
	add_filter( 'wqms_square_order_payload', $filter );
	check( 'the wqms_square_order_payload filter is applied', 'CHANGED' === payload( $a )['ticket_name'] );
	remove_filter( 'wqms_square_order_payload', $filter );
	check( 'and removing it restores the normal payload', 'CHANGED' !== payload( $a )['ticket_name'] );
} );

test( 'T11', 'Sending an order: Square receives the right request and the website records the Square order; a repeat sends nothing', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token (WQMS_ENCRYPTION_KEY), so the fake store cannot be connected' );
	}

	settings();
	fake_reset();
	$o = make_order( array( 'status' => 'processing' ) );
	global $FAKE;
	$FAKE['total'] = (int) round( (float) $o->get_total() * 100 );

	WQMS_Order_Sync::run_push( $o->get_id(), 1 );

	$posts = fake_calls( 'POST /v2/orders' );
	check( 'exactly one CreateOrder call', 1 === count( $posts ), count( $posts ) );
	check( 'it was made with the store\'s token', 'Bearer ' . T_TOKEN === $posts[0]['auth'], $posts[0]['auth'] );
	check( 'it carries the idempotency key', WQMS_Order_Sync::order_idempotency_key( $o ) === $posts[0]['body']['idempotency_key'] );
	check( 'it carries the built order', number( $o ) === $posts[0]['body']['order']['reference_id'] && T_LOCATION === $posts[0]['body']['order']['location_id'] );

	$fresh = wc_get_order( $o->get_id() );
	check( 'the Square order id is saved on the order', 'SQ1' === $fresh->get_meta( WQMS_Order_Sync::META_ORDER_ID, true ) );
	check( 'the Square order version is saved', '1' === (string) $fresh->get_meta( WQMS_Order_Sync::META_VERSION, true ) );
	check( 'the pickup state is saved as New (PROPOSED)', 'PROPOSED' === $fresh->get_meta( WQMS_Order_Sync::META_STATE, true ) );
	check( 'the pickup fulfilment id is saved', 'F1' === $fresh->get_meta( WQMS_Order_Sync::META_FULFILLMENT, true ) );
	check( 'sync state is "synced"', 'synced' === $fresh->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true ) );
	check( 'an order note says it was sent', any_note_matches( $o, '/Order sent to Square \(order SQ1\)/' ), notes( $o ) );
	check( 'the website status is untouched by sending', 'processing' === $fresh->get_status() );

	WQMS_Order_Sync::run_push( $o->get_id(), 1 );
	check( 'running it again sends nothing (no duplicate in Square)', 1 === count( fake_calls( 'POST /v2/orders' ) ) );
} );

test( 'T12', 'When Square refuses or is unreachable: failures are recorded, never lose the order, and the right ones retry', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	settings();

	// A normal refusal (HTTP 400): stop, say so, do not retry.
	fake_reset();
	$a = make_order();
	fake_error( 'POST /v2/orders', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'The order is not valid.' );
	WQMS_Order_Sync::run_push( $a->get_id(), 1 );
	check( '400: sync state is "failed"', 'failed' === meta( $a, WQMS_Order_Sync::META_SYNC_STATE ) );
	check( '400: Square\'s reason is saved', '' !== meta( $a, WQMS_Order_Sync::META_SYNC_ERROR ) );
	check( '400: no Square order id is recorded', '' === meta( $a, WQMS_Order_Sync::META_ORDER_ID ) );
	check( '400: an order note says it will not be retried automatically', any_note_matches( $a, '/will not be retried automatically/' ), notes( $a ) );

	// Square having a problem (HTTP 500): retry later.
	fake_reset();
	$b = make_order();
	fake_error( 'POST /v2/orders', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try again later.' );
	WQMS_Order_Sync::run_push( $b->get_id(), 1 );
	check( '500: sync state is "retrying"', 'retrying' === meta( $b, WQMS_Order_Sync::META_SYNC_STATE ), meta( $b, WQMS_Order_Sync::META_SYNC_STATE ) );
	check( '500: no Square order id is recorded', '' === meta( $b, WQMS_Order_Sync::META_ORDER_ID ) );

	// A token Square no longer accepts (HTTP 401): blocked until the store is reconnected.
	fake_reset();
	$c = make_order();
	fake_error( 'POST /v2/orders', 401, 'AUTHENTICATION_ERROR', 'UNAUTHORIZED', 'The token is not valid.' );
	WQMS_Order_Sync::run_push( $c->get_id(), 1 );
	check( '401: sync state is "blocked"', 'blocked' === meta( $c, WQMS_Order_Sync::META_SYNC_STATE ) );
	check( '401: an order note tells staff to reconnect the store', any_note_matches( $c, '/Reconnect this store/' ), notes( $c ) );

	// The store lost the orders permission.
	fake_reset();
	$d = make_order();
	fake_error( 'POST /v2/orders', 403, 'AUTHORIZATION_ERROR', 'INSUFFICIENT_SCOPES', 'Missing ORDERS_WRITE.' );
	WQMS_Order_Sync::run_push( $d->get_id(), 1 );
	check( 'missing permission: sync state is "blocked"', 'blocked' === meta( $d, WQMS_Order_Sync::META_SYNC_STATE ) );

	// An order whose store no longer exists never reaches Square.
	fake_reset();
	$e = make_order( array( 'store' => 'removed-store' ) );
	WQMS_Order_Sync::run_push( $e->get_id(), 1 );
	check( 'unknown store: Square is never called', 0 === count( fake_calls() ) );
	check( 'unknown store: not recorded as sent', '' === meta( $e, WQMS_Order_Sync::META_ORDER_ID ) );
} );

test( 'T13', 'Square drives the website status: In progress, Ready, Picked up; never backwards; echoes ignored', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	settings();
	fake_reset();
	global $FAKE;

	$o = make_order( array( 'status' => 'processing' ) );
	$o->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQP' );
	$o->update_meta_data( WQMS_Order_Sync::META_VERSION, 1 );
	$o->update_meta_data( WQMS_Order_Sync::META_STATE, 'PROPOSED' );
	$o->save();

	$set = function ( $state, $version ) use ( &$FAKE ) {
		$FAKE['orders']['SQP'] = array(
			'id'           => 'SQP',
			'version'      => $version,
			'state'        => 'OPEN',
			'fulfillments' => array( array( 'uid' => 'FP', 'type' => 'PICKUP', 'state' => $state ) ),
		);
	};
	$status = function () use ( $o ) {
		return wc_get_order( $o->get_id() )->get_status();
	};

	$set( 'RESERVED', 2 );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	check( 'In progress (RESERVED): the website stays Preparing (processing)', 'processing' === $status(), $status() );
	check( 'the pickup state is remembered', 'RESERVED' === meta( $o, WQMS_Order_Sync::META_STATE ) );

	$set( 'PREPARED', 3 );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	check( 'Ready (PREPARED): the website becomes Ready for pickup', WQMS_Order_Status::PREPARED === $status(), $status() );
	check( 'an order note says the status came from Square', any_note_matches( $o, '/Status updated from Square/' ) );

	$set( 'COMPLETED', 4 );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	check( 'Picked up (COMPLETED): the website becomes Completed', 'completed' === $status(), $status() );

	$set( 'RESERVED', 5 );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	check( 'a later, older state never moves the order backwards', 'completed' === $status(), $status() );

	$before = meta( $o, WQMS_Order_Sync::META_VERSION );
	$set( 'PREPARED', 5 );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	check( 'a version already applied is ignored as an echo', $before === meta( $o, WQMS_Order_Sync::META_VERSION ) && 'completed' === $status() );

	// New in Square (PROPOSED) changes nothing.
	$p = make_order( array( 'status' => 'processing' ) );
	$p->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQN' );
	$p->update_meta_data( WQMS_Order_Sync::META_VERSION, 1 );
	$p->save();
	$FAKE['orders']['SQN'] = array( 'id' => 'SQN', 'version' => 2, 'state' => 'OPEN', 'fulfillments' => array( array( 'uid' => 'FN', 'type' => 'PICKUP', 'state' => 'PROPOSED' ) ) );
	WQMS_Order_Sync::run_pull( $p->get_id(), 1 );
	check( 'still New (PROPOSED) in Square: the website status does not move', 'processing' === wc_get_order( $p->get_id() )->get_status() );
} );

test( 'T14', 'Cancelling in Square cancels the website order without refunding, and reactivating restores it', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	settings();
	fake_reset();
	global $FAKE;

	$o = make_order( array( 'status' => 'processing' ) );
	$o->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQC' );
	$o->update_meta_data( WQMS_Order_Sync::META_VERSION, 1 );
	$o->save();

	$FAKE['orders']['SQC'] = array( 'id' => 'SQC', 'version' => 2, 'state' => 'CANCELED', 'fulfillments' => array( array( 'uid' => 'FC', 'type' => 'PICKUP', 'state' => 'CANCELED' ) ) );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );

	$fresh = wc_get_order( $o->get_id() );
	check( 'the website order is cancelled', 'cancelled' === $fresh->get_status(), $fresh->get_status() );
	check( 'it is marked as cancelled by Square', '1' === (string) $fresh->get_meta( WQMS_Order_Sync::META_CANCELLED, true ) );
	check( 'the note warns that nothing was refunded', any_note_matches( $o, '/NOT been refunded/' ), notes( $o ) );
	check( 'no refund was created', 0 === count( $fresh->get_refunds() ) );

	$FAKE['orders']['SQC'] = array( 'id' => 'SQC', 'version' => 3, 'state' => 'OPEN', 'fulfillments' => array( array( 'uid' => 'FC', 'type' => 'PICKUP', 'state' => 'RESERVED' ) ) );
	WQMS_Order_Sync::run_pull( $o->get_id(), 1 );
	$back = wc_get_order( $o->get_id() );
	check( 'reactivated in Square: the website order is put back to Preparing', 'processing' === $back->get_status(), $back->get_status() );
	check( 'the cancelled marker is cleared', '' === (string) $back->get_meta( WQMS_Order_Sync::META_CANCELLED, true ) );

	// An order cancelled on the website is never "un-cancelled" by Square.
	$w = make_order( array( 'status' => 'cancelled' ) );
	$w->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQW' );
	$w->update_meta_data( WQMS_Order_Sync::META_VERSION, 1 );
	$w->save();
	$FAKE['orders']['SQW'] = array( 'id' => 'SQW', 'version' => 2, 'state' => 'OPEN', 'fulfillments' => array( array( 'uid' => 'FW', 'type' => 'PICKUP', 'state' => 'RESERVED' ) ) );
	WQMS_Order_Sync::run_pull( $w->get_id(), 1 );
	check( 'cancelled here (not by Square): Square does not reopen it', 'cancelled' === wc_get_order( $w->get_id() )->get_status() );
} );

/* =============================================================================
 * CATERING ORDERS (website catering order -> Square)
 * ========================================================================== */

test( 'T15', 'Catering: always synced when it has a store; the money figures sent to Square are right', function () {
	settings();

	$unpaid = make_catering();
	check( 'a catering order paid some other way (not the Square gateway) is still synced', WQMS_Order_Sync::expects_square_start( $unpaid ) );
	check( 'a catering order with no store is not', ! WQMS_Order_Sync::expects_square_start( make_catering( array( 'store' => '' ) ) ) );

	$p = payload( $unpaid );
	check( 'metadata: order type is catering', 'catering' === $p['metadata']['wqms_order_type'] );
	check( 'metadata: not marked "paid online" (it is only part paid)', ! isset( $p['metadata']['wqms_paid_online'] ) );
	check( 'metadata: total 110.00', '110.00' === $p['metadata']['wqms_total'], $p['metadata']['wqms_total'] );
	check( 'metadata: deposit 55.00', '55.00' === $p['metadata']['wqms_deposit'], $p['metadata']['wqms_deposit'] );
	check( 'metadata: nothing paid yet', '0.00' === $p['metadata']['wqms_paid_amount'] && 'unpaid' === $p['metadata']['wqms_payment_state'], $p['metadata'] );
	check( 'metadata stays within Square\'s 10 entries', count( $p['metadata'] ) <= 10, count( $p['metadata'] ) );

	// Part paid: a completed 55.00 payment counts; a pending and a failed one do not.
	$part = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ), array( 20.00, 'pending' ), array( 10.00, 'failed' ) ) ) );
	check( 'only completed payments are counted as paid', 55.0 === WQMS_Catering_Payment::paid_total( $part ), WQMS_Catering_Payment::paid_total( $part ) );
	check( 'the remaining balance is the total less what is paid', 55.0 === WQMS_Catering_Payment::remaining( $part ), WQMS_Catering_Payment::remaining( $part ) );
	check( 'only completed payments have receipt numbers listed', array( 'wHEa' ) === WQMS_Catering_Payment::receipt_numbers( $part ), WQMS_Catering_Payment::receipt_numbers( $part ) );
	check( 'metadata: part paid', 'part_paid' === payload( $part )['metadata']['wqms_payment_state'] && '55.00' === payload( $part )['metadata']['wqms_remaining_due'] );

	// Both payments carry the same receipt number: it is listed once.
	$dup = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ), array( 55.00, 'completed', 'wHEa' ) ) ) );
	check( 'the same receipt number is listed once', array( 'wHEa' ) === WQMS_Catering_Payment::receipt_numbers( $dup ) );

	$full = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ), array( 55.00, 'completed', 'Xy12' ) ) ) );
	check( 'metadata: paid in full', 'paid_in_full' === payload( $full )['metadata']['wqms_payment_state'] && '0.00' === payload( $full )['metadata']['wqms_remaining_due'] );
	check( 'two receipts, in the order paid', array( 'wHEa', 'Xy12' ) === WQMS_Catering_Payment::receipt_numbers( $full ) );
} );

test( 'T16', 'Catering ticket name: "[CATERING] #N", with the Square receipt number added, always within 30 characters', function () {
	settings();
	$n = function ( WC_Order $o ) {
		return WQMS_Order_Sync::catering_ticket_name( $o );
	};

	$none = make_catering();
	check( 'no receipt yet: "[CATERING] #N"', '[CATERING] #' . number( $none ) === $n( $none ), $n( $none ) );

	$rec = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	check( 'with a receipt: "[CATERING] #N RCPT wHEa"', '[CATERING] #' . number( $rec ) . ' RCPT wHEa' === $n( $rec ), $n( $rec ) );
	check( 'it fits 30 characters', mb_strlen( $n( $rec ) ) <= 30 );
	check( 'the same name is what the Square order is built with', $n( $rec ) === payload( $rec )['ticket_name'] );

	$test = make_catering( array( 'test' => true ) );
	check( 'test mode adds [TEST]', 0 === strpos( $n( $test ), '[CATERING] [TEST] #' ), $n( $test ) );

	// A long order number (a plugin that formats order numbers): the label is shortened but the receipt stays whole.
	$long_number = function () {
		return 'WEB-2026-00001234';
	};
	add_filter( 'woocommerce_order_number', $long_number );
	$long = $n( $rec );
	remove_filter( 'woocommerce_order_number', $long_number );
	check( 'a long order number: still within 30 characters', mb_strlen( $long ) <= 30, $long );
	check( 'a long order number: the receipt number is kept whole at the end', ' RCPT wHEa' === substr( $long, -10 ), $long );
} );

test( 'T17', 'Catering pickup note and booking: what is paid, what to collect, receipts, and the booked time', function () {
	settings();

	$part = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	$note = pickup( payload( $part ) )['note'];
	check( 'starts with [CATERING]', 0 === strpos( $note, '[CATERING]' ), $note );
	check( 'says what is paid and what to collect at pickup', (bool) preg_match( '/PAID \D*55\.00\. COLLECT \D*55\.00 AT PICKUP/', $note ), $note );
	check( 'lists the Square receipt', false !== strpos( $note, 'SQUARE RECEIPT wHEa.' ), $note );
	check( 'names the website order', false !== strpos( $note, 'Website order ' . number( $part ) . '.' ), $note );
	check( 'fits Square\'s 500 characters', mb_strlen( $note ) <= 500 );

	$full = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ), array( 55.00, 'completed', 'Xy12' ) ) ) );
	$fn   = pickup( payload( $full ) )['note'];
	check( 'paid in full: says PAID IN FULL and asks to collect nothing', false !== strpos( $fn, 'PAID IN FULL' ) && false === strpos( $fn, 'COLLECT' ), $fn );
	check( 'two receipts are both listed', false !== strpos( $fn, 'SQUARE RECEIPTS wHEa, Xy12.' ), $fn );

	// A booked pickup goes to Square as a scheduled pickup; with no booking it is ASAP.
	$at     = future_ts( 3 );
	$booked = make_catering( array( 'pickup_at' => $at ) );
	$bp     = pickup( payload( $booked ) );
	check( 'booked: schedule type SCHEDULED', 'SCHEDULED' === $bp['schedule_type'], $bp['schedule_type'] );
	check( 'booked: pickup time is the booked time in UTC', gmdate( 'Y-m-d\TH:i:s\Z', $at ) === $bp['pickup_at'], $bp['pickup_at'] ?? null );
	check( 'booked: preparation time of 24 hours', 'PT24H' === ( $bp['prep_time_duration'] ?? '' ), $bp['prep_time_duration'] ?? null );
	check( 'booked: the pickup time is also written in the note for staff', false !== strpos( $bp['note'], 'PICKUP ' ), $bp['note'] );

	// The note carries the store's clock time AND its timezone, so a Square screen set to another timezone cannot mislead staff.
	$expect = strtoupper( WQMS_Catering_Pickup::label( wc_get_order( $booked->get_id() ), false ) ) . ' ' . WQMS_Catering_Pickup::order_timezone_label( wc_get_order( $booked->get_id() ) ) . '.';
	check( 'booked: the note gives the time in the store timezone (AEDT/AEST)', false !== strpos( $bp['note'], 'PICKUP ' . $expect ) && (bool) preg_match( '/PICKUP [^.]* AE(D|S)T\./', $bp['note'] ), $bp['note'] );

	$unbooked = pickup( payload( make_catering() ) );
	check( 'not booked: ASAP, no time sent', 'ASAP' === $unbooked['schedule_type'] && ! isset( $unbooked['pickup_at'] ) );
} );

test( 'T18', 'Per-payment receipt order: one line for the amount paid, GST included, named for the catering order', function () {
	settings();
	$gst = function ( array $p ) {
		return $p['taxes'][0] ?? null;
	};

	// Upfront payment (the order is still Pending Payment).
	$up = make_catering();
	$p  = WQMS_Order_Sync::build_payment_order_payload( $up, T_LOCATION, 5500 );
	$n  = number( $up );

	check( 'ticket name: "[CATERING] #N UPFRONT"', '[CATERING] #' . $n . ' UPFRONT' === $p['ticket_name'], $p['ticket_name'] );
	check( 'ticket name fits 30 characters', mb_strlen( $p['ticket_name'] ) <= 30 );
	check( 'reference id: "N-UPFRONT"', $n . '-UPFRONT' === $p['reference_id'], $p['reference_id'] );
	check( 'a single line of quantity 1 for exactly 5500 cents', 1 === count( $p['line_items'] ) && '1' === $p['line_items'][0]['quantity'] && 5500 === $p['line_items'][0]['base_price_money']['amount'] );
	check( 'the line says it is the upfront payment, 50 percent of the order', false !== strpos( $p['line_items'][0]['name'], 'upfront payment (50% of the order)' ), $p['line_items'][0]['name'] );
	check( 'GST is shown as already included (so the total stays the payment)', $gst( $p ) && 'INCLUSIVE' === $gst( $p )['type'] && '10' === $gst( $p )['percentage'], $gst( $p ) );
	check( 'metadata: a catering payment, upfront', 'catering_payment' === $p['metadata']['wqms_order_type'] && 'upfront' === $p['metadata']['wqms_payment_kind'], $p['metadata'] );
	check( 'metadata: 55 still to pay after this', '55' === $p['metadata']['wqms_remaining_after'], $p['metadata']['wqms_remaining_after'] );
	check( 'a pickup for the customer so Square shows their name', 'PICKUP' === $p['fulfillments'][0]['type'] && 'Jane Tester' === $p['fulfillments'][0]['pickup_details']['recipient']['display_name'] );
	check( 'the note explains the payment and the order', false !== strpos( $p['line_items'][0]['note'], 'UPFRONT PAYMENT of' ) && false !== strpos( $p['line_items'][0]['note'], 'CATERING ORDER #' . $n ), $p['line_items'][0]['note'] );
	check( 'the note fits 500 characters', mb_strlen( $p['line_items'][0]['note'] ) <= 500 );

	// Balance payment that clears the order: the order is no longer Pending Payment (in memory only).
	$bal = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	$bal->set_status( 'processing' );
	$pf = WQMS_Order_Sync::build_payment_order_payload( $bal, T_LOCATION, 5500 );
	check( 'balance clearing the order: ticket "PAID IN FULL"', '[CATERING] #' . number( $bal ) . ' PAID IN FULL' === $pf['ticket_name'], $pf['ticket_name'] );
	check( 'balance clearing the order: kind is balance, nothing remaining', 'balance' === $pf['metadata']['wqms_payment_kind'] && '0' === $pf['metadata']['wqms_remaining_after'], $pf['metadata'] );
	check( 'balance clearing the order: the line says paid in full', false !== strpos( $pf['line_items'][0]['name'], 'balance payment, paid in full' ), $pf['line_items'][0]['name'] );

	// A smaller balance payment leaves something owing.
	$pp = WQMS_Order_Sync::build_payment_order_payload( $bal, T_LOCATION, 3000 );
	check( 'part of the balance: ticket "BALANCE" and 25 remaining', '[CATERING] #' . number( $bal ) . ' BALANCE' === $pp['ticket_name'] && '25' === $pp['metadata']['wqms_remaining_after'], array( $pp['ticket_name'], $pp['metadata']['wqms_remaining_after'] ) );
} );

test( 'T19', 'Creating the Square order for a catering payment: success is recorded; every failure falls back to paying without it', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	settings();
	$store      = WQMS_Store::get_store( T_STORE );
	$connection = WQMS_Store::get_connection( $store );
	$call       = function ( WC_Order $o, $minor = 5500 ) use ( $store, $connection ) {
		return WQMS_Order_Sync::create_payment_order( $o, $store, T_TOKEN, $connection, $minor );
	};

	// Success.
	fake_reset();
	$o  = make_catering();
	$id = $call( $o );
	check( 'returns the Square order id to pay against', 'SQ1' === $id, $id );
	$sent = fake_calls( 'POST /v2/orders' );
	check( 'one CreateOrder call for 5500 cents', 1 === count( $sent ) && 5500 === $sent[0]['body']['order']['line_items'][0]['base_price_money']['amount'] );
	$list = wc_get_order( $o->get_id() )->get_meta( '_wqms_payment_square_orders', true );
	check( 'the website remembers which Square order belongs to the payment', is_array( $list ) && 1 === count( $list ) && 'SQ1' === $list[0]['square_order_id'] && 5500 === $list[0]['amount'], $list );
	check( 'an order note says the receipt order was created', any_note_matches( $o, '/Square receipt order created/' ), notes( $o ) );

	// Square's total is not exactly the payment: it must not be used, and the unused order is cancelled.
	fake_reset();
	global $FAKE;
	$FAKE['total'] = 5400;
	$o2            = make_catering();
	check( 'a total that is not exactly the payment: not used', '' === $call( $o2 ) );
	check( 'the unused Square order is cancelled', count( fake_calls( 'PUT /v2/orders/SQ1' ) ) >= 1, $FAKE['calls'] );

	// Square refuses.
	fake_reset();
	fake_error( 'POST /v2/orders', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'Not valid.' );
	$o3 = make_catering();
	check( 'Square refuses: returns "" so the payment is made without it', '' === $call( $o3 ) );
	check( 'Square refuses: nothing is recorded', ! is_array( wc_get_order( $o3->get_id() )->get_meta( '_wqms_payment_square_orders', true ) ) );

	// Square unreachable.
	fake_reset();
	fake_error( 'POST /v2/orders', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Down.' );
	check( 'Square down: returns "" and does not throw', '' === $call( make_catering() ) );

	// Switched off, or nothing to pay: Square is not called at all.
	fake_reset();
	settings( array( 'catering_payment_receipts' => 'no' ) );
	check( 'receipt setting off: returns "" without calling Square', '' === $call( make_catering() ) && 0 === count( fake_calls() ) );

	settings( array( 'order_sync_link' => 'no' ) );
	check( 'linking off: returns "" without calling Square', '' === $call( make_catering() ) && 0 === count( fake_calls() ) );

	settings();
	check( 'an amount of zero: returns "" without calling Square', '' === $call( make_catering(), 0 ) && 0 === count( fake_calls() ) );
} );

test( 'T20', 'Sending a catering order: Square refusing the booked time still gets the order through, as a normal pickup', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	settings();
	fake_reset();
	global $FAKE;

	$o             = make_catering( array( 'pickup_at' => future_ts( 3 ), 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	$FAKE['total'] = 11000;
	fake_error( 'POST /v2/orders', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'pickup_at must be later than the preparation time.' );

	WQMS_Order_Sync::run_push( $o->get_id(), 1 );

	$posts = fake_calls( 'POST /v2/orders' );
	check( 'Square was asked twice', 2 === count( $posts ), count( $posts ) );
	check( 'first request: the booked (scheduled) pickup', 'SCHEDULED' === ( $posts[0]['body']['order']['fulfillments'][0]['pickup_details']['schedule_type'] ?? '' ) );
	check( 'second request: an ASAP pickup with no time', 'ASAP' === ( $posts[1]['body']['order']['fulfillments'][1 - 1]['pickup_details']['schedule_type'] ?? '' ) && ! isset( $posts[1]['body']['order']['fulfillments'][0]['pickup_details']['pickup_at'] ) );
	check( 'the second request uses a different idempotency key', $posts[0]['body']['idempotency_key'] !== $posts[1]['body']['idempotency_key'] );
	check( 'both carry the catering ticket name with the receipt', 0 === strpos( $posts[1]['body']['order']['ticket_name'], '[CATERING] #' ) && ' RCPT wHEa' === substr( $posts[1]['body']['order']['ticket_name'], -10 ) );

	$fresh = wc_get_order( $o->get_id() );
	check( 'the order is in Square after all', 'SQ1' === $fresh->get_meta( WQMS_Order_Sync::META_ORDER_ID, true ) && 'synced' === $fresh->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true ) );
	check( 'a note tells staff it went as a normal pickup', any_note_matches( $o, '/sent as a normal pickup/' ), notes( $o ) );

	// A refusal that is NOT about the pickup is not retried this way.
	fake_reset();
	$o2 = make_catering( array( 'pickup_at' => future_ts( 3 ) ) );
	fake_error( 'POST /v2/orders', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'The currency is not supported.' );
	WQMS_Order_Sync::run_push( $o2->get_id(), 1 );
	check( 'a refusal unrelated to the pickup is not resent without the schedule', 1 === count( fake_calls( 'POST /v2/orders' ) ) );
	check( 'it is recorded as failed', 'failed' === meta( $o2, WQMS_Order_Sync::META_SYNC_STATE ) );
} );

test( 'T21', 'Catering: no minimum order; under $300 pays everything online, from $300 the 25% upfront share applies', function () {
	settings( array( 'catering_prepay_enabled' => 'yes' ) );

	check( 'there is no minimum order any more', 0.0 === WQMS_Catering::min_order_total(), WQMS_Catering::min_order_total() );

	$cases = array(
		array( 0.01, true, 0.01 ),
		array( 110.00, true, 110.00 ),
		array( 299.99, true, 299.99 ),
		array( 300.00, false, 75.00 ),
		array( 301.00, false, 75.25 ),
		array( 1000.00, false, 250.00 ),
	);

	foreach ( $cases as $c ) {
		list( $total, $full, $upfront ) = $c;
		check( sprintf( '$%s: %s', $total, $full ? 'paid in full online' : '25% upfront' ), $full === WQMS_Catering_Prepay::pays_in_full( $total ), WQMS_Catering_Prepay::pays_in_full( $total ) );
		check( sprintf( '$%s: pay %s now', $total, $upfront ), abs( WQMS_Catering_Prepay::upfront_amount( $total ) - $upfront ) < 0.005, WQMS_Catering_Prepay::upfront_amount( $total ) );
	}

	check( 'nothing in the basket: nothing to pay', 0.0 === WQMS_Catering_Prepay::upfront_amount( 0 ) );

	$small = WQMS_Catering_Prepay::filter_quote( array( 'total' => 110.0 ) );
	check( 'quote under $300: full payment, nothing remaining', true === $small['prepay']['full'] && 0.0 === (float) $small['prepay']['remaining'] && abs( $small['prepay']['upfront'] - 110.0 ) < 0.005, $small );
	$big = WQMS_Catering_Prepay::filter_quote( array( 'total' => 400.0 ) );
	check( 'quote from $300: 25% now, the rest at pickup', false === $big['prepay']['full'] && abs( $big['prepay']['upfront'] - 100.0 ) < 0.005 && abs( $big['prepay']['remaining'] - 300.0 ) < 0.005, $big );

	// A basket under what used to be the minimum is no longer a problem in the quote.
	$products = WQMS_Catering::get_products();

	if ( $products ) {
		$first = reset( $products );
		$quote = WQMS_Catering::quote( array( $first->get_id() => 1 ) );
		check( 'a small basket has no minimum problem', true === $quote['minimum']['met'] && empty( array_filter( (array) $quote['problems'], static function ( $p ) { return false !== stripos( $p, 'minimum order' ); } ) ), $quote['problems'] );
	}
} );

test( 'T22', 'Catering prepay under $300: the first payment is the whole order and everything reads that way', function () {
	settings( array( 'catering_prepay_enabled' => 'yes' ) );

	$o = make_catering( array( 'status' => 'pending', 'deposit' => '110.00' ) ); // 110.00 total, the whole of it as the first payment.
	WQMS_Catering_Prepay::mark_order( $o );
	$o->save();
	$o = wc_get_order( $o->get_id() );

	check( 'it is recognised as paid by one full payment', true === WQMS_Catering_Prepay::is_full_payment_order( $o ) );
	check( 'the pay page asks for the whole total', abs( WQMS_Catering_Payment::amount_due( $o ) - 110.0 ) < 0.005, WQMS_Catering_Payment::amount_due( $o ) );

	$notice = WQMS_Catering_Prepay::filter_pay_notice( 'standard', $o, 110.0 );
	check( 'the pay notice says it is the full amount and nothing is left for pickup', false !== strpos( $notice, 'full amount' ) && false === strpos( $notice, 'remaining' ), $notice );

	ob_start();
	WQMS_Catering_Payment::render_choices( $o );
	$choices = ob_get_clean();
	check( 'the button just says Pay $110.00, not "upfront"', false !== strpos( $choices, 'Pay $110.00' ) && false === stripos( $choices, 'upfront' ), $choices );
	check( 'no "pay at the store" choice for a prepay order', false === strpos( $choices, 'I will pay at the store' ) );

	// The Square receipt order for this payment is named for what it is.
	$p = WQMS_Order_Sync::build_payment_order_payload( $o, T_LOCATION, 11000 );
	check( 'Square ticket: PAID IN FULL', false !== strpos( $p['ticket_name'], 'PAID IN FULL' ), $p['ticket_name'] );
	check( 'Square line: payment in full (not "upfront payment (100% ...)")', false !== strpos( $p['line_items'][0]['name'], 'payment in full' ) && false === strpos( $p['line_items'][0]['name'], 'upfront' ), $p['line_items'][0]['name'] );
	check( 'Square note says paid in full', false !== strpos( $p['line_items'][0]['note'], 'Paid in full.' ), $p['line_items'][0]['note'] );

	// Pay it.
	WQMS_Catering_Payment::record_payment( $o, 110.00, 'square', 'completed', 'PAYFULL' . $o->get_id(), false, array( 'receipt' => 'RFULL' ) );
	$o = wc_get_order( $o->get_id() );

	check( 'the order is confirmed (Preparing)', 'processing' === $o->get_status(), $o->get_status() );
	check( 'nothing remains', abs( WQMS_Catering_Payment::remaining( $o ) ) < 0.005, WQMS_Catering_Payment::remaining( $o ) );
	check( 'it is stamped paid in full', '' !== (string) $o->get_meta( WQMS_Catering_Payment::META_PAID_IN_FULL, true ) );
	check( 'the notes say it was paid in full online', any_note_matches( $o, '/paid in full online/' ), notes( $o ) );
	check( 'nothing more can be paid online', 0.0 === WQMS_Catering_Payment::amount_due( $o ) );
	check( 'no balance email was sent', '' === (string) $o->get_meta( WQMS_Catering_Payment::META_BALANCE_SENT, true ) );
	check( 'the Square note says PAID IN FULL', false !== strpos( WQMS_Order_Sync::catering_note( $o ), 'PAID IN FULL' ), WQMS_Order_Sync::catering_note( $o ) );

	// An order from $300 up is unchanged: 25% now, a balance after.
	$b = make_catering( array( 'status' => 'pending', 'items' => array( array( 'Big Platter', 4, 100.00 ) ), 'deposit' => '110.00' ) ); // 440 total.
	WQMS_Catering_Prepay::mark_order( $b );
	$b->save();
	$b = wc_get_order( $b->get_id() );
	check( 'a $440 order is not a full payment', false === WQMS_Catering_Prepay::is_full_payment_order( $b ) );
	check( 'its upfront rule is 25%', abs( WQMS_Catering_Prepay::upfront_amount( $b->get_total() ) - 110.0 ) < 0.005, WQMS_Catering_Prepay::upfront_amount( $b->get_total() ) );
	$bn = WQMS_Catering_Prepay::filter_pay_notice( 'standard', $b, 110.0 );
	check( 'its pay notice still says upfront and what remains', false !== strpos( $bn, 'upfront payment' ) && false !== strpos( $bn, 'remaining' ), $bn );
} );

test( 'T23', 'Catering prepay: the upfront-payment consent is asked for from $300 up, never under it, and is enforced on the server', function () {
	settings( array( 'catering_prepay_enabled' => 'yes' ) );

	foreach ( array( array( 0.01, false ), array( 110.0, false ), array( 299.99, false ), array( 300.0, true ), array( 528.0, true ), array( 0.0, false ) ) as $c ) {
		check( sprintf( '$%s: consent %s', $c[0], $c[1] ? 'asked for' : 'not asked for' ), $c[1] === WQMS_Catering_Prepay::consent_required( array( 'total' => $c[0] ) ), WQMS_Catering_Prepay::consent_required( array( 'total' => $c[0] ) ) );
	}

	settings( array( 'catering_prepay_enabled' => 'no' ) );
	check( 'prepay off: no consent asked for', false === WQMS_Catering_Prepay::consent_required( array( 'total' => 900.0 ) ) );
	settings( array( 'catering_prepay_enabled' => 'yes' ) );

	$stores = WQMS_Catering_Prepay::eligible_stores();

	if ( ! $stores ) {
		throw new WQMS_Test_Skip( 'no store can take catering orders here, so the submission check cannot be run' );
	}

	$store = (string) key( $stores );
	$old   = $_POST;

	$run = static function ( $total, $post ) use ( $store ) {
		$_POST = array_merge( array( 'store' => $store, 'expected' => (string) $total ), $post );
		return WQMS_Catering_Prepay::filter_submit_checks( null, array( 'total' => $total ), 'a@b.co' );
	};

	$r = $run( 528.0, array() );
	check( 'from $300, no tick: refused', is_wp_error( $r ) && 'wqms_no_consent' === $r->get_error_code(), $r );
	$r = $run( 528.0, array( 'consent' => '0' ) );
	check( 'from $300, consent 0: refused', is_wp_error( $r ) && 'wqms_no_consent' === $r->get_error_code(), $r );
	$r = $run( 528.0, array( 'consent' => '1' ) );
	check( 'from $300, ticked: accepted', ! is_wp_error( $r ), $r );
	$r = $run( 110.0, array() );
	check( 'under $300, no tick: accepted (nothing to agree to)', ! is_wp_error( $r ), $r );

	// The total moved since the review: not refused for the tick, so the form can show the new review with a fresh box.
	$_POST = array( 'store' => $store, 'expected' => '110.00' );
	$r     = WQMS_Catering_Prepay::filter_submit_checks( null, array( 'total' => 528.0 ), 'a@b.co' );
	check( 'the total changed since the review: the form is sent the new review instead of a refusal', ! is_wp_error( $r ), $r );

	$_POST = $old;
} );

test( 'T24', 'Catering pay page: the amount row says "Upfront payment" from $300 up and is left out under it (also no Remaining payment row on the order page); the note sits between the summary and the payment section', function () {
	settings( array( 'catering_prepay_enabled' => 'yes' ) );

	check( 'the note is printed between the order summary and the payment section', false !== has_action( 'woocommerce_pay_order_before_payment', array( 'WQMS_Catering_Payment', 'render_pay_notice' ) ) );
	check( 'and no longer above the whole form', false === has_action( 'before_woocommerce_pay_form', array( 'WQMS_Catering_Payment', 'render_pay_notice' ) ) );

	global $wp;
	$had = isset( $wp->query_vars['order-pay'] ) ? $wp->query_vars['order-pay'] : null;
	$wp->query_vars['order-pay'] = '1';

	$label = static function ( $order ) {
		$rows = WQMS_Catering_Payment::filter_pay_totals( array(), $order );
		return isset( $rows['wqms_due_now'] ) ? wp_strip_all_tags( $rows['wqms_due_now']['label'] ) : '(none)';
	};

	$small = make_catering( array( 'status' => 'pending', 'deposit' => '110.00' ) ); // 110.00 total, all of it now.
	WQMS_Catering_Prepay::mark_order( $small );
	$small->save();
	check( 'under $300 (the whole order is paid now): no extra amount row, the Total row says it', '(none)' === $label( $small ), $label( $small ) );

	$big = make_catering( array( 'status' => 'pending', 'deposit' => '27.50' ) ); // 110.00 total, a part now.
	WQMS_Catering_Prepay::mark_order( $big );
	$big->save();
	check( 'part of the order paid now: "Upfront payment:"', 'Upfront payment:' === $label( $big ), $label( $big ) );

	// The note is printed from the pay page's own URL (that hook passes no order).
	$wp->query_vars['order-pay'] = (string) $big->get_id();
	ob_start();
	do_action( 'woocommerce_pay_order_before_payment' );
	$printed = wp_strip_all_tags( (string) ob_get_clean() );
	check( 'the note is printed there with the upfront wording', false !== strpos( $printed, 'upfront payment of' ), $printed );

	$wp->query_vars['order-pay'] = (string) $small->get_id();
	ob_start();
	do_action( 'woocommerce_pay_order_before_payment' );
	$printed = wp_strip_all_tags( (string) ob_get_clean() );
	check( 'and with the full-amount wording under $300', false !== strpos( $printed, 'full amount' ), $printed );
	$wp->query_vars['order-pay'] = '1';

	// After the upfront payment the balance keeps the standard "Due now".
	WQMS_Catering_Payment::record_payment( $big, 27.50, 'square', 'completed', 'T24PAY' . $big->get_id() );
	$big = wc_get_order( $big->get_id() );
	check( 'the later balance keeps "Due now:"', 'Due now:' === $label( $big ), $label( $big ) );

	// The thank-you / order page rows (child theme): no "Remaining payment" when the first payment was the whole order.
	if ( function_exists( 'manoush_cat_summary_rows' ) ) {
		$keys = static function ( $order ) {
			return array_map( static function ( $r ) { return $r[0]; }, manoush_cat_summary_rows( $order ) );
		};

		WQMS_Catering_Payment::record_payment( $small, 110.00, 'square', 'completed', 'T24FULL' . $small->get_id() );
		$small = wc_get_order( $small->get_id() );
		check( 'under $300, paid: Payment row shown, no Remaining payment row', in_array( 'upfront', $keys( $small ), true ) && ! in_array( 'remaining', $keys( $small ), true ), $keys( $small ) );
		check( 'from $300 (a part paid): Remaining payment row still shown', in_array( 'remaining', $keys( $big ), true ), $keys( $big ) );
	}

	if ( null === $had ) {
		unset( $wp->query_vars['order-pay'] );
	} else {
		$wp->query_vars['order-pay'] = $had;
	}
} );

/* =============================================================================
 * Run
 * ========================================================================== */

$wanted = array_values( array_filter( array_slice( $argv, 1 ), function ( $a ) { return 0 === strpos( $a, 'T' ); } ) );
$pass   = 0;
$fail   = 0;
$skip   = 0;
$start  = microtime( true );

echo "\nOrder sync unit tests (Square is simulated; nothing real is called)\n";
echo str_repeat( '-', 72 ) . "\n";

foreach ( $T['tests'] as $id => $t ) {
	if ( $wanted && ! in_array( $id, $wanted, true ) ) {
		continue;
	}

	$T['current'] = array( 'checks' => 0, 'failures' => array() );
	$status       = 'PASS';
	$why          = '';

	try {
		call_user_func( $t['fn'] );
	} catch ( WQMS_Test_Skip $e ) {
		$status = 'SKIP';
		$why    = $e->getMessage();
	} catch ( Throwable $e ) {
		$status = 'FAIL';
		$T['current']['failures'][] = 'Exception ' . get_class( $e ) . ': ' . $e->getMessage() . ' at ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}

	if ( 'PASS' === $status && $T['current']['failures'] ) {
		$status = 'FAIL';
	}

	if ( 'PASS' === $status ) {
		$pass++;
	} elseif ( 'SKIP' === $status ) {
		$skip++;
	} else {
		$fail++;
	}

	printf( "%s  %s  %s%s\n", $status, $id, $t['name'], 'PASS' === $status || 'FAIL' === $status ? '  [' . $T['current']['checks'] . ' checks]' : '' );

	if ( $why ) {
		echo "      skipped: $why\n";
	}

	foreach ( $T['current']['failures'] as $f ) {
		echo "      FAILED: $f\n";
	}

	$T['results'][ $id ] = array( 'status' => $status, 'checks' => $T['current']['checks'] );
}

/* Clean up: the test orders, and any background job a test caused. */
foreach ( array_unique( $T['orders'] ) as $order_id ) {
	foreach ( array( array( WQMS_Order_Sync::HOOK_PUSH, array( $order_id, 1 ) ), array( WQMS_Order_Sync::HOOK_PUSH, array( $order_id, 2 ) ) ) as $job ) {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( $job[0], $job[1] );
		}

		wp_clear_scheduled_hook( $job[0], $job[1] );
	}

	delete_transient( 'wqms_sync_lock_' . md5( 'push_' . $order_id ) );
	delete_transient( 'wqms_sync_lock_' . md5( 'order_' . $order_id ) );

	$o = wc_get_order( $order_id );

	if ( $o ) {
		$o->delete( true );
	}
}

$total_checks = array_sum( array_column( $T['results'], 'checks' ) );

echo str_repeat( '-', 72 ) . "\n";
printf( "%d passed, %d failed, %d skipped, %d checks in %.1fs. Test orders created and deleted: %d.\n\n", $pass, $fail, $skip, $total_checks, microtime( true ) - $start, count( array_unique( $T['orders'] ) ) );

exit( $fail ? 1 : 0 );
