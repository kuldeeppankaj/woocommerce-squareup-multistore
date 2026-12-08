<?php
/**
 * Manoush & Co — My Account redesign helpers.
 *
 * Supports the child-theme templates in woocommerce/myaccount/:
 *   my-account.php, navigation.php, dashboard.php, orders.php,
 *   form-edit-account.php
 * and prints the mobile bottom bar + Account drawer.
 *
 * Only affects the logged-in My Account pages. The logged-out login screen
 * is untouched (see form-login.php).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Whether the current request is a logged-in My Account page.
 *
 * @return bool
 */
function manoush_acc_is_page() {
    return function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in();
}

/**
 * Current account endpoint, 'dashboard' for the base My Account URL.
 *
 * @return string
 */
function manoush_acc_current_endpoint() {
    $endpoint = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';

    return $endpoint ? $endpoint : 'dashboard';
}

/**
 * Whether a menu item should show as active. A single order counts as Orders.
 *
 * @param string $endpoint Menu item endpoint.
 * @return bool
 */
function manoush_acc_is_active_item( $endpoint ) {
    $current = manoush_acc_current_endpoint();

    return $endpoint === $current || ( 'orders' === $endpoint && 'view-order' === $current );
}

/**
 * The user's display name for greetings: first + last, else the display name.
 *
 * @param WP_User $user User.
 * @return string
 */
function manoush_acc_user_name( $user ) {
    $name = trim( $user->first_name . ' ' . $user->last_name );

    return '' !== $name ? $name : $user->display_name;
}

/**
 * Hero title, subtitle and breadcrumb label for the current endpoint.
 *
 * @return array { title, subtitle, crumb }
 */
function manoush_acc_page_copy() {
    $endpoint = manoush_acc_current_endpoint();
    $items    = wc_get_account_menu_items();

    $copy = array(
        'dashboard'        => array(
            'title'    => __( 'My Account', 'panpie' ),
            'subtitle' => __( 'Manage your orders, account details and more.', 'panpie' ),
            'crumb'    => '',
        ),
        'orders'           => array(
            'title'    => __( 'My Orders', 'panpie' ),
            'subtitle' => __( 'View your past orders and check their status.', 'panpie' ),
            'crumb'    => __( 'Orders', 'panpie' ),
        ),
        'edit-account'     => array(
            'title'    => __( 'Account Details', 'panpie' ),
            'subtitle' => __( 'Update your personal information and password.', 'panpie' ),
            'crumb'    => __( 'Account Details', 'panpie' ),
        ),
        'view-order'       => array(
            'title'    => __( 'Order Details', 'panpie' ),
            'subtitle' => __( 'View the details and status of your order.', 'panpie' ),
            'crumb'    => __( 'Order Details', 'panpie' ),
        ),
    );

    if ( isset( $copy[ $endpoint ] ) ) {
        $page = $copy[ $endpoint ];
    } else {
        $label = isset( $items[ $endpoint ] ) ? $items[ $endpoint ] : __( 'My Account', 'panpie' );
        $page  = array(
            'title'    => $label,
            'subtitle' => '',
            'crumb'    => $label,
        );
    }

    return apply_filters( 'manoush_account_page_copy', $page, $endpoint );
}

/**
 * Breadcrumb trail: Home > My Account [> Section].
 *
 * @return array List of array( label, url ); url is empty for the current page.
 */
function manoush_acc_breadcrumbs() {
    $account_url = wc_get_page_permalink( 'myaccount' );
    $page        = manoush_acc_page_copy();
    $endpoint    = manoush_acc_current_endpoint();

    $trail = array(
        array( __( 'Home', 'panpie' ), home_url( '/' ) ),
    );

    if ( 'dashboard' === $endpoint ) {
        $trail[] = array( __( 'My Account', 'panpie' ), '' );
        return $trail;
    }

    $trail[] = array( __( 'My Account', 'panpie' ), $account_url );

    if ( 'view-order' === $endpoint ) {
        $trail[] = array( __( 'Orders', 'panpie' ), wc_get_account_endpoint_url( 'orders' ) );
    }

    $trail[] = array( $page['crumb'], '' );

    return $trail;
}

/**
 * Short description for a dashboard card.
 *
 * @param string $endpoint Menu item endpoint.
 * @param string $label    Menu item label.
 * @return string
 */
function manoush_acc_card_description( $endpoint, $label ) {
    $map = array(
        'orders'          => __( 'View your past orders and check their status.', 'panpie' ),
        'edit-account'    => __( 'Update your name, email address and password.', 'panpie' ),
        'customer-logout' => __( 'Sign out from your account safely.', 'panpie' ),
        'downloads'       => __( 'Access your downloads.', 'panpie' ),
        'payment-methods' => __( 'Manage your saved payment methods.', 'panpie' ),
    );

    $text = isset( $map[ $endpoint ] ) ? $map[ $endpoint ] : '';

    return apply_filters( 'manoush_account_card_description', $text, $endpoint, $label );
}

/**
 * Icon name for a menu item.
 *
 * @param string $endpoint Menu item endpoint.
 * @return string
 */
function manoush_acc_item_icon( $endpoint ) {
    $map = array(
        'dashboard'       => 'home',
        'orders'          => 'orders',
        'edit-account'    => 'user',
        'customer-logout' => 'logout',
        'downloads'       => 'download',
        'payment-methods' => 'card',
    );

    if ( isset( $map[ $endpoint ] ) ) {
        return $map[ $endpoint ];
    }

    // The plugin's "Store dashboard" link rides on a custom key.
    return false !== strpos( $endpoint, 'store' ) ? 'store' : 'grid';
}

/**
 * Inline SVG icons (decorative).
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function manoush_acc_icon( $name ) {
    $paths = array(
        'home'         => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/><path d="M10 19.5v-5h4v5"/>',
        'orders'       => '<path d="M6 3h9l4 4v14H6z"/><path d="M14.5 3v4.5H19"/><line x1="9.5" y1="12" x2="15.5" y2="12"/><line x1="9.5" y1="15.5" x2="15.5" y2="15.5"/>',
        'user'         => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'chevron'      => '<polyline points="9 6 15 12 9 18"/>',
        'arrow'        => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="13 6 19 12 13 18"/>',
        'receipt'      => '<path d="M6 3h12v17.5l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5z"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="9" y1="12" x2="13" y2="12"/>',
        'phone'        => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail'         => '<rect x="3" y="5.5" width="18" height="13" rx="2.5"/><polyline points="3.5 7 12 13 20.5 7"/>',
        'close'        => '<line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>',
        'store'        => '<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5 12.5V20h14v-7.5"/>',
        'download'     => '<path d="M12 4v11"/><polyline points="7 11 12 16 17 11"/><line x1="5" y1="20" x2="19" y2="20"/>',
        'card'         => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><line x1="2.5" y1="10" x2="21.5" y2="10"/>',
        'grid'         => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
        'eye'          => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'      => '<path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 4.4-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'clock'        => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/>',
        'clock-filled' => '<circle cx="12" cy="12" r="10" fill="currentColor" stroke="none"/><polyline points="12 7 12 12 15.5 14" stroke="#fff"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10" fill="currentColor" stroke="none"/><polyline points="7.5 12.5 10.7 15.5 16.5 9" stroke="#fff"/>',
    );

    if ( ! isset( $paths[ $name ] ) ) {
        return '';
    }

    return '<svg class="manoush-ico manoush-ico--' . esc_attr( $name ) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * WooCommerce runs every notice through wc_kses_notice(), which strips inline
 * SVG. Allow the plain shapes our icons use so the icon in the "Confirm your
 * email address" card survives.
 *
 * @param array[]|string $allowed Allowed tags.
 * @return array[]|string
 */
function manoush_acc_kses_notice_svg( $allowed ) {
    if ( ! is_array( $allowed ) ) {
        return $allowed;
    }

    $common = array(
        'class'           => true,
        'fill'            => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
    );

    $allowed['svg']      = $common + array(
        'xmlns'       => true,
        'viewbox'     => true,
        'aria-hidden' => true,
        'focusable'   => true,
    );
    $allowed['path']     = $common + array( 'd' => true );
    $allowed['rect']     = $common + array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true );
    $allowed['circle']   = $common + array( 'cx' => true, 'cy' => true, 'r' => true );
    $allowed['line']     = $common + array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true );
    $allowed['polyline'] = $common + array( 'points' => true );

    return $allowed;
}
add_filter( 'woocommerce_kses_notice_allowed_tags', 'manoush_acc_kses_notice_svg' );

/**
 * Status cell for the Orders table: icon and status name.
 *
 * @param WC_Order $order Order.
 * @return string HTML (already escaped).
 */
function manoush_acc_order_status_html( $order ) {
    $status = $order->get_status();
    $label  = wc_get_order_status_name( $status );
    $class  = '';

    // A catering order the store has not started yet reads "Order received".
    if ( function_exists( 'manoush_cat_awaiting_store' ) && manoush_cat_awaiting_store( $order ) ) {
        $label = __( 'Order received', 'panpie' );
    }
    $icon   = 'clock';

    if ( 'processing' === $status ) {
        $class = 'is-active';
        $icon  = 'clock-filled';

    } elseif ( in_array( $status, array( 'prepared', 'completed' ), true ) ) {
        $class = 'is-done';
        $icon  = 'check-circle';
    } elseif ( in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
        $class = 'is-off';
    }

    $html  = '<span class="manoush-status ' . esc_attr( $class ) . '">';
    $html .= manoush_acc_icon( $icon );
    $html .= '<strong>' . esc_html( $label ) . '</strong>';

    return $html . '</span>';
}

/**
 * Body class so the page styles only apply to logged-in account pages.
 *
 * @param array $classes Body classes.
 * @return array
 */
function manoush_acc_body_class( $classes ) {
    if ( manoush_acc_is_page() ) {
        $classes[] = 'manoush-account-page';
    }

    return $classes;
}
add_filter( 'body_class', 'manoush_acc_body_class' );

/**
 * Enqueue the My Account CSS and JS.
 */
function manoush_acc_enqueue_assets() {
    if ( ! manoush_acc_is_page() ) {
        return;
    }

    $dir = get_stylesheet_directory() . '/assets/';
    $uri = get_stylesheet_directory_uri() . '/assets/';

    wp_enqueue_style(
        'manoush-my-account',
        $uri . 'my-account.css',
        array( 'panpie-child-style' ),
        filemtime( $dir . 'my-account.css' )
    );

    wp_add_inline_style(
        'manoush-my-account',
        '.manoush-account::before{background-image:url("' . esc_url_raw( $uri . 'botanical.svg' ) . '");}'
    );

    wp_enqueue_script(
        'manoush-my-account',
        $uri . 'my-account.js',
        array(),
        filemtime( $dir . 'my-account.js' ),
        true
    );

    wp_localize_script(
        'manoush-my-account',
        'manoushAccount',
        array(
            'showPassword' => __( 'Show password', 'panpie' ),
            'hidePassword' => __( 'Hide password', 'panpie' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'manoush_acc_enqueue_assets', 30 );

/**
 * Mobile bottom navigation bar and the full-screen Account drawer.
 * Printed in the footer so no theme container can affect fixed positioning.
 * Hidden on desktop by CSS.
 */
function manoush_acc_mobile_ui() {
    if ( ! manoush_acc_is_page() ) {
        return;
    }

    $user     = wp_get_current_user();
    $endpoint = manoush_acc_current_endpoint();
    $items    = wc_get_account_menu_items();

    $dash_active    = 'dashboard' === $endpoint;
    $orders_active  = in_array( $endpoint, array( 'orders', 'view-order' ), true );
    $account_active = ! $dash_active && ! $orders_active;
    ?>
    <nav class="manoush-tabbar" aria-label="<?php esc_attr_e( 'Account navigation', 'panpie' ); ?>">
        <a class="manoush-tabbar__item<?php echo $dash_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"<?php echo $dash_active ? ' aria-current="page"' : ''; ?>>
            <?php echo manoush_acc_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span><?php esc_html_e( 'Dashboard', 'panpie' ); ?></span>
        </a>
        <a class="manoush-tabbar__item<?php echo $orders_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"<?php echo $orders_active ? ' aria-current="page"' : ''; ?>>
            <?php echo manoush_acc_icon( 'orders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span><?php esc_html_e( 'Orders', 'panpie' ); ?></span>
        </a>
        <a class="manoush-tabbar__item<?php echo $account_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"<?php echo $account_active ? ' aria-current="page"' : ''; ?>>
            <?php echo manoush_acc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span><?php esc_html_e( 'Account', 'panpie' ); ?></span>
        </a>
    </nav>

    <div class="manoush-drawer" id="manoush-drawer" role="dialog" aria-modal="true" aria-labelledby="manoush-drawer-title" aria-hidden="true">
        <div class="manoush-drawer__head">
            <h2 id="manoush-drawer-title"><?php esc_html_e( 'Account', 'panpie' ); ?></h2>
            <button type="button" class="manoush-drawer__close" data-manoush-drawer-close aria-label="<?php esc_attr_e( 'Close', 'panpie' ); ?>">
                <?php echo manoush_acc_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>
        </div>

        <div class="manoush-drawer__user">
            <span class="manoush-drawer__avatar"><?php echo manoush_acc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <div>
                <strong><?php echo esc_html( manoush_acc_user_name( $user ) ); ?></strong>
                <span><?php echo esc_html( $user->user_email ); ?></span>
            </div>
        </div>

        <ul class="manoush-drawer__links">
            <?php foreach ( $items as $item_endpoint => $label ) : ?>
                <li>
                    <a href="<?php echo esc_url( wc_get_account_endpoint_url( $item_endpoint ) ); ?>"<?php echo manoush_acc_is_active_item( $item_endpoint ) ? ' aria-current="page"' : ''; ?>>
                        <?php echo manoush_acc_icon( manoush_acc_item_icon( $item_endpoint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <span><?php echo esc_html( $label ); ?></span>
                        <?php echo manoush_acc_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}
add_action( 'wp_footer', 'manoush_acc_mobile_ui', 20 );
