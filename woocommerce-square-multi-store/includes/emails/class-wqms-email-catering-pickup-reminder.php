<?php
/**
 * Customer email: your catering pickup is coming up.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once, 12 hours before the pickup time the customer chose, for a catering order that is being
 * prepared or is ready. It repeats the pickup date, time and store, and what is still to pay at pickup.
 *
 * On by default (switch it off, or edit it, under WooCommerce > Settings > Emails).
 */
class WQMS_Email_Catering_Pickup_Reminder extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_pickup_reminder';
		$this->customer_email = true;
		$this->title          = __( 'Catering order: pickup reminder', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer once, 12 hours before the pickup time they chose for a catering order, with the date, time, store and what is left to pay at pickup.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-pickup-reminder.php';
		$this->template_plain = 'emails/plain/catering-pickup-reminder.php';
		$this->template_base  = WQMS_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}'       => '',
			'{catering_reference}' => '',
			'{pickup}'             => '',
		);

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your catering pickup is coming up: {pickup}', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering pickup is coming up', 'woocommerce-square-multi-store' );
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
			$this->placeholders['{pickup}']             = WQMS_Catering_Pickup::label( $order, false );
		}

		if (
			$this->object
			&& WQMS_Catering_Pickup::get_timestamp( $this->object ) > time()
			&& in_array( $this->object->get_status(), array( 'processing', WQMS_Order_Status::PREPARED ), true )
			&& '' === (string) $this->object->get_meta( WQMS_Catering_Pickup::META_REMINDER_SENT, true )
			&& $this->is_enabled()
			&& $this->get_recipient()
		) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Pickup::META_REMINDER_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Pickup reminder email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show.
	 *
	 * @return array
	 */
	private function template_data() {
		$data          = WQMS_Catering_Emails::invoice_data( $this->object );
		$data['owed']  = (float) WQMS_Catering_Payment::remaining( $this->object );
		$data['ready'] = WQMS_Order_Status::PREPARED === $this->object->get_status();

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
