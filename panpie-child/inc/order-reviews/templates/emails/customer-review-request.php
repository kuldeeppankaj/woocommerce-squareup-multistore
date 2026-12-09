<?php
/**
 * Customer email: how was your order? (HTML)
 *
 * Override by copying to your-theme/woocommerce/emails/customer-review-request.php
 *
 * @var WC_Order $order
 * @var string   $review_url
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p>
	<?php
	$first = trim( (string) $order->get_billing_first_name() );
	echo esc_html( '' !== $first ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'panpie' ), $first ) : __( 'Hi,', 'panpie' ) );
	?>
</p>

<p>
	<?php
	echo esc_html( sprintf(
		/* translators: %s: order number. */
		__( 'Thank you for picking up order #%s. We would love to know how it went. It only takes a minute.', 'panpie' ),
		$order->get_order_number()
	) );
	?>
</p>

<p style="margin:28px 0;text-align:center;">
	<a href="<?php echo esc_url( $review_url ); ?>" style="display:inline-block;background:#62652b;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 32px;border-radius:999px;">
		<?php esc_html_e( 'Rate Your Order', 'panpie' ); ?>
	</a>
</p>

<p style="font-size:13px;color:#5c5c52;">
	<?php esc_html_e( 'If the button does not work, copy this link into your browser:', 'panpie' ); ?><br>
	<a href="<?php echo esc_url( $review_url ); ?>"><?php echo esc_html( $review_url ); ?></a>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
