<?php
/**
 * Square webhook endpoint.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Receives and processes Square webhook notifications.
 *
 * The endpoint is publicly reachable because Square must be able to call it, so
 * authenticity rests entirely on Square's HMAC signature over the raw request
 * body, compared in constant time.
 */
class WQMS_Webhooks {

	/** Header carrying the Square signature. */
	const SIGNATURE_HEADER = 'x-square-hmacsha256-signature';

	/** How long a processed event ID is remembered, in seconds. */
	const EVENT_TTL = 604800; // 7 days.

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register the webhook route.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'wqms/v1',
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_webhook' ),
				// Square cannot authenticate as a WordPress user; the signature is
				// the authentication mechanism and is verified in the callback.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle an incoming Square webhook.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function handle_webhook( $request ) {
		$body      = $request->get_body();
		$signature = (string) $request->get_header( self::SIGNATURE_HEADER );

		if ( ! self::verify_signature( $body, $signature ) ) {
			WQMS::log( 'Rejected a Square webhook with an invalid or missing signature.', 'warning' );
			WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::IN, 'warning', 'webhook_rejected', 'A webhook was rejected: the signature was invalid or missing, or no webhook signature key is saved for the active environment.', array( 'throttle' => 300 ) );

			return new WP_REST_Response( array( 'status' => 'rejected' ), 401 );
		}

		$event = json_decode( $body, true );

		if ( ! is_array( $event ) || empty( $event['event_id'] ) || empty( $event['type'] ) ) {
			WQMS::log( 'Rejected a Square webhook with an unreadable payload.', 'warning' );
			WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::IN, 'warning', 'webhook_rejected', 'A signed webhook was rejected: its payload could not be read.', array( 'throttle' => 300 ) );

			return new WP_REST_Response( array( 'status' => 'ignored' ), 202 );
		}

		$event_id = sanitize_text_field( (string) $event['event_id'] );
		$type     = sanitize_text_field( (string) $event['type'] );

		// Idempotency: Square retries deliveries, and may deliver twice.
		if ( ! self::claim_event( $event_id ) ) {
			return new WP_REST_Response( array( 'status' => 'duplicate' ), 200 );
		}

		$merchant_id = isset( $event['merchant_id'] ) ? sanitize_text_field( (string) $event['merchant_id'] ) : '';
		$object      = isset( $event['data']['object'] ) && is_array( $event['data']['object'] ) ? $event['data']['object'] : array();

		switch ( $type ) {
			case 'payment.created':
			case 'payment.updated':
				self::handle_payment_event( $object, $merchant_id );
				break;

			case 'refund.created':
			case 'refund.updated':
				self::handle_refund_event( $object, $merchant_id );
				break;

			case 'order.created':
			case 'order.updated':
			case 'order.fulfillment.updated':
				// Queues a background read; it never changes anything inline.
				WQMS_Order_Sync::handle_order_event( $object, $merchant_id );
				break;

			case 'location.created':
			case 'location.updated':
				// The location's hours (or timezone) may have changed: stores on Square hours read it again.
				WQMS_Hours_Sync::handle_location_event( $event, $merchant_id );
				break;

			case 'oauth.authorization.revoked':
				self::handle_revocation_event( $merchant_id );
				break;

			case 'invoice.created':
			case 'invoice.published':
			case 'invoice.updated':
			case 'invoice.payment_made':
			case 'invoice.scheduled_charge_failed':
			case 'invoice.canceled':
			case 'invoice.refunded':
			case 'invoice.deleted':
				// Catering invoices: acknowledged and logged; nothing is applied to an order yet.
				WQMS_Square_Invoice::handle_event( $type, $object, $merchant_id );
				break;

			default:
				// Unhandled event types are acknowledged so Square stops retrying.
				break;
		}

		return new WP_REST_Response( array( 'status' => 'ok' ), 200 );
	}

	/**
	 * Verify the Square webhook signature.
	 *
	 * Square signs the notification URL concatenated with the raw request body.
	 *
	 * @param string $body      Raw request body.
	 * @param string $signature Signature supplied by Square.
	 * @return bool
	 */
	private static function verify_signature( $body, $signature ) {
		if ( '' === $signature ) {
			return false;
		}

		// One URL, but each Square application signs with its own key: a notification is genuine when it matches any account's.
		foreach ( WQMS_Account::webhook_keys() as $account_id => $key ) {
			$expected = base64_encode( hash_hmac( 'sha256', WQMS::webhook_url() . $body, $key, true ) );

			if ( hash_equals( $expected, $signature ) ) {
				WQMS_Account::note_webhook( $account_id );

				return true;
			}
		}

		return false;
	}

	/**
	 * The webhook events the plugin handles, with what each is for. Subscribe each Square application to these.
	 *
	 * Keep in step with the switch in handle_webhook().
	 *
	 * @return array Event type => purpose.
	 */
	public static function get_events() {
		$events = array(
			'payment.created'                => __( 'Payments', 'woocommerce-square-multi-store' ),
			'payment.updated'                => __( 'Payments', 'woocommerce-square-multi-store' ),
			'refund.created'                 => __( 'Refunds', 'woocommerce-square-multi-store' ),
			'refund.updated'                 => __( 'Refunds', 'woocommerce-square-multi-store' ),
			'order.created'                  => __( 'Order sync', 'woocommerce-square-multi-store' ),
			'order.updated'                  => __( 'Order sync', 'woocommerce-square-multi-store' ),
			'order.fulfillment.updated'      => __( 'Order sync', 'woocommerce-square-multi-store' ),
			'location.created'               => __( 'Opening hours', 'woocommerce-square-multi-store' ),
			'location.updated'               => __( 'Opening hours', 'woocommerce-square-multi-store' ),
			'oauth.authorization.revoked'    => __( 'Connection status', 'woocommerce-square-multi-store' ),
		);

		// The invoice events are only worth subscribing to while catering invoices are switched on.
		if ( WQMS_Square_Invoice::is_enabled() ) {
			$events += WQMS_Square_Invoice::webhook_events();
		}

		return $events;
	}

	/**
	 * Claim an event ID, returning false when it was already processed.
	 *
	 * @param string $event_id Square event ID.
	 * @return bool
	 */
	private static function claim_event( $event_id ) {
		$key = 'wqms_evt_' . md5( $event_id );

		if ( false !== get_transient( $key ) ) {
			return false;
		}

		set_transient( $key, time(), self::EVENT_TTL );

		return true;
	}

	/**
	 * Locate the WooCommerce order a Square payment belongs to.
	 *
	 * @param string $payment_id  Square payment ID.
	 * @param string $merchant_id Square merchant ID from the event.
	 * @return WC_Order|null
	 */
	private static function get_order_for_payment( $payment_id, $merchant_id ) {
		if ( '' === $payment_id ) {
			return null;
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'status'     => 'any',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => '_wqms_square_payment_id',
						'value'   => $payment_id,
						'compare' => '=',
					),
					// A catering order has up to two online payments.
					array(
						'key'     => '_wqms_catering_payment_id',
						'value'   => $payment_id,
						'compare' => '=',
					),
				),
			)
		);

		if ( empty( $orders ) ) {
			return null;
		}

		$order = $orders[0];

		if ( ! $order instanceof WC_Order ) {
			return null;
		}

		// An order paid in the other environment is not this event's to move.
		if ( WQMS::order_environment_mismatch( $order ) ) {
			WQMS::log( sprintf( 'Ignored a webhook for order %d: it was paid in a different Square environment.', $order->get_id() ), 'warning' );
			WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::IN, 'warning', 'webhook_ignored', sprintf( 'Ignored a webhook for order %d: it was paid in a different Square environment.', $order->get_id() ), array( 'order_id' => $order->get_id() ) );

			return null;
		}

		/*
		 * Confirm the event's seller is the one recorded on the order. A signed
		 * event from another merchant must never be able to move this order.
		 */
		$recorded_merchant = (string) $order->get_meta( '_wqms_square_merchant_id', true );

		if ( '' !== $recorded_merchant && '' !== $merchant_id && $recorded_merchant !== $merchant_id ) {
			WQMS::log( sprintf( 'Ignored a webhook for order %d: the event merchant does not match the order.', $order->get_id() ), 'warning' );
			WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_ORDER, WQMS_Sync_Log::IN, 'warning', 'webhook_ignored', sprintf( 'Ignored a webhook for order %d: the event merchant does not match the order.', $order->get_id() ), array( 'order_id' => $order->get_id() ) );

			return null;
		}

		return $order;
	}

	/**
	 * Apply a payment lifecycle event to the matching order.
	 *
	 * @param array  $payment     Square payment object.
	 * @param string $merchant_id Square merchant ID from the event.
	 * @return void
	 */
	private static function handle_payment_event( array $payment, $merchant_id ) {
		if ( empty( $payment['id'] ) ) {
			return;
		}

		$payment_id = sanitize_text_field( (string) $payment['id'] );
		$status     = isset( $payment['status'] ) ? sanitize_text_field( (string) $payment['status'] ) : '';
		$order      = self::get_order_for_payment( $payment_id, $merchant_id );

		if ( ! $order || '' === $status ) {
			return;
		}

		// Resolve a payment-log entry that could not be confirmed at the time (observation only).
		WQMS_Payment_Log::apply_webhook( $payment );

		// A catering order is paid in parts: its own list decides what a payment event means.
		if ( WQMS_Catering::is_catering_order( $order ) ) {
			WQMS_Catering_Payment::apply_webhook( $order, $payment_id, $status );

			return;
		}

		// Nothing to do when the recorded status already matches.
		if ( (string) $order->get_meta( '_wqms_payment_status', true ) === $status ) {
			return;
		}

		$order->update_meta_data( '_wqms_payment_status', $status );
		$order->save();

		if ( 'COMPLETED' === $status && ! $order->is_paid() ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: Square payment ID. */
					__( 'Square confirmed payment %s via webhook.', 'woocommerce-square-multi-store' ),
					$payment_id
				)
			);
			$order->payment_complete( $payment_id );

			WQMS::log( sprintf( 'Webhook completed payment for order %d.', $order->get_id() ), 'info' );

			return;
		}

		if ( in_array( $status, array( 'FAILED', 'CANCELED' ), true ) && ! $order->is_paid() ) {
			$order->update_status(
				'failed',
				sprintf(
					/* translators: 1: Square payment status, 2: Square payment ID. */
					__( 'Square reported the payment as %1$s via webhook (payment %2$s).', 'woocommerce-square-multi-store' ),
					$status,
					$payment_id
				)
			);

			WQMS::log( sprintf( 'Webhook marked order %d as failed (%s).', $order->get_id(), $status ), 'warning' );

			return;
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: Square payment status, 2: Square payment ID. */
				__( 'Square payment status is now %1$s (payment %2$s).', 'woocommerce-square-multi-store' ),
				$status,
				$payment_id
			)
		);
	}

	/**
	 * Record a refund lifecycle event against the matching order.
	 *
	 * Refunds are issued from WooCommerce, so this only annotates the order; it
	 * never creates a WooCommerce refund on its own.
	 *
	 * @param array  $refund      Square refund object.
	 * @param string $merchant_id Square merchant ID from the event.
	 * @return void
	 */
	private static function handle_refund_event( array $refund, $merchant_id ) {
		if ( empty( $refund['id'] ) || empty( $refund['payment_id'] ) ) {
			return;
		}

		$refund_id  = sanitize_text_field( (string) $refund['id'] );
		$status     = isset( $refund['status'] ) ? sanitize_text_field( (string) $refund['status'] ) : '';
		$payment_id = sanitize_text_field( (string) $refund['payment_id'] );
		$order      = self::get_order_for_payment( $payment_id, $merchant_id );

		if ( ! $order || '' === $status ) {
			return;
		}

		$seen = $order->get_meta( '_wqms_square_refund_status', true );
		$seen = is_array( $seen ) ? $seen : array();

		// Only note a refund whose status actually changed.
		if ( isset( $seen[ $refund_id ] ) && $seen[ $refund_id ] === $status ) {
			return;
		}

		$seen[ $refund_id ] = $status;
		$order->update_meta_data( '_wqms_square_refund_status', $seen );
		$order->save();

		$order->add_order_note(
			sprintf(
				/* translators: 1: Square refund ID, 2: Square refund status. */
				__( 'Square refund %1$s is now %2$s.', 'woocommerce-square-multi-store' ),
				$refund_id,
				$status
			)
		);
	}

	/**
	 * Handle a seller revoking this application's authorization.
	 *
	 * The store mapping and all historical order metadata are preserved; only the
	 * unusable credentials are cleared.
	 *
	 * @param string $merchant_id Square merchant ID from the event.
	 * @return void
	 */
	private static function handle_revocation_event( $merchant_id ) {
		if ( '' === $merchant_id ) {
			return;
		}

		foreach ( array( 'sandbox', 'production' ) as $environment ) {
			$store = WQMS_Store::get_store_by_merchant( $merchant_id, $environment );

			if ( $store ) {
				WQMS_OAuth::mark_revoked( $store['id'], $environment );
			}
		}
	}
}
