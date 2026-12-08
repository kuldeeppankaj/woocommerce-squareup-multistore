<?php
/**
 * Customer email: invoice and deposit request for an approved catering order.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent when a catering order moves to Pending Payment, which happens once the
 * admin has saved a store and a deposit.
 *
 * On by default: the customer is told their request is accepted and what to pay.
 * It can be switched off under WooCommerce > Settings > Emails. It is sent once per
 * order, with "Pay Now" and "Pay at Store".
 */
class WQMS_Email_Catering_Invoice extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_invoice';
		$this->customer_email = true;
		$this->title          = __( 'Catering invoice and deposit request', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Branded invoice sent to the customer when a catering order moves to Pending Payment, with the total, the upfront deposit, the remaining balance and the Pay Now and Pay at Store links. This is how the customer learns their catering request has been accepted.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-invoice.php';
		$this->template_plain = 'emails/plain/catering-invoice.php';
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
		return __( 'Your catering order {catering_reference}: payment details', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering order: payment details', 'woocommerce-square-multi-store' );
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

		if ( $this->object && '' === (string) $this->object->get_meta( WQMS_Catering_Emails::META_INVOICE_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Emails::META_INVOICE_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Catering invoice email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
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
				'data'          => WQMS_Catering_Emails::invoice_data( $this->object ),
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
				'data'          => WQMS_Catering_Emails::invoice_data( $this->object ),
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
