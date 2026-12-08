<?php
/**
 * The Store Owner's admin sidebar.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cuts a store owner's wp-admin sidebar down to Orders, Store, Customers and
 * Profile.
 *
 * This only decides which links are shown. It grants and removes no capability,
 * and a hidden screen can still be opened by its URL if the user's capabilities
 * allow it -- which is why the per-order access filter in WQMS_Roles, and not
 * the menu, is what keeps another store's orders out of reach. Nothing here
 * changes the WooCommerce Orders slug, screen or submenu: "Orders" is a plain
 * link to the existing screen.
 *
 * Acts only for a user who holds the store owner role and is not also a shop
 * administrator, so administrators and every other role keep the normal menu.
 */
class WQMS_Owner_Menu {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// After WooCommerce and every other plugin has added its entries.
		add_action( 'admin_menu', array( __CLASS__, 'restrict_menu' ), 9999 );
		add_action( 'admin_menu', array( __CLASS__, 'hide_from_administrators' ), 9999 );
		add_action( 'admin_head', array( __CLASS__, 'print_styles' ) );
	}

	/**
	 * Whether the current user gets the cut-down menu.
	 *
	 * @return bool
	 */
	private static function applies() {
		if ( ! WQMS_Roles::current_user_is_store_owner() ) {
			return false;
		}

		// A user who is also a shop administrator keeps the full menu.
		return ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' );
	}

	/**
	 * Keep the store owner's screens out of an administrator's sidebar.
	 *
	 * "My Store" and "Store Customers" exist for store owners. An administrator
	 * has WooCommerce's own menus and does not need them cluttering theirs. Like
	 * everything else here this changes a link, never access: the pages stay
	 * registered, the administrator keeps `wqms_manage_own_store`, and both open
	 * by their direct URL (admin.php?page=wqms-store-products and
	 * admin.php?page=wqms-store-customers). Nothing points to them from anywhere
	 * else, by design.
	 *
	 * A user with `manage_woocommerce` or `manage_options` counts as an
	 * administrator, the same rule applies() uses to leave them their full menu.
	 *
	 * @return void
	 */
	public static function hide_from_administrators() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		/*
		 * Only for someone who actually has the entries. For anyone else they were
		 * never added, and removing a page the user has no access to would loosen
		 * WordPress's own refusal to open it by URL.
		 */
		if ( ! current_user_can( WQMS_Roles::CAPABILITY ) ) {
			return;
		}

		remove_menu_page( WQMS_Store_Admin::PAGE );
		remove_menu_page( WQMS_Customers::PAGE );
	}

	/**
	 * The WooCommerce Orders screen this plugin links to.
	 *
	 * @return string Menu URL, relative to wp-admin.
	 */
	public static function get_orders_url() {
		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		return $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
	}

	/**
	 * The menu entries a store owner keeps, by slug.
	 *
	 * @return array
	 */
	private static function get_allowed_slugs() {
		$allowed = array(
			WQMS_Store_Admin::PAGE,
			WQMS_Customers::PAGE,
			'profile.php',
		);

		/**
		 * Filter the top-level menu slugs a store owner keeps.
		 *
		 * Anything not listed is hidden for store owners, including entries added
		 * by plugins installed later; add a slug here to let one through.
		 *
		 * @param array $allowed Menu slugs.
		 */
		return (array) apply_filters( 'wqms_owner_menu_allowed', $allowed );
	}

	/**
	 * Reduce the sidebar to the four entries.
	 *
	 * @return void
	 */
	public static function restrict_menu() {
		global $menu;

		if ( ! self::applies() || ! is_array( $menu ) ) {
			return;
		}

		$allowed    = self::get_allowed_slugs();
		$orders_url = self::get_orders_url();

		// Collect first: remove_menu_page() edits the array being read.
		$to_remove = array();

		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && ! in_array( $item[2], $allowed, true ) ) {
				$to_remove[] = $item[2];
			}
		}

		foreach ( $to_remove as $slug ) {
			remove_menu_page( $slug );
		}

		// Shorter labels, for store owners only.
		$labels = array(
			WQMS_Store_Admin::PAGE => __( 'Store', 'woocommerce-square-multi-store' ),
			WQMS_Customers::PAGE   => __( 'Customers', 'woocommerce-square-multi-store' ),
		);

		foreach ( $menu as $key => $item ) {
			if ( isset( $item[2], $labels[ $item[2] ] ) ) {
				$menu[ $key ][0] = $labels[ $item[2] ];
			}
		}

		/*
		 * Orders: a link, not a page. No callback is given, so no screen is
		 * registered and the existing WooCommerce Orders screen, slug and access
		 * checks are used exactly as they are.
		 */
		add_menu_page(
			__( 'Orders', 'woocommerce-square-multi-store' ),
			__( 'Orders', 'woocommerce-square-multi-store' ),
			'edit_shop_orders',
			$orders_url,
			'',
			'dashicons-cart',
			55
		);
	}

	/**
	 * Hide "Collapse Menu", and light up Orders on the WooCommerce Orders screens.
	 *
	 * "Collapse Menu" is printed by WordPress itself rather than being a menu
	 * entry, so CSS is the only way to hide it. The Orders link is not
	 * highlighted by WordPress because the screen belongs to the hidden
	 * WooCommerce parent, so the same look WordPress gives a current item is
	 * applied here.
	 *
	 * @return void
	 */
	public static function print_styles() {
		if ( ! self::applies() ) {
			return;
		}

		$css = '#collapse-menu{display:none}';

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && 'woocommerce_page_wc-orders' === $screen->id ) {
			$selector = sprintf( '#adminmenu a.menu-top[href="%s"]', esc_attr( self::get_orders_url() ) );

			$css .= $selector . '{background:#2271b1;color:#fff;font-weight:600}';
			$css .= $selector . ' .wp-menu-image:before{color:#fff}';
		}

		echo '<style id="wqms-owner-menu">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static CSS; the one dynamic value is escaped above.
	}
}
