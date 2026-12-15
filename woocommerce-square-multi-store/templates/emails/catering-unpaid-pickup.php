<?php
/**
 * Store and admin email: catering order picked up, balance unpaid (HTML).
 *
 * Same plain, table-based look as the catering invoice and the order confirmed email, with the brand logo at the top.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data          From WQMS_Catering_Emails::invoice_data().
 * @var string   $invoice       Square invoice number.
 * @var string   $email_heading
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

	<!-- Header: brand logo on the left, order details on the right -->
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
		<p style="margin:0 0 10px"><strong style="font-size:18px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $email_heading ); ?></strong></p>
		<p style="margin:0">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: order number, 2: amount still owed. */
					__( 'Order #%1$s has been marked as Picked up in Square, but the remaining balance of %2$s has not been received. Please collect the outstanding amount through the Square invoice listed below.', 'woocommerce-square-multi-store' ),
					$data['number'],
					call_user_func( $m, $data['owed'] )
				)
			);
			?>
		</p>
	</td></tr>

	<!-- What is owed -->
	<tr><td style="padding:16px 0 4px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $soft ); ?>"><tr><td style="padding:16px 18px;font-size:14px;line-height:1.6">
			<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Outstanding balance', 'woocommerce-square-multi-store' ); ?></span><br />
			<strong style="font-size:22px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( call_user_func( $m, $data['owed'] ) ); ?></strong>
			<?php if ( '' !== $invoice ) : ?>
				<br /><br />
				<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Square invoice', 'woocommerce-square-multi-store' ); ?></span><br />
				<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $invoice ); ?></strong>
			<?php endif; ?>
		</td></tr></table>
	</td></tr>

	<!-- Customer and pickup -->
	<tr><td style="padding:20px 0 18px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
			<td width="50%" valign="top" style="padding-right:12px;font-size:13px;line-height:1.6">
				<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Customer', 'woocommerce-square-multi-store' ); ?></strong><br />
				<strong><?php echo esc_html( $bill['name'] ); ?></strong><br />
				<?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['phone'] ); ?><br />
				<?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['email'] ); ?>
			</td>
			<td width="50%" valign="top" style="padding-left:12px;border-left:1px solid <?php echo esc_attr( $line ); ?>;font-size:13px;line-height:1.6">
				<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Pickup', 'woocommerce-square-multi-store' ); ?></strong><br />
				<?php if ( '' !== $store['name'] ) : ?><strong><?php echo esc_html( $store['name'] ); ?></strong><br /><?php endif; ?>
				<?php if ( '' !== $data['pickup'] ) : ?><?php echo esc_html( $data['pickup'] ); ?><br /><?php endif; ?>
				<?php if ( '' !== $store['address'] ) : ?><?php echo esc_html( $store['address'] ); ?><?php endif; ?>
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
			<tr><td colspan="2" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php esc_html_e( 'Paid to date', 'woocommerce-square-multi-store' ); ?></td><td align="right" style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( call_user_func( $m, $data['paid'] ) ); ?></td></tr>
			<tr><td colspan="2" style="padding:8px 10px;color:<?php echo esc_attr( $dark ); ?>"><strong><?php esc_html_e( 'Outstanding balance', 'woocommerce-square-multi-store' ); ?></strong></td><td align="right" style="padding:8px 10px"><strong><?php echo esc_html( call_user_func( $m, $data['owed'] ) ); ?></strong></td></tr>
		</table>
	</td></tr>

	<!-- Steps -->
	<tr><td style="padding:22px 0 0;font-size:14px;line-height:1.6">
		<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'How to settle this', 'woocommerce-square-multi-store' ); ?></strong>
		<ol style="margin:8px 0 0;padding-left:20px">
			<li style="margin-bottom:4px"><?php esc_html_e( 'In Square, go to Payments and invoices, then Invoices, and open the invoice listed above.', 'woocommerce-square-multi-store' ); ?></li>
			<li style="margin-bottom:4px"><?php esc_html_e( 'Record the payment on that invoice (cash, card or any other method).', 'woocommerce-square-multi-store' ); ?></li>
			<li><?php esc_html_e( 'No action is needed on the website. The order is marked Completed automatically once the invoice is paid, and the customer receives their paid-in-full confirmation.', 'woocommerce-square-multi-store' ); ?></li>
		</ol>
		<p style="margin:14px 0 0;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'If the customer has already left, please contact them using the details above.', 'woocommerce-square-multi-store' ); ?></p>
	</td></tr>

	<!-- Footer -->
	<tr><td align="center" style="padding:24px 0 0">
		<div style="border-top:2px solid <?php echo esc_attr( $brand ); ?>;padding-top:14px;font-size:12px;color:<?php echo esc_attr( $muted ); ?>">
			<?php
			/* translators: %s: site name. */
			echo esc_html( sprintf( __( 'This is an automated message from %s.', 'woocommerce-square-multi-store' ), $data['site'] ) );
			?>
		</div>
	</td></tr>
</table>
</td></tr></table>
</body>
</html>
