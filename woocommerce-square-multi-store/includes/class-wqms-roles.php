<?php
/**
 * Store Owner role and per-store access control.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates the Store Owner role and confines it to one store.
 *
 * A dedicated role is used rather than repurposing WooCommerce's shop_manager:
 * roles are global and persist in the database independently of the plugin, so
 * modifying a core role would change every existing shop manager's access on
 * activation and risk breaking plugins that check manage_woocommerce.
 *
 * Access is enforced in layers. The list and search filters keep another store's
 * orders out of sight; the meta-capability check is what actually stops them
 * being opened. Hiding rows alone would leave the order reachable by URL.
 */
class WQMS_Roles {

	/** The role this plugin owns. */
	const ROLE = 'wqms_store_owner';

	/** Capability gating this plugin's own store-owner screens. */
	const CAPABILITY = 'wqms_manage_own_store';

	/** User meta holding the assigned store. */
	const USER_META = '_wqms_assigned_store';

	/**
	 * Per-request cache of assigned stores, keyed by user ID.
	 *
	 * @var array
	 */
	private static $assigned = array();

	/**
	 * Capabilities granted to the Store Owner role.
	 *
	 * edit_others_shop_orders is required: orders are not authored by the store
	 * owner, so without it they cannot open any order at all. The breadth is
	 * safe because restrict_order_access() denies each order that is not theirs.
	 *
	 * manage_woocommerce is deliberately absent. Other plugins check it to decide
	 * whether to show their screens, so granting it here would hand a store owner
	 * access to unrelated administration.
	 *
	 * view_admin_dashboard is required for a different reason: WooCommerce's own
	 * WC_Admin::prevent_admin_access() redirects any wp-admin request straight
	 * back to the frontend My Account page unless the current user holds
	 * edit_posts, manage_woocommerce or view_admin_dashboard. Without one of
	 * those three, a store owner never reaches "My Store," Store Customers or
	 * Orders at all -- WooCommerce bounces them before any of it renders. This
	 * is the narrowest of the three: a pure "may open wp-admin" gate-pass with
	 * no content-editing capability of its own, unlike edit_posts (which would
	 * also unlock the native Posts/Pages screens) or manage_woocommerce (ruled
	 * out above).
	 *
	 * @return array
	 */
	public static function get_capabilities() {
		return array(
			'read'                     => true,
			'edit_shop_orders'         => true,
			'edit_others_shop_orders'  => true,
			'read_private_shop_orders' => true,
			'view_admin_dashboard'     => true,
			self::CAPABILITY           => true,
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'map_meta_cap', array( __CLASS__, 'restrict_order_access' ), 20, 4 );

		// Keep another store's orders out of the list and out of searches.
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( __CLASS__, 'filter_order_query_args' ) );
		add_filter( 'woocommerce_order_query_args', array( __CLASS__, 'filter_order_query_args' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_legacy_order_list' ) );

		// Refunds are the administrator's alone.
		add_action( 'wp_ajax_woocommerce_refund_line_items', array( __CLASS__, 'block_refund_request' ), 1 );
		add_filter( 'woocommerce_order_is_editable', array( __CLASS__, 'filter_order_is_editable' ), 10, 2 );
		add_action( 'admin_head', array( __CLASS__, 'hide_refund_ui' ) );

		// The store recorded on an order is not the store owner's to change.
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'protect_order_store' ), 1 );

		// Store assignment on the user profile.
		add_action( 'show_user_profile', array( __CLASS__, 'render_user_field' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_user_field' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user_field' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user_field' ) );

		add_filter( 'manage_users_columns', array( __CLASS__, 'add_users_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'render_users_column' ), 10, 3 );

		// A direct, discoverable path from the frontend into the restricted admin.
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_my_account_link' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'point_my_account_link_at_admin' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * My Account link
	 * ------------------------------------------------------------------ */

	/**
	 * A fake My Account endpoint used only to carry a menu item; its URL is
	 * overridden in point_my_account_link_at_admin() to leave My Account
	 * entirely rather than route to an account page of its own.
	 */
	const MY_ACCOUNT_ENDPOINT = 'wqms-store-dashboard';

	/**
	 * Add a "Store dashboard" entry to My Account, visible only to a Store
	 * Owner.
	 *
	 * WooCommerce's own admin-access gate ( WC_Admin::prevent_admin_access() )
	 * requires edit_posts, manage_woocommerce or view_admin_dashboard, or it
	 * redirects any wp-admin request straight back to My Account -- which is
	 * exactly where a Store Owner lands after logging in, with nothing on
	 * screen pointing them at wp-admin at all. view_admin_dashboard is now
	 * granted (see get_capabilities()) so the destination itself is reachable;
	 * this is what makes it findable.
	 *
	 * @param array $items Existing My Account menu items.
	 * @return array
	 */
	public static function add_my_account_link( $items ) {
		if ( ! self::current_user_is_store_owner() ) {
			return $items;
		}

		// Keep Logout last, as WooCommerce itself always does.
		$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : null;
		unset( $items['customer-logout'] );

		$items[ self::MY_ACCOUNT_ENDPOINT ] = __( 'Store dashboard', 'woocommerce-square-multi-store' );

		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	/**
	 * Send the "Store dashboard" menu item straight to "My Store" in
	 * wp-admin, rather than to a My-Account-relative endpoint page.
	 *
	 * @param string $url      Endpoint URL WooCommerce generated.
	 * @param string $endpoint Endpoint key.
	 * @return string
	 */
	public static function point_my_account_link_at_admin( $url, $endpoint ) {
		if ( self::MY_ACCOUNT_ENDPOINT !== $endpoint ) {
			return $url;
		}

		/*
		 * A literal slug, not WQMS_Store_Admin::PAGE: that class only loads
		 * inside is_admin(), and this filter also runs on the frontend
		 * My Account page, where the class does not exist to reference.
		 */
		return admin_url( 'admin.php?page=wqms-store-products' );
	}

	/* ---------------------------------------------------------------------
	 * Role lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Create the role. Core roles are never touched.
	 *
	 * @return void
	 */
	public static function install_role() {
		$existing = get_role( self::ROLE );

		if ( ! $existing ) {
			add_role( self::ROLE, __( 'Store Owner', 'woocommerce-square-multi-store' ), self::get_capabilities() );

			return;
		}

		// Reconcile, so a capability added in a later version reaches existing users.
		foreach ( self::get_capabilities() as $cap => $grant ) {
			if ( ! $existing->has_cap( $cap ) ) {
				$existing->add_cap( $cap );
			}
		}

		// The administrator needs this plugin's own capability too.
		$admin = get_role( 'administrator' );

		if ( $admin && ! $admin->has_cap( self::CAPABILITY ) ) {
			$admin->add_cap( self::CAPABILITY );
		}
	}

	/**
	 * Remove the role. Called on uninstall only.
	 *
	 * @return void
	 */
	public static function remove_role() {
		remove_role( self::ROLE );

		$admin = get_role( 'administrator' );

		if ( $admin ) {
			$admin->remove_cap( self::CAPABILITY );
		}
	}

	/* ---------------------------------------------------------------------
	 * Store assignment
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a user holds the Store Owner role.
	 *
	 * Deliberately separate from get_assigned_store(): a store owner with no
	 * assignment is still a store owner, and must be denied everything rather
	 * than mistaken for an administrator. Conflating the two would hand an
	 * unassigned owner the broad edit_others_shop_orders capability with nothing
	 * to narrow it.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_store_owner( $user_id ) {
		$user = get_userdata( (int) $user_id );

		return $user && in_array( self::ROLE, (array) $user->roles, true );
	}

	/**
	 * The store a user is confined to.
	 *
	 * Returns an empty string for administrators, for anyone who is not a store
	 * owner, and for a store owner whose assignment is missing or points at a
	 * store that no longer exists. Callers must check is_store_owner() to tell
	 * those cases apart.
	 *
	 * @param int $user_id User ID.
	 * @return string Store ID, or an empty string.
	 */
	public static function get_assigned_store( $user_id ) {
		$user_id = (int) $user_id;

		if ( $user_id <= 0 ) {
			return '';
		}

		if ( isset( self::$assigned[ $user_id ] ) ) {
			return self::$assigned[ $user_id ];
		}

		self::$assigned[ $user_id ] = '';

		$user = get_userdata( $user_id );

		if ( ! $user || ! in_array( self::ROLE, (array) $user->roles, true ) ) {
			return '';
		}

		$store_id = WQMS_Store::sanitize_store_id( get_user_meta( $user_id, self::USER_META, true ) );

		// An assignment pointing at a store that no longer exists grants nothing.
		if ( '' !== $store_id && null !== WQMS_Store::get_store( $store_id ) ) {
			self::$assigned[ $user_id ] = $store_id;
		}

		return self::$assigned[ $user_id ];
	}

	/**
	 * The store the current user is confined to.
	 *
	 * @return string
	 */
	public static function get_current_store() {
		return self::get_assigned_store( get_current_user_id() );
	}

	/**
	 * Whether the current user holds the Store Owner role.
	 *
	 * @return bool
	 */
	public static function current_user_is_store_owner() {
		return self::is_store_owner( get_current_user_id() );
	}

	/**
	 * Clear the assignment cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$assigned = array();
	}

	/**
	 * Store owners with no store assigned.
	 *
	 * @return array WP_User objects.
	 */
	public static function get_unassigned_owners() {
		$users      = get_users( array( 'role' => self::ROLE ) );
		$unassigned = array();

		foreach ( $users as $user ) {
			if ( '' === self::get_assigned_store( $user->ID ) ) {
				$unassigned[] = $user;
			}
		}

		return $unassigned;
	}

	/* ---------------------------------------------------------------------
	 * Order access
	 * ------------------------------------------------------------------ */

	/**
	 * Deny a store owner access to another store's order.
	 *
	 * WooCommerce translates edit_shop_order into edit_post at priority 0 under
	 * HPOS, so a filter matching only the shop-order capability names never
	 * fires and the order stays reachable by URL. Both forms are matched here,
	 * and the subject is resolved through wc_get_order() rather than assumed to
	 * be a post.
	 *
	 * Because this runs on the meta capability, it covers the edit screen, order
	 * actions, bulk actions and REST in one place.
	 *
	 * @param array  $caps    Required capabilities.
	 * @param string $cap     Capability being checked.
	 * @param int    $user_id User being checked.
	 * @param array  $args    Context; $args[0] is the object ID.
	 * @return array
	 */
	public static function restrict_order_access( $caps, $cap, $user_id, $args ) {
		$order_caps = array(
			'edit_post',
			'delete_post',
			'read_post',
			'edit_shop_order',
			'delete_shop_order',
			'read_shop_order',
			/*
			 * WooCommerce's REST API checks a single order's read access with
			 * current_user_can( 'read_private_shop_orders', $order_id ) (see
			 * wc_rest_check_post_permissions()), not read_shop_order/read_post.
			 * A store owner holds read_private_shop_orders as a blanket
			 * capability, so without this entry GET /wp-json/wc/v3/orders/{id}
			 * returned any store's order in full, bypassing this restriction
			 * entirely. The classic edit-screen path is unaffected either way.
			 */
			'read_private_shop_orders',
		);

		if ( ! in_array( $cap, $order_caps, true ) || empty( $args[0] ) ) {
			return $caps;
		}

		// Administrators and everyone who is not a store owner are unaffected.
		if ( ! self::is_store_owner( $user_id ) ) {
			return $caps;
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return $caps;
		}

		$order = wc_get_order( $args[0] );

		// Not an order, so not ours to rule on.
		if ( ! $order instanceof WC_Order ) {
			return $caps;
		}

		$assigned = self::get_assigned_store( $user_id );

		// A store owner with no usable assignment gets nothing at all.
		if ( '' === $assigned ) {
			return array( 'do_not_allow' );
		}

		$order_store = (string) $order->get_meta( '_wqms_store_id', true );

		/*
		 * Orders placed before store recording existed cannot be attributed
		 * reliably, and are not guessed at from their products or customer.
		 * They stay with the administrator.
		 */
		if ( '' === $order_store || $order_store !== $assigned ) {
			return array( 'do_not_allow' );
		}

		return $caps;
	}

	/**
	 * Confine order queries to the store owner's own store.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function filter_order_query_args( $args ) {
		if ( ! self::current_user_is_store_owner() || ! is_array( $args ) ) {
			return $args;
		}

		// An unassigned store owner is shown nothing, not everything.
		$assigned = self::get_current_store();

		if ( '' === $assigned ) {
			$assigned = '__wqms_no_store__';
		}

		$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'key'     => '_wqms_store_id',
			'value'   => $assigned,
			'compare' => '=',
		);

		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		return $args;
	}

	/**
	 * Confine the legacy post-based order list to the assigned store.
	 *
	 * @param WP_Query $query Query object.
	 * @return void
	 */
	public static function filter_legacy_order_list( $query ) {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		if ( 'shop_order' !== $query->get( 'post_type' ) ) {
			return;
		}

		if ( ! self::current_user_is_store_owner() ) {
			return;
		}

		$assigned = self::get_current_store();

		if ( '' === $assigned ) {
			$assigned = '__wqms_no_store__';
		}

		$meta_query = (array) $query->get( 'meta_query' );

		$meta_query[] = array(
			'key'     => '_wqms_store_id',
			'value'   => $assigned,
			'compare' => '=',
		);

		$query->set( 'meta_query', $meta_query );
	}

	/* ---------------------------------------------------------------------
	 * Refunds
	 * ------------------------------------------------------------------ */

	/**
	 * Refuse a refund request from a store owner.
	 *
	 * WooCommerce's refund endpoint only checks edit_shop_orders, which a store
	 * owner holds, so hiding the interface would not be enough on its own.
	 *
	 * @return void
	 */
	public static function block_refund_request() {
		if ( ! self::current_user_is_store_owner() ) {
			return;
		}

		WQMS::log( sprintf( 'Refused a refund request from store owner %d.', get_current_user_id() ), 'warning' );

		wp_send_json_error(
			array( 'error' => __( 'Refunds can only be issued by an administrator.', 'woocommerce-square-multi-store' ) ),
			403
		);
	}

	/**
	 * Report an order as not editable for store owners.
	 *
	 * This closes the line-item editing controls, which is where the refund
	 * interface lives, without affecting the order status workflow.
	 *
	 * @param bool     $editable Whether the order is editable.
	 * @param WC_Order $order    Order object.
	 * @return bool
	 */
	public static function filter_order_is_editable( $editable, $order ) {
		return self::current_user_is_store_owner() ? false : $editable;
	}

	/**
	 * Hide the refund controls from store owners.
	 *
	 * Cosmetic only: block_refund_request() is what enforces it.
	 *
	 * @return void
	 */
	public static function hide_refund_ui() {
		if ( ! self::current_user_is_store_owner() ) {
			return;
		}

		echo '<style>.wc-order-refund-items .refund-items,button.refund-items{display:none !important;}</style>';
	}

	/**
	 * Prevent a store owner reassigning an order to another store.
	 *
	 * @param int $order_id Order being saved.
	 * @return void
	 */
	public static function protect_order_store( $order_id ) {
		if ( ! self::current_user_is_store_owner() ) {
			return;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$recorded = (string) $order->get_meta( '_wqms_store_id', true );
		$assigned = self::get_current_store();

		if ( $recorded === $assigned ) {
			return;
		}

		// Put it back and say so, rather than failing silently.
		$order->update_meta_data( '_wqms_store_id', $assigned );
		$order->save();

		WQMS::log(
			sprintf( 'Reverted an attempt by store owner %d to move order %d to another store.', get_current_user_id(), $order_id ),
			'warning'
		);
	}

	/* ---------------------------------------------------------------------
	 * User profile
	 * ------------------------------------------------------------------ */

	/**
	 * Render the store assignment field on a user profile.
	 *
	 * @param WP_User $user User being edited.
	 * @return void
	 */
	public static function render_user_field( $user ) {
		if ( ! in_array( self::ROLE, (array) $user->roles, true ) ) {
			return;
		}

		$editable = current_user_can( 'edit_users' ) && current_user_can( 'manage_woocommerce' );
		$assigned = WQMS_Store::sanitize_store_id( get_user_meta( $user->ID, self::USER_META, true ) );
		$stores   = WQMS_Store::get_stores();
		?>
		<h2><?php esc_html_e( 'Pickup store', 'woocommerce-square-multi-store' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="wqms_assigned_store"><?php esc_html_e( 'Assigned store', 'woocommerce-square-multi-store' ); ?></label></th>
				<td>
					<?php if ( ! $editable ) : ?>
						<?php
						echo esc_html(
							isset( $stores[ $assigned ] )
								? $stores[ $assigned ]['name']
								: __( 'Not assigned', 'woocommerce-square-multi-store' )
						);
						?>
						<p class="description"><?php esc_html_e( 'Only an administrator can change this.', 'woocommerce-square-multi-store' ); ?></p>
					<?php else : ?>
						<?php wp_nonce_field( 'wqms_save_assigned_store', 'wqms_assigned_store_nonce' ); ?>
						<select name="wqms_assigned_store" id="wqms_assigned_store">
							<option value=""><?php esc_html_e( '— Not assigned —', 'woocommerce-square-multi-store' ); ?></option>
							<?php foreach ( $stores as $store_id => $store ) : ?>
								<option value="<?php echo esc_attr( $store_id ); ?>" <?php selected( $assigned, $store_id ); ?>>
									<?php echo esc_html( $store['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'This user can see and manage orders for this store only. Without an assignment they can see nothing.', 'woocommerce-square-multi-store' ); ?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the store assignment.
	 *
	 * @param int $user_id User being saved.
	 * @return void
	 */
	public static function save_user_field( $user_id ) {
		if ( ! isset( $_POST['wqms_assigned_store_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wqms_assigned_store_nonce'] ) ), 'wqms_save_assigned_store' ) ) {
			return;
		}

		// Assignment is an administrator's decision, never the user's own.
		if ( ! current_user_can( 'edit_users' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$store_id = isset( $_POST['wqms_assigned_store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_POST['wqms_assigned_store'] ) ) : '';

		if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
			delete_user_meta( $user_id, self::USER_META );
		} else {
			update_user_meta( $user_id, self::USER_META, $store_id );
		}

		self::flush_cache();
	}

	/**
	 * Add an assigned-store column to the users list.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function add_users_column( $columns ) {
		$columns['wqms_store'] = __( 'Pickup store', 'woocommerce-square-multi-store' );

		return $columns;
	}

	/**
	 * Render the assigned-store column.
	 *
	 * @param string $output      Current output.
	 * @param string $column_name Column key.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public static function render_users_column( $output, $column_name, $user_id ) {
		if ( 'wqms_store' !== $column_name ) {
			return $output;
		}

		$user = get_userdata( $user_id );

		if ( ! $user || ! in_array( self::ROLE, (array) $user->roles, true ) ) {
			return '—';
		}

		$assigned = self::get_assigned_store( $user_id );

		if ( '' === $assigned ) {
			return '<span style="color:#b32d2e">' . esc_html__( 'Not assigned', 'woocommerce-square-multi-store' ) . '</span>';
		}

		$store = WQMS_Store::get_store( $assigned );

		return esc_html( $store ? $store['name'] : $assigned );
	}

	/* ---------------------------------------------------------------------
	 * Migration
	 * ------------------------------------------------------------------ */

	/**
	 * Shop managers who could be converted to store owners.
	 *
	 * Nothing is converted automatically: no user's access changes without an
	 * administrator choosing it.
	 *
	 * @return array WP_User objects.
	 */
	public static function get_convertible_users() {
		return get_users( array( 'role' => 'shop_manager' ) );
	}

	/**
	 * Convert a shop manager to a store owner assigned to a store.
	 *
	 * @param int    $user_id  User to convert.
	 * @param string $store_id Store to assign.
	 * @return true|WP_Error
	 */
	public static function convert_user( $user_id, $store_id ) {
		$user     = get_userdata( (int) $user_id );
		$store_id = WQMS_Store::sanitize_store_id( $store_id );

		if ( ! $user ) {
			return new WP_Error( 'wqms_unknown_user', __( 'That user no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'Choose a store to assign the user to.', 'woocommerce-square-multi-store' ) );
		}

		if ( user_can( $user->ID, 'manage_options' ) ) {
			return new WP_Error( 'wqms_is_administrator', __( 'Administrators cannot be converted to store owners.', 'woocommerce-square-multi-store' ) );
		}

		$user->set_role( self::ROLE );
		update_user_meta( $user->ID, self::USER_META, $store_id );

		self::flush_cache();

		WQMS::log( sprintf( 'Converted user %d to a store owner for store %s.', $user->ID, $store_id ), 'info' );

		return true;
	}
}
