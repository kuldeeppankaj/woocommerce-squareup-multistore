<?php
/**
 * Store owner email: catering order confirmed (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m    = array( 'WQMS_Catering_Emails', 'money' );
$bill = $data['billing'];

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

if ( 'store' === $data['via'] ) {
	echo esc_html__( 'The customer has confirmed they will pay at the store. The order is now Preparing.', 'woocommerce-square-multi-store' ) . "\n\n";
} elseif ( 'recorded' === $data['via'] ) {
	echo esc_html__( 'The upfront deposit has been recorded. The order is now Preparing.', 'woocommerce-square-multi-store' ) . "\n\n";
} elseif ( 'waived' === $data['via'] ) {
	echo esc_html__( 'No upfront deposit was asked for. The order is now Preparing.', 'woocommerce-square-multi-store' ) . "\n\n";
} elseif ( '' === $data['via'] ) {
	echo esc_html__( 'The order is now Preparing.', 'woocommerce-square-multi-store' ) . "\n\n";
} else {
	echo esc_html__( 'The customer has paid the upfront deposit online. The order is now Preparing.', 'woocommerce-square-multi-store' ) . "\n\n";
}

/* translators: 1: order number, 2: catering reference. */
echo esc_html( sprintf( __( 'Order #%1$s (%2$s)', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n";
echo esc_html( sprintf( '%s: %s, %s, %s', __( 'Customer', 'woocommerce-square-multi-store' ), $bill['name'], $bill['phone'], $bill['email'] ) ) . "\n";
echo '' !== $data['pickup'] ? esc_html( sprintf( '%s %s', __( 'Pickup date and time:', 'woocommerce-square-multi-store' ), $data['pickup'] ) ) . "\n" : '';
echo "\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d  %s', $item['name'], $item['qty'], call_user_func( $m, $item['line'] ) ) ) . "\n";
}

echo "\n";
echo esc_html( sprintf( '%s: %s', __( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['subtotal'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', $data['gst_label'], call_user_func( $m, $data['tax'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Total', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['total'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Upfront deposit', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['deposit'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Remaining payment', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['remaining'] ) ) ) . "\n\n";

if ( 'store' === $data['via'] ) {
	echo esc_html__( 'Collect the upfront deposit and the remaining payment from the customer at the store.', 'woocommerce-square-multi-store' ) . "\n\n";
} else {
	echo esc_html__( 'Collect the remaining payment from the customer at the store.', 'woocommerce-square-multi-store' ) . "\n\n";
}

$wqms_invoice_help = class_exists( 'WQMS_Square_Invoice' ) ? WQMS_Square_Invoice::store_instruction( $order ) : '';

if ( '' !== $wqms_invoice_help ) {
	echo esc_html__( 'Manage this order in Square:', 'woocommerce-square-multi-store' ) . ' ' . esc_html( $wqms_invoice_help ) . "\n\n";
} elseif ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
	echo esc_html__( 'Manage this order in Square: set it to In progress, Ready and Picked up there, and take the remaining payment at the counter. The website follows automatically.', 'woocommerce-square-multi-store' ) . "\n\n";
}

echo esc_html__( 'View order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $order->get_edit_order_url() ) . "\n";
