<?php
/**
 * Two-way order sync between WooCommerce and the Square Orders API.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends a paid pickup order to the store's own Square location, and brings the
 * fulfilment status and preparing time staff set in Square back to the website.
 *
 * This is purely additive. Nothing here runs inside `process_payment()`, the
 * refund path or the existing webhook branches: a paid order is queued after
 * `woocommerce_payment_complete`, and every Square call happens in a background
 * job wrapped so that a failure can only ever become a log line, an order note
 * and a retry. It is off until the administrator switches it on.
 *
 * Square's order is created *after* the payment, so it is a separate, unlinked
 * ticket (it reads Open rather than Paid in Square, while the payment itself
 * shows Completed under Transactions). Every synced ticket says so in its name
 * and pickup note so nobody charges it again at the till.
 *
 * Refunds and cancellations are never sent to Square. A cancellation made in
 * Square is mirrored here as a status and a note, and is undone here if Square
 * reactivates the order; the payment itself is never touched.
 */
class WQMS_Order_Sync {

	/** Settings key (in the gateway's settings). */
	const SETTING = 'order_sync';

	/** Order meta. */
	const META_ORDER_ID    = '_wqms_square_order_id';
	const META_VERSION     = '_wqms_square_order_version';
	const META_FULFILLMENT = '_wqms_square_fulfillment_uid';
	const META_STATE       = '_wqms_square_fulfillment_state';
	const META_SYNC_STATE  = '_wqms_sync_state';
	const META_SYNC_ERROR  = '_wqms_sync_error';
	const META_ORDER_TYPE  = '_wqms_order_type';
	const META_CANCELLED   = '_wqms_cancelled_by_square';
	const META_PRE_CANCEL  = '_wqms_pre_cancel_status';

	/** How many Square orders this order has already replaced (a re-issued catering invoice needs a fresh Square order). */
	const META_GENERATION  = '_wqms_square_generation';

	/** Settings key: create the Square order before the payment and link them. */
	const SETTING_LINK = 'order_sync_link';

	/** Settings key: make a Square receipt order for each online catering payment. */

	/** Settings key: also ask Square for changes on a timer, for sites webhooks cannot reach. */
	const SETTING_POLL = 'order_sync_poll';

	/** Seconds between checks, and the most orders looked at in one check. */
	const POLL_INTERVAL = 120;
	const POLL_BATCH    = 25;

	/** Orders older than this many days are no longer checked. */
	const POLL_DAYS = 3;

	/** Order meta recording how the Square order relates to the payment. */
	const META_LINK_STATE   = '_wqms_square_link_state';
	const META_LINK_ATTEMPT = '_wqms_square_link_attempt';

	/** Seconds a call may take while a buyer is waiting at checkout. */
	const CHECKOUT_TIMEOUT = 8;

	/** How long a linked order may sit unpaid before it is cancelled in Square. */
	const RECONCILE_DELAY = 900;

	/** Name shown as the order's Source in the Square Dashboard. */
	const SOURCE_NAME = 'Website';

	/** Background jobs (Action Scheduler group `wqms`). */
	const HOOK_RECONCILE = 'wqms_sync_reconcile_link';
	const HOOK_PUSH   = 'wqms_sync_push_order';
	const HOOK_CATERING = 'wqms_sync_catering_update';
	const HOOK_PULL   = 'wqms_sync_pull_order';
	const HOOK_STATUS = 'wqms_sync_push_status';
	const HOOK_POLL   = 'wqms_sync_poll_open';
	const HOOK_PAYORDER = 'wqms_sync_complete_payment_order';
	const GROUP       = 'wqms';

	/** Seconds to wait before attempt 2, 3, ... A job gives up after the last. */
	const RETRY_DELAYS = array( 60, 300, 900, 3600, 14400 );

	/** Fulfilment states in the order Square moves through them. */
	const STATE_RANK = array(
		'PROPOSED'  => 0,
		'RESERVED'  => 1,
		'PREPARED'  => 2,
		'COMPLETED' => 3,
	);

	/**
	 * True while a change that came from Square is being applied here, so the
	 * outbound hooks and the once-only emails can tell it from a staff change.
	 *
	 * @var bool
	 */
	private static $applying = false;

	/**
	 * Set while an order is sent a second time without its scheduled pickup, after Square refused the schedule.
	 *
	 * @var bool
	 */
	private static $skip_schedule = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'queue_push' ), 30, 1 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'maybe_queue_status_push' ), 20, 4 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'remember_notified' ), 99, 4 );

		add_action( self::HOOK_PUSH, array( __CLASS__, 'run_push' ), 10, 2 );
		add_action( self::HOOK_PULL, array( __CLASS__, 'run_pull' ), 10, 2 );
		add_action( self::HOOK_CATERING, array( __CLASS__, 'run_catering_update' ), 10, 2 );
		add_action( self::HOOK_STATUS, array( __CLASS__, 'run_status_push' ), 10, 2 );
		add_action( self::HOOK_RECONCILE, array( __CLASS__, 'run_reconcile' ), 10, 1 );
		add_action( self::HOOK_POLL, array( __CLASS__, 'run_poll' ) );
		add_action( self::HOOK_PAYORDER, array( __CLASS__, 'run_complete_payment_order' ), 10, 3 );
		add_action( 'init', array( __CLASS__, 'ensure_poll_scheduled' ), 20 );

		// A status that Square drives must not email the customer a second time.
		add_filter( 'woocommerce_email_enabled_customer_prepared_order', array( __CLASS__, 'filter_prepared_email' ), 10, 2 );
		add_filter( 'woocommerce_email_enabled_customer_completed_order', array( __CLASS__, 'filter_completed_email' ), 10, 2 );

		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_order_action' ) );
		add_action( 'woocommerce_order_action_wqms_sync_square', array( __CLASS__, 'handle_order_action' ) );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'render_order_info' ) );
	}

	/* ---------------------------------------------------------------------
	 * Setting
	 * ------------------------------------------------------------------ */

	/**
	 * Whether order sync is switched on.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === WQMS::get_setting( self::SETTING, 'no' );
	}

	/**
	 * The permissions order sync needs that a store's token does not hold.
	 *
	 * @param array $store Store record.
	 * @return string[]|null Missing scope names; null when Square could not be asked.
	 */
	public static function missing_scopes( array $store ) {
		$granted = WQMS_OAuth::get_granted_scopes( $store );

		if ( is_wp_error( $granted ) ) {
			return null;
		}

		$needed = array( 'ORDERS_READ', 'ORDERS_WRITE' );

		if ( WQMS_Square_Customers::is_enabled() ) {
			$needed[] = 'CUSTOMERS_READ';
			$needed[] = 'CUSTOMERS_WRITE';
		}

		return array_values( array_diff( $needed, $granted ) );
	}

	/**
	 * Whether the Square order is created before the payment and linked to it.
	 *
	 * @return bool
	 */
	public static function is_link_enabled() {
		return self::is_enabled() && 'yes' === WQMS::get_setting( self::SETTING_LINK, 'no' );
	}

	/**
	 * Whether each online catering payment gets a Square order of its own, so Square makes it a receipt.
	 *
	 * OFF, and not a setting: a catering order is ONE Square ticket (the full total, open until the store has
	 * handed the order over), and the upfront payment is a standalone Square payment. The receipt-order approach
	 * made a second, already-paid and Completed Square order for the same catering order, which store staff took
	 * for a normal paid order, so it was switched off (8 December 2026). The code stays for later; return true
	 * from the filter to try it (it also needs "Link Square order to payment").
	 *
	 * @return bool
	 */
	public static function catering_receipts_enabled() {
		/**
		 * Filter whether each online catering payment gets its own (paid, Completed) Square receipt order.
		 *
		 * @param bool $enabled Default false.
		 */
		return self::is_link_enabled() && (bool) apply_filters( 'wqms_catering_receipts_enabled', false );
	}

	/**
	 * The setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING_LINK => array(
				'title'       => __( 'Link Square order to payment', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Create the Square order before payment and pay against it', 'woocommerce-square-multi-store' ),
				'description' => __( 'The order then shows in Square as one paid order with the product names, staying open until the pickup is completed, instead of Square making its own unnamed receipt order. If the order cannot be created, or its total does not match the payment exactly, checkout carries on as it does today. Needs Square order sync.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
			self::SETTING_POLL => array(
				'title'       => __( 'Check Square for changes', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Also check Square every couple of minutes for status and preparing-time changes', 'woocommerce-square-multi-store' ),
				'description' => __( 'For sites that Square\'s webhooks cannot reach, such as a local or staging site. Looks only at recent open orders, one request each, and applies nothing it has already applied. Leave off when webhooks are working. Needs Square order sync.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
			self::SETTING => array(
				'title'       => __( 'Square order sync', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Send paid pickup orders to Square and sync their status back', 'woocommerce-square-multi-store' ),
				'description' => __( 'Creates the order in the store\'s own Square location after payment, and applies status and preparing-time changes made in Square. Each connected store must be reconnected once so Square grants the orders permission. Payments, refunds and the existing webhooks are not affected, and refunds are never sent to Square.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Eligibility
	 * ------------------------------------------------------------------ */

	/**
	 * Whether an order is one this sync should send to Square.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private static function is_syncable( $order ) {
		// A catering order is sent to Square whatever it was paid with: it may be paid at the store.
		return $order instanceof WC_Order
			&& ( WQMS::GATEWAY_ID === $order->get_payment_method() || WQMS_Catering::is_catering_order( $order ) )
			&& '' !== (string) $order->get_meta( '_wqms_store_id', true );
	}

	/**
	 * Whether the order already has its Square order.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private static function is_synced( $order ) {
		return $order instanceof WC_Order && '' !== (string) $order->get_meta( self::META_ORDER_ID, true );
	}

	/**
	 * Whether the store is expected to start this order in Square.
	 *
	 * True once the order is in Square, and for a paid pickup order that sync is about to send (it is queued after
	 * payment, so a very new order is not in Square for a moment). An order old enough to have missed the sync, for
	 * example one placed before sync was switched on, is not expected to be started, so it is never held at
	 * "Order received" with nothing that could move it on.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function expects_square_start( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		if ( self::is_synced( $order ) ) {
			return true;
		}

		$created = $order->get_date_created();

		return self::is_enabled()
			&& self::is_syncable( $order )
			&& $created
			&& ( time() - $created->getTimestamp() ) < 2 * HOUR_IN_SECONDS;
	}

	/**
	 * Whether an order is marked as a catering order.
	 *
	 * Nothing sets this yet; it is the hook the catering work will use, so those
	 * orders are labelled in Square from the first day.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_catering( $order ) {
		$is = $order instanceof WC_Order && 'catering' === (string) $order->get_meta( self::META_ORDER_TYPE, true );

		/**
		 * Filter whether an order is a catering order.
		 *
		 * @param bool     $is    Whether it is.
		 * @param WC_Order $order Order.
		 */
		return (bool) apply_filters( 'wqms_square_order_is_catering', $is, $order );
	}

	/* ---------------------------------------------------------------------
	 * Scheduling
	 * ------------------------------------------------------------------ */

	/**
	 * Queue a background job, through Action Scheduler when it is there.
	 *
	 * @param string $hook  Job hook.
	 * @param array  $args  Job arguments.
	 * @param int    $delay Seconds from now; 0 runs it as soon as possible.
	 * @return void
	 */
	public static function enqueue( $hook, array $args, $delay = 0 ) {
		if ( $delay <= 0 && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( $hook, $args, self::GROUP, true );

			return;
		}

		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + max( 1, (int) $delay ), $hook, $args, self::GROUP );

			return;
		}

		wp_schedule_single_event( time() + max( 1, (int) $delay ), $hook, $args );
	}

	/**
	 * Take a short per-order lock, so two jobs cannot work on one order at once.
	 *
	 * @param string $name Lock name.
	 * @return bool False when someone else holds it.
	 */
	public static function lock( $name ) {
		$key = 'wqms_sync_lock_' . md5( $name );

		if ( false !== get_transient( $key ) ) {
			return false;
		}

		set_transient( $key, time(), 120 );

		return true;
	}

	/**
	 * Release a lock taken with lock().
	 *
	 * @param string $name Lock name.
	 * @return void
	 */
	public static function unlock( $name ) {
		delete_transient( 'wqms_sync_lock_' . md5( $name ) );
	}

	/**
	 * Write an event to the file log and to the sync log. Never throws.
	 *
	 * @param string $message   What happened.
	 * @param string $level     info | warning | error.
	 * @param string $event     Short event name.
	 * @param string $direction WQMS_Sync_Log::OUT or ::IN.
	 * @param string $reference A Square ID to show beside the event.
	 * @return void
	 */
	public static function track( $message, $level, $event, $direction = WQMS_Sync_Log::OUT, $reference = '' ) {
		WQMS::log( $message, $level );
		WQMS_Debug_Log::write( $event, strtoupper( $level ) . ' ' . $message . ( '' !== $reference ? ' (square ref ' . $reference . ')' : '' ) );
		WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, $direction, $level, $event, $message, array( 'reference' => $reference ) );
	}

	/**
	 * Log a step of a catering order's journey to Square, in the Logs tab and in the
	 * WooCommerce file log (source `wqms-catering-sync`), so a missing order can be
	 * traced even if the Logs tab is off. Does nothing for a non-catering order unless
	 * $always is set. Never throws.
	 *
	 * @param WC_Order|int $order   Order or its ID.
	 * @param string       $level   info | warning | error.
	 * @param string       $event   Short event name.
	 * @param string       $message What happened.
	 * @param bool         $always  Log even when the order is not a catering order.
	 * @param string       $ref     A Square ID to show beside the event.
	 * @return void
	 */
	public static function trace( $order, $level, $event, $message, $always = false, $ref = '' ) {
		try {
			$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order );

			if ( ! $order instanceof WC_Order || ( ! $always && ! WQMS_Catering::is_catering_order( $order ) ) ) {
				return;
			}

			$store_id = (string) $order->get_meta( '_wqms_store_id', true );
			$message  = sprintf( 'Order %d (store "%s", environment "%s", status "%s"): %s', $order->get_id(), $store_id, WQMS::get_environment(), $order->get_status(), $message );

			WQMS_Debug_Log::write( $event, strtoupper( $level ) . ' ' . $message, $order );

			WQMS_Sync_Log::record(
				WQMS_Sync_Log::TYPE_ORDER,
				WQMS_Sync_Log::OUT,
				$level,
				$event,
				$message,
				array(
					'order_id'  => $order->get_id(),
					'store_id'  => $store_id,
					'reference' => $ref,
				)
			);

			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->log( in_array( $level, array( 'info', 'warning', 'error' ), true ) ? $level : 'info', '[' . $event . '] ' . WQMS_Sync_Log::scrub( $message ), array( 'source' => 'wqms-catering-sync' ) );
			}
		} catch ( Throwable $e ) {
			unset( $e ); // Logging must never get in the way.
		}
	}

	/**
	 * Everything useful about a failed Square call, for the log: error code, HTTP
	 * status and each entry Square returned with the field it complained about.
	 *
	 * @param WP_Error $error Error.
	 * @return string
	 */
	public static function describe_for_log( $error ) {
		$data    = is_wp_error( $error ) ? $error->get_error_data() : array();
		$status  = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;
		$entries = array();

		foreach ( WQMS_Square_API::get_error_entries( $error ) as $entry ) {
			$entries[] = trim(
				( $entry['category'] ?? '' ) . '/' . ( $entry['code'] ?? '' )
				. ( ! empty( $entry['field'] ) ? ' field=' . $entry['field'] : '' )
				. ( ! empty( $entry['detail'] ) ? ' detail=' . $entry['detail'] : '' )
			);
		}

		return sprintf(
			'code=%s http=%s message=%s square_errors=[%s]',
			is_wp_error( $error ) ? $error->get_error_code() : 'n/a',
			$status ? $status : 'n/a',
			is_wp_error( $error ) ? $error->get_error_message() : '',
			implode( ' | ', $entries )
		);
	}

	/**
	 * Decide what to do about a failed Square call.
	 *
	 * @param WP_Error $error Error from the API client.
	 * @return string retry | blocked | fail
	 */
	public static function classify( $error ) {
		$data   = is_wp_error( $error ) ? $error->get_error_data() : array();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;

		// The store's own connection is the problem, not Square: waiting will not fix it.
		if ( in_array( $error->get_error_code(), array( 'wqms_not_connected', 'wqms_no_token' ), true ) ) {
			return 'blocked';
		}

		if ( in_array( $error->get_error_code(), array( 'wqms_refresh_in_progress', 'wqms_refresh_incomplete' ), true ) ) {
			return 'retry';
		}

		foreach ( WQMS_Square_API::get_error_entries( $error ) as $entry ) {
			if ( 'INSUFFICIENT_SCOPES' === $entry['code'] ) {
				return 'blocked';
			}
		}

		if ( WQMS_Square_API::is_authentication_error( $error ) || self::is_merchant_mismatch( $error ) ) {
			return 'blocked';
		}

		if ( in_array( $error->get_error_code(), array( 'wqms_transport_error', 'wqms_malformed_response' ), true ) || $status >= 500 || 429 === $status ) {
			return 'retry';
		}

		return 'fail';
	}

	/**
	 * Whether Square refused because the order belongs to another Square account than the
	 * token in use ("Cannot fetch orders for a different merchant"). Waiting never fixes it:
	 * the store was reconnected to a different Square account, or the order was made with
	 * another account's credentials (for example sandbox vs live).
	 *
	 * @param WP_Error $error Error.
	 * @return bool
	 */
	private static function is_merchant_mismatch( $error ) {
		foreach ( WQMS_Square_API::get_error_entries( $error ) as $entry ) {
			if ( false !== stripos( (string) ( $entry['detail'] ?? '' ), 'different merchant' ) ) {
				return true;
			}
		}

		return is_wp_error( $error ) && false !== stripos( $error->get_error_message(), 'different merchant' );
	}

	/**
	 * A short, safe description of a failed call.
	 *
	 * @param WP_Error $error Error.
	 * @return string
	 */
	public static function describe( $error ) {
		$summary = WQMS_Square_API::summarize_errors( WQMS_Square_API::get_error_entries( $error ) );

		return '' !== $summary ? $summary : (string) $error->get_error_message();
	}

	/**
	 * Record a failure and either schedule another attempt or stop.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $hook    Job hook.
	 * @param int      $attempt Attempt that just failed.
	 * @param WP_Error $error   Error.
	 * @param string   $what    What was being done, for the note.
	 * @return void
	 */
	private static function handle_failure( WC_Order $order, $hook, $attempt, $error, $what ) {
		$kind    = self::classify( $error );
		$message = self::describe( $error );

		// The full picture for support: which step, what we decided, and exactly what Square said.
		self::trace( $order, 'error', 'sync_error_detail', sprintf( 'Step "%s" attempt %d failed, decision=%s. %s', $what, $attempt, $kind, self::describe_for_log( $error ) ), true );

		if ( 'retry' === $kind && $attempt <= count( self::RETRY_DELAYS ) ) {
			$delay = self::RETRY_DELAYS[ $attempt - 1 ];

			$order->update_meta_data( self::META_SYNC_STATE, 'retrying' );
			$order->update_meta_data( self::META_SYNC_ERROR, $message );
			$order->save_meta_data();

			self::enqueue( $hook, array( $order->get_id(), $attempt + 1 ), $delay );
			self::track( sprintf( 'Square order sync (%s) for order %d failed on attempt %d; retrying in %ds: %s', $what, $order->get_id(), $attempt, $delay, $message ), 'warning', 'sync_retry', self::HOOK_PULL === $hook ? WQMS_Sync_Log::IN : WQMS_Sync_Log::OUT );

			return;
		}

		$state = 'blocked' === $kind ? 'blocked' : 'failed';

		// The same failure again (a webhook or a manual refresh hitting an order that already stopped) is
		// not news: no second note, no second email.
		$repeat = $state === (string) $order->get_meta( self::META_SYNC_STATE, true ) && $message === (string) $order->get_meta( self::META_SYNC_ERROR, true );

		$order->update_meta_data( self::META_SYNC_STATE, $state );
		$order->update_meta_data( self::META_SYNC_ERROR, $message );
		$order->save_meta_data();

		if ( $repeat ) {
			return;
		}

		if ( self::is_merchant_mismatch( $error ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: what was being done, 2: Square's error. */
					__( 'Square order sync (%1$s) is blocked: %2$s. This order was created in a different Square account than the one this store is connected to now (for example the store was reconnected to another account, or it was paid in Sandbox and the store is now Live). It cannot be read or updated from here; the order in Square, if any, has to be handled in Square.', 'woocommerce-square-multi-store' ),
					$what,
					$message
				)
			);
		} elseif ( 'blocked' === $kind ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: what was being done, 2: Square's error. */
					__( 'Square order sync (%1$s) is blocked: %2$s. Reconnect this store to Square so it can grant the orders permission, then use "Sync order to Square".', 'woocommerce-square-multi-store' ),
					$what,
					$message
				)
			);
		} else {
			$order->add_order_note(
				sprintf(
					/* translators: 1: what was being done, 2: Square's error. */
					__( 'Square order sync (%1$s) failed and will not be retried automatically: %2$s. Use "Sync order to Square" to try again.', 'woocommerce-square-multi-store' ),
					$what,
					$message
				)
			);
		}

		self::track( sprintf( 'Square order sync (%s) for order %d stopped (%s): %s', $what, $order->get_id(), $state, $message ), 'error', 'sync_failed', self::HOOK_PULL === $hook ? WQMS_Sync_Log::IN : WQMS_Sync_Log::OUT );

		self::notify_admin_of_failure( $order, $what, $state, $message );
	}

	/**
	 * Tell the site admin that an order stopped syncing to Square. Once per problem
	 * (see below); never throws, so a mail problem cannot disturb the sync.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $what    What was being done.
	 * @param string   $state   blocked | failed.
	 * @param string   $message Square's error.
	 * @return void
	 */
	private static function notify_admin_of_failure( $order, $what, $state, $message ) {
		try {
			// One email per problem, not per attempt: never again for the same failure on the same order
			// (until it is fixed), and one a day for the same error on the same store, so a store that
			// is disconnected does not send an email for every one of its orders.
			$fingerprint = md5( $what . '|' . $state . '|' . $message );

			if ( $fingerprint === (string) $order->get_meta( '_wqms_sync_notified', true ) ) {
				return;
			}

			$store_key = 'wqms_sync_mail_' . md5( (string) $order->get_meta( '_wqms_store_id', true ) . '|' . $message );

			if ( false !== get_transient( $store_key ) ) {
				$order->update_meta_data( '_wqms_sync_notified', $fingerprint );
				$order->save_meta_data();

				return;
			}

			set_transient( $store_key, 1, DAY_IN_SECONDS );

			$order->update_meta_data( '_wqms_sync_notified', $fingerprint );
			$order->save_meta_data();

			$to = apply_filters( 'wqms_sync_failure_recipient', get_option( 'admin_email' ), $order );

			if ( ! $to ) {
				return;
			}

			wp_mail(
				$to,
				sprintf(
					/* translators: 1: site name, 2: order number. */
					__( '[%1$s] Square sync problem for order #%2$s', 'woocommerce-square-multi-store' ),
					wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
					$order->get_order_number()
				),
				sprintf(
					/* translators: 1: order number, 2: what was being done, 3: blocked or failed, 4: Square's error, 5: order edit link. */
					__( "Order #%1\$s stopped syncing with Square.\n\nStep: %2\$s\nState: %3\$s\nError: %4\$s\n\nOpen the order and use \"Sync order to Square\" to try again:\n%5\$s", 'woocommerce-square-multi-store' ),
					$order->get_order_number(),
					$what,
					$state,
					$message,
					$order->get_edit_order_url()
				)
			);
		} catch ( \Throwable $e ) {
			WQMS::log( 'The sync failure email could not be sent: ' . $e->getMessage(), 'warning' );
		}
	}

	/* ---------------------------------------------------------------------
	 * WooCommerce -> Square: create the order
	 * ------------------------------------------------------------------ */

	/**
	 * Queue the Square order for a paid order. Never throws.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function queue_push( $order_id ) {
		try {
			if ( ! self::is_enabled() ) {
				self::trace( $order_id, 'warning', 'catering_not_queued', 'Not queued for Square: "Square order sync" is not switched on in the Square settings.' );

				return;
			}

			$order = wc_get_order( $order_id );

			if ( ! self::is_syncable( $order ) ) {
				self::trace( $order, 'warning', 'catering_not_queued', sprintf( 'Not queued for Square: the order is not syncable (payment method "%s", store id "%s" must be set).', $order ? $order->get_payment_method() : 'n/a', $order ? (string) $order->get_meta( '_wqms_store_id', true ) : '' ) );

				return;
			}

			if ( self::is_synced( $order ) ) {
				self::trace( $order, 'info', 'catering_not_queued', 'Not queued for Square: it is already there as Square order ' . (string) $order->get_meta( self::META_ORDER_ID, true ) . '.' );

				return;
			}

			$order->update_meta_data( self::META_SYNC_STATE, 'pending' );
			$order->save_meta_data();

			self::enqueue( self::HOOK_PUSH, array( (int) $order_id, 1 ) );

			self::trace(
				$order,
				'info',
				'push_enqueued',
				sprintf(
					'Square push job enqueued (Action Scheduler available: %s).',
					function_exists( 'as_enqueue_async_action' ) ? 'yes' : 'NO, WP-Cron fallback'
				)
			);
		} catch ( Throwable $e ) {
			self::track( 'Square order sync could not be queued: ' . $e->getMessage(), 'error', 'order_queue_failed', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * Send an order to Square right now, in this request, instead of waiting for a
	 * background job. Used for catering orders when they reach Preparing, so the push
	 * does not depend on Action Scheduler's runner (which only starts from admin
	 * requests, once a minute, and otherwise waits for WP-Cron).
	 *
	 * Safe to call more than once: the per-order lock and the idempotency key mean a
	 * repeat can never make a second Square order. A failure that can be retried is
	 * scheduled for retry by handle_failure(). If nothing handled the attempt (an
	 * unexpected error, or another push holding the lock), the ordinary background
	 * job is queued as a fallback. Never throws.
	 *
	 * @param int $order_id Order ID.
	 * @return bool Whether the order is now in Square.
	 */
	public static function push_now( $order_id ) {
		$order_id = (int) $order_id;

		try {
			if ( ! self::is_enabled() ) {
				self::trace( $order_id, 'warning', 'catering_not_queued', 'Not sent to Square: "Square order sync" is not switched on in the Square settings.' );

				return false;
			}

			$order = wc_get_order( $order_id );

			if ( ! self::is_syncable( $order ) ) {
				self::trace( $order, 'warning', 'catering_not_queued', 'Not sent to Square: the order is not syncable (it needs a store).' );

				return false;
			}

			if ( self::is_synced( $order ) ) {
				return true;
			}

			$order->update_meta_data( self::META_SYNC_STATE, 'pending' );
			$order->save_meta_data();

			self::trace( $order, 'info', 'push_inline', 'Sending to Square now, in the same request.' );

			self::run_push( $order_id, 1 );

			$fresh = wc_get_order( $order_id );

			if ( self::is_synced( $fresh ) ) {
				// A catering order that owes a balance gets its Square invoice now too, in this same request:
				// the invoice job queued by the push waits for the background runner, which may not run for a while.
				WQMS_Square_Invoice::create_now( $order_id );

				return true;
			}

			// Still 'pending' means no failure handler took over: fall back to the background job.
			if ( $fresh instanceof WC_Order && 'pending' === (string) $fresh->get_meta( self::META_SYNC_STATE, true ) ) {
				self::enqueue( self::HOOK_PUSH, array( $order_id, 1 ), 30 );
				self::trace( $fresh, 'warning', 'push_inline_fallback', 'The immediate push did not finish; a background job was queued to try again in 30 seconds.' );
			}
		} catch ( Throwable $e ) {
			self::trace( $order_id, 'error', 'push_inline_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}

		return false;
	}

	/**
	 * Job: create the order in Square. Never throws.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number, from 1.
	 * @return void
	 */
	public static function run_push( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		self::trace( $order_id, 'info', 'push_job_started', sprintf( 'Square push job started (attempt %d).', $attempt ) );

		if ( ! self::lock( 'push_' . $order_id ) ) {
			self::trace( $order_id, 'warning', 'push_job_locked', 'Square push job skipped: another push for this order holds the 120 second lock. It will not be retried automatically; use "Send to Square".' );

			return;
		}

		try {
			self::do_push( $order_id, $attempt );
		} catch ( Throwable $e ) {
			self::trace( $order_id, 'error', 'push_job_exception', sprintf( 'Unexpected error %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
			self::track( sprintf( 'Square order sync for order %d hit an unexpected error: %s', $order_id, $e->getMessage() ), 'error', 'order_create_error', WQMS_Sync_Log::OUT );
		}

		self::unlock( 'push_' . $order_id );
	}

	/**
	 * Create the Square order for one WooCommerce order.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_push( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! self::is_enabled() || ! self::is_syncable( $order ) || self::is_synced( $order ) ) {
			self::trace(
				$order_id,
				'warning',
				'push_job_skipped',
				sprintf(
					'Square push job did nothing: order sync on=%s, order found=%s, syncable=%s, already in Square=%s.',
					self::is_enabled() ? 'yes' : 'NO',
					$order instanceof WC_Order ? 'yes' : 'NO',
					self::is_syncable( $order ) ? 'yes' : 'NO',
					self::is_synced( $order ) ? 'yes' : 'no'
				)
			);

			return;
		}

		$context = self::get_context( $order );

		if ( is_wp_error( $context ) ) {
			self::handle_failure( $order, self::HOOK_PUSH, $attempt, $context, 'create' );

			return;
		}

		// Link the buyer first, so the ticket carries their Square customer. A failure is never fatal.
		WQMS_Square_Customers::resolve( $order, $context );

		$payload = self::build_order_payload( $order, $context['location_id'] );

		self::trace(
			$order,
			'info',
			'push_sending',
			sprintf(
				'Calling Square CreateOrder: location=%s, merchant=%s, line_items=%d, metadata_entries=%d (Square max 10), ticket_name="%s", total=%s %s, customer_linked=%s.',
				$context['location_id'],
				$context['merchant_id'],
				count( (array) ( $payload['line_items'] ?? array() ) ),
				count( (array) ( $payload['metadata'] ?? array() ) ),
				(string) ( $payload['ticket_name'] ?? '' ),
				$order->get_total(),
				$order->get_currency(),
				isset( $payload['customer_id'] ) ? 'yes' : 'no'
			),
			true
		);

		$response = WQMS_Square_API::create_order(
			$context['token'],
			array(
				'idempotency_key' => self::order_idempotency_key( $order ),
				'order'           => $payload,
			)
		);

		// If Square refuses the scheduled pickup itself (a 400 that names the pickup, schedule or fulfilment), the
		// order is sent once more as before, without the schedule, so a pickup date can never stop an order reaching
		// Square. The date and time stay in the pickup note. Other errors are handled as usual.
		if ( is_wp_error( $response ) && self::is_schedule_refusal( $response, $payload ) ) {
			self::trace( $order, 'warning', 'push_schedule_refused', 'Square refused the scheduled pickup: ' . self::describe_for_log( $response ) . ' Sending the order again without the schedule.', true );

			self::$skip_schedule = true;

			try {
				$payload = self::build_order_payload( $order, $context['location_id'] );
			} finally {
				self::$skip_schedule = false;
			}

			$response = WQMS_Square_API::create_order(
				$context['token'],
				array(
					'idempotency_key' => substr( hash( 'sha256', self::order_idempotency_key( $order ) . '|asap' ), 0, 45 ),
					'order'           => $payload,
				)
			);

			if ( ! is_wp_error( $response ) ) {
				$order->add_order_note( __( 'Square would not take the scheduled pickup time, so the order was sent as a normal pickup. The pickup date and time are in its note.', 'woocommerce-square-multi-store' ) );
			}
		}

		if ( is_wp_error( $response ) ) {
			self::handle_failure( $order, self::HOOK_PUSH, $attempt, $response, 'create' );

			return;
		}

		$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();

		if ( empty( $square_order['id'] ) ) {
			self::handle_failure( $order, self::HOOK_PUSH, $attempt, new WP_Error( 'wqms_malformed_response', 'Square returned no order.' ), 'create' );

			return;
		}

		$fulfillment = self::get_pickup_fulfillment( $square_order );

		$order->update_meta_data( self::META_ORDER_ID, sanitize_text_field( (string) $square_order['id'] ) );
		$order->update_meta_data( self::META_VERSION, isset( $square_order['version'] ) ? (int) $square_order['version'] : 0 );
		$order->update_meta_data( self::META_FULFILLMENT, isset( $fulfillment['uid'] ) ? sanitize_text_field( (string) $fulfillment['uid'] ) : '' );
		$order->update_meta_data( self::META_STATE, isset( $fulfillment['state'] ) ? sanitize_text_field( (string) $fulfillment['state'] ) : 'PROPOSED' );
		$order->update_meta_data( self::META_SYNC_STATE, 'synced' );
		$order->delete_meta_data( self::META_SYNC_ERROR );
		$order->delete_meta_data( '_wqms_sync_notified' );
		$order->save_meta_data();

		$order->add_order_note(
			sprintf(
				/* translators: %s: Square order ID. */
				__( 'Order sent to Square (order %s).', 'woocommerce-square-multi-store' ),
				$square_order['id']
			)
		);

		self::track( sprintf( 'Order %d sent to Square as %s.', $order->get_id(), $square_order['id'] ), 'info', 'order_created', WQMS_Sync_Log::OUT, (string) $square_order['id'] );

		// Square's totals are authoritative for its ticket; say so if they differ.
		$expected = WQMS::to_minor_units( $order->get_total(), $order->get_currency() );
		$returned = isset( $square_order['total_money']['amount'] ) ? (int) $square_order['total_money']['amount'] : $expected;

		if ( $returned !== $expected ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: Square's total, 2: the order's total. */
					__( 'Square\'s ticket total (%1$s) differs from this order\'s total (%2$s), usually a tax rounding difference. The payment is unaffected.', 'woocommerce-square-multi-store' ),
					wc_price( WQMS::from_minor_units( $returned, $order->get_currency() ), array( 'currency' => $order->get_currency() ) ),
					wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) )
				)
			);
			self::track( sprintf( 'Square ticket total differs for order %d (%d vs %d).', $order->get_id(), $returned, $expected ), 'warning', 'order_total_differs', WQMS_Sync_Log::OUT );
		}

		// A catering order paid in full before it reached Square (cash recorded early, say) is marked paid now.
		if ( WQMS_Catering::is_catering_order( $order ) ) {
			WQMS_Debug_Log::write( 'mark_paid', 'do_push: order created in Square; checking whether to mark it paid.', $order );
			self::maybe_mark_catering_paid( $order, $context, (string) $square_order['id'] );

			// A catering order that still owes a balance gets a Square invoice (off unless switched on; never throws).
			WQMS_Square_Invoice::maybe_queue( $order->get_id() );
		}
	}

	/**
	 * The seller, location and token an order's Square calls need.
	 *
	 * @param WC_Order $order Order.
	 * @return array|WP_Error
	 */
	public static function get_context( WC_Order $order ) {
		$store = WQMS_Store::get_store( (string) $order->get_meta( '_wqms_store_id', true ) );

		if ( ! $store ) {
			self::trace( $order, 'error', 'context_no_store', 'Blocked before calling Square: the store id on the order does not match any store.', true );

			return new WP_Error( 'wqms_sync_no_store', __( 'The order\'s pickup store no longer exists.', 'woocommerce-square-multi-store' ), array( 'status' => 0 ) );
		}

		$recorded = (string) $order->get_meta( '_wqms_environment', true );

		if ( '' !== $recorded && $recorded !== WQMS::get_environment() ) {
			self::trace( $order, 'error', 'context_environment_mismatch', sprintf( 'Blocked before calling Square: the order records environment "%s" but the site is now set to "%s".', $recorded, WQMS::get_environment() ), true );

			return new WP_Error( 'wqms_sync_environment', __( 'The order was paid in a different Square environment than the one now selected.', 'woocommerce-square-multi-store' ), array( 'status' => 400 ) );
		}

		$connection  = WQMS_Store::get_connection( $store );
		$location_id = (string) $order->get_meta( '_wqms_square_location_id', true );
		$location_id = '' !== $location_id ? $location_id : (string) ( $connection['location_id'] ?? '' );

		if ( '' === $location_id ) {
			self::trace( $order, 'error', 'context_no_location', sprintf( 'Blocked before calling Square: no Square location on the order or in the store\'s %s connection (connection status: %s).', WQMS::get_environment(), (string) ( $connection['status'] ?? 'none' ) ), true );

			return new WP_Error( 'wqms_sync_no_location', __( 'The store has no Square location.', 'woocommerce-square-multi-store' ), array( 'status' => 400 ) );
		}

		$token = WQMS_OAuth::get_usable_token( $store );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		return array(
			'store'       => $store,
			'location_id' => $location_id,
			'token'       => $token,
			'merchant_id' => (string) ( $connection['merchant_id'] ?? '' ),
		);
	}

	/**
	 * The idempotency key for creating an order's Square ticket.
	 *
	 * A pure function of the order, so a retry, a duplicate job or a second click
	 * returns the ticket Square already made.
	 *
	 * @param WC_Order $order Order.
	 * @return string At most 45 characters.
	 */
	public static function order_idempotency_key( WC_Order $order ) {
		$parts      = array( 'order', $order->get_id(), $order->get_order_key() );
		$generation = (int) $order->get_meta( self::META_GENERATION, true );

		if ( $generation > 0 ) {
			$parts[] = 'g' . $generation; // A replacement Square order: the key of the first one would return the cancelled order.
		}

		return substr( hash( 'sha256', implode( '|', $parts ) ), 0, 45 );
	}

	/**
	 * Let go of the order's Square order, so a fresh one is made by the next push.
	 *
	 * Once the order no longer holds the old Square order's id, anything Square later says about the old one (its
	 * cancellation, for instance) matches no website order and changes nothing here. That is what keeps a replaced
	 * order from cancelling the website order. The caller is responsible for cancelling the old Square order.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function replace_square_order( WC_Order $order ) {
		foreach ( array( self::META_ORDER_ID, self::META_VERSION, self::META_FULFILLMENT, self::META_STATE ) as $key ) {
			$order->delete_meta_data( $key );
		}

		$order->update_meta_data( self::META_GENERATION, (int) $order->get_meta( self::META_GENERATION, true ) + 1 );
		$order->update_meta_data( self::META_SYNC_STATE, 'pending' );
		$order->save_meta_data();
	}

	/**
	 * Build the body of Square's CreateOrder `order` object.
	 *
	 * @param WC_Order $order       Order.
	 * @param string   $location_id Square location ID.
	 * @return array
	 */
	public static function build_order_payload( WC_Order $order, $location_id ) {
		$currency = strtoupper( $order->get_currency() );
		$minor    = static function ( $amount ) use ( $currency ) {
			return WQMS::to_minor_units( $amount, $currency );
		};
		$money    = static function ( $amount ) use ( $currency, $minor ) {
			return array(
				'amount'   => $minor( $amount ),
				'currency' => $currency,
			);
		};

		$test     = '' !== (string) $order->get_meta( WQMS_Test_Mode::ORDER_META, true );
		$catering = self::is_catering( $order );
		$number   = (string) $order->get_order_number();

		// Line items. Prices are ex-tax and before any coupon; those follow below.
		$line_items = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$qty      = (float) $item->get_quantity();
			$qty      = $qty > 0 ? $qty : 1;
			$subtotal = (float) $item->get_subtotal();
			$product  = $item->get_product();
			$name     = $item->get_name();
			$variant  = 'Regular';

			if ( $product && $product->is_type( 'variation' ) ) {
				$parent = wc_get_product( $product->get_parent_id() );
				$name   = $parent ? $parent->get_name() : $name;
				$text   = wc_get_formatted_variation( $product, true, false, false );
				$variant = '' !== $text ? $text : $variant;
			}

			$unit     = $minor( $subtotal / $qty );
			$quantity = (string) ( (float) $qty );
			$entry    = array(
				'name'            => mb_substr( $name, 0, 512 ),
				'variation_name'  => mb_substr( $variant, 0, 255 ),
				'quantity'        => $quantity,
				'base_price_money' => array(
					'amount'   => $unit,
					'currency' => $currency,
				),
			);

			// If the unit price cannot reproduce the line exactly, send the line whole.
			if ( (int) round( $unit * $qty ) !== $minor( $subtotal ) ) {
				$entry['name']             = mb_substr( sprintf( '%s × %s', $name, $quantity ), 0, 512 );
				$entry['quantity']         = '1';
				$entry['base_price_money'] = $money( $subtotal );
			}

			$line_items[] = $entry;
		}

		$payload = array(
			'location_id'  => $location_id,
			'reference_id' => mb_substr( $number, 0, 40 ),
			'ticket_name'  => $catering
				? self::catering_ticket_name( $order )
				: mb_substr( ( $test ? '[TEST] ' : '' ) . '#' . $number . ' PAID ONLINE', 0, 30 ),
			'line_items'   => $line_items,
			// Shown as "Source" in the Square Dashboard, so staff can tell a website order from a till one.
			'source'       => array(
				'name' => mb_substr( (string) apply_filters( 'wqms_square_order_source', self::SOURCE_NAME, $order ), 0, 255 ),
			),
		);

		$customer_id = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );

		if ( '' !== $customer_id ) {
			$payload['customer_id'] = $customer_id;
		}

		// Without tax: the line prices above are without tax and Square adds the tax itself, after the
		// discount. WooCommerce's get_total_discount( false ) is the discount WITH its tax, which took too
		// much off, so Square's total came out below the order's and the ticket was thrown away.
		$discount = (float) $order->get_total_discount( true );

		if ( $discount > 0 ) {
			$payload['discounts'] = array(
				array(
					'uid'          => 'wqms-discount',
					'name'         => mb_substr( __( 'Discount', 'woocommerce-square-multi-store' ), 0, 255 ),
					// Square requires a type on a discount that is not from its catalog; without it the
					// whole order is refused and the website order never reaches the till.
					'type'         => 'FIXED_AMOUNT',
					'amount_money' => $money( $discount ),
					'scope'        => 'ORDER',
				),
			);
		}

		// Taxes, from the order's own rates.
		$taxable = max( 0, (float) $order->get_subtotal() - $discount );
		$taxes   = array();

		foreach ( $order->get_items( 'tax' ) as $index => $tax ) {
			$percent = method_exists( $tax, 'get_rate_percent' ) ? $tax->get_rate_percent() : null;
			$amount  = (float) $tax->get_tax_total() + (float) $tax->get_shipping_tax_total();

			if ( ( null === $percent || (float) $percent <= 0 ) && $taxable > 0 ) {
				$percent = $amount / $taxable * 100;
			}

			if ( null === $percent || (float) $percent <= 0 ) {
				continue;
			}

			$taxes[] = array(
				'uid'        => 'wqms-tax-' . $index,
				'name'       => mb_substr( $tax->get_label() ? $tax->get_label() : __( 'Tax', 'woocommerce-square-multi-store' ), 0, 255 ),
				'percentage' => rtrim( rtrim( number_format( (float) $percent, 5, '.', '' ), '0' ), '.' ),
				'type'       => 'ADDITIVE',
				'scope'      => 'ORDER',
			);
		}

		if ( $taxes ) {
			$payload['taxes'] = $taxes;
		}

		// Fees and shipping have no line of their own in Square.
		$charges = array();

		foreach ( $order->get_items( 'fee' ) as $index => $fee ) {
			if ( (float) $fee->get_total() > 0 ) {
				$charges[] = array(
					'uid'               => 'wqms-fee-' . $index,
					'name'              => mb_substr( $fee->get_name(), 0, 255 ),
					'amount_money'      => $money( $fee->get_total() ),
					'calculation_phase' => 'TOTAL_PHASE',
					'taxable'           => false,
				);
			}
		}

		if ( (float) $order->get_shipping_total() > 0 ) {
			$charges[] = array(
				'uid'               => 'wqms-shipping',
				'name'              => __( 'Shipping', 'woocommerce-square-multi-store' ),
				'amount_money'      => $money( $order->get_shipping_total() ),
				'calculation_phase' => 'TOTAL_PHASE',
				'taxable'           => false,
			);
		}

		if ( $charges ) {
			$payload['service_charges'] = $charges;
		}

		$payload['fulfillments'] = array( self::build_fulfillment( $order, $test, $catering ) );

		$metadata = array(
			'wqms_order_id'     => (string) $order->get_id(),
			'wqms_order_number' => $number,
			'wqms_store_id'     => (string) $order->get_meta( '_wqms_store_id', true ),
			'wqms_order_type'   => $catering ? 'catering' : 'pickup',
			'wqms_paid_online'  => 'yes',
		);

		// A catering order is not fully paid: say what has been paid and what is left.
		if ( $catering && $order instanceof WC_Order && WQMS_Catering::is_catering_order( $order ) ) {
			unset( $metadata['wqms_paid_online'] );
			$metadata = array_merge( $metadata, self::catering_metadata( $order ) );
		}

		if ( $test ) {
			$metadata['wqms_test_mode'] = '1';
		}

		$payload['metadata'] = $metadata;

		/**
		 * Filter the Square order before it is sent.
		 *
		 * @param array    $payload Square order object.
		 * @param WC_Order $order   Order.
		 */
		return (array) apply_filters( 'wqms_square_order_payload', $payload, $order );
	}

	/**
	 * The pickup fulfilment: who is collecting, and the estimated preparing time.
	 *
	 * @param WC_Order $order    Order.
	 * @param bool     $test     Whether the order was placed in test mode.
	 * @param bool     $catering Whether it is a catering order.
	 * @return array
	 */
	private static function build_fulfillment( WC_Order $order, $test, $catering, $schedule = true ) {
		$name      = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$recipient = array();

		if ( '' !== $name ) {
			$recipient['display_name'] = mb_substr( $name, 0, 255 );
		}

		if ( is_email( $order->get_billing_email() ) ) {
			$recipient['email_address'] = $order->get_billing_email();
		}

		// A phone number Square cannot parse would reject the whole order, so it
		// is only sent as a field when it is already in international form.
		$raw_phone  = preg_replace( '/[^0-9+]/', '', (string) $order->get_billing_phone() );
		$phone      = WQMS_Square_Customers::normalize_phone( $order->get_billing_phone(), $order->get_billing_country() );
		$phone_note = '';

		if ( '' !== $phone ) {
			$recipient['phone_number'] = $phone;
		} elseif ( '' !== $raw_phone ) {
			$phone_note = ' Phone: ' . $raw_phone . '.';
		}

		$note = ( $catering ? '[CATERING] ' : '' ) . ( $test ? '[TEST ORDER] ' : '' )
			. 'PAID ONLINE – DO NOT CHARGE. Website order ' . $order->get_order_number() . '.' . $phone_note;
		// What the customer wrote on the order, so the store sees it on the POS.
		$note = self::with_customer_note( $note, $order );

		if ( $catering && WQMS_Catering::is_catering_order( $order ) ) {
			$note = ( $test ? '[TEST ORDER] ' : '' ) . self::catering_note( $order ) . $phone_note;
		}

		$pickup = array(
			'schedule_type' => 'ASAP',
			'note'          => mb_substr( $note, 0, 500 ),
		);

		// A catering order the customer booked for a date and time goes to Square as a scheduled pickup. An order
		// without one (made before the pickup field existed), or one Square refused to schedule, stays as it was.
		if ( $schedule && $catering && ! self::$skip_schedule && class_exists( 'WQMS_Catering_Pickup' ) ) {
			$pickup = array_merge( $pickup, WQMS_Catering_Pickup::square_details( $order ) );
		}

		if ( $recipient ) {
			$pickup['recipient'] = $recipient;
		}

		return array(
			'type'           => 'PICKUP',
			'state'          => 'PROPOSED',
			'pickup_details' => $pickup,
		);
	}

	/**
	 * Whether Square's error is a refusal of the scheduled pickup itself.
	 *
	 * @param WP_Error $error   Error from CreateOrder.
	 * @param array    $payload The order that was sent.
	 * @return bool
	 */
	private static function is_schedule_refusal( $error, array $payload ) {
		$sent = isset( $payload['fulfillments'][0]['pickup_details']['schedule_type'] ) ? (string) $payload['fulfillments'][0]['pickup_details']['schedule_type'] : '';

		if ( 'SCHEDULED' !== $sent || ! is_wp_error( $error ) ) {
			return false;
		}

		$data = $error->get_error_data();

		if ( ! is_array( $data ) || ! isset( $data['status'] ) || 400 !== (int) $data['status'] ) {
			return false;
		}

		return (bool) preg_match( '/pickup|schedul|fulfil|prep_time/i', (string) wp_json_encode( isset( $data['errors'] ) ? $data['errors'] : array() ) );
	}

	/**
	 * The pickup fulfilment of a Square order.
	 *
	 * @param array $square_order Square order object.
	 * @return array Empty when there is none.
	 */
	private static function get_pickup_fulfillment( array $square_order ) {
		foreach ( (array) ( $square_order['fulfillments'] ?? array() ) as $fulfillment ) {
			if ( is_array( $fulfillment ) && ( ! isset( $fulfillment['type'] ) || 'PICKUP' === $fulfillment['type'] ) ) {
				return $fulfillment;
			}
		}

		return array();
	}

	/* ---------------------------------------------------------------------
	 * Catering orders: what is paid and what is left
	 * ------------------------------------------------------------------ */

	/**
	 * A plain amount for Square's metadata.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private static function plain_amount( $amount ) {
		return number_format( (float) $amount, wc_get_price_decimals(), '.', '' );
	}

	/**
	 * The money figures a catering order carries in Square, so the store owner can
	 * check them in the Dashboard. The order is never marked paid in Square.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array
	 */
	public static function catering_metadata( WC_Order $order ) {
		$paid      = WQMS_Catering_Payment::paid_total( $order );
		$remaining = WQMS_Catering_Payment::remaining( $order );

		return array(
			'wqms_catering_reference' => mb_substr( (string) $order->get_meta( WQMS_Catering::META_REF, true ), 0, 60 ),
			'wqms_total'              => self::plain_amount( $order->get_total() ),
			'wqms_deposit'            => self::plain_amount( WQMS_Catering_Payment::deposit_amount( $order ) ),
			'wqms_paid_amount'        => self::plain_amount( $paid ),
			'wqms_remaining_due'      => self::plain_amount( $remaining ),
			'wqms_payment_state'      => $remaining <= 0 ? 'paid_in_full' : ( $paid > 0 ? 'part_paid' : 'unpaid' ),
		);
	}

	/**
	 * The name of a catering ticket in Square: "[CATERING] #8131 RCPT wHEa".
	 *
	 * Square's own Receipt line cannot be written (it only comes from a payment made against the order, and a part payment
	 * cannot be made against the whole-order ticket), so the receipt number of the upfront payment is put in the ticket's
	 * name, where the store sees it first and can match it to what the customer shows. At most 30 characters: the number
	 * is kept whole and the front is cut if needed.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string
	 */
	public static function catering_ticket_name( WC_Order $order ) {
		$test     = '' !== (string) $order->get_meta( WQMS_Test_Mode::ORDER_META, true );
		$prefix   = '[CATERING] ' . ( $test ? '[TEST] ' : '' ) . '#' . $order->get_order_number();
		$receipts = WQMS_Catering_Payment::receipt_numbers( $order );
		$suffix   = $receipts ? ' RCPT ' . $receipts[0] : '';

		// Too long with the receipt: a shorter label, so the order number and the receipt both stay whole.
		if ( mb_strlen( $prefix . $suffix ) > 30 ) {
			$prefix = 'CAT ' . ( $test ? 'TEST ' : '' ) . '#' . $order->get_order_number();
		}

		return mb_substr( $prefix, 0, max( 1, 30 - mb_strlen( $suffix ) ) ) . $suffix;
	}

	/**
	 * The pickup note for a catering order: what is paid, and what to collect.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string
	 */
	public static function catering_note( WC_Order $order ) {
		$paid      = WQMS_Catering_Payment::paid_total( $order );
		$remaining = WQMS_Catering_Payment::remaining( $order );
		$money     = static function ( $amount ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
		};

		$text = $remaining <= 0
			? sprintf( 'PAID IN FULL (%s). ', $money( $paid ) )
			: sprintf( 'PAID %s. ', $money( $paid ) );

		// What is still owed, as a paragraph of its own at the end of the note (and the invoice to collect it on, when there is one).
		$owing = $remaining <= 0
			? ''
			: "\n\n" . sprintf( 'COLLECT %s AT PICKUP%s.', $money( $remaining ), class_exists( 'WQMS_Square_Invoice' ) ? WQMS_Square_Invoice::pickup_note_hint( $order ) : '' );

		// The pickup the customer booked, so staff see it at the counter whatever Square's apps show.
		$pickup = class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::label( $order, false ) : '';
		// The timezone is written out (AEDT/AEST): Square's own pickup field is shown in the timezone of whoever is looking at it,
		// so a screen set to another timezone shows another clock time for the same moment. This line is always the store's time.
		$zone   = '' !== $pickup && class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::order_timezone_label( $order ) : '';
		$when   = '' !== $pickup ? 'PICKUP ' . strtoupper( $pickup . ( '' !== $zone ? ' ' . $zone : '' ) ) . '. ' : '';

		// The receipt Square made for the website payment(s). The upfront payment is a payment of its own in Square, so this
		// ticket has no "Receipt" line of its own: the number is here so staff and the customer can find it.
		$receipts = WQMS_Catering_Payment::receipt_numbers( $order );
		$receipt  = $receipts ? sprintf( 'SQUARE RECEIPT%1$s %2$s. ', count( $receipts ) > 1 ? 'S' : '', implode( ', ', $receipts ) ) : '';

		return self::with_customer_note( '[CATERING] ' . $when . $text . $receipt . 'Website order ' . $order->get_order_number() . '.' . $owing, $order );
	}

	/**
	 * Add the customer's order note to the end of a pickup note.
	 *
	 * Square allows 500 characters, so the fixed text stays whole and a long customer
	 * note is the part that is cut.
	 *
	 * @param string   $base  Pickup note without the customer's words.
	 * @param WC_Order $order Order.
	 * @return string At most 500 characters.
	 */
	public static function with_customer_note( $base, WC_Order $order ) {
		$base = mb_substr( (string) $base, 0, 500 );
		$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $order->get_customer_note() ) ) );

		if ( '' === $text ) {
			return $base;
		}

		$prefix = $base . ' CUSTOMER NOTE: ';
		$room   = 500 - mb_strlen( $prefix );

		if ( $room < 10 ) {
			return $base;
		}

		if ( mb_strlen( $text ) > $room ) {
			$text = mb_substr( $text, 0, $room - 1 ) . '…';
		}

		return $prefix . $text;
	}

	/**
	 * Bring a catering order's Square ticket up to date with what has been paid.
	 *
	 * Creates the ticket if there is none yet. Never throws.
	 *
	 * @param WC_Order $order Catering order.
	 * @return void
	 */
	public static function queue_catering_update( WC_Order $order ) {
		try {
			// Work from the saved order: a push made earlier in this request changed it.
			$order = wc_get_order( $order->get_id() );

			if ( ! self::is_enabled() || ! self::is_syncable( $order ) ) {
				WQMS_Debug_Log::write( 'mark_paid', sprintf( 'queue_catering_update: skipped (sync on=%s, syncable=%s).', self::is_enabled() ? 'yes' : 'NO', self::is_syncable( $order ) ? 'yes' : 'NO' ), $order );

				return;
			}

			if ( ! self::is_synced( $order ) ) {
				WQMS_Debug_Log::write( 'mark_paid', 'queue_catering_update: the order is not in Square yet, so the figures go with the first push; mark-paid runs after that push.', $order );

				// Not in Square yet: the push that is queued, or about to be, sends the current figures.
				if ( 'pending' !== (string) $order->get_meta( self::META_SYNC_STATE, true ) ) {
					self::queue_push( $order->get_id() );
				}

				return;
			}

			// Done now, in this request, so it does not wait for the background runner. A failure
			// that can be retried is scheduled by handle_failure(); an unexpected one is logged.
			self::run_catering_update( $order->get_id(), 1 );
		} catch ( Throwable $e ) {
			self::track( 'Square catering update could not be queued: ' . $e->getMessage(), 'error', 'catering_queue_failed', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * Job: write the paid and remaining figures to a catering order's Square ticket.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	public static function run_catering_update( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! self::lock( 'catering_' . $order_id ) ) {
			self::enqueue( self::HOOK_CATERING, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_catering_update( $order_id, $attempt );
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Square catering update for order %d hit an unexpected error: %s', $order_id, $e->getMessage() ), 'error', 'catering_update_error', WQMS_Sync_Log::OUT );
		}

		self::unlock( 'catering_' . $order_id );
	}

	/**
	 * Do the update: metadata first, then the pickup note.
	 *
	 * The metadata is what matters; a refused note is only logged. Once the order is
	 * paid in full it is also marked paid in Square (maybe_mark_catering_paid()).
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_catering_update( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		WQMS_Debug_Log::write( 'mark_paid', sprintf( 'do_catering_update: start (attempt %d).', $attempt ), $order_id );

		if ( ! self::is_enabled() || ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || ! self::is_synced( $order ) ) {
			WQMS_Debug_Log::write( 'mark_paid', 'do_catering_update: stopped, the order is not a synced catering order.', $order_id );

			return;
		}

		$context = self::get_context( $order );

		if ( is_wp_error( $context ) ) {
			WQMS_Debug_Log::write( 'mark_paid', 'do_catering_update: stopped, no Square context: ' . self::describe_for_log( $context ), $order );
			self::handle_failure( $order, self::HOOK_CATERING, $attempt, $context, 'catering update' );

			return;
		}

		$square_id = (string) $order->get_meta( self::META_ORDER_ID, true );
		$response  = WQMS_Square_API::get_order( $context['token'], $square_id );

		if ( is_wp_error( $response ) ) {
			self::handle_failure( $order, self::HOOK_CATERING, $attempt, $response, 'catering update' );

			return;
		}

		$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();
		$version      = isset( $square_order['version'] ) ? (int) $square_order['version'] : 0;
		$state        = isset( $square_order['state'] ) ? (string) $square_order['state'] : 'OPEN';

		if ( 'OPEN' !== $state || $version < 1 ) {
			WQMS_Debug_Log::write( 'mark_paid', sprintf( 'do_catering_update: stopped, the Square order is "%s" at version %d (only OPEN orders are updated).', $state, $version ), $order );

			return; // Cancelled or completed in Square: leave it alone.
		}

		$update = WQMS_Square_API::update_order(
			$context['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'catering', $square_id, $version, wp_json_encode( self::catering_metadata( $order ) ) ) ) ), 0, 45 ),
				'order'           => array(
					'location_id' => $context['location_id'],
					'version'     => $version,
					'metadata'    => self::catering_metadata( $order ),
				),
			)
		);

		if ( is_wp_error( $update ) ) {
			WQMS_Debug_Log::write( 'mark_paid', 'do_catering_update: Square refused the metadata update: ' . self::describe_for_log( $update ), $order );
			self::handle_failure( $order, self::HOOK_CATERING, $attempt, $update, 'catering update' );

			return;
		}

		$updated = isset( $update['order'] ) && is_array( $update['order'] ) ? $update['order'] : array();
		$version = isset( $updated['version'] ) ? (int) $updated['version'] : $version + 1;

		$order->update_meta_data( self::META_VERSION, $version );
		$order->save_meta_data();

		// The pickup note, so staff at the counter see what to collect. A refusal is not an error.
		$fulfillment = self::get_pickup_fulfillment( $square_order );

		if ( ! empty( $fulfillment['uid'] ) ) {
			$note = WQMS_Square_API::update_order(
				$context['token'],
				$square_id,
				array(
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'cateringnote', $square_id, $version, self::catering_note( $order ) ) ) ), 0, 45 ),
					'order'           => array(
						'location_id'  => $context['location_id'],
						'version'      => $version,
						'ticket_name'  => self::catering_ticket_name( $order ),
						'fulfillments' => array(
							array(
								'uid'            => (string) $fulfillment['uid'],
								'pickup_details' => array( 'note' => self::catering_note( $order ) ),
							),
						),
					),
				)
			);

			if ( is_wp_error( $note ) ) {
				self::track( sprintf( 'Square would not take the pickup note for order %d: %s', $order->get_id(), self::describe( $note ) ), 'warning', 'catering_note_refused', WQMS_Sync_Log::OUT, $square_id );
			} else {
				$after = isset( $note['order']['version'] ) ? (int) $note['order']['version'] : $version + 1;
				$order->update_meta_data( self::META_VERSION, $after );
				$order->save_meta_data();
			}
		}

		self::track( sprintf( 'Catering figures sent to Square for order %d.', $order->get_id() ), 'info', 'catering_updated', WQMS_Sync_Log::OUT, $square_id );

		WQMS_Debug_Log::write( 'mark_paid', 'do_catering_update: figures and note sent; checking whether to mark the order paid.', $order );
		self::maybe_mark_catering_paid( $order, $context, $square_id );
	}

	/**
	 * Mark a catering order Paid in Square once it has been paid in full here.
	 *
	 * Square calls an order paid only when payments made against that order cover its whole total. The
	 * upfront payment (and any balance paid online) was a separate Square transaction, so it cannot be
	 * attached to the order. So: a discount line "Upfront payment already received" brings the Square order
	 * down to what was collected at the store, and that amount is recorded against it as a cash (or external)
	 * payment. Square's payments then add up to exactly what the customer paid. Nothing is charged to a card.
	 *
	 * Runs once per order, after the last payment is recorded. If anything does not add up it undoes its own
	 * change, leaves a note, and the order simply stays as it was. Never throws.
	 *
	 * @param WC_Order $order     Catering order.
	 * @param array    $context   Store context (token, location).
	 * @param string   $square_id Square order ID.
	 * @return void
	 */
	private static function maybe_mark_catering_paid( WC_Order $order, array $context, $square_id ) {
		try {
			$order = wc_get_order( $order->get_id() );

			if ( ! $order instanceof WC_Order ) {
				return;
			}

			$rows = array();

			foreach ( WQMS_Catering_Payment::payments( $order ) as $row ) {
				$rows[] = sprintf( '%s %s %s (%s)', isset( $row['kind'] ) ? $row['kind'] : '?', isset( $row['method'] ) ? $row['method'] : '?', isset( $row['amount'] ) ? $row['amount'] : '?', isset( $row['status'] ) ? $row['status'] : '?' );
			}

			WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid: start. Order total %s, paid %s, remaining %s, already marked: %s. Payments: %s.', $order->get_total(), WQMS_Catering_Payment::paid_total( $order ), WQMS_Catering_Payment::remaining( $order ), '' !== (string) $order->get_meta( '_wqms_sq_marked_paid', true ) ? 'yes' : 'no', $rows ? implode( '; ', $rows ) : 'none' ), $order );

			if ( '' !== (string) $order->get_meta( '_wqms_sq_marked_paid', true ) ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: stopped, this order was already marked paid in Square.', $order );

				return;
			}

			// An order with a Square invoice is settled on the invoice in Square, which an app may not pay.
			if ( WQMS_Square_Invoice::has_invoice( $order ) ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.', $order );

				return;
			}

			if ( WQMS_Catering_Payment::remaining( $order ) > 0 ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.', $order );

				return;
			}

			$currency  = strtoupper( $order->get_currency() );
			$in_square = 0.0;
			$methods   = array();

			foreach ( WQMS_Catering_Payment::payments( $order ) as $row ) {
				if ( empty( $row['status'] ) || 'completed' !== $row['status'] ) {
					continue;
				}

				if ( 'square' === $row['method'] ) {
					$in_square += (float) $row['amount'] - (float) ( isset( $row['refunded'] ) ? $row['refunded'] : 0 );
				} else {
					$methods[] = (string) $row['method'];
				}
			}

			if ( empty( $methods ) ) {
				// Everything was paid through Square online (the upfront payment, then the balance by link or QR), each as
				// its own transaction. No store payment to record, but the Square order must still not be left unpaid.
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: every payment went through Square online; closing the order with a full discount.', $order );
				self::mark_paid_all_online( $order, $context, $square_id, $currency );

				return;
			}

			$target = WQMS::to_minor_units( max( 0.0, round( (float) $order->get_total() - $in_square, wc_get_price_decimals() ) ), $currency );

			WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid: money taken in Square online %s; recorded at the store via %s; to record in Square: %d minor units.', $in_square, implode( ',', $methods ), $target ), $order );

			if ( $target <= 0 ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: stopped, nothing is left to record at the store.', $order );

				return;
			}

			$fetched = WQMS_Square_API::get_order( $context['token'], $square_id );
			$sq      = ! is_wp_error( $fetched ) && isset( $fetched['order'] ) && is_array( $fetched['order'] ) ? $fetched['order'] : array();

			WQMS_Debug_Log::write( 'mark_paid', sprintf(
				'mark_paid: Square order %s read: %s; state=%s, version=%s, total=%s, tenders=%d, discounts=%d.',
				$square_id,
				is_wp_error( $fetched ) ? 'ERROR ' . self::describe_for_log( $fetched ) : 'ok',
				isset( $sq['state'] ) ? $sq['state'] : '-',
				isset( $sq['version'] ) ? $sq['version'] : '-',
				isset( $sq['total_money']['amount'] ) ? $sq['total_money']['amount'] : '-',
				isset( $sq['tenders'] ) ? count( (array) $sq['tenders'] ) : 0,
				isset( $sq['discounts'] ) ? count( (array) $sq['discounts'] ) : 0
			), $order );

			if ( empty( $sq ) || 'OPEN' !== ( isset( $sq['state'] ) ? $sq['state'] : '' ) || ! empty( $sq['tenders'] ) ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: stopped, the Square order could not be read, is not OPEN, or already has a payment on it.', $order );

				return; // Gone, closed, or already paid in Square.
			}

			$version = (int) ( isset( $sq['version'] ) ? $sq['version'] : 0 );
			$total   = (int) ( isset( $sq['total_money']['amount'] ) ? $sq['total_money']['amount'] : 0 );
			$uid     = 'wqms-upfront-credit';
			$credit  = $total - $target;
			$fail    = static function ( $why ) use ( $order, $square_id ) {
				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: FAILED, ' . $why, $order );
				self::track( sprintf( 'Order %d could not be marked paid in Square: %s', $order->get_id(), $why ), 'warning', 'catering_mark_paid_failed', WQMS_Sync_Log::OUT, $square_id );
				$order->add_order_note( sprintf( /* translators: %s: reason. */ __( 'Paid in full here, but the Square order could not be marked paid: %s', 'woocommerce-square-multi-store' ), $why ) );
			};

			if ( $credit < 0 ) {
				$fail( 'the Square order total is smaller than the amount collected.' );

				return;
			}

			if ( $credit > 0 ) {
				// Tax is worked out after the discount, so one dollar off falls short of one dollar (10% GST: 1.10 per dollar).
				// Learn that ratio from Square's first answer, then correct the discount until its total equals what was collected.
				$start_total = $total;
				$slope       = 1.0;

				for ( $try = 0; $try < 8 && $total !== $target; $try++ ) {
					if ( $credit < 1 ) {
						break;
					}

					$applied = $credit;
					$update = WQMS_Square_API::update_order(
						$context['token'],
						$square_id,
						array(
							'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'credit', $square_id, $version, $credit ) ) ), 0, 45 ),
							'order'           => array(
								'location_id' => $context['location_id'],
								'version'     => $version,
								'discounts'   => array(
									array(
										'uid'          => $uid,
										'name'         => 'Upfront payment already received',
										'type'         => 'FIXED_AMOUNT',
										'amount_money' => array(
											'amount'   => $credit,
											'currency' => $currency,
										),
										'scope'        => 'ORDER',
									),
								),
							),
						)
					);

					if ( is_wp_error( $update ) || empty( $update['order'] ) ) {
						$fail( is_wp_error( $update ) ? self::describe( $update ) : 'Square returned no order.' );

						return;
					}

					$version = (int) ( isset( $update['order']['version'] ) ? $update['order']['version'] : $version + 1 );
					$total   = (int) ( isset( $update['order']['total_money']['amount'] ) ? $update['order']['total_money']['amount'] : 0 );

					WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid: discount try %d: asked for %d off, Square total is now %d (wanted %d).', $try + 1, $credit, $total, $target ), $order );

					if ( 0 === $try && $total < $start_total ) {
						$slope = ( $start_total - $total ) / $applied;
					}

					$gap  = $total - $target; // Positive: still too high, so a bigger discount.
					$step = (int) round( $gap / $slope );

					if ( 0 === $step && 0 !== $gap ) {
						$step = $gap > 0 ? 1 : -1; // Rounding of tax across items: move one cent.
					}

					$credit = $applied + $step;
				}

				// Square rounds tax per order, so a total a cent or two away can be the closest it will go. Pay what the
				// order now totals (Square will not take any other amount) and say so in a note.
				if ( $total !== $target && abs( $total - $target ) > 5 ) {
					self::clear_credit( $context, $square_id, $version, $uid );
					$fail( 'the discounted total could not be made to match the amount collected.' );

					return;
				}

				if ( $total !== $target ) {
					$order->add_order_note( sprintf( /* translators: %s: amount. */ __( 'Square rounds tax per order, so its payment for this order is %s, a cent or two different from the amount collected.', 'woocommerce-square-multi-store' ), wc_price( WQMS::from_minor_units( $total, $currency ), array( 'currency' => $currency ) ) ) );
					$target = $total;
				}
			}

			// Recorded as an external payment, not a Square CASH payment: Square only takes cash in multiples of 5 cents
			// in Australia (it refused $259.46 with "not divisible by AUD currency base cash unit"), and the amount
			// collected here is exact to the cent. An external payment takes any amount and marks the order paid.
			$only_cash = array( 'cash' ) === array_values( array_unique( $methods ) );

			// A prepay order follows Square's documented way of settling an order with an outside payment: record the
			// payment without completing it, then call PayOrder, then check Square shows the order paid. Every other
			// catering order keeps the original single call exactly as it was.
			$strict  = class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order );
			$request = array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( $strict ? 'markpaid-ext-pay' : 'markpaid-ext', $square_id, $target ) ) ), 0, 45 ),
				'source_id'       => 'EXTERNAL',
				'amount_money'    => array(
					'amount'   => $target,
					'currency' => $currency,
				),
				'order_id'        => $square_id,
				'location_id'     => $context['location_id'],
				'autocomplete'    => ! $strict,
				'reference_id'    => substr( (string) $order->get_order_number(), 0, 40 ),
				'note'            => ( $only_cash ? 'Cash collected at the store' : 'Collected at the store' ) . ' and recorded in WooCommerce.',
				'external_details' => array(
					'type'   => in_array( 'card', $methods, true ) && ! $only_cash ? 'CARD' : 'OTHER',
					'source' => $only_cash ? 'Cash at the store (recorded in WooCommerce)' : 'Recorded at the store (WooCommerce)',
				),
			);

			$customer = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );

			if ( '' !== $customer ) {
				$request['customer_id'] = $customer;
			}

			WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid: creating a %s payment of %d against Square order %s.', $request['source_id'], $target, $square_id ), $order );

			$paid = WQMS_Square_API::create_payment( $context['token'], $request );

			WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: Square payment answer: ' . ( is_wp_error( $paid ) ? 'ERROR ' . self::describe_for_log( $paid ) : 'ok, payment ' . ( isset( $paid['payment']['id'] ) ? $paid['payment']['id'] : '(none)' ) . ', status ' . ( isset( $paid['payment']['status'] ) ? $paid['payment']['status'] : '-' ) ), $order );

			if ( is_wp_error( $paid ) || empty( $paid['payment']['id'] ) ) {
				self::clear_credit( $context, $square_id, $version, $uid );
				$fail( is_wp_error( $paid ) ? self::describe( $paid ) : 'Square returned no payment.' );

				return;
			}

			if ( $strict ) {
				$settle = WQMS_Square_API::pay_order(
					$context['token'],
					$square_id,
					array(
						'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'markpaid-pay', $square_id, $paid['payment']['id'] ) ) ), 0, 45 ),
						'payment_ids'     => array( (string) $paid['payment']['id'] ),
					)
				);

				WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: Square pay-order answer: ' . ( is_wp_error( $settle ) ? 'ERROR ' . self::describe_for_log( $settle ) : 'ok, order state ' . ( isset( $settle['order']['state'] ) ? $settle['order']['state'] : '-' ) ), $order );

				if ( is_wp_error( $settle ) ) {
					// Square may have settled it anyway: look before undoing anything.
					$look  = WQMS_Square_API::get_order( $context['token'], $square_id );
					$sq_o  = ! is_wp_error( $look ) && isset( $look['order'] ) && is_array( $look['order'] ) ? $look['order'] : array();
					$is_ok = ! empty( $sq_o['tenders'] ) && isset( $sq_o['net_amount_due_money']['amount'] ) && 0 === (int) $sq_o['net_amount_due_money']['amount'];

					if ( ! $is_ok ) {
						WQMS_Square_API::cancel_payment( $context['token'], (string) $paid['payment']['id'] );
						self::clear_credit( $context, $square_id, $version, $uid );
						$fail( self::describe( $settle ) );

						return;
					}
				}
			}

			$order->update_meta_data( '_wqms_sq_marked_paid', sanitize_text_field( (string) $paid['payment']['id'] ) );
			$after = WQMS_Square_API::get_order( $context['token'], $square_id );

			if ( $strict ) {
				$sq_after = ! is_wp_error( $after ) && isset( $after['order'] ) && is_array( $after['order'] ) ? $after['order'] : array();
				$shown    = ! empty( $sq_after['tenders'] ) && isset( $sq_after['net_amount_due_money']['amount'] ) && 0 === (int) $sq_after['net_amount_due_money']['amount'];

				if ( ! $shown ) {
					$order->add_order_note( __( 'The remaining balance was recorded in Square, but Square does not yet show the order as paid. Please check the order in Square.', 'woocommerce-square-multi-store' ) );
					WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: WARNING, the payment and PayOrder succeeded but Square does not show the order as paid (nothing due).', $order );
				}
			}

			if ( ! is_wp_error( $after ) && isset( $after['order']['version'] ) ) {
				$order->update_meta_data( self::META_VERSION, (int) $after['order']['version'] );
			}

			$order->save_meta_data();
			$order->add_order_note( __( 'Paid in full. The Square order is now marked Paid (the upfront payment shows as a discount, the rest as a payment recorded at the store).', 'woocommerce-square-multi-store' ) );
			self::track( sprintf( 'Order %d marked paid in Square.', $order->get_id() ), 'info', 'catering_marked_paid', WQMS_Sync_Log::OUT, $square_id );
			WQMS_Debug_Log::write( 'mark_paid', 'mark_paid: DONE, the order is marked paid in Square.', $order );
		} catch ( Throwable $e ) {
			WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid: EXCEPTION %s at %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), $order );
			self::track( sprintf( 'Marking order %d paid in Square failed: %s', $order->get_id(), $e->getMessage() ), 'error', 'catering_mark_paid_error', WQMS_Sync_Log::OUT, $square_id );
		}
	}

	/**
	 * Mark a Square order Paid when every payment was already taken through Square as separate transactions.
	 *
	 * The money is all in Square's transactions, but none of it is attached to the order, so the order would stay
	 * Unpaid. A 100% discount, named so staff can see why, brings its total to zero, and an order whose total is
	 * zero is completed with no payments. If Square refuses any step the discount is removed and the order is
	 * left as it was, with a note. Never throws.
	 *
	 * @param WC_Order $order     Catering order.
	 * @param array    $context   Store context.
	 * @param string   $square_id Square order ID.
	 * @param string   $currency  Currency code.
	 * @return void
	 */
	private static function mark_paid_all_online( WC_Order $order, array $context, $square_id, $currency ) {
		$uid  = 'wqms-paid-online';
		$fail = static function ( $why ) use ( $order, $square_id ) {
			WQMS_Debug_Log::write( 'mark_paid', 'mark_paid (all online): FAILED, ' . $why, $order );
			self::track( sprintf( 'Order %d could not be marked paid in Square: %s', $order->get_id(), $why ), 'warning', 'catering_mark_paid_failed', WQMS_Sync_Log::OUT, $square_id );
			$order->add_order_note( sprintf( /* translators: %s: reason. */ __( 'Paid in full here, but the Square order could not be marked paid: %s', 'woocommerce-square-multi-store' ), $why ) );
		};

		$fetched = WQMS_Square_API::get_order( $context['token'], $square_id );
		$sq      = ! is_wp_error( $fetched ) && isset( $fetched['order'] ) && is_array( $fetched['order'] ) ? $fetched['order'] : array();

		WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid (all online): Square order read: %s; state=%s, version=%s, total=%s, tenders=%d.', is_wp_error( $fetched ) ? 'ERROR ' . self::describe_for_log( $fetched ) : 'ok', isset( $sq['state'] ) ? $sq['state'] : '-', isset( $sq['version'] ) ? $sq['version'] : '-', isset( $sq['total_money']['amount'] ) ? $sq['total_money']['amount'] : '-', isset( $sq['tenders'] ) ? count( (array) $sq['tenders'] ) : 0 ), $order );

		if ( empty( $sq ) || 'OPEN' !== ( isset( $sq['state'] ) ? $sq['state'] : '' ) || ! empty( $sq['tenders'] ) ) {
			WQMS_Debug_Log::write( 'mark_paid', 'mark_paid (all online): stopped, the Square order could not be read, is not OPEN, or already has a payment on it.', $order );

			return;
		}

		$version = (int) ( isset( $sq['version'] ) ? $sq['version'] : 0 );

		$update = WQMS_Square_API::update_order(
			$context['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'paidonline', $square_id, $version ) ) ), 0, 45 ),
				'order'           => array(
					'location_id' => $context['location_id'],
					'version'     => $version,
					'discounts'   => array(
						array(
							'uid'        => $uid,
							'name'       => 'Paid in full online (see Square payments)',
							'type'       => 'FIXED_PERCENTAGE',
							'percentage' => '100',
							'scope'      => 'ORDER',
						),
					),
				),
			)
		);

		if ( is_wp_error( $update ) || empty( $update['order'] ) ) {
			$fail( is_wp_error( $update ) ? self::describe_for_log( $update ) : 'Square returned no order.' );

			return;
		}

		$version = (int) ( isset( $update['order']['version'] ) ? $update['order']['version'] : $version + 1 );
		$total   = (int) ( isset( $update['order']['total_money']['amount'] ) ? $update['order']['total_money']['amount'] : -1 );

		WQMS_Debug_Log::write( 'mark_paid', sprintf( 'mark_paid (all online): 100%% discount applied, Square total is now %d (needs to be 0).', $total ), $order );

		if ( 0 !== $total ) {
			self::clear_credit( $context, $square_id, $version, $uid );
			$fail( 'the full discount did not bring the Square order total to zero.' );

			return;
		}

		$paid = WQMS_Square_API::pay_order(
			$context['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'paidonline-pay', $square_id, $version ) ) ), 0, 45 ),
				'order_version'   => $version,
				'payment_ids'     => array(),
			)
		);

		WQMS_Debug_Log::write( 'mark_paid', 'mark_paid (all online): Square pay-order answer: ' . ( is_wp_error( $paid ) ? 'ERROR ' . self::describe_for_log( $paid ) : 'ok, order state ' . ( isset( $paid['order']['state'] ) ? $paid['order']['state'] : '-' ) ), $order );

		if ( is_wp_error( $paid ) ) {
			self::clear_credit( $context, $square_id, $version, $uid );
			$fail( self::describe_for_log( $paid ) );

			return;
		}

		$order->update_meta_data( '_wqms_sq_marked_paid', 'all-online' );

		if ( isset( $paid['order']['version'] ) ) {
			$order->update_meta_data( self::META_VERSION, (int) $paid['order']['version'] );
		}

		$order->save_meta_data();
		$order->add_order_note( __( 'Paid in full online. The Square order is now closed as paid (a 100% discount named "Paid in full online" stands for the payments already taken in Square).', 'woocommerce-square-multi-store' ) );
		self::track( sprintf( 'Order %d marked paid in Square (all payments online).', $order->get_id() ), 'info', 'catering_marked_paid', WQMS_Sync_Log::OUT, $square_id );
		WQMS_Debug_Log::write( 'mark_paid', 'mark_paid (all online): DONE.', $order );
	}

	/**
	 * Take the upfront-payment discount off a Square order again. Never throws.
	 *
	 * @param array  $context   Store context.
	 * @param string $square_id Square order ID.
	 * @param int    $version   Current order version.
	 * @param string $uid       Discount uid.
	 * @return void
	 */
	private static function clear_credit( array $context, $square_id, $version, $uid ) {
		WQMS_Square_API::update_order(
			$context['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'uncredit', $square_id, $version ) ) ), 0, 45 ),
				'order'           => array(
					'location_id' => $context['location_id'],
					'version'     => $version,
				),
				'fields_to_clear' => array( 'discounts[' . $uid . ']' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Linked orders: create the Square order first, then pay against it
	 * ------------------------------------------------------------------ */

	/**
	 * The idempotency key for a linked order. The attempt number moves on when an
	 * earlier ticket was cancelled, so a retry gets a fresh one.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $attempt Attempt number.
	 * @return string
	 */
	private static function link_idempotency_key( WC_Order $order, $attempt ) {
		return substr( hash( 'sha256', implode( '|', array( 'linked', $order->get_id(), $order->get_order_key(), (int) $attempt ) ) ), 0, 45 );
	}

	/**
	 * Create the Square order before the payment, so the payment can be made
	 * against it. Called from the gateway just before it contacts Square.
	 *
	 * Never throws and never blocks: it returns '' whenever the order cannot be
	 * created or does not come back with exactly the total about to be charged,
	 * and the gateway then pays as it always has. A ticket created but not used
	 * is cancelled again. Calls made here use a short timeout, so a slow Square
	 * cannot hold the buyer at checkout.
	 *
	 * @param WC_Order $order      Order.
	 * @param array    $store      Store record.
	 * @param string   $token      Seller access token.
	 * @param array    $connection The store's connection for the active environment.
	 * @return string Square order ID to pay against, or ''.
	 */
	public static function maybe_create_linked_order( WC_Order $order, array $store, $token, array $connection ) {
		try {
			if ( ! self::is_link_enabled() || ! self::is_syncable( $order ) ) {
				return '';
			}

			$existing = (string) $order->get_meta( self::META_ORDER_ID, true );

			if ( '' !== $existing ) {
				// A retry of the same order: reuse its ticket if it is still ours to pay against.
				$link_state = (string) $order->get_meta( self::META_LINK_STATE, true );

				if ( 'linked' === $link_state ) {
					return $existing;
				}

				// A catering order is paid in parts: the balance is paid against the same ticket as the deposit.
				if ( 'paid' === $link_state && WQMS_Catering::is_catering_order( $order ) && WQMS_Catering_Payment::remaining( $order ) > 0 ) {
					return $existing;
				}

				return '';
			}

			$location = (string) ( $connection['location_id'] ?? '' );

			if ( '' === $location ) {
				return '';
			}

			$context = array(
				'store'       => $store,
				'location_id' => $location,
				'token'       => (string) $token,
				'merchant_id' => (string) ( $connection['merchant_id'] ?? '' ),
			);

			WQMS_Square_Customers::resolve( $order, $context, self::CHECKOUT_TIMEOUT );

			$square_order = array();

			for ( $try = 0; $try < 2; $try++ ) {
				$attempt  = (int) $order->get_meta( self::META_LINK_ATTEMPT, true );
				$response = WQMS_Square_API::create_order(
					$context['token'],
					array(
						'idempotency_key' => self::link_idempotency_key( $order, $attempt ),
						'order'           => self::build_order_payload( $order, $location ),
					),
					self::CHECKOUT_TIMEOUT
				);

				if ( is_wp_error( $response ) ) {
					self::track( sprintf( 'Linked Square order for order %d not created; paying without it: %s', $order->get_id(), self::describe( $response ) ), 'warning', 'order_link_skipped', WQMS_Sync_Log::OUT );

					if ( '1' !== (string) $order->get_meta( '_wqms_link_note_sent', true ) ) {
						$order->update_meta_data( '_wqms_link_note_sent', '1' );
						$order->save_meta_data();
						$order->add_order_note(
							sprintf(
								/* translators: %s: Square's error. */
								__( 'The Square order could not be created before payment, so the payment was made without linking it: %s. If this mentions permissions, reconnect the store to Square.', 'woocommerce-square-multi-store' ),
								self::describe( $response )
							)
						);
					}

					return '';
				}

				$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();

				if ( empty( $square_order['id'] ) ) {
					return '';
				}

				if ( ! isset( $square_order['state'] ) || 'OPEN' === $square_order['state'] ) {
					break;
				}

				// An earlier ticket for this order was cancelled or completed: use a fresh one.
				$order->update_meta_data( self::META_LINK_ATTEMPT, $attempt + 1 );
				$order->save_meta_data();
				$square_order = array();
			}

			if ( empty( $square_order ) ) {
				return '';
			}

			$expected = WQMS::to_minor_units( $order->get_total(), $order->get_currency() );
			$returned = isset( $square_order['total_money']['amount'] ) ? (int) $square_order['total_money']['amount'] : -1;

			// The payment must equal the order exactly; otherwise Square would refuse it.
			if ( $returned !== $expected ) {
				self::cancel_square_order( $context, (string) $square_order['id'], isset( $square_order['version'] ) ? (int) $square_order['version'] : 0, self::CHECKOUT_TIMEOUT );
				self::track( sprintf( 'Linked Square order for order %d discarded: total %d does not match the payment %d.', $order->get_id(), $returned, $expected ), 'warning', 'order_link_discarded', WQMS_Sync_Log::OUT );
				$order->add_order_note( __( 'The Square order total differed from this order\'s total (usually tax rounding), so the payment was made without linking it to a Square order.', 'woocommerce-square-multi-store' ) );

				return '';
			}

			$fulfillment = self::get_pickup_fulfillment( $square_order );

			$order->update_meta_data( self::META_ORDER_ID, sanitize_text_field( (string) $square_order['id'] ) );
			$order->update_meta_data( self::META_VERSION, isset( $square_order['version'] ) ? (int) $square_order['version'] : 0 );
			$order->update_meta_data( self::META_FULFILLMENT, isset( $fulfillment['uid'] ) ? sanitize_text_field( (string) $fulfillment['uid'] ) : '' );
			$order->update_meta_data( self::META_STATE, isset( $fulfillment['state'] ) ? sanitize_text_field( (string) $fulfillment['state'] ) : 'PROPOSED' );
			$order->update_meta_data( self::META_SYNC_STATE, 'synced' );
			$order->update_meta_data( self::META_LINK_STATE, 'linked' );
			$order->delete_meta_data( self::META_SYNC_ERROR );
			$order->delete_meta_data( '_wqms_sync_notified' );
			$order->save_meta_data();

			self::track( sprintf( 'Linked Square order created for order %d, ready for payment.', $order->get_id() ), 'info', 'order_link_created', WQMS_Sync_Log::OUT, (string) $square_order['id'] );

			// If the payment never lands, the open ticket must not linger in the store's queue.
			self::enqueue( self::HOOK_RECONCILE, array( $order->get_id() ), self::RECONCILE_DELAY );

			return (string) $square_order['id'];
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Linked Square order for order %d failed unexpectedly; paying without it: %s', $order->get_id(), $e->getMessage() ), 'error', 'order_link_error', WQMS_Sync_Log::OUT );

			return '';
		}
	}

	/**
	 * Create a small Square order for one part payment of a catering order, to pay against.
	 *
	 * Square will not take a payment smaller than the order it is made against, so the deposit of
	 * a catering order cannot be paid against the full order. Left alone it shows up in Square as a
	 * nameless receipt ("x 1 $10.00", no customer). This order is made for the payment instead: one
	 * line for the amount being paid, with a note giving the website order, the order total, what is
	 * paid and what is left, the customer and every item. It has no pickup, so Square completes it
	 * when the payment lands and it never joins the store's queue of orders to prepare. The full
	 * order is still sent as before, once, when the order reaches Preparing.
	 *
	 * Never throws and never blocks: '' means pay without it.
	 *
	 * @param WC_Order $order        Catering order.
	 * @param array    $store        Store record.
	 * @param string   $token        Seller access token.
	 * @param array    $connection   The store's connection for the active environment.
	 * @param int      $amount_minor Amount about to be paid, in minor units.
	 * @return string Square order ID to pay against, or ''.
	 */
	public static function create_payment_order( WC_Order $order, array $store, $token, array $connection, $amount_minor ) {
		try {
			if ( ! self::catering_receipts_enabled() || ! self::is_syncable( $order ) || (int) $amount_minor <= 0 ) {
				return '';
			}

			$location = (string) ( $connection['location_id'] ?? '' );

			if ( '' === $location ) {
				return '';
			}

			$context = array(
				'store'       => $store,
				'location_id' => $location,
				'token'       => (string) $token,
				'merchant_id' => (string) ( $connection['merchant_id'] ?? '' ),
			);

			WQMS_Square_Customers::resolve( $order, $context, self::CHECKOUT_TIMEOUT );

			$payload  = self::build_payment_order_payload( $order, $location, (int) $amount_minor );
			$response = WQMS_Square_API::create_order(
				(string) $token,
				array(
					// Same request, same order; a changed request (amount, note) is a new one.
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'payorder', $order->get_id(), wp_json_encode( $payload ) ) ) ), 0, 45 ),
					'order'           => $payload,
				),
				self::CHECKOUT_TIMEOUT
			);

			if ( is_wp_error( $response ) ) {
				self::track( sprintf( 'Square order for the catering payment of order %d not created; paying without it: %s', $order->get_id(), self::describe( $response ) ), 'warning', 'payment_order_skipped', WQMS_Sync_Log::OUT );

				return '';
			}

			$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();

			if ( empty( $square_order['id'] ) ) {
				return '';
			}

			$square_id = sanitize_text_field( (string) $square_order['id'] );
			$returned  = isset( $square_order['total_money']['amount'] ) ? (int) $square_order['total_money']['amount'] : -1;

			// It has to be exactly the payment, and still open, or Square would refuse the payment.
			if ( $returned !== (int) $amount_minor || ( isset( $square_order['state'] ) && 'OPEN' !== $square_order['state'] ) ) {
				self::cancel_payment_order( (string) $token, $location, $square_id );

				return '';
			}

			// For support: which Square order belongs to which payment of this order.
			$list   = $order->get_meta( '_wqms_payment_square_orders', true );
			$list   = is_array( $list ) ? $list : array();
			$list[] = array(
				'square_order_id' => $square_id,
				'amount'          => (int) $amount_minor,
				'time'            => time(),
			);
			$order->update_meta_data( '_wqms_payment_square_orders', $list );
			$order->save_meta_data();

			// So support can find it in Square: the order made for this payment, which carries the payment's receipt.
			$order->add_order_note(
				sprintf(
					/* translators: 1: Square order ID, 2: payment amount. */
					__( 'Square receipt order created for this payment of %2$s (Square order %1$s). Square makes the receipt number on it when the payment is taken.', 'woocommerce-square-multi-store' ),
					$square_id,
					wp_strip_all_tags( wc_price( (float) WQMS::from_minor_units( (int) $amount_minor, strtoupper( $order->get_currency() ) ) ) )
				)
			);

			self::track( sprintf( 'Square order created for a catering payment of order %d.', $order->get_id() ), 'info', 'payment_order_created', WQMS_Sync_Log::OUT, $square_id );

			return $square_id;
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Square order for the catering payment of order %d failed unexpectedly; paying without it: %s', $order->get_id(), $e->getMessage() ), 'error', 'payment_order_error', WQMS_Sync_Log::OUT );

			return '';
		}
	}

	/**
	 * Move a paid payment order's pickup to Picked Up, so Square completes the order and it does not
	 * wait in the store's queue. Done in this request; if a step fails it is retried in the background.
	 * Never throws.
	 *
	 * @param WC_Order $order     Catering order.
	 * @param string   $square_id Square order ID of the payment order.
	 * @return void
	 */
	public static function complete_payment_order( WC_Order $order, $square_id ) {
		self::run_complete_payment_order( $order->get_id(), (string) $square_id, 1 );
	}

	/**
	 * Job: step a payment order's pickup through to Picked Up.
	 *
	 * @param int    $order_id  Website order ID.
	 * @param string $square_id Square order ID of the payment order.
	 * @param int    $attempt   Attempt number.
	 * @return void
	 */
	public static function run_complete_payment_order( $order_id, $square_id, $attempt = 1 ) {
		$attempt = max( 1, (int) $attempt );

		try {
			$order = wc_get_order( (int) $order_id );

			if ( ! $order instanceof WC_Order || '' === (string) $square_id ) {
				return;
			}

			$context = self::get_context( $order );

			if ( is_wp_error( $context ) ) {
				self::retry_complete_payment_order( $order, (string) $square_id, $attempt, self::describe( $context ) );

				return;
			}

			$response = WQMS_Square_API::get_order( $context['token'], (string) $square_id, self::CHECKOUT_TIMEOUT );

			if ( is_wp_error( $response ) ) {
				self::retry_complete_payment_order( $order, (string) $square_id, $attempt, self::describe( $response ) );

				return;
			}

			$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();

			if ( isset( $square_order['state'] ) && 'OPEN' !== $square_order['state'] ) {
				return; // Already completed (or cancelled): nothing to do.
			}

			$fulfillment = self::get_pickup_fulfillment( $square_order );
			$current     = isset( $fulfillment['state'] ) ? (string) $fulfillment['state'] : '';

			if ( empty( $fulfillment['uid'] ) || ! isset( self::STATE_RANK[ $current ] ) ) {
				return;
			}

			$version = isset( $square_order['version'] ) ? (int) $square_order['version'] : 0;
			$uid     = (string) $fulfillment['uid'];
			$steps   = array_keys(
				array_filter(
					self::STATE_RANK,
					static function ( $rank ) use ( $current ) {
						return $rank > self::STATE_RANK[ $current ];
					}
				)
			);

			foreach ( $steps as $step ) {
				$update = WQMS_Square_API::update_order(
					$context['token'],
					(string) $square_id,
					array(
						'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'payorder-step', $square_id, $version, $step ) ) ), 0, 45 ),
						'order'           => array(
							'location_id'  => $context['location_id'],
							'version'      => $version,
							'fulfillments' => array(
								array(
									'uid'   => $uid,
									'state' => $step,
								),
							),
						),
					),
					self::CHECKOUT_TIMEOUT
				);

				if ( is_wp_error( $update ) ) {
					self::retry_complete_payment_order( $order, (string) $square_id, $attempt, self::describe( $update ) );

					return;
				}

				$updated = isset( $update['order'] ) && is_array( $update['order'] ) ? $update['order'] : array();
				$version = isset( $updated['version'] ) ? (int) $updated['version'] : $version + 1;
			}
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Finishing the Square payment order %s failed unexpectedly: %s', $square_id, $e->getMessage() ), 'error', 'payment_order_finish_error', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * Try again later to finish a payment order, a few times.
	 *
	 * @param WC_Order $order     Website order.
	 * @param string   $square_id Square order ID.
	 * @param int      $attempt   The attempt that failed.
	 * @param string   $reason    Why.
	 * @return void
	 */
	private static function retry_complete_payment_order( WC_Order $order, $square_id, $attempt, $reason ) {
		self::track( sprintf( 'Could not finish the Square payment order %s for order %d (attempt %d): %s', $square_id, $order->get_id(), $attempt, $reason ), 'warning', 'payment_order_finish_failed', WQMS_Sync_Log::OUT, $square_id );

		if ( $attempt < 4 ) {
			self::enqueue( self::HOOK_PAYORDER, array( $order->get_id(), $square_id, $attempt + 1 ), 60 * $attempt );
		}
	}

	/**
	 * Cancel a payment order that was not used (the card was declined, or Square refused it). Never throws.
	 *
	 * @param string $token     Seller access token.
	 * @param string $location  Square location ID.
	 * @param string $square_id Square order ID.
	 * @return void
	 */
	public static function cancel_payment_order( $token, $location, $square_id ) {
		try {
			if ( '' === (string) $square_id ) {
				return;
			}

			$fetched = WQMS_Square_API::get_order( (string) $token, (string) $square_id, self::CHECKOUT_TIMEOUT );
			$version = ! is_wp_error( $fetched ) && isset( $fetched['order']['version'] ) ? (int) $fetched['order']['version'] : 0;

			self::cancel_square_order( array( 'token' => (string) $token, 'location_id' => (string) $location ), (string) $square_id, $version, self::CHECKOUT_TIMEOUT );
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Could not cancel an unused Square payment order: %s', $e->getMessage() ), 'error', 'payment_order_cancel_failed', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * The body of the Square order made for one part payment of a catering order.
	 *
	 * @param WC_Order $order        Catering order.
	 * @param string   $location_id  Square location ID.
	 * @param int      $amount_minor Amount being paid, in minor units.
	 * @return array
	 */
	public static function build_payment_order_payload( WC_Order $order, $location_id, $amount_minor ) {
		$currency = strtoupper( $order->get_currency() );
		$number   = (string) $order->get_order_number();
		$ref      = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		$amount   = (float) WQMS::from_minor_units( (int) $amount_minor, $currency );
		$total    = (float) $order->get_total();
		$paid     = WQMS_Catering_Payment::paid_total( $order ) + $amount; // This payment included.
		$left     = max( 0.0, round( $total - $paid, wc_get_price_decimals() ) );
		$upfront  = WQMS_Catering_Payment::due_is_deposit( $order );
		$final    = ! $upfront && $left <= 0; // This payment clears the balance: the order is paid in full.
		$whole    = $upfront && $left <= 0; // The first payment is the whole order (an order under the upfront threshold).
		$label    = $whole ? 'PAYMENT IN FULL' : ( $upfront ? 'UPFRONT PAYMENT' : ( $final ? 'BALANCE PAYMENT, PAID IN FULL' : 'BALANCE PAYMENT' ) );
		$money    = static function ( $value ) use ( $currency ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( (float) $value, array( 'currency' => $currency ) ) ), ENT_QUOTES, 'UTF-8' );
		};

		$name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$items = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$text = (float) $item->get_quantity() . ' x ' . $item->get_name();
			$meta = trim( wp_strip_all_tags( wc_display_item_meta( $item, array( 'echo' => false, 'before' => '', 'after' => '', 'separator' => ', ', 'label_before' => '', 'label_after' => ': ' ) ) ) );

			$items[] = '' !== $meta ? $text . ' (' . $meta . ')' : $text;
		}

		$parts = array(
			sprintf(
				'%1$s of %2$s for CATERING ORDER #%3$s. WooCommerce order ID: %4$d%5$s.',
				$label,
				$money( $amount ),
				$number,
				$order->get_id(),
				'' !== $ref ? ', catering reference ' . $ref : ''
			),
			sprintf(
				'Order total %1$s (includes GST %2$s). Paid so far %3$s. %4$s',
				$money( $total ),
				$money( (float) $order->get_total_tax() ),
				$money( $paid ),
				$left > 0 ? sprintf( 'Remaining %s.', $money( $left ) ) : 'Paid in full.'
			),
			'Customer: ' . implode( ', ', array_filter( array( $name, $order->get_billing_phone(), $order->get_billing_email() ) ) ) . '.',
			'Items: ' . implode( '; ', $items ) . '.',
		);

		$note = implode( ' ', $parts );

		if ( mb_strlen( $note ) > 500 ) {
			$note = mb_substr( $note, 0, 499 ) . '…'; // The items are last, so they are what is cut.
		}

		$kind      = $upfront ? 'UPFRONT' : 'BALANCE';
		$ticket    = $whole ? 'PAID IN FULL' : ( $upfront ? 'UPFRONT' : ( $final ? 'PAID IN FULL' : 'BALANCE' ) );
		$percent   = $total > 0 ? (int) round( $amount / $total * 100 ) : 0;
		$line_name = $whole
			? sprintf( 'Catering order #%s: payment in full', $number )
			: ( $upfront
			? sprintf( 'Catering order #%1$s: upfront payment (%2$d%% of the order)', $number, $percent )
			: ( $final ? sprintf( 'Catering order #%s: balance payment, paid in full', $number ) : sprintf( 'Catering order #%s: balance payment', $number ) ) );

		$payload = array(
			'location_id'  => $location_id,
			'reference_id' => mb_substr( $number . '-' . $kind, 0, 40 ),
			'ticket_name'  => mb_substr( '[CATERING] #' . $number . ' ' . $ticket, 0, 30 ),
			'source'       => array(
				'name' => mb_substr( (string) apply_filters( 'wqms_square_order_source', self::SOURCE_NAME, $order ), 0, 255 ),
			),
			'line_items'   => array(
				array(
					'name'             => mb_substr( $line_name, 0, 512 ),
					'quantity'         => '1',
					'base_price_money' => array(
						'amount'   => (int) $amount_minor,
						'currency' => $currency,
					),
					'note'             => $note,
				),
			),
			'metadata'     => array_filter(
				array(
					'wqms_order_id'          => (string) $order->get_id(),
					'wqms_order_number'      => $number,
					'wqms_order_type'        => 'catering_payment',
					'wqms_payment_kind'      => strtolower( $kind ),
					'wqms_catering_ref'      => $ref,
					'wqms_order_total'       => (string) $total,
					'wqms_paid_after_this'   => (string) $paid,
					'wqms_remaining_after'   => (string) $left,
					'wqms_store_id'          => (string) $order->get_meta( '_wqms_store_id', true ),
				),
				'strlen'
			),
		);

		// The payment already includes GST (the catering prices are GST-inclusive), so it is an inclusive tax: Square's total
		// stays exactly the payment and its receipt shows the GST included, at the order's own rate and label.
		$gst = self::inclusive_taxes( $order );

		if ( $gst ) {
			$payload['taxes'] = $gst;
		}

		// A pickup for the customer, as on every other order, so Square shows their name, phone and email at the
		// top instead of "Receipt #...". It is moved to Picked Up as soon as the payment is in
		// (complete_payment_order()), so it does not stay in the store's queue.
		$test        = '' !== (string) $order->get_meta( WQMS_Test_Mode::ORDER_META, true );
		$fulfillment = self::build_fulfillment( $order, $test, true, false ); // Not scheduled: it is picked up as soon as the payment is in.

		$fulfillment['pickup_details']['note'] = $note;
		$payload['fulfillments']               = array( $fulfillment );

		$customer_id = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );

		if ( '' !== $customer_id ) {
			$payload['customer_id'] = $customer_id;
		}

		/**
		 * Filter the Square order made for a part payment of a catering order.
		 *
		 * @param array    $payload Square order object.
		 * @param WC_Order $order   Catering order.
		 */
		return (array) apply_filters( 'wqms_square_payment_order_payload', $payload, $order );
	}

	/**
	 * The order's tax rates as Square taxes that are already inside the price, for a receipt order.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array[] Square tax objects (INCLUSIVE, whole order); empty when the order has no tax.
	 */
	private static function inclusive_taxes( WC_Order $order ) {
		$taxable = max( 0.0, (float) $order->get_subtotal() - (float) $order->get_total_discount( true ) );
		$taxes   = array();

		foreach ( $order->get_items( 'tax' ) as $index => $tax ) {
			$percent = method_exists( $tax, 'get_rate_percent' ) ? $tax->get_rate_percent() : null;
			$amount  = (float) $tax->get_tax_total() + (float) $tax->get_shipping_tax_total();

			if ( ( null === $percent || (float) $percent <= 0 ) && $taxable > 0 ) {
				$percent = $amount / $taxable * 100;
			}

			if ( null === $percent || (float) $percent <= 0 ) {
				continue;
			}

			$taxes[] = array(
				'uid'        => 'wqms-gst-' . $index,
				'name'       => mb_substr( $tax->get_label() ? $tax->get_label() : __( 'GST', 'woocommerce-square-multi-store' ), 0, 255 ),
				'percentage' => rtrim( rtrim( number_format( (float) $percent, 5, '.', '' ), '0' ), '.' ),
				'type'       => 'INCLUSIVE',
				'scope'      => 'ORDER',
			);
		}

		return $taxes;
	}

	/**
	 * Whether Square refused a request as malformed (HTTP 400 or 422, an invalid-request
	 * error), as opposed to a card being declined. Used only for a catering deposit paid
	 * against its order: if Square will not take a part payment against the order, the
	 * deposit is paid on its own instead. A card decline is never treated this way.
	 *
	 * @param WP_Error $error Error from the API client.
	 * @return bool
	 */
	public static function is_invalid_request( $error ) {
		$data   = is_wp_error( $error ) ? $error->get_error_data() : array();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;

		if ( ! in_array( $status, array( 400, 422 ), true ) ) {
			return false;
		}

		$entries = WQMS_Square_API::get_error_entries( $error );

		if ( ! $entries ) {
			return false;
		}

		foreach ( $entries as $entry ) {
			if ( 'INVALID_REQUEST_ERROR' !== ( $entry['category'] ?? '' ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether Square refused a payment because of the order it was made against.
	 *
	 * Only a definite refusal counts. A timeout or a server error says nothing about
	 * whether the card was charged, so it is never treated as a reason to pay again.
	 *
	 * @param WP_Error $error Error from the API client.
	 * @return bool
	 */
	public static function is_order_rejection( $error ) {
		$data   = is_wp_error( $error ) ? $error->get_error_data() : array();
		$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;

		if ( ! in_array( $status, array( 400, 404, 422 ), true ) ) {
			return false;
		}

		foreach ( WQMS_Square_API::get_error_entries( $error ) as $entry ) {
			if ( false !== stripos( $entry['field'] . ' ' . $entry['code'] . ' ' . $entry['detail'], 'order' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Cancel a Square order that is not going to be used, and forget it here, so
	 * the ordinary post-payment ticket can still be made. Never throws.
	 *
	 * @param WC_Order $order    Order.
	 * @param string   $token    Seller access token.
	 * @param string   $location Square location ID.
	 * @return void
	 */
	public static function abandon_linked_order( WC_Order $order, $token, $location ) {
		try {
			$square_id = (string) $order->get_meta( self::META_ORDER_ID, true );

			if ( '' === $square_id || 'linked' !== (string) $order->get_meta( self::META_LINK_STATE, true ) ) {
				return;
			}

			$fetched = WQMS_Square_API::get_order( $token, $square_id, self::CHECKOUT_TIMEOUT );
			$version = ! is_wp_error( $fetched ) && isset( $fetched['order']['version'] ) ? (int) $fetched['order']['version'] : 0;

			self::cancel_square_order( array( 'token' => $token, 'location_id' => $location ), $square_id, $version, self::CHECKOUT_TIMEOUT );
			self::forget_square_order( $order, 'abandoned' );
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Could not cancel the unused Square order for order %d: %s', $order->get_id(), $e->getMessage() ), 'error', 'order_link_cancel_failed', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * Cancel an order in Square. Best effort: a failure is logged, not raised.
	 *
	 * @param array    $context   Needs token and location_id.
	 * @param string   $square_id Square order ID.
	 * @param int      $version   Order version.
	 * @param int|null $timeout   Seconds.
	 * @return bool
	 */
	public static function cancel_square_order( array $context, $square_id, $version, $timeout = null ) {
		if ( '' === $square_id || $version < 1 ) {
			return false;
		}

		$response = WQMS_Square_API::update_order(
			$context['token'],
			$square_id,
			array(
				'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'cancel', $square_id, $version ) ) ), 0, 45 ),
				'order'           => array(
					'location_id' => $context['location_id'],
					'version'     => $version,
					'state'       => 'CANCELED',
				),
			),
			$timeout
		);

		return ! is_wp_error( $response );
	}

	/**
	 * Drop the stored Square order from an order, so a ticket can be made afresh.
	 *
	 * @param WC_Order $order  Order.
	 * @param string   $reason Link state to record.
	 * @return void
	 */
	private static function forget_square_order( WC_Order $order, $reason ) {
		foreach ( array( self::META_ORDER_ID, self::META_VERSION, self::META_FULFILLMENT, self::META_STATE ) as $key ) {
			$order->delete_meta_data( $key );
		}

		$order->update_meta_data( self::META_LINK_STATE, $reason );
		$order->update_meta_data( self::META_SYNC_STATE, 'pending' );
		$order->update_meta_data( self::META_LINK_ATTEMPT, (int) $order->get_meta( self::META_LINK_ATTEMPT, true ) + 1 );
		$order->save_meta_data();
	}

	/**
	 * Job: a linked order that was never paid is cancelled in Square. Never throws.
	 *
	 * A Square order that already has a payment on it is never cancelled, whatever
	 * this site knows: that is a paid order the website simply has not heard about.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function run_reconcile( $order_id ) {
		try {
			$order = wc_get_order( (int) $order_id );

			if ( ! $order instanceof WC_Order || ! self::is_synced( $order ) || 'linked' !== (string) $order->get_meta( self::META_LINK_STATE, true ) ) {
				return;
			}

			$status = (string) $order->get_meta( '_wqms_payment_status', true );

			if ( $order->is_paid() || in_array( $status, array( 'APPROVED', 'PENDING', 'COMPLETED' ), true ) ) {
				$order->update_meta_data( self::META_LINK_STATE, 'paid' );
				$order->save_meta_data();

				return;
			}

			$context = self::get_context( $order );

			if ( is_wp_error( $context ) ) {
				return;
			}

			$square_id = (string) $order->get_meta( self::META_ORDER_ID, true );
			$response  = WQMS_Square_API::get_order( $context['token'], $square_id );

			if ( is_wp_error( $response ) || empty( $response['order'] ) ) {
				self::enqueue( self::HOOK_RECONCILE, array( (int) $order_id ), 3600 );

				return;
			}

			$square_order = $response['order'];

			if ( ! empty( $square_order['tenders'] ) ) {
				return; // Paid in Square. Leave it for the payment webhook to tell the site.
			}

			if ( self::cancel_square_order( $context, $square_id, (int) ( $square_order['version'] ?? 0 ) ) ) {
				self::forget_square_order( $order, 'cancelled' );
				$order->add_order_note( __( 'The payment was not completed, so the unused Square order was cancelled.', 'woocommerce-square-multi-store' ) );
			}
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Reconciling the Square order for order %d failed: %s', (int) $order_id, $e->getMessage() ), 'error', 'order_reconcile_error', WQMS_Sync_Log::OUT );
		}
	}

	/* ---------------------------------------------------------------------
	 * WooCommerce -> Square: status
	 * ------------------------------------------------------------------ */

	/**
	 * Queue a fulfilment update when staff mark an order Prepared or Picked Up here.
	 *
	 * Cancellations, refunds and the starting Preparing status are not sent.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public static function maybe_queue_status_push( $order_id, $from, $to, $order = null ) {
		try {
			unset( $from );

			if ( self::$applying || ! self::is_enabled() ) {
				return;
			}

			$order  = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
			$target = self::target_for_status( $to );

			if ( '' === $target || ! self::is_synced( $order ) || (string) $order->get_meta( self::META_STATE, true ) === $target ) {
				return;
			}

			self::enqueue( self::HOOK_STATUS, array( (int) $order_id, 1 ) );
		} catch ( Throwable $e ) {
			self::track( 'Square status sync could not be queued: ' . $e->getMessage(), 'error', 'status_queue_failed', WQMS_Sync_Log::OUT );
		}
	}

	/**
	 * The Square fulfilment state a WooCommerce status is pushed as.
	 *
	 * @param string $status Status slug, without `wc-`.
	 * @return string Empty when the status is not pushed.
	 */
	private static function target_for_status( $status ) {
		if ( WQMS_Order_Status::PREPARED === $status ) {
			return 'PREPARED';
		}

		return 'completed' === $status ? 'COMPLETED' : '';
	}

	/**
	 * Job: move the Square fulfilment forward to match this order. Never throws.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	public static function run_status_push( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! self::lock( 'order_' . $order_id ) ) {
			self::enqueue( self::HOOK_STATUS, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_status_push( $order_id, $attempt );
		} catch ( Throwable $e ) {
			self::track( sprintf( 'Square status sync for order %d hit an unexpected error: %s', $order_id, $e->getMessage() ), 'error', 'status_push_error', WQMS_Sync_Log::OUT );
		}

		self::unlock( 'order_' . $order_id );
	}

	/**
	 * Advance the Square fulfilment, one legal step at a time.
	 *
	 * Square only allows PROPOSED -> RESERVED -> PREPARED -> COMPLETED, so a jump
	 * is made as the steps in between. It never moves a ticket backwards.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_status_push( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! self::is_enabled() || ! self::is_synced( $order ) ) {
			return;
		}

		$target = self::target_for_status( $order->get_status() );

		if ( '' === $target ) {
			return;
		}

		$context = self::get_context( $order );

		if ( is_wp_error( $context ) ) {
			self::handle_failure( $order, self::HOOK_STATUS, $attempt, $context, 'status' );

			return;
		}

		$square_id = (string) $order->get_meta( self::META_ORDER_ID, true );
		$response  = WQMS_Square_API::get_order( $context['token'], $square_id );

		if ( is_wp_error( $response ) ) {
			self::handle_failure( $order, self::HOOK_STATUS, $attempt, $response, 'status' );

			return;
		}

		$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();
		$fulfillment  = self::get_pickup_fulfillment( $square_order );
		$current      = isset( $fulfillment['state'] ) ? (string) $fulfillment['state'] : '';

		if ( ! isset( self::STATE_RANK[ $current ] ) || empty( $fulfillment['uid'] ) ) {
			// Cancelled or failed in Square, or no fulfilment: nothing to advance.
			return;
		}

		$version = isset( $square_order['version'] ) ? (int) $square_order['version'] : 0;
		$uid     = (string) $fulfillment['uid'];
		$steps   = array_keys( array_filter( self::STATE_RANK, static function ( $rank ) use ( $current, $target ) {
			return $rank > self::STATE_RANK[ $current ] && $rank <= self::STATE_RANK[ $target ];
		} ) );

		foreach ( $steps as $step ) {
			$update = WQMS_Square_API::update_order(
				$context['token'],
				$square_id,
				array(
					'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'status', $square_id, $version, $step ) ) ), 0, 45 ),
					'order'           => array(
						'location_id'  => $context['location_id'],
						'version'      => $version,
						'fulfillments' => array(
							array(
								'uid'   => $uid,
								'state' => $step,
							),
						),
					),
				)
			);

			if ( is_wp_error( $update ) ) {
				self::handle_failure( $order, self::HOOK_STATUS, $attempt, $update, 'status' );

				return;
			}

			$updated = isset( $update['order'] ) && is_array( $update['order'] ) ? $update['order'] : array();
			$version = isset( $updated['version'] ) ? (int) $updated['version'] : $version + 1;
			$current = $step;

			// Remember what we did, so Square's webhook for it is recognised as an echo.
			$order->update_meta_data( self::META_VERSION, $version );
			$order->update_meta_data( self::META_STATE, $step );
			$order->save_meta_data();
		}

		self::track( sprintf( 'Status sent to Square for order %d: %s.', $order->get_id(), $target ), 'info', 'status_pushed', WQMS_Sync_Log::OUT, $square_id );

		$order->add_order_note(
			sprintf(
				/* translators: %s: Square fulfilment state. */
				__( 'Square ticket marked %s.', 'woocommerce-square-multi-store' ),
				strtolower( $current )
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Square -> WooCommerce
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the timed check of Square is switched on.
	 *
	 * @return bool
	 */
	public static function is_poll_enabled() {
		return self::is_enabled() && 'yes' === WQMS::get_setting( self::SETTING_POLL, 'no' );
	}

	/**
	 * Make sure the next timed check is queued. Cheap: looked at once every few minutes.
	 *
	 * @return void
	 */
	public static function ensure_poll_scheduled() {
		if ( ! self::is_poll_enabled() || ! function_exists( 'as_has_scheduled_action' ) || false !== get_transient( 'wqms_poll_checked' ) ) {
			return;
		}

		set_transient( 'wqms_poll_checked', 1, 300 );

		if ( ! as_has_scheduled_action( self::HOOK_POLL, array(), self::GROUP ) ) {
			as_schedule_single_action( time() + 30, self::HOOK_POLL, array(), self::GROUP );
		}
	}

	/**
	 * Job: queue a read of every recent open order's Square order, then queue the next
	 * check. Reading is harmless: a version already applied is skipped. Never throws.
	 *
	 * @return void
	 */
	public static function run_poll() {
		try {
			if ( self::is_poll_enabled() ) {
				$orders = wc_get_orders(
					array(
						'limit'        => self::POLL_BATCH,
						'status'       => array( 'processing', WQMS_Order_Status::PREPARED ),
						'orderby'      => 'date',
						'order'        => 'DESC',
						'date_created' => '>' . ( time() - self::POLL_DAYS * DAY_IN_SECONDS ),
						'meta_key'     => self::META_ORDER_ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_compare' => 'EXISTS',
					)
				);

				foreach ( $orders as $order ) {
					if ( ! $order instanceof WC_Order || WQMS::order_environment_mismatch( $order ) ) {
						continue;
					}

					// An order that already stopped (blocked or failed) cannot be fixed by asking Square again
					// every two minutes. It stays out of the timed check until "Sync order to Square" is used.
					if ( in_array( (string) $order->get_meta( self::META_SYNC_STATE, true ), array( 'blocked', 'failed' ), true ) ) {
						continue;
					}

					$args = array( $order->get_id(), 1 );

					if ( ! function_exists( 'as_has_scheduled_action' ) || ! as_has_scheduled_action( self::HOOK_PULL, $args, self::GROUP ) ) {
						self::enqueue( self::HOOK_PULL, $args );
					}
				}
			}
		} catch ( Throwable $e ) {
			self::track( 'The timed check of Square failed: ' . $e->getMessage(), 'error', 'poll_error', WQMS_Sync_Log::IN );
		}

		// Keep the cycle going whatever happened above.
		if ( self::is_poll_enabled() && function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + self::POLL_INTERVAL, self::HOOK_POLL, array(), self::GROUP );
		}
	}

	/**
	 * Handle an `order.*` webhook: find the order and queue a pull. Never throws.
	 *
	 * Only the order's ID is taken from the event. Its state is re-read from
	 * Square by the job, so a forged or stale payload cannot set anything.
	 *
	 * @param array  $object      The event's `data.object`.
	 * @param string $merchant_id Merchant ID from the event.
	 * @return void
	 */
	public static function handle_order_event( array $object, $merchant_id ) {
		try {
			if ( ! self::is_enabled() ) {
				return;
			}

			$square_id = '';

			foreach ( array( 'order_updated', 'order_fulfillment_updated', 'order_created' ) as $key ) {
				if ( isset( $object[ $key ]['order_id'] ) ) {
					$square_id = sanitize_text_field( (string) $object[ $key ]['order_id'] );
					break;
				}
			}

			$order = self::find_order( $square_id );

			if ( ! $order ) {
				// A till order, or one of the receipt orders made for a catering payment: nothing here to update.
				WQMS_Debug_Log::write( 'webhook_unmatched', sprintf( 'A Square order event for %s matched no website order, so it was ignored.', '' !== $square_id ? $square_id : '(no order id in the event)' ) );

				return;
			}

			$recorded = (string) $order->get_meta( '_wqms_square_merchant_id', true );

			if ( '' !== $recorded && '' !== $merchant_id && $recorded !== $merchant_id ) {
				self::track( sprintf( 'Ignored an order event for order %d: the event merchant does not match.', $order->get_id() ), 'warning', 'webhook_ignored', WQMS_Sync_Log::IN );

				return;
			}

			if ( WQMS::order_environment_mismatch( $order ) ) {
				self::track( sprintf( 'Ignored an order event for order %d: it was paid in a different Square environment.', $order->get_id() ), 'warning', 'webhook_ignored', WQMS_Sync_Log::IN );

				return;
			}

			self::track( sprintf( 'Order event received for order %d; reading it from Square.', $order->get_id() ), 'info', 'webhook_received', WQMS_Sync_Log::IN, $square_id );

			// Applied now, in this request. Queued as a background job it waited for Action Scheduler's
			// runner, which on a quiet site can be a long time away, so a status changed in Square did not
			// reach the website. run_pull() takes the per-order lock (and queues itself if it is held)
			// and skips a version already applied, so running it twice does no harm.
			self::run_pull( $order->get_id(), 1 );
		} catch ( Throwable $e ) {
			self::track( 'A Square order event could not be handled: ' . $e->getMessage(), 'error', 'webhook_error', WQMS_Sync_Log::IN );
		}
	}

	/**
	 * The WooCommerce order for a Square order ID.
	 *
	 * @param string $square_id Square order ID.
	 * @return WC_Order|null
	 */
	private static function find_order( $square_id ) {
		if ( '' === $square_id ) {
			return null;
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'status'     => 'any',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::META_ORDER_ID,
						'value'   => $square_id,
						'compare' => '=',
					),
				),
			)
		);

		return ! empty( $orders ) && $orders[0] instanceof WC_Order ? $orders[0] : null;
	}

	/**
	 * Job: read the order from Square and apply what changed. Never throws.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	public static function run_pull( $order_id, $attempt = 1 ) {
		$order_id = (int) $order_id;
		$attempt  = max( 1, (int) $attempt );

		if ( ! self::lock( 'order_' . $order_id ) ) {
			self::enqueue( self::HOOK_PULL, array( $order_id, $attempt ), 30 );

			return;
		}

		try {
			self::do_pull( $order_id, $attempt );
		} catch ( Throwable $e ) {
			self::$applying = false;
			self::track( sprintf( 'Applying a Square update to order %d hit an unexpected error: %s', $order_id, $e->getMessage() ), 'error', 'order_pull_error', WQMS_Sync_Log::IN );
		}

		self::unlock( 'order_' . $order_id );
	}

	/**
	 * Fetch and apply.
	 *
	 * @param int $order_id Order ID.
	 * @param int $attempt  Attempt number.
	 * @return void
	 */
	private static function do_pull( $order_id, $attempt ) {
		$order = wc_get_order( $order_id );

		if ( ! self::is_enabled() || ! self::is_synced( $order ) ) {
			return;
		}

		$context = self::get_context( $order );

		if ( is_wp_error( $context ) ) {
			self::handle_failure( $order, self::HOOK_PULL, $attempt, $context, 'update' );

			return;
		}

		$response = WQMS_Square_API::get_order( $context['token'], (string) $order->get_meta( self::META_ORDER_ID, true ) );

		if ( is_wp_error( $response ) ) {
			self::handle_failure( $order, self::HOOK_PULL, $attempt, $response, 'update' );

			return;
		}

		// Square answered, so whatever stopped this order has been fixed: clear the stopped state so the
		// timed check follows the order again, and a future problem is reported afresh.
		if ( in_array( (string) $order->get_meta( self::META_SYNC_STATE, true ), array( 'blocked', 'failed', 'retrying' ), true ) ) {
			$order->update_meta_data( self::META_SYNC_STATE, 'synced' );
			$order->delete_meta_data( self::META_SYNC_ERROR );
			$order->delete_meta_data( '_wqms_sync_notified' );
			$order->save_meta_data();
		}

		$square_order = isset( $response['order'] ) && is_array( $response['order'] ) ? $response['order'] : array();
		$version      = isset( $square_order['version'] ) ? (int) $square_order['version'] : 0;

		// A version we have already applied (or sent ourselves) is an echo or a stale event.
		if ( $version && $version <= (int) $order->get_meta( self::META_VERSION, true ) ) {
			WQMS_Debug_Log::write( 'pull_stale', sprintf( 'Square order version %d is not newer than the one already applied (%d): nothing to do.', $version, (int) $order->get_meta( self::META_VERSION, true ) ), $order );

			return;
		}

		self::apply_square_order( $order, $square_order );
		self::track( sprintf( 'Square update applied to order %d (version %d).', $order->get_id(), $version ), 'info', 'order_pull_applied', WQMS_Sync_Log::IN, (string) $order->get_meta( self::META_ORDER_ID, true ) );

		if ( $version ) {
			$order->update_meta_data( self::META_VERSION, $version );
			$order->save_meta_data();
		}
	}

	/**
	 * Apply a Square order's fulfilment state and preparing time to the order.
	 *
	 * @param WC_Order $order        Order.
	 * @param array    $square_order Square order object.
	 * @return void
	 */
	public static function apply_square_order( WC_Order $order, array $square_order ) {
		$fulfillment = self::get_pickup_fulfillment( $square_order );
		$f_state     = isset( $fulfillment['state'] ) ? (string) $fulfillment['state'] : '';
		$o_state     = isset( $square_order['state'] ) ? (string) $square_order['state'] : '';
		$cancelled   = 'CANCELED' === $o_state || 'CANCELED' === $f_state;

		/**
		 * Fires before a Square order's state is applied to a website order, so a payment the store took in
		 * Square can be recorded first and the status change that follows already sees the order as paid.
		 *
		 * @param WC_Order $order        Website order.
		 * @param array    $square_order Square order object, as read from Square.
		 */
		do_action( 'wqms_square_order_before_apply', $order, $square_order );

		self::$applying = true;

		try {
			if ( $cancelled ) {
				self::apply_cancellation( $order );
			} else {
				self::apply_active_state( $order, $f_state );
			}

			if ( '' !== $f_state ) {
				$order->update_meta_data( self::META_STATE, $f_state );
				$order->save_meta_data();
			}
		} finally {
			self::$applying = false;
		}

		/**
		 * Fires after a Square order's state has been applied to a website order.
		 *
		 * @param WC_Order $order        Website order.
		 * @param array    $square_order Square order object, as read from Square.
		 */
		do_action( 'wqms_square_order_applied', $order, $square_order );
	}

	/**
	 * Mirror a cancellation made in Square. The payment is never touched.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function apply_cancellation( WC_Order $order ) {
		$status = $order->get_status();

		if ( in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
			return;
		}

		$order->update_meta_data( self::META_PRE_CANCEL, $status );
		$order->update_meta_data( self::META_CANCELLED, '1' );
		$order->save_meta_data();

		$order->update_status(
			'cancelled',
			__( 'Order cancelled in Square. The payment has NOT been refunded; refund it manually if it is due.', 'woocommerce-square-multi-store' )
		);
	}

	/**
	 * Apply a live (not cancelled) Square state, moving forward only.
	 *
	 * The one exception is an order that Square cancelled and has since
	 * reactivated: that is put back, as it was or as Square now shows it.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $f_state Square fulfilment state.
	 * @return void
	 */
	private static function apply_active_state( WC_Order $order, $f_state ) {
		$status  = $order->get_status();
		$desired = array(
			'RESERVED'  => 'processing',
			'PREPARED'  => WQMS_Order_Status::PREPARED,
			'COMPLETED' => 'completed',
		);

		if ( 'cancelled' === $status ) {
			if ( '1' !== (string) $order->get_meta( self::META_CANCELLED, true ) ) {
				return; // Cancelled here, not by Square: Square does not undo that.
			}

			$target = isset( $desired[ $f_state ] ) ? $desired[ $f_state ] : (string) $order->get_meta( self::META_PRE_CANCEL, true );
			$target = '' !== $target && 'cancelled' !== $target ? $target : 'processing';

			$order->delete_meta_data( self::META_CANCELLED );
			$order->delete_meta_data( self::META_PRE_CANCEL );
			$order->save_meta_data();

			$order->update_status(
				$target,
				__( 'Order reactivated in Square, so it has been restored here. The payment was never refunded.', 'woocommerce-square-multi-store' )
			);

			// Cancelling gave the stock back; a status WooCommerce does not watch (Prepared) must take it again.
			if ( function_exists( 'wc_maybe_reduce_stock_levels' ) ) {
				wc_maybe_reduce_stock_levels( $order->get_id() );
			}

			return;
		}

		if ( ! isset( $desired[ $f_state ] ) || ! $order->is_paid() ) {
			WQMS_Debug_Log::write( 'pull_no_change', sprintf( 'Square shows the pickup as "%s" and the order is "%s" (paid: %s): no status change made.', $f_state, $status, $order->is_paid() ? 'yes' : 'no' ), $order );

			return; // PROPOSED, FAILED, unknown, or not a paid order: no change.
		}

		$rank = array(
			'processing'                    => 1,
			WQMS_Order_Status::PREPARED     => 2,
			'completed'                     => 3,
		);

		$have = isset( $rank[ $status ] ) ? $rank[ $status ] : 0;
		$want = $rank[ $desired[ $f_state ] ];

		if ( ! ( $have && $want > $have ) ) {
			WQMS_Debug_Log::write( 'pull_no_change', sprintf( 'Square shows the pickup as "%s" and the order is "%s": it is already there or further on, so nothing changed.', $f_state, $status ), $order );
		}

		/**
		 * Whether to keep a website order from being completed although Square shows the pickup as picked up.
		 * Used for a catering order whose balance invoice is still unpaid: it completes when the invoice is paid.
		 *
		 * @param bool     $hold  Whether to hold the completion.
		 * @param WC_Order $order Order.
		 */
		if ( $have && $want > $have && 'completed' === $desired[ $f_state ] && apply_filters( 'wqms_square_hold_completion', false, $order ) ) {
			WQMS_Debug_Log::write( 'pull_no_change', sprintf( 'Square shows the pickup as "%s" but the order still owes a balance, so it stays "%s" until that is paid.', $f_state, $status ), $order );

			/**
			 * Fires when a completion shown in Square is held back (see the filter above).
			 *
			 * @param WC_Order $order Order.
			 */
			do_action( 'wqms_square_completion_held', $order );

			return;
		}

		// Forward only: a stale or out-of-order update can never undo progress.
		if ( $have && $want > $have ) {
			$order->update_status(
				$desired[ $f_state ],
				__( 'Status updated from Square.', 'woocommerce-square-multi-store' )
			);
		}
	}

	/**
	 * Complete an order whose completion was held back, now that nothing is owed. The customer's emails follow the same
	 * once-only rules as a completion that came from Square.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $note  Order note.
	 * @return void
	 */
	public static function complete_held( WC_Order $order, $note ) {
		self::$applying = true;

		try {
			$order->update_status( 'completed', $note );
		} finally {
			self::$applying = false;
		}
	}

	/* ---------------------------------------------------------------------
	 * Customer emails: once only
	 * ------------------------------------------------------------------ */

	/**
	 * Remember that a synced order has reached Prepared or Picked Up.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public static function remember_notified( $order_id, $from, $to, $order = null ) {
		unset( $from );

		if ( ! in_array( $to, array( WQMS_Order_Status::PREPARED, 'completed' ), true ) ) {
			return;
		}

		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( self::is_synced( $order ) ) {
			$order->update_meta_data( '_wqms_notified_' . $to, '1' );
			$order->save_meta_data();
		}
	}

	/**
	 * Whether a customer email for this status was already sent for a synced order
	 * that Square is now driving. Anything else is left exactly as WooCommerce has it.
	 *
	 * @param bool     $enabled Whether the email is on.
	 * @param WC_Order $order   Order.
	 * @param string   $status  Status slug.
	 * @return bool
	 */
	private static function filter_email( $enabled, $order, $status ) {
		if ( self::$applying && $order instanceof WC_Order && '1' === (string) $order->get_meta( '_wqms_notified_' . $status, true ) ) {
			return false;
		}

		return $enabled;
	}

	/**
	 * The "ready for pickup" email.
	 *
	 * @param bool     $enabled Whether on.
	 * @param WC_Order $order   Order.
	 * @return bool
	 */
	public static function filter_prepared_email( $enabled, $order = null ) {
		return self::filter_email( $enabled, $order, WQMS_Order_Status::PREPARED );
	}

	/**
	 * The "order complete" email.
	 *
	 * @param bool     $enabled Whether on.
	 * @param WC_Order $order   Order.
	 * @return bool
	 */
	public static function filter_completed_email( $enabled, $order = null ) {
		return self::filter_email( $enabled, $order, 'completed' );
	}

	/* ---------------------------------------------------------------------
	 * Admin
	 * ------------------------------------------------------------------ */

	/**
	 * Add "Sync order to Square" to the order's action list.
	 *
	 * @param array $actions Order actions.
	 * @return array
	 */
	public static function add_order_action( $actions ) {
		if ( self::is_enabled() && current_user_can( 'manage_woocommerce' ) ) {
			$actions['wqms_sync_square'] = __( 'Sync order to Square', 'woocommerce-square-multi-store' );
		}

		return $actions;
	}

	/**
	 * Run the action: create the Square order, or refresh it from Square.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function handle_order_action( $order ) {
		if ( ! $order instanceof WC_Order || ! current_user_can( 'manage_woocommerce' ) || ! self::is_enabled() ) {
			return;
		}

		if ( self::is_synced( $order ) ) {
			self::enqueue( self::HOOK_PULL, array( $order->get_id(), 1 ) );
		} elseif ( self::is_syncable( $order ) && WQMS_Catering::is_catering_order( $order ) ) {
			// A catering order is sent now, whatever its payment state (it may be paid at the store).
			self::push_now( $order->get_id() );
		} elseif ( self::is_syncable( $order ) && $order->is_paid() ) {
			$order->update_meta_data( self::META_SYNC_STATE, 'pending' );
			$order->save_meta_data();
			self::enqueue( self::HOOK_PUSH, array( $order->get_id(), 1 ) );
		}
	}

	/**
	 * Show the sync state on the order screen.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function render_order_info( $order ) {
		if ( ! $order instanceof WC_Order || ! self::is_syncable( $order ) ) {
			return;
		}

		// Every order's Square details are in a Square Integration card now (WQMS_Catering_Screen).
		if ( is_admin() ) {
			return;
		}

		$state = (string) $order->get_meta( self::META_SYNC_STATE, true );

		if ( '' === $state ) {
			return;
		}

		$error = (string) $order->get_meta( self::META_SYNC_ERROR, true );

		printf(
			'<p class="form-field form-field-wide"><strong>%1$s</strong> %2$s%3$s%4$s</p>',
			esc_html__( 'Square sync:', 'woocommerce-square-multi-store' ),
			esc_html( $state ),
			self::is_synced( $order ) ? ' (' . esc_html( (string) $order->get_meta( self::META_ORDER_ID, true ) ) . ')' : '',
			'' !== $error ? '<br /><span class="description">' . esc_html( $error ) . '</span>' : ''
		);

		if ( 'linked' === (string) $order->get_meta( self::META_LINK_STATE, true ) || 'paid' === (string) $order->get_meta( self::META_LINK_STATE, true ) ) {
			printf(
				'<p class="form-field form-field-wide"><strong>%1$s</strong> %2$s</p>',
				esc_html__( 'Square order:', 'woocommerce-square-multi-store' ),
				esc_html__( 'linked to the payment', 'woocommerce-square-multi-store' )
			);
		}

		$customer = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );

		if ( '' !== $customer ) {
			printf(
				'<p class="form-field form-field-wide"><strong>%1$s</strong> %2$s <span class="description">(%3$s)</span></p>',
				esc_html__( 'Square customer:', 'woocommerce-square-multi-store' ),
				esc_html( $customer ),
				esc_html( 'new' === (string) $order->get_meta( WQMS_Square_Customers::META_SOURCE, true ) ? __( 'created for this order', 'woocommerce-square-multi-store' ) : __( 'existing customer', 'woocommerce-square-multi-store' ) )
			);
		}
	}
}
