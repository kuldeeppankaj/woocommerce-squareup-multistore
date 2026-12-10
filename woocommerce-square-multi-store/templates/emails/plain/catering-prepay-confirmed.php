<?php
/**
 * Customer email: upfront payment received, catering order confirmed (plain text).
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
$owed  = (float) $data['balance'];
$sname = '' !== $data['store']['name'] ? $data['store']['name'] : __( 'your store', 'woocommerce-square-multi-store' );

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: %s: upfront amount paid. */
echo esc_html( sprintf( $owed > 0
	? __( 'Thank you. We have received your upfront payment of %s, so your catering order is confirmed.', 'woocommerce-square-multi-store' )
	: __( 'Thank you. We have received your payment of %s, so your catering order is confirmed and paid in full.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['upfront_paid'] ) ) ) . "\n\n";

/* translators: 1: order number, 2: catering reference. */
echo esc_html( sprintf( __( 'Order #%1$s (%2$s)', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Order status', 'woocommerce-square-multi-store' ), $data['status_label'] ) ) . "\n";
/* translators: %s: store name. */
echo esc_html( ! empty( $data['awaiting'] )
	? sprintf( __( '%s has received your order and will start preparing it soon. We will email you as soon as it is ready for pickup.', 'woocommerce-square-multi-store' ), $sname )
	: sprintf( __( '%s is preparing your order. We will email you as soon as it is ready for pickup.', 'woocommerce-square-multi-store' ), $sname ) ) . "\n";
echo '' !== $data['pickup'] ? esc_html( sprintf( '%s %s', __( 'Your pickup:', 'woocommerce-square-multi-store' ), $data['pickup'] ) ) . "\n" : '';
echo "\n";

echo esc_html__( 'What happens next', 'woocommerce-square-multi-store' ) . "\n";
if ( '' !== $data['pickup'] ) {
	/* translators: 1: store name, 2: pickup date and time. */
	echo '1. ' . esc_html( sprintf( __( '%1$s prepares your order for pickup on %2$s.', 'woocommerce-square-multi-store' ), $sname, $data['pickup'] ) ) . "\n";
} else {
	/* translators: %s: store name. */
	echo '1. ' . esc_html( sprintf( __( '%s prepares your order. Your store may contact you to confirm your pickup time.', 'woocommerce-square-multi-store' ), $sname ) ) . "\n";
}
echo '2. ' . esc_html__( 'We email you when your order is ready for pickup.', 'woocommerce-square-multi-store' ) . "\n";

if ( $owed > 0 ) {
	/* translators: %s: remaining amount. */
	echo '3. ' . esc_html( sprintf( __( 'Collect your order and pay the remaining %s at the store, by card, cash or QR code. You can also pay it online before you come.', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) ) . "\n\n";
} else {
	echo '3. ' . esc_html__( 'Collect your order. Nothing more is owed.', 'woocommerce-square-multi-store' ) . "\n\n";
}

foreach ( $data['items'] as $item ) {
	echo esc_html( sprintf( '%s x %d  %s', $item['name'], $item['qty'], call_user_func( $m, $item['line_ex'] ) ) ) . "\n";
}

echo esc_html__( '(Item prices are ex GST.)', 'woocommerce-square-multi-store' ) . "\n\n";
echo esc_html( sprintf( '%s: %s', __( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['subtotal'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', $data['gst_label'], call_user_func( $m, $data['tax'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', __( 'Order total', 'woocommerce-square-multi-store' ), call_user_func( $m, $data['total'] ) ) ) . "\n";
echo esc_html( sprintf( '%s: %s', $owed > 0 ? __( 'Upfront payment received', 'woocommerce-square-multi-store' ) : __( 'Payment received in full', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['upfront_paid'] ) ) ) . ( '' !== $data['paid_on'] ? ' (' . esc_html( $data['paid_on'] ) . ')' : '' ) . "\n";
if ( $owed > 0 ) {
	echo esc_html( sprintf( '%s: %s', __( 'Remaining balance (payable on pickup)', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) ) . "\n\n";
} else {
	echo "\n";
}

echo esc_html__( 'Track your order:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['view_url'] ) . "\n";
echo esc_html__( 'Download invoice (PDF):', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pdf_url'] ) . "\n";

if ( $owed > 0 && '' !== $data['pay_url'] ) {
	echo esc_html__( 'Pay the remaining balance online:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $data['pay_url'] ) . "\n";
}

echo "\n";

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
