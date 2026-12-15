<?php
/**
 * Catering requests: review, store assignment and deposit.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * The admin side of the catering flow.
 *
 * A catering request arrives On Hold. When the admin has saved a store and a
 * deposit, the order moves to Pending Payment by itself and the customer is sent
 * the invoice. It uses WooCommerce's own statuses: On Hold, Pending Payment,
 * Preparing, Prepared, Picked Up and so on. Everything here acts on orders flagged
 * `_wqms_catering` only; other orders, statuses and screens are unchanged apart
 * from the extra Catering view link.
 */
class WQMS_Catering_Admin {

	/** Order meta: the deposit amount, in the shop currency. */
	const META_DEPOSIT = '_wqms_catering_deposit';

	/** Order meta: when the order moved to Pending Payment with its invoice (timestamp). */
	const META_APPROVED_AT = '_wqms_catering_approved_at';

	/** Query argument that narrows the orders list to catering orders. */
	const VIEW_ARG = 'wqms_catering';

	/** Query argument that narrows the orders list to ordinary (non-catering) orders. */
	const NORMAL_ARG = 'wqms_normal';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// The order screen cards are drawn by WQMS_Catering_Screen; the fields they post are saved here.
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_fields' ), 35 );
		// After WooCommerce has saved the status from the same form (priority 40).
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'maybe_start_payment' ), 60 );

		// Payments taken at the store are recorded from the order screen, after the status is saved.
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'process_record_payment' ), 61 );

		// An admin changing the status from On Hold to Pending Payment by hand does the same.
		add_action( 'woocommerce_order_status_on-hold_to_pending', array( __CLASS__, 'handle_manual_pending' ), 5, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );

		// The Catering view on the orders list: HPOS and the legacy list.
		add_filter( 'views_woocommerce_page_wc-orders', array( __CLASS__, 'add_view' ) );
		add_filter( 'views_edit-shop_order', array( __CLASS__, 'add_view' ) );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( __CLASS__, 'filter_hpos_query' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_legacy_query' ) );
	}

	/* ---------------------------------------------------------------------
	 * Deposit
	 * ------------------------------------------------------------------ */

	/**
	 * The deposit for a total at or above the threshold: always 25%, otherwise none.
	 *
	 * Orders under the threshold have no default; the admin chooses.
	 *
	 * @param float $total Order total.
	 * @return string Amount, or '' when the admin must set it.
	 */
	public static function default_deposit( $total ) {
		$total = (float) $total;

		if ( ! self::is_fixed_deposit( $total ) ) {
			return '';
		}

		return wc_format_decimal( round( $total * WQMS_Catering::deposit_percent() / 100, wc_get_price_decimals() ), wc_get_price_decimals() );
	}

	/**
	 * The deposit to fill in for an order the admin has not set one for.
	 *
	 * At or above the threshold it is the fixed percentage. Below it, it is the default
	 * from the plugin settings, never more than the total ('' when the setting is 0).
	 * Only a suggestion: the admin can change it.
	 *
	 * @param float $total Order total.
	 * @return string Amount, or ''.
	 */
	public static function suggested_deposit( $total ) {
		$total = (float) $total;

		if ( self::is_fixed_deposit( $total ) ) {
			return self::default_deposit( $total );
		}

		$default = WQMS_Catering::default_deposit_setting();

		if ( $default <= 0 || $total <= 0 ) {
			return '';
		}

		return wc_format_decimal( min( $default, $total ), wc_get_price_decimals() );
	}

	/**
	 * Whether the deposit is fixed by rule (total at or above the threshold).
	 *
	 * @param float $total Order total.
	 * @return bool
	 */
	public static function is_fixed_deposit( $total ) {
		return round( (float) $total, 2 ) >= WQMS_Catering::deposit_threshold();
	}

	/**
	 * The deposit saved on an order.
	 *
	 * @param WC_Order $order Order.
	 * @return string Amount, or '' when none has been set.
	 */
	public static function get_deposit( WC_Order $order ) {
		$saved = (string) $order->get_meta( self::META_DEPOSIT, true );

		// At or above the threshold the deposit is the rule's, until it is locked when payment starts.
		if ( '' === (string) $order->get_meta( self::META_APPROVED_AT, true ) && self::is_fixed_deposit( (float) $order->get_total() ) ) {
			return self::default_deposit( (float) $order->get_total() );
		}

		return $saved;
	}

	/**
	 * Whether a deposit value can be used for an order.
	 *
	 * @param mixed    $value Deposit.
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function deposit_is_valid( $value, WC_Order $order ) {
		if ( '' === (string) $value || ! is_numeric( $value ) ) {
			return false;
		}

		return (float) $value >= 0 && (float) $value <= (float) $order->get_total() + 0.0001;
	}

	/* ---------------------------------------------------------------------
	 * Order screen: saving what the cards post
	 * ------------------------------------------------------------------ */

	/**
	 * Check a payment taken at the store before it is recorded.
	 *
	 * The amount must be a number, more than 0 and no more than what is still owed, and the
	 * order must be Pending Payment, Preparing or Prepared. Used by the Update button and by
	 * the Record Payment button on the order screen.
	 *
	 * @param WC_Order $order Catering order.
	 * @param string   $raw   Amount as typed.
	 * @return array array( problem, amount ): problem is '' when the payment can be recorded.
	 */
	public static function check_store_payment( WC_Order $order, $raw ) {
		$raw    = trim( (string) $raw );
		$amount = 0.0;

		if ( ! preg_match( '/^[\d.,]+$/', $raw ) ) {
			return array( __( 'The payment amount must be a number.', 'woocommerce-square-multi-store' ), $amount );
		}

		if ( '' === (string) $order->get_meta( self::META_APPROVED_AT, true ) || ! in_array( $order->get_status(), array( 'pending', 'processing', WQMS_Order_Status::PREPARED ), true ) ) {
			return array( __( 'A payment can be recorded once the order is Pending Payment, Preparing or Prepared.', 'woocommerce-square-multi-store' ), $amount );
		}

		// The balance of an invoiced order is taken in Square (on the invoice); it comes back here on its own.
		if ( WQMS_Square_Invoice::awaiting_invoice_payment( $order ) ) {
			return array( __( 'This balance is on a Square invoice. Take the payment in Square (Invoices, then "Take a payment" or "Mark as paid"); it appears here by itself.', 'woocommerce-square-multi-store' ), $amount );
		}

		$amount    = (float) wc_format_decimal( $raw, wc_get_price_decimals() );
		$remaining = WQMS_Catering_Payment::remaining( $order );

		if ( $amount <= 0 ) {
			return array( __( 'The payment amount must be more than 0.', 'woocommerce-square-multi-store' ), $amount );
		}

		if ( $amount > $remaining + 0.005 ) {
			/* translators: %s: amount still owed. */
			return array( sprintf( __( 'That is more than is owed (%s). Nothing was recorded.', 'woocommerce-square-multi-store' ), wp_strip_all_tags( wc_price( $remaining ) ) ), $amount );
		}

		return array( '', $amount );
	}

	/**
	 * Record a payment taken at the store, after the order screen is saved.
	 *
	 * The amount must be more than 0 and no more than what is still owed.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function process_record_payment( $order_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce before this action fires.
		if ( ! isset( $_POST['wqms_catering_record_amount'] ) || ! is_scalar( $_POST['wqms_catering_record_amount'] ) ) {
			return;
		}

		$raw = trim( (string) wp_unslash( $_POST['wqms_catering_record_amount'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( '' === $raw ) {
			return;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			return;
		}

		// A prepay order is settled in Square: nothing is recorded by hand here.
		if ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			return;
		}

		$method = isset( $_POST['wqms_catering_record_method'] ) && is_scalar( $_POST['wqms_catering_record_method'] ) ? sanitize_key( wp_unslash( $_POST['wqms_catering_record_method'] ) ) : 'cash'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$method = in_array( $method, WQMS_Catering_Payment::METHODS, true ) ? $method : 'other';

		list( $problem, $amount ) = self::check_store_payment( $order, $raw );

		if ( '' !== $problem ) {
			set_transient( 'wqms_cat_notice_' . get_current_user_id(), $problem, 120 );

			return;
		}

		WQMS_Catering_Payment::record_payment( $order, $amount, $method, 'completed', '', true );
	}

	/**
	 * Save the store and deposit with the order.
	 *
	 * WooCommerce has verified its nonce and the user's access before this runs.
	 * It runs before WooCommerce saves the status. The move to Pending Payment
	 * runs after it (see maybe_start_payment).
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function save_fields( $order_id ) {
		if ( ! isset( $_POST['wqms_catering_store'] ) && ! isset( $_POST['wqms_catering_deposit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce before this action fires.
			return;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			return;
		}

		// The store of a prepay order is the customer's choice and is never changed from the admin.
		if ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			return;
		}

		WQMS_Debug_Log::write(
			'admin_save_fields',
			sprintf(
				'Order screen saved. Posted store="%s", posted deposit="%s", posted status="%s", current status=%s.',
				isset( $_POST['wqms_catering_store'] ) ? sanitize_text_field( wp_unslash( $_POST['wqms_catering_store'] ) ) : '(not posted)', // phpcs:ignore WordPress.Security.NonceVerification.Missing
				isset( $_POST['wqms_catering_deposit'] ) ? sanitize_text_field( wp_unslash( $_POST['wqms_catering_deposit'] ) ) : '(not posted)', // phpcs:ignore WordPress.Security.NonceVerification.Missing
				isset( $_POST['order_status'] ) ? sanitize_text_field( wp_unslash( $_POST['order_status'] ) ) : '(not posted)', // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$order->get_status()
			),
			$order
		);

		if ( isset( $_POST['wqms_catering_store'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$store = WQMS_Store::sanitize_store_id( wp_unslash( $_POST['wqms_catering_store'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( '' !== $store && null !== WQMS_Store::get_store( $store ) ) {
				$order->update_meta_data( '_wqms_store_id', $store );
			} elseif ( '' === $store ) {
				$order->delete_meta_data( '_wqms_store_id' );
			}
		}

		if ( self::is_fixed_deposit( (float) $order->get_total() ) ) {
			// The 25% rule applies: a posted deposit is ignored.
			if ( '' === (string) $order->get_meta( self::META_APPROVED_AT, true ) ) {
				$order->delete_meta_data( self::META_DEPOSIT );
			}
		} elseif ( isset( $_POST['wqms_catering_deposit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$raw = trim( (string) wp_unslash( $_POST['wqms_catering_deposit'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( '' !== $raw && ! preg_match( '/^[\d.,]+$/', $raw ) ) {
				// Not a number (wc_format_decimal would turn "abc" into 0).
				$raw = null;
			}

			if ( null === $raw ) {
				$order->save_meta_data(); // The deposit text was not a number: keep the saved one.
				return;
			}

			if ( '' === $raw ) {
				$order->delete_meta_data( self::META_DEPOSIT );
			} else {
				$amount = wc_format_decimal( $raw, wc_get_price_decimals() );

				if ( self::deposit_is_valid( $amount, $order ) ) {
					$order->update_meta_data( self::META_DEPOSIT, $amount );
				}
			}
		}

		$order->save_meta_data();

		WQMS_Debug_Log::write( 'admin_fields_saved', sprintf( 'Saved store_id="%s", deposit meta="%s".', (string) $order->get_meta( '_wqms_store_id', true ), (string) $order->get_meta( self::META_DEPOSIT, true ) ), $order );
	}

	/* ---------------------------------------------------------------------
	 * Pending Payment
	 * ------------------------------------------------------------------ */

	/**
	 * After the order screen is saved, start payment if the order is ready.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function maybe_start_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( $order && WQMS_Catering::is_catering_order( $order ) && current_user_can( 'edit_shop_order', $order_id ) ) {
			WQMS_Debug_Log::write( 'admin_maybe_start_payment', 'Order screen saved; checking whether to start payment. Status is now ' . $order->get_status() . '.', $order );
			self::start_payment( $order );
		} elseif ( $order && WQMS_Catering::is_catering_order( $order ) ) {
			WQMS_Debug_Log::write( 'admin_maybe_start_payment', 'Skipped: the current user cannot edit this order.', $order );
		}
	}

	/**
	 * The store and deposit an order would go to payment with.
	 *
	 * A deposit of $300 or more is always the 25% rule's; below it the admin must
	 * have saved one (0 allowed).
	 *
	 * @param WC_Order $order Catering order.
	 * @return array|string array( store record, deposit ), or the reason it is not ready.
	 */
	private static function ready_for_payment( WC_Order $order ) {
		$store_id = (string) $order->get_meta( '_wqms_store_id', true );
		$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;

		if ( null === $store ) {
			return __( 'Assign a store before moving this catering order to Pending Payment.', 'woocommerce-square-multi-store' );
		}

		$deposit = self::get_deposit( $order );

		if ( self::is_fixed_deposit( (float) $order->get_total() ) ) {
			$deposit = self::default_deposit( (float) $order->get_total() );
		}

		if ( ! self::deposit_is_valid( $deposit, $order ) ) {
			return __( 'Set the upfront deposit (0 for none, and not more than the total) before moving this catering order to Pending Payment.', 'woocommerce-square-multi-store' );
		}

		return array( $store, wc_format_decimal( $deposit, wc_get_price_decimals() ) );
	}

	/**
	 * Lock the deposit and note it, ready for the invoice.
	 *
	 * The order is already Pending Payment, or about to be set.
	 *
	 * @param WC_Order $order Catering order.
	 * @param array    $ready From ready_for_payment().
	 * @return void
	 */
	private static function begin_payment( WC_Order $order, array $ready ) {
		list( $store, $deposit ) = $ready;

		$order->update_meta_data( self::META_DEPOSIT, $deposit );
		$order->update_meta_data( self::META_APPROVED_AT, time() );
		$order->save();

		$order->add_order_note(
			sprintf(
				/* translators: 1: store name, 2: deposit. */
				__( 'Store assigned and deposit set: waiting for payment. Store: %1$s. Upfront deposit: %2$s.', 'woocommerce-square-multi-store' ),
				$store['name'],
				wp_strip_all_tags( wc_price( (float) $deposit ) )
			)
		);
	}

	/**
	 * Move an On Hold catering order to Pending Payment and send the invoice.
	 *
	 * Needs a valid store and deposit, and happens once per order.
	 *
	 * @param WC_Order $order Catering order.
	 * @return bool Whether the order moved.
	 */
	public static function start_payment( WC_Order $order ) {
		if ( ! WQMS_Catering::is_catering_order( $order ) || 'on-hold' !== $order->get_status() || '' !== (string) $order->get_meta( self::META_APPROVED_AT, true ) ) {
			if ( WQMS_Catering::is_catering_order( $order ) ) {
				WQMS_Debug_Log::write( 'start_payment_skipped', sprintf( 'Not started: status is "%s" (must be on-hold) and approved_at is "%s" (must be empty).', $order->get_status(), (string) $order->get_meta( self::META_APPROVED_AT, true ) ), $order );
			}

			return false;
		}

		$ready = self::ready_for_payment( $order );

		if ( is_string( $ready ) ) {
			WQMS_Debug_Log::write( 'start_payment_not_ready', 'Not started: ' . $ready, $order );

			return false;
		}

		WQMS_Debug_Log::write( 'start_payment', sprintf( 'Starting. Store "%s", deposit %s.', $ready[0]['id'], $ready[1] ), $order );

		self::begin_payment( $order, $ready ); // Marks the order started, so the status hook below leaves it alone.

		if ( self::waive( $order, $ready ) ) {
			return true;
		}

		$order->update_status( 'pending' );

		/**
		 * Fires when a catering order moves to Pending Payment with a store and a deposit.
		 *
		 * @param WC_Order $order Order.
		 */
		do_action( 'wqms_catering_approved', $order );

		return true;
	}

	/**
	 * An admin changed a catering order from On Hold to Pending Payment by hand.
	 *
	 * With a valid store and deposit this is the same as start_payment(): the
	 * invoice is sent with its Pay Now link. Without them the order goes back On
	 * Hold with a note and a notice, because an invoice could not be correct.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function handle_manual_pending( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || '' !== (string) $order->get_meta( self::META_APPROVED_AT, true ) ) {
			return;
		}

		$ready = self::ready_for_payment( $order );

		WQMS_Debug_Log::write( 'manual_pending', 'Status changed from On Hold to Pending by hand. ' . ( is_string( $ready ) ? 'Not ready: ' . $ready : 'Ready: store "' . $ready[0]['id'] . '", deposit ' . $ready[1] . '.' ), $order );

		if ( is_string( $ready ) ) {
			$order->update_status( 'on-hold', $ready . ' ' );
			set_transient( 'wqms_cat_notice_' . get_current_user_id(), $ready, 120 );

			return;
		}

		self::begin_payment( $order, $ready );

		if ( self::waive( $order, $ready ) ) {
			return;
		}

		/** This action is documented in start_payment(). */
		do_action( 'wqms_catering_approved', $order );
	}

	/**
	 * A deposit of 0 means none is asked for: the order goes straight to Preparing.
	 *
	 * No invoice is sent (nothing is payable up front). The move to Preparing is what
	 * sends the order to Square and tells the store.
	 *
	 * @param WC_Order $order Catering order, payment already begun.
	 * @param array    $ready From ready_for_payment().
	 * @return bool Whether the deposit was waived and the order moved.
	 */
	private static function waive( WC_Order $order, array $ready ) {
		if ( (float) $ready[1] > 0 ) {
			WQMS_Debug_Log::write( 'waive_not_applicable', 'Deposit is ' . $ready[1] . ', so it goes to Pending Payment and the invoice, not straight to Preparing.', $order );

			return false;
		}

		WQMS_Debug_Log::write( 'waive', 'Deposit is 0: moving straight to Preparing (this fires the Square push).', $order );

		$order->update_meta_data( WQMS_Catering_Payment::META_VIA, 'waived' );
		$order->save_meta_data();
		$order->update_status( 'processing', __( 'No upfront deposit was asked for, so the order is Preparing.', 'woocommerce-square-multi-store' ) . ' ' );

		return true;
	}

	/**
	 * Show why a move to Pending Payment was refused.
	 *
	 * @return void
	 */
	public static function render_notice() {
		$key     = 'wqms_cat_notice_' . get_current_user_id();
		$message = get_transient( $key );

		if ( ! $message ) {
			return;
		}

		delete_transient( $key );

		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}

	/* ---------------------------------------------------------------------
	 * Catering view on the orders list
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the Normal Orders view is selected.
	 *
	 * @return bool
	 */
	private static function normal_requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only list filter.
		return is_admin() && isset( $_GET[ self::NORMAL_ARG ] ) && '1' === $_GET[ self::NORMAL_ARG ] && current_user_can( 'edit_shop_orders' );
	}

	/**
	 * Whether the Catering link was clicked.
	 *
	 * @return bool
	 */
	private static function view_requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only list filter.
		return is_admin() && isset( $_GET[ self::VIEW_ARG ] ) && '1' === $_GET[ self::VIEW_ARG ] && current_user_can( 'edit_shop_orders' );
	}

	/**
	 * Add a "Catering" link, with a count, beside the status links.
	 *
	 * @param array $views Status views.
	 * @return array
	 */
	public static function add_view( $views ) {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return $views;
		}

		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$url  = $hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
		$url  = add_query_arg( self::VIEW_ARG, '1', $url );

		$found = wc_get_orders(
			array(
				'limit'      => 1,
				'paginate'   => true,
				'return'     => 'ids',
				'status'     => array_keys( wc_get_order_statuses() ),
				'meta_key'   => WQMS_Catering::META_FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		$count = is_object( $found ) && isset( $found->total ) ? (int) $found->total : 0;

		$views['wqms_catering'] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
			esc_url( $url ),
			self::view_requested() ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Catering', 'woocommerce-square-multi-store' ),
			$count
		);

		// "Normal Orders": everything that is not a catering order.
		$normal = wc_get_orders(
			array(
				'limit'      => 1,
				'paginate'   => true,
				'return'     => 'ids',
				'status'     => array_keys( wc_get_order_statuses() ),
				'meta_query' => self::with_normal_condition( array() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		$views['wqms_normal'] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
			esc_url( add_query_arg( self::NORMAL_ARG, '1', remove_query_arg( self::VIEW_ARG, $url ) ) ),
			self::normal_requested() ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Normal Orders', 'woocommerce-square-multi-store' ),
			is_object( $normal ) && isset( $normal->total ) ? (int) $normal->total : 0
		);

		return $views;
	}

	/**
	 * The meta condition that selects catering orders.
	 *
	 * @param array $existing Meta query already on the request.
	 * @return array
	 */
	private static function with_catering_condition( $existing ) {
		$condition = array(
			'key'     => WQMS_Catering::META_FLAG,
			'value'   => 'yes',
			'compare' => '=',
		);

		$existing = is_array( $existing ) ? $existing : array();

		if ( empty( $existing ) ) {
			return array( $condition );
		}

		return array(
			'relation' => 'AND',
			$existing,
			$condition,
		);
	}

	/**
	 * The meta condition that selects ordinary orders: no catering flag, or a flag that is not "yes".
	 *
	 * @param array $existing Meta query already on the request.
	 * @return array
	 */
	private static function with_normal_condition( $existing ) {
		$condition = array(
			'relation' => 'OR',
			array(
				'key'     => WQMS_Catering::META_FLAG,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => WQMS_Catering::META_FLAG,
				'value'   => 'yes',
				'compare' => '!=',
			),
		);

		$existing = is_array( $existing ) ? $existing : array();

		if ( empty( $existing ) ) {
			return array( $condition );
		}

		return array(
			'relation' => 'AND',
			$existing,
			$condition,
		);
	}

	/**
	 * Narrow the HPOS list to catering orders.
	 *
	 * @param array $args Order query arguments.
	 * @return array
	 */
	public static function filter_hpos_query( $args ) {
		if ( ! self::view_requested() && ! self::normal_requested() ) {
			return $args;
		}

		$args               = (array) $args;
		$existing           = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
		$args['meta_query'] = self::view_requested() ? self::with_catering_condition( $existing ) : self::with_normal_condition( $existing ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		return $args;
	}

	/**
	 * Narrow the legacy list to catering orders.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function filter_legacy_query( $query ) {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || 'shop_order' !== $query->get( 'post_type' ) || ( ! self::view_requested() && ! self::normal_requested() ) ) {
			return;
		}

		$existing = (array) $query->get( 'meta_query' );

		$query->set( 'meta_query', self::view_requested() ? self::with_catering_condition( $existing ) : self::with_normal_condition( $existing ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}
}
