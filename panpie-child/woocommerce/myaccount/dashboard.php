<?php
/**
 * My Account dashboard — Manoush & Co.
 *
 * Greeting plus one card per account page. The cards come from WooCommerce's
 * menu items (minus the dashboard itself), so plugin-added links such as the
 * store owner's Store dashboard show up as well.
 *
 * @package panpie-child
 * @version 4.4.0
 *
 * @var WP_User $current_user
 */

defined( 'ABSPATH' ) || exit;

$cards = wc_get_account_menu_items();
unset( $cards['dashboard'] );
?>

<div class="manoush-dash">

    <div class="manoush-dash__intro">
        <span class="manoush-dash__avatar"><?php echo manoush_acc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        <div>
            <h2 class="manoush-dash__hello">
                <?php esc_html_e( 'Hello,', 'panpie' ); ?>
                <span><?php echo esc_html( manoush_acc_user_name( $current_user ) ); ?></span>
            </h2>
            <p><?php esc_html_e( 'Welcome to your account. Here you can manage your orders and account details.', 'panpie' ); ?></p>
        </div>
    </div>

    <div class="manoush-dash__cards">
        <?php foreach ( $cards as $endpoint => $label ) : ?>
            <?php $description = manoush_acc_card_description( $endpoint, $label ); ?>
            <a class="manoush-dash-card" href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>">
                <span class="manoush-dash-card__icon"><?php echo manoush_acc_icon( manoush_acc_item_icon( $endpoint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <span class="manoush-dash-card__text">
                    <strong><?php echo esc_html( $label ); ?></strong>
                    <?php if ( $description ) : ?>
                        <span><?php echo esc_html( $description ); ?></span>
                    <?php endif; ?>
                </span>
                <span class="manoush-dash-card__arrow"><?php echo manoush_acc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="manoush-dash__extra">
        <?php
        /**
         * My Account dashboard. Kept so plugins can still add content here.
         *
         * @since 2.6.0
         */
        do_action( 'woocommerce_account_dashboard' );

        /**
         * Deprecated woocommerce_before_my_account / woocommerce_after_my_account
         * actions, still fired by WooCommerce's own dashboard template.
         */
        do_action( 'woocommerce_before_my_account' );
        do_action( 'woocommerce_after_my_account' );
        ?>
    </div>

</div>
