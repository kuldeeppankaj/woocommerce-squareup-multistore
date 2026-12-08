<?php
/**
 * Customer email: pay the remaining balance of a catering order that is ready.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once the upfront payment has been paid online and something is still owed. It
 * carries "Pay Remaining" (the order's own pay page) and says the balance can also
 * be paid at the counter.
 *
 * Off by default until payments are tested: switch it on under WooCommerce >
 * Settings > Emails. It is sent once per order.
 */
class WQMS_Email_Catering_Balance extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_balance';
		$this->customer_email = true;
		$this->title          = __( 'Catering order ready: pay remaining balance', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer after they pay the upfront payment online, with the amount still owed and a Pay Remaining link. The balance can also be paid at the counter. Off until payments are tested.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-balance.php';
		$this->template_plain = 'emails/plain/catering-balance.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}'       => '',
			'{catering_reference}' => '',
		);

		parent::__construct();
	}

	/**
	 * Off until switched on.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();

		if ( isset( $this->form_fields['enabled'] ) ) {
			$this->form_fields['enabled']['default'] = 'no';
		}
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your catering order {catering_reference}: remaining payment', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Remaining payment for your catering order', 'woocommerce-square-multi-store' );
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

		if ( $this->object && '' === (string) $this->object->get_meta( WQMS_Catering_Payment::META_BALANCE_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Payment::META_BALANCE_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Pay Remaining email sent to the customer.', 'woocommerce-square-multi-store' ) );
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
