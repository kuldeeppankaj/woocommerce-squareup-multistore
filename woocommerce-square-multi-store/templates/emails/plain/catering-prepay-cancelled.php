<?php
/**
 * Customer email: an unpaid catering request was cancelled (plain text).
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

/* translators: %s: customer name. */
echo esc_html( sprintf( __( 'Hi %s,', 'woocommerce-square-multi-store' ), '' !== $data['billing']['name'] ? $data['billing']['name'] : __( 'there', 'woocommerce-square-multi-store' ) ) ) . "\n\n";

if ( '' !== $data['waited'] ) {
	/* translators: 1: order number, 2: catering reference, 3: how long, for example "1 day". */
	echo esc_html( sprintf( __( 'Your catering request #%1$s (%2$s) has been cancelled because we did not receive the upfront payment within %3$s.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'], $data['waited'] ) ) . "\n\n";
} else {
	/* translators: 1: order number, 2: catering reference. */
	echo esc_html( sprintf( __( 'Your catering request #%1$s (%2$s) has been cancelled because we did not receive the upfront payment.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n\n";
}

echo esc_html__( 'You have not been charged anything.', 'woocommerce-square-multi-store' ) . "\n\n";

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d', $item['name'], $item['qty'] ) ) . "\n";
}

if ( '' !== $data['store_name'] ) {
	echo esc_html__( 'Pickup store', 'woocommerce-square-multi-store' ) . ': ' . esc_html( $data['store_name'] ) . "\n";
}

echo esc_html( sprintf( '%s: %s', __( 'Order total', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ) ) ) . "\n\n";

echo esc_html__( 'If you would still like catering, please place a new request. We would be happy to help.', 'woocommerce-square-multi-store' ) . "\n";
echo esc_url_raw( $data['order_url'] ) . "\n";
