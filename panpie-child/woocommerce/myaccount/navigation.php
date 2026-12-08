<?php
/**
 * My Account navigation — Manoush & Co sidebar card.
 *
 * Hidden on mobile, where the bottom bar and Account drawer take over.
 * Loops WooCommerce's own menu items, so items added by plugins (for example
 * the Store dashboard link) appear here too.
 *
 * @package panpie-child
 * @version 2.6.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );
?>

<nav class="manoush-account__nav" aria-label="<?php esc_attr_e( 'Account pages', 'woocommerce' ); ?>">
    <ul>
        <?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
            <?php $active = manoush_acc_is_active_item( $endpoint ); ?>
            <li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) . ( $active ? ' is-active' : '' ) ); ?>">
                <a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"<?php echo $active ? ' aria-current="page"' : ''; ?>>
                    <?php echo manoush_acc_icon( manoush_acc_item_icon( $endpoint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <span class="manoush-account__nav-label"><?php echo esc_html( $label ); ?></span>
                    <?php echo manoush_acc_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
