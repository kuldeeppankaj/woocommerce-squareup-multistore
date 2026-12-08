<?php
/**
 * Delivery mode: ordering a store's products through an external platform.
 *
 * Delivery is not fulfilled by this site. Each store holds a link to its own
 * listing on Uber Eats and DoorDash, and this class does one thing: decide
 * whether to show those links, for which store, and where.
 *
 * Everything it needs already exists. The customer's store comes from
 * WQMS_Selector, which is untouched -- a store is chosen the same way in both
 * modes, through the same prompt, with the same availability rules and the same
 * catalogue filtering. Nothing here writes to the session, the cart, an order,
 * or Square.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delivery links and the pickup/delivery mode switch.
 */
class WQMS_Delivery {

	/**
	 * Where the customer's chosen mode is held.
	 *
	 * The session is the authority, exactly as it is for the store choice: the
	 * mode now decides whether checkout is allowed, so it cannot live somewhere
	 * the customer can edit. The cookie is a mirror, carried only so a page
	 * served from a full-page cache renders in the right mode instead of
	 * flickering into it once JavaScript runs. Nothing reads the cookie to
	 * decide anything.
	 */
	const SESSION_KEY = 'wqms_mode';
	const MODE_COOKIE = 'wqms_mode';

	/**
	 * The two modes.
	 */
	const MODE_PICKUP   = 'pickup';
	const MODE_DELIVERY = 'delivery';

	/**
	 * Products whose buttons have already been rendered this request.
	 *
	 * The product page has two possible anchor points -- the classic summary
	 * hook and the add-to-cart block -- and only one of them should produce
	 * output. See render_single_buttons().
	 *
	 * @var array
	 */
	private static $rendered = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Both sides: the editor needs the block to place it, the front end
		// needs it to render.
		add_shortcode( 'wqms_delivery_switch', array( __CLASS__, 'render_switch_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );

		// Registered on both sides: admin-ajax runs with is_admin() true.
		add_action( 'wp_ajax_wqms_set_mode', array( __CLASS__, 'handle_ajax_set_mode' ) );
		add_action( 'wp_ajax_nopriv_wqms_set_mode', array( __CLASS__, 'handle_ajax_set_mode' ) );

		/*
		 * The website takes no new orders while delivery mode is on. These run
		 * regardless of is_admin(), because the Store API and admin-ajax both
		 * reach the cart from contexts where is_admin() can be true.
		 */
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart' ), 20 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'block_place_order' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'block_place_order' ), 5 );

		if ( is_admin() ) {
			add_action( 'wqms_store_card_fields', array( __CLASS__, 'render_store_fields' ) );

			return;
		}

		add_action( 'woocommerce_before_cart', array( __CLASS__, 'output_cart_notice' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'output_cart_notice' ), 5 );
		add_filter( 'render_block', array( __CLASS__, 'prepend_notice_to_block' ), 1000, 2 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'add_body_class' ) );

		// The shop grid. Priority 20 puts the buttons below the add-to-cart
		// button, which WooCommerce hooks to the same action at priority 10.
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'render_loop_buttons' ), 20 );

		/*
		 * The product page, which has two shapes on this site.
		 *
		 * Classic templates fire woocommerce_single_product_summary with
		 * woocommerce_template_single_add_to_cart attached at priority 30, so
		 * priority 31 lands directly beneath the add-to-cart area.
		 *
		 * Blockified templates render an add-to-cart-form block instead, and
		 * WooCommerce's compatibility layer removes that default callback and
		 * relocates whatever is left to a fixed point above the short
		 * description -- which is not where these buttons belong. So the block
		 * is filtered directly, and the summary callback stands down whenever
		 * it sees WooCommerce's own add-to-cart callback has been removed.
		 */
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_single_buttons' ), 31 );
		add_filter( 'render_block', array( __CLASS__, 'append_to_add_to_cart_block' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Platforms
	 * ------------------------------------------------------------------ */

	/**
	 * The delivery platforms, with everything needed to render a button.
	 *
	 * Built on WQMS_Store::get_delivery_platforms(), which is the single list
	 * of platforms and the store fields holding their links.
	 *
	 * @return array Store field => platform details.
	 */
	public static function get_platforms() {
		$platforms = array();

		foreach ( WQMS_Store::get_delivery_platforms() as $field => $name ) {
			$platforms[ $field ] = array(
				'key'   => str_replace( '_url', '', $field ),
				'name'  => $name,
				/* translators: %s: delivery platform name, e.g. Uber Eats. */
				'label' => sprintf( __( 'Order on %s', 'woocommerce-square-multi-store' ), $name ),
			);
		}

		/**
		 * Filter the delivery platforms and their presentation.
		 *
		 * @param array $platforms Store field => details.
		 */
		return (array) apply_filters( 'wqms_delivery_platforms', $platforms );
	}

	/**
	 * The links configured for a store, in platform order, skipping empties.
	 *
	 * @param array|null $store Store record, or null.
	 * @return array Store field => details, with a 'url' added.
	 */
	public static function get_links( $store ) {
		if ( ! is_array( $store ) ) {
			return array();
		}

		$links = array();

		foreach ( self::get_platforms() as $field => $platform ) {
			$url = isset( $store[ $field ] ) ? trim( (string) $store[ $field ] ) : '';

			if ( '' === $url ) {
				continue;
			}

			$platform['url']  = $url;
			$links[ $field ]  = $platform;
		}

		/**
		 * Filter the delivery links resolved for a store.
		 *
		 * @param array $links Platform details keyed by store field.
		 * @param array $store The store they were read from.
		 */
		return (array) apply_filters( 'wqms_delivery_links', $links, $store );
	}

	/* ---------------------------------------------------------------------
	 * Mode
	 * ------------------------------------------------------------------ */

	/**
	 * The customer's current mode.
	 *
	 * Read from the session and nowhere else. A forged cookie therefore cannot
	 * change what the server does: the worst it can do is render a page in the
	 * wrong mode, which the script corrects on load.
	 *
	 * The default is pickup, which is deliberate. Everything this mode does is
	 * to withhold the website checkout, so defaulting to pickup means any
	 * uncertainty -- no session yet, session storage unavailable -- lands on the
	 * working checkout rather than a blocked one.
	 *
	 * @return string One of the MODE_ constants.
	 */
	public static function get_mode() {
		$session = self::session();

		if ( ! $session ) {
			return self::MODE_PICKUP;
		}

		return self::MODE_DELIVERY === (string) $session->get( self::SESSION_KEY, '' )
			? self::MODE_DELIVERY
			: self::MODE_PICKUP;
	}

	/**
	 * Whether the website checkout is being withheld.
	 *
	 * @return bool
	 */
	public static function is_delivery_mode() {
		return self::MODE_DELIVERY === self::get_mode();
	}

	/**
	 * Record the customer's mode.
	 *
	 * @param string $mode Requested mode.
	 * @return string The mode as stored.
	 */
	public static function set_mode( $mode ) {
		$mode    = self::MODE_DELIVERY === $mode ? self::MODE_DELIVERY : self::MODE_PICKUP;
		$session = self::session();

		if ( $session ) {
			$session->set( self::SESSION_KEY, $mode );
		}

		// The mirror, for cached pages only. See SESSION_KEY.
		if ( ! headers_sent() ) {
			setcookie( self::MODE_COOKIE, $mode, time() + MONTH_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
		}

		return $mode;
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

		return ( $wc && isset( $wc->session ) && $wc->session ) ? $wc->session : null;
	}

	/**
	 * Store the mode chosen in the browser.
	 *
	 * @return void
	 */
	public static function handle_ajax_set_mode() {
		check_ajax_referer( 'wqms_set_mode', 'nonce' );

		$requested = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';

		wp_send_json_success( array( 'mode' => self::set_mode( $requested ) ) );
	}

	/**
	 * Mark the page with the current mode so CSS can switch without a reload.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function add_body_class( $classes ) {
		$classes[] = 'wqms-mode-' . self::get_mode();

		return $classes;
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	/**
	 * Load the switch and button styling.
	 *
	 * Skipped entirely when no store is selectable, matching WQMS_Selector: an
	 * unconfigured plugin adds nothing to the page.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( empty( WQMS_Selector::get_selectable_stores() ) ) {
			return;
		}

		// Registered by register_block(); falls back to registering here in case
		// block support is unavailable.
		if ( ! wp_style_is( 'wqms-delivery', 'registered' ) ) {
			wp_register_style( 'wqms-delivery', WQMS_PLUGIN_URL . 'assets/css/wqms-delivery.css', array(), WQMS_VERSION );
		}

		wp_enqueue_style( 'wqms-delivery' );
		wp_enqueue_script( 'wqms-delivery', WQMS_PLUGIN_URL . 'assets/js/wqms-delivery.js', array(), WQMS_VERSION, true );

		wp_localize_script(
			'wqms-delivery',
			'wqmsDelivery',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'wqms_set_mode' ),
				'cookie'     => self::MODE_COOKIE,
				'mode'       => self::get_mode(),
				'pickup'     => self::MODE_PICKUP,
				'delivery'   => self::MODE_DELIVERY,
				'cookiePath' => COOKIEPATH ? COOKIEPATH : '/',
			)
		);
	}

	/**
	 * Register the switch as a block, so it can be dropped into a header.
	 *
	 * This site runs a block theme, where the header is a template part with no
	 * PHP hook to attach to. The block makes the switch placeable in the Site
	 * Editor; the shortcode does the same job inside a Shortcode block, and both
	 * render through render_switch_shortcode(), so there is one implementation.
	 *
	 * Server-rendered, because the markup depends on the mode cookie and on
	 * whether any store is selectable -- neither of which the editor knows.
	 *
	 * @return void
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'wqms-delivery-block',
			WQMS_PLUGIN_URL . 'assets/js/wqms-delivery-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			WQMS_VERSION,
			true
		);

		// Registered here rather than at enqueue time so the editor's preview of
		// the block is styled the same as the front end.
		wp_register_style( 'wqms-delivery', WQMS_PLUGIN_URL . 'assets/css/wqms-delivery.css', array(), WQMS_VERSION );

		register_block_type(
			'wqms/delivery-switch',
			array(
				'api_version'     => 2,
				'title'           => __( 'Pickup / Delivery switch', 'woocommerce-square-multi-store' ),
				'description'     => __( 'Lets the customer switch between collecting an order and ordering it for delivery.', 'woocommerce-square-multi-store' ),
				'category'        => 'woocommerce',
				'icon'            => 'store',
				'editor_script'   => 'wqms-delivery-block',
				'style'           => 'wqms-delivery',
				'editor_style'    => 'wqms-delivery',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'left', 'center', 'right' ),
				),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes = array() ) {
		$switch = self::render_switch_shortcode( array() );

		if ( '' === $switch ) {
			return '';
		}

		$wrapper = function_exists( 'get_block_wrapper_attributes' )
			? get_block_wrapper_attributes()
			: '';

		return '<div ' . $wrapper . '>' . $switch . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Admin: the two fields on the store card
	 * ------------------------------------------------------------------ */

	/**
	 * Render the delivery link fields inside a store's card.
	 *
	 * Named like every other store field, so they save with "Save changes"
	 * through WQMS_Admin::save_stores_from_request() and are validated by
	 * WQMS_Store::save_store().
	 *
	 * @param array $store Store record.
	 * @return void
	 */
	public static function render_store_fields( $store ) {
		if ( ! is_array( $store ) || ! isset( $store['id'] ) ) {
			return;
		}

		$store_id = $store['id'];
		$name     = 'wqms_store[' . $store_id . ']';

		/*
		 * WQMS_Admin::section_start()/section_end() give this its own
		 * collapsible section in the card, labelled for what it actually
		 * renders, the same way every other section in the card is built.
		 */
		echo WQMS_Admin::section_start( 'delivery-' . $store_id, __( 'Delivery', 'woocommerce-square-multi-store' ), true, false, 'car' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		?>
		<div class="wqms-fields">
			<?php foreach ( self::get_platforms() as $field => $platform ) : ?>
				<p class="wqms-field">
					<label class="wqms-field__label" for="wqms_store_<?php echo esc_attr( $field . '_' . $store_id ); ?>">
						<?php
						printf(
							/* translators: %s: delivery platform name, e.g. Uber Eats. */
							esc_html__( '%s link', 'woocommerce-square-multi-store' ),
							esc_html( $platform['name'] )
						);
						?>
					</label>
					<input type="url" inputmode="url" placeholder="https://"
						id="wqms_store_<?php echo esc_attr( $field . '_' . $store_id ); ?>"
						name="<?php echo esc_attr( $name . '[' . $field . ']' ); ?>"
						value="<?php echo esc_attr( isset( $store[ $field ] ) ? $store[ $field ] : '' ); ?>" />
					<span class="wqms-field__hint">
						<?php
						printf(
							/* translators: %s: delivery platform name, e.g. Uber Eats. */
							esc_html__( 'This store\'s page on %s. Leave blank if it is not listed there.', 'woocommerce-square-multi-store' ),
							esc_html( $platform['name'] )
						);
						?>
					</span>
				</p>
			<?php endforeach; ?>
		</div>
		<?php
		echo WQMS_Admin::section_end(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/* ---------------------------------------------------------------------
	 * The mode switch
	 * ------------------------------------------------------------------ */

	/**
	 * [wqms_delivery_switch] -- the pickup/delivery toggle.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_switch_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'pickup'   => __( 'Pickup', 'woocommerce-square-multi-store' ),
				'delivery' => __( 'Delivery', 'woocommerce-square-multi-store' ),
			),
			$atts,
			'wqms_delivery_switch'
		);

		if ( empty( WQMS_Selector::get_selectable_stores() ) ) {
			return '';
		}

		$mode = self::get_mode();

		$options = array(
			self::MODE_PICKUP   => array( 'label' => $atts['pickup'], 'icon' => 'shop' ),
			self::MODE_DELIVERY => array( 'label' => $atts['delivery'], 'icon' => 'truck' ),
		);

		/*
		 * A radio group, not a switch. role="switch" describes something that is
		 * on or off; this is a choice between two named modes, and a radio group
		 * is what a screen reader announces correctly. Arrow keys move between
		 * the options, which the group's roles imply and the script implements.
		 */
		ob_start();
		?>
		<div class="wqms-mode-switch" role="radiogroup"
			aria-label="<?php esc_attr_e( 'Choose how you want your order', 'woocommerce-square-multi-store' ); ?>"
			data-wqms-mode-switch>
			<?php foreach ( $options as $value => $option ) : ?>
				<?php $active = $value === $mode; ?>
				<button type="button"
					class="wqms-mode-switch__option<?php echo $active ? ' is-active' : ''; ?>"
					role="radio"
					aria-checked="<?php echo $active ? 'true' : 'false'; ?>"
					tabindex="<?php echo $active ? '0' : '-1'; ?>"
					data-wqms-mode="<?php echo esc_attr( $value ); ?>">
					<?php echo self::icon( $option['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
					<span class="wqms-mode-switch__label"><?php echo esc_html( $option['label'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * The buttons
	 * ------------------------------------------------------------------ */

	/**
	 * Buttons beneath a product in the shop grid.
	 *
	 * @return void
	 */
	public static function render_loop_buttons() {
		global $product;

		echo self::get_buttons( $product, 'compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Buttons beneath the add-to-cart button on a classic product page.
	 *
	 * Stands down on a blockified template, where WooCommerce has removed its
	 * own add-to-cart callback from this hook and relocated what remains to a
	 * fixed point above the short description. append_to_add_to_cart_block()
	 * covers that case with the correct position.
	 *
	 * @return void
	 */
	public static function render_single_buttons() {
		if ( ! has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart' ) ) {
			return;
		}

		global $product;

		echo self::get_buttons( $product, 'full' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Buttons beneath the add-to-cart block on a blockified product page.
	 *
	 * The block renders nothing at all for a product that is out of stock, so
	 * appending to its content -- rather than hooking something inside the form
	 * -- is what keeps the delivery buttons visible regardless of stock. The
	 * external platform has its own availability, and ours says nothing about it.
	 *
	 * @param string $content Rendered block content.
	 * @param array  $block   Block, including name and attributes.
	 * @return string
	 */
	public static function append_to_add_to_cart_block( $content, $block ) {
		if ( ! isset( $block['blockName'] ) || 'woocommerce/add-to-cart-form' !== $block['blockName'] ) {
			return $content;
		}

		global $product;

		return $content . self::get_buttons( $product, 'full' );
	}

	/**
	 * Build the delivery buttons for a product.
	 *
	 * Always rendered into the page and hidden with CSS in pickup mode, so
	 * switching mode is instant and needs no reload and no request. That also
	 * means the markup is identical in both modes, which keeps it safe to cache.
	 *
	 * @param WC_Product|null $product Product being rendered.
	 * @param string          $variant 'full' or 'compact'.
	 * @return string
	 */
	public static function get_buttons( $product, $variant = 'full' ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$product_id = $product->get_id();

		if ( isset( self::$rendered[ $product_id ] ) ) {
			return '';
		}

		$store = WQMS_Selector::get_selected_store();

		if ( ! $store ) {
			return '';
		}

		/*
		 * A store's delivery links are its whole catalogue on that platform, so
		 * offering them for something the store does not sell sends the customer
		 * to a listing that will not have it. The existing availability rule
		 * decides, not a second copy of it.
		 *
		 * Stock is deliberately not consulted: WooCommerce's stock figure
		 * describes this site, and the platform keeps its own.
		 */
		if ( ! WQMS_Availability::is_available( $product_id, $store['id'] ) ) {
			return '';
		}

		self::$rendered[ $product_id ] = true;

		$links   = self::get_links( $store );
		$variant = 'compact' === $variant ? 'compact' : 'full';

		ob_start();
		?>
		<div class="wqms-delivery wqms-delivery--<?php echo esc_attr( $variant ); ?>">
			<?php if ( empty( $links ) ) : ?>
				<p class="wqms-delivery__empty">
					<?php esc_html_e( 'Delivery not available for this store.', 'woocommerce-square-multi-store' ); ?>
				</p>
			<?php else : ?>
				<?php foreach ( $links as $field => $platform ) : ?>
					<a class="wqms-delivery__button wqms-delivery__button--<?php echo esc_attr( $platform['key'] ); ?>"
						href="<?php echo esc_url( $platform['url'] ); ?>"
						target="_blank" rel="noopener noreferrer external"
						data-wqms-delivery-platform="<?php echo esc_attr( $platform['key'] ); ?>"
						data-wqms-delivery-store="<?php echo esc_attr( $store['id'] ); ?>"
						aria-label="<?php
							echo esc_attr(
								sprintf(
									/* translators: 1: product name, 2: platform name, 3: store name. */
									__( 'Order %1$s on %2$s from %3$s (opens in a new tab)', 'woocommerce-square-multi-store' ),
									$product->get_name(),
									$platform['name'],
									$store['name']
								)
							);
						?>">
						<span class="wqms-delivery__brand" aria-hidden="true">
							<?php echo self::logo( $platform['key'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
						</span>
						<span class="wqms-delivery__divider" aria-hidden="true"></span>
						<span class="wqms-delivery__label"><?php echo esc_html( $platform['label'] ); ?></span>
						<?php echo self::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
					</a>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Withholding the website checkout
	 *
	 * Delivery orders are placed on the platform, not here, so while delivery
	 * mode is on this site takes no new orders. Hiding the buttons is the
	 * courtesy; these are the rules.
	 *
	 * Deliberately NOT blocked: paying for an order that already exists. An
	 * order placed before the customer switched is a legitimate pickup order,
	 * and none of these hooks run on the order-pay page -- it has no cart, adds
	 * nothing to one and creates no order. WooCommerce's own authorization and
	 * payment validation are left to do their job.
	 * ------------------------------------------------------------------ */

	/**
	 * Whether this request is one the delivery block applies to.
	 *
	 * @return bool
	 */
	private static function should_block() {
		if ( ! self::is_delivery_mode() ) {
			return false;
		}

		// Paying for an existing order is not placing a new one.
		if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) {
			return false;
		}

		return true;
	}

	/**
	 * The message shown wherever the block bites.
	 *
	 * @return string
	 */
	public static function get_blocked_message() {
		return __( 'You are in Delivery mode, so orders are placed through Uber Eats or DoorDash rather than here. Switch to Pickup to order on this website.', 'woocommerce-square-multi-store' );
	}

	/**
	 * Keep new items out of the cart while delivery mode is on.
	 *
	 * @param bool $passed Whether validation passed so far.
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed ) {
		if ( ! $passed || ! self::should_block() ) {
			return $passed;
		}

		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( self::get_blocked_message(), 'error' );
		}

		return false;
	}

	/**
	 * Refuse the classic cart and checkout while delivery mode is on.
	 *
	 * Never during a Store API request. Anything added to the cart there becomes
	 * an HTTP 409 the Blocks checkout simply retries, leaving the customer on a
	 * spinner with nothing to act on -- see decision 15. The Blocks path is
	 * covered at place-order instead, by block_place_order().
	 *
	 * @return void
	 */
	public static function validate_cart() {
		if ( WQMS::is_store_api_request() || ! self::should_block() || ! function_exists( 'wc_add_notice' ) ) {
			return;
		}

		wc_add_notice( self::get_blocked_message(), 'error' );
	}

	/**
	 * Refuse a Blocks order at the moment it is placed.
	 *
	 * This hook fires only on the place-order request, so the checkout page
	 * itself still loads and the refusal arrives as an ordinary checkout error.
	 *
	 * @param WC_Order $order The order being created.
	 * @return void
	 * @throws Exception When delivery mode is on.
	 */
	public static function block_place_order( $order = null ) {
		if ( ! self::should_block() ) {
			return;
		}

		WQMS::log( 'Order blocked before placing: delivery mode is active.', 'notice' );

		$exception = 'Automattic\WooCommerce\StoreApi\Exceptions\RouteException';

		if ( class_exists( $exception ) ) {
			throw new $exception( 'wqms_delivery_mode', self::get_blocked_message(), 400 );
		}

		throw new Exception( esc_html( self::get_blocked_message() ) );
	}

	/* ---------------------------------------------------------------------
	 * Telling the customer why
	 * ------------------------------------------------------------------ */

	/**
	 * The notice shown on the cart and checkout while delivery mode is on.
	 *
	 * The cart is never touched: the items stay exactly as they are, and one
	 * click puts the customer back where they can buy them.
	 *
	 * @return string
	 */
	public static function render_cart_notice() {
		if ( ! self::is_delivery_mode() || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return '';
		}

		ob_start();
		?>
		<div class="wqms-delivery-notice" role="status">
			<p class="wqms-delivery-notice__text">
				<?php esc_html_e( 'Your basket is for pickup, and you are currently in Delivery mode. Nothing has been removed -- switch back to Pickup to check out with these items, or order for delivery through Uber Eats or DoorDash.', 'woocommerce-square-multi-store' ); ?>
			</p>
			<button type="button" class="wqms-delivery-notice__action"
				data-wqms-mode="<?php echo esc_attr( self::MODE_PICKUP ); ?>" data-wqms-mode-reload>
				<?php esc_html_e( 'Switch to Pickup', 'woocommerce-square-multi-store' ); ?>
			</button>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Print the notice on the classic cart and checkout.
	 *
	 * @return void
	 */
	public static function output_cart_notice() {
		echo self::render_cart_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Put the notice above the Blocks cart and checkout.
	 *
	 * Priority 1000 and the data-block-name guard are not optional: WooCommerce
	 * stamps that attribute onto the first tag of the rendered block and then
	 * mounts React by searching for it, so prepending before it runs moves the
	 * mount point onto our notice and the checkout never finishes loading. See
	 * decision 17.
	 *
	 * @param string $content Rendered block content.
	 * @param array  $block   Block, including name and attributes.
	 * @return string
	 */
	public static function prepend_notice_to_block( $content, $block ) {
		$blocks = array( 'woocommerce/cart', 'woocommerce/checkout' );

		if ( ! isset( $block['blockName'] ) || ! in_array( $block['blockName'], $blocks, true ) ) {
			return $content;
		}

		if ( false === strpos( $content, 'data-block-name' ) ) {
			return $content;
		}

		return self::render_cart_notice() . $content;
	}

	/* ---------------------------------------------------------------------
	 * Marks and icons
	 * ------------------------------------------------------------------ */

	/**
	 * A platform's brand mark.
	 *
	 * These are approximations drawn to each platform's shape and colours, so
	 * the buttons work with nothing to install. Both platforms publish official
	 * "order on" assets, and their brand guidelines expect those to be used
	 * unaltered -- drop a URL through wqms_delivery_platform_logo to swap one in.
	 *
	 * @param string $key Platform key.
	 * @return string
	 */
	private static function logo( $key ) {
		$logos = array(
			'ubereats' => '<span class="wqms-delivery__wordmark wqms-delivery__wordmark--ubereats">'
				. '<span class="wqms-delivery__word wqms-delivery__word--uber">Uber</span>'
				. '<span class="wqms-delivery__word wqms-delivery__word--eats">Eats</span>'
				. '</span>',
			'doordash' => '<svg class="wqms-delivery__mark" viewBox="0 0 24 18" aria-hidden="true" focusable="false">'
				. '<path fill="currentColor" d="M1.6 5.3h9.9c3.2 0 5.2 2.1 5.2 4.6 0 2.5-2 4.6-5.2 4.6H7.4a1 1 0 0 1-.8-1.6l1.7-2.3h3.2c.7 0 1.2-.5 1.2-1.1 0-.6-.5-1.1-1.2-1.1H1.6a1 1 0 0 1-.8-1.6l.8-1.1a1 1 0 0 1 .8-.4z"/>'
				. '</svg>',
		);

		$logo = isset( $logos[ $key ] ) ? $logos[ $key ] : '';

		/**
		 * Filter a platform's brand mark.
		 *
		 * Return an <img> pointing at the platform's official asset to replace
		 * the built-in approximation.
		 *
		 * @param string $logo Markup for the mark.
		 * @param string $key  Platform key, e.g. ubereats.
		 */
		return (string) apply_filters( 'wqms_delivery_platform_logo', $logo, $key );
	}

	/**
	 * Inline SVG icons, in the same style as the store chooser's.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	private static function icon( $name ) {
		$icons = array(
			'shop'     => '<path d="M4 9.5V19a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V9.5"/><path d="M3 9.5h18l-1.6-4.2a1 1 0 0 0-.94-.8H5.54a1 1 0 0 0-.94.8L3 9.5z"/><path d="M10 20v-5h4v5"/>',
			'truck'    => '<path d="M3 6.5h10.5v8H3z"/><path d="M13.5 9h3.2l2.3 2.6v2.9h-5.5z"/><circle cx="7" cy="16.8" r="1.7"/><circle cx="16.5" cy="16.8" r="1.7"/><path d="M1 9h2"/><path d="M1 12h3"/>',
			'external' => '<path d="M8 16 16 8"/><path d="M9.5 8H16v6.5"/>',
		);

		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}

		return '<svg class="wqms-icon wqms-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
	}
}
