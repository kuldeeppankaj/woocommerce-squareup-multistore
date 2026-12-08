<?php
/**
 * Pickup order statuses and the order list actions.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * The pickup order flow as customers and store owners see it:
 *
 *   Preparing  ->  Prepared — Ready to Pickup  ->  Picked Up
 *
 * "Preparing" and "Picked Up" are WooCommerce's own `processing` and `completed`
 * with new display names: slugs, meta, webhooks, emails and payment handling are
 * untouched, and `payment_complete()` still lands on `processing`. "Prepared —
 * Ready to Pickup" is a new `wc-prepared` status registered through
 * WooCommerce's own registration, and counted as paid so a payment webhook can
 * never mistake such an order for an unpaid one.
 *
 * Only orders that carry a pickup store (`_wqms_store_id`) are touched by the
 * order-list actions.
 */
class WQMS_Order_Status {

	/** Slug of the new status, without the `wc-` prefix. */
	const PREPARED = 'prepared';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Names, registration and what counts as paid.
		add_filter( 'wc_order_statuses', array( __CLASS__, 'filter_status_labels' ) );
		add_filter( 'woocommerce_register_shop_order_post_statuses', array( __CLASS__, 'filter_post_statuses' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( __CLASS__, 'filter_paid_statuses' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( __CLASS__, 'filter_report_statuses' ) );

		// Status colour and quick-action icon on the order screens.
		add_action( 'admin_head', array( __CLASS__, 'print_admin_styles' ) );

		// The "ready to pick up" email.
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_email' ) );
		add_filter( 'woocommerce_email_actions', array( __CLASS__, 'register_email_action' ) );

		// Order list: bulk and quick actions.
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'filter_bulk_actions' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'filter_bulk_actions' ) );
		add_filter( 'woocommerce_admin_order_actions', array( __CLASS__, 'filter_order_actions' ), 20, 2 );
		add_action( 'wp_ajax_woocommerce_mark_order_status', array( __CLASS__, 'guard_mark_status' ), 1 );

		// A store owner's status tabs count their own store's orders only.
		add_filter( 'woocommerce_shop_order_list_table_order_count', array( __CLASS__, 'filter_owner_tab_count' ), 10, 2 );
		add_filter( 'wp_count_posts', array( __CLASS__, 'filter_owner_legacy_counts' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Names, registration, paid statuses
	 * ------------------------------------------------------------------ */

	/**
	 * The visible names, by status slug.
	 *
	 * @return array
	 */
	private static function labels() {
		return array(
			'wc-processing' => __( 'Preparing', 'woocommerce-square-multi-store' ),
			'wc-prepared'   => __( 'Prepared — Ready to Pickup', 'woocommerce-square-multi-store' ),
			'wc-completed'  => __( 'Picked Up', 'woocommerce-square-multi-store' ),
		);
	}

	/**
	 * Rename two statuses for display and list the new one after Preparing.
	 *
	 * Only the label changes. A `wc-prepared` that another plugin has already
	 * added keeps that plugin's label.
	 *
	 * @param array $statuses Slug => label.
	 * @return array
	 */
	public static function filter_status_labels( $statuses ) {
		$labels = self::labels();
		$result = array();

		foreach ( (array) $statuses as $slug => $label ) {
			if ( 'wc-processing' === $slug || 'wc-completed' === $slug ) {
				$label = $labels[ $slug ];
			}

			$result[ $slug ] = $label;

			if ( 'wc-processing' === $slug && ! isset( $statuses['wc-prepared'] ) ) {
				$result['wc-prepared'] = $labels['wc-prepared'];
			}
		}

		if ( ! isset( $result['wc-prepared'] ) ) {
			$result['wc-prepared'] = $labels['wc-prepared'];
		}

		return $result;
	}

	/**
	 * The legacy (post-based) status registration: the same names, with their
	 * counts, plus the new status, through WooCommerce's own registration.
	 *
	 * @param array $statuses Slug => registration arguments.
	 * @return array
	 */
	public static function filter_post_statuses( $statuses ) {
		$statuses = (array) $statuses;

		if ( isset( $statuses['wc-processing'] ) ) {
			$statuses['wc-processing']['label']       = _x( 'Preparing', 'Order status', 'woocommerce-square-multi-store' );
			$statuses['wc-processing']['label_count'] = _n_noop( 'Preparing <span class="count">(%s)</span>', 'Preparing <span class="count">(%s)</span>', 'woocommerce-square-multi-store' );
		}

		if ( isset( $statuses['wc-completed'] ) ) {
			$statuses['wc-completed']['label']       = _x( 'Picked Up', 'Order status', 'woocommerce-square-multi-store' );
			$statuses['wc-completed']['label_count'] = _n_noop( 'Picked Up <span class="count">(%s)</span>', 'Picked Up <span class="count">(%s)</span>', 'woocommerce-square-multi-store' );
		}

		if ( ! isset( $statuses['wc-prepared'] ) ) {
			$statuses['wc-prepared'] = array(
				'label'                     => _x( 'Prepared — Ready to Pickup', 'Order status', 'woocommerce-square-multi-store' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop( 'Prepared — Ready to Pickup <span class="count">(%s)</span>', 'Prepared — Ready to Pickup <span class="count">(%s)</span>', 'woocommerce-square-multi-store' ),
			);
		}

		return $statuses;
	}

	/**
	 * A prepared order has been paid for.
	 *
	 * Without this, `is_paid()` is false for it, and a later payment webhook would
	 * treat the order as unpaid and complete the payment again, moving it back to
	 * Preparing.
	 *
	 * @param array $statuses Paid status slugs.
	 * @return array
	 */
	public static function filter_paid_statuses( $statuses ) {
		$statuses = (array) $statuses;

		if ( ! in_array( self::PREPARED, $statuses, true ) ) {
			$statuses[] = self::PREPARED;
		}

		return $statuses;
	}

	/**
	 * Count prepared orders in WooCommerce's legacy sales reports.
	 *
	 * @param array $statuses Status slugs the reports include.
	 * @return array
	 */
	public static function filter_report_statuses( $statuses ) {
		$statuses = (array) $statuses;

		if ( ! in_array( self::PREPARED, $statuses, true ) ) {
			$statuses[] = self::PREPARED;
		}

		return $statuses;
	}

	/**
	 * Whether an order is one of ours (it carries a pickup store).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_pickup_order( $order ) {
		return $order instanceof WC_Order && '' !== (string) $order->get_meta( '_wqms_store_id', true );
	}

	/**
	 * Whether a paid pickup order is still waiting for the store to start it, so the customer is told "Order received".
	 *
	 * The order's real status is `processing` from the moment it is paid (that keeps payments, the Square push and the
	 * emails working), and its internal name "Preparing" is what the store sees. The customer is told "Order received"
	 * until the store marks the order In progress in Square (Square state RESERVED), then "Preparing", then ready and
	 * picked up. Customer-facing wording only: nothing about the order's real status changes. Catering prepay orders
	 * have always worked this way; this applies the same rule to a normal pickup order.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_awaiting_store( $order ) {
		if ( ! $order instanceof WC_Order || 'processing' !== $order->get_status() ) {
			return false;
		}

		$state = (string) $order->get_meta( WQMS_Order_Sync::META_STATE, true );

		if ( class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order ) ) {
			$awaiting = WQMS_Catering_Prepay::is_awaiting_store( $order );
			$reason   = 'catering prepay order';
		} elseif ( ! self::is_pickup_order( $order ) ) {
			$awaiting = false;
			$reason   = 'not a pickup order (no store on it)';
		} elseif ( WQMS_Catering::is_catering_order( $order ) ) {
			$awaiting = false;
			$reason   = 'catering order paid at the store (not prepay)';
		} elseif ( ! WQMS_Order_Sync::expects_square_start( $order ) ) {
			$awaiting = false; // Nothing is going to start it in Square.
			$reason   = 'not in Square and sync is not expected to send it (sync off, not paid through this gateway, or order older than 2 hours)';
		} else {
			// Square's pickup state: New (PROPOSED) until the store marks it In progress (RESERVED). Not in Square yet counts as New.
			$awaiting = in_array( $state, array( '', 'PROPOSED' ), true );
			$reason   = 'Square pickup state is ' . ( '' === $state ? 'not recorded yet' : $state );
		}

		/**
		 * Filter whether the customer is told "Order received" for this order.
		 *
		 * @param bool     $awaiting Whether the order is waiting for the store to start it.
		 * @param WC_Order $order    Order.
		 */
		$awaiting = (bool) apply_filters( 'wqms_order_awaiting_store', $awaiting, $order );

		self::log_decision( $order, $awaiting, $reason );

		return $awaiting;
	}

	/**
	 * Note in the debug log why a customer was told "Order received" or "Preparing" on the order-received page.
	 *
	 * Written when the customer lands on that page only (not on every list that shows a status), once per order
	 * and outcome per request, so a status that looks wrong can be explained from the log.
	 *
	 * @param WC_Order $order    Order.
	 * @param bool     $awaiting Outcome.
	 * @param string   $reason   Why.
	 * @return void
	 */
	private static function log_decision( WC_Order $order, $awaiting, $reason ) {
		static $written = array();

		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! class_exists( 'WQMS_Debug_Log' ) ) {
			return;
		}

		$key = $order->get_id() . '|' . (int) $awaiting . '|' . $reason;

		if ( isset( $written[ $key ] ) ) {
			return;
		}

		$written[ $key ] = true;

		WQMS_Debug_Log::write(
			'customer_status',
			sprintf(
				'Order-received page: customer is told "%s" (%s). Square order: %s; sync on: %s.',
				$awaiting ? 'Order received' : 'Preparing',
				$reason,
				'' !== (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true ) ? 'yes' : 'not yet',
				WQMS_Order_Sync::is_enabled() ? 'yes' : 'NO'
			),
			$order
		);
	}

	/**
	 * Status colour and the quick-action icon on the order screens.
	 *
	 * @return void
	 */
	public static function print_admin_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		echo '<style id="wqms-order-status">.order-status.status-prepared{background:#d7efdb;color:#1e6b2f}.widefat .column-wc_actions a.wc-action-button-prepared::after,.wc-action-button-prepared::after{font-family:Dashicons!important;content:"\f147"!important}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static CSS.
	}

	/* ---------------------------------------------------------------------
	 * Email
	 * ------------------------------------------------------------------ */

	/**
	 * Add the "ready to pick up" email to WooCommerce's list of emails.
	 *
	 * @param array $emails Email objects by class name.
	 * @return array
	 */
	public static function register_email( $emails ) {
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-customer-prepared-order.php';

		$emails['WQMS_Email_Customer_Prepared_Order'] = new WQMS_Email_Customer_Prepared_Order();

		return $emails;
	}

	/**
	 * Let WooCommerce raise a `_notification` action when an order becomes prepared.
	 *
	 * @param array $actions Status actions that can send email.
	 * @return array
	 */
	public static function register_email_action( $actions ) {
		$actions   = (array) $actions;
		$actions[] = 'woocommerce_order_status_prepared';

		return array_values( array_unique( $actions ) );
	}

	/* ---------------------------------------------------------------------
	 * Order list actions
	 * ------------------------------------------------------------------ */

	/**
	 * Rename the two bulk actions that name a renamed status, and add Prepared.
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function filter_bulk_actions( $actions ) {
		$result = array();

		foreach ( (array) $actions as $key => $label ) {
			if ( 'mark_processing' === $key ) {
				$label = __( 'Change status to preparing', 'woocommerce-square-multi-store' );
			} elseif ( 'mark_completed' === $key ) {
				$label = __( 'Change status to picked up', 'woocommerce-square-multi-store' );
			}

			$result[ $key ] = $label;

			if ( 'mark_processing' === $key && ! isset( $actions['mark_prepared'] ) ) {
				$result['mark_prepared'] = __( 'Change status to prepared — ready to pickup', 'woocommerce-square-multi-store' );
			}
		}

		return $result;
	}

	/**
	 * One-click actions on the order list for pickup orders.
	 *
	 * Preparing orders get "Mark prepared" (and keep a Picked Up action, so a
	 * customer who arrives early can still be handed their order); prepared orders
	 * get "Mark picked up".
	 *
	 * @param array    $actions Actions.
	 * @param WC_Order $order   Order.
	 * @return array
	 */
	public static function filter_order_actions( $actions, $order ) {
		if ( ! self::is_pickup_order( $order ) ) {
			return $actions;
		}

		$status = $order->get_status();

		if ( 'processing' !== $status && self::PREPARED !== $status ) {
			return $actions;
		}

		$build = static function ( $target, $name, $class ) use ( $order ) {
			return array(
				'url'    => wp_nonce_url( admin_url( 'admin-ajax.php?action=woocommerce_mark_order_status&status=' . $target . '&order_id=' . $order->get_id() ), 'woocommerce-mark-order-status' ),
				'name'   => $name,
				'action' => $class,
			);
		};

		$result = array();

		foreach ( $actions as $key => $action ) {
			if ( 'complete' === $key ) {
				continue; // Replaced below with the renamed action.
			}

			$result[ $key ] = $action;
		}

		if ( 'processing' === $status ) {
			$result['prepared'] = $build( self::PREPARED, __( 'Mark prepared', 'woocommerce-square-multi-store' ), 'prepared' );
		}

		$result['complete'] = $build( 'completed', __( 'Mark picked up', 'woocommerce-square-multi-store' ), 'complete' );

		return $result;
	}

	/**
	 * Hold a store owner to their own store's orders on the quick actions.
	 *
	 * WooCommerce's status quick action only checks the broad capability to edit
	 * orders, which a store owner holds, so without this an owner could change the
	 * status of another store's order by editing the link. Everyone else is left
	 * to WooCommerce's own checks.
	 *
	 * @return void
	 */
	public static function guard_mark_status() {
		if ( ! WQMS_Roles::current_user_is_store_owner() ) {
			return;
		}

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce verifies the nonce; this only narrows access.

		if ( ! $order_id || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_die( esc_html__( 'You are not allowed to change this order.', 'woocommerce-square-multi-store' ), '', array( 'response' => 403 ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * A store owner's tab counts
	 * ------------------------------------------------------------------ */

	/**
	 * Count a status tab for the store owner's own store only.
	 *
	 * WooCommerce counts every order on the site for the tabs, while the list
	 * below is already limited to the owner's store, so "Preparing (5)" opened to
	 * two rows. The count goes through the same order query the list uses, which
	 * the per-store access filter narrows.
	 *
	 * @param int      $count  WooCommerce's site-wide count.
	 * @param string[] $status Statuses being counted.
	 * @return int
	 */
	public static function filter_owner_tab_count( $count, $status ) {
		if ( ! WQMS_Roles::current_user_is_store_owner() ) {
			return $count;
		}

		return self::count_for_owner( (array) $status );
	}

	/**
	 * The same, for WooCommerce installs that still use the legacy orders list.
	 *
	 * @param object $counts Counts by status.
	 * @param string $type   Post type.
	 * @return object
	 */
	public static function filter_owner_legacy_counts( $counts, $type ) {
		if ( 'shop_order' !== $type || ! is_object( $counts ) || ! WQMS_Roles::current_user_is_store_owner() ) {
			return $counts;
		}

		static $busy = false;

		if ( $busy ) {
			return $counts;
		}

		$busy = true;

		foreach ( array_keys( get_object_vars( $counts ) ) as $status ) {
			if ( 0 === strpos( $status, 'wc-' ) ) {
				$counts->$status = self::count_for_owner( array( $status ) );
			}
		}

		$busy = false;

		return $counts;
	}

	/**
	 * Orders of the given statuses that the current store owner may see.
	 *
	 * @param string[] $statuses Statuses.
	 * @return int
	 */
	private static function count_for_owner( array $statuses ) {
		$result = wc_get_orders(
			array(
				'type'     => 'shop_order',
				'status'   => $statuses,
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			)
		);

		return is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0;
	}
}
