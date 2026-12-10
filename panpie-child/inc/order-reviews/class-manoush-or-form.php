<?php
/**
 * Order Reviews: the "Rate your order" page and form.
 *
 * A real WordPress page (slug `rate-order`, created on first admin load) holds the shortcode
 * [manoush_rate_order]. That keeps the parent theme's banner, title and layout working and lets
 * the page be edited like any other.
 *
 * WHO MAY REVIEW AN ORDER
 *   - Anyone holding the order key in the link (guests; the email contains it). This is the same
 *     proof WooCommerce itself accepts for guest order pages.
 *   - A logged-in customer who owns the order (the link then needs no key).
 *   Every other case sees one generic "link not valid" message, so order numbers cannot be probed.
 *
 * The page is never cached or indexed, and sends a Referrer-Policy header so the key in the URL
 * is not passed on to other sites.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Form {

	const SHORTCODE   = 'manoush_rate_order';
	const PAGE_OPTION = 'manoush_or_page_id';
	const SLUG        = 'rate-order';

	const FIELD_RATING   = 'manoush_rating';
	const FIELD_COMMENT  = 'manoush_comment';
	const FIELD_TRAP     = 'manoush_website'; // Honeypot: real visitors never see or fill it.
	const FIELD_TS       = 'manoush_ts';
	const MIN_SECONDS    = 3;                 // Faster than this is a bot.
	const MAX_SECONDS    = DAY_IN_SECONDS;    // Older form: reload it.
	const RATE_LIMIT     = 10;                // Submissions per IP per hour.

	/** @var array Errors and typed values carried from the submit to the page render. */
	private static $state = array(
		'errors' => array(),
		'values' => array(),
	);

	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
		add_action( 'template_redirect', array( __CLASS__, 'on_template_redirect' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'hide_from_sitemap' ), 10, 2 );
	}

	/* ------------------------------------------------------------- The page */

	/** Create the page once. If someone deletes it, it comes back on the next admin load. */
	public static function ensure_page() {
		$id = (int) get_option( self::PAGE_OPTION );
		if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}

		$existing = get_page_by_path( self::SLUG );
		if ( $existing ) {
			update_option( self::PAGE_OPTION, $existing->ID, false );
			return;
		}

		$new = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Rate your order', 'panpie' ),
			'post_name'    => self::SLUG,
			'post_content' => '[' . self::SHORTCODE . ']',
		) );

		if ( $new && ! is_wp_error( $new ) ) {
			update_option( self::PAGE_OPTION, $new, false );
		}
	}

	/** @return string URL of the review page. */
	public static function page_url() {
		$id = (int) get_option( self::PAGE_OPTION );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}

		return home_url( '/' . self::SLUG . '/' );
	}

	/**
	 * Link to the review form for an order.
	 *
	 * @param WC_Order $order    Order.
	 * @param bool     $with_key Include the order key (emails, guests). Logged-in owners do not need it.
	 * @return string
	 */
	public static function review_url( $order, $with_key = true ) {
		$args = array( 'order' => $order->get_id() );
		if ( $with_key ) {
			$args['key'] = $order->get_order_key();
		}

		return add_query_arg( $args, self::page_url() );
	}

	/** Is the current request the page that shows the form? */
	public static function is_form_page() {
		if ( ! is_singular( 'page' ) ) {
			return false;
		}

		$post = get_queried_object();
		return $post instanceof WP_Post && has_shortcode( $post->post_content, self::SHORTCODE );
	}

	public static function robots( $robots ) {
		if ( self::is_form_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['index'], $robots['follow'] );
		}

		return $robots;
	}

	public static function hide_from_sitemap( $args, $post_type ) {
		$id = (int) get_option( self::PAGE_OPTION );
		if ( 'page' === $post_type && $id ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), array( $id ) );
		}

		return $args;
	}

	public static function enqueue() {
		if ( ! self::is_form_page() ) {
			return;
		}

		$base = get_stylesheet_directory_uri() . '/inc/order-reviews/assets/';
		$dir  = MANOUSH_OR_DIR . 'assets/';

		wp_enqueue_style( 'manoush-or-rate', $base . 'rate-order.css', array(), filemtime( $dir . 'rate-order.css' ) );
		wp_enqueue_script( 'manoush-or-rate', $base . 'rate-order.js', array(), filemtime( $dir . 'rate-order.js' ), true );
	}

	/* ----------------------------------------------------------- Access */

	/**
	 * Find the order for this request and decide whether the visitor may review it.
	 *
	 * @param int|null    $order_id Order ID; null reads it from the page address (the standalone review page).
	 * @param string|null $key      Order key; null reads it from the page address.
	 * @return array { order: WC_Order|null, key: string } order is null when access is refused.
	 */
	public static function resolve_access( $order_id = null, $key = null ) {
		if ( null === $order_id ) {
			$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		}

		$order_id = absint( $order_id );
		$key      = (string) $key;

		$none = array( 'order' => null, 'key' => '' );

		if ( ! $order_id ) {
			return $none;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			return $none;
		}

		if ( '' !== $key && hash_equals( (string) $order->get_order_key(), $key ) ) {
			return array( 'order' => $order, 'key' => $key );
		}

		if ( is_user_logged_in() && $order->get_customer_id() && (int) $order->get_customer_id() === get_current_user_id() ) {
			return array( 'order' => $order, 'key' => '' );
		}

		return $none;
	}

	/* --------------------------------------------------------- Submitting */

	public static function on_template_redirect() {
		if ( ! self::is_form_page() ) {
			return;
		}

		// Never cache: the page holds a nonce and a private order link.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'Referrer-Policy: same-origin' );

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['manoush_or_submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		$result = self::process_submission();

		if ( ! empty( $result['done'] ) && ! empty( $result['order'] ) ) {
			// Post/Redirect/Get: a refresh cannot submit twice.
			wp_safe_redirect( add_query_arg( 'done', '1', self::review_url( $result['order'], '' !== $result['key'] ) ) );
			exit;
		}

		self::$state['errors'] = $result['errors'];
		self::$state['values'] = $result['values'];
	}

	/**
	 * What a submitted review form sent.
	 *
	 * @param bool $from_post True when the order and key were posted too (the pop-up and inline forms, by AJAX); false
	 *                        when they are in the page address (the standalone review page).
	 * @return array order, key, rating, comment, nonce, ts, trap.
	 */
	public static function read_request( $from_post = false ) {
		$source    = $from_post ? $_POST : $_GET; // phpcs:ignore WordPress.Security.NonceVerification
		$order_key = $from_post ? 'manoush_order' : 'order';
		$key_key   = $from_post ? 'manoush_key' : 'key';

		return array(
			'order'   => isset( $source[ $order_key ] ) ? absint( $source[ $order_key ] ) : 0,
			'key'     => isset( $source[ $key_key ] ) ? sanitize_text_field( wp_unslash( $source[ $key_key ] ) ) : '',
			'rating'  => isset( $_POST[ self::FIELD_RATING ] ) ? absint( $_POST[ self::FIELD_RATING ] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification
			'comment' => isset( $_POST[ self::FIELD_COMMENT ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ self::FIELD_COMMENT ] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'nonce'   => isset( $_POST['manoush_or_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['manoush_or_nonce'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'ts'      => isset( $_POST[ self::FIELD_TS ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD_TS ] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'trap'    => ! empty( $_POST[ self::FIELD_TRAP ] ), // phpcs:ignore WordPress.Security.NonceVerification
		);
	}

	/**
	 * Validate and save a submitted review. Does not redirect or output, so it can be tested.
	 *
	 * @param array|null $request What the form sent (see read_request()); null reads the standalone page's request.
	 * @return array { done: bool, order: WC_Order|null, key: string, errors: string[], values: array }
	 */
	public static function process_submission( $request = null ) {
		$request = null === $request ? self::read_request( false ) : $request;
		$access  = self::resolve_access( $request['order'], $request['key'] );
		$order   = $access['order'];

		$values = array(
			'rating'  => (int) $request['rating'],
			'comment' => (string) $request['comment'],
		);

		$fail = function ( $message ) use ( $order, $access, $values ) {
			return array( 'done' => false, 'order' => $order, 'key' => $access['key'], 'errors' => array( $message ), 'values' => $values );
		};

		if ( ! $order ) {
			return $fail( __( 'This review link is not valid.', 'panpie' ) );
		}

		if ( ! wp_verify_nonce( $request['nonce'], 'manoush_or_submit_' . $order->get_id() ) ) {
			return $fail( __( 'Your session expired. Please check your review and submit again.', 'panpie' ) );
		}

		// Honeypot: pretend it worked, save nothing.
		if ( ! empty( $request['trap'] ) ) {
			return array( 'done' => true, 'order' => $order, 'key' => $access['key'], 'errors' => array(), 'values' => $values );
		}

		if ( ! self::timing_ok( $order, $request['ts'] ) ) {
			return $fail( __( 'Please check your review and submit again.', 'panpie' ) );
		}

		if ( self::rate_limited( $order ) ) {
			return $fail( __( 'Too many attempts. Please try again later.', 'panpie' ) );
		}

		$review_id = Manoush_OR_Review::create( $order, $values['rating'], $values['comment'] );
		if ( is_wp_error( $review_id ) ) {
			return $fail( $review_id->get_error_message() );
		}

		return array( 'done' => true, 'order' => $order, 'key' => $access['key'], 'errors' => array(), 'values' => $values );
	}

	/** The form carries a signed timestamp. Too fast means a bot; too old or forged means reload. */
	private static function timing_ok( $order, $raw ) {
		$bits = explode( '.', (string) $raw );
		if ( 2 !== count( $bits ) || ! ctype_digit( $bits[0] ) ) {
			return false;
		}

		if ( ! hash_equals( self::sign( (int) $bits[0], $order ), $bits[1] ) ) {
			return false;
		}

		$age = time() - (int) $bits[0];
		return $age >= self::MIN_SECONDS && $age <= self::MAX_SECONDS;
	}

	private static function sign( $issued, $order ) {
		return wp_hash( $issued . '|' . $order->get_id(), 'nonce' );
	}

	/** The signed "form issued at" value every review form carries (the speed check reads it back). */
	public static function ts_value( $order ) {
		$issued = time();

		return $issued . '.' . self::sign( $issued, $order );
	}

	/**
	 * Counts submit attempts per ORDER. (Not per IP: behind a proxy or CDN every visitor can share one IP,
	 * and a per-IP limit would then lock out the whole site.) A review needs the order's key anyway.
	 */
	private static function rate_limited( $order ) {
		$key = 'manoush_or_rl_' . (int) $order->get_id();
		$n   = (int) get_transient( $key );

		if ( $n >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}

	/* ------------------------------------------------------------ Rendering */

	/** Shortcode output. */
	public static function render() {
		$access = self::resolve_access();
		$order  = $access['order'];

		ob_start();
		echo '<div class="mor-rate">';

		if ( ! $order ) {
			self::notice(
				__( 'This review link is not valid', 'panpie' ),
				__( 'The link may be incomplete or out of date. If you have an account, sign in and rate your order from My Account.', 'panpie' ),
				'error',
				array( 'url' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ), 'label' => __( 'Go to My Account', 'panpie' ) )
			);
		} else {
			self::render_order( $order, $access['key'] );
		}

		echo '</div>';

		return ob_get_clean();
	}

	private static function render_order( $order, $key ) {
		$existing = Manoush_OR_Review::get_for_order( $order );

		if ( $existing ) {
			// The customer's own review (right after sending it without JavaScript, or on a later visit).
			echo '<section class="mor-inline">' . Manoush_OR_Compact::done_html( $order, $existing, isset( $_GET['done'] ) ) . '</section>'; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		if ( ! $order->has_status( 'completed' ) ) {
			self::notice(
				__( 'Not ready to review yet', 'panpie' ),
				__( 'You can rate your order once it has been picked up.', 'panpie' ),
				'info'
			);
			self::order_card( $order );
			return;
		}

		// The same compact form as the pop-up and the thank-you page. This page also takes the plain post of that form (without
		// JavaScript), and shows its messages and what was typed.
		$opts = array(
			'rating'  => (int) ( self::$state['values']['rating'] ?? 0 ),
			'comment' => (string) ( self::$state['values']['comment'] ?? '' ),
			'errors'  => self::$state['errors'],
		);

		echo '<section class="mor-inline">' . Manoush_OR_Compact::form_html( $order, $key, $opts ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** The round check badge with rays, drawn inline so it takes the brand colour and needs no image. */
	private static function badge() {
		?>
		<svg class="mor-badge" viewBox="0 0 160 72" width="160" height="72" aria-hidden="true" focusable="false">
			<g class="mor-badge__rays" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round">
				<path d="M28 14l12 8M18 36h20M28 58l12-8M132 14l-12 8M142 36h-20M132 58l-12-8"/>
			</g>
			<circle cx="80" cy="36" r="26" fill="currentColor"/>
			<path d="M68 37l9 9 16-18" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
		<?php
	}

	private static function notice( $title, $text, $type, $button = null ) {
		?>
		<div class="mor-notice mor-notice--<?php echo esc_attr( $type ); ?>" role="<?php echo 'error' === $type ? 'alert' : 'status'; ?>">
			<?php
			if ( 'success' === $type ) {
				self::badge();
			}
			?>
			<h2 class="mor-notice__title"><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $text ); ?></p>
			<?php if ( $button ) : ?>
				<a class="mor-btn" href="<?php echo esc_url( $button['url'] ); ?>"><?php echo esc_html( $button['label'] ); ?></a>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Which order is being reviewed. */
	private static function order_card( $order ) {
		$names = array();
		foreach ( $order->get_items() as $item ) {
			$names[] = $item->get_name();
		}
		$shown = array_slice( $names, 0, 3 );
		$more  = count( $names ) - count( $shown );
		?>
		<div class="mor-order">
			<div class="mor-order__head">
				<strong>
					<?php
					/* translators: %s: order number. */
					echo esc_html( sprintf( __( 'Order #%s', 'panpie' ), $order->get_order_number() ) );
					?>
				</strong>
				<?php echo function_exists( 'manoush_cat_tag' ) ? manoush_cat_tag( $order ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="mor-order__date"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
			</div>
			<?php if ( $shown ) : ?>
				<p class="mor-order__items">
					<?php
					echo esc_html( implode( ', ', $shown ) );
					if ( $more > 0 ) {
						/* translators: %d: number of other items. */
						echo esc_html( sprintf( _n( ' and %d more item', ' and %d more items', $more, 'panpie' ), $more ) );
					}
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
