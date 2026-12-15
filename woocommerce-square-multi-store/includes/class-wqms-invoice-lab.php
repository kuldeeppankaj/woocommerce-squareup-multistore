<?php
/**
 * Square invoice test tool (proof of concept, sandbox only).
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * A page under WooCommerce > Square Invoice Lab that runs the catering-invoice experiments against the Square SANDBOX.
 *
 * Why it exists: Square's Invoices API has rules that decide how the catering flow can work (an app cannot record a
 * payment on an invoiced order; line items cannot change after publishing; and so on). Several of those rules are not
 * spelled out in the docs, so this tool finds out for real, with a connected sandbox store, before anything is built.
 *
 * Safety:
 *  - It does nothing unless WQMS_INVOICE_LAB is defined as true in wp-config.php. Without it nothing here is hooked.
 *  - It refuses to run when the plugin is in the production environment.
 *  - It is not connected to checkout, orders or emails. It never reads or changes a WooCommerce order.
 *  - Only an administrator can open it. Every run needs a nonce.
 *  - It sends no email to anyone: invoices are published with SHARE_MANUALLY, and the test customer is a made-up address.
 *
 * The page shows, for each experiment, what was sent and what Square answered, so the result can be copied into the
 * proof-of-concept report. What a person has to look at in the Square Sandbox Dashboard is listed on the page.
 */
class WQMS_Invoice_Lab {

	/** Admin page slug. */
	const PAGE = 'wqms-invoice-lab';

	/** admin-post action. */
	const ACTION = 'wqms_invoice_lab_run';

	/** Option: ids made by the last runs (no secrets), so later experiments can reuse them. */
	const LAST = 'wqms_invoice_lab_last';

	/** The experiments, in the order they are listed. */
	const SCENARIOS = array(
		'check'    => 'Check: permissions, location, and a first call to the Invoices API',
		'option_a' => 'Option A: invoice the FULL total with a deposit request and a balance request',
		'option_b' => 'Option B: invoice only the BALANCE (the deposit shown as a discount line)',
		'existing' => 'Existing payment: invoice an order that already has a card payment on it',
		'external' => 'Record the deposit by API: try an external (cash/other) payment on the invoiced order from Option A',
		'cancel'   => 'Cancel: cancel the Option A invoice and read the order afterwards',
		'edit'     => 'Edit: after publishing, try to change the pickup note and the metadata of the invoiced order',
		'split'    => 'Split: a pickup ticket paid in full (the balance shown as a discount line, so the store can manage In progress / Ready / Picked up in Square) plus a separate invoice for the balance',
		'revert'   => 'Revert: mark a pickup Picked up, then try to put it back to Ready (shows whether an early Picked up can be undone in Square)',
	);

	/**
	 * Register hooks (only when the tool is switched on).
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! self::enabled() ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_run' ) );
	}

	/**
	 * Whether the tool is switched on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return defined( 'WQMS_INVOICE_LAB' ) && WQMS_INVOICE_LAB;
	}

	/* ---------------------------------------------------------------------
	 * Context and small helpers
	 * ------------------------------------------------------------------ */

	/**
	 * What an experiment needs to talk to Square for one store. Refuses outside the sandbox.
	 *
	 * @param string $store_id Store id.
	 * @return array|WP_Error token, location, currency, store.
	 */
	public static function context( $store_id ) {
		if ( ! WQMS::is_sandbox() ) {
			return new WP_Error( 'wqms_lab_production', __( 'The Square Invoice Lab only runs in the sandbox environment. Switch the plugin to Sandbox first.', 'woocommerce-square-multi-store' ) );
		}

		$store = WQMS_Store::get_store( $store_id );

		if ( ! is_array( $store ) ) {
			return new WP_Error( 'wqms_lab_store', __( 'Choose a store.', 'woocommerce-square-multi-store' ) );
		}

		$connection = WQMS_Store::get_connection( $store, 'sandbox' );
		$token      = WQMS_Store::get_access_token( $store, 'sandbox' );

		if ( '' === $token || '' === (string) $connection['location_id'] ) {
			return new WP_Error( 'wqms_lab_connection', __( 'That store is not connected to Square Sandbox.', 'woocommerce-square-multi-store' ) );
		}

		return array(
			'token'    => $token,
			'location' => (string) $connection['location_id'],
			'currency' => '' !== (string) $connection['currency'] ? (string) $connection['currency'] : 'AUD',
			'store'    => $store,
		);
	}

	/**
	 * Money object from a decimal amount.
	 *
	 * @param array $ctx    Context.
	 * @param float $amount Amount in dollars.
	 * @return array
	 */
	private static function money( array $ctx, $amount ) {
		return array(
			'amount'   => (int) round( (float) $amount * 100 ),
			'currency' => $ctx['currency'],
		);
	}

	/**
	 * Record one step of an experiment.
	 *
	 * @param array  $steps   Steps so far (by reference).
	 * @param string $label   What was tried.
	 * @param mixed  $result  Square's decoded answer, or a WP_Error.
	 * @param string $expect  'ok' when success is expected, 'refuse' when a refusal is the expected answer.
	 * @param array  $sent    The request body (shown on the page).
	 * @return array|false The answer on success, false on a refusal.
	 */
	private static function step( array &$steps, $label, $result, $expect = 'ok', array $sent = array() ) {
		$failed = is_wp_error( $result );
		$row    = array(
			'label'  => $label,
			'ok'     => $failed ? ( 'refuse' === $expect ) : ( 'refuse' !== $expect ),
			'sent'   => $sent,
			'status' => $failed ? 'REFUSED' : 'ACCEPTED',
			'note'   => '',
			'data'   => $failed ? WQMS_Square_API::get_error_entries( $result ) : $result,
		);

		if ( $failed ) {
			$entries     = WQMS_Square_API::get_error_entries( $result );
			$row['note'] = $entries ? WQMS_Square_API::summarize_errors( $entries ) : $result->get_error_message();

			// A refusal for a stale version (or any other mistake of the tool's) says nothing about the rule being tested.
			if ( 'refuse' === $expect && in_array( 'VERSION_MISMATCH', array_column( $entries, 'code' ), true ) ) {
				$row['ok']    = false;
				$row['note'] .= ' | NOT A REAL ANSWER: the tool sent an out-of-date version. Run this again.';
			}
		} elseif ( 'refuse' === $expect ) {
			$row['note'] = __( 'Square ACCEPTED this. The docs said it would be refused, so this is an important finding.', 'woocommerce-square-multi-store' );
		}

		$steps[] = $row;

		return $failed ? false : $result;
	}

	/**
	 * Record a finding that is not an API call.
	 *
	 * @param array  $steps Steps (by reference).
	 * @param string $label Label.
	 * @param string $note  What was found.
	 * @param bool   $ok    Whether it is as wanted.
	 * @return void
	 */
	private static function finding( array &$steps, $label, $note, $ok = true ) {
		$steps[] = array(
			'label'  => $label,
			'ok'     => $ok,
			'sent'   => array(),
			'status' => 'FOUND',
			'note'   => $note,
			'data'   => array(),
		);
	}

	/**
	 * The test customer (found by email, or created). Nobody is emailed: the address is made up.
	 *
	 * @param array $ctx   Context.
	 * @param array $steps Steps (by reference).
	 * @return string Customer id, '' on failure.
	 */
	private static function customer( array $ctx, array &$steps ) {
		$email = 'invoice-lab@example.com';
		$found = WQMS_Square_API::search_customers(
			$ctx['token'],
			array( 'query' => array( 'filter' => array( 'email_address' => array( 'exact' => $email ) ) ), 'limit' => 1 )
		);

		if ( ! is_wp_error( $found ) && ! empty( $found['customers'][0]['id'] ) ) {
			return (string) $found['customers'][0]['id'];
		}

		$body    = array(
			'idempotency_key' => wp_generate_uuid4(),
			'given_name'      => 'Invoice',
			'family_name'     => 'Lab (test)',
			'email_address'   => $email,
			'reference_id'    => 'WQMS-INVOICE-LAB',
		);
		$created = self::step( $steps, 'Create the test customer', WQMS_Square_API::create_customer( $ctx['token'], $body ), 'ok', $body );

		return is_array( $created ) && ! empty( $created['customer']['id'] ) ? (string) $created['customer']['id'] : '';
	}

	/**
	 * Build the order body for an experiment: three items, 10% GST included in the prices, a scheduled pickup.
	 *
	 * @param array  $ctx      Context.
	 * @param float  $total    Order total in dollars (before any deposit discount).
	 * @param float  $discount Deposit shown as a discount line (Option B), 0 for none.
	 * @param string $customer Customer id.
	 * @param string $ref      Reference.
	 * @return array Create-order body.
	 */
	private static function order_body( array $ctx, $total, $discount, $customer, $ref, $pickup = true ) {
		$cents = (int) round( $total * 100 );
		$a     = (int) round( $cents * 0.6 );
		$b     = (int) round( $cents * 0.3 );
		$c     = $cents - $a - $b;
		$cur   = $ctx['currency'];
		$order = array(
			'location_id'  => $ctx['location'],
			'reference_id' => $ref,
			'customer_id'  => $customer,
			'line_items'   => array(
				array( 'name' => 'Lab: Catering platter', 'quantity' => '1', 'base_price_money' => array( 'amount' => $a, 'currency' => $cur ) ),
				array( 'name' => 'Lab: Sandwich box', 'quantity' => '1', 'base_price_money' => array( 'amount' => $b, 'currency' => $cur ) ),
				array( 'name' => 'Lab: Drinks', 'quantity' => '1', 'base_price_money' => array( 'amount' => $c, 'currency' => $cur ) ),
			),
			'taxes'        => array(
				array( 'uid' => 'gst', 'name' => 'GST', 'percentage' => '10', 'type' => 'INCLUSIVE', 'scope' => 'ORDER' ),
			),
			'fulfillments' => array(
				array(
					'type'           => 'PICKUP',
					'state'          => 'PROPOSED',
					'pickup_details' => array(
						'recipient'     => array( 'display_name' => 'Invoice Lab (test)', 'email_address' => 'invoice-lab@example.com' ),
						'schedule_type' => 'SCHEDULED',
						'pickup_at'     => gmdate( 'c', time() + 3 * DAY_IN_SECONDS ),
						'note'          => '[CATERING] ' . $ref . ' test pickup',
					),
				),
			),
			'metadata'     => array( 'wqms_lab' => 'yes', 'wqms_order_type' => 'catering' ),
		);

		if ( ! $pickup ) {
			unset( $order['fulfillments'] );
		}

		if ( $discount > 0 ) {
			$order['discounts'] = array(
				array(
					'uid'          => 'deposit',
					'name'         => 'Deposit paid online (' . $ref . ')',
					'type'         => 'FIXED_AMOUNT',
					'amount_money' => array( 'amount' => (int) round( $discount * 100 ), 'currency' => $cur ),
					'scope'        => 'ORDER',
				),
			);
		}

		return array(
			'idempotency_key' => wp_generate_uuid4(),
			'order'           => $order,
		);
	}

	/**
	 * Create the order, then the invoice, then publish it, then read everything back and search for it.
	 *
	 * @param array  $ctx      Context.
	 * @param array  $steps    Steps (by reference).
	 * @param string $mode     'A' (deposit + balance on the full total) or 'B' (balance only).
	 * @param float  $total    Order total.
	 * @param float  $deposit  Deposit amount.
	 * @param bool   $pay_first Put a card payment of the deposit on the order BEFORE invoicing (the "existing payment" test).
	 * @return array ids: order_id, invoice_id, customer_id (empty when it stopped early).
	 */
	private static function build( array $ctx, array &$steps, $mode, $total, $deposit, $pay_first = false, $pickup = true ) {
		$ids      = array();
		$customer = self::customer( $ctx, $steps );

		if ( '' === $customer ) {
			return $ids;
		}

		$ref  = 'LAB-' . $mode . '-' . strtoupper( wp_generate_password( 5, false ) );
		$body = self::order_body( $ctx, $total, 'B' === $mode ? $deposit : 0, $customer, $ref, $pickup );
		$res  = self::step( $steps, 'Create the Square order (' . $ref . ')', WQMS_Square_API::create_order( $ctx['token'], $body ), 'ok', $body );

		if ( ! is_array( $res ) || empty( $res['order']['id'] ) ) {
			return $ids;
		}

		$order            = $res['order'];
		$ids['order_id']  = (string) $order['id'];
		$ids['customer_id'] = $customer;
		$ids['ref']       = $ref;
		self::finding( $steps, 'Order total as Square worked it out', sprintf( 'total_money %s, state %s, discount %s.', self::fmt( $order['total_money'] ?? null ), (string) ( $order['state'] ?? '?' ), self::fmt( $order['total_discount_money'] ?? null ) ) );

		if ( $pay_first ) {
			$pay = array(
				'idempotency_key' => wp_generate_uuid4(),
				'source_id'       => 'cnon:card-nonce-ok',
				'amount_money'    => self::money( $ctx, $deposit ),
				'order_id'        => $ids['order_id'],
				'location_id'     => $ctx['location'],
				'autocomplete'    => true,
			);

			$paid = WQMS_Square_API::create_payment( $ctx['token'], $pay );

			if ( false === self::step( $steps, 'Take the deposit by card against the order first (sandbox test card)', $paid, 'ok', $pay ) ) {
				if ( in_array( 'ORDER_TOTAL_MISMATCH', array_column( WQMS_Square_API::get_error_entries( $paid ), 'code' ), true ) ) {
					self::finding( $steps, 'What this means', 'Square will not attach a part-payment to an order: a payment against an order must equal its whole total. So a deposit can never sit on the order itself, and the plugin\'s deposit (a separate payment, not linked to the order) is the only way. The invoice was not tried on a part-paid order because that state cannot exist.' );
				}

				return $ids;
			}
		}

		$due_today   = wp_date( 'Y-m-d' );
		$due_pickup  = wp_date( 'Y-m-d', time() + 3 * DAY_IN_SECONDS );
		$requests    = 'B' === $mode
			? array( array( 'request_type' => 'BALANCE', 'due_date' => $due_pickup, 'automatic_payment_source' => 'NONE' ) )
			: array(
				array(
					'request_type'                => 'DEPOSIT',
					'due_date'                    => $due_today,
					'fixed_amount_requested_money' => self::money( $ctx, $deposit ),
					'automatic_payment_source'    => 'NONE',
				),
				array( 'request_type' => 'BALANCE', 'due_date' => $due_pickup, 'automatic_payment_source' => 'NONE' ),
			);

		$invoice = array(
			'idempotency_key' => wp_generate_uuid4(),
			'invoice'         => array(
				'location_id'              => $ctx['location'],
				'order_id'                 => $ids['order_id'],
				'primary_recipient'        => array( 'customer_id' => $customer ),
				'payment_requests'         => $requests,
				'delivery_method'          => 'SHARE_MANUALLY',
				'invoice_number'           => $ref,
				'title'                    => 'Catering order ' . $ref,
				'description'              => 'Catering order ' . $ref . ' | Pickup ' . $due_pickup . ' | Test only.',
				'accepted_payment_methods' => array( 'card' => true, 'square_gift_card' => false, 'bank_account' => false, 'buy_now_pay_later' => false, 'cash_app_pay' => false ),
			),
		);
		$made    = self::step( $steps, 'Create the invoice (draft)', WQMS_Square_API::create_invoice( $ctx['token'], $invoice ), 'ok', $invoice );

		if ( ! is_array( $made ) || empty( $made['invoice']['id'] ) ) {
			return $ids;
		}

		$ids['invoice_id'] = (string) $made['invoice']['id'];
		$publish           = array( 'idempotency_key' => wp_generate_uuid4(), 'version' => (int) ( $made['invoice']['version'] ?? 0 ) );
		$published         = self::step( $steps, 'Publish the invoice (nothing is emailed: SHARE_MANUALLY)', WQMS_Square_API::publish_invoice( $ctx['token'], $ids['invoice_id'], $publish ), 'ok', $publish );

		if ( is_array( $published ) && isset( $published['invoice'] ) ) {
			self::finding( $steps, 'Invoice as published', self::describe_invoice( $published['invoice'] ) );
		}

		self::read_back( $ctx, $steps, $ids );

		return $ids;
	}

	/**
	 * Read the invoice and its order back, and search for the invoice, the way a manager's list would.
	 *
	 * @param array $ctx   Context.
	 * @param array $steps Steps (by reference).
	 * @param array $ids   order_id, invoice_id.
	 * @return void
	 */
	private static function read_back( array $ctx, array &$steps, array $ids ) {
		$invoice = self::step( $steps, 'Read the invoice back', WQMS_Square_API::get_invoice( $ctx['token'], $ids['invoice_id'] ) );

		if ( is_array( $invoice ) && isset( $invoice['invoice'] ) ) {
			self::finding( $steps, 'Invoice now', self::describe_invoice( $invoice['invoice'] ) );
		}

		$order = self::step( $steps, 'Read the order back', WQMS_Square_API::get_order( $ctx['token'], $ids['order_id'] ) );

		if ( is_array( $order ) && isset( $order['order'] ) ) {
			self::finding( $steps, 'Order now', self::describe_order( $order['order'] ) );
		}

		$query  = array(
			'query' => array(
				'filter' => array( 'location_ids' => array( $ctx['location'] ) ),
				'sort'   => array( 'field' => 'INVOICE_SORT_DATE', 'order' => 'DESC' ),
			),
			'limit' => 50,
		);
		$search = self::step( $steps, 'Search the location\'s invoices (what a list would show)', WQMS_Square_API::search_invoices( $ctx['token'], $query ), 'ok', $query );

		if ( is_array( $search ) ) {
			$listed = false;

			foreach ( (array) ( $search['invoices'] ?? array() ) as $row ) {
				if ( isset( $row['id'] ) && $row['id'] === $ids['invoice_id'] ) {
					$listed = true;
				}
			}

			self::finding( $steps, 'The new invoice is in the search results', $listed ? 'Yes.' : 'No: it was not returned.', $listed );
		}
	}

	/**
	 * One line about an invoice.
	 *
	 * @param array $invoice Invoice object.
	 * @return string
	 */
	public static function describe_invoice( array $invoice ) {
		$parts = array();

		foreach ( (array) ( $invoice['payment_requests'] ?? array() ) as $request ) {
			$parts[] = sprintf(
				'%s %s due %s (paid %s)',
				(string) ( $request['request_type'] ?? '?' ),
				self::fmt( $request['computed_amount_money'] ?? ( $request['fixed_amount_requested_money'] ?? null ) ),
				(string) ( $request['due_date'] ?? '?' ),
				self::fmt( $request['total_completed_amount_money'] ?? null )
			);
		}

		return sprintf(
			'status %s, version %s, number %s, next payment %s; requests: %s; public URL: %s.',
			(string) ( $invoice['status'] ?? '?' ),
			(string) ( $invoice['version'] ?? '?' ),
			(string) ( $invoice['invoice_number'] ?? '?' ),
			self::fmt( $invoice['next_payment_amount_money'] ?? null ),
			$parts ? implode( ' + ', $parts ) : 'none',
			(string) ( $invoice['public_url'] ?? 'none' )
		);
	}

	/**
	 * One line about an order.
	 *
	 * @param array $order Order object.
	 * @return string
	 */
	public static function describe_order( array $order ) {
		$states = array();

		foreach ( (array) ( $order['fulfillments'] ?? array() ) as $fulfillment ) {
			$states[] = (string) ( $fulfillment['type'] ?? '?' ) . ':' . (string) ( $fulfillment['state'] ?? '?' );
		}

		return sprintf(
			'state %s, total %s, net due %s, tenders %d, fulfillments %s, version %s.',
			(string) ( $order['state'] ?? '?' ),
			self::fmt( $order['total_money'] ?? null ),
			self::fmt( $order['net_amount_due_money'] ?? null ),
			count( (array) ( $order['tenders'] ?? array() ) ),
			$states ? implode( ', ', $states ) : 'none',
			(string) ( $order['version'] ?? '?' )
		);
	}

	/**
	 * Show a money object.
	 *
	 * @param array|null $money Money.
	 * @return string
	 */
	private static function fmt( $money ) {
		if ( ! is_array( $money ) || ! isset( $money['amount'] ) ) {
			return 'n/a';
		}

		return number_format( ( (int) $money['amount'] ) / 100, 2, '.', '' ) . ' ' . (string) ( $money['currency'] ?? '' );
	}

	/**
	 * The ids saved by earlier runs.
	 *
	 * @return array
	 */
	private static function last() {
		$last = get_option( self::LAST, array() );

		return is_array( $last ) ? $last : array();
	}

	/**
	 * Keep ids for later experiments.
	 *
	 * @param string $key Key (A, B, ...).
	 * @param array  $ids Ids.
	 * @return void
	 */
	private static function remember( $key, array $ids ) {
		if ( ! empty( $ids['invoice_id'] ) ) {
			$last         = self::last();
			$last[ $key ] = array(
				'order_id'    => $ids['order_id'] ?? '',
				'invoice_id'  => $ids['invoice_id'],
				'customer_id' => $ids['customer_id'] ?? '',
				'ref'         => $ids['ref'] ?? '',
			);
			update_option( self::LAST, $last, false );
		}
	}

	/* ---------------------------------------------------------------------
	 * The experiments
	 * ------------------------------------------------------------------ */

	/**
	 * Run one experiment.
	 *
	 * @param string $scenario Key of self::SCENARIOS.
	 * @param string $store_id Store id.
	 * @param float  $total    Order total.
	 * @param float  $percent  Deposit percentage.
	 * @return array|WP_Error Steps.
	 */
	public static function run( $scenario, $store_id, $total, $percent ) {
		if ( ! isset( self::SCENARIOS[ $scenario ] ) ) {
			return new WP_Error( 'wqms_lab_scenario', __( 'Unknown experiment.', 'woocommerce-square-multi-store' ) );
		}

		$ctx = self::context( $store_id );

		if ( is_wp_error( $ctx ) ) {
			return $ctx;
		}

		$total   = max( 10.0, (float) $total );
		$deposit = round( $total * max( 1.0, min( 99.0, (float) $percent ) ) / 100, 2 );
		$steps   = array();

		switch ( $scenario ) {
			case 'check':
				self::run_check( $ctx, $steps );
				break;

			case 'option_a':
				self::remember( 'A', self::build( $ctx, $steps, 'A', $total, $deposit ) );
				break;

			case 'option_b':
				self::remember( 'B', self::build( $ctx, $steps, 'B', $total, $deposit ) );
				break;

			case 'existing':
				self::remember( 'X', self::build( $ctx, $steps, 'A', $total, $deposit, true ) );
				break;

			case 'external':
				self::run_external( $ctx, $steps, $deposit );
				break;

			case 'cancel':
				self::run_cancel( $ctx, $steps );
				break;

			case 'edit':
				self::run_edit( $ctx, $steps );
				break;

			case 'split':
				self::run_split( $ctx, $steps, $total, $deposit );
				break;

			case 'revert':
				self::run_revert( $ctx, $steps, $total, $deposit );
				break;
		}

		return $steps;
	}

	/**
	 * Permissions, location, first call.
	 *
	 * @param array $ctx   Context.
	 * @param array $steps Steps (by reference).
	 * @return void
	 */
	private static function run_check( array $ctx, array &$steps ) {
		$granted = WQMS_OAuth::get_granted_scopes( $ctx['store'], 'sandbox' );

		if ( is_wp_error( $granted ) ) {
			self::finding( $steps, 'Permissions the token holds', 'Square could not be asked: ' . $granted->get_error_message(), false );
		} else {
			$missing = array_values( array_diff( WQMS_OAuth::invoice_scopes(), $granted ) );
			self::finding(
				$steps,
				'Permissions the token holds',
				implode( ', ', $granted ) . ( $missing ? ' | MISSING: ' . implode( ', ', $missing ) . '. Press Reconnect on the store after adding WQMS_INVOICE_LAB to wp-config.php.' : ' | The invoice permissions are there.' ),
				empty( $missing )
			);
		}

		$location = self::step( $steps, 'Read the location', WQMS_Square_API::get_location( $ctx['token'], $ctx['location'] ) );

		if ( is_array( $location ) && isset( $location['location'] ) ) {
			$loc = $location['location'];
			self::finding( $steps, 'Location', sprintf( '%s, status %s, country %s, currency %s, timezone %s.', (string) ( $loc['name'] ?? '?' ), (string) ( $loc['status'] ?? '?' ), (string) ( $loc['country'] ?? '?' ), (string) ( $loc['currency'] ?? '?' ), (string) ( $loc['timezone'] ?? '?' ) ), 'ACTIVE' === ( $loc['status'] ?? '' ) );
		}

		$query = array( 'query' => array( 'filter' => array( 'location_ids' => array( $ctx['location'] ) ) ), 'limit' => 5 );
		self::step( $steps, 'List invoices (proves the Invoices API answers)', WQMS_Square_API::search_invoices( $ctx['token'], $query ), 'ok', $query );
	}

	/**
	 * Try to record the deposit through the API on the invoiced order of Option A.
	 *
	 * @param array $ctx     Context.
	 * @param array $steps   Steps (by reference).
	 * @param float $deposit Deposit.
	 * @return void
	 */
	private static function run_external( array $ctx, array &$steps, $deposit ) {
		$last = self::last();

		if ( empty( $last['A']['order_id'] ) ) {
			self::finding( $steps, 'Needs Option A first', 'Run "Option A" first: this experiment uses its invoiced order.', false );

			return;
		}

		$pay = array(
			'idempotency_key'  => wp_generate_uuid4(),
			'source_id'        => 'EXTERNAL',
			'external_details' => array( 'type' => 'OTHER', 'source' => 'WooCommerce deposit' ),
			'amount_money'     => self::money( $ctx, $deposit ),
			'order_id'         => $last['A']['order_id'],
			'location_id'      => $ctx['location'],
			'autocomplete'     => true,
		);
		self::step( $steps, 'Record the deposit as an EXTERNAL payment on the invoiced order', WQMS_Square_API::create_payment( $ctx['token'], $pay ), 'refuse', $pay );

		$invoice = WQMS_Square_API::get_invoice( $ctx['token'], $last['A']['invoice_id'] );

		if ( is_array( $invoice ) && isset( $invoice['invoice'] ) ) {
			self::finding( $steps, 'Invoice afterwards', self::describe_invoice( $invoice['invoice'] ) );
		}
	}

	/**
	 * Make a pickup ticket the way the plugin does (total = deposit, the balance a discount line), pay it with an outside
	 * payment, settle it and read it back.
	 *
	 * @param array  $ctx      Context.
	 * @param array  $steps    Steps (by reference).
	 * @param float  $total    Full total.
	 * @param float  $deposit  Deposit.
	 * @param string $customer Customer id.
	 * @return array|false array( id, ref, order ) or false when a step failed.
	 */
	private static function lab_ticket( array $ctx, array &$steps, $total, $deposit, $customer ) {
		$balance = round( $total - $deposit, 2 );

		// 1. The pickup ticket: full items, the balance taken off as a discount, so it totals the deposit.
		$ref  = 'LAB-T-' . strtoupper( wp_generate_password( 5, false ) );
		$body = self::order_body( $ctx, $total, $balance, $customer, $ref, true );
		$body['order']['discounts'][0]['uid']  = 'balance-due';
		$body['order']['discounts'][0]['name'] = 'Balance due at pickup, see invoice (' . $ref . ')';
		$res  = self::step( $steps, 'Create the pickup ticket ' . $ref . ' (total = deposit)', WQMS_Square_API::create_order( $ctx['token'], $body ), 'ok', $body );

		if ( ! is_array( $res ) || empty( $res['order']['id'] ) ) {
			return false;
		}

		$ticket = $res['order'];
		$tid    = (string) $ticket['id'];
		$tamt   = (int) ( $ticket['total_money']['amount'] ?? 0 );
		self::finding( $steps, 'Ticket total as Square worked it out', sprintf( 'total_money %s (the deposit asked for was %s), state %s.', self::fmt( $ticket['total_money'] ?? null ), self::fmt( self::money( $ctx, $deposit ) ), (string) ( $ticket['state'] ?? '?' ) ) );

		// 2. The deposit was paid online: record it as an outside payment and settle the ticket (Square's documented route).
		$pay  = array(
			'idempotency_key'  => wp_generate_uuid4(),
			'source_id'        => 'EXTERNAL',
			'external_details' => array( 'type' => 'OTHER', 'source' => 'Deposit paid on the website' ),
			'amount_money'     => array( 'amount' => $tamt, 'currency' => $ctx['currency'] ),
			'order_id'         => $tid,
			'location_id'      => $ctx['location'],
			'autocomplete'     => false,
			'customer_id'      => $customer,
		);
		$paid = self::step( $steps, 'Record the website deposit as an outside payment on the ticket', WQMS_Square_API::create_payment( $ctx['token'], $pay ), 'ok', $pay );

		if ( is_array( $paid ) && ! empty( $paid['payment']['id'] ) ) {
			$settle = array( 'idempotency_key' => wp_generate_uuid4(), 'payment_ids' => array( (string) $paid['payment']['id'] ) );
			self::step( $steps, 'Settle the ticket (PayOrder)', WQMS_Square_API::pay_order( $ctx['token'], $tid, $settle ), 'ok', $settle );
		}

		// 3. What the ticket looks like now.
		$read = self::step( $steps, 'Read the ticket back', WQMS_Square_API::get_order( $ctx['token'], $tid ) );

		if ( ! is_array( $read ) || empty( $read['order'] ) ) {
			return false;
		}

		self::finding( $steps, 'Ticket now', self::describe_order( $read['order'] ) );

		return array( 'id' => $tid, 'ref' => $ref, 'order' => $read['order'] );
	}

	/**
	 * The "revert" experiment: can a pickup that was marked Picked up (Completed) be put back to Ready or In progress?
	 * That decides whether the plugin could undo an early Picked up inside Square itself.
	 *
	 * @param array $ctx     Context.
	 * @param array $steps   Steps (by reference).
	 * @param float $total   Full total.
	 * @param float $deposit Deposit.
	 * @return void
	 */
	private static function run_revert( array $ctx, array &$steps, $total, $deposit ) {
		$customer = self::customer( $ctx, $steps );

		if ( '' === $customer ) {
			return;
		}

		$made = self::lab_ticket( $ctx, $steps, $total, $deposit, $customer );

		if ( ! $made ) {
			return;
		}

		$tid     = $made['id'];
		$ful     = $made['order']['fulfillments'][0] ?? array();
		$version = (int) ( $made['order']['version'] ?? 0 );

		if ( empty( $ful['uid'] ) ) {
			self::finding( $steps, 'No pickup on the ticket', 'The ticket has no pickup to move.', false );

			return;
		}

		$moves = array(
			array( 'RESERVED', 'Move the pickup to In progress (RESERVED)', 'ok' ),
			array( 'PREPARED', 'Move the pickup to Ready (PREPARED)', 'ok' ),
			array( 'COMPLETED', 'Move the pickup to Picked up (COMPLETED)', 'ok' ),
			array( 'PREPARED', 'TRY TO PUT IT BACK to Ready (PREPARED)', 'refuse' ),
			array( 'RESERVED', 'TRY TO PUT IT BACK to In progress (RESERVED)', 'refuse' ),
		);

		foreach ( $moves as $move ) {
			$upd = array(
				'idempotency_key' => wp_generate_uuid4(),
				'order'           => array( 'location_id' => $ctx['location'], 'version' => $version, 'fulfillments' => array( array( 'uid' => $ful['uid'], 'state' => $move[0] ) ) ),
			);
			$ans = self::step( $steps, $move[1], WQMS_Square_API::update_order( $ctx['token'], $tid, $upd ), $move[2], $upd );

			if ( is_array( $ans ) && ! empty( $ans['order']['version'] ) ) {
				$version = (int) $ans['order']['version'];
			} elseif ( 'ok' === $move[2] ) {
				return; // The way forward failed: nothing more to learn.
			}
		}

		$after = WQMS_Square_API::get_order( $ctx['token'], $tid );

		if ( is_array( $after ) && isset( $after['order'] ) ) {
			$state = (string) ( $after['order']['fulfillments'][0]['state'] ?? '?' );
			self::finding(
				$steps,
				'ANSWER: can an early Picked up be undone in Square?',
				'COMPLETED' === $state
					? 'NO. The pickup is still ' . $state . ' after both attempts, so Square does not let a Picked up be put back. The plugin cannot undo it; it can only keep the website order open and alert the store.'
					: 'YES. The pickup is now ' . $state . ' after the attempts, so the plugin can put an early Picked up back inside Square.'
			);
		}
	}

	/**
	 * The "split" design: the pickup ticket is paid in full (its balance shown as a discount line) so Square lists it
	 * in Orders and the store can change In progress / Ready / Picked up there; the balance is a separate order with
	 * the invoice. Nothing here is live: it only shows whether Square behaves as hoped.
	 *
	 * @param array $ctx     Context.
	 * @param array $steps   Steps (by reference).
	 * @param float $total   Full total.
	 * @param float $deposit Deposit.
	 * @return void
	 */
	private static function run_split( array $ctx, array &$steps, $total, $deposit ) {
		$customer = self::customer( $ctx, $steps );

		if ( '' === $customer ) {
			return;
		}

		// 1-3. The pickup ticket, paid with the deposit and read back.
		$made = self::lab_ticket( $ctx, $steps, $total, $deposit, $customer );

		if ( ! $made ) {
			return;
		}

		$ref  = $made['ref'];
		$tid  = $made['id'];
		$read = array( 'order' => $made['order'] );

		// 4. The store moves the pickup along (here by API, the way the website does it).
		$ful = $read['order']['fulfillments'][0] ?? array();

		if ( ! empty( $ful['uid'] ) ) {
			$version = (int) ( $read['order']['version'] ?? 0 );

			foreach ( array( 'RESERVED' => 'In progress', 'PREPARED' => 'Ready' ) as $state => $name ) {
				$upd = array(
					'idempotency_key' => wp_generate_uuid4(),
					'order'           => array( 'location_id' => $ctx['location'], 'version' => $version, 'fulfillments' => array( array( 'uid' => $ful['uid'], 'state' => $state ) ) ),
				);
				$ans = self::step( $steps, 'Move the pickup to ' . $name . ' (' . $state . ')', WQMS_Square_API::update_order( $ctx['token'], $tid, $upd ), 'ok', $upd );

				if ( ! is_array( $ans ) || empty( $ans['order']['version'] ) ) {
					break;
				}

				$version = (int) $ans['order']['version'];
			}
		}

		// 5. The balance: its own order (no pickup) and its own invoice.
		self::remember( 'SI', self::build( $ctx, $steps, 'B', $total, $deposit, false, false ) );

		self::finding(
			$steps,
			'NOW LOOK IN SQUARE (this is the answer)',
			'In the Square Sandbox Dashboard for this location open Payments & invoices > Orders. Is the pickup ticket ' . $ref . ' LISTED there, and can you change its pickup status (In progress, Ready, Picked up) from that list? Then open Invoices: the balance invoice (LAB-B-...) should be there. If the ticket is listed and its status can be changed, the split design works.',
			true
		);
	}

	/**
	 * Cancel the Option A invoice and read the order.
	 *
	 * @param array $ctx   Context.
	 * @param array $steps Steps (by reference).
	 * @return void
	 */
	private static function run_cancel( array $ctx, array &$steps ) {
		$last = self::last();

		if ( empty( $last['A']['invoice_id'] ) ) {
			self::finding( $steps, 'Needs Option A first', 'Run "Option A" first: this experiment cancels its invoice.', false );

			return;
		}

		$invoice = self::step( $steps, 'Read the invoice (for its version)', WQMS_Square_API::get_invoice( $ctx['token'], $last['A']['invoice_id'] ) );

		if ( ! is_array( $invoice ) || ! isset( $invoice['invoice'] ) ) {
			return;
		}

		$body = array( 'version' => (int) ( $invoice['invoice']['version'] ?? 0 ) );
		self::step( $steps, 'Cancel the invoice', WQMS_Square_API::cancel_invoice( $ctx['token'], $last['A']['invoice_id'], $body ), 'ok', $body );
		self::read_back( $ctx, $steps, $last['A'] );
	}

	/**
	 * Try to change things on an invoiced order after publishing (what the plugin does to a live catering order).
	 *
	 * @param array $ctx   Context.
	 * @param array $steps Steps (by reference).
	 * @return void
	 */
	private static function run_edit( array $ctx, array &$steps ) {
		$last = self::last();
		$key  = ! empty( $last['B']['order_id'] ) ? 'B' : ( ! empty( $last['A']['order_id'] ) ? 'A' : '' );

		if ( '' === $key ) {
			self::finding( $steps, 'Needs an invoice first', 'Run Option A or Option B first.', false );

			return;
		}

		$order = self::step( $steps, 'Read the invoiced order (' . $key . ')', WQMS_Square_API::get_order( $ctx['token'], $last[ $key ]['order_id'] ) );

		if ( ! is_array( $order ) || empty( $order['order'] ) ) {
			return;
		}

		$version = (int) ( $order['order']['version'] ?? 0 );
		$meta    = array(
			'idempotency_key' => wp_generate_uuid4(),
			'order'           => array( 'location_id' => $ctx['location'], 'version' => $version, 'metadata' => array( 'wqms_lab' => 'yes', 'wqms_paid' => '99.00', 'wqms_remaining' => '1.00' ) ),
		);
		$res     = self::step( $steps, 'Change the order metadata (the plugin does this to show paid and remaining)', WQMS_Square_API::update_order( $ctx['token'], $last[ $key ]['order_id'], $meta ), 'ok', $meta );
		$version = is_array( $res ) && isset( $res['order']['version'] ) ? (int) $res['order']['version'] : $version;

		$fulfillment = (array) ( $order['order']['fulfillments'][0] ?? array() );

		if ( ! empty( $fulfillment['uid'] ) ) {
			$note = array(
				'idempotency_key' => wp_generate_uuid4(),
				'order'           => array(
					'location_id'  => $ctx['location'],
					'version'      => $version,
					'fulfillments' => array(
						array(
							'uid'            => $fulfillment['uid'],
							'pickup_details' => array( 'note' => '[CATERING] changed after the invoice was published', 'pickup_at' => gmdate( 'c', time() + 4 * DAY_IN_SECONDS ) ),
						),
					),
				),
			);
			$moved = self::step( $steps, 'Change the pickup note and time after publishing', WQMS_Square_API::update_order( $ctx['token'], $last[ $key ]['order_id'], $note ), 'ok', $note );
			$version = is_array( $moved ) && isset( $moved['order']['version'] ) ? (int) $moved['order']['version'] : $version;
		}

		// Read the order once more, so the version sent with the line item is the one Square holds now.
		$fresh = WQMS_Square_API::get_order( $ctx['token'], $last[ $key ]['order_id'] );

		if ( is_array( $fresh ) && isset( $fresh['order']['version'] ) ) {
			$version = (int) $fresh['order']['version'];
		}

		$line = array(
			'idempotency_key' => wp_generate_uuid4(),
			'order'           => array(
				'location_id' => $ctx['location'],
				'version'     => $version,
				'line_items'  => array( array( 'name' => 'Lab: extra item', 'quantity' => '1', 'base_price_money' => self::money( $ctx, 5 ) ) ),
			),
		);
		self::step( $steps, 'Add a line item after publishing (the docs say this is not allowed)', WQMS_Square_API::update_order( $ctx['token'], $last[ $key ]['order_id'], $line ), 'refuse', $line );
	}

	/* ---------------------------------------------------------------------
	 * Admin page
	 * ------------------------------------------------------------------ */

	/**
	 * Register the page.
	 *
	 * @return void
	 */
	public static function add_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Square Invoice Lab', 'woocommerce-square-multi-store' ),
			__( 'Square Invoice Lab', 'woocommerce-square-multi-store' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handle a click on Run.
	 *
	 * @return void
	 */
	public static function handle_run() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'woocommerce-square-multi-store' ) );
		}

		check_admin_referer( self::ACTION );

		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$result = self::run(
			isset( $_POST['scenario'] ) ? sanitize_key( wp_unslash( $_POST['scenario'] ) ) : '',
			isset( $_POST['store'] ) ? sanitize_text_field( wp_unslash( $_POST['store'] ) ) : '',
			isset( $_POST['total'] ) ? (float) wp_unslash( $_POST['total'] ) : 450,
			isset( $_POST['percent'] ) ? (float) wp_unslash( $_POST['percent'] ) : (float) WQMS_Catering::deposit_percent()
		);
		// phpcs:enable

		set_transient(
			'wqms_lab_result_' . get_current_user_id(),
			array(
				'scenario' => isset( $_POST['scenario'] ) ? sanitize_key( wp_unslash( $_POST['scenario'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
				'time'     => time(),
				'error'    => is_wp_error( $result ) ? $result->get_error_message() : '',
				'steps'    => is_wp_error( $result ) ? array() : $result,
			),
			HOUR_IN_SECONDS
		);

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Draw the page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$stores = array();

		foreach ( WQMS_Store::get_stores() as $store ) {
			if ( WQMS_Store::is_connected( $store, 'sandbox' ) ) {
				$stores[ $store['id'] ] = $store['name'];
			}
		}

		$result = get_transient( 'wqms_lab_result_' . get_current_user_id() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Square Invoice Lab', 'woocommerce-square-multi-store' ); ?></h1>
			<p><?php esc_html_e( 'Proof of concept for catering balance invoices. It runs against the Square SANDBOX only, creates test orders and invoices there, and never touches a WooCommerce order or sends an email.', 'woocommerce-square-multi-store' ); ?></p>

			<?php if ( ! WQMS::is_sandbox() ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'The plugin is in the Production environment. The lab refuses to run. Switch to Sandbox in the Square settings.', 'woocommerce-square-multi-store' ); ?></p></div>
			<?php elseif ( ! $stores ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'No store is connected to Square Sandbox. Connect a sandbox store (after adding WQMS_INVOICE_LAB to wp-config.php, so the invoice permissions are requested), then come back.', 'woocommerce-square-multi-store' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wqms-lab-store"><?php esc_html_e( 'Sandbox store', 'woocommerce-square-multi-store' ); ?></label></th>
						<td>
							<select name="store" id="wqms-lab-store">
								<?php foreach ( $stores as $id => $name ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wqms-lab-total"><?php esc_html_e( 'Order total', 'woocommerce-square-multi-store' ); ?></label></th>
						<td><input type="number" step="0.01" min="10" name="total" id="wqms-lab-total" value="450" class="small-text"> <span class="description"><?php esc_html_e( 'Use an amount at or above the catering deposit threshold.', 'woocommerce-square-multi-store' ); ?></span></td>
					</tr>
					<tr>
						<th scope="row"><label for="wqms-lab-percent"><?php esc_html_e( 'Deposit %', 'woocommerce-square-multi-store' ); ?></label></th>
						<td><input type="number" step="0.01" min="1" max="99" name="percent" id="wqms-lab-percent" value="<?php echo esc_attr( (string) WQMS_Catering::deposit_percent() ); ?>" class="small-text"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Experiment', 'woocommerce-square-multi-store' ); ?></th>
						<td>
							<?php foreach ( self::SCENARIOS as $key => $label ) : ?>
								<label style="display:block;margin:0 0 6px">
									<input type="radio" name="scenario" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'check', $key ); ?>>
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Run them in this order. Option A is needed before "Record the deposit", "Cancel" and "Edit".', 'woocommerce-square-multi-store' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Run experiment', 'woocommerce-square-multi-store' ), 'primary', 'submit', true, WQMS::is_sandbox() && $stores ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>

			<?php if ( is_array( $result ) ) : ?>
				<hr>
				<h2><?php echo esc_html( self::SCENARIOS[ $result['scenario'] ] ?? $result['scenario'] ); ?></h2>
				<p class="description"><?php echo esc_html( wp_date( 'j M Y, g:i:s a', (int) $result['time'] ) ); ?></p>

				<?php if ( '' !== $result['error'] ) : ?>
					<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
				<?php endif; ?>

				<table class="widefat striped" style="max-width:1100px">
					<tbody>
						<?php foreach ( (array) $result['steps'] as $row ) : ?>
							<tr>
								<td style="width:28px;font-size:18px"><?php echo $row['ok'] ? '<span style="color:#1d7a3a">&#10003;</span>' : '<span style="color:#b32d2e">&#10007;</span>'; ?></td>
								<td>
									<strong><?php echo esc_html( $row['label'] ); ?></strong>
									<span style="opacity:.7"> &middot; <?php echo esc_html( $row['status'] ); ?></span>
									<?php if ( '' !== $row['note'] ) : ?>
										<br><?php echo esc_html( $row['note'] ); ?>
									<?php endif; ?>
									<?php if ( ! empty( $row['sent'] ) || ! empty( $row['data'] ) ) : ?>
										<details style="margin-top:4px">
											<summary><?php esc_html_e( 'Sent and received', 'woocommerce-square-multi-store' ); ?></summary>
											<?php if ( ! empty( $row['sent'] ) ) : ?>
												<pre style="white-space:pre-wrap;max-height:240px;overflow:auto"><?php echo esc_html( 'SENT ' . wp_json_encode( $row['sent'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>
											<?php endif; ?>
											<?php if ( ! empty( $row['data'] ) ) : ?>
												<pre style="white-space:pre-wrap;max-height:240px;overflow:auto"><?php echo esc_html( 'RECEIVED ' . wp_json_encode( $row['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>
											<?php endif; ?>
										</details>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<hr>
			<h2><?php esc_html_e( 'Then look in the Square Sandbox Dashboard (a person has to do this)', 'woocommerce-square-multi-store' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Invoices: is the published invoice listed? Which status filters exist, and does the invoice show under the right one (Unpaid, Partially paid...)?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'Search by invoice number (for example LAB-A-XXXXX) and by the customer name. Do both find it?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'Open the invoice: does it show the items, GST, the deposit and balance lines, the pickup details and the description?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'Record a cash payment on the deposit request by hand. Does the invoice become Partially paid and show the right balance?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'Record the balance. Does the invoice become Paid? Does the order stay in the Orders list afterwards?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'In the Square Point of Sale app (or its test mode), can the balance be collected by card from the invoice?', 'woocommerce-square-multi-store' ); ?></li>
				<li><?php esc_html_e( 'Drafts: the lab publishes at once, so check by hand whether a DRAFT invoice (create one in the Dashboard) shows in the invoice list and under which filter.', 'woocommerce-square-multi-store' ); ?></li>
			</ol>
		</div>
		<?php
	}
}
