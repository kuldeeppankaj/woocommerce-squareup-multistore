<?php
/**
 * Manoush & Co — Order Received (thank-you) page helpers.
 *
 * Supports woocommerce/checkout/thankyou.php in this child theme:
 *   - which orders get the custom layout
 *   - the status text (by WooCommerce order status; there is no timer or estimate)
 *   - the 4-step progress bar state
 *   - the icons and asset enqueue
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Whether this order gets the custom layout.
 *
 * Only pickup orders (they carry a store id) in a status the 4-step bar can
 * describe. Everything else (failed, cancelled, refunded, non-pickup orders)
 * keeps WooCommerce's default thank-you markup.
 *
 * @param WC_Order $order Order.
 * @return bool
 */
function manoush_ty_use_custom_layout( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return false;
    }

    if ( '' === (string) $order->get_meta( '_wqms_store_id' ) ) {
        return false;
    }

    return $order->has_status( array( 'pending', 'on-hold', 'processing', 'prepared', 'completed' ) );
}

/**
 * The status text for an order, by its WooCommerce status.
 *
 * @param WC_Order $order Order.
 * @return array { eyebrow, headline, message }
 */
function manoush_ty_status_copy( $order ) {
    // A catering order that still owes its balance says so (empty for every other order).
    $cat = function_exists( 'manoush_cat_status_sentence' ) ? manoush_cat_status_sentence( $order ) : '';

    if ( $order->has_status( 'completed' ) ) {
        return array(
            'eyebrow'  => __( 'Status', 'panpie' ),
            'headline' => __( 'Picked up', 'panpie' ),
            'message'  => __( 'Thanks for ordering with us. Enjoy!', 'panpie' ),
        );
    }

    if ( $order->has_status( 'prepared' ) ) {
        return array(
            'eyebrow'  => __( 'Status', 'panpie' ),
            'headline' => __( 'Ready for pickup', 'panpie' ),
            'message'  => '' !== $cat ? $cat : __( 'Your order is ready. Please collect it from the store.', 'panpie' ),
        );
    }

    if ( $order->has_status( 'processing' ) ) {
        // A catering order the store has not started yet is "Order received", then "Preparing" once it is In progress.
        if ( function_exists( 'manoush_cat_awaiting_store' ) && manoush_cat_awaiting_store( $order ) ) {
            return array(
                'eyebrow'  => __( 'Status', 'panpie' ),
                'headline' => __( 'Order received', 'panpie' ),
                'message'  => '' !== $cat ? $cat : __( "We've received your order. The store will start preparing it soon.", 'panpie' ),
            );
        }

        return array(
            'eyebrow'  => __( 'Status', 'panpie' ),
            'headline' => __( 'Preparing', 'panpie' ),
            'message'  => '' !== $cat ? $cat : __( "We've received your order and it's being prepared.", 'panpie' ),
        );
    }

    return array(
        'eyebrow'  => __( 'Status', 'panpie' ),
        'headline' => __( 'Awaiting confirmation', 'panpie' ),
        'message'  => __( "We'll start preparing your order as soon as payment is confirmed.", 'panpie' ),
    );
}

/**
 * The line under the page title, by status. A catering order that still owes its balance says so.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function manoush_ty_subtitle( $order ) {
    $cat = function_exists( 'manoush_cat_status_sentence' ) ? manoush_cat_status_sentence( $order ) : '';

    if ( $order->has_status( 'completed' ) ) {
        return __( "Thanks for ordering with us. We'd love to hear how it was.", 'panpie' );
    }

    if ( $order->has_status( 'prepared' ) ) {
        return '' !== $cat ? $cat : __( 'Your order is ready for pickup.', 'panpie' );
    }

    if ( $order->has_status( 'processing' ) ) {
        if ( function_exists( 'manoush_cat_awaiting_store' ) && manoush_cat_awaiting_store( $order ) ) {
            return '' !== $cat ? $cat : __( "We've received your order. The store will start preparing it soon.", 'panpie' );
        }

        return '' !== $cat ? $cat : __( "We've received your order and it's being prepared.", 'panpie' );
    }

    return __( "We've received your order and are confirming your payment.", 'panpie' );
}

/**
 * The page heading, by the same stages as the progress bar.
 *
 * - waiting for payment (pending / on-hold):  "Thanks, we are confirming your order!"
 * - received, the store has not started yet:  "Thanks, your order has been received!"
 * - preparing:                                "Thanks, your order is being prepared!"
 * - ready for pickup:                         "Your order is ready for pickup!"
 * - completed (picked up):                    "Thank you, your order has been delivered!"
 *
 * @param WC_Order $order Order.
 * @return string
 */
function manoush_ty_title( $order ) {
    if ( $order->has_status( 'completed' ) ) {
        $title = __( 'Thank you, your order has been delivered!', 'panpie' );
    } elseif ( $order->has_status( 'prepared' ) ) {
        $title = __( 'Your order is ready for pickup!', 'panpie' );
    } elseif ( $order->has_status( 'processing' ) ) {
        $title = ( function_exists( 'manoush_cat_awaiting_store' ) && manoush_cat_awaiting_store( $order ) )
            ? __( 'Thanks, your order has been received!', 'panpie' )
            : __( 'Thanks, your order is being prepared!', 'panpie' );
    } else {
        $title = __( 'Thanks, we are confirming your order!', 'panpie' );
    }

    /**
     * The page heading of the thank-you page.
     *
     * @param string   $title Heading for the order's stage.
     * @param WC_Order $order Order.
     */
    return (string) apply_filters( 'manoush_ty_title', $title, $order );
}

/**
 * Steps for the progress bar, each with a state of done / current / todo.
 *
 * @param WC_Order $order Order.
 * @return array
 */
function manoush_ty_get_steps( $order ) {
    $steps = array(
        array( 'label' => __( 'Order received', 'panpie' ), 'icon' => 'check' ),
        array( 'label' => __( 'Preparing', 'panpie' ), 'icon' => 'chef' ),
        array( 'label' => __( 'Ready for pickup', 'panpie' ), 'icon' => 'bag' ),
        array( 'label' => __( 'Completed', 'panpie' ), 'icon' => 'check-outline' ),
    );

    if ( $order->has_status( 'completed' ) ) {
        $current = 4; // everything done.
    } elseif ( $order->has_status( 'prepared' ) ) {
        $current = 2;
    } elseif ( $order->has_status( 'processing' ) ) {
        // A catering order the store has not started yet stays on "Order received".
        $current = function_exists( 'manoush_cat_awaiting_store' ) && manoush_cat_awaiting_store( $order ) ? 0 : 1;
    } else {
        $current = 0; // pending / on-hold.
    }

    foreach ( $steps as $i => $step ) {
        if ( $i < $current ) {
            $steps[ $i ]['state'] = 'done';
        } elseif ( $i === $current ) {
            $steps[ $i ]['state'] = 'current';
        } else {
            $steps[ $i ]['state'] = 'todo';
        }
    }

    return $steps;
}

/**
 * Inline SVG icons (decorative; the surrounding text carries the meaning).
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function manoush_ty_icon( $name ) {
    $open = '<svg class="manoush-icon manoush-icon--' . esc_attr( $name ) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';

    $paths = array(
        'check'         => '<polyline points="5 12.5 10 17.5 19 7.5"/>',
        'check-outline' => '<polyline points="5 12.5 10 17.5 19 7.5"/>',
        'check-circle'  => '<circle cx="12" cy="12" r="9" fill="currentColor" stroke="none"/><polyline points="7.5 12.5 10.7 15.5 16.5 9" stroke="#fff"/>',
        'chef'          => '<path d="M7 14.5a3.5 3.5 0 0 1-.6-6.95A4.5 4.5 0 0 1 12 4.5a4.5 4.5 0 0 1 5.6 3.05A3.5 3.5 0 0 1 17 14.5"/><path d="M7 14.5V19a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-4.5"/><line x1="7" y1="17" x2="17" y2="17"/>',
        'bag'           => '<path d="M6 8h12l1 12H5L6 8z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
        'card'          => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><line x1="2.5" y1="10" x2="21.5" y2="10"/>',
        'user'          => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'phone'         => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail'          => '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/>',
    );

    if ( ! isset( $paths[ $name ] ) ) {
        return '';
    }

    return $open . $paths[ $name ] . '</svg>';
}

/**
 * The order being viewed on the Order Received endpoint, or null.
 *
 * Mirrors WooCommerce: the order is only returned when the key in the URL
 * matches the order's key.
 *
 * @return WC_Order|null
 */
function manoush_ty_get_current_order() {
    if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
        return null;
    }

    $order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
    $key   = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), (string) $key ) ) {
        return null;
    }

    return $order;
}

/**
 * Enqueue the thank-you CSS.
 * Only on the Order Received page, and only for orders using the custom layout.
 */
function manoush_ty_enqueue_assets() {
    $order = manoush_ty_get_current_order();

    if ( ! $order || ! manoush_ty_use_custom_layout( $order ) ) {
        return;
    }

    $dir = get_stylesheet_directory() . '/assets/';
    $uri = get_stylesheet_directory_uri() . '/assets/';

    wp_enqueue_style(
        'manoush-thankyou',
        $uri . 'thankyou.css',
        array( 'panpie-child-style' ),
        filemtime( $dir . 'thankyou.css' )
    );
}
add_action( 'wp_enqueue_scripts', 'manoush_ty_enqueue_assets', 30 );
