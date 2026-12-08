<?php
/**
 * Customer email: catering invoice (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m = array( 'WQMS_Catering_Emails', 'money' );

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

echo esc_html__( 'Your catering order is approved.', 'woocommerce-square-multi-store' ) . "\n\n";

/* translators: 1: order number, 2: catering reference. */
echo esc_html( sprintf( __( 'Order #%1$s (%2$s)', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n";
echo esc_html( sprintf( '%s: %s, %s, %s', __( 'Customer', 'woocommerce-square-multi-store' ), $data['billing']['name'], $data['billing']['phone'], $data['billing']['email'] ) ) . "\n";
echo '' !== $data['pickup'] ? esc_html( sprintf( '%s: %s', __( 'Pickup', 'woocommerce-square-multi-store' ), $data['pickup'] ) ) . "\n" : '';
echo "\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d  %s', $item['name'], $item['qty'], call_user_func( $m, $item['line_ex'] ) ) ) . "\n";
}

echo esc_html__( '(Item prices are ex GST.)', 'woocommerce-square-multi-store' ) . "\n\n";
echo esc_html( sprintf( '%s: %s', __( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['subtotal'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', $data['gst_label'], call_user_func( $m, $data['tax'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Total', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['total'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Upfront deposit (pending)', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['deposit'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Remaining payment', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['remaining'] ) ) ) . "\n\n";

echo esc_html__( 'Track your order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['view_url'] ) . "\n";
echo esc_html__( 'Download invoice (PDF):', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pdf_url'] ) . "\n\n";

if ( $data['deposit'] > 0 && '' !== $data['pay_url'] ) {
	echo esc_html__( 'Pay Now:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pay_url'] ) . "\n";
}

echo esc_html__( 'Pay at Store:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['store_url'] ) . "\n\n";

if ( '' !== $data['store']['name'] ) {
	echo esc_html( $data['store']['name'] ) . "\n";
	foreach ( array( 'address', 'phone', 'email' ) as $key ) {
		if ( '' !== $data['store'][ $key ] ) {
			echo esc_html( $data['store'][ $key ] ) . "\n";
		}
	}
	if ( '' !== $data['store']['abn'] ) {
		echo esc_html( 'ABN: ' . $data['store']['abn'] ) . "\n";
	}
}

