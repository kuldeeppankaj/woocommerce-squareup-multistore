<?php
/**
 * Catering products: kept off the public storefront.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps catering products (the ones in the catering product category) away from
 * the public site. They are reachable only through the catering form.
 *
 * - Hidden from the shop page, other category pages, product search, the site
 *   search, related products, the `[products]` shortcode and the XML sitemap.
 * - A catering product's own URL redirects visitors to the shop page. People who
 *   can edit products (admins, shop managers) can still preview it.
 * - They cannot be added to the normal cart.
 * - Customers' order pages do not link to them.
 * - In the admin, the Products list gets a "Catering" view beside All, Published
 *   and Trash.
 *
 * The catering form, the admin and `wc_get_products()` are untouched.
 *
 * To turn all of the public hiding off:
 * `add_filter( 'wqms_catering_hide_from_shop', '__return_false' );`
 */
class WQMS_Catering_Visibility {

	/** Query argument for the admin Products list "Catering" view. */
	const ADMIN_VIEW_ARG = 'wqms_catering_products';

	/**
	 * Per-request cache of the catering term IDs.
	 *
	 * @var int[]|null
	 */
	private static $term_ids = null;

	/**
	 * Whether the current request is a public REST request for products.
	 *
	 * @var bool
	 */
	private static $rest_guard = false;

	/**
	 * Per-request cache of the catering product IDs, and a flag that stops the
	 * lookup query from triggering its own filters.
	 *
	 * @var int[]|null
	 */
	private static $product_ids = null;

	/**
	 * Whether the product ID lookup is running.
	 *
	 * @var bool
	 */
	private static $looking_up = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Lists.
		add_action( 'woocommerce_product_query', array( __CLASS__, 'filter_product_query' ) );
		add_filter( 'woocommerce_shortcode_products_query', array( __CLASS__, 'filter_shortcode_query' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_search' ) );
		add_filter( 'woocommerce_related_products', array( __CLASS__, 'filter_related' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'filter_sitemap' ), 10, 2 );

		// The catering category itself: category lists, widgets, menus, the category REST routes.
		add_filter( 'get_terms_args', array( __CLASS__, 'filter_term_args' ), 10, 2 );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'filter_menu_items' ) );

		// Public REST routes (the Store API behind product blocks, and the WordPress REST API).
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'guard_rest_request' ), 10, 3 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_rest_query' ) );

		// The product page, the cart and links to it.
		add_action( 'template_redirect', array( __CLASS__, 'redirect_product_page' ), 1 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'block_add_to_cart' ), 5, 2 );
		add_filter( 'woocommerce_add_to_cart_quantity', array( __CLASS__, 'block_cart_quantity' ), 5, 2 );
		add_filter( 'woocommerce_order_item_permalink', array( __CLASS__, 'remove_order_item_link' ), 10, 2 );

		// Admin: a "Catering" view on the Products list.
		add_filter( 'views_edit-product', array( __CLASS__, 'add_admin_view' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_admin_list' ) );
	}

	/**
	 * Whether public hiding is on.
	 *
	 * @return bool
	 */
	private static function enabled() {
		return ! is_admin() && (bool) apply_filters( 'wqms_catering_hide_from_shop', true );
	}

	/**
	 * The catering category's term ID, plus its sub-categories.
	 *
	 * @return int[] Empty when the category does not exist.
	 */
	public static function get_term_ids() {
		if ( null !== self::$term_ids ) {
			return self::$term_ids;
		}

		$slug = (string) apply_filters( 'wqms_catering_category', WQMS_Catering::CATEGORY );
		$term = get_term_by( 'slug', $slug, 'product_cat' );

		self::$term_ids = array();

		if ( $term && ! is_wp_error( $term ) ) {
			$children       = get_term_children( $term->term_id, 'product_cat' );
			self::$term_ids = array_map( 'intval', array_merge( array( $term->term_id ), is_wp_error( $children ) ? array() : $children ) );
		}

		return self::$term_ids;
	}

	/**
	 * Forget the cached term IDs (tests, and after the category changes).
	 *
	 * @return void
	 */
	public static function flush() {
		self::$term_ids    = null;
		self::$product_ids = null;
	}

	/**
	 * Whether a product is a catering product.
	 *
	 * @param int $product_id Product (or variation parent) ID.
	 * @return bool
	 */
	public static function is_catering_product( $product_id ) {
		$terms = self::get_term_ids();

		return $terms && has_term( $terms, 'product_cat', (int) $product_id );
	}

	/**
	 * IDs of every product in the catering category.
	 *
	 * @return int[]
	 */
	private static function product_ids() {
		if ( self::$looking_up ) {
			return array();
		}

		if ( null !== self::$product_ids ) {
			return self::$product_ids;
		}

		$terms = self::get_term_ids();

		if ( ! $terms ) {
			return array();
		}

		// This query fires pre_get_posts like any other, which would call back in here.
		self::$looking_up = true;

		try {
			self::$product_ids = array_map(
				'intval',
				get_posts(
					array(
						'post_type'              => 'product',
						'post_status'            => 'any',
						'numberposts'            => -1,
						'fields'                 => 'ids',
						'no_found_rows'          => true,
						'update_post_meta_cache' => false,
						'update_post_term_cache' => false,
						'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
							array(
								'taxonomy' => 'product_cat',
								'field'    => 'term_id',
								'terms'    => $terms,
							),
						),
					)
				)
			);
		} finally {
			self::$looking_up = false;
		}

		return self::$product_ids;
	}

	/* ---------------------------------------------------------------------
	 * Lists
	 * ------------------------------------------------------------------ */

	/**
	 * Shop, category and product-search queries: leave catering products out.
	 *
	 * @param WP_Query $query The product query.
	 * @return void
	 */
	public static function filter_product_query( $query ) {
		if ( ! $query instanceof WP_Query || ! self::enabled() ) {
			return;
		}

		$terms = self::get_term_ids();

		if ( ! $terms ) {
			return;
		}

		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => $terms,
			'operator'         => 'NOT IN',
			'include_children' => true,
		);

		$query->set( 'tax_query', $tax_query );
	}

	/**
	 * The `[products]` shortcode (and the blocks built on it).
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function filter_shortcode_query( $args ) {
		$terms = self::get_term_ids();

		if ( ! self::enabled() || ! $terms || ! is_array( $args ) ) {
			return $args;
		}

		$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => $terms,
			'operator'         => 'NOT IN',
			'include_children' => true,
		);

		return $args;
	}

	/**
	 * The site's own search and feeds: leave catering products out of the results.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function filter_search( $query ) {
		if ( ! $query instanceof WP_Query || ! self::enabled() || ! $query->is_main_query() || ! ( $query->is_search() || $query->is_feed() ) ) {
			return;
		}

		$ids = self::product_ids();

		if ( ! $ids ) {
			return;
		}

		$query->set( 'post__not_in', array_values( array_unique( array_merge( (array) $query->get( 'post__not_in' ), $ids ) ) ) );
	}

	/**
	 * Related products: never suggest a catering product.
	 *
	 * @param array $related Related product IDs.
	 * @return array
	 */
	public static function filter_related( $related ) {
		if ( ! self::enabled() || ! is_array( $related ) || ! $related ) {
			return $related;
		}

		$ids = self::product_ids();

		return $ids ? array_values( array_diff( array_map( 'intval', $related ), $ids ) ) : $related;
	}

	/**
	 * Public REST requests for products: hide catering products from lists, and
	 * answer 404 for a catering product asked for by ID or slug.
	 *
	 * Covers the Store API (used by product blocks), the WordPress REST product
	 * route and REST search. People who can edit products are not affected, and
	 * neither are other routes (the authenticated WooCommerce API, the cart).
	 *
	 * @param WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response Response so far.
	 * @param array                                           $handler  Route handler.
	 * @param WP_REST_Request                                 $request  Request.
	 * @return mixed
	 */
	public static function guard_rest_request( $response, $handler, $request ) {
		unset( $handler );

		if ( ! $request instanceof WP_REST_Request || ! self::enabled() || current_user_can( 'edit_products' ) || ! self::get_term_ids() ) {
			return $response;
		}

		$route = $request->get_route();

		if ( ! preg_match( '#^/(?:wc/store/v\d+/products|wp/v2/products?|wp/v2/product_cat|wp/v2/search)(?:/|$)#', $route ) ) {
			return $response;
		}

		self::$rest_guard = true;

		// The catering category itself, by ID.
		if ( preg_match( '#^/(?:wc/store/v\d+/products/categories|wp/v2/product_cat)/(\d+)$#', $route, $m ) && in_array( (int) $m[1], self::get_term_ids(), true ) ) {
			return new WP_Error( 'rest_term_invalid', __( 'Term does not exist.', 'woocommerce-square-multi-store' ), array( 'status' => 404 ) );
		}

		// A single product, by ID or by slug.
		if ( preg_match( '#^/(?:wc/store/v\d+/products|wp/v2/products?)/([^/]+)$#', $route, $m ) && 'collection-data' !== $m[1] && 'attributes' !== $m[1] && 'reviews' !== $m[1] ) {
			$id = ctype_digit( $m[1] ) ? (int) $m[1] : 0;

			if ( ! $id ) {
				$post = get_page_by_path( rawurldecode( $m[1] ), OBJECT, 'product' );
				$id   = $post ? (int) $post->ID : 0;
			}

			if ( $id && self::is_catering_product( $id ) ) {
				return new WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.', 'woocommerce-square-multi-store' ), array( 'status' => 404 ) );
			}
		}

		return $response;
	}

	/**
	 * While a public REST product request runs, leave catering products out of
	 * every product query it makes.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function filter_rest_query( $query ) {
		if ( ! self::$rest_guard || ! $query instanceof WP_Query ) {
			return;
		}

		$types = array_map( 'strval', (array) $query->get( 'post_type' ) );

		if ( ! in_array( 'product', $types, true ) && ! in_array( 'any', $types, true ) ) {
			return;
		}

		$ids = self::product_ids();

		if ( $ids ) {
			$query->set( 'post__not_in', array_values( array_unique( array_merge( (array) $query->get( 'post__not_in' ), $ids ) ) ) );
		}
	}

	/**
	 * Leave the catering category (and its sub-categories) out of category lists.
	 *
	 * Product category queries are filtered for the public: the shop page's
	 * category tiles, category widgets and blocks, `[product_categories]`, dropdowns,
	 * the sitemap and the category REST routes. A query that names exact terms
	 * (include, slug, name) and anything in the admin or by someone who can edit
	 * products is left alone.
	 *
	 * @param array    $args       Term query arguments.
	 * @param string[] $taxonomies Taxonomies being queried.
	 * @return array
	 */
	public static function filter_term_args( $args, $taxonomies ) {
		static $busy = false;

		if ( $busy || ! is_array( $args ) || ! in_array( 'product_cat', (array) $taxonomies, true ) ) {
			return $args;
		}

		if ( ! self::enabled() || current_user_can( 'edit_products' ) ) {
			return $args;
		}

		if ( ! empty( $args['include'] ) || ! empty( $args['slug'] ) || ! empty( $args['name'] ) || ! empty( $args['term_taxonomy_id'] ) || ! empty( $args['object_ids'] ) ) {
			return $args;
		}

		// Looking up the catering terms can itself query terms (the hierarchy cache).
		$busy = true;

		try {
			$terms = self::get_term_ids();
		} finally {
			$busy = false;
		}

		if ( ! $terms ) {
			return $args;
		}

		$args['exclude'] = array_values( array_unique( array_merge( wp_parse_id_list( isset( $args['exclude'] ) ? $args['exclude'] : array() ), $terms ) ) );

		return $args;
	}

	/**
	 * Menu items that point at the catering category or a catering product would
	 * only lead to the shop page, so leave them out.
	 *
	 * @param array $items Menu item objects.
	 * @return array
	 */
	public static function filter_menu_items( $items ) {
		if ( ! is_array( $items ) || ! self::enabled() || current_user_can( 'edit_products' ) ) {
			return $items;
		}

		$terms = self::get_term_ids();

		if ( ! $terms ) {
			return $items;
		}

		return array_values(
			array_filter(
				$items,
				static function ( $item ) use ( $terms ) {
					if ( ! is_object( $item ) ) {
						return true;
					}

					$object_id = isset( $item->object_id ) ? (int) $item->object_id : 0;

					if ( 'taxonomy' === $item->type && 'product_cat' === $item->object && in_array( $object_id, $terms, true ) ) {
						return false;
					}

					if ( 'post_type' === $item->type && 'product' === $item->object && self::is_catering_product( $object_id ) ) {
						return false;
					}

					return true;
				}
			)
		);
	}

	/**
	 * Keep catering products out of the XML sitemap.
	 *
	 * @param array  $args      Query arguments.
	 * @param string $post_type Post type being listed.
	 * @return array
	 */
	public static function filter_sitemap( $args, $post_type ) {
		$terms = self::get_term_ids();

		if ( 'product' !== $post_type || ! $terms || ! (bool) apply_filters( 'wqms_catering_hide_from_shop', true ) ) {
			return $args;
		}

		$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => $terms,
			'operator'         => 'NOT IN',
			'include_children' => true,
		);

		return $args;
	}

	/* ---------------------------------------------------------------------
	 * The product page, the cart, links
	 * ------------------------------------------------------------------ */

	/**
	 * Whether this request is a visitor opening a catering product's page, or the
	 * catering category's page.
	 *
	 * @return bool
	 */
	public static function should_redirect() {
		if ( ! self::enabled() || current_user_can( 'edit_products' ) ) {
			return false;
		}

		$terms = self::get_term_ids();

		if ( ! $terms ) {
			return false;
		}

		return ( is_singular( 'product' ) && self::is_catering_product( get_queried_object_id() ) ) || is_tax( 'product_cat', $terms );
	}

	/**
	 * Send visitors who open a catering product's URL to the shop page.
	 *
	 * @return void
	 */
	public static function redirect_product_page() {
		if ( ! self::should_redirect() ) {
			return;
		}

		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

		wp_safe_redirect( $shop ? $shop : home_url( '/' ), 302 );
		exit;
	}

	/**
	 * Catering products cannot go in the normal cart.
	 *
	 * The catering form does not use the cart, so it is not affected.
	 *
	 * @param bool $passed     Whether the add passed validation.
	 * @param int  $product_id Product being added.
	 * @return bool
	 */
	public static function block_add_to_cart( $passed, $product_id ) {
		if ( ! $passed || ! (bool) apply_filters( 'wqms_catering_hide_from_shop', true ) ) {
			return $passed;
		}

		if ( self::is_catering_product( (int) $product_id ) ) {
			wc_add_notice( __( 'This item cannot be added to the cart.', 'woocommerce-square-multi-store' ), 'error' );

			return false;
		}

		return $passed;
	}

	/**
	 * The same rule inside the cart itself.
	 *
	 * WooCommerce runs the validation filter from its add-to-cart form, AJAX and
	 * API handlers, but `WC_Cart::add_to_cart()` does not. It does pass the quantity
	 * through this filter, and a quantity of 0 makes the cart refuse the add.
	 *
	 * @param int $quantity   Quantity being added.
	 * @param int $product_id Product being added.
	 * @return int
	 */
	public static function block_cart_quantity( $quantity, $product_id = 0 ) {
		if ( (bool) apply_filters( 'wqms_catering_hide_from_shop', true ) && self::is_catering_product( (int) $product_id ) ) {
			return 0;
		}

		return $quantity;
	}

	/**
	 * No link to a catering product on a customer's order page or in emails.
	 *
	 * @param string              $permalink Link.
	 * @param WC_Order_Item|mixed $item      Order item.
	 * @return string
	 */
	public static function remove_order_item_link( $permalink, $item = null ) {
		if ( '' === (string) $permalink || ! (bool) apply_filters( 'wqms_catering_hide_from_shop', true ) ) {
			return $permalink;
		}

		if ( $item instanceof WC_Order_Item_Product ) {
			$parent = $item->get_product() ? ( $item->get_product()->get_parent_id() ? $item->get_product()->get_parent_id() : $item->get_product_id() ) : $item->get_product_id();

			if ( self::is_catering_product( (int) $parent ) ) {
				return '';
			}
		}

		return $permalink;
	}

	/* ---------------------------------------------------------------------
	 * Admin: the Products list
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the Products list is showing the Catering view.
	 *
	 * @return bool
	 */
	private static function admin_view_requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only list filter.
		return is_admin() && isset( $_GET[ self::ADMIN_VIEW_ARG ] ) && '1' === $_GET[ self::ADMIN_VIEW_ARG ] && current_user_can( 'edit_products' );
	}

	/**
	 * Add "Catering (n)" beside All | Published | Trash.
	 *
	 * @param array $views Status views.
	 * @return array
	 */
	public static function add_admin_view( $views ) {
		$terms = self::get_term_ids();

		if ( ! $terms || ! current_user_can( 'edit_products' ) ) {
			return $views;
		}

		$count = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => $terms,
					),
				),
			)
		);

		$views['wqms_catering'] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
			esc_url( add_query_arg( self::ADMIN_VIEW_ARG, '1', admin_url( 'edit.php?post_type=product' ) ) ),
			self::admin_view_requested() ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Catering', 'woocommerce-square-multi-store' ),
			(int) $count->found_posts
		);

		return $views;
	}

	/**
	 * Narrow the Products list to catering products.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function filter_admin_list( $query ) {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || ! self::admin_view_requested() ) {
			return;
		}

		$terms = self::get_term_ids();

		if ( ! $terms ) {
			return;
		}

		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => $terms,
		);

		$query->set( 'tax_query', $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
}
