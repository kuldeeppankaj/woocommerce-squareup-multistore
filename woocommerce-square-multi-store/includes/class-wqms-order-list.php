<?php
/**
 * Store column and store filter on the WooCommerce orders list.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows which pickup store each order belongs to, and lets an administrator
 * narrow the list to one store.
 *
 * Both are for people who see every store's orders (`manage_woocommerce`). A
 * store owner's list is already limited to their own store by `WQMS_Roles`, so
 * they get neither: nothing here widens what anyone can see, and the filter is
 * ignored for anyone without that capability.
 *
 * The store is the one recorded on the order (`_wqms_store_id`), the same field
 * the per-store order access uses; never anything inferred from its products.
 */
class WQMS_Order_List {

	/** Request argument carrying the chosen store. */
	const ARG = 'wqms_order_store';

	/** Filter value for orders that carry no store. */
	const NONE = '__none';

	/** Column key. */
	const COLUMN = 'wqms_store';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Column: HPOS and the legacy post-based list.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_column_hpos' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_column_legacy' ), 10, 2 );

		// Filter: the dropdown, and the query it drives.
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( __CLASS__, 'render_filter' ) );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( __CLASS__, 'filter_hpos_query' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'render_filter_legacy' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_legacy_query' ) );
	}

	/**
	 * Whether the current user gets the column and the filter.
	 *
	 * @return bool
	 */
	private static function applies() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * The store chosen in the request, validated.
	 *
	 * @return string A store ID, self::NONE, or '' for every store.
	 */
	public static function get_requested_store() {
		if ( ! self::applies() ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only list filter; the value is validated below.
		$raw = isset( $_GET[ self::ARG ] ) ? wp_unslash( $_GET[ self::ARG ] ) : '';

		if ( ! is_string( $raw ) || '' === $raw ) {
			return '';
		}

		if ( self::NONE === $raw ) {
			return self::NONE;
		}

		$id = WQMS_Store::sanitize_store_id( $raw );

		return ( '' !== $id && null !== WQMS_Store::get_store( $id ) ) ? $id : '';
	}

	/* ---------------------------------------------------------------------
	 * Column
	 * ------------------------------------------------------------------ */

	/**
	 * Add the Store column after the order number.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		if ( ! self::applies() ) {
			return $columns;
		}

		$result = array();

		foreach ( (array) $columns as $key => $label ) {
			$result[ $key ] = $label;

			if ( 'order_number' === $key ) {
				$result[ self::COLUMN ] = __( 'Store', 'woocommerce-square-multi-store' );
			}
		}

		if ( ! isset( $result[ self::COLUMN ] ) ) {
			$result[ self::COLUMN ] = __( 'Store', 'woocommerce-square-multi-store' );
		}

		return $result;
	}

	/**
	 * HPOS list cell.
	 *
	 * @param string   $column Column key.
	 * @param WC_Order $order  Order.
	 * @return void
	 */
	public static function render_column_hpos( $column, $order ) {
		if ( self::COLUMN === $column ) {
			echo self::get_store_label( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		}
	}

	/**
	 * Legacy list cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order ID.
	 * @return void
	 */
	public static function render_column_legacy( $column, $post_id ) {
		if ( self::COLUMN === $column ) {
			echo self::get_store_label( wc_get_order( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		}
	}

	/**
	 * The store name for an order, escaped.
	 *
	 * @param WC_Order|false $order Order.
	 * @return string
	 */
	public static function get_store_label( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return '';
		}

		$id = (string) $order->get_meta( '_wqms_store_id', true );

		if ( '' === $id ) {
			return '<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">' . esc_html__( 'No store', 'woocommerce-square-multi-store' ) . '</span>';
		}

		$store = WQMS_Store::get_store( $id );

		if ( ! $store ) {
			// A store that has since been deleted: say so rather than hide the order's origin.
			return esc_html(
				sprintf(
					/* translators: %s: store ID. */
					__( '%s (removed)', 'woocommerce-square-multi-store' ),
					$id
				)
			);
		}

		return esc_html( $store['name'] );
	}

	/* ---------------------------------------------------------------------
	 * Filter
	 * ------------------------------------------------------------------ */

	/**
	 * The dropdown, on the HPOS list.
	 *
	 * @return void
	 */
	public static function render_filter() {
		if ( ! self::applies() ) {
			return;
		}

		$selected = self::get_requested_store();

		echo '<label class="screen-reader-text" for="' . esc_attr( self::ARG ) . '">' . esc_html__( 'Filter by store', 'woocommerce-square-multi-store' ) . '</label>';
		echo '<select name="' . esc_attr( self::ARG ) . '" id="' . esc_attr( self::ARG ) . '">';
		echo '<option value="">' . esc_html__( 'All stores', 'woocommerce-square-multi-store' ) . '</option>';

		foreach ( WQMS_Store::get_stores() as $id => $store ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $id ),
				selected( $selected, (string) $id, false ),
				esc_html( $store['name'] )
			);
		}

		printf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( self::NONE ),
			selected( $selected, self::NONE, false ),
			esc_html__( 'No store', 'woocommerce-square-multi-store' )
		);

		echo '</select>';
	}

	/**
	 * The dropdown, on the legacy post-based list.
	 *
	 * @param string $post_type Post type of the list.
	 * @return void
	 */
	public static function render_filter_legacy( $post_type ) {
		if ( 'shop_order' === $post_type ) {
			self::render_filter();
		}
	}

	/**
	 * Narrow the HPOS list to the chosen store.
	 *
	 * @param array $args Order query arguments.
	 * @return array
	 */
	public static function filter_hpos_query( $args ) {
		$store = self::get_requested_store();

		if ( '' === $store ) {
			return $args;
		}

		$args               = (array) $args;
		$args['meta_query'] = self::merge_meta_query( isset( $args['meta_query'] ) ? $args['meta_query'] : array(), $store ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		return $args;
	}

	/**
	 * Narrow the legacy list to the chosen store.
	 *
	 * @param WP_Query $query Query.
	 * @return void
	 */
	public static function filter_legacy_query( $query ) {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || 'shop_order' !== $query->get( 'post_type' ) ) {
			return;
		}

		$store = self::get_requested_store();

		if ( '' === $store ) {
			return;
		}

		$query->set( 'meta_query', self::merge_meta_query( (array) $query->get( 'meta_query' ), $store ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	/**
	 * Add the store condition to any meta query already on the request.
	 *
	 * @param array  $existing Existing meta query.
	 * @param string $store    Store ID or self::NONE.
	 * @return array
	 */
	private static function merge_meta_query( $existing, $store ) {
		$condition = self::NONE === $store
			? array(
				'key'     => '_wqms_store_id',
				'compare' => 'NOT EXISTS',
			)
			: array(
				'key'     => '_wqms_store_id',
				'value'   => $store,
				'compare' => '=',
			);

		$existing = is_array( $existing ) ? $existing : array();

		if ( empty( $existing ) ) {
			return array( $condition );
		}

		return array(
			'relation' => 'AND',
			$existing,
			$condition,
		);
	}
}
