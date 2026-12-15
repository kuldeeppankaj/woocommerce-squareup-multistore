<?php
/**
 * Square invoices for catering balances (foundation).
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Catering orders that still owe a balance get a Square invoice, so store managers can find them in Square under
 * Payments and invoices > Invoices (an unpaid Square order does not appear in Square's Orders list).
 *
 * This class holds the parts every later step relies on:
 *  - the switch (a setting, OFF by default) and a per-store switch;
 *  - the rule for which orders get an invoice, and a plain reason when one does not;
 *  - where an order's invoice details are kept;
 *  - the check that a store holds Square's invoice permissions;
 *  - the invoice webhook events (acknowledged and logged; nothing is applied to an order yet).
 *
 * Nothing here is used by checkout, by normal orders or by any order while the switch is off. See
 * docs/SQUARE-INVOICE-POC-REPORT.md for the design and why.
 */
class WQMS_Square_Invoice {

	/** Gateway setting: the switch. */
	const SETTING = 'catering_square_invoices';

	/** Store record field: this store makes invoices. */
	const STORE_FLAG = 'catering_invoices';

	/** Order meta. */
	const META_ID      = '_wqms_sq_invoice_id';
	const META_NUMBER  = '_wqms_sq_invoice_number';
	const META_VERSION = '_wqms_sq_invoice_version';
	const META_STATUS  = '_wqms_sq_invoice_status';
	const META_URL     = '_wqms_sq_invoice_url';
	const META_AMOUNT  = '_wqms_sq_invoice_amount';
	const META_ERROR   = '_wqms_sq_invoice_error';

	/** Order meta: Square shows the pickup as picked up, but the website order is held until the balance is paid. */
	const META_HELD = '_wqms_sq_pickup_held';

	/** Order meta: the store has been emailed about that (once). */
	const META_ALERTED = '_wqms_sq_pickup_alerted';

	/** Background job that makes the invoice. */
	const HOOK_CREATE = 'wqms_square_invoice_create';

	/** The "deposit already paid" line on the Square order, so its total is the balance. */
	const DEPOSIT_UID = 'wqms-deposit-credit';

	/**
	 * The invoice lives on its own Square order (the "balance order"), apart from the pickup ticket. The ticket is
	 * paid by the website deposit, so Square lists it in Orders and the store moves it through In progress, Ready and
	 * Picked up there; the balance order is only the invoice's. The discount line on the ticket that stands for the
	 * balance has its own id.
	 */
	const META_BALANCE_ORDER = '_wqms_sq_invoice_order';
	const META_TICKET        = '_wqms_sq_ticket_settled';
	const TICKET_UID         = 'wqms-balance-due';

	/** Order action name. */
	const ORDER_ACTION = 'wqms_square_invoice';

	/** Order meta: the Square customer used for the invoice. */
	const META_CUSTOMER = '_wqms_sq_invoice_customer';

	/** Order meta: how much of the invoice's payments (minor units) the website has already taken in. */
	const META_RECORDED = '_wqms_sq_invoice_recorded';

	/** Background job that reads an invoice from Square and brings the order up to date. */
	const HOOK_SYNC = 'wqms_square_invoice_sync';

	/** Safety net: now and then, ask Square about invoices still unpaid (in case a webhook never arrived). */
	const HOOK_POLL = 'wqms_square_invoice_poll';

	/** Order action: read the invoice from Square now. */
	const ORDER_ACTION_SYNC = 'wqms_square_invoice_refresh';

	/** Query argument of the stable "pay the remaining balance" link. */
	const ARG = 'wqms_balance';

	/** Background jobs: replace the invoice (the order changed), cancel it (the order was cancelled). */
	const HOOK_REISSUE = 'wqms_square_invoice_reissue';
	const HOOK_CANCEL  = 'wqms_square_invoice_cancel';

	/** Order meta: the old invoice and Square order still to be cancelled; the invoices an order has had. */
	const META_RETIRE  = '_wqms_sq_invoice_retire';
	const META_HISTORY = '_wqms_sq_invoice_history';

	/** Order action: replace the invoice. */
	const ORDER_ACTION_REISSUE = 'wqms_square_invoice_reissue';

	/** An invoice is replaced at most this many times by itself. */
	const MAX_REISSUES = 5;

	/** A balance that moved by no more than this (minor units) is rounding, not a change. */
	const CHANGE_TOLERANCE = 10;

	/** Invoice statuses in which Square still expects the customer to pay. */
	const LIVE = array( 'UNPAID', 'PARTIALLY_PAID', 'PAYMENT_PENDING', 'SCHEDULED' );

	/** Square's invoice webhook events, with what each is for. */
	const EVENTS = array(
		'invoice.created'                  => 'Catering invoices',
		'invoice.published'                => 'Catering invoices',
		'invoice.updated'                  => 'Catering invoices',
		'invoice.payment_made'             => 'Catering invoices',
		'invoice.scheduled_charge_failed'  => 'Catering invoices',
		'invoice.canceled'                 => 'Catering invoices',
		'invoice.refunded'                 => 'Catering invoices',
		'invoice.deleted'                  => 'Catering invoices',
	);

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::HOOK_CREATE, array( __CLASS__, 'run_create' ), 10, 2 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_order_action' ) );
		add_action( 'woocommerce_order_action_' . self::ORDER_ACTION, array( __CLASS__, 'handle_order_action' ) );

		add_action( self::HOOK_SYNC, array( __CLASS__, 'run_sync' ), 10, 2 );
		add_action( 'woocommerce_order_action_' . self::ORDER_ACTION_SYNC, array( __CLASS__, 'handle_sync_action' ) );
		add_action( self::HOOK_POLL, array( __CLASS__, 'poll' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedule' ) );
		add_action( 'init', array( __CLASS__, 'schedule_poll' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 1 );

		add_action( self::HOOK_REISSUE, array( __CLASS__, 'run_reissue' ), 10, 3 );
		add_action( self::HOOK_CANCEL, array( __CLASS__, 'run_cancel' ), 10, 2 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 30, 4 );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ), 30, 2 );
		add_filter( 'wqms_square_hold_completion', array( __CLASS__, 'hold_completion' ), 10, 2 );
		add_action( 'wqms_square_completion_held', array( __CLASS__, 'on_completion_held' ) );
		add_action( 'wqms_catering_paid_in_full', array( __CLASS__, 'release_held' ), 20, 1 );
		add_action( 'woocommerce_update_order', array( __CLASS__, 'on_order_saved' ), 30, 2 );
		add_action( 'woocommerce_order_action_' . self::ORDER_ACTION_REISSUE, array( __CLASS__, 'handle_reissue_action' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * The setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING => array(
				'title'       => __( 'Square invoices for catering', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Give each catering order that still owes a balance a Square invoice', 'woocommerce-square-multi-store' ),
				'description' => __( 'Store managers then find the order in Square under Payments and invoices > Invoices, with the amount still owed. Square sends the customer nothing. Orders paid in full online get no invoice, and normal orders are never affected. Needs Square order sync. Switch it on for each store on its card, and reconnect each store once so Square grants the invoice permissions.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
		);
	}

	/**
	 * Whether catering invoices are switched on (and order sync, which they need, is too).
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === WQMS::get_setting( self::SETTING, 'no' ) && WQMS_Order_Sync::is_enabled();
	}

	/**
	 * Whether a store makes invoices.
	 *
	 * @param array|string $store Store record or id.
	 * @return bool
	 */
	public static function store_enabled( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		return is_array( $store ) && ! empty( $store[ self::STORE_FLAG ] );
	}

	/* ---------------------------------------------------------------------
	 * Which orders get an invoice
	 * ------------------------------------------------------------------ */

	/**
	 * Why an order gets no invoice, or '' when it should get one.
	 *
	 * Codes: off, not_catering, no_store, store_off, already, nothing_owed.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function skip_reason( $order ) {
		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return 'not_catering';
		}

		if ( ! self::is_enabled() ) {
			return 'off';
		}

		$store_id = (string) $order->get_meta( '_wqms_store_id', true );

		if ( '' === $store_id ) {
			return 'no_store';
		}

		if ( ! self::store_enabled( $store_id ) ) {
			return 'store_off';
		}

		if ( self::has_invoice( $order ) ) {
			return 'already';
		}

		// Orders paid in full online (under the deposit threshold) owe nothing: no invoice.
		if ( self::balance_due( $order ) <= 0 ) {
			return 'nothing_owed';
		}

		return '';
	}

	/**
	 * Whether an order should get an invoice now.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function should_invoice( $order ) {
		return '' === self::skip_reason( $order );
	}

	/**
	 * The words that point the manager to the invoice in the pickup note on the Square order, or '' when there is none.
	 *
	 * The number is the invoice's own when it exists, otherwise the one it is about to get.
	 *
	 * @param WC_Order $order Order.
	 * @return string E.g. " ON SQUARE INVOICE WC-8293".
	 */
	public static function pickup_note_hint( WC_Order $order ) {
		try {
			if ( ! self::is_enabled() ) {
				return '';
			}

			if ( self::has_invoice( $order ) ) {
				$number = in_array( self::status( $order ), array( 'CANCELED', 'DELETED' ), true ) ? '' : (string) $order->get_meta( self::META_NUMBER, true );
			} else {
				$number = self::should_invoice( $order ) ? self::invoice_number( $order ) : '';
			}

			return '' !== $number ? ' ON SQUARE INVOICE ' . $number : '';
		} catch ( Throwable $e ) {
			return '';
		}
	}

	/**
	 * What the customer still owes: the order total less the completed payments.
	 *
	 * @param WC_Order $order Order.
	 * @return float
	 */
	public static function balance_due( WC_Order $order ) {
		return WQMS_Catering_Payment::remaining( $order );
	}

	/**
	 * A sentence for a skip code (order notes, logs, the admin box).
	 *
	 * @param string $code Code from skip_reason().
	 * @return string
	 */
	public static function describe_skip( $code ) {
		$map = array(
			'off'          => __( 'Square invoices for catering are switched off.', 'woocommerce-square-multi-store' ),
			'not_catering' => __( 'Not a catering order.', 'woocommerce-square-multi-store' ),
			'no_store'     => __( 'The order has no pickup store.', 'woocommerce-square-multi-store' ),
			'store_off'    => __( 'Invoices are not switched on for this order\'s store.', 'woocommerce-square-multi-store' ),
			'already'      => __( 'The order already has a Square invoice.', 'woocommerce-square-multi-store' ),
			'nothing_owed' => __( 'Nothing is owed, so no invoice is needed.', 'woocommerce-square-multi-store' ),
		);

		return isset( $map[ $code ] ) ? $map[ $code ] : '';
	}

	/* ---------------------------------------------------------------------
	 * What an order remembers about its invoice
	 * ------------------------------------------------------------------ */

	/**
	 * Whether an order has a Square invoice.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function has_invoice( WC_Order $order ) {
		return '' !== (string) $order->get_meta( self::META_ID, true );
	}

	/**
	 * Keep an invoice's details on the order (does not save the order).
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $invoice Square's invoice object.
	 * @return void
	 */
	public static function remember( WC_Order $order, array $invoice ) {
		$fields = array(
			self::META_ID      => isset( $invoice['id'] ) ? (string) $invoice['id'] : '',
			self::META_NUMBER  => isset( $invoice['invoice_number'] ) ? (string) $invoice['invoice_number'] : '',
			self::META_VERSION => isset( $invoice['version'] ) ? (string) (int) $invoice['version'] : '',
			self::META_STATUS  => isset( $invoice['status'] ) ? (string) $invoice['status'] : '',
			self::META_URL     => isset( $invoice['public_url'] ) ? esc_url_raw( (string) $invoice['public_url'] ) : '',
		);

		foreach ( $fields as $key => $value ) {
			// A reply that leaves a value out (Square's payment-made notices can) never wipes what is known.
			if ( '' === $value && '' !== (string) $order->get_meta( $key, true ) ) {
				continue;
			}

			$order->update_meta_data( $key, sanitize_text_field( $value ) );
		}

		$order->delete_meta_data( self::META_ERROR );
	}

	/**
	 * The invoice's Square status for an order ('' when none).
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function status( WC_Order $order ) {
		return (string) $order->get_meta( self::META_STATUS, true );
	}

	/**
	 * A manager-friendly label for a Square invoice status.
	 *
	 * @param string $status Square status.
	 * @return string
	 */
	public static function status_label( $status ) {
		$map = array(
			'DRAFT'              => __( 'Draft', 'woocommerce-square-multi-store' ),
			'SCHEDULED'          => __( 'Scheduled', 'woocommerce-square-multi-store' ),
			'UNPAID'             => __( 'Unpaid', 'woocommerce-square-multi-store' ),
			'PARTIALLY_PAID'     => __( 'Partially paid', 'woocommerce-square-multi-store' ),
			'PAID'               => __( 'Paid', 'woocommerce-square-multi-store' ),
			'PARTIALLY_REFUNDED' => __( 'Partially refunded', 'woocommerce-square-multi-store' ),
			'REFUNDED'           => __( 'Refunded', 'woocommerce-square-multi-store' ),
			'CANCELED'           => __( 'Canceled', 'woocommerce-square-multi-store' ),
			'DELETED'            => __( 'Deleted', 'woocommerce-square-multi-store' ),
			'FAILED'             => __( 'Failed', 'woocommerce-square-multi-store' ),
			'PAYMENT_PENDING'    => __( 'Payment pending', 'woocommerce-square-multi-store' ),
		);

		return isset( $map[ $status ] ) ? $map[ $status ] : ( '' === $status ? '' : ucfirst( strtolower( str_replace( '_', ' ', $status ) ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Permissions
	 * ------------------------------------------------------------------ */

	/**
	 * The invoice permissions a store's token does not hold.
	 *
	 * @param array|string $store Store record or id.
	 * @return string[]|null Missing permission names; null when Square could not be asked.
	 */
	public static function missing_scopes( $store ) {
		$granted = WQMS_OAuth::get_granted_scopes( $store );

		if ( is_wp_error( $granted ) ) {
			return null;
		}

		return array_values( array_diff( WQMS_OAuth::invoice_scopes(), $granted ) );
	}

	/**
	 * Whether a store can make invoices right now: switched on (here and for the store) and holding the permissions.
	 *
	 * @param array|string $store Store record or id.
	 * @return bool
	 */
	public static function store_ready( $store ) {
		return self::is_enabled() && self::store_enabled( $store ) && array() === self::missing_scopes( $store );
	}

	/* ---------------------------------------------------------------------
	 * Webhooks
	 * ------------------------------------------------------------------ */

	/**
	 * The invoice events, to subscribe the Square application to (listed only while the switch is on).
	 *
	 * @return array Event type => purpose.
	 */
	public static function webhook_events() {
		$events = array();

		foreach ( self::EVENTS as $type => $purpose ) {
			$events[ $type ] = __( 'Catering invoices', 'woocommerce-square-multi-store' );
		}

		return $events;
	}

	/**
	 * An invoice event arrived. It only says "something changed": the order is brought up to date by a background
	 * job that reads the invoice from Square, never from what the notice says.
	 *
	 * @param string $type        Event type, e.g. invoice.payment_made.
	 * @param array  $object      The event's data.object.
	 * @param string $merchant_id Square merchant id.
	 * @return void
	 */
	public static function handle_event( $type, array $object, $merchant_id ) {
		if ( ! self::is_enabled() || ! isset( self::EVENTS[ $type ] ) ) {
			return;
		}

		$invoice = isset( $object['invoice'] ) && is_array( $object['invoice'] ) ? $object['invoice'] : array();
		$id      = isset( $invoice['id'] ) ? sanitize_text_field( (string) $invoice['id'] ) : '';
		$order   = '' !== $id ? self::find_order( $id, (string) $merchant_id ) : null;

		WQMS_Sync_Log::record(
			WQMS_Sync_Log::TYPE_ORDER,
			WQMS_Sync_Log::IN,
			'info',
			'invoice_event',
			sprintf(
				/* translators: 1: event type, 2: invoice number, 3: invoice status, 4: what was done. */
				__( 'Square sent %1$s for invoice %2$s (status %3$s). %4$s', 'woocommerce-square-multi-store' ),
				$type,
				isset( $invoice['invoice_number'] ) ? sanitize_text_field( (string) $invoice['invoice_number'] ) : '-',
				isset( $invoice['status'] ) ? sanitize_text_field( (string) $invoice['status'] ) : '-',
				$order ? __( 'The order will be brought up to date.', 'woocommerce-square-multi-store' ) : __( 'No order of this site has that invoice, so nothing was done.', 'woocommerce-square-multi-store' )
			),
			array( 'merchant' => sanitize_text_field( (string) $merchant_id ), 'order_id' => $order ? $order->get_id() : 0 )
		);

		if ( $order ) {
			// Read the invoice now, in this request: a queued job waits for the background runner, which on a
			// quiet site may not start for a long time, and the store should see the payment arrive. A failure
			// that can be retried is scheduled by fail_sync(); the 15-minute check is the safety net.
			self::run_sync( (int) $order->get_id(), 1 );
		}
	}

	/**
	 * The order that holds a Square invoice, when the notice comes from that order's own seller.
	 *
	 * @param string $invoice_id  Square invoice id.
	 * @param string $merchant_id Seller named in the notice.
	 * @return WC_Order|null
	 */
	public static function find_order( $invoice_id, $merchant_id = '' ) {
		if ( '' === $invoice_id ) {
			return null;
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'status'     => 'any',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::META_ID,
						'value'   => $invoice_id,
						'compare' => '=',
					),
				),
			)
		);

		$order = ! empty( $orders[0] ) && $orders[0] instanceof WC_Order ? $orders[0] : null;

		if ( ! $order ) {
			return null;
		}

		// A signed notice from another seller must never move this order.
		$store      = WQMS_Store::get_store( (string) $order->get_meta( '_wqms_store_id', true ) );
		$connection = $store ? WQMS_Store::get_connection( $store ) : array();
		$ours       = (string) ( $connection['merchant_id'] ?? '' );

		if ( '' !== $ours && '' !== $merchant_id && $ours !== $merchant_id ) {
			return null;
		}

		return $order;
	}

	/* ---------------------------------------------------------------------
	 * Making the invoice
	 * ------------------------------------------------------------------ */

	/**
	 * Queue the invoice job for an order, when it should get one. Never throws, and does nothing while the switch is off.
	 *
	 * @param int $order_id Order id.
	 * @param int $delay    Seconds to wait before the job runs.
	 * @return bool Whether a job was queued.
	 */
	public static function maybe_queue( $order_id, $delay = 0 ) {
		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order ) {
				return false;
			}

			$resume = self::is_enabled() && self::has_invoice( $order ) && 'DRAFT' === self::status( $order );
			$reason = $resume ? '' : self::skip_reason( $order );

			if ( '' !== $reason ) {
				if ( self::is_enabled() && 'not_catering' !== $reason && 'already' !== $reason ) {
					WQMS_Order_Sync::trace( $order, 'info', 'invoice_skipped', 'No Square invoice: ' . self::describe_skip( $reason ) );
				}

				return false;
			}

			WQMS_Order_Sync::enqueue( self::HOOK_CREATE, array( (int) $order->get_id(), 1 ), max( 0, (int) $delay ) );
			WQMS_Order_Sync::trace( $order, 'info', 'invoice_queued', 'Square invoice queued.' );

			return true;
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Queuing the Square invoice for order %d hit an unexpected error: %s', (int) $order_id, $e->getMessage() ), 'error' );

			return false;
		}
	}

	/**
	 * Make the invoice now, in this request, for an order that qualifies. Used right after a catering order reaches
	 * Square, so the invoice does not wait for the background runner. Safe to repeat: the job queued by the push
	 * finds the invoice already made and does nothing. A retryable failure is scheduled by fail(). Never throws.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public static function create_now( $order_id ) {
		try {
			$order = wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order || ! self::should_invoice( $order ) ) {
				return;
			}

			WQMS_Order_Sync::trace( $order, 'info', 'invoice_inline', 'Making the Square invoice now, in the same request.' );
			self::run_create( (int) $order_id, 1 );
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Making the Square invoice for order %d hit an unexpected error: %s', (int) $order_id, $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Job: make the invoice. Never throws.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number, from 1.
	 * @return void
	 */
	public static function run_create( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! WQMS_Order_Sync::lock( 'invoice_' . $order_id ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_CREATE, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_create( $order_id, $attempt );
		} catch ( Throwable $e ) {
			WQMS_Order_Sync::trace( $order_id, 'error', 'invoice_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}

		WQMS_Order_Sync::unlock( 'invoice_' . $order_id );
	}

	/**
	 * Do the work: put the deposit on the Square order as a discount line, create the invoice for what is left, publish it.
	 * Every step can be repeated safely (fixed idempotency keys; a draft left by a failed publish is published next time).
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_create( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$resume = self::is_enabled() && self::has_invoice( $order ) && 'DRAFT' === self::status( $order );
		$reason = $resume ? '' : self::skip_reason( $order );

		if ( '' !== $reason ) {
			WQMS_Order_Sync::trace( $order, 'info', 'invoice_job_skipped', 'Square invoice job did nothing: ' . self::describe_skip( $reason ) );

			return;
		}

		$square_id = (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true );

		if ( '' === $square_id ) {
			self::stop( $order, __( 'the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.', 'woocommerce-square-multi-store' ) );

			return;
		}

		$ctx = WQMS_Order_Sync::get_context( $order );

		if ( is_wp_error( $ctx ) ) {
			self::fail( $order, $attempt, $ctx, 'invoice' );

			return;
		}

		$missing = self::missing_scopes( $ctx['store'] );

		if ( is_array( $missing ) && $missing ) {
			self::stop( $order, sprintf(
				/* translators: %s: permission names. */
				__( 'Square has not granted this store: %s. Reconnect the store to Square and approve every permission, then try again.', 'woocommerce-square-multi-store' ),
				implode( ', ', $missing )
			) );

			return;
		}

		$currency = strtoupper( $order->get_currency() );
		$target   = WQMS::to_minor_units( self::balance_due( $order ), $currency );

		if ( $resume ) {
			$invoice = WQMS_Square_API::get_invoice( $ctx['token'], (string) $order->get_meta( self::META_ID, true ) );

			if ( is_wp_error( $invoice ) || empty( $invoice['invoice'] ) ) {
				self::fail( $order, $attempt, is_wp_error( $invoice ) ? $invoice : new WP_Error( 'wqms_invoice_read', 'Square returned no invoice.', array( 'status' => 502 ) ), 'read the draft invoice' );

				return;
			}

			self::publish( $order, $ctx, $invoice['invoice'], $attempt );

			return;
		}

		// 1. Who the invoice is for (checked first, so a missing email changes nothing in Square).
		$customer = self::customer_id( $order, $ctx );

		if ( is_wp_error( $customer ) ) {
			self::fail( $order, $attempt, $customer, 'find the customer in Square' );

			return;
		}

		if ( self::is_split( $order ) ) {
			// 2. The pickup ticket is settled by the deposit paid on the website: Square lists it in Orders and the store
			// moves it through In progress, Ready and Picked up there.
			$settled = self::settle_ticket( $order, $ctx, $square_id, $customer, $currency );

			if ( is_wp_error( $settled ) ) {
				self::fail_or_stop( $order, $attempt, $settled, 'settle the pickup ticket' );

				return;
			}

			// 3. The balance order: the same items, the deposit as a discount line, so it totals what is still owed.
			$sq = self::balance_order( $order, $ctx, $customer, $target, $currency );

			if ( is_wp_error( $sq ) ) {
				self::fail_or_stop( $order, $attempt, $sq, 'make the order the invoice is for' );

				return;
			}

			$invoice_order = (string) $sq['id'];
		} else {
			// Nothing was paid on the website: the invoice goes on the ticket itself, for the whole total.
			$fetched = WQMS_Square_API::get_order( $ctx['token'], $square_id );

			if ( is_wp_error( $fetched ) || empty( $fetched['order'] ) ) {
				self::fail( $order, $attempt, is_wp_error( $fetched ) ? $fetched : new WP_Error( 'wqms_invoice_order', 'Square returned no order.', array( 'status' => 502 ) ), 'read the Square order' );

				return;
			}

			$sq = $fetched['order'];

			if ( 'OPEN' !== ( $sq['state'] ?? '' ) || ! empty( $sq['tenders'] ) ) {
				self::stop( $order, __( 'the Square order is not open, or already has a payment on it, so it cannot be invoiced.', 'woocommerce-square-multi-store' ) );

				return;
			}

			$invoice_order = $square_id;
		}

		// 4. The invoice (a draft), for exactly what its Square order totals.
		$total = isset( $sq['total_money']['amount'] ) ? (int) $sq['total_money']['amount'] : $target;
		$body  = self::invoice_body( $order, $ctx, $invoice_order, $customer, $total, $currency );
		$made  = WQMS_Square_API::create_invoice( $ctx['token'], $body );

		if ( is_wp_error( $made ) || empty( $made['invoice']['id'] ) ) {
			self::fail( $order, $attempt, is_wp_error( $made ) ? $made : new WP_Error( 'wqms_invoice_create', 'Square returned no invoice.', array( 'status' => 502 ) ), 'create the invoice' );

			return;
		}

		self::remember( $order, $made['invoice'] );
		$order->update_meta_data( self::META_AMOUNT, (string) $total );
		$order->update_meta_data( self::META_CUSTOMER, $customer );
		$order->save_meta_data();

		// 5. Publish it, so it is live in Square.
		self::publish( $order, $ctx, $made['invoice'], $attempt );
	}

	/**
	 * The order was picked up. With the balance still owed on its invoice, say so (the ticket is paid in Square, so Square
	 * lets the pickup be completed first): a note on the order and a warning in the Sync Log. Nothing else changes.
	 *
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_completed( $order_id, $order = null ) {
		try {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! self::has_invoice( $order ) || ! self::awaiting_invoice_payment( $order ) ) {
				return;
			}

			$owed = wc_price( WQMS_Catering_Payment::remaining( $order ), array( 'currency' => $order->get_currency() ) );

			self::note_once(
				$order,
				sprintf(
					/* translators: 1: invoice number, 2: amount. */
					__( 'The order was picked up, but Square invoice %1$s is still unpaid (%2$s owed). Collect it on the invoice in Square under Payments and invoices > Invoices.', 'woocommerce-square-multi-store' ),
					(string) $order->get_meta( self::META_NUMBER, true ),
					wp_strip_all_tags( $owed )
				)
			);
			WQMS_Order_Sync::track( sprintf( 'Order %d was picked up with its Square invoice still unpaid.', $order->get_id() ), 'warning', 'invoice_unpaid_at_pickup', WQMS_Sync_Log::OUT );
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Checking the invoice at pickup for order %d hit an unexpected error: %s', (int) $order_id, $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Square shows the pickup as picked up: hold the website order back while its invoice is unpaid.
	 *
	 * Square cannot be stopped from marking the pickup done (the ticket is paid there), but the website keeps the order out of
	 * Completed, and sends no completion email, until the balance has been received.
	 *
	 * @param bool           $hold  Whether to hold.
	 * @param WC_Order|mixed $order Order.
	 * @return bool
	 */
	public static function hold_completion( $hold, $order = null ) {
		try {
			return $hold || ( $order instanceof WC_Order && self::is_enabled() && self::awaiting_invoice_payment( $order ) );
		} catch ( Throwable $e ) {
			WQMS::log( 'Checking whether to hold a completion hit an unexpected error: ' . $e->getMessage(), 'error' );

			return $hold;
		}
	}

	/**
	 * A completion was held back: remember it, say so on the order and in the Sync Log, and tell the store (once).
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function on_completion_held( $order ) {
		try {
			if ( ! $order instanceof WC_Order ) {
				return;
			}

			$order->update_meta_data( self::META_HELD, '1' );
			$order->save_meta_data();

			$number = (string) $order->get_meta( self::META_NUMBER, true );
			$owed   = wp_strip_all_tags( wc_price( WQMS_Catering_Payment::remaining( $order ), array( 'currency' => $order->get_currency() ) ) );

			self::note_once(
				$order,
				sprintf(
					/* translators: 1: invoice number, 2: amount owed. */
					__( 'Square shows this order as Picked up, but invoice %1$s is still unpaid (%2$s owed). The order stays as it is here, with no completion email, until the balance is paid on the invoice. It then completes by itself.', 'woocommerce-square-multi-store' ),
					$number,
					$owed
				)
			);
			WQMS_Order_Sync::track( sprintf( 'Order %d was marked Picked up in Square with its invoice unpaid: held, not completed.', $order->get_id() ), 'warning', 'invoice_unpaid_at_pickup', WQMS_Sync_Log::IN );

			self::alert_unpaid_pickup( $order );
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Holding order %d at pickup hit an unexpected error: %s', is_object( $order ) && method_exists( $order, 'get_id' ) ? (int) $order->get_id() : 0, $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Email the store and the admin that an order was picked up with its balance unpaid. Once per order.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function alert_unpaid_pickup( WC_Order $order ) {
		if ( '' !== (string) $order->get_meta( self::META_ALERTED, true ) ) {
			return;
		}

		$order->update_meta_data( self::META_ALERTED, (string) time() );
		$order->save_meta_data();

		WQMS_Catering_Emails::send_unpaid_pickup( $order );
	}

	/**
	 * Nothing is owed any more: complete an order that was held back at pickup. Does nothing for any other order.
	 *
	 * @param WC_Order|mixed $order Order.
	 * @return void
	 */
	public static function release_held( $order ) {
		try {
			if ( ! $order instanceof WC_Order || '1' !== (string) $order->get_meta( self::META_HELD, true ) ) {
				return;
			}

			if ( WQMS_Catering_Payment::remaining( $order ) > 0 ) {
				return;
			}

			$order->delete_meta_data( self::META_HELD );
			$order->save_meta_data();

			if ( ! in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED ), true ) ) {
				return; // Already completed (staff took the last payment at the store), or cancelled: nothing to complete.
			}

			WQMS_Order_Sync::complete_held( $order, __( 'The balance has been paid, so the order Picked up in Square is now completed here.', 'woocommerce-square-multi-store' ) );
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Completing a held order hit an unexpected error: %s', $e->getMessage() ), 'error' );
		}
	}

	/**
	 * What the store is told to do with an order that has an invoice (shown in the new-order email), or '' when it has none.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function store_instruction( $order ) {
		$order = $order instanceof WC_Order ? wc_get_order( $order->get_id() ) : null; // The invoice may have been made after this copy was loaded.

		if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! self::has_invoice( $order ) || in_array( self::status( $order ), array( 'CANCELED', 'DELETED', 'PAID' ), true ) ) {
			return '';
		}

		return sprintf(
			/* translators: 1: invoice number, 2: amount still owed. */
			__( 'Find the order under Payments and invoices > Orders and set it to In progress, Ready and Picked up there. The remaining %2$s is on invoice %1$s under Payments and invoices > Invoices: take the payment on that invoice (cash, card or any method) before you mark the order Picked up. The website follows automatically. If the order is marked Picked up first, the website keeps it open and emails you until the balance is paid.', 'woocommerce-square-multi-store' ),
			(string) $order->get_meta( self::META_NUMBER, true ),
			wp_strip_all_tags( wc_price( WQMS_Catering_Payment::remaining( $order ), array( 'currency' => $order->get_currency() ) ) )
		);
	}

	/**
	 * Whether this order's invoice is (or will be) on its own Square order, apart from the pickup ticket.
	 *
	 * True once the balance order exists, and for any order the website has taken a deposit on. An order with no payment at
	 * all keeps the invoice on the ticket itself (the whole total is owed, so there is no deposit to settle the ticket with).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_split( WC_Order $order ) {
		return '' !== (string) $order->get_meta( self::META_BALANCE_ORDER, true ) || WQMS_Catering_Payment::paid_total( $order ) > 0;
	}

	/**
	 * The Square order the invoice is on: the balance order, or (an order invoiced before the split, or with no deposit) the ticket.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function invoice_order_id( WC_Order $order ) {
		$own = (string) $order->get_meta( self::META_BALANCE_ORDER, true );

		return '' !== $own ? $own : (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true );
	}

	/**
	 * A failed step: stop for good when the problem is one waiting cannot fix, otherwise retry.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $attempt Attempt number.
	 * @param WP_Error $error   Error.
	 * @param string   $what    What was being done.
	 * @return void
	 */
	private static function fail_or_stop( WC_Order $order, $attempt, WP_Error $error, $what ) {
		if ( 'wqms_invoice_stop' === $error->get_error_code() ) {
			self::stop( $order, $error->get_error_message() );

			return;
		}

		self::fail( $order, $attempt, $error, $what );
	}

	/**
	 * Settle the pickup ticket with the deposit the customer paid on the website.
	 *
	 * The balance is taken off the ticket as a discount line ("Balance due at pickup, see invoice"), so it totals the
	 * deposit, and the deposit is recorded against it as an outside payment (never charged: the card was charged on the
	 * website). Square then lists the ticket in Orders, paid, and the store changes its pickup status there. Every step
	 * is repeatable: fixed idempotency keys, and an order already settled is recognised.
	 *
	 * @param WC_Order $order     Order.
	 * @param array    $ctx       Store context.
	 * @param string   $square_id The pickup ticket.
	 * @param string   $customer  Square customer id.
	 * @param string   $currency  Currency.
	 * @return true|WP_Error
	 */
	private static function settle_ticket( WC_Order $order, array $ctx, $square_id, $customer, $currency ) {
		if ( '' !== (string) $order->get_meta( self::META_TICKET, true ) ) {
			return true;
		}

		$fetched = WQMS_Square_API::get_order( $ctx['token'], $square_id );

		if ( is_wp_error( $fetched ) || empty( $fetched['order'] ) ) {
			return is_wp_error( $fetched ) ? $fetched : new WP_Error( 'wqms_invoice_order', 'Square returned no order.', array( 'status' => 502 ) );
		}

		$sq  = $fetched['order'];
		$sq_before_credit = $sq;
		$due = isset( $sq['net_amount_due_money']['amount'] ) ? (int) $sq['net_amount_due_money']['amount'] : null;

		// Settled by an earlier run that stopped before it was written down.
		if ( ! empty( $sq['tenders'] ) && 0 === $due ) {
			$order->update_meta_data( self::META_TICKET, 'existing' );
			$order->save_meta_data();

			return true;
		}

		if ( 'OPEN' !== ( $sq['state'] ?? '' ) || ! empty( $sq['tenders'] ) ) {
			return new WP_Error( 'wqms_invoice_stop', __( 'the Square order is not open, or already has a payment on it, so it cannot be invoiced.', 'woocommerce-square-multi-store' ) );
		}

		// The credit line carries no wording: the balance and its invoice are written in the pickup note instead (Square shows any
		// credit under its own "Discount" heading, so words there only confuse). Should Square refuse an unnamed line, a short name is used.
		$target = WQMS::to_minor_units( WQMS_Catering_Payment::paid_total( $order ), $currency );
		$sq     = self::apply_deposit_credit( $order, $ctx, $sq, $target, $currency, self::TICKET_UID, '' );

		if ( is_wp_error( $sq ) && 'wqms_invoice_total' !== $sq->get_error_code() ) {
			$sq = self::apply_deposit_credit( $order, $ctx, $sq_before_credit, $target, $currency, self::TICKET_UID, __( 'Balance due at pickup', 'woocommerce-square-multi-store' ) );
		}

		if ( is_wp_error( $sq ) ) {
			return $sq;
		}

		$amount = isset( $sq['total_money']['amount'] ) ? (int) $sq['total_money']['amount'] : 0;

		if ( $amount <= 0 ) {
			return new WP_Error( 'wqms_invoice_stop', __( 'the pickup ticket in Square has nothing to settle.', 'woocommerce-square-multi-store' ) );
		}

		$pay  = array(
			'idempotency_key'  => substr( hash( 'sha256', implode( '|', array( 'ticketpay', $square_id, $amount ) ) ), 0, 45 ),
			'source_id'        => 'EXTERNAL',
			'amount_money'     => array( 'amount' => $amount, 'currency' => $currency ),
			'order_id'         => $square_id,
			'location_id'      => $ctx['location_id'],
			'autocomplete'     => false,
			'reference_id'     => mb_substr( (string) $order->get_order_number(), 0, 40 ),
			'note'             => 'Deposit paid on the website. The balance is collected on the Square invoice.',
			'external_details' => array( 'type' => 'OTHER', 'source' => 'Deposit paid on the website' ),
		);

		if ( '' !== $customer ) {
			$pay['customer_id'] = $customer;
		}

		$paid = WQMS_Square_API::create_payment( $ctx['token'], $pay );

		if ( is_wp_error( $paid ) || empty( $paid['payment']['id'] ) ) {
			return is_wp_error( $paid ) ? $paid : new WP_Error( 'wqms_invoice_ticket', 'Square returned no payment.', array( 'status' => 502 ) );
		}

		$settle = WQMS_Square_API::pay_order(
			$ctx['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'ticketsettle', $square_id, $paid['payment']['id'] ) ) ), 0, 45 ),
				'payment_ids'     => array( (string) $paid['payment']['id'] ),
			)
		);

		if ( is_wp_error( $settle ) ) {
			return $settle;
		}

		$order->update_meta_data( self::META_TICKET, sanitize_text_field( (string) $paid['payment']['id'] ) );
		$order->save_meta_data();
		$order->add_order_note( __( 'The pickup ticket in Square is settled by the deposit paid here, so the store finds it in Square under Orders and moves it through In progress, Ready and Picked up there; this order follows. The balance is collected on the Square invoice.', 'woocommerce-square-multi-store' ) );

		return true;
	}

	/**
	 * The Square order the invoice is on: the same items as the ticket, no pickup, the deposit as a discount line.
	 *
	 * @param WC_Order $order    Order.
	 * @param array    $ctx      Store context.
	 * @param string   $customer Square customer id.
	 * @param int      $target   What is still owed, minor units.
	 * @param string   $currency Currency.
	 * @return array|WP_Error The Square order, with the deposit applied.
	 */
	private static function balance_order( WC_Order $order, array $ctx, $customer, $target, $currency ) {
		$existing = (string) $order->get_meta( self::META_BALANCE_ORDER, true );

		if ( '' !== $existing ) {
			$fetched = WQMS_Square_API::get_order( $ctx['token'], $existing );

			if ( is_wp_error( $fetched ) || empty( $fetched['order'] ) ) {
				return is_wp_error( $fetched ) ? $fetched : new WP_Error( 'wqms_invoice_order', 'Square returned no order.', array( 'status' => 502 ) );
			}

			$sq = $fetched['order'];

			if ( 'OPEN' !== ( $sq['state'] ?? '' ) || ! empty( $sq['tenders'] ) ) {
				return new WP_Error( 'wqms_invoice_stop', __( 'the order the invoice is for is not open, or already has a payment on it, so it cannot be invoiced.', 'woocommerce-square-multi-store' ) );
			}
		} else {
			$payload = WQMS_Order_Sync::build_order_payload( $order, $ctx['location_id'] );

			unset( $payload['fulfillments'] ); // No pickup here: the ticket carries it.

			$number                 = (string) $order->get_order_number();
			$payload['reference_id'] = mb_substr( $number . '-balance', 0, 40 );
			$payload['ticket_name']  = mb_substr( '[BALANCE] #' . $number, 0, 30 );
			$payload['metadata']     = array( 'wqms_role' => 'catering_balance', 'wqms_order' => $number );

			if ( '' !== $customer ) {
				$payload['customer_id'] = $customer;
			}

			$generation = (int) $order->get_meta( WQMS_Order_Sync::META_GENERATION, true );
			$created    = WQMS_Square_API::create_order(
				$ctx['token'],
				array(
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'invbalance', $ctx['merchant_id'] ?? '', $order->get_id(), $generation ) ) ), 0, 45 ),
					'order'           => $payload,
				)
			);

			if ( is_wp_error( $created ) || empty( $created['order']['id'] ) ) {
				return is_wp_error( $created ) ? $created : new WP_Error( 'wqms_invoice_order', 'Square returned no order.', array( 'status' => 502 ) );
			}

			$sq = $created['order'];

			$order->update_meta_data( self::META_BALANCE_ORDER, sanitize_text_field( (string) $sq['id'] ) );
			$order->save_meta_data();
		}

		return self::apply_deposit_credit( $order, $ctx, $sq, $target, $currency );
	}

	/**
	 * Publish a draft invoice and record it on the order.
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $ctx     Store context.
	 * @param array    $invoice Square's draft invoice.
	 * @param int      $attempt Attempt number.
	 * @return void
	 */
	private static function publish( WC_Order $order, array $ctx, array $invoice, $attempt ) {
		$published = WQMS_Square_API::publish_invoice(
			$ctx['token'],
			(string) $invoice['id'],
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'publish', $invoice['id'], (int) ( $invoice['version'] ?? 0 ) ) ) ), 0, 45 ),
				'version'         => (int) ( $invoice['version'] ?? 0 ),
			)
		);

		if ( is_wp_error( $published ) || empty( $published['invoice'] ) ) {
			self::fail( $order, $attempt, is_wp_error( $published ) ? $published : new WP_Error( 'wqms_invoice_publish', 'Square returned no invoice.', array( 'status' => 502 ) ), 'publish the invoice' );

			return;
		}

		self::remember( $order, $published['invoice'] );
		$order->save_meta_data();

		$order->add_order_note(
			sprintf(
				/* translators: 1: invoice number, 2: amount. */
				__( 'Square invoice %1$s made for the balance of %2$s. Store managers find it in Square under Payments and invoices > Invoices. The customer is not emailed by Square.', 'woocommerce-square-multi-store' ),
				(string) $order->get_meta( self::META_NUMBER, true ),
				wc_price( WQMS::from_minor_units( (int) $order->get_meta( self::META_AMOUNT, true ), $order->get_currency() ), array( 'currency' => $order->get_currency() ) )
			)
		);

		WQMS_Order_Sync::track( sprintf( 'Square invoice %s made for order %d.', (string) $order->get_meta( self::META_NUMBER, true ), $order->get_id() ), 'info', 'invoice_created', WQMS_Sync_Log::OUT, (string) $invoice['id'] );
	}

	/**
	 * Put the deposit on the Square order as a discount line so the order totals what is still owed.
	 *
	 * Square works its tax out after a discount, so a dollar off falls short of a dollar (10% GST: 1.10 per dollar). Like the
	 * existing "mark paid" step, this learns that ratio from Square's first answer and corrects the discount until the total
	 * is what is owed. A total a few cents away is accepted (Square rounds tax per order); further away is an error and the
	 * line is removed again.
	 *
	 * @param WC_Order $order    Order.
	 * @param array    $ctx      Store context.
	 * @param array    $sq       The Square order.
	 * @param int      $target   What is owed, in minor units.
	 * @param string   $currency Currency.
	 * @return array|WP_Error The Square order as it now is.
	 */
	private static function apply_deposit_credit( WC_Order $order, array $ctx, array $sq, $target, $currency, $uid = self::DEPOSIT_UID, $line_name = null ) {
		$paid  = WQMS_Catering_Payment::paid_total( $order );
		$total = isset( $sq['total_money']['amount'] ) ? (int) $sq['total_money']['amount'] : 0;

		if ( $paid <= 0 || abs( $total - $target ) <= 5 ) {
			return $sq; // No deposit to show, or the line is already there and right (a repeat).
		}

		$square_id   = (string) $sq['id'];
		$version     = (int) ( $sq['version'] ?? 0 );
		$credit      = $total - $target;
		$start_total = $total;
		$slope       = 1.0;
		$name        = null !== $line_name ? $line_name : mb_substr( sprintf( /* translators: %s: order number. */ __( 'Deposit paid online (#%s)', 'woocommerce-square-multi-store' ), $order->get_order_number() ), 0, 255 );

		for ( $try = 0; $try < 8 && $total !== $target; $try++ ) {
			if ( $credit < 1 ) {
				break;
			}

			$applied = $credit;
			$update  = WQMS_Square_API::update_order(
				$ctx['token'],
				$square_id,
				array(
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'depcredit', $square_id, $version, $credit ) ) ), 0, 45 ),
					'order'           => array(
						'location_id' => $ctx['location_id'],
						'version'     => $version,
						'discounts'   => array(
							array_filter(
								array(
									'uid'          => $uid,
									'name'         => $name, // '' leaves the line unnamed: Square then shows the amount under its own "Discount" heading.
									'type'         => 'FIXED_AMOUNT',
									'amount_money' => array( 'amount' => $credit, 'currency' => $currency ),
									'scope'        => 'ORDER',
								),
								static function ( $value ) {
									return '' !== $value;
								}
							),
						),
					),
				)
			);

			if ( is_wp_error( $update ) || empty( $update['order'] ) ) {
				return is_wp_error( $update ) ? $update : new WP_Error( 'wqms_invoice_credit', 'Square returned no order.', array( 'status' => 502 ) );
			}

			$sq      = $update['order'];
			$version = (int) ( $sq['version'] ?? $version + 1 );
			$total   = (int) ( $sq['total_money']['amount'] ?? 0 );

			if ( 0 === $try && $total < $start_total ) {
				$slope = ( $start_total - $total ) / $applied;
			}

			$gap  = $total - $target; // Positive: still too high, so a bigger discount.
			$step = (int) round( $gap / $slope );

			if ( 0 === $step && 0 !== $gap ) {
				$step = $gap > 0 ? 1 : -1;
			}

			$credit = $applied + $step;
		}

		if ( abs( $total - $target ) > 5 ) {
			WQMS_Square_API::update_order(
				$ctx['token'],
				$square_id,
				array(
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'depuncredit', $square_id, $version ) ) ), 0, 45 ),
					'order'           => array( 'location_id' => $ctx['location_id'], 'version' => $version ),
					'fields_to_clear' => array( 'discounts[' . $uid . ']' ),
				)
			);

			return new WP_Error( 'wqms_invoice_total', __( 'The Square order could not be made to total what is still owed, so no invoice was made.', 'woocommerce-square-multi-store' ), array( 'status' => 422 ) );
		}

		return $sq;
	}

	/**
	 * The Square customer for the invoice (Square will not publish an invoice without one that has an email or phone).
	 *
	 * @param WC_Order $order Order.
	 * @param array    $ctx   Store context.
	 * @return string|WP_Error Customer id.
	 */
	private static function customer_id( WC_Order $order, array $ctx ) {
		foreach ( array( self::META_CUSTOMER, WQMS_Square_Customers::META_ID ) as $key ) {
			$known = (string) $order->get_meta( $key, true );

			if ( '' !== $known ) {
				return $known;
			}
		}

		$email = is_email( $order->get_billing_email() ) ? strtolower( $order->get_billing_email() ) : '';

		if ( '' === $email ) {
			return new WP_Error( 'wqms_invoice_customer', __( 'The order has no email address, which Square needs for an invoice.', 'woocommerce-square-multi-store' ), array( 'status' => 422 ) );
		}

		$found = WQMS_Square_API::search_customers(
			$ctx['token'],
			array(
				'limit' => 1,
				'query' => array(
					'filter' => array( 'email_address' => array( 'exact' => $email ) ),
					'sort'   => array( 'field' => 'CREATED_AT', 'order' => 'ASC' ),
				),
			)
		);

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		if ( ! empty( $found['customers'][0]['id'] ) ) {
			return sanitize_text_field( (string) $found['customers'][0]['id'] );
		}

		$body  = array(
			'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'invcustomer', $ctx['merchant_id'] ?? '', $email ) ) ), 0, 45 ),
			'given_name'      => mb_substr( (string) $order->get_billing_first_name(), 0, 300 ),
			'family_name'     => mb_substr( (string) $order->get_billing_last_name(), 0, 300 ),
			'email_address'   => $email,
			'reference_id'    => mb_substr( 'WC-' . $order->get_order_number(), 0, 100 ),
		);
		$phone = is_callable( array( 'WQMS_Square_Customers', 'normalize_phone' ) ) ? WQMS_Square_Customers::normalize_phone( $order->get_billing_phone(), $order->get_billing_country() ) : '';

		if ( '' !== $phone ) {
			$body['phone_number'] = $phone;
		}

		$created = WQMS_Square_API::create_customer( $ctx['token'], $body );

		// Square checks a phone number harder than its shape (a number that looks right can still be refused).
		// The phone is a nicety here, the email is what the invoice needs: try again without it.
		if ( is_wp_error( $created ) && isset( $body['phone_number'] ) && self::is_phone_error( $created ) ) {
			unset( $body['phone_number'] );
			$body['idempotency_key'] = substr( hash( 'sha256', implode( '|', array( 'invcustomer-nophone', $ctx['merchant_id'] ?? '', $email ) ) ), 0, 45 );

			WQMS_Order_Sync::trace( $order, 'info', 'invoice_customer_no_phone', 'Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).' );

			$created = WQMS_Square_API::create_customer( $ctx['token'], $body );
		}

		if ( is_wp_error( $created ) ) {
			return $created;
		}

		return ! empty( $created['customer']['id'] )
			? sanitize_text_field( (string) $created['customer']['id'] )
			: new WP_Error( 'wqms_invoice_customer', 'Square returned no customer.', array( 'status' => 502 ) );
	}

	/**
	 * Whether Square refused a request because of a phone number.
	 *
	 * @param WP_Error $error Error from the API client.
	 * @return bool
	 */
	private static function is_phone_error( $error ) {
		foreach ( WQMS_Square_API::get_error_entries( $error ) as $entry ) {
			if ( false !== stripos( (string) ( $entry['code'] ?? '' ), 'PHONE' ) || 'phone_number' === ( $entry['field'] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The invoice's due date: the pickup day (never earlier than today), in the pickup's own timezone.
	 *
	 * @param WC_Order $order Order.
	 * @return string Y-m-d.
	 */
	public static function due_date( WC_Order $order ) {
		$tz    = WQMS_Catering_Pickup::order_timezone( $order );
		$today = wp_date( 'Y-m-d', time(), $tz );
		$ts    = WQMS_Catering_Pickup::get_timestamp( $order );
		$day   = $ts ? wp_date( 'Y-m-d', $ts, $tz ) : WQMS_Catering_Pickup::get_day( $order );

		return '' !== $day && $day > $today ? $day : $today;
	}

	/**
	 * The invoice number the manager sees and searches for.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function invoice_number( WC_Order $order ) {
		// A replacement invoice gets its own number, so it can never clash with the one it replaces.
		$generation = (int) $order->get_meta( WQMS_Order_Sync::META_GENERATION, true );

		return mb_substr( 'WC-' . $order->get_order_number() . ( $generation > 0 ? '-' . ( $generation + 1 ) : '' ), 0, 40 );
	}

	/**
	 * What the invoice says under its title: pickup, store, amounts, customer. (Custom fields would need Square's paid plan.)
	 *
	 * @param WC_Order $order Order.
	 * @param array    $ctx   Store context.
	 * @param int      $total The balance, in minor units.
	 * @return string
	 */
	public static function description( WC_Order $order, array $ctx, $total ) {
		$cur    = $order->get_currency();
		$money  = static function ( $amount ) use ( $cur ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $cur ) ) ), ENT_QUOTES, 'UTF-8' );
		};
		$pickup = WQMS_Catering_Pickup::label( $order, false );
		$tz     = WQMS_Catering_Pickup::order_timezone_label( $order );
		$name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$phone  = trim( (string) $order->get_billing_phone() );
		$lines  = array(
			sprintf( /* translators: %s: order number. */ __( 'Catering order #%s', 'woocommerce-square-multi-store' ), $order->get_order_number() ),
			'' !== $pickup ? sprintf( /* translators: %s: pickup. */ __( 'Pickup: %s', 'woocommerce-square-multi-store' ), $pickup . ( '' !== $tz ? ' ' . $tz : '' ) ) : '',
			sprintf( /* translators: %s: store name. */ __( 'Store: %s', 'woocommerce-square-multi-store' ), (string) ( $ctx['store']['name'] ?? '' ) ),
			sprintf(
				/* translators: 1: order total, 2: deposit, 3: balance. */
				__( 'Order total %1$s, deposit paid online %2$s, balance to collect %3$s', 'woocommerce-square-multi-store' ),
				$money( (float) $order->get_total() ),
				$money( WQMS_Catering_Payment::paid_total( $order ) ),
				$money( WQMS::from_minor_units( (int) $total, $cur ) )
			),
			'' !== $name ? sprintf( /* translators: 1: name, 2: phone. */ __( 'Customer: %1$s %2$s', 'woocommerce-square-multi-store' ), $name, $phone ) : '',
		);

		return mb_substr( implode( "\n", array_filter( $lines ) ), 0, 1500 );
	}

	/**
	 * The CreateInvoice request.
	 *
	 * @param WC_Order $order     Order.
	 * @param array    $ctx       Store context.
	 * @param string   $square_id Square order id.
	 * @param string   $customer  Square customer id.
	 * @param int      $total     What the Square order totals, in minor units.
	 * @param string   $currency  Currency.
	 * @return array
	 */
	public static function invoice_body( WC_Order $order, array $ctx, $square_id, $customer, $total, $currency ) {
		unset( $currency );

		return array(
			'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'invoice', $square_id ) ) ), 0, 45 ),
			'invoice'         => array(
				'location_id'              => $ctx['location_id'],
				'order_id'                 => $square_id,
				'primary_recipient'        => array( 'customer_id' => $customer ),
				// One request for what is left: the deposit is already on the order as a discount line.
				'payment_requests'         => array(
					array(
						'request_type'             => 'BALANCE',
						'due_date'                 => self::due_date( $order ),
						'automatic_payment_source' => 'NONE',
					),
				),
				// Square sends nothing to the customer; the WooCommerce emails stay as they are.
				'delivery_method'          => 'SHARE_MANUALLY',
				'invoice_number'           => self::invoice_number( $order ),
				'title'                    => mb_substr( sprintf( /* translators: %s: order number. */ __( 'Catering order #%s', 'woocommerce-square-multi-store' ), $order->get_order_number() ), 0, 255 ),
				'description'              => self::description( $order, $ctx, $total ),
				'accepted_payment_methods' => array(
					'card'              => true,
					'square_gift_card'  => false,
					'bank_account'      => false,
					'buy_now_pay_later' => false,
					'cash_app_pay'      => false,
				),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Bringing the order up to date from the invoice (payment coming back)
	 * ------------------------------------------------------------------ */

	/**
	 * Queue a read of the invoice. Square's notices and the safety-net check both come through here.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function queue_sync( WC_Order $order ) {
		try {
			if ( self::has_invoice( $order ) ) {
				WQMS_Order_Sync::enqueue( self::HOOK_SYNC, array( (int) $order->get_id(), 1 ) );
			}
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Queuing the Square invoice read for order %d hit an unexpected error: %s', (int) $order->get_id(), $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Job: read the invoice from Square and bring the order up to date. Never throws.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number, from 1.
	 * @return void
	 */
	public static function run_sync( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! WQMS_Order_Sync::lock( 'invoicesync_' . $order_id ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_SYNC, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_sync( $order_id, $attempt );
		} catch ( Throwable $e ) {
			WQMS_Order_Sync::trace( $order_id, 'error', 'invoice_sync_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}

		WQMS_Order_Sync::unlock( 'invoicesync_' . $order_id );
	}

	/**
	 * Read the invoice and apply it.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_sync( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! self::has_invoice( $order ) ) {
			return;
		}

		$ctx = WQMS_Order_Sync::get_context( $order );

		if ( is_wp_error( $ctx ) ) {
			self::fail_sync( $order, $attempt, $ctx );

			return;
		}

		$got = WQMS_Square_API::get_invoice( $ctx['token'], (string) $order->get_meta( self::META_ID, true ) );

		if ( is_wp_error( $got ) || empty( $got['invoice'] ) ) {
			self::fail_sync( $order, $attempt, is_wp_error( $got ) ? $got : new WP_Error( 'wqms_invoice_read', 'Square returned no invoice.', array( 'status' => 502 ) ) );

			return;
		}

		self::apply( $order, $ctx, $got['invoice'] );
	}

	/**
	 * A failed read: retry what waiting can fix, otherwise say so on the order (once) and leave it as it is.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $attempt Attempt that failed.
	 * @param WP_Error $error   Error.
	 * @return void
	 */
	private static function fail_sync( WC_Order $order, $attempt, $error ) {
		$kind    = WQMS_Order_Sync::classify( $error );
		$message = WQMS_Order_Sync::describe( $error );

		WQMS_Order_Sync::trace( $order, 'error', 'invoice_sync_error', sprintf( 'Reading the Square invoice, attempt %d, decision=%s. %s', $attempt, $kind, WQMS_Order_Sync::describe_for_log( $error ) ), true );

		if ( 'retry' === $kind && $attempt <= count( WQMS_Order_Sync::RETRY_DELAYS ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_SYNC, array( (int) $order->get_id(), $attempt + 1 ), WQMS_Order_Sync::RETRY_DELAYS[ $attempt - 1 ] );

			return;
		}

		$order->add_order_note(
			sprintf(
				/* translators: %s: reason. */
				__( 'The Square invoice could not be read from Square: %s. Use "Refresh Square invoice" in the order actions to try again.', 'woocommerce-square-multi-store' ),
				$message
			)
		);
		WQMS_Order_Sync::track( sprintf( 'Reading the Square invoice for order %d stopped: %s', $order->get_id(), $message ), 'error', 'invoice_sync_failed', WQMS_Sync_Log::IN );
	}

	/**
	 * What Square's invoice says has been paid, in minor units.
	 *
	 * @param array $invoice Square invoice.
	 * @return int
	 */
	public static function completed_minor( array $invoice ) {
		$sum = 0;

		foreach ( (array) ( $invoice['payment_requests'] ?? array() ) as $request ) {
			$sum += (int) ( $request['total_completed_amount_money']['amount'] ?? 0 );
		}

		return $sum;
	}

	/**
	 * Bring the order up to date with the invoice: its status, and any payment not yet taken in.
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $ctx     Store context.
	 * @param array    $invoice Square's invoice.
	 * @return void
	 */
	public static function apply( WC_Order $order, array $ctx, array $invoice ) {
		$old = self::status( $order );

		self::remember( $order, $invoice );

		$new  = self::status( $order );
		$paid = self::completed_minor( $invoice );

		if ( 'PAID' === $new && 0 === $paid ) {
			$paid = (int) $order->get_meta( self::META_AMOUNT, true ); // Marked paid in Square's Dashboard: no figure, so the invoice's own total.
		}

		if ( $new !== $old && ! in_array( $new, array( 'UNPAID', 'DRAFT', 'SCHEDULED' ), true ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: invoice number, 2: status. */
					__( 'Square invoice %1$s is now: %2$s.', 'woocommerce-square-multi-store' ),
					(string) $order->get_meta( self::META_NUMBER, true ),
					self::status_label( $new )
				)
			);
		}

		$order->save_meta_data();

		$done = (int) $order->get_meta( self::META_RECORDED, true );

		if ( $paid > $done ) {
			self::take_in_payment( $order, $ctx, $invoice, $paid, $done );
		}

		// An order Square shows as picked up was held back until now: if nothing is owed, it completes.
		self::release_held( $order );
	}

	/**
	 * Record what the invoice has been paid since last time as payments on the order.
	 *
	 * The figure taken in is saved first, so a failure half way can never record the same money twice. The website's own
	 * balance is the limit: it never records more than is owed (a few cents of rounding between Square and the website
	 * are absorbed; a bigger difference is said on the order).
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $ctx     Store context.
	 * @param array    $invoice Square's invoice.
	 * @param int      $paid    Paid in Square, minor units.
	 * @param int      $done    Already taken in, minor units.
	 * @return void
	 */
	private static function take_in_payment( WC_Order $order, array $ctx, array $invoice, $paid, $done ) {
		$currency = strtoupper( $order->get_currency() );

		$order->update_meta_data( self::META_RECORDED, (string) $paid );
		$order->save_meta_data();

		$owed = WQMS::to_minor_units( WQMS_Catering_Payment::remaining( $order ), $currency );

		if ( $owed <= 0 ) {
			$order->add_order_note( __( 'Square shows the invoice as paid, and this order already shows nothing owed, so no payment was added.', 'woocommerce-square-multi-store' ) );

			return;
		}

		$rows  = self::payment_rows( $order, $ctx, $invoice, $paid - $done );
		$total = 0;

		foreach ( $rows as $row ) {
			$total += $row['minor'];
		}

		if ( $total > $owed ) {
			if ( $total - $owed > 5 ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: amount Square took, 2: amount owed here. */
						__( 'Square took %1$s on the invoice, but %2$s was owed here. Only %2$s is recorded; check the difference in Square.', 'woocommerce-square-multi-store' ),
						wp_strip_all_tags( wc_price( WQMS::from_minor_units( $total, $currency ), array( 'currency' => $currency ) ) ),
						wp_strip_all_tags( wc_price( WQMS::from_minor_units( $owed, $currency ), array( 'currency' => $currency ) ) )
					)
				);
			}

			$excess = $total - $owed;

			for ( $i = count( $rows ) - 1; $i >= 0 && $excess > 0; $i-- ) {
				$cut                 = min( $excess, $rows[ $i ]['minor'] );
				$rows[ $i ]['minor'] -= $cut;
				$excess              -= $cut;
			}
		}

		foreach ( $rows as $row ) {
			if ( $row['minor'] <= 0 ) {
				continue;
			}

			WQMS_Catering_Payment::record_payment(
				$order,
				WQMS::from_minor_units( $row['minor'], $currency ),
				$row['method'],
				'completed',
				$row['id'],
				false,
				array(
					'receipt'     => $row['receipt'],
					'receipt_url' => $row['receipt_url'],
				)
			);
		}
	}

	/**
	 * The payments behind an invoice's new money: the payments Square holds on the invoice's order when they add up,
	 * otherwise one line for the whole amount.
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $ctx     Store context.
	 * @param array    $invoice Square's invoice.
	 * @param int      $diff    New money to account for, minor units.
	 * @return array[] Rows: minor, method, id, receipt, receipt_url.
	 */
	private static function payment_rows( WC_Order $order, array $ctx, array $invoice, $diff ) {
		$rows  = array();
		$known = array_map(
			static function ( $row ) {
				return isset( $row['id'] ) ? (string) $row['id'] : '';
			},
			WQMS_Catering_Payment::payments( $order )
		);

		$square_id = isset( $invoice['order_id'] ) ? (string) $invoice['order_id'] : (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true );
		$fetched   = '' !== $square_id ? WQMS_Square_API::get_order( $ctx['token'], $square_id ) : null;
		$tenders   = is_array( $fetched ) && ! empty( $fetched['order']['tenders'] ) ? (array) $fetched['order']['tenders'] : array();

		foreach ( $tenders as $tender ) {
			if ( ! is_array( $tender ) ) {
				continue;
			}

			$payment_id = isset( $tender['payment_id'] ) ? (string) $tender['payment_id'] : '';
			$minor      = (int) ( $tender['amount_money']['amount'] ?? 0 );

			if ( $minor <= 0 || ( '' !== $payment_id && in_array( $payment_id, $known, true ) ) ) {
				continue;
			}

			$type  = isset( $tender['type'] ) ? (string) $tender['type'] : '';
			$entry = isset( $tender['card_details']['entry_method'] ) ? (string) $tender['card_details']['entry_method'] : '';

			if ( 'CASH' === $type ) {
				$method = 'cash';
			} elseif ( 'CARD' === $type ) {
				$method = in_array( $entry, array( 'SWIPED', 'EMV', 'CONTACTLESS' ), true ) ? 'card' : 'square'; // Taken at the counter, or online.
			} elseif ( in_array( $type, array( 'WALLET', 'BANK_ACCOUNT', 'BUY_NOW_PAY_LATER' ), true ) ) {
				$method = 'square';
			} else {
				$method = 'other';
			}

			$receipt     = '';
			$receipt_url = '';

			if ( '' !== $payment_id && 'CASH' !== $type ) {
				$payment = WQMS_Square_API::get_payment( $ctx['token'], $payment_id );

				if ( ! is_wp_error( $payment ) && ! empty( $payment['payment'] ) ) {
					$receipt     = isset( $payment['payment']['receipt_number'] ) ? (string) $payment['payment']['receipt_number'] : '';
					$receipt_url = isset( $payment['payment']['receipt_url'] ) ? (string) $payment['payment']['receipt_url'] : '';
				}
			}

			$rows[] = array(
				'minor'       => $minor,
				'method'      => $method,
				'id'          => $payment_id,
				'receipt'     => $receipt,
				'receipt_url' => $receipt_url,
			);
		}

		$sum = 0;

		foreach ( $rows as $row ) {
			$sum += $row['minor'];
		}

		if ( ! $rows || abs( $sum - $diff ) > 5 ) {
			// Square's payments do not add up to what the invoice says: say it as one payment, without a made-up id.
			return array(
				array(
					'minor'       => (int) $diff,
					'method'      => 'other',
					'id'          => '',
					'receipt'     => '',
					'receipt_url' => '',
				),
			);
		}

		return $rows;
	}

	/* ---------------------------------------------------------------------
	 * Where the customer pays the balance, and what staff may do
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the balance is waiting on a live Square invoice. While it is, it is paid there (never on the website's own
	 * pay page and never recorded by hand), so Square's invoice and the website cannot end up disagreeing.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function awaiting_invoice_payment( WC_Order $order ) {
		return self::has_invoice( $order )
			&& 'pending' !== $order->get_status()
			&& in_array( self::status( $order ), self::LIVE, true )
			&& '' !== self::payment_page( $order )
			&& WQMS_Catering_Payment::remaining( $order ) > 0;
	}

	/**
	 * The invoice's own payment page, when it is one Square really hosts.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function payment_page( WC_Order $order ) {
		$url  = (string) $order->get_meta( self::META_URL, true );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

		if ( '' === $host || 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) ) {
			return '';
		}

		foreach ( (array) apply_filters( 'wqms_invoice_allowed_hosts', array( 'squareup.com', 'squareupsandbox.com', 'square.link' ) ) as $allowed ) {
			$allowed = strtolower( ltrim( (string) $allowed, '.' ) );

			if ( '' !== $allowed && ( $host === $allowed || '.' . $allowed === substr( $host, -strlen( $allowed ) - 1 ) ) ) {
				return $url;
			}
		}

		return '';
	}

	/**
	 * The signature that makes a "pay the balance" link the customer's alone.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	private static function sign( WC_Order $order ) {
		return hash_hmac( 'sha256', $order->get_id() . '|' . $order->get_order_key() . '|invoice-balance', wp_salt( 'auth' ) );
	}

	/**
	 * The link behind every "pay the remaining balance" button, for an order that gets (or has) a Square invoice.
	 *
	 * The customer's emails go out before the invoice exists, so the link is one that decides when it is clicked: to the
	 * invoice's payment page once there is one, otherwise to the website's own pay page. '' when this order does not use it.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function balance_url( WC_Order $order ) {
		if ( ! self::is_enabled() || ! WQMS_Catering::is_catering_order( $order ) || ! in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED ), true ) || WQMS_Catering_Payment::remaining( $order ) <= 0 ) {
			return '';
		}

		if ( ! self::has_invoice( $order ) && ! self::store_enabled( (string) $order->get_meta( '_wqms_store_id', true ) ) ) {
			return '';
		}

		return add_query_arg(
			array(
				self::ARG => $order->get_id(),
				'sig'     => self::sign( $order ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Where a balance link leads right now.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function balance_destination( WC_Order $order ) {
		if ( self::awaiting_invoice_payment( $order ) ) {
			return self::payment_page( $order );
		}

		return WQMS_Catering_Payment::amount_due( $order ) > 0 ? $order->get_checkout_payment_url() : $order->get_checkout_order_received_url();
	}

	/**
	 * Follow a balance link, and send the website's old pay-page links for an invoiced balance to the invoice.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		if ( ! self::is_enabled() ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Signed link, checked below.
		if ( isset( $_GET[ self::ARG ] ) ) {
			$order = wc_get_order( absint( $_GET[ self::ARG ] ) );
			$sig   = isset( $_GET['sig'] ) && is_scalar( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['sig'] ) ) : '';

			if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || '' === $sig || ! hash_equals( self::sign( $order ), $sig ) ) {
				return;
			}

			nocache_headers();
			wp_redirect( self::balance_destination( $order ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The invoice page is on Square's own host (payment_page()).
			exit;
		}

		// The website's pay page for a balance that is waiting on an invoice: nothing can be paid there.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			global $wp;

			$order = wc_get_order( absint( $wp->query_vars['order-pay'] ?? 0 ) );
			$key   = isset( $_GET['key'] ) && is_scalar( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';

			if ( $order instanceof WC_Order && WQMS_Catering::is_catering_order( $order ) && '' !== $key && hash_equals( (string) $order->get_order_key(), $key ) && self::awaiting_invoice_payment( $order ) ) {
				nocache_headers();
				wp_redirect( self::payment_page( $order ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- See above.
				exit;
			}
		}
		// phpcs:enable
	}

	/* ---------------------------------------------------------------------
	 * Safety net
	 * ------------------------------------------------------------------ */

	/**
	 * A fifteen-minute schedule.
	 *
	 * @param array $schedules Schedules.
	 * @return array
	 */
	public static function add_cron_schedule( $schedules ) {
		if ( ! isset( $schedules['wqms_fifteen_minutes'] ) ) {
			$schedules['wqms_fifteen_minutes'] = array(
				'interval' => 15 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every fifteen minutes', 'woocommerce-square-multi-store' ),
			);
		}

		return $schedules;
	}

	/**
	 * Run the safety-net check only while catering invoices are on.
	 *
	 * @return void
	 */
	public static function schedule_poll() {
		$next = wp_next_scheduled( self::HOOK_POLL );

		if ( self::is_enabled() && ! $next ) {
			wp_schedule_event( time() + 300, 'wqms_fifteen_minutes', self::HOOK_POLL );
		} elseif ( ! self::is_enabled() && $next ) {
			wp_clear_scheduled_hook( self::HOOK_POLL );
		}
	}

	/**
	 * Ask Square about invoices still waiting to be paid, in case a notice never arrived. The newest 50 only.
	 *
	 * @return int How many were queued.
	 */
	public static function poll() {
		if ( ! self::is_enabled() ) {
			return 0;
		}

		$ids = wc_get_orders(
			array(
				'limit'      => 50,
				'status'     => array( 'pending', 'on-hold', 'processing', WQMS_Order_Status::PREPARED, 'completed' ),
				'orderby'    => 'date',
				'order'      => 'DESC',
				'return'     => 'ids',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::META_STATUS,
						'value'   => self::LIVE,
						'compare' => 'IN',
					),
				),
			)
		);

		foreach ( $ids as $id ) {
			WQMS_Order_Sync::enqueue( self::HOOK_SYNC, array( (int) $id, 1 ) );
		}

		return count( $ids );
	}

	/**
	 * Order action: read the invoice from Square now.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function handle_sync_action( $order ) {
		if ( $order instanceof WC_Order && current_user_can( 'manage_woocommerce' ) && self::is_enabled() ) {
			self::queue_sync( $order );
		}
	}

	/* ---------------------------------------------------------------------
	 * When the order changes: cancel, or replace the invoice
	 * ------------------------------------------------------------------ */

	/**
	 * An order's status changed: cancel its invoice when the order is cancelled, and replace it when a cancelled order
	 * comes back.
	 *
	 * @param int           $order_id Order id.
	 * @param string        $from     Old status.
	 * @param string        $to       New status.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_status_changed( $order_id, $from, $to, $order = null ) {
		try {
			if ( ! self::is_enabled() ) {
				return;
			}

			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order || ! self::has_invoice( $order ) || ! WQMS_Catering::is_catering_order( $order ) ) {
				return;
			}

			$status = self::status( $order );

			if ( in_array( $to, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
				if ( 'CANCELED' !== $status && 'PAID' !== $status ) {
					WQMS_Order_Sync::enqueue( self::HOOK_CANCEL, array( (int) $order->get_id(), 1 ) );
				}

				return;
			}

			// A cancelled order that is back on: its invoice was cancelled with it, so it needs a new one.
			if ( 'cancelled' === $from && in_array( $to, array( 'processing', WQMS_Order_Status::PREPARED, 'on-hold' ), true ) && 'CANCELED' === $status && WQMS_Catering_Payment::remaining( $order ) > 0 ) {
				WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( (int) $order->get_id(), 1, 0 ) );
			}
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Handling the status change of order %d for its Square invoice hit an unexpected error: %s', (int) $order_id, $e->getMessage() ), 'error' );
		}
	}

	/**
	 * An order was saved: when its balance no longer matches an unpaid invoice, queue a re-issue (or a cancel, if
	 * nothing is owed any more). Light on purpose: it runs on every save; the job looks again before doing anything.
	 *
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_order_saved( $order_id, $order = null ) {
		try {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order || ! self::has_invoice( $order ) || ! in_array( self::status( $order ), array( 'DRAFT', 'UNPAID' ), true ) || ! self::is_enabled() ) {
				return;
			}

			if ( ! in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED, 'on-hold' ), true ) ) {
				return;
			}

			if ( self::balance_changed( $order ) ) {
				if ( WQMS_Catering_Payment::remaining( $order ) > 0 ) {
					WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( (int) $order->get_id(), 1, 0 ) );
				} else {
					WQMS_Order_Sync::enqueue( self::HOOK_CANCEL, array( (int) $order->get_id(), 1 ) ); // Nothing is owed now: the invoice is not needed.
				}
			}
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Checking order %d against its Square invoice hit an unexpected error: %s', (int) $order_id, $e->getMessage() ), 'error' );
		}
	}

	/**
	 * Whether what the order still owes differs from what its invoice asks for (by more than rounding).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function balance_changed( WC_Order $order ) {
		$owed    = WQMS::to_minor_units( WQMS_Catering_Payment::remaining( $order ), strtoupper( $order->get_currency() ) );
		$invoice = (int) $order->get_meta( self::META_AMOUNT, true );

		return abs( $owed - $invoice ) > self::CHANGE_TOLERANCE;
	}

	/**
	 * Make Square stop asking for an invoice: delete it while it is a draft, cancel it once it is live (Square then also
	 * cancels the invoice's order, which is checked and finished here if it did not).
	 *
	 * @param array $ctx    Store context.
	 * @param array $retire invoice_id, order_id (Square's) and number.
	 * @return array|WP_Error The invoice as Square last showed it; WP_Error 'wqms_invoice_paid' when it has a payment.
	 */
	private static function retire_in_square( array $ctx, array $retire ) {
		$invoice = array();
		$id      = (string) ( $retire['invoice_id'] ?? '' );

		if ( '' !== $id ) {
			$got = WQMS_Square_API::get_invoice( $ctx['token'], $id );

			if ( is_wp_error( $got ) ) {
				$data = $got->get_error_data();

				if ( ! ( is_array( $data ) && isset( $data['status'] ) && 404 === (int) $data['status'] ) ) {
					return $got; // Not "it is gone": Square could not be asked.
				}
			} elseif ( ! empty( $got['invoice'] ) ) {
				$invoice = $got['invoice'];
				$status  = (string) ( $invoice['status'] ?? '' );

				if ( self::completed_minor( $invoice ) > 0 || in_array( $status, array( 'PAID', 'PARTIALLY_PAID', 'PAYMENT_PENDING', 'REFUNDED', 'PARTIALLY_REFUNDED' ), true ) ) {
					return new WP_Error( 'wqms_invoice_paid', 'The invoice has a payment on it.', array( 'status' => 0, 'invoice' => $invoice ) );
				}

				$version = (int) ( $invoice['version'] ?? 0 );

				if ( 'DRAFT' === $status ) {
					$done = WQMS_Square_API::delete_invoice( $ctx['token'], $id, $version );
				} elseif ( 'CANCELED' !== $status ) {
					$done = WQMS_Square_API::cancel_invoice( $ctx['token'], $id, array( 'version' => $version ) );
				} else {
					$done              = array();
					$invoice['_already'] = true; // Square had cancelled it already: nothing was done here.
				}

				if ( is_wp_error( $done ) ) {
					return $done;
				}

				if ( ! empty( $done['invoice'] ) ) {
					$invoice = $done['invoice'];
				} elseif ( 'CANCELED' !== $status ) {
					$invoice['status'] = 'DRAFT' === $status ? 'DELETED' : 'CANCELED';
				}
			}
		}

		// Square cancels the order with the invoice; if it is still open (a deleted draft leaves it so), cancel it too.
		$square_id = (string) ( $retire['order_id'] ?? '' );

		if ( '' !== $square_id ) {
			$fetched = WQMS_Square_API::get_order( $ctx['token'], $square_id );

			if ( ! is_wp_error( $fetched ) && ! empty( $fetched['order'] ) && 'OPEN' === ( $fetched['order']['state'] ?? '' ) ) {
				WQMS_Order_Sync::cancel_square_order( $ctx, $square_id, (int) ( $fetched['order']['version'] ?? 0 ) );
			}
		}

		return $invoice;
	}

	/**
	 * Job: the order is cancelled (or owes nothing now), so its invoice is cancelled in Square. Never throws.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	public static function run_cancel( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! WQMS_Order_Sync::lock( 'invoicecancel_' . $order_id ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_CANCEL, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_cancel( $order_id, $attempt );
		} catch ( Throwable $e ) {
			WQMS_Order_Sync::trace( $order_id, 'error', 'invoice_cancel_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}

		WQMS_Order_Sync::unlock( 'invoicecancel_' . $order_id );
	}

	/**
	 * Cancel the invoice.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_cancel( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! self::has_invoice( $order ) || in_array( self::status( $order ), array( 'CANCELED', 'DELETED' ), true ) ) {
			return;
		}

		$ctx = WQMS_Order_Sync::get_context( $order );

		if ( is_wp_error( $ctx ) ) {
			self::fail_lifecycle( $order, $attempt, $ctx, self::HOOK_CANCEL, array( $order_id, $attempt + 1 ), __( 'cancel the invoice', 'woocommerce-square-multi-store' ) );

			return;
		}

		$result = self::retire_in_square(
			$ctx,
			array(
				'invoice_id' => (string) $order->get_meta( self::META_ID, true ),
				'order_id'   => self::invoice_order_id( $order ),
			)
		);

		if ( is_wp_error( $result ) && 'wqms_invoice_paid' === $result->get_error_code() ) {
			$data = $result->get_error_data();
			self::apply( $order, $ctx, is_array( $data ) && ! empty( $data['invoice'] ) ? $data['invoice'] : array() );
			$order->add_order_note( __( 'The Square invoice already has a payment on it, so it was not cancelled. If this order is cancelled, refund that payment in Square.', 'woocommerce-square-multi-store' ) );

			return;
		}

		if ( is_wp_error( $result ) ) {
			self::fail_lifecycle( $order, $attempt, $result, self::HOOK_CANCEL, array( $order_id, $attempt + 1 ), __( 'cancel the invoice', 'woocommerce-square-multi-store' ) );

			return;
		}

		$order->update_meta_data( self::META_STATUS, ! empty( $result['status'] ) && 'DELETED' === $result['status'] ? 'DELETED' : 'CANCELED' );
		$order->save_meta_data();

		if ( ! empty( $result['_already'] ) ) {
			return; // It was cancelled in Square (that is why the order is cancelled): nothing more to say.
		}

		$order->add_order_note(
			sprintf(
				/* translators: %s: invoice number. */
				__( 'Square invoice %s was cancelled in Square, because the order was cancelled or owes nothing now.', 'woocommerce-square-multi-store' ),
				(string) $order->get_meta( self::META_NUMBER, true )
			)
		);
		WQMS_Order_Sync::track( sprintf( 'Square invoice %s cancelled for order %d.', (string) $order->get_meta( self::META_NUMBER, true ), $order->get_id() ), 'info', 'invoice_cancelled', WQMS_Sync_Log::OUT, (string) $order->get_meta( self::META_ID, true ) );
	}

	/**
	 * Job: replace the invoice. The old one is cancelled in Square, a fresh Square order is made from the order as it is
	 * now, and the usual invoice job makes the new invoice. Never throws.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @param int $manual   1 when a person asked for it (then every reason is said on the order).
	 * @return void
	 */
	public static function run_reissue( $order_id, $attempt = 1, $manual = 0 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! WQMS_Order_Sync::lock( 'invoicereissue_' . $order_id ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( $order_id, $attempt, (int) $manual ), 30 );

			return;
		}

		try {
			self::do_reissue( $order_id, $attempt, (int) $manual );
		} catch ( Throwable $e ) {
			WQMS_Order_Sync::trace( $order_id, 'error', 'invoice_reissue_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}

		WQMS_Order_Sync::unlock( 'invoicereissue_' . $order_id );
	}

	/**
	 * Replace the invoice.
	 *
	 * The order lets go of its old Square order BEFORE that one is cancelled. From then on Square's word about the old
	 * order (it is cancelled) matches no website order, so the website order is never cancelled by our own change. What
	 * still has to be cancelled in Square is written on the order first, so a failure part way is picked up again.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 * @param int $manual   Whether a person asked for it.
	 * @return void
	 */
	private static function do_reissue( $order_id, $attempt, $manual ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$retire = $order->get_meta( self::META_RETIRE, true );
		$retire = is_array( $retire ) ? $retire : array();

		if ( ! $retire ) {
			if ( ! self::has_invoice( $order ) ) {
				if ( $manual ) {
					self::maybe_queue( $order_id );
				}

				return;
			}

			$status = self::status( $order );

			if ( ! $manual && 'CANCELED' !== $status && ! self::balance_changed( $order ) ) {
				return; // Changed back since it was queued: nothing to do.
			}

			if ( (int) $order->get_meta( WQMS_Order_Sync::META_GENERATION, true ) >= self::MAX_REISSUES ) {
				self::note_once( $order, __( 'The Square invoice has already been replaced several times, so it is not replaced again automatically. Check the order and use "Re-issue Square invoice" if it is still needed.', 'woocommerce-square-multi-store' ) );

				return;
			}

			if ( WQMS_Catering_Payment::remaining( $order ) <= 0 ) {
				if ( $manual ) {
					$order->add_order_note( __( 'The Square invoice was not replaced: nothing is owed on this order.', 'woocommerce-square-multi-store' ) );
				}

				return;
			}

			$ctx = WQMS_Order_Sync::get_context( $order );

			if ( is_wp_error( $ctx ) ) {
				self::fail_lifecycle( $order, $attempt, $ctx, self::HOOK_REISSUE, array( $order_id, $attempt + 1, $manual ), __( 'replace the invoice', 'woocommerce-square-multi-store' ) );

				return;
			}

			$got = WQMS_Square_API::get_invoice( $ctx['token'], (string) $order->get_meta( self::META_ID, true ) );

			if ( is_wp_error( $got ) ) {
				$data = $got->get_error_data();

				if ( ! ( is_array( $data ) && isset( $data['status'] ) && 404 === (int) $data['status'] ) ) {
					self::fail_lifecycle( $order, $attempt, $got, self::HOOK_REISSUE, array( $order_id, $attempt + 1, $manual ), __( 'read the invoice', 'woocommerce-square-multi-store' ) );

					return;
				}
			} elseif ( ! empty( $got['invoice'] ) ) {
				$invoice = $got['invoice'];

				if ( self::completed_minor( $invoice ) > 0 || in_array( (string) ( $invoice['status'] ?? '' ), array( 'PAID', 'PARTIALLY_PAID', 'PAYMENT_PENDING', 'REFUNDED', 'PARTIALLY_REFUNDED' ), true ) ) {
					self::apply( $order, $ctx, $invoice ); // Bring the payment in; it cannot be replaced.
					self::note_once( $order, __( 'The order changed, but its Square invoice already has a payment on it, so it cannot be replaced. Adjust it in Square.', 'woocommerce-square-multi-store' ) );

					return;
				}
			}

			$retire = array(
				'invoice_id' => (string) $order->get_meta( self::META_ID, true ),
				'order_id'   => self::invoice_order_id( $order ),
				'number'     => (string) $order->get_meta( self::META_NUMBER, true ),
				'split'      => '' !== (string) $order->get_meta( self::META_BALANCE_ORDER, true ),
			);

			$history   = $order->get_meta( self::META_HISTORY, true );
			$history   = is_array( $history ) ? $history : array();
			$history[] = $retire + array( 'time' => time() );

			$order->update_meta_data( self::META_HISTORY, $history );
			$order->update_meta_data( self::META_RETIRE, $retire );

			foreach ( array( self::META_ID, self::META_NUMBER, self::META_VERSION, self::META_STATUS, self::META_URL, self::META_AMOUNT, self::META_ERROR, self::META_RECORDED ) as $key ) {
				$order->delete_meta_data( $key );
			}

			if ( ! empty( $retire['split'] ) ) {
				// The invoice's own order is replaced; the pickup ticket (paid, with the store) is left alone.
				$order->delete_meta_data( self::META_BALANCE_ORDER );
				$order->update_meta_data( WQMS_Order_Sync::META_GENERATION, (int) $order->get_meta( WQMS_Order_Sync::META_GENERATION, true ) + 1 );
				$order->save_meta_data();
			} else {
				WQMS_Order_Sync::replace_square_order( $order ); // Lets go of the old Square order and saves.
			}

			$order->add_order_note(
				sprintf(
					/* translators: %s: old invoice number. */
					__( 'The order changed, so Square invoice %s is being replaced with a new one.', 'woocommerce-square-multi-store' ),
					$retire['number']
				)
			);
		}

		// Cancel what the old invoice was in Square (this step is repeated until it works).
		$ctx = WQMS_Order_Sync::get_context( $order );

		if ( is_wp_error( $ctx ) ) {
			self::fail_lifecycle( $order, $attempt, $ctx, self::HOOK_REISSUE, array( $order_id, $attempt + 1, $manual ), __( 'cancel the old invoice', 'woocommerce-square-multi-store' ) );

			return;
		}

		$result = self::retire_in_square( $ctx, $retire );

		if ( is_wp_error( $result ) && 'wqms_invoice_paid' !== $result->get_error_code() ) {
			$kind = WQMS_Order_Sync::classify( $result );

			if ( 'retry' === $kind && $attempt <= count( WQMS_Order_Sync::RETRY_DELAYS ) ) {
				WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( $order_id, $attempt + 1, $manual ), WQMS_Order_Sync::RETRY_DELAYS[ $attempt - 1 ] );

				return;
			}

			$order->add_order_note(
				sprintf(
					/* translators: 1: old invoice number, 2: reason. */
					__( 'The old Square invoice %1$s could not be cancelled (%2$s). Cancel it in Square yourself; the new invoice is being made anyway.', 'woocommerce-square-multi-store' ),
					(string) ( $retire['number'] ?? '' ),
					WQMS_Order_Sync::describe( $result )
				)
			);
		} elseif ( is_wp_error( $result ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: old invoice number. */
					__( 'The old Square invoice %s turned out to have a payment on it, so it was left alone. Check it in Square.', 'woocommerce-square-multi-store' ),
					(string) ( $retire['number'] ?? '' )
				)
			);
		}

		$order->delete_meta_data( self::META_RETIRE );
		$order->save_meta_data();

		// The ordinary job takes over: a fresh invoice (and, for an order with no separate balance order, a fresh Square order).
		if ( ! empty( $retire['split'] ) ) {
			self::maybe_queue( $order_id );
		} else {
			WQMS_Order_Sync::queue_push( $order_id );
		}
	}

	/**
	 * A failed step of cancelling or replacing: retry what waiting can fix, otherwise say so on the order.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $attempt Attempt that failed.
	 * @param WP_Error $error   Error.
	 * @param string   $hook    Job to run again.
	 * @param array    $args    Its arguments.
	 * @param string   $what    What was being done.
	 * @return void
	 */
	private static function fail_lifecycle( WC_Order $order, $attempt, $error, $hook, array $args, $what ) {
		$kind    = WQMS_Order_Sync::classify( $error );
		$message = WQMS_Order_Sync::describe( $error );

		WQMS_Order_Sync::trace( $order, 'error', 'invoice_lifecycle_error', sprintf( 'Could not %s, attempt %d, decision=%s. %s', $what, $attempt, $kind, WQMS_Order_Sync::describe_for_log( $error ) ), true );

		if ( 'retry' === $kind && $attempt <= count( WQMS_Order_Sync::RETRY_DELAYS ) ) {
			WQMS_Order_Sync::enqueue( $hook, $args, WQMS_Order_Sync::RETRY_DELAYS[ $attempt - 1 ] );

			return;
		}

		self::note_once(
			$order,
			sprintf(
				/* translators: 1: what was being done, 2: reason. */
				__( 'Could not %1$s in Square: %2$s. Use "Re-issue Square invoice" or "Refresh Square invoice" in the order actions to try again.', 'woocommerce-square-multi-store' ),
				$what,
				$message
			)
		);
	}

	/**
	 * Add an order note unless the same one was the last thing said about the invoice.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $message Note.
	 * @return void
	 */
	private static function note_once( WC_Order $order, $message ) {
		if ( $message === (string) $order->get_meta( '_wqms_sq_invoice_last_note', true ) ) {
			return;
		}

		$order->update_meta_data( '_wqms_sq_invoice_last_note', $message );
		$order->save_meta_data();
		$order->add_order_note( $message );
	}

	/**
	 * Order action: replace the invoice now.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function handle_reissue_action( $order ) {
		if ( $order instanceof WC_Order && current_user_can( 'manage_woocommerce' ) && self::is_enabled() ) {
			$order->delete_meta_data( '_wqms_sq_invoice_last_note' );
			$order->save_meta_data();
			WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( (int) $order->get_id(), 1, 1 ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Failures
	 * ------------------------------------------------------------------ */

	/**
	 * A problem that waiting will not fix: say so on the order and stop.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $message What is wrong and what to do.
	 * @return void
	 */
	private static function stop( WC_Order $order, $message ) {
		self::record_failure( $order, 'blocked', $message, 'invoice' );
	}

	/**
	 * Record a failed step and either schedule another attempt or stop.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $attempt Attempt that just failed.
	 * @param WP_Error $error   Error.
	 * @param string   $what    What was being done.
	 * @return void
	 */
	private static function fail( WC_Order $order, $attempt, $error, $what ) {
		$kind    = WQMS_Order_Sync::classify( $error );
		$message = WQMS_Order_Sync::describe( $error );

		WQMS_Order_Sync::trace( $order, 'error', 'invoice_error_detail', sprintf( 'Invoice step "%s" attempt %d failed, decision=%s. %s', $what, $attempt, $kind, WQMS_Order_Sync::describe_for_log( $error ) ), true );

		if ( 'retry' === $kind && $attempt <= count( WQMS_Order_Sync::RETRY_DELAYS ) ) {
			$delay = WQMS_Order_Sync::RETRY_DELAYS[ $attempt - 1 ];
			WQMS_Order_Sync::enqueue( self::HOOK_CREATE, array( $order->get_id(), $attempt + 1 ), $delay );
			WQMS_Order_Sync::track( sprintf( 'Square invoice (%s) for order %d failed on attempt %d; retrying in %ds: %s', $what, $order->get_id(), $attempt, $delay, $message ), 'warning', 'invoice_retry', WQMS_Sync_Log::OUT );

			return;
		}

		self::record_failure( $order, $kind, $message, $what );
	}

	/**
	 * Keep the reason on the order, add one note (not one per repeat), and log it.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $kind    blocked | fail | retry.
	 * @param string   $message Reason.
	 * @param string   $what    What was being done.
	 * @return void
	 */
	private static function record_failure( WC_Order $order, $kind, $message, $what ) {
		$repeat = $message === (string) $order->get_meta( self::META_ERROR, true );

		$order->update_meta_data( self::META_ERROR, $message );
		$order->save_meta_data();

		if ( ! $repeat ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: what was being done, 2: reason. */
					__( 'The Square invoice could not be made (%1$s): %2$s. The order itself is not affected. Use "Create Square invoice" in the order actions to try again.', 'woocommerce-square-multi-store' ),
					$what,
					$message
				)
			);
		}

		WQMS_Order_Sync::track( sprintf( 'Square invoice (%s) for order %d stopped (%s): %s', $what, $order->get_id(), $kind, $message ), 'error', 'invoice_failed', WQMS_Sync_Log::OUT );
	}

	/* ---------------------------------------------------------------------
	 * On the order screen
	 * ------------------------------------------------------------------ */

	/**
	 * Add "Create Square invoice" to a catering order's action list.
	 *
	 * @param array $actions Order actions.
	 * @return array
	 */
	public static function add_order_action( $actions ) {
		global $theorder;

		if ( self::is_enabled() && current_user_can( 'manage_woocommerce' ) && $theorder instanceof WC_Order && WQMS_Catering::is_catering_order( $theorder ) ) {
			$actions[ self::ORDER_ACTION ] = __( 'Create Square invoice', 'woocommerce-square-multi-store' );

			if ( self::has_invoice( $theorder ) ) {
				$actions[ self::ORDER_ACTION_SYNC ]    = __( 'Refresh Square invoice', 'woocommerce-square-multi-store' );
				$actions[ self::ORDER_ACTION_REISSUE ] = __( 'Re-issue Square invoice', 'woocommerce-square-multi-store' );
			}
		}

		return $actions;
	}

	/**
	 * Run the action: queue the invoice job, or say why the order gets none.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function handle_order_action( $order ) {
		if ( ! $order instanceof WC_Order || ! current_user_can( 'manage_woocommerce' ) || ! self::is_enabled() ) {
			return;
		}

		$order->delete_meta_data( self::META_ERROR );
		$order->save_meta_data();

		// An order whose invoice was cancelled gets a new one the same way as a changed order does.
		if ( self::has_invoice( $order ) && in_array( self::status( $order ), array( 'CANCELED', 'DELETED' ), true ) ) {
			WQMS_Order_Sync::enqueue( self::HOOK_REISSUE, array( (int) $order->get_id(), 1, 1 ) );

			return;
		}

		if ( ! self::maybe_queue( $order->get_id() ) ) {
			$order->add_order_note( sprintf( /* translators: %s: reason. */ __( 'No Square invoice was made: %s', 'woocommerce-square-multi-store' ), self::describe_skip( self::skip_reason( $order ) ) ) );
		}
	}

	/**
	 * The invoice rows of the Square Integration card on the order screen.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function render_card_rows( $order ) {
		if ( ! $order instanceof WC_Order || ! self::is_enabled() || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$status = self::status( $order );
		$number = (string) $order->get_meta( self::META_NUMBER, true );
		$url    = (string) $order->get_meta( self::META_URL, true );
		$error  = (string) $order->get_meta( self::META_ERROR, true );
		?>
		<div>
			<dt><?php esc_html_e( 'Square invoice:', 'woocommerce-square-multi-store' ); ?></dt>
			<dd>
				<?php if ( self::has_invoice( $order ) ) : ?>
					<strong><?php echo esc_html( $number ); ?></strong> &mdash; <?php echo esc_html( self::status_label( $status ) ); ?>
					<?php if ( '' !== $url ) : ?>
						<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Payment page', 'woocommerce-square-multi-store' ); ?></a>
					<?php endif; ?>
				<?php elseif ( '' !== $error ) : ?>
					<strong><?php esc_html_e( 'Failed', 'woocommerce-square-multi-store' ); ?></strong>
					<span class="wqms-cs-hint">&mdash; <?php echo esc_html( mb_substr( $error, 0, 200 ) ); ?></span>
				<?php else : ?>
					<?php $reason = self::skip_reason( $order ); ?>
					<?php echo '' === $reason ? esc_html__( 'Waiting to be made', 'woocommerce-square-multi-store' ) : esc_html( self::describe_skip( $reason ) ); ?>
				<?php endif; ?>
			</dd>
		</div>
		<?php
	}
}
