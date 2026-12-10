<?php
/**
 * Order Reviews: the link in the review email, and the page it opens.
 *
 * The email's "Rate Your Order" button (and each of its five stars) opens the order's own thank-you page (Order Received) with the
 * review form on it. Nobody is asked to log in or to confirm their email: the order key in the link is the proof (the same one
 * WooCommerce itself accepts for a guest's order page), and the marker "mor=1" says the link comes from the review email.
 *
 * What that proof is allowed to open is deliberately small. Only for an order that is Picked Up (completed), and only the
 * review view: the form (or the customer's own review), the order number and the items. Never the email address, phone, billing
 * details, totals or payment method; those stay behind WooCommerce's normal login / email check ("View your order" leads there).
 * A signed-in owner who clicks the link sees the full thank-you page instead, because they have passed that check anyway.
 *
 * Opening the page must not change anything: a star in the email only pre-selects that star; the review is saved when the
 * customer presses Submit, so mail scanners and link previews cannot create reviews.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Link {

	const PARAM  = 'mor';     // Marker added to the Order Received address: ?mor=1
	const RATING = 'rating';  // Optional star pre-selected by the email: ?rating=4

	/** @var array|null Cart session values saved before WooCommerce empties the cart on the thank-you page. */
	private static $saved_cart = null;

	public static function init() {
		// Remove the login prompt and the email check for a review link (and only for one).
		add_filter( 'woocommerce_order_received_verify_known_shoppers', array( __CLASS__, 'filter_known_shoppers' ) );
		add_filter( 'woocommerce_order_email_verification_required', array( __CLASS__, 'filter_email_check' ), 10, 3 );

		// WooCommerce empties the cart whenever the thank-you page is opened. A customer who comes back from the email while
		// shopping again must not lose their cart.
		add_filter( 'woocommerce_thankyou_order_id', array( __CLASS__, 'save_cart' ), 1 );
		add_action( 'wp', array( __CLASS__, 'robots_and_cache' ) );

		// Someone opening the email has usually not picked a pickup store in this browser: the store pop-up must not cover the review.
		add_action( 'wp_head', array( __CLASS__, 'hold_store_prompt' ), 1 );
	}

	/* -------------------------------------------------------------- URLs */

	/**
	 * The address the email opens: the order's thank-you page, at the review form.
	 *
	 * @param WC_Order $order  Order.
	 * @param int      $rating Star to pre-select (1 to 5), 0 for none.
	 * @return string
	 */
	public static function url( $order, $rating = 0 ) {
		$args = array( self::PARAM => 1 );
		$rating = (int) $rating;

		if ( $rating >= 1 && $rating <= 5 ) {
			$args[ self::RATING ] = $rating;
		}

		return add_query_arg( $args, $order->get_checkout_order_received_url() ) . '#review';
	}

	/* ------------------------------------------------------- Recognising it */

	/**
	 * The order this request is a valid review link for, or null. Valid means: it is the Order Received page, the marker is
	 * there, the order key matches, and the order is Picked Up.
	 *
	 * @param WC_Order|null $order An order already loaded by the caller (it is checked against the request all the same).
	 * @return WC_Order|null
	 */
	public static function request_order( $order = null ) {
		if ( ! isset( $_GET[ self::PARAM ] ) || '1' !== (string) $_GET[ self::PARAM ] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return null;
		}

		$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		if ( '' === $key ) {
			return null;
		}

		if ( ! $order instanceof WC_Order ) {
			$order_id = absint( get_query_var( 'order-received' ) );
			$order    = $order_id ? wc_get_order( $order_id ) : null;
		}

		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			return null;
		}

		if ( ! hash_equals( (string) $order->get_order_key(), $key ) || ! $order->has_status( 'completed' ) ) {
			return null;
		}

		return $order;
	}

	/** Is the visitor the signed-in owner of the order? */
	private static function is_owner( $order ) {
		return is_user_logged_in() && $order->get_customer_id() && (int) $order->get_customer_id() === get_current_user_id();
	}

	/**
	 * Should the thank-you template show only the review view (and nothing else about the order)?
	 * True for a valid review link when the visitor is not the signed-in owner.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_limited_view( $order ) {
		$valid = self::request_order( $order );

		return $valid && (int) $valid->get_id() === (int) $order->get_id() && ! self::is_owner( $valid );
	}

	/* ------------------------------------------------- WooCommerce's checks */

	/** "Please log in to view this order" is skipped for a valid review link. */
	public static function filter_known_shoppers( $verify ) {
		return self::request_order() ? false : $verify;
	}

	/** The guest email check is skipped for a valid review link, for this order only. */
	public static function filter_email_check( $required, $order = null, $context = '' ) {
		if ( 'order-received' !== $context || ! $order instanceof WC_Order ) {
			return $required;
		}

		$valid = self::request_order();

		return ( $valid && (int) $valid->get_id() === (int) $order->get_id() ) ? false : $required;
	}

	/* -------------------------------------------------------------- Cart */

	/** Called before WooCommerce empties the cart; keeps what the customer had. */
	public static function save_cart( $order_id ) {
		if ( self::request_order() && function_exists( 'WC' ) && WC()->session ) {
			self::$saved_cart = array();

			foreach ( array( 'cart', 'applied_coupons', 'removed_cart_contents' ) as $name ) {
				self::$saved_cart[ $name ] = WC()->session->get( $name );
			}
		}

		return $order_id;
	}

	/** Puts the cart back after WooCommerce emptied it. Called by the review view. */
	public static function restore_cart() {
		if ( null === self::$saved_cart || ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart ) {
			return;
		}

		$had_items = ! empty( self::$saved_cart['cart'] );

		if ( $had_items ) {
			foreach ( self::$saved_cart as $name => $value ) {
				WC()->session->set( $name, $value );
			}

			WC()->cart->get_cart_from_session();
			WC()->cart->set_session();
		}

		self::$saved_cart = null;
	}

	/* ------------------------------------------------------------ Page rules */

	/** The review view holds a private order link and a form token: never cached, never indexed, key not passed on. */
	public static function robots_and_cache() {
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! self::request_order() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();
		header( 'Referrer-Policy: same-origin' );
	}

	/**
	 * The store pop-up (woocommerce-square-multi-store) opens by itself when no store is chosen yet. On a review page that would
	 * sit on top of the form, and a review has nothing to do with a pickup store. The plugin already honours a "choose later" flag
	 * in sessionStorage; this sets it for the page load only (it is cleared again once the page has loaded, unless it was already
	 * there), so the rest of the visit behaves as before. The plugin is not touched.
	 */
	public static function hold_store_prompt() {
		$review_view = function_exists( 'is_order_received_page' ) && is_order_received_page() && self::request_order();

		if ( ! $review_view && ! Manoush_OR_Form::is_form_page() ) {
			return;
		}

		echo "<script>(function(){var k='wqmsStorePromptDeferred',had=false;try{had=window.sessionStorage.getItem(k)==='1';if(!had){window.sessionStorage.setItem(k,'1');window.addEventListener('load',function(){try{window.sessionStorage.removeItem(k);}catch(e){}});}}catch(e){}})();</script>
"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed script.
	}

	/* ------------------------------------------------------------- Rendering */

	/**
	 * The limited review view, printed by thankyou.php in place of the full page.
	 *
	 * @param WC_Order $order Order.
	 * @return string HTML, escaped.
	 */
	public static function limited_html( $order ) {
		$is_registered = (bool) $order->get_customer_id();
		$details_url   = $is_registered ? $order->get_view_order_url() : $order->get_checkout_order_received_url();

		ob_start();
		?>
		<div class="manoush-thankyou-wrapper">
			<div class="manoush-thankyou mor-limited">
				<?php echo Manoush_OR_Compact::inline( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<p class="mor-limited__more">
					<a href="<?php echo esc_url( $details_url ); ?>"><?php esc_html_e( 'View your order details', 'panpie' ); ?></a>
				</p>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}
}
