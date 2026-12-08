<?php
/**
 * Manoush Review Cards: separate Elementor module.
 *
 * Self-contained: own folder, own CSS and JS. Registers one widget in the
 * existing "Manoush & Co" panel category. Does not touch any other widget,
 * stylesheet or script.
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MANOUSH_RC_DIR', get_stylesheet_directory() . '/widget-elementor-reviews/' );
define( 'MANOUSH_RC_URL', get_stylesheet_directory_uri() . '/widget-elementor-reviews/' );

// Make sure the panel category exists even if the other loader changes.
add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
    if ( ! $elements_manager->get_categories() || ! isset( $elements_manager->get_categories()['manoush'] ) ) {
        $elements_manager->add_category( 'manoush', array(
            'title' => __( 'Manoush & Co', 'panpie' ),
            'icon'  => 'eicon-folder',
        ) );
    }
} );

add_action( 'elementor/frontend/after_register_styles', function () {
    $file = 'assets/review-cards.css';
    wp_register_style( 'manoush-review-cards', MANOUSH_RC_URL . $file, array(), filemtime( MANOUSH_RC_DIR . $file ) );
} );

add_action( 'elementor/frontend/after_register_scripts', function () {
    $file = 'assets/review-cards.js';
    wp_register_script( 'manoush-review-cards', MANOUSH_RC_URL . $file, array(), filemtime( MANOUSH_RC_DIR . $file ), true );
} );

add_action( 'elementor/preview/enqueue_styles', function () {
    wp_enqueue_style( 'manoush-review-cards' );
} );

add_action( 'elementor/preview/enqueue_scripts', function () {
    wp_enqueue_script( 'manoush-review-cards' );
} );

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
    require_once MANOUSH_RC_DIR . 'class-manoush-review-cards.php';
    $widgets_manager->register( new Manoush_Review_Cards_Widget() );
} );
