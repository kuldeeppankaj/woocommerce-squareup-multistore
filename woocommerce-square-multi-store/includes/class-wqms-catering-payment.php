<?php
/**
 * Catering requests: payments, the upfront deposit and the remaining balance.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every payment for a catering order is taken against that one order.
 *
 * The order keeps a list of its payments (`_wqms_catering_payments`): the upfront
 * deposit and the remaining balance, paid online through the Square gateway or
 * recorded by staff at the store. The order's total never changes; what is paid and
 * what is left are worked out from the list.
 *
 * Amount due online, by status:
 * - Pending Payment: the upfront deposit (when there is one and it is unpaid).
 * - Prepared: whatever is still unpaid.
 * - Anything else: nothing, so the pay page refuses it.
 *
 * The first payment, or the customer confirming they will pay at the store, moves
 * the order from Pending Payment to Preparing, once, and tells the store (Email 3.1).
 * The order is never completed by a payment: it stays as it is until staff move it,
 * except that a payment recorded by staff which clears the balance on a Prepared
 * order moves it to Picked Up.
 */
class WQMS_Catering_Payment {

	/** Order meta: the list of payments. */
	const META_PAYMENTS = '_wqms_catering_payments';

	/** Order meta: how it was confirmed, `deposit`, `recorded` or `store`. */
	const META_VIA = '_wqms_catering_confirmed_via';

	/** Order meta: when the balance reached zero (timestamp). */
	const META_PAID_IN_FULL = '_wqms_catering_paid_in_full';

	/** Order meta: when the Pay Remaining email was sent (timestamp). */
	const META_BALANCE_SENT = '_wqms_catering_balance_sent';

	/** Order meta, one row per payment: Square payment IDs, so a webhook finds the order. */
	const META_PAYMENT_ID = '_wqms_catering_payment_id';

	/** Cron event for the Square catch-up. */
	const CATCH_UP_HOOK = 'wqms_catering_catch_up';

	/** Query argument carrying the Pay at Store confirmation. */
	const ARG = 'wqms_pay_store';

	/** Ways staff can record a payment. */
	const METHODS = array( 'cash', 'card', 'other' );

	/**
	 * Whether an order is moving to Preparing right now, so it is not handled twice.
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// What the pay page may charge, and how it explains it.
		add_filter( 'woocommerce_order_needs_payment', array( __CLASS__, 'filter_needs_payment' ), 10, 2 );
		add_filter( 'user_has_cap', array( __CLASS__, 'filter_pay_for_order_cap' ), 20, 3 );
		add_filter( 'woocommerce_order_email_verification_required', array( __CLASS__, 'filter_email_verification' ), 20, 3 );
		// The note sits between the order summary and the payment section (the hook the pay form fires there).
		add_action( 'woocommerce_pay_order_before_payment', array( __CLASS__, 'render_pay_notice' ) );
		add_filter( 'woocommerce_get_order_item_totals', array( __CLASS__, 'filter_pay_totals' ), 10, 2 );

		// Pay at Store: the choices on the order page, and the signed link behind them.
		add_action( 'woocommerce_order_details_before_order_table', array( __CLASS__, 'render_choices' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_pay_at_store' ) );

		// The customer is told what is left, with a Pay Remaining link, once the upfront payment
		// has been paid online. The Prepared email is separate and always goes out.
		add_action( 'woocommerce_order_status_pending_to_processing', array( __CLASS__, 'on_deposit_paid' ), 25, 2 );
		add_action( 'woocommerce_order_status_on-hold_to_processing', array( __CLASS__, 'on_deposit_paid' ), 25, 2 );

		// Catering orders are labelled in Square as catering.
		add_filter( 'wqms_square_order_is_catering', array( __CLASS__, 'filter_is_catering' ), 10, 2 );

		// Whatever way an order reaches Preparing (payment, Pay at Store, waived deposit, a button
		// or the status dropdown), the Square push and the store email follow the transition itself.
		add_action( 'woocommerce_order_status_pending_to_processing', array( __CLASS__, 'on_preparing' ), 20, 2 );
		add_action( 'woocommerce_order_status_on-hold_to_processing', array( __CLASS__, 'on_preparing' ), 20, 2 );

		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'log_uncovered_transition' ), 20, 4 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'log_transition' ), 1, 4 ); // First, so it is logged even if a later hook fails.

		// A safety net: a Preparing catering order that was somehow never queued is queued within the hour.
		add_action( self::CATCH_UP_HOOK, array( __CLASS__, 'catch_up' ) );
		add_action( 'init', array( __CLASS__, 'schedule_catch_up' ) );
	}

	/**
	 * Treat catering orders as catering orders in the Square sync.
	 *
	 * @param bool           $is    Current answer.
	 * @param WC_Order|mixed $order Order.
	 * @return bool
	 */
	public static function filter_is_catering( $is, $order = null ) {
		return $is || ( $order instanceof WC_Order && WQMS_Catering::is_catering_order( $order ) );
	}

	/* ---------------------------------------------------------------------
	 * The ledger
	 * ------------------------------------------------------------------ */

	/**
	 * The payments recorded on an order.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array Rows: amount, status (completed|pending|failed), method (square|cash|card|other), id, kind (deposit|balance), time, user.
	 */
	public static function payments( WC_Order $order ) {
		$rows = $order->get_meta( self::META_PAYMENTS, true );

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * What has been paid so far.
	 *
	 * @param WC_Order $order Catering order.
	 * @return float
	 */
	public static function paid_total( WC_Order $order ) {
		$sum = 0.0;

		foreach ( self::payments( $order ) as $row ) {
			if ( isset( $row['status'], $row['amount'] ) && 'completed' === $row['status'] ) {
				$sum += (float) $row['amount'];
			}
		}

		return round( $sum, wc_get_price_decimals() );
	}

	/**
	 * What is still owed.
	 *
	 * @param WC_Order $order Catering order.
	 * @return float
	 */
	public static function remaining( WC_Order $order ) {
		return max( 0.0, round( (float) $order->get_total() - self::paid_total( $order ), wc_get_price_decimals() ) );
	}

	/**
	 * The Square receipt numbers of an order's completed payments, in the order they were paid.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string[]
	 */
	public static function receipt_numbers( WC_Order $order ) {
		$numbers = array();

		foreach ( self::payments( $order ) as $row ) {
			if ( isset( $row['status'] ) && 'completed' === $row['status'] && ! empty( $row['receipt'] ) ) {
				$numbers[] = (string) $row['receipt'];
			}
		}

		return array_values( array_unique( $numbers ) );
	}

	/**
	 * The upfront deposit of an order, as a number.
	 *
	 * @param WC_Order $order Catering order.
	 * @return float
	 */
	public static function deposit_amount( WC_Order $order ) {
		$deposit = WQMS_Catering_Admin::get_deposit( $order );

		return '' === $deposit ? 0.0 : (float) $deposit;
	}

	/**
	 * How much the pay page should take now.
	 *
	 * @param WC_Order $order Catering order.
	 * @return float 0 when nothing can be paid online right now.
	 */
	public static function amount_due( WC_Order $order ) {
		if ( ! WQMS_Catering::is_catering_order( $order ) ) {
			return 0.0;
		}

		$remaining = self::remaining( $order );

		if ( $remaining <= 0 ) {
			return 0.0;
		}

		// A balance that is waiting on a live Square invoice is paid there, never on the website's own pay page.
		if ( WQMS_Square_Invoice::awaiting_invoice_payment( $order ) ) {
			return 0.0;
		}

		if ( 'pending' === $order->get_status() && '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true ) ) {
			$still = round( self::deposit_amount( $order ) - self::paid_total( $order ), wc_get_price_decimals() );

			return $still > 0 ? min( $still, $remaining ) : 0.0;
		}

		// Once the upfront payment is in, the rest can be paid online while it is being made (the
		// Pay Remaining link in the balance email) and when it is ready.
		if ( in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED ), true ) ) {
			return $remaining;
		}

		return 0.0;
	}

	/**
	 * Whether the amount due is the deposit (true) or the balance (false).
	 *
	 * @param WC_Order $order Catering order.
	 * @return bool
	 */
	public static function due_is_deposit( WC_Order $order ) {
		return 'pending' === $order->get_status();
	}

	/**
	 * Add a payment to an order's list and act on it.
	 *
	 * @param WC_Order $order  Catering order.
	 * @param float    $amount Amount.
	 * @param string   $method square | cash | card | other.
	 * @param string   $status completed | pending | failed.
	 * @param string   $id     Square payment ID, if any.
	 * @param bool     $manual Whether staff recorded it.
	 * @param array    $extra  Optional: the Square receipt of the payment (receipt, receipt_url).
	 * @return array The row added.
	 */
	public static function record_payment( WC_Order $order, $amount, $method, $status = 'completed', $id = '', $manual = false, array $extra = array() ) {
		$amount = round( (float) $amount, wc_get_price_decimals() );
		$before = self::paid_total( $order );
		$kind   = $before + 0.005 < self::deposit_amount( $order ) ? 'deposit' : 'balance';
		$rows   = self::payments( $order );
		$row    = array(
			'amount' => $amount,
			'status' => $status,
			'method' => $method,
			'id'     => (string) $id,
			'kind'   => $kind,
			'time'   => time(),
			'user'   => $manual ? get_current_user_id() : 0,
		);

		// Square makes a receipt for every payment it takes. The number is what Square shows as "Receipt" on a ticket.
		if ( ! empty( $extra['receipt'] ) ) {
			$row['receipt'] = sanitize_text_field( (string) $extra['receipt'] );
		}

		if ( ! empty( $extra['receipt_url'] ) ) {
			$row['receipt_url'] = esc_url_raw( (string) $extra['receipt_url'] );
		}

		$rows[] = $row;

		$order->update_meta_data( self::META_PAYMENTS, $rows );

		if ( '' !== (string) $id ) {
			$order->add_meta_data( self::META_PAYMENT_ID, (string) $id, false );
		}

		$order->save();

		if ( 'completed' === $status ) {
			self::after_payment( $order, $row, $manual );
		}

		return $row;
	}

	/**
	 * A pending payment has been settled or has failed (Square webhook).
	 *
	 * @param WC_Order $order  Catering order.
	 * @param string   $id     Square payment ID.
	 * @param string   $status Square's status.
	 * @return void
	 */
	public static function apply_webhook( WC_Order $order, $id, $status ) {
		$rows    = self::payments( $order );
		$changed = null;

		foreach ( $rows as $i => $row ) {
			if ( isset( $row['id'] ) && (string) $row['id'] === (string) $id ) {
				if ( 'COMPLETED' === $status && 'completed' !== $row['status'] ) {
					$rows[ $i ]['status'] = 'completed';
					$changed              = $rows[ $i ];
				} elseif ( in_array( $status, array( 'FAILED', 'CANCELED' ), true ) && 'failed' !== $row['status'] ) {
					$rows[ $i ]['status'] = 'failed';
				}
			}
		}

		$order->update_meta_data( self::META_PAYMENTS, $rows );
		$order->update_meta_data( '_wqms_payment_status', (string) $status );
		$order->save();

		$order->add_order_note(
			sprintf(
				/* translators: 1: Square payment status, 2: Square payment ID. */
				__( 'Square payment status is now %1$s (payment %2$s).', 'woocommerce-square-multi-store' ),
				$status,
				$id
			)
		);

		if ( $changed ) {
			self::after_payment( $order, $changed, false );
		}
	}

	/**
	 * What follows a completed payment: confirm the order, note a full payment, tell Square.
	 *
	 * @param WC_Order $order  Catering order.
	 * @param array    $row    The payment.
	 * @param bool     $manual Whether staff recorded it.
	 * @return void
	 */
	private static function after_payment( WC_Order $order, array $row, $manual ) {
		$receipt = '';

		if ( ! empty( $row['receipt'] ) ) {
			$receipt = ' ' . sprintf(
				/* translators: %s: Square receipt number, with its link when there is one. */
				__( 'Square receipt: %s.', 'woocommerce-square-multi-store' ),
				$row['receipt'] . ( ! empty( $row['receipt_url'] ) ? ' (' . $row['receipt_url'] . ')' : '' )
			);
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: amount, 2: deposit or balance, 3: payment method, 4: amount still owed. */
				__( '%1$s %2$s payment received (%3$s). Still owed: %4$s.', 'woocommerce-square-multi-store' ),
				wp_strip_all_tags( wc_price( (float) $row['amount'] ) ),
				'deposit' === $row['kind'] ? ( self::remaining( $order ) <= 0 ? __( 'Full', 'woocommerce-square-multi-store' ) : __( 'Deposit', 'woocommerce-square-multi-store' ) ) : __( 'Balance', 'woocommerce-square-multi-store' ),
				self::method_label( $row['method'] ),
				wp_strip_all_tags( wc_price( self::remaining( $order ) ) )
			) . $receipt
		);

		// The first payment confirms the order.
		if ( 'pending' === $order->get_status() ) {
			self::confirm( $order, $manual ? 'recorded' : 'deposit' );
		}

		if ( self::remaining( $order ) <= 0 && '' === (string) $order->get_meta( self::META_PAID_IN_FULL, true ) ) {
			$order->update_meta_data( self::META_PAID_IN_FULL, time() );
			$order->set_date_paid( time() );
			$order->save();
			$order->add_order_note( __( 'The catering order is paid in full.', 'woocommerce-square-multi-store' ) );

			// Staff taking the last payment at the counter hands the order over: Picked Up.
			if ( $manual && WQMS_Order_Status::PREPARED === $order->get_status() ) {
				$order->update_status( 'completed', __( 'Final payment recorded at the store.', 'woocommerce-square-multi-store' ) . ' ' );
			}

			/**
			 * Fires once, when a catering order's payments first cover its whole total. After any hand-over
			 * above, so the order's status is the one the customer will see.
			 *
			 * @param WC_Order $order  Catering order.
			 * @param array    $row    The payment that completed it.
			 * @param bool     $manual Whether staff recorded it.
			 */
			do_action( 'wqms_catering_paid_in_full', $order, $row, $manual );
		}

		// Square shows what has been paid and what is left.
		WQMS_Debug_Log::write( 'mark_paid', sprintf( 'record_payment: %s %s recorded (status %s); sending the update to Square.', isset( $row['method'] ) ? $row['method'] : '', isset( $row['amount'] ) ? $row['amount'] : '', isset( $row['status'] ) ? $row['status'] : '' ), $order );
		WQMS_Order_Sync::queue_catering_update( $order );
	}

	/**
	 * What a payment is for, as Square's Dashboard shows it against the payment.
	 *
	 * Square payments have no metadata field, so the WooCommerce order is named here.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string
	 */
	public static function payment_note( WC_Order $order ) {
		return mb_substr(
			sprintf(
				/* translators: 1: deposit or balance, 2: order ID, 3: catering reference. */
				__( 'Catering %1$s payment. WooCommerce order #%2$s (%3$s)', 'woocommerce-square-multi-store' ),
				self::due_is_deposit( $order ) ? __( 'deposit', 'woocommerce-square-multi-store' ) : __( 'balance', 'woocommerce-square-multi-store' ),
				$order->get_id(),
				(string) $order->get_meta( WQMS_Catering::META_REF, true )
			),
			0,
			500
		);
	}

	/**
	 * The Square payment a refund can come from: a completed online payment with
	 * enough left in it. Newest first.
	 *
	 * @param WC_Order $order  Catering order.
	 * @param float    $amount Amount to refund.
	 * @return string Payment ID, or '' when no single payment can cover it.
	 */
	public static function refundable_payment( WC_Order $order, $amount ) {
		foreach ( array_reverse( self::payments( $order ) ) as $row ) {
			if ( 'square' === $row['method'] && 'completed' === $row['status'] && '' !== (string) $row['id'] ) {
				$left = (float) $row['amount'] - (float) ( isset( $row['refunded'] ) ? $row['refunded'] : 0 );

				if ( $left + 0.005 >= (float) $amount ) {
					return (string) $row['id'];
				}
			}
		}

		return '';
	}

	/**
	 * Remember that part of a payment has been refunded.
	 *
	 * @param WC_Order $order  Catering order.
	 * @param string   $id     Square payment ID.
	 * @param float    $amount Amount refunded.
	 * @return void
	 */
	public static function note_refunded( WC_Order $order, $id, $amount ) {
		$rows = self::payments( $order );

		foreach ( $rows as $i => $row ) {
			if ( (string) $row['id'] === (string) $id ) {
				$rows[ $i ]['refunded'] = round( (float) ( isset( $row['refunded'] ) ? $row['refunded'] : 0 ) + (float) $amount, wc_get_price_decimals() );
				break;
			}
		}

		$order->update_meta_data( self::META_PAYMENTS, $rows );
		$order->save_meta_data();
	}

	/**
	 * A readable name for a payment method.
	 *
	 * @param string $method Method key.
	 * @return string
	 */
	public static function method_label( $method ) {
		$labels = array(
			'square' => __( 'online', 'woocommerce-square-multi-store' ),
			'cash'   => __( 'cash at the store', 'woocommerce-square-multi-store' ),
			'card'   => __( 'card at the store', 'woocommerce-square-multi-store' ),
			'other'  => __( 'other, at the store', 'woocommerce-square-multi-store' ),
		);

		return isset( $labels[ $method ] ) ? $labels[ $method ] : (string) $method;
	}

	/* ---------------------------------------------------------------------
	 * The pay page
	 * ------------------------------------------------------------------ */

	/**
	 * Let the pay page take a catering order's deposit or balance, and nothing else.
	 *
	 * @param bool     $needs Whether the order needs payment.
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function filter_needs_payment( $needs, $order ) {
		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return $needs;
		}

		return self::amount_due( $order ) > 0;
	}

	/**
	 * Say what this payment is for, above the pay form.
	 *
	 * @param WC_Order $order Order being paid.
	 * @return void
	 */
	public static function render_pay_notice( $order = null ) {
		// The hook between the summary and the payment section passes no order: take it from the pay page's own URL.
		if ( ! $order instanceof WC_Order ) {
			global $wp;

			$order_id = isset( $wp->query_vars['order-pay'] ) ? absint( $wp->query_vars['order-pay'] ) : 0;
			$order    = $order_id ? wc_get_order( $order_id ) : null;
		}

		if ( ! function_exists( 'wc_print_notice' ) || ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$due = self::amount_due( $order );

		if ( $due <= 0 ) {
			return;
		}

		$text = sprintf(
			/* translators: 1: deposit or remaining balance, 2: amount due now, 3: order total, 4: left to pay afterwards. */
			__( 'You are paying the %1$s of %2$s now, not the whole order total of %3$s. %4$s', 'woocommerce-square-multi-store' ),
			self::due_is_deposit( $order ) ? __( 'upfront deposit', 'woocommerce-square-multi-store' ) : __( 'remaining balance', 'woocommerce-square-multi-store' ),
			wp_strip_all_tags( wc_price( $due ) ),
			wp_strip_all_tags( wc_price( (float) $order->get_total() ) ),
			self::remaining( $order ) - $due > 0
				? sprintf(
					/* translators: %s: amount. */
					__( '%s remains to be paid afterwards.', 'woocommerce-square-multi-store' ),
					wp_strip_all_tags( wc_price( self::remaining( $order ) - $due ) )
				)
				: ''
		);

		/**
		 * Filter the sentence above the pay form that says what is being paid.
		 *
		 * @param string   $text  Notice text.
		 * @param WC_Order $order Catering order.
		 * @param float    $due   Amount due now.
		 */
		wc_print_notice( (string) apply_filters( 'wqms_catering_pay_notice', $text, $order, $due ), 'notice' );
	}

	/**
	 * Add "Due now" to the totals the pay page lists.
	 *
	 * @param array    $rows  Total rows.
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public static function filter_pay_totals( $rows, $order ) {
		if ( ! $order instanceof WC_Order || ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) || ! WQMS_Catering::is_catering_order( $order ) ) {
			return $rows;
		}

		$due = self::amount_due( $order );

		if ( $due > 0 ) {
			// The upfront payment is named as such when only part of the order is paid now (an order from the threshold up);
			// when it is the whole order (under the threshold) there is no row. The later balance stays "Due now".
			if ( ! self::due_is_deposit( $order ) ) {
				$label = __( 'Due now:', 'woocommerce-square-multi-store' );
			} elseif ( round( self::remaining( $order ) - $due, wc_get_price_decimals() ) > 0 ) {
				$label = __( 'Upfront payment:', 'woocommerce-square-multi-store' );
			} else {
				// The whole order is paid now: the Total row already says it, so there is no extra row.
				return $rows;
			}

			$rows['wqms_due_now'] = array(
				'label' => $label,
				'value' => wc_price( $due ),
			);
		}

		return $rows;
	}

	/**
	 * Let whoever holds a catering order's pay link pay it, without logging in.
	 *
	 * WooCommerce checks the order key, then separately asks whether this visitor may pay: a visitor who is
	 * logged out is sent to a login form when the order belongs to an account, and one logged in as somebody
	 * else is refused. For a catering order (paid in store, by QR or from the email) the key is the credential,
	 * as with any payment link. The permission is granted only while the visitor is on that order's own
	 * pay page with its correct key; nowhere else, and for no other kind of order. Submitting the pay form
	 * needs the key and WooCommerce's form token only, so nothing else has to change.
	 *
	 * @param array $allcaps All the user's capabilities.
	 * @param array $caps    Required capabilities.
	 * @param array $args    [0] capability, [1] user ID, [2] order ID.
	 * @return array
	 */
	public static function filter_pay_for_order_cap( $allcaps, $caps, $args ) {
		if ( empty( $args[0] ) || 'pay_for_order' !== $args[0] || empty( $args[2] ) || ! empty( $allcaps['pay_for_order'] ) ) {
			return $allcaps;
		}

		$order = wc_get_order( absint( $args[2] ) );

		if ( self::is_keyed_pay_page( $order ) ) {
			$allcaps['pay_for_order'] = true;
		}

		return $allcaps;
	}

	/**
	 * Skip WooCommerce's "verify your email" step on a catering order's own pay page.
	 *
	 * WooCommerce asks a visitor it cannot identify (not the logged-in owner, no matching email in the session)
	 * to type the order's billing email, once the 10-minute grace period after the order was placed is over.
	 * Catering orders are paid days later, from a QR code or an email link, so it always asked. The order key in
	 * the link is the credential. Only the pay page of a catering order with its correct key is exempt; the
	 * thank-you page, ordinary orders and every other case keep the check. The pay form's own submit never
	 * looked at the email, so nothing else changes.
	 *
	 * @param bool     $required Whether WooCommerce wants the email verified.
	 * @param WC_Order $order    The order.
	 * @param string   $context  `order-pay` or `order-received`.
	 * @return bool
	 */
	public static function filter_email_verification( $required, $order = null, $context = '' ) {
		if ( $required && 'order-pay' === $context && self::is_keyed_pay_page( $order ) ) {
			return false;
		}

		return $required;
	}

	/**
	 * Whether this request is the pay page of this catering order, opened with the order's correct key.
	 *
	 * @param WC_Order|mixed $order Order.
	 * @return bool
	 */
	private static function is_keyed_pay_page( $order ) {
		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return false;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading the pay link; the order key is the credential and is checked below.
		$key = isset( $_GET['key'], $_GET['pay_for_order'] ) && is_string( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable

		if ( '' === $key || absint( get_query_var( 'order-pay' ) ) !== $order->get_id() ) {
			return false;
		}

		return hash_equals( (string) $order->get_order_key(), (string) $key );
	}

	/**
	 * The "Pay Now" link: the pay page of the catering order itself.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string Empty when nothing can be paid online right now.
	 */
	public static function pay_now_url( WC_Order $order ) {
		// An order that gets (or has) a Square invoice: one link that leads to the invoice's payment page once it exists.
		$balance = WQMS_Square_Invoice::balance_url( $order );

		if ( '' !== $balance ) {
			return $balance;
		}

		if ( self::amount_due( $order ) <= 0 ) {
			return '';
		}

		return $order->get_checkout_payment_url();
	}

	/* ---------------------------------------------------------------------
	 * Confirmation
	 * ------------------------------------------------------------------ */

	/**
	 * Move a catering order from Pending Payment to Preparing, once.
	 *
	 * @param WC_Order $order Catering order.
	 * @param string   $via   `deposit` (paid online), `recorded` (recorded by staff) or `store` (will pay at the store).
	 * @return bool Whether it moved.
	 */
	public static function confirm( WC_Order $order, $via ) {
		if ( self::$busy || ! WQMS_Catering::is_catering_order( $order ) || 'pending' !== $order->get_status() ) {
			if ( WQMS_Catering::is_catering_order( $order ) ) {
				WQMS_Debug_Log::write( 'confirm_refused', sprintf( 'Confirm via "%s" did nothing: status is "%s" (must be pending) and busy=%s.', $via, $order->get_status(), self::$busy ? 'yes' : 'no' ), $order );
			}

			return false;
		}

		WQMS_Debug_Log::write( 'confirm', sprintf( 'Confirming via "%s": moving Pending Payment to Preparing.', $via ), $order );

		self::$busy = true;

		try {
			$via   = in_array( $via, array( 'store', 'recorded' ), true ) ? $via : 'deposit';
			$notes = array(
				'store'    => __( 'The customer confirmed they will pay at the store.', 'woocommerce-square-multi-store' ),
				'recorded' => __( 'The upfront deposit was recorded by staff.', 'woocommerce-square-multi-store' ),
				'deposit'  => self::remaining( $order ) <= 0
					? __( 'The catering order was paid in full online.', 'woocommerce-square-multi-store' )
					: __( 'The upfront deposit was paid online.', 'woocommerce-square-multi-store' ),
			);

			$order->update_meta_data( self::META_VIA, $via );

			if ( '' === (string) $order->get_meta( '_wqms_environment', true ) ) {
				$order->update_meta_data( '_wqms_environment', WQMS::get_environment() );
			}

			$order->save_meta_data();

			// The Square push and the store email follow from the transition: see on_preparing().
			$order->update_status( 'processing', $notes[ $via ] . ' ' );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering confirmation failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		self::$busy = false;

		return true;
	}

	/**
	 * A catering order has just become Preparing: send it to Square and tell the store.
	 *
	 * Tied to the status transition, so every route into Preparing behaves the same. Both
	 * steps are once-only (Square's ticket is keyed to the order; the store email keeps a
	 * sent flag), so a repeat of the transition does nothing more. Never throws.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_preparing( $order_id, $order = null ) {
		try {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

			if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) ) {
				WQMS_Debug_Log::write( 'on_preparing_ignored', 'The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.', $order ? $order : (int) $order_id );

				return;
			}

			WQMS_Debug_Log::write( 'on_preparing_entered', 'The Preparing hook ran for this catering order.', $order );

			if ( '' === (string) $order->get_meta( '_wqms_environment', true ) ) {
				$order->update_meta_data( '_wqms_environment', WQMS::get_environment() );
				$order->save_meta_data();
			}

			$store_id = (string) $order->get_meta( '_wqms_store_id', true );

			WQMS_Order_Sync::trace(
				$order,
				'info',
				'catering_preparing',
				sprintf(
					'Catering order reached Preparing (confirmed via "%s"). Order sync on: %s. Store found: %s.',
					(string) $order->get_meta( self::META_VIA, true ) . (string) $order->get_meta( '_wqms_catering_via', true ),
					WQMS_Order_Sync::is_enabled() ? 'yes' : 'NO',
					'' !== $store_id && null !== WQMS_Store::get_store( $store_id ) ? 'yes' : 'NO'
				)
			);

			if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
				$text = __( 'This catering order is Preparing but has no valid store, so it was not sent to Square and no store was emailed. Assign a store, then use "Sync order to Square".', 'woocommerce-square-multi-store' );

				$order->add_order_note( $text );
				WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::OUT, 'warning', 'catering_push_skipped', sprintf( 'Catering order %d is Preparing without a valid store: not sent to Square.', $order->get_id() ), array( 'order_id' => $order->get_id() ) );

				return;
			}

			// The store sees the order in Square, with what is paid and what is left.
			if ( WQMS_Order_Sync::is_enabled() ) {
				// Sent in this request, not left to the background runner (see WQMS_Order_Sync::push_now()).
				$sent = WQMS_Order_Sync::push_now( $order->get_id() );
				$order->add_order_note(
					$sent
						? __( 'Sent to Square.', 'woocommerce-square-multi-store' )
						: __( 'Sending to Square did not finish straight away; it will be retried automatically. See the Logs tab.', 'woocommerce-square-multi-store' )
				);
				WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::OUT, $sent ? 'info' : 'warning', 'catering_push_queued', sprintf( 'Catering order %d is Preparing: %s.', $order->get_id(), $sent ? 'sent to Square' : 'immediate send did not finish, retry arranged' ), array( 'order_id' => $order->get_id(), 'store_id' => $store_id ) );
			} else {
				$order->add_order_note( __( 'Square order sync is switched off in the Square settings, so this order was not sent to Square.', 'woocommerce-square-multi-store' ) );
				WQMS_Order_Sync::trace( $order, 'warning', 'catering_push_skipped', 'Not sent to Square: "Square order sync" is switched off in the Square settings.' );
			}

			WQMS_Catering_Emails::send_store_email( $order );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering Preparing step failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
			WQMS_Order_Sync::trace( $order_id, 'error', 'catering_preparing_exception', sprintf( 'The Preparing step threw %s in %s:%d: %s', get_class( $e ), basename( $e->getFile() ), $e->getLine(), $e->getMessage() ), true );
		}
	}

	/**
	 * Debug log: every status change of a catering order, with who and what caused it.
	 * Logging only.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public static function log_transition( $order_id, $from, $to, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$caller = '';

		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 14 ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
			if ( isset( $frame['class'] ) && 0 === strpos( $frame['class'], 'WQMS_' ) && ! in_array( $frame['function'], array( 'log_transition', 'trace' ), true ) ) {
				$caller = $frame['class'] . '::' . $frame['function'];
				break;
			}
		}

		WQMS_Debug_Log::write( 'status_changed', sprintf( 'Status "%s" -> "%s" (caused by %s).', $from, $to, '' !== $caller ? $caller : 'WooCommerce / another plugin / the dropdown' ), $order );

		if ( 'processing' === $to ) {
			WQMS_Debug_Log::snapshot( $order, 'snapshot_at_preparing' );
		}
	}

	/**
	 * Log a catering order that reaches Preparing by a route on_preparing() does not
	 * listen to (for example from Failed or Cancelled), so a missing Square push is
	 * explained in the Logs tab. Logging only: it changes nothing.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public static function log_uncovered_transition( $order_id, $from, $to, $order = null ) {
		if ( 'processing' !== $to || in_array( $from, array( 'pending', 'on-hold' ), true ) ) {
			return;
		}

		WQMS_Order_Sync::trace( $order instanceof WC_Order ? $order : $order_id, 'warning', 'catering_uncovered_transition', sprintf( 'Moved from "%s" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".', $from ) );
	}

	/**
	 * Make sure the hourly catch-up is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_catch_up() {
		if ( ! wp_next_scheduled( self::CATCH_UP_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CATCH_UP_HOOK );
		}
	}

	/**
	 * Queue the Square push for catering orders that are Preparing or later, have a store and
	 * were never queued (no sync state, no Square order), changed in the last week. Orders that
	 * failed or are blocked have a sync state and are left for a person: they are not retried here.
	 *
	 * @return int How many were queued.
	 */
	public static function catch_up() {
		$queued = 0;

		try {
			if ( ! WQMS_Order_Sync::is_enabled() ) {
				return 0;
			}

			$orders = wc_get_orders(
				array(
					'limit'        => 25,
					'status'       => array( 'processing', WQMS_Order_Status::PREPARED, 'completed' ),
					'date_modified' => '>' . ( time() - WEEK_IN_SECONDS ),
					'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A small hourly query, limited to 25 recent orders.
						'relation' => 'AND',
						array( 'key' => WQMS_Catering::META_FLAG, 'value' => 'yes' ),
						array( 'key' => WQMS_Order_Sync::META_SYNC_STATE, 'compare' => 'NOT EXISTS' ),
						array( 'key' => WQMS_Order_Sync::META_ORDER_ID, 'compare' => 'NOT EXISTS' ),
					),
				)
			);

			foreach ( $orders as $order ) {
				if ( '' === (string) $order->get_meta( '_wqms_store_id', true ) ) {
					continue;
				}

				WQMS_Order_Sync::queue_push( $order->get_id() );
				$order->add_order_note( __( 'This order had not been queued for Square, so it was queued now.', 'woocommerce-square-multi-store' ) );
				WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::OUT, 'warning', 'catering_push_caught_up', sprintf( 'Catering order %d was Preparing but had not been queued for Square: queued by the hourly check.', $order->get_id() ), array( 'order_id' => $order->get_id() ) );
				++$queued;
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering Square catch-up failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		return $queued;
	}

	/**
	 * The upfront payment was paid online: send the balance email.
	 *
	 * Only for a deposit paid online. Pay at Store, a waived deposit and a deposit recorded by
	 * staff move the order to Preparing the same way, and send nothing here.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_deposit_paid( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || 'deposit' !== (string) $order->get_meta( self::META_VIA, true ) ) {
			return;
		}

		// A prepay order's confirmation email already carries the "pay the remaining balance online" link.
		if ( WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			return;
		}

		self::send_balance_email( $order->get_id(), $order );
	}

	/**
	 * Tell the customer what is left to pay, with a Pay Remaining link. Once.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function send_balance_email( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || self::remaining( $order ) <= 0 || '' !== (string) $order->get_meta( self::META_BALANCE_SENT, true ) ) {
			return;
		}

		WQMS_Catering_Emails::send_balance_email( $order );
	}

	/* ---------------------------------------------------------------------
	 * Pay at Store
	 * ------------------------------------------------------------------ */

	/**
	 * The signature that makes a Pay at Store link the customer's alone.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string
	 */
	private static function sign( WC_Order $order ) {
		return hash_hmac( 'sha256', $order->get_id() . '|' . $order->get_order_key() . '|pay-at-store', wp_salt( 'auth' ) );
	}

	/**
	 * The signed link that confirms the customer will pay at the store.
	 *
	 * @param WC_Order $order Catering order.
	 * @return string
	 */
	public static function pay_at_store_url( WC_Order $order ) {
		return add_query_arg(
			array(
				self::ARG => $order->get_id(),
				'sig'     => self::sign( $order ),
			),
			$order->get_checkout_order_received_url()
		);
	}

	/**
	 * Show what the customer can do on the order page.
	 *
	 * Pending Payment: pay the deposit now, or confirm they will pay at the store.
	 * Prepared with a balance: pay it now, or pay at the counter.
	 *
	 * @param WC_Order $order Order shown.
	 * @return void
	 */
	public static function render_choices( $order ) {
		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$pending  = 'pending' === $order->get_status();
		$prepared = WQMS_Order_Status::PREPARED === $order->get_status() && self::remaining( $order ) > 0;

		if ( ! $pending && ! $prepared ) {
			return;
		}

		$pay_url = self::pay_now_url( $order );
		$due     = self::amount_due( $order );

		echo '<div class="wqms-catering-pay" style="margin:0 0 24px;padding:16px;border:1px solid #e4e0d3;border-radius:8px;background:#f4f1e8">';

		if ( $pending ) {
			echo '<p style="margin:0 0 12px"><strong>' . esc_html__( 'Your catering order is waiting for payment.', 'woocommerce-square-multi-store' ) . '</strong></p>';
		} else {
			echo '<p style="margin:0 0 12px"><strong>' . esc_html__( 'Your order is ready. You can pay the remaining balance now or at the counter.', 'woocommerce-square-multi-store' ) . '</strong></p>';
		}

		if ( '' !== $pay_url ) {
			printf(
				'<p style="margin:0 0 12px"><a class="button" href="%1$s">%2$s</a></p>',
				esc_url( $pay_url ),
				esc_html(
					sprintf(
						/* translators: %s: amount. */
						$pending ? ( WQMS_Catering_Prepay::is_prepay_order( $order ) ? ( WQMS_Catering_Prepay::is_full_payment_order( $order ) ? __( 'Pay %s', 'woocommerce-square-multi-store' ) : __( 'Pay upfront payment %s', 'woocommerce-square-multi-store' ) ) : __( 'Pay Now: upfront deposit %s', 'woocommerce-square-multi-store' ) ) : __( 'Pay Remaining %s', 'woocommerce-square-multi-store' ),
						WQMS_Catering_Emails::money( $due )
					)
				)
			);
		}

		// A prepay order's upfront amount is always paid online, so it has no "pay at the store" choice.
		if ( $pending && ! WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			printf(
				'<p style="margin:0"><a class="button" href="%1$s">%2$s</a></p>',
				esc_url( self::pay_at_store_url( $order ) ),
				esc_html__( 'Confirm: I will pay at the store', 'woocommerce-square-multi-store' )
			);
		}

		echo '</div>';
	}

	/**
	 * Act on a Pay at Store link.
	 *
	 * Works once: after the order has moved on, the link only returns to the order page.
	 *
	 * @return void
	 */
	public static function handle_pay_at_store() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A signed link, checked below.
		if ( ! isset( $_GET[ self::ARG ], $_GET['sig'] ) || ! is_scalar( $_GET[ self::ARG ] ) || ! is_scalar( $_GET['sig'] ) ) {
			return;
		}

		$id  = absint( wp_unslash( $_GET[ self::ARG ] ) );
		$sig = sanitize_text_field( wp_unslash( $_GET['sig'] ) );
		// phpcs:enable

		$order = $id ? wc_get_order( $id ) : null;

		if ( ! $order || ! WQMS_Catering::is_catering_order( $order ) || ! hash_equals( self::sign( $order ), $sig ) ) {
			WQMS_Debug_Log::write( 'pay_at_store_link_invalid', sprintf( 'Pay at Store link rejected for order id %d (order found: %s, catering: %s, signature valid: %s).', $id, $order ? 'yes' : 'no', $order && WQMS_Catering::is_catering_order( $order ) ? 'yes' : 'no', $order && hash_equals( self::sign( $order ), $sig ) ? 'yes' : 'no' ), $id );

			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		WQMS_Debug_Log::write( 'pay_at_store_clicked', 'Customer opened the Pay at Store link; order status is ' . $order->get_status() . '.', $order );

		// The upfront amount of a prepay order is paid online; an old or shared link cannot confirm it.
		if ( WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			WQMS_Debug_Log::write( 'pay_at_store_refused', 'Refused: a prepay order must pay its upfront amount online.', $order );
			wc_add_notice( __( 'Please pay the upfront amount online to confirm your catering order.', 'woocommerce-square-multi-store' ), 'error' );
			wp_safe_redirect( $order->get_checkout_order_received_url() );
			exit;
		}

		if ( self::confirm( $order, 'store' ) ) {
			wc_add_notice( __( 'Thank you. Your catering order is confirmed and you will pay at the store.', 'woocommerce-square-multi-store' ) );
		}

		wp_safe_redirect( $order->get_checkout_order_received_url() );
		exit;
	}
}
