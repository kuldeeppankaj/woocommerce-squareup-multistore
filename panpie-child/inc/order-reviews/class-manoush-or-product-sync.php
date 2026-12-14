<?php
/**
 * Order Reviews: copy an approved order review to the products in that order.
 *
 * The order review stays the single source of truth (moderated under WooCommerce > Order Reviews). When it is Approved,
 * one standard WooCommerce product review (a comment of type "review" with a "rating") is created for every product in
 * the order, so WooCommerce works out the star average, the review count and the 5-to-1 star spread itself.
 * When the review is no longer Approved (Pending, Rejected, trashed, deleted) its copies are removed again.
 *
 * - Variations count under their parent product. Fees, shipping and deleted products are ignored.
 * - A product whose line was fully refunded does not receive the review.
 * - On the review's edit screen the administrator can untick products; those stay out (meta _excluded_products). A copy
 *   removed by hand under Products > Reviews is treated the same way, so it is not put back.
 * - Nothing here touches an order, a payment or an order status. It only runs when a review post is saved, trashed or
 *   deleted, when an order is refunded (to re-check which products still qualify), and from the "Re-apply" button.
 *
 * Review post meta used: _applied_comments (product ID => comment ID), _excluded_products (product IDs).
 * Comment meta on every copy: rating, verified, _manoush_review_id, _manoush_order_id, _manoush_order_type.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Product_Sync {

	const APPLIED_META    = '_applied_comments';
	const EXCLUDED_META   = '_excluded_products';
	const COMMENT_META    = '_manoush_review_id';
	const BACKFILL_ACTION = 'manoush_or_backfill';

	/** True while this class is changing comments itself, so its own changes are not mistaken for an administrator's. */
	private static $busy = false;

	public static function init() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'on_saved' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_deleted' ), 5 );
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_refund' ), 20, 1 );

		// A copy removed or un-approved by hand (WooCommerce > Products > Reviews) stays removed.
		add_action( 'transition_comment_status', array( __CLASS__, 'on_comment_status' ), 10, 3 );
		add_action( 'delete_comment', array( __CLASS__, 'on_comment_delete' ), 10, 2 );

		// Admin: the product tick-list on the review's edit screen, and the "Re-apply" tool on the list.
		add_action( 'add_meta_boxes_' . Manoush_OR_Review::POST_TYPE, array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_' . Manoush_OR_Review::POST_TYPE, array( __CLASS__, 'save_box' ), 10, 2 );
		add_action( 'admin_post_' . self::BACKFILL_ACTION, array( __CLASS__, 'handle_backfill' ) );
		add_action( 'admin_notices', array( __CLASS__, 'list_notice' ) );
	}

	/* ------------------------------------------------------------ The copying */

	/**
	 * Bring a review's product reviews in line with the review: create, update or remove them.
	 *
	 * Safe to run again and again: it only changes what differs.
	 *
	 * @param int $review_id Order review post ID.
	 * @return array{created:int,updated:int,removed:int}
	 */
	public static function sync( $review_id ) {
		$result = array( 'created' => 0, 'updated' => 0, 'removed' => 0 );
		$post   = get_post( (int) $review_id );

		if ( ! $post || Manoush_OR_Review::POST_TYPE !== $post->post_type ) {
			return $result;
		}

		$applied = self::applied( $post->ID );
		$rating  = max( 0, min( 5, (int) get_post_meta( $post->ID, '_rating', true ) ) );
		$wanted  = ( Manoush_OR_Review::STATUS_APPROVED === $post->post_status && $rating >= 1 ) ? self::target_products( $post->ID ) : array();
		$touched = array();

		self::$busy = true;

		try {
			foreach ( $wanted as $product_id ) {
				$data = self::comment_data( $post, $product_id, $rating );

				if ( isset( $applied[ $product_id ] ) ) {
					if ( self::update_copy( $applied[ $product_id ], $data ) ) {
						$result['updated']++;
						$touched[ $product_id ] = $product_id;
					}
					continue;
				}

				$comment_id = wp_insert_comment( wp_slash( $data ) );

				if ( $comment_id ) {
					$applied[ $product_id ] = (int) $comment_id;
					$result['created']++;
					$touched[ $product_id ] = $product_id;
				}
			}

			foreach ( $applied as $product_id => $comment_id ) {
				if ( in_array( (int) $product_id, $wanted, true ) ) {
					continue;
				}

				wp_delete_comment( $comment_id, true );
				unset( $applied[ $product_id ] );
				$result['removed']++;
				$touched[ $product_id ] = $product_id;
			}
		} finally {
			self::$busy = false;
		}

		if ( $applied ) {
			update_post_meta( $post->ID, self::APPLIED_META, $applied );
		} else {
			delete_post_meta( $post->ID, self::APPLIED_META );
		}

		self::refresh_products( $touched );

		if ( $touched ) {
			/**
			 * The star ratings of some products changed (an order review was approved, edited, removed...).
			 *
			 * @param int[] $touched Product IDs.
			 */
			do_action( 'manoush_or_product_ratings_changed', array_values( $touched ) );
		}

		return $result;
	}

	/**
	 * Products that should carry this review: the order's products, minus refunded lines, deleted products and the
	 * ones the administrator unticked.
	 *
	 * @param int $review_id Order review post ID.
	 * @return int[] Product IDs.
	 */
	public static function target_products( $review_id ) {
		$excluded = array_map( 'intval', (array) get_post_meta( $review_id, self::EXCLUDED_META, true ) );
		$out      = array();

		foreach ( self::order_products( self::review_order( $review_id ) ) as $product_id => $line ) {
			if ( ! $line['refunded'] && ! in_array( (int) $product_id, $excluded, true ) ) {
				$out[] = (int) $product_id;
			}
		}

		/**
		 * Which products receive an approved order review.
		 *
		 * @param int[] $out       Product IDs.
		 * @param int   $review_id Order review post ID.
		 */
		return array_values( array_unique( array_map( 'intval', (array) apply_filters( 'manoush_or_product_targets', $out, $review_id ) ) ) );
	}

	/**
	 * The products of an order: parent product ID => name, quantity and whether every unit was refunded.
	 *
	 * @param WC_Order|false|null $order Order.
	 * @return array<int,array{name:string,qty:float,refunded:bool}>
	 */
	public static function order_products( $order ) {
		$out = array();

		if ( ! $order instanceof WC_Order ) {
			return $out;
		}

		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			$product_id = (int) $item->get_product_id(); // The parent for a variation.

			if ( ! $product_id || 'product' !== get_post_type( $product_id ) || 'trash' === get_post_status( $product_id ) ) {
				continue;
			}

			$left = (float) $item->get_quantity() - abs( (float) $order->get_qty_refunded_for_item( $item_id ) );

			if ( ! isset( $out[ $product_id ] ) ) {
				$out[ $product_id ] = array( 'name' => get_the_title( $product_id ), 'qty' => 0.0, 'left' => 0.0 );
			}

			$out[ $product_id ]['qty']  += (float) $item->get_quantity();
			$out[ $product_id ]['left'] += $left;
		}

		foreach ( $out as $product_id => $line ) {
			$out[ $product_id ] = array(
				'name'     => $line['name'],
				'qty'      => $line['qty'],
				'refunded' => $line['left'] <= 0,
			);
		}

		return $out;
	}

	/** The order a review belongs to, or false. */
	private static function review_order( $review_id ) {
		$order_id = (int) get_post_meta( $review_id, '_order_id', true );

		return $order_id ? wc_get_order( $order_id ) : false;
	}

	/** Product ID => comment ID for the copies that still exist. */
	private static function applied( $review_id ) {
		$map = get_post_meta( $review_id, self::APPLIED_META, true );
		$out = array();

		foreach ( is_array( $map ) ? $map : array() as $product_id => $comment_id ) {
			$comment = get_comment( (int) $comment_id );

			if ( $comment && (int) $comment->comment_post_ID === (int) $product_id && (int) get_comment_meta( $comment->comment_ID, self::COMMENT_META, true ) === (int) $review_id ) {
				$out[ (int) $product_id ] = (int) $comment_id;
			}
		}

		return $out;
	}

	/** What a product review made from this order review looks like. */
	private static function comment_data( $post, $product_id, $rating ) {
		$gmt  = ( $post->post_date_gmt && '0000-00-00 00:00:00' !== $post->post_date_gmt ) ? $post->post_date_gmt : get_gmt_from_date( $post->post_date );
		$name = trim( (string) get_post_meta( $post->ID, '_customer_name', true ) );

		return array(
			'comment_post_ID'      => (int) $product_id,
			'comment_author'       => '' !== $name ? $name : __( 'Customer', 'panpie' ),
			'comment_author_email' => '', // Nothing personal is copied beyond the display name.
			'comment_author_url'   => '',
			'comment_author_IP'    => '',
			'comment_agent'        => '',
			'comment_content'      => (string) $post->post_content,
			'comment_type'         => 'review',
			'comment_parent'       => 0,
			'user_id'              => 0,
			'comment_approved'     => 1,
			'comment_date'         => $post->post_date,
			'comment_date_gmt'     => $gmt,
			'comment_meta'         => array(
				'rating'              => (int) $rating,
				'verified'            => 1, // A real, completed order.
				self::COMMENT_META    => (int) $post->ID,
				'_manoush_order_id'   => (int) get_post_meta( $post->ID, '_order_id', true ),
				'_manoush_order_type' => (string) get_post_meta( $post->ID, '_order_type', true ),
			),
		);
	}

	/** Change an existing copy only when it differs. Returns whether it changed. */
	private static function update_copy( $comment_id, $data ) {
		$comment = get_comment( $comment_id );

		if ( ! $comment ) {
			return false;
		}

		$same = (string) $comment->comment_content === (string) $data['comment_content']
			&& (string) $comment->comment_author === (string) $data['comment_author']
			&& '1' === (string) $comment->comment_approved
			&& (string) $comment->comment_date === (string) $data['comment_date']
			&& (int) get_comment_meta( $comment_id, 'rating', true ) === (int) $data['comment_meta']['rating'];

		if ( $same ) {
			return false;
		}

		wp_update_comment( wp_slash( array(
			'comment_ID'       => (int) $comment_id,
			'comment_content'  => $data['comment_content'],
			'comment_author'   => $data['comment_author'],
			'comment_approved' => 1,
			'comment_date'     => $data['comment_date'],
			'comment_date_gmt' => $data['comment_date_gmt'],
		) ) );
		update_comment_meta( $comment_id, 'rating', (int) $data['comment_meta']['rating'] );

		return true;
	}

	/** Make WooCommerce recount the stars of the products that changed. */
	private static function refresh_products( $product_ids ) {
		if ( ! class_exists( 'WC_Comments' ) ) {
			return;
		}

		foreach ( $product_ids as $product_id ) {
			WC_Comments::clear_transients( (int) $product_id );
		}
	}

	/* ------------------------------------------------------------------ Hooks */

	/** A review post was saved (new, edited, approved, rejected, trashed, restored). */
	public static function on_saved( $post_id, $post ) {
		if ( self::$busy || ! $post || Manoush_OR_Review::POST_TYPE !== $post->post_type || 'auto-draft' === $post->post_status ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		self::sync( $post_id );
	}

	/** A review is deleted for good: its copies go too. */
	public static function on_deleted( $post_id ) {
		if ( Manoush_OR_Review::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$touched = array();

		self::$busy = true;

		try {
			foreach ( self::applied( $post_id ) as $product_id => $comment_id ) {
				wp_delete_comment( $comment_id, true );
				$touched[ $product_id ] = $product_id;
			}
		} finally {
			self::$busy = false;
		}

		delete_post_meta( $post_id, self::APPLIED_META );
		self::refresh_products( $touched );
	}

	/** An order was refunded: re-check which products of an approved review still qualify. */
	public static function on_refund( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$review_id = (int) $order->get_meta( Manoush_OR_Review::ORDER_META );

		if ( $review_id && Manoush_OR_Review::STATUS_APPROVED === get_post_status( $review_id ) ) {
			self::sync( $review_id );
		}
	}

	/** An administrator un-approved, spammed or trashed one of the copies: that product stays out. */
	public static function on_comment_status( $new_status, $old_status, $comment ) {
		if ( self::$busy || 'approved' === $new_status || ! $comment ) {
			return;
		}

		self::leave_out( $comment );
	}

	/** An administrator deleted one of the copies: that product stays out. */
	public static function on_comment_delete( $comment_id, $comment = null ) {
		if ( self::$busy ) {
			return;
		}

		$comment = $comment ? $comment : get_comment( $comment_id );

		if ( $comment ) {
			self::leave_out( $comment );
		}
	}

	private static function leave_out( $comment ) {
		$review_id = (int) get_comment_meta( $comment->comment_ID, self::COMMENT_META, true );

		if ( ! $review_id || Manoush_OR_Review::POST_TYPE !== get_post_type( $review_id ) ) {
			return;
		}

		$excluded   = array_map( 'intval', (array) get_post_meta( $review_id, self::EXCLUDED_META, true ) );
		$excluded[] = (int) $comment->comment_post_ID;

		update_post_meta( $review_id, self::EXCLUDED_META, array_values( array_unique( array_filter( $excluded ) ) ) );
	}

	/* --------------------------------------------------------- Review edit screen */

	public static function meta_box() {
		add_meta_box( 'manoush_or_products', __( 'Products this review applies to', 'panpie' ), array( __CLASS__, 'box_products' ), Manoush_OR_Review::POST_TYPE, 'normal', 'default' );
	}

	public static function box_products( $post ) {
		$order    = self::review_order( $post->ID );
		$lines    = self::order_products( $order );
		$excluded = array_map( 'intval', (array) get_post_meta( $post->ID, self::EXCLUDED_META, true ) );
		$applied  = self::applied( $post->ID );

		wp_nonce_field( 'manoush_or_prod_' . $post->ID, 'manoush_or_prod_nonce' );

		if ( ! $lines ) {
			echo '<p>' . esc_html__( 'This order has no products that can carry a review.', 'panpie' ) . '</p>';
			return;
		}
		?>
		<p class="description"><?php esc_html_e( 'When this review is Approved it is also shown on the product pages of the ticked products, and counts towards their star rating. Untick a product to keep the review off it, then click Update.', 'panpie' ); ?></p>
		<ul class="mor-products">
			<?php foreach ( $lines as $product_id => $line ) : ?>
				<?php
				$is_on = ! in_array( (int) $product_id, $excluded, true );
				?>
				<li>
					<label>
						<input type="checkbox" name="manoush_or_products[]" value="<?php echo esc_attr( $product_id ); ?>" <?php checked( $is_on && ! $line['refunded'] ); ?> <?php disabled( $line['refunded'] ); ?> />
						<?php echo esc_html( $line['name'] ); ?> <span class="description">&times; <?php echo esc_html( wc_format_decimal( $line['qty'], 0 ) ); ?></span>
					</label>
					<?php if ( $line['refunded'] ) : ?>
						<span class="mor-tag"><?php esc_html_e( 'Refunded: not included', 'panpie' ); ?></span>
					<?php elseif ( isset( $applied[ $product_id ] ) ) : ?>
						<span class="mor-pill mor-pill--publish"><?php esc_html_e( 'Shown on the product', 'panpie' ); ?></span>
					<?php elseif ( ! $is_on ) : ?>
						<span class="mor-pill"><?php esc_html_e( 'Left out', 'panpie' ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<style>.mor-products{margin:8px 0 0}.mor-products li{margin:0 0 6px}.mor-products .mor-pill,.mor-products .mor-tag{margin-left:8px}</style>
		<?php
	}

	/** Save the tick-list. Runs before the sync (which waits for wp_after_insert_post). */
	public static function save_box( $post_id, $post ) {
		unset( $post );

		if (
			! isset( $_POST['manoush_or_prod_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['manoush_or_prod_nonce'] ) ), 'manoush_or_prod_' . $post_id ) ||
			! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$checked  = isset( $_POST['manoush_or_products'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['manoush_or_products'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$excluded = array();

		foreach ( self::order_products( self::review_order( $post_id ) ) as $product_id => $line ) {
			// A refunded line cannot be ticked (it is shown disabled): leave whatever was decided for it.
			if ( $line['refunded'] ) {
				if ( in_array( (int) $product_id, array_map( 'intval', (array) get_post_meta( $post_id, self::EXCLUDED_META, true ) ), true ) ) {
					$excluded[] = (int) $product_id;
				}
				continue;
			}

			if ( ! in_array( (int) $product_id, $checked, true ) ) {
				$excluded[] = (int) $product_id;
			}
		}

		if ( $excluded ) {
			update_post_meta( $post_id, self::EXCLUDED_META, $excluded );
		} else {
			delete_post_meta( $post_id, self::EXCLUDED_META );
		}
	}

	/* ------------------------------------------------------------ Re-apply tool */

	/** Count of approved reviews, with the button, above the Order Reviews list. */
	public static function list_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'edit-' . Manoush_OR_Review::POST_TYPE !== $screen->id || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( isset( $_GET['mor_applied'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html( sprintf(
					/* translators: 1: reviews checked, 2: product reviews created, 3: updated, 4: removed. */
					__( 'Approved order reviews applied to their products: %1$d reviews checked, %2$d product reviews created, %3$d updated, %4$d removed.', 'panpie' ),
					absint( $_GET['mor_applied'] ), // phpcs:ignore WordPress.Security.NonceVerification
					isset( $_GET['mor_created'] ) ? absint( $_GET['mor_created'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
					isset( $_GET['mor_updated'] ) ? absint( $_GET['mor_updated'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
					isset( $_GET['mor_removed'] ) ? absint( $_GET['mor_removed'] ) : 0 // phpcs:ignore WordPress.Security.NonceVerification
				) )
			);
		}

		$url = wp_nonce_url( add_query_arg( 'action', self::BACKFILL_ACTION, admin_url( 'admin-post.php' ) ), self::BACKFILL_ACTION );
		?>
		<div class="notice notice-info">
			<p>
				<?php esc_html_e( 'An Approved order review is also shown on the product pages of the products in that order and counts towards their star rating. This happens by itself when you approve a review.', 'panpie' ); ?>
				<a class="button" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Re-apply all approved reviews to products', 'panpie' ); ?></a>
			</p>
		</div>
		<?php
	}

	/** Run the sync for every approved review (safe to repeat: only differences are changed). */
	public static function handle_backfill() {
		check_admin_referer( self::BACKFILL_ACTION );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'panpie' ), '', array( 'response' => 403 ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$totals = array( 'created' => 0, 'updated' => 0, 'removed' => 0 );
		$ids    = get_posts( array(
			'post_type'      => Manoush_OR_Review::POST_TYPE,
			'post_status'    => Manoush_OR_Review::STATUS_APPROVED,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );

		foreach ( $ids as $review_id ) {
			foreach ( self::sync( $review_id ) as $key => $n ) {
				$totals[ $key ] += $n;
			}
		}

		wp_safe_redirect( add_query_arg(
			array(
				'post_type'   => Manoush_OR_Review::POST_TYPE,
				'mor_applied' => count( $ids ),
				'mor_created' => $totals['created'],
				'mor_updated' => $totals['updated'],
				'mor_removed' => $totals['removed'],
			),
			admin_url( 'edit.php' )
		) );
		exit;
	}
}
