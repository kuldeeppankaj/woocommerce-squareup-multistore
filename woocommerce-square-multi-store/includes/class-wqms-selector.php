<?php
/**
 * Pickup store selection by the customer.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Owns the customer's choice of pickup store: where it is kept, how it is
 * offered, and what happens to the cart when it changes.
 *
 * The choice arrives from the browser, so it is never trusted as given. Every
 * read validates the ID against the registry of enabled stores, and the Square
 * merchant, location, amount and currency continue to be derived server-side
 * from that validated store.
 */
class WQMS_Selector {

	/** WooCommerce session key holding the working selection. */
	const SESSION_KEY = 'wqms_selected_store';

	/** User meta remembering a logged-in customer's last choice. */
	const USER_META = '_wqms_preferred_store';

	/** Cookie mirroring the selection, so cached pages can react in the browser. */
	const COOKIE = 'wqms_store';

	/** Query argument that sets the store from a link. */
	const QUERY_VAR = 'wqms_store';

	/**
	 * Per-request cache of the resolved selection.
	 *
	 * @var string|null
	 */
	private static $selected = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'handle_query_var' ), 20 );

		add_shortcode( 'wqms_store_selector', array( __CLASS__, 'render_shortcode' ) );

		// Classic checkout: say why there is no payment method instead of leaving WooCommerce's generic line.
		add_filter( 'woocommerce_no_available_payment_methods_message', array( __CLASS__, 'filter_no_payment_methods_message' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_modal' ) );

		/*
		 * Show the chosen store, and let it be changed, on the cart and checkout.
		 * The Blocks checkout offers no PHP hook inside itself, so the banner is
		 * prepended to the block as it renders; the classic templates use their
		 * own hooks. One banner, both checkout architectures, no build step.
		 */
		// Priority 1000: see prepend_banner_to_block() for why this must run late.
		add_filter( 'render_block', array( __CLASS__, 'prepend_banner_to_block' ), 1000, 2 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'output_banner' ), 5 );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'output_banner' ), 5 );

		add_action( 'wp_ajax_wqms_select_store', array( __CLASS__, 'handle_ajax_select' ) );
		add_action( 'wp_ajax_nopriv_wqms_select_store', array( __CLASS__, 'handle_ajax_select' ) );
		add_action( 'wp_ajax_wqms_remove_unavailable', array( __CLASS__, 'handle_ajax_remove_unavailable' ) );
		add_action( 'wp_ajax_nopriv_wqms_remove_unavailable', array( __CLASS__, 'handle_ajax_remove_unavailable' ) );

		// Catalogue and product behaviour.
		add_action( 'woocommerce_product_query', array( __CLASS__, 'filter_product_query' ) );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'filter_is_purchasable' ), 10, 2 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_unavailable_notice' ), 25 );

		// Record the choice on the order, for both checkout architectures.
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'stamp_order' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'stamp_order' ), 10, 1 );
	}

	/* ---------------------------------------------------------------------
	 * Reading and writing the selection
	 * ------------------------------------------------------------------ */

	/**
	 * Stores a customer may choose between.
	 *
	 * @return array Store records keyed by store ID.
	 */
	public static function get_selectable_stores() {
		return WQMS_Store::get_enabled_stores();
	}

	/**
	 * Whether a store ID may be chosen.
	 *
	 * @param string $store_id Candidate store ID.
	 * @return bool
	 */
	public static function is_selectable( $store_id ) {
		$store_id = WQMS_Store::sanitize_store_id( $store_id );

		return '' !== $store_id && array_key_exists( $store_id, self::get_selectable_stores() );
	}

	/**
	 * The currently selected store ID.
	 *
	 * Resolution order: the session, then a logged-in customer's remembered
	 * preference. A value that is no longer selectable is discarded.
	 *
	 * @return string Empty string when nothing is selected.
	 */
	public static function get_selected_store_id() {
		if ( null !== self::$selected ) {
			return self::$selected;
		}

		self::$selected = '';

		$session = self::session();

		if ( $session ) {
			$candidate = (string) $session->get( self::SESSION_KEY, '' );

			if ( self::is_selectable( $candidate ) ) {
				self::$selected = WQMS_Store::sanitize_store_id( $candidate );

				return self::$selected;
			}
		}

		if ( is_user_logged_in() ) {
			$remembered = (string) get_user_meta( get_current_user_id(), self::USER_META, true );

			if ( self::is_selectable( $remembered ) ) {
				self::$selected = WQMS_Store::sanitize_store_id( $remembered );

				// Adopt the remembered choice into this session.
				if ( $session ) {
					$session->set( self::SESSION_KEY, self::$selected );
				}

				return self::$selected;
			}
		}

		/*
		 * Last resort: the mirror cookie. The session stays the authority, so this
		 * is only reached when there is no valid session store and, for a signed-in
		 * customer, no valid remembered one. It outlives a guest session (30 days
		 * against WooCommerce's two), which is the case it exists for. The value is
		 * browser input, so it is accepted only if it is an enabled store right now.
		 */
		$fallback = self::get_cookie_store_id();

		if ( '' !== $fallback ) {
			self::$selected = $fallback;

			// Adopt it into this session; it is not saved unless the visitor has a session cookie.
			if ( $session ) {
				$session->set( self::SESSION_KEY, self::$selected );
			}
		}

		return self::$selected;
	}

	/**
	 * The store named by the mirror cookie, if it is one that can be chosen.
	 *
	 * @return string Store ID, or an empty string when absent or not selectable.
	 */
	private static function get_cookie_store_id() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return '';
		}

		$candidate = WQMS_Store::sanitize_store_id( wp_unslash( $_COOKIE[ self::COOKIE ] ) );

		return self::is_selectable( $candidate ) ? $candidate : '';
	}

	/**
	 * The currently selected store record.
	 *
	 * @return array|null
	 */
	public static function get_selected_store() {
		$store_id = self::get_selected_store_id();

		return '' === $store_id ? null : WQMS_Store::get_store( $store_id );
	}

	/**
	 * Record a store choice.
	 *
	 * @param string $store_id Store ID to select.
	 * @return bool Whether the choice was accepted.
	 */
	public static function set_selected_store( $store_id ) {
		$store_id = WQMS_Store::sanitize_store_id( $store_id );

		if ( ! self::is_selectable( $store_id ) ) {
			return false;
		}

		$session = self::session();

		if ( $session ) {
			$session->set( self::SESSION_KEY, $store_id );

			/*
			 * WooCommerce only saves a session for a visitor who has its session
			 * cookie, and normally issues that cookie when the basket changes. A
			 * guest choosing a store with an empty basket has no cookie, so the
			 * choice was lost on the next request. Ask for it now, the same call
			 * WooCommerce makes itself. Signed-in customers already have a
			 * persistent session and the choice is also kept in their user meta.
			 */
			if ( ! is_user_logged_in() && ! headers_sent() && method_exists( $session, 'set_customer_session_cookie' ) ) {
				$session->set_customer_session_cookie( true );
			}
		}

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::USER_META, $store_id );
		}

		if ( ! headers_sent() ) {
			setcookie( self::COOKIE, $store_id, time() + MONTH_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
		}

		self::$selected = $store_id;

		return true;
	}

	/**
	 * The WooCommerce session, when one is available.
	 *
	 * @return WC_Session|null
	 */
	private static function session() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}

		$wc = WC();

		return isset( $wc->session ) && $wc->session ? $wc->session : null;
	}

	/**
	 * Accept a store passed in the URL, e.g. from a shared link.
	 *
	 * @return void
	 */
	public static function handle_query_var() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Selecting a store is not a privileged action; the value is validated against the registry.
		if ( empty( $_GET[ self::QUERY_VAR ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$store_id = WQMS_Store::sanitize_store_id( wp_unslash( $_GET[ self::QUERY_VAR ] ) );

		if ( self::get_selected_store_id() === $store_id ) {
			return;
		}

		self::switch_store( $store_id );
	}

	/* ---------------------------------------------------------------------
	 * Switching
	 * ------------------------------------------------------------------ */

	/**
	 * Switch to another store.
	 *
	 * Nothing is removed from the basket. The customer is told which items the
	 * new store does not sell and decides what to do: keep them and switch back,
	 * or remove them. Checkout stays blocked until the basket is consistent,
	 * so an order can never be placed against a store that cannot fulfil it.
	 *
	 * @param string $store_id Store to switch to.
	 * @return array|WP_Error Names of items the new store does not sell.
	 */
	public static function switch_store( $store_id ) {
		if ( ! self::set_selected_store( $store_id ) ) {
			return new WP_Error(
				'wqms_invalid_store',
				__( 'That pickup store is not available.', 'woocommerce-square-multi-store' )
			);
		}

		WQMS_Store::flush_cart_cache();

		return self::get_unavailable_cart_items( self::get_selected_store_id() );
	}

	/**
	 * Cart items a store does not sell.
	 *
	 * @param string $store_id Internal store ID.
	 * @return array Cart item key => product name.
	 */
	public static function get_unavailable_cart_items( $store_id ) {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		if ( ! $cart || $cart->is_empty() || '' === (string) $store_id ) {
			return array();
		}

		$unavailable = array();

		foreach ( $cart->get_cart() as $cart_key => $cart_item ) {
			$product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

			if ( WQMS_Availability::is_available( $product_id, $store_id ) ) {
				continue;
			}

			$product                   = wc_get_product( $product_id );
			$unavailable[ $cart_key ] = $product ? $product->get_name() : sprintf( '#%d', $product_id );
		}

		return $unavailable;
	}

	/**
	 * Remove the cart items the selected store does not sell.
	 *
	 * Only ever runs because the customer asked for it.
	 *
	 * @return array Names of the removed items.
	 */
	public static function remove_unavailable_items() {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		if ( ! $cart ) {
			return array();
		}

		$unavailable = self::get_unavailable_cart_items( self::get_selected_store_id() );

		foreach ( array_keys( $unavailable ) as $cart_key ) {
			$cart->remove_cart_item( $cart_key );
		}

		if ( ! empty( $unavailable ) ) {
			WQMS_Store::flush_cart_cache();
		}

		return array_values( $unavailable );
	}

	/* ---------------------------------------------------------------------
	 * Front-end output
	 * ------------------------------------------------------------------ */

	/**
	 * Register and enqueue the selector assets.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( empty( self::get_selectable_stores() ) ) {
			return;
		}

		wp_enqueue_style( 'wqms-store-selector', WQMS_PLUGIN_URL . 'assets/css/store-selector.css', array(), WQMS_VERSION . '.' . (int) @filemtime( WQMS_PLUGIN_DIR . 'assets/css/store-selector.css' ) );

		wp_enqueue_script(
			'wqms-store-selector',
			WQMS_PLUGIN_URL . 'assets/js/store-selector.js',
			array(),
			WQMS_VERSION . '.' . (int) @filemtime( WQMS_PLUGIN_DIR . 'assets/js/store-selector.js' ),
			true
		);

		wp_localize_script(
			'wqms-store-selector',
			'wqmsSelector',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'wqms_select_store' ),
				'cookie'     => self::COOKIE,
				'selected'   => self::get_selected_store_id(),
				'promptOnce' => '' === self::get_selected_store_id(),
				'paymentNotice' => self::get_payment_notice(),
				'i18n'       => array(
					'switching'   => __( 'Updating your pickup store…', 'woocommerce-square-multi-store' ),
					'failed'      => __( 'Your pickup store could not be changed. Please try again.', 'woocommerce-square-multi-store' ),
					'searching'   => __( 'Looking for stores near you…', 'woocommerce-square-multi-store' ),
					'chooseStore' => __( 'Select store', 'woocommerce-square-multi-store' ),
				),
			)
		);
	}

	/**
	 * What to say in place of the payment methods, when there are none.
	 *
	 * With no pickup store resolved the gateway is unavailable, and it is the
	 * only one on the site, so WooCommerce falls back to "There are no payment
	 * methods available. Please contact us for help placing your order." That is
	 * both alarming and unhelpful: nothing is broken, and the customer can fix it
	 * themselves in one click. The three reasons the store can fail to resolve
	 * each get the message that names the way out.
	 *
	 * An empty string means say nothing and leave WooCommerce's own message
	 * alone -- whatever stopped the payment methods was not about pickup stores.
	 *
	 * @return string
	 */
	public static function get_payment_notice() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return '';
		}

		// A site with no stores configured is not using this feature yet.
		if ( empty( self::get_selectable_stores() ) ) {
			return '';
		}

		$resolved = WQMS_Store::resolve_from_cart();

		if ( ! is_wp_error( $resolved ) ) {
			return '';
		}

		return WQMS_Store::get_actionable_message( $resolved, 'payment' );
	}

	/**
	 * Explain an empty payment section on the classic checkout.
	 *
	 * The Blocks checkout gets get_payment_notice() through store-selector.js;
	 * the classic checkout prints WooCommerce's "no available payment methods"
	 * line, which says nothing about a closed store or a missing pickup store.
	 * Only replaced when the reason really is the pickup store: any other cause
	 * keeps WooCommerce's own wording.
	 *
	 * @param string $message WooCommerce's message.
	 * @return string
	 */
	public static function filter_no_payment_methods_message( $message ) {
		$notice = self::get_payment_notice();

		return '' === $notice ? $message : esc_html( $notice );
	}

	/**

	 * Render the store selector.
	 *
	 * Available as the [wqms_store_selector] shortcode, which can be placed in a
	 * block theme header through a Shortcode block.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'label' => __( 'Pickup from', 'woocommerce-square-multi-store' ),
			),
			$atts,
			'wqms_store_selector'
		);

		$stores = self::get_selectable_stores();

		if ( empty( $stores ) ) {
			return '';
		}

		$selected = self::get_selected_store_id();
		$current  = '' !== $selected && isset( $stores[ $selected ] ) ? $stores[ $selected ] : null;

		/*
		 * The trigger opens the chooser modal rather than a panel of its own.
		 * data-wqms-store-change is the modal's existing trigger contract, the
		 * same one the cart and checkout banner uses, so the whole flow --
		 * picking, availability checks, the unavailable-items warning with its
		 * keep and remove actions, and committing the choice -- is inherited
		 * rather than reimplemented. A second flow could only drift from it.
		 */
		ob_start();
		?>
		<div class="wqms-store-dropdown">
			<button type="button" class="wqms-store-dropdown__trigger" data-wqms-store-change>
				<?php echo self::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				<span class="wqms-store-dropdown__label">
					<span class="wqms-store-dropdown__prefix"><?php echo esc_html( $atts['label'] ); ?>:</span>
					<span class="wqms-store-dropdown__value">
						<?php
						echo esc_html(
							$current
								? $current['name']
								: __( 'Select a store', 'woocommerce-square-multi-store' )
						);
						?>
					</span>
				</span>
				<?php echo self::icon( 'caret' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
			</button>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Inline SVG icons used by the store chooser.
	 *
	 * Inline rather than an icon font or images: three small paths cost less
	 * than another request, and they inherit the theme's colour.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	private static function icon( $name ) {
		$icons = array(
			'pin'    => '<path d="M12 21s7-6.4 7-11a7 7 0 1 0-14 0c0 4.6 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>',
			'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 1.9"/>',
			'send'   => '<path d="M21 3 10.5 13.5"/><path d="M21 3l-6.8 18-3.7-7.5L3 9.8 21 3z"/>',
			'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/>',
			'arrow'  => '<path d="M5 12h13"/><path d="M13 6l6 6-6 6"/>',
			'close'  => '<path d="M6 6l12 12"/><path d="M18 6L6 18"/>',
			'caret'  => '<path d="M6 9l6 6 6-6"/>',
			'store'  => '<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.67 2.67 0 0 0 5.33 0 2.67 2.67 0 0 0 5.34 0 2.67 2.67 0 0 0 5.33 0"/><path d="M5.5 12.5V20h13v-7.5"/><path d="M10 20v-4.5h4V20"/>',
			'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
			'gear'   => '<circle cx="12" cy="12" r="3.1"/><path d="M19.1 14.2a1.5 1.5 0 0 0 .3 1.65l.05.06a1.83 1.83 0 1 1-2.59 2.59l-.06-.06a1.5 1.5 0 0 0-1.65-.3 1.5 1.5 0 0 0-.91 1.37v.16a1.83 1.83 0 1 1-3.66 0v-.09a1.5 1.5 0 0 0-.98-1.37 1.5 1.5 0 0 0-1.65.3l-.06.06a1.83 1.83 0 1 1-2.59-2.59l.05-.06a1.5 1.5 0 0 0 .3-1.65 1.5 1.5 0 0 0-1.37-.91H4.1a1.83 1.83 0 1 1 0-3.66h.09a1.5 1.5 0 0 0 1.37-.98 1.5 1.5 0 0 0-.3-1.65l-.05-.06A1.83 1.83 0 1 1 7.8 4.42l.06.05a1.5 1.5 0 0 0 1.65.3h.07a1.5 1.5 0 0 0 .91-1.37V3.3a1.83 1.83 0 1 1 3.66 0v.09a1.5 1.5 0 0 0 .91 1.37 1.5 1.5 0 0 0 1.65-.3l.06-.05a1.83 1.83 0 1 1 2.59 2.59l-.05.06a1.5 1.5 0 0 0-.3 1.65v.07a1.5 1.5 0 0 0 1.37.91h.16a1.83 1.83 0 1 1 0 3.66h-.09a1.5 1.5 0 0 0-1.37.91z"/>',
		);

		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}

		return '<svg class="wqms-icon wqms-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
	}

	/**
	 * Render one store as a choosable card.
	 *
	 * Opening status and any extra detail are added by other features through
	 * the wqms_store_choice_details filter, so this markup does not need
	 * revisiting as those land.
	 *
	 * @param array  $store    Store record.
	 * @param bool   $selected Whether this is the customer's current store.
	 * @param string $group    Radio group name. Each chooser on the page needs
	 *                         its own, or picking in one clears the other.
	 * @return string
	 */
	public static function render_store_choice( array $store, $selected = false, $group = 'wqms_store_choice' ) {
		$address = WQMS_Store::get_formatted_address( $store );
		$open    = WQMS_Hours::is_open( $store );
		$today   = WQMS_Hours::get_today_hours( $store );
		$keeps   = '' !== $today;
		$weekly  = $keeps ? WQMS_Hours::get_weekly_hours( $store ) : array();

		/**
		 * Filter the extra lines shown on a store's card in the chooser.
		 *
		 * @param array $details Lines of already-escaped text.
		 * @param array $store   Store record.
		 */
		$details = (array) apply_filters( 'wqms_store_choice_details', array(), $store );

		ob_start();
		?>
		<label class="wqms-store-option <?php echo esc_attr( $selected ? 'is-selected' : '' ); ?>" data-wqms-store-option="<?php echo esc_attr( $store['id'] ); ?>">
			<input type="radio" name="<?php echo esc_attr( $group ); ?>" value="<?php echo esc_attr( $store['id'] ); ?>"
				class="wqms-store-option__input" <?php checked( $selected ); ?> data-wqms-store-radio />

			<?php if ( $store['image_id'] > 0 ) : ?>
				<span class="wqms-store-option__image">
					<?php echo wp_get_attachment_image( (int) $store['image_id'], 'medium', false, array( 'alt' => '' ) ); ?>
				</span>
			<?php endif; ?>

			<span class="wqms-store-option__body">
				<span class="wqms-store-option__name">
					<span class="wqms-store-option__radio" aria-hidden="true"></span>
					<span><?php echo esc_html( $store['name'] ); ?></span>
				</span>

				<?php if ( '' !== $address ) : ?>
					<span class="wqms-store-option__address">
						<?php echo self::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						<span><?php echo esc_html( $address ); ?></span>
					</span>
				<?php endif; ?>

				<?php if ( $keeps ) : ?>
					<span class="wqms-badge wqms-badge--<?php echo esc_attr( $open ? 'open' : 'closed' ); ?>">
						<?php
						echo esc_html(
							$open
								? __( 'Open Now', 'woocommerce-square-multi-store' )
								: __( 'Closed Now', 'woocommerce-square-multi-store' )
						);
						?>
					</span>
					<span class="wqms-store-option__hours">
						<?php echo self::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						<span><?php echo esc_html( $today ); ?></span>
					</span>
				<?php endif; ?>

				<?php if ( ! empty( $weekly ) ) : ?>
					<details class="wqms-store-option__week" data-wqms-hours-panel>
						<summary class="wqms-store-option__week-toggle">
							<span><?php esc_html_e( 'Opening hours', 'woocommerce-square-multi-store' ); ?></span>
							<?php echo self::icon( 'caret' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						</summary>
						<span class="wqms-store-option__week-list">
							<?php foreach ( $weekly as $day => $day_hours ) : ?>
								<span class="wqms-store-option__week-row">
									<span class="wqms-store-option__week-day"><?php echo esc_html( $day ); ?></span>
									<span class="wqms-store-option__week-time"><?php echo esc_html( $day_hours ); ?></span>
								</span>
							<?php endforeach; ?>
						</span>
					</details>
				<?php endif; ?>

				<?php foreach ( $details as $detail ) : ?>
					<span class="wqms-store-option__detail"><?php echo wp_kses_post( $detail ); ?></span>
				<?php endforeach; ?>
			</span>
		</label>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the banner naming the chosen store, with a way to change it.
	 *
	 * @return string
	 */
	public static function render_banner() {
		if ( empty( self::get_selectable_stores() ) ) {
			return '';
		}

		$store = self::get_selected_store();

		ob_start();
		?>
		<div class="wqms-store-banner <?php echo esc_attr( $store ? 'wqms-store-banner--chosen' : 'wqms-store-banner--none' ); ?>">
			<span class="wqms-store-banner__icon"><?php echo self::icon( 'store' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span>
			<span class="wqms-store-banner__text">
				<?php if ( $store ) : ?>
					<strong><?php esc_html_e( 'Collecting from', 'woocommerce-square-multi-store' ); ?>:</strong>
					<?php echo esc_html( $store['name'] ); ?>
					<?php
					$address = WQMS_Store::get_formatted_address( $store );

					if ( '' !== $address ) :
						?>
						<span class="wqms-store-banner__address"><?php echo esc_html( $address ); ?></span>
					<?php endif; ?>
					<?php
					$status = WQMS_Hours::get_status_label( $store );

					if ( '' !== $status ) :
						?>
						<span class="wqms-store-banner__status <?php echo esc_attr( WQMS_Hours::is_open( $store ) ? 'wqms-open' : 'wqms-closed' ); ?>">
							<?php echo esc_html( $status ); ?>
						</span>
					<?php endif; ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Choose the store you would like to collect from.', 'woocommerce-square-multi-store' ); ?></strong>
				<?php endif; ?>
				<?php if ( WQMS_Test_Mode::is_on() ) : ?>
					<span class="wqms-store-banner__test"><?php echo self::icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?><?php echo esc_html( WQMS_Test_Mode::get_notice_text() ); ?></span>
				<?php endif; ?>
			</span>
			<button type="button" class="wqms-store-banner__change" data-wqms-store-change>
				<?php echo self::icon( 'store' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				<?php
				echo esc_html(
					$store
						? __( 'Change store', 'woocommerce-square-multi-store' )
						: __( 'Choose a store', 'woocommerce-square-multi-store' )
				);
				?>
			</button>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Echo the banner, for the classic cart and checkout hooks.
	 *
	 * @return void
	 */
	public static function output_banner() {
		echo self::render_banner(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Prepend the banner to the cart and checkout blocks.
	 *
	 * @param string $content Rendered block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function prepend_banner_to_block( $content, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) ) {
			return $content;
		}

		if ( ! in_array( $block['blockName'], array( 'woocommerce/checkout', 'woocommerce/cart' ), true ) ) {
			return $content;
		}

		/*
		 * WooCommerce stamps data-block-name onto the FIRST tag of the block's
		 * rendered content (BlockTypesController::add_data_attributes, also on
		 * render_block). Its frontend script then mounts React by searching for
		 * .wp-block-woocommerce-checkout[data-block-name="woocommerce/checkout"].
		 *
		 * Prepending the banner before that filter has run makes the banner the
		 * first tag, so the attribute lands on the banner instead of the block.
		 * Neither element then matches the selector, React mounts nothing, and
		 * the checkout sits on its loading skeleton for good -- with no console
		 * error, because nothing threw.
		 *
		 * So: only prepend once the attribute is demonstrably already on the
		 * block's own wrapper. If it is not there, something that stamps the
		 * first tag is still to come, and the banner is dropped rather than
		 * risk the checkout. A missing banner is a cosmetic loss; a checkout
		 * that never renders is not.
		 */
		if ( false === strpos( $content, 'data-block-name="' . $block['blockName'] . '"' ) ) {
			return $content;
		}

		return self::render_banner() . $content;
	}

	/**
	 * Render the store prompt.
	 *
	 * The markup is always present and hidden by default; the script decides
	 * whether to show it. That keeps the page itself complete for crawlers and
	 * link previews, which a redirect or a content gate would not.
	 *
	 * @return void
	 */
	public static function render_modal() {
		$stores = self::get_selectable_stores();

		if ( empty( $stores ) || is_admin() ) {
			return;
		}

		$selected = self::get_selected_store_id();
		?>
		<div class="wqms-store-modal" data-wqms-store-modal hidden>
			<div class="wqms-store-modal__backdrop"></div>
			<div class="wqms-store-modal__panel" role="dialog" aria-modal="true" aria-labelledby="wqms-store-modal-title">
				<?php /* Only offered once a store is chosen: dismissing before that would leave the customer with nothing selected. */ ?>
				<button type="button" class="wqms-store-modal__close" data-wqms-store-close hidden
					aria-label="<?php esc_attr_e( 'Close', 'woocommerce-square-multi-store' ); ?>">
					<?php echo self::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				</button>

				<div class="wqms-store-modal__header">
					<h2 class="wqms-store-modal__title" id="wqms-store-modal-title">
						<?php esc_html_e( 'Where would you like to collect your order?', 'woocommerce-square-multi-store' ); ?>
					</h2>
					<p class="wqms-store-modal__intro">
						<?php esc_html_e( 'Choose your store to see what’s available', 'woocommerce-square-multi-store' ); ?>
					</p>
				</div>

				<div class="wqms-store-modal__list" data-wqms-store-list>
					<?php foreach ( $stores as $store_id => $store ) : ?>
						<?php echo self::render_store_choice( $store, (string) $store_id === $selected ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<?php endforeach; ?>
				</div>

				<div class="wqms-store-modal__divider"><span><?php esc_html_e( 'OR', 'woocommerce-square-multi-store' ); ?></span></div>

				<div class="wqms-store-modal__search">
					<span class="wqms-store-modal__search-icon">
						<?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
					</span>
					<span class="wqms-store-modal__search-text">
						<strong><?php esc_html_e( 'Find your nearest store', 'woocommerce-square-multi-store' ); ?></strong>
						<span><?php esc_html_e( 'Enter your postcode to see the closest store', 'woocommerce-square-multi-store' ); ?></span>
					</span>
					<span class="wqms-store-modal__search-field">
						<label class="screen-reader-text" for="wqms-store-modal-postcode">
							<?php esc_html_e( 'Postcode', 'woocommerce-square-multi-store' ); ?>
						</label>
						<input type="text" id="wqms-store-modal-postcode" inputmode="numeric"
							placeholder="<?php esc_attr_e( 'Enter postcode (e.g. 2200)', 'woocommerce-square-multi-store' ); ?>"
							data-wqms-store-postcode />
						<button type="button" class="wqms-store-modal__search-button" data-wqms-store-search
							aria-label="<?php esc_attr_e( 'Find stores', 'woocommerce-square-multi-store' ); ?>">
							<?php echo self::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
						</button>
					</span>
				</div>

				<p class="wqms-store-modal__status" data-wqms-store-status role="status" aria-live="polite"></p>

				<div class="wqms-store-modal__warning" data-wqms-store-warning hidden>
					<p data-wqms-store-warning-text></p>
					<p class="wqms-store-modal__warning-actions">
						<button type="button" class="wqms-store-modal__keep" data-wqms-store-keep>
							<?php esc_html_e( 'Keep them in my basket', 'woocommerce-square-multi-store' ); ?>
						</button>
						<button type="button" class="wqms-store-modal__remove" data-wqms-store-remove>
							<?php esc_html_e( 'Remove these items', 'woocommerce-square-multi-store' ); ?>
						</button>
					</p>
				</div>

				<div class="wqms-store-modal__footer">
					<button type="button" class="wqms-store-modal__continue" data-wqms-store-continue <?php disabled( '' === $selected ); ?>>
						<span><?php esc_html_e( 'Continue', 'woocommerce-square-multi-store' ); ?></span>
						<?php echo self::icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
					</button>
					<button type="button" class="wqms-store-modal__later" data-wqms-store-later>
						<?php esc_html_e( 'I\'ll choose later', 'woocommerce-square-multi-store' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Handle a store choice submitted from the browser.
	 *
	 * @return void
	 */
	public static function handle_ajax_select() {
		check_ajax_referer( 'wqms_select_store', 'nonce' );

		$store_id = isset( $_POST['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_POST['store'] ) ) : '';
		$result   = self::switch_store( $store_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$store       = self::get_selected_store();
		$unavailable = array_values( $result );

		wp_send_json_success(
			array(
				'store'       => $store ? $store['id'] : '',
				'name'        => $store ? $store['name'] : '',
				'unavailable' => $unavailable,
				'message'     => empty( $unavailable )
					? ''
					: sprintf(
						/* translators: 1: store name, 2: comma-separated product names. */
						__( '%1$s does not sell these items in your basket: %2$s. Keep them and switch back to check out, or remove them.', 'woocommerce-square-multi-store' ),
						$store ? $store['name'] : '',
						implode( ', ', $unavailable )
					),
			)
		);
	}

	/**
	 * Handle the customer's request to remove the unavailable items.
	 *
	 * @return void
	 */
	public static function handle_ajax_remove_unavailable() {
		check_ajax_referer( 'wqms_select_store', 'nonce' );

		$removed = self::remove_unavailable_items();

		wp_send_json_success(
			array(
				'removed' => $removed,
				'message' => empty( $removed )
					? ''
					: sprintf(
						/* translators: %s: comma-separated product names. */
						__( 'Removed from your basket: %s', 'woocommerce-square-multi-store' ),
						implode( ', ', $removed )
					),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Catalogue behaviour
	 * ------------------------------------------------------------------ */

	/**
	 * Restrict shop and archive queries to the selected store.
	 *
	 * With no store selected — a first-time visitor, or a crawler — nothing is
	 * filtered and the full catalogue remains visible and indexable.
	 *
	 * @param WP_Query $query Product query.
	 * @return void
	 */
	public static function filter_product_query( $query ) {
		$store_id = self::get_selected_store_id();

		if ( '' === $store_id || is_admin() ) {
			return;
		}

		$tax_query = (array) $query->get( 'tax_query' );
		$tax_query[] = WQMS_Availability::get_tax_query( $store_id );

		$query->set( 'tax_query', $tax_query );
	}

	/**
	 * Prevent buying a product the selected store does not sell.
	 *
	 * @param bool       $purchasable Whether the product is purchasable.
	 * @param WC_Product $product     Product object.
	 * @return bool
	 */
	public static function filter_is_purchasable( $purchasable, $product ) {
		if ( ! $purchasable || is_admin() || ! $product instanceof WC_Product ) {
			return $purchasable;
		}

		/*
		 * Never during a Store API request. WooCommerce validates the whole cart
		 * against is_purchasable() there, and an item already in the basket
		 * failing it becomes an HTTP 409 the Blocks checkout cannot resolve -- it
		 * simply retries, and the customer watches a spinner.
		 *
		 * Availability is still enforced: adding the item is blocked by
		 * WQMS_Store::validate_add_to_cart(), placing the order is blocked by
		 * WQMS_Store::validate_before_place_order(), and the payment itself is
		 * re-derived from the order in WQMS_Gateway::process_payment().
		 */
		if ( WQMS::is_store_api_request() ) {
			return $purchasable;
		}

		$store_id = self::get_selected_store_id();

		if ( '' === $store_id ) {
			return $purchasable;
		}

		return WQMS_Availability::is_available( $product->get_id(), $store_id );
	}

	/**
	 * Explain on the product page why an item cannot be bought here.
	 *
	 * @return void
	 */
	public static function render_unavailable_notice() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$store = self::get_selected_store();

		if ( ! $store || WQMS_Availability::is_available( $product->get_id(), $store['id'] ) ) {
			return;
		}

		printf(
			'<p class="wqms-unavailable-notice">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: store name. */
					__( 'This item is not sold at %s. Choose a different pickup store to order it.', 'woocommerce-square-multi-store' ),
					$store['name']
				)
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Orders
	 * ------------------------------------------------------------------ */

	/**
	 * Record the chosen store on the order as it is created.
	 *
	 * Once written this is authoritative: refunds and webhooks read it rather
	 * than re-deriving the store, so a later change of availability or of the
	 * customer's selection cannot redirect money to a different seller.
	 *
	 * @param WC_Order $order Order being created.
	 * @return void
	 */
	public static function stamp_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		if ( '' !== (string) $order->get_meta( '_wqms_store_id', true ) ) {
			return;
		}

		$store_id = self::get_selected_store_id();

		if ( '' === $store_id ) {
			return;
		}

		$order->update_meta_data( '_wqms_store_id', $store_id );
	}
}
