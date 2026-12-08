<?php
/**
 * Customer email: the remaining balance was received, the catering order is paid in full.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email' ) ) {
	return;
}

/**
 * Sent once, when a prepay catering order's payments first cover its whole total.
 *
 * It does not matter who took the remaining balance (the website's pay link, staff at the store, Square):
 * the customer is told the total has been received, what each payment was, where the order stands now
 * (Preparing, Ready for pickup or Picked up) and what to do next. Carries the invoice PDF, now a receipt.
 *
 * Prepay orders only: the original approval journey is unchanged. On by default; switch it off or edit it
 * under WooCommerce > Settings > Emails.
 */
class WQMS_Email_Catering_Prepay_Paid extends WC_Email {

	/**
	 * Set up the email.
	 */
	public function __construct() {
		$this->id             = 'wqms_catering_prepay_paid';
		$this->customer_email = true;
		$this->title          = __( 'Catering order paid in full (remaining balance received)', 'woocommerce-square-multi-store' );
		$this->description    = __( 'Sent to the customer once, when the remaining balance of a catering order has been received (online, at the store or in Square) and the order is paid in full. It lists every payment, says where the order stands now and what to do next, and links to the invoice PDF.', 'woocommerce-square-multi-store' );
		$this->template_html  = 'emails/catering-prepay-paid.php';
		$this->template_plain = 'emails/plain/catering-prepay-paid.php';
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
		return __( 'Payment received for catering order {catering_reference}: paid in full', 'woocommerce-square-multi-store' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your catering order is paid in full', 'woocommerce-square-multi-store' );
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

		if ( $this->object && '' === (string) $this->object->get_meta( WQMS_Catering_Prepay::META_PAID_SENT, true ) && $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

			if ( $sent ) {
				$this->object->update_meta_data( WQMS_Catering_Prepay::META_PAID_SENT, time() );
				$this->object->save_meta_data();
				$this->object->add_order_note( __( 'Paid in full email sent to the customer.', 'woocommerce-square-multi-store' ) );
			}
		}

		$this->restore_locale();
	}

	/**
	 * What the templates show: the usual order data, every payment, and where the order stands now.
	 *
	 * @return array
	 */
	private function template_data() {
		$order  = $this->object;
		$data   = WQMS_Catering_Emails::invoice_data( $order );
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$status = $order->get_status();
		$sname  = '' !== $data['store']['name'] ? $data['store']['name'] : __( 'your store', 'woocommerce-square-multi-store' );

		$data['payments'] = array();

		foreach ( WQMS_Catering_Payment::payments( $order ) as $row ) {
			if ( empty( $row['status'] ) || 'completed' !== $row['status'] ) {
				continue;
			}

			$data['payments'][] = array(
				'label'  => isset( $row['kind'] ) && 'balance' === $row['kind'] ? __( 'Remaining payment', 'woocommerce-square-multi-store' ) : __( 'Upfront payment', 'woocommerce-square-multi-store' ),
				'method' => WQMS_Catering_Payment::method_label( isset( $row['method'] ) ? $row['method'] : '' ),
				'date'   => isset( $row['time'] ) ? wp_date( $format, (int) $row['time'] ) : '',
				'amount' => (float) ( isset( $row['amount'] ) ? $row['amount'] : 0 ) - (float) ( isset( $row['refunded'] ) ? $row['refunded'] : 0 ),
			);
		}

		$last = $data['payments'] ? end( $data['payments'] ) : array( 'amount' => 0.0, 'date' => '', 'method' => '' );

		$data['total_paid']   = WQMS_Catering_Payment::paid_total( $order );
		$data['last_amount']  = (float) $last['amount'];
		$data['last_method']  = (string) $last['method'];
		$data['last_date']    = (string) $last['date'];
		$data['status_label'] = WQMS_Catering_Prepay::customer_status_label( $order );
		$awaiting             = WQMS_Catering_Prepay::is_awaiting_store( $order );

		if ( 'completed' === $status ) {
			/* translators: %s: store name. */
			$data['status_text'] = sprintf( __( 'Your order has been picked up from %s. Thank you!', 'woocommerce-square-multi-store' ), $sname );
		} elseif ( WQMS_Order_Status::PREPARED === $status ) {
			/* translators: %s: store name. */
			$data['status_text'] = sprintf( __( 'Your order is ready. Collect it from %s. There is nothing left to pay.', 'woocommerce-square-multi-store' ), $sname );
		} elseif ( $awaiting ) {
			/* translators: %s: store name. */
			$data['status_text'] = sprintf( __( '%s has received your order and will start preparing it soon. We will email you as soon as it is ready for pickup. There is nothing left to pay.', 'woocommerce-square-multi-store' ), $sname );
		} else {
			/* translators: %s: store name. */
			$data['status_text'] = sprintf( __( '%s is preparing your order. We will email you as soon as it is ready for pickup. There is nothing left to pay.', 'woocommerce-square-multi-store' ), $sname );
		}

		$data['picked_up'] = 'completed' === $status;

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
