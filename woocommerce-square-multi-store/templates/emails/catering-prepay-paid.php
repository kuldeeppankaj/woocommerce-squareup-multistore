<?php
/**
 * Customer email: the remaining balance was received, catering order paid in full (HTML).
 *
 * Same plain, table-based look as the catering invoice and the order confirmed email.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data() plus payments, total_paid, last_amount,
 *                       last_method, last_date, status_label, status_text, picked_up.
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m     = array( 'WQMS_Catering_Emails', 'money' );
$brand = '#6b6e2d';
$dark  = '#4b4e20';
$soft  = '#eef0dc';
$line  = '#d9dbc8';
$ink   = '#222222';
$muted = '#666666';
$sans  = 'Arial,Helvetica,sans-serif';
$store = $data['store'];
$bill  = $data['billing'];
$first = trim( (string) $order->get_billing_first_name() );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo esc_html( $email_heading ); ?></title>
</head>
<body style="margin:0;padding:0;background:#ffffff;font-family:<?php echo $sans; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;color:<?php echo esc_attr( $ink ); ?>">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="width:100%;max-width:640px">

	<!-- Header: logo on the left, order details on the right -->
	<tr><td style="padding:0 0 16px;border-bottom:2px solid <?php echo esc_attr( $brand ); ?>">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
			<td style="vertical-align:middle">
				<?php if ( '' !== $data['logo'] ) : ?>
					<img src="<?php echo esc_url( $data['logo'] ); ?>" alt="<?php echo esc_attr( $data['site'] ); ?>" style="max-height:80px;max-width:260px;height:auto;border:0;display:block" />
				<?php else : ?>
					<span style="font-size:26px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $data['site'] ); ?></span>
				<?php endif; ?>
			</td>
			<td align="right" style="vertical-align:middle;font-size:13px;line-height:1.5;color:<?php echo esc_attr( $ink ); ?>">
				<?php esc_html_e( 'Order No.', 'woocommerce-square-multi-store' ); ?><br />
				<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>">#<?php echo esc_html( $data['number'] ); ?></strong><br />
				<?php if ( '' !== $data['reference'] ) : ?>
					<span style="color:<?php echo esc_attr( $muted ); ?>"><?php echo esc_html( $data['reference'] ); ?></span><br />
				<?php endif; ?>
				<?php echo esc_html( $data['date'] ); ?>
			</td>
		</tr></table>
	</td></tr>

	<!-- Message -->
	<tr><td style="padding:18px 0 4px;font-size:15px;line-height:1.6">
		<p style="margin:0 0 10px"><?php echo esc_html( '' !== $first ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'woocommerce-square-multi-store' ), $first ) : __( 'Hi,', 'woocommerce-square-multi-store' ) ); ?></p>
		<p style="margin:0">
			<?php
			/* translators: 1: amount just received, 2: order total. */
			echo wp_kses_post( sprintf( __( 'Thank you. We have received your remaining payment of <strong>%1$s</strong>. Your total of <strong>%2$s</strong> has now been received in full.', 'woocommerce-square-multi-store' ), esc_html( call_user_func( $m, (float) $data['last_amount'] ) ), esc_html( call_user_func( $m, (float) $data['total_paid'] ) ) ) );
			?>
		</p>
	</td></tr>

	<!-- Where the order stands -->
	<tr><td style="padding:16px 0 4px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $soft ); ?>"><tr><td style="padding:16px 18px;font-size:14px;line-height:1.6">
			<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Payment status', 'woocommerce-square-multi-store' ); ?></span><br />
			<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Paid in full', 'woocommerce-square-multi-store' ); ?></strong>
			<br /><br />
			<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Order status', 'woocommerce-square-multi-store' ); ?></span><br />
			<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $data['status_label'] ); ?></strong><br />
			<?php echo esc_html( $data['status_text'] ); ?>
		</td></tr></table>
	</td></tr>

	<!-- Buttons -->
	<tr><td align="left" style="padding:20px 0 24px;line-height:1">
		<a href="<?php echo esc_url( $data['view_url'] ); ?>" style="display:inline-block;margin:0 12px 12px 0;padding:12px 26px;background:<?php echo esc_attr( $brand ); ?>;border:2px solid <?php echo esc_attr( $brand ); ?>;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php esc_html_e( 'Track Order', 'woocommerce-square-multi-store' ); ?> &rarr;</a>
		<a href="<?php echo esc_url( $data['pdf_url'] ); ?>" style="display:inline-block;margin:0 0 12px;padding:11px 26px;background:#ffffff;border:1px solid <?php echo esc_attr( $brand ); ?>;color:<?php echo esc_attr( $brand ); ?>;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php esc_html_e( 'Download receipt (PDF)', 'woocommerce-square-multi-store' ); ?></a>
	</td></tr>

	<!-- Store and billing -->
	<tr><td style="padding:0 0 18px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
			<td width="50%" valign="top" style="padding-right:12px;font-size:13px;line-height:1.6">
				<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Pickup Store', 'woocommerce-square-multi-store' ); ?></strong><br />
				<?php if ( '' !== $store['name'] ) : ?><strong><?php echo esc_html( $store['name'] ); ?></strong><br /><?php endif; ?>
				<?php if ( '' !== $store['address'] ) : ?><?php echo esc_html( $store['address'] ); ?><br /><?php endif; ?>
				<?php if ( '' !== $store['phone'] ) : ?><?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['phone'] ); ?><br /><?php endif; ?>
				<?php if ( '' !== $store['email'] ) : ?><?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['email'] ); ?><br /><?php endif; ?>
				<?php if ( '' !== $store['abn'] ) : ?><?php esc_html_e( 'ABN:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['abn'] ); ?><?php endif; ?>
			</td>
			<td width="50%" valign="top" style="padding-left:12px;border-left:1px solid <?php echo esc_attr( $line ); ?>;font-size:13px;line-height:1.6">
				<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Bill To', 'woocommerce-square-multi-store' ); ?></strong><br />
				<strong><?php echo esc_html( $bill['name'] ); ?></strong><br />
				<?php if ( '' !== $bill['address'] ) : ?><?php echo esc_html( $bill['address'] ); ?><br /><?php endif; ?>
				<?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['email'] ); ?><br />
				<?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['phone'] ); ?>
			</td>
		</tr></table>
	</td></tr>

	<!-- Order summary -->
	<tr><td>
		<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Order Summary', 'woocommerce-square-multi-store' ); ?></strong>
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;font-size:14px;border:1px solid <?php echo esc_attr( $line ); ?>">
			<tr style="background:<?php echo esc_attr( $soft ); ?>;font-size:12px;color:<?php echo esc_attr( $dark ); ?>">
				<td style="padding:8px 10px"><strong><?php esc_html_e( 'Item', 'woocommerce-square-multi-store' ); ?></strong></td>
				<td align="center" style="padding:8px"><strong><?php esc_html_e( 'Qty', 'woocommerce-square-multi-store' ); ?></strong></td>
				<td align="right" style="padding:8px 10px"><strong><?php esc_html_e( 'Total (ex GST)', 'woocommerce-square-multi-store' ); ?></strong></td>
			</tr>
			<?php foreach ( $data['items'] as $item ) : ?>
				<tr>
					<td style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>">
						<?php echo esc_html( $item['name'] ); ?>
						<?php if ( '' !== trim( $item['meta'] ) ) : ?><br /><span style="font-size:12px;color:<?php echo esc_attr( $muted ); ?>"><?php echo esc_html( trim( $item['meta'] ) ); ?></span><?php endif; ?>
					</td>
					<td align="center" style="padding:8px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( (string) $item['qty'] ); ?></td>
					<td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( call_user_func( $m, $item['line_ex'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr><td colspan="2" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php esc_html_e( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ); ?></td><td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( call_user_func( $m, $data['subtotal'] ) ); ?></td></tr>
			<tr><td colspan="2" style="padding:4px 10px 8px"><?php echo esc_html( $data['gst_rate'] ? sprintf( '%s (%s%%)', $data['gst_label'], $data['gst_rate'] ) : $data['gst_label'] ); ?></td><td align="right" style="padding:4px 10px 8px"><?php echo esc_html( call_user_func( $m, $data['tax'] ) ); ?></td></tr>
			<tr style="background:<?php echo esc_attr( $soft ); ?>"><td colspan="2" style="padding:10px;font-size:16px;color:<?php echo esc_attr( $dark ); ?>"><strong><?php esc_html_e( 'Order Total', 'woocommerce-square-multi-store' ); ?></strong></td><td align="right" style="padding:10px;font-size:16px"><strong><?php echo esc_html( call_user_func( $m, $data['total'] ) ); ?></strong></td></tr>
			<?php foreach ( $data['payments'] as $pay ) : ?>
				<tr>
					<td colspan="2" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>">
						<strong><?php echo esc_html( $pay['label'] ); ?></strong>
						<?php echo esc_html( sprintf( /* translators: %s: payment method. */ __( '(received, %s)', 'woocommerce-square-multi-store' ), $pay['method'] ) ); ?>
						<?php if ( '' !== $pay['date'] ) : ?><br /><span style="font-size:12px;color:<?php echo esc_attr( $muted ); ?>"><?php echo esc_html( $pay['date'] ); ?></span><?php endif; ?>
					</td>
					<td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( call_user_func( $m, $pay['amount'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr style="background:<?php echo esc_attr( $soft ); ?>"><td colspan="2" style="padding:10px;color:<?php echo esc_attr( $dark ); ?>"><strong><?php esc_html_e( 'Total Paid', 'woocommerce-square-multi-store' ); ?></strong></td><td align="right" style="padding:10px"><strong><?php echo esc_html( call_user_func( $m, (float) $data['total_paid'] ) ); ?></strong></td></tr>
			<tr><td colspan="2" style="padding:8px 10px"><strong><?php esc_html_e( 'Balance Due', 'woocommerce-square-multi-store' ); ?></strong></td><td align="right" style="padding:8px 10px"><strong><?php echo esc_html( call_user_func( $m, 0.0 ) ); ?></strong></td></tr>
		</table>
	</td></tr>

	<!-- Footer -->
	<tr><td align="center" style="padding:24px 0 0">
		<div style="border-top:2px solid <?php echo esc_attr( $brand ); ?>;padding-top:16px;font-size:15px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>">
			<?php
			/* translators: %s: site name. */
			echo esc_html( sprintf( __( 'Thank you for choosing %s.', 'woocommerce-square-multi-store' ), $data['site'] ) );
			?>
		</div>
		<div style="font-size:13px;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'We look forward to serving you!', 'woocommerce-square-multi-store' ); ?></div>
	</td></tr>
</table>
</td></tr></table>
</body>
</html>
