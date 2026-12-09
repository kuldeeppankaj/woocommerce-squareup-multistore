<?php
/**
 * Orders — Manoush & Co.
 *
 * Same columns, actions, pagination and empty state as WooCommerce's template.
 * The Status column is rendered here (icon, status name and, while a pickup
 * order is being prepared, an "About N minutes" estimate), so the plugin's own
 * status-column output is not used. All other columns still honour
 * woocommerce_my_account_my_orders_column_{id}.
 *
 * @package panpie-child
 * @version 9.5.0
 *
 * @var bool $has_orders
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );
?>

<?php if ( $has_orders ) : ?>

    <div class="manoush-orders">
        <table class="woocommerce-orders-table woocommerce-MyAccount-orders account-orders-table manoush-orders__table">
            <thead>
                <tr>
                    <?php foreach ( wc_get_account_orders_columns() as $column_id => $column_name ) : ?>
                        <th scope="col" class="woocommerce-orders-table__header woocommerce-orders-table__header-<?php echo esc_attr( $column_id ); ?>"><span class="nobr"><?php echo esc_html( $column_name ); ?></span></th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <?php
                foreach ( $customer_orders->orders as $customer_order ) {
                    $order      = wc_get_order( $customer_order ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                    $item_count = $order->get_item_count() - $order->get_item_count_refunded();
                    ?>
                    <tr class="woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr( $order->get_status() ); ?> order">
                        <?php foreach ( wc_get_account_orders_columns() as $column_id => $column_name ) : ?>
                            <td class="woocommerce-orders-table__cell woocommerce-orders-table__cell-<?php echo esc_attr( $column_id ); ?>" data-title="<?php echo esc_attr( $column_name ); ?>">
                                <?php if ( 'order-status' === $column_id ) : ?>

                                    <?php echo manoush_acc_order_status_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                                <?php elseif ( has_action( 'woocommerce_my_account_my_orders_column_' . $column_id ) ) : ?>
                                    <?php do_action( 'woocommerce_my_account_my_orders_column_' . $column_id, $order ); ?>

                                <?php elseif ( 'order-number' === $column_id ) : ?>
                                    <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: order number */ __( 'View order number %s', 'woocommerce' ), $order->get_order_number() ) ); ?>">
                                        <?php echo esc_html( _x( '#', 'hash before order number', 'woocommerce' ) . $order->get_order_number() ); ?>
                                    </a>

                                <?php elseif ( 'order-date' === $column_id ) : ?>
                                    <time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></time>

                                <?php elseif ( 'order-total' === $column_id ) : ?>
                                    <?php
                                    /* translators: 1: formatted order total 2: total order items */
                                    echo wp_kses_post( sprintf( _n( '%1$s (%2$s item)', '%1$s (%2$s items)', $item_count, 'panpie' ), $order->get_formatted_order_total(), $item_count ) );
                                    ?>

                                <?php elseif ( 'order-actions' === $column_id ) : ?>
                                    <?php
                                    $actions = wc_get_account_orders_actions( $order );

                                    // Cancel lives on the order page only, which keeps this column short.
                                    unset( $actions['cancel'] );

                                    if ( ! empty( $actions ) ) {
                                        foreach ( $actions as $key => $action ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                                            if ( empty( $action['aria-label'] ) ) {
                                                /* translators: %1$s Action name, %2$s Order number. */
                                                $action_aria_label = sprintf( __( '%1$s order number %2$s', 'woocommerce' ), $action['name'], $order->get_order_number() );
                                            } else {
                                                $action_aria_label = $action['aria-label'];
                                            }
                                            echo '<a href="' . esc_url( $action['url'] ) . '" class="woocommerce-button button manoush-btn ' . sanitize_html_class( $key ) . '" aria-label="' . esc_attr( $action_aria_label ) . '">' . esc_html( $action['name'] ) . '</a>';
                                            unset( $action_aria_label );
                                        }
                                    }

                                    // Reviewed orders show their stars instead of the Rate Your Order button (inc/order-reviews).
                                    if ( class_exists( 'Manoush_OR_Compact' ) ) {
                                        echo Manoush_OR_Compact::reviewed_chip( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                    }
                                    ?>
                                <?php endif; ?>

                                <?php if ( 'order-number' === $column_id ) : ?>
                                    <?php echo manoush_cat_tag( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

    <?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

    <?php if ( 1 < $customer_orders->max_num_pages ) : ?>
        <div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination manoush-orders__pagination">
            <?php if ( 1 !== $current_page ) : ?>
                <a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button manoush-btn" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'woocommerce' ); ?></a>
            <?php endif; ?>

            <?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
                <a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button manoush-btn" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'woocommerce' ); ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php else : ?>

    <div class="manoush-empty">
        <span class="manoush-empty__icon">
            <?php echo manoush_acc_icon( 'receipt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </span>
        <h2 class="manoush-empty__title"><?php esc_html_e( 'No orders yet', 'panpie' ); ?></h2>
        <p class="manoush-empty__text"><?php esc_html_e( 'You haven’t placed any orders yet. Start exploring our menu and place your first order!', 'panpie' ); ?></p>
        <a class="woocommerce-Button wc-forward button manoush-btn manoush-empty__btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">
            <?php esc_html_e( 'Browse Products', 'panpie' ); ?>
            <?php echo manoush_acc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </a>
    </div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
