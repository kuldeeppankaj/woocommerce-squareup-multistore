<?php
/**
 * Related Products (child theme override of panpie/woocommerce/single-product/related.php).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/related.php.
 *
 * Change from the parent: the slider is wrapped in <section class="manoush-related-products">.
 * The parent prints .owl-wrap.woo-related straight after the floated gallery and summary, so
 * it started at the top of the page, next to the product photo. The wrapper is a block that
 * clears those floats (see custom-design.css) and gives the section its own landmark.
 *
 * @see         https://docs.woocommerce.com/document/template-structure/
 * @package     WooCommerce/Templates
 * @version     10.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $related_products ) : ?>
<section class="manoush-related-products" aria-label="<?php esc_attr_e( 'Related products', 'panpie' ); ?>">
	<?php
	// Tighter gap between the cards (the parent slider hard-codes a 30px Owl margin).
	ob_start();
	panpie_wc_product_slider( $related_products, esc_html__( 'Related Products', 'panpie' ) );
	echo str_replace( '&quot;margin&quot;:30,', '&quot;margin&quot;:14,', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</section>
<?php endif;
wp_reset_postdata();
