<?php
/**
 * Order Reviews: data layer (create / find / moderate).
 *
 * All reads and writes of a review go through here, so the form (phase 3),
 * the account pages (phase 4) and the Elementor widget (phase 5) share one set
 * of rules.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Review {

	const POST_TYPE = 'manoush_review';

	const STATUS_PENDING  = 'pending';
	const STATUS_APPROVED = 'publish';
	const STATUS_REJECTED = 'rejected';

	/** The comment is optional: the stars are what is required. A comment may be any length up to MAX_COMMENT. */
	const MAX_COMMENT = 250;

	/** Order meta that points back to the review. */
	const ORDER_META = '_manoush_review_id';

	/**
	 * Moderation statuses and their admin labels.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			self::STATUS_PENDING  => __( 'Pending', 'panpie' ),
			self::STATUS_APPROVED => __( 'Approved', 'panpie' ),
			self::STATUS_REJECTED => __( 'Rejected', 'panpie' ),
		);
	}

	/**
	 * Review post for an order, or null.
	 *
	 * @param WC_Order|int $order Order or ID.
	 * @param bool         $deep  Also search by order ID when the order has no pointer to its review. That costs
	 *                            a database query, so only create() does it; account pages (one call per order in
	 *                            the orders list) rely on the pointer.
	 * @return WP_Post|null
	 */
	public static function get_for_order( $order, $deep = false ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order ) {
			return null;
		}

		$id = (int) $order->get_meta( self::ORDER_META );
		if ( $id ) {
			$post = get_post( $id );
			if ( $post && self::POST_TYPE === $post->post_type && 'trash' !== $post->post_status ) {
				return $post;
			}
		}

		if ( ! $deep ) {
			return null;
		}

		// The pointer is missing or stale: look the review up by its order ID.
		$found = get_posts( array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => array_keys( self::statuses() ),
			'meta_key'       => '_order_id',
			'meta_value'     => $order->get_id(),
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		) );

		return $found ? $found[0] : null;
	}

	/**
	 * Whether an order can still be reviewed (completed, and not reviewed yet).
	 *
	 * @param WC_Order|int $order Order or ID.
	 * @return bool
	 */
	public static function can_review( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order || ! $order->has_status( 'completed' ) ) {
			return false;
		}

		return null === self::get_for_order( $order );
	}

	/**
	 * Order type for the "Catering" tag.
	 *
	 * @param WC_Order $order Order.
	 * @return string catering|normal
	 */
	public static function order_type( $order ) {
		return ( function_exists( 'manoush_cat_is_catering' ) && manoush_cat_is_catering( $order ) ) ? 'catering' : 'normal';
	}

	/**
	 * Create a review in Pending state.
	 *
	 * The caller must already have checked who is allowed to review the order
	 * (order key for guests, ownership for logged-in users).
	 *
	 * @param WC_Order $order   Order being reviewed.
	 * @param int      $rating  1 to 5.
	 * @param string   $comment Review text.
	 * @return int|WP_Error Review post ID.
	 */
	public static function create( $order, $rating, $comment ) {
		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'manoush_or_order', __( 'Order not found.', 'panpie' ) );
		}

		if ( ! $order->has_status( 'completed' ) ) {
			return new WP_Error( 'manoush_or_status', __( 'You can review an order once it has been picked up.', 'panpie' ) );
		}

		if ( null !== self::get_for_order( $order, true ) ) {
			return new WP_Error( 'manoush_or_exists', __( 'This order has already been reviewed.', 'panpie' ) );
		}

		$rating = (int) $rating;
		if ( $rating < 1 || $rating > 5 ) {
			return new WP_Error( 'manoush_or_rating', __( 'Please choose a star rating.', 'panpie' ) );
		}

		// A browser counts a line break as one character but submits it as two: count it as one, store it as one.
		$comment = trim( str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( (string) $comment ) ) );
		$length  = function_exists( 'mb_strlen' ) ? mb_strlen( $comment ) : strlen( $comment );
		if ( $length > self::MAX_COMMENT ) {
			return new WP_Error( 'manoush_or_long', sprintf( /* translators: %d: maximum characters. */ __( 'Your comment is too long. Please keep it to %d characters or fewer.', 'panpie' ), self::MAX_COMMENT ) );
		}

		$post_id = wp_insert_post( array(
			'post_type'    => self::POST_TYPE,
			'post_status'  => self::STATUS_PENDING,
			/* translators: %s: order number. */
			'post_title'   => sprintf( __( 'Review for order #%s', 'panpie' ), $order->get_order_number() ),
			'post_content' => $comment,
			'post_author'  => 0,
			// Keep the day the customer wrote it: without this a Pending post has no GMT date and approving it would
			// stamp the approval day on the review (which now also shows on the product pages).
			'post_date'     => current_time( 'mysql' ),
			'post_date_gmt' => current_time( 'mysql', true ),
		), true );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, '_order_id', $order->get_id() );

		// Two submits of the same order can pass the check above at the same moment (a double tap on a slow
		// connection). Both now exist: the lowest ID stays, the other removes itself.
		$same = get_posts( array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => array_keys( self::statuses() ),
			'meta_key'       => '_order_id',
			'meta_value'     => $order->get_id(),
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		if ( $same && (int) $same[0] !== (int) $post_id ) {
			wp_delete_post( $post_id, true );
			return new WP_Error( 'manoush_or_exists', __( 'This order has already been reviewed.', 'panpie' ) );
		}

		update_post_meta( $post_id, '_rating', $rating );
		update_post_meta( $post_id, '_order_type', self::order_type( $order ) );
		update_post_meta( $post_id, '_user_id', (int) $order->get_customer_id() );
		update_post_meta( $post_id, '_customer_name', self::display_name( $order ) );

		$order->update_meta_data( self::ORDER_META, $post_id );
		$order->save_meta_data();

		/**
		 * A customer submitted a review (Pending).
		 *
		 * @param int      $post_id Review ID.
		 * @param WC_Order $order   Order.
		 */
		do_action( 'manoush_or_review_created', $post_id, $order );

		return $post_id;
	}

	/**
	 * Move a review to Pending, Approved or Rejected.
	 *
	 * @param int    $post_id Review ID.
	 * @param string $status  One of the STATUS_* constants.
	 * @return bool
	 */
	public static function set_status( $post_id, $status ) {
		if ( ! isset( self::statuses()[ $status ] ) ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return false;
		}

		if ( $post->post_status === $status ) {
			return true;
		}

		$result = wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => $status,
		), true );

		if ( is_wp_error( $result ) ) {
			return false;
		}

		update_post_meta( $post_id, '_moderated_by', get_current_user_id() );
		update_post_meta( $post_id, '_moderated_at', time() );

		return true;
	}

	/**
	 * Approved reviews for the website (Elementor widget). Only Approved ever leaves this method.
	 *
	 * The result is cached. The cache key includes a version number that Manoush_OR_Post_Type bumps
	 * whenever an approved review is added, edited, rejected, un-approved or deleted, so a moderation
	 * change shows on the site straight away.
	 *
	 * @param array $args {
	 *     @type int    $limit      1 to 50. Default 12.
	 *     @type string $orderby    date|rating. Default date.
	 *     @type string $type       all|normal|catering. Default all.
	 *     @type int    $min_rating 1 to 5. Default 1.
	 * }
	 * @return array[] Rows: id, name, rating, text, type, ts.
	 */
	public static function approved( $args = array() ) {
		$args = wp_parse_args( $args, array(
			'limit'      => 12,
			'orderby'    => 'date',
			'type'       => 'all',
			'min_rating' => 1,
		) );

		$args['limit']      = max( 1, min( 50, (int) $args['limit'] ) );
		$args['orderby']    = 'rating' === $args['orderby'] ? 'rating' : 'date';
		$args['type']       = in_array( $args['type'], array( 'normal', 'catering' ), true ) ? $args['type'] : 'all';
		$args['min_rating'] = max( 1, min( 5, (int) $args['min_rating'] ) );

		$key    = 'manoush_or_q_' . md5( wp_json_encode( $args ) . '|' . get_option( Manoush_OR_Post_Type::CACHE_VERSION_OPTION, '0' ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$query = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => self::STATUS_APPROVED,
			'posts_per_page' => $args['limit'],
			'no_found_rows'  => true,
			'meta_query'     => array( 'relation' => 'AND' ),
		);

		if ( 'all' !== $args['type'] ) {
			$query['meta_query'][] = array( 'key' => '_order_type', 'value' => $args['type'] );
		}

		if ( $args['min_rating'] > 1 ) {
			$query['meta_query'][] = array( 'key' => '_rating', 'value' => $args['min_rating'], 'compare' => '>=', 'type' => 'NUMERIC' );
		}

		if ( 'rating' === $args['orderby'] ) {
			$query['meta_key'] = '_rating';
			$query['orderby']  = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
		} else {
			$query['orderby'] = 'date';
			$query['order']   = 'DESC';
		}

		// A review with stars only counts for the store but has nothing to show on the website, so it is left out here.
		$query['suppress_filters'] = false;
		$only_text                 = static function ( $where ) {
			global $wpdb;

			return $where . " AND {$wpdb->posts}.post_content <> ''";
		};

		add_filter( 'posts_where', $only_text );
		$posts = get_posts( $query );
		remove_filter( 'posts_where', $only_text );

		$rows = array();
		foreach ( $posts as $post ) {
			$rows[] = array(
				'id'     => $post->ID,
				'name'   => (string) get_post_meta( $post->ID, '_customer_name', true ),
				'rating' => (int) get_post_meta( $post->ID, '_rating', true ),
				'text'   => (string) $post->post_content,
				'type'   => (string) get_post_meta( $post->ID, '_order_type', true ),
				'ts'     => (int) get_post_time( 'U', true, $post ),
			);
		}

		set_transient( $key, $rows, 12 * HOUR_IN_SECONDS );

		return $rows;
	}

	/**
	 * Name shown with a review: first name and last initial ("Sarah K."),
	 * "Customer" when the order has no name.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function display_name( $order ) {
		$first = trim( (string) $order->get_billing_first_name() );
		$last  = trim( (string) $order->get_billing_last_name() );

		if ( '' === $first ) {
			return __( 'Customer', 'panpie' );
		}

		if ( '' !== $last ) {
			$initial = function_exists( 'mb_substr' ) ? mb_substr( $last, 0, 1 ) : substr( $last, 0, 1 );
			return $first . ' ' . strtoupper( $initial ) . '.';
		}

		return $first;
	}

	/**
	 * Short word for a star rating, shown under the stars while the customer chooses.
	 *
	 * @param int $rating 1 to 5.
	 * @return string
	 */
	public static function rating_label( $rating ) {
		$labels = array(
			1 => __( 'Poor', 'panpie' ),
			2 => __( 'Fair', 'panpie' ),
			3 => __( 'Good', 'panpie' ),
			4 => __( 'Very good', 'panpie' ),
			5 => __( 'Excellent', 'panpie' ),
		);

		return isset( $labels[ (int) $rating ] ) ? $labels[ (int) $rating ] : '';
	}

	/**
	 * Star rating as plain characters, for admin lists.
	 *
	 * @param int $rating 0 to 5.
	 * @return string
	 */
	public static function stars( $rating ) {
		$rating = max( 0, min( 5, (int) $rating ) );
		return str_repeat( "\u{2605}", $rating ) . str_repeat( "\u{2606}", 5 - $rating );
	}
}
