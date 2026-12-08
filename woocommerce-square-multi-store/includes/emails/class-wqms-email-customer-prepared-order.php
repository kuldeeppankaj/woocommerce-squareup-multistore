<?php
/**
 * Customer email: the order is prepared and ready to pick up.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent when an order becomes "Prepared — Ready to Pickup".
 *
 * A normal WooCommerce email, so it is switched on and off, and its subject,
 * heading and extra text are edited, under WooCommerce > Settings > Emails.
 */
class WQMS_Email_Customer_Prepared_Order extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'customer_prepared_order';
		$this->customer_email = true;
		$this->title          = __( 'Order ready for pickup', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer when their order is moved to "Prepared — Ready to Pickup".', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/customer-prepared-order.php';
		$this->template_plain = 'emails/plain/customer-prepared-order.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);

		add_action( 'woocommerce_order_status_prepared_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your {site_title} order is ready to pick up', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your order is ready to pick up', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default extra text.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'Thanks for ordering with us.', 'woocommerce-square-multi-store' );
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
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
	}

	/**
	 * The pickup store for the order, if it has one.
	 *
	 * @return array|null
	 */
	private function get_store() {
		if ( ! is_a( $this->object, 'WC_Order' ) || ! class_exists( 'WQMS_Store' ) ) {
			return null;
		}

		return WQMS_Store::get_store( (string) $this->object->get_meta( '_wqms_store_id', true ) );
	}

	/**
	 * HTML content.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'store'              => $this->get_store(),
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => false,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain-text content.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'              => $this->object,
				'store'              => $this->get_store(),
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}
}
