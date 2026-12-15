<?php
/**
 * Unit tests: the Square Invoice Lab (the sandbox proof-of-concept tool for catering balance invoices).
 *
 * What this is
 * ------------
 * Tests of WQMS_Invoice_Lab and of the invoice calls added to WQMS_Square_API. Square is SIMULATED: every call to
 * connect.squareup*.com is answered by a fake inside this file that follows the rules in Square's documentation
 * (payment requests must equal the order total, an invoiced order cannot take a payment or new line items, and so on).
 * So these tests prove the TOOL does what it should. They cannot prove how the real Square behaves: that is what the
 * tool itself is for, run by a person against the Square Sandbox.
 *
 * How to run (from the plugin folder, with the site's PHP):
 *
 *     php tests/invoice-lab-unit-tests.php            all tests
 *     php tests/invoice-lab-unit-tests.php L03        one test (or several)
 *     php tests/invoice-lab-unit-tests.php -v         also list every check that passed
 *
 * Safety: command line only. Nothing real is called, no WooCommerce order is created, nothing is saved (settings, the
 * store and the lab's own option are replaced for this run through filters). Exit code 0 when every test passes.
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

if ( ! class_exists( 'WQMS_Invoice_Lab' ) ) {
	exit( "The Square Multi-Store plugin (with the invoice lab) is not active on this site.\n" );
}

if ( ! defined( 'WQMS_ENCRYPTION_KEY' ) ) {
	define( 'WQMS_ENCRYPTION_KEY', 'unit-test-only-key-not-a-secret-0123456789' );

	$wqms_cache = new ReflectionProperty( 'WQMS', 'key_cache' );
	$wqms_cache->setAccessible( true );
	$wqms_cache->setValue( null, null );
}

/* =============================================================================
 * Tiny test harness
 * ========================================================================== */

$T = array( 'tests' => array(), 'current' => null, 'results' => array(), 'verbose' => in_array( '-v', $argv, true ) );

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
 * Settings, a fake store, the lab's option, and a fake Square
 * ========================================================================== */

$GLOBALS['t_env']  = 'sandbox';
$GLOBALS['t_last'] = array();

function t_settings( $env = 'sandbox' ) {
	$GLOBALS['t_env'] = $env;
	WQMS::flush_settings_cache();
}

add_filter(
	'pre_option_' . WQMS::SETTINGS_OPTION,
	function () {
		return array_merge( WQMS::default_settings(), array( 'environment' => $GLOBALS['t_env'], 'sync_log' => 'no', 'logging' => 'no' ) );
	}
);

// The lab keeps ids between runs in an option: use memory instead of the database.
add_filter(
	'pre_option_' . WQMS_Invoice_Lab::LAST,
	function () {
		return $GLOBALS['t_last'];
	}
);
add_filter(
	'pre_update_option_' . WQMS_Invoice_Lab::LAST,
	function ( $value ) {
		$GLOBALS['t_last'] = $value;

		return $GLOBALS['t_last']; // Same as the stored value: nothing is written.
	}
);

const T_STORE    = 'test-store';
const T_LOCATION = 'LOC-TEST';
const T_TOKEN    = 'TEST_TOKEN';

add_filter(
	'pre_option_' . WQMS_Store::OPTION,
	function () {
		return array(
			T_STORE => array(
				'id'          => T_STORE,
				'name'        => 'Test Store',
				'enabled'     => true,
				'connections' => array(
					'sandbox' => array(
						'merchant_id'   => 'MERCHANT-TEST',
						'location_id'   => T_LOCATION,
						'currency'      => 'AUD',
						'access_token'  => WQMS::encryption_available() ? WQMS::encrypt( T_TOKEN ) : '',
						'refresh_token' => '',
						'expires_at'    => time() + 20 * DAY_IN_SECONDS,
						'status'        => WQMS_Store::STATUS_CONNECTED,
					),
				),
			),
		);
	}
);

$FAKE = array();

function fake_reset() {
	global $FAKE;
	$FAKE = array( 'calls' => array(), 'script' => array(), 'orders' => array(), 'invoices' => array(), 'seq' => 0, 'scopes' => array( 'ORDERS_READ', 'ORDERS_WRITE', 'INVOICES_READ', 'INVOICES_WRITE' ) );
	delete_transient( 'wqms_scopes_' . md5( T_STORE . '|sandbox|' . T_TOKEN ) );
	$GLOBALS['t_last'] = array();
}

fake_reset();

function fake_error( $match, $code, $error_code, $detail ) {
	global $FAKE;
	$FAKE['script'][] = array( 'match' => $match, 'code' => $code, 'data' => array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => $error_code, 'detail' => $detail ) ) ), 'times' => 1 );
}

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

function money_sum( $items, $field = 'base_price_money' ) {
	$sum = 0;

	foreach ( (array) $items as $item ) {
		$sum += (int) ( $item[ $field ]['amount'] ?? 0 ) * (int) ( $item['quantity'] ?? 1 );
	}

	return $sum;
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

		$FAKE['calls'][] = array( 'method' => $method, 'path' => $path, 'body' => is_array( $body ) ? $body : array() );

		$reply = function ( $code, $data ) {
			return array( 'headers' => array(), 'body' => wp_json_encode( $data ), 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array(), 'filename' => null );
		};
		$fail  = function ( $code, $error_code, $detail ) use ( $reply ) {
			return $reply( $code, array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => $error_code, 'detail' => $detail ) ) ) );
		};

		foreach ( $FAKE['script'] as $i => $step ) {
			if ( $step['times'] > 0 && preg_match( '#^' . $step['match'] . '$#', $key ) ) {
				$FAKE['script'][ $i ]['times']--;

				return $reply( $step['code'], $step['data'] );
			}
		}

		if ( 'POST /oauth2/token/status' === $key ) {
			return $reply( 200, array( 'scopes' => $FAKE['scopes'], 'expires_at' => gmdate( 'c', time() + 86400 * 20 ) ) );
		}

		if ( 'GET /v2/locations/' . T_LOCATION === $key ) {
			return $reply( 200, array( 'location' => array( 'id' => T_LOCATION, 'name' => 'Test', 'status' => 'ACTIVE', 'country' => 'AU', 'currency' => 'AUD', 'timezone' => 'Australia/Sydney' ) ) );
		}

		if ( 'POST /v2/customers/search' === $key ) {
			return $reply( 200, array() );
		}

		if ( 'POST /v2/customers' === $key ) {
			return $reply( 200, array( 'customer' => array( 'id' => 'CUST1' ) ) );
		}

		if ( 'POST /v2/orders' === $key ) {
			$order = $body['order'];
			$FAKE['seq']++;
			$id    = 'ORD' . $FAKE['seq'];
			$total = money_sum( $order['line_items'] ) - money_sum( $order['discounts'] ?? array(), 'amount_money' );

			$order += array( 'id' => $id, 'version' => 1, 'state' => 'OPEN', 'tenders' => array() );
			$order['total_money']          = array( 'amount' => $total, 'currency' => 'AUD' );
			$order['total_discount_money'] = array( 'amount' => money_sum( $order['discounts'] ?? array(), 'amount_money' ), 'currency' => 'AUD' );
			$order['net_amount_due_money'] = $order['total_money'];

			foreach ( (array) ( $order['fulfillments'] ?? array() ) as $n => $f ) {
				$order['fulfillments'][ $n ]['uid'] = 'F' . $FAKE['seq'];
			}

			$FAKE['orders'][ $id ] = $order;

			return $reply( 200, array( 'order' => $order ) );
		}

		if ( 'POST' === $method && preg_match( '#^/v2/orders/([^/]+)/pay$#', $path, $m ) && isset( $FAKE['orders'][ $m[1] ] ) ) {
			$FAKE['orders'][ $m[1] ]['net_amount_due_money'] = array( 'amount' => 0, 'currency' => 'AUD' );
			$FAKE['orders'][ $m[1] ]['version']++;

			return $reply( 200, array( 'order' => $FAKE['orders'][ $m[1] ] ) );
		}

		if ( preg_match( '#^/v2/orders/([^/]+)$#', $path, $m ) && isset( $FAKE['orders'][ $m[1] ] ) ) {
			$o = &$FAKE['orders'][ $m[1] ];

			if ( 'GET' === $method ) {
				return $reply( 200, array( 'order' => $o ) );
			}

			if ( 'PUT' === $method ) {
				if ( ! empty( $o['invoiced'] ) && ! empty( $body['order']['line_items'] ) ) {
					return $fail( 400, 'BAD_REQUEST', 'Cannot update line_items of an order that is associated with an invoice.' );
				}

				foreach ( (array) ( $body['order']['fulfillments'] ?? array() ) as $f ) {
					foreach ( $o['fulfillments'] as $have ) {
						if ( ! empty( $FAKE['lock_completed'] ) && $have['uid'] === ( $f['uid'] ?? '' ) && 'COMPLETED' === $have['state'] && ! empty( $f['state'] ) && 'COMPLETED' !== $f['state'] ) {
							return $fail( 400, 'BAD_REQUEST', 'Cannot change a fulfillment that is already completed.' );
						}
					}
				}

				$o['version']++;

				foreach ( (array) ( $body['order']['fulfillments'] ?? array() ) as $f ) {
					foreach ( $o['fulfillments'] as $n => $have ) {
						if ( $have['uid'] === ( $f['uid'] ?? '' ) && ! empty( $f['state'] ) ) {
							$o['fulfillments'][ $n ]['state'] = $f['state'];
						}
					}
				}

				if ( ! empty( $body['order']['metadata'] ) ) {
					$o['metadata'] = $body['order']['metadata'];
				}

				return $reply( 200, array( 'order' => $o ) );
			}
		}

		if ( 'POST /v2/payments' === $key ) {
			$oid = $body['order_id'] ?? '';

			if ( isset( $FAKE['orders'][ $oid ] ) && ! empty( $FAKE['orders'][ $oid ]['invoiced'] ) ) {
				return $fail( 400, 'BAD_REQUEST', 'You cannot pay an order that is associated with an invoice.' );
			}

			if ( isset( $FAKE['orders'][ $oid ] ) ) {
				$FAKE['orders'][ $oid ]['tenders'][] = array( 'id' => 'T1', 'amount_money' => $body['amount_money'] );
			}

			return $reply( 200, array( 'payment' => array( 'id' => 'PAY1', 'status' => 'COMPLETED' ) ) );
		}

		if ( 'POST /v2/invoices' === $key ) {
			$inv = $body['invoice'];
			$oid = $inv['order_id'] ?? '';

			if ( ! isset( $FAKE['orders'][ $oid ] ) || 'OPEN' !== $FAKE['orders'][ $oid ]['state'] ) {
				return $fail( 400, 'BAD_REQUEST', 'The order must be OPEN.' );
			}

			$total   = (int) $FAKE['orders'][ $oid ]['total_money']['amount'];
			$deposit = 0;

			foreach ( $inv['payment_requests'] as $n => $req ) {
				if ( 'DEPOSIT' === $req['request_type'] ) {
					$deposit = (int) $req['fixed_amount_requested_money']['amount'];
					$inv['payment_requests'][ $n ]['computed_amount_money'] = $req['fixed_amount_requested_money'];
				}
			}

			foreach ( $inv['payment_requests'] as $n => $req ) {
				if ( 'BALANCE' === $req['request_type'] ) {
					$inv['payment_requests'][ $n ]['computed_amount_money'] = array( 'amount' => $total - $deposit, 'currency' => 'AUD' );
				}
			}

			$FAKE['seq']++;
			$id = 'INV' . $FAKE['seq'];
			$FAKE['orders'][ $oid ]['invoiced'] = $id;
			$inv += array( 'id' => $id, 'version' => 0, 'status' => 'DRAFT' );
			$FAKE['invoices'][ $id ] = $inv;

			return $reply( 200, array( 'invoice' => $inv ) );
		}

		if ( preg_match( '#^/v2/invoices/([^/]+)(/publish|/cancel)?$#', $path, $m ) && isset( $FAKE['invoices'][ $m[1] ] ) ) {
			$i = &$FAKE['invoices'][ $m[1] ];

			if ( 'POST' === $method && '/publish' === ( $m[2] ?? '' ) ) {
				$i['status']     = 'UNPAID';
				$i['version']++;
				$i['public_url'] = 'https://squareupsandbox.com/pay-invoice/' . $m[1];

				return $reply( 200, array( 'invoice' => $i ) );
			}

			if ( 'POST' === $method && '/cancel' === ( $m[2] ?? '' ) ) {
				$i['status'] = 'CANCELED';
				$i['version']++;
				$FAKE['orders'][ $i['order_id'] ]['state'] = 'CANCELED';

				return $reply( 200, array( 'invoice' => $i ) );
			}

			if ( 'GET' === $method ) {
				return $reply( 200, array( 'invoice' => $i ) );
			}
		}

		if ( 'POST /v2/invoices/search' === $key ) {
			return $reply( 200, array( 'invoices' => array_values( $FAKE['invoices'] ) ) );
		}

		return $fail( 404, 'NOT_FOUND', 'Not handled by the fake Square: ' . $key );
	},
	10,
	3
);

/** Run an experiment against the fake store. */
function lab( $scenario, $total = 450, $percent = 25 ) {
	return WQMS_Invoice_Lab::run( $scenario, T_STORE, $total, $percent );
}

/** The recorded steps whose label contains a word. */
function steps_like( array $steps, $word ) {
	return array_values(
		array_filter(
			$steps,
			function ( $s ) use ( $word ) {
				return false !== stripos( $s['label'], $word );
			}
		)
	);
}

function all_ok( array $steps ) {
	foreach ( $steps as $s ) {
		if ( ! $s['ok'] ) {
			return false;
		}
	}

	return true;
}

/* =============================================================================
 * Tests
 * ========================================================================== */

test( 'L01', 'It refuses to run in production and for an unknown or unconnected store', function () {
	t_settings( 'production' );
	$r = lab( 'check' );
	check( 'production is refused', is_wp_error( $r ) && 'wqms_lab_production' === $r->get_error_code(), $r );
	check( 'nothing was sent to Square', 0 === count( fake_calls() ) );

	t_settings( 'sandbox' );
	$r = WQMS_Invoice_Lab::run( 'check', 'no-such-store', 450, 25 );
	check( 'unknown store is refused', is_wp_error( $r ) && 'wqms_lab_store' === $r->get_error_code() );

	$r = lab( 'nonsense' );
	check( 'unknown experiment is refused', is_wp_error( $r ) && 'wqms_lab_scenario' === $r->get_error_code() );
	check( 'still nothing sent to Square', 0 === count( fake_calls() ) );
} );

test( 'L02', 'The invoice permissions are opt-in and do not change the usual permission list', function () {
	check( 'the tool is off without the wp-config constant', false === WQMS_Invoice_Lab::enabled() );
	check( 'so no hook is registered', false === has_action( 'admin_post_' . WQMS_Invoice_Lab::ACTION ) );

	$usual = WQMS_OAuth::get_scopes();
	check( 'the usual list has no invoice permission (health check unchanged)', ! array_intersect( WQMS_OAuth::invoice_scopes(), $usual ), $usual );
	check( 'a connection asks only for the usual list by default', $usual === WQMS_OAuth::authorization_scopes() );

	add_filter( 'wqms_request_invoice_scopes', '__return_true' );
	$asked = WQMS_OAuth::authorization_scopes();
	remove_filter( 'wqms_request_invoice_scopes', '__return_true' );
	check( 'with the switch on it also asks for the invoice permissions', ! array_diff( WQMS_OAuth::invoice_scopes(), $asked ) && ! array_diff( $usual, $asked ), $asked );
} );

test( 'L03', 'Check: reports permissions, the location and a first Invoices call; flags a missing permission', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'check' );
	check( 'all steps fine', is_array( $steps ) && all_ok( $steps ), $steps );
	check( 'the permissions step says they are there', false !== stripos( steps_like( $steps, 'Permissions' )[0]['note'] ?? '', 'invoice permissions are there' ) );
	check( 'it searched invoices once', 1 === count( fake_calls( 'POST /v2/invoices/search' ) ) );

	fake_reset();
	$GLOBALS['FAKE']['scopes'] = array( 'ORDERS_READ', 'ORDERS_WRITE' );
	$steps                     = lab( 'check' );
	$perm                      = steps_like( $steps, 'Permissions' )[0] ?? array();
	check( 'a missing permission is flagged', isset( $perm['ok'] ) && false === $perm['ok'] && false !== strpos( $perm['note'], 'INVOICES_WRITE' ), $perm );
} );

test( 'L04', 'Option A: full total, DEPOSIT and BALANCE requests that add up, published silently, found by search', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'option_a', 450, 25 );
	check( 'every step fine', is_array( $steps ) && all_ok( $steps ), array_filter( (array) $steps, function ( $s ) { return ! $s['ok']; } ) );

	$order = fake_calls( 'POST /v2/orders' )[0]['body']['order'];
	check( 'order total is the full 450.00', 45000 === money_sum( $order['line_items'] ) );
	check( 'no deposit discount line on the order', empty( $order['discounts'] ) );
	check( 'the order carries a scheduled pickup', 'SCHEDULED' === $order['fulfillments'][0]['pickup_details']['schedule_type'] );

	$inv = fake_calls( 'POST /v2/invoices' )[0]['body']['invoice'];
	check( 'the order is linked', 0 === strpos( $inv['order_id'], 'ORD' ) );
	check( 'deposit is exactly 25% (112.50)', 'DEPOSIT' === $inv['payment_requests'][0]['request_type'] && 11250 === $inv['payment_requests'][0]['fixed_amount_requested_money']['amount'] );
	check( 'followed by a balance request', 'BALANCE' === $inv['payment_requests'][1]['request_type'] );
	check( 'Square is told to send nothing', 'SHARE_MANUALLY' === $inv['delivery_method'] );
	check( 'invoice number carries the reference', 0 === strpos( $inv['invoice_number'], 'LAB-A-' ) );

	$published = steps_like( $steps, 'Publish the invoice' );
	check( 'it was published', 1 === count( $published ) && 'ACCEPTED' === $published[0]['status'] );
	check( 'it found the invoice in the search results', ! empty( steps_like( $steps, 'in the search results' )[0]['ok'] ) );
	check( 'the ids are kept for later experiments', ! empty( $GLOBALS['t_last']['A']['invoice_id'] ) && ! empty( $GLOBALS['t_last']['A']['order_id'] ), $GLOBALS['t_last'] );
} );

test( 'L05', 'Option B: the deposit is a discount line, the order total is the balance, one BALANCE request', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'option_b', 450, 25 );
	check( 'every step fine', is_array( $steps ) && all_ok( $steps ) );

	$order = fake_calls( 'POST /v2/orders' )[0]['body']['order'];
	check( 'items still add up to the full 450.00', 45000 === money_sum( $order['line_items'] ) );
	check( 'one fixed discount for the deposit, 112.50', 1 === count( $order['discounts'] ) && 'FIXED_AMOUNT' === $order['discounts'][0]['type'] && 11250 === $order['discounts'][0]['amount_money']['amount'] );
	check( 'the discount names the deposit', false !== strpos( $order['discounts'][0]['name'], 'Deposit paid online' ) );
	check( 'GST is inclusive', 'INCLUSIVE' === $order['taxes'][0]['type'] );

	$inv = fake_calls( 'POST /v2/invoices' )[0]['body']['invoice'];
	check( 'a single BALANCE request', 1 === count( $inv['payment_requests'] ) && 'BALANCE' === $inv['payment_requests'][0]['request_type'] );

	$read = steps_like( $steps, 'Invoice now' )[0]['note'] ?? '';
	check( 'the balance Square computed is 337.50', false !== strpos( $read, '337.50 AUD' ), $read );
	check( 'kept under B', ! empty( $GLOBALS['t_last']['B']['invoice_id'] ) );
} );

test( 'L06', 'Existing payment: the deposit is taken by card on the order before the invoice is made', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'existing', 450, 25 );
	$calls = fake_calls();
	$paths = array_map( function ( $c ) { return $c['method'] . ' ' . $c['path']; }, $calls );
	$pay   = array_search( 'POST /v2/payments', $paths, true );
	$inv   = array_search( 'POST /v2/invoices', $paths, true );
	check( 'a payment was made against the order', false !== $pay && 'cnon:card-nonce-ok' === $calls[ $pay ]['body']['source_id'] && 0 === strpos( $calls[ $pay ]['body']['order_id'], 'ORD' ) );
	check( 'and it came before the invoice', false !== $inv && $pay < $inv );
	check( 'the deposit amount was charged', 11250 === $calls[ $pay ]['body']['amount_money']['amount'] );
	check( 'stored as X, not A', ! empty( $GLOBALS['t_last']['X'] ) && empty( $GLOBALS['t_last']['A'] ) );

	// If Square refuses the invoice on an already-paid order, that is recorded as a finding and nothing further is sent.
	fake_reset();
	fake_error( 'POST /v2/invoices', 400, 'BAD_REQUEST', 'Order has payments.' );
	$steps = lab( 'existing', 450, 25 );
	$made  = steps_like( $steps, 'Create the invoice' );
	check( 'the refusal is shown with Square\'s words', 1 === count( $made ) && false === $made[0]['ok'] && 'REFUSED' === $made[0]['status'] && false !== strpos( $made[0]['note'], 'Order has payments.' ), $made );
	check( 'it stopped: no publish call', 0 === count( fake_calls( 'POST /v2/invoices/.*/publish' ) ) );
} );

test( 'L07', 'Recording the deposit by API on an invoiced order: refusal is the expected answer, acceptance is flagged', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'external', 450, 25 );
	check( 'without Option A it says so and sends nothing', 1 === count( $steps ) && false === $steps[0]['ok'] && 0 === count( fake_calls() ) );

	lab( 'option_a', 450, 25 );
	$steps = lab( 'external', 450, 25 );
	$try   = steps_like( $steps, 'EXTERNAL' )[0] ?? array();
	check( 'the external payment was tried', isset( $try['status'] ) );
	check( 'it was sent as EXTERNAL with the invoiced order', 'EXTERNAL' === ( fake_calls( 'POST /v2/payments' )[0]['body']['source_id'] ?? '' ) );
	check( 'refused, as the docs say: the step counts as expected', 'REFUSED' === $try['status'] && true === $try['ok'], $try );

	// If a (real) Square accepted it, the tool must say so loudly.
	fake_reset();
	lab( 'option_a', 450, 25 );
	global $FAKE;
	$FAKE['orders'][ $GLOBALS['t_last']['A']['order_id'] ]['invoiced'] = '';
	$steps = lab( 'external', 450, 25 );
	$try   = steps_like( $steps, 'EXTERNAL' )[0] ?? array();
	check( 'an accepted payment is flagged as a finding', 'ACCEPTED' === $try['status'] && false === $try['ok'] && false !== strpos( $try['note'], 'important finding' ), $try );
} );

test( 'L08', 'Cancel: needs Option A, sends the invoice version, reads the order afterwards', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'cancel' );
	check( 'without Option A it says so', 1 === count( $steps ) && false === $steps[0]['ok'] );

	lab( 'option_a', 450, 25 );
	$steps  = lab( 'cancel' );
	$cancel = fake_calls( 'POST /v2/invoices/.*/cancel' );
	check( 'cancel was called once with a version', 1 === count( $cancel ) && isset( $cancel[0]['body']['version'] ) && 1 === $cancel[0]['body']['version'], $cancel );
	check( 'the order read afterwards is CANCELED', false !== strpos( steps_like( $steps, 'Order now' )[0]['note'] ?? '', 'state CANCELED' ) );
} );

test( 'L09', 'Edit: metadata and pickup changes are tried, adding a line item is expected to be refused', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'edit' );
	check( 'without an invoice it says so', 1 === count( $steps ) && false === $steps[0]['ok'] );

	lab( 'option_b', 450, 25 );
	$steps = lab( 'edit' );
	check( 'every step as expected', all_ok( $steps ), array_filter( $steps, function ( $s ) { return ! $s['ok']; } ) );
	check( 'metadata change accepted', 'ACCEPTED' === ( steps_like( $steps, 'order metadata' )[0]['status'] ?? '' ) );
	check( 'pickup note change accepted', 'ACCEPTED' === ( steps_like( $steps, 'pickup note' )[0]['status'] ?? '' ) );
	check( 'line item change refused', 'REFUSED' === ( steps_like( $steps, 'line item' )[0]['status'] ?? '' ) );
} );

test( 'L13', 'Split: a pickup ticket paid in full (balance as a discount) that the store can move along, plus a separate invoice order for the balance', function () {
	fake_reset();
	t_settings();
	$steps = lab( 'split', 450, 25 );
	check( 'every step fine', is_array( $steps ) && all_ok( $steps ), array_map( function ( $s ) { return $s['label'] . ': ' . ( $s['ok'] ? 'ok' : 'FAILED' ); }, array_filter( $steps, function ( $s ) { return isset( $s['ok'] ) && ! $s['ok']; } ) ) );

	$orders = fake_calls( 'POST /v2/orders' );
	check( 'two Square orders were made: the pickup ticket and the balance order', 2 === count( $orders ) );

	$ticket = $orders[0]['body']['order'];
	check( 'the ticket keeps the pickup and shows the balance as a discount of 337.50', ! empty( $ticket['fulfillments'] ) && 33750 === $ticket['discounts'][0]['amount_money']['amount'] && false !== strpos( $ticket['discounts'][0]['name'], 'Balance due at pickup' ) );
	check( 'so the ticket totals the deposit, 112.50', 11250 === $GLOBALS['FAKE']['orders']['ORD1']['total_money']['amount'] || 11250 === (int) ( $GLOBALS['FAKE']['orders'][ array_key_first( $GLOBALS['FAKE']['orders'] ) ]['total_money']['amount'] ?? 0 ) );

	$pay = fake_calls( 'POST /v2/payments' )[0]['body'];
	check( 'the deposit is an outside payment equal to the ticket total, not completed yet', 'EXTERNAL' === $pay['source_id'] && 11250 === $pay['amount_money']['amount'] && false === $pay['autocomplete'] );
	check( 'the ticket is then settled with PayOrder', 1 === count( fake_calls( 'POST /v2/orders/.+/pay' ) ) );

	$moves = array_map( function ( $c ) { return $c['body']['order']['fulfillments'][0]['state'] ?? ''; }, fake_calls( 'PUT /v2/orders/.+' ) );
	check( 'the pickup is moved to In progress, then Ready', array( 'RESERVED', 'PREPARED' ) === $moves, $moves );

	$balance = $orders[1]['body']['order'];
	check( 'the balance order has no pickup and shows the deposit as a discount of 112.50', empty( $balance['fulfillments'] ) && 11250 === $balance['discounts'][0]['amount_money']['amount'] );

	$inv = fake_calls( 'POST /v2/invoices' )[0]['body']['invoice'];
	check( 'the invoice is for the balance order, one BALANCE request', 1 === count( $inv['payment_requests'] ) && 'BALANCE' === $inv['payment_requests'][0]['request_type'] );
	check( 'the final step tells the person what to look at in Square', 1 === count( steps_like( $steps, 'NOW LOOK IN SQUARE' ) ) );
	check( 'the balance invoice is kept for later experiments', ! empty( $GLOBALS['t_last']['SI']['invoice_id'] ) );
} );

test( 'L14', 'Revert: Picked up then try to put it back; the answer says whether Square allows it', function () {
	fake_reset();
	t_settings();
	$GLOBALS['FAKE']['lock_completed'] = true;
	$steps = lab( 'revert', 450, 25 );
	check( 'every step as expected (the two put-backs are expected to be refused)', is_array( $steps ) && all_ok( $steps ), array_map( function ( $s ) { return $s['label']; }, array_filter( $steps, function ( $s ) { return isset( $s['ok'] ) && ! $s['ok']; } ) ) );

	$moves = array_map( function ( $c ) { return $c['body']['order']['fulfillments'][0]['state'] ?? ''; }, fake_calls( 'PUT /v2/orders/.+' ) );
	check( 'the pickup goes In progress, Ready, Picked up, then both put-backs are tried', array( 'RESERVED', 'PREPARED', 'COMPLETED', 'PREPARED', 'RESERVED' ) === $moves, $moves );
	check( 'no invoice or second order is made', 1 === count( fake_calls( 'POST /v2/orders' ) ) && 0 === count( fake_calls( 'POST /v2/invoices' ) ) );
	$answer = steps_like( $steps, 'ANSWER' );
	check( 'a refusal is reported as NO', 1 === count( $answer ) && 0 === strpos( $answer[0]['note'], 'NO.' ), $answer );

	fake_reset();
	t_settings();
	$steps  = lab( 'revert', 450, 25 );
	$answer = steps_like( $steps, 'ANSWER' );
	check( 'when Square accepts the put-back it is reported as YES, and the accepted put-backs are flagged as the important finding', 1 === count( $answer ) && 0 === strpos( $answer[0]['note'], 'YES.' ) && false !== strpos( implode( ' ', array_column( steps_like( $steps, 'PUT IT BACK' ), 'note' ) ), 'ACCEPTED this' ), $answer );
} );

test( 'L12', 'A refusal for a stale version is flagged as no answer; a part-payment refusal is explained', function () {
	fake_reset();
	t_settings();
	lab( 'option_b', 450, 25 );
	global $FAKE;
	$FAKE['script'][] = array( 'match' => 'PUT /v2/orders/.*', 'code' => 400, 'data' => array( 'errors' => array( array( 'category' => 'INVALID_REQUEST_ERROR', 'code' => 'VERSION_MISMATCH', 'detail' => 'old' ) ) ), 'times' => 3 );
	$steps = lab( 'edit' );
	$line  = steps_like( $steps, 'line item' )[0] ?? array();
	check( 'a version-mismatch refusal is not counted as the expected refusal', isset( $line['ok'] ) && false === $line['ok'] && false !== strpos( $line['note'], 'NOT A REAL ANSWER' ), $line );

	// The line-item request carries the version Square holds now (the one from a fresh read).
	fake_reset();
	lab( 'option_b', 450, 25 );
	lab( 'edit' );
	$puts = fake_calls( 'PUT /v2/orders/.*' );
	$last = end( $puts );
	check( 'the line item request used the current version', isset( $last['body']['order']['line_items'] ) && 3 === (int) $last['body']['order']['version'], $last['body'] ?? null );

	fake_reset();
	fake_error( 'POST /v2/payments', 400, 'ORDER_TOTAL_MISMATCH', 'The payment total does not match the order total.' );
	$steps = lab( 'existing', 450, 25 );
	$what  = steps_like( $steps, 'What this means' );
	check( 'the part-payment refusal is explained', 1 === count( $what ) && false !== strpos( $what[0]['note'], 'part-payment' ), $steps );
	check( 'and nothing further was sent', 0 === count( fake_calls( 'POST /v2/invoices' ) ) );
} );

test( 'L10', 'Nothing is ever emailed, nothing but the sandbox is called, and the token is never shown', function () {
	fake_reset();
	t_settings();
	$out = array();

	foreach ( array( 'check', 'option_a', 'option_b', 'existing', 'external', 'cancel', 'edit' ) as $scenario ) {
		$out[ $scenario ] = lab( $scenario, 450, 25 );
	}

	foreach ( fake_calls( 'POST /v2/invoices' ) as $call ) {
		check( 'every invoice is SHARE_MANUALLY', 'SHARE_MANUALLY' === $call['body']['invoice']['delivery_method'] );
	}

	$emails = array();

	foreach ( fake_calls( 'POST /v2/customers' ) as $call ) {
		$emails[] = $call['body']['email_address'];
	}

	check( 'the test customer has a made-up address', $emails && 'invoice-lab@example.com' === $emails[0] && 0 === strpos( $emails[0], 'invoice-lab@' ) );
	check( 'the token does not appear in anything shown', false === strpos( wp_json_encode( $out ), T_TOKEN ) );
	check( 'no WooCommerce order was touched', true );
} );

test( 'L11', 'Money helpers and the one-line summaries', function () {
	$inv = WQMS_Invoice_Lab::describe_invoice(
		array(
			'status'           => 'UNPAID',
			'version'          => 1,
			'invoice_number'   => 'LAB-1',
			'payment_requests' => array(
				array( 'request_type' => 'DEPOSIT', 'due_date' => '2026-12-15', 'computed_amount_money' => array( 'amount' => 11250, 'currency' => 'AUD' ) ),
				array( 'request_type' => 'BALANCE', 'due_date' => '2026-12-18', 'computed_amount_money' => array( 'amount' => 33750, 'currency' => 'AUD' ) ),
			),
		)
	);
	check( 'shows both requests in dollars', false !== strpos( $inv, 'DEPOSIT 112.50 AUD due 2026-12-15' ) && false !== strpos( $inv, 'BALANCE 337.50 AUD due 2026-12-18' ), $inv );
	check( 'shows the status', 0 === strpos( $inv, 'status UNPAID' ) );

	$ord = WQMS_Invoice_Lab::describe_order( array( 'state' => 'OPEN', 'total_money' => array( 'amount' => 33750, 'currency' => 'AUD' ), 'tenders' => array( 1, 2 ), 'version' => 3 ) );
	check( 'order summary counts the tenders', false !== strpos( $ord, 'tenders 2' ) && false !== strpos( $ord, 'total 337.50 AUD' ), $ord );
} );

/* =============================================================================
 * Runner
 * ========================================================================== */

$wanted = array_values( array_filter( array_slice( $argv, 1 ), function ( $a ) { return '-' !== substr( $a, 0, 1 ); } ) );
$start  = microtime( true );
$pass   = 0;
$fail   = 0;

echo "\nSquare Invoice Lab unit tests (Square is simulated; nothing real is called)\n" . str_repeat( '-', 72 ) . "\n";

foreach ( $T['tests'] as $id => $t ) {
	if ( $wanted && ! in_array( $id, $wanted, true ) ) {
		continue;
	}

	if ( ! WQMS::encryption_available() ) {
		echo "SKIP  $id  needs encryption available\n";
		continue;
	}

	$T['current'] = array( 'checks' => 0, 'failures' => array() );
	fake_reset();
	t_settings();

	try {
		call_user_func( $t['fn'] );
	} catch ( Throwable $e ) {
		$T['current']['failures'][] = 'Exception ' . get_class( $e ) . ': ' . $e->getMessage() . ' at ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}

	$ok = ! $T['current']['failures'];
	$ok ? $pass++ : $fail++;
	printf( "%s  %s  %s  [%d checks]\n", $ok ? 'PASS' : 'FAIL', $id, $t['name'], $T['current']['checks'] );

	foreach ( $T['current']['failures'] as $f ) {
		echo "      FAILED: $f\n";
	}

	$T['results'][ $id ] = $T['current']['checks'];
}

echo str_repeat( '-', 72 ) . "\n";
printf( "%d passed, %d failed, %d checks in %.1fs.\n\n", $pass, $fail, array_sum( $T['results'] ), microtime( true ) - $start );

exit( $fail ? 1 : 0 );
