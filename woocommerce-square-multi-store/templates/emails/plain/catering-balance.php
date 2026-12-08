<?php
/**
 * Customer email: upfront payment received, pay the remaining balance (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m   = array( 'WQMS_Catering_Emails', 'money' );
$due = $data['due_now'] > 0 ? $data['due_now'] : $data['owed'];

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: 1: order number, 2: catering reference, 3: remaining amount. */
echo esc_html( sprintf( __( 'Thank you, we have received your upfront payment for catering order #%1$s (%2$s). The remaining payment is %3$s. You can pay it online now, or at the counter when you collect your order.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'], call_user_func( $m, $due ) ) ) . "\n\n";

if ( '' !== $data['pay_url'] ) {
	/* translators: %s: amount. */
	echo esc_html( sprintf( __( 'Pay Remaining %s:', 'woocommerce-square-multi-store' ), call_user_func( $m, $due ) ) ) . ' ' . esc_url_raw( $data['pay_url'] ) . "\n";
}
