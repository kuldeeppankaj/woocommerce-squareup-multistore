<?php
/**
 * Store owner email: catering order confirmed (HTML).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data().
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m    = array( 'WQMS_Catering_Emails', 'money' );
$bill = $data['billing'];

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p>
	<?php
	if ( 'store' === $data['via'] ) {
		esc_html_e( 'The customer has confirmed they will pay at the store. The order is now Preparing.', 'woocommerce-square-multi-store' );
	} elseif ( 'recorded' === $data['via'] ) {
		esc_html_e( 'The upfront deposit has been recorded. The order is now Preparing.', 'woocommerce-square-multi-store' );
	} elseif ( 'waived' === $data['via'] ) {
		esc_html_e( 'No upfront deposit was asked for. The order is now Preparing.', 'woocommerce-square-multi-store' );
	} elseif ( '' === $data['via'] ) {
		esc_html_e( 'The order is now Preparing.', 'woocommerce-square-multi-store' );
	} else {
		esc_html_e( 'The customer has paid the upfront deposit online. The order is now Preparing.', 'woocommerce-square-multi-store' );
	}
	?>
</p>

<p>
	<strong><?php esc_html_e( 'Order ID:', 'woocommerce-square-multi-store' ); ?></strong> #<?php echo esc_html( $data['number'] ); ?><br />
	<strong><?php esc_html_e( 'Catering reference:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['reference'] ); ?><br />
	<strong><?php esc_html_e( 'Customer:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['name'] ); ?><br />
	<strong><?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['phone'] ); ?><br />
	<strong><?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['email'] ); ?>
	<?php if ( '' !== $data['pickup'] ) : ?><br /><strong><?php esc_html_e( 'Pickup date and time:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['pickup'] ); ?><?php endif; ?>
</p>

<table cellspacing="0" cellpadding="6" style="width:100%;border:1px solid #e5e5e5;margin-bottom:16px" border="1">
	<?php foreach ( $data['items'] as $item ) : ?>
		<tr>
			<td style="text-align:left"><?php echo esc_html( $item['name'] ); ?></td>
			<td style="text-align:center">&times; <?php echo esc_html( (string) $item['qty'] ); ?></td>
			<td style="text-align:right"><?php echo esc_html( call_user_func( $m, $item['line'] ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	<tr><td colspan="2" style="text-align:right"><?php esc_html_e( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( call_user_func( $m, $data['subtotal'] ) ); ?></td></tr>
	<tr><td colspan="2" style="text-align:right"><?php echo esc_html( $data['gst_label'] ); ?></td><td style="text-align:right"><?php echo esc_html( call_user_func( $m, $data['tax'] ) ); ?></td></tr>
	<tr><td colspan="2" style="text-align:right"><strong><?php esc_html_e( 'Total', 'woocommerce-square-multi-store' ); ?></strong></td><td style="text-align:right"><strong><?php echo esc_html( call_user_func( $m, $data['total'] ) ); ?></strong></td></tr>
	<tr><td colspan="2" style="text-align:right"><?php esc_html_e( 'Upfront deposit', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( call_user_func( $m, $data['deposit'] ) ); ?></td></tr>
	<tr><td colspan="2" style="text-align:right"><?php esc_html_e( 'Remaining payment', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( call_user_func( $m, $data['remaining'] ) ); ?></td></tr>
</table>

<p><em>
	<?php
	if ( 'store' === $data['via'] ) {
		esc_html_e( 'Collect the upfront deposit and the remaining payment from the customer at the store.', 'woocommerce-square-multi-store' );
	} else {
		esc_html_e( 'Collect the remaining payment from the customer at the store.', 'woocommerce-square-multi-store' );
	}
	?>
</em></p>

<?php $wqms_invoice_help = class_exists( 'WQMS_Square_Invoice' ) ? WQMS_Square_Invoice::store_instruction( $order ) : ''; ?>
<?php if ( '' !== $wqms_invoice_help ) : ?>
	<p><strong><?php esc_html_e( 'Manage this order in Square:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $wqms_invoice_help ); ?></p>
<?php elseif ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) : ?>
	<p><strong><?php esc_html_e( 'Manage this order in Square:', 'woocommerce-square-multi-store' ); ?></strong> <?php esc_html_e( 'set it to In progress, Ready and Picked up there, and take the remaining payment at the counter. The website follows automatically.', 'woocommerce-square-multi-store' ); ?></p>
<?php endif; ?>

<p style="margin:24px 0">
	<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px"><?php esc_html_e( 'View Order', 'woocommerce-square-multi-store' ); ?></a>
</p>
<?php
do_action( 'woocommerce_email_footer', $email );
