<?php
/**
 * Catering request acknowledgement (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$name = trim( $order->get_billing_first_name() );

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: %s: customer first name. */
echo esc_html( sprintf( __( 'Hi %s,', 'woocommerce-square-multi-store' ), '' !== $name ? $name : __( 'there', 'woocommerce-square-multi-store' ) ) ) . "\n\n";

echo esc_html__( 'Thank you for your catering request. Your order is currently under review.', 'woocommerce-square-multi-store' ) . "\n\n";

/* translators: %s: catering reference number. */
echo esc_html( sprintf( __( 'Your catering reference number is: %s', 'woocommerce-square-multi-store' ), (string) $order->get_meta( WQMS_Catering::META_REF, true ) ) ) . "\n\n";

echo esc_html__( 'Our team will contact you shortly.', 'woocommerce-square-multi-store' ) . "\n\n";

echo esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) . "\n";
