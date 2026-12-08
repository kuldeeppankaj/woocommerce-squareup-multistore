<?php
/**
 * Test mode: keep every store open.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * While switched on, every store counts as open whatever its opening hours say,
 * so orders can be tested at any time of day.
 *
 * It overrides opening hours and nothing else: a store must still be chosen, and
 * payments, pricing and availability behave as usual. It is meant to be left off
 * in production, so it announces itself on every admin screen and at checkout,
 * flags each order placed while it was on, and writes to the WooCommerce log
 * when it is switched and when an order is flagged.
 */
class WQMS_Test_Mode {

	/** Settings key (in the gateway's settings). */
	const SETTING = 'test_mode_open';

	/** Order meta set on every order placed while test mode was on. */
	const ORDER_META = '_wqms_test_mode';

	/**
	 * Orders already noted in this request.
	 *
	 * @var array
	 */
	private static $noted = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Last word on whether a store is open, after every other filter.
		add_filter( 'wqms_store_is_open', array( __CLASS__, 'filter_is_open' ), 99999, 2 );

		add_action( 'admin_notices', array( __CLASS__, 'render_admin_notice' ) );
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'render_checkout_line' ) );

		// Flag the order, then note it once it has an ID.
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'flag_order' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'flag_order' ), 10, 1 );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'note_classic_order' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'note_order' ), 10, 1 );

		add_action( 'update_option_' . WQMS::SETTINGS_OPTION, array( __CLASS__, 'log_toggle' ), 10, 2 );
	}

	/**
	 * Whether test mode is on.
	 *
	 * @return bool
	 */
	public static function is_on() {
		return 'yes' === WQMS::get_setting( self::SETTING, 'no' );
	}

	/**
	 * The setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING => array(
				'title'       => __( 'Test mode', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Test mode — keep all stores open', 'woocommerce-square-multi-store' ),
				'description' => __( 'Every store is treated as open, whatever its opening hours, so orders can be tested at any time. A store must still be chosen. Leave this off on a live shop: it is announced on every admin screen and at checkout, and every order placed while it is on is flagged.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
		);
	}

	/**
	 * Force every store open while test mode is on.
	 *
	 * Runs last, and applies in every case, including a store with no hours.
	 *
	 * @param bool  $open  Whether the store is open.
	 * @param array $store Store record.
	 * @return bool
	 */
	public static function filter_is_open( $open, $store = array() ) {
		unset( $store );

		return self::is_on() ? true : (bool) $open;
	}

	/**
	 * A warning on every admin screen while test mode is on.
	 *
	 * @return void
	 */
	public static function render_admin_notice() {
		if ( ! self::is_on() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Square Multi-Store test mode is ON.', 'woocommerce-square-multi-store' ),
			esc_html__( 'Every store is treated as open, whatever its opening hours. Turn it off before taking real orders.', 'woocommerce-square-multi-store' ),
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . WQMS::GATEWAY_ID ) ),
			esc_html__( 'Turn it off', 'woocommerce-square-multi-store' )
		);
	}

	/**
	 * A quiet line above Place order on the classic checkout.
	 *
	 * The store banner carries the same line, which also covers the Blocks
	 * checkout.
	 *
	 * @return void
	 */
	public static function render_checkout_line() {
		if ( self::is_on() ) {
			echo '<p class="wqms-test-mode-note"><small>' . esc_html( self::get_notice_text() ) . '</small></p>';
		}
	}

	/**
	 * The text shown to customers while test mode is on.
	 *
	 * @return string
	 */
	public static function get_notice_text() {
		return __( 'Test mode: opening hours are being ignored.', 'woocommerce-square-multi-store' );
	}

	/**
	 * Mark an order placed while test mode is on.
	 *
	 * @param WC_Order $order Order being created.
	 * @return void
	 */
	public static function flag_order( $order ) {
		if ( self::is_on() && $order instanceof WC_Order ) {
			$order->update_meta_data( self::ORDER_META, 1 );
		}
	}

	/**
	 * Classic checkout: the order now has an ID.
	 *
	 * @param int      $order_id Order ID.
	 * @param array    $posted   Posted data.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public static function note_classic_order( $order_id, $posted = array(), $order = null ) {
		unset( $posted );

		self::note_order( $order instanceof WC_Order ? $order : wc_get_order( $order_id ) );
	}

	/**
	 * Leave a note on a flagged order, and log it. Once per order.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function note_order( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->get_meta( self::ORDER_META, true ) || isset( self::$noted[ $order->get_id() ] ) ) {
			return;
		}

		self::$noted[ $order->get_id() ] = true;

		$order->add_order_note( __( 'Placed while Square Multi-Store test mode was on: opening hours were ignored. This is a test order.', 'woocommerce-square-multi-store' ) );

		self::log(
			sprintf(
				/* translators: 1: order number, 2: store ID. */
				__( 'Order %1$s (store %2$s) was placed while test mode was on; opening hours were ignored.', 'woocommerce-square-multi-store' ),
				$order->get_order_number(),
				(string) $order->get_meta( '_wqms_store_id', true )
			)
		);
	}

	/**
	 * Log test mode being switched on or off.
	 *
	 * @param mixed $old Previous settings.
	 * @param mixed $new New settings.
	 * @return void
	 */
	public static function log_toggle( $old, $new ) {
		$was = is_array( $old ) && isset( $old[ self::SETTING ] ) ? $old[ self::SETTING ] : 'no';
		$now = is_array( $new ) && isset( $new[ self::SETTING ] ) ? $new[ self::SETTING ] : 'no';

		if ( $was === $now ) {
			return;
		}

		self::log(
			sprintf(
				/* translators: 1: on or off, 2: user ID. */
				__( 'Test mode was switched %1$s by user %2$d.', 'woocommerce-square-multi-store' ),
				'yes' === $now ? __( 'ON', 'woocommerce-square-multi-store' ) : __( 'OFF', 'woocommerce-square-multi-store' ),
				get_current_user_id()
			)
		);
	}

	/**
	 * Write to the plugin's WooCommerce log source.
	 *
	 * Written whether or not the general logging setting is on: test-mode events
	 * are rare, and this is how test orders are found afterwards.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private static function log( $message ) {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->notice( '[test mode] ' . $message, array( 'source' => WQMS::LOG_SOURCE ) );
		}
	}
}
