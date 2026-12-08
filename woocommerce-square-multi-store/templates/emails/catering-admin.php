<?php
/**
 * Admin email: new catering request (HTML).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

$customer = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
?>
<p><?php esc_html_e( 'A new catering request has been submitted and is waiting for review.', 'woocommerce-square-multi-store' ); ?></p>

<p>
	<strong><?php esc_html_e( 'Order ID:', 'woocommerce-square-multi-store' ); ?></strong> #<?php echo esc_html( $order->get_order_number() ); ?><br />
	<strong><?php esc_html_e( 'Catering reference:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( (string) $order->get_meta( WQMS_Catering::META_REF, true ) ); ?><br />
	<strong><?php esc_html_e( 'Customer:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $customer ); ?><br />
	<strong><?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $order->get_billing_email() ); ?>
</p>

<p style="margin:24px 0">
	<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px"><?php esc_html_e( 'View Order', 'woocommerce-square-multi-store' ); ?></a>
</p>
<?php
do_action( 'woocommerce_email_footer', $email );
