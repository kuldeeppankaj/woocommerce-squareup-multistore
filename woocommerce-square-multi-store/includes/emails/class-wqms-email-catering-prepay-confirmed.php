<?php
/**
 * Customer email: the upfront payment was received and the catering order is confirmed.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once, when a prepay catering order moves to Preparing because its upfront payment arrived.
 *
 * It tells the customer where the order stands: confirmed, what was paid and what is left, which store is
 * preparing it, and what happens next (an email when it is ready, the balance paid at the store or online).
 * It carries the invoice PDF and, while a balance is owed, an optional "Pay remaining online" link.
 *
 * In the original approval journey the invoice sent at approval plays this part, so this email is for
 * prepay orders only. On by default; switch it off or edit it under WooCommerce > Settings > Emails.
 */
class WQMS_Email_Catering_Prepay_Confirmed extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_prepay_confirmed';
		$this->customer_email = true;
		$this->title          = __( 'Catering order confirmed (upfront payment received)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer once, straight after they pay the upfront payment on the website. It says the order is confirmed and being prepared, what was paid and what is left, the pickup store, and what happens next, with a link to the invoice PDF and to pay the remaining balance online.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-prepay-confirmed.php';
		$this->template_plain = 'emails/plain/catering-prepay-confirmed.php';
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
		return __( 'Your catering order {catering_reference} is confirmed', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering order is confirmed', 'woocommerce-square-multi-store' );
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

		if ( $this->object && '' === (string) $this->object->get_meta( WQMS_Catering_Prepay::META_CONFIRMED_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Prepay::META_CONFIRMED_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Order confirmed email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show: the usual order data plus where the order stands now.
	 *
	 * @return array
	 */
	private function template_data() {
		$data = WQMS_Catering_Emails::invoice_data( $this->object );

		$data['status_label'] = WQMS_Catering_Prepay::customer_status_label( $this->object );
		$data['awaiting']     = WQMS_Catering_Prepay::is_awaiting_store( $this->object );
		$data['upfront_paid'] = WQMS_Catering_Payment::paid_total( $this->object );
		$data['balance']      = WQMS_Catering_Payment::remaining( $this->object );
		$data['paid_on']      = '';
		$data['paid_via']     = '';

		foreach ( WQMS_Catering_Payment::payments( $this->object ) as $row ) {
			if ( isset( $row['status'], $row['time'] ) && 'completed' === $row['status'] ) {
				$data['paid_on']       = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row['time'] );
				$data['paid_via']      = WQMS_Catering_Payment::method_label( isset( $row['method'] ) ? $row['method'] : '' );
				break;
			}
		}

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
