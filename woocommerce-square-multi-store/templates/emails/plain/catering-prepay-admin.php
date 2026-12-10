<?php
/**
 * Admin email: a catering order has been paid upfront and confirmed (plain text).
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

echo ( (float) $data['balance'] > 0
	? esc_html__( 'A customer has paid the upfront payment for a catering order, so it is confirmed and now Preparing. Nothing needs approving: the store manages it from Square.', 'woocommerce-square-multi-store' )
	: esc_html__( 'A customer has paid a catering order in full (it was under the upfront-payment threshold), so it is confirmed and now Preparing. Nothing needs approving and nothing is left to collect: the store manages it from Square.', 'woocommerce-square-multi-store' ) ) . "\n\n";

echo esc_html( sprintf( '%s #%s', __( 'Order ID:', 'woocommerce-square-multi-store' ), $data['number'] ) ) . "\n";
echo esc_html( sprintf( '%s %s', __( 'Catering reference:', 'woocommerce-square-multi-store' ), $data['reference'] ) ) . "\n";
echo esc_html( sprintf( '%s %s', __( 'Customer:', 'woocommerce-square-multi-store' ), $data['billing']['name'] ) ) . "\n";
echo esc_html( sprintf( '%s %s', __( 'Phone:', 'woocommerce-square-multi-store' ), $data['billing']['phone'] ) ) . "\n";
echo esc_html( sprintf( '%s %s', __( 'Email:', 'woocommerce-square-multi-store' ), $data['billing']['email'] ) ) . "\n";
echo esc_html( sprintf( '%s %s', __( 'Pickup store:', 'woocommerce-square-multi-store' ), '' !== $data['store']['name'] ? $data['store']['name'] : '-' ) ) . "\n";
echo '' !== $data['pickup'] ? esc_html( sprintf( '%s %s', __( 'Pickup date and time:', 'woocommerce-square-multi-store' ), $data['pickup'] ) ) . "\n" : '';
echo "\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d  %s', $item['name'], $item['qty'], call_user_func( $m, $item['line'] ) ) ) . "\n";
}

echo "\n";
echo esc_html( sprintf( '%s: %s', __( 'Order total', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', (float) $data['balance'] > 0 ? __( 'Upfront payment received', 'woocommerce-square-multi-store' ) : __( 'Payment received in full', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['paid'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Remaining (paid at pickup)', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['balance'] ) ) ) . "\n\n";

echo esc_html__( 'View order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $order->get_edit_order_url() ) . "\n";
