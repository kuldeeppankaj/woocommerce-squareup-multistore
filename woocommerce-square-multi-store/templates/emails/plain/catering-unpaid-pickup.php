<?php
/**
 * Store and admin email: catering order picked up, balance unpaid (plain text).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $invoice
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m    = array( 'WQMS_Catering_Emails', 'money' );
$bill = $data['billing'];

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

echo esc_html(
	sprintf(
		/* translators: 1: order number, 2: amount still owed. */
		__( 'Order #%1$s has been marked as Picked up in Square, but the remaining balance of %2$s has not been received. Please collect the outstanding amount through the Square invoice listed below.', 'woocommerce-square-multi-store' ),
		$data['number'],
		call_user_func( $m, $data['owed'] )
	)
) . "\n\n";

echo esc_html( sprintf( '%s: #%s', __( 'Order number', 'woocommerce-square-multi-store' ), $data['number'] ) ) . "\n";
echo '' !== $data['reference'] ? esc_html( sprintf( '%s: %s', __( 'Catering reference', 'woocommerce-square-multi-store' ), $data['reference'] ) ) . "\n" : '';
echo '' !== $invoice ? esc_html( sprintf( '%s: %s', __( 'Square invoice', 'woocommerce-square-multi-store' ), $invoice ) ) . "\n" : '';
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
echo esc_html( sprintf( '%s: %s', __( 'Paid to date', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['paid'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Outstanding balance', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['owed'] ) ) ) . "\n\n";

echo esc_html__( 'How to settle this', 'woocommerce-square-multi-store' ) . "\n";
echo '1. ' . esc_html__( 'In Square, go to Payments and invoices, then Invoices, and open the invoice listed above.', 'woocommerce-square-multi-store' ) . "\n";
echo '2. ' . esc_html__( 'Record the payment on that invoice (cash, card or any other method).', 'woocommerce-square-multi-store' ) . "\n";
echo '3. ' . esc_html__( 'No action is needed on the website. The order is marked Completed automatically once the invoice is paid, and the customer receives their paid-in-full confirmation.', 'woocommerce-square-multi-store' ) . "\n";

echo "\n" . esc_html__( 'If the customer has already left, please contact them using the details above.', 'woocommerce-square-multi-store' ) . "\n";
