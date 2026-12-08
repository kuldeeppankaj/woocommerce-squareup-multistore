<?php
/**
 * Manoush & Co — custom Elementor widgets loader.
 *
 * Registers the "Manoush & Co" widget category, the shared stylesheet/script
 * and every section widget in this folder. Loaded from the child theme's
 * functions.php; does nothing when Elementor is not active.
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MANOUSH_WIDGETS_DIR', get_stylesheet_directory() . '/widget-elementor/' );
define( 'MANOUSH_WIDGETS_URL', get_stylesheet_directory_uri() . '/widget-elementor/' );

/**
 * Widget class files → class names.
 */
function manoush_widgets_list() {
    return array(
        'class-manoush-banner.php'    => 'Manoush_Banner_Widget',
        'class-manoush-intro.php'     => 'Manoush_Intro_Widget',
        'class-manoush-occasions.php' => 'Manoush_Occasions_Widget',
        'class-manoush-packages.php'  => 'Manoush_Packages_Widget',
        'class-manoush-why.php'       => 'Manoush_Why_Widget',
        'class-manoush-steps.php'     => 'Manoush_Steps_Widget',
        'class-manoush-enquiry.php'   => 'Manoush_Enquiry_Widget',
        'class-manoush-reviews.php'   => 'Manoush_Reviews_Widget',
        'class-manoush-faq.php'       => 'Manoush_Faq_Widget',
        'class-manoush-stores.php'    => 'Manoush_Stores_Widget',
        'class-manoush-cta.php'       => 'Manoush_Cta_Widget',
    );
}

// Widget category in the Elementor panel.
add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
    $elements_manager->add_category( 'manoush', array(
        'title' => __( 'Manoush & Co', 'panpie' ),
        'icon'  => 'eicon-folder',
    ) );
} );

// One stylesheet + one script for all sections. Enqueued only on pages that
// use a Manoush widget (via get_style_depends / get_script_depends).
add_action( 'elementor/frontend/after_register_styles', function () {
    $file = 'assets/widget-elementor.css';
    wp_register_style(
        'manoush-widgets',
        MANOUSH_WIDGETS_URL . $file,
        array(),
        filemtime( MANOUSH_WIDGETS_DIR . $file )
    );
} );

add_action( 'elementor/frontend/after_register_scripts', function () {
    $file = 'assets/widget-elementor.js';
    wp_register_script(
        'manoush-widgets',
        MANOUSH_WIDGETS_URL . $file,
        array(),
        filemtime( MANOUSH_WIDGETS_DIR . $file ),
        true
    );
} );

// Editor preview: make sure styles/script are present before any widget is dropped in.
add_action( 'elementor/preview/enqueue_styles', function () {
    wp_enqueue_style( 'manoush-widgets' );
} );

add_action( 'elementor/preview/enqueue_scripts', function () {
    wp_enqueue_script( 'manoush-widgets' );
} );

// Register widgets.
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
    require_once MANOUSH_WIDGETS_DIR . 'class-manoush-widget-base.php';

    foreach ( manoush_widgets_list() as $file => $class ) {
        require_once MANOUSH_WIDGETS_DIR . $file;
        $widgets_manager->register( new $class() );
    }
} );
