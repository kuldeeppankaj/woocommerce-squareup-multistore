<?php
/**
 * Manoush Hero Section: separate Elementor module.
 *
 * Self-contained: own folder, own CSS and JS. Registers one widget in the
 * "Manoush & Co" panel category. Does not touch any other widget, stylesheet
 * or script.
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MANOUSH_HERO_DIR', get_stylesheet_directory() . '/widgets/hero-section/' );
define( 'MANOUSH_HERO_URL', get_stylesheet_directory_uri() . '/widgets/hero-section/' );

// Make sure the panel category exists.
add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
    $cats = $elements_manager->get_categories();
    if ( ! $cats || ! isset( $cats['manoush'] ) ) {
        $elements_manager->add_category( 'manoush', array(
            'title' => __( 'Manoush & Co', 'panpie' ),
            'icon'  => 'eicon-folder',
        ) );
    }
} );

add_action( 'elementor/frontend/after_register_styles', function () {
    $file = 'css/hero-section.css';
    wp_register_style( 'manoush-hero-section', MANOUSH_HERO_URL . $file, array(), filemtime( MANOUSH_HERO_DIR . $file ) );
} );

add_action( 'elementor/frontend/after_register_scripts', function () {
    $file = 'js/hero-section.js';
    wp_register_script( 'manoush-hero-section', MANOUSH_HERO_URL . $file, array(), filemtime( MANOUSH_HERO_DIR . $file ), true );
} );

add_action( 'elementor/preview/enqueue_styles', function () {
    wp_enqueue_style( 'manoush-hero-section' );
} );

add_action( 'elementor/preview/enqueue_scripts', function () {
    wp_enqueue_script( 'manoush-hero-section' );
} );

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
    require_once MANOUSH_HERO_DIR . 'class-manoush-hero-section.php';
    $widgets_manager->register( new Manoush_Hero_Section_Widget() );
} );
