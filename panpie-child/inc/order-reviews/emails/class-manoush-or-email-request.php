<?php
/**
 * Email: "How was your order?" (customer).
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Email_Request extends WC_Email {

	/** @var string */
	public $review_url = '';

	public function __construct() {
		$this->id             = 'manoush_or_request';
		$this->customer_email = true;
		$this->title          = __( 'Order review request', 'panpie' );
		$this->description    = __( 'Sent to the customer after their order is Picked Up, asking them to rate it. Timing is set under WooCommerce > Review Settings.', 'panpie' );
		$this->template_html  = 'emails/customer-review-request.php';
		$this->template_plain = 'emails/plain/customer-review-request.php';
		// Templates live in the theme module. A copy in your-theme/woocommerce/emails/ still overrides them.
		$this->template_base  = MANOUSH_OR_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);

		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'How was your order #{order_number}?', 'panpie' );
	}

	public function get_default_heading() {
		return __( 'How was your order?', 'panpie' );
	}

	public function get_default_additional_content() {
		return __( 'Your feedback helps us and other customers. Thank you!', 'panpie' );
	}

	/**
	 * @param int           $order_id Order ID.
	 * @param WC_Order|bool $order    Order.
	 * @return bool Whether the email was sent.
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		$sent = false;

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->review_url                     = Manoush_OR_Request::review_url( $order );
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();

		return (bool) $sent;
	}

	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}

	private function template_args( $plain_text ) {
		return array(
			'order'              => $this->object,
			'review_url'         => $this->review_url,
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => false,
			'plain_text'         => $plain_text,
			'email'              => $this,
		);
	}
}
