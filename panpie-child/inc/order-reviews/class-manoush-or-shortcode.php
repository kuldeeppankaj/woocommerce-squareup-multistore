<?php
/**
 * Order Reviews: the [manoush_order_reviews] shortcode.
 *
 * Shows approved reviews anywhere: the normal page editor (Shortcode block), an Elementor Shortcode widget,
 * a template or a widget area. Same cards, styling and slider as the Elementor widget (it reuses the Review
 * Cards module's CSS and script), with the options as shortcode attributes:
 *
 *   [manoush_order_reviews]
 *   [manoush_order_reviews limit="9" layout="grid" columns="3" type="catering" min_rating="4"]
 *
 * Attributes (all optional):
 *   limit       1-50, default 12
 *   type        all | normal | catering, default all
 *   min_rating  1-5, default 1
 *   orderby     date | rating, default date
 *   layout      slider | grid, default slider
 *   columns     1-4 (desktop; phones always follow the module's own responsive rules), default 3
 *   autoplay    yes | no, default no
 *   speed       milliseconds per slide, 1000-20000, default 5000
 *   arrows      yes | no, default yes
 *   dots        yes | no, default yes
 *   tag         show the Catering tag (top-right pill, catering orders only): yes | no, default yes
 *   tag_catering  text of the Catering tag, default Catering
 *   verified    show "Verified order": yes | no, default no
 *   date        show the date: yes | no, default no
 *   eyebrow, heading, description   small title, heading and text above the cards, default none
 *   empty       text shown when there are no approved reviews, default nothing
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Shortcode {

	const TAG = 'manoush_order_reviews';

	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
	}

	/** The shared CSS and slider script are registered by Elementor hooks; register them here if this page has not. */
	private static function assets() {
		if ( ! defined( 'MANOUSH_RC_URL' ) || ! defined( 'MANOUSH_RC_DIR' ) ) {
			return;
		}

		if ( ! wp_style_is( 'manoush-review-cards', 'registered' ) ) {
			wp_register_style( 'manoush-review-cards', MANOUSH_RC_URL . 'assets/review-cards.css', array(), filemtime( MANOUSH_RC_DIR . 'assets/review-cards.css' ) );
		}
		if ( ! wp_script_is( 'manoush-review-cards', 'registered' ) ) {
			wp_register_script( 'manoush-review-cards', MANOUSH_RC_URL . 'assets/review-cards.js', array(), filemtime( MANOUSH_RC_DIR . 'assets/review-cards.js' ), true );
		}
		if ( ! wp_style_is( 'manoush-order-reviews-widget', 'registered' ) && defined( 'MANOUSH_OR_WIDGET_URL' ) ) {
			wp_register_style( 'manoush-order-reviews-widget', MANOUSH_OR_WIDGET_URL . 'order-reviews-widget.css', array( 'manoush-review-cards' ), filemtime( MANOUSH_OR_WIDGET_DIR . 'order-reviews-widget.css' ) );
		}

		wp_enqueue_style( 'manoush-review-cards' );
		wp_enqueue_style( 'manoush-order-reviews-widget' );
		wp_enqueue_script( 'manoush-review-cards' );
	}

	/**
	 * The small title, heading and description above the cards. Used by the shortcode and the Elementor widget so
	 * both look the same. Empty parts are left out; nothing at all if all three are empty.
	 *
	 * @param string $eyebrow Small title.
	 * @param string $title   Heading.
	 * @param string $text    Description.
	 * @param string $tag     Heading tag (h1-h4, div, p).
	 * @return string HTML, already escaped.
	 */
	public static function heading_html( $eyebrow, $title, $text, $tag = 'h2' ) {
		$eyebrow = trim( (string) $eyebrow );
		$title   = trim( (string) $title );
		$text    = trim( (string) $text );
		$tag     = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'div', 'p' ), true ) ? $tag : 'h2';

		if ( '' === $eyebrow && '' === $title && '' === $text ) {
			return '';
		}

		$html = '<div class="mrc-head">';
		if ( '' !== $eyebrow ) {
			$html .= '<p class="mrc-head__eyebrow">' . esc_html( $eyebrow ) . '</p>';
		}
		if ( '' !== $title ) {
			$html .= '<' . $tag . ' class="mrc-head__title">' . esc_html( $title ) . '</' . $tag . '>';
		}
		if ( '' !== $text ) {
			$html .= '<p class="mrc-head__text">' . nl2br( esc_html( $text ) ) . '</p>';
		}

		return $html . '</div>';
	}

	private static function yes( $value ) {
		return in_array( strtolower( (string) $value ), array( 'yes', 'true', '1', 'on' ), true );
	}

	/**
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		if ( ! defined( 'MANOUSH_RC_URL' ) ) {
			return ''; // The Review Cards module that supplies the styling is not loaded.
		}

		$a = shortcode_atts( array(
			'limit'      => 12,
			'type'       => 'all',
			'min_rating' => 1,
			'orderby'    => 'date',
			'layout'     => 'slider',
			'columns'    => 3,
			'autoplay'   => 'no',
			'speed'      => 5000,
			'arrows'     => 'yes',
			'dots'       => 'yes',
			'tag'        => 'yes',
			'tag_catering' => 'Catering',
			'verified'   => 'no',
			'date'       => 'no',
			'eyebrow'    => '',
			'heading'    => '',
			'description' => '',
			'empty'      => '',
		), $atts, self::TAG );

		$rows = Manoush_OR_Review::approved( array(
			'limit'      => max( 1, min( 50, (int) $a['limit'] ) ),
			'orderby'    => 'rating' === $a['orderby'] ? 'rating' : 'date',
			'type'       => in_array( $a['type'], array( 'normal', 'catering' ), true ) ? $a['type'] : 'all',
			'min_rating' => max( 1, min( 5, (int) $a['min_rating'] ) ),
		) );

		if ( ! $rows ) {
			return '' !== trim( (string) $a['empty'] ) ? '<p class="mrc-empty">' . esc_html( $a['empty'] ) . '</p>' : '';
		}

		self::assets();

		$slider  = 'grid' !== $a['layout'];
		$columns = max( 1, min( 4, (int) $a['columns'] ) );
		$class   = 'mrc mrc--orders ' . ( $slider ? 'mrc--slider' : 'mrc--grid' );
		$style   = 3 !== $columns ? ' style="--mrc-cols:' . (int) $columns . ';"' : '';
		$star    = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.2l2.9 6.1 6.7.9-4.9 4.6 1.2 6.6L12 17.1l-5.9 3.3 1.2-6.6L2.4 9.2l6.7-.9z"/></svg>';

		$attrs = '';
		if ( $slider ) {
			$attrs = sprintf(
				' data-autoplay="%1$s" data-speed="%2$d" data-pause="1" data-loop="0" data-arrows="%3$s" data-dots="%4$s" data-prev-icon="" data-next-icon="" role="region" aria-roledescription="carousel" aria-label="%5$s"',
				self::yes( $a['autoplay'] ) ? '1' : '0',
				max( 1000, min( 20000, (int) $a['speed'] ) ),
				self::yes( $a['arrows'] ) ? '1' : '0',
				self::yes( $a['dots'] ) ? '1' : '0',
				esc_attr__( 'Customer reviews', 'panpie' )
			);
		}

		ob_start();
		echo self::heading_html( $a['eyebrow'], $a['heading'], $a['description'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="<?php echo esc_attr( $class ); ?>"<?php echo $style . $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="mrc__track">
				<?php foreach ( $rows as $row ) : ?>
					<?php $rating = max( 1, min( 5, (int) $row['rating'] ) ); ?>
					<article class="mrc__card">
						<?php if ( self::yes( $a['tag'] ) && 'catering' === $row['type'] && '' !== trim( (string) $a['tag_catering'] ) ) : ?>
							<span class="mrc__badge mrc__badge--catering"><?php echo esc_html( trim( (string) $a['tag_catering'] ) ); ?></span>
						<?php endif; ?>

						<header class="mrc__head">
							<div class="mrc__who">
								<p class="mrc__name"><?php echo esc_html( $row['name'] ); ?></p>
								<?php
								$bits = array();
								if ( self::yes( $a['verified'] ) ) {
									$bits[] = esc_html__( 'Verified order', 'panpie' );
								}
								if ( self::yes( $a['date'] ) && $row['ts'] ) {
									$bits[] = esc_html( date_i18n( get_option( 'date_format' ), $row['ts'] ) );
								}
								if ( $bits ) {
									echo '<p class="mrc__meta">' . implode( ' &middot; ', $bits ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							</div>
						</header>

						<div class="mrc__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>">
							<?php
							for ( $i = 1; $i <= 5; $i++ ) {
								echo '<span class="mrc__star' . ( $i <= $rating ? '' : ' is-off' ) . '">' . $star . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</div>

						<p class="mrc__text"><?php echo esc_html( $row['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
