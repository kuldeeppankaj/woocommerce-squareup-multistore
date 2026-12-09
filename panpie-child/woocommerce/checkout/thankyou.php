<?php
/**
 * Thank you page (Order Received) — Manoush & Co.
 *
 * Pickup orders get the custom card layout; failed, cancelled, refunded and
 * non-pickup orders keep WooCommerce's default markup (reproduced below).
 * Status text / steps logic lives in inc/thankyou.php.
 *
 * @package panpie-child
 * @version 8.1.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-order">

<?php if ( $order ) : ?>

    <?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

    <?php if ( $order->has_status( 'failed' ) ) : ?>

        <p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed"><?php esc_html_e( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'woocommerce' ); ?></p>

        <p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed-actions">
            <a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="button pay"><?php esc_html_e( 'Pay', 'woocommerce' ); ?></a>
            <?php if ( is_user_logged_in() ) : ?>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="button pay"><?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
            <?php endif; ?>
        </p>

    <?php elseif ( manoush_ty_use_custom_layout( $order ) ) : ?>

        <?php
        // The custom cards replace WooCommerce's order details / customer
        // details tables, so unhook them to avoid showing everything twice.
        // Other woocommerce_thankyou callbacks (analytics etc.) still run.
        remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );

        $status     = manoush_ty_status_copy( $order );
        $steps      = manoush_ty_get_steps( $order );
        $totals     = manoush_order_totals_with_gst( $order, $order->get_order_item_totals() );

        // Page subtitle by status (a catering order that still owes its balance says so).
        $subtitle = manoush_ty_subtitle( $order );
        $cat_pay  = function_exists( 'manoush_cat_pay_state' ) ? manoush_cat_pay_state( $order ) : null;
        ?>

        <div class="manoush-thankyou-wrapper">
            <div class="manoush-thankyou" data-manoush-thankyou>

                <!-- Title -->
                <div class="manoush-thankyou__title">
                    <span class="manoush-thankyou__check"><?php echo manoush_ty_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                    <div>
                        <h1><?php esc_html_e( 'Thanks, your order is confirmed!', 'panpie' ); ?></h1>
                        <p><?php echo esc_html( $subtitle ); ?></p>
                    </div>
                </div>

                <!-- Meta row -->
                <ul class="manoush-thankyou__meta">
                    <li>
                        <span class="manoush-thankyou__meta-label"><?php esc_html_e( 'Order number', 'panpie' ); ?></span>
                        <strong>#<?php echo esc_html( $order->get_order_number() ); ?><?php echo manoush_cat_tag( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong>
                    </li>
                    <li>
                        <span class="manoush-thankyou__meta-label"><?php esc_html_e( 'Date', 'panpie' ); ?></span>
                        <strong><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong>
                    </li>
                    <?php if ( $order->get_billing_email() ) : ?>
                        <li>
                            <span class="manoush-thankyou__meta-label"><?php esc_html_e( 'Email', 'panpie' ); ?></span>
                            <strong><?php echo esc_html( $order->get_billing_email() ); ?></strong>
                        </li>
                    <?php endif; ?>
                    <li>
                        <span class="manoush-thankyou__meta-label"><?php esc_html_e( 'Total', 'panpie' ); ?></span>
                        <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
                    </li>
                </ul>

                <!-- Status + progress -->
                <section class="manoush-thankyou__status" aria-label="<?php esc_attr_e( 'Order progress', 'panpie' ); ?>">

                    <div class="manoush-timer">
                        <div class="manoush-timer__text">
                            <span class="manoush-timer__eyebrow"><?php echo esc_html( $status['eyebrow'] ); ?></span>
                            <strong class="manoush-timer__headline"><?php echo esc_html( $status['headline'] ); ?></strong>
                            <p class="manoush-timer__message" aria-live="polite"><?php echo esc_html( $status['message'] ); ?></p>
                        </div>
                    </div>

                    <ol class="manoush-steps">
                        <?php foreach ( $steps as $step ) : ?>
                            <li class="manoush-steps__item is-<?php echo esc_attr( $step['state'] ); ?>"<?php echo 'current' === $step['state'] ? ' aria-current="step"' : ''; ?>>
                                <span class="manoush-steps__icon">
                                    <?php echo manoush_ty_icon( 'done' === $step['state'] ? 'check' : $step['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="manoush-steps__label"><?php echo esc_html( $step['label'] ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <?php
                // Order review: the customer's own review once they have left one. The invitation to review is the
                // "Rate Your Order" button under the Billing details card below, so it is not repeated here (inc/order-reviews).
                if ( class_exists( 'Manoush_OR_Account' ) ) {
                    echo Manoush_OR_Account::card( $order, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }

                // The order table that fires this hook is replaced by the cards, so
                // fire it for catering orders awaiting payment: the plugin shows its
                // Pay Now box there.
                if ( manoush_cat_is_catering( $order ) && $order->has_status( 'pending' ) ) {
                    do_action( 'woocommerce_order_details_before_order_table', $order );
                }
                ?>

                <!-- Cards -->
                <div class="manoush-thankyou__grid">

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
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <div class="manoush-thankyou__side">

                        <section class="manoush-card">
                            <h2 class="manoush-card__title"><?php esc_html_e( 'Payment method', 'panpie' ); ?></h2>
                            <div class="manoush-card__body manoush-card__row">
                                <span class="manoush-card__avatar"><?php echo manoush_ty_icon( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="manoush-card__grow">
                                    <?php echo esc_html( $order->get_payment_method_title() ); ?>
                                    <?php if ( $cat_pay && 'upfront' === $cat_pay['state'] ) : ?>
                                        <span class="manoush-card__sub"><?php echo esc_html( sprintf( /* translators: %s: amount. */ __( '%s due at pickup', 'panpie' ), manoush_cat_plain_price( $cat_pay['owed'], $order ) ) ); ?></span>
                                    <?php endif; ?>
                                </span>
                                <?php if ( $cat_pay && 'upfront' === $cat_pay['state'] ) : ?>
                                    <span class="manoush-badge manoush-badge--part"><?php esc_html_e( 'Upfront paid', 'panpie' ); ?></span>
                                <?php elseif ( $order->is_paid() ) : ?>
                                    <span class="manoush-badge manoush-badge--paid"><?php echo manoush_ty_icon( 'check-circle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $cat_pay ? esc_html__( 'Paid in full', 'panpie' ) : esc_html__( 'Paid', 'panpie' ); ?></span>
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
                                        <li><?php echo manoush_ty_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></li>
                                    <?php endif; ?>
                                    <?php if ( $order->get_billing_phone() ) : ?>
                                        <li><?php echo manoush_ty_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_billing_phone() ); ?></li>
                                    <?php endif; ?>
                                    <?php if ( $order->get_billing_email() ) : ?>
                                        <li><?php echo manoush_ty_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $order->get_billing_email() ); ?></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </section>

                        <?php
                        // "Rate Your Order", under the Billing details card: only once the order is Picked Up (completed) and
                        // not reviewed yet (inc/order-reviews).
                        if ( class_exists( 'Manoush_OR_Account' ) ) {
                            echo Manoush_OR_Account::rate_button( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        }
                        ?>

                    </div>
                </div>

            </div>
        </div>

    <?php else : ?>

        <?php // Default WooCommerce markup for orders without the custom layout. ?>

        <p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received"><?php echo apply_filters( 'woocommerce_thankyou_order_received_text', esc_html__( 'Thank you. Your order has been received.', 'woocommerce' ), $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>

        <ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details">

            <li class="woocommerce-order-overview__order order">
                <?php esc_html_e( 'Order number:', 'woocommerce' ); ?>
                <strong><?php echo esc_html( $order->get_order_number() ); ?></strong>
            </li>

            <li class="woocommerce-order-overview__date date">
                <?php esc_html_e( 'Date:', 'woocommerce' ); ?>
                <strong><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong>
            </li>

            <?php if ( is_user_logged_in() && $order->get_user_id() === get_current_user_id() && $order->get_billing_email() ) : ?>
                <li class="woocommerce-order-overview__email email">
                    <?php esc_html_e( 'Email:', 'woocommerce' ); ?>
                    <strong><?php echo esc_html( $order->get_billing_email() ); ?></strong>
                </li>
            <?php endif; ?>

            <li class="woocommerce-order-overview__total total">
                <?php esc_html_e( 'Total:', 'woocommerce' ); ?>
                <strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
            </li>

            <?php if ( $order->get_payment_method_title() ) : ?>
                <li class="woocommerce-order-overview__payment-method method">
                    <?php esc_html_e( 'Payment method:', 'woocommerce' ); ?>
                    <strong><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></strong>
                </li>
            <?php endif; ?>

        </ul>

        <?php
        // Order review for orders that do not use the custom layout (inc/order-reviews).
        if ( class_exists( 'Manoush_OR_Account' ) ) {
            echo Manoush_OR_Account::card( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        ?>

    <?php endif; ?>

    <?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
    <?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>

<?php else : ?>

    <p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received"><?php echo apply_filters( 'woocommerce_thankyou_order_received_text', esc_html__( 'Thank you. Your order has been received.', 'woocommerce' ), null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>

<?php endif; ?>

</div>
