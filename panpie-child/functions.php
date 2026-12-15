<?php

// Custom Elementor section widgets (Manoush & Co).
require_once get_stylesheet_directory() . '/widget-elementor/widget-elementor.php';

// Separate module: Manoush Review Cards (own folder, CSS and JS).
require_once get_stylesheet_directory() . '/widget-elementor-reviews/widget-elementor-reviews.php';
require_once get_stylesheet_directory() . '/widgets/hero-section/hero-section.php';

// Home page product cards: AJAX add to cart + quantity stepper.
require_once get_stylesheet_directory() . '/inc/card-cart.php';

// Order Received (thank-you) page: timer logic, steps, logo, asset enqueue.
require_once get_stylesheet_directory() . '/inc/thankyou.php';

// My Account (logged-in) redesign: helpers, assets, mobile bottom bar + drawer.
require_once get_stylesheet_directory() . '/inc/my-account.php';

// Catering orders: "Catering" tag and pay box styling.
require_once get_stylesheet_directory() . '/inc/catering.php';
require_once get_stylesheet_directory() . '/inc/checkout.php';

// Order Reviews: customers review an order; admin moderates; approved ones feed an Elementor slider.
require_once get_stylesheet_directory() . '/inc/order-reviews/order-reviews.php';
// Product tags: chips on the menu cards, a "Filter by" row, and tag names in search.
require_once get_stylesheet_directory() . '/inc/product-tags.php';

add_action( 'wp_enqueue_scripts', 'panpie_child_styles', 18 );

function panpie_child_styles() {
    // Parent theme stylesheet
    wp_enqueue_style(
        'panpie-parent-style',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme( get_template() )->get( 'Version' )
    );

    // Child theme stylesheet (loads after parent)
    wp_enqueue_style(
        'panpie-child-style',
        get_stylesheet_uri(),
        array( 'panpie-parent-style' ),
        // The file's modified time, so an edited stylesheet is not served from a cache.
        file_exists( get_stylesheet_directory() . '/style.css' ) ? filemtime( get_stylesheet_directory() . '/style.css' ) : wp_get_theme()->get( 'Version' )
    );
        
    wp_enqueue_script(
        'manoush-cusom-main',
        get_stylesheet_directory_uri() . '/main.js',
        array(),
        null,
        false
    );
}


/**
 * Custom design layer (CSS only). Late priority so it loads after the parent
 * theme, Elementor and plugin stylesheets; versioned by file time for cache busting.
 */
function manoush_enqueue_custom_design() {
    $file = get_stylesheet_directory() . '/custom-design.css';

    if ( ! file_exists( $file ) ) {
        return;
    }

    wp_enqueue_style(
        'manoush-custom-design',
        get_stylesheet_directory_uri() . '/custom-design.css',
        array( 'panpie-child-style' ),
        filemtime( $file )
    );
}
add_action( 'wp_enqueue_scripts', 'manoush_enqueue_custom_design', 9999 );

function remove_woo_select2() {
    // Only on frontend, not admin
    if ( is_admin() ) {
        return;
    }

    // Dequeue Select2 styles
    wp_dequeue_style( 'select2' );
    wp_deregister_style( 'select2' );

    // Dequeue Select2 script
    wp_dequeue_script( 'select2' );
    wp_deregister_script( 'select2' );

    // Dequeue WooCommerce's Select2 init (WooCommerce 3+)
    wp_dequeue_script( 'wc-select2' );
    wp_deregister_script( 'wc-select2' );

    // Also try the generic handle
    wp_dequeue_script( 'selectWoo' );
    wp_deregister_script( 'selectWoo' );

    wp_dequeue_style( 'selectWoo' );
    wp_deregister_style( 'selectWoo' );
}
add_action( 'wp_enqueue_scripts', 'remove_woo_select2', 100 );

/**
 * Add "Move to Draft" bulk action for Posts and Pages
 */

// 1. Add the option to the bulk actions dropdown
function wpb_add_bulk_draft_action( $bulk_actions ) {
    $bulk_actions['move_to_draft'] = 'Move to Draft';
    return $bulk_actions;
}
add_filter( 'bulk_actions-edit-post', 'wpb_add_bulk_draft_action' );
add_filter( 'bulk_actions-edit-page', 'wpb_add_bulk_draft_action' );

// 2. Handle the bulk action
function wpb_handle_bulk_draft_action( $redirect_to, $doaction, $post_ids ) {
    if ( $doaction !== 'move_to_draft' ) {
        return $redirect_to;
    }

    foreach ( $post_ids as $post_id ) {
        // Skip if user cannot edit this post
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            continue;
        }

        wp_update_post( array(
            'ID'          => $post_id,
            'post_status' => 'draft',
        ) );
    }

    // Add a query arg so we can show a notice
    $redirect_to = add_query_arg( 'bulk_drafted', count( $post_ids ), $redirect_to );
    return $redirect_to;
}
add_filter( 'handle_bulk_actions-edit-post', 'wpb_handle_bulk_draft_action', 10, 3 );
add_filter( 'handle_bulk_actions-edit-page', 'wpb_handle_bulk_draft_action', 10, 3 );

// 3. Show an admin notice after the action
function wpb_bulk_draft_admin_notice() {
    if ( ! empty( $_REQUEST['bulk_drafted'] ) ) {
        $count = intval( $_REQUEST['bulk_drafted'] );
        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html( sprintf( _n( '%s post moved to draft.', '%s posts moved to draft.', $count ), number_format_i18n( $count ) ) )
        );
    }
}
add_action( 'admin_notices', 'wpb_bulk_draft_admin_notice' );


// ------------------------------------------------------ Disable Comments

// 1. Close comments on the front-end
add_filter( 'comments_open', '__return_false', 20, 2 );
add_filter( 'pings_open', '__return_false', 20, 2 );

// 2. Hide existing comments
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

// 3. Remove comments support from post types
function disable_comments_post_types_support() {
    $post_types = get_post_types();
    foreach ( $post_types as $post_type ) {
        if ( post_type_supports( $post_type, 'comments' ) ) {
            remove_post_type_support( $post_type, 'comments' );
            remove_post_type_support( $post_type, 'trackbacks' );
        }
    }
}
add_action( 'admin_init', 'disable_comments_post_types_support' );

// 4. Remove comments menu from admin
function disable_comments_admin_menu() {
    remove_menu_page( 'edit-comments.php' );
}
add_action( 'admin_menu', 'disable_comments_admin_menu' );

// 5. Redirect any user trying to access comments page
function disable_comments_admin_menu_redirect() {
    global $pagenow;
    if ( $pagenow === 'edit-comments.php' ) {
        wp_safe_redirect( admin_url() );
        exit;
    }
}
add_action( 'admin_init', 'disable_comments_admin_menu_redirect' );

// 6. Remove comments from admin bar
function disable_comments_admin_bar() {
    if ( is_admin_bar_showing() ) {
        remove_action( 'admin_bar_menu', 'wp_admin_bar_comments_menu', 60 );
    }
}
add_action( 'init', 'disable_comments_admin_bar' );


/**
 * De-register an Events post type
 */
function panpie_remove_post_type() {
    unregister_post_type( 'panpie_event' );
}
add_action( 'init', 'panpie_remove_post_type', 999 );


/**
 * Hide billing address fields on Checkout Block for all countries.
 */
add_filter( 'woocommerce_get_country_locale', function( $locale ) {
    foreach ( $locale as $country_code => $fields ) {
        $locale[ $country_code ]['address_1'] = [
            'required' => false,
            'hidden'   => true,
        ];
        $locale[ $country_code ]['address_2'] = [
            'required' => false,
            'hidden'   => true,
        ];
        $locale[ $country_code ]['city'] = [
            'required' => false,
            'hidden'   => true,
        ];
        $locale[ $country_code ]['postcode'] = [
            'required' => false,
            'hidden'   => true,
        ];
        $locale[ $country_code ]['state'] = [
            'required' => false,
            'hidden'   => true,
        ];
        $locale[ $country_code ]['phone'] = [
            'required' => true,
            'hidden'   => false,
        ];
    }
    return $locale;
});


// 1. Remove the Addresses tab from the My Account navigation menu
function remove_addresses_my_account_tab( $items ) {
    unset( $items['edit-address'] );
    return $items;
}
add_filter( 'woocommerce_account_menu_items', 'remove_addresses_my_account_tab', 999 );

// 2. Remove the Addresses endpoint so it cannot be accessed directly via URL
function remove_addresses_my_account_endpoint() {
    remove_action( 'woocommerce_account_edit-address_endpoint', 'woocommerce_account_edit_address' );
}
add_action( 'init', 'remove_addresses_my_account_endpoint' );

// 3. Redirect users to the Dashboard if they try to access /my-account/edit-address/
function redirect_addresses_endpoint() {
    if ( is_wc_endpoint_url( 'edit-address' ) ) {
        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }
}
add_action( 'template_redirect', 'redirect_addresses_endpoint' );


// ----------------------------------------------------------------------------------------------------------------



add_action( 'wp_enqueue_scripts', 'my_child_remove_styles', 100 );
function my_child_remove_styles() {
    wp_dequeue_style( 'wp-emoji-styles' );
    wp_dequeue_style( 'classic-theme-styles' );
    wp_dequeue_style( 'global-styles' );
}

/**
 * Header account dropdown: [wqms_account_menu]
 *
 * - Guests: Login / Register.
 * - Customers: My Account links.
 * - Store Owners: My Store + Store Customers first; Downloads / Payment methods dropped.
 * - Administrators: normal customer links (they already have wp-admin).
 */
function wqms_account_menu_shortcode() {

    if ( ! function_exists( 'wc_get_page_permalink' ) ) {
        return '';
    }

    $account_url  = wc_get_page_permalink( 'myaccount' );
    $is_logged_in = is_user_logged_in();
    $user         = wp_get_current_user();

    /*
     * Store-owner detection.
     *
     * Primary check: capability-based (works even if the capability is
     * granted outside the role, e.g. by a membership plugin).
     * Fallback: also accept the wqms_store_owner role in case the
     * capability is removed but the role persists.
     *
     * Admins (manage_woocommerce) are explicitly excluded so they see
     * the customer menu, not the store-owner menu.
     */
    $is_owner = false;
    if ( $is_logged_in && ! current_user_can( 'manage_woocommerce' ) ) {
        $is_owner = current_user_can( 'wqms_manage_own_store' )
            || ( method_exists( $user, 'has_role' ) && $user->has_role( 'wqms_store_owner' ) );
    }

    // Build items array.
    $items = array();

    if ( $is_logged_in ) {

        if ( $is_owner ) {

            /*
             * STORE OWNER MENU
             * Store → Orders → Customers → Profile → Logout
             * (Logout gets a divider above it via the loop below.)
             */

            $items['store-dashboard'] = array(
                'label' => __( 'Store', 'woocommerce-square-multi-store' ),
                'sub'   => __( 'Manage your store', 'woocommerce-square-multi-store' ),
                'url'   => admin_url( 'admin.php?page=wqms-store-products' ),
                'icon'  => 'store',
            );

            $items['orders'] = array(
                'label' => __( 'Orders', 'woocommerce-square-multi-store' ),
                'sub'   => __( 'Track your orders', 'woocommerce-square-multi-store' ),
                'url'   => wqms_get_owner_orders_url(),
                'icon'  => 'orders',
            );

            $items['store-customers'] = array(
                'label' => __( 'Customers', 'woocommerce-square-multi-store' ),
                'sub'   => __( 'View your customers', 'woocommerce-square-multi-store' ),
                'url'   => admin_url( 'admin.php?page=wqms-store-customers' ),
                'icon'  => 'customers',
            );

            $items['profile'] = array(
                'label' => __( 'Profile', 'woocommerce-square-multi-store' ),
                'sub'   => __( 'View your profile', 'woocommerce-square-multi-store' ),
                'url'   => admin_url( 'profile.php' ),
                'icon'  => 'user',
            );

        } else {

            /*
             * CUSTOMER MENU (unchanged)
             * My Account → Orders → Logout
             */

            $items['dashboard'] = array(
                'label' => __( 'My Account', 'woocommerce' ),
                'sub'   => __( 'View your profile', 'woocommerce' ),
                'url'   => $account_url,
                'icon'  => 'user',
            );

            $items['orders'] = array(
                'label' => __( 'Orders', 'woocommerce' ),
                'sub'   => __( 'Track your orders', 'woocommerce' ),
                'url'   => wc_get_endpoint_url( 'orders', '', $account_url ),
                'icon'  => 'orders',
            );
        }

        // Logout is appended last for both roles, with a divider above it.
        $items['customer-logout'] = array(
            'label' => __( 'Log out', 'woocommerce-square-multi-store' ),
            'sub'   => __( 'Sign out from your account', 'woocommerce-square-multi-store' ),
            'url'   => wc_logout_url( home_url() ),
            'icon'  => 'logout',
            'class' => 'wqms-account__item--logout',
        );

    } else {

        /*
         * LOGGED-OUT MENU (unchanged)
         */

        $items['login'] = array(
            'label' => __( 'Login', 'woocommerce' ),
            'sub'   => __( 'Sign in to your account', 'woocommerce' ),
            'url'   => $account_url,
            'icon'  => 'login',
        );

        $items['register'] = array(
            'label' => __( 'Register', 'woocommerce' ),
            'sub'   => __( 'Create a new account', 'woocommerce' ),
            'url'   => add_query_arg( 'action', 'register', $account_url ),
            'icon'  => 'register',
        );
    }

    /**
     * Filter the account menu items.
     *
     * @param array    $items     Menu items keyed by slug.
     * @param WP_User  $user      Current user object.
     * @param bool     $is_owner  Whether the user is a store owner.
     */
    $items = apply_filters( 'wqms_account_menu_items', $items, $user, $is_owner );

    // --- Trigger: avatar initial and display name ---
    $initial      = '';
    $display_name = __( 'Login / Signup', 'woocommerce' );

    if ( $is_logged_in ) {
        $first_name   = $user->first_name ? $user->first_name : $user->display_name;
        $display_name = $first_name;

        $initial = mb_substr( $first_name, 0, 1 );
        if ( '' === $initial ) {
            $initial = mb_substr( $user->user_login, 0, 1 );
        }
        $initial = strtoupper( $initial );
    }

    static $instance = 0;
    $instance++;
    $menu_id = 'wqms-account-menu-' . $instance;

    // Inline SVG icon map (unchanged).
    $icons = array(
        'customers' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"> <rect width="24" height="24" fill="#ffffff00"/> <path fill-rule="evenodd" clip-rule="evenodd" d="M5 9.5C5 7.01472 7.01472 5 9.5 5C11.9853 5 14 7.01472 14 9.5C14 11.9853 11.9853 14 9.5 14C7.01472 14 5 11.9853 5 9.5Z" fill="#323232"/> <path d="M14.3675 12.0632C14.322 12.1494 14.3413 12.2569 14.4196 12.3149C15.0012 12.7454 15.7209 13 16.5 13C18.433 13 20 11.433 20 9.5C20 7.567 18.433 6 16.5 6C15.7209 6 15.0012 6.2546 14.4196 6.68513C14.3413 6.74313 14.322 6.85058 14.3675 6.93679C14.7714 7.70219 15 8.5744 15 9.5C15 10.4256 14.7714 11.2978 14.3675 12.0632Z" fill="#323232"/> <path fill-rule="evenodd" clip-rule="evenodd" d="M4.64115 15.6993C5.87351 15.1644 7.49045 15 9.49995 15C11.5112 15 13.1293 15.1647 14.3621 15.7008C15.705 16.2847 16.5212 17.2793 16.949 18.6836C17.1495 19.3418 16.6551 20 15.9738 20H3.02801C2.34589 20 1.85045 19.3408 2.05157 18.6814C2.47994 17.2769 3.29738 16.2826 4.64115 15.6993Z" fill="#323232"/> <path d="M14.8185 14.0364C14.4045 14.0621 14.3802 14.6183 14.7606 14.7837V14.7837C15.803 15.237 16.5879 15.9043 17.1508 16.756C17.6127 17.4549 18.33 18 19.1677 18H20.9483C21.6555 18 22.1715 17.2973 21.9227 16.6108C21.9084 16.5713 21.8935 16.5321 21.8781 16.4932C21.5357 15.6286 20.9488 14.9921 20.0798 14.5864C19.2639 14.2055 18.2425 14.0483 17.0392 14.0008L17.0194 14H16.9997C16.2909 14 15.5506 13.9909 14.8185 14.0364Z" fill="#323232"/> </svg>',
        'user'     => '<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"> <path d="M8 7C9.65685 7 11 5.65685 11 4C11 2.34315 9.65685 1 8 1C6.34315 1 5 2.34315 5 4C5 5.65685 6.34315 7 8 7Z" fill="#000000"/> <path d="M14 12C14 10.3431 12.6569 9 11 9H5C3.34315 9 2 10.3431 2 12V15H14V12Z" fill="#000000"/> </svg>',
        'orders'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>',
        'store'    => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>',
        'logout'   => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',
        'login'    => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>',
        'register' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>',
    );

    ob_start();
    ?>
    <div class="wqms-account<?php echo $is_logged_in ? ' is-logged-in' : ''; ?>" data-wqms-account data-logged-in="<?php echo $is_logged_in ? '1' : '0'; ?>">
        <button type="button" class="wqms-account__toggle" aria-expanded="false" aria-haspopup="true" aria-controls="<?php echo esc_attr( $menu_id ); ?>">
            <span class="wqms-account__avatar" aria-hidden="true">
                <svg class="wqms-account__user-icon" width="18" height="18" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"> <path d="M8 7C9.65685 7 11 5.65685 11 4C11 2.34315 9.65685 1 8 1C6.34315 1 5 2.34315 5 4C5 5.65685 6.34315 7 8 7Z" fill="#fff"/> <path d="M14 12C14 10.3431 12.6569 9 11 9H5C3.34315 9 2 10.3431 2 12V15H14V12Z" fill="#fff"/> </svg>
                <?php if ( $is_logged_in && $initial ) : ?>
                    <span class="wqms-account__initial"><?php echo esc_html( $initial ); ?></span>
                <?php endif; ?>
            </span>
            <span class="wqms-account__label"><?php echo esc_html( $display_name ); ?></span>
            <svg class="wqms-account__chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4a4a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
        </button>

        <div class="wqms-account__dropdown" id="<?php echo esc_attr( $menu_id ); ?>">
            <ul class="wqms-account__menu">
                <?php
                foreach ( $items as $key => $item ) :

                    // Divider before Logout.
                    $is_logout = ( 'customer-logout' === $key );
                    if ( $is_logout ) :
                        ?>
                        <li class="wqms-account__divider" role="separator"></li>
                        <?php
                    endif;
                    ?>
                    <li class="wqms-account__item <?php echo esc_attr( isset( $item['class'] ) ? $item['class'] : '' ); ?>">
                        <a href="<?php echo esc_url( $item['url'] ); ?>">
                            <span class="wqms-account__item-icon">
                                <?php
                                $icon_key = isset( $item['icon'] ) ? $item['icon'] : 'user';
                                echo isset( $icons[ $icon_key ] ) ? $icons[ $icon_key ] : $icons['user']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                ?>
                            </span>
                            <span class="wqms-account__item-text">
                                <span class="wqms-account__item-title"><?php echo esc_html( $item['label'] ); ?></span>
                                <?php if ( ! empty( $item['sub'] ) ) : ?>
                                    <span class="wqms-account__item-sub"><?php echo esc_html( $item['sub'] ); ?></span>
                                <?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
    // Compact output so wpautop doesn't inject <br>/<p> between tags.
    return preg_replace( '/>\s+</', '><', trim( ob_get_clean() ) );
}
add_shortcode( 'wqms_account_menu', 'wqms_account_menu_shortcode' );

/**
 * Return the correct admin Orders URL, HPOS-aware.
 *
 * - If WooCommerce's OrderUtil reports HPOS is enabled → wc-orders screen.
 * - Otherwise → legacy post-based orders list.
 *
 * Falls back to wc-orders if the helper is unavailable (modern WC).
 *
 * @return string
 */
function wqms_get_owner_orders_url() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
        if ( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
            return admin_url( 'admin.php?page=wc-orders' );
        }
        return admin_url( 'edit.php?post_type=shop_order' );
    }

    // Helper missing (very old WC) — assume legacy post-based orders.
    return admin_url( 'edit.php?post_type=shop_order' );
}


// ----------------------------------------------------------------------------------------------------------------
// Body classes: login page + lost-password / reset-password endpoint
// ----------------------------------------------------------------------------------------------------------------

add_filter( 'body_class', function ( $classes ) {
    if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
        // Applied to all logged-out my-account pages (main login, lost-password, etc.)
        // Hides sidebar, entry-banner, and enforces full-width content.
        $classes[] = 'manoush-login-page';
    }
    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) && ! is_user_logged_in() ) {
        // A pay link opened while logged out shows the same sign-in screen as My Account.
        $classes[] = 'manoush-login-page';
    }
    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) && ! is_user_logged_in() ) {
        // After paying, a known customer who is not signed in gets the same sign-in screen.
        $classes[] = 'manoush-login-page';
    }
    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
        // Scopes the reset-password form styling without touching the split layout.
        $classes[] = 'manoush-lost-password-page';
    }
    return $classes;
} );

// After signing in from a pay link (or the Order received page), go back there instead of My Account.
// The sign-in runs over AJAX (or a normal form post) from the pay page, so the referer is the pay URL.
add_filter( 'woocommerce_login_redirect', function ( $redirect ) {
    $referer = wp_get_referer();

    if ( $referer && false !== strpos( $referer, '/order-pay/' ) && false !== strpos( $referer, 'pay_for_order' ) ) {
        return $referer;
    }

    // Signed in from the Order received page: go back to that order.
    if ( $referer && false !== strpos( $referer, '/order-received/' ) ) {
        return $referer;
    }

    return $redirect;
}, 20 );

// ----------------------------------------------------------------------------------------------------------------
// Split-screen layout wrapper — WQMS 1.1.10+ hook approach.
//
// Execution order on the logged-out My Account page:
//   woocommerce_before_customer_login_form, priority  1  → theme opens wrapper + heading
//   woocommerce_before_customer_login_form, priority 10  → WQMS outputs .wqms-auth
//   woocommerce_after_customer_login_form,  priority 100 → theme closes wrapper + right image
//
// The form-login.php template override fires both actions; this file handles
// the open/close via hooks so no HTML is hard-coded in the template.
// ----------------------------------------------------------------------------------------------------------------

add_action( 'woocommerce_before_customer_login_form', 'manoush_login_wrap_open', 1 );
function manoush_login_wrap_open() {
    $login_image_id  = get_theme_mod( 'manoush_login_image', '' );
    $login_image_url = $login_image_id ? wp_get_attachment_image_url( (int) $login_image_id, 'full' ) : '';
    $login_subtitle  = get_theme_mod( 'manoush_login_subtitle', __( 'Your Manoush &amp; Co. account.', 'panpie' ) );
    $has_image       = ! empty( $login_image_url );
    ?>
    <div class="manoush-login-wrap<?php echo $has_image ? ' has-image' : ''; ?>">
        <div class="manoush-login__left">
            <div class="manoush-login__inner">
                <h1 class="manoush-login__heading"><?php esc_html_e( 'Your account.', 'panpie' ); ?></h1>
                <?php if ( $login_subtitle ) : ?>
                    <p class="manoush-login__sub"><?php echo esc_html( $login_subtitle ); ?></p>
                <?php endif; ?>
    <?php
    // WQMS auth form renders here at default priority (10).
}

add_action( 'woocommerce_after_customer_login_form', 'manoush_login_wrap_close', 100 );
function manoush_login_wrap_close() {
    $login_image_id  = get_theme_mod( 'manoush_login_image', '' );
    $login_image_url = $login_image_id ? wp_get_attachment_image_url( (int) $login_image_id, 'full' ) : '';
    ?>
            </div><!-- /.manoush-login__inner -->
        </div><!-- /.manoush-login__left -->
        <?php if ( $login_image_url ) : ?>
        <div class="manoush-login__right"
             style="background-image:url('<?php echo esc_url( $login_image_url ); ?>');"
             role="img"
             aria-hidden="true"></div>
        <?php endif; ?>
    </div><!-- /.manoush-login-wrap -->
    <?php
}

// ----------------------------------------------------------------------------------------------------------------
// Customizer: Login Page + Disclaimers
// ----------------------------------------------------------------------------------------------------------------

add_action( 'customize_register', 'manoush_register_login_page_customizer' );
function manoush_register_login_page_customizer( $wp_customize ) {

    $wp_customize->add_section( 'manoush_login_page', array(
        'title'    => __( 'Login Page', 'panpie' ),
        'priority' => 199,
    ) );

    $wp_customize->add_setting( 'manoush_login_image', array(
        'default'           => '',
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ) );

    $wp_customize->add_control(
        new WP_Customize_Media_Control( $wp_customize, 'manoush_login_image', array(
            'label'       => __( 'Right-Side Image', 'panpie' ),
            'description' => __( 'Full-height image displayed beside the login/register form.', 'panpie' ),
            'section'     => 'manoush_login_page',
            'mime_type'   => 'image',
        ) )
    );

    $wp_customize->add_setting( 'manoush_login_subtitle', array(
        'default'           => __( 'Good food, shared locally.', 'panpie' ),
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ) );

    $wp_customize->add_control( 'manoush_login_subtitle', array(
        'label'   => __( 'Subtitle Text', 'panpie' ),
        'section' => 'manoush_login_page',
        'type'    => 'text',
    ) );
}

add_action( 'customize_register', 'manoush_register_disclaimer_customizer' );
function manoush_register_disclaimer_customizer( $wp_customize ) {

    $wp_customize->add_section( 'manoush_disclaimers', array(
        'title'    => __( 'Disclaimers', 'panpie' ),
        'priority' => 200,
    ) );

    $wp_customize->add_setting( 'manoush_login_disclaimer', array(
        'default'           => '',
        'sanitize_callback' => 'wp_kses_post',
        'transport'         => 'refresh',
    ) );

    $wp_customize->add_control( 'manoush_login_disclaimer', array(
        'label'       => __( 'Login Page Disclaimer', 'panpie' ),
        'description' => __( 'Shown below the login form fields.', 'panpie' ),
        'section'     => 'manoush_disclaimers',
        'type'        => 'textarea',
    ) );

    $wp_customize->add_setting( 'manoush_checkout_disclaimer', array(
        'default'           => '',
        'sanitize_callback' => 'wp_kses_post',
        'transport'         => 'refresh',
    ) );

    $wp_customize->add_control( 'manoush_checkout_disclaimer', array(
        'label'       => __( 'Checkout Page Disclaimer', 'panpie' ),
        'description' => __( 'Shown above the Place Order button.', 'panpie' ),
        'section'     => 'manoush_disclaimers',
        'type'        => 'textarea',
    ) );
}

add_action( 'woocommerce_login_form_end', 'manoush_display_login_disclaimer' );
function manoush_display_login_disclaimer() {
    $text = get_theme_mod( 'manoush_login_disclaimer', '' );
    if ( ! $text ) {
        return;
    }
    echo '<p class="manoush-disclaimer manoush-disclaimer--login">' . wp_kses_post( $text ) . '</p>';
}

add_action( 'woocommerce_review_order_before_submit', 'manoush_display_checkout_disclaimer' );
function manoush_display_checkout_disclaimer() {
    $text = get_theme_mod( 'manoush_checkout_disclaimer', '' );
    if ( ! $text ) {
        return;
    }
    echo '<p class="manoush-disclaimer manoush-disclaimer--checkout">' . wp_kses_post( $text ) . '</p>';
}

add_action( 'woocommerce_single_product_summary', 'wqms_product_disclaimer', 29 );
function wqms_product_disclaimer() {
    // Only on single product pages.
    if ( ! is_product() ) {
        return;
    }

    global $product;
    $description = ( $product instanceof WC_Product ) ? $product->get_description() : '';

    if(!empty($description)){
        echo '<p class="wqms-product-ingredients">'
            . '<strong>' . esc_html__( 'Ingredients:', 'woocommerce' ) . '</strong> '
            . wp_kses_post( $description )
            . '</p>';
    }

    echo '<p class="wqms-product-disclaimer">'
        . __( '<strong>Allergen Disclaimer:</strong> Our kitchen handles wheat, dairy, sesame, soy, egg, shellfish and tree nuts. Despite taking precautions, cross-contamination may occur. Please notify our team of any allergies or dietary requirements before ordering.', 'woocommerce' )
        . '</p>';
}

add_action( 'woocommerce_proceed_to_checkout', 'wqms_cart_disclaimer', 5 );
function wqms_cart_disclaimer() {
    // Only on the cart page.
    if ( ! is_cart() ) {
        return;
    }

    echo '<p class="wqms-cart-disclaimer">'
        . __( '<strong>Allergen Disclaimer:</strong> Our kitchen handles wheat, dairy, sesame, soy, egg, shellfish and tree nuts. Despite taking precautions, cross-contamination may occur. Please notify our team of any allergies or dietary requirements before ordering.', 'woocommerce' )
        . '</p>';
}

/**
 * Catering disclaimer popup — shown on the Catering page only.
 * Reappears on every page load / reload.
 */
add_action( 'wp_footer', 'wqms_catering_popup_markup' );
function wqms_catering_popup_markup() {

    // Only on the Catering page (by slug).
    if ( ! is_page( 'catering' ) ) {
        return;
    }
    ?>
    <style>
        .wqms-catering {font-size: 13px; line-height: 1.5;} #wqms-catering {position: fixed; left: 20px; bottom: 20px; max-width: 340px; background: #F5F1E8; color: #2b2b2b; border: 1px solid #e2dccd; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); padding: 14px 36px 14px 16px; z-index: 9999; transition: opacity .2s ease, transform .2s ease;} .wqms-catering.is-hidden {opacity: 0; transform: translateY(10px); pointer-events: none;} .wqms-catering__close {position: absolute; top: 6px; right: 8px; width: 24px; height: 24px; border: 0; background: transparent; color: #666; font-size: 18px; line-height: 1; cursor: pointer; border-radius: 50%;padding: 0;} .wqms-catering__close:hover {background: rgba(0,0,0,0.05); color: #000;} .wqms-catering__title {font-weight: 600; margin: 0 0 6px; font-size: 13px; letter-spacing: .01em;} .wqms-catering__text {margin: 0 0 8px; color: #4a4a4a;} .wqms-catering__text:last-child {margin-bottom: 0;} @media (max-width: 600px) {#wqms-catering {left: 12px; right: 12px; bottom: 12px; max-width: none; border-radius: 10px; padding: 12px 34px 12px 14px; font-size: 12.5px;}}
    </style>

    <div id="wqms-catering" class="wqms-catering is-hidden" role="note" aria-live="polite">
        <button type="button" class="wqms-catering__close" aria-label="<?php echo esc_attr__( 'Dismiss', 'woocommerce' ); ?>">&times;</button>
        <p class="wqms-catering__title"><?php echo esc_html__( 'Catering Disclaimer', 'woocommerce' ); ?></p>
        <p class="wqms-catering__text">
            <?php echo esc_html__( 'All catering orders require approval from the store site. Please call the store site ahead of time for your catering needs.', 'woocommerce' ); ?>
        </p>
        <p class="wqms-catering__text">
            <?php echo esc_html__( 'For catering orders over $300, a minimum 25% holding deposit is required, which is used towards the final bill.', 'woocommerce' ); ?>
        </p>
    </div>

    <script>
        (function () {
            function boot() {
                var el = document.getElementById("wqms-catering");
                if (!el) { return; }
                el.classList.remove("is-hidden");
                var btn = el.querySelector(".wqms-catering__close");
                if (btn) {
                    btn.addEventListener("click", function () {
                        el.classList.add("is-hidden");
                        setTimeout(function () { el.remove(); }, 220);
                    });
                }
            }
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", boot);
            } else {
                boot();
            }
        })();
    </script>
    <?php
}


/**
 * Floating Call Now + Email buttons — shown on the Contact page only.
 */
add_action( 'wp_footer', 'wqms_contact_float_buttons' );
function wqms_contact_float_buttons() {

    // Only on the Contact page (by slug).
    if ( ! is_page( 'contact' ) ) {
        return;
    }

    // Customizer > General > Phone / Email (same settings the parent theme reads as PanpieTheme::$options['phone'|'email']).
    $phone = trim( (string) get_theme_mod( 'phone', '' ) );
    $email = trim( (string) get_theme_mod( 'email', '' ) );

    $tel_link   = 'tel:' . preg_replace( '/[^0-9\+]/', '', $phone );
    $mail_link  = 'mailto:' . antispambot( $email );
    ?>
    <style>
        .wqms-contact-float {position: fixed; left: 20px; bottom: 20px; display: flex; flex-direction: column; gap: 12px; z-index: 9999;} .wqms-contact-float__btn {display: inline-flex; align-items: center; gap: 10px; padding: 12px 18px; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; box-shadow: 0 8px 20px rgba(0,0,0,0.12); transition: transform .15s ease, box-shadow .15s ease, background .15s ease; white-space: nowrap; font-family: "Barlow", Sans-serif; line-height: 1.2em;} .wqms-contact-float__btn:hover {transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0,0,0,0.18);} .wqms-contact-float__btn--call {background: #556B2F; /* dark olive */ color: #ffffff;} .wqms-contact-float__btn--call:hover {background: #4a5d29; color: #ffffff;} .wqms-contact-float__btn--email {background: #F5F1E8; /* cream */ color: #2b2b2b; border: 1px solid #e2dccd;} .wqms-contact-float__btn--email:hover {background: #ffffff;} .wqms-contact-float__btn svg {width: 18px; height: 18px; flex-shrink: 0;} @media (max-width: 600px) {.wqms-contact-float {right: 12px; bottom: 12px; gap: 10px;} .wqms-contact-float__btn {padding: 10px 14px; font-size: 13px;}}
    </style>

    <div class="wqms-contact-float" role="group" aria-label="<?php echo esc_attr__( 'Quick contact', 'woocommerce' ); ?>">

        <a class="wqms-contact-float__btn wqms-contact-float__btn--call"
           href="<?php echo esc_url( $tel_link ); ?>"
           aria-label="<?php echo esc_attr__( 'Call now', 'woocommerce' ); ?>">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"> <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/> </svg>
            <span><?php echo esc_html__( 'Call Now', 'woocommerce' ); ?></span>
        </a>

        <a class="wqms-contact-float__btn wqms-contact-float__btn--email"
           href="<?php echo esc_url( $mail_link ); ?>"
           aria-label="<?php echo esc_attr__( 'Email Us', 'woocommerce' ); ?>">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"> <rect x="3" y="5" width="18" height="14" rx="2" ry="2"/> <polyline points="3 7 12 13 21 7"/> </svg>
            <span><?php echo esc_html__( 'Email Us', 'woocommerce' ); ?></span>
        </a>

    </div>
    <?php
}

/**
 * Remove unwanted custom post types from parent theme
 */
function remove_unwanted_parent_post_types() {
    // Replace these with your actual post type slugs
    unregister_post_type( 'panpie_team' );
    unregister_post_type( 'panpie_gallery' );
}
// Priority 100 ensures it runs AFTER the parent theme has registered them
add_action( 'init', 'remove_unwanted_parent_post_types', 100 ); 

// ---------------------------------------------------------------------------------------------------------- Dev Dependicies
include_once 'dev-dependencies.php';
// include_once 'wc-json-product-importer.php';

// ---------------------------------------------------------------------------------------------------------- Hide Catering category from normal ordering
/**
 * The Catering category (term 107) is for catering orders only. Keep it out of
 * the Menu page category tabs and the "Today's Best Deals" product widget.
 */
function manoush_catering_term_id() {
    return 107;
}

add_filter( 'woocommerce_products_widget_query_args', 'manoush_exclude_catering_from_widget' );
function manoush_exclude_catering_from_widget( $args ) {
    $args['tax_query']   = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array();
    $args['tax_query'][] = array(
        'taxonomy'         => 'product_cat',
        'field'            => 'term_id',
        'terms'            => array( manoush_catering_term_id() ),
        'operator'         => 'NOT IN',
        'include_children' => true,
    );
    return $args;
}

// The sidebar widgets may be the Top Rated / Recently Viewed variants as well as the Products one.
add_filter( 'woocommerce_top_rated_products_widget_args', 'manoush_exclude_catering_from_widget' );
add_filter( 'woocommerce_recently_viewed_products_widget_query_args', 'manoush_exclude_catering_from_widget' );

// Sidebar "Categories" widget (list and dropdown): drop Catering and its subcategories.
add_filter( 'woocommerce_product_categories_widget_args', 'manoush_exclude_catering_from_cat_widget' );
add_filter( 'woocommerce_product_categories_widget_dropdown_args', 'manoush_exclude_catering_from_cat_widget' );
function manoush_exclude_catering_from_cat_widget( $args ) {
    $args['exclude_tree'] = manoush_catering_term_id();
    return $args;
}

// Cart page: +/- buttons update the cart automatically (no "Update cart" click).
// Delegated on document so it keeps working after WooCommerce replaces the cart form via AJAX,
// and it stops the parent theme's own (element-bound, then lost) +/- handlers to avoid double counting.
add_action( 'wp_footer', 'manoush_cart_qty_autoupdate', 50 );
function manoush_cart_qty_autoupdate() {
    if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
        return;
    }
    ?>
    <script>
    (function () {
        var $ = window.jQuery;
        if (!$) { return; }
        var timer = null, busy = false, quiet = false, DELAY = 600;
        var BTN = ".woocommerce-cart-form .quantity .plus, .woocommerce-cart-form .quantity .minus";

        function setButtons(disabled) {
            document.querySelectorAll(BTN).forEach(function (b) { b.disabled = disabled; });
        }

        // Keep the page where it is after an automatic update (WooCommerce scrolls to the notice).
        function patchScroll() {
            if ($.scroll_to_notices && !$.scroll_to_notices.__manoush) {
                var orig = $.scroll_to_notices;
                $.scroll_to_notices = function () {
                    if (quiet) { return; }
                    return orig.apply(this, arguments);
                };
                $.scroll_to_notices.__manoush = true;
            }
        }

        function submitUpdate() {
            timer = null;
            var form = document.querySelector(".woocommerce-cart-form");
            var btn = form && form.querySelector('[name="update_cart"]');
            if (!btn || form.classList.contains("processing")) { return; }
            busy = true;
            quiet = true;
            patchScroll();
            setButtons(true);
            btn.disabled = false;
            btn.click(); // WooCommerce's own AJAX cart update.
        }

        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(submitUpdate, DELAY);
        }

        // Release once the AJAX update has finished (the form is replaced, so buttons are fresh).
        $(document).ajaxComplete(function () {
            var form = document.querySelector(".woocommerce-cart-form");
            if (busy && !(form && form.classList.contains("processing"))) {
                busy = false;
                quiet = false;
                setButtons(false);
            }
        });

        document.addEventListener("click", function (e) {
            var b = e.target.closest && e.target.closest(BTN);
            if (!b) { return; }
            e.preventDefault();
            e.stopPropagation();
            if (busy || b.disabled) { return; }
            var input = b.parentNode.querySelector("input.qty");
            if (!input) { return; }
            var step = parseFloat(input.step) || 1;
            var min = parseFloat(input.min);
            var max = parseFloat(input.max);
            var floor = isNaN(min) || min < 1 ? 1 : min;
            var old = parseFloat(input.value) || floor;
            var val = b.classList.contains("plus") ? old + step : old - step;
            if (val < floor) { val = floor; }
            if (!isNaN(max) && max > 0 && val > max) { val = max; }
            if (val === old) { return; }
            input.value = val;
            schedule();
        }, true);

        // Typing a quantity directly also updates automatically.
        document.addEventListener("change", function (e) {
            if (!busy && e.target.matches && e.target.matches(".woocommerce-cart-form input.qty")) {
                schedule();
            }
        });
    })();
    </script>
    <?php
}
