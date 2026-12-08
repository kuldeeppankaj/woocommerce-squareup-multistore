<?php
/**
 * Store owner email: a catering order is confirmed (Email 3.1).
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Tells the assigned store a catering order is confirmed: the customer paid the
 * upfront deposit online, or will pay at the store. Sent once per order.
 */
class WQMS_Email_Catering_Store extends WC_Email {

	/** Order meta: when the store was told (timestamp). Stops a second send. */
	const META_SENT = '_wqms_catering_store_notified';

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_store';
		$this->title          = __( 'Catering order confirmed (store)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the assigned store when a customer pays the catering deposit online or confirms they will pay at the store.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-store.php';
		$this->template_plain = 'emails/plain/catering-store.php';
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
		return __( 'Catering order {catering_reference} confirmed', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Catering order confirmed', 'woocommerce-square-multi-store' );
	}

	/**
	 * The store's addresses: its own, its owners and subscribed admins.
	 *
	 * @param WC_Order $order Order.
	 * @return string Comma separated.
	 */
	private function store_recipients( WC_Order $order ) {
		return implode( ',', WQMS_Notifications::get_recipients( (string) $order->get_meta( '_wqms_store_id', true ) ) );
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
			$this->recipient                            = $this->store_recipients( $order );
			$this->placeholders['{order_number}']       = $order->get_order_number();
			$this->placeholders['{catering_reference}'] = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		}

		if ( $this->object && '' === (string) $this->object->get_meta( self::META_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( self::META_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Catering order confirmation email sent to the store.', 'woocommerce-square-multi-store' ) );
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
