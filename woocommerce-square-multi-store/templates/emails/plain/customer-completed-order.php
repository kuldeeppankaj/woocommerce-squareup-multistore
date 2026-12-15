<?php
/**
 * Customer "order picked up / completed" email (plain text).
 *
 * A thank-you only: no order table and no customer details.
 *
 * Override in your theme at woocommerce/emails/plain/customer-completed-order.php.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: %s: customer first name. */
printf( esc_html__( 'Hi %s,', 'woocommerce-square-multi-store' ), esc_html( $order->get_billing_first_name() ) );
echo "\n\n";

/* translators: %s: order number. */
printf( esc_html__( 'Thank you for your order #%s. We hope you enjoy it, and we look forward to seeing you again soon.', 'woocommerce-square-multi-store' ), esc_html( $order->get_order_number() ) );
echo "\n\n";

// A catering order that went through the prepay journey, or whose balance was on a Square invoice: say it is paid in full, and how.
if ( ( ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) || ( class_exists( 'WQMS_Square_Invoice' ) && WQMS_Square_Invoice::has_invoice( $order ) ) ) && WQMS_Catering_Payment::remaining( $order ) <= 0 ) {
	echo esc_html__( 'Your catering order is paid in full. Nothing more is owed.', 'woocommerce-square-multi-store' ) . "\n";

	foreach ( WQMS_Catering_Payment::payments( $order ) as $wqms_row ) {
		if ( empty( $wqms_row['status'] ) || 'completed' !== $wqms_row['status'] ) {
			continue;
		}

		echo esc_html(
			sprintf(
				/* translators: 1: Upfront payment or Remaining payment, 2: payment method, 3: amount. */
				__( '%1$s (%2$s): %3$s', 'woocommerce-square-multi-store' ),
				isset( $wqms_row['kind'] ) && 'balance' === $wqms_row['kind'] ? __( 'Remaining payment', 'woocommerce-square-multi-store' ) : __( 'Upfront payment', 'woocommerce-square-multi-store' ),
				WQMS_Catering_Payment::method_label( isset( $wqms_row['method'] ) ? $wqms_row['method'] : '' ),
				WQMS_Catering_Emails::money( (float) $wqms_row['amount'] )
			)
		) . "\n";
	}

	/* translators: %s: total paid. */
	echo esc_html( sprintf( __( 'Total paid: %s', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( WQMS_Catering_Payment::paid_total( $order ) ) ) ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
