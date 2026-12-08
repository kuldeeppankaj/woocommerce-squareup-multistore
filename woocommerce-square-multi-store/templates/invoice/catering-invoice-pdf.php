<?php
/**
 * Catering invoice PDF (HTML that is turned into the PDF).
 *
 * Plain and professional: brand logo and brand green, no decoration. Uses only CSS the PDF library
 * supports (tables, no flexbox).
 *
 * @package WooCommerce_Square_Multi_Store
 *
 * @var WC_Order $order
 * @var array    $data   From WQMS_Catering_Emails::invoice_data(), plus 'logo_src'.
 */

defined( 'ABSPATH' ) || exit;

$m      = array( 'WQMS_Catering_Emails', 'money' );
$brand  = '#6b6e2d';
$dark   = '#4b4e20';
$soft   = '#eef0dc';
$line   = '#d9dbc8';
$muted  = '#666666';
$store  = $data['store'];
$bill   = $data['billing'];
$stamp  = (int) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
// What is left to pay: the true amount once any payment is in, otherwise total minus the planned deposit.
$balance = $data['paid'] > 0 ? $data['owed'] : $data['remaining'];
$issued  = $stamp ? wp_date( 'j F Y', $stamp ) : $data['date'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8" />
<title><?php echo esc_html( sprintf( /* translators: %s: invoice number. */ __( 'Invoice %s', 'woocommerce-square-multi-store' ), $data['invoice_no'] ) ); ?></title>
<style>
	@page { margin: 36px 40px; }
	body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222222; line-height: 1.5; }
	table { border-collapse: collapse; width: 100%; }
	td, th { vertical-align: top; padding: 0; text-align: left; }
	h2 { margin: 0 0 4px; font-size: 11px; color: <?php echo esc_attr( $dark ); ?>; text-transform: uppercase; letter-spacing: 0.5px; }
	.muted { color: <?php echo esc_attr( $muted ); ?>; }
	.right { text-align: right; }
	.rule { border-top: 2px solid <?php echo esc_attr( $brand ); ?>; margin: 14px 0 16px; height: 0; }
	.items th { background: <?php echo esc_attr( $soft ); ?>; color: <?php echo esc_attr( $dark ); ?>; font-size: 9px; text-transform: uppercase; padding: 7px 8px; }
	.items td { padding: 8px; border-bottom: 1px solid <?php echo esc_attr( $line ); ?>; }
	.totals td { padding: 4px 8px; }
	.total-row td { background: <?php echo esc_attr( $soft ); ?>; font-size: 12px; font-weight: bold; color: <?php echo esc_attr( $dark ); ?>; padding: 8px; }
	.box { background: <?php echo esc_attr( $soft ); ?>; padding: 8px 10px; }
</style>
</head>
<body>

<table>
	<tr>
		<td style="width:55%">
			<?php if ( '' !== $data['logo_src'] ) : ?>
				<img src="<?php echo esc_attr( $data['logo_src'] ); ?>" alt="<?php echo esc_attr( $data['site'] ); ?>" style="height:70px" />
			<?php else : ?>
				<span style="font-size:20px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>"><?php echo esc_html( $data['site'] ); ?></span>
			<?php endif; ?>
		</td>
		<td class="right">
			<div style="font-size:20px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'INVOICE', 'woocommerce-square-multi-store' ); ?></div>
			<div><strong><?php esc_html_e( 'Invoice No:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['invoice_no'] ); ?></div>
			<div><strong><?php esc_html_e( 'Order No:', 'woocommerce-square-multi-store' ); ?></strong> #<?php echo esc_html( $data['number'] ); ?></div>
			<div><strong><?php esc_html_e( 'Invoice Date:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $issued ); ?></div>
		</td>
	</tr>
</table>

<div class="rule"></div>

<table style="margin-bottom:14px">
	<tr>
		<td style="width:50%;padding-right:14px">
			<h2><?php esc_html_e( 'Store information', 'woocommerce-square-multi-store' ); ?></h2>
			<?php if ( '' !== $store['name'] ) : ?><strong><?php echo esc_html( $store['name'] ); ?></strong><br /><?php endif; ?>
			<?php if ( '' !== $store['address'] ) : ?><?php echo esc_html( $store['address'] ); ?><br /><?php endif; ?>
			<?php if ( '' !== $store['phone'] ) : ?><?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['phone'] ); ?><br /><?php endif; ?>
			<?php if ( '' !== $store['email'] ) : ?><?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['email'] ); ?><br /><?php endif; ?>
			<?php if ( '' !== $store['abn'] ) : ?><?php esc_html_e( 'ABN:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $store['abn'] ); ?><?php endif; ?>
		</td>
		<td style="width:50%;padding-left:14px">
			<h2><?php esc_html_e( 'Bill to', 'woocommerce-square-multi-store' ); ?></h2>
			<strong><?php echo esc_html( $bill['name'] ); ?></strong><br />
			<?php if ( '' !== $bill['address'] ) : ?><?php echo esc_html( $bill['address'] ); ?><br /><?php endif; ?>
			<?php esc_html_e( 'Email:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['email'] ); ?><br />
			<?php esc_html_e( 'Phone:', 'woocommerce-square-multi-store' ); ?> <?php echo esc_html( $bill['phone'] ); ?>
		</td>
	</tr>
</table>

<div class="box" style="margin-bottom:16px">
	<?php if ( '' !== $data['pickup'] ) : ?>
		<table>
			<tr>
				<td style="width:22%;padding:2px 0"><strong style="color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'PICKUP STORE', 'woocommerce-square-multi-store' ); ?></strong></td>
				<td style="padding:2px 0"><strong><?php echo esc_html( '' !== $store['name'] ? $store['name'] : '-' ); ?></strong><?php if ( '' !== $store['address'] ) : ?><br /><span class="muted"><?php echo esc_html( $store['address'] ); ?></span><?php endif; ?></td>
			</tr>
			<tr>
				<td style="padding:6px 0 2px"><strong style="color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'PICKUP DATE &amp; TIME', 'woocommerce-square-multi-store' ); ?></strong></td>
				<td style="padding:6px 0 2px"><strong><?php echo esc_html( $data['pickup'] ); ?></strong></td>
			</tr>
		</table>
	<?php else : ?>
		<strong style="color:<?php echo esc_attr( $dark ); ?>"><?php esc_html_e( 'PICKUP', 'woocommerce-square-multi-store' ); ?></strong>
		&nbsp;&nbsp;<span class="muted"><?php esc_html_e( 'Your store will confirm your pickup time with you.', 'woocommerce-square-multi-store' ); ?></span>
	<?php endif; ?>
</div>

<h2><?php esc_html_e( 'Order summary', 'woocommerce-square-multi-store' ); ?></h2>
<table class="items">
	<thead>
		<tr>
			<th style="width:46%"><?php esc_html_e( 'Item', 'woocommerce-square-multi-store' ); ?></th>
			<th style="width:10%;text-align:center"><?php esc_html_e( 'Qty', 'woocommerce-square-multi-store' ); ?></th>
			<th class="right" style="width:22%"><?php esc_html_e( 'Unit price', 'woocommerce-square-multi-store' ); ?></th>
			<th class="right" style="width:22%"><?php esc_html_e( 'Total', 'woocommerce-square-multi-store' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $data['items'] as $item ) : ?>
			<tr>
				<td>
					<?php echo esc_html( $item['name'] ); ?>
					<?php if ( '' !== trim( $item['meta'] ) ) : ?><br /><span class="muted" style="font-size:9px"><?php echo esc_html( trim( $item['meta'] ) ); ?></span><?php endif; ?>
				</td>
				<td style="text-align:center"><?php echo esc_html( (string) $item['qty'] ); ?></td>
				<td class="right"><?php echo esc_html( call_user_func( $m, $item['unit_ex'] ) ); ?></td>
				<td class="right"><?php echo esc_html( call_user_func( $m, $item['line_ex'] ) ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<table class="totals" style="margin-top:8px">
	<tr><td><?php esc_html_e( 'Subtotal (ex GST)', 'woocommerce-square-multi-store' ); ?></td><td class="right"><?php echo esc_html( call_user_func( $m, $data['subtotal'] ) ); ?></td></tr>
	<tr><td><?php echo esc_html( $data['gst_rate'] ? sprintf( '%s (%s%%)', $data['gst_label'], $data['gst_rate'] ) : $data['gst_label'] ); ?></td><td class="right"><?php echo esc_html( call_user_func( $m, $data['tax'] ) ); ?></td></tr>
	<tr class="total-row"><td><?php esc_html_e( 'ORDER TOTAL (incl. GST)', 'woocommerce-square-multi-store' ); ?></td><td class="right"><?php echo esc_html( call_user_func( $m, $data['total'] ) ); ?></td></tr>
	<tr><td><?php esc_html_e( 'Upfront payment', 'woocommerce-square-multi-store' ); ?></td><td class="right"><?php echo esc_html( call_user_func( $m, $data['deposit'] ) ); ?></td></tr>
	<tr><td><strong><?php esc_html_e( 'Remaining balance', 'woocommerce-square-multi-store' ); ?></strong></td><td class="right"><strong><?php echo esc_html( call_user_func( $m, $balance ) ); ?></strong></td></tr>
</table>

<div class="box" style="margin-top:14px">
	<strong><?php esc_html_e( 'Payment status:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['payment_status'] ); ?><br />
	<strong><?php esc_html_e( 'Payment method:', 'woocommerce-square-multi-store' ); ?></strong> <?php echo esc_html( $data['payment_method'] ); ?><br />
	<span class="muted"><?php esc_html_e( 'The remaining balance is payable on pickup, unless otherwise agreed.', 'woocommerce-square-multi-store' ); ?></span>
</div>

<div class="rule" style="margin-top:20px"></div>
<div style="font-size:11px;font-weight:bold;color:<?php echo esc_attr( $dark ); ?>">
	<?php
	/* translators: %s: site name. */
	echo esc_html( sprintf( __( 'Thank you for choosing %s.', 'woocommerce-square-multi-store' ), $data['site'] ) );
	?>
</div>
<div class="muted"><?php esc_html_e( 'We appreciate your order and look forward to serving you.', 'woocommerce-square-multi-store' ); ?></div>

</body>
</html>
