<?php
/**
 * Customer email: catering order approved, with the invoice (HTML).
 *
 * Plain and professional: brand logo and brand green, no decoration. A self-contained, table-based
 * layout with inline styles so it holds up in mail apps. It does not use WooCommerce's header and
 * footer: it has its own.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data().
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
$has_dp = $data['deposit'] > 0;
$first  = trim( (string) $order->get_billing_first_name() );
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
	<tr><td style="padding:12px 0 4px;font-size:15px;line-height:1.5">
		<p style="margin:0 0 8px"><?php echo esc_html( '' !== $first ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'woocommerce-square-multi-store' ), $first ) : __( 'Hi,', 'woocommerce-square-multi-store' ) ); ?></p>
		<p style="margin:0"><?php esc_html_e( 'Your catering order is approved. Pay the upfront payment below to confirm it, or let us know you will pay at the store.', 'woocommerce-square-multi-store' ); ?></p>
	</td></tr>

	<!-- Buttons -->
	<tr><td align="left" style="padding:16px 0 20px">
		<?php if ( $has_dp && '' !== $data['pay_url'] ) : ?>
			<a href="<?php echo esc_url( $data['pay_url'] ); ?>" style="display:inline-block;margin:4px;padding:6px 20px;background:<?php echo esc_attr( $brand ); ?>;border:2px solid <?php echo esc_attr( $brand ); ?>;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;border-radius:50px"><?php esc_html_e( 'Pay Upfront Payment', 'woocommerce-square-multi-store' ); ?></a>
		<?php endif; ?>
		<a href="<?php echo esc_url( $data['view_url'] ); ?>" style="display:inline-block;margin:4px;padding:6px 20px;background:#ffffff;border:1px solid <?php echo esc_attr( $brand ); ?>;color:<?php echo esc_attr( $brand ); ?>;text-decoration:none;font-weight:600;font-size:14px;border-radius:50px"><?php esc_html_e( 'Track Order', 'woocommerce-square-multi-store' ); ?> &rarr;</a>

		<a href="<?php echo esc_url( $data['pdf_url'] ); ?>" style="color:<?php echo esc_attr( $brand ); ?>;font-weight:bold"><?php esc_html_e( 'Download invoice (PDF)', 'woocommerce-square-multi-store' ); ?></a>
	</td></tr>

	<!-- Store and billing -->
	<tr><td style="padding:0 0 14px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
			<td width="50%" valign="top" style="padding-right:12px;font-size:13px;line-height:1.6">
				<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Store Information', 'woocommerce-square-multi-store' ); ?></strong><br />
				<?php if ( '' !== $data['pickup'] ) : ?><strong><?php esc_html_e( 'Pickup:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['pickup'] ); ?><br /><?php endif; ?>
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

	<!-- Pickup -->
	<tr><td style="padding:10px 12px;background:<?php echo esc_attr( $soft ); ?>;font-size:13px">
		<strong style="color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Pickup Details', 'woocommerce-square-multi-store' ); ?></strong><br />
		<span style="color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Your store will confirm your pickup time with you.', 'woocommerce-square-multi-store' ); ?></span>
	</td></tr>
	<tr><td style="height:16px;line-height:16px;font-size:0">&nbsp;</td></tr>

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
			<tr><td colspan="2" style="padding:8px 10px"><strong><?php esc_html_e( 'Upfront Payment', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $has_dp ? sprintf( /* translators: %s: percentage. */ __( '(%s%%, due now)', 'woocommerce-square-multi-store' ), $data['percent'] ) : __( '(none required)', 'woocommerce-square-multi-store' ) ); ?></td><td align="right" style="padding:8px 10px"><?php echo esc_html( call_user_func( $m, $data['deposit'] ) ); ?></td></tr>
			<tr><td colspan="2" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><strong><?php esc_html_e( 'Remaining Balance', 'woocommerce-square-multi-store' ); ?></strong> <?php esc_html_e( '(payable on pickup)', 'woocommerce-square-multi-store' ); ?></td><td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><strong><?php echo esc_html( call_user_func( $m, $data['remaining'] ) ); ?></strong></td></tr>
		</table>
	</td></tr>

	<!-- Footer -->
	<tr><td align="center" style="padding:20px 0 0;border-top:2px solid <?php echo esc_attr( $brand ); ?>;margin-top:20px">
		<div style="margin-top:14px;font-size:15px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>">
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
