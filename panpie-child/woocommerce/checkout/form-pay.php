<?php
/**
 * Pay for order form — Manoush & Co.
 *
 * Same form, fields, hooks and payment section as WooCommerce's template. Only
 * the order table is wrapped in an "Order Summary" card (headed with the order number for a catering deposit or
 * balance payment), and its total rows are listed as Subtotal, Total, Payment Method and (catering) Due now.
 *
 * @package panpie-child
 * @version 10.9.0
 *
 * @var WC_Order $order
 * @var array    $available_gateways
 * @var string   $order_button_text
 */

defined( 'ABSPATH' ) || exit;

$totals = $order->get_order_item_totals(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

// The order number is shown only when a catering deposit or remaining balance is being paid (the page a customer
// reaches from the "Pay remaining ... online" email link), so they can tell which order it is. Any other order's
// pay page is left as it was.
$show_order_number = class_exists( 'WQMS_Catering' ) && class_exists( 'WQMS_Catering_Payment' )
	&& WQMS_Catering::is_catering_order( $order )
	&& WQMS_Catering_Payment::amount_due( $order ) > 0;

// Total straight after the subtotal, then the payment method, then anything else
// (for a catering order the amount due now: "Upfront payment", or "Due now" for the balance; none when the whole order is the total).
if ( $totals ) {
	$ordered = array();

	foreach ( array( 'cart_subtotal', 'order_total', 'payment_method' ) as $key ) {
		if ( isset( $totals[ $key ] ) ) {
			$ordered[ $key ] = $totals[ $key ];
			unset( $totals[ $key ] );
		}
	}

	$totals = $ordered + $totals;

	// Prices include GST, so list the items without it, then GST on its own row,
	// then the total (the "(includes ...)" note would only repeat that row).
	$tax_total = (float) $order->get_total_tax();

	if ( $tax_total > 0 && isset( $totals['cart_subtotal'], $totals['order_total'] ) ) {
		$tax_rows  = array_values( $order->get_tax_totals() );
		$tax_label = 1 === count( $tax_rows ) ? $tax_rows[0]->label : __( 'GST', 'panpie' );
		$with_gst  = array();

		foreach ( $totals as $key => $row ) {
			if ( 'cart_subtotal' === $key ) {
				$row['value'] = wc_price( (float) $order->get_subtotal(), array( 'currency' => $order->get_currency() ) );
			}

			if ( 'order_total' === $key ) {
				$row['value'] = preg_replace( '/\s*<small class="includes_tax">.*?<\/small>/s', '', $row['value'] );
			}

			$with_gst[ $key ] = $row;

			if ( 'cart_subtotal' === $key ) {
				$with_gst['gst'] = array(
					'label' => $tax_label,
					'value' => wc_price( $tax_total, array( 'currency' => $order->get_currency() ) ),
				);
			}
		}

		$totals = $with_gst;
	}
}
?>
<form id="order_review" method="post">

	<section class="manoush-pay-card manoush-pay-card--summary">
		<h2 class="manoush-pay-card__title">
			<span class="manoush-pay-card__label"><?php esc_html_e( 'Order Summary', 'panpie' ); ?></span>
			<?php if ( $show_order_number ) : ?>
				<span class="manoush-pay-card__order">
					<?php
					/* translators: %s: order number. */
					echo esc_html( sprintf( __( 'Order #%s', 'panpie' ), $order->get_order_number() ) );
					?>
				</span>
			<?php endif; ?>
		</h2>

		<div class="manoush-pay-card__body">
			<table class="shop_table manoush-pay-table">
				<thead>
					<tr>
						<th class="product-name"><?php esc_html_e( 'Product', 'woocommerce' ); ?></th>
						<th class="product-quantity"><?php esc_html_e( 'Qty', 'woocommerce' ); ?></th>
						<th class="product-total"><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( count( $order->get_items() ) > 0 ) : ?>
						<?php foreach ( $order->get_items() as $item_id => $item ) : ?>
							<?php
							if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
								continue;
							}
							?>
							<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'order_item', $item, $order ) ); ?>">
								<td class="product-name">
									<?php
										echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false ) );

										do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false );

										wc_display_item_meta( $item );

										do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false );
									?>
								</td>
								<td class="product-quantity"><?php echo apply_filters( 'woocommerce_order_item_quantity_html', ' <strong class="product-quantity">' . sprintf( '&times;&nbsp;%s', esc_html( $item->get_quantity() ) ) . '</strong>', $item ); ?></td><?php // @codingStandardsIgnoreLine ?>
								<td class="product-subtotal"><?php echo $order->get_formatted_line_subtotal( $item ); ?></td><?php // @codingStandardsIgnoreLine ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
				<tfoot>
					<?php if ( $totals ) : ?>
						<?php foreach ( $totals as $key => $total ) : ?>
							<tr class="manoush-pay-row manoush-pay-row--<?php echo esc_attr( sanitize_html_class( $key ) ); ?>">
								<th scope="row" colspan="2"><?php echo $total['label']; ?></th><?php // @codingStandardsIgnoreLine ?>
								<td class="product-total"><?php echo $total['value']; ?></td><?php // @codingStandardsIgnoreLine ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tfoot>
			</table>
		</div>
	</section>

	<?php
	/**
	 * Triggered from within the checkout/form-pay.php template, immediately before the payment section.
	 *
	 * @since 8.2.0
	 */
	do_action( 'woocommerce_pay_order_before_payment' );
	?>

	<div id="payment">
		<?php if ( $order->needs_payment() ) : ?>
			<ul class="wc_payment_methods payment_methods methods" aria-label="<?php esc_attr_e( 'Payment methods', 'woocommerce' ); ?>">
				<?php
				if ( ! empty( $available_gateways ) ) {
					foreach ( $available_gateways as $gateway ) {
						wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
					}
				} else {
					echo '<li>';
					wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', esc_html__( 'Sorry, it seems that there are no available payment methods for your location. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) ), 'notice' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
					echo '</li>';
				}
				?>
			</ul>
		<?php endif; ?>
		<div class="form-row">
			<input type="hidden" name="woocommerce_pay" value="1" />

			<?php wc_get_template( 'checkout/terms.php' ); ?>

			<?php do_action( 'woocommerce_pay_order_before_submit' ); ?>

			<?php echo apply_filters( 'woocommerce_pay_order_button_html', '<button type="submit" class="button alt' . esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ) . '" id="place_order" value="' . esc_attr( $order_button_text ) . '" data-value="' . esc_attr( $order_button_text ) . '">' . esc_html( $order_button_text ) . '</button>' ); // @codingStandardsIgnoreLine ?>

			<?php do_action( 'woocommerce_pay_order_after_submit' ); ?>

			<?php wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce' ); ?>
		</div>
	</div>
</form>
