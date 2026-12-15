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

const T_STORE_B    = 'test-store-b';
const T_LOCATION_B = 'LOC-B';
const T_TOKEN_B    = 'TEST_TOKEN_B';
const T_MERCHANT_B = 'MERCHANT-B';

add_filter(
	'pre_option_' . WQMS_Store::OPTION,
	function () {
		$stores = array(
			T_STORE => array(
				'name'        => 'Test Store',
				'enabled'     => true,
				'catering_invoices' => ! empty( $GLOBALS['t_invoice_store'] ),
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

		// A second store (its own Square account: its own seller, location and token), only for the tests that ask for it.
		if ( ! empty( $GLOBALS['t_second_store'] ) ) {
			$stores[ T_STORE_B ] = array(
				'name'              => 'Test Store B',
				'enabled'           => true,
				'catering_invoices' => ! empty( $GLOBALS['t_invoice_store_b'] ),
				'connections'       => array(
					'sandbox' => array(
						'merchant_id'   => T_MERCHANT_B,
						'location_id'   => T_LOCATION_B,
						'access_token'  => fake_store_ready() ? WQMS::encrypt( T_TOKEN_B ) : '',
						'refresh_token' => '',
						'expires_at'    => time() + 20 * DAY_IN_SECONDS,
						'status'        => WQMS_Store::STATUS_CONNECTED,
					),
				),
			);
		}

		return $stores;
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
		'calc'     => false,   // true: work the total out like Square (discounts, then additive tax, then charges) and check versions.
		'invoices' => array(), // The fake Square's invoices.
		'payments' => array(), // Payments the fake Square can describe (receipts).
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

/** Square's total for an order object: discounts first, then additive tax on what is left, then service charges. */
function fake_total( array $order ) {
	$lines = 0;

	foreach ( (array) ( $order['line_items'] ?? array() ) as $line ) {
		$lines += (int) $line['base_price_money']['amount'] * (int) $line['quantity'];
	}

	$discount = 0;

	foreach ( (array) ( $order['discounts'] ?? array() ) as $d ) {
		$discount += (int) ( $d['amount_money']['amount'] ?? 0 );
	}

	$rate = 0.0;

	foreach ( (array) ( $order['taxes'] ?? array() ) as $t ) {
		if ( 'ADDITIVE' === ( $t['type'] ?? '' ) ) {
			$rate += (float) $t['percentage'] / 100;
		}
	}

	$charges = 0;

	foreach ( (array) ( $order['service_charges'] ?? array() ) as $c ) {
		$charges += (int) ( $c['amount_money']['amount'] ?? 0 );
	}

	return (int) round( max( 0, $lines - $discount ) * ( 1 + $rate ) ) + $charges;
}

/**
 * The invoice is paid in the fake Square: its status, the completed amount, the order closed and the payments on it.
 *
 * @param string     $invoice_id Invoice id.
 * @param array|null $tenders    null: one online card payment for the whole amount; array(): no payments listed; or tenders as Square lists them.
 * @param int|null   $amount     Completed amount (minor units); default the invoice's amount.
 * @param string     $status     Status to give the invoice.
 */
function fake_pay_invoice( $invoice_id, $tenders = null, $amount = null, $status = 'PAID' ) {
	global $FAKE;

	$inv    = &$FAKE['invoices'][ $invoice_id ];
	$amount = null === $amount ? (int) $inv['payment_requests'][0]['computed_amount_money']['amount'] : (int) $amount;
	$oid    = $inv['order_id'];

	$inv['status'] = $status;
	$inv['version']++;
	$inv['payment_requests'][0]['total_completed_amount_money'] = array( 'amount' => $amount, 'currency' => 'AUD' );

	if ( null === $tenders ) {
		$tenders = array( array( 'id' => 'TND1', 'type' => 'CARD', 'payment_id' => 'PAYX1', 'amount_money' => array( 'amount' => $amount, 'currency' => 'AUD' ), 'card_details' => array( 'entry_method' => 'KEYED' ) ) );
	}

	foreach ( $tenders as $t ) {
		if ( ! empty( $t['payment_id'] ) ) {
			$FAKE['payments'][ $t['payment_id'] ] = array( 'id' => $t['payment_id'], 'receipt_number' => 'rCpT' . substr( $t['payment_id'], -2 ), 'receipt_url' => 'https://squareupsandbox.com/receipt/preview/' . $t['payment_id'] );
		}
	}

	$FAKE['orders'][ $oid ]['state']   = 'COMPLETED';
	$FAKE['orders'][ $oid ]['tenders'] = $tenders;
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

			if ( $FAKE['calc'] ) {
				$total = fake_total( $order );
			}

			$order['id']          = $id;
			$order['version']     = 1;
			$order['state']       = 'OPEN';
			$order['total_money'] = array( 'amount' => null !== $FAKE['total'] ? (int) $FAKE['total'] : $total, 'currency' => 'AUD' );

			foreach ( (array) ( $order['fulfillments'] ?? array() ) as $n => $f ) {
				$order['fulfillments'][ $n ]['uid'] = 'F' . $FAKE['seq'];
			}

			$FAKE['orders'][ $id ] = $order;

			return $reply( 200, array( 'order' => $order ) );
		}

		// An outside (EXTERNAL) payment against an order: it must equal the order's total, and an invoiced order takes none.
		if ( 'POST /v2/payments' === $key ) {
			$oid = $body['order_id'] ?? '';

			if ( isset( $FAKE['orders'][ $oid ] ) && ! empty( $FAKE['orders'][ $oid ]['invoiced'] ) ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'BAD_REQUEST', 'detail' => 'You cannot pay an order that is associated with an invoice.' ) ) ) );
			}

			if ( isset( $FAKE['orders'][ $oid ] ) && (int) $body['amount_money']['amount'] !== (int) $FAKE['orders'][ $oid ]['total_money']['amount'] ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'ORDER_TOTAL_MISMATCH', 'detail' => 'The payment must equal the order total.' ) ) ) );
			}

			$FAKE['seq']++;
			$pid = 'EXT' . $FAKE['seq'];
			$FAKE['payments'][ $pid ] = array( 'id' => $pid, 'status' => empty( $body['autocomplete'] ) ? 'APPROVED' : 'COMPLETED', 'source_type' => $body['source_id'] ?? '', 'amount_money' => $body['amount_money'], 'order_id' => $oid, 'receipt_number' => 'rcpt' . $FAKE['seq'], 'receipt_url' => 'https://squareupsandbox.com/receipt/preview/' . $pid );

			return $reply( 200, array( 'payment' => $FAKE['payments'][ $pid ] ) );
		}

		// PayOrder: the order is paid; with a pickup it stays open until the pickup is completed.
		if ( 'POST' === $method && preg_match( '#^/v2/orders/([^/]+)/pay$#', $path, $pm ) && isset( $FAKE['orders'][ $pm[1] ] ) ) {
			$o = &$FAKE['orders'][ $pm[1] ];

			foreach ( (array) ( $body['payment_ids'] ?? array() ) as $pid ) {
				$o['tenders'][] = array( 'id' => 'TND-' . $pid, 'type' => 'OTHER', 'payment_id' => $pid, 'amount_money' => $FAKE['payments'][ $pid ]['amount_money'] ?? array() );
			}

			$o['net_amount_due_money'] = array( 'amount' => 0, 'currency' => 'AUD' );
			$o['version']++;

			if ( empty( $o['fulfillments'] ) ) {
				$o['state'] = 'COMPLETED';
			}

			return $reply( 200, array( 'order' => $o ) );
		}

		if ( preg_match( '#^/v2/orders/([^/]+)$#', $path, $m ) && isset( $FAKE['orders'][ $m[1] ] ) ) {
			if ( 'GET' === $method ) {
				return $reply( 200, array( 'order' => $FAKE['orders'][ $m[1] ] ) );
			}

			if ( 'PUT' === $method ) {
				$o = &$FAKE['orders'][ $m[1] ];

				if ( $FAKE['calc'] && isset( $body['order']['version'] ) && (int) $body['order']['version'] !== (int) $o['version'] ) {
					return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'VERSION_MISMATCH', 'detail' => 'Supplied version does not match.' ) ) ) );
				}

				$o['version']++;

				if ( ! empty( $body['order']['state'] ) ) {
					$o['state'] = $body['order']['state'];
				}

				foreach ( (array) ( $body['order']['discounts'] ?? array() ) as $d ) {
					$kept = array_filter( (array) ( $o['discounts'] ?? array() ), function ( $x ) use ( $d ) { return $x['uid'] !== $d['uid']; } );
					$o['discounts'] = array_values( array_merge( $kept, array( $d ) ) );
				}

				foreach ( (array) ( $body['fields_to_clear'] ?? array() ) as $field ) {
					if ( preg_match( '/^discounts\[(.+)\]$/', $field, $mm ) ) {
						$o['discounts'] = array_values( array_filter( (array) ( $o['discounts'] ?? array() ), function ( $x ) use ( $mm ) { return $x['uid'] !== $mm[1]; } ) );
					}
				}

				if ( $FAKE['calc'] ) {
					$o['total_money'] = array( 'amount' => fake_total( $o ), 'currency' => 'AUD' );
				}

				return $reply( 200, array( 'order' => $o ) );
			}
		}

		if ( 'GET' === $method && preg_match( '#^/v2/payments/([^/]+)$#', $path, $pm ) && isset( $FAKE['payments'][ $pm[1] ] ) ) {
			return $reply( 200, array( 'payment' => $FAKE['payments'][ $pm[1] ] ) );
		}

		if ( 'POST /v2/customers/search' === $key ) {
			return $reply( 200, array() );
		}

		if ( 'POST /v2/customers' === $key ) {
			return $reply( 200, array( 'customer' => array( 'id' => 'CUST-' . substr( md5( (string) ( $body['email_address'] ?? '' ) ), 0, 6 ) ) ) );
		}

		if ( 'POST /v2/invoices' === $key ) {
			$inv = $body['invoice'];
			$oid = $inv['order_id'] ?? '';

			if ( ! isset( $FAKE['orders'][ $oid ] ) || 'OPEN' !== $FAKE['orders'][ $oid ]['state'] ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'BAD_REQUEST', 'detail' => 'The order must be OPEN.' ) ) ) );
			}

			$inv['payment_requests'][0]['computed_amount_money'] = $FAKE['orders'][ $oid ]['total_money'];
			$FAKE['seq']++;
			$GLOBALS['t_invoice_seq'] = ( isset( $GLOBALS['t_invoice_seq'] ) ? $GLOBALS['t_invoice_seq'] : 0 ) + 1; // Square's ids are unique for good: so are these, across tests.
			$id  = 'INV' . $GLOBALS['t_invoice_seq'];
			$inv += array( 'id' => $id, 'version' => 0, 'status' => 'DRAFT' );
			$FAKE['invoices'][ $id ] = $inv;
			$FAKE['orders'][ $oid ]['invoiced'] = $id;

			return $reply( 200, array( 'invoice' => $inv ) );
		}

		if ( 'POST' === $method && preg_match( '#^/v2/invoices/([^/]+)/cancel$#', $path, $mm ) && isset( $FAKE['invoices'][ $mm[1] ] ) ) {
			$i = &$FAKE['invoices'][ $mm[1] ];

			if ( in_array( $i['status'], array( 'DRAFT', 'PAID', 'PARTIALLY_PAID', 'CANCELED' ), true ) ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'BAD_REQUEST', 'detail' => 'The invoice cannot be cancelled in status ' . $i['status'] . '.' ) ) ) );
			}

			if ( (int) ( $body['version'] ?? -1 ) !== (int) $i['version'] ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'VERSION_MISMATCH', 'detail' => 'Supplied version does not match.' ) ) ) );
			}

			$i['status'] = 'CANCELED';
			$i['version']++;
			$FAKE['orders'][ $i['order_id'] ]['state'] = 'CANCELED'; // Square cancels the order with the invoice.
			$FAKE['orders'][ $i['order_id'] ]['version']++;

			return $reply( 200, array( 'invoice' => $i ) );
		}

		if ( 'DELETE' === $method && preg_match( '#^/v2/invoices/([^/]+)$#', $path, $mm ) && isset( $FAKE['invoices'][ $mm[1] ] ) ) {
			if ( 'DRAFT' !== $FAKE['invoices'][ $mm[1] ]['status'] ) {
				return $reply( 400, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'BAD_REQUEST', 'detail' => 'Only a draft can be deleted.' ) ) ) );
			}

			unset( $FAKE['invoices'][ $mm[1] ] ); // The order stays open: Square does not touch it.

			return $reply( 200, array() );
		}

		if ( preg_match( '#^/v2/invoices/([^/]+)(/publish)?$#', $path, $mm ) && isset( $FAKE['invoices'][ $mm[1] ] ) ) {
			$i = &$FAKE['invoices'][ $mm[1] ];

			if ( 'POST' === $method && ! empty( $mm[2] ) ) {
				$i['status']     = 'UNPAID';
				$i['version']++;
				$i['public_url'] = 'https://app.squareupsandbox.com/pay-invoice/' . $mm[1];
			}

			return $reply( 200, array( 'invoice' => $i ) );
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
	$o->update_meta_data( '_wqms_square_location_id', T_STORE_B === $a['store'] ? T_LOCATION_B : T_LOCATION );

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
	check( 'says what is paid, and what to collect at pickup in a paragraph of its own at the end', (bool) preg_match( '/PAID \D*55\.00\. .*Website order \d+\.\n\nCOLLECT \D*55\.00 AT PICKUP\.$/s', $note ), $note );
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
 * CATERING INVOICES, FOUNDATION (Square invoice for a catering balance; see docs/SQUARE-INVOICE-POC-REPORT.md)
 * ========================================================================== */

function inv_on( $store = true, array $over = array() ) {
	$GLOBALS['t_invoice_store'] = $store;
	settings( array( 'catering_square_invoices' => 'yes' ) + $over );
}

function inv_off() {
	$GLOBALS['t_invoice_store'] = false;
}

test( 'T25', 'Catering invoices: off by default, and they need order sync', function () {
	inv_off();
	settings();
	check( 'the setting exists and defaults to no', 'no' === ( WQMS_Square_Invoice::get_form_fields()['catering_square_invoices']['default'] ?? '' ) );
	check( 'it is part of the gateway settings', isset( ( new WQMS_Gateway() )->get_form_fields()['catering_square_invoices'] ) );
	check( 'off out of the box', false === WQMS_Square_Invoice::is_enabled() );

	$o = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	check( 'so a catering order gets no invoice, and the reason is "off"', false === WQMS_Square_Invoice::should_invoice( $o ) && 'off' === WQMS_Square_Invoice::skip_reason( $o ) );

	inv_on( true, array( 'order_sync' => 'no' ) );
	check( 'switched on but order sync off: still off', false === WQMS_Square_Invoice::is_enabled() );

	inv_on();
	check( 'on with order sync: enabled', true === WQMS_Square_Invoice::is_enabled() );
	inv_off();
} );

test( 'T26', 'Catering invoices: which orders get one (only a catering order that still owes a balance, at a store that has it on)', function () {
	inv_on();
	$part = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) ); // 110.00 total, 55.00 paid.
	check( 'deposit paid, balance owed: yes', true === WQMS_Square_Invoice::should_invoice( $part ), WQMS_Square_Invoice::skip_reason( $part ) );
	check( 'the balance is 55.00', 55.0 === WQMS_Square_Invoice::balance_due( $part ) );

	$full = make_catering( array( 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	check( 'paid in full online: nothing owed, no invoice', 'nothing_owed' === WQMS_Square_Invoice::skip_reason( $full ) );

	$unpaid = make_catering( array( 'deposit' => '0.00' ) );
	check( 'no deposit at all (whole total owed): yes', true === WQMS_Square_Invoice::should_invoice( $unpaid ) );

	$pending = make_catering( array( 'payments' => array( array( 55.00, 'pending' ) ) ) );
	check( 'a payment that is only pending does not count as paid: the whole total is owed', 110.0 === WQMS_Square_Invoice::balance_due( $pending ) );

	$normal = make_order();
	check( 'a normal pickup order: never, reason "not_catering"', 'not_catering' === WQMS_Square_Invoice::skip_reason( $normal ) && false === WQMS_Square_Invoice::should_invoice( $normal ) );

	$nostore = make_catering( array( 'store' => '', 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	check( 'a catering order with no store: "no_store"', 'no_store' === WQMS_Square_Invoice::skip_reason( $nostore ) );

	$part->update_meta_data( WQMS_Square_Invoice::META_ID, 'INV-1' );
	check( 'an order that already has an invoice: "already"', 'already' === WQMS_Square_Invoice::skip_reason( $part ) && true === WQMS_Square_Invoice::has_invoice( $part ) );

	inv_on( false );
	$other = make_catering( array( 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	check( 'a store that has invoices switched off: "store_off"', 'store_off' === WQMS_Square_Invoice::skip_reason( $other ) );

	foreach ( array( 'off', 'not_catering', 'no_store', 'store_off', 'already', 'nothing_owed' ) as $code ) {
		check( "reason $code has a sentence", '' !== WQMS_Square_Invoice::describe_skip( $code ) );
	}

	inv_off();
} );

test( 'T27', 'Catering invoices: an order remembers its invoice (id, number, version, status, link) and clears an old error', function () {
	$o = make_catering();
	$o->update_meta_data( WQMS_Square_Invoice::META_ERROR, 'earlier failure' );
	WQMS_Square_Invoice::remember( $o, array( 'id' => 'inv:0-ABC', 'invoice_number' => 'WC-8251', 'version' => 1, 'status' => 'UNPAID', 'public_url' => 'https://app.squareupsandbox.com/pay-invoice/x' ) );
	$o->save();
	$o = wc_get_order( $o->get_id() );
	check( 'id, number, version, status, link are stored', 'inv:0-ABC' === $o->get_meta( WQMS_Square_Invoice::META_ID ) && 'WC-8251' === $o->get_meta( WQMS_Square_Invoice::META_NUMBER ) && '1' === $o->get_meta( WQMS_Square_Invoice::META_VERSION ) && 'UNPAID' === WQMS_Square_Invoice::status( $o ) && 0 === strpos( $o->get_meta( WQMS_Square_Invoice::META_URL ), 'https://app.squareupsandbox.com/' ) );
	check( 'the old error is cleared', '' === (string) $o->get_meta( WQMS_Square_Invoice::META_ERROR ) );
	check( 'status labels read as words', 'Unpaid' === WQMS_Square_Invoice::status_label( 'UNPAID' ) && 'Partially paid' === WQMS_Square_Invoice::status_label( 'PARTIALLY_PAID' ) && 'Canceled' === WQMS_Square_Invoice::status_label( 'CANCELED' ) && '' === WQMS_Square_Invoice::status_label( '' ) );
} );

test( 'T28', 'Catering invoices: the per-store switch is stored, defaults off and survives a save that does not mention it', function () {
	check( 'a new store has it off', false === WQMS_Store::default_store()['catering_invoices'] );

	$saved = null;
	add_filter(
		'pre_update_option_' . WQMS_Store::OPTION,
		$cb = function ( $new, $old ) use ( &$saved ) {
			$saved = $new;

			return $old; // The same as what is stored: WordPress writes nothing.
		},
		10,
		2
	);

	$GLOBALS['t_invoice_store'] = true;
	WQMS_Store::save_store( array( 'id' => T_STORE, 'name' => 'Test Store', 'enabled' => 1 ) );
	check( 'a save that does not mention it leaves it on', is_array( $saved ) && true === $saved[ T_STORE ]['catering_invoices'], $saved[ T_STORE ]['catering_invoices'] ?? null );

	$saved = null;
	WQMS_Store::save_store( array( 'id' => T_STORE, 'name' => 'Test Store', 'enabled' => 1, 'catering_invoices' => '' ) );
	check( 'a save that sends it unticked switches it off', is_array( $saved ) && false === $saved[ T_STORE ]['catering_invoices'] );

	$GLOBALS['t_invoice_store'] = false;
	$saved = null;
	WQMS_Store::save_store( array( 'id' => T_STORE, 'name' => 'Test Store', 'enabled' => 1, 'catering_invoices' => '1' ) );
	check( 'ticked switches it on', is_array( $saved ) && true === $saved[ T_STORE ]['catering_invoices'] );

	remove_filter( 'pre_update_option_' . WQMS_Store::OPTION, $cb, 10 );
	inv_off();
} );

test( 'T29', 'Catering invoices: the invoice permissions are asked for only while on, and the usual list is untouched', function () {
	$usual = WQMS_OAuth::get_scopes();
	inv_off();
	settings();
	check( 'off: a connection asks for the usual permissions only', $usual === WQMS_OAuth::authorization_scopes() );
	inv_on();
	$asked = WQMS_OAuth::authorization_scopes();
	check( 'on: it also asks for INVOICES_READ and INVOICES_WRITE', ! array_diff( WQMS_OAuth::invoice_scopes(), $asked ) && ! array_diff( $usual, $asked ), $asked );
	check( 'the health-check list is unchanged (no invoice permission in it)', ! array_intersect( WQMS_OAuth::invoice_scopes(), WQMS_OAuth::get_scopes() ) );
	inv_off();
} );

test( 'T30', 'Catering invoices: a store is ready only when on and Square has granted the invoice permissions', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'needs encryption available' );
	}

	$token_key = static function () {
		delete_transient( 'wqms_scopes_' . md5( T_STORE . '|sandbox|' . T_TOKEN ) );
	};

	inv_on();
	$token_key();
	fake_answer( 'POST /oauth2/token/status', 200, array( 'scopes' => array( 'ORDERS_READ', 'ORDERS_WRITE', 'INVOICES_READ', 'INVOICES_WRITE' ) ) );
	check( 'granted: nothing missing, ready', array() === WQMS_Square_Invoice::missing_scopes( T_STORE ) );
	$token_key();
	fake_answer( 'POST /oauth2/token/status', 200, array( 'scopes' => array( 'ORDERS_READ', 'ORDERS_WRITE', 'INVOICES_READ', 'INVOICES_WRITE' ) ) );
	check( 'store_ready is true', true === WQMS_Square_Invoice::store_ready( T_STORE ) );

	$token_key();
	fake_answer( 'POST /oauth2/token/status', 200, array( 'scopes' => array( 'ORDERS_READ', 'ORDERS_WRITE' ) ) );
	check( 'not granted: both named as missing', array( 'INVOICES_READ', 'INVOICES_WRITE' ) === WQMS_Square_Invoice::missing_scopes( T_STORE ) );
	$token_key();
	fake_answer( 'POST /oauth2/token/status', 200, array( 'scopes' => array( 'ORDERS_READ' ) ) );
	check( 'and the store is not ready', false === WQMS_Square_Invoice::store_ready( T_STORE ) );

	$token_key();
	fake_error( 'POST /oauth2/token/status', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'down' );
	check( 'Square cannot be asked: null, and not ready (never a guess)', null === WQMS_Square_Invoice::missing_scopes( T_STORE ) );
	$token_key();
	fake_error( 'POST /oauth2/token/status', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'down' );
	check( 'not ready when Square cannot be asked', false === WQMS_Square_Invoice::store_ready( T_STORE ) );

	inv_off();
	$token_key();
} );

test( 'T31', 'Catering invoices: invoice webhook events are listed only while on, and change nothing on an order', function () {
	inv_off();
	settings();
	check( 'off: the invoice events are not in the list to subscribe to', ! isset( WQMS_Webhooks::get_events()['invoice.payment_made'] ) );

	inv_on();
	$events = WQMS_Webhooks::get_events();
	check( 'on: all eight are listed', 8 === count( array_intersect_key( $events, WQMS_Square_Invoice::EVENTS ) ), array_keys( $events ) );
	check( 'the usual events are still there', isset( $events['payment.updated'], $events['order.updated'], $events['location.updated'] ) );

	$o = make_catering( array( 'status' => 'processing', 'payments' => array( array( 55.00, 'completed', 'wHEa' ) ) ) );
	WQMS_Square_Invoice::remember( $o, array( 'id' => 'inv:0-ABC', 'invoice_number' => 'WC-1', 'version' => 1, 'status' => 'UNPAID' ) );
	$o->save();
	$before = array( $o->get_status(), WQMS_Catering_Payment::paid_total( $o ), $o->get_meta( WQMS_Square_Invoice::META_STATUS ) );
	$writes = function () {
		return count( fake_calls( 'POST .*' ) ) + count( fake_calls( 'PUT .*' ) ) + count( fake_calls( 'DELETE .*' ) );
	};
	$calls  = $writes();

	WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => 'inv:0-ABC', 'invoice_number' => 'WC-1', 'status' => 'PAID' ) ), 'MERCHANT-TEST' );
	WQMS_Square_Invoice::handle_event( 'invoice.canceled', array( 'invoice' => array( 'id' => 'inv:0-ABC', 'status' => 'CANCELED' ) ), 'MERCHANT-TEST' );
	WQMS_Square_Invoice::handle_event( 'invoice.deleted', array(), 'MERCHANT-TEST' );
	$o = wc_get_order( $o->get_id() );
	check( 'a paid or cancelled invoice event does not change the order (status, payments, stored invoice status)', $before === array( $o->get_status(), WQMS_Catering_Payment::paid_total( $o ), $o->get_meta( WQMS_Square_Invoice::META_STATUS ) ), $before );
	check( 'and it changes nothing in Square (the notice is only checked by reading the invoice)', $writes() === $calls, $writes() - $calls );

	check( 'an event that is not an invoice event is ignored', null === WQMS_Square_Invoice::handle_event( 'order.updated', array(), 'MERCHANT-TEST' ) );
	inv_off();
} );

/* =============================================================================
 * CATERING INVOICES, CREATING THE INVOICE (job, deposit discount line, customer, publish, failures)
 * ========================================================================== */

/**
 * A catering order already in Square: 110.00 total (100 + 10 GST), a completed 27.50 deposit, pickup in 5 days.
 * The fake Square works totals out like Square does (discount first, then tax).
 */
function inv_order( array $a = array() ) {
	global $FAKE;

	$FAKE['calc'] = true;
	$o            = make_catering( $a + array( 'status' => 'processing', 'deposit' => '27.50', 'pickup_at' => future_ts( 5 ), 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	WQMS_Order_Sync::run_push( $o->get_id(), 1 );

	return wc_get_order( $o->get_id() );
}

function inv_scopes( $scopes = array( 'ORDERS_READ', 'ORDERS_WRITE', 'INVOICES_READ', 'INVOICES_WRITE' ) ) {
	delete_transient( 'wqms_scopes_' . md5( T_STORE . '|sandbox|' . T_TOKEN ) );
	fake_answer( 'POST /oauth2/token/status', 200, array( 'scopes' => $scopes ) );
}

function inv_calls_that_change_square() {
	return count( fake_calls( 'PUT /v2/orders/.+' ) ) + count( fake_calls( 'POST /v2/invoices.*' ) ) + count( fake_calls( 'POST /v2/customers' ) ) + count( fake_calls( 'POST /v2/orders' ) ) + count( fake_calls( 'POST /v2/payments' ) ) + count( fake_calls( 'POST /v2/orders/.+/pay' ) );
}

/** The Square order an order's invoice is on (its own balance order). */
function inv_sq_id( WC_Order $o ) {
	return (string) wc_get_order( $o->get_id() )->get_meta( WQMS_Square_Invoice::META_BALANCE_ORDER );
}

test( 'T32', 'Catering invoice: the deposit shows as a discount line, the invoice is for the balance only, silent, due on pickup day, then published', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	inv_on();
	$o = inv_order();
	check( 'the order is in Square at the full 110.00', 'SQ1' === meta( $o, WQMS_Order_Sync::META_ORDER_ID ) && 11000 === $GLOBALS['FAKE']['orders']['SQ1']['total_money']['amount'] );

	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );

	global $FAKE;
	$ticket = $FAKE['orders']['SQ1'];
	$bal_id = inv_sq_id( $o );
	$bal    = $FAKE['orders'][ $bal_id ] ?? array();
	check( 'a separate balance order was made for the invoice', '' !== $bal_id && 'SQ1' !== $bal_id && ! empty( $bal ) );

	check( 'the pickup ticket shows the balance as one discount line, so it totals the deposit (27.50) within a few cents', 1 === count( $ticket['discounts'] ?? array() ) && 'wqms-balance-due' === $ticket['discounts'][0]['uid'] && abs( $ticket['total_money']['amount'] - 2750 ) <= 5, $ticket['discounts'] ?? null );
	check( 'the ticket is settled by the deposit as one outside payment that is not charged anywhere', 1 === count( fake_calls( 'POST /v2/payments' ) ) && 'EXTERNAL' === fake_calls( 'POST /v2/payments' )[0]['body']['source_id'] && false === fake_calls( 'POST /v2/payments' )[0]['body']['autocomplete'] && 'SQ1' === fake_calls( 'POST /v2/payments' )[0]['body']['order_id'] && 1 === count( fake_calls( 'POST /v2/orders/SQ1/pay' ) ) );
	check( 'and keeps its pickup, so the store moves it along in Square', ! empty( $ticket['fulfillments'] ) && 'OPEN' === $ticket['state'] && 0 === (int) $ticket['net_amount_due_money']['amount'] );

	check( 'the balance order has no pickup and one discount line for the deposit, with the order number in its name', empty( $bal['fulfillments'] ) && 1 === count( $bal['discounts'] ?? array() ) && 'wqms-deposit-credit' === $bal['discounts'][0]['uid'] && false !== strpos( $bal['discounts'][0]['name'], '#' . number( $o ) ), $bal['discounts'] ?? null );
	check( 'it totals the balance (82.50) within a few cents', abs( $bal['total_money']['amount'] - 8250 ) <= 5, $bal['total_money']['amount'] );
	check( 'nothing was paid on it', empty( $bal['tenders'] ) );

	$made = fake_calls( 'POST /v2/invoices' );
	check( 'exactly one invoice was created', 1 === count( $made ), count( $made ) );
	$inv = $made[0]['body']['invoice'];
	check( 'it is for the balance order and the store\'s location', $bal_id === $inv['order_id'] && T_LOCATION === $inv['location_id'] );
	check( 'it has one BALANCE request, never a deposit request', 1 === count( $inv['payment_requests'] ) && 'BALANCE' === $inv['payment_requests'][0]['request_type'] );
	check( 'Square sends nothing to the customer (share manually)', 'SHARE_MANUALLY' === $inv['delivery_method'] );
	check( 'the due date is the pickup day', WQMS_Square_Invoice::due_date( $o ) === $inv['payment_requests'][0]['due_date'] && $inv['payment_requests'][0]['due_date'] > wp_date( 'Y-m-d' ), $inv['payment_requests'][0]['due_date'] );
	check( 'the number is WC-<order number> and the title names the order', 'WC-' . number( $o ) === $inv['invoice_number'] && false !== strpos( $inv['title'], '#' . number( $o ) ) );
	check( 'the customer is the buyer', 0 === strpos( $inv['primary_recipient']['customer_id'], 'CUST-' ) );
	check( 'the invoice was published once', 1 === count( fake_calls( 'POST /v2/invoices/.+/publish' ) ) );

	$fresh = wc_get_order( $o->get_id() );
	check( 'the website keeps the invoice id, number and status UNPAID', '' !== (string) $fresh->get_meta( WQMS_Square_Invoice::META_ID ) && 'WC-' . number( $o ) === $fresh->get_meta( WQMS_Square_Invoice::META_NUMBER ) && 'UNPAID' === WQMS_Square_Invoice::status( $fresh ) );
	check( 'and the payment page link', 0 === strpos( (string) $fresh->get_meta( WQMS_Square_Invoice::META_URL ), 'https://' ) );
	check( 'and the balance in minor units', abs( (int) $fresh->get_meta( WQMS_Square_Invoice::META_AMOUNT ) - 8250 ) <= 5 );
	check( 'order notes say where to find the invoice and that the ticket is settled', any_note_matches( $o, '/Square invoice WC-' . number( $o ) . ' made for the balance/' ) && any_note_matches( $o, '/pickup ticket in Square is settled by the deposit/' ), notes( $o ) );
	check( 'the WooCommerce order itself is unchanged (status, total, payments)', 'processing' === $fresh->get_status() && '110.00' === number_format( (float) $fresh->get_total(), 2, '.', '' ) && 27.5 === WQMS_Catering_Payment::paid_total( $fresh ) );

	$calls = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	check( 'running it again changes nothing in Square (no second invoice, order or payment)', inv_calls_that_change_square() === $calls && 1 === count( $FAKE['invoices'] ) && 1 === count( $FAKE['orders']['SQ1']['discounts'] ) );
	inv_off();
} );

test( 'T33', 'Catering invoice: orders that must not get one change nothing in Square', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	// Feature off.
	fake_reset();
	inv_off();
	settings();
	$a = inv_order();
	$before = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $a->get_id(), 1 );
	check( 'feature off: nothing happens', inv_calls_that_change_square() === $before && '' === meta( $a, WQMS_Square_Invoice::META_ID ) );

	// A normal (non catering) order.
	inv_on();
	$b = make_order( array( 'status' => 'processing' ) );
	WQMS_Order_Sync::run_push( $b->get_id(), 1 );
	$before = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $b->get_id(), 1 );
	check( 'a normal order: nothing happens', inv_calls_that_change_square() === $before && '' === meta( $b, WQMS_Square_Invoice::META_ID ) );

	// Paid in full online (under the threshold, or everything paid).
	$c = inv_order( array( 'deposit' => '110.00', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	$before = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $c->get_id(), 1 );
	check( 'paid in full online: no invoice, no discount', inv_calls_that_change_square() === $before && '' === meta( $c, WQMS_Square_Invoice::META_ID ) );

	// Store has it off.
	inv_on( false );
	$d = inv_order();
	$before = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $d->get_id(), 1 );
	check( 'store has invoices off: nothing happens', inv_calls_that_change_square() === $before && '' === meta( $d, WQMS_Square_Invoice::META_ID ) );
	inv_off();
} );

test( 'T34', 'Catering invoice: failures are recorded on the order, retried only when waiting can help, and never touch the order', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	// Square refuses the invoice (a normal 400): stop, one note, no retry, the order is untouched.
	fake_reset();
	inv_on();
	$a = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/invoices', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'The invoice is not valid.' );
	WQMS_Square_Invoice::run_create( $a->get_id(), 1 );
	check( '400: no invoice is recorded', '' === meta( $a, WQMS_Square_Invoice::META_ID ) );
	check( '400: Square\'s reason is kept on the order', false !== strpos( meta( $a, WQMS_Square_Invoice::META_ERROR ), 'not valid' ), meta( $a, WQMS_Square_Invoice::META_ERROR ) );
	check( '400: one note says it failed and how to retry', any_note_matches( $a, '/could not be made.*Create Square invoice/s' ), notes( $a ) );
	check( '400: the order is still processing and its payments are as they were', 'processing' === wc_get_order( $a->get_id() )->get_status() && 27.5 === WQMS_Catering_Payment::paid_total( wc_get_order( $a->get_id() ) ) );

	// A later try (the manager uses the order action) works, and the error is cleared.
	inv_scopes();
	WQMS_Square_Invoice::run_create( $a->get_id(), 1 );
	$again = wc_get_order( $a->get_id() );
	check( 'trying again after a refusal makes the invoice and clears the error', '' !== (string) $again->get_meta( WQMS_Square_Invoice::META_ID ) && '' === (string) $again->get_meta( WQMS_Square_Invoice::META_ERROR ) );

	// Square having a problem (500): a retry is queued, no failure note yet.
	fake_reset();
	$b = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/invoices', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try again later.' );
	WQMS_Square_Invoice::run_create( $b->get_id(), 1 );
	check( '500: no invoice yet, and no "could not be made" note (it will be retried)', '' === meta( $b, WQMS_Square_Invoice::META_ID ) && ! any_note_matches( $b, '/could not be made/' ), notes( $b ) );
	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( '500: a second attempt is scheduled', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $b->get_id(), 2 ) ) );
	}

	// The store has not granted the invoice permissions: stop before touching the Square order.
	fake_reset();
	$c = inv_order();
	$before = inv_calls_that_change_square();
	inv_scopes( array( 'ORDERS_READ', 'ORDERS_WRITE' ) );
	WQMS_Square_Invoice::run_create( $c->get_id(), 1 );
	check( 'missing permissions: named on the order', false !== strpos( meta( $c, WQMS_Square_Invoice::META_ERROR ), 'INVOICES_WRITE' ), meta( $c, WQMS_Square_Invoice::META_ERROR ) );
	check( 'missing permissions: Square\'s order was not changed', inv_calls_that_change_square() === $before );

	// The order is not in Square yet.
	fake_reset();
	$d = make_catering( array( 'status' => 'processing', 'deposit' => '27.50', 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	WQMS_Square_Invoice::run_create( $d->get_id(), 1 );
	check( 'not in Square yet: stops with a clear message, Square is not called', 0 === count( fake_calls() ) && false !== strpos( meta( $d, WQMS_Square_Invoice::META_ERROR ), 'not in Square yet' ), meta( $d, WQMS_Square_Invoice::META_ERROR ) );

	// The Square order is no longer open.
	fake_reset();
	$e = inv_order();
	$FAKE['orders']['SQ1']['state'] = 'COMPLETED';
	inv_scopes();
	WQMS_Square_Invoice::run_create( $e->get_id(), 1 );
	check( 'a closed Square order: stops, nothing changed in Square', '' === meta( $e, WQMS_Square_Invoice::META_ID ) && false !== strpos( meta( $e, WQMS_Square_Invoice::META_ERROR ), 'not open' ) && 0 === count( fake_calls( 'PUT /v2/orders/.+' ) ) );

	// A customer with no email: stopped before Square's order is changed.
	fake_reset();
	$f = inv_order( array( 'email' => '' ) );
	inv_scopes();
	WQMS_Square_Invoice::run_create( $f->get_id(), 1 );
	check( 'no email: stops with that reason and Square\'s order is untouched', false !== strpos( meta( $f, WQMS_Square_Invoice::META_ERROR ), 'email' ) && 0 === count( fake_calls( 'PUT /v2/orders/.+' ) ) && 0 === count( fake_calls( 'POST /v2/invoices' ) ), meta( $f, WQMS_Square_Invoice::META_ERROR ) );

	// The discount cannot be made to match: the line is taken out again and no invoice is made.
	fake_reset();
	$g = inv_order();
	inv_scopes();
	// Square's own lines now price at nothing while the order still reports 110.00, so no discount can ever bring the total to 82.50.
	$FAKE['orders']['SQ1']['line_items'][0]['base_price_money']['amount'] = 0;
	$FAKE['orders']['SQ1']['total_money']['amount'] = 11000;
	WQMS_Square_Invoice::run_create( $g->get_id(), 1 );
	check( 'a total that cannot be matched: no invoice, an error is recorded', '' === meta( $g, WQMS_Square_Invoice::META_ID ) && '' !== meta( $g, WQMS_Square_Invoice::META_ERROR ), meta( $g, WQMS_Square_Invoice::META_ERROR ) );
	check( 'and the deposit line is not left on the Square order', empty( $FAKE['orders']['SQ1']['discounts'] ) );
	inv_off();
} );

test( 'T35', 'Catering invoice: a draft left by a failed publish is published next time, with no second discount and no second invoice', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	fake_reset();
	inv_on();
	$o = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/invoices/.+/publish', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Square is busy.' );
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );

	$mid = wc_get_order( $o->get_id() );
	check( 'the draft is remembered, status DRAFT', '' !== (string) $mid->get_meta( WQMS_Square_Invoice::META_ID ) && 'DRAFT' === WQMS_Square_Invoice::status( $mid ) );
	check( 'it is not yet live in Square', 'DRAFT' === array_values( $FAKE['invoices'] )[0]['status'] );

	$discounts = count( $FAKE['orders']['SQ1']['discounts'] );
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 2 );

	$done = wc_get_order( $o->get_id() );
	check( 'the second run publishes it', 'UNPAID' === WQMS_Square_Invoice::status( $done ) && 'UNPAID' === array_values( $FAKE['invoices'] )[0]['status'] );
	check( 'still one invoice and one discount line', 1 === count( $FAKE['invoices'] ) && $discounts === count( $FAKE['orders']['SQ1']['discounts'] ) && 1 === $discounts );
	check( 'the success note is added once', 1 === count( array_filter( notes( $o ), function ( $n ) { return false !== strpos( $n, 'made for the balance' ); } ) ) );
	inv_off();
} );

test( 'T36', 'Catering invoice: an invoiced order that is fully paid in WooCommerce is never "paid" in Square by the plugin', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	inv_on();
	$o = inv_order();
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	check( 'the invoice exists', WQMS_Square_Invoice::has_invoice( wc_get_order( $o->get_id() ) ) );

	// The balance gets recorded in WooCommerce (a store payment), so the order is fully paid there.
	$fresh = wc_get_order( $o->get_id() );
	$rows  = WQMS_Catering_Payment::payments( $fresh );
	$rows[] = array( 'amount' => 82.50, 'status' => 'completed', 'method' => 'cash', 'id' => 'STORE-1', 'kind' => 'balance', 'time' => time(), 'user' => 0 );
	$fresh->update_meta_data( WQMS_Catering_Payment::META_PAYMENTS, $rows );
	$fresh->save();
	check( 'now nothing is owed in WooCommerce', 0.0 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $o->get_id() ) ) );

	// The step that would close the Square order as paid is private; call it the way the sync does.
	$ctx = WQMS_Order_Sync::get_context( wc_get_order( $o->get_id() ) );
	check( 'the store context is available', is_array( $ctx ) );

	$before = count( fake_calls() );
	$m      = new ReflectionMethod( 'WQMS_Order_Sync', 'maybe_mark_catering_paid' );
	$m->setAccessible( true );
	$m->invoke( null, wc_get_order( $o->get_id() ), $ctx, 'SQ1' );
	check( 'the mark-paid step sends nothing to Square for an invoiced order', count( fake_calls() ) === $before, array_slice( fake_calls(), $before ) );
	check( 'and does not mark the order as paid in Square', '' === meta( $o, '_wqms_sq_marked_paid' ) );
	check( 'the ticket\'s one balance line is the only discount on the Square ticket', 1 === count( $GLOBALS['FAKE']['orders']['SQ1']['discounts'] ) );

	// Without an invoice the same step still runs as before (it talks to Square).
	$plain = inv_order( array( 'payments' => array( array( 27.50, 'completed', 'wHEa' ), array( 82.50, 'completed', 'cash', 'cash' ) ) ) );
	check( 'an order paid in full with no invoice is still closed in Square by the existing step', '' !== meta( $plain, '_wqms_sq_marked_paid' ) && ! WQMS_Square_Invoice::has_invoice( wc_get_order( $plain->get_id() ) ) );
	inv_off();
} );

test( 'T37', 'Catering invoice: sending an order to Square queues the invoice job only for an order that should get one', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	if ( ! function_exists( 'as_has_scheduled_action' ) ) {
		skip_test( 'Action Scheduler is not available, so queued jobs cannot be looked at' );
	}

	fake_reset();
	inv_on();
	$yes = inv_order();
	check( 'catering, deposit paid, store on: queued', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $yes->get_id(), 1 ) ) );

	$normal = make_order( array( 'status' => 'processing' ) );
	WQMS_Order_Sync::run_push( $normal->get_id(), 1 );
	check( 'a normal order: not queued', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $normal->get_id(), 1 ) ) );

	$full = inv_order( array( 'deposit' => '110.00', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	check( 'paid in full online: not queued', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $full->get_id(), 1 ) ) );

	inv_off();
	settings();
	$off = inv_order();
	check( 'feature off: not queued', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $off->get_id(), 1 ) ) );

	check( 'maybe_queue never throws for an order that does not exist', false === WQMS_Square_Invoice::maybe_queue( 99999999 ) );
} );

test( 'T38', 'Catering invoice: the order action is offered on catering orders only while on, and it queues the job or says why not', function () {
	if ( ! function_exists( 'as_has_scheduled_action' ) ) {
		skip_test( 'Action Scheduler is not available, so queued jobs cannot be looked at' );
	}

	global $theorder;

	$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	$prev  = get_current_user_id();

	if ( ! $admin ) {
		skip_test( 'there is no administrator to act as' );
	}

	wp_set_current_user( (int) $admin[0] );

	$cat    = make_catering( array( 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ), 'deposit' => '27.50' ) );
	$normal = make_order();

	inv_off();
	settings();
	$theorder = $cat;
	check( 'feature off: the action is not offered', ! isset( WQMS_Square_Invoice::add_order_action( array() )[ WQMS_Square_Invoice::ORDER_ACTION ] ) );

	inv_on();
	check( 'on: offered on a catering order', isset( WQMS_Square_Invoice::add_order_action( array() )[ WQMS_Square_Invoice::ORDER_ACTION ] ) );
	$theorder = $normal;
	check( 'on: not offered on a normal order', ! isset( WQMS_Square_Invoice::add_order_action( array() )[ WQMS_Square_Invoice::ORDER_ACTION ] ) );

	$cat->update_meta_data( WQMS_Square_Invoice::META_ERROR, 'earlier failure' );
	$cat->save();
	WQMS_Square_Invoice::handle_order_action( wc_get_order( $cat->get_id() ) );
	check( 'running it clears the old error and queues the job', '' === meta( $cat, WQMS_Square_Invoice::META_ERROR ) && as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $cat->get_id(), 1 ) ) );

	WQMS_Square_Invoice::handle_order_action( $normal );
	check( 'on a normal order it adds a note that says why nothing was made', any_note_matches( $normal, '/No Square invoice was made/' ), notes( $normal ) );

	wp_set_current_user( $prev );
	$theorder = null;
	inv_off();
} );

test( 'T39', 'Catering invoice: the due date, number, title text and description', function () {
	$day = future_ts( 6 );
	$o   = make_catering( array( 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ), 'deposit' => '27.50', 'pickup_at' => $day ) );
	$tz  = WQMS_Catering_Pickup::order_timezone( $o );

	check( 'due date is the pickup day in the pickup\'s timezone', wp_date( 'Y-m-d', $day, $tz ) === WQMS_Square_Invoice::due_date( $o ), WQMS_Square_Invoice::due_date( $o ) );

	$past = make_catering( array( 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ), 'deposit' => '27.50', 'pickup_at' => time() - 3 * DAY_IN_SECONDS ) );
	check( 'a pickup in the past never gives a due date before today', wp_date( 'Y-m-d', time(), WQMS_Catering_Pickup::order_timezone( $past ) ) === WQMS_Square_Invoice::due_date( $past ) );

	check( 'number is WC-<order number>', 'WC-' . number( $o ) === WQMS_Square_Invoice::invoice_number( $o ) );

	$ctx  = array( 'store' => array( 'name' => 'Test Store' ), 'location_id' => T_LOCATION );
	$text = WQMS_Square_Invoice::description( $o, $ctx, 8250 );
	check( 'description names the order, the store and the three amounts', false !== strpos( $text, '#' . number( $o ) ) && false !== strpos( $text, 'Test Store' ) && false !== strpos( $text, '110.00' ) && false !== strpos( $text, '27.50' ) && false !== strpos( $text, '82.50' ), $text );
	check( 'description is plain text within Square\'s limit', $text === wp_strip_all_tags( $text ) && mb_strlen( $text ) <= 1500 );
} );

/* =============================================================================
 * CATERING INVOICES, PAYMENT COMING BACK (Phase 5)
 * ========================================================================== */

/** An order with its invoice made and live: array( order, invoice id ). */
function inv_live( array $a = array() ) {
	global $FAKE;

	inv_on();
	$o = inv_order( $a );
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$o = wc_get_order( $o->get_id() );

	return array( $o, (string) $o->get_meta( WQMS_Square_Invoice::META_ID ) );
}

function ledger( WC_Order $o ) {
	return WQMS_Catering_Payment::payments( wc_get_order( $o->get_id() ) );
}

test( 'T40', 'Invoice paid online: the balance is recorded on the order once, with Square\'s receipt, and the order is paid in full', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	list( $o, $inv ) = inv_live();
	check( 'before payment: 27.50 paid, 82.50 owed, one payment on the list', 27.5 === WQMS_Catering_Payment::paid_total( $o ) && 1 === count( ledger( $o ) ) );

	fake_pay_invoice( $inv );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );

	$fresh = wc_get_order( $o->get_id() );
	$rows  = ledger( $o );
	check( 'the invoice status on the order is Paid', 'PAID' === WQMS_Square_Invoice::status( $fresh ) );
	check( 'one balance payment was added', 2 === count( $rows ) && 'balance' === $rows[1]['kind'] && 'completed' === $rows[1]['status'], $rows );
	check( 'it is the balance (82.50, within rounding) and it was taken online by card', abs( 82.50 - (float) $rows[1]['amount'] ) < 0.001 && 'square' === $rows[1]['method'], $rows[1] );
	check( 'it carries Square\'s payment id and receipt', 'PAYX1' === $rows[1]['id'] && 0 === strpos( (string) $rows[1]['receipt'], 'rCpT' ) && 0 === strpos( (string) $rows[1]['receipt_url'], 'https://' ), $rows[1] );
	check( 'nothing is owed now and the order is stamped paid in full', 0.0 === (float) WQMS_Catering_Payment::remaining( $fresh ) && '' !== (string) $fresh->get_meta( WQMS_Catering_Payment::META_PAID_IN_FULL ) );
	check( 'notes say the invoice is paid and the order is paid in full', any_note_matches( $o, '/Square invoice WC-' . number( $o ) . ' is now: Paid/' ) && any_note_matches( $o, '/paid in full/' ), notes( $o ) );
	check( 'the order status is not changed by the payment (staff still hand it over)', 'processing' === $fresh->get_status() );
	check( 'the amount taken in is remembered', abs( (int) $fresh->get_meta( WQMS_Square_Invoice::META_RECORDED ) - 8250 ) <= 5 );
	check( 'the only payment the plugin made in Square is the deposit on the pickup ticket, never one on the invoiced order', 1 === count( fake_calls( 'POST /v2/payments.*' ) ) && 'SQ1' === fake_calls( 'POST /v2/payments.*' )[0]['body']['order_id'] );

	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'reading the invoice again (a duplicate notice) adds nothing', 2 === count( ledger( $o ) ) );
	inv_off();
} );

test( 'T41', 'Invoice paid at the store: cash, card at the counter and "Mark as paid" are recorded the way Square describes them', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	$tender = function ( $type, $entry = '', $pid = 'PAYS1' ) {
		return array( array( 'id' => 'TND-' . $type, 'type' => $type, 'payment_id' => $pid, 'amount_money' => array( 'amount' => 8250, 'currency' => 'AUD' ), 'card_details' => '' === $entry ? array() : array( 'entry_method' => $entry ) ) );
	};

	fake_reset();
	list( $a, $ia ) = inv_live();
	fake_pay_invoice( $ia, $tender( 'CASH', '', '' ), 8250 );
	WQMS_Square_Invoice::run_sync( $a->get_id(), 1 );
	check( 'cash at the store: recorded as cash', 'cash' === ledger( $a )[1]['method'] && '' === ledger( $a )[1]['id'], ledger( $a ) );

	fake_reset();
	list( $b, $ib ) = inv_live();
	fake_pay_invoice( $ib, $tender( 'CARD', 'CONTACTLESS', 'PAYS2' ), 8250 );
	WQMS_Square_Invoice::run_sync( $b->get_id(), 1 );
	check( 'card tapped at the counter: card at the store, with its payment id', 'card' === ledger( $b )[1]['method'] && 'PAYS2' === ledger( $b )[1]['id'], ledger( $b ) );

	fake_reset();
	list( $c, $ic ) = inv_live();
	fake_pay_invoice( $ic, array(), null ); // Marked paid in the Dashboard: Square lists no payment we can read.
	WQMS_Square_Invoice::run_sync( $c->get_id(), 1 );
	check( 'marked as paid in Square with no payment detail: one "other" payment for the balance', 2 === count( ledger( $c ) ) && 'other' === ledger( $c )[1]['method'] && abs( 82.5 - (float) ledger( $c )[1]['amount'] ) < 0.001, ledger( $c ) );
	check( 'and it is paid in full', 0.0 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $c->get_id() ) ) );
	inv_off();
} );

test( 'T42', 'Invoice payments never record more than is owed; rounding is absorbed and a real difference is said', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	list( $a, $ia ) = inv_live();
	fake_pay_invoice( $ia, array(), 8253 ); // 3 cents of rounding more than the website owes.
	WQMS_Square_Invoice::run_sync( $a->get_id(), 1 );
	check( 'a few cents over: recorded as exactly what was owed', 0.0 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $a->get_id() ) ) && 110.0 === WQMS_Catering_Payment::paid_total( wc_get_order( $a->get_id() ) ), WQMS_Catering_Payment::paid_total( wc_get_order( $a->get_id() ) ) );
	check( 'and no worry is raised', ! any_note_matches( $a, '/Square took/' ) );

	fake_reset();
	list( $b, $ib ) = inv_live();
	fake_pay_invoice( $ib, array(), 9250 ); // A dollar over.
	WQMS_Square_Invoice::run_sync( $b->get_id(), 1 );
	check( 'a real difference: only what is owed is recorded', 110.0 === WQMS_Catering_Payment::paid_total( wc_get_order( $b->get_id() ) ) );
	check( 'and a note says Square took more', any_note_matches( $b, '/Square took .*but .* was owed here/' ), notes( $b ) );

	fake_reset();
	list( $c, $ic ) = inv_live();
	fake_pay_invoice( $ic, array(), 4000, 'PARTIALLY_PAID' );
	WQMS_Square_Invoice::run_sync( $c->get_id(), 1 );
	$cf = wc_get_order( $c->get_id() );
	check( 'part paid in Square: the part is recorded, the rest is still owed, status is Partially paid', 'PARTIALLY_PAID' === WQMS_Square_Invoice::status( $cf ) && 67.5 === WQMS_Catering_Payment::paid_total( $cf ) && 42.5 === (float) WQMS_Catering_Payment::remaining( $cf ), array( WQMS_Catering_Payment::paid_total( $cf ), WQMS_Catering_Payment::remaining( $cf ) ) );
	fake_pay_invoice( $ic, array(), 8250 );
	WQMS_Square_Invoice::run_sync( $c->get_id(), 1 );
	check( 'then paid fully: only the new part is added, never the first part twice', 110.0 === WQMS_Catering_Payment::paid_total( wc_get_order( $c->get_id() ) ) && 3 === count( ledger( $c ) ), ledger( $c ) );

	fake_reset();
	list( $d, $id ) = inv_live();
	$rows   = ledger( $d );
	$rows[] = array( 'amount' => 82.50, 'status' => 'completed', 'method' => 'square', 'id' => 'WCPAY', 'kind' => 'balance', 'time' => time(), 'user' => 0 );
	$d->update_meta_data( WQMS_Catering_Payment::META_PAYMENTS, $rows );
	$d->save();
	fake_pay_invoice( $id );
	WQMS_Square_Invoice::run_sync( $d->get_id(), 1 );
	check( 'the website already shows it paid: nothing is added twice, and a note says so', 2 === count( ledger( $d ) ) && any_note_matches( $d, '/already shows nothing owed/' ), notes( $d ) );
	inv_off();
} );

test( 'T43', 'Invoice notices: only the order\'s own seller can move it, the notice is never trusted, and a read that fails is retried or said once', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	list( $o, $inv ) = inv_live();

	$found = WQMS_Square_Invoice::find_order( $inv, 'MERCHANT-TEST' );
	check( 'find_order locates the order by invoice id', $found && $found->get_id() === $o->get_id() );
	check( 'a notice from another seller finds nothing', null === WQMS_Square_Invoice::find_order( $inv, 'SOMEONE-ELSE' ) );
	check( 'an unknown invoice finds nothing', null === WQMS_Square_Invoice::find_order( 'inv:unknown', 'MERCHANT-TEST' ) );

	$reads = count( fake_calls( 'GET /v2/invoices/.+' ) );
	WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => $inv, 'status' => 'PAID' ) ), 'SOMEONE-ELSE' );
	check( 'another seller\'s notice does nothing: Square is not even asked', count( fake_calls( 'GET /v2/invoices/.+' ) ) === $reads );
	WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => $inv, 'status' => 'PAID' ) ), 'MERCHANT-TEST' );
	check( 'the right seller\'s notice reads the invoice from Square straight away, in the same request', count( fake_calls( 'GET /v2/invoices/.+' ) ) > $reads );

	// A notice that claims PAID while Square says unpaid changes nothing: the invoice is read from Square.
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'Square\'s invoice, not the notice, decides: still unpaid, nothing recorded', 'UNPAID' === WQMS_Square_Invoice::status( wc_get_order( $o->get_id() ) ) && 1 === count( ledger( $o ) ) );

	// Square is down: a retry, no note.
	fake_error( 'GET /v2/invoices/.+', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try later.' );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'Square down: no failure note yet', ! any_note_matches( $o, '/could not be read from Square/' ) );
	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'Square down: a second read is scheduled', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_SYNC, array( $o->get_id(), 2 ) ) );
	}

	// Square refuses for good: one note.
	fake_error( 'GET /v2/invoices/.+', 404, 'INVALID_REQUEST_ERROR', 'NOT_FOUND', 'No such invoice.' );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'Square refuses: a note says the invoice could not be read, and how to retry', any_note_matches( $o, '/could not be read from Square.*Refresh Square invoice/s' ), notes( $o ) );
	check( 'the order itself is unchanged', 'processing' === wc_get_order( $o->get_id() )->get_status() && 1 === count( ledger( $o ) ) );

	// Off: a notice does nothing at all.
	inv_off();
	settings();
	$calls = count( fake_calls() );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'feature off: the job does nothing and calls nothing', count( fake_calls() ) === $calls );
} );

test( 'T44', 'The "pay remaining" link: one stable link that goes to the invoice once there is one; the website\'s own pay page is closed for a live invoice', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	// Feature off: exactly as before.
	fake_reset();
	inv_off();
	settings();
	$plain = inv_order();
	check( 'off: the link is the website\'s pay page and 82.50 is payable there', $plain->get_checkout_payment_url() === WQMS_Catering_Payment::pay_now_url( $plain ) && 82.5 === WQMS_Catering_Payment::amount_due( $plain ) );
	check( 'off: no balance link', '' === WQMS_Square_Invoice::balance_url( $plain ) );

	// On, invoice not made yet (the emails go out before it exists).
	inv_on();
	$o = inv_order();
	$link = WQMS_Catering_Payment::pay_now_url( $o );
	check( 'on, before the invoice: the link is the stable balance link', 0 === strpos( $link, home_url( '/' ) ) && false !== strpos( $link, WQMS_Square_Invoice::ARG . '=' . $o->get_id() ) && false !== strpos( $link, 'sig=' ), $link );
	check( 'it still leads to the website pay page for now (nothing to pay on Square yet)', $o->get_checkout_payment_url() === WQMS_Square_Invoice::balance_destination( $o ) );
	check( 'a normal order and a pending deposit are never given it', '' === WQMS_Square_Invoice::balance_url( make_order() ) );

	// The invoice is made.
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$o = wc_get_order( $o->get_id() );
	$page = WQMS_Square_Invoice::payment_page( $o );
	check( 'the invoice has a Square-hosted payment page', 0 === strpos( $page, 'https://app.squareupsandbox.com/pay-invoice/' ), $page );
	check( 'the same link now leads to the invoice\'s payment page', $page === WQMS_Square_Invoice::balance_destination( $o ) && $link === WQMS_Catering_Payment::pay_now_url( $o ) );
	check( 'the website pay page has nothing to pay while the invoice is live', 0.0 === WQMS_Catering_Payment::amount_due( $o ) && true === WQMS_Square_Invoice::awaiting_invoice_payment( $o ) );
	list( $problem ) = WQMS_Catering_Admin::check_store_payment( $o, '10.00' );
	check( 'recording a payment by hand is refused, and the message points to Square', false !== strpos( $problem, 'Square invoice' ), $problem );

	// A page that is not Square's is never followed.
	$o->update_meta_data( WQMS_Square_Invoice::META_URL, 'https://evil.example.com/pay' );
	$o->save_meta_data();
	check( 'an invoice link on a host that is not Square\'s is refused', '' === WQMS_Square_Invoice::payment_page( wc_get_order( $o->get_id() ) ) && false === WQMS_Square_Invoice::awaiting_invoice_payment( wc_get_order( $o->get_id() ) ) );
	$o->update_meta_data( WQMS_Square_Invoice::META_URL, 'https://app.squareupsandbox.com.evil.com/pay' );
	$o->save_meta_data();
	check( 'including a look-alike host', '' === WQMS_Square_Invoice::payment_page( wc_get_order( $o->get_id() ) ) );
	$o->update_meta_data( WQMS_Square_Invoice::META_URL, $page );
	$o->save_meta_data();

	// A cancelled invoice gives the website's pay page back.
	$o->update_meta_data( WQMS_Square_Invoice::META_STATUS, 'CANCELED' );
	$o->save_meta_data();
	$c = wc_get_order( $o->get_id() );
	check( 'invoice cancelled: the website pay page works again', 82.5 === WQMS_Catering_Payment::amount_due( $c ) && $c->get_checkout_payment_url() === WQMS_Square_Invoice::balance_destination( $c ) );

	// Paid: the link ends on the order page.
	fake_pay_invoice( (string) $o->get_meta( WQMS_Square_Invoice::META_ID ) );
	$o->update_meta_data( WQMS_Square_Invoice::META_STATUS, 'UNPAID' );
	$o->save_meta_data();
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'once paid there is no balance link and nothing to pay', '' === WQMS_Square_Invoice::balance_url( wc_get_order( $o->get_id() ) ) && '' === WQMS_Catering_Payment::pay_now_url( wc_get_order( $o->get_id() ) ) );
	inv_off();
} );

test( 'T45', 'A balance on a live Square invoice is never settled by the pickup step; a catering order paid in Square says so in its completion email', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	list( $o, $inv ) = inv_live();
	$o->update_meta_data( '_wqms_prepay', 'yes' );
	$o->save_meta_data();
	$o = wc_get_order( $o->get_id() );
	check( 'the test order counts as a prepay order', WQMS_Catering_Prepay::is_prepay_order( $o ) );

	$square_order = array( 'state' => 'OPEN', 'fulfillments' => array( array( 'type' => 'PICKUP', 'state' => 'COMPLETED' ) ), 'tenders' => array() );
	WQMS_Catering_Prepay::on_square_update( $o, $square_order );
	check( 'picked up in Square with the invoice still unpaid: the balance is NOT recorded as paid', 1 === count( ledger( $o ) ) && 82.5 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $o->get_id() ) ) );

	// The completion email.
	$render = function ( WC_Order $order ) {
		$email_heading      = 'Picked up';
		$additional_content = '';
		$sent_to_admin      = false;
		$plain_text         = true;
		$email              = null;
		ob_start();
		include WQMS_PLUGIN_DIR . 'templates/emails/plain/customer-completed-order.php';

		return ob_get_clean();
	};

	check( 'the completion email does not claim "paid in full" while the invoice is unpaid', false === strpos( $render( wc_get_order( $o->get_id() ) ), 'paid in full' ) );

	fake_pay_invoice( $inv );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	$mail = $render( wc_get_order( $o->get_id() ) );
	check( 'after the invoice is paid it says the order is paid in full, with each payment and the total', false !== strpos( $mail, 'paid in full' ) && false !== strpos( $mail, 'Total paid: ' ) && false !== strpos( $mail, '110.00' ), $mail );

	// An invoice-less, non-prepay catering order: the email is as it was.
	inv_off();
	settings();
	$plain = make_catering( array( 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	check( 'a catering order with no invoice and no prepay journey: unchanged (no paid-in-full block)', false === strpos( $render( $plain ), 'paid in full' ) );
} );

test( 'T46', 'The safety-net check: it asks about unpaid invoices only, and only while the feature is on', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	if ( ! function_exists( 'as_has_scheduled_action' ) ) {
		skip_test( 'Action Scheduler is not available, so queued jobs cannot be looked at' );
	}

	fake_reset();
	list( $unpaid ) = inv_live();
	list( $paid, $pid ) = inv_live();
	fake_pay_invoice( $pid );
	WQMS_Square_Invoice::run_sync( $paid->get_id(), 1 );
	$no_invoice = inv_order( array( 'deposit' => '110.00', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );

	as_unschedule_all_actions( WQMS_Square_Invoice::HOOK_SYNC );
	$queued = WQMS_Square_Invoice::poll();
	check( 'the unpaid invoice is queued for a read', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_SYNC, array( $unpaid->get_id(), 1 ) ) && $queued >= 1 );
	check( 'a paid invoice and an order with no invoice are not', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_SYNC, array( $paid->get_id(), 1 ) ) && ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_SYNC, array( $no_invoice->get_id(), 1 ) ) );

	WQMS_Square_Invoice::schedule_poll();
	check( 'on: the check is scheduled', false !== wp_next_scheduled( WQMS_Square_Invoice::HOOK_POLL ) );

	inv_off();
	settings();
	check( 'off: it asks about nothing', 0 === WQMS_Square_Invoice::poll() );
	WQMS_Square_Invoice::schedule_poll();
	check( 'off: the schedule is removed', false === wp_next_scheduled( WQMS_Square_Invoice::HOOK_POLL ) );
	check( 'the schedule is a real fifteen-minute one', 900 === WQMS_Square_Invoice::add_cron_schedule( array() )['wqms_fifteen_minutes']['interval'] );
} );

class WQMS_Test_Redirect extends Exception {}

test( 'T47', 'Following the balance link: a signed link goes where the balance is paid; a forged one goes nowhere; the website\'s old pay page for an invoiced balance goes to the invoice', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $wp;

	$where = function ( callable $fn ) {
		$hook = function ( $location ) {
			throw new WQMS_Test_Redirect( $location );
		};
		add_filter( 'wp_redirect', $hook );

		try {
			$fn();
			$out = null;
		} catch ( WQMS_Test_Redirect $e ) {
			$out = $e->getMessage();
		}

		remove_filter( 'wp_redirect', $hook );

		return $out;
	};

	$saved_get = $_GET;
	fake_reset();
	inv_on();
	$o = inv_order();

	// Before the invoice: the website's pay page.
	parse_str( (string) wp_parse_url( WQMS_Square_Invoice::balance_url( $o ), PHP_URL_QUERY ), $q );
	$_GET = $q;
	check( 'a signed link, before the invoice: goes to the website pay page', $o->get_checkout_payment_url() === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ) );

	$_GET = array( WQMS_Square_Invoice::ARG => $o->get_id(), 'sig' => 'forged' );
	check( 'a forged signature goes nowhere', null === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ) );
	$_GET = array( WQMS_Square_Invoice::ARG => $o->get_id() );
	check( 'a missing signature goes nowhere', null === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ) );

	// With the invoice.
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$o    = wc_get_order( $o->get_id() );
	$page = WQMS_Square_Invoice::payment_page( $o );
	$_GET = $q;
	check( 'the same link, after the invoice: goes to the invoice\'s payment page', $page === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ), $page );

	// The website's own pay page for that order.
	$_GET                       = array( 'key' => $o->get_order_key() );
	$wp->query_vars['order-pay'] = (string) $o->get_id();
	check( 'the website pay-page link of an invoiced balance goes to the invoice', $page === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ), $page );
	$_GET = array( 'key' => 'wc_order_wrong' );
	check( 'with the wrong order key it is not redirected (nothing is given away)', null === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ) );
	unset( $wp->query_vars['order-pay'] );

	// Off: the link does nothing.
	inv_off();
	settings();
	$_GET = $q;
	check( 'feature off: the link does nothing', null === $where( array( 'WQMS_Square_Invoice', 'maybe_redirect' ) ) );

	$_GET = $saved_get;
} );

/* =============================================================================
 * CATERING INVOICES, WHEN THE ORDER CHANGES (Phase 6)
 * ========================================================================== */

/** The latest Square order the website knows for an order. */
function sq_order_id( WC_Order $o ) {
	return meta( $o, WQMS_Order_Sync::META_ORDER_ID );
}

/** Make the order cost more: three platters instead of two. Returns the saved order. */
function inv_change_order( WC_Order $o, $qty = 3 ) {
	foreach ( $o->get_items() as $item ) {
		$item->set_quantity( $qty );
		$item->set_subtotal( 50.00 * $qty );
		$item->set_total( 50.00 * $qty );
		$item->save();
	}

	$o->calculate_totals( true );
	$o->save();

	return wc_get_order( $o->get_id() );
}

test( 'T48', 'Cancelling the order cancels its invoice in Square; an invoice Square cancelled itself, or that is paid, is left as it is', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	fake_reset();
	list( $o, $inv ) = inv_live();
	$o->update_status( 'cancelled', 'Test: cancelled by staff. ' );
	WQMS_Square_Invoice::run_cancel( $o->get_id(), 1 );

	$fresh = wc_get_order( $o->get_id() );
	check( 'the invoice is cancelled in Square, and Square cancelled its own order with it', 'CANCELED' === $FAKE['invoices'][ $inv ]['status'] && 'CANCELED' === $FAKE['orders'][ inv_sq_id( $o ) ]['state'] );
	check( 'the paid pickup ticket is left alone (the store handles it in Square)', 'OPEN' === $FAKE['orders']['SQ1']['state'] );
	check( 'the order records it and says why', 'CANCELED' === WQMS_Square_Invoice::status( $fresh ) && any_note_matches( $o, '/Square invoice WC-' . number( $o ) . ' was cancelled in Square/' ), notes( $o ) );
	check( 'the website order stays cancelled (nothing reactivates it)', 'cancelled' === $fresh->get_status() );
	check( 'the balance is no longer waiting on the invoice (the website pay page rules again)', false === WQMS_Square_Invoice::awaiting_invoice_payment( $fresh ) );

	$cancels = count( fake_calls( 'POST /v2/invoices/.+/cancel' ) );
	WQMS_Square_Invoice::run_cancel( $o->get_id(), 1 );
	check( 'running it again cancels nothing twice', count( fake_calls( 'POST /v2/invoices/.+/cancel' ) ) === $cancels );

	// Square cancelled it first (a manager did): the order is cancelled by the existing mirror; nothing to do, nothing said.
	fake_reset();
	list( $b, $ib ) = inv_live();
	$FAKE['invoices'][ $ib ]['status'] = 'CANCELED';
	$FAKE['orders'][ inv_sq_id( $b ) ]['state'] = 'CANCELED';
	$b->update_status( 'cancelled', 'Test: Square cancelled it. ' );
	WQMS_Square_Invoice::run_cancel( $b->get_id(), 1 );
	check( 'cancelled in Square already: no cancel call, status recorded, no "was cancelled" note', 0 === count( fake_calls( 'POST /v2/invoices/.+/cancel' ) ) && 'CANCELED' === WQMS_Square_Invoice::status( wc_get_order( $b->get_id() ) ) && ! any_note_matches( $b, '/was cancelled in Square, because/' ), notes( $b ) );

	// Paid: never cancelled.
	fake_reset();
	list( $c, $ic ) = inv_live();
	fake_pay_invoice( $ic );
	$c->update_status( 'cancelled', 'Test: cancelled after paying. ' );
	WQMS_Square_Invoice::run_cancel( $c->get_id(), 1 );
	check( 'a paid invoice is not cancelled; the payment is taken in and a note says to refund in Square', 0 === count( fake_calls( 'POST /v2/invoices/.+/cancel' ) ) && 'PAID' === WQMS_Square_Invoice::status( wc_get_order( $c->get_id() ) ) && any_note_matches( $c, '/already has a payment on it, so it was not cancelled/' ), notes( $c ) );

	// A normal order and an order with no invoice: nothing is queued.
	if ( function_exists( 'as_has_scheduled_action' ) ) {
		fake_reset();
		$n = make_order( array( 'status' => 'processing' ) );
		$n->update_status( 'cancelled', 'Test. ' );
		check( 'a normal order cancelled: no invoice job', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CANCEL, array( $n->get_id(), 1 ) ) );
		$p = inv_order( array( 'deposit' => '110.00', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
		$p->update_status( 'cancelled', 'Test. ' );
		check( 'a catering order with no invoice cancelled: no invoice job', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CANCEL, array( $p->get_id(), 1 ) ) );
		check( 'a cancelled live-invoice order does queue the cancel job', true === (bool) ( $o && as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CANCEL, array( $o->get_id(), 1 ) ) ) );
	}

	inv_off();
} );

test( 'T49', 'The order changes: the unpaid invoice is replaced by a new Square order and a new invoice, and the website order is never cancelled by it', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	fake_reset();
	list( $o, $inv ) = inv_live();
	$first_key = fake_calls( 'POST /v2/orders' )[1]['body']['idempotency_key']; // The balance order's (the ticket's is the first call).
	$old_bal   = inv_sq_id( $o );
	check( 'the first invoice is for the 82.50 balance', abs( (int) $o->get_meta( WQMS_Square_Invoice::META_AMOUNT ) - 8250 ) <= 5 );

	// Saving with nothing changed never queues a replacement.
	if ( function_exists( 'as_has_scheduled_action' ) ) {
		$o->save();
		check( 'a save with no change to the balance queues nothing', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $o->get_id(), 1, 0 ) ) );
	}

	$o = inv_change_order( $o );
	check( 'the order now totals 165.00 and 137.50 is owed', 137.5 === (float) WQMS_Catering_Payment::remaining( $o ), WQMS_Catering_Payment::remaining( $o ) );
	check( 'the invoice no longer matches the balance', true === WQMS_Square_Invoice::balance_changed( $o ) );

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'saving the changed order queued a replacement', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $o->get_id(), 1, 0 ) ) );
	}

	WQMS_Square_Invoice::run_reissue( $o->get_id(), 1, 0 );
	$mid = wc_get_order( $o->get_id() );

	check( 'the old invoice is cancelled in Square and so is the order it was on', 'CANCELED' === $FAKE['invoices'][ $inv ]['status'] && 'CANCELED' === $FAKE['orders'][ $old_bal ]['state'] );
	check( 'the paid pickup ticket is left alone: same Square order, still open', 'SQ1' === sq_order_id( $mid ) && 'OPEN' === $FAKE['orders']['SQ1']['state'] );
	check( 'the website order holds no invoice and no balance order, and nothing is left to cancel', ! WQMS_Square_Invoice::has_invoice( $mid ) && '' === inv_sq_id( $mid ) && '' === (string) $mid->get_meta( WQMS_Square_Invoice::META_RETIRE ) );
	check( 'a note says it is being replaced', any_note_matches( $o, '/is being replaced with a new one/' ), notes( $o ) );

	// Square tells the site the old balance order was cancelled: that matches no website order, so nothing is cancelled.
	WQMS_Order_Sync::handle_order_event( array( 'order_updated' => array( 'order_id' => $old_bal ) ), 'MERCHANT-TEST' );
	check( 'Square\'s "old order cancelled" notice does not cancel the website order', 'processing' === wc_get_order( $o->get_id() )->get_status() );

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'a new invoice was queued, and the pickup ticket was not sent again', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $o->get_id(), 1 ) ) && ! as_has_scheduled_action( WQMS_Order_Sync::HOOK_PUSH, array( $o->get_id(), 1 ) ) );
	}

	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$after = wc_get_order( $o->get_id() );
	$count = count( $FAKE['invoices'] );
	$new = inv_sq_id( $after );
	check( 'a new balance order was made (not the cancelled one) with its own idempotency key', '' !== $new && $old_bal !== $new && end( fake_calls( 'POST /v2/orders' ) )['body']['idempotency_key'] !== $first_key, array( $new ) );
	check( 'it carries the changed order (165.00 before the deposit credit, 137.50 after)', abs( $FAKE['orders'][ $new ]['total_money']['amount'] - 13750 ) <= 5, $FAKE['orders'][ $new ]['total_money']['amount'] );
	check( 'a new invoice exists for the new balance (137.50)', WQMS_Square_Invoice::has_invoice( $after ) && $after->get_meta( WQMS_Square_Invoice::META_ID ) !== $inv && abs( (int) $after->get_meta( WQMS_Square_Invoice::META_AMOUNT ) - 13750 ) <= 5, (int) $after->get_meta( WQMS_Square_Invoice::META_AMOUNT ) );
	check( 'it has its own number, so it cannot clash with the old one', 'WC-' . number( $o ) . '-2' === $after->get_meta( WQMS_Square_Invoice::META_NUMBER ), $after->get_meta( WQMS_Square_Invoice::META_NUMBER ) );
	check( 'the old invoice is kept in the order\'s history', 1 === count( (array) $after->get_meta( WQMS_Square_Invoice::META_HISTORY ) ) && $inv === $after->get_meta( WQMS_Square_Invoice::META_HISTORY )[0]['invoice_id'] );
	check( 'the order is still processing, and its payments are untouched', 'processing' === $after->get_status() && 27.5 === WQMS_Catering_Payment::paid_total( $after ) );
	check( 'the website pay page is closed for the new invoice and the link now leads to it', true === WQMS_Square_Invoice::awaiting_invoice_payment( $after ) && WQMS_Square_Invoice::payment_page( $after ) === WQMS_Square_Invoice::balance_destination( $after ) );

	// The new invoice, when paid, is taken in like the first would have been.
	fake_pay_invoice( (string) $after->get_meta( WQMS_Square_Invoice::META_ID ) );
	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'paying the new invoice records the new balance and the order is paid in full', 165.0 === WQMS_Catering_Payment::paid_total( wc_get_order( $o->get_id() ) ) && 0.0 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $o->get_id() ) ) );
	check( 'no further invoice was made along the way', $count === count( $FAKE['invoices'] ) );
	inv_off();
} );

test( 'T50', 'An invoice with a payment on it is never replaced; replacing is limited; nothing owed means no replacement', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	// Part paid in Square, then the order changes.
	fake_reset();
	list( $o, $inv ) = inv_live();
	fake_pay_invoice( $inv, array(), 4000, 'PARTIALLY_PAID' );
	$o = inv_change_order( wc_get_order( $o->get_id() ) );
	WQMS_Square_Invoice::run_reissue( $o->get_id(), 1, 0 );
	check( 'part paid: the invoice is not cancelled and no new Square order is queued', 0 === count( fake_calls( 'POST /v2/invoices/.+/cancel' ) ) && '' !== sq_order_id( $o ) );
	check( 'the part payment is taken in and a note says to adjust it in Square', 67.5 === WQMS_Catering_Payment::paid_total( wc_get_order( $o->get_id() ) ) && any_note_matches( $o, '/already has a payment on it, so it cannot be replaced/' ), notes( $o ) );

	// Too many replacements.
	fake_reset();
	list( $b ) = inv_live();
	$b->update_meta_data( WQMS_Order_Sync::META_GENERATION, WQMS_Square_Invoice::MAX_REISSUES );
	$b->save_meta_data();
	$b = inv_change_order( wc_get_order( $b->get_id() ) );
	WQMS_Square_Invoice::run_reissue( $b->get_id(), 1, 0 );
	check( 'after the limit it is not replaced again by itself, and a note says so', 0 === count( fake_calls( 'POST /v2/invoices/.+/cancel' ) ) && any_note_matches( $b, '/already been replaced several times/' ), notes( $b ) );

	// Nothing to do: changed back.
	fake_reset();
	list( $c ) = inv_live();
	$calls = count( fake_calls() );
	WQMS_Square_Invoice::run_reissue( $c->get_id(), 1, 0 );
	check( 'the balance did not change: an automatic replacement does nothing at all', count( fake_calls() ) === $calls );

	// Nothing owed now (the deposit was raised to the whole total): the invoice is cancelled, not replaced.
	fake_reset();
	list( $d, $id ) = inv_live();
	$rows   = WQMS_Catering_Payment::payments( $d );
	$rows[] = array( 'amount' => 82.50, 'status' => 'completed', 'method' => 'cash', 'id' => '', 'kind' => 'balance', 'time' => time(), 'user' => 0 );
	$d->update_meta_data( WQMS_Catering_Payment::META_PAYMENTS, $rows );
	$d->save();

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'a balance that fell to nothing queues a cancel, not a replacement', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CANCEL, array( $d->get_id(), 1 ) ) && ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $d->get_id(), 1, 0 ) ) );
	}

	WQMS_Square_Invoice::run_reissue( $d->get_id(), 1, 1 );
	check( 'asking for a replacement when nothing is owed says so and changes nothing', any_note_matches( $d, '/nothing is owed on this order/' ) && 'UNPAID' === $FAKE['invoices'][ $id ]['status'] );
	WQMS_Square_Invoice::run_cancel( $d->get_id(), 1 );
	check( 'the cancel job then cancels it', 'CANCELED' === $FAKE['invoices'][ $id ]['status'] );
	inv_off();
} );

test( 'T51', 'Cancel and replace: retries for Square being down, one clear note for a refusal, and a replacement interrupted half way picks up where it stopped', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	// Cancel: Square down.
	fake_reset();
	list( $a, $ia ) = inv_live();
	$a->update_status( 'cancelled', 'Test. ' );
	fake_error( 'POST /v2/invoices/.+/cancel', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try later.' );
	WQMS_Square_Invoice::run_cancel( $a->get_id(), 1 );
	check( 'cancel, Square down: still open, no failure note yet', 'UNPAID' === $FAKE['invoices'][ $ia ]['status'] && ! any_note_matches( $a, '/Could not cancel the invoice in Square/' ) );
	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'cancel, Square down: a second attempt is scheduled', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CANCEL, array( $a->get_id(), 2 ) ) );
	}
	WQMS_Square_Invoice::run_cancel( $a->get_id(), 2 );
	check( 'the second attempt cancels it', 'CANCELED' === $FAKE['invoices'][ $ia ]['status'] );

	// Cancel: refused for good, said once.
	fake_reset();
	list( $b ) = inv_live();
	$b->update_status( 'cancelled', 'Test. ' );
	fake_error( 'POST /v2/invoices/.+/cancel', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'Not allowed.' );
	WQMS_Square_Invoice::run_cancel( $b->get_id(), 1 );
	fake_error( 'POST /v2/invoices/.+/cancel', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'Not allowed.' );
	WQMS_Square_Invoice::run_cancel( $b->get_id(), 1 );
	check( 'cancel refused: one note with the reason, however often it is tried', 1 === count( array_filter( notes( $b ), function ( $n ) { return false !== strpos( $n, 'Could not cancel the invoice in Square' ); } ) ), notes( $b ) );

	// Replace: the old invoice cannot be cancelled, the new one is made anyway and the old one is named.
	fake_reset();
	list( $c, $ic ) = inv_live();
	$c = inv_change_order( $c );
	fake_error( 'POST /v2/invoices/.+/cancel', 400, 'INVALID_REQUEST_ERROR', 'BAD_REQUEST', 'Not allowed.' );
	WQMS_Square_Invoice::run_reissue( $c->get_id(), 1, 0 );
	$c2 = wc_get_order( $c->get_id() );
	check( 'replace, old one refused: the order says to cancel it by hand, and carries on', any_note_matches( $c, '/could not be cancelled.*Cancel it in Square yourself/s' ) && '' === (string) $c2->get_meta( WQMS_Square_Invoice::META_RETIRE ) && '' === inv_sq_id( $c2 ), notes( $c ) );

	// Replace: interrupted by Square being down, resumed.
	fake_reset();
	list( $d, $id ) = inv_live();
	$d = inv_change_order( $d );
	fake_error( 'POST /v2/invoices/.+/cancel', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Down.' ); // The cancel step, after the order has let go.
	WQMS_Square_Invoice::run_reissue( $d->get_id(), 1, 0 );
	$mid = wc_get_order( $d->get_id() );
	check( 'interrupted: the order already let go of the old invoice and its Square order, and remembers what is left to cancel', ! WQMS_Square_Invoice::has_invoice( $mid ) && '' === inv_sq_id( $mid ) && $id === ( (array) $mid->get_meta( WQMS_Square_Invoice::META_RETIRE ) )['invoice_id'], $mid->get_meta( WQMS_Square_Invoice::META_RETIRE ) );
	check( 'interrupted: the old invoice is still open in Square for now', 'UNPAID' === $FAKE['invoices'][ $id ]['status'] );
	$generation = (int) $mid->get_meta( WQMS_Order_Sync::META_GENERATION );
	WQMS_Square_Invoice::run_reissue( $d->get_id(), 2, 0 );
	$end = wc_get_order( $d->get_id() );
	check( 'resumed: the old invoice is cancelled, nothing left to cancel, and the order was not detached a second time', 'CANCELED' === $FAKE['invoices'][ $id ]['status'] && '' === (string) $end->get_meta( WQMS_Square_Invoice::META_RETIRE ) && $generation === (int) $end->get_meta( WQMS_Order_Sync::META_GENERATION ) );
	inv_off();
} );

test( 'T52', 'A cancelled order that comes back gets a new invoice; the order actions; the idempotency key and invoice number only change for a replacement', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE, $theorder;

	fake_reset();
	list( $o, $inv ) = inv_live();
	$o->update_status( 'cancelled', 'Test. ' );
	WQMS_Square_Invoice::run_cancel( $o->get_id(), 1 );
	check( 'cancelled with its invoice', 'CANCELED' === WQMS_Square_Invoice::status( wc_get_order( $o->get_id() ) ) );

	$o = wc_get_order( $o->get_id() );
	$o->update_status( 'processing', 'Test: staff put the order back. ' );

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'putting it back on queues a replacement invoice', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $o->get_id(), 1, 0 ) ) );
	}

	WQMS_Square_Invoice::run_reissue( $o->get_id(), 1, 0 );
	$back = wc_get_order( $o->get_id() );
	check( 'it let go of the cancelled invoice order and a new invoice is queued; still processing', '' === inv_sq_id( $back ) && 1 === (int) $back->get_meta( WQMS_Order_Sync::META_GENERATION ) && 'processing' === $back->get_status() );
	WQMS_Order_Sync::run_push( $o->get_id(), 1 );
	inv_scopes();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$again = wc_get_order( $o->get_id() );
	check( 'a new live invoice exists with the "-2" number', 'UNPAID' === WQMS_Square_Invoice::status( $again ) && 'WC-' . number( $o ) . '-2' === $again->get_meta( WQMS_Square_Invoice::META_NUMBER ) );

	// Keys and numbers.
	$fresh = make_order();
	$old   = substr( hash( 'sha256', implode( '|', array( 'order', $fresh->get_id(), $fresh->get_order_key() ) ) ), 0, 45 );
	check( 'the idempotency key of an ordinary order is exactly what it always was', $old === WQMS_Order_Sync::order_idempotency_key( $fresh ) );
	check( 'the key differs once the order has been replaced', WQMS_Order_Sync::order_idempotency_key( $again ) !== substr( hash( 'sha256', implode( '|', array( 'order', $again->get_id(), $again->get_order_key() ) ) ), 0, 45 ) );

	// Order actions.
	$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );

	if ( $admin ) {
		$prev = get_current_user_id();
		wp_set_current_user( (int) $admin[0] );
		$theorder = $again;
		$actions  = WQMS_Square_Invoice::add_order_action( array() );
		check( 'an order with an invoice is offered Create, Refresh and Re-issue', isset( $actions[ WQMS_Square_Invoice::ORDER_ACTION ], $actions[ WQMS_Square_Invoice::ORDER_ACTION_SYNC ], $actions[ WQMS_Square_Invoice::ORDER_ACTION_REISSUE ] ) );
		$theorder = make_catering( array( 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ), 'deposit' => '27.50' ) );
		$actions  = WQMS_Square_Invoice::add_order_action( array() );
		check( 'an order with no invoice is not offered Refresh or Re-issue', ! isset( $actions[ WQMS_Square_Invoice::ORDER_ACTION_SYNC ] ) && ! isset( $actions[ WQMS_Square_Invoice::ORDER_ACTION_REISSUE ] ) );

		if ( function_exists( 'as_has_scheduled_action' ) ) {
			// "Create Square invoice" on an order whose invoice was cancelled means a new one.
			$again->update_meta_data( WQMS_Square_Invoice::META_STATUS, 'CANCELED' );
			$again->save_meta_data();
			WQMS_Square_Invoice::handle_order_action( wc_get_order( $again->get_id() ) );
			check( '"Create Square invoice" on a cancelled invoice queues a replacement', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $again->get_id(), 1, 1 ) ) );
			WQMS_Square_Invoice::handle_reissue_action( wc_get_order( $again->get_id() ) );
			check( '"Re-issue Square invoice" queues a manual replacement', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_REISSUE, array( $again->get_id(), 1, 1 ) ) );
		}

		wp_set_current_user( $prev );
		$theorder = null;
	}

	inv_off();
} );

/* =============================================================================
 * CATERING INVOICES, EXISTING ORDERS AND SEVERAL STORES (Phase 7)
 * ========================================================================== */

/** What Square said a store's token may do (so no call is needed). */
function set_scopes( $store, $token, array $scopes ) {
	set_transient( 'wqms_scopes_' . md5( $store . '|sandbox|' . $token ), $scopes, 600 );
}

function all_scopes() {
	return array( 'ORDERS_READ', 'ORDERS_WRITE', 'INVOICES_READ', 'INVOICES_WRITE' );
}

test( 'T56', 'Catering invoice: made in the same request as the push, with no background job having to run', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	$FAKE['calc'] = true;
	inv_on();
	inv_scopes();

	// The route a real order takes: the deposit is paid, the order becomes Preparing, and it is sent to Square in the request.
	$o = make_catering( array( 'status' => 'processing', 'deposit' => '27.50', 'pickup_at' => future_ts( 5 ), 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	check( 'the order starts outside Square, with no invoice', '' === (string) meta( $o, WQMS_Order_Sync::META_ORDER_ID ) && ! WQMS_Square_Invoice::has_invoice( $o ) );

	check( 'sending it now reports success', true === WQMS_Order_Sync::push_now( $o->get_id() ) );

	$fresh = wc_get_order( $o->get_id() );
	check( 'it is in Square', 'SQ1' === (string) $fresh->get_meta( WQMS_Order_Sync::META_ORDER_ID ) );
	check( 'and it already has its invoice, without any queued job being run', WQMS_Square_Invoice::has_invoice( $fresh ) && 'UNPAID' === WQMS_Square_Invoice::status( $fresh ), WQMS_Square_Invoice::status( $fresh ) );
	check( 'exactly one invoice was made and published', 1 === count( fake_calls( 'POST /v2/invoices' ) ) && 1 === count( fake_calls( 'POST /v2/invoices/.+/publish' ) ) );

	// The background job the push also queued runs later and finds nothing left to do.
	$calls = inv_calls_that_change_square();
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	check( 'the queued job afterwards changes nothing in Square', inv_calls_that_change_square() === $calls && 1 === count( $FAKE['invoices'] ) );

	// Paid in full online: no invoice, even though it is sent the same way.
	fake_reset();
	$FAKE['calc'] = true;
	inv_scopes();
	$full = make_catering( array( 'status' => 'processing', 'deposit' => '110.00', 'pickup_at' => future_ts( 5 ), 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	WQMS_Order_Sync::push_now( $full->get_id() );
	check( 'an order paid in full online is sent but gets no invoice', 0 === count( fake_calls( 'POST /v2/invoices' ) ) );

	// Invoices off: the push is unchanged.
	fake_reset();
	$FAKE['calc'] = true;
	inv_off();
	settings();
	$off = make_catering( array( 'status' => 'processing', 'deposit' => '27.50', 'pickup_at' => future_ts( 5 ), 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	WQMS_Order_Sync::push_now( $off->get_id() );
	check( 'with invoices off the order still reaches Square and nothing is invoiced', '' !== (string) meta( wc_get_order( $off->get_id() ), WQMS_Order_Sync::META_ORDER_ID ) && 0 === count( fake_calls( 'POST /v2/invoices' ) ) );
	inv_off();
} );

test( 'T57', 'The whole catering journey: deposit paid, Preparing, sent to Square, invoice for the balance, paid at the counter in cash, picked up', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	$FAKE['calc'] = true;
	inv_on();
	inv_scopes();

	// 1. The customer has paid the upfront amount on the pay page: the order is still Pending payment with that payment on it.
	$o = make_catering( array( 'status' => 'pending', 'deposit' => '27.50', 'pickup_at' => future_ts( 5 ), 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	$o->update_meta_data( '_wqms_prepay', 'yes' );
	$o->save_meta_data();
	check( 'before: pending, not in Square, no invoice', 'pending' === wc_get_order( $o->get_id() )->get_status() && ! WQMS_Square_Invoice::has_invoice( wc_get_order( $o->get_id() ) ) );

	// 2. The payment is confirmed (the real route): nobody touches WP admin from here on.
	check( 'the deposit confirms the order', true === WQMS_Catering_Payment::confirm( wc_get_order( $o->get_id() ), 'deposit' ) );

	$a = wc_get_order( $o->get_id() );
	check( 'it is Preparing', 'processing' === $a->get_status() );
	check( 'it was sent to Square by itself', 'SQ1' === (string) $a->get_meta( WQMS_Order_Sync::META_ORDER_ID ), (string) $a->get_meta( WQMS_Order_Sync::META_ORDER_ID ) );
	check( 'and the invoice was made by itself, with no job run by hand', WQMS_Square_Invoice::has_invoice( $a ) && 'UNPAID' === WQMS_Square_Invoice::status( $a ), WQMS_Square_Invoice::status( $a ) );

	$inv_id = (string) $a->get_meta( WQMS_Square_Invoice::META_ID );
	$inv    = $FAKE['invoices'][ $inv_id ];
	check( 'the pickup ticket is paid by the deposit and listed with its pickup (the store works it in Square)', abs( $FAKE['orders']['SQ1']['total_money']['amount'] - 2750 ) <= 5 && 0 === (int) $FAKE['orders']['SQ1']['net_amount_due_money']['amount'] && ! empty( $FAKE['orders']['SQ1']['fulfillments'] ) && 'wqms-balance-due' === $FAKE['orders']['SQ1']['discounts'][0]['uid'] );
	check( 'the invoice is on its own balance order and its number carries the order number', inv_sq_id( $a ) === $inv['order_id'] && 'SQ1' !== $inv['order_id'] && 'WC-' . number( $a ) === $inv['invoice_number'] && false !== strpos( $inv['title'], '#' . number( $a ) ) );
	check( 'it asks for the balance only (82.50), the deposit shows as a credit line, Square emails nobody', abs( (int) $inv['payment_requests'][0]['computed_amount_money']['amount'] - 8250 ) <= 5 && 'wqms-deposit-credit' === $FAKE['orders'][ $inv['order_id'] ]['discounts'][0]['uid'] && 'SHARE_MANUALLY' === $inv['delivery_method'] );
	check( 'the "Pay remaining" link is the invoice page, not the website checkout', '' !== WQMS_Square_Invoice::balance_url( $a ) && 0.0 === (float) WQMS_Catering_Payment::amount_due( $a ) );

	// 2b. The store works the order in Square (the paid pickup ticket is listed there) while the balance is still owed.
	$FAKE['orders']['SQ1']['fulfillments'][0]['state'] = 'RESERVED';
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );
	check( 'In progress in Square: the order stays Preparing here', 'processing' === wc_get_order( $o->get_id() )->get_status() );
	$FAKE['orders']['SQ1']['fulfillments'][0]['state'] = 'PREPARED';
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );
	check( 'Ready in Square: the order becomes Ready for pickup here, balance still owed', WQMS_Order_Status::PREPARED === wc_get_order( $o->get_id() )->get_status() && 82.5 === round( (float) WQMS_Catering_Payment::remaining( wc_get_order( $o->get_id() ) ), 2 ) );

	// 3. The customer comes to the store; the manager records the balance on the invoice in Square, in cash.
	fake_pay_invoice( $inv_id, array( array( 'id' => 'TND-CASH', 'type' => 'CASH', 'payment_id' => 'PAYCASH1', 'amount_money' => array( 'amount' => 8250, 'currency' => 'AUD' ) ) ) );

	// Square tells the website (the webhook): the order is brought up to date in that same request.
	WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => $inv_id, 'status' => 'PAID' ) ), 'MERCHANT-TEST' );

	$b    = wc_get_order( $o->get_id() );
	$rows = ledger( $o );
	check( 'the website shows the invoice as Paid', 'PAID' === WQMS_Square_Invoice::status( $b ) );
	check( 'the balance is on the order as a cash payment, so the order is paid in full', 2 === count( $rows ) && 'cash' === $rows[1]['method'] && 0.0 === (float) WQMS_Catering_Payment::remaining( $b ), $rows );
	check( 'the website took no payment in Square for the balance (only the deposit on the ticket)', 1 === count( fake_calls( 'POST /v2/payments.*' ) ) && 'SQ1' === fake_calls( 'POST /v2/payments.*' )[0]['body']['order_id'] );

	// 4. The manager marks the order Picked up in Square: the website follows.
	$FAKE['orders']['SQ1']['fulfillments'][0]['state'] = 'COMPLETED';
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );
	$c = wc_get_order( $o->get_id() );
	check( 'the order is Completed on the website', 'completed' === $c->get_status() );
	check( 'nothing is double-recorded when it is picked up', 2 === count( ledger( $o ) ) && 0.0 === (float) WQMS_Catering_Payment::remaining( $c ) );

	$render = function ( WC_Order $order ) {
		$email_heading      = 'Picked up';
		$additional_content = '';
		$sent_to_admin      = false;
		$plain_text         = true;
		$email              = null;
		ob_start();
		include WQMS_PLUGIN_DIR . 'templates/emails/plain/customer-completed-order.php';

		return ob_get_clean();
	};

	check( 'the final email says paid in full', false !== strpos( $render( $c ), 'paid in full' ) );
	inv_off();
} );

test( 'T58', 'Square refuses the phone number: the customer is made without it and the invoice still goes ahead', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	inv_on();
	$o = inv_order( array( 'phone' => '0412345678', 'email' => 'phone.trouble@example.com' ) );
	inv_scopes();

	fake_error( 'POST /v2/customers', 400, 'INVALID_REQUEST_ERROR', 'INVALID_PHONE_NUMBER', 'Expected phone_number to be a valid phone number.' );
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );

	$fresh  = wc_get_order( $o->get_id() );
	$makes  = fake_calls( 'POST /v2/customers' );
	check( 'the invoice was made', WQMS_Square_Invoice::has_invoice( $fresh ) && 'UNPAID' === WQMS_Square_Invoice::status( $fresh ) && '' === (string) $fresh->get_meta( WQMS_Square_Invoice::META_ERROR ), (string) $fresh->get_meta( WQMS_Square_Invoice::META_ERROR ) );
	check( 'the customer was asked for twice: first with the phone, then without it', 2 === count( $makes ) && isset( $makes[0]['body']['phone_number'] ) && ! isset( $makes[1]['body']['phone_number'] ), $makes );
	check( 'the email, which the invoice needs, was kept', 'phone.trouble@example.com' === ( $makes[1]['body']['email_address'] ?? '' ) );

	// Another kind of customer error is still reported, not hidden.
	fake_reset();
	$p = inv_order( array( 'email' => 'other.trouble@example.com' ) );
	inv_scopes();
	fake_error( 'POST /v2/customers', 400, 'INVALID_REQUEST_ERROR', 'INVALID_EMAIL_ADDRESS', 'Bad email.' );
	WQMS_Square_Invoice::run_create( $p->get_id(), 1 );
	check( 'a different customer error is not retried and is reported on the order', 1 === count( fake_calls( 'POST /v2/customers' ) ) && '' !== (string) wc_get_order( $p->get_id() )->get_meta( WQMS_Square_Invoice::META_ERROR ) );
	inv_off();
} );

test( 'T59', 'Split: every step can be repeated (settling the ticket, the balance order, the invoice), and an order with no deposit keeps its invoice on the ticket', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	// Settling the ticket is interrupted: the payment is taken but PayOrder fails.
	fake_reset();
	inv_on();
	$o = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/orders/.+/pay', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try later.' );
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$mid = wc_get_order( $o->get_id() );
	check( 'PayOrder down: no invoice yet, no balance order, nothing said as a failure yet', ! WQMS_Square_Invoice::has_invoice( $mid ) && '' === inv_sq_id( $mid ) && '' === (string) $mid->get_meta( WQMS_Square_Invoice::META_TICKET ) );

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		check( 'a second attempt is scheduled', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $o->get_id(), 2 ) ) );
	}

	WQMS_Square_Invoice::run_create( $o->get_id(), 2 );
	$end = wc_get_order( $o->get_id() );
	check( 'the second attempt settles the ticket and makes the invoice', '' !== (string) $end->get_meta( WQMS_Square_Invoice::META_TICKET ) && 'UNPAID' === WQMS_Square_Invoice::status( $end ) );
	check( 'the ticket was discounted once, not twice', 1 === count( $FAKE['orders']['SQ1']['discounts'] ) );

	// The invoice step fails after the ticket is settled: the retry does not settle again or make a second balance order.
	fake_reset();
	$p = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/invoices', 500, 'API_ERROR', 'INTERNAL_SERVER_ERROR', 'Try later.' );
	WQMS_Square_Invoice::run_create( $p->get_id(), 1 );
	$half = wc_get_order( $p->get_id() );
	check( 'invoice step down: ticket settled, balance order made, no invoice', '' !== (string) $half->get_meta( WQMS_Square_Invoice::META_TICKET ) && '' !== inv_sq_id( $half ) && ! WQMS_Square_Invoice::has_invoice( $half ) );
	$pays   = count( fake_calls( 'POST /v2/payments' ) );
	$orders = count( fake_calls( 'POST /v2/orders' ) );
	WQMS_Square_Invoice::run_create( $p->get_id(), 2 );
	check( 'the retry makes the invoice on the same balance order', 'UNPAID' === WQMS_Square_Invoice::status( wc_get_order( $p->get_id() ) ) && count( fake_calls( 'POST /v2/payments' ) ) === $pays && count( fake_calls( 'POST /v2/orders' ) ) === $orders );

	// The Square order is already paid (an earlier run settled it but stopped before writing that down).
	fake_reset();
	$q = inv_order();
	inv_scopes();
	$FAKE['orders']['SQ1']['tenders']              = array( array( 'id' => 'T', 'type' => 'OTHER', 'payment_id' => 'EARLIER', 'amount_money' => array( 'amount' => 2750, 'currency' => 'AUD' ) ) );
	$FAKE['orders']['SQ1']['net_amount_due_money'] = array( 'amount' => 0, 'currency' => 'AUD' );
	WQMS_Square_Invoice::run_create( $q->get_id(), 1 );
	check( 'a ticket already settled is recognised: no second payment, the invoice is made', 0 === count( fake_calls( 'POST /v2/payments' ) ) && 'UNPAID' === WQMS_Square_Invoice::status( wc_get_order( $q->get_id() ) ) && 'existing' === (string) wc_get_order( $q->get_id() )->get_meta( WQMS_Square_Invoice::META_TICKET ) );

	// Square refuses the ticket payment for good: reported, nothing invoiced.
	fake_reset();
	$r = inv_order();
	inv_scopes();
	fake_error( 'POST /v2/payments', 400, 'INVALID_REQUEST_ERROR', 'ORDER_TOTAL_MISMATCH', 'No.' );
	WQMS_Square_Invoice::run_create( $r->get_id(), 1 );
	check( 'a refusal is reported on the order and nothing is invoiced', '' !== meta( $r, WQMS_Square_Invoice::META_ERROR ) && ! WQMS_Square_Invoice::has_invoice( wc_get_order( $r->get_id() ) ) );

	// No deposit at all: the whole total is owed, the invoice stays on the ticket as before.
	fake_reset();
	$n = inv_order( array( 'deposit' => '0.00', 'payments' => array() ) );
	inv_scopes();
	WQMS_Square_Invoice::run_create( $n->get_id(), 1 );
	$nn = wc_get_order( $n->get_id() );
	check( 'no deposit: the invoice is made, with no separate balance order', 'UNPAID' === WQMS_Square_Invoice::status( $nn ) && '' === (string) $nn->get_meta( WQMS_Square_Invoice::META_BALANCE_ORDER ) );
	check( 'it is on Square order SQ1 and carries no payment', 'SQ1' === array_values( $FAKE['invoices'] )[0]['order_id'] && 0 === count( fake_calls( 'POST /v2/payments' ) ) );
	inv_off();
} );

test( 'T60', 'The store is told where everything is (orders, invoices) and is warned when an order is picked up before its invoice is paid', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	fake_reset();
	list( $o, $inv ) = inv_live();

	$text = WQMS_Square_Invoice::store_instruction( $o );
	check( 'the instruction names the invoice, the amount and both places in Square', false !== strpos( $text, 'WC-' . number( $o ) ) && false !== strpos( $text, '82.50' ) && false !== strpos( $text, 'Payments and invoices > Orders' ) && false !== strpos( $text, 'Payments and invoices > Invoices' ), $text );
	check( 'an order with no invoice gets no such instruction', '' === WQMS_Square_Invoice::store_instruction( make_catering( array( 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) ) ) );

	$o->update_status( 'completed', 'Test: picked up. ' );
	check( 'picked up with the invoice unpaid: a note says how much is still owed and where to collect it', any_note_matches( $o, '/picked up, but Square invoice WC-' . number( $o ) . ' is still unpaid \(.*82\.50 owed\)/' ), notes( $o ) );

	fake_reset();
	list( $p, $ip ) = inv_live();
	fake_pay_invoice( $ip );
	WQMS_Square_Invoice::run_sync( $p->get_id(), 1 );
	$p->update_status( 'completed', 'Test: picked up. ' );
	check( 'picked up after the invoice is paid: no warning', ! any_note_matches( $p, '/is still unpaid/' ), notes( $p ) );
	check( 'and no instruction is shown for a paid invoice', '' === WQMS_Square_Invoice::store_instruction( wc_get_order( $p->get_id() ) ) );
	inv_off();
} );

test( 'T61', 'Picked up in Square before the balance is paid: the website order is held (not completed), the store is emailed once, and it completes by itself when the invoice is paid', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	list( $o, $inv ) = inv_live();

	$mails = array();
	$catch = static function ( $short, $atts ) use ( &$mails ) {
		$mails[] = $atts;

		return true; // Pretend it was sent: nothing leaves the test.
	};
	add_filter( 'pre_wp_mail', $catch, 10, 2 );

	// The manager marks the pickup done in Square while the invoice is unpaid.
	$FAKE['orders']['SQ1']['fulfillments'][0]['state'] = 'COMPLETED';
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );

	$a = wc_get_order( $o->get_id() );
	check( 'the website order is NOT completed', 'completed' !== $a->get_status() && 'processing' === $a->get_status(), $a->get_status() );
	check( 'it is remembered as held', '1' === (string) $a->get_meta( WQMS_Square_Invoice::META_HELD ) );
	check( 'a note says Square shows Picked up, how much is owed, and that it completes after payment', any_note_matches( $o, '/Picked up, but invoice WC-' . number( $o ) . ' is still unpaid \(.*82\.50 owed\)/' ) && any_note_matches( $o, '/completes by itself/' ), notes( $o ) );
	check( 'the store and admin are emailed, naming the order, the amount and the invoice', 1 === count( $mails ) && false !== strpos( (string) $mails[0]['message'], '82.50' ) && false !== strpos( (string) $mails[0]['message'], 'WC-' . number( $o ) ) && false !== strpos( (string) $mails[0]['subject'], '#' . number( $o ) ), $mails );
	check( 'the admin address is a recipient', in_array( get_option( 'admin_email' ), array_map( 'trim', explode( ',', implode( ',', (array) $mails[0]['to'] ) ) ), true ), $mails[0]['to'] ?? null );
	$body = (string) $mails[0]['message'];
	check( 'it is a proper email in the same layout as the other catering emails: order number, balance box, customer, summary, steps', false !== strpos( $body, 'Order No.' ) && false !== strpos( $body, 'Outstanding balance' ) && false !== strpos( $body, 'How to settle this' ) && false !== strpos( $body, 'Paid to date' ) && false !== strpos( $body, 'Order Summary' ) && false !== stripos( $body, '<table' ), substr( $body, 0, 400 ) );
	check( 'it carries no link into the WordPress admin', false === stripos( $body, 'wp-admin' ) && false === stripos( $body, 'action=edit' ) && false === stripos( $body, 'page=wc-orders' ), $body );
	$logo = WQMS_Catering_Emails::get_logo_url();
	check( 'the header shows the brand logo picture, ahead of everything else (when the site has a logo)', '' === $logo || ( false !== strpos( $body, 'src="' . $logo . '"' ) && strpos( $body, 'src="' . $logo . '"' ) < strpos( $body, 'Order Summary' ) ), array( $logo, preg_match_all( '/<img[^>]*>/', $body, $mm ) ? array_map( static function ( $t ) { return substr( $t, 0, 90 ); }, $mm[0] ) : 'no img' ) );
	check( 'amounts read as plain dollars, never as an HTML code', false === strpos( $body, '&#36;' ) && false === strpos( (string) $mails[0]['subject'], '&#36;' ) && false !== strpos( (string) $mails[0]['subject'], '$82.50' ) && 0 === strpos( (string) $mails[0]['subject'], 'Action Required:' ), $mails[0]['subject'] );

	// Square repeats the notice: nothing more is sent or noted.
	$notes_before = count( notes( $o ) );
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );
	WQMS_Order_Sync::apply_square_order( wc_get_order( $o->get_id() ), $FAKE['orders']['SQ1'] );
	check( 'a repeat emails nobody again and adds no note', 1 === count( $mails ) && count( notes( $o ) ) === $notes_before, array( count( $mails ), $notes_before, count( notes( $o ) ) ) );
	check( 'and the order is still not completed', 'completed' !== wc_get_order( $o->get_id() )->get_status() );

	// The balance is taken on the invoice (cash at the counter): the website completes by itself.
	fake_pay_invoice( $inv, array( array( 'id' => 'TND-CASH', 'type' => 'CASH', 'payment_id' => 'PAYCASH1', 'amount_money' => array( 'amount' => 8250, 'currency' => 'AUD' ) ) ) );
	WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => $inv, 'status' => 'PAID' ) ), 'MERCHANT-TEST' );

	$b = wc_get_order( $o->get_id() );
	check( 'the invoice is paid and nothing is owed', 'PAID' === WQMS_Square_Invoice::status( $b ) && 0.0 === (float) WQMS_Catering_Payment::remaining( $b ) );
	check( 'the order is now Completed, with no action from anyone on the website', 'completed' === $b->get_status(), $b->get_status() );
	check( 'the hold is cleared and a note says why it completed', '' === (string) $b->get_meta( WQMS_Square_Invoice::META_HELD ) && any_note_matches( $o, '/balance has been paid, so the order Picked up in Square is now completed/' ), notes( $o ) );
	check( 'the balance is recorded once', 2 === count( ledger( $o ) ) );

	WQMS_Square_Invoice::run_sync( $o->get_id(), 1 );
	check( 'reading the invoice again changes nothing', 'completed' === wc_get_order( $o->get_id() )->get_status() && 2 === count( ledger( $o ) ) );

	// An order with no invoice is never held: Picked up completes it as before.
	fake_reset();
	$FAKE['calc'] = true;
	$n            = make_order( array( 'status' => 'processing' ) );
	$n->update_meta_data( WQMS_Order_Sync::META_ORDER_ID, 'SQN' );
	$n->save_meta_data();
	$sq_n = array( 'id' => 'SQN', 'state' => 'OPEN', 'fulfillments' => array( array( 'uid' => 'F1', 'type' => 'PICKUP', 'state' => 'COMPLETED' ) ) );
	WQMS_Order_Sync::apply_square_order( wc_get_order( $n->get_id() ), $sq_n );
	check( 'a normal order picked up in Square completes as always', 'completed' === wc_get_order( $n->get_id() )->get_status() && '' === (string) wc_get_order( $n->get_id() )->get_meta( WQMS_Square_Invoice::META_HELD ) );

	remove_filter( 'pre_wp_mail', $catch, 10 );
	inv_off();
} );

test( 'T62', 'The Square ticket says where the balance is: the pickup note names the invoice, and the credit line is plainly not a discount', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	list( $o, $inv ) = inv_live();

	$note = (string) $FAKE['orders']['SQ1']['fulfillments'][0]['pickup_details']['note'];
	check( 'the pickup note ends with a paragraph of its own: collect the balance on the invoice, by number', 1 === preg_match( '/Website order \d+\.\n\nCOLLECT \D*82\.50 AT PICKUP ON SQUARE INVOICE WC-' . number( $o ) . '\.$/', $note ), $note );
	check( 'the first paragraph is the catering note as before (paid, receipt, order number) and no longer mentions collecting', false !== strpos( explode( "\n\n", $note )[0], 'PAID' ) && false === strpos( explode( "\n\n", $note )[0], 'COLLECT' ), $note );

	$disc = $FAKE['orders']['SQ1']['discounts'][0];
	check( 'the credit line on the ticket carries no wording at all (only its amount)', ! isset( $disc['name'] ) && 'wqms-balance-due' === $disc['uid'], $disc );

	// An order with no invoice (switch off) says nothing about one.
	inv_off();
	$plain = make_catering( array( 'status' => 'processing', 'deposit' => '27.50', 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) );
	check( 'invoices off: the note does not mention an invoice', false === strpos( WQMS_Order_Sync::catering_note( $plain ), 'INVOICE' ), WQMS_Order_Sync::catering_note( $plain ) );

	// Paid in full: nothing to collect, so nothing to point to.
	inv_on();
	$full = make_catering( array( 'status' => 'processing', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) );
	check( 'paid in full: the note asks to collect nothing and names no invoice', false === strpos( WQMS_Order_Sync::catering_note( $full ), 'INVOICE' ) && false !== strpos( WQMS_Order_Sync::catering_note( $full ), 'PAID IN FULL' ) );
	inv_off();
} );

test( 'T63', 'Square refusing an unnamed credit line: it is made again with a short name and the invoice still goes ahead', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;
	fake_reset();
	inv_on();
	$o = inv_order();
	inv_scopes();
	fake_error( 'PUT /v2/orders/.+', 400, 'INVALID_REQUEST_ERROR', 'MISSING_REQUIRED_PARAMETER', 'name is required' );
	WQMS_Square_Invoice::run_create( $o->get_id(), 1 );
	$o = wc_get_order( $o->get_id() );

	check( 'the invoice was made', WQMS_Square_Invoice::has_invoice( $o ) && 'UNPAID' === WQMS_Square_Invoice::status( $o ), WQMS_Square_Invoice::status( $o ) );
	check( 'the ticket got its credit line with the short fallback name, once', 1 === count( $FAKE['orders']['SQ1']['discounts'] ) && 'Balance due at pickup' === $FAKE['orders']['SQ1']['discounts'][0]['name'], $FAKE['orders']['SQ1']['discounts'] ?? null );
	check( 'the ticket is settled', 0 === (int) $FAKE['orders']['SQ1']['net_amount_due_money']['amount'] );
	inv_off();
} );

test( 'T53', 'Existing orders: which open orders are waiting for an invoice, and creating them a batch at a time', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	if ( ! function_exists( 'as_has_scheduled_action' ) ) {
		skip_test( 'Action Scheduler is not available, so queued jobs cannot be looked at' );
	}

	global $FAKE;

	fake_reset();
	inv_off();
	settings(); // The orders below are placed while the feature is off, like orders from before it was switched on.
	$a    = inv_order();                                      // Preparing, in Square, balance owed.
	$b    = inv_order( array( 'status' => WQMS_Order_Status::PREPARED ) ); // Ready.
	$c    = inv_order( array( 'status' => 'completed' ) );     // Already picked up.
	$d    = inv_order( array( 'status' => 'on-hold' ) );       // Still a request.
	$e    = make_catering( array( 'status' => 'processing', 'deposit' => '27.50', 'payments' => array( array( 27.50, 'completed', 'wHEa' ) ) ) ); // Not in Square.
	$f    = inv_order( array( 'deposit' => '110.00', 'payments' => array( array( 110.00, 'completed', 'Xy12' ) ) ) ); // Paid in full.
	$n    = make_order( array( 'status' => 'processing' ) );   // A normal order.
	WQMS_Order_Sync::run_push( $n->get_id(), 1 );

	inv_on();
	set_scopes( T_STORE, T_TOKEN, all_scopes() );
	$waiting = WQMS_Invoice_Admin::waiting( true );
	check( 'Preparing and Ready orders in Square with a balance are waiting', in_array( $a->get_id(), $waiting, true ) && in_array( $b->get_id(), $waiting, true ) );
	check( 'a picked-up order, a request on hold, an order paid in full and a normal order are not', ! array_intersect( array( $c->get_id(), $d->get_id(), $f->get_id(), $n->get_id() ), $waiting ) );
	check( 'an order not in Square yet is not waiting, and is counted as "not in Square yet"', ! in_array( $e->get_id(), $waiting, true ) && in_array( $e->get_id(), WQMS_Invoice_Admin::waiting( false ), true ) );
	check( 'oldest first', array_search( $a->get_id(), $waiting, true ) < array_search( $b->get_id(), $waiting, true ) );

	// An order that has an invoice is not waiting.
	WQMS_Square_Invoice::remember( $b, array( 'id' => 'inv:b', 'invoice_number' => 'WC-B', 'version' => 1, 'status' => 'UNPAID' ) );
	$b->save_meta_data();
	check( 'an order that already has an invoice is not waiting', ! in_array( $b->get_id(), WQMS_Invoice_Admin::waiting( true ), true ) );

	// A batch.
	as_unschedule_all_actions( WQMS_Square_Invoice::HOOK_CREATE );
	$total  = count( WQMS_Invoice_Admin::waiting( true ) );
	$result = WQMS_Invoice_Admin::backfill( 1 );
	check( 'a batch of one queues one job and says how many are left', 1 === $result['queued'] && $total - 1 === $result['left'] && 0 === $result['blocked'], $result );
	$oldest = WQMS_Invoice_Admin::waiting( true )[0];
	check( 'the first of the waiting orders is the one queued', as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( reset( $waiting ), 1 ) ) || as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $oldest, 1 ) ) );

	// A store that cannot make invoices right now is left alone, and counted.
	as_unschedule_all_actions( WQMS_Square_Invoice::HOOK_CREATE );
	set_scopes( T_STORE, T_TOKEN, array( 'ORDERS_READ', 'ORDERS_WRITE' ) );
	$blocked = WQMS_Invoice_Admin::backfill( 5 );
	check( 'a store without the invoice permissions: nothing queued, its orders counted as blocked', 0 === $blocked['queued'] && $blocked['blocked'] >= 1 && ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $a->get_id(), 1 ) ), $blocked );

	// The jobs, once they run, make the invoices and nothing else changes.
	set_scopes( T_STORE, T_TOKEN, all_scopes() );
	WQMS_Square_Invoice::run_create( $a->get_id(), 1 );
	$made = wc_get_order( $a->get_id() );
	check( 'running the job for an old order makes its invoice for the balance', 'UNPAID' === WQMS_Square_Invoice::status( $made ) && abs( (int) $made->get_meta( WQMS_Square_Invoice::META_AMOUNT ) - 8250 ) <= 5 && 'processing' === $made->get_status() );
	check( 'and it is no longer waiting', ! in_array( $a->get_id(), WQMS_Invoice_Admin::waiting( true ), true ) );
	inv_off();
} );

test( 'T54', 'The invoices page: the overview per store, the orders that need attention, and the page itself', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	fake_reset();
	list( $live, $inv ) = inv_live();
	$GLOBALS['t_second_store']    = true;
	$GLOBALS['t_invoice_store_b'] = false;
	set_scopes( T_STORE, T_TOKEN, all_scopes() );

	$failed = inv_order();
	$failed->update_meta_data( WQMS_Square_Invoice::META_ERROR, 'Square said no.' );
	$failed->save_meta_data();
	$waiting = inv_order();

	$data = WQMS_Invoice_Admin::overview();
	check( 'both stores are listed', isset( $data['stores'][ T_STORE ], $data['stores'][ T_STORE_B ] ) );
	check( 'store A is on, connected and ready', $data['stores'][ T_STORE ]['on'] && $data['stores'][ T_STORE ]['connected'] && array() === $data['stores'][ T_STORE ]['missing'], $data['stores'][ T_STORE ] );
	check( 'store B (invoices off) is shown as off and asks Square nothing', ! $data['stores'][ T_STORE_B ]['on'] && array() === $data['stores'][ T_STORE_B ]['missing'] );
	check( 'store A counts its unpaid invoice', ( $data['stores'][ T_STORE ]['counts']['UNPAID'] ?? 0 ) >= 1 && 0 === array_sum( $data['stores'][ T_STORE_B ]['counts'] ) );
	check( 'the live order is in the latest invoices', in_array( $live->get_id(), wp_list_pluck( $data['invoices'], 'id' ), true ) );
	check( 'the failed order is under "needs attention" with its reason', in_array( $failed->get_id(), wp_list_pluck( $data['attention'], 'id' ), true ) && 'Square said no.' === wp_list_pluck( $data['attention'], 'error', 'id' )[ $failed->get_id() ] );
	check( 'the order without an invoice is in the waiting list', in_array( $waiting->get_id(), wp_list_pluck( $data['waiting'], 'id' ), true ) );

	// The page.
	$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );

	if ( $admin ) {
		$prev = get_current_user_id();
		wp_set_current_user( (int) $admin[0] );
		require_once ABSPATH . 'wp-admin/includes/template.php'; // The admin helpers (submit_button) a command-line run does not load.
		ob_start();
		WQMS_Invoice_Admin::render_page();
		$html = ob_get_clean();
		check( 'the page shows the stores, the waiting orders, the batch button and the latest invoices', false !== strpos( $html, 'Test Store' ) && false !== strpos( $html, 'Open orders waiting for an invoice' ) && false !== strpos( $html, 'Create invoices for these orders' ) && false !== strpos( $html, 'Latest invoices' ) && false !== strpos( $html, 'WC-' . number( $live ) ) );
		check( 'and it names the failure', false !== strpos( $html, 'Needs attention' ) && false !== strpos( $html, 'Square said no.' ) );
		check( 'store B is shown as off for invoices', false !== strpos( $html, 'Off for this store' ) );
		wp_set_current_user( 0 );
		ob_start();
		WQMS_Invoice_Admin::render_page();
		check( 'with no permission it draws nothing', '' === ob_get_clean() );
		wp_set_current_user( $prev );
	}

	// The page is only in the menu while the feature is on.
	global $submenu;
	$saved = $submenu;
	$submenu = array();
	inv_off();
	settings();
	WQMS_Invoice_Admin::add_page();
	check( 'feature off: no menu entry', empty( $submenu['woocommerce'] ) );
	inv_on();
	$GLOBALS['t_second_store'] = false;
	$submenu = array( 'woocommerce' => array() );
	$user = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	if ( $user ) {
		wp_set_current_user( (int) $user[0] );
		WQMS_Invoice_Admin::add_page();
		check( 'feature on: the entry is added under WooCommerce', ! empty( $submenu['woocommerce'] ) );
		wp_set_current_user( 0 );
	}
	$submenu = $saved;
	inv_off();
} );

test( 'T55', 'Two stores: each invoice is made, read and paid with its own store\'s token and location, and one seller can never move the other\'s order', function () {
	if ( ! fake_store_ready() ) {
		skip_test( 'this site cannot encrypt a token, so the fake store cannot be connected' );
	}

	global $FAKE;

	fake_reset();
	$GLOBALS['t_second_store']    = true;
	$GLOBALS['t_invoice_store_b'] = true;
	inv_on();
	set_scopes( T_STORE, T_TOKEN, all_scopes() );
	set_scopes( T_STORE_B, T_TOKEN_B, all_scopes() );

	$a = inv_order();
	$b = inv_order( array( 'store' => T_STORE_B ) );
	check( 'the two orders are in their own stores\' Square', 'Bearer ' . T_TOKEN === fake_calls( 'POST /v2/orders' )[0]['auth'] && 'Bearer ' . T_TOKEN_B === fake_calls( 'POST /v2/orders' )[1]['auth'] && T_LOCATION_B === fake_calls( 'POST /v2/orders' )[1]['body']['order']['location_id'] );

	WQMS_Square_Invoice::run_create( $a->get_id(), 1 );
	WQMS_Square_Invoice::run_create( $b->get_id(), 1 );
	$invoices = fake_calls( 'POST /v2/invoices' );
	check( 'two invoices were made', 2 === count( $invoices ), count( $invoices ) );
	check( 'store A\'s invoice used A\'s token and location', 'Bearer ' . T_TOKEN === $invoices[0]['auth'] && T_LOCATION === $invoices[0]['body']['invoice']['location_id'] );
	check( 'store B\'s invoice used B\'s token and location', 'Bearer ' . T_TOKEN_B === $invoices[1]['auth'] && T_LOCATION_B === $invoices[1]['body']['invoice']['location_id'], $invoices[1]['auth'] );
	foreach ( array( 'POST /v2/customers', 'PUT /v2/orders/.+', 'POST /v2/invoices/.+/publish' ) as $match ) {
		$calls = fake_calls( $match );
		$bad   = array_filter( $calls, function ( $c ) { return 'Bearer ' . T_TOKEN !== $c['auth'] && 'Bearer ' . T_TOKEN_B !== $c['auth']; } );
		check( "every $match call carries one of the two stores' tokens", $calls && ! $bad );
	}

	$ia = (string) wc_get_order( $a->get_id() )->get_meta( WQMS_Square_Invoice::META_ID );
	$ib = (string) wc_get_order( $b->get_id() )->get_meta( WQMS_Square_Invoice::META_ID );

	// Notices.
	check( 'a notice from seller A finds only A\'s invoice', null !== WQMS_Square_Invoice::find_order( $ia, 'MERCHANT-TEST' ) && null === WQMS_Square_Invoice::find_order( $ib, 'MERCHANT-TEST' ) );
	check( 'a notice from seller B finds only B\'s invoice', null !== WQMS_Square_Invoice::find_order( $ib, T_MERCHANT_B ) && null === WQMS_Square_Invoice::find_order( $ia, T_MERCHANT_B ) );

	if ( function_exists( 'as_has_scheduled_action' ) ) {
		WQMS_Square_Invoice::handle_event( 'invoice.payment_made', array( 'invoice' => array( 'id' => $ib, 'status' => 'PAID' ) ), 'MERCHANT-TEST' );
		check( 'seller A saying "B\'s invoice was paid" queues nothing', ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_SYNC, array( $b->get_id(), 1 ) ) );
	}

	// Reading and payment, each with its own token.
	fake_pay_invoice( $ib );
	$before = count( fake_calls() );
	WQMS_Square_Invoice::run_sync( $b->get_id(), 1 );
	$mine = array_slice( fake_calls(), $before );
	check( 'reading B\'s invoice used only B\'s token', $mine && ! array_filter( $mine, function ( $c ) { return 'Bearer ' . T_TOKEN_B !== $c['auth']; } ) );
	check( 'B\'s order is paid in full and A\'s is untouched', 0.0 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $b->get_id() ) ) && 'UNPAID' === WQMS_Square_Invoice::status( wc_get_order( $a->get_id() ) ) && 82.5 === (float) WQMS_Catering_Payment::remaining( wc_get_order( $a->get_id() ) ) );

	// One store off, the other on.
	$GLOBALS['t_invoice_store_b'] = false;
	$c = inv_order( array( 'store' => T_STORE_B ) );
	check( 'a store with invoices off: its order gets none ("store_off")', 'store_off' === WQMS_Square_Invoice::skip_reason( $c ) && ! in_array( $c->get_id(), WQMS_Invoice_Admin::waiting( true ), true ) );
	$d = inv_order();
	check( 'the other store is unaffected', in_array( $d->get_id(), WQMS_Invoice_Admin::waiting( true ), true ) );

	// A batch touches only stores that are ready.
	$GLOBALS['t_invoice_store_b'] = true;
	$e = inv_order( array( 'store' => T_STORE_B ) );
	set_scopes( T_STORE_B, T_TOKEN_B, array( 'ORDERS_READ', 'ORDERS_WRITE' ) );
	as_unschedule_all_actions( WQMS_Square_Invoice::HOOK_CREATE );
	$result = WQMS_Invoice_Admin::backfill( 500 );
	check( 'store B not ready: its orders are blocked, store A\'s are queued', $result['blocked'] >= 1 && $result['queued'] >= 1 && ! as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $e->get_id(), 1 ) ) && as_has_scheduled_action( WQMS_Square_Invoice::HOOK_CREATE, array( $d->get_id(), 1 ) ), $result );

	// The overview keeps the stores apart.
	$data = WQMS_Invoice_Admin::overview();
	check( 'the overview counts each store\'s invoices apart', ( $data['stores'][ T_STORE ]['counts']['UNPAID'] ?? 0 ) >= 1 && 1 === ( $data['stores'][ T_STORE_B ]['counts']['PAID'] ?? 0 ) && 0 === ( $data['stores'][ T_STORE_B ]['counts']['UNPAID'] ?? 0 ), array( $data['stores'][ T_STORE ]['counts'], $data['stores'][ T_STORE_B ]['counts'] ) );
	check( 'and store B is flagged as needing a reconnect, naming the permissions', array( 'INVOICES_READ', 'INVOICES_WRITE' ) === $data['stores'][ T_STORE_B ]['missing'], $data['stores'][ T_STORE_B ]['missing'] );

	$GLOBALS['t_second_store']    = false;
	$GLOBALS['t_invoice_store_b'] = false;
	inv_off();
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
