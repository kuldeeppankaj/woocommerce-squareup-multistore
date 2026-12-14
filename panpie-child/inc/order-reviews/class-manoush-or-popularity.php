<?php
/**
 * Order Reviews: product popularity, used to show the most popular products first.
 *
 * Every product gets a score (product meta _manoush_popularity) that mixes two things, so it works while there are few reviews and
 * gets better as they come in:
 *
 *   sales   how many orders contained the product in the last N days (90 by default). Catering orders are left out, so one big
 *           catering order cannot push a product to the top. Cancelled, refunded and unpaid orders do not count.
 *   rating  the star average, weighted by how many reviews there are: a Bayesian average (so one 5-star review does not beat a
 *           4.7 with 200 reviews) times a confidence that grows with the number of reviews.
 *
 *   score = 0.6 * sales + 0.4 * rating        (each part runs from 0 to 1; the weights can be changed with a filter)
 *
 * The score is stored, not worked out on each page view, so the menu stays fast. It is recalculated once a day, a few minutes
 * after an order changes status or a review is approved, and from the "Recalculate now" button in WooCommerce > Review Settings.
 *
 * Where it is used (when the setting is on, which is the default):
 *   - the menu (shop) page and the category pages, as the default sorting and as "popularity": best first, then the manual order;
 *   - the Related Products on a product page: the best of the related products first, instead of a random pick.
 * Search results keep their relevance order, and the other sorts (rating, newest, price) are untouched.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Popularity {

	const META        = '_manoush_popularity';
	const LAST_OPTION = 'manoush_or_pop_last';
	const CRON_ONCE   = 'manoush_or_pop_recalc';
	const CRON_DAILY  = 'manoush_or_pop_daily';
	const ACTION      = 'manoush_or_pop_now';

	public static function init() {
		// Ordering.
		add_action( 'woocommerce_product_query', array( __CLASS__, 'on_product_query' ), 20 );
		add_filter( 'posts_clauses', array( __CLASS__, 'posts_clauses' ), 20, 2 );
		add_filter( 'woocommerce_catalog_orderby', array( __CLASS__, 'orderby_labels' ), 20 );

		// Related products.
		add_filter( 'woocommerce_product_related_posts_query', array( __CLASS__, 'related_query' ), 20 );
		add_filter( 'woocommerce_product_related_posts_shuffle', array( __CLASS__, 'related_shuffle' ), 20 );

		// Keeping the scores fresh.
		add_action( self::CRON_ONCE, array( __CLASS__, 'recalculate' ) );
		add_action( self::CRON_DAILY, array( __CLASS__, 'recalculate' ) );
		add_action( 'init', array( __CLASS__, 'schedule_daily' ) );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_order_status' ), 20, 3 );
		add_action( 'manoush_or_product_ratings_changed', array( __CLASS__, 'schedule' ) );

		// Admin button.
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_recalculate' ) );
	}

	/* ------------------------------------------------------------- Settings */

	public static function enabled() {
		return 'yes' === Manoush_OR_Settings::get( 'popularity_sort' );
	}

	public static function days() {
		return max( 7, min( 365, (int) Manoush_OR_Settings::get( 'popularity_days' ) ) );
	}

	/**
	 * Tuning numbers. Change them with the manoush_or_popularity_params filter.
	 *
	 * @return array
	 */
	public static function params() {
		return (array) apply_filters(
			'manoush_or_popularity_params',
			array(
				'sales_weight'  => 0.6,
				'rating_weight' => 0.4,
				'prior_mean'    => 4.0, // What a product with no reviews is assumed to average.
				'prior_weight'  => 3,   // How many "imaginary" reviews that assumption counts for.
				'confidence_k'  => 3,   // Reviews needed for the rating part to reach half its strength.
			)
		);
	}

	/* ---------------------------------------------------------------- Score */

	/**
	 * The score of one product.
	 *
	 * @param int   $orders     Orders containing it in the window.
	 * @param int   $max_orders The highest such count among all products.
	 * @param int   $reviews    Number of ratings.
	 * @param float $average    Average rating (0 to 5).
	 * @return float 0 to 1.
	 */
	public static function score_for( $orders, $max_orders, $reviews, $average ) {
		$p      = self::params();
		$orders = max( 0, (int) $orders );
		$n      = max( 0, (int) $reviews );

		$sales = ( $max_orders > 0 && $orders > 0 ) ? log( 1 + $orders ) / log( 1 + $max_orders ) : 0.0;

		$weighted   = ( (float) $p['prior_weight'] * (float) $p['prior_mean'] + $n * (float) $average ) / ( (float) $p['prior_weight'] + $n );
		$confidence = $n / ( $n + (float) $p['confidence_k'] );
		$rating     = ( $weighted / 5 ) * $confidence;

		return round( (float) $p['sales_weight'] * $sales + (float) $p['rating_weight'] * $rating, 6 );
	}

	/**
	 * Orders per product in the last $days days: product ID (variations count under their parent) => number of orders.
	 * Counts paid, active orders only (Processing, Prepared, Completed) and leaves catering orders out.
	 *
	 * @param int $days Window.
	 * @return array<int,int>
	 */
	public static function recent_orders( $days ) {
		global $wpdb;

		$override = apply_filters( 'manoush_or_popularity_orders', null, $days );
		if ( is_array( $override ) ) {
			return $override;
		}

		$since = gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );
		$hpos  = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

		if ( $hpos ) {
			$sql = $wpdb->prepare(
				"SELECT im.meta_value AS product_id, COUNT(DISTINCT o.id) AS n
				FROM {$wpdb->prefix}wc_orders o
				INNER JOIN {$wpdb->prefix}woocommerce_order_items oi ON oi.order_id = o.id AND oi.order_item_type = 'line_item'
				INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta im ON im.order_item_id = oi.order_item_id AND im.meta_key = '_product_id'
				LEFT JOIN {$wpdb->prefix}wc_orders_meta cm ON cm.order_id = o.id AND cm.meta_key = '_wqms_catering' AND cm.meta_value = 'yes'
				WHERE o.type = 'shop_order'
				AND o.status IN ( 'wc-processing', 'wc-prepared', 'wc-completed' )
				AND o.date_created_gmt >= %s
				AND cm.id IS NULL
				GROUP BY im.meta_value", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$since
			);
		} else {
			$sql = $wpdb->prepare(
				"SELECT im.meta_value AS product_id, COUNT(DISTINCT p.ID) AS n
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}woocommerce_order_items oi ON oi.order_id = p.ID AND oi.order_item_type = 'line_item'
				INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta im ON im.order_item_id = oi.order_item_id AND im.meta_key = '_product_id'
				LEFT JOIN {$wpdb->postmeta} cm ON cm.post_id = p.ID AND cm.meta_key = '_wqms_catering' AND cm.meta_value = 'yes'
				WHERE p.post_type = 'shop_order'
				AND p.post_status IN ( 'wc-processing', 'wc-prepared', 'wc-completed' )
				AND p.post_date_gmt >= %s
				AND cm.meta_id IS NULL
				GROUP BY im.meta_value", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$since
			);
		}

		$out = array();

		foreach ( (array) $wpdb->get_results( $sql ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( (int) $row->product_id > 0 ) {
				$out[ (int) $row->product_id ] = (int) $row->n;
			}
		}

		return $out;
	}

	/**
	 * Work out and store the score of every published product.
	 *
	 * @return array{products:int,ranked:int,top:array[]}
	 */
	public static function recalculate() {
		$days   = self::days();
		$orders = self::recent_orders( $days );
		$max    = $orders ? max( $orders ) : 0;
		$ids    = get_posts( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );

		$rows   = array();
		$ranked = 0;

		foreach ( $ids as $id ) {
			$counts  = (array) get_post_meta( $id, '_wc_rating_count', true );
			$n       = (int) array_sum( array_map( 'intval', $counts ) );
			$average = (float) get_post_meta( $id, '_wc_average_rating', true );
			$o       = isset( $orders[ $id ] ) ? (int) $orders[ $id ] : 0;
			$score   = self::score_for( $o, $max, $n, $average );

			if ( (string) get_post_meta( $id, self::META, true ) !== (string) $score ) {
				update_post_meta( $id, self::META, $score );
			}

			if ( $score > 0 ) {
				$ranked++;
				$rows[] = array(
					'id'      => (int) $id,
					'name'    => get_the_title( $id ),
					'score'   => $score,
					'orders'  => $o,
					'rating'  => $average,
					'reviews' => $n,
				);
			}
		}

		usort( $rows, static function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		} );

		$result = array( 'products' => count( $ids ), 'ranked' => $ranked, 'top' => array_slice( $rows, 0, 10 ) );

		update_option( self::LAST_OPTION, array_merge( $result, array( 'time' => time(), 'days' => $days ) ), false );

		// Related products are remembered per product: let them pick up the new order.
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::get_transient_version( 'product', true );
		}

		return $result;
	}

	/* ------------------------------------------------------------- Scheduling */

	/** Recalculate soon (one run, however many changes happen in the meantime). */
	public static function schedule() {
		if ( ! self::enabled() ) {
			return;
		}

		if ( ! wp_next_scheduled( self::CRON_ONCE ) ) {
			wp_schedule_single_event( time() + 120, self::CRON_ONCE );
		}
	}

	public static function schedule_daily() {
		if ( ! wp_next_scheduled( self::CRON_DAILY ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_DAILY );
		}

		// First time on a site (or after the setting was turned on): get the first scores in soon.
		if ( self::enabled() && false === get_option( self::LAST_OPTION, false ) ) {
			self::schedule();
		}
	}

	/** An order moved between statuses that change what counts as sold. */
	public static function on_order_status( $order_id, $from, $to ) {
		unset( $order_id );

		$counts = array( 'processing', 'prepared', 'completed' );

		if ( in_array( $from, $counts, true ) !== in_array( $to, $counts, true ) ) {
			self::schedule();
		}
	}

	/* ---------------------------------------------------------------- Ordering */

	/**
	 * Mark the shop and category queries that should be ordered by popularity: the default sorting and "popularity", never a
	 * search (relevance matters more) and never another sort the customer picked.
	 *
	 * @param WP_Query $q Product query.
	 */
	public static function on_product_query( $q ) {
		if ( ! self::enabled() || ! $q instanceof WP_Query || $q->is_search() ) {
			return;
		}

		if ( isset( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$orderby = sanitize_text_field( wp_unslash( $_GET['orderby'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			$orderby = (string) apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
		}

		if ( in_array( $orderby, array( 'menu_order', 'popularity' ), true ) ) {
			$q->set( 'mor_popularity', 1 );
		}
	}

	/** Best score first; then the manual order; then the name. Products with no score yet count as 0. */
	public static function posts_clauses( $clauses, $q ) {
		if ( ! $q instanceof WP_Query || ! $q->get( 'mor_popularity' ) ) {
			return $clauses;
		}

		global $wpdb;

		$clauses['join']   .= " LEFT JOIN {$wpdb->postmeta} AS mor_pop ON ( mor_pop.post_id = {$wpdb->posts}.ID AND mor_pop.meta_key = '" . self::META . "' )";
		$clauses['orderby'] = "CAST( IFNULL( mor_pop.meta_value, 0 ) AS DECIMAL( 12, 6 ) ) DESC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC, {$wpdb->posts}.ID ASC";

		return $clauses;
	}

	/** The sort dropdown: "Default sorting" says what it does now, and the duplicate "Sort by popularity" goes. */
	public static function orderby_labels( $options ) {
		if ( ! self::enabled() || ! is_array( $options ) ) {
			return $options;
		}

		if ( isset( $options['menu_order'] ) ) {
			$options['menu_order'] = __( 'Most popular first', 'panpie' );
		}

		unset( $options['popularity'] );

		return $options;
	}

	/* ----------------------------------------------------------------- Related */

	/** Related products: the best of them first (WooCommerce adds no order of its own). */
	public static function related_query( $query ) {
		if ( ! self::enabled() || ! is_array( $query ) ) {
			return $query;
		}

		global $wpdb;

		$query['join'] = ( isset( $query['join'] ) ? $query['join'] : '' ) . " LEFT JOIN {$wpdb->postmeta} AS mor_pop ON ( mor_pop.post_id = p.ID AND mor_pop.meta_key = '" . self::META . "' )";

		// The order clause goes before LIMIT: rebuild the array in the order WooCommerce joins it.
		$ordered = array();

		foreach ( $query as $key => $part ) {
			if ( 'limits' === $key ) {
				$ordered['orderby'] = " ORDER BY CAST( IFNULL( mor_pop.meta_value, 0 ) AS DECIMAL( 12, 6 ) ) DESC, p.menu_order ASC, p.ID ASC ";
			}

			$ordered[ $key ] = $part;
		}

		return $ordered;
	}

	/** WooCommerce shuffles the related products it finds: keep our order. */
	public static function related_shuffle( $shuffle ) {
		return self::enabled() ? false : $shuffle;
	}

	/* ------------------------------------------------------------------- Admin */

	public static function handle_recalculate() {
		check_admin_referer( self::ACTION );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'panpie' ), '', array( 'response' => 403 ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		self::recalculate();

		wp_safe_redirect( add_query_arg( array( 'page' => Manoush_OR_Settings::PAGE, 'mor_pop' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
