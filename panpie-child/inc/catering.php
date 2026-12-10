<?php
/**
 * Catering orders — theme side.
 *
 * "Catering" tag for catering orders and styling of the plugin's pay box
 * (.wqms-catering-pay). A catering order is identified only by
 * WQMS_Catering::is_catering_order(); every plugin call is guarded so the theme
 * keeps working when the plugin is off.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether an order is a catering order.
 *
 * @param WC_Order|int|mixed $order Order or ID.
 * @return bool
 */
function manoush_cat_is_catering( $order ) {
    return class_exists( 'WQMS_Catering' ) && WQMS_Catering::is_catering_order( $order );
}

/**
 * "Catering" pill for catering orders, empty string for any other order.
 *
 * @param WC_Order $order Order.
 * @return string HTML (already escaped).
 */
function manoush_cat_tag( $order ) {
    if ( ! manoush_cat_is_catering( $order ) ) {
        return '';
    }

    return '<span class="manoush-tag manoush-tag--catering">' . esc_html__( 'Catering', 'panpie' ) . '</span>';
}

/**
 * Money in the order's currency.
 *
 * @param float    $amount Amount.
 * @param WC_Order $order  Order.
 * @return string HTML.
 */
function manoush_cat_price( $amount, $order ) {
    return wc_price( $amount, array( 'currency' => $order->get_currency() ) );
}

/**
 * A price as plain text (no markup), in the order's currency.
 *
 * @param float    $amount Amount.
 * @param WC_Order $order  Order.
 * @return string
 */
function manoush_cat_plain_price( $amount, $order ) {
    return html_entity_decode( wp_strip_all_tags( manoush_cat_price( $amount, $order ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Where a catering order's payments stand, for the wording on the thank-you and account pages.
 *
 * Returns null for an order that is not a catering order or has had nothing paid yet (those pages keep
 * their normal wording). Otherwise: state "upfront" while an amount is still to be paid at the store,
 * or "full" once everything is paid. An order the store settled early (marked Ready with the plugin's
 * "settle when Ready" setting on) counts as still owing its balance until it is Picked Up, because the
 * customer has not paid it yet.
 *
 * @param WC_Order $order Order.
 * @return array|null { state: upfront|full, upfront: float, owed: float }
 */
function manoush_cat_pay_state( $order ) {
    if ( ! $order instanceof WC_Order || ! manoush_cat_is_catering( $order ) || ! class_exists( 'WQMS_Catering_Payment' ) ) {
        return null;
    }

    if ( (float) WQMS_Catering_Payment::paid_total( $order ) <= 0 ) {
        return null;
    }

    $upfront = 0.0;
    $balance = 0.0;

    foreach ( WQMS_Catering_Payment::payments( $order ) as $row ) {
        if ( empty( $row['status'] ) || 'completed' !== $row['status'] || ! isset( $row['amount'] ) ) {
            continue;
        }

        if ( 'balance' === ( $row['kind'] ?? '' ) ) {
            $balance += (float) $row['amount'];
        } else {
            $upfront += (float) $row['amount'];
        }
    }

    $owed = (float) WQMS_Catering_Payment::remaining( $order );

    if ( ! $order->has_status( 'completed' ) && '' !== (string) $order->get_meta( '_wqms_prepay_settled_early', true ) ) {
        $owed += $balance;
    }

    return array(
        'state'   => $owed > 0.004 ? 'upfront' : 'full',
        'upfront' => $upfront,
        'owed'    => $owed,
    );
}

/**
 * Whether a paid pickup order (a normal one or a catering prepay one) is still waiting for the store to start it:
 * the customer is told "Order received" until the store marks it In progress in Square. False for every other order.
 *
 * @param WC_Order $order Order.
 * @return bool
 */
function manoush_cat_awaiting_store( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return false;
    }

    if ( class_exists( 'WQMS_Order_Status' ) && method_exists( 'WQMS_Order_Status', 'is_awaiting_store' ) ) {
        return WQMS_Order_Status::is_awaiting_store( $order );
    }

    // An older plugin without the general rule: catering prepay orders only.
    return class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_awaiting_store( $order );
}

/**
 * The sentence that says where a catering order stands, while a balance is still owed.
 *
 * Empty for any other order or state, so the page's usual wording is used.
 *
 * @param WC_Order $order Order.
 * @return string Plain text.
 */
function manoush_cat_status_sentence( $order ) {
    $pay = manoush_cat_pay_state( $order );

    if ( ! $pay || 'upfront' !== $pay['state'] ) {
        return '';
    }

    $owed = manoush_cat_plain_price( $pay['owed'], $order );

    if ( $order->has_status( 'prepared' ) ) {
        /* translators: %s: amount still to pay. */
        return sprintf( __( 'Your order is ready. Please collect it and pay the remaining %s at the store.', 'panpie' ), $owed );
    }

    if ( manoush_cat_awaiting_store( $order ) ) {
        return sprintf(
            /* translators: 1: upfront amount paid, 2: amount still to pay. */
            __( "We've received your order and your upfront payment of %1\$s. The store will start preparing it soon. The remaining %2\$s is paid when you collect it.", 'panpie' ),
            manoush_cat_plain_price( $pay['upfront'], $order ),
            $owed
        );
    }

    if ( $order->has_status( array( 'processing', 'on-hold' ) ) ) {
        return sprintf(
            /* translators: 1: upfront amount paid, 2: amount still to pay. */
            __( "We've received your upfront payment of %1\$s and your order is being prepared. The remaining %2\$s is paid when you collect it.", 'panpie' ),
            manoush_cat_plain_price( $pay['upfront'], $order ),
            $owed
        );
    }

    return '';
}

/**
 * Financial summary rows of a catering order: Subtotal, GST, Total and, once an
 * upfront amount exists, Upfront payment (Paid / Due) and Remaining payment.
 *
 * Amounts follow the plugin's own invoice: subtotal is the total minus GST and
 * the remaining amount is the plugin's figure once something has been paid.
 *
 * @param WC_Order $order Order.
 * @return array[] Rows of key, label, value (HTML, escaped), or an empty array
 *                 when the order is not a catering order.
 */
function manoush_cat_summary_rows( $order ) {
    if ( ! manoush_cat_is_catering( $order ) || ! class_exists( 'WQMS_Catering_Payment' ) ) {
        return array();
    }

    $total    = (float) $order->get_total();
    $tax      = (float) $order->get_total_tax();
    $subtotal = $total - $tax;
    $deposit  = (float) WQMS_Catering_Payment::deposit_amount( $order );
    $paid_all = (float) WQMS_Catering_Payment::paid_total( $order );

    // What was paid as the upfront amount.
    $deposit_paid = 0.0;

    foreach ( WQMS_Catering_Payment::payments( $order ) as $row ) {
        if ( isset( $row['status'], $row['amount'] ) && 'completed' === $row['status'] && 'deposit' === ( $row['kind'] ?? '' ) ) {
            $deposit_paid += (float) $row['amount'];
        }
    }

    $tax_totals = array_values( $order->get_tax_totals() );
    $gst_label  = $tax_totals ? $tax_totals[0]->label : __( 'GST', 'panpie' );

    $rows = array();

    // The pickup date and time the customer booked, when the order has one.
    $pickup = class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::label( $order ) : '';

    if ( '' !== $pickup ) {
        $rows[] = array( 'pickup', __( 'Pickup', 'panpie' ), esc_html( $pickup ) );
    }

    $rows = array_merge( $rows, array(
        array( 'subtotal', __( 'Subtotal', 'panpie' ), manoush_cat_price( $subtotal, $order ) ),
        array( 'gst', $gst_label, manoush_cat_price( $tax, $order ) ),
        array( 'order_total', __( 'Total', 'panpie' ), manoush_cat_price( $total, $order ) ),
    ) );

    if ( $deposit <= 0 && $paid_all <= 0 ) {
        return $rows;
    }

    // An order under the upfront threshold is paid in full by its first payment: it is not an "upfront" share.
    $first_label = ( $deposit > 0 && $total > 0 && round( $total - $deposit, 2 ) <= 0 ) ? __( 'Payment', 'panpie' ) : __( 'Upfront payment', 'panpie' );

    if ( $deposit_paid > 0 ) {
        $rows[] = array(
            'upfront',
            $first_label,
            '<span class="manoush-badge manoush-badge--paid">' . esc_html__( 'Paid', 'panpie' ) . '</span>' . manoush_cat_price( $deposit_paid, $order ),
        );
    } elseif ( $deposit > 0 ) {
        $rows[] = array(
            'upfront',
            $first_label,
            '<span class="manoush-badge">' . esc_html__( 'Due', 'panpie' ) . '</span>' . manoush_cat_price( $deposit, $order ),
        );
    }

    $remaining = $paid_all > 0 ? (float) WQMS_Catering_Payment::remaining( $order ) : max( 0.0, $total - $deposit );

    // An order the store settled early is recorded as paid but the customer still pays at pickup.
    $pay = manoush_cat_pay_state( $order );

    if ( $pay && $pay['owed'] > $remaining ) {
        $remaining = $pay['owed'];
    }

    // Nothing remains when the first payment was the whole order (under the threshold): no "Remaining payment" row.
    if ( $remaining <= 0 && $deposit > 0 && $total > 0 && round( $total - $deposit, 2 ) <= 0 ) {
        return $rows;
    }

    $rows[] = array(
        'remaining',
        $remaining > 0 ? __( 'Remaining payment (due at pickup)', 'panpie' ) : __( 'Remaining payment', 'panpie' ),
        manoush_cat_price( $remaining, $order ),
    );

    return $rows;
}

/**
 * Print the summary as table footer rows.
 *
 * @param WC_Order $order Order.
 * @return bool True when rows were printed; false for a normal order, which
 *              keeps WooCommerce's own totals.
 */
function manoush_cat_print_summary_rows( $order ) {
    $rows = manoush_cat_summary_rows( $order );

    if ( ! $rows ) {
        return false;
    }

    foreach ( $rows as $row ) {
        echo '<tr class="manoush-items__row manoush-items__row--' . esc_attr( $row[0] ) . '"><th scope="row">' . esc_html( $row[1] ) . '</th><td>' . wp_kses_post( $row[2] ) . '</td></tr>';
    }

    return true;
}

/**
 * Enqueue the tag / pay box styles where they are used: My Account (logged in)
 * and the Order Received page of a valid order.
 */
function manoush_cat_enqueue_assets() {
    $needed = ( function_exists( 'manoush_acc_is_page' ) && manoush_acc_is_page() )
        || ( function_exists( 'manoush_ty_get_current_order' ) && manoush_ty_get_current_order() );

    if ( ! $needed ) {
        return;
    }

    $file = get_stylesheet_directory() . '/assets/catering.css';

    wp_enqueue_style(
        'manoush-catering',
        get_stylesheet_directory_uri() . '/assets/catering.css',
        array( 'panpie-child-style' ),
        filemtime( $file )
    );
}
add_action( 'wp_enqueue_scripts', 'manoush_cat_enqueue_assets', 30 );
