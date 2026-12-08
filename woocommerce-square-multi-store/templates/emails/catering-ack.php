<?php
/**
 * Customer email: your catering request has been received (HTML).
 *
 * Same look as the admin's new-request email: WooCommerce's header and footer,
 * a few lines of text, bold labels.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

$name = trim( $order->get_billing_first_name() );
?>
<p>
	<?php
	/* translators: %s: customer first name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'woocommerce-square-multi-store' ), '' !== $name ? $name : __( 'there', 'woocommerce-square-multi-store' ) ) );
	?>
</p>

<p><?php esc_html_e( 'Thank you for your catering request. Your order is currently under review.', 'woocommerce-square-multi-store' ); ?></p>

<p>
	<strong><?php esc_html_e( 'Order ID:', 'woocommerce-square-multi-store' ); ?></strong> #<?php echo esc_html( $order->get_order_number() ); ?><br />
	<strong><?php esc_html_e( 'Catering reference:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( (string) $order->get_meta( WQMS_Catering::META_REF, true ) ); ?>
</p>

<p><?php esc_html_e( 'Our team will contact you shortly.', 'woocommerce-square-multi-store' ); ?></p>
<?php
do_action( 'woocommerce_email_footer', $email );
