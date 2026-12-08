<?php
/**
 * Review order table (checkout).
 *
 * Child-theme override of woocommerce/checkout/review-order.php (core version 11.2.0).
 * Differences from core: every amount is shown excluding GST, GST gets its own
 * row (one per tax rate), and the Total is a plain figure instead of "includes $x Tax".
 *
 * @package WooCommerce\Templates
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

$cart = WC()->cart;
?>
<table class="shop_table woocommerce-checkout-review-order-table">
	<thead>
		<tr>
			<th class="product-name"><?php esc_html_e( 'Item', 'panpie' ); ?></th>
			<th class="product-total"><?php esc_html_e( 'Price (ex GST)', 'panpie' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			/** This filter is documented in woocommerce/templates/checkout/review-order.php. */
			$visible = apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key );

			if ( $_product instanceof WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && $visible ) {
				$line_ex_tax = (float) $cart_item['line_subtotal'];
				$unit_ex_tax = $line_ex_tax / max( 1, (int) $cart_item['quantity'] );
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
					<td class="product-name">
						<?php
						$cart_item_name = $cart->get_item_product_name( $cart_item, $_product );
						$product_name   = apply_filters( 'woocommerce_cart_item_name', $cart_item_name, $cart_item, $cart_item_key );
						echo wp_kses_post( $product_name ) . '&nbsp;';
						echo apply_filters( 'woocommerce_checkout_cart_item_quantity', ' <strong class="product-quantity">' . sprintf( '&times;&nbsp;%s', $cart_item['quantity'] ) . '</strong>', $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						echo wc_get_formatted_cart_item_data( $cart_item, false, $cart_item_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						if ( $cart_item['quantity'] > 1 ) {
							echo '<small class="product-unit-price">' . esc_html( sprintf( /* translators: %s: unit price */ __( '%s each', 'panpie' ), wp_strip_all_tags( wc_price( $unit_ex_tax ) ) ) ) . '</small>';
						}
						?>
					</td>
					<td class="product-total">
						<?php echo wp_kses_post( wc_price( $line_ex_tax ) ); ?>
					</td>
				</tr>
				<?php
			}
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</tbody>
	<tfoot>

		<tr class="cart-subtotal">
			<th><?php esc_html_e( 'Subtotal (ex GST)', 'panpie' ); ?></th>
			<td><?php echo wp_kses_post( wc_price( $cart->get_subtotal() ) ); ?></td>
		</tr>

		<?php foreach ( $cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( $cart->needs_shipping() && $cart->show_shipping() ) : ?>

			<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>

			<?php wc_cart_totals_shipping_html(); ?>

			<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>

		<?php endif; ?>

		<?php foreach ( $cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( wc_tax_enabled() ) : ?>
			<?php
			$tax_totals = $cart->get_tax_totals();
			if ( $tax_totals ) :
				foreach ( $tax_totals as $code => $tax ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					?>
					<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<th><?php echo esc_html( $tax->label ? $tax->label : __( 'GST', 'panpie' ) ); ?></th>
						<td><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
					</tr>
					<?php
				endforeach;
			endif;
			?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

		<tr class="order-total">
			<th><?php esc_html_e( 'Total (incl. GST)', 'panpie' ); ?></th>
			<td><strong><?php echo wp_kses_post( wc_price( $cart->get_total( 'edit' ) ) ); ?></strong></td>
		</tr>

		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

	</tfoot>
</table>
