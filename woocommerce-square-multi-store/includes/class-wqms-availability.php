<?php
/**
 * Product availability per pickup store.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides which products can be bought at which pickup store.
 *
 * Availability is held in a taxonomy whose terms mirror the store registry, so
 * the product screen gets a native editing experience and catalogue queries stay
 * indexed. The rule is deliberately inverted from the obvious one:
 *
 *   no terms set  -> the product is sold at every store (the default)
 *   terms set     -> the product is sold only at those stores
 *
 * That way a forgotten tick leaves a product visible everywhere rather than
 * silently unbuyable, and most products need no attention at all.
 *
 * Every "can this be bought here" decision in the plugin goes through
 * is_available(), so a future per-store stock layer has exactly one place to
 * hook into rather than a dozen scattered checks.
 */
class WQMS_Availability {

	/** Taxonomy holding per-store availability. */
	const TAXONOMY = 'wqms_store_availability';

	/** Nonce action for the product metabox. */
	const NONCE_ACTION = 'wqms_save_availability';

	/**
	 * Per-request cache of product availability terms.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ), 5 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save_meta_box' ), 10, 2 );

		// The products list column is rendered by hand: see render_column().
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );

		// Admin Products list: filter by the store a product is sold at.
		add_action( 'restrict_manage_posts', array( __CLASS__, 'render_store_filter' ), 10, 2 );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_store_filter' ) );

		// Keep the terms in step with the store registry.
		add_action( 'wqms_store_saved', array( __CLASS__, 'sync_terms' ) );
		add_action( 'wqms_stores_changed', array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Register the availability taxonomy.
	 *
	 * It is private: terms are generated from the store registry, never authored
	 * by hand, so the capabilities for managing them are withheld.
	 *
	 * @return void
	 */
	public static function register_taxonomy() {
		register_taxonomy(
			self::TAXONOMY,
			'product',
			array(
				'label'             => __( 'Pickup store availability', 'woocommerce-square-multi-store' ),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_nav_menus' => false,
				'show_in_quick_edit' => false,
				/*
				 * The built-in column would print WordPress's "no terms" em dash
				 * for a product sold at every store, which states the opposite of
				 * what is true here, and would link each term to a filter this
				 * non-public taxonomy cannot serve. See add_column().
				 */
				'show_admin_column' => false,
				'hierarchical'      => true,
				'meta_box_cb'       => false,
				'rewrite'           => false,
				'query_var'         => false,
				'capabilities'      => array(
					'manage_terms' => 'do_not_allow',
					'edit_terms'   => 'do_not_allow',
					'delete_terms' => 'do_not_allow',
					'assign_terms' => 'edit_products',
				),
			)
		);
	}

	/**
	 * Create or rename the terms that mirror the store registry.
	 *
	 * Terms for stores that no longer exist are left alone rather than deleted:
	 * removing them would quietly rewrite the availability of every product that
	 * referenced them. They are simply ignored, because availability is always
	 * evaluated against the current registry.
	 *
	 * @return void
	 */
	public static function sync_terms() {
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			self::register_taxonomy();
		}

		foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
			$term = get_term_by( 'slug', $store_id, self::TAXONOMY );

			if ( ! $term ) {
				wp_insert_term( $store['name'], self::TAXONOMY, array( 'slug' => $store_id ) );
				continue;
			}

			if ( $term->name !== $store['name'] ) {
				wp_update_term( $term->term_id, self::TAXONOMY, array( 'name' => $store['name'] ) );
			}
		}

		self::flush_cache();
	}

	/**
	 * Clear the per-request availability cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = array();
	}

	/* ---------------------------------------------------------------------
	 * Availability rules
	 * ------------------------------------------------------------------ */

	/**
	 * Resolve a variation to the product that carries the availability terms.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return int
	 */
	private static function base_product_id( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return (int) $product_id;
		}

		return $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	}

	/**
	 * Store IDs a product is restricted to.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return array Empty array means "every store".
	 */
	public static function get_store_ids_for_product( $product_id ) {
		$base_id = self::base_product_id( $product_id );

		if ( isset( self::$cache[ $base_id ] ) ) {
			return self::$cache[ $base_id ];
		}

		$terms = wp_get_object_terms( $base_id, self::TAXONOMY, array( 'fields' => 'slugs' ) );

		self::$cache[ $base_id ] = is_wp_error( $terms ) ? array() : array_map( 'strval', $terms );

		return self::$cache[ $base_id ];
	}

	/**
	 * Whether a product is sold at a given store.
	 *
	 * @param int    $product_id Product or variation ID.
	 * @param string $store_id   Internal store ID.
	 * @return bool
	 */
	public static function is_available( $product_id, $store_id ) {
		$store_id   = (string) $store_id;
		$restricted = self::get_store_ids_for_product( $product_id );

		/**
		 * Filter whether a product may be bought at a pickup store.
		 *
		 * This is the single decision point for availability. A per-store stock
		 * implementation belongs here rather than at each call site.
		 *
		 * @param bool   $available  Whether the product is available.
		 * @param int    $product_id Product or variation ID.
		 * @param string $store_id   Internal store ID.
		 */
		return (bool) apply_filters(
			'wqms_product_is_available_at_store',
			empty( $restricted ) || in_array( $store_id, $restricted, true ),
			$product_id,
			$store_id
		);
	}

	/**
	 * Whether a product is sold everywhere.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return bool
	 */
	public static function is_available_everywhere( $product_id ) {
		return empty( self::get_store_ids_for_product( $product_id ) );
	}

	/**
	 * Find the cart items that cannot be bought at a store.
	 *
	 * @param array  $items    Items as product_id => label.
	 * @param string $store_id Internal store ID.
	 * @return array Labels of the unavailable items.
	 */
	public static function find_unavailable( array $items, $store_id ) {
		$unavailable = array();

		foreach ( $items as $product_id => $label ) {
			if ( ! self::is_available( (int) $product_id, $store_id ) ) {
				$unavailable[] = $label;
			}
		}

		return $unavailable;
	}

	/**
	 * Tax query restricting a product query to one store.
	 *
	 * Matches products with no restriction as well as products restricted to
	 * this store.
	 *
	 * @param string $store_id Internal store ID.
	 * @return array
	 */
	public static function get_tax_query( $store_id ) {
		return array(
			'relation' => 'OR',
			array(
				'taxonomy' => self::TAXONOMY,
				'operator' => 'NOT EXISTS',
			),
			array(
				'taxonomy' => self::TAXONOMY,
				'field'    => 'slug',
				'terms'    => array( (string) $store_id ),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Products list filter
	 * ------------------------------------------------------------------ */

	/**
	 * Query argument carrying the store chosen in the Products list filter.
	 *
	 * Deliberately not `wqms_store`, which on the frontend sets the customer's
	 * own store choice.
	 */
	const FILTER_QUERY_ARG = 'wqms_pickup_store';

	/**
	 * The store ID chosen in the Products list filter, or '' for none.
	 *
	 * Validated against the registry, so an unknown or stale value filters
	 * nothing rather than hiding every product.
	 *
	 * @return string
	 */
	private static function get_requested_filter_store() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$requested = isset( $_GET[ self::FILTER_QUERY_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::FILTER_QUERY_ARG ] ) ) : '';

		if ( '' === $requested || null === WQMS_Store::get_store( $requested ) ) {
			return '';
		}

		return $requested;
	}

	/**
	 * Print the Pickup Store dropdown above the Products list.
	 *
	 * Lists every configured store, disabled ones included, straight from the
	 * registry. "All stores" is only the empty option: it is not a store.
	 *
	 * @param string $post_type Post type of the list being rendered.
	 * @param string $which     Table nav position.
	 * @return void
	 */
	public static function render_store_filter( $post_type = '', $which = 'top' ) {
		if ( 'product' !== $post_type || 'top' !== $which ) {
			return;
		}

		$stores = WQMS_Store::get_stores();

		if ( empty( $stores ) ) {
			return;
		}

		$current = self::get_requested_filter_store();
		?>
		<label for="wqms-pickup-store-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by pickup store', 'woocommerce-square-multi-store' ); ?></label>
		<select name="<?php echo esc_attr( self::FILTER_QUERY_ARG ); ?>" id="wqms-pickup-store-filter">
			<option value=""><?php esc_html_e( 'All stores', 'woocommerce-square-multi-store' ); ?></option>
			<?php foreach ( $stores as $store_id => $store ) : ?>
				<option value="<?php echo esc_attr( $store_id ); ?>" <?php selected( $current, (string) $store_id ); ?>><?php echo esc_html( $store['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Restrict the admin Products list to products sold at the chosen store.
	 *
	 * Uses get_tax_query(), the same rule the storefront applies, so the list
	 * and real availability cannot disagree: a product with no store terms, or
	 * one that names this store, is included.
	 *
	 * @param WP_Query $query Query being prepared.
	 * @return void
	 */
	public static function apply_store_filter( $query ) {
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		if ( 'product' !== $query->get( 'post_type' ) ) {
			return;
		}

		$store_id = self::get_requested_filter_store();

		if ( '' === $store_id ) {
			return;
		}

		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = self::get_tax_query( $store_id );

		$query->set( 'tax_query', $tax_query );
	}

	/* ---------------------------------------------------------------------
	 * Product screen
	 * ------------------------------------------------------------------ */

	/**
	 * Register the availability metabox on the product screen.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		$stores = WQMS_Store::get_stores();

		if ( empty( $stores ) ) {
			return;
		}

		add_meta_box(
			'wqms-availability',
			__( 'Pickup store availability', 'woocommerce-square-multi-store' ),
			array( __CLASS__, 'render_meta_box' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Render the availability metabox.
	 *
	 * @param WP_Post $post Product post.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$stores     = WQMS_Store::get_stores();
		$restricted = self::get_store_ids_for_product( $post->ID );
		$mode       = empty( $restricted ) ? 'all' : 'selected';

		wp_nonce_field( self::NONCE_ACTION, 'wqms_availability_nonce' );
		?>
		<p>
			<label>
				<input type="radio" name="wqms_availability_mode" value="all" <?php checked( 'all', $mode ); ?> />
				<?php esc_html_e( 'Sold at every pickup store', 'woocommerce-square-multi-store' ); ?>
			</label>
		</p>
		<p>
			<label>
				<input type="radio" name="wqms_availability_mode" value="selected" <?php checked( 'selected', $mode ); ?> />
				<?php esc_html_e( 'Sold only at the stores below', 'woocommerce-square-multi-store' ); ?>
			</label>
		</p>
		<ul class="wqms-availability-stores">
			<?php foreach ( $stores as $store_id => $store ) : ?>
				<li>
					<label>
						<input type="checkbox" name="wqms_availability_stores[]"
							value="<?php echo esc_attr( $store_id ); ?>"
							<?php checked( in_array( (string) $store_id, $restricted, true ) ); ?> />
						<?php echo esc_html( $store['name'] ); ?>
						<?php if ( empty( $store['enabled'] ) ) : ?>
							<em>(<?php esc_html_e( 'disabled', 'woocommerce-square-multi-store' ); ?>)</em>
						<?php endif; ?>
					</label>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="description">
			<?php esc_html_e( 'Customers choose a pickup store before shopping. A product sold at every store needs no changes here.', 'woocommerce-square-multi-store' ); ?>
		</p>
		<?php
	}

	/**
	 * Save the availability metabox.
	 *
	 * @param int     $post_id Product ID.
	 * @param WP_Post $post    Product post.
	 * @return void
	 */
	public static function save_meta_box( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Absent nonce means this save did not come from the product screen.
		if ( ! isset( $_POST['wqms_availability_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wqms_availability_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		$mode = isset( $_POST['wqms_availability_mode'] ) ? sanitize_key( wp_unslash( $_POST['wqms_availability_mode'] ) ) : 'all';

		if ( 'selected' !== $mode ) {
			wp_set_object_terms( $post_id, array(), self::TAXONOMY );
			self::flush_cache();

			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
		$submitted = isset( $_POST['wqms_availability_stores'] ) ? (array) wp_unslash( $_POST['wqms_availability_stores'] ) : array();
		$stores    = WQMS_Store::get_stores();
		$slugs     = array();

		foreach ( $submitted as $store_id ) {
			$store_id = WQMS_Store::sanitize_store_id( $store_id );

			if ( '' !== $store_id && isset( $stores[ $store_id ] ) ) {
				$slugs[] = $store_id;
			}
		}

		/*
		 * "Selected stores" with nothing selected would make the product
		 * unbuyable everywhere, which is never what someone means. Treat it as
		 * the default instead.
		 */
		wp_set_object_terms( $post_id, $slugs, self::TAXONOMY );
		self::flush_cache();
	}

	/**
	 * Change a product's availability at one store, leaving the others alone.
	 *
	 * The stored model says "no terms means every store", which cannot also
	 * express "no stores at all". So making a product unavailable at one store
	 * converts it to an explicit list of the remaining stores, rather than
	 * removing a term and accidentally meaning the opposite.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $store_id   Internal store ID.
	 * @param bool   $available  Whether the product should be sold there.
	 * @return true|WP_Error
	 */
	public static function set_store_availability( $product_id, $store_id, $available ) {
		$product_id = (int) $product_id;
		$store_id   = WQMS_Store::sanitize_store_id( $store_id );
		$stores     = WQMS_Store::get_stores();

		if ( $product_id <= 0 || '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_invalid_target', __( 'That product or store is not valid.', 'woocommerce-square-multi-store' ) );
		}

		$current = self::get_store_ids_for_product( $product_id );

		if ( $available ) {
			// Already sold everywhere, or already listed: nothing to do.
			if ( empty( $current ) || in_array( $store_id, $current, true ) ) {
				return true;
			}

			$current[] = $store_id;
			wp_set_object_terms( $product_id, array_values( array_unique( $current ) ), self::TAXONOMY );
			self::flush_cache();

			return true;
		}

		// Making it unavailable: build the explicit list of the other stores.
		$remaining = empty( $current ) ? array_keys( $stores ) : $current;
		$remaining = array_values( array_diff( $remaining, array( $store_id ) ) );

		if ( empty( $remaining ) ) {
			return new WP_Error(
				'wqms_last_store',
				__( 'This is the only store that sells this product. Ask an administrator to unpublish it instead.', 'woocommerce-square-multi-store' )
			);
		}

		wp_set_object_terms( $product_id, $remaining, self::TAXONOMY );
		self::flush_cache();

		return true;
	}

	/* ---------------------------------------------------------------------
	 * Products list column
	 * ------------------------------------------------------------------ */

	/**
	 * Add the availability column to the products list.
	 *
	 * Inserted before the date column so it sits with the other product facts
	 * rather than at the far right.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		if ( empty( WQMS_Store::get_stores() ) ) {
			return $columns;
		}

		$inserted = array();

		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$inserted['wqms_availability'] = __( 'Pickup stores', 'woocommerce-square-multi-store' );
			}

			$inserted[ $key ] = $label;
		}

		if ( ! isset( $inserted['wqms_availability'] ) ) {
			$inserted['wqms_availability'] = __( 'Pickup stores', 'woocommerce-square-multi-store' );
		}

		return $inserted;
	}

	/**
	 * Render the availability column for one product.
	 *
	 * "All stores" covers two cases that mean the same thing: no terms at
	 * all (the inverted default -- see section 5), and terms that happen to
	 * name every store currently configured, which is exactly what
	 * accumulates from ticking each store in one at a time, whether by hand
	 * or via the store-wise CSV importer. Neither branch counts stores or
	 * names one -- both compare against WQMS_Store::get_stores() fresh on
	 * every render, so a store added or removed later is picked up with no
	 * change needed here.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'wqms_availability' !== $column ) {
			return;
		}

		$restricted = self::get_store_ids_for_product( $post_id );

		if ( empty( $restricted ) ) {
			printf(
				'<span class="wqms-availability-all">%s</span>',
				esc_html__( 'All stores', 'woocommerce-square-multi-store' )
			);

			return;
		}

		$stores        = WQMS_Store::get_stores();
		$all_store_ids = array_keys( $stores );
		$valid_ids     = array_values( array_intersect( $restricted, $all_store_ids ) );

		// Every store that currently exists is represented -- explicitly, rather
		// than by having no terms at all, but the same meaning to a shop admin.
		if ( ! empty( $all_store_ids ) && empty( array_diff( $all_store_ids, $valid_ids ) ) ) {
			printf(
				'<span class="wqms-availability-all">%s</span>',
				esc_html__( 'All stores', 'woocommerce-square-multi-store' )
			);

			return;
		}

		// Every store this product was ever restricted to has since been
		// deleted. Terms are kept on purpose (see get_store_ids_for_product()),
		// so this is visible rather than silently reading as "all stores".
		if ( empty( $valid_ids ) ) {
			printf(
				'<span class="wqms-availability-none">%s</span>',
				esc_html__( 'Not available at any store', 'woocommerce-square-multi-store' )
			);

			return;
		}

		$names = array();

		foreach ( $restricted as $store_id ) {
			if ( isset( $stores[ $store_id ] ) ) {
				$names[] = $stores[ $store_id ]['name'];
				continue;
			}

			/*
			 * A term left behind by a deleted store. Terms are kept on purpose so
			 * that removing a store cannot silently rewrite product availability,
			 * but it should be visible rather than passed off as a real store.
			 */
			$names[] = sprintf(
				/* translators: %s: store identifier of a store that no longer exists. */
				__( '%s (removed)', 'woocommerce-square-multi-store' ),
				$store_id
			);
		}

		echo esc_html( implode( ', ', $names ) );
	}

	/* ---------------------------------------------------------------------
	 * Migration
	 * ------------------------------------------------------------------ */

	/**
	 * Derive availability from the legacy store-to-category mapping.
	 *
	 * For each store that still has a category mapped, every product in that
	 * category tree is marked as available at that store. Products already
	 * carrying availability terms are left alone, so the tool is safe to run
	 * more than once, and nothing is ever deleted or re-categorised.
	 *
	 * @param bool $dry_run When true, report what would change without writing.
	 * @return array Report: scanned, updated, skipped, stores.
	 */
	public static function migrate_from_categories( $dry_run = true ) {
		$report = array(
			'scanned' => 0,
			'updated' => 0,
			'skipped' => 0,
			'stores'  => array(),
		);

		foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
			$category_id = (int) $store['category_id'];

			if ( $category_id <= 0 ) {
				continue;
			}

			$product_ids = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'any',
					'numberposts'    => -1,
					'fields'         => 'ids',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy'         => 'product_cat',
							'field'            => 'term_id',
							'terms'            => array( $category_id ),
							'include_children' => true,
						),
					),
				)
			);

			$report['stores'][ $store_id ] = count( $product_ids );

			foreach ( $product_ids as $product_id ) {
				++$report['scanned'];

				$existing = wp_get_object_terms( $product_id, self::TAXONOMY, array( 'fields' => 'slugs' ) );
				$existing = is_wp_error( $existing ) ? array() : $existing;

				if ( in_array( (string) $store_id, $existing, true ) ) {
					++$report['skipped'];
					continue;
				}

				++$report['updated'];

				if ( ! $dry_run ) {
					wp_set_object_terms( $product_id, array( (string) $store_id ), self::TAXONOMY, true );
				}
			}
		}

		self::flush_cache();

		return $report;
	}
}
