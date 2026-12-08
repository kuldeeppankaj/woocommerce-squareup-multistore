<?php
/**
 * Admin email: a catering order has been paid upfront and confirmed.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Tells the site admin a prepay catering order has been confirmed by its upfront payment.
 *
 * In the prepay journey nothing waits for the admin, so this is information only: who ordered, which store has
 * it, what was paid and what is left. The store is told by its own email. Sent once. Replaces the original
 * "new catering request" email for these orders (that one says the request is waiting for review).
 */
class WQMS_Email_Catering_Prepay_Admin extends WC_Email {

	/** Order meta: when the admin was told. Stops a second send. */
	const META_SENT = '_wqms_prepay_admin_sent';

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_prepay_admin';
		$this->title          = __( 'Catering order paid upfront (admin)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the admin once when a customer pays the upfront payment of a catering order and it is confirmed. For information only: nothing needs approving.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-prepay-admin.php';
		$this->template_plain = 'emails/plain/catering-prepay-admin.php';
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
		return __( 'New catering order {catering_reference} paid and confirmed', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New catering order confirmed', 'woocommerce-square-multi-store' );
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
			$this->placeholders['{order_number}']       = $order->get_order_number();
			$this->placeholders['{catering_reference}'] = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		}

		if ( $this->object && '' === (string) $this->object->get_meta( self::META_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( self::META_SENT, time() );
				$this->object->save_meta_data();
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show: the usual order data plus what has been paid.
	 *
	 * @return array
	 */
	private function template_data() {
		$data = WQMS_Catering_Emails::invoice_data( $this->object );

		$data['paid']      = WQMS_Catering_Payment::paid_total( $this->object );
		$data['balance']   = WQMS_Catering_Payment::remaining( $this->object );
		$data['paid_via']  = '';

		foreach ( WQMS_Catering_Payment::payments( $this->object ) as $row ) {
			if ( isset( $row['status'] ) && 'completed' === $row['status'] ) {
				$data['paid_via'] = WQMS_Catering_Payment::method_label( isset( $row['method'] ) ? $row['method'] : '' );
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
