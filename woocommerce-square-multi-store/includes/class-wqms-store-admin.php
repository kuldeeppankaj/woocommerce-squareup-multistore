<?php
/**
 * The store owner's own product screen.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * A dedicated screen where a store owner switches products on and off for their
 * own store, and nothing else. Prices are not editable here.
 *
 * Deliberately not the WooCommerce product editor. Locking individual fields
 * inside that screen would mean holding a list of everything a store owner must
 * not touch, and any field added by WooCommerce or another plugin would default
 * to editable. Here the only writable value is the availability tick-box this
 * screen offers, so there is nothing to forget.
 */
class WQMS_Store_Admin {

	/** Menu and page slug. */
	const PAGE = 'wqms-store-products';

	/** Nonce action for saving products. */
	const NONCE_ACTION = 'wqms_save_store_products';

	/** Products shown per page. */
	const PER_PAGE = 20;

	/**
	 * Post meta: one row per store whose owner switched the product off here.
	 *
	 * Keeps those products on the owner's list so they can switch them back on, while a
	 * product an administrator switched off for the store stays hidden from the owner.
	 */
	const OWNER_OFF_META = '_wqms_owner_off';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * Register the menu entry.
	 *
	 * A top-level entry, because a store owner does not hold manage_woocommerce
	 * and so never sees the WooCommerce menu to nest under.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'My Store', 'woocommerce-square-multi-store' ),
			__( 'My Store', 'woocommerce-square-multi-store' ),
			WQMS_Roles::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			'dashicons-store',
			56
		);
	}

	/**
	 * The store this screen is acting on.
	 *
	 * A store owner is confined to their own. An administrator, who has no
	 * assignment, chooses which store to work on.
	 *
	 * @return string Store ID, or an empty string when none can be determined.
	 */
	public static function get_context_store() {
		$assigned = WQMS_Roles::get_current_store();

		if ( '' !== $assigned ) {
			return $assigned;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection; the value is validated below.
		$requested = isset( $_GET['wqms_store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_GET['wqms_store'] ) ) : '';

		if ( '' !== $requested && null !== WQMS_Store::get_store( $requested ) ) {
			return $requested;
		}

		$stores = WQMS_Store::get_stores();

		return empty( $stores ) ? '' : (string) key( $stores );
	}

	/**
	 * Whether the current user may act on a given store.
	 *
	 * @param string $store_id Internal store ID.
	 * @return bool
	 */
	public static function can_manage_store( $store_id ) {
		$store_id = WQMS_Store::sanitize_store_id( $store_id );

		if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
			return false;
		}

		if ( ! current_user_can( WQMS_Roles::CAPABILITY ) ) {
			return false;
		}

		// A store owner may only ever act on their own store.
		if ( WQMS_Roles::current_user_is_store_owner() ) {
			return WQMS_Roles::get_current_store() === $store_id;
		}

		return current_user_can( 'manage_woocommerce' );
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	/**
	 * Process a submitted page of products.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! isset( $_POST['wqms_store_products_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wqms_store_products_nonce'] ) ), self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'This page has expired. Please reload and try again.', 'woocommerce-square-multi-store' ), 403 );
		}

		$store_id = isset( $_POST['wqms_store_context'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_POST['wqms_store_context'] ) ) : '';

		/*
		 * The store comes from the request, so it is checked against what this
		 * user is actually allowed to touch rather than trusted.
		 */
		if ( ! self::can_manage_store( $store_id ) ) {
			wp_die( esc_html__( 'You do not have permission to manage that store.', 'woocommerce-square-multi-store' ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
		$submitted = isset( $_POST['wqms_product'] ) && is_array( $_POST['wqms_product'] ) ? wp_unslash( $_POST['wqms_product'] ) : array();
		$visible   = self::visible_product_ids( $store_id );
		$updated   = 0;
		$errors    = array();

		foreach ( $submitted as $product_id => $fields ) {
			$product_id = absint( $product_id );

			// A product that is not on this store's list (an administrator switched it off for the store) cannot be touched.
			if ( $product_id <= 0 || ! is_array( $fields ) || 'product' !== get_post_type( $product_id ) || ! in_array( $product_id, $visible, true ) ) {
				continue;
			}

			$available = ! empty( $fields['available'] ) && '0' !== (string) $fields['available'];
			$result    = WQMS_Availability::set_store_availability( $product_id, $store_id, $available );

			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf( '%s: %s', get_the_title( $product_id ), $result->get_error_message() );
			} else {
				self::mark_owner_off( $product_id, $store_id, ! $available );
			}

			++$updated;
		}

		WQMS::log( sprintf( 'Store owner screen updated %d products for store %s.', $updated, $store_id ), 'info' );

		$redirect = add_query_arg(
			array(
				'page'        => self::PAGE,
				'wqms_store'  => $store_id,
				'wqms_saved'  => $updated,
				'wqms_errors' => empty( $errors ) ? false : rawurlencode( implode( ' | ', $errors ) ),
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( WQMS_Roles::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'woocommerce-square-multi-store' ), 403 );
		}

		$store_id = self::get_context_store();
		$store    = '' === $store_id ? null : WQMS_Store::get_store( $store_id );

		echo '<div class="wrap wqms-store-products">';
		echo '<h1>' . esc_html__( 'My Store', 'woocommerce-square-multi-store' ) . '</h1>';

		if ( ! $store ) {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'You are not assigned to a pickup store yet. Ask an administrator to assign one.', 'woocommerce-square-multi-store' );
			echo '</p></div></div>';

			return;
		}

		self::render_notices();
		self::render_store_switcher( $store_id );

		echo '<h2>' . esc_html( $store['name'] ) . '</h2>';

		self::render_hours_section( $store );

		echo '<p class="description">' . esc_html__( 'Choose which products customers can order from this store. Prices, names, descriptions, images and categories are set by an administrator and cannot be changed here.', 'woocommerce-square-multi-store' ) . '</p>';

		self::render_product_form( $store_id );

		echo '</div>';
	}

	/**
	 * Print save results.
	 *
	 * @return void
	 */
	private static function render_notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of a redirect result.
		if ( isset( $_GET['wqms_saved'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of products. */
						_n( '%d product updated.', '%d products updated.', absint( $_GET['wqms_saved'] ), 'woocommerce-square-multi-store' ),
						absint( $_GET['wqms_saved'] )
					)
				)
			);
		}

		if ( ! empty( $_GET['wqms_errors'] ) ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html( sanitize_text_field( rawurldecode( wp_unslash( $_GET['wqms_errors'] ) ) ) )
			);
		}

		if ( isset( $_GET['wqms_hours_saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Opening hours updated.', 'woocommerce-square-multi-store' ) . '</p></div>';
		}

		if ( ! empty( $_GET['wqms_hours_error'] ) ) {
			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				esc_html( sanitize_text_field( rawurldecode( wp_unslash( $_GET['wqms_hours_error'] ) ) ) )
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Render the opening-hours section: the store's hours as Square holds them (read-only). The hours are changed in
	 * Square, so there is nothing to save here.
	 *
	 * @param array $store Store record.
	 * @return void
	 */
	private static function render_hours_section( array $store ) {
		?>
		<div class="wqms-card">
			<div class="wqms-card__body">
				<?php echo WQMS_Admin::render_hours_fields( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
				<?php echo WQMS_Admin::render_closures_fields( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Let an administrator switch which store they are editing.
	 *
	 * @param string $store_id Current store.
	 * @return void
	 */
	private static function render_store_switcher( $store_id ) {
		if ( WQMS_Roles::current_user_is_store_owner() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$stores = WQMS_Store::get_stores();
		?>
		<form method="get" class="wqms-store-switcher">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>" />
			<label for="wqms_store_switcher"><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></label>
			<select name="wqms_store" id="wqms_store_switcher">
				<?php foreach ( $stores as $id => $store ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $store_id, $id ); ?>><?php echo esc_html( $store['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Switch', 'woocommerce-square-multi-store' ); ?></button>
		</form>
		<?php
	}

	/**
	 * IDs of the products on a store's list.
	 *
	 * Products sold at the store (or at every store), plus the ones the store's owner switched
	 * off here, so they can be switched back on. A product an administrator switched off for
	 * the store is in neither group.
	 *
	 * @param string $store_id Internal store ID.
	 * @return int[]
	 */
	private static function visible_product_ids( $store_id ) {
		$statuses = array( 'publish', 'private', 'draft' );

		$sold = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => $statuses,
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'tax_query'              => WQMS_Availability::get_tax_query( $store_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			)
		);

		$off = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => $statuses,
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => self::OWNER_OFF_META,
						'value' => (string) $store_id,
					),
				),
			)
		);

		return array_values( array_unique( array_map( 'intval', array_merge( $sold, $off ) ) ) );
	}

	/**
	 * Record, or clear, that a store's owner switched a product off.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $store_id   Internal store ID.
	 * @param bool   $off        Whether the owner switched it off.
	 * @return void
	 */
	private static function mark_owner_off( $product_id, $store_id, $off ) {
		$store_id = (string) $store_id;
		$current  = array_map( 'strval', get_post_meta( $product_id, self::OWNER_OFF_META ) );

		if ( $off && ! in_array( $store_id, $current, true ) ) {
			add_post_meta( $product_id, self::OWNER_OFF_META, $store_id );
		} elseif ( ! $off && in_array( $store_id, $current, true ) ) {
			delete_post_meta( $product_id, self::OWNER_OFF_META, $store_id );
		}
	}

	/**
	 * Render the editable product table.
	 *
	 * @param string $store_id Store being edited.
	 * @return void
	 */
	private static function render_product_form( $store_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only search and paging.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Only products on this store's list: ones an administrator switched off for it are not shown.
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'private', 'draft' ),
				'post__in'       => self::visible_product_ids( $store_id ) ? self::visible_product_ids( $store_id ) : array( 0 ),
				'posts_per_page' => self::PER_PAGE,
				'paged'          => $paged,
				's'              => $search,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		?>
		<form method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>" />
			<input type="hidden" name="wqms_store" value="<?php echo esc_attr( $store_id ); ?>" />
			<p class="search-box">
				<label class="screen-reader-text" for="wqms-product-search"><?php esc_html_e( 'Search products', 'woocommerce-square-multi-store' ); ?></label>
				<input type="search" id="wqms-product-search" name="s" value="<?php echo esc_attr( $search ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Search products', 'woocommerce-square-multi-store' ); ?></button>
			</p>
		</form>

		<form method="post">
			<?php wp_nonce_field( self::NONCE_ACTION, 'wqms_store_products_nonce' ); ?>
			<input type="hidden" name="wqms_store_context" value="<?php echo esc_attr( $store_id ); ?>" />

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Product', 'woocommerce-square-multi-store' ); ?></th>
						<th><?php esc_html_e( 'Price', 'woocommerce-square-multi-store' ); ?></th>
						<th><?php esc_html_e( 'Available for customers to order', 'woocommerce-square-multi-store' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $query->have_posts() ) : ?>
						<tr><td colspan="3"><?php esc_html_e( 'No products found.', 'woocommerce-square-multi-store' ); ?></td></tr>
					<?php endif; ?>

					<?php
					foreach ( $query->posts as $post ) :
						$product = wc_get_product( $post->ID );

						if ( ! $product ) {
							continue;
						}

						$available = WQMS_Availability::is_available( $post->ID, $store_id );
						$field     = 'wqms_product[' . $post->ID . ']';
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $product->get_name() ); ?></strong>
								<?php if ( $product->get_sku() ) : ?>
									<br /><span class="description"><?php echo esc_html( $product->get_sku() ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo wp_kses_post( wc_price( (float) $product->get_regular_price( 'edit' ) ) ); ?></td>
							<td>
								<?php // An unticked box sends nothing, so a hidden "0" is sent first. Without it, switching a product off would never be saved. ?>
								<input type="hidden" name="<?php echo esc_attr( $field . '[available]' ); ?>" value="0" />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $field . '[available]' ); ?>" value="1" <?php checked( $available ); ?> />
									<?php esc_html_e( 'Available', 'woocommerce-square-multi-store' ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'woocommerce-square-multi-store' ); ?></button>
				<span class="description"><?php esc_html_e( 'Tick a product to let customers order it from your store. Untick it when you have run out or do not sell it today, and it will be hidden from your store until you tick it again. Click Save changes to apply. Only the products on this page are saved.', 'woocommerce-square-multi-store' ); ?></span>
			</p>
		</form>

		<?php
		$pages = (int) $query->max_num_pages;

		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}

		wp_reset_postdata();
	}
}
