<?php
/**
 * Product cards (RT Woo Layout, "style5" = home page grid): AJAX add to cart + quantity stepper.
 *
 * - "Add to cart" adds the product without reloading the page.
 * - The quantity stepper only appears once the product is in the cart, and changes the
 *   quantity in the cart (also without a reload). Going down to 0 removes the product
 *   and hides the stepper again.
 *
 * Only simple products use this. Variable, grouped and external products keep the
 * plugin's own button. The card markup lives in elementor-custom/views/woo-layout-3.php
 * (the child-theme override that panpie-core looks for before its own view).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Quantity of every simple (non-variation) product currently in the cart: product id => qty.
 */
function manoush_card_cart_qtys() {
    $qtys = array();

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return $qtys;
    }

    foreach ( WC()->cart->get_cart() as $item ) {
        if ( ! empty( $item['variation_id'] ) ) {
            continue;
        }
        $pid          = (int) $item['product_id'];
        $qtys[ $pid ] = ( isset( $qtys[ $pid ] ) ? $qtys[ $pid ] : 0 ) + (int) $item['quantity'];
    }

    return $qtys;
}

/**
 * Print the "Add to cart" button and (hidden until needed) quantity stepper for a card.
 *
 * @param WC_Product $product Product shown on the card.
 */
function manoush_card_actions( $product ) {
    if ( ! $product instanceof WC_Product ) {
        return;
    }

    // Anything that is not a plain simple product keeps a normal link.
    if ( ! $product->is_type( 'simple' ) ) {
        printf(
            '<div class="mcc-actions"><a class="mcc-add mcc-add--link" href="%s">%s%s</a></div>',
            esc_url( $product->add_to_cart_url() ),
            manoush_card_cart_icon(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            '<span>' . esc_html( $product->add_to_cart_text() ) . '</span>'
        );
        return;
    }

    if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
        echo '<div class="mcc-actions"><span class="mcc-add mcc-add--off">' . esc_html__( 'Out of stock', 'panpie' ) . '</span></div>';
        return;
    }

    manoush_card_cart_enqueue();

    ?>
    <div class="mcc-actions" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
        <button type="button" class="mcc-add" aria-label="<?php esc_attr_e( 'Add to cart', 'panpie' ); ?>" title="<?php esc_attr_e( 'Add to cart', 'panpie' ); ?>">
            <?php echo manoush_card_cart_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <span><?php esc_html_e( 'Add to cart', 'panpie' ); ?></span>
        </button>
        <div class="mcc-qty">
            <button type="button" class="mcc-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'panpie' ); ?>">&minus;</button>
            <input type="number" class="mcc-input" min="1" step="1" inputmode="numeric" value="1" aria-label="<?php esc_attr_e( 'Quantity to add', 'panpie' ); ?>">
            <button type="button" class="mcc-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'panpie' ); ?>">+</button>
        </div>
        <p class="mcc-msg" role="status" aria-live="polite" hidden></p>
    </div>
    <?php
}

function manoush_card_cart_icon() {
    return '<svg class="mcc-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 2h3l2.7 12.4a2 2 0 0 0 2 1.6h9.6a2 2 0 0 0 2-1.5L22 6H5"/><circle cx="9.5" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>';
}

/**
 * Load the card cart script (once per page, only when a card needs it).
 */
function manoush_card_cart_enqueue() {
    static $done = false;
    if ( $done ) {
        return;
    }
    $done = true;

    $file = get_stylesheet_directory() . '/assets/card-cart.js';
    wp_enqueue_script(
        'manoush-card-cart',
        get_stylesheet_directory_uri() . '/assets/card-cart.js',
        array( 'jquery' ),
        file_exists( $file ) ? filemtime( $file ) : null,
        true
    );
    wp_localize_script( 'manoush-card-cart', 'manoushCardCart', array(
        'ajax'  => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'manoush_card_cart' ),
        'i18n'  => array(
            'error' => __( 'Could not update the cart. Please try again.', 'panpie' ),
            'added' => __( 'Added!', 'panpie' ),
        ),
    ) );
}

/**
 * AJAX: add / set quantity / read quantities.
 *
 * POST: op = add | set | qtys, product_id, qty
 */
add_action( 'wp_ajax_manoush_card_cart', 'manoush_card_cart_ajax' );
add_action( 'wp_ajax_nopriv_manoush_card_cart', 'manoush_card_cart_ajax' );

function manoush_card_cart_ajax() {
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'manoush_card_cart' ) ) {
        wp_send_json_error( array( 'message' => __( 'Please refresh the page and try again.', 'panpie' ) ), 403 );
    }

    if ( ! function_exists( 'WC' ) ) {
        wp_send_json_error( array( 'message' => __( 'The shop is not available.', 'panpie' ) ) );
    }
    if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
        wc_load_cart();
    }
    if ( ! WC()->cart ) {
        wp_send_json_error( array( 'message' => __( 'The cart is not available.', 'panpie' ) ) );
    }

    $op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
    $pid = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;

    if ( 'qtys' === $op ) {
        wp_send_json_success( array( 'qtys' => (object) manoush_card_cart_qtys() ) );
    }

    $product = $pid ? wc_get_product( $pid ) : false;
    if ( ! $product || ! $product->is_type( 'simple' ) ) {
        wp_send_json_error( array( 'message' => __( 'This product cannot be changed here.', 'panpie' ) ) );
    }

    $message = '';

    if ( 'add' === $op ) {
        $qty    = max( 1, $qty );
        $passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $pid, $qty );
        $added  = $passed ? WC()->cart->add_to_cart( $pid, $qty ) : false;

        if ( ! $added ) {
            $message = manoush_card_cart_notice_text( __( 'This product could not be added to the cart.', 'panpie' ) );
        }
    } elseif ( 'set' === $op ) {
        $key = '';
        foreach ( WC()->cart->get_cart() as $cart_key => $item ) {
            if ( (int) $item['product_id'] === $pid && empty( $item['variation_id'] ) ) {
                $key = $cart_key;
                break;
            }
        }

        if ( '' === $key ) {
            // Not in the cart (for example it was removed elsewhere): treat a positive quantity as an add.
            if ( $qty > 0 ) {
                $passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $pid, $qty );
                if ( ! ( $passed && WC()->cart->add_to_cart( $pid, $qty ) ) ) {
                    $message = manoush_card_cart_notice_text( __( 'This product could not be added to the cart.', 'panpie' ) );
                }
            }
        } elseif ( 0 === $qty ) {
            WC()->cart->remove_cart_item( $key );
        } else {
            $item  = WC()->cart->get_cart_item( $key );
            $valid = apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty );

            if ( $valid && $product->managing_stock() && ! $product->backorders_allowed() && ! $product->has_enough_stock( $qty ) ) {
                $valid   = false;
                $message = __( 'Not enough stock available for that quantity.', 'panpie' );
            }

            if ( $valid ) {
                WC()->cart->set_quantity( $key, $qty, true );
            } elseif ( '' === $message ) {
                $message = manoush_card_cart_notice_text( __( 'That quantity is not available.', 'panpie' ) );
            }
        }
    } else {
        wp_send_json_error( array( 'message' => __( 'Unknown action.', 'panpie' ) ) );
    }

    WC()->cart->calculate_totals();

    $qtys = manoush_card_cart_qtys();

    ob_start();
    woocommerce_mini_cart();
    $mini_cart = ob_get_clean();

    $fragments = apply_filters(
        'woocommerce_add_to_cart_fragments',
        array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>' )
    );

    wp_send_json_success( array(
        'qty'       => isset( $qtys[ $pid ] ) ? (int) $qtys[ $pid ] : 0,
        'qtys'      => (object) $qtys,
        'message'   => $message,
        'fragments' => $fragments,
        'cart_hash' => WC()->cart->get_cart_hash(),
    ) );
}

/**
 * First WooCommerce error notice as plain text (and clear the queue), or a fallback.
 */
function manoush_card_cart_notice_text( $fallback ) {
    $text    = '';
    $notices = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();

    if ( ! empty( $notices ) ) {
        $first = reset( $notices );
        $text  = is_array( $first ) && isset( $first['notice'] ) ? $first['notice'] : (string) $first;
        $text  = trim( wp_strip_all_tags( $text ) );
    }

    if ( function_exists( 'wc_clear_notices' ) ) {
        wc_clear_notices();
    }

    return '' !== $text ? $text : $fallback;
}
