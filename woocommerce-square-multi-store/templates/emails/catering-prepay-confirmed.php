<?php
/**
 * Customer email: upfront payment received, catering order confirmed (HTML).
 *
 * Same plain, table-based look as the catering invoice (brand logo and green, inline styles, its own
 * header and footer). Says where the order stands and what happens next.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data() plus status_label, upfront_paid, balance, paid_on.
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$m      = array( 'WQMS_Catering_Emails', 'money' );
$brand  = '#6b6e2d';
$dark   = '#4b4e20';
$soft   = '#eef0dc';
$line   = '#d9dbc8';
$ink    = '#222222';
$muted  = '#666666';
$sans   = 'Arial,Helvetica,sans-serif';
$store  = $data['store'];
$bill   = $data['billing'];
$first  = trim( (string) $order->get_billing_first_name() );
$sname  = '' !== $store['name'] ? $store['name'] : __( 'your store', 'woocommerce-square-multi-store' );
$owed   = (float) $data['balance'];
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
			/* translators: %s: upfront amount paid. */
			echo wp_kses_post( sprintf( $owed > 0
					? __( 'Thank you. We have received your upfront payment of <strong>%s</strong>, so your catering order is confirmed.', 'woocommerce-square-multi-store' )
					: __( 'Thank you. We have received your payment of <strong>%s</strong>, so your catering order is confirmed and paid in full.', 'woocommerce-square-multi-store' ), esc_html( call_user_func( $m, (float) $data['upfront_paid'] ) ) ) );
			?>
		</p>
	</td></tr>

	<!-- Where the order stands -->
	<tr><td style="padding:16px 0 4px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $soft ); ?>"><tr><td style="padding:16px 18px;font-size:14px;line-height:1.6">
			<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Order status', 'woocommerce-square-multi-store' ); ?></span><br />
			<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $data['status_label'] ); ?></strong><br />
			<?php
			/* translators: %s: store name. */
			echo esc_html( ! empty( $data['awaiting'] )
				? sprintf( __( '%s has received your order and will start preparing it soon. We will email you as soon as it is ready for pickup.', 'woocommerce-square-multi-store' ), $sname )
				: sprintf( __( '%s is preparing your order. We will email you as soon as it is ready for pickup.', 'woocommerce-square-multi-store' ), $sname ) );
			?>
			<?php if ( '' !== $data['pickup'] ) : ?>
				<br /><strong><?php esc_html_e( 'Your pickup:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['pickup'] ); ?>
			<?php endif; ?>
		</td></tr></table>
	</td></tr>

	<!-- What happens next -->
	<tr><td style="padding:18px 0 0;font-size:14px;line-height:1.6">
		<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'What happens next', 'woocommerce-square-multi-store' ); ?></strong>
		<ol style="margin:8px 0 0;padding-left:20px">
			<li><?php
				if ( '' !== $data['pickup'] ) {
					/* translators: 1: store name, 2: pickup date and time. */
					echo esc_html( sprintf( __( '%1$s prepares your order for pickup on %2$s.', 'woocommerce-square-multi-store' ), $sname, $data['pickup'] ) );
				} else {
					/* translators: %s: store name. */
					echo esc_html( sprintf( __( '%s prepares your order. Your store may contact you to confirm your pickup time.', 'woocommerce-square-multi-store' ), $sname ) );
				}
			?></li>
			<li><?php esc_html_e( 'We email you when your order is ready for pickup.', 'woocommerce-square-multi-store' ); ?></li>
			<li>
				<?php
				if ( $owed > 0 ) {
					/* translators: %s: remaining amount. */
					echo esc_html( sprintf( __( 'Collect your order and pay the remaining %s at the store, by card, cash or QR code. You can also pay it online before you come.', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) );
				} else {
					esc_html_e( 'Collect your order. Nothing more is owed.', 'woocommerce-square-multi-store' );
				}
				?>
			</li>
		</ol>
	</td></tr>

	<!-- Buttons -->
	<tr><td align="left" style="padding:20px 0 24px;line-height:1">
		<a href="<?php echo esc_url( $data['view_url'] ); ?>" style="display:inline-block;margin:0 12px 12px 0;padding:12px 26px;background:<?php echo esc_attr( $brand ); ?>;border:2px solid <?php echo esc_attr( $brand ); ?>;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php esc_html_e( 'Track Order', 'woocommerce-square-multi-store' ); ?> &rarr;</a>
		<?php if ( $owed > 0 && '' !== $data['pay_url'] ) : ?>
			<a href="<?php echo esc_url( $data['pay_url'] ); ?>" style="display:inline-block;margin:0 0 12px;padding:11px 26px;background:#ffffff;border:2px solid <?php echo esc_attr( $brand ); ?>;color:<?php echo esc_attr( $brand ); ?>;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php echo esc_html( sprintf( /* translators: %s: amount. */ __( 'Pay remaining %s online', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) ); ?></a>
		<?php endif; ?>
		<br />
		<a href="<?php echo esc_url( $data['pdf_url'] ); ?>" style="display:inline-block;padding:4px 0;font-size:14px;line-height:1.4;color:<?php echo esc_attr( $brand ); ?>;font-weight:bold"><?php esc_html_e( 'Download invoice (PDF)', 'woocommerce-square-multi-store' ); ?></a>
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
			<tr>
				<td colspan="2" style="padding:8px 10px">
					<strong><?php echo $owed > 0 ? esc_html__( 'Upfront Payment', 'woocommerce-square-multi-store' ) : esc_html__( 'Payment in Full', 'woocommerce-square-multi-store' ); ?></strong>
					<?php echo esc_html( sprintf( /* translators: %s: payment method. */ __( '(received, %s)', 'woocommerce-square-multi-store' ), '' !== $data['paid_via'] ? $data['paid_via'] : strtolower( $data['payment_method'] ) ) ); ?>
					<?php if ( '' !== $data['paid_on'] ) : ?><br /><span style="font-size:12px;color:<?php echo esc_attr( $muted ); ?>"><?php echo esc_html( $data['paid_on'] ); ?></span><?php endif; ?>
				</td>
				<td align="right" style="padding:8px 10px"><?php echo esc_html( call_user_func( $m, (float) $data['upfront_paid'] ) ); ?></td>
			</tr>
			<?php if ( $owed > 0 ) : ?>
			<tr><td colspan="2" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><strong><?php esc_html_e( 'Remaining Balance', 'woocommerce-square-multi-store' ); ?></strong> <?php esc_html_e( '(payable on pickup)', 'woocommerce-square-multi-store' ); ?></td><td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><strong><?php echo esc_html( call_user_func( $m, $owed ) ); ?></strong></td></tr>
			<?php endif; ?>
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
