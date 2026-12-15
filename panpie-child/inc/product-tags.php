<?php
/**
 * Product tags on the menu: chips on the cards, a tag filter above the grid, and tag names in search.
 *
 * Uses WooCommerce's own product tags (Products > Tags, or the Tags box / Bulk edit on the product list), so there is
 * no new data. Admin tags a product "Cheese", "Sujuk", "Veg" ... and it shows up three ways:
 *
 *   1. Small chips on each product card (shop / menu / tag pages and search results only; at most 3 per card).
 *   2. A "Filter by" row of tag links above the grid. Each link opens that tag's page (a normal, paginated product
 *      list), so every existing rule (store availability, hidden catering items, sorting, pagination) applies by
 *      itself. The row lists the tags that products in the current list have, with how many.
 *   3. Search: a word that matches a product's tag finds the product, as well as a word in its title or text.
 *
 * Everything is additive. If no product has a tag, nothing is shown and search behaves as before.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_Product_Tags {

	const TAXONOMY = 'product_tag';
	const CHIP_MAX = 3;

	public static function init() {
		add_filter( 'posts_search', array( __CLASS__, 'search_tag_names' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 31 );
	}

	/** Pages where chips and the filter are shown. */
	public static function is_listing() {
		return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_search() );
	}

	/* ----------------------------------------------------------- Assets */

	public static function enqueue() {
		if ( ! self::is_listing() ) {
			return;
		}

		$dir = get_stylesheet_directory() . '/assets/';
		$url = get_stylesheet_directory_uri() . '/assets/';

		wp_enqueue_style( 'manoush-product-tags', $url . 'product-tags.css', array(), file_exists( $dir . 'product-tags.css' ) ? filemtime( $dir . 'product-tags.css' ) : null );
	}

	/* ------------------------------------------------------------ Cards */

	/**
	 * Tags of a product, empty array if none.
	 *
	 * @param int $product_id Product ID.
	 * @return WP_Term[]
	 */
	public static function terms( $product_id ) {
		$terms = get_the_terms( $product_id, self::TAXONOMY );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}

		usort( $terms, function ( $a, $b ) {
			return strcasecmp( $a->name, $b->name );
		} );

		return $terms;
	}

	/**
	 * The chips under a card's title. Only on shop, menu, tag pages and search results.
	 *
	 * @param int $product_id Product ID.
	 * @return string HTML, escaped.
	 */
	public static function chips( $product_id ) {
		if ( ! self::is_listing() ) {
			return '';
		}

		$terms = array_slice( self::terms( $product_id ), 0, self::CHIP_MAX );
		if ( ! $terms ) {
			return '';
		}

		$html = '<ul class="manoush-tags" aria-label="' . esc_attr__( 'Tags', 'panpie' ) . '">';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$html .= '<li><a class="manoush-tag" href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a></li>';
		}

		return $html . '</ul>';
	}

	/* ----------------------------------------------------------- Filter */

	/**
	 * Tags that products in the current list have, with a count each.
	 *
	 * Re-runs the page's own query without paging or tag restriction, so it respects everything that already narrows
	 * the list (store availability, hidden catering items, search words) and does not depend on the current page.
	 *
	 * @return array<int,array{term:WP_Term,count:int}> Keyed by term ID.
	 */
	private static function tags_in_list() {
		global $wp_query;

		$vars = is_object( $wp_query ) ? $wp_query->query_vars : array();
		if ( ! $vars ) {
			return array();
		}

		foreach ( array( 'product_tag', 'tag', 'tag_id', 'tag__in', 'tag__and', 'tag_slug__in', 'tag_slug__and', 'taxonomy', 'term', 'paged', 'page', 'offset' ) as $key ) {
			unset( $vars[ $key ] );
		}
		if ( ! empty( $vars['tax_query'] ) && is_array( $vars['tax_query'] ) ) {
			foreach ( $vars['tax_query'] as $i => $clause ) {
				if ( is_array( $clause ) && isset( $clause['taxonomy'] ) && self::TAXONOMY === $clause['taxonomy'] ) {
					unset( $vars['tax_query'][ $i ] );
				}
			}
		}

		// The copied vars say nopaging = false; with posts_per_page -1 that becomes the invalid "LIMIT 0, -1".
		unset( $vars['mor_popularity'], $vars['order'] );
		$vars['post_type']              = 'product'; // On a tag page the tag restriction was what implied "product".
		$vars['orderby']                = 'ID';
		$vars['nopaging']               = true;
		$vars['posts_per_page']         = -1;
		$vars['fields']                 = 'ids';
		$vars['no_found_rows']          = true;
		$vars['update_post_meta_cache'] = false;
		$vars['update_post_term_cache'] = true;

		$query = new WP_Query( $vars );
		$tags  = array();
		foreach ( (array) $query->posts as $post_id ) {
			foreach ( self::terms( $post_id ) as $term ) {
				if ( ! isset( $tags[ $term->term_id ] ) ) {
					$tags[ $term->term_id ] = array( 'term' => $term, 'count' => 0 );
				}
				$tags[ $term->term_id ]['count']++;
			}
		}

		uasort( $tags, function ( $a, $b ) {
			return strcasecmp( $a['term']->name, $b['term']->name );
		} );

		return $tags;
	}

	/**
	 * The "Filter by" row above the grid.
	 *
	 * @return string HTML, escaped. Empty when no product in the list has a tag.
	 */
	public static function filter_bar() {
		if ( ! self::is_listing() ) {
			return '';
		}

		$tags = self::tags_in_list();
		if ( ! $tags ) {
			return '';
		}

		$current = is_tax( self::TAXONOMY ) ? (int) get_queried_object_id() : 0;

		$html  = '<nav class="manoush-tagbar" aria-label="' . esc_attr__( 'Filter by tag', 'panpie' ) . '">';
		$html .= '<span class="manoush-tagbar__label">' . esc_html__( 'Filter by:', 'panpie' ) . '</span>';
		foreach ( $tags as $row ) {
			$link = get_term_link( $row['term'] );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$is_current = $current === (int) $row['term']->term_id;
			$html      .= '<a class="manoush-tagbar__chip' . ( $is_current ? ' is-active' : '' ) . '" href="' . esc_url( $link ) . '"' . ( $is_current ? ' aria-current="page"' : '' ) . '>'
				. esc_html( $row['term']->name )
				. ' <span class="manoush-tagbar__count">' . (int) $row['count'] . '</span></a>';
		}
		if ( $current && function_exists( 'wc_get_page_permalink' ) ) {
			$html .= '<a class="manoush-tagbar__clear" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Clear filter', 'panpie' ) . '</a>';
		}

		return $html . '</nav>';
	}

	/* ----------------------------------------------------------- Search */

	/**
	 * Let a search word match a product's tag name as well as its title, excerpt and text.
	 *
	 * WordPress builds, for every word, "(title LIKE w) OR (excerpt LIKE w) OR (content LIKE w)" and ANDs the words.
	 * This adds "OR a tag of the post has a name like w" next to the content test. If the clause is not in the
	 * expected shape, the search is left exactly as WordPress built it.
	 *
	 * @param string   $search SQL.
	 * @param WP_Query $query  Query.
	 * @return string
	 */
	public static function search_tag_names( $search, $query ) {
		global $wpdb;

		if ( '' === $search || is_admin() || ! $query instanceof WP_Query || empty( $query->query_vars['search_terms'] ) ) {
			return $search;
		}

		$n = ! empty( $query->query_vars['exact'] ) ? '' : '%';

		foreach ( $query->query_vars['search_terms'] as $term ) {
			if ( '' === $term || '-' === $term[0] ) {
				continue; // Excluded words ("-word") are left to WordPress.
			}

			$like     = $n . $wpdb->esc_like( $term ) . $n;
			$existing = $wpdb->prepare( "({$wpdb->posts}.post_content LIKE %s)", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( false === strpos( $search, $existing ) ) {
				continue;
			}

			$tag_match = $wpdb->prepare(
				"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} mtr
					INNER JOIN {$wpdb->term_taxonomy} mtt ON mtt.term_taxonomy_id = mtr.term_taxonomy_id
					INNER JOIN {$wpdb->terms} mt ON mt.term_id = mtt.term_id
					WHERE mtr.object_id = {$wpdb->posts}.ID AND mtt.taxonomy = %s AND mt.name LIKE %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::TAXONOMY,
				$like
			);

			$search = str_replace( $existing, $existing . ' OR ' . $tag_match, $search );
		}

		return $search;
	}
}

Manoush_Product_Tags::init();
