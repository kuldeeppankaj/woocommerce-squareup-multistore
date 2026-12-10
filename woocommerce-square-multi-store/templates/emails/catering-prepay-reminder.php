<?php
/**
 * Customer email: a catering order is waiting for its upfront payment (HTML).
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
$due   = (float) $data['due_now'];
$after = max( 0.0, (float) $data['owed'] - $due );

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
	/* translators: 1: order number, 2: catering reference, 3: upfront amount. */
	echo wp_kses_post( sprintf( $after > 0 ? __( 'Your catering order #%1$s (%2$s) is saved, but it is not confirmed yet. To confirm it, please pay the upfront payment of <strong>%3$s</strong>.', 'woocommerce-square-multi-store' ) : __( 'Your catering order #%1$s (%2$s) is saved, but it is not confirmed yet. To confirm it, please pay <strong>%3$s</strong>, the full amount of your order.', 'woocommerce-square-multi-store' ), esc_html( $data['number'] ), esc_html( $data['reference'] ), esc_html( call_user_func( $m, $due ) ) ) );
	?>
</p>

<?php if ( '' !== $data['store_name'] ) : ?>
	<p>
		<?php
		/* translators: %s: store name. */
		echo wp_kses_post( sprintf( __( 'Pickup store: <strong>%s</strong>', 'woocommerce-square-multi-store' ), esc_html( $data['store_name'] ) ) );
		?>
	</p>
<?php endif; ?>

<?php if ( '' !== $data['pay_url'] ) : ?>
	<p style="margin:24px 0">
		<a href="<?php echo esc_url( $data['pay_url'] ); ?>" style="display:inline-block;padding:12px 24px;background:#5b6320;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:4px">
			<?php
			/* translators: %s: amount. */
			echo esc_html( sprintf( $after > 0 ? __( 'Pay upfront payment %s', 'woocommerce-square-multi-store' ) : __( 'Pay %s', 'woocommerce-square-multi-store' ), call_user_func( $m, $due ) ) );
			?>
		</a>
	</p>
<?php endif; ?>

<p>
	<?php
	/* translators: 1: order total, 2: amount paid at pickup. */
	echo $after > 0
		? esc_html( sprintf( __( 'The order total is %1$s. The remaining %2$s is paid when you collect your order.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ), call_user_func( $m, $after ) ) )
		: esc_html( sprintf( __( 'The order total is %s. Nothing is left to pay when you collect your order.', 'woocommerce-square-multi-store' ), call_user_func( $m, (float) $data['total'] ) ) );
	?>
</p>

<?php if ( '' !== $data['deadline'] ) : ?>
	<p>
		<?php
		/* translators: %s: date and time. */
		echo esc_html( sprintf( $after > 0 ? __( 'If we have not received the upfront payment by %s, your catering request will be cancelled automatically.', 'woocommerce-square-multi-store' ) : __( 'If we have not received the payment by %s, your catering request will be cancelled automatically.', 'woocommerce-square-multi-store' ), $data['deadline'] ) );
		?>
	</p>
<?php endif; ?>
<?php
do_action( 'woocommerce_email_footer', $email );
