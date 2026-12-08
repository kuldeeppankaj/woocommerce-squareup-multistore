<?php
/**
 * Keeping Sandbox and Production visibly apart.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Both environments' credentials and connections are always stored side by
 * side; only one is active. This class makes the difference hard to miss and
 * switching hard to do by accident:
 *
 *  - a marker on the order screen and the order list says which Square
 *    environment an order was paid in, so a test order is not fulfilled as a
 *    real one;
 *  - switching the environment is logged with the user, and an admin notice
 *    then says what that means for orders already taken and for stores that are
 *    not yet connected in the new environment.
 *
 * It only reads and displays. It changes no order, setting or connection.
 */
class WQMS_Environment {

	/** Transient holding the last switch, for the notice. */
	const SWITCH_TRANSIENT = 'wqms_environment_switched';

	/** Column key on the order list. */
	const COLUMN = 'wqms_square_env';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'update_option_' . WQMS::SETTINGS_OPTION, array( __CLASS__, 'on_settings_updated' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'render_switch_notice' ) );

		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'render_order_marker' ) );

		// Order list: HPOS and the legacy post-based list.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_column_hpos' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_column_legacy' ), 10, 2 );
	}

	/**
	 * Human name of an environment.
	 *
	 * @param string $environment Environment.
	 * @return string
	 */
	public static function label( $environment ) {
		return 'production' === $environment ? __( 'Production', 'woocommerce-square-multi-store' ) : __( 'Sandbox', 'woocommerce-square-multi-store' );
	}

	/* ---------------------------------------------------------------------
	 * Order marker
	 * ------------------------------------------------------------------ */

	/**
	 * Which Square environment the order was paid in, on the order screen.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function render_order_marker( $order ) {
		// Every order shows it in its Square Integration card now (WQMS_Catering_Screen).
		if ( is_admin() ) {
			return;
		}

		$environment = WQMS::get_order_environment( $order );

		if ( '' === $environment ) {
			return;
		}

		printf(
			'<p class="form-field form-field-wide"><strong>%1$s</strong> %2$s%3$s</p>',
			esc_html__( 'Square environment:', 'woocommerce-square-multi-store' ),
			esc_html( self::label( $environment ) ),
			'sandbox' === $environment ? ' <span class="description">' . esc_html__( '— a test payment; no real money moved.', 'woocommerce-square-multi-store' ) . '</span>' : ''
		);
	}

	/**
	 * Add the marker column to the order list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$result = array();

		foreach ( (array) $columns as $key => $label ) {
			$result[ $key ] = $label;

			if ( 'order_status' === $key ) {
				$result[ self::COLUMN ] = __( 'Square', 'woocommerce-square-multi-store' );
			}
		}

		if ( ! isset( $result[ self::COLUMN ] ) ) {
			$result[ self::COLUMN ] = __( 'Square', 'woocommerce-square-multi-store' );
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
			self::render_badge( $order );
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
			self::render_badge( wc_get_order( $post_id ) );
		}
	}

	/**
	 * A badge for a Sandbox order. Production orders are the norm and stay plain.
	 *
	 * @param WC_Order|false $order Order.
	 * @return void
	 */
	private static function render_badge( $order ) {
		if ( 'sandbox' !== WQMS::get_order_environment( $order ) ) {
			return;
		}

		printf(
			'<mark class="order-status" style="background:#f8dda7;color:#573b00"><span>%s</span></mark>',
			esc_html__( 'SANDBOX', 'woocommerce-square-multi-store' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Switching
	 * ------------------------------------------------------------------ */

	/**
	 * Record a change of environment.
	 *
	 * @param mixed $old_value Previous settings.
	 * @param mixed $value     New settings.
	 * @return void
	 */
	public static function on_settings_updated( $old_value, $value ) {
		$from = is_array( $old_value ) && isset( $old_value['environment'] ) && 'production' === $old_value['environment'] ? 'production' : 'sandbox';
		$to   = is_array( $value ) && isset( $value['environment'] ) && 'production' === $value['environment'] ? 'production' : 'sandbox';

		if ( $from === $to ) {
			return;
		}

		set_transient(
			self::SWITCH_TRANSIENT,
			array(
				'from' => $from,
				'to'   => $to,
				'user' => get_current_user_id(),
				'time' => time(),
			),
			DAY_IN_SECONDS
		);

		// Written even when general logging is off: this is the record of who changed it.
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->warning(
				sprintf( 'Square environment switched from %s to %s by user %d.', $from, $to, get_current_user_id() ),
				array( 'source' => WQMS::LOG_SOURCE )
			);
		}
	}

	/**
	 * Enabled stores with no usable connection in an environment.
	 *
	 * @param string $environment Environment.
	 * @return string[] Store names.
	 */
	public static function stores_not_connected( $environment ) {
		$names = array();

		foreach ( WQMS_Store::get_enabled_stores() as $store ) {
			if ( ! WQMS_Store::is_connected( $store, $environment ) ) {
				$names[] = $store['name'];
			}
		}

		return $names;
	}

	/**
	 * Sync jobs still waiting to run.
	 *
	 * @return int
	 */
	public static function pending_sync_jobs() {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$jobs = as_get_scheduled_actions(
			array(
				'group'    => WQMS_Order_Sync::GROUP,
				'status'   => ActionScheduler_Store::STATUS_PENDING,
				'per_page' => 200,
			),
			'ids'
		);

		return is_array( $jobs ) ? count( $jobs ) : 0;
	}

	/**
	 * Tell administrators what the switch means, once, after it happens.
	 *
	 * @return void
	 */
	public static function render_switch_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$switch = get_transient( self::SWITCH_TRANSIENT );

		if ( ! is_array( $switch ) || empty( $switch['to'] ) ) {
			return;
		}

		$missing = self::stores_not_connected( $switch['to'] );
		$pending = self::pending_sync_jobs();

		echo '<div class="notice notice-warning is-dismissible"><p><strong>';
		echo esc_html(
			sprintf(
				/* translators: 1: previous environment, 2: new environment. */
				__( 'Square environment switched from %1$s to %2$s.', 'woocommerce-square-multi-store' ),
				self::label( $switch['from'] ),
				self::label( $switch['to'] )
			)
		);
		echo '</strong> ';
		echo esc_html(
			sprintf(
				/* translators: %s: the environment before the switch. */
				__( 'Orders paid in %s cannot be refunded or synced to Square from here until you switch back; they are left exactly as they were.', 'woocommerce-square-multi-store' ),
				self::label( $switch['from'] )
			)
		);

		if ( $missing ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: 1: environment, 2: store names. */
					__( 'These enabled stores are not connected in %1$s yet: %2$s.', 'woocommerce-square-multi-store' ),
					self::label( $switch['to'] ),
					implode( ', ', $missing )
				)
			);
		}

		if ( $pending > 0 ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: %d: number of queued sync jobs. */
					_n( '%d Square sync job is still queued; any for an order from the other environment will stop safely.', '%d Square sync jobs are still queued; any for an order from the other environment will stop safely.', $pending, 'woocommerce-square-multi-store' ),
					$pending
				)
			);
		}

		echo '</p></div>';
	}
}
