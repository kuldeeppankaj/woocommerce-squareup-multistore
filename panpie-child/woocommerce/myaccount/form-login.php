<?php
/**
 * Login Form — WQMS 1.1.10+ passthrough
 *
 * WQMS hooks its auth form output onto woocommerce_before_customer_login_form
 * at the default priority (10). The theme wraps that output:
 *   priority 1  → theme opens the split-screen wrapper + heading
 *   priority 10 → WQMS outputs .wqms-auth (email / code / register / password)
 *   priority 100 on woocommerce_after_customer_login_form → theme closes the wrapper
 *
 * This file must exist in the child theme so WooCommerce's template loader
 * doesn't fall through to the plugin's copy, keeping priority order intact.
 *
 * @package panpie-child
 * @version 1.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

do_action( 'woocommerce_before_customer_login_form' );
do_action( 'woocommerce_after_customer_login_form' );
