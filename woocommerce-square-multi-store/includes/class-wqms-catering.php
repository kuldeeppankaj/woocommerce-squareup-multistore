<?php
/**
 * Catering requests: the public form and the order it creates.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * A standalone catering request form that bypasses the cart and checkout.
 *
 * The `[wqms_catering_form]` shortcode lists the products in the catering
 * category, keeps an estimated total up to date over AJAX, and shows a review
 * step before submitting. A submission becomes an On Hold WooCommerce order with
 * a catering reference number. Nothing is charged and nothing is sent to Square
 * here: the store is assigned, the order approved and any deposit taken later.
 *
 * Orders created here carry `_wqms_catering`, which is how every later step (and
 * the other classes) tells them apart from normal checkout orders. Normal
 * checkout is not touched.
 */
class WQMS_Catering {

	/** Order meta: marks a catering order. */
	const META_FLAG = '_wqms_catering';

	/** Order meta: the catering reference number, e.g. CAT-2026-1048. */
	const META_REF = '_wqms_catering_ref';

	/** Product category slug whose products are offered on the form. */
	const CATEGORY = 'catering';

	/** Option holding the running reference counter. Never autoloaded. */
	const SEQUENCE_OPTION = 'wqms_catering_sequence';

	/** First reference number handed out. */
	const SEQUENCE_START = 1000;

	/** Orders above this total need a 25% deposit; below it the admin chooses. */
	const DEPOSIT_THRESHOLD = 300;

	/**
	 * The smallest catering order that can be placed: the order total (incl. GST). 0 means there is no minimum: any order can be
	 * placed. (An order under the deposit threshold pays its whole total online; see WQMS_Catering_Prepay::upfront_amount().)
	 */
	const MIN_ORDER_TOTAL = 0;

	/** Default deposit percentage above the threshold. */
	const DEPOSIT_PERCENT = 25;

	/** Submissions allowed per visitor in one hour. */
	const RATE_LIMIT = 5;

	/** Largest quantity of one item. */
	const MAX_QTY = 999;

	/** Product meta: smallest quantity a customer may order of this catering item. */
	const META_MIN = '_wqms_catering_min_qty';

	/** Product meta: largest quantity a customer may order of this catering item. */
	const META_MAX = '_wqms_catering_max_qty';

	/** Theme mod holding the cancellation policy text. */
	const POLICY_MOD = 'wqms_catering_policy';

	/** Settings key: the business ABN used when a store has none of its own. */
	const SETTING_ABN = 'business_abn';

	/** Settings keys: catering request limits (0 = no limit) and the test mode that switches them off. */
	const SETTING_TEST         = 'catering_test_mode';
	const SETTING_MAX_VISITOR  = 'catering_max_per_visitor_hour';
	const SETTING_MAX_CUSTOMER = 'catering_max_per_customer_day';
	const SETTING_MAX_DAY      = 'catering_max_per_day';

	/** Settings key: the deposit filled in for orders under the threshold. */
	const SETTING_DEFAULT_DEPOSIT = 'catering_default_deposit';

	/**
	 * The default upfront deposit set in the plugin settings.
	 *
	 * @return float 0 when there is none.
	 */
	public static function default_deposit_setting() {
		$raw = WQMS::get_setting( self::SETTING_DEFAULT_DEPOSIT, '10' );

		return max( 0.0, (float) wc_format_decimal( (string) $raw ) );
	}

	/**
	 * Keep the setting a plain, non-negative amount.
	 *
	 * @param mixed $value Posted value.
	 * @return string
	 */
	public static function sanitize_default_deposit( $value ) {
		$value = wc_format_decimal( (string) $value );

		return ( '' === $value || ! is_numeric( $value ) || (float) $value < 0 ) ? '0' : (string) $value;
	}

	/**
	 * Whether the shortcode ran on this request, so assets load only then.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'wqms_catering_form', array( __CLASS__, 'render_shortcode' ) );

		add_action( 'wp_ajax_wqms_catering_quote', array( __CLASS__, 'handle_ajax_quote' ) );
		add_action( 'wp_ajax_nopriv_wqms_catering_quote', array( __CLASS__, 'handle_ajax_quote' ) );
		add_action( 'wp_ajax_wqms_catering_submit', array( __CLASS__, 'handle_ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_wqms_catering_submit', array( __CLASS__, 'handle_ajax_submit' ) );

		add_action( 'customize_register', array( __CLASS__, 'register_customizer' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_test_mode_notice' ) );

		// Until the catering emails exist, WooCommerce's own order emails would
		// describe a request as a normal order; catering orders get their own.
		add_filter( 'woocommerce_email_enabled_customer_on_hold_order', array( __CLASS__, 'filter_default_email' ), 10, 2 );
		add_filter( 'woocommerce_email_enabled_new_order', array( __CLASS__, 'filter_default_email' ), 10, 2 );

		// The full invoice goes out once, when the order is approved. WooCommerce's "order received"
		// email repeats the item table, so a catering order does not send it.
		add_filter( 'woocommerce_email_enabled_customer_processing_order', array( __CLASS__, 'filter_default_email' ), 10, 2 );
	}

	/**
	 * Whether an order came from the catering form.
	 *
	 * @param WC_Order|int|mixed $order Order or ID.
	 * @return bool
	 */
	public static function is_catering_order( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );

		return $order && 'yes' === $order->get_meta( self::META_FLAG, true );
	}

	/**
	 * Switch off WooCommerce's standard emails for catering orders.
	 *
	 * @param bool           $enabled Whether the email is enabled.
	 * @param WC_Order|mixed $order   The order.
	 * @return bool
	 */
	public static function filter_default_email( $enabled, $order = null ) {
		return ( $order instanceof WC_Order && self::is_catering_order( $order ) ) ? false : $enabled;
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * The site-wide ABN setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING_TEST         => array(
				'title'       => __( 'Catering test mode', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Catering test mode: ignore all the limits below', 'woocommerce-square-multi-store' ),
				'description' => __( 'While this is on, the catering form accepts any number of requests so you can test. Leave it off on a live shop.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
			self::SETTING_MAX_VISITOR  => array(
				'title'             => __( 'Requests per visitor, per hour', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'Spam protection: how many times one visitor (by IP address and browser) can send the catering form in an hour. This is the limit behind the "Too many requests" message. 0 means no limit.', 'woocommerce-square-multi-store' ),
				'default'           => '5',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( __CLASS__, 'sanitize_limit' ),
			),
			self::SETTING_MAX_CUSTOMER => array(
				'title'             => __( 'Catering orders per customer, per day', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'The most catering requests one customer (by email address) can make in a day. Cancelled requests do not count. 0 means no limit.', 'woocommerce-square-multi-store' ),
				'default'           => '0',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( __CLASS__, 'sanitize_limit' ),
			),
			self::SETTING_MAX_DAY      => array(
				'title'             => __( 'Catering orders per day, in total', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'The most catering requests the shop takes in a day, from everyone. Cancelled requests do not count. The day runs from midnight in the site timezone. 0 means no limit.', 'woocommerce-square-multi-store' ),
				'default'           => '0',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( __CLASS__, 'sanitize_limit' ),
			),
			self::SETTING_DEFAULT_DEPOSIT => array(
				'title'             => __( 'Default upfront deposit', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'class'             => 'wc_input_price',
				'description'       => __( 'Filled in automatically when an administrator approves a catering order under the 25% threshold. The administrator can change it for that order, including to 0 (the order then goes straight to Preparing with no invoice). Leave 0 for no default.', 'woocommerce-square-multi-store' ),
				'default'           => '10',
				'desc_tip'          => false,
				'sanitize_callback' => array( __CLASS__, 'sanitize_default_deposit' ),
			),
			self::SETTING_ABN => array(
				'title'       => __( 'Business ABN', 'woocommerce-square-multi-store' ),
				'type'        => 'text',
				'description' => __( 'Used on catering invoices for any store that has no ABN of its own. A store\'s own ABN is set on its card under Stores.', 'woocommerce-square-multi-store' ),
				'default'     => '',
				'desc_tip'    => false,
			),
		);
	}

	/**
	 * Customizer section for the cancellation policy shown by the submit button.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer.
	 * @return void
	 */
	public static function register_customizer( $wp_customize ) {
		$wp_customize->add_section(
			'wqms_catering',
			array(
				'title'    => __( 'Catering form', 'woocommerce-square-multi-store' ),
				'priority' => 160,
			)
		);

		$wp_customize->add_setting(
			self::POLICY_MOD,
			array(
				'default'           => self::default_policy(),
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);

		$wp_customize->add_control(
			self::POLICY_MOD,
			array(
				'section'     => 'wqms_catering',
				'label'       => __( 'Cancellation policy', 'woocommerce-square-multi-store' ),
				'description' => __( 'Shown next to the submit button on the catering form.', 'woocommerce-square-multi-store' ),
				'type'        => 'textarea',
			)
		);
	}

	/**
	 * Default cancellation policy.
	 *
	 * @return string
	 */
	private static function default_policy() {
		return __( 'Catering orders can be cancelled up to 48 hours before pickup. Cancellations after that, or any deposit already paid, may not be refunded.', 'woocommerce-square-multi-store' );
	}

	/**
	 * The cancellation policy text.
	 *
	 * @return string
	 */
	public static function get_policy() {
		$policy = trim( (string) get_theme_mod( self::POLICY_MOD, self::default_policy() ) );

		return $policy;
	}

	/* ---------------------------------------------------------------------
	 * Products and pricing
	 * ------------------------------------------------------------------ */

	/**
	 * The catering products offered on the form, as id => product.
	 *
	 * Simple, published, purchasable products in the catering category. The slug
	 * can be changed with the `wqms_catering_category` filter.
	 *
	 * @return WC_Product[]
	 */
	public static function get_products() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$slug = (string) apply_filters( 'wqms_catering_category', self::CATEGORY );

		$products = wc_get_products(
			array(
				'status'   => 'publish',
				'type'     => 'simple',
				'limit'    => -1,
				'category' => array( $slug ),
				'orderby'  => 'menu_order',
				'order'    => 'ASC',
			)
		);

		$out = array();

		foreach ( $products as $product ) {
			if ( $product->is_purchasable() && $product->is_in_stock() && '' !== (string) $product->get_price() ) {
				$out[ $product->get_id() ] = $product;
			}
		}

		return $out;
	}

	/**
	 * Price a set of quantities from the live catalogue.
	 *
	 * The browser's idea of the total is never trusted; this is the figure used
	 * for the estimate, the review step and the order.
	 *
	 * @param array $items Product ID => quantity.
	 * @return array Keys: lines, subtotal, tax, total (floats), formatted (strings), qty.
	 */
	public static function quote( array $items ) {
		$products = self::get_products();
		$lines    = array();
		$subtotal = 0.0;
		$total    = 0.0;
		$qty_sum  = 0;

		foreach ( $items as $product_id => $qty ) {
			$product_id = (int) $product_id;
			$qty        = max( 0, min( self::MAX_QTY, (int) $qty ) );

			if ( $qty < 1 || ! isset( $products[ $product_id ] ) ) {
				continue;
			}

			$product = $products[ $product_id ];
			$ex      = (float) wc_get_price_excluding_tax( $product, array( 'qty' => $qty ) );
			$inc     = (float) wc_get_price_including_tax( $product, array( 'qty' => $qty ) );

			$subtotal += $ex;
			$total    += $inc;
			$qty_sum  += $qty;

			$lines[] = array(
				'id'        => $product_id,
				'name'      => wp_strip_all_tags( $product->get_name() ),
				'image'     => self::image_url( $product ),
				'qty'       => $qty,
				'price'     => (float) wc_get_price_to_display( $product ),
				'line'      => (float) wc_get_price_to_display( $product, array( 'qty' => $qty ) ),
				'price_fmt' => self::money( wc_get_price_to_display( $product ) ),
				'line_fmt'  => self::money( wc_get_price_to_display( $product, array( 'qty' => $qty ) ) ),
			);
		}

		$subtotal = round( $subtotal, wc_get_price_decimals() );
		$total    = round( $total, wc_get_price_decimals() );
		$tax      = round( $total - $subtotal, wc_get_price_decimals() );
		$problems = self::find_problems( $items );

		// The minimum order: a basket with items, but under the minimum total, cannot be ordered.
		$min     = self::min_order_total();
		$short   = $min > 0 ? max( 0.0, round( $min - $total, wc_get_price_decimals() ) ) : 0.0;
		$minimum = array(
			'amount'     => $min,
			'amount_fmt' => self::money( $min ),
			'short'      => $short,
			'short_fmt'  => self::money( $short ),
			'met'        => $short <= 0,
			'percent'    => $min > 0 ? (int) max( 0, min( 100, floor( $total / $min * 100 ) ) ) : 100,
			'message'    => '',
		);

		if ( $qty_sum > 0 && $short > 0 ) {
			$minimum['message'] = sprintf(
				/* translators: 1: minimum order total, 2: the amount still to add. */
				__( 'Add %2$s more to reach the %1$s minimum order (including GST).', 'woocommerce-square-multi-store' ),
				$minimum['amount_fmt'],
				$minimum['short_fmt']
			);
			$problems[] = $minimum['message'];
		}

		$result = array(
			'lines'     => $lines,
			'subtotal'  => $subtotal,
			'tax'       => $tax,
			'total'     => $total,
			'qty'       => $qty_sum,
			'problems'  => $problems,
			'minimum'   => $minimum,
			'formatted' => array(
				'subtotal' => self::money( $subtotal ),
				'tax'      => self::money( $tax ),
				'total'    => self::money( $total ),
			),
		);

		/**
		 * Filter a quote: a place to add extra figures (the prepay upfront amount and balance).
		 *
		 * @param array $result Keys: lines, subtotal, tax, total, qty, problems, formatted.
		 * @param array $items  Product ID => quantity, as asked for.
		 */
		return (array) apply_filters( 'wqms_catering_quote', $result, $items );
	}

	/**
	 * The quantity limits of a catering product.
	 *
	 * Zero means no limit. A Max below the Min is a mistake in the settings, so it
	 * is ignored.
	 *
	 * @param WC_Product $product Product.
	 * @return array Keys: min, max.
	 */
	public static function get_limits( WC_Product $product ) {
		$min = min( self::MAX_QTY, absint( $product->get_meta( self::META_MIN, true ) ) );
		$max = min( self::MAX_QTY, absint( $product->get_meta( self::META_MAX, true ) ) );

		if ( $min && $max && $max < $min ) {
			$max = 0;
		}

		return array(
			'min' => $min,
			'max' => $max,
		);
	}

	/**
	 * Messages for any selected item outside its Min or Max.
	 *
	 * An item with quantity 0 is simply not ordered, so it is never a problem.
	 *
	 * @param array $items Product ID => quantity.
	 * @return string[]
	 */
	public static function find_problems( array $items ) {
		$products = self::get_products();
		$problems = array();

		foreach ( $items as $product_id => $qty ) {
			$product_id = (int) $product_id;
			$qty        = (int) $qty;

			if ( $qty < 1 || ! isset( $products[ $product_id ] ) ) {
				continue;
			}

			$limits = self::get_limits( $products[ $product_id ] );
			$name   = wp_strip_all_tags( $products[ $product_id ]->get_name() );

			if ( $limits['min'] && $qty < $limits['min'] ) {
				/* translators: 1: product name, 2: minimum quantity. */
				$problems[] = sprintf( __( 'The minimum quantity for %1$s is %2$d.', 'woocommerce-square-multi-store' ), $name, $limits['min'] );
			} elseif ( $limits['max'] && $qty > $limits['max'] ) {
				/* translators: 1: product name, 2: maximum quantity. */
				$problems[] = sprintf( __( 'The maximum quantity for %1$s is %2$d.', 'woocommerce-square-multi-store' ), $name, $limits['max'] );
			}
		}

		return $problems;
	}

	/**
	 * A price as plain text, e.g. "$40.00".
	 *
	 * @param float|string $amount Amount.
	 * @return string
	 */
	private static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Product thumbnail URL, or an empty string.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function image_url( WC_Product $product ) {
		$id = $product->get_image_id();

		if ( ! $id ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' );

		return $url ? $url : '';
	}

	/* ---------------------------------------------------------------------
	 * Form
	 * ------------------------------------------------------------------ */

	/**
	 * Render `[wqms_catering_form]`.
	 *
	 * @return string
	 */
	public static function render_shortcode() {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}

		$products = self::get_products();

		if ( ! $products ) {
			return '<p class="wqms-catering-empty">' . esc_html__( 'Catering items are not available right now. Please check back soon.', 'woocommerce-square-multi-store' ) . '</p>';
		}

		self::enqueue_assets();

		ob_start();
		?>
		<div class="wqms-catering" data-wqms-catering>
			<form class="wqms-catering__form" novalidate>
				<div class="wqms-catering__grid">
					<p class="wqms-catering__field">
						<label for="wqms-cat-name"><?php esc_html_e( 'Full Name', 'woocommerce-square-multi-store' ); ?> <span class="wqms-catering__req" aria-hidden="true">*</span></label>
						<input type="text" id="wqms-cat-name" name="name" autocomplete="name" placeholder="John Smith" required />
					</p>
					<p class="wqms-catering__field">
						<label for="wqms-cat-email"><?php esc_html_e( 'Email Address', 'woocommerce-square-multi-store' ); ?> <span class="wqms-catering__req" aria-hidden="true">*</span></label>
						<input type="email" id="wqms-cat-email" name="email" autocomplete="email" placeholder="john@example.com" required />
					</p>
					<p class="wqms-catering__field">
						<label for="wqms-cat-phone"><?php esc_html_e( 'Phone Number', 'woocommerce-square-multi-store' ); ?> <span class="wqms-catering__req" aria-hidden="true">*</span></label>
						<input type="tel" id="wqms-cat-phone" name="phone" autocomplete="tel" placeholder="0412 345 678" required />
					</p>
				</div>

				<?php
				/**
				 * Fires after the customer detail fields (name, email, phone) on the catering form.
				 *
				 * A place for extra fields, such as the pickup store. Nothing is added by default.
				 */
				do_action( 'wqms_catering_form_after_details' );
				?>

				<p class="wqms-catering__hp" aria-hidden="true">
					<label><?php esc_html_e( 'Leave this field empty', 'woocommerce-square-multi-store' ); ?><input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
				</p>

				<h2 class="wqms-catering__heading"><?php esc_html_e( 'Select Catering Items', 'woocommerce-square-multi-store' ); ?></h2>
				<p class="wqms-catering__sub"><?php esc_html_e( 'Choose the items and quantities for your catering order.', 'woocommerce-square-multi-store' ); ?></p>

				<ul class="wqms-catering__items">
					<?php
					foreach ( $products as $product_id => $product ) :
						$limits = self::get_limits( $product );
						// Unit prices (long precision) so the page can total a basket at once. The server prices the real order.
						$unit_inc = round( (float) wc_get_price_including_tax( $product, array( 'qty' => 1000 ) ) / 1000, 6 );
						$unit_ex  = round( (float) wc_get_price_excluding_tax( $product, array( 'qty' => 1000 ) ) / 1000, 6 );
						?>
						<li class="wqms-catering__item">
							<span class="wqms-catering__thumb">
								<?php if ( self::image_url( $product ) ) : ?>
									<img src="<?php echo esc_url( self::image_url( $product ) ); ?>" alt="" loading="lazy" />
								<?php endif; ?>
							</span>
							<span class="wqms-catering__info">
								<span class="wqms-catering__name"><?php echo esc_html( wp_strip_all_tags( $product->get_name() ) ); ?><?php if ( 12 === (int) $limits['min'] ) : ?> <span class="wqms-catering__badge"><?php esc_html_e( 'Dozen', 'woocommerce-square-multi-store' ); ?></span><?php endif; ?></span>
								<span class="wqms-catering__price">
									<?php
									/* translators: %s: price of one item. */
									echo esc_html( sprintf( __( '%s each', 'woocommerce-square-multi-store' ), self::money( wc_get_price_to_display( $product ) ) ) );
									if ( $limits['min'] || $limits['max'] ) {
										$hint = array( $limits['min'] ? sprintf( /* translators: %d: minimum quantity. */ __( 'Min %d', 'woocommerce-square-multi-store' ), $limits['min'] ) : '', $limits['max'] ? sprintf( /* translators: %d: maximum quantity. */ __( 'Max %d', 'woocommerce-square-multi-store' ), $limits['max'] ) : '' );
										echo esc_html( ' · ' . implode( ' · ', array_filter( $hint ) ) );
									}
									?>
								</span>
								<button type="button" class="wqms-catering__remove" data-remove hidden aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Remove %s', 'woocommerce-square-multi-store' ), $product->get_name() ) ); ?>"><?php esc_html_e( 'Remove', 'woocommerce-square-multi-store' ); ?></button>
							</span>
							<span class="wqms-catering__stepper" data-product="<?php echo esc_attr( $product_id ); ?>" data-unit-inc="<?php echo esc_attr( $unit_inc ); ?>" data-unit-ex="<?php echo esc_attr( $unit_ex ); ?>" data-min="<?php echo esc_attr( $limits['min'] ); ?>" data-max="<?php echo esc_attr( $limits['max'] ); ?>">
								<button type="button" class="wqms-catering__step" data-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Fewer %s', 'woocommerce-square-multi-store' ), $product->get_name() ) ); ?>">&minus;</button>
								<input type="number" min="0" max="<?php echo esc_attr( $limits['max'] ? $limits['max'] : self::MAX_QTY ); ?>" value="0" inputmode="numeric" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Quantity of %s', 'woocommerce-square-multi-store' ), $product->get_name() ) ); ?>" />
								<button type="button" class="wqms-catering__step" data-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'More %s', 'woocommerce-square-multi-store' ), $product->get_name() ) ); ?>">+</button>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="wqms-catering__total" aria-live="polite">
					<span>
						<strong><?php esc_html_e( 'Estimated catering total', 'woocommerce-square-multi-store' ); ?></strong>
						<small><?php esc_html_e( 'Final availability and pricing will be confirmed by our team.', 'woocommerce-square-multi-store' ); ?></small>
					</span>
					<span class="wqms-catering__amount" data-total><?php echo esc_html( self::money( 0 ) ); ?></span>
				</div>

				<?php if ( self::min_order_total() > 0 ) : ?>
					<?php /* Shown only while the basket is under the minimum: calm when empty, a warning with a progress bar once items are in. */ ?>
					<div class="wqms-catering__min" data-minimum role="status" aria-live="polite" tabindex="-1" hidden>
						<svg class="wqms-catering__min-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7.5v5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="16.5" r="1.2" fill="currentColor"/></svg>
						<div class="wqms-catering__min-body">
							<p class="wqms-catering__min-text">
								<span data-minimum-text>
									<?php
									/* translators: %s: minimum order total. */
									echo esc_html( sprintf( __( 'Minimum order is %s', 'woocommerce-square-multi-store' ), self::money( self::min_order_total() ) ) );
									?>
								</span><span class="wqms-catering__min-gst"><?php echo esc_html( ' ' . __( '(incl. GST)', 'woocommerce-square-multi-store' ) ); ?></span>
							</p>
							<span class="wqms-catering__min-bar" aria-hidden="true"><span data-minimum-fill></span></span>
						</div>
					</div>
				<?php endif; ?>

				<p class="wqms-catering__error" role="alert" data-error hidden></p>

				<?php if ( '' !== self::get_policy() ) : ?>
					<p class="wqms-catering__policy"><?php echo esc_html( self::get_policy() ); ?></p>
				<?php endif; ?>

				<p class="wqms-catering__actions">
					<button type="submit" class="wqms-catering__btn" data-review><?php esc_html_e( 'Review Catering Order', 'woocommerce-square-multi-store' ); ?> &rarr;</button>
				</p>
			</form>

			<div class="wqms-catering__modal" data-modal hidden>
				<div class="wqms-catering__dialog" role="dialog" aria-modal="true" aria-labelledby="wqms-cat-review-title" tabindex="-1">
					<button type="button" class="wqms-catering__close" data-close aria-label="<?php esc_attr_e( 'Close', 'woocommerce-square-multi-store' ); ?>">&times;</button>
					<h2 id="wqms-cat-review-title"><?php esc_html_e( 'Review Your Catering Order', 'woocommerce-square-multi-store' ); ?></h2>
					<p class="wqms-catering__sub"><?php esc_html_e( 'Please review your details and selected items before submitting.', 'woocommerce-square-multi-store' ); ?></p>

					<div class="wqms-catering__review">
					<section class="wqms-catering__card">
						<header><h3><?php esc_html_e( 'Your Details', 'woocommerce-square-multi-store' ); ?></h3><button type="button" class="wqms-catering__link" data-close><?php esc_html_e( 'Edit', 'woocommerce-square-multi-store' ); ?></button></header>
						<dl class="wqms-catering__details" data-details></dl>
					</section>

					<section class="wqms-catering__card">
						<header><h3><?php esc_html_e( 'Catering Items', 'woocommerce-square-multi-store' ); ?></h3><button type="button" class="wqms-catering__link" data-close><?php esc_html_e( 'Edit', 'woocommerce-square-multi-store' ); ?></button></header>
						<div class="wqms-catering__table-wrap">
						<table class="wqms-catering__table">
							<thead><tr>
								<th><?php esc_html_e( 'Item', 'woocommerce-square-multi-store' ); ?></th>
								<th><?php esc_html_e( 'Price', 'woocommerce-square-multi-store' ); ?></th>
								<th><?php esc_html_e( 'Quantity', 'woocommerce-square-multi-store' ); ?></th>
								<th><?php esc_html_e( 'Total', 'woocommerce-square-multi-store' ); ?></th>
							</tr></thead>
							<tbody data-lines></tbody>
						</table>
						</div>
						<dl class="wqms-catering__sums" data-sums></dl>
					</section>
					</div>

					<div class="wqms-catering__notice" data-notice>
						<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><line x1="12" y1="7" x2="12" y2="13"/><circle cx="12" cy="16.6" r="0.6" fill="currentColor"/></svg>
						<p data-deposit></p>
					</div>
					<?php /* Prepay journey only (the script shows it): the customer agrees to the upfront payment, for orders from the threshold up. */ ?>
					<div class="wqms-catering__consent" data-consent hidden>
						<label>
							<input type="checkbox" data-consent-input />
							<span data-consent-text></span>
						</label>
					</div>
					<p class="wqms-catering__error" role="alert" data-modal-error hidden></p>

					<div class="wqms-catering__footer">
						<button type="button" class="wqms-catering__btn wqms-catering__btn--ghost" data-close><?php esc_html_e( 'Back to Edit', 'woocommerce-square-multi-store' ); ?></button>
						<button type="button" class="wqms-catering__btn" data-submit><?php esc_html_e( 'Submit Catering Enquiry', 'woocommerce-square-multi-store' ); ?> &rarr;</button>
					</div>
				</div>
			</div>

			<div class="wqms-catering__done" data-done hidden tabindex="-1">
				<h2><?php esc_html_e( 'Thank you, your catering request has been received', 'woocommerce-square-multi-store' ); ?></h2>
				<p><?php esc_html_e( 'Your request is under review and our team will contact you shortly.', 'woocommerce-square-multi-store' ); ?></p>
				<p><?php esc_html_e( 'Your catering reference number is', 'woocommerce-square-multi-store' ); ?> <strong data-reference></strong></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Load the form's CSS and script.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		if ( self::$rendered ) {
			return;
		}

		self::$rendered = true;

		wp_enqueue_style( 'wqms-catering', WQMS_PLUGIN_URL . 'assets/css/wqms-catering.css', array(), WQMS_VERSION . '.' . (int) filemtime( WQMS_PLUGIN_DIR . 'assets/css/wqms-catering.css' ) );
		wp_enqueue_script( 'wqms-catering', WQMS_PLUGIN_URL . 'assets/js/wqms-catering.js', array(), WQMS_VERSION . '.' . (int) filemtime( WQMS_PLUGIN_DIR . 'assets/js/wqms-catering.js' ), true );

		/**
		 * Filter the data handed to the catering form's script (`wqmsCatering`).
		 *
		 * @param array $data Script data: URLs, nonce, deposit figures and the i18n strings.
		 */
		wp_localize_script(
			'wqms-catering',
			'wqmsCatering',
			(array) apply_filters( 'wqms_catering_script_data', array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'wqms_catering' ),
				'threshold'  => (float) self::deposit_threshold(),
				'minOrder'   => self::min_order_total(),
				'money'      => array(
					'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					'decimals' => wc_get_price_decimals(),
					'decimal'  => wc_get_price_decimal_separator(),
					'thousand' => wc_get_price_thousand_separator(),
					'format'   => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
				),
				'percent'    => (float) self::deposit_percent(),
				'i18n'       => array(
					'depositOver'  => sprintf(
						/* translators: 1: threshold amount, 2: deposit percentage. */
						__( 'For orders of %1$s or more, a %2$s upfront deposit is required to confirm the catering order. You will receive an invoice with a secure payment link after your order is reviewed and confirmed by our team.', 'woocommerce-square-multi-store' ),
						self::money( self::deposit_threshold() ),
						rtrim( rtrim( number_format( self::deposit_percent(), 2, '.', '' ), '0' ), '.' ) . '%'
					),
					'depositUnder' => __( 'A deposit may be required.', 'woocommerce-square-multi-store' ),
					'pickItems'    => __( 'Please choose at least one item.', 'woocommerce-square-multi-store' ),
					/* translators: %s: minimum order total. */
					'minNote'      => __( 'Minimum order is %s', 'woocommerce-square-multi-store' ),
					/* translators: 1: minimum order total, 2: the amount still to add. */
					'minShort'     => __( 'Add %2$s more to reach the %1$s minimum', 'woocommerce-square-multi-store' ),
					'needName'     => __( 'Please enter your full name.', 'woocommerce-square-multi-store' ),
					'needEmail'    => __( 'Please enter a valid email address.', 'woocommerce-square-multi-store' ),
					'needPhone'    => __( 'Please enter a valid phone number.', 'woocommerce-square-multi-store' ),
					'failed'       => __( 'Something went wrong. Please try again.', 'woocommerce-square-multi-store' ),
					'changed'      => __( 'Some prices changed, so your total has been updated. Please review it and submit again.', 'woocommerce-square-multi-store' ),
					'fullName'     => __( 'Full Name', 'woocommerce-square-multi-store' ),
					'email'        => __( 'Email Address', 'woocommerce-square-multi-store' ),
					'phone'        => __( 'Phone Number', 'woocommerce-square-multi-store' ),
					'subtotal'     => __( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ),
					'gst'          => __( 'GST', 'woocommerce-square-multi-store' ),
					'estimated'    => __( 'Estimated Total', 'woocommerce-square-multi-store' ),
					'submitting'   => __( 'Submitting…', 'woocommerce-square-multi-store' ),
					'submit'       => __( 'Submit Catering Enquiry', 'woocommerce-square-multi-store' ),
				),
			) )
		);
	}

	/**
	 * Order total above which the default deposit applies.
	 *
	 * @return float
	 */
	public static function deposit_threshold() {
		return (float) apply_filters( 'wqms_catering_deposit_threshold', self::DEPOSIT_THRESHOLD );
	}

	/**
	 * The minimum order total for a catering order (incl. GST). 0 means no minimum.
	 *
	 * @return float
	 */
	public static function min_order_total() {
		return max( 0.0, (float) apply_filters( 'wqms_catering_min_order_total', self::MIN_ORDER_TOTAL ) );
	}

	/**
	 * Default deposit percentage above the threshold.
	 *
	 * @return float
	 */
	public static function deposit_percent() {
		return (float) apply_filters( 'wqms_catering_deposit_percent', self::DEPOSIT_PERCENT );
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Quantities from the request, as product ID => quantity.
	 *
	 * @return array
	 */
	private static function read_items() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		$raw   = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast below.
		$items = array();

		foreach ( $raw as $product_id => $qty ) {
			$product_id = absint( $product_id );
			$qty        = absint( is_scalar( $qty ) ? $qty : 0 );

			if ( $product_id && $qty > 0 ) {
				$items[ $product_id ] = min( self::MAX_QTY, $qty );
			}
		}

		return $items;
	}

	/**
	 * Price the selected items.
	 *
	 * @return void
	 */
	public static function handle_ajax_quote() {
		if ( ! check_ajax_referer( 'wqms_catering', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		wp_send_json_success( self::quote( self::read_items() ) );
	}

	/**
	 * Create the catering order.
	 *
	 * Prices are recalculated from the catalogue just before the order is made.
	 * If that differs from the total the customer reviewed, nothing is created and
	 * the new figures are returned for them to confirm.
	 *
	 * @return void
	 */
	public static function handle_ajax_submit() {
		if ( ! check_ajax_referer( 'wqms_catering', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		// A bot filling the hidden field gets the same answer as a real customer.
		if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_success( array( 'reference' => '' ) );
		}

		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$seen  = isset( $_POST['expected'] ) ? sanitize_text_field( wp_unslash( $_POST['expected'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $name || ! is_email( $email ) || strlen( preg_replace( '/\D+/', '', $phone ) ) < 8 ) {
			wp_send_json_error( array( 'message' => __( 'Please check your name, email address and phone number.', 'woocommerce-square-multi-store' ) ), 422 );
		}

		$items = self::read_items();
		$quote = self::quote( $items );

		if ( ! $quote['lines'] ) {
			wp_send_json_error( array( 'message' => __( 'Please choose at least one item.', 'woocommerce-square-multi-store' ) ), 422 );
		}

		if ( $quote['problems'] ) {
			wp_send_json_error( array( 'message' => implode( ' ', $quote['problems'] ) ), 422 );
		}

		/**
		 * Filter a catering submission before the order is made: return a WP_Error to refuse it.
		 *
		 * The nonce has already been checked. Extra form fields (such as the pickup store) can be validated here.
		 *
		 * @param WP_Error|null $refused Null to accept (the default).
		 * @param array         $quote   Result of quote().
		 * @param string        $email   Customer email.
		 */
		$refused = apply_filters( 'wqms_catering_submit_checks', null, $quote, $email );

		if ( is_wp_error( $refused ) ) {
			wp_send_json_error( array( 'message' => $refused->get_error_message() ), 422 );
		}

		if ( '' === $seen || abs( (float) $seen - $quote['total'] ) > 0.009 ) {
			wp_send_json_success(
				array(
					'changed' => true,
					'quote'   => $quote,
				)
			);
		}

		$blocked = self::limit_message( $email );

		if ( '' !== $blocked ) {
			wp_send_json_error( array( 'message' => $blocked ), 429 );
		}

		$order = self::create_order( $name, $email, $phone, $quote );

		if ( is_wp_error( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'We could not save your request. Please try again.', 'woocommerce-square-multi-store' ) ), 500 );
		}

		/**
		 * Filter what the form's script receives after a request was saved.
		 *
		 * @param array    $response Response data: the catering reference.
		 * @param WC_Order $order    The new order.
		 */
		wp_send_json_success( (array) apply_filters( 'wqms_catering_submit_response', array( 'reference' => (string) $order->get_meta( self::META_REF, true ) ), $order ) );
	}

	/**
	 * Remind admins while catering test mode is on, so it is not left on by accident.
	 *
	 * @return void
	 */
	public static function render_test_mode_notice() {
		if ( ! self::is_test_mode() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Catering test mode is on:', 'woocommerce-square-multi-store' ) . '</strong> ' . esc_html__( 'the catering form ignores every request limit. Switch it off under WooCommerce > Settings > Payments > Square Multi-Store > General Settings when you finish testing.', 'woocommerce-square-multi-store' ) . '</p></div>';
	}

	/**
	 * Whether catering test mode is on: none of the limits below apply.
	 *
	 * @return bool
	 */
	public static function is_test_mode() {
		return 'yes' === WQMS::get_setting( self::SETTING_TEST, 'no' );
	}

	/**
	 * A limit from the plugin settings: a whole number, 0 meaning no limit.
	 *
	 * @param string $key     Settings key.
	 * @param int    $default Value when the setting was never saved.
	 * @return int
	 */
	private static function limit_setting( $key, $default ) {
		return max( 0, (int) WQMS::get_setting( $key, (string) $default ) );
	}

	/**
	 * Keep a limit setting a whole number, 0 or more.
	 *
	 * @param mixed $value Posted value.
	 * @return string
	 */
	public static function sanitize_limit( $value ) {
		$value = trim( (string) $value );

		// A minus sign means 0, not the number without its sign.
		if ( '' === $value || '-' === $value[0] ) {
			return '0';
		}

		return (string) max( 0, (int) preg_replace( '/[^\d]/', '', $value ) );
	}

	/**
	 * Midnight at the start of today, in the site's timezone.
	 *
	 * @return int Timestamp.
	 */
	private static function day_start() {
		return ( new DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp();
	}

	/**
	 * How many catering orders were requested today, optionally by one customer.
	 *
	 * Cancelled and failed requests do not count, so an admin cancelling a test order
	 * frees the slot. Counted from the orders themselves, so it cannot drift.
	 *
	 * @param string $email Customer email, or '' for everyone.
	 * @param int    $stop  Stop counting at this many (all that is needed to compare).
	 * @return int
	 */
	private static function count_today( $email, $stop ) {
		$args = array(
			'limit'        => max( 1, (int) $stop ),
			'return'       => 'ids',
			'status'       => array( 'pending', 'on-hold', 'processing', 'completed', 'refunded', WQMS_Order_Status::PREPARED ),
			'date_created' => '>=' . self::day_start(),
			'meta_key'     => self::META_FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'   => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		);

		if ( '' !== $email ) {
			$args['billing_email'] = $email;
		}

		return count( wc_get_orders( $args ) );
	}

	/**
	 * The reason a catering request must be refused, or '' when it may go ahead.
	 *
	 * Three limits, each set under General Settings (0 = no limit): requests per visitor
	 * per hour, orders per customer per day, and orders per day in total. Catering test
	 * mode switches all of them off. The visitor count is bumped here, so call it once,
	 * just before the order is made.
	 *
	 * @param string $email Customer email.
	 * @return string Message for the customer, or ''.
	 */
	private static function limit_message( $email ) {
		if ( self::is_test_mode() ) {
			WQMS_Debug_Log::write( 'catering_limits_skipped', 'Catering test mode is on: no request limit was applied.' );

			return '';
		}

		// 1. Requests from one visitor in an hour (spam protection).
		$ip      = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : '';
		$key     = 'wqms_cat_' . md5( $ip . '|' . ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' ) );
		$n       = (int) get_transient( $key );
		$visitor = (int) apply_filters( 'wqms_catering_rate_limit', self::limit_setting( self::SETTING_MAX_VISITOR, self::RATE_LIMIT ) );

		if ( $visitor > 0 && $n >= $visitor ) {
			WQMS_Debug_Log::write( 'catering_limit_hit', sprintf( 'Refused: this visitor already sent %d requests this hour (limit %d).', $n, $visitor ) );

			return __( 'Too many requests. Please try again later.', 'woocommerce-square-multi-store' );
		}

		// 2. Orders from one customer today.
		$per_customer = self::limit_setting( self::SETTING_MAX_CUSTOMER, 0 );

		if ( $per_customer > 0 && self::count_today( $email, $per_customer ) >= $per_customer ) {
			WQMS_Debug_Log::write( 'catering_limit_hit', sprintf( 'Refused: this customer already has %d or more catering requests today (limit %d).', $per_customer, $per_customer ) );

			return __( 'You have reached the maximum number of catering requests for today. Please try again tomorrow, or contact us.', 'woocommerce-square-multi-store' );
		}

		// 3. Orders from everyone today.
		$per_day = self::limit_setting( self::SETTING_MAX_DAY, 0 );

		if ( $per_day > 0 && self::count_today( '', $per_day ) >= $per_day ) {
			WQMS_Debug_Log::write( 'catering_limit_hit', sprintf( 'Refused: the daily total of %d catering requests has been reached.', $per_day ) );

			return __( 'We are not taking any more catering requests today. Please try again tomorrow, or contact us.', 'woocommerce-square-multi-store' );
		}

		if ( $visitor > 0 ) {
			set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		}

		return '';
	}

	/* ---------------------------------------------------------------------
	 * The order
	 * ------------------------------------------------------------------ */

	/**
	 * Create the On Hold catering order.
	 *
	 * @param string $name  Customer name.
	 * @param string $email Customer email.
	 * @param string $phone Customer phone.
	 * @param array  $quote Result of quote().
	 * @return WC_Order|WP_Error
	 */
	private static function create_order( $name, $email, $phone, array $quote ) {
		try {
			$order = wc_create_order(
				array(
					'status'      => 'pending',
					'customer_id' => get_current_user_id(),
				)
			);

			if ( is_wp_error( $order ) ) {
				return $order;
			}

			// Set before the status changes so the default emails stay off.
			$order->update_meta_data( self::META_FLAG, 'yes' );

			/**
			 * Fires while a catering order is being made, before its first save as a catering request.
			 *
			 * A place to put extra meta on the order (for example the prepay marker and the pickup store).
			 *
			 * @param WC_Order $order Order, not yet saved as a request.
			 */
			do_action( 'wqms_catering_order_prepare', $order );

			// The customer came straight to the website: WooCommerce's Origin column reads "Unknown" for this order
			// (it is created without a checkout, so nothing recorded where the visit came from) unless told it was direct.
			$order->update_meta_data( '_wc_order_attribution_source_type', 'typein' );
			$order->update_meta_data( '_wc_order_attribution_utm_source', '(direct)' );

			$parts = preg_split( '/\s+/', trim( $name ), 2 );

			$order->set_billing_first_name( $parts[0] );
			$order->set_billing_last_name( isset( $parts[1] ) ? $parts[1] : '' );
			$order->set_billing_email( $email );
			$order->set_billing_phone( $phone );

			$products = self::get_products();

			foreach ( $quote['lines'] as $line ) {
				if ( isset( $products[ $line['id'] ] ) ) {
					$order->add_product( $products[ $line['id'] ], $line['qty'] );
				}
			}

			$order->calculate_totals();

			$reference = self::next_reference();
			$order->update_meta_data( self::META_REF, $reference );
			$order->set_created_via( 'wqms-catering' );
			$order->save();

			$order->update_status(
				'on-hold',
				sprintf(
					/* translators: %s: catering reference. */
					__( 'Catering request %s submitted through the catering form. Waiting for review.', 'woocommerce-square-multi-store' ),
					$reference
				)
			);

			/**
			 * Fires after a catering request has been saved.
			 *
			 * @param WC_Order $order Order.
			 */
			do_action( 'wqms_catering_request_created', $order );

			return $order;
		} catch ( Throwable $e ) {
			return new WP_Error( 'wqms_catering_failed', $e->getMessage() );
		}
	}

	/**
	 * The next reference number, e.g. CAT-2026-1048.
	 *
	 * The counter is bumped inside one UPDATE and read back on the same
	 * connection, so two requests at once cannot get the same number.
	 *
	 * @return string
	 */
	private static function next_reference() {
		global $wpdb;

		add_option( self::SEQUENCE_OPTION, self::SEQUENCE_START - 1, '', 'no' );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID( option_value + 1 ) WHERE option_name = %s",
				self::SEQUENCE_OPTION
			)
		);

		$number = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		wp_cache_delete( self::SEQUENCE_OPTION, 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		if ( $number < self::SEQUENCE_START ) {
			$number = self::SEQUENCE_START;
		}

		return sprintf( 'CAT-%1$s-%2$d', wp_date( 'Y' ), $number );
	}
}
