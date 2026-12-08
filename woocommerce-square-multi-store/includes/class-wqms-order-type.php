<?php
/**
 * "Order Type" column on the WooCommerce orders list.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Says whether each order is a Normal Order or a Catering Order.
 *
 * Shown to everyone who can see the orders list, store owners included. It only reads the catering
 * flag already on the order, so it shows nothing a person could not already see.
 */
class WQMS_Order_Type {

	/** Column key. */
	const COLUMN = 'wqms_order_type';

	/**
	 * Register hooks: the HPOS list and the legacy post-based list.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_column_hpos' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_column_legacy' ), 10, 2 );
	}

	/**
	 * Add the column after the order number.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return $columns;
		}

		$result = array();

		foreach ( (array) $columns as $key => $label ) {
			$result[ $key ] = $label;

			if ( 'order_number' === $key ) {
				$result[ self::COLUMN ] = __( 'Order Type', 'woocommerce-square-multi-store' );
			}
		}

		if ( ! isset( $result[ self::COLUMN ] ) ) {
			$result[ self::COLUMN ] = __( 'Order Type', 'woocommerce-square-multi-store' );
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
			self::render( $order );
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
			self::render( wc_get_order( $post_id ) );
		}
	}

	/**
	 * The label.
	 *
	 * @param WC_Order|false $order Order.
	 * @return void
	 */
	private static function render( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		echo WQMS_Catering::is_catering_order( $order )
			? '<strong>' . esc_html__( 'Catering Order', 'woocommerce-square-multi-store' ) . '</strong>'
			: esc_html__( 'Normal Order', 'woocommerce-square-multi-store' );
	}
}
