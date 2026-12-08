<?php
/**
 * Customer email: the remaining balance was received, catering order paid in full (plain text).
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

/* translators: 1: amount just received, 2: order total. */
echo esc_html( sprintf( __( 'Thank you. We have received your remaining payment of %1$s. Your total of %2$s has now been received in full.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['last_amount'] ), call_user_func( $m, (float) $data['total_paid'] ) ) ) . "\n\n";

/* translators: 1: order number, 2: catering reference. */
echo esc_html( sprintf( __( 'Order #%1$s (%2$s)', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Payment status', 'woocommerce-square-multi-store' ), __( 'Paid in full', 'woocommerce-square-multi-store' ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Order status', 'woocommerce-square-multi-store' ), $data['status_label'] ) ) . "\n";
echo esc_html( $data['status_text'] ) . "\n\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d  %s', $item['name'], $item['qty'], call_user_func( $m, $item['line_ex'] ) ) ) . "\n";
}

echo esc_html__( '(Item prices are ex GST.)', 'woocommerce-square-multi-store' ) . "\n\n";
echo esc_html( sprintf( '%s: %s', __( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['subtotal'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', $data['gst_label'], call_user_func( $m, $data['tax'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Order total', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['total'] ) ) ) . "\n";

foreach ( $data['payments'] as $pay ) {
	echo esc_html( sprintf( '%s (%s)%s: %s', $pay['label'], $pay['method'], '' !== $pay['date'] ? ', ' . $pay['date'] : '', call_user_func( $m, $pay['amount'] ) ) ) . "\n";
}

echo esc_html( sprintf( '%s: %s', __( 'Total paid', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total_paid'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Balance due', 'woocommerce-square-multi-store' ), call_user_func( $m, 0.0 ) ) ) . "\n\n";

echo esc_html__( 'Track your order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['view_url'] ) . "\n";
echo esc_html__( 'Download receipt (PDF):', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pdf_url'] ) . "\n\n";

if ( '' !== $data['store']['name'] ) {
	echo esc_html__( 'Pickup store', 'woocommerce-square-multi-store' ) . ': ' . esc_html( $data['store']['name'] ) . "\n";
	foreach ( array( 'address', 'phone', 'email' ) as $key ) {
		if ( '' !== $data['store'][ $key ] ) {
			echo esc_html( $data['store'][ $key ] ) . "\n";
		}
	}
	if ( '' !== $data['store']['abn'] ) {
		echo esc_html( 'ABN: ' . $data['store']['abn'] ) . "\n";
	}
}
