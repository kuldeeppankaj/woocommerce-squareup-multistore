<?php
/**
 * Customer "order ready for pickup" email (HTML).
 *
 * A short message: no order table and no customer details. A catering order that still owes
 * money also gets a quick summary of what is left to pay.
 *
 * Override in your theme at woocommerce/emails/customer-prepared-order.php.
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

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p>
	<?php
	/* translators: %s: customer first name. */
	printf( esc_html__( 'Hi %s,', 'woocommerce-square-multi-store' ), esc_html( $order->get_billing_first_name() ) );
	?>
</p>
<p>
	<?php
	if ( is_array( $store ) && '' !== (string) $store['name'] ) {
		/* translators: 1: order number, 2: store name. */
		printf( esc_html__( 'Your order #%1$s is prepared and ready for pickup from %2$s.', 'woocommerce-square-multi-store' ), esc_html( $order->get_order_number() ), esc_html( $store['name'] ) );
	} else {
		/* translators: %s: order number. */
		printf( esc_html__( 'Your order #%s is prepared and ready for pickup.', 'woocommerce-square-multi-store' ), esc_html( $order->get_order_number() ) );
	}
	?>
</p>

<?php if ( is_array( $store ) && ( '' !== WQMS_Store::get_formatted_address( $store ) || ! empty( $store['phone'] ) ) ) : ?>
	<p>
		<?php if ( '' !== WQMS_Store::get_formatted_address( $store ) ) : ?>
			<?php echo esc_html( WQMS_Store::get_formatted_address( $store ) ); ?>
		<?php endif; ?>
		<?php if ( ! empty( $store['phone'] ) ) : ?>
			<br /><?php echo esc_html( $store['phone'] ); ?>
		<?php endif; ?>
	</p>
<?php endif; ?>

<?php if ( $summary ) : ?>
	<table cellspacing="0" cellpadding="6" style="width:100%;border:1px solid #e5e5e5;margin-bottom:16px" border="1">
		<tr><td><?php esc_html_e( 'Total', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( WQMS_Catering_Emails::money( $summary['total'] ) ); ?></td></tr>
		<tr><td><?php esc_html_e( 'Paid so far', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( WQMS_Catering_Emails::money( $summary['paid'] ) ); ?></td></tr>
		<tr><td><strong><?php esc_html_e( 'Remaining payment', 'woocommerce-square-multi-store' ); ?></strong></td><td style="text-align:right"><strong><?php echo esc_html( WQMS_Catering_Emails::money( $summary['owed'] ) ); ?></strong></td></tr>
	</table>
	<p>
		<?php
		if ( $prepay ) {
			esc_html_e( 'Please pay the remaining payment at the counter when you collect your order (card, cash or QR code), or pay it online now.', 'woocommerce-square-multi-store' );
		} else {
			esc_html_e( 'Please pay the remaining payment online now, or at the counter when you collect your order.', 'woocommerce-square-multi-store' );
		}
		?>
	</p>
	<?php if ( '' !== $summary['pay_url'] ) : ?>
		<p style="margin:24px 0">
			<a href="<?php echo esc_url( $summary['pay_url'] ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px">
				<?php
				/* translators: %s: amount. */
				echo esc_html( sprintf( __( 'Pay Remaining %s', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $summary['due_now'] > 0 ? $summary['due_now'] : $summary['owed'] ) ) );
				?>
			</a>
		</p>
	<?php endif; ?>
<?php endif; ?>

<?php if ( $early && $early_owed > 0 ) : ?>
	<p>
		<strong>
			<?php
			/* translators: %s: amount. */
			echo esc_html( sprintf( __( 'Please pay the remaining %s at the counter when you collect your order (card, cash or QR code).', 'woocommerce-square-multi-store' ), WQMS_Catering_Emails::money( $early_owed ) ) );
			?>
		</strong>
	</p>
<?php endif; ?>

<?php if ( $paid_in_full ) : ?>
	<p><strong><?php esc_html_e( 'Your order is paid in full. There is nothing left to pay: just collect it.', 'woocommerce-square-multi-store' ); ?></strong></p>
<?php endif; ?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
