<?php
/**
 * Customer email: an unpaid catering request was cancelled (HTML).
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

do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p>
	<?php
	/* translators: %s: customer name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'woocommerce-square-multi-store' ), '' !== $data['billing']['name'] ? $data['billing']['name'] : __( 'there', 'woocommerce-square-multi-store' ) ) );
	?>
</p>
<p>
	<?php
	if ( '' !== $data['waited'] ) {
		/* translators: 1: order number, 2: catering reference, 3: how long, for example "1 day". */
		echo esc_html( sprintf( __( 'Your catering request #%1$s (%2$s) has been cancelled because we did not receive the upfront payment within %3$s.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'], $data['waited'] ) );
	} else {
		/* translators: 1: order number, 2: catering reference. */
		echo esc_html( sprintf( __( 'Your catering request #%1$s (%2$s) has been cancelled because we did not receive the upfront payment.', 'woocommerce-square-multi-store' ), $data['number'], $data['reference'] ) );
	}
	?>
</p>
<p><strong><?php esc_html_e( 'You have not been charged anything.', 'woocommerce-square-multi-store' ); ?></strong></p>

<table cellspacing="0" cellpadding="6" style="width:100%;border:1px solid #e5e5e5;margin-bottom:16px" border="1">
	<?php foreach ( $data['items'] as $item ) : ?>
		<tr>
			<td style="text-align:left"><?php echo esc_html( $item['name'] ); ?></td>
			<td style="text-align:center">&times; <?php echo esc_html( (string) $item['qty'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	<?php if ( '' !== $data['store_name'] ) : ?>
		<tr><td><?php esc_html_e( 'Pickup store', 'woocommerce-square-multi-store' ); ?></td><td style="text-align:right"><?php echo esc_html( $data['store_name'] ); ?></td></tr>
	<?php endif; ?>
	<tr><td><strong><?php esc_html_e( 'Order total', 'woocommerce-square-multi-store' ); ?></strong></td><td style="text-align:right"><strong><?php echo esc_html( call_user_func( $m, (float) $data['total'] ) ); ?></strong></td></tr>
</table>

<p><?php esc_html_e( 'If you would still like catering, please place a new request. We would be happy to help.', 'woocommerce-square-multi-store' ); ?></p>

<p style="margin:24px 0">
	<a href="<?php echo esc_url( $data['order_url'] ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px"><?php esc_html_e( 'Visit our website', 'woocommerce-square-multi-store' ); ?></a>
</p>
<?php
do_action( 'woocommerce_email_footer', $email );
