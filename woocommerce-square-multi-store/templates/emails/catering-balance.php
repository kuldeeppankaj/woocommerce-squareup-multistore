<?php
/**
 * Customer email: upfront payment received, pay the remaining balance of a catering order (HTML).
 *
 * Deliberately short: a message, the amount still owed and the Pay Remaining button. The full
 * invoice was sent once, when the order was approved.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data
 * @var string   $email_heading
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m   = array( 'WQMS_Catering_Emails', 'money' );
$due = $data['due_now'] > 0 ? $data['due_now'] : $data['owed'];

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
	/* translators: 1: order number, 2: catering reference, 3: remaining amount. */
	echo wp_kses_post( sprintf( __( 'Thank you, we have received your upfront payment for catering order #%1$s (%2$s). The remaining payment is <strong>%3$s</strong>. You can pay it online now, or at the counter when you collect your order.', 'woocommerce-square-multi-store' ), esc_html( $data['number'] ), esc_html( $data['reference'] ), esc_html( call_user_func( $m, $due ) ) ) );
	?>
</p>

<?php if ( '' !== $data['pay_url'] ) : ?>
	<p style="margin:24px 0">
		<a href="<?php echo esc_url( $data['pay_url'] ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px">
			<?php
			/* translators: %s: amount. */
			echo esc_html( sprintf( __( 'Pay Remaining %s', 'woocommerce-square-multi-store' ), call_user_func( $m, $due ) ) );
			?>
		</a>
	</p>
<?php endif; ?>
<?php
do_action( 'woocommerce_email_footer', $email );
