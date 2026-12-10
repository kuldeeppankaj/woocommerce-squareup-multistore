<?php
/**
 * Customer email: a catering order is waiting for its upfront payment (plain text).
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
$due   = (float) $data['due_now'];
$after = max( 0.0, (float) $data['owed'] - $due );

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: 1: order number, 2: catering reference, 3: upfront amount. */
echo esc_html( sprintf( $after > 0 ? __( 'Your catering order #%1$s (%2$s) is saved, but it is not confirmed yet. To confirm it, please pay the upfront payment of %3$s.', 'woocommerce-square-multi-store' ) : __( 'Your catering order #%1$s (%2$s) is saved, but it is not confirmed yet. To confirm it, please pay %3$s, the full amount of your order.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'], call_user_func( $m, $due ) ) ) . "\n\n";

if ( '' !== $data['store_name'] ) {
	/* translators: %s: store name. */
	echo esc_html( sprintf( __( 'Pickup store: %s', 'woocommerce-square-multi-store' ), $data['store_name'] ) ) . "\n\n";
}

if ( '' !== $data['pay_url'] ) {
	/* translators: %s: amount. */
	echo esc_html( sprintf( $after > 0 ? __( 'Pay upfront payment %s:', 'woocommerce-square-multi-store' ) : __( 'Pay %s:', 'woocommerce-square-multi-store' ), call_user_func( $m, $due ) ) ) . ' ' . esc_url_raw( $data['pay_url'] ) . "\n\n";
}

/* translators: 1: order total, 2: amount paid at pickup. */
echo ( $after > 0
	? esc_html( sprintf( __( 'The order total is %1$s. The remaining %2$s is paid when you collect your order.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ), call_user_func( $m, $after ) ) )
	: esc_html( sprintf( __( 'The order total is %s. Nothing is left to pay when you collect your order.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ) ) ) ) . "\n";

if ( '' !== $data['deadline'] ) {
	/* translators: %s: date and time. */
	echo "\n" . esc_html( sprintf( $after > 0 ? __( 'If we have not received the upfront payment by %s, your catering request will be cancelled automatically.', 'woocommerce-square-multi-store' ) : __( 'If we have not received the payment by %s, your catering request will be cancelled automatically.', 'woocommerce-square-multi-store' ), $data['deadline'] ) ) . "\n";
}
