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

<?php
// Five stars, each a link that opens the review form with that star already chosen. Opening it saves nothing; the customer
// still presses Submit. (A star is plain text, so it shows in every mail app, with or without images.)
$stars = array();
for ( $i = 1; $i <= 5; $i++ ) {
	$stars[ $i ] = class_exists( 'Manoush_OR_Request' ) ? Manoush_OR_Request::review_url( $order, $i ) : $review_url;
}
?>
<p style="margin:24px 0 4px;text-align:center;font-size:14px;color:#5c5c52;">
	<?php esc_html_e( 'Tap a star to rate your order', 'panpie' ); ?>
</p>
<p style="margin:0 0 8px;text-align:center;font-size:40px;line-height:1.1;letter-spacing:6px;">
	<?php foreach ( $stars as $i => $star_url ) : ?>
		<a href="<?php echo esc_url( $star_url ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ _n( '%d star', '%d stars', $i, 'panpie' ), $i ) ); ?>" style="color:#d99a00;text-decoration:none;">&#9733;</a>
	<?php endforeach; ?>
</p>

<p style="margin:20px 0 28px;text-align:center;">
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
