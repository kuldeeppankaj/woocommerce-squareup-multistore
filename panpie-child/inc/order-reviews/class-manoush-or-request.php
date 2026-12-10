<?php
/**
 * Order Reviews: asking for the review.
 *
 * When an order becomes Picked Up (WooCommerce "completed"), a single email is scheduled
 * through Action Scheduler (WooCommerce's own queue) after the delay set in Review
 * Settings. Also sends the "new review" email to the store admin, and adds a manual
 * "Send review request" order action.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Request {

	const HOOK       = 'manoush_or_send_review_request';
	const GROUP      = 'manoush-order-reviews';
	const SENT_META  = '_manoush_review_request_sent';
	const ORDER_ACTION = 'manoush_or_send_request';

	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_emails' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'schedule' ), 20 );
		add_action( self::HOOK, array( __CLASS__, 'send_scheduled' ) );
		add_action( 'manoush_or_review_created', array( __CLASS__, 'notify_admin' ), 10, 2 );

		// Manual button on the order screen.
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ), 10, 2 );
		add_action( 'woocommerce_order_action_' . self::ORDER_ACTION, array( __CLASS__, 'order_action_send' ) );
	}

	/* -------------------------------------------------------------- URLs */

	/**
	 * Link in the email: the order's own thank-you page with the review form on it (see Manoush_OR_Link). The order key in the
	 * link is the proof that the order is theirs, the same way WooCommerce protects its own guest order links, so nobody is asked
	 * to log in.
	 *
	 * @param WC_Order $order  Order.
	 * @param int      $rating Star to pre-select (the stars in the email), 0 for none.
	 * @return string
	 */
	public static function review_url( $order, $rating = 0 ) {
		return apply_filters( 'manoush_or_review_url', Manoush_OR_Link::url( $order, $rating ), $order, $rating );
	}

	/* ---------------------------------------------------------- Scheduling */

	/**
	 * Order just became Picked Up: queue the request email.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function schedule( $order_id ) {
		if ( 'yes' !== Manoush_OR_Settings::get( 'send_requests' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || ! self::is_eligible( $order ) ) {
			return;
		}

		$delay = (int) Manoush_OR_Settings::get( 'delay_hours' ) * HOUR_IN_SECONDS;
		$args  = array( (int) $order_id );

		if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( self::HOOK, $args, self::GROUP ) ) {
			return;
		}

		if ( 0 === $delay && function_exists( 'as_enqueue_async_action' ) ) {
			// "0 hours" means straight away. An async action runs as soon as this request ends (Action Scheduler starts it
			// at once), so the email goes within seconds, and marking an order Picked Up still never waits on an email server.
			as_enqueue_async_action( self::HOOK, $args, self::GROUP );
		} elseif ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + max( 30, $delay ), self::HOOK, $args, self::GROUP );
		} else {
			wp_schedule_single_event( time() + max( 30, $delay ), self::HOOK, $args );
		}
	}

	/**
	 * Queue callback. Everything is re-checked, because the order may have changed during the wait.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function send_scheduled( $order_id ) {
		if ( 'yes' !== Manoush_OR_Settings::get( 'send_requests' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || ! self::is_eligible( $order ) ) {
			return;
		}

		self::send( $order );
	}

	/**
	 * Whether an order should be asked for a review now.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_eligible( $order ) {
		if ( ! Manoush_OR_Review::can_review( $order ) ) {
			return false; // Not picked up, or already reviewed.
		}

		if ( $order->get_meta( self::SENT_META ) ) {
			return false; // Already asked once.
		}

		if ( ! is_email( $order->get_billing_email() ) ) {
			return false;
		}

		if ( 'catering' === Manoush_OR_Review::order_type( $order ) && 'yes' !== Manoush_OR_Settings::get( 'include_catering' ) ) {
			return false;
		}

		// Skip old orders swept to Picked Up in bulk. The reference moment is the catering pickup time when
		// the order has one (catering is booked weeks ahead, so its placed date says nothing about how recent
		// the event was), otherwise the day the order was placed.
		$reference = (int) $order->get_meta( '_wqms_pickup_at' );
		if ( $reference <= 0 ) {
			$placed    = $order->get_date_created();
			$reference = $placed ? $placed->getTimestamp() : 0;
		}

		if ( $reference > 0 && ( time() - $reference ) > (int) Manoush_OR_Settings::get( 'max_age_days' ) * DAY_IN_SECONDS ) {
			return false;
		}

		return true;
	}

	/**
	 * Send the request email now and record it.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function send( $order ) {
		$emails = WC()->mailer()->get_emails();
		$email  = isset( $emails['Manoush_OR_Email_Request'] ) ? $emails['Manoush_OR_Email_Request'] : null;

		if ( ! $email ) {
			return false;
		}

		$sent = $email->trigger( $order->get_id(), $order );

		if ( $sent ) {
			$order->update_meta_data( self::SENT_META, time() );
			$order->add_order_note( __( 'Review request email sent to the customer.', 'panpie' ) );
			$order->save();
		}

		return (bool) $sent;
	}

	/* --------------------------------------------------------------- Admin */

	/**
	 * Tell the store admin a review is waiting.
	 *
	 * @param int      $review_id Review ID.
	 * @param WC_Order $order     Order.
	 */
	public static function notify_admin( $review_id, $order ) {
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['Manoush_OR_Email_Admin'] ) ) {
			$emails['Manoush_OR_Email_Admin']->trigger( $review_id, $order );
		}
	}

	public static function order_actions( $actions, $order = null ) {
		if ( $order instanceof WC_Order && $order->has_status( 'completed' ) && Manoush_OR_Review::can_review( $order ) ) {
			$actions[ self::ORDER_ACTION ] = __( 'Send review request to customer', 'panpie' );
		}

		return $actions;
	}

	/** Manual send ignores the delay, the age limit and "already sent". */
	public static function order_action_send( $order ) {
		if ( ! $order instanceof WC_Order || ! Manoush_OR_Review::can_review( $order ) ) {
			return;
		}

		if ( ! is_email( $order->get_billing_email() ) ) {
			$order->add_order_note( __( 'Review request not sent: the order has no valid billing email.', 'panpie' ) );
			return;
		}

		if ( ! self::send( $order ) ) {
			$order->add_order_note( __( 'Review request could not be sent. Check that the "Order review request" email is enabled under WooCommerce > Settings > Emails.', 'panpie' ) );
		}
	}

	/* -------------------------------------------------------------- Emails */

	public static function register_emails( $emails ) {
		require_once MANOUSH_OR_DIR . 'emails/class-manoush-or-email-request.php';
		require_once MANOUSH_OR_DIR . 'emails/class-manoush-or-email-admin.php';

		$emails['Manoush_OR_Email_Request'] = new Manoush_OR_Email_Request();
		$emails['Manoush_OR_Email_Admin']   = new Manoush_OR_Email_Admin();

		return $emails;
	}
}
