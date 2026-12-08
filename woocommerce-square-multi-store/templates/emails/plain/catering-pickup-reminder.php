<?php
/**
 * Customer email: your catering pickup is coming up (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m     = array( 'WQMS_Catering_Emails', 'money' );
$owed  = (float) $data['owed'];
$sname = '' !== $data['store']['name'] ? $data['store']['name'] : __( 'your store', 'woocommerce-square-multi-store' );

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

echo esc_html(
	$data['ready']
		? __( 'A friendly reminder: your catering order is ready and your pickup is coming up.', 'woocommerce-square-multi-store' )
		: __( 'A friendly reminder: your catering pickup is coming up and your order is being prepared.', 'woocommerce-square-multi-store' )
) . "\n\n";

/* translators: 1: order number, 2: catering reference. */
echo esc_html( sprintf( __( 'Order #%1$s (%2$s)', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n";
echo esc_html__( 'Your pickup', 'woocommerce-square-multi-store' ) . ': ' . esc_html( $data['pickup'] ) . "\n";
echo esc_html( $sname ) . "\n";

foreach ( array( 'address', 'phone' ) as $key ) {
	if ( '' !== $data['store'][ $key ] ) {
		echo esc_html( $data['store'][ $key ] ) . "\n";
	}
}

echo "\n";

if ( $owed > 0 ) {
	/* translators: %s: remaining amount. */
	echo esc_html( sprintf( __( 'Please bring the remaining %s. You can pay at the store by card, cash or QR code.', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) ) . ' ';
} else {
	echo esc_html__( 'Your order is paid in full. Just collect it.', 'woocommerce-square-multi-store' ) . ' ';
}

echo esc_html__( 'If you need to change your pickup time, please contact the store.', 'woocommerce-square-multi-store' ) . "\n\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d', $item['name'], $item['qty'] ) ) . "\n";
}

echo "\n" . esc_html__( 'Track your order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['view_url'] ) . "\n";

if ( $owed > 0 && '' !== $data['pay_url'] ) {
	echo esc_html__( 'Pay the remaining balance online:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pay_url'] ) . "\n";
}
