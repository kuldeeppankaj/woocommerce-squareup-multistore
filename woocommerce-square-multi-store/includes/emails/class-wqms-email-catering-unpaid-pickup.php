<?php
/**
 * Store and admin email: a catering order was marked Picked up in Square before its balance was paid.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Tells the store (and the admin) that a catering order was picked up while its Square invoice is still unpaid.
 *
 * The "once per order" rule is kept by WQMS_Square_Invoice (it decides when to send); this class only builds and sends.
 */
class WQMS_Email_Catering_Unpaid_Pickup extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_unpaid_pickup';
		$this->title          = __( 'Catering order picked up, balance unpaid (store)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the store and the admin when a catering order is marked Picked up in Square while its balance invoice is still unpaid.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-unpaid-pickup.php';
		$this->template_plain = 'emails/plain/catering-unpaid-pickup.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
			'{balance}'      => '',
		);

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Action Required: {balance} Outstanding on Order #{order_number}', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Payment Outstanding', 'woocommerce-square-multi-store' );
	}

	/**
	 * The store's addresses and the admin's.
	 *
	 * @param WC_Order $order Order.
	 * @return string Comma separated.
	 */
	private function recipients( WC_Order $order ) {
		$to = class_exists( 'WQMS_Notifications' ) ? WQMS_Notifications::get_recipients( (string) $order->get_meta( '_wqms_store_id', true ) ) : array();

		$to[] = get_option( 'admin_email' );

		/**
		 * Filter who is told that an order was picked up with its balance unpaid.
		 *
		 * @param array    $to    Email addresses.
		 * @param WC_Order $order Order.
		 */
		$to = (array) apply_filters( 'wqms_invoice_unpaid_pickup_recipients', $to, $order );

		return implode( ',', array_values( array_unique( array_filter( $to, 'is_email' ) ) ) );
	}

	/**
	 * Send the email. The caller makes sure it is sent only once.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|bool $order    Order.
	 * @return bool Whether it was sent.
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		$sent = false;

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $this->recipients( $order );
			$this->placeholders['{order_number}'] = $order->get_order_number();
			$this->placeholders['{balance}']      = WQMS_Catering_Emails::money( WQMS_Catering_Payment::remaining( $order ) );
		}

		if ( $this->object && $this->is_enabled() && $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();

		return $sent;
	}

	/**
	 * Template arguments.
	 *
	 * @return array
	 */
	private function args() {
		return array(
			'order'         => $this->object,
			'data'          => WQMS_Catering_Emails::invoice_data( $this->object ),
			'invoice'       => (string) $this->object->get_meta( WQMS_Square_Invoice::META_NUMBER, true ),
			'email_heading' => $this->get_heading(),
			'email'         => $this,
		);
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->args(), '', $this->template_base );
	}

	/**
	 * Plain text body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->args(), '', $this->template_base );
	}
}
