<?php
/**
 * My Account page wrapper — Manoush & Co.
 *
 * Logged-in view only (WooCommerce shows the login form otherwise).
 * Hero (title, subtitle) + two columns: navigation and content.
 *
 * @package panpie-child
 * @version 3.5.0
 */

defined( 'ABSPATH' ) || exit;

$page = manoush_acc_page_copy();
?>

<div class="manoush-account">

    <header class="manoush-account__hero">
        <h1 class="manoush-account__title"><?php echo esc_html( $page['title'] ); ?></h1>

        <?php if ( $page['subtitle'] ) : ?>
            <p class="manoush-account__subtitle"><?php echo esc_html( $page['subtitle'] ); ?></p>
        <?php endif; ?>
    </header>

    <div class="manoush-account__layout">
        <?php
        /**
         * My Account navigation.
         *
         * @since 2.6.0
         */
        do_action( 'woocommerce_account_navigation' );
        ?>

        <div class="woocommerce-MyAccount-content">
            <?php
            /**
             * My Account content.
             *
             * @since 2.6.0
             */
            do_action( 'woocommerce_account_content' );
            ?>
        </div>
    </div>

</div>
