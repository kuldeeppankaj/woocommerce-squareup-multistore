<?php
/**
 * Order Reviews: the compact review form and the pop-up that carries it.
 *
 * One small form (stars first, comment optional) that fits on one screen without scrolling. It is the same markup wherever
 * it appears: in the pop-up opened from "Rate Your Order" in the My Account orders list, and (next phases) inline on the
 * thank-you page and the order page. It is sent by AJAX and answers in place, so nobody is taken to another page; without
 * JavaScript it posts to the standalone review page, which handles it exactly as before.
 *
 * Who may review is decided by Manoush_OR_Form::resolve_access() (the order key for guests, ownership for a signed-in
 * customer), and every other protection (form token, speed check, spam trap, attempts per order, one review per order,
 * moderation) is the one the standalone page already uses: this class adds no new way to create a review.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Compact {

	public static function init() {
		add_action( 'wp_ajax_manoush_or_form', array( __CLASS__, 'ajax_form' ) );
		add_action( 'wp_ajax_nopriv_manoush_or_form', array( __CLASS__, 'ajax_form' ) );
		add_action( 'wp_ajax_manoush_or_submit', array( __CLASS__, 'ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_manoush_or_submit', array( __CLASS__, 'ajax_submit' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/* ------------------------------------------------------------- Assets */

	public static function enqueue() {
		$on_account = function_exists( 'is_account_page' ) && is_account_page();
		$on_thanks  = function_exists( 'is_order_received_page' ) && is_order_received_page();

		if ( ! $on_account && ! $on_thanks ) {
			return;
		}

		$base = get_stylesheet_directory_uri() . '/inc/order-reviews/assets/';
		$dir  = MANOUSH_OR_DIR . 'assets/';

		wp_enqueue_style( 'manoush-or-compact', $base . 'review-compact.css', array(), filemtime( $dir . 'review-compact.css' ) );
		wp_enqueue_script( 'manoush-or-compact', $base . 'review-compact.js', array(), filemtime( $dir . 'review-compact.js' ), true );
		wp_localize_script(
			'manoush-or-compact',
			'manoushReview',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'title'    => __( 'Rate your order', 'panpie' ),
					'close'    => __( 'Close', 'panpie' ),
					'loading'  => __( 'Loading…', 'panpie' ),
					'sending'  => __( 'Sending…', 'panpie' ),
					'failed'   => __( 'Something went wrong. Please try again.', 'panpie' ),
					'noStars'  => __( 'Please choose a star rating.', 'panpie' ),
					'reviewed' => __( 'Reviewed', 'panpie' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------- Markup */

	/**
	 * Order and items in one short line: "Order #8197 · BBQ Meatlovers and 1 more item".
	 *
	 * @param WC_Order $order Order.
	 * @return string HTML, escaped.
	 */
	private static function order_line( $order ) {
		$names = array();
		foreach ( $order->get_items() as $item ) {
			$names[] = $item->get_name();
		}

		$shown = array_slice( $names, 0, 2 );
		$more  = count( $names ) - count( $shown );
		$items = implode( ', ', $shown );

		if ( $more > 0 ) {
			/* translators: %d: number of other items. */
			$items .= sprintf( _n( ' and %d more item', ' and %d more items', $more, 'panpie' ), $more );
		}

		/* translators: %s: order number. */
		$line = esc_html( sprintf( __( 'Order #%s', 'panpie' ), $order->get_order_number() ) );

		if ( function_exists( 'manoush_cat_tag' ) ) {
			$line .= manoush_cat_tag( $order );
		}

		if ( '' !== $items ) {
			$line .= ' <span class="mor-c__dot" aria-hidden="true">&middot;</span> ' . esc_html( $items );
		}

		return $line;
	}

	/** The star icon (same shape as the standalone page, so the two look alike). */
	private static function star_svg() {
		return '<svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true" focusable="false"><path d="M12 2.8l2.8 5.9 6.4.9-4.7 4.5 1.2 6.4L12 17.4l-5.7 3.1 1.2-6.4-4.7-4.5 6.4-.9z" stroke-width="1.7" stroke-linejoin="round"/></svg>';
	}

	/**
	 * The form, ready to put in a pop-up or on a page.
	 *
	 * @param WC_Order $order Order to review (the caller has already checked access and that it can be reviewed).
	 * @param string   $key   The order key when access came from a link; '' for a signed-in owner.
	 * @return string HTML, escaped.
	 */
	public static function form_html( $order, $key = '' ) {
		$uid      = 'mor-c-' . (int) $order->get_id() . '-' . wp_rand( 100, 999 );
		$fallback = Manoush_OR_Form::review_url( $order, '' !== $key );

		ob_start();
		?>
		<div class="mor-c" data-mor-host>
			<form class="mor-c__form" data-mor-form method="post" action="<?php echo esc_url( $fallback ); ?>" novalidate>
				<h2 class="mor-c__title" tabindex="-1"><?php esc_html_e( 'How was your order?', 'panpie' ); ?></h2>
				<p class="mor-c__order"><?php echo self::order_line( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></p>

				<fieldset class="mor-c__rating">
					<legend class="mor-c__sr"><?php esc_html_e( 'How would you rate your order?', 'panpie' ); ?></legend>
					<div class="mor-c__stars">
						<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
							<input type="radio" id="<?php echo esc_attr( $uid . '-' . $i ); ?>" name="<?php echo esc_attr( Manoush_OR_Form::FIELD_RATING ); ?>" value="<?php echo esc_attr( $i ); ?>" data-label="<?php echo esc_attr( Manoush_OR_Review::rating_label( $i ) ); ?>">
							<label for="<?php echo esc_attr( $uid . '-' . $i ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ _n( '%d star', '%d stars', $i, 'panpie' ), $i ) ); ?>">
								<?php echo self::star_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
								<span class="mor-c__sr"><?php echo esc_html( sprintf( /* translators: %d: stars. */ _n( '%d star', '%d stars', $i, 'panpie' ), $i ) ); ?></span>
							</label>
						<?php endfor; ?>
					</div>
					<p class="mor-c__hint" data-mor-hint aria-live="polite">&nbsp;</p>
				</fieldset>

				<p class="mor-c__field">
					<label for="<?php echo esc_attr( $uid . '-text' ); ?>" class="mor-c__sr"><?php esc_html_e( 'Tell us more (optional)', 'panpie' ); ?></label>
					<textarea id="<?php echo esc_attr( $uid . '-text' ); ?>" name="<?php echo esc_attr( Manoush_OR_Form::FIELD_COMMENT ); ?>" rows="3" maxlength="<?php echo esc_attr( Manoush_OR_Review::MAX_COMMENT ); ?>" placeholder="<?php esc_attr_e( 'Tell us more (optional): what did you enjoy? Anything we could do better?', 'panpie' ); ?>"></textarea>
					<span class="mor-c__count" data-mor-count data-max="<?php echo esc_attr( Manoush_OR_Review::MAX_COMMENT ); ?>" aria-hidden="true"></span>
				</p>

				<div class="mor-c__trap" aria-hidden="true">
					<label for="<?php echo esc_attr( $uid . '-web' ); ?>"><?php esc_html_e( 'Leave this field empty', 'panpie' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $uid . '-web' ); ?>" name="<?php echo esc_attr( Manoush_OR_Form::FIELD_TRAP ); ?>" value="" tabindex="-1" autocomplete="off">
				</div>

				<input type="hidden" name="manoush_order" value="<?php echo esc_attr( $order->get_id() ); ?>">
				<?php if ( '' !== $key ) : ?>
					<input type="hidden" name="manoush_key" value="<?php echo esc_attr( $key ); ?>">
				<?php endif; ?>
				<input type="hidden" name="<?php echo esc_attr( Manoush_OR_Form::FIELD_TS ); ?>" value="<?php echo esc_attr( Manoush_OR_Form::ts_value( $order ) ); ?>">
				<input type="hidden" name="manoush_or_nonce" value="<?php echo esc_attr( wp_create_nonce( 'manoush_or_submit_' . $order->get_id() ) ); ?>">

				<p class="mor-c__error" data-mor-error role="alert" hidden></p>

				<button type="submit" name="manoush_or_submit" value="1" class="mor-c__submit" data-mor-submit><?php esc_html_e( 'Submit review', 'panpie' ); ?></button>

				<p class="mor-c__note"><?php esc_html_e( 'Our team checks reviews before they appear on the website. Only your first name and last initial are shown.', 'panpie' ); ?></p>
			</form>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * What replaces the form once the order has a review.
	 *
	 * @param WC_Order     $order    Order.
	 * @param WP_Post|null $review   The review; null when only the rating just sent is known (a spam-trap submit).
	 * @param bool         $just_now True straight after submitting, false when the order was reviewed earlier.
	 * @param int          $rating   Rating to show when there is no review post.
	 * @return string HTML, escaped.
	 */
	public static function done_html( $order, $review, $just_now, $rating = 0 ) {
		$rating  = $review ? (int) get_post_meta( $review->ID, '_rating', true ) : (int) $rating;
		$text    = $review ? trim( (string) $review->post_content ) : '';
		$pending = ! $review || Manoush_OR_Review::STATUS_PENDING === $review->post_status;

		ob_start();
		?>
		<div class="mor-c mor-c--done" data-mor-host data-rating="<?php echo esc_attr( $rating ); ?>" role="status">
			<span class="mor-c__badge" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="30" height="30" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</span>
			<h2 class="mor-c__title" tabindex="-1">
				<?php echo $just_now ? esc_html__( 'Thank you for your review!', 'panpie' ) : esc_html__( 'You have already reviewed this order', 'panpie' ); ?>
			</h2>
			<p class="mor-c__stars-static" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>"><?php echo esc_html( Manoush_OR_Review::stars( $rating ) ); ?></p>
			<?php if ( '' !== $text ) : ?>
				<p class="mor-c__quote"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
			<?php if ( $pending ) : ?>
				<p class="mor-c__note"><?php esc_html_e( 'It will appear on our website once our team has approved it.', 'panpie' ); ?></p>
			<?php endif; ?>
			<button type="button" class="mor-c__submit mor-c__done-btn" data-mor-close><?php esc_html_e( 'Done', 'panpie' ); ?></button>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * "Reviewed" chip for the orders list, in place of the Rate Your Order button, once an order has a review.
	 *
	 * @param WC_Order $order Order.
	 * @return string HTML, escaped; empty when the order has no review.
	 */
	public static function reviewed_chip( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( 'completed' ) ) {
			return '';
		}

		$review = Manoush_OR_Review::get_for_order( $order );
		if ( ! $review ) {
			return '';
		}

		$rating = (int) get_post_meta( $review->ID, '_rating', true );

		return sprintf(
			'<span class="mor-c-chip" title="%1$s"><span aria-hidden="true">%2$s</span> %3$s</span>',
			esc_attr( sprintf( /* translators: %d: stars. */ __( 'You rated this order %d out of 5', 'panpie' ), $rating ) ),
			esc_html( Manoush_OR_Review::stars( $rating ) ),
			esc_html__( 'Reviewed', 'panpie' )
		);
	}

	/* --------------------------------------------------------------- AJAX */

	/** The form (or "already reviewed") for an order, as HTML for the pop-up. */
	public static function ajax_form() {
		// The order and key come as plain posted fields here (no form token yet: this is what hands one out).
		$order_id = isset( $_POST['order'] ) ? absint( $_POST['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$key      = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$access   = Manoush_OR_Form::resolve_access( $order_id, $key );
		$order    = $access['order'];

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'This review link is not valid. Please sign in and rate your order from My Account.', 'panpie' ) ) );
		}

		$existing = Manoush_OR_Review::get_for_order( $order );
		if ( $existing ) {
			wp_send_json_success( array( 'state' => 'done', 'html' => self::done_html( $order, $existing, false ), 'rating' => (int) get_post_meta( $existing->ID, '_rating', true ) ) );
		}

		if ( ! $order->has_status( 'completed' ) ) {
			wp_send_json_error( array( 'message' => __( 'You can rate your order once it has been picked up.', 'panpie' ) ) );
		}

		wp_send_json_success( array( 'state' => 'form', 'html' => self::form_html( $order, $access['key'] ) ) );
	}

	/** Save a review sent from the pop-up or an inline form. */
	public static function ajax_submit() {
		$request = Manoush_OR_Form::read_request( true );
		$result  = Manoush_OR_Form::process_submission( $request );

		if ( empty( $result['done'] ) ) {
			$message = ! empty( $result['errors'] ) ? $result['errors'][0] : __( 'Something went wrong. Please try again.', 'panpie' );
			wp_send_json_error( array( 'message' => $message ) );
		}

		$order = $result['order'];
		// The order was just saved with the pointer to its review; read it fresh.
		$order  = wc_get_order( $order->get_id() );
		$review = $order ? Manoush_OR_Review::get_for_order( $order ) : null;

		wp_send_json_success(
			array(
				'state'  => 'done',
				'rating' => $review ? (int) get_post_meta( $review->ID, '_rating', true ) : (int) $request['rating'],
				'html'   => self::done_html( $order, $review, true, (int) $request['rating'] ),
			)
		);
	}
}
