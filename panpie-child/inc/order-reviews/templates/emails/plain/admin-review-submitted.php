<?php
/**
 * Admin email: new review awaiting approval (plain text)
 *
 * @var WC_Order $order
 * @var int      $rating
 * @var string   $comment
 * @var string   $customer_name
 * @var bool     $is_catering
 * @var string   $moderate_url
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

echo esc_html( sprintf(
	/* translators: 1: customer name, 2: order number. */
	__( '%1$s left a review for order #%2$s. It is waiting for your approval and is not on the website yet.', 'panpie' ),
	$customer_name,
	$order->get_order_number()
) ) . "\n\n";

echo esc_html__( 'Rating:', 'panpie' ) . ' ' . (int) $rating . "/5\n";
echo esc_html__( 'Order type:', 'panpie' ) . ' ' . ( $is_catering ? esc_html__( 'Catering', 'panpie' ) : esc_html__( 'Normal', 'panpie' ) ) . "\n";
echo esc_html__( 'Comment:', 'panpie' ) . ' ' . esc_html( $comment ) . "\n\n";
echo esc_html__( 'Approve or reject:', 'panpie' ) . ' ' . esc_url_raw( $moderate_url ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo "\n----------------------------------------\n\n";
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
