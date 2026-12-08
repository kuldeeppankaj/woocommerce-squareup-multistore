<?php
/**
 * Logged-out My Account screen: email-code sign-in first, password form second.
 *
 * Replaces WooCommerce's myaccount/form-login.php (see
 * WQMS_Auth::locate_login_template()). The password form inside is
 * WooCommerce's own, so existing customer, Store Owner and Administrator
 * password logins behave exactly as before.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' );

echo WQMS_Auth::render_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.

do_action( 'woocommerce_after_customer_login_form' );
