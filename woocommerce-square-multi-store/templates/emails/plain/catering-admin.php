<?php
/**
 * Admin email: new catering request (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

echo esc_html__( 'A new catering request has been submitted and is waiting for review.', 'woocommerce-square-multi-store' ) . "\n\n";

/* translators: %s: order number. */
echo esc_html( sprintf( __( 'Order ID: #%s', 'woocommerce-square-multi-store' ), $order->get_order_number() ) ) . "\n";
/* translators: %s: catering reference. */
echo esc_html( sprintf( __( 'Catering reference: %s', 'woocommerce-square-multi-store' ), (string) $order->get_meta( WQMS_Catering::META_REF, true ) ) ) . "\n";
/* translators: %s: customer name. */
echo esc_html( sprintf( __( 'Customer: %s', 'woocommerce-square-multi-store' ), trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ) ) . "\n\n";

echo esc_html__( 'View order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $order->get_edit_order_url() ) . "\n";
