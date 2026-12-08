<?php
/**
 * Admin email: a new catering request.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Tells the admin a catering request needs reviewing, with a button to the order.
 */
class WQMS_Email_Catering_Admin extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_admin';
		$this->title          = __( 'New catering request', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the admin when a customer submits the catering form.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-admin.php';
		$this->template_plain = 'emails/plain/catering-admin.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}'       => '',
			'{catering_reference}' => '',
		);

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'New catering request {catering_reference}', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New catering request', 'woocommerce-square-multi-store' );
	}

	/**
	 * Settings, with a recipient like WooCommerce's own admin emails.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();

		$fields = array(
			'recipient' => array(
				'title'       => __( 'Recipient(s)', 'woocommerce-square-multi-store' ),
				'type'        => 'text',
				'description' => sprintf(
					/* translators: %s: admin email. */
					__( 'Enter recipients (comma separated) for this email. Defaults to %s.', 'woocommerce-square-multi-store' ),
					'<code>' . esc_html( get_option( 'admin_email' ) ) . '</code>'
				),
				'placeholder' => '',
				'default'     => '',
				'desc_tip'    => true,
			),
		);

		$this->form_fields = array_merge( array_slice( $this->form_fields, 0, 1, true ), $fields, array_slice( $this->form_fields, 1, null, true ) );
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
			$this->object                               = $order;
			$this->placeholders['{order_number}']       = $order->get_order_number();
			$this->placeholders['{catering_reference}'] = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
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
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
