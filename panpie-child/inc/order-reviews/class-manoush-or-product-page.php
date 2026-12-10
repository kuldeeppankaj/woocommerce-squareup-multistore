<?php
/**
 * Order Reviews: the product page.
 *
 * Shows what customers said about the order a product was in (the product reviews made by
 * Manoush_OR_Product_Sync): a rating badge under the price, and a "Customer Reviews" block with the average, the 5-to-1 star
 * spread and the written reviews (with "Load more"). Nothing is shown for a product with no ratings.
 *
 * There is no "Write a Review" button or form: a review comes from an order only. The default WooCommerce review tab is
 * removed and the default review form is closed on the front end (so nothing can be posted around the order flow).
 * Administrators can still manage product reviews under Products > Reviews.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Product_Page {

	const PER_PAGE = 4;
	const AJAX     = 'manoush_or_product_reviews';

	public static function init() {
		// Rating badge under the price. The default rating line is replaced by it.
		add_action( 'wp', array( __CLASS__, 'replace_default_rating' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'badge' ), 11 );

		// The block, before upsells (15) and related products (20).
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'section' ), 12 );

		// Reviews come from orders only: no review tab, no review form.
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'remove_reviews_tab' ), 99 );
		add_filter( 'comments_open', array( __CLASS__, 'close_product_comments' ), 99, 2 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::AJAX, array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX, array( __CLASS__, 'ajax' ) );
	}

	/* ----------------------------------------------------------------- Data */

	/**
	 * The numbers shown for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array{count:int,avg:float,rows:array<int,array{stars:int,count:int,pct:int}>}
	 */
	public static function summary( $product ) {
		$counts = (array) $product->get_rating_counts();
		$total  = (int) array_sum( array_map( 'intval', $counts ) );
		$rows   = array();

		for ( $stars = 5; $stars >= 1; $stars-- ) {
			$n      = isset( $counts[ $stars ] ) ? (int) $counts[ $stars ] : 0;
			$rows[] = array(
				'stars' => $stars,
				'count' => $n,
				'pct'   => $total ? (int) round( $n * 100 / $total ) : 0,
			);
		}

		return array(
			'count' => $total,
			'avg'   => (float) $product->get_average_rating(),
			'rows'  => $rows,
		);
	}

	/**
	 * Written reviews of a product, newest first (reviews with no text are left out, as on the rest of the site).
	 *
	 * @param int $product_id Product ID.
	 * @param int $page       Page, from 1.
	 * @return array{items:array[],total:int,pages:int}
	 */
	public static function reviews( $product_id, $page = 1 ) {
		$only_text = static function ( $clauses ) {
			$clauses['where'] .= " AND comment_content <> ''";
			return $clauses;
		};

		$base = array(
			'post_id' => (int) $product_id,
			'type'    => 'review',
			'status'  => 'approve',
			'parent'  => 0,
		);

		add_filter( 'comments_clauses', $only_text );
		$total    = (int) get_comments( array_merge( $base, array( 'count' => true ) ) );
		$page     = max( 1, min( (int) $page, max( 1, (int) ceil( $total / self::PER_PAGE ) ) ) );
		$comments = get_comments( array_merge( $base, array(
			'number'  => self::PER_PAGE,
			'offset'  => ( $page - 1 ) * self::PER_PAGE,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		) ) );
		remove_filter( 'comments_clauses', $only_text );

		$items = array();

		foreach ( $comments as $comment ) {
			$items[] = array(
				'name'   => (string) $comment->comment_author,
				'rating' => max( 1, min( 5, (int) get_comment_meta( $comment->comment_ID, 'rating', true ) ) ),
				'date'   => get_comment_date( 'M j, Y', $comment ),
				'text'   => (string) $comment->comment_content,
			);
		}

		return array(
			'items' => $items,
			'total' => $total,
			'pages' => (int) ceil( $total / self::PER_PAGE ),
			'page'  => $page,
		);
	}

	/** 1234 => "1.2K", 22400 => "22.4K", 999 => "999". */
	public static function compact_number( $n ) {
		$n = (int) $n;

		if ( $n >= 1000000 ) {
			return rtrim( rtrim( number_format( $n / 1000000, 1, '.', '' ), '0' ), '.' ) . 'M';
		}

		if ( $n >= 1000 ) {
			return rtrim( rtrim( number_format( $n / 1000, 1, '.', '' ), '0' ), '.' ) . 'K';
		}

		return (string) $n;
	}

	/** Stars as one line: a grey row with an olive row on top, cut at the rating. */
	public static function stars_html( $rating, $extra = '' ) {
		$rating = max( 0.0, min( 5.0, (float) $rating ) );

		return sprintf(
			'<span class="mor-rs %1$s" style="--mor-pct:%2$s%%" role="img" aria-label="%3$s"><span aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span></span>',
			esc_attr( $extra ),
			esc_attr( round( $rating / 5 * 100, 1 ) ),
			/* translators: %s: rating out of five. */
			esc_attr( sprintf( __( 'Rated %s out of 5', 'panpie' ), number_format_i18n( $rating, 1 ) ) )
		);
	}

	private static function initials( $name ) {
		$parts = preg_split( '/\s+/', trim( $name ) );
		$out   = '';

		foreach ( array_slice( array_filter( (array) $parts ), 0, 2 ) as $part ) {
			$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $part, 0, 1 ) ) : strtoupper( substr( $part, 0, 1 ) );
		}

		return '' !== $out ? $out : '?';
	}

	/* ------------------------------------------------------------- Rendering */

	/** Whether this product page shows ratings at all. */
	private static function active( $product ) {
		return $product instanceof WC_Product && wc_review_ratings_enabled() && $product->get_rating_count() > 0;
	}

	/** The badge under the price: "4.4 [star]  22.4K Customer Ratings". */
	public static function badge() {
		global $product;

		if ( ! self::active( $product ) ) {
			return;
		}

		$s = self::summary( $product );

		printf(
			'<a class="mor-badge" href="#reviews"><span class="mor-badge__score">%1$s <span aria-hidden="true">&#9733;</span></span><span class="mor-badge__text">%2$s</span></a>',
			esc_html( number_format_i18n( $s['avg'], 1 ) ),
			esc_html( sprintf(
				/* translators: %s: number of ratings, such as 3 or 22.4K. */
				_n( '%s Customer Rating', '%s Customer Ratings', $s['count'], 'panpie' ),
				self::compact_number( $s['count'] )
			) )
		);
	}

	/**
	 * The rating badge for a product card (shop, category, search, related products, home grid): "4.5 [star] (3.2K Reviews)",
	 * a link to the product's reviews. Empty for a product with no ratings, so a card stays clean until there is something to say.
	 *
	 * @param WC_Product|null $product Product; the current one when omitted.
	 * @return string HTML, escaped.
	 */
	public static function card_badge( $product = null ) {
		if ( ! $product instanceof WC_Product ) {
			global $product;
		}

		if ( ! self::active( $product ) ) {
			return '';
		}

		$count = (int) $product->get_rating_count();
		$avg   = number_format_i18n( (float) $product->get_average_rating(), 1 );
		$short = self::compact_number( $count );

		return sprintf(
			'<a class="mor-card-badge" href="%1$s" aria-label="%2$s"><span class="mor-card-badge__score">%3$s <span aria-hidden="true">&#9733;</span></span><span class="mor-card-badge__count" aria-hidden="true">(%4$s<span class="mor-card-badge__word"> %5$s</span>)</span></a>',
			esc_url( get_permalink( $product->get_id() ) . '#reviews' ),
			esc_attr( sprintf(
				/* translators: 1: average rating out of 5, 2: number of reviews, such as 3 or 3.2K. */
				_n( 'Rated %1$s out of 5, %2$s review', 'Rated %1$s out of 5, %2$s reviews', $count, 'panpie' ),
				$avg,
				$short
			) ),
			esc_html( $avg ),
			esc_html( $short ),
			esc_html( _n( 'Review', 'Reviews', $count, 'panpie' ) )
		);
	}

	/** The Customer Reviews block. */
	public static function section() {
		global $product;

		if ( ! self::active( $product ) ) {
			return;
		}

		$s    = self::summary( $product );
		$page = isset( $_GET['mor_page'] ) ? max( 1, absint( $_GET['mor_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$r    = self::reviews( $product->get_id(), $page );
		?>
		<section class="mor-pdp" id="reviews" aria-labelledby="mor-pdp-title">
			<header class="mor-pdp__head">
				<h2 id="mor-pdp-title"><?php esc_html_e( 'Customer Reviews', 'panpie' ); ?></h2>
				<p><?php esc_html_e( 'Reviews come from customers who ordered and received their food.', 'panpie' ); ?></p>
			</header>

			<div class="mor-pdp__grid">
				<div class="mor-pdp__score">
					<p class="mor-pdp__avg"><strong><?php echo esc_html( number_format_i18n( $s['avg'], 1 ) ); ?></strong> <span><?php esc_html_e( 'out of 5', 'panpie' ); ?></span></p>
					<?php echo self::stars_html( $s['avg'], 'mor-rs--lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p class="mor-pdp__based">
						<?php
						echo esc_html( sprintf(
							/* translators: %s: number of ratings, such as 3 or 22.4K. */
							_n( 'Based on %s rating', 'Based on %s ratings', $s['count'], 'panpie' ),
							self::compact_number( $s['count'] )
						) );
						?>
					</p>
				</div>

				<ul class="mor-pdp__bars" aria-label="<?php esc_attr_e( 'Ratings by number of stars', 'panpie' ); ?>">
					<?php foreach ( $s['rows'] as $row ) : ?>
						<li>
							<span class="mor-pdp__star"><?php echo esc_html( $row['stars'] ); ?> <span aria-hidden="true">&#9733;</span></span>
							<span class="mor-pdp__track" aria-hidden="true"><span style="width:<?php echo esc_attr( $row['pct'] ); ?>%"></span></span>
							<span class="mor-pdp__pct"><?php echo esc_html( $row['pct'] ); ?>%<span class="screen-reader-text"> <?php echo esc_html( sprintf( /* translators: %d: number of stars. */ _n( 'of ratings are %d star', 'of ratings are %d stars', $row['stars'], 'panpie' ), $row['stars'] ) ); ?></span></span>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="mor-pdp__reviews">
					<?php if ( $r['items'] ) : ?>
						<ul class="mor-pdp__list" data-mor-list data-product="<?php echo esc_attr( $product->get_id() ); ?>" aria-live="polite">
							<?php echo self::items_html( $r['items'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</ul>
						<?php if ( $r['page'] < $r['pages'] ) : ?>
							<p class="mor-pdp__more">
								<a class="mor-pdp__btn" href="<?php echo esc_url( add_query_arg( 'mor_page', $r['page'] + 1, get_permalink( $product->get_id() ) ) . '#reviews' ); ?>" data-mor-more data-next="<?php echo esc_attr( $r['page'] + 1 ); ?>">
									<?php esc_html_e( 'View all reviews', 'panpie' ); ?> &rarr;
								</a>
							</p>
						<?php endif; ?>
					<?php else : ?>
						<p class="mor-pdp__none"><?php esc_html_e( 'No written reviews yet.', 'panpie' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/** The list items for some reviews (also what the Load more request returns). */
	public static function items_html( $items ) {
		ob_start();

		foreach ( $items as $item ) {
			?>
			<li class="mor-pdp__item">
				<span class="mor-pdp__avatar" aria-hidden="true"><?php echo esc_html( self::initials( $item['name'] ) ); ?></span>
				<div class="mor-pdp__body">
					<p class="mor-pdp__who"><strong><?php echo esc_html( $item['name'] ); ?></strong> <?php echo self::stars_html( $item['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="mor-pdp__date"><?php echo esc_html( $item['date'] ); ?></span></p>
					<p class="mor-pdp__text"><?php echo nl2br( esc_html( $item['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				</div>
			</li>
			<?php
		}

		return (string) ob_get_clean();
	}

	/* ------------------------------------------------------------------ Hooks */

	/** The theme's own rating line (stars only) would repeat the badge. */
	public static function replace_default_rating() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		}
	}

	public static function remove_reviews_tab( $tabs ) {
		unset( $tabs['reviews'] );

		return $tabs;
	}

	/** No review form on a product page, and none can be posted from outside: reviews come from orders. */
	public static function close_product_comments( $open, $post_id ) {
		if ( is_admin() || ! $open ) {
			return $open;
		}

		return 'product' === get_post_type( $post_id ) ? false : $open;
	}

	public static function enqueue() {
		// The badge on product cards can appear on any page that lists products (home, menu, categories, search, related), so
		// its small stylesheet loads on every page of the site (not in the admin).
		$base = get_stylesheet_directory_uri() . '/inc/order-reviews/assets/';
		$dir  = MANOUSH_OR_DIR . 'assets/';

		wp_enqueue_style( 'manoush-or-card-badge', $base . 'card-badge.css', array(), filemtime( $dir . 'card-badge.css' ) );

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$product = wc_get_product( get_queried_object_id() );

		if ( ! self::active( $product ) ) {
			return;
		}

		$base = get_stylesheet_directory_uri() . '/inc/order-reviews/assets/';
		$dir  = MANOUSH_OR_DIR . 'assets/';

		wp_enqueue_style( 'manoush-or-product', $base . 'product-reviews.css', array(), filemtime( $dir . 'product-reviews.css' ) );
		wp_enqueue_script( 'manoush-or-product', $base . 'product-reviews.js', array(), filemtime( $dir . 'product-reviews.js' ), true );
		wp_localize_script( 'manoush-or-product', 'manoushOrProduct', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'action'  => self::AJAX,
			'more'    => __( 'Load more reviews', 'panpie' ),
			'failed'  => __( 'The reviews could not be loaded. Please try again.', 'panpie' ),
		) );
	}

	/** Load more: the next page of written reviews for a product. Public, read-only. */
	public static function ajax() {
		$product_id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$page       = isset( $_POST['page'] ) ? max( 1, min( 500, absint( $_POST['page'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$product    = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $product || 'publish' !== get_post_status( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'panpie' ) ), 404 );
		}

		$r = self::reviews( $product_id, $page );

		wp_send_json_success( array(
			'html' => self::items_html( $r['items'] ),
			'next' => $r['page'] < $r['pages'] ? $r['page'] + 1 : 0,
		) );
	}
}
