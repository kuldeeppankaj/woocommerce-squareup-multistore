<?php
/**
 * In-Store Payment QR: one QR code on a catering order that pays whatever is owed right now.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lets the person at the counter show the customer a QR code that opens the order's pay page.
 *
 * - One code only. It points at the order's own pay page (the same link as the Pay Now button in the
 *   email), which works out the amount when it is opened: the upfront payment while that is owed, the
 *   remaining balance afterwards. So the code can never charge an out-of-date amount.
 * - The code is drawn in the browser by a small bundled library (assets/js/vendor/qrcode.js). The link is
 *   never sent to an outside service, and it is never written to any log.
 * - Shown only to people who may edit the order. A store owner is confined to their own store's orders by
 *   the plugin already. The link carries the order key, as the emailed Pay Now link does: it allows paying
 *   and nothing else, and it holds no Square credentials.
 * - A customer whose order belongs to an account is asked to log in first by WooCommerce, exactly as with
 *   the emailed link.
 */
class WQMS_Catering_QR {

	/** admin-ajax action: work out the QR again. */
	const AJAX = 'wqms_instore_qr';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'add_meta_boxes', array( __CLASS__, 'register' ), 13, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::AJAX, array( __CLASS__, 'ajax_refresh' ) );
	}

	/**
	 * The nonce action for one order.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function nonce_name( $order_id ) {
		return 'wqms_instore_qr_' . (int) $order_id;
	}

	/**
	 * What the QR should say for an order right now.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array {state: due|paid|unavailable, label, hint, amount, url}. The url is set only for `due`.
	 */
	public static function state( WC_Order $order ) {
		$none = array(
			'state'  => 'unavailable',
			'label'  => __( 'No payment can be taken online yet.', 'woocommerce-square-multi-store' ),
			'hint'   => __( 'It becomes available once the order is approved and has an amount to pay.', 'woocommerce-square-multi-store' ),
			'amount' => 0,
			'url'    => '',
		);

		if ( in_array( $order->get_status(), array( 'cancelled', 'failed', 'refunded', 'trash' ), true ) ) {
			return $none;
		}

		if ( WQMS_Catering_Payment::remaining( $order ) <= 0 ) {
			// Only an order that really has been paid says so; a $0 order has nothing to report.
			if ( WQMS_Catering_Payment::paid_total( $order ) > 0 ) {
				return array(
					'state'  => 'paid',
					'label'  => __( 'Order is fully paid. No QR code needed.', 'woocommerce-square-multi-store' ),
					'hint'   => '',
					'amount' => 0,
					'url'    => '',
				);
			}

			return $none;
		}

		$amount = WQMS_Catering_Payment::amount_due( $order );
		$url    = WQMS_Catering_Payment::pay_now_url( $order );

		if ( $amount <= 0 || '' === $url ) {
			return $none;
		}

		$money = WQMS_Catering_Emails::money( $amount );

		return array(
			'state'  => 'due',
			'label'  => WQMS_Catering_Payment::due_is_deposit( $order )
				/* translators: %s: amount, for example $45.00. */
				? sprintf( __( 'Scan to pay upfront payment: %s', 'woocommerce-square-multi-store' ), $money )
				/* translators: %s: amount, for example $45.00. */
				: sprintf( __( 'Scan to pay remaining balance: %s', 'woocommerce-square-multi-store' ), $money ),
			'hint'   => __( 'Refresh to update the amount if the order has changed.', 'woocommerce-square-multi-store' ),
			'amount' => $amount,
			'url'    => $url,
		);
	}

	/**
	 * Add the box to a catering order's screen, just after the catering cards (HPOS or legacy screen).
	 *
	 * @param string          $screen_id Screen the box is added to.
	 * @param WC_Order|object $object    The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function register( $screen_id, $object = null ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order->get_id() ) ) {
			return;
		}

		add_meta_box( 'wqms-instore-qr', __( 'In-Store Payment QR', 'woocommerce-square-multi-store' ), array( __CLASS__, 'render' ), $screen_id, 'normal', 'high' );

		global $wp_meta_boxes;

		if ( isset( $wp_meta_boxes[ $screen_id ]['normal']['high']['wqms-instore-qr'], $wp_meta_boxes[ $screen_id ]['normal']['high']['wqms-catering-screen'] ) ) {
			$high    = $wp_meta_boxes[ $screen_id ]['normal']['high'];
			$mine    = $high['wqms-instore-qr'];
			$ordered = array();

			unset( $high['wqms-instore-qr'] );

			foreach ( $high as $id => $box ) {
				$ordered[ $id ] = $box;

				if ( 'wqms-catering-screen' === $id ) {
					$ordered['wqms-instore-qr'] = $mine;
				}
			}

			$wp_meta_boxes[ $screen_id ]['normal']['high'] = $ordered;
		}
	}

	/**
	 * The script and its QR library, on a catering order's screen only.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$order = WQMS_Catering_Actions::screen_order();

		if ( ! $order ) {
			return;
		}

		$lib = WQMS_PLUGIN_DIR . 'assets/js/vendor/qrcode.js';
		$js  = WQMS_PLUGIN_DIR . 'assets/js/admin-instore-qr.js';

		wp_enqueue_script( 'wqms-qrcode-lib', WQMS_PLUGIN_URL . 'assets/js/vendor/qrcode.js', array(), WQMS_VERSION . '.' . ( file_exists( $lib ) ? (int) filemtime( $lib ) : 0 ), true );
		wp_enqueue_script( 'wqms-instore-qr', WQMS_PLUGIN_URL . 'assets/js/admin-instore-qr.js', array( 'wqms-qrcode-lib' ), WQMS_VERSION . '.' . ( file_exists( $js ) ? (int) filemtime( $js ) : 0 ), true );
		wp_localize_script(
			'wqms-instore-qr',
			'wqmsInstoreQr',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX,
				'orderId' => $order->get_id(),
				'nonce'   => wp_create_nonce( self::nonce_name( $order->get_id() ) ),
				'failed'  => __( 'The QR code could not be refreshed. Please try again.', 'woocommerce-square-multi-store' ),
			)
		);
	}

	/**
	 * Draw the box.
	 *
	 * @param WC_Order|object $object The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function render( $object ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		$state = self::state( $order );
		?>
		<div class="wqms-cs">
			<section class="wqms-cs-card" id="wqms-qr-card" data-state="<?php echo esc_attr( $state['state'] ); ?>" data-url="<?php echo esc_attr( $state['url'] ); ?>">
				<h3 class="wqms-cs-title"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> <?php esc_html_e( 'In-Store Payment QR', 'woocommerce-square-multi-store' ); ?></h3>
				<div class="wqms-qr-body">
					<div class="wqms-qr-code" id="wqms-qr-code" <?php echo 'due' === $state['state'] ? '' : 'hidden'; ?> aria-label="<?php esc_attr_e( 'Payment QR code', 'woocommerce-square-multi-store' ); ?>"></div>
					<div class="wqms-qr-text">
						<p class="wqms-qr-label" id="wqms-qr-label"><?php echo esc_html( $state['label'] ); ?></p>
						<p class="wqms-cs-hint" id="wqms-qr-hint"><?php echo esc_html( $state['hint'] ); ?></p>
						<p>
							<button type="button" class="wqms-cs-btn" id="wqms-qr-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e( 'Refresh', 'woocommerce-square-multi-store' ); ?></button>
							<span class="wqms-cs-msg" id="wqms-qr-msg" role="status"></span>
						</p>
					</div>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Work the QR out again from the saved order.
	 *
	 * @return void
	 */
	public static function ajax_refresh() {
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked on the next line.

		check_ajax_referer( self::nonce_name( $order_id ), 'nonce' );

		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to see this order.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		nocache_headers();

		// The link is returned to the person who asked and is never logged.
		wp_send_json_success( self::state( $order ) );
	}
}
