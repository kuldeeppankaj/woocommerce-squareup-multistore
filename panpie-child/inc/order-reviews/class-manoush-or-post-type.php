<?php
/**
 * Order Reviews: post type, the "Rejected" status and widget-cache busting.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Post_Type {

	/** Option bumped whenever the set of approved reviews changes (phase 5 cache key). */
	const CACHE_VERSION_OPTION = 'manoush_or_cache_version';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'bust_cache' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_deleted' ) );
	}

	public static function register() {
		register_post_type( Manoush_OR_Review::POST_TYPE, array(
			'labels'              => array(
				'name'               => __( 'Order Reviews', 'panpie' ),
				'singular_name'      => __( 'Order Review', 'panpie' ),
				'menu_name'          => __( 'Order Reviews', 'panpie' ),
				'edit_item'          => __( 'Moderate Review', 'panpie' ),
				'search_items'       => __( 'Search Reviews', 'panpie' ),
				'not_found'          => __( 'No reviews yet.', 'panpie' ),
				'not_found_in_trash' => __( 'No reviews in the bin.', 'panpie' ),
				'all_items'          => __( 'Order Reviews', 'panpie' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			// Sits under the WooCommerce menu: WooCommerce > Order Reviews.
			'show_in_menu'        => 'woocommerce',
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => array( 'editor' ),
			// Must stay false. With true, WordPress registers each capability named below as the meta capability of this post
			// type (edit_post, delete_post, ...), and because they are all "manage_woocommerce" it then answers current_user_can(
			// 'manage_woocommerce' ) with "no" for everyone, administrators included: WooCommerce Settings, Status and the plugin
			// settings disappear. With false, edit_post and friends simply use the capability set below.
			'map_meta_cap'        => false,
			// Shop managers and admins only. Reviews are only ever created by customers, never by "Add New".
			'capabilities'        => array(
				'edit_post'              => 'manage_woocommerce',
				'read_post'              => 'manage_woocommerce',
				'delete_post'            => 'manage_woocommerce',
				'edit_posts'             => 'manage_woocommerce',
				'edit_others_posts'      => 'manage_woocommerce',
				'delete_posts'           => 'manage_woocommerce',
				'delete_others_posts'    => 'manage_woocommerce',
				'publish_posts'          => 'manage_woocommerce',
				'read_private_posts'     => 'manage_woocommerce',
				'delete_private_posts'   => 'manage_woocommerce',
				'delete_published_posts' => 'manage_woocommerce',
				'edit_private_posts'     => 'manage_woocommerce',
				'edit_published_posts'   => 'manage_woocommerce',
				'create_posts'           => 'do_not_allow',
			),
		) );

		register_post_status( Manoush_OR_Review::STATUS_REJECTED, array(
			'label'                     => _x( 'Rejected', 'review status', 'panpie' ),
			'public'                    => false,
			'internal'                  => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of reviews. */
			'label_count'               => _n_noop( 'Rejected <span class="count">(%s)</span>', 'Rejected <span class="count">(%s)</span>', 'panpie' ),
		) );
	}

	/**
	 * New cache key for the widget. Microseconds, not whole seconds: two changes in the same second (approve, then
	 * delete) must not leave the old cached list in place for 12 hours.
	 */
	public static function bump_cache() {
		update_option( self::CACHE_VERSION_OPTION, (string) microtime( true ), false );
	}

	/**
	 * Any change that adds or removes an approved review invalidates the widget cache.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function bust_cache( $new, $old, $post ) {
		if ( Manoush_OR_Review::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( Manoush_OR_Review::STATUS_APPROVED === $new || Manoush_OR_Review::STATUS_APPROVED === $old ) {
			self::bump_cache();
		}
	}

	/**
	 * A deleted review frees its order to be reviewed again, so clear the order's pointer.
	 *
	 * @param int $post_id Deleted post ID.
	 */
	public static function on_deleted( $post_id ) {
		if ( Manoush_OR_Review::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$order_id = (int) get_post_meta( $post_id, '_order_id', true );
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		if ( $order && (int) $order->get_meta( Manoush_OR_Review::ORDER_META ) === (int) $post_id ) {
			$order->delete_meta_data( Manoush_OR_Review::ORDER_META );
			$order->save_meta_data();
		}

		self::bump_cache();
	}
}
