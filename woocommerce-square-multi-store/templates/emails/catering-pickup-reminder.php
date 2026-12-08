<?php
/**
 * Customer email: your catering pickup is coming up (HTML).
 *
 * Same plain, table-based look as the other catering emails.
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data() plus owed and ready.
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
$first = trim( (string) $order->get_billing_first_name() );
$sname = '' !== $store['name'] ? $store['name'] : __( 'your store', 'woocommerce-square-multi-store' );
$owed  = (float) $data['owed'];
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

	<!-- Header -->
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
					<span style="color:<?php echo esc_attr( $muted ); ?>"><?php echo esc_html( $data['reference'] ); ?></span>
				<?php endif; ?>
			</td>
		</tr></table>
	</td></tr>

	<!-- Message -->
	<tr><td style="padding:18px 0 4px;font-size:15px;line-height:1.6">
		<p style="margin:0 0 10px"><?php echo esc_html( '' !== $first ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'woocommerce-square-multi-store' ), $first ) : __( 'Hi,', 'woocommerce-square-multi-store' ) ); ?></p>
		<p style="margin:0">
			<?php
			echo esc_html(
				$data['ready']
					? __( 'A friendly reminder: your catering order is ready and your pickup is coming up.', 'woocommerce-square-multi-store' )
					: __( 'A friendly reminder: your catering pickup is coming up and your order is being prepared.', 'woocommerce-square-multi-store' )
			);
			?>
		</p>
	</td></tr>

	<!-- Pickup -->
	<tr><td style="padding:16px 0 4px">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $soft ); ?>"><tr><td style="padding:16px 18px;font-size:14px;line-height:1.6">
			<span style="font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:<?php echo esc_attr( $muted ); ?>"><?php esc_html_e( 'Your pickup', 'woocommerce-square-multi-store' ); ?></span><br />
			<strong style="font-size:20px;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $data['pickup'] ); ?></strong><br />
			<strong><?php echo esc_html( $sname ); ?></strong>
			<?php if ( '' !== $store['address'] ) : ?><br /><?php echo esc_html( $store['address'] ); ?><?php endif; ?>
			<?php if ( '' !== $store['phone'] ) : ?><br /><?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['phone'] ); ?><?php endif; ?>
		</td></tr></table>
	</td></tr>

	<!-- What to pay -->
	<tr><td style="padding:16px 0 0;font-size:14px;line-height:1.6">
		<?php if ( $owed > 0 ) : ?>
			<?php
			/* translators: %s: remaining amount. */
			echo esc_html( sprintf( __( 'Please bring the remaining %s. You can pay at the store by card, cash or QR code.', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) );
			?>
		<?php else : ?>
			<?php esc_html_e( 'Your order is paid in full. Just collect it.', 'woocommerce-square-multi-store' ); ?>
		<?php endif; ?>
		<?php esc_html_e( 'If you need to change your pickup time, please contact the store.', 'woocommerce-square-multi-store' ); ?>
	</td></tr>

	<!-- Buttons -->
	<tr><td align="left" style="padding:20px 0 24px;line-height:1">
		<a href="<?php echo esc_url( $data['view_url'] ); ?>" style="display:inline-block;margin:0 12px 12px 0;padding:12px 26px;background:<?php echo esc_attr( $brand ); ?>;border:2px solid <?php echo esc_attr( $brand ); ?>;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php esc_html_e( 'Track Order', 'woocommerce-square-multi-store' ); ?> &rarr;</a>
		<?php if ( $owed > 0 && '' !== $data['pay_url'] ) : ?>
			<a href="<?php echo esc_url( $data['pay_url'] ); ?>" style="display:inline-block;margin:0 0 12px;padding:11px 26px;background:#ffffff;border:2px solid <?php echo esc_attr( $brand ); ?>;color:<?php echo esc_attr( $brand ); ?>;text-decoration:none;font-weight:600;font-size:14px;line-height:1.2;border-radius:50px"><?php echo esc_html( sprintf( /* translators: %s: amount. */ __( 'Pay remaining %s online', 'woocommerce-square-multi-store' ), call_user_func( $m, $owed ) ) ); ?></a>
		<?php endif; ?>
	</td></tr>

	<!-- Order summary -->
	<tr><td>
		<strong style="font-size:15px;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'Order Summary', 'woocommerce-square-multi-store' ); ?></strong>
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;font-size:14px;border:1px solid <?php echo esc_attr( $line ); ?>">
			<tr style="background:<?php echo esc_attr( $soft ); ?>;font-size:12px;color:<?php echo esc_attr( $dark ); ?>">
				<td style="padding:8px 10px"><strong><?php esc_html_e( 'Item', 'woocommerce-square-multi-store' ); ?></strong></td>
				<td align="center" style="padding:8px"><strong><?php esc_html_e( 'Qty', 'woocommerce-square-multi-store' ); ?></strong></td>
			</tr>
			<?php foreach ( $data['items'] as $item ) : ?>
				<tr>
					<td style="padding:8px 10px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( $item['name'] ); ?></td>
					<td align="center" style="padding:8px;border-top:1px solid <?php echo esc_attr( $line ); ?>"><?php echo esc_html( (string) $item['qty'] ); ?></td>
				</tr>
			<?php endforeach; ?>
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
