<?php
/**
 * Customer email: acknowledgement of a catering request.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * A short thank-you, the reference number and what happens next. HTML in the same
 * simple look as the admin's new-request email, with a plain text version.
 */
class WQMS_Email_Catering_Ack extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_ack';
		$this->customer_email = true;
		$this->title          = __( 'Catering request received', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer straight after they submit the catering form: a thank-you and their catering reference.', 'woocommerce-square-multi-store' );
		$this->template_plain = 'emails/plain/catering-ack.php';
		$this->template_html  = 'emails/catering-ack.php';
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
		return __( 'We have received your catering request {catering_reference}', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Thank you for your catering request', 'woocommerce-square-multi-store' );
	}

	/**
	 * Send the email.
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
			$this->object                                   = $order;
			$this->recipient                                = $order->get_billing_email();
			$this->placeholders['{order_number}']           = $order->get_order_number();
			$this->placeholders['{catering_reference}']     = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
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
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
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
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
