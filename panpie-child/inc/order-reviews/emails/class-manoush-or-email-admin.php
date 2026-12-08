<?php
/**
 * Email: "New order review" (store admin).
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Email_Admin extends WC_Email {

	/** @var int */
	public $review_id = 0;

	public function __construct() {
		$this->id             = 'manoush_or_admin';
		$this->customer_email = false;
		$this->title          = __( 'New order review', 'panpie' );
		$this->description    = __( 'Sent to the store when a customer submits a review that is waiting for approval.', 'panpie' );
		$this->template_html  = 'emails/admin-review-submitted.php';
		$this->template_plain = 'emails/plain/admin-review-submitted.php';
		$this->template_base  = MANOUSH_OR_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
		);

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	public function get_default_subject() {
		return __( '[{site_title}]: New review for order #{order_number} awaiting approval', 'panpie' );
	}

	public function get_default_heading() {
		return __( 'New review to moderate', 'panpie' );
	}

	public function get_default_additional_content() {
		return '';
	}

	public function init_form_fields() {
		parent::init_form_fields();

		$fields = array(
			'recipient' => array(
				'title'       => __( 'Recipient(s)', 'panpie' ),
				'type'        => 'text',
				/* translators: %s: admin email. */
				'description' => sprintf( __( 'Comma separated. Defaults to %s.', 'panpie' ), '<code>' . esc_html( get_option( 'admin_email' ) ) . '</code>' ),
				'placeholder' => '',
				'default'     => '',
				'desc_tip'    => true,
			),
		);

		// Put the recipient field right after "Enable".
		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 1, true ),
			$fields,
			array_slice( $this->form_fields, 1, null, true )
		);
	}

	/**
	 * @param int      $review_id Review ID.
	 * @param WC_Order $order     Order.
	 * @return bool
	 */
	public function trigger( $review_id, $order = false ) {
		$this->setup_locale();

		$sent = false;

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->review_id                      = (int) $review_id;
			$this->placeholders['{order_number}'] = $order->get_order_number();

			// A blank recipient field falls back to the admin email.
			$this->recipient = $this->get_option( 'recipient' ) ? $this->get_option( 'recipient' ) : get_option( 'admin_email' );
		}

		if ( $this->is_enabled() && $this->get_recipient() && $this->review_id ) {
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
		$id = $this->review_id;

		return array(
			'order'              => $this->object,
			'review_id'          => $id,
			'rating'             => (int) get_post_meta( $id, '_rating', true ),
			'comment'            => (string) get_post_field( 'post_content', $id ),
			'customer_name'      => (string) get_post_meta( $id, '_customer_name', true ),
			'is_catering'        => 'catering' === get_post_meta( $id, '_order_type', true ),
			'moderate_url'       => admin_url( 'post.php?post=' . $id . '&action=edit' ),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => true,
			'plain_text'         => $plain_text,
			'email'              => $this,
		);
	}
}
