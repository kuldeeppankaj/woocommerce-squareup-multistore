<?php
/**
 * Admin email: a catering order has been paid upfront and confirmed (HTML).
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
$bill  = $data['billing'];
$store = $data['store'];

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p><?php echo (float) $data['balance'] > 0 ? esc_html__( 'A customer has paid the upfront payment for a catering order, so it is confirmed and now Preparing. Nothing needs approving: the store manages it from Square.', 'woocommerce-square-multi-store' ) : esc_html__( 'A customer has paid a catering order in full (it was under the upfront-payment threshold), so it is confirmed and now Preparing. Nothing needs approving and nothing is left to collect: the store manages it from Square.', 'woocommerce-square-multi-store' ); ?></p>

<p>
	<strong><?php esc_html_e( 'Order ID:', 'woocommerce-square-multi-store' ); ?></strong> #<?php echo esc_html( $data['number'] ); ?><br />
	<strong><?php esc_html_e( 'Catering reference:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['reference'] ); ?><br />
	<strong><?php esc_html_e( 'Customer:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['name'] ); ?><br />
	<strong><?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['phone'] ); ?><br />
	<strong><?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $bill['email'] ); ?><br />
	<strong><?php esc_html_e( 'Pickup store:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( '' !== $store['name'] ? $store['name'] : '-' ); ?>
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
	<tr><td colspan="2" style="text-align:right"><strong><?php esc_html_e( 'Order total', 'woocommerce-square-multi-store' ); ?></strong></td><td style="text-align:right"><strong><?php echo esc_html( call_user_func( $m, (float) $data['total'] ) ); ?></strong></td></tr>
	<tr>
		<td colspan="2" style="text-align:right">
			<?php echo (float) $data['balance'] > 0 ? esc_html__( 'Upfront payment received', 'woocommerce-square-multi-store' ) : esc_html__( 'Payment received in full', 'woocommerce-square-multi-store' ); ?>
			<?php echo '' !== $data['paid_via'] ? esc_html( '(' . $data['paid_via'] . ')' ) : ''; ?>
		</td>
		<td style="text-align:right"><?php echo esc_html( call_user_func( $m, (float) $data['paid'] ) ); ?></td>
	</tr>
	<tr><td colspan="2" style="text-align:right"><?php esc_html_e( 'Remaining (paid at pickup)', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( call_user_func( $m, (float) $data['balance'] ) ); ?></td></tr>
</table>

<p style="margin:24px 0">
	<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px"><?php esc_html_e( 'View Order', 'woocommerce-square-multi-store' ); ?></a>
</p>
<?php
do_action( 'woocommerce_email_footer', $email );
