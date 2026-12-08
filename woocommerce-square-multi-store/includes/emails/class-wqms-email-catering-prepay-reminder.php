<?php
/**
 * Customer email: a catering order is waiting for its upfront payment.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once, some time after a customer reached the pay page of a prepay catering order without paying.
 * It carries their pay link and, when automatic cancelling is on, the time the request will be cancelled.
 *
 * On by default (switch it off, or edit it, under WooCommerce > Settings > Emails). The delay is the
 * "Unpaid order reminder" setting of the prepay flow. Sent at most once per order.
 */
class WQMS_Email_Catering_Prepay_Reminder extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_prepay_reminder';
		$this->customer_email = true;
		$this->title          = __( 'Catering order: upfront payment reminder', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer once when they started a catering order but have not paid the upfront payment, with their pay link and the time the request will be cancelled. The delay is set in the prepay flow settings.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-prepay-reminder.php';
		$this->template_plain = 'emails/plain/catering-prepay-reminder.php';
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
		return __( 'Complete your catering order {catering_reference}: upfront payment needed', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering order is waiting for its upfront payment', 'woocommerce-square-multi-store' );
	}

	/**
	 * Send the email, once.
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

		if ( $this->object && 'pending' === $this->object->get_status() && '' === (string) $this->object->get_meta( WQMS_Catering_Prepay::META_REMINDED, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Prepay::META_REMINDED, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Payment reminder email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show: the usual order data, the pickup store and the cancel time.
	 *
	 * @return array
	 */
	private function template_data() {
		$data     = WQMS_Catering_Emails::invoice_data( $this->object );
		$store_id = (string) $this->object->get_meta( '_wqms_store_id', true );
		$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;

		$data['store_name'] = is_array( $store ) ? (string) $store['name'] : '';
		$data['deadline']   = WQMS_Catering_Prepay::deadline_text( $this->object );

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
