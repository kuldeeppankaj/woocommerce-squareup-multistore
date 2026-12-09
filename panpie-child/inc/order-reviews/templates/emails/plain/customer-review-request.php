<?php
/**
 * Customer email: how was your order? (plain text)
 *
 * @var WC_Order $order
 * @var string   $review_url
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

$first = trim( (string) $order->get_billing_first_name() );
echo esc_html( '' !== $first ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'panpie' ), $first ) : __( 'Hi,', 'panpie' ) ) . "\n\n";

echo esc_html( sprintf(
	/* translators: %s: order number. */
	__( 'Thank you for picking up order #%s. We would love to know how it went. It only takes a minute.', 'panpie' ),
	$order->get_order_number()
) ) . "\n\n";

echo esc_html__( 'Rate Your Order:', 'panpie' ) . ' ' . esc_url_raw( $review_url ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo "\n----------------------------------------\n\n";
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
