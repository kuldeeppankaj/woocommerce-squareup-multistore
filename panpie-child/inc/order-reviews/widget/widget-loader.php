<?php
/**
 * Order Reviews: Elementor widget loader ("Approved Order Reviews").
 *
 * Reuses the markup, CSS and slider script of the Manoush Review Cards module
 * (widget-elementor-reviews/), so both widgets look and behave the same. If that module is
 * missing, this widget is simply not offered.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

define( 'MANOUSH_OR_WIDGET_DIR', MANOUSH_OR_DIR . 'widget/' );
define( 'MANOUSH_OR_WIDGET_URL', get_stylesheet_directory_uri() . '/inc/order-reviews/widget/' );

add_action( 'elementor/frontend/after_register_styles', function () {
	$file = 'order-reviews-widget.css';
	wp_register_style(
		'manoush-order-reviews-widget',
		MANOUSH_OR_WIDGET_URL . $file,
		array( 'manoush-review-cards' ),
		filemtime( MANOUSH_OR_WIDGET_DIR . $file )
	);
} );

add_action( 'elementor/preview/enqueue_styles', function () {
	wp_enqueue_style( 'manoush-order-reviews-widget' );
} );

add_action( 'elementor/elements/categories_registered', function ( $elements_manager ) {
	$categories = $elements_manager->get_categories();
	if ( ! $categories || ! isset( $categories['manoush'] ) ) {
		$elements_manager->add_category( 'manoush', array(
			'title' => __( 'Manoush & Co', 'panpie' ),
			'icon'  => 'eicon-folder',
		) );
	}
} );

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	if ( ! defined( 'MANOUSH_RC_URL' ) ) {
		return; // The Review Cards module that supplies the shared styling and slider is not loaded.
	}

	require_once MANOUSH_OR_WIDGET_DIR . 'class-manoush-or-widget.php';
	$widgets_manager->register( new Manoush_OR_Widget() );
} );
