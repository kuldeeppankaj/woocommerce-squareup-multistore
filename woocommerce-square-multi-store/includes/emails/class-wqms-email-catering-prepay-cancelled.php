<?php
/**
 * Customer email: an unpaid catering request was cancelled automatically.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once, when a prepay catering request is cancelled because its upfront payment never arrived.
 *
 * Tells the customer nothing was charged, why the request was cancelled, and how to ask again. Sent only for a
 * request cancelled by the unpaid-order check (`_wqms_prepay_expired`), never for any other cancellation.
 * On by default; switch it off or edit it under WooCommerce > Settings > Emails.
 */
class WQMS_Email_Catering_Prepay_Cancelled extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_prepay_cancelled';
		$this->customer_email = true;
		$this->title          = __( 'Catering request cancelled (upfront payment not received)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer once when a catering request is cancelled automatically because the upfront payment was not made in time. It says nothing was charged and how to place a new request.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-prepay-cancelled.php';
		$this->template_plain = 'emails/plain/catering-prepay-cancelled.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}'       => '',
			'{catering_reference}' => '',
		);

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your catering request {catering_reference} was cancelled', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering request was cancelled', 'woocommerce-square-multi-store' );
	}

	/**
	 * Send the email, once, for a request that expired unpaid.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|bool $order    Order.
	 * @return void
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                               = $order;
			$this->recipient                            = $order->get_billing_email();
			$this->placeholders['{order_number}']       = $order->get_order_number();
			$this->placeholders['{catering_reference}'] = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		}

		if (
			$this->object
			&& '' !== (string) $this->object->get_meta( WQMS_Catering_Prepay::META_EXPIRED, true )
			&& '' === (string) $this->object->get_meta( WQMS_Catering_Prepay::META_CANCELLED_SENT, true )
			&& $this->is_enabled()
			&& $this->get_recipient()
		) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Prepay::META_CANCELLED_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Request cancelled email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show: the usual order data, the pickup store and how long the request waited.
	 *
	 * @return array
	 */
	private function template_data() {
		$data     = WQMS_Catering_Emails::invoice_data( $this->object );
		$store_id = (string) $this->object->get_meta( '_wqms_store_id', true );
		$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;
		$minutes  = WQMS_Catering_Prepay::cancel_minutes();

		$data['store_name'] = is_array( $store ) ? (string) $store['name'] : '';
		$data['waited']     = $minutes > 0 ? human_time_diff( 0, $minutes * MINUTE_IN_SECONDS ) : '';
		$data['upfront']    = (float) $data['due_now'];
		$data['order_url']  = home_url( '/' );

		return $data;
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'         => $this->object,
				'data'          => $this->template_data(),
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain text body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'         => $this->object,
				'data'          => $this->template_data(),
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
