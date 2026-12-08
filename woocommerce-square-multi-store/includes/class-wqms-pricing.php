<?php
/**
 * Per-store product pricing.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the price a product sells for at the customer's chosen store.
 *
 * Prices are held as product meta, one entry per store, each with an optional
 * regular and sale price. Resolution rules:
 *
 *   product has no entry for this store -> WooCommerce's own prices apply
 *                                          unchanged, including any global sale
 *   product has an entry                 -> the store's regular price applies,
 *                                          and the product is on sale at that
 *                                          store only if the store has its own
 *                                          sale price
 *
 * The first rule means a product nobody has touched behaves exactly as it does
 * today. The second means a global sale never leaks into a store that has its
 * own pricing, which is what the business asked for.
 *
 * Nothing here trusts the browser: the store is resolved server-side and the
 * order total is recalculated from these prices before payment.
 */
class WQMS_Pricing {

	/** Product meta holding the per-store prices. */
	const META_KEY = '_wqms_store_prices';

	/** Nonce action for the product pricing fields. */
	const NONCE_ACTION = 'wqms_save_store_prices';

	/** Schema version of the price index table. */
	const DB_VERSION = '1.0.0';

	/** Option holding the installed price index schema version. */
	const DB_VERSION_OPTION = 'wqms_price_index_version';

	/**
	 * Per-request cache of resolved prices, keyed product:store.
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
		// Price resolution on the storefront.
		add_filter( 'woocommerce_product_get_price', array( __CLASS__, 'filter_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_regular_price', array( __CLASS__, 'filter_regular_price' ), 10, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( __CLASS__, 'filter_sale_price' ), 10, 2 );
		add_filter( 'woocommerce_product_is_on_sale', array( __CLASS__, 'filter_is_on_sale' ), 10, 2 );

		/*
		 * Variable products are not in use, but if they ever are, the variation
		 * price cache must not serve one store's prices to another.
		 */
		add_filter( 'woocommerce_get_variation_prices_hash', array( __CLASS__, 'filter_variation_prices_hash' ) );

		// Product screen.
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'render_product_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product_fields' ) );

		add_action( 'wqms_stores_changed', array( __CLASS__, 'flush_cache' ) );

		// Keep the sorting and filtering index in step with the prices.
		add_action( 'wqms_product_prices_updated', array( __CLASS__, 'index_product' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'index_product' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'index_product' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'remove_product_from_index' ) );
		add_action( 'wqms_store_deleted', array( __CLASS__, 'remove_store_from_index' ) );

		// Catalogue sorting and price-range filtering.
		add_filter( 'posts_clauses', array( __CLASS__, 'filter_posts_clauses' ), 999, 2 );
		add_filter( 'query', array( __CLASS__, 'filter_price_range_query' ) );
	}

	/* ---------------------------------------------------------------------
	 * Price index
	 *
	 * WooCommerce sorts and filters by price through wc_product_meta_lookup,
	 * which holds one row per product with nowhere for a second price. This
	 * table carries the per-store figures, and is LEFT JOINed so a product with
	 * no store price simply falls back to WooCommerce's own.
	 * ------------------------------------------------------------------ */

	/**
	 * Name of the price index table.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . 'wqms_store_price';
	}

	/**
	 * Create or update the price index table.
	 *
	 * @param bool $force Rebuild even when the schema version is current.
	 * @return void
	 */
	public static function install_table( $force = false ) {
		if ( ! $force && self::DB_VERSION === get_option( self::DB_VERSION_OPTION, '' ) ) {
			return;
		}

		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table_name();
		$collate = $wpdb->has_cap( 'collation' ) ? $wpdb->get_charset_collate() : '';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
		dbDelta(
			"CREATE TABLE {$table} (
				product_id BIGINT UNSIGNED NOT NULL,
				store_id VARCHAR(40) NOT NULL,
				min_price DECIMAL(19,4) NULL DEFAULT NULL,
				max_price DECIMAL(19,4) NULL DEFAULT NULL,
				onsale TINYINT(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (product_id, store_id),
				KEY store_price (store_id, min_price),
				KEY store_onsale (store_id, onsale)
			) {$collate};"
		);

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Whether the price index table exists.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}

	/**
	 * Rebuild the index rows for one product.
	 *
	 * Only stores with their own pricing get a row; everything else falls back
	 * to WooCommerce's figures through the LEFT JOIN, which keeps this table
	 * small and makes an untouched catalogue cost nothing.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public static function index_product( $product_id ) {
		global $wpdb;

		$product_id = (int) $product_id;

		if ( $product_id <= 0 || ! self::table_exists() ) {
			return;
		}

		if ( 'product' !== get_post_type( $product_id ) ) {
			return;
		}

		self::flush_cache();
		self::remove_product_from_index( $product_id );

		$stored = self::get_stored_prices( $product_id );

		if ( empty( $stored ) ) {
			return;
		}

		foreach ( array_keys( $stored ) as $store_id ) {
			$resolved = self::resolve( $product_id, $store_id );

			if ( null === $resolved || '' === $resolved['price'] ) {
				continue;
			}

			// Simple products have a single price, so the range is that price.
			$price = (float) $resolved['price'];

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->replace(
				self::table_name(),
				array(
					'product_id' => $product_id,
					'store_id'   => $store_id,
					'min_price'  => $price,
					'max_price'  => $price,
					'onsale'     => $resolved['on_sale'] ? 1 : 0,
				),
				array( '%d', '%s', '%f', '%f', '%d' )
			);
		}
	}

	/**
	 * Drop a product's index rows.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public static function remove_product_from_index( $product_id ) {
		global $wpdb;

		$product_id = (int) $product_id;

		if ( $product_id <= 0 || ! self::table_exists() ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( self::table_name(), array( 'product_id' => $product_id ), array( '%d' ) );
	}

	/**
	 * Drop every indexed price belonging to a store.
	 *
	 * Runs when the store record is deleted. Without it the rows would linger,
	 * and a later store created with the same ID would silently inherit the old
	 * store's prices.
	 *
	 * @param string $store_id Internal store ID.
	 * @return void
	 */
	public static function remove_store_from_index( $store_id ) {
		global $wpdb;

		$store_id = (string) $store_id;

		if ( '' === $store_id || ! self::table_exists() ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( self::table_name(), array( 'store_id' => $store_id ), array( '%s' ) );
	}

	/**
	 * Rebuild the whole index.
	 *
	 * @return int Number of products indexed.
	 */
	public static function reindex_all() {
		global $wpdb;

		if ( ! self::table_exists() ) {
			self::install_table( true );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'TRUNCATE TABLE ' . self::table_name() ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		/*
		 * Only products that actually carry store pricing need indexing, which
		 * keeps this proportional to the prices set rather than the catalogue.
		 */
		$product_ids = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);

		foreach ( $product_ids as $product_id ) {
			self::index_product( $product_id );
		}

		return count( $product_ids );
	}

	/* ---------------------------------------------------------------------
	 * Catalogue sorting and filtering
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a query is one whose prices should follow the selected store.
	 *
	 * @param WP_Query $query Query object.
	 * @return bool
	 */
	private static function is_product_query( $query ) {
		if ( ! $query instanceof WP_Query ) {
			return false;
		}

		$post_type = $query->get( 'post_type' );
		$post_type = is_array( $post_type ) ? $post_type : array( $post_type );

		return in_array( 'product', $post_type, true ) || in_array( 'product_variation', $post_type, true );
	}

	/**
	 * Point catalogue price sorting and filtering at the store's prices.
	 *
	 * Rather than reimplementing each WooCommerce ordering method, this rewrites
	 * the column references they produce. Sorting, the price filter widget and
	 * anything else built on the same lookup columns are all covered by the one
	 * hook, and a product with no store price falls back through COALESCE.
	 *
	 * @param array    $clauses Query clauses.
	 * @param WP_Query $query   Query object.
	 * @return array
	 */
	public static function filter_posts_clauses( $clauses, $query = null ) {
		global $wpdb;

		if ( is_admin() && ! wp_doing_ajax() ) {
			return $clauses;
		}

		if ( ! self::is_product_query( $query ) || ! self::table_exists() ) {
			return $clauses;
		}

		$store_id = WQMS_Selector::get_selected_store_id();

		if ( '' === $store_id ) {
			return $clauses;
		}

		$where   = isset( $clauses['where'] ) ? $clauses['where'] : '';
		$orderby = isset( $clauses['orderby'] ) ? $clauses['orderby'] : '';

		// Only intervene where WooCommerce is actually using the price columns.
		if ( false === strpos( $where . $orderby, 'wc_product_meta_lookup.min_price' )
			&& false === strpos( $where . $orderby, 'wc_product_meta_lookup.max_price' ) ) {
			return $clauses;
		}

		$table = self::table_name();
		$alias = 'wqms_price_index';

		$clauses['join'] .= $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and alias are plugin constants.
			" LEFT JOIN {$table} AS {$alias} ON {$alias}.product_id = {$wpdb->posts}.ID AND {$alias}.store_id = %s ",
			$store_id
		);

		$search  = array( 'wc_product_meta_lookup.min_price', 'wc_product_meta_lookup.max_price' );
		$replace = array(
			"COALESCE({$alias}.min_price, wc_product_meta_lookup.min_price)",
			"COALESCE({$alias}.max_price, wc_product_meta_lookup.max_price)",
		);

		foreach ( array( 'where', 'orderby' ) as $part ) {
			if ( ! empty( $clauses[ $part ] ) ) {
				$clauses[ $part ] = str_replace( $search, $replace, $clauses[ $part ] );
			}
		}

		return $clauses;
	}

	/**
	 * Point the Blocks price-range slider at the store's prices.
	 *
	 * The Store API builds this range as raw SQL with no hook of its own, so the
	 * generic wpdb 'query' filter is used, matched narrowly against that one
	 * statement. This is coupled to WooCommerce's SQL, so it is written to fail
	 * safe: if the statement ever changes shape, the match simply misses and the
	 * default range is used.
	 *
	 * @param string $sql Query about to run.
	 * @return string
	 */
	public static function filter_price_range_query( $sql ) {
		global $wpdb;

		if ( ! is_string( $sql ) || false === strpos( $sql, 'min( min_price ) as min_price' ) ) {
			return $sql;
		}

		if ( ! self::table_exists() ) {
			return $sql;
		}

		$store_id = WQMS_Selector::get_selected_store_id();

		if ( '' === $store_id ) {
			return $sql;
		}

		$lookup = $wpdb->wc_product_meta_lookup;

		if ( false === strpos( $sql, $lookup ) ) {
			return $sql;
		}

		$table = self::table_name();
		$alias = 'wqms_price_range';
		$store = esc_sql( $store_id );

		$sql = str_replace(
			"FROM {$lookup}",
			"FROM {$lookup} LEFT JOIN {$table} AS {$alias} ON {$alias}.product_id = {$lookup}.product_id AND {$alias}.store_id = '{$store}'",
			$sql
		);

		$sql = str_replace(
			array( 'min( min_price ) as min_price', 'MAX( max_price ) as max_price', 'WHERE product_id IN' ),
			array(
				"min( COALESCE({$alias}.min_price, {$lookup}.min_price) ) as min_price",
				"MAX( COALESCE({$alias}.max_price, {$lookup}.max_price) ) as max_price",
				"WHERE {$lookup}.product_id IN",
			),
			$sql
		);

		return $sql;
	}

	/**
	 * Clear the per-request price cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = array();
	}

	/* ---------------------------------------------------------------------
	 * Stored prices
	 * ------------------------------------------------------------------ */

	/**
	 * Read the raw per-store prices stored against a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array Store ID => array( regular, sale ).
	 */
	public static function get_stored_prices( $product_id ) {
		$stored = get_post_meta( (int) $product_id, self::META_KEY, true );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Write the per-store prices for a product.
	 *
	 * Entries with no regular and no sale price are dropped, so a product only
	 * carries store pricing where it has actually been set.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $prices     Store ID => array( regular, sale ).
	 * @return array The prices as stored.
	 */
	public static function set_stored_prices( $product_id, array $prices ) {
		$stores = WQMS_Store::get_stores();
		$clean  = array();

		foreach ( $prices as $store_id => $entry ) {
			$store_id = WQMS_Store::sanitize_store_id( $store_id );

			if ( '' === $store_id || ! isset( $stores[ $store_id ] ) || ! is_array( $entry ) ) {
				continue;
			}

			$regular = isset( $entry['regular'] ) ? wc_format_decimal( $entry['regular'] ) : '';
			$sale    = isset( $entry['sale'] ) ? wc_format_decimal( $entry['sale'] ) : '';

			// A sale price that is not below the price it discounts is not a sale.
			if ( '' !== $sale ) {
				$compare = '' !== $regular ? $regular : self::get_default_regular_price( $product_id );

				if ( '' !== $compare && (float) $sale >= (float) $compare ) {
					$sale = '';
				}
			}

			if ( '' === $regular && '' === $sale ) {
				continue;
			}

			$clean[ $store_id ] = array(
				'regular' => $regular,
				'sale'    => $sale,
			);
		}

		if ( empty( $clean ) ) {
			delete_post_meta( (int) $product_id, self::META_KEY );
		} else {
			update_post_meta( (int) $product_id, self::META_KEY, $clean );
		}

		self::flush_cache();

		/**
		 * Fires after a product's per-store prices change.
		 *
		 * @param int   $product_id Product ID.
		 * @param array $clean      Prices as stored.
		 */
		do_action( 'wqms_product_prices_updated', (int) $product_id, $clean );

		return $clean;
	}

	/**
	 * Set one store's prices, leaving every other store's untouched.
	 *
	 * Used by the store owner screen, where a user may only change their own
	 * store. Passing empty values clears that store's pricing and returns the
	 * product to WooCommerce's own prices there.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $store_id   Internal store ID.
	 * @param string $regular    Regular price, or an empty string.
	 * @param string $sale       Sale price, or an empty string.
	 * @return array The prices as stored.
	 */
	public static function set_store_price( $product_id, $store_id, $regular, $sale ) {
		$store_id = WQMS_Store::sanitize_store_id( $store_id );
		$prices   = self::get_stored_prices( $product_id );

		$prices[ $store_id ] = array(
			'regular' => $regular,
			'sale'    => $sale,
		);

		return self::set_stored_prices( $product_id, $prices );
	}

	/**
	 * A product's own regular price, read without triggering our filters.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private static function get_default_regular_price( $product_id ) {
		$product = wc_get_product( $product_id );

		// The 'edit' context skips WooCommerce's value filters, so this cannot recurse.
		return $product ? (string) $product->get_regular_price( 'edit' ) : '';
	}

	/* ---------------------------------------------------------------------
	 * Resolution
	 * ------------------------------------------------------------------ */

	/**
	 * Resolve the prices that apply to a product at a store.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $store_id   Internal store ID.
	 * @return array|null Array of regular, sale, price and on_sale, or null when
	 *                    WooCommerce's own prices should apply unchanged.
	 */
	public static function resolve( $product_id, $store_id ) {
		$product_id = (int) $product_id;
		$store_id   = (string) $store_id;

		if ( $product_id <= 0 || '' === $store_id ) {
			return null;
		}

		$key = $product_id . ':' . $store_id;

		if ( array_key_exists( $key, self::$cache ) ) {
			return self::$cache[ $key ];
		}

		$stored = self::get_stored_prices( $product_id );

		if ( ! isset( $stored[ $store_id ] ) ) {
			// No store pricing for this product: WooCommerce's own prices stand.
			self::$cache[ $key ] = null;

			return null;
		}

		$entry   = $stored[ $store_id ];
		$regular = '' !== $entry['regular'] ? $entry['regular'] : self::get_default_regular_price( $product_id );
		$sale    = $entry['sale'];
		$on_sale = '' !== $sale && '' !== $regular && (float) $sale < (float) $regular;

		$resolved = array(
			'regular' => $regular,
			'sale'    => $sale,
			'price'   => $on_sale ? $sale : $regular,
			'on_sale' => $on_sale,
		);

		self::$cache[ $key ] = $resolved;

		return $resolved;
	}

	/**
	 * Resolve a product's prices for the store the customer has chosen.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null
	 */
	public static function resolve_for_selected_store( $product_id ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return null;
		}

		$store_id = WQMS_Selector::get_selected_store_id();

		return '' === $store_id ? null : self::resolve( $product_id, $store_id );
	}

	/**
	 * Resolve the price a product sells for at a store, as a plain figure.
	 *
	 * Used by order recalculation, where the store comes from the order rather
	 * than the customer's current selection.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $store_id   Internal store ID.
	 * @return string Price, falling back to the product's own price.
	 */
	public static function get_price_for_store( $product_id, $store_id ) {
		$resolved = self::resolve( $product_id, $store_id );

		if ( null !== $resolved ) {
			return (string) $resolved['price'];
		}

		$product = wc_get_product( $product_id );

		return $product ? (string) $product->get_price( 'edit' ) : '';
	}

	/* ---------------------------------------------------------------------
	 * WooCommerce price filters
	 * ------------------------------------------------------------------ */

	/**
	 * Apply the store price.
	 *
	 * @param string     $price   Current price.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_price( $price, $product ) {
		$resolved = self::resolve_product( $product );

		return null === $resolved ? $price : $resolved['price'];
	}

	/**
	 * Apply the store regular price.
	 *
	 * @param string     $price   Current regular price.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_regular_price( $price, $product ) {
		$resolved = self::resolve_product( $product );

		return null === $resolved ? $price : $resolved['regular'];
	}

	/**
	 * Apply the store sale price.
	 *
	 * A store with its own pricing and no sale price is not on sale, even when
	 * the product carries a global sale price.
	 *
	 * @param string     $price   Current sale price.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_sale_price( $price, $product ) {
		$resolved = self::resolve_product( $product );

		return null === $resolved ? $price : $resolved['sale'];
	}

	/**
	 * Apply the store sale status.
	 *
	 * @param bool       $on_sale Whether the product is on sale.
	 * @param WC_Product $product Product object.
	 * @return bool
	 */
	public static function filter_is_on_sale( $on_sale, $product ) {
		$resolved = self::resolve_product( $product );

		return null === $resolved ? $on_sale : $resolved['on_sale'];
	}

	/**
	 * Keep WooCommerce's variation price cache separated per store.
	 *
	 * @param array $hash Cache hash components.
	 * @return array
	 */
	public static function filter_variation_prices_hash( $hash ) {
		$store_id = WQMS_Selector::get_selected_store_id();

		if ( '' !== $store_id ) {
			$hash[] = 'wqms:' . $store_id;
		}

		return $hash;
	}

	/**
	 * Resolve prices for a product object, guarding against bad input.
	 *
	 * @param mixed $product Product object.
	 * @return array|null
	 */
	private static function resolve_product( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}

		// Variations inherit their parent's store pricing.
		$product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();

		return self::resolve_for_selected_store( $product_id );
	}

	/* ---------------------------------------------------------------------
	 * Order verification
	 * ------------------------------------------------------------------ */

	/**
	 * Check an order's line prices against the store it is being charged to.
	 *
	 * The customer's basket is priced for whichever store was selected at the
	 * time. This re-derives each line from the store recorded on the order, so a
	 * basket priced for one store can never be charged through another — whether
	 * that happened through a second browser tab, a stale session, or a crafted
	 * request.
	 *
	 * It reports rather than rewrites: silently changing the amount a customer
	 * agreed to is worse than refusing the payment.
	 *
	 * @param WC_Order $order    Order to check.
	 * @param string   $store_id Internal store ID the order will be charged to.
	 * @return array Mismatches, each with item, expected and actual. Empty when correct.
	 */
	public static function audit_order( $order, $store_id ) {
		$mismatches = array();

		if ( ! $order instanceof WC_Order || '' === (string) $store_id ) {
			return $mismatches;
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();

			if ( ! $product ) {
				continue;
			}

			$quantity = (int) $item->get_quantity();

			if ( $quantity <= 0 ) {
				continue;
			}

			$store_price = self::get_price_for_store(
				$product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id(),
				$store_id
			);

			if ( '' === $store_price ) {
				continue;
			}

			/*
			 * Prices may be entered inclusive of tax, so the comparable figure is
			 * derived through WooCommerce rather than multiplied by hand.
			 */
			$expected = wc_get_price_excluding_tax(
				$product,
				array(
					'price' => $store_price,
					'qty'   => $quantity,
				)
			);

			$actual = (float) $item->get_subtotal();

			// A cent of rounding is not a discrepancy.
			if ( abs( (float) $expected - $actual ) <= 0.01 ) {
				continue;
			}

			$mismatches[] = array(
				'item'     => $item->get_name(),
				'expected' => (float) $expected,
				'actual'   => $actual,
			);
		}

		return $mismatches;
	}

	/* ---------------------------------------------------------------------
	 * Product screen
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the current user may edit store prices for every store.
	 *
	 * @return bool
	 */
	public static function current_user_can_edit_all() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Render the per-store price fields on the product screen.
	 *
	 * @return void
	 */
	public static function render_product_fields() {
		$stores = WQMS_Store::get_stores();

		if ( empty( $stores ) || ! self::current_user_can_edit_all() ) {
			return;
		}

		global $post;

		$stored   = self::get_stored_prices( $post->ID );
		$currency = get_woocommerce_currency_symbol();

		echo '<div class="options_group wqms-store-pricing">';
		wp_nonce_field( self::NONCE_ACTION, 'wqms_store_prices_nonce' );

		echo '<p class="form-field"><strong>' . esc_html__( 'Store pricing', 'woocommerce-square-multi-store' ) . '</strong><br />';
		echo '<span class="description">' . esc_html__( 'Leave a store blank to use the prices above. Setting a store price means that store is only on sale if you also give it a sale price.', 'woocommerce-square-multi-store' ) . '</span></p>';

		foreach ( $stores as $store_id => $store ) {
			$entry = isset( $stored[ $store_id ] ) ? $stored[ $store_id ] : array(
				'regular' => '',
				'sale'    => '',
			);

			woocommerce_wp_text_input(
				array(
					'id'          => 'wqms_store_price_regular_' . $store_id,
					'name'        => 'wqms_store_price[' . $store_id . '][regular]',
					'value'       => $entry['regular'],
					/* translators: 1: store name, 2: currency symbol. */
					'label'       => sprintf( __( '%1$s regular price (%2$s)', 'woocommerce-square-multi-store' ), $store['name'], $currency ),
					'data_type'   => 'price',
					'desc_tip'    => false,
					'wrapper_class' => 'wqms-store-price-field',
				)
			);

			woocommerce_wp_text_input(
				array(
					'id'          => 'wqms_store_price_sale_' . $store_id,
					'name'        => 'wqms_store_price[' . $store_id . '][sale]',
					'value'       => $entry['sale'],
					/* translators: 1: store name, 2: currency symbol. */
					'label'       => sprintf( __( '%1$s sale price (%2$s)', 'woocommerce-square-multi-store' ), $store['name'], $currency ),
					'data_type'   => 'price',
					'desc_tip'    => false,
					'wrapper_class' => 'wqms-store-price-field',
				)
			);
		}

		echo '</div>';
	}

	/**
	 * Save the per-store price fields.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product_fields( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// Absent nonce means this save did not come from the product screen.
		if ( ! isset( $_POST['wqms_store_prices_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wqms_store_prices_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! self::current_user_can_edit_all() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized in set_stored_prices().
		$submitted = isset( $_POST['wqms_store_price'] ) && is_array( $_POST['wqms_store_price'] ) ? wp_unslash( $_POST['wqms_store_price'] ) : array();

		self::set_stored_prices( $product->get_id(), $submitted );
	}
}
