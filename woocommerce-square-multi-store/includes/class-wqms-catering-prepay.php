<?php
/**
 * Catering prepay flow: the switch, the order marker and the form's store step.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * The catering "prepay" journey, kept apart from the original approval journey.
 *
 * In this journey the customer chooses a pickup store on the catering form, pays the upfront amount
 * straight away, and the order is managed from Square. No administrator approval or store assignment
 * is involved.
 *
 * Built in phases. So far:
 *
 * - Phase 0: the on/off setting (off by default: with it off the plugin behaves exactly as before) and
 *   the order marker, which tells a prepay order from a catering order made under the original approval
 *   journey, so orders already in progress finish the way they started.
 * - Phase 1: the catering form's Pickup store field. The store is chosen in the site's own store popup
 *   (the first-visit one, with its cards and postcode search), opened from the form in a mode that hands
 *   the choice back instead of switching the site's store. Also its server-side check, the upfront and
 *   remaining amounts in the quote, and the chosen store saved on the order.
 * - Phase 3: unpaid orders. A check every ten minutes emails the customer a reminder with their pay link
 *   and, later, cancels a request whose upfront payment never arrived (both times are settings; 0 turns
 *   either off). A declined card changes nothing, so the same link can be used again. The pay page's
 *   wording says "upfront payment" and, when a cancel time is set, the deadline.
 * - Phase 2: no administrator approval. When the request is saved, the order takes the chosen store,
 *   locks the upfront amount and moves to Pending Payment by itself; the form's script is told the pay
 *   page to open. The approval acknowledgement and admin emails are not sent for such an order, and
 *   "Pay at Store" cannot confirm it (the upfront amount is always paid online). If anything stops the
 *   order starting, it simply stays On Hold and follows the original approval journey.
 *
 * Everything is attached through the `wqms_catering_*` hooks in WQMS_Catering, so none of it runs unless
 * the setting is on. Everything is catering only; normal checkout orders never reach any of it.
 */
class WQMS_Catering_Prepay {

	/** Settings key: whether new catering orders use the prepay journey. */
	const SETTING = 'catering_prepay_enabled';

	/** Order meta: marks an order created under the prepay journey. */
	const META_FLAG = '_wqms_prepay';

	/** Order meta: the pickup store the customer chose on the form (an ID from the store registry). */
	const META_STORE = '_wqms_prepay_store';

	/** Order meta: the customer's agreement to the upfront payment (JSON: time, upfront amount, order total). */
	const META_CONSENT = '_wqms_prepay_consent';

	/** Settings key: also settle the Square order, and record the balance here, when the store marks it Ready (for when Square will not let an unpaid order be marked Picked up). */
	const SETTING_SETTLE_READY = 'catering_prepay_settle_at_ready';

	/** Settings keys: minutes after which an unpaid order is reminded / cancelled (0 = never). */
	const SETTING_REMINDER = 'catering_prepay_reminder_minutes';
	const SETTING_CANCEL   = 'catering_prepay_cancel_minutes';

	/** Order meta: when the payment reminder was sent, and when the order was cancelled for not being paid. */
	const META_REMINDED = '_wqms_prepay_reminded';
	const META_EXPIRED  = '_wqms_prepay_expired';

	/** Order meta: when the "order confirmed" email was sent. */
	const META_CONFIRMED_SENT = '_wqms_prepay_confirmed_sent';

	/** Order meta: when the "paid in full" email was sent. */
	const META_PAID_SENT = '_wqms_prepay_paid_sent';

	/** Order meta: when the order was settled early (marked Ready with the "settle when Ready" setting on): the customer still pays the balance at the counter. */
	const META_SETTLED_EARLY = '_wqms_prepay_settled_early';

	/** Order meta: when the "request cancelled" email was sent to the customer. */
	const META_CANCELLED_SENT = '_wqms_prepay_cancelled_sent';

	/** Whether a balance is being recorded from a Square update (no "paid in full" email: the Picked Up email is the final one). */
	private static $handing_over = false;

	/** The recurring check of unpaid orders, and the schedule it runs on. */
	const SWEEP_HOOK     = 'wqms_prepay_sweep';
	const SWEEP_INTERVAL = 'wqms_ten_minutes';

	/**
	 * Register hooks. Every callback checks the setting itself, so with it off nothing changes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wqms_catering_form_after_details', array( __CLASS__, 'render_store_field' ) );
		add_filter( 'wqms_catering_script_data', array( __CLASS__, 'filter_script_data' ) );
		add_filter( 'wqms_catering_quote', array( __CLASS__, 'filter_quote' ), 10, 2 );
		add_filter( 'wqms_catering_submit_checks', array( __CLASS__, 'filter_submit_checks' ), 10, 3 );
		add_action( 'wqms_catering_order_prepare', array( __CLASS__, 'prepare_order' ) );

		// Phase 2: the request goes straight to payment (priority 5, before the request emails at 10).
		add_action( 'wqms_catering_request_created', array( __CLASS__, 'start_payment' ), 5 );
		add_filter( 'wqms_catering_send_request_emails', array( __CLASS__, 'filter_send_request_emails' ), 10, 2 );
		add_filter( 'wqms_catering_submit_response', array( __CLASS__, 'filter_submit_response' ), 10, 2 );

		// Phase 3: the pay page's wording, and what happens to an order that is never paid. The check runs
		// whatever the switch says, so orders already started are always looked after.
		add_filter( 'wqms_catering_pay_notice', array( __CLASS__, 'filter_pay_notice' ), 10, 3 );
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedule' ) );
		add_action( 'init', array( __CLASS__, 'schedule_sweep' ) );
		add_action( self::SWEEP_HOOK, array( __CLASS__, 'sweep' ) );
		add_filter( 'woocommerce_email_enabled_cancelled_order', array( __CLASS__, 'filter_cancelled_email' ), 10, 2 );

		// Phase 4: tell the customer their order is confirmed once the upfront payment has moved it to Preparing.
		// Priority 30: after the Square push and store email (20) and the balance email (25).
		add_action( 'woocommerce_order_status_pending_to_processing', array( __CLASS__, 'on_confirmed' ), 30, 2 );

		// Phase 4: tell the customer when the remaining balance has been received and the order is paid in full.
		add_action( 'wqms_catering_paid_in_full', array( __CLASS__, 'on_paid_in_full' ), 10, 3 );

		// Phase 6: the store takes the remaining balance and hands the order over in Square.
		add_action( 'wqms_square_order_before_apply', array( __CLASS__, 'on_square_update' ), 10, 2 );
	}

	/**
	 * The setting shown on the plugin's settings screen.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING => array(
				'title'       => __( 'Catering prepay flow', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Customers choose a store and pay the upfront amount straight away (no administrator approval)', 'woocommerce-square-multi-store' ),
				'description' => __( 'When on, a new catering order skips approval and store assignment: the customer picks the pickup store on the catering form and pays the upfront amount at once, and the order is then managed from Square. Catering orders already waiting for approval are not affected. Leave off to keep the original approval journey.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
				'desc_tip'    => false,
			),
			self::SETTING_SETTLE_READY => array(
				'title'       => __( 'Settle Square when the order is Ready', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Mark the order paid in Square as soon as the store marks it Ready', 'woocommerce-square-multi-store' ),
				'description' => __( 'Leave off if Square lets the store mark an unpaid order Picked up: the balance is then recorded when the order is Picked up. Switch on only if Square refuses that. The remaining balance is then recorded here and in Square as soon as the store marks the order Ready, which lets the store mark it Picked up. Square then shows the order Paid before the balance has been collected, so the store must collect it at the counter and must not also ring it up in Square. Used only when the prepay flow is on.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
				'desc_tip'    => false,
			),
			self::SETTING_REMINDER => array(
				'title'             => __( 'Unpaid order reminder (minutes)', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'How long after a customer reaches the pay page without paying they are emailed a reminder with their pay link. 0 sends no reminder. Used only when the prepay flow is on.', 'woocommerce-square-multi-store' ),
				'default'           => '60',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( 'WQMS_Catering', 'sanitize_limit' ),
			),
			self::SETTING_CANCEL => array(
				'title'             => __( 'Cancel unpaid orders after (minutes)', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'How long after a customer reaches the pay page without paying the request is cancelled automatically. 1440 is one day. 0 never cancels. A reminder is only sent while this is later than the reminder time.', 'woocommerce-square-multi-store' ),
				'default'           => '1440',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( 'WQMS_Catering', 'sanitize_limit' ),
			),
		);
	}

	/**
	 * Whether a paid prepay order is still waiting for the store to start it.
	 *
	 * After the upfront payment the website order is Preparing (that is what keeps payments, the Square push and
	 * the emails working), but the customer is told "Order received" until the store marks the order In progress
	 * in Square. Customer-facing wording only: nothing about the order's real status changes.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_awaiting_store( $order ) {
		if ( ! $order instanceof WC_Order || ! self::is_prepay_order( $order ) || 'processing' !== $order->get_status() ) {
			return false;
		}

		// Square's pickup state: New (PROPOSED) until the store marks it In progress (RESERVED). Not in Square yet counts as New.
		return in_array( (string) $order->get_meta( WQMS_Order_Sync::META_STATE, true ), array( '', 'PROPOSED' ), true );
	}

	/**
	 * The order status as the customer is told it: "Order received" until the store starts it, else the usual name.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function customer_status_label( $order ) {
		return self::is_awaiting_store( $order ) ? __( 'Order received', 'woocommerce-square-multi-store' ) : wc_get_order_status_name( $order->get_status() );
	}

	/**
	 * Whether new catering orders use the prepay journey.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$enabled = 'yes' === WQMS::get_setting( self::SETTING, 'no' );

		/**
		 * Filter whether new catering orders use the prepay journey.
		 *
		 * @param bool $enabled Whether the setting is on.
		 */
		return (bool) apply_filters( 'wqms_catering_prepay_enabled', $enabled );
	}

	/**
	 * Whether an order was created under the prepay journey.
	 *
	 * Decided by the marker on the order, not by the setting, so switching the setting off later does
	 * not change how an existing order behaves.
	 *
	 * @param WC_Order|int|mixed $order Order or ID.
	 * @return bool
	 */
	public static function is_prepay_order( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );

		return $order && WQMS_Catering::is_catering_order( $order ) && 'yes' === $order->get_meta( self::META_FLAG, true );
	}

	/**
	 * Whether a prepay order has been sent to payment (store assigned, upfront amount locked).
	 *
	 * A prepay order that could not be started is not "started": it waits On Hold for an administrator.
	 *
	 * @param WC_Order|int|mixed $order Order or ID.
	 * @return bool
	 */
	public static function is_started( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );

		return $order && self::is_prepay_order( $order ) && '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
	}

	/**
	 * Mark an order as a prepay order. Call before the order is first saved as a catering request.
	 *
	 * @param WC_Order $order Catering order.
	 * @return void
	 */
	public static function mark_order( WC_Order $order ) {
		$order->update_meta_data( self::META_FLAG, 'yes' );
	}

	/* ---------------------------------------------------------------------
	 * Pickup stores
	 * ------------------------------------------------------------------ */

	/**
	 * The stores a customer may collect a catering order from, by store ID.
	 *
	 * A store must be enabled and connected to Square (with a location) in the active environment,
	 * because the upfront payment is taken through its Square account.
	 *
	 * @return array Store records, sorted by name.
	 */
	public static function eligible_stores() {
		$stores = array();

		foreach ( WQMS_Store::get_enabled_stores() as $store_id => $store ) {
			if ( WQMS_Store::is_connected( $store ) ) {
				$stores[ (string) $store_id ] = $store;
			}
		}

		uasort(
			$stores,
			static function ( $a, $b ) {
				return strnatcasecmp( (string) $a['name'], (string) $b['name'] );
			}
		);

		/**
		 * Filter the stores offered for catering pickup.
		 *
		 * @param array $stores Store records keyed by store ID.
		 */
		return (array) apply_filters( 'wqms_catering_pickup_stores', $stores );
	}

	/**
	 * The store ID posted with the form, if it is one of the eligible stores.
	 *
	 * Only called after the catering nonce has been checked.
	 *
	 * @return string Empty when none or not eligible.
	 */
	private static function posted_store_id() {
		$store_id = isset( $_POST['store'] ) ? sanitize_text_field( wp_unslash( $_POST['store'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return ( '' !== $store_id && isset( self::eligible_stores()[ $store_id ] ) ) ? $store_id : '';
	}

	/* ---------------------------------------------------------------------
	 * Amounts
	 * ------------------------------------------------------------------ */

	/**
	 * Whether an order of this total pays everything online (no upfront share, no balance at pickup).
	 *
	 * Orders under the deposit threshold ($300 by default, incl. GST) are paid in full online. From the threshold up, the
	 * customer pays the deposit percentage (25% by default) now and the rest at pickup.
	 *
	 * @param float $total Order total.
	 * @return bool
	 */
	public static function pays_in_full( $total ) {
		return round( (float) $total, wc_get_price_decimals() ) < round( (float) WQMS_Catering::deposit_threshold(), wc_get_price_decimals() );
	}

	/**
	 * What the customer pays online for an order total.
	 *
	 * Under the deposit threshold: the whole total. From the threshold up: the deposit percentage of it (25% by default).
	 *
	 * @param float $total Order total.
	 * @return float
	 */
	public static function upfront_amount( $total ) {
		$decimals = wc_get_price_decimals();
		$total    = round( (float) $total, $decimals );

		if ( self::pays_in_full( $total ) ) {
			return max( 0.0, $total );
		}

		$upfront = round( $total * WQMS_Catering::deposit_percent() / 100, $decimals );

		return max( 0.0, min( $upfront, $total ) );
	}

	/**
	 * Whether a prepay order is paid for entirely by its first (online) payment.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_full_payment_order( $order ) {
		if ( ! $order instanceof WC_Order || ! self::is_prepay_order( $order ) ) {
			return false;
		}

		$decimals = wc_get_price_decimals();
		$deposit  = WQMS_Catering_Payment::deposit_amount( $order );

		return $deposit > 0 && round( (float) $order->get_total() - $deposit, $decimals ) <= 0;
	}

	/**
	 * A price as plain text, e.g. "$40.00".
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Add the upfront and remaining amounts to a catering quote.
	 *
	 * @param array $result Quote.
	 * @param array $items  Items asked for.
	 * @return array
	 */
	public static function filter_quote( $result, $items = array() ) {
		unset( $items );

		if ( ! self::is_enabled() || ! is_array( $result ) || ! isset( $result['total'] ) ) {
			return $result;
		}

		$upfront   = self::upfront_amount( $result['total'] );
		$remaining = max( 0.0, round( (float) $result['total'] - $upfront, wc_get_price_decimals() ) );

		$result['prepay'] = array(
			'percent'       => (float) WQMS_Catering::deposit_percent(),
			'full'          => $remaining <= 0 && $upfront > 0,
			'upfront'       => $upfront,
			'remaining'     => $remaining,
			'upfront_fmt'   => self::money( $upfront ),
			'remaining_fmt' => self::money( $remaining ),
		);

		return $result;
	}

	/* ---------------------------------------------------------------------
	 * The form
	 * ------------------------------------------------------------------ */

	/**
	 * The Pickup store field, shown under the customer's details.
	 *
	 * The store is chosen in the site's own store popup (the one shown on a first visit), opened from here;
	 * the form keeps only the chosen ID in a hidden field and shows its name and address. The customer's
	 * current site store, if it can take catering orders, starts chosen.
	 *
	 * @return void
	 */
	public static function render_store_field() {
		if ( ! self::is_enabled() ) {
			return;
		}

		$stores = self::eligible_stores();
		?>
		<fieldset class="wqms-catering__stores" data-stores>
			<legend class="wqms-catering__sr"><?php esc_html_e( 'Pickup store', 'woocommerce-square-multi-store' ); ?></legend>
			<label class="wqms-catering__flabel" id="wqms-store-label"><?php esc_html_e( 'Pickup store', 'woocommerce-square-multi-store' ); ?> <span class="wqms-catering__req" aria-hidden="true">*</span></label>

			<?php if ( ! $stores ) : ?>
				<p class="wqms-catering__notice-box" role="alert"><?php esc_html_e( 'Catering orders cannot be placed online right now because no pickup store is available. Please contact us.', 'woocommerce-square-multi-store' ); ?></p>
			<?php else : ?>
				<?php $chosen = self::chosen_store_id( $stores ); ?>
				<div class="wqms-catering__store-pick">
					<input type="hidden" name="store" value="<?php echo esc_attr( $chosen ); ?>" data-store-input />
					<?php /* The card is the whole control, like a dropdown: it opens the site's store chooser. */ ?>
					<div class="wqms-catering__store-summary<?php echo '' === $chosen ? ' is-empty' : ''; ?>" data-store-summary data-store-choose role="button" tabindex="0" aria-haspopup="dialog" aria-labelledby="wqms-store-label">
						<span class="wqms-catering__store-text">
							<strong data-store-name><?php echo '' !== $chosen ? esc_html( $stores[ $chosen ]['name'] ) : esc_html__( 'Choose a pickup store', 'woocommerce-square-multi-store' ); ?></strong>
							<span data-store-address<?php echo '' !== $chosen ? ' title="' . esc_attr( WQMS_Store::get_formatted_address( $stores[ $chosen ] ) ) . '"' : ''; ?>><?php echo '' !== $chosen ? esc_html( WQMS_Store::get_formatted_address( $stores[ $chosen ] ) ) : ''; ?></span>
						</span>
						<svg class="wqms-catering__store-chevron" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="5.5 9 12 15.5 18.5 9"/></svg>
					</div>
				</div>
			<?php endif; ?>
		</fieldset>
		<?php
	}

	/**
	 * The store that starts chosen on the form: the only store there is, or the customer's current site store.
	 *
	 * @param array $stores Eligible stores, ID => record.
	 * @return string Store ID, or '' when none starts chosen.
	 */
	private static function chosen_store_id( array $stores ) {
		if ( 1 === count( $stores ) ) {
			return (string) key( $stores );
		}

		if ( $stores && class_exists( 'WQMS_Selector' ) ) {
			$current = (string) WQMS_Selector::get_selected_store_id();

			return isset( $stores[ $current ] ) ? $current : '';
		}

		return '';
	}

	/**
	 * Hand the form's script what it needs for the store step and the prepay wording.
	 *
	 * @param array $data Script data.
	 * @return array
	 */
	public static function filter_script_data( $data ) {
		if ( ! self::is_enabled() || ! is_array( $data ) ) {
			return $data;
		}

		$percent = rtrim( rtrim( number_format( WQMS_Catering::deposit_percent(), 2, '.', '' ), '0' ), '.' ) . '%';
		$stores  = array();

		foreach ( self::eligible_stores() as $store_id => $store ) {
			$stores[ (string) $store_id ] = array(
				'name'    => (string) $store['name'],
				'address' => WQMS_Store::get_formatted_address( $store ),
			);
		}

		$data['prepay']   = true;
		$data['noStores'] = empty( $stores );
		$data['stores']   = $stores;
		$data['allowedStores'] = array_keys( $stores );

		$data['i18n'] = array_merge(
			isset( $data['i18n'] ) && is_array( $data['i18n'] ) ? $data['i18n'] : array(),
			array(
				'needStore'     => __( 'Please choose a pickup store.', 'woocommerce-square-multi-store' ),
				'noStores'      => __( 'Catering orders cannot be placed online right now because no pickup store is available.', 'woocommerce-square-multi-store' ),
				'pickupStore'   => __( 'Pickup store', 'woocommerce-square-multi-store' ),
				'chooseStore'   => __( 'Choose store', 'woocommerce-square-multi-store' ),
				'changeStore'   => __( 'Change store', 'woocommerce-square-multi-store' ),
				'chooserTitle'  => __( 'Where will you collect your catering order?', 'woocommerce-square-multi-store' ),
				'chooserIntro'  => __( 'Choose the store that will prepare your order. This does not change the store you are browsing.', 'woocommerce-square-multi-store' ),
				'chooserMissing' => __( 'The store list could not be opened. Please reload the page and try again.', 'woocommerce-square-multi-store' ),
				/* translators: %s: deposit percentage, for example 25%. */
				'upfrontNow'    => sprintf( __( 'Upfront payment now (%s)', 'woocommerce-square-multi-store' ), $percent ),
				'remainingLater' => __( 'Remaining, paid at pickup', 'woocommerce-square-multi-store' ),
				'prepayNote'    => sprintf(
					/* translators: %s: deposit percentage, for example 25%. */
					__( 'To confirm your catering order you pay the upfront %s on the next step. The remaining balance is paid when you collect your order. Your order is not confirmed until the upfront payment is made.', 'woocommerce-square-multi-store' ),
					$percent
				),
				// An order under the threshold is paid in full online: no upfront share, no balance at pickup.
				'payNowFull'    => __( 'Payment now (the full amount)', 'woocommerce-square-multi-store' ),
				'prepayNoteFull' => __( 'To confirm your catering order you pay the full amount on the next step. Nothing is left to pay at pickup. Your order is not confirmed until the payment is made.', 'woocommerce-square-multi-store' ),
				/* translators: 1: upfront amount, 2: deposit percentage, 3: amount paid at pickup. */
				'consent'       => __( 'I agree to pay the upfront payment of %1$s (%2$s of the order total) now to confirm my catering order. I understand that the remaining %3$s is paid when I collect my order.', 'woocommerce-square-multi-store' ),
				'consentNeeded' => __( 'Please tick the box to agree to the upfront payment before you continue.', 'woocommerce-square-multi-store' ),
				'submit'        => __( 'Continue to payment', 'woocommerce-square-multi-store' ),
				'redirecting'   => __( 'Taking you to payment…', 'woocommerce-square-multi-store' ),
			)
		);

		return $data;
	}

	/* ---------------------------------------------------------------------
	 * Submission
	 * ------------------------------------------------------------------ */

	/**
	 * Refuse a submission that has no valid pickup store.
	 *
	 * @param WP_Error|null $refused Earlier refusal, if any.
	 * @param array         $quote   Quote.
	 * @param string        $email   Customer email.
	 * @return WP_Error|null
	 */
	public static function filter_submit_checks( $refused, $quote = array(), $email = '' ) {
		unset( $email );

		if ( ! self::is_enabled() || is_wp_error( $refused ) ) {
			return $refused;
		}

		// Nothing to pay up front means nothing to start: refuse rather than create an order that cannot move on.
		if ( is_array( $quote ) && isset( $quote['total'] ) && self::upfront_amount( $quote['total'] ) <= 0 ) {
			return new WP_Error( 'wqms_no_total', __( 'Please choose at least one item.', 'woocommerce-square-multi-store' ) );
		}

		if ( '' === self::posted_store_id() ) {
			return new WP_Error(
				'wqms_no_store',
				self::eligible_stores()
					? __( 'Please choose a pickup store.', 'woocommerce-square-multi-store' )
					: __( 'Catering orders cannot be placed online right now because no pickup store is available.', 'woocommerce-square-multi-store' )
			);
		}

		// An order that is not paid in full at once needs the customer's consent to the upfront payment. If the total moved
		// since the review was shown, the form re-shows the review (with the new amounts and a fresh tick box) first, so this
		// only applies to a submission made on the amounts the customer saw.
		if ( self::consent_required( $quote ) && ! self::posted_consent() && self::posted_total_matches( $quote ) ) {
			return new WP_Error( 'wqms_no_consent', __( 'Please tick the box to agree to the upfront payment before you continue.', 'woocommerce-square-multi-store' ) );
		}

		return $refused;
	}

	/**
	 * Whether the customer must agree to the upfront payment for this quote: an order from the threshold up, where only
	 * part is paid now. An order under it is paid in full and needs no such consent.
	 *
	 * @param array $quote Quote.
	 * @return bool
	 */
	public static function consent_required( $quote ) {
		return self::is_enabled() && is_array( $quote ) && isset( $quote['total'] ) && (float) $quote['total'] > 0 && ! self::pays_in_full( $quote['total'] );
	}

	/**
	 * Whether the form posted the consent tick.
	 *
	 * @return bool
	 */
	private static function posted_consent() {
		return ! empty( $_POST['consent'] ) && '0' !== (string) $_POST['consent']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Whether the total the customer was shown is the one the server worked out now.
	 *
	 * @param array $quote Quote.
	 * @return bool
	 */
	private static function posted_total_matches( $quote ) {
		$seen = isset( $_POST['expected'] ) ? sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return '' !== $seen && abs( (float) $seen - (float) $quote['total'] ) <= 0.009;
	}

	/**
	 * Mark the new order as a prepay order and remember the chosen store.
	 *
	 * The store goes in its own meta for now; the next phase moves it to the order's store when the order
	 * is sent to payment. Nothing is sent and no status changes here.
	 *
	 * @param WC_Order $order Order being made, not yet saved as a request.
	 * @return void
	 */
	public static function prepare_order( $order ) {
		if ( ! self::is_enabled() || ! $order instanceof WC_Order ) {
			return;
		}

		$store_id = self::posted_store_id();

		if ( '' === $store_id ) {
			return; // The submission check refuses this before an order is made.
		}

		self::mark_order( $order );
		$order->update_meta_data( self::META_STORE, $store_id );

		// Keep the customer's agreement to the upfront payment (when one was asked for): the amount and when.
		// (The order's own totals are worked out after this, so this uses the total the customer was shown, which the
		// submission has already checked against the server's.)
		$seen = isset( $_POST['expected'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : 0.0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( self::consent_required( array( 'total' => $seen ) ) && self::posted_consent() ) {
			$order->update_meta_data( self::META_CONSENT, wp_json_encode( array( 'at' => time(), 'upfront' => self::upfront_amount( $seen ), 'total' => $seen ) ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Straight to payment (no approval)
	 * ------------------------------------------------------------------ */

	/**
	 * Send a new prepay request to payment: this replaces the administrator's "assign store and approve".
	 *
	 * Gives the order its store, locks the upfront amount, stamps it approved and moves it to Pending
	 * Payment, which is what lets the standard pay page charge the upfront amount (see
	 * WQMS_Catering_Payment::amount_due()). No invoice is sent and `wqms_catering_approved` is not fired:
	 * that is the approval journey. Once only. If anything is missing the order stays On Hold, with a note,
	 * for an administrator to handle the original way. Never throws.
	 *
	 * @param WC_Order $order Order just saved as a catering request (On Hold).
	 * @return void
	 */
	public static function start_payment( $order ) {
		try {
			if ( ! $order instanceof WC_Order || ! self::is_prepay_order( $order ) || '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true ) ) {
				return;
			}

			$store_id = (string) $order->get_meta( self::META_STORE, true );
			$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;
			$upfront  = self::upfront_amount( $order->get_total() );

			if ( null === $store || ! WQMS_Store::is_connected( $store ) || $upfront <= 0 ) {
				$why = null === $store
					? __( 'the chosen store no longer exists', 'woocommerce-square-multi-store' )
					: ( $upfront <= 0 ? __( 'there is no upfront amount to pay', 'woocommerce-square-multi-store' ) : __( 'the chosen store is not connected to Square', 'woocommerce-square-multi-store' ) );

				$order->add_order_note(
					sprintf(
						/* translators: %s: reason. */
						__( 'Prepay could not start (%s), so this request is waiting for an administrator, as in the original journey.', 'woocommerce-square-multi-store' ),
						$why
					)
				);
				WQMS_Debug_Log::write( 'prepay_not_started', 'Prepay could not start: ' . $why . '.', $order );

				return;
			}

			$decimals = wc_get_price_decimals();

			$order->update_meta_data( '_wqms_store_id', $store_id );
			$order->update_meta_data( WQMS_Catering_Admin::META_DEPOSIT, wc_format_decimal( $upfront, $decimals ) );
			$order->update_meta_data( WQMS_Catering_Admin::META_APPROVED_AT, time() );
			$order->save();

			$order->add_order_note(
				sprintf(
					/* translators: 1: store name, 2: upfront amount. */
					__( 'Prepay: store %1$s, upfront payment %2$s. Waiting for the customer to pay online.', 'woocommerce-square-multi-store' ),
					$store['name'],
					wp_strip_all_tags( wc_price( $upfront ) )
				)
			);

			WQMS_Debug_Log::write( 'prepay_started', sprintf( 'Prepay started: store "%s", upfront %s of %s.', $store_id, wc_format_decimal( $upfront, $decimals ), wc_format_decimal( $order->get_total(), $decimals ) ), $order );

			// The approved stamp is already set, so the approval hook on this change leaves the order alone.
			$order->update_status( 'pending' );

			/**
			 * Fires when a prepay catering order has been sent to payment.
			 *
			 * @param WC_Order $order Order, now Pending Payment with its store and upfront amount.
			 */
			do_action( 'wqms_catering_prepay_started', $order );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering prepay start failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
			WQMS_Debug_Log::write( 'prepay_start_error', 'Prepay start threw ' . get_class( $e ) . ': ' . $e->getMessage(), $order instanceof WC_Order ? $order : 0 );
		}
	}

	/**
	 * Do not send "request received, under review" or the admin alert for an order already sent to payment.
	 *
	 * An order that could not start still gets them, so an administrator hears about it.
	 *
	 * @param bool           $send  Whether to send them.
	 * @param WC_Order|mixed $order Order.
	 * @return bool
	 */
	public static function filter_send_request_emails( $send, $order = null ) {
		return ( $send && ! self::is_started( $order ) ) ? true : false;
	}

	/**
	 * Tell the form's script where to send the customer: the order's pay page.
	 *
	 * @param array          $response Response data.
	 * @param WC_Order|mixed $order    The new order.
	 * @return array
	 */
	public static function filter_submit_response( $response, $order = null ) {
		if ( ! is_array( $response ) || ! $order instanceof WC_Order || ! self::is_started( $order ) || 'pending' !== $order->get_status() ) {
			return $response;
		}

		$url = WQMS_Catering_Payment::pay_now_url( $order );

		if ( '' !== $url ) {
			$response['pay_url'] = $url;
		}

		return $response;
	}

	/* ---------------------------------------------------------------------
	 * Unpaid orders: pay page wording, reminder and automatic cancel
	 * ------------------------------------------------------------------ */

	/**
	 * Minutes before an unpaid order is reminded. 0 = never.
	 *
	 * @return int
	 */
	public static function reminder_minutes() {
		return max( 0, (int) apply_filters( 'wqms_catering_prepay_reminder_minutes', (int) WQMS::get_setting( self::SETTING_REMINDER, '60' ) ) );
	}

	/**
	 * Minutes before an unpaid order is cancelled. 0 = never.
	 *
	 * @return int
	 */
	public static function cancel_minutes() {
		return max( 0, (int) apply_filters( 'wqms_catering_prepay_cancel_minutes', (int) WQMS::get_setting( self::SETTING_CANCEL, '1440' ) ) );
	}

	/**
	 * When an unpaid order will be cancelled, as a timestamp.
	 *
	 * @param WC_Order $order Prepay order.
	 * @return int 0 when it will not be cancelled.
	 */
	public static function deadline( WC_Order $order ) {
		$minutes = self::cancel_minutes();
		$started = (int) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );

		return ( $minutes > 0 && $started > 0 ) ? $started + $minutes * MINUTE_IN_SECONDS : 0;
	}

	/**
	 * The cancel deadline for a customer, in the site's timezone ("2 December 2026 3:40 pm").
	 *
	 * @param WC_Order $order Prepay order.
	 * @return string Empty when the order will not be cancelled.
	 */
	public static function deadline_text( WC_Order $order ) {
		$at = self::deadline( $order );

		return $at ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at ) : '';
	}

	/**
	 * Say "upfront payment" on the pay page, with the amount still to pay afterwards and the deadline.
	 *
	 * Only while the upfront payment is what is due; the later balance keeps the standard wording.
	 *
	 * @param string   $text  Standard notice text.
	 * @param WC_Order $order Order being paid.
	 * @param float    $due   Amount due now.
	 * @return string
	 */
	public static function filter_pay_notice( $text, $order = null, $due = 0.0 ) {
		if ( ! $order instanceof WC_Order || ! self::is_prepay_order( $order ) || ! WQMS_Catering_Payment::due_is_deposit( $order ) ) {
			return $text;
		}

		$after = max( 0.0, round( WQMS_Catering_Payment::remaining( $order ) - (float) $due, wc_get_price_decimals() ) );

		if ( $after <= 0 ) {
			// Under the threshold: the whole order is paid now.
			$text = sprintf(
				/* translators: %s: the amount to pay, which is the whole order. */
				__( 'Pay %s to confirm your catering order. This is the full amount, so nothing is left to pay at pickup.', 'woocommerce-square-multi-store' ),
				self::money( $due )
			);
		} else {
			$text = sprintf(
				/* translators: 1: upfront amount, 2: amount paid at pickup. */
				__( 'Pay the upfront payment of %1$s to confirm your catering order. The remaining %2$s is paid when you collect your order.', 'woocommerce-square-multi-store' ),
				self::money( $due ),
				self::money( $after )
			);
		}

		$deadline = self::deadline_text( $order );

		if ( '' !== $deadline ) {
			$text .= ' ' . sprintf(
				/* translators: %s: date and time. */
				__( 'Please pay by %s, or the request will be cancelled.', 'woocommerce-square-multi-store' ),
				$deadline
			);
		}

		return $text;
	}

	/**
	 * The upfront payment arrived and the order is now Preparing: email the customer where it stands.
	 *
	 * Once only (the email records the send). A prepay order only; the original journey's customer email is
	 * the invoice sent at approval. Never throws, and never holds up the payment: the order is already
	 * confirmed by the time this runs.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order.
	 * @return void
	 */
	public static function on_confirmed( $order_id, $order = null ) {
		try {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

			if ( ! $order || ! self::is_prepay_order( $order ) ) {
				return;
			}

			WQMS_Catering_Emails::send_prepay_confirmed( $order );
			WQMS_Catering_Emails::send_prepay_admin( $order );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering order confirmed step failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * The remaining balance has been received, so the order is paid in full: tell the customer.
	 *
	 * For a prepay order, and only when the payment that completed it was a balance payment (so the confirmed
	 * email, not this one, covers an order paid in full at the first payment). Whoever took the money, the
	 * website pay link, the store's till or Square, the customer hears the same thing. Once only. Never
	 * throws and never holds up the payment.
	 *
	 * @param WC_Order $order  Catering order.
	 * @param array    $row    The payment that completed it.
	 * @param bool     $manual Whether staff recorded it.
	 * @return void
	 */
	public static function on_paid_in_full( $order, $row = array(), $manual = false ) {
		unset( $manual );

		try {
			if ( ! $order instanceof WC_Order || ! self::is_prepay_order( $order ) ) {
				return;
			}

			// The store handed the order over in Square at the same moment: the Picked Up email says "paid in full".
			if ( self::$handing_over ) {
				return;
			}

			// Picked up in Square and held for this payment: the order completes next, and its Picked Up email says paid in full.
			if ( '1' === (string) $order->get_meta( WQMS_Square_Invoice::META_HELD, true ) ) {
				return;
			}

			if ( ! is_array( $row ) || ! isset( $row['kind'] ) || 'balance' !== $row['kind'] ) {
				return;
			}

			WQMS_Catering_Emails::send_prepay_paid( $order );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering paid in full step failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Square shows the order handed over (Picked Up): record the balance as paid here, before the status follows.
	 *
	 * The store manages the order in Square. Taking the balance at the counter (card, cash or any other way)
	 * and marking the order Picked Up is the whole job, so a prepay order that Square shows as Picked Up has its
	 * remaining balance recorded as paid at the store. Nothing before Picked Up records it, not even a payment the
	 * store has already taken on the Square ticket (it is read when the order is Picked Up). From there the
	 * usual steps follow on their own: the order is stamped paid in full, the Square ticket is closed as paid
	 * if it is not yet (the store's own payment is left alone). The customer is emailed only at the end: the
	 * Picked Up email, which says the order is paid in full, goes out when the status moves to Picked Up, after
	 * the balance is recorded and Square is marked paid. No "paid in full" email is sent from here, even if the
	 * store has taken the payment but not yet marked the order Picked Up.
	 *
	 * Runs only for a prepay order that still owes a balance, so it does nothing a second time. Never throws.
	 *
	 * @param WC_Order $order        Website order.
	 * @param array    $square_order Square order object.
	 * @return void
	 */
	public static function on_square_update( $order, $square_order = array() ) {
		try {
			if ( ! $order instanceof WC_Order || ! is_array( $square_order ) || ! self::is_prepay_order( $order ) ) {
				return;
			}

			if ( ! in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED, 'completed' ), true ) ) {
				return;
			}

			// A balance on a Square invoice is settled on the invoice: the payment comes back from there (never guessed
			// from the pickup). Look at the invoice again now, in case the payment has just been made.
			if ( WQMS_Square_Invoice::has_invoice( $order ) && 'PAID' !== WQMS_Square_Invoice::status( $order ) ) {
				WQMS_Square_Invoice::queue_sync( $order );

				return;
			}

			$owed = WQMS_Catering_Payment::remaining( $order );

			if ( $owed <= 0 ) {
				return;
			}

			$f_state = '';

			foreach ( (array) ( isset( $square_order['fulfillments'] ) ? $square_order['fulfillments'] : array() ) as $fulfillment ) {
				if ( is_array( $fulfillment ) && ( ! isset( $fulfillment['type'] ) || 'PICKUP' === $fulfillment['type'] ) ) {
					$f_state = isset( $fulfillment['state'] ) ? (string) $fulfillment['state'] : '';
					break;
				}
			}

			$o_state = isset( $square_order['state'] ) ? (string) $square_order['state'] : '';

			if ( 'CANCELED' === $o_state || 'CANCELED' === $f_state ) {
				return;
			}

			// What Square holds against the ticket: payments the store took on it.
			$tenders   = array_values( array_filter( (array) ( isset( $square_order['tenders'] ) ? $square_order['tenders'] : array() ), 'is_array' ) );
			$due       = isset( $square_order['net_amount_due_money']['amount'] ) ? (int) $square_order['net_amount_due_money']['amount'] : null;
			$paid      = $tenders && ( 0 === $due || 'COMPLETED' === $o_state );
			$picked_up = 'COMPLETED' === $f_state; // Only the pickup itself counts, never the ticket's own state.

			// The optional fallback: settle when the store marks the order Ready (off unless switched on).
			$at_ready = 'PREPARED' === $f_state && 'yes' === WQMS::get_setting( self::SETTING_SETTLE_READY, 'no' );

			// The balance is recorded only once the store marks the order Picked Up in Square (or, with the optional
			// fallback on, Ready). A payment the store has taken on the ticket is read from the ticket at that moment
			// (its method and amount) but does not move anything on its own: the order stays as it is until Picked Up.
			if ( ! $picked_up && ! $at_ready ) {
				return;
			}

			$method  = 'other';
			$id      = '';
			$types   = array();
			$taken   = 0;
			$known   = array_map( static function ( $meta ) {
				return is_object( $meta ) && isset( $meta->value ) ? (string) $meta->value : '';
			}, (array) $order->get_meta( WQMS_Catering_Payment::META_PAYMENT_ID, false ) );

			foreach ( $tenders as $tender ) {
				$types[] = isset( $tender['type'] ) ? (string) $tender['type'] : '';
				$taken  += isset( $tender['amount_money']['amount'] ) ? (int) $tender['amount_money']['amount'] : 0;

				if ( '' === $id ) {
					$id = isset( $tender['payment_id'] ) ? (string) $tender['payment_id'] : ( isset( $tender['id'] ) ? (string) $tender['id'] : '' );
				}
			}

			// A payment already in the list (the website's own, or this one recorded before) is never added twice.
			if ( '' !== $id && in_array( $id, $known, true ) ) {
				return;
			}

			$types = array_values( array_unique( array_filter( $types ) ) );

			if ( array( 'CASH' ) === $types ) {
				$method = 'cash';
			} elseif ( array( 'CARD' ) === $types ) {
				$method = 'card';
			}

			// The balance is recorded as the website knows it; if the ticket was charged a different amount, say so.
			if ( $paid ) {
				$currency = strtoupper( $order->get_currency() );
				$charged  = WQMS::from_minor_units( $taken, $currency );

				if ( abs( $charged - $owed ) > 0.05 ) {
					$order->add_order_note(
						sprintf(
							/* translators: 1: amount charged on the Square ticket, 2: remaining balance on the website. */
							__( 'The Square ticket was charged %1$s, but the remaining balance here was %2$s. The balance has been recorded as paid; check the difference in Square.', 'woocommerce-square-multi-store' ),
							wp_strip_all_tags( wc_price( $charged ) ),
							wp_strip_all_tags( wc_price( $owed ) )
						)
					);
				}
			}

			if ( $picked_up ) {
				$why = __( 'The store marked the order Picked Up in Square, so the remaining balance has been recorded here as paid at the store.', 'woocommerce-square-multi-store' );
			} else {
				$why = __( 'The store marked the order Ready in Square, so the remaining balance has been recorded here and in Square as paid at the store (the "settle when Ready" setting is on).', 'woocommerce-square-multi-store' );
			}

			// Say exactly what Square showed, so it is clear afterwards why the balance was recorded.
			$why .= ' ' . sprintf(
				/* translators: 1: Square pickup state, 2: Square order state, 3: whether the settle-when-Ready setting is on. */
				__( '(Square pickup: %1$s, Square order: %2$s, "settle when Ready" setting: %3$s.)', 'woocommerce-square-multi-store' ),
				'' !== $f_state ? $f_state : '-',
				'' !== $o_state ? $o_state : '-',
				'yes' === WQMS::get_setting( self::SETTING_SETTLE_READY, 'no' ) ? 'on' : 'off'
			);

			$order->add_order_note( $why );

			// Settled early: it is recorded as paid, but the customer has not paid yet. Emails sent from now until pickup
			// must still ask for the balance at the counter.
			if ( $at_ready && ! $picked_up && ! $paid ) {
				$order->update_meta_data( self::META_SETTLED_EARLY, time() );
				$order->save_meta_data();
			}

			// No "paid in full" email from here. The customer's final email is the Picked Up one, sent only once the
			// store has marked the order Picked Up in Square, after the balance is recorded and Square is marked paid.
			self::$handing_over = true;

			try {
				WQMS_Catering_Payment::record_payment( $order, $owed, $method, 'completed', $id, false );
			} finally {
				self::$handing_over = false;
			}
		} catch ( Throwable $e ) {
			self::$handing_over = false;
			wc_get_logger()->error( 'Catering balance from Square failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Do not send WooCommerce's "Order cancelled" email (to the administrator and, through this plugin, to
	 * the store) for a request cancelled because it was never paid: the store never knew about it.
	 *
	 * @param bool           $enabled Whether the email is enabled.
	 * @param WC_Order|mixed $order   Order.
	 * @return bool
	 */
	public static function filter_cancelled_email( $enabled, $order = null ) {
		return ( $order instanceof WC_Order && '' !== (string) $order->get_meta( self::META_EXPIRED, true ) ) ? false : $enabled;
	}

	/**
	 * Add the ten-minute schedule the unpaid-order check runs on.
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_cron_schedule( $schedules ) {
		if ( ! isset( $schedules[ self::SWEEP_INTERVAL ] ) ) {
			$schedules[ self::SWEEP_INTERVAL ] = array(
				'interval' => 10 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every ten minutes', 'woocommerce-square-multi-store' ),
			);
		}

		return $schedules;
	}

	/**
	 * Make sure the unpaid-order check is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_sweep() {
		if ( ! wp_next_scheduled( self::SWEEP_HOOK ) ) {
			wp_schedule_event( time() + 120, self::SWEEP_INTERVAL, self::SWEEP_HOOK );
		}
	}

	/**
	 * Look after prepay orders that are waiting for their upfront payment: remind, then cancel.
	 *
	 * Looks at the oldest 50 only; anything older than the cancel time has been cancelled, so the list
	 * stays short. Never throws.
	 *
	 * @return array Counts: reminded, expired.
	 */
	public static function sweep() {
		$done = array(
			'reminded' => 0,
			'expired'  => 0,
		);

		try {
			$orders = wc_get_orders(
				array(
					'limit'      => 50,
					'status'     => 'pending',
					'orderby'    => 'date',
					'order'      => 'ASC',
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A small query every ten minutes, limited to 50 unpaid orders.
						'relation' => 'AND',
						array( 'key' => self::META_FLAG, 'value' => 'yes' ),
						array( 'key' => WQMS_Catering_Admin::META_APPROVED_AT, 'compare' => 'EXISTS' ),
					),
				)
			);

			foreach ( $orders as $order ) {
				$result = self::process_unpaid( $order, time() );

				if ( isset( $done[ $result ] ) ) {
					++$done[ $result ];
				}
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering prepay sweep failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		return $done;
	}

	/**
	 * Remind, or cancel, one prepay order that is waiting for its upfront payment.
	 *
	 * Does nothing for an order that is no longer Pending Payment, or that has any payment recorded (even one
	 * still being confirmed by Square): that is not an unpaid order. Cancelling wins over reminding if both
	 * times have passed, for example after the site was down. Never throws.
	 *
	 * @param WC_Order $order Order.
	 * @param int      $now   Current time (a parameter so it can be tested).
	 * @return string `reminded`, `expired` or empty when nothing was done.
	 */
	public static function process_unpaid( $order, $now ) {
		try {
			if ( ! $order instanceof WC_Order || 'pending' !== $order->get_status() || ! self::is_started( $order ) ) {
				return '';
			}

			// A payment that went through, or is still being confirmed, means this is not an unpaid order.
			// A failed or cancelled attempt does not count: the customer still has not paid.
			foreach ( WQMS_Catering_Payment::payments( $order ) as $payment ) {
				if ( isset( $payment['status'] ) && in_array( $payment['status'], array( 'completed', 'pending' ), true ) ) {
					return '';
				}
			}

			$age      = (int) $now - (int) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
			$cancel   = self::cancel_minutes();
			$reminder = self::reminder_minutes();

			if ( $cancel > 0 && $age >= $cancel * MINUTE_IN_SECONDS ) {
				$order->update_meta_data( self::META_EXPIRED, (int) $now );
				$order->save_meta_data();

				$order->update_status(
					'cancelled',
					sprintf(
						/* translators: %s: how long, for example "1 day". */
						__( 'The upfront payment was not made within %s, so this catering request was cancelled automatically.', 'woocommerce-square-multi-store' ),
						human_time_diff( 0, $cancel * MINUTE_IN_SECONDS )
					) . ' '
				);
				WQMS_Debug_Log::write( 'prepay_expired', sprintf( 'Cancelled: unpaid for %d minutes (limit %d).', (int) floor( $age / 60 ), $cancel ), $order );

				// Tell the customer (WooCommerce's own cancelled email is switched off for this order).
				WQMS_Catering_Emails::send_prepay_cancelled( wc_get_order( $order->get_id() ) );

				return 'expired';
			}

			if ( $reminder > 0 && ( 0 === $cancel || $reminder < $cancel ) && $age >= $reminder * MINUTE_IN_SECONDS && '' === (string) $order->get_meta( self::META_REMINDED, true ) ) {
				WQMS_Catering_Emails::send_prepay_reminder( $order );

				// The email class records the send on the order; only count it when it really went.
				$fresh = wc_get_order( $order->get_id() );

				if ( $fresh && '' !== (string) $fresh->get_meta( self::META_REMINDED, true ) ) {
					WQMS_Debug_Log::write( 'prepay_reminded', sprintf( 'Reminder sent after %d minutes unpaid.', (int) floor( $age / 60 ) ), $order );

					return 'reminded';
				}
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering prepay unpaid-order step failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		return '';
	}
}
