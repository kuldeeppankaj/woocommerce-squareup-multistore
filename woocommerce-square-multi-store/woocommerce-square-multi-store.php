<?php
/**
 * Plugin Name:       WooCommerce Square Multi-Store
 * Plugin URI:        https://dotsquares.com/
 * Description:       Routes each WooCommerce order to the correct Square seller account and Square location, based on the pickup store the cart's products belong to.
 * Version:           1.6.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Dotsquares
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woocommerce-square-multi-store
 * Domain Path:       /languages
 * WC requires at least: 8.2
 * WC tested up to:   11.1
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

define( 'WQMS_VERSION', '1.6.0' );
define( 'WQMS_PLUGIN_FILE', __FILE__ );
define( 'WQMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WQMS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WQMS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Square API version this plugin is written against.
 *
 * Square pins behaviour to a dated API version. Update deliberately, and
 * re-test the payment, refund and webhook flows when you do.
 */
define( 'WQMS_SQUARE_API_VERSION', '2025-01-23' );

/**
 * Declare compatibility with WooCommerce features that require opt-in.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WQMS_PLUGIN_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WQMS_PLUGIN_FILE, true );
	}
);

/**
 * Bootstrap the plugin once all plugins (including WooCommerce) are loaded.
 *
 * @return void
 */
function wqms_bootstrap() {
	require_once WQMS_PLUGIN_DIR . 'includes/class-wqms.php';

	if ( ! WQMS::woocommerce_is_active() ) {
		add_action( 'admin_notices', array( 'WQMS', 'render_missing_woocommerce_notice' ) );
		return;
	}

	WQMS::instance();
}
add_action( 'plugins_loaded', 'wqms_bootstrap' );

/**
 * Activation handler.
 *
 * Registers defaults and the plugin version only. It never contacts Square and
 * never touches existing products or orders.
 *
 * @return void
 */
function wqms_activate() {
	require_once WQMS_PLUGIN_DIR . 'includes/class-wqms.php';
	WQMS::activate();
}
register_activation_hook( __FILE__, 'wqms_activate' );

/**
 * Deactivation handler. Clears scheduled events, leaves configuration intact.
 *
 * @return void
 */
function wqms_deactivate() {
	require_once WQMS_PLUGIN_DIR . 'includes/class-wqms.php';
	WQMS::deactivate();
}
register_deactivation_hook( __FILE__, 'wqms_deactivate' );
