<?php
/**
 * Customer "order ready for pickup" email (plain text).
 *
 * A short message: no order table and no customer details. A catering order that still owes
 * money also gets a quick summary of what is left to pay.
 *
 * Override in your theme at woocommerce/emails/plain/customer-prepared-order.php.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order     $order
 * @var array|null   $store
 * @var string       $email_heading
 * @var string       $additional_content
 * @var bool         $sent_to_admin
 * @var bool         $plain_text
 * @var WC_Email     $email
 */

defined( 'ABSPATH' ) || exit;

$summary = ( class_exists( 'WQMS_Catering' ) && WQMS_Catering::is_catering_order( $order ) && WQMS_Catering_Payment::remaining( $order ) > 0 )
	? WQMS_Catering_Emails::invoice_data( $order )
	: null;

// A prepay catering order: the remaining balance is taken at the counter, and an order paid in full says so.
$prepay       = class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order );
$early        = $prepay && '' !== (string) $order->get_meta( WQMS_Catering_Prepay::META_SETTLED_EARLY, true );
$paid_in_full = $prepay && ! $early && WQMS_Catering_Payment::remaining( $order ) <= 0;
$early_owed   = 0.0;

if ( $early ) {
	foreach ( WQMS_Catering_Payment::payments( $order ) as $wqms_row ) {
		if ( isset( $wqms_row['kind'], $wqms_row['status'] ) && 'balance' === $wqms_row['kind'] && 'completed' === $wqms_row['status'] ) {
			$early_owed += (float) $wqms_row['amount'];
		}
	}
}

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: %s: customer first name. */
printf( esc_html__( 'Hi %s,', 'woocommerce-square-multi-store' ), esc_html( $order->get_billing_first_name() ) );
echo "\n\n";

if ( is_array( $store ) && '' !== (string) $store['name'] ) {
	/* translators: 1: order number, 2: store name. */
	printf( esc_html__( 'Your order #%1$s is prepared and ready for pickup from %2$s.', 'woocommerce-square-multi-store' ), esc_html( $order->get_order_number() ), esc_html( $store['name'] ) );
} else {
	/* translators: %s: order number. */
	printf( esc_html__( 'Your order #%s is prepared and ready for pickup.', 'woocommerce-square-multi-store' ), esc_html( $order->get_order_number() ) );
}
echo "\n\n";

if ( is_array( $store ) ) {
	if ( '' !== WQMS_Store::get_formatted_address( $store ) ) {
		echo esc_html( WQMS_Store::get_formatted_address( $store ) ) . "\n";
	}

	if ( ! empty( $store['phone'] ) ) {
		echo esc_html( $store['phone'] ) . "\n";
	}

	echo "\n";
}

if ( $summary ) {
	echo esc_html( sprintf( '%s: %s', __( 'Total', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $summary['total'] ) ) ) . "\n";
	echo esc_html( sprintf( '%s: %s', __( 'Paid so far', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $summary['paid'] ) ) ) . "\n";
	echo esc_html( sprintf( '%s: %s', __( 'Remaining payment', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $summary['owed'] ) ) ) . "\n\n";
	echo ( $prepay
		? esc_html__( 'Please pay the remaining payment at the counter when you collect your order (card, cash or QR code), or pay it online now.', 'woocommerce-square-multi-store' )
		: esc_html__( 'Please pay the remaining payment online now, or at the counter when you collect your order.', 'woocommerce-square-multi-store' )
	) . "\n";

	if ( '' !== $summary['pay_url'] ) {
		echo esc_html__( 'Pay Remaining:', 'woocommerce-square-multi-store' ) . ' ' . esc_url_raw( $summary['pay_url'] ) . "\n";
	}

	echo "\n";
}

if ( $early && $early_owed > 0 ) {
	/* translators: %s: amount. */
	echo esc_html( sprintf( __( 'Please pay the remaining %s at the counter when you collect your order (card, cash or QR code).', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $early_owed ) ) ) . "\n\n";
}

if ( $paid_in_full ) {
	echo esc_html__( 'Your order is paid in full. There is nothing left to pay: just collect it.', 'woocommerce-square-multi-store' ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
