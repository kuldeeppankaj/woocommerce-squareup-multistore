<?php
/**
 * Admin email: new review awaiting approval (HTML)
 *
 * @var WC_Order $order
 * @var int      $rating
 * @var string   $comment
 * @var string   $customer_name
 * @var bool     $is_catering
 * @var string   $moderate_url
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
	echo esc_html( sprintf(
		/* translators: 1: customer name, 2: order number. */
		__( '%1$s left a review for order #%2$s. It is waiting for your approval and is not on the website yet.', 'panpie' ),
		$customer_name,
		$order->get_order_number()
	) );
	?>
</p>

<table cellspacing="0" cellpadding="8" style="width:100%;border:1px solid #e4dfd1;margin:0 0 24px;" border="1">
	<tr>
		<th style="text-align:left;width:30%;"><?php esc_html_e( 'Rating', 'panpie' ); ?></th>
		<td><span style="color:#d99a00;font-size:18px;"><?php echo esc_html( Manoush_OR_Review::stars( $rating ) ); ?></span> (<?php echo esc_html( $rating ); ?>/5)</td>
	</tr>
	<tr>
		<th style="text-align:left;"><?php esc_html_e( 'Order type', 'panpie' ); ?></th>
		<td><?php echo $is_catering ? esc_html__( 'Catering', 'panpie' ) : esc_html__( 'Normal', 'panpie' ); ?></td>
	</tr>
	<tr>
		<th style="text-align:left;"><?php esc_html_e( 'Comment', 'panpie' ); ?></th>
		<td><?php echo esc_html( $comment ); ?></td>
	</tr>
</table>

<p style="margin:24px 0;text-align:center;">
	<a href="<?php echo esc_url( $moderate_url ); ?>" style="display:inline-block;background:#62652b;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 28px;border-radius:999px;">
		<?php esc_html_e( 'Approve or reject', 'panpie' ); ?>
	</a>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
