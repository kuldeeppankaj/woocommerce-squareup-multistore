<?php
/**
 * Login form — Manoush & Co.
 *
 * WooCommerce prints this form (woocommerce_login_form()) on the Pay for order
 * page when a logged-out customer opens a pay link, and on the Order received
 * page when a known customer is not signed in after paying. On both it shows the
 * same sign-in screen as My Account (email code or password, plus Create account);
 * everywhere else WooCommerce's own template is used unchanged.
 *
 * @package panpie-child
 * @version 10.9.0
 *
 * @var array $args Arguments passed to woocommerce_login_form().
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() && function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) && class_exists( 'WQMS_Auth' ) ) {
    // The message WooCommerce passes ("Please log in to your account to view this order.")
    // is normally printed inside its own form, so show it above the new sign-in instead.
    if ( is_wc_endpoint_url( 'order-received' ) && ! empty( $args['message'] ) ) {
        echo '<div class="woocommerce-info manoush-login-note">' . esc_html( wp_strip_all_tags( $args['message'] ) ) . '</div>';
    }
    do_action( 'woocommerce_before_customer_login_form' );
    echo WQMS_Auth::render_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
    do_action( 'woocommerce_after_customer_login_form' );
    return;
}

include WC()->plugin_path() . '/templates/global/form-login.php';
