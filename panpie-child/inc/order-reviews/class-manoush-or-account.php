<?php
/**
 * Order Reviews: the prompt inside My Account and on the Order Received page.
 *
 *   - A "Rate Your Order" button in the My Account orders list (through WooCommerce's account actions filter).
 *   - A review card on the order page (view-order.php) and the thank-you page (thankyou.php):
 *       Picked Up, not reviewed  -> invitation with a button to the review form
 *       reviewed (any status)    -> "Thanks for your review" with the customer's own stars and text
 *   - Any other status shows nothing.
 *
 * A rejected review looks the same to the customer as an approved one, so a rejection is never revealed.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Account {

	/** Key of the extra action in the orders list. */
	const ACTION_KEY = 'manoush_rate';

	public static function init() {
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'orders_list_action' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Link to the review form for the person looking at the page: the owner is already signed in, so
	 * they need no key; a guest on the Order Received page gets the key (it is already in that page's URL).
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function review_url( $order ) {
		$is_owner = is_user_logged_in() && $order->get_customer_id() && (int) $order->get_customer_id() === get_current_user_id();
		return Manoush_OR_Form::review_url( $order, ! $is_owner );
	}

	/** "Rate Your Order" next to Pay / View, only while the order can still be reviewed. */
	public static function orders_list_action( $actions, $order ) {
		if ( $order instanceof WC_Order && Manoush_OR_Review::can_review( $order ) ) {
			$actions[ self::ACTION_KEY ] = array(
				'url'        => self::review_url( $order ),
				'name'       => __( 'Rate Your Order', 'panpie' ),
				/* translators: %s: order number. */
				'aria-label' => sprintf( __( 'Rate your order number %s', 'panpie' ), $order->get_order_number() ),
			);
		}

		return $actions;
	}

	public static function enqueue() {
		$on_account = function_exists( 'is_account_page' ) && is_account_page();
		$on_thanks  = function_exists( 'is_order_received_page' ) && is_order_received_page();

		if ( ! $on_account && ! $on_thanks ) {
			return;
		}

		$file = MANOUSH_OR_DIR . 'assets/review-card.css';
		wp_enqueue_style(
			'manoush-or-card',
			get_stylesheet_directory_uri() . '/inc/order-reviews/assets/review-card.css',
			array(),
			filemtime( $file )
		);
	}

	/**
	 * A "Rate Your Order" button for under the Billing details card on the Order Received page, the same button as in the My Account
	 * orders list and the email: only once the order is Picked Up (completed) and not reviewed yet.
	 *
	 * @param WC_Order $order Order.
	 * @return string HTML, already escaped; empty when the order cannot be reviewed.
	 */
	public static function rate_button( $order ) {
		if ( ! $order instanceof WC_Order || ! Manoush_OR_Review::can_review( $order ) ) {
			return '';
		}

		return sprintf(
			'<div class="mor-rate"><a class="mor-rate__btn" href="%1$s" aria-label="%3$s">%2$s</a></div>',
			esc_url( self::review_url( $order ) ),
			esc_html__( 'Rate Your Order', 'panpie' ),
			/* translators: %s: order number. */
			esc_attr( sprintf( __( 'Rate your order number %s', 'panpie' ), $order->get_order_number() ) )
		);
	}

	/**
	 * The review card for an order, or an empty string when there is nothing to show.
	 *
	 * @param WC_Order $order       Order.
	 * @param bool     $show_invite False to leave out the "How was your order?" invitation (a page that has its own Rate Your Order
	 *                              button); the customer's own review is still shown.
	 * @return string HTML, already escaped.
	 */
	public static function card( $order, $show_invite = true ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( 'completed' ) ) {
			return '';
		}

		$review = Manoush_OR_Review::get_for_order( $order );

		if ( ! $review && ! $show_invite ) {
			return '';
		}

		ob_start();

		if ( ! $review ) {
			?>
			<section class="mor-card mor-card--invite" aria-label="<?php esc_attr_e( 'Rate Your Order', 'panpie' ); ?>">
				<span class="mor-card__icon" aria-hidden="true">&#9733;</span>
				<div class="mor-card__text">
					<h2 class="mor-card__title"><?php esc_html_e( 'How was your order?', 'panpie' ); ?></h2>
					<p><?php esc_html_e( 'Tell us what you thought. It only takes a minute.', 'panpie' ); ?></p>
				</div>
				<a class="mor-card__btn" href="<?php echo esc_url( self::review_url( $order ) ); ?>"><?php esc_html_e( 'Rate Your Order', 'panpie' ); ?></a>
			</section>
			<?php
		} else {
			$rating  = (int) get_post_meta( $review->ID, '_rating', true );
			$pending = Manoush_OR_Review::STATUS_PENDING === $review->post_status;
			?>
			<section class="mor-card mor-card--done" aria-label="<?php esc_attr_e( 'Your review', 'panpie' ); ?>">
				<span class="mor-card__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>"><?php echo esc_html( Manoush_OR_Review::stars( $rating ) ); ?></span>
				<div class="mor-card__text">
					<h2 class="mor-card__title"><?php esc_html_e( 'Thanks for your review', 'panpie' ); ?></h2>
					<?php if ( $pending ) : ?>
						<p class="mor-card__status"><?php esc_html_e( 'Under review. It will appear on our website once our team has approved it.', 'panpie' ); ?></p>
					<?php endif; ?>
					<p class="mor-card__quote"><?php echo esc_html( $review->post_content ); ?></p>
				</div>
			</section>
			<?php
		}

		return ob_get_clean();
	}
}
