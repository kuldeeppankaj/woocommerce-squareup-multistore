<?php
/**
 * Order Reviews: loader.
 *
 * Customers review an ORDER (not a product). Reviews are stored in the
 * `manoush_review` post type and moderated under WooCommerce > Order Reviews
 * (Pending, Approved, Rejected). Only approved reviews are shown on the site
 * (Elementor widget, phase 5).
 *
 * Theme-only: nothing here touches a plugin. The theme-side catering helper
 * manoush_cat_is_catering() (inc/catering.php) decides the "Catering" tag.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

define( 'MANOUSH_OR_DIR', get_stylesheet_directory() . '/inc/order-reviews/' );

require_once MANOUSH_OR_DIR . 'class-manoush-or-review.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-post-type.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-admin.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-product-sync.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-product-page.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-popularity.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-settings.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-request.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-form.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-link.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-account.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-compact.php';
require_once MANOUSH_OR_DIR . 'widget/widget-loader.php';
require_once MANOUSH_OR_DIR . 'class-manoush-or-shortcode.php';

Manoush_OR_Post_Type::init();
Manoush_OR_Admin::init();
Manoush_OR_Product_Sync::init();
Manoush_OR_Product_Page::init();
Manoush_OR_Popularity::init();
Manoush_OR_Settings::init();
Manoush_OR_Request::init();
Manoush_OR_Form::init();
Manoush_OR_Link::init();
Manoush_OR_Account::init();
Manoush_OR_Compact::init();
Manoush_OR_Shortcode::init();
