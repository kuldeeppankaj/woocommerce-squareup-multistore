<?php
/**
 * Catering products: Min and Max quantity on the product screen.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds "Min quantity" and "Max quantity" to the General tab of the product edit
 * screen, for products in the catering category only.
 *
 * The limits are stored as product meta and read by the catering form
 * (WQMS_Catering::get_limits()), which enforces them in the stepper and again
 * on the server. Normal shop products never get the fields, and any limits left
 * on a product that leaves the catering category are removed when it is saved.
 */
class WQMS_Catering_Products {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'render_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_fields' ) );
		add_action( 'admin_footer-post.php', array( __CLASS__, 'print_script' ) );
		add_action( 'admin_footer-post-new.php', array( __CLASS__, 'print_script' ) );
	}

	/**
	 * The two fields. Hidden unless the product is in the catering category.
	 *
	 * @return void
	 */
	public static function render_fields() {
		global $post;

		if ( ! $post || 'product' !== $post->post_type ) {
			return;
		}

		$is_catering = WQMS_Catering_Visibility::is_catering_product( $post->ID );
		$min         = absint( get_post_meta( $post->ID, WQMS_Catering::META_MIN, true ) );
		$max         = absint( get_post_meta( $post->ID, WQMS_Catering::META_MAX, true ) );
		?>
		<div class="options_group wqms-catering-qty" <?php echo $is_catering ? '' : 'style="display:none"'; ?>>
			<?php
			woocommerce_wp_text_input(
				array(
					'id'                => WQMS_Catering::META_MIN,
					'label'             => __( 'Catering min quantity', 'woocommerce-square-multi-store' ),
					'description'       => __( 'Smallest quantity a customer can order on the catering form. Leave empty for no minimum.', 'woocommerce-square-multi-store' ),
					'desc_tip'          => true,
					'type'              => 'number',
					'value'             => $min ? $min : '',
					'custom_attributes' => array(
						'min'  => 1,
						'step' => 1,
					),
				)
			);

			woocommerce_wp_text_input(
				array(
					'id'                => WQMS_Catering::META_MAX,
					'label'             => __( 'Catering max quantity', 'woocommerce-square-multi-store' ),
					'description'       => __( 'Largest quantity a customer can order on the catering form. Leave empty for no maximum.', 'woocommerce-square-multi-store' ),
					'desc_tip'          => true,
					'type'              => 'number',
					'value'             => $max ? $max : '',
					'custom_attributes' => array(
						'min'  => 1,
						'step' => 1,
					),
				)
			);

			if ( $min && $max && $max < $min ) {
				echo '<p class="form-field"><span class="description" style="color:#b32d2e">' . esc_html__( 'The maximum is lower than the minimum, so the maximum is ignored until you fix it.', 'woocommerce-square-multi-store' ) . '</span></p>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Save the limits, for catering products only.
	 *
	 * WooCommerce has verified its nonce and the user's access before this runs.
	 *
	 * @param int $post_id Product ID.
	 * @return void
	 */
	public static function save_fields( $post_id ) {
		$product = wc_get_product( $post_id );

		if ( ! $product ) {
			return;
		}

		if ( ! WQMS_Catering_Visibility::is_catering_product( $post_id ) ) {
			$product->delete_meta_data( WQMS_Catering::META_MIN );
			$product->delete_meta_data( WQMS_Catering::META_MAX );
			$product->save_meta_data();

			return;
		}

		foreach ( array( WQMS_Catering::META_MIN, WQMS_Catering::META_MAX ) as $key ) {
			$raw   = isset( $_POST[ $key ] ) ? trim( (string) wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified by WooCommerce; validated below.
			$value = ( '' !== $raw && ctype_digit( $raw ) ) ? min( WQMS_Catering::MAX_QTY, (int) $raw ) : 0;

			if ( $value > 0 ) {
				$product->update_meta_data( $key, $value );
			} else {
				$product->delete_meta_data( $key );
			}
		}

		$product->save_meta_data();
	}

	/**
	 * Show the fields when the catering category is ticked, hide them otherwise.
	 *
	 * @return void
	 */
	public static function print_script() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		$ids = WQMS_Catering_Visibility::get_term_ids();

		if ( ! $ids ) {
			return;
		}
		?>
		<script>
		( function () {
			var catering = <?php echo wp_json_encode( array_map( 'strval', $ids ) ); ?>;
			var box = document.querySelector( '.wqms-catering-qty' );
			var list = document.getElementById( 'product_catchecklist' );

			if ( ! box || ! list ) {
				return;
			}

			function sync() {
				var on = false;
				list.querySelectorAll( 'input[type="checkbox"]:checked' ).forEach( function ( cb ) {
					if ( catering.indexOf( cb.value ) !== -1 ) {
						on = true;
					}
				} );
				box.style.display = on ? '' : 'none';
			}

			list.addEventListener( 'change', sync );
			sync();
		}() );
		</script>
		<?php
	}
}
