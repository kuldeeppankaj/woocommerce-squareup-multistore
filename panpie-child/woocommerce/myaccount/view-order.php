<?php
/**
 * View order — Manoush & Co.
 *
 * Same card layout as the Order Received page: Order details, Payment method
 * and Billing details. WooCommerce's own order details table is unhooked so
 * nothing shows twice; other woocommerce_view_order callbacks still run.
 *
 * @package panpie-child
 * @version 10.6.0
 *
 * @var WC_Order $order
 * @var int      $order_id
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'woocommerce_view_order', 'woocommerce_order_details_table', 10 );

$notes   = $order->get_customer_order_notes();
$totals  = manoush_order_totals_with_gst( $order, $order->get_order_item_totals() );
$actions = array_filter(
    wc_get_account_orders_actions( $order ),
    function ( $key ) {
        // "Rate order" is shown as its own review card below, so it is not repeated as a button.
        return 'view' !== $key && 'manoush_rate' !== $key;
    },
    ARRAY_FILTER_USE_KEY
);
?>

<div class="manoush-view">

    <div class="manoush-view__head">
        <div>
            <h2 class="manoush-view__title">
                <?php
                /* translators: %s: order number */
                echo esc_html( sprintf( __( 'Order #%s', 'panpie' ), $order->get_order_number() ) );
                echo manoush_cat_tag( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
            </h2>
            <p class="manoush-view__date">
                <?php
                /* translators: %s: order date */
                echo esc_html( sprintf( __( 'Placed on %s', 'panpie' ), wc_format_datetime( $order->get_date_created() ) ) );
                ?>
            </p>
        </div>
        <?php echo manoush_acc_order_status_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>

    <?php if ( $notes ) : ?>
        <section class="manoush-card manoush-view__updates">
            <h2 class="manoush-card__title"><?php esc_html_e( 'Order updates', 'woocommerce' ); ?></h2>
            <ol class="manoush-card__body manoush-updates">
                <?php foreach ( $notes as $note ) : ?>
                    <li>
                        <time><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $note->comment_date ) ) ); ?></time>
                        <?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>

    <?php
    // Plugin additions: the catering pay box and anything
    // else on these two hooks. The order table that normally fires the first one
    // is replaced by the cards below, so it is fired here instead.
    ob_start();
    do_action( 'woocommerce_order_details_before_order_table', $order );
    do_action( 'woocommerce_view_order', $order_id );
    $extra = trim( ob_get_clean() );

    if ( '' !== $extra ) {
        echo '<div class="manoush-view__extra">' . $extra . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    ?>

    <div class="manoush-view__grid">

        <section class="manoush-card manoush-card--details">
            <h2 class="manoush-card__title"><?php esc_html_e( 'Order details', 'panpie' ); ?></h2>
            <div class="manoush-card__body">
                <table class="manoush-items">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e( 'Product', 'panpie' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Total', 'panpie' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $order->get_items() as $item_id => $item ) : ?>
                            <tr>
                                <td>
                                    <?php echo esc_html( $item->get_name() ); ?>
                                    <span class="manoush-items__qty">&times; <?php echo esc_html( $item->get_quantity() ); ?></span>
                                    <?php echo wp_kses_post( wc_display_item_meta( $item, array( 'echo' => false ) ) ); ?>
                                </td>
                                <td><?php echo wp_kses_post( manoush_order_line_total_html( $order, $item ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <?php if ( ! manoush_cat_print_summary_rows( $order ) ) : ?>
                            <?php foreach ( $totals as $key => $total ) : ?>
                                <?php
                                // Payment method has its own card.
                                if ( 'payment_method' === $key ) {
                                    continue;
                                }
                                ?>
                                <tr class="manoush-items__row manoush-items__row--<?php echo esc_attr( $key ); ?>">
                                    <th scope="row"><?php echo wp_kses_post( $total['label'] ); ?></th>
                                    <td><?php echo wp_kses_post( $total['value'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ( $order->get_customer_note() ) : ?>
                            <tr class="manoush-items__row">
                                <th scope="row"><?php esc_html_e( 'Note:', 'woocommerce' ); ?></th>
                                <td><?php echo wp_kses( nl2br( wc_wptexturize_order_note( $order->get_customer_note() ) ), array( 'br' => array() ) ); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tfoot>
                </table>

                <?php if ( ! empty( $actions ) ) : ?>
                    <div class="manoush-view__actions">
                        <?php
                        foreach ( $actions as $key => $action ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                            $aria = empty( $action['aria-label'] )
                                /* translators: %1$s Action name, %2$s Order number. */
                                ? sprintf( __( '%1$s order number %2$s', 'woocommerce' ), $action['name'], $order->get_order_number() )
                                : $action['aria-label'];

                            echo '<a href="' . esc_url( $action['url'] ) . '" class="woocommerce-button button manoush-btn ' . sanitize_html_class( $key ) . '" aria-label="' . esc_attr( $aria ) . '">' . esc_html( $action['name'] ) . '</a>';
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <div class="manoush-view__side">

            <section class="manoush-card">
                <h2 class="manoush-card__title"><?php esc_html_e( 'Payment method', 'panpie' ); ?></h2>
                <div class="manoush-card__body manoush-card__row">
                    <span class="manoush-card__avatar"><?php echo manoush_acc_icon( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <?php $cat_pay = function_exists( 'manoush_cat_pay_state' ) ? manoush_cat_pay_state( $order ) : null; ?>
                    <span class="manoush-card__grow">
                        <?php echo '' !== trim( (string) $order->get_payment_method_title() ) ? esc_html( $order->get_payment_method_title() ) : '&mdash;'; ?>
                        <?php if ( $cat_pay && 'upfront' === $cat_pay['state'] ) : ?>
                            <span class="manoush-card__sub"><?php echo esc_html( sprintf( /* translators: %s: amount. */ __( '%s due at pickup', 'panpie' ), manoush_cat_plain_price( $cat_pay['owed'], $order ) ) ); ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ( $cat_pay && 'upfront' === $cat_pay['state'] ) : ?>
                        <span class="manoush-badge manoush-badge--part"><?php esc_html_e( 'Upfront paid', 'panpie' ); ?></span>
                    <?php elseif ( $order->is_paid() ) : ?>
                        <span class="manoush-badge manoush-badge--paid"><?php echo manoush_acc_icon( 'check-circle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $cat_pay ? esc_html__( 'Paid in full', 'panpie' ) : esc_html__( 'Paid', 'panpie' ); ?></span>
                    <?php else : ?>
                        <span class="manoush-badge"><?php esc_html_e( 'Pending', 'panpie' ); ?></span>
                    <?php endif; ?>
                </div>
            </section>

            <section class="manoush-card">
                <h2 class="manoush-card__title"><?php esc_html_e( 'Billing details', 'panpie' ); ?></h2>
                <div class="manoush-card__body manoush-card__row">
                    <ul class="manoush-contact">
                        <?php if ( trim( $order->get_formatted_billing_full_name() ) ) : ?>
                            <li><?php echo manoush_acc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></li>
                        <?php endif; ?>
                        <?php if ( $order->get_billing_phone() ) : ?>
                            <li><?php echo manoush_acc_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_billing_phone() ); ?></li>
                        <?php endif; ?>
                        <?php if ( $order->get_billing_email() ) : ?>
                            <li><?php echo manoush_acc_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_billing_email() ); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </section>

        </div>
    </div>

    <?php
    // Order review, right here on the page and below the order details: the form once picked up, or the customer's own
    // review (inc/order-reviews).
    if ( class_exists( 'Manoush_OR_Compact' ) ) {
        echo Manoush_OR_Compact::inline( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    ?>

</div>
