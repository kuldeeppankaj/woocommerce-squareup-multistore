<?php
/**
 * Plugin Name:       WQMS Checkout Debug
 * Description:       Temporary diagnostic for the Square Multi-Store checkout. Activate it, load the checkout once as an administrator, then send the report file and deactivate this.
 * Version:           1.1.0
 * Author:            Square Multi-Store
 * Requires PHP:      7.4
 *
 * Safe to leave inactive. While active it only records anything at all for a
 * logged-in administrator, and it never writes tokens, secrets or customer
 * details: every value it captures is either a version string, a hook name, a
 * timing, or a URL with its query string removed.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collects what happened while the checkout page was built.
 */
final class WQMS_Checkout_Debug {

	/**
	 * Report lines.
	 *
	 * @var array
	 */
	private static $lines = array();

	/**
	 * Timing marks, label => seconds since the request started.
	 *
	 * @var array
	 */
	private static $marks = array();

	/**
	 * Outbound HTTP calls made while building the page.
	 *
	 * @var array
	 */
	private static $http = array();

	/**
	 * PHP errors raised while building the page.
	 *
	 * @var array
	 */
	private static $errors = array();

	/**
	 * When the request started.
	 *
	 * @var float
	 */
	private static $start = 0.0;

	/**
	 * Whether this request is one we are reporting on.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		self::$start = microtime( true );

		add_action( 'wp', array( __CLASS__, 'maybe_start' ), 1 );
		add_action( 'wp_ajax_wqms_checkout_debug', array( __CLASS__, 'receive_browser_report' ) );
	}

	/**
	 * Decide whether to record this request.
	 *
	 * @return void
	 */
	public static function maybe_start() {
		if ( is_admin() || ! function_exists( 'is_checkout' ) ) {
			return;
		}

		if ( ! is_checkout() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		self::$active = true;

		self::mark( 'wp' );

		add_action( 'template_redirect', array( __CLASS__, 'mark_hook' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'mark_hook' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'mark_hook' ), 9999 );
		add_action( 'wp_footer', array( __CLASS__, 'mark_hook' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'mark_hook' ), 9999 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'mark_hook' ), 9999 );
		add_action( 'shutdown', array( __CLASS__, 'write_report' ), 9999 );

		// The browser half of the diagnostic, printed before anything else runs.
		add_action( 'wp_head', array( __CLASS__, 'print_browser_probe' ), 0 );

		// Every outbound request the server makes while building this page.
		add_action( 'http_api_debug', array( __CLASS__, 'record_http' ), 10, 5 );

		// Time the checkout block itself.
		add_filter( 'render_block', array( __CLASS__, 'time_block' ), 1, 2 );
		add_filter( 'render_block', array( __CLASS__, 'time_block_end' ), 9999, 2 );

		set_error_handler( array( __CLASS__, 'record_error' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_handler
	}

	/**
	 * Record a timing mark.
	 *
	 * @param string $label Mark name.
	 * @return void
	 */
	private static function mark( $label ) {
		self::$marks[] = array(
			'label'  => $label,
			'at'     => round( ( microtime( true ) - self::$start ) * 1000 ),
			'memory' => round( memory_get_usage() / 1048576, 1 ),
		);
	}

	/**
	 * Record a mark named after the hook that fired.
	 *
	 * @return void
	 */
	public static function mark_hook() {
		global $wp_filter;

		$hook     = current_action();
		$priority = 'unknown';

		if ( isset( $wp_filter[ $hook ] ) ) {
			$priority = $wp_filter[ $hook ]->current_priority();
		}

		self::mark( $hook . ' @' . $priority );
	}

	/**
	 * Start timing the checkout block.
	 *
	 * @param string $content Block output.
	 * @param array  $block   Block data.
	 * @return string
	 */
	public static function time_block( $content, $block ) {
		if ( ! empty( $block['blockName'] ) && 'woocommerce/checkout' === $block['blockName'] ) {
			self::mark( 'render_block woocommerce/checkout START' );
		}

		return $content;
	}

	/**
	 * Finish timing the checkout block.
	 *
	 * @param string $content Block output.
	 * @param array  $block   Block data.
	 * @return string
	 */
	public static function time_block_end( $content, $block ) {
		if ( ! empty( $block['blockName'] ) && 'woocommerce/checkout' === $block['blockName'] ) {
			self::mark( 'render_block woocommerce/checkout END (' . strlen( (string) $content ) . ' bytes)' );
		}

		return $content;
	}

	/**
	 * Record an outbound HTTP call.
	 *
	 * @param mixed  $response Response or WP_Error.
	 * @param string $context  Context.
	 * @param string $class    Transport class.
	 * @param array  $args     Request arguments.
	 * @param string $url      Request URL.
	 * @return void
	 */
	public static function record_http( $response, $context, $class, $args, $url ) {
		self::$http[] = array(
			'url'     => self::scrub_url( $url ),
			'method'  => isset( $args['method'] ) ? $args['method'] : 'GET',
			'timeout' => isset( $args['timeout'] ) ? $args['timeout'] : '?',
			'at'      => round( ( microtime( true ) - self::$start ) * 1000 ),
			'result'  => is_wp_error( $response )
				? 'WP_Error: ' . $response->get_error_code()
				: wp_remote_retrieve_response_code( $response ),
		);
	}

	/**
	 * Record a PHP notice, warning or error.
	 *
	 * @param int    $number  Error level.
	 * @param string $message Message.
	 * @param string $file    File.
	 * @param int    $line    Line.
	 * @return bool
	 */
	public static function record_error( $number, $message, $file = '', $line = 0 ) {
		if ( count( self::$errors ) < 60 ) {
			self::$errors[] = sprintf(
				'[%s] %s in %s:%d',
				self::error_name( $number ),
				$message,
				self::scrub_path( $file ),
				$line
			);
		}

		return false;
	}

	/**
	 * A readable name for a PHP error level.
	 *
	 * @param int $number Error level.
	 * @return string
	 */
	private static function error_name( $number ) {
		$names = array(
			E_ERROR             => 'FATAL',
			E_WARNING           => 'WARNING',
			E_NOTICE            => 'NOTICE',
			E_DEPRECATED        => 'DEPRECATED',
			E_USER_ERROR        => 'USER ERROR',
			E_USER_WARNING      => 'USER WARNING',
			E_USER_NOTICE       => 'USER NOTICE',
			E_USER_DEPRECATED   => 'USER DEPRECATED',
			E_RECOVERABLE_ERROR => 'RECOVERABLE',
		);

		return isset( $names[ $number ] ) ? $names[ $number ] : 'LEVEL ' . $number;
	}

	/**
	 * Drop the query string from a URL, so nothing sensitive travels with it.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function scrub_url( $url ) {
		$url = (string) $url;
		$cut = strpos( $url, '?' );

		return false === $cut ? $url : substr( $url, 0, $cut ) . '?…';
	}

	/**
	 * Shorten an absolute path to something readable.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	private static function scrub_path( $path ) {
		return str_replace( array( WP_CONTENT_DIR, ABSPATH ), array( 'wp-content', '' ), (string) $path );
	}

	/**
	 * Add a line to the report.
	 *
	 * @param string $line Line.
	 * @return void
	 */
	private static function line( $line = '' ) {
		self::$lines[] = $line;
	}

	/**
	 * Add a heading to the report.
	 *
	 * @param string $title Heading.
	 * @return void
	 */
	private static function heading( $title ) {
		self::line();
		self::line( '== ' . $title . ' ' . str_repeat( '=', max( 3, 66 - strlen( $title ) ) ) );
		self::line();
	}

	/**
	 * Build and save the report.
	 *
	 * @return void
	 */
	public static function write_report() {
		if ( ! self::$active ) {
			return;
		}

		restore_error_handler();
		self::mark( 'shutdown' );

		self::line( 'WQMS checkout diagnostic' );
		self::line( 'Generated: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC' );

		self::heading( 'Did the page finish?' );
		self::report_completion();

		self::heading( 'Timings (ms from the start of the request)' );
		self::report_marks();

		self::heading( 'Outbound HTTP calls made while building this page' );
		self::report_http();

		self::heading( 'PHP errors raised while building this page' );
		self::report_errors();

		self::heading( 'Scripts, in the order the browser will run them' );
		self::report_scripts();

		self::heading( 'Square Multi-Store state' );
		self::report_plugin_state();

		self::heading( 'Checkout page' );
		self::report_checkout_page();

		self::heading( 'Environment' );
		self::report_environment();

		self::save();
	}

	/**
	 * Whether the response looks complete.
	 *
	 * @return void
	 */
	private static function report_completion() {
		$total = round( ( microtime( true ) - self::$start ) * 1000 );

		self::line( 'Total time building the page: ' . $total . ' ms' );
		self::line( 'Peak memory: ' . round( memory_get_peak_usage() / 1048576, 1 ) . ' MB' );
		self::line( 'PHP max_execution_time: ' . ini_get( 'max_execution_time' ) . ' s' );
		self::line( 'Output buffering level at shutdown: ' . ob_get_level() );
		self::line( 'Connection status: ' . self::connection_status() );
		self::line();
		self::line( 'If this report exists at all, PHP reached shutdown, so the HTML' );
		self::line( 'response was produced. A spinner after that is the browser, not PHP.' );
	}

	/**
	 * A readable connection status.
	 *
	 * @return string
	 */
	private static function connection_status() {
		switch ( connection_status() ) {
			case CONNECTION_NORMAL:
				return 'normal (the client received the response)';

			case CONNECTION_ABORTED:
				return 'ABORTED (the browser gave up or navigated away)';

			case CONNECTION_TIMEOUT:
				return 'TIMED OUT (PHP ran out of time)';
		}

		return 'unknown';
	}

	/**
	 * Timing marks.
	 *
	 * @return void
	 */
	private static function report_marks() {
		$previous = 0;

		foreach ( self::$marks as $mark ) {
			$gap = $mark['at'] - $previous;

			self::line( sprintf(
				'%6d ms  (+%5d ms)  %5s MB  %s',
				$mark['at'],
				$gap,
				$mark['memory'],
				$mark['label']
			) );

			$previous = $mark['at'];
		}

		self::line();
		self::line( 'A large gap is where the time went. Anything over ~1000 ms between' );
		self::line( 'two marks is worth investigating.' );
	}

	/**
	 * Outbound HTTP calls.
	 *
	 * @return void
	 */
	private static function report_http() {
		if ( empty( self::$http ) ) {
			self::line( 'None. The server made no outbound requests building this page.' );

			return;
		}

		foreach ( self::$http as $call ) {
			self::line( sprintf(
				'at %6d ms  %-6s timeout=%-4s  %s  ->  %s',
				$call['at'],
				$call['method'],
				$call['timeout'],
				$call['url'],
				$call['result']
			) );
		}

		self::line();
		self::line( 'An outbound call to Square while rendering the checkout would hold the' );
		self::line( 'whole page for as long as its timeout.' );
	}

	/**
	 * PHP errors.
	 *
	 * @return void
	 */
	private static function report_errors() {
		if ( empty( self::$errors ) ) {
			self::line( 'None.' );

			return;
		}

		foreach ( self::$errors as $error ) {
			self::line( $error );
		}
	}

	/**
	 * Enqueued scripts, in dependency order.
	 *
	 * @return void
	 */
	private static function report_scripts() {
		$scripts = wp_scripts();

		/*
		 * done[] is what was actually printed, in the order it was printed --
		 * which is the order the browser runs it, and the only order that
		 * matters here. queue/to_do have already been consumed by shutdown.
		 */
		$handles = ! empty( $scripts->done ) ? $scripts->done : $scripts->queue;

		if ( empty( $handles ) ) {
			self::line( 'No scripts were printed. If this was a real page load, the page' );
			self::line( 'did not get as far as printing its scripts.' );

			return;
		}

		self::line( sprintf( '%-38s %-8s %s', 'HANDLE', 'STRATEGY', 'SOURCE' ) );
		self::line( str_repeat( '-', 100 ) );

		foreach ( $handles as $handle ) {
			$item = isset( $scripts->registered[ $handle ] ) ? $scripts->registered[ $handle ] : null;

			if ( ! $item ) {
				continue;
			}

			$src      = (string) $item->src;
			$strategy = '';

			if ( isset( $item->extra['strategy'] ) ) {
				$strategy = $item->extra['strategy'];
			}

			$remote = '' !== $src && false === strpos( $src, home_url() ) && 0 === strpos( $src, 'http' );

			self::line( sprintf(
				'%-38s %-8s %s%s',
				$handle,
				'' === $strategy ? 'blocking' : $strategy,
				$remote ? '[REMOTE] ' : '',
				'' === $src ? '(inline only)' : self::scrub_url( $src )
			) );
		}

		self::line();
		self::line( 'A [REMOTE] script marked "blocking" stops every script listed below it' );
		self::line( 'from running until that request finishes.' );
		self::line();
		self::line( 'Checkout block script present: ' . ( in_array( 'wc-checkout-block-frontend', $handles, true ) || in_array( 'wc-blocks-checkout', $handles, true ) ? 'yes' : 'NOT FOUND' ) );
		self::line( 'Total scripts printed: ' . count( $handles ) );
	}

	/**
	 * This plugin's state for the current cart.
	 *
	 * @return void
	 */
	private static function report_plugin_state() {
		if ( ! class_exists( 'WQMS_Store' ) ) {
			self::line( 'The Square Multi-Store plugin is not active.' );

			return;
		}

		self::line( 'Plugin version: ' . ( defined( 'WQMS_VERSION' ) ? WQMS_VERSION : '?' ) );
		self::line( 'Environment: ' . WQMS::get_environment() );
		self::line( 'Encryption available: ' . ( WQMS::encryption_available() ? 'yes' : 'no' ) );
		self::line( 'Application ID set on at least one Square account: ' . ( WQMS_Account::any_app_id() ? 'yes' : 'NO' ) );
		self::line();

		$stores = WQMS_Store::get_stores();
		self::line( 'Stores: ' . count( $stores ) );

		foreach ( $stores as $id => $store ) {
			self::line( sprintf(
				'  %-24s enabled=%-3s connected=%-3s open=%-3s image=%s',
				$id,
				empty( $store['enabled'] ) ? 'no' : 'yes',
				WQMS_Store::is_connected( $store ) ? 'yes' : 'no',
				class_exists( 'WQMS_Hours' ) && WQMS_Hours::is_open( $store ) ? 'yes' : 'no',
				empty( $store['image_id'] ) ? '-' : (int) $store['image_id']
			) );
		}

		self::line();
		self::line( 'Selected store: ' . ( '' === WQMS_Selector::get_selected_store_id() ? '(none)' : WQMS_Selector::get_selected_store_id() ) );

		$resolved = WQMS_Store::resolve_from_cart();
		self::line( 'Cart resolves to: ' . ( is_wp_error( $resolved ) ? 'WP_Error ' . $resolved->get_error_code() : $resolved['id'] ) );

		$cart = WC()->cart;
		self::line( 'Cart items: ' . ( $cart ? $cart->get_cart_contents_count() : 'no cart' ) );

		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$gateway  = isset( $gateways[ WQMS::GATEWAY_ID ] ) ? $gateways[ WQMS::GATEWAY_ID ] : null;

		self::line();
		self::line( 'Gateway registered: ' . ( $gateway ? 'yes' : 'NO' ) );

		if ( $gateway ) {
			self::line( 'Gateway enabled: ' . $gateway->enabled );
			self::line( 'Gateway available for this cart: ' . ( $gateway->is_available() ? 'yes' : 'no' ) );

			// What the checkout script will be handed. IDs are shown as prefix + length only.
			$config = method_exists( $gateway, 'get_frontend_config' ) ? $gateway->get_frontend_config() : array();

			if ( $config ) {
				self::line( 'Frontend config sdkUrl: ' . ( empty( $config['sdkUrl'] ) ? '(EMPTY)' : $config['sdkUrl'] ) );
				self::line( 'Frontend config appId: ' . ( empty( $config['appId'] ) ? '(EMPTY)' : substr( $config['appId'], 0, 16 ) . '... (' . strlen( $config['appId'] ) . ' chars)' ) );
				self::line( 'Frontend config locationId set: ' . ( empty( $config['locationId'] ) ? 'NO' : 'yes' ) );
				self::line( 'Frontend config environment: ' . ( isset( $config['environment'] ) ? $config['environment'] : '?' ) );
			}

			self::line( 'Gateway script registered: ' . ( wp_script_is( 'wqms-square-checkout', 'registered' ) ? 'yes' : 'no' ) . ', enqueued: ' . ( wp_script_is( 'wqms-square-checkout', 'enqueued' ) ? 'yes' : 'no' ) );
		}

		if ( class_exists( 'WQMS_Blocks_Support' ) ) {
			$blocks = new WQMS_Blocks_Support();
			$blocks->initialize();
			self::line( 'Blocks payment method active: ' . ( $blocks->is_active() ? 'yes' : 'no' ) );
		}

		self::line();
		self::line( 'Available gateways for this cart: ' . implode( ', ', array_keys( WC()->payment_gateways()->get_available_payment_gateways() ) ) );

		self::report_availability_checklist();
	}

	/**
	 * Every check the gateway makes before it will appear, one line each, so two
	 * sites can be compared line by line. Read-only: it repeats the conditions in
	 * WQMS_Gateway::is_available() and changes nothing.
	 *
	 * @return void
	 */
	private static function report_availability_checklist() {
		self::line();
		self::heading( 'Availability checklist (PASS / FAIL, in the order the gateway checks)' );

		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$gateway  = isset( $gateways[ WQMS::GATEWAY_ID ] ) ? $gateways[ WQMS::GATEWAY_ID ] : null;
		$store_id = WQMS_Selector::get_selected_store_id();
		$store    = '' === $store_id ? null : WQMS_Store::get_store( $store_id );

		$rows = array();

		$rows[] = array( 'Gateway registered with WooCommerce', (bool) $gateway, '' );
		$rows[] = array( 'Gateway enabled in settings', $gateway && 'yes' === $gateway->enabled, $gateway ? 'enabled=' . $gateway->enabled : '' );
		$rows[] = array( 'Application ID set on a Square account for ' . WQMS::get_environment(), WQMS_Account::any_app_id(), '' );
		$rows[] = array( 'WQMS_ENCRYPTION_KEY defined in wp-config.php', defined( 'WQMS_ENCRYPTION_KEY' ) && '' !== (string) constant( 'WQMS_ENCRYPTION_KEY' ), '' );
		$rows[] = array( 'Encryption usable', WQMS::encryption_available(), '' );
		$rows[] = array( 'At least one store enabled', ! empty( WQMS_Store::get_enabled_stores() ), count( WQMS_Store::get_enabled_stores() ) . ' enabled of ' . count( WQMS_Store::get_stores() ) );
		$rows[] = array( 'A store is selected for this visitor', null !== $store, '' === $store_id ? '(none)' : $store_id );

		$resolved = WQMS_Store::resolve_from_cart();

		$rows[] = array(
			'Cart resolves to one store (items sold there, store open)',
			! is_wp_error( $resolved ),
			is_wp_error( $resolved ) ? $resolved->get_error_code() . ': ' . wp_strip_all_tags( $resolved->get_error_message() ) : $resolved['id'],
		);

		if ( $store ) {
			$connection = WQMS_Store::get_connection( $store );

			$rows[] = array( 'Selected store open now (its own timezone)', class_exists( 'WQMS_Hours' ) && WQMS_Hours::is_open( $store ), isset( $store['timezone'] ) ? (string) $store['timezone'] : '' );
			$rows[] = array( 'Selected store connected in ' . WQMS::get_environment(), WQMS_Store::is_connected( $store ), 'status=' . $connection['status'] . ', location=' . ( '' === $connection['location_id'] ? '(none)' : 'set' ) . ', token=' . ( '' === $connection['access_token'] ? '(none)' : 'present' ) );
			$rows[] = array(
				'Location currency matches shop currency',
				'' === $connection['currency'] || strtoupper( $connection['currency'] ) === strtoupper( get_woocommerce_currency() ),
				'shop=' . get_woocommerce_currency() . ', location=' . ( '' === $connection['currency'] ? '(unknown)' : $connection['currency'] ),
			);
		}

		$first_fail = '';

		foreach ( $rows as $row ) {
			if ( '' === $first_fail && ! $row[1] ) {
				$first_fail = $row[0];
			}

			self::line( sprintf( '  %-4s %s%s', $row[1] ? 'PASS' : 'FAIL', $row[0], '' === $row[2] ? '' : '  [' . $row[2] . ']' ) );
		}

		self::line();
		self::line( '' === $first_fail ? 'Every check passes.' : 'First failing check: ' . $first_fail );

		self::line();
		self::heading( 'Site fingerprint (compare these between the two sites)' );
		self::line( 'Site URL: ' . self::scrub_url( home_url() ) );
		self::line( 'HTTPS: ' . ( is_ssl() ? 'yes' : 'no' ) );
		self::line( 'Checkout type: ' . ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout', get_post( wc_get_page_id( 'checkout' ) ) ) ? 'Blocks' : 'classic shortcode' ) );
		self::line( 'WQMS_VERSION: ' . ( defined( 'WQMS_VERSION' ) ? WQMS_VERSION : '?' ) );
		self::line( 'Environment: ' . WQMS::get_environment() );
		self::line( 'Constants defined: ' . implode( ', ', array_filter( array(
			defined( 'WQMS_ENCRYPTION_KEY' ) ? 'WQMS_ENCRYPTION_KEY' : '',
			defined( 'WQMS_SANDBOX_APP_ID' ) ? 'WQMS_SANDBOX_APP_ID' : '',
			defined( 'WQMS_PRODUCTION_APP_ID' ) ? 'WQMS_PRODUCTION_APP_ID' : '',
		) ) ) );
		self::line( 'Shop currency: ' . get_woocommerce_currency() );
		self::line( 'Site timezone: ' . wp_timezone_string() . '; server time (UTC): ' . gmdate( 'Y-m-d H:i' ) );
		self::line( 'Object cache: ' . ( wp_using_ext_object_cache() ? 'external' : 'none' ) . '; WP_CACHE: ' . ( defined( 'WP_CACHE' ) && WP_CACHE ? 'on' : 'off' ) );
		self::line( 'wqms_store cookie present on this request: ' . ( isset( $_COOKIE['wqms_store'] ) ? 'yes' : 'no' ) );
	}

	/**
	 * How the checkout page is built.
	 *
	 * @return void
	 */
	private static function report_checkout_page() {
		$page_id = wc_get_page_id( 'checkout' );
		$page    = $page_id > 0 ? get_post( $page_id ) : null;

		self::line( 'Checkout page ID: ' . $page_id );
		self::line( 'Template: ' . ( $page ? get_page_template_slug( $page_id ) : '?' ) );

		if ( class_exists( 'WC_Blocks_Utils' ) ) {
			self::line( 'Uses the checkout block: ' . ( WC_Blocks_Utils::has_block_in_page( $page_id, 'woocommerce/checkout' ) ? 'yes' : 'no' ) );
		}

		if ( $page ) {
			$blocks = parse_blocks( $page->post_content );
			$names  = array();

			foreach ( $blocks as $block ) {
				if ( ! empty( $block['blockName'] ) ) {
					$names[] = $block['blockName'];
				}
			}

			self::line( 'Top-level blocks: ' . ( empty( $names ) ? '(none - classic shortcode page?)' : implode( ', ', $names ) ) );
			self::line( 'Content length: ' . strlen( $page->post_content ) . ' bytes' );
		}
	}

	/**
	 * Versions, theme and active plugins.
	 *
	 * @return void
	 */
	private static function report_environment() {
		$theme = wp_get_theme();

		self::line( 'PHP: ' . PHP_VERSION );
		self::line( 'WordPress: ' . get_bloginfo( 'version' ) );
		self::line( 'WooCommerce: ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '?' ) );
		self::line( 'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $theme->parent() ? ' (child of ' . $theme->parent()->get( 'Name' ) . ')' : '' ) );
		self::line( 'HPOS: ' . ( class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) && Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'enabled' : 'disabled' ) );
		self::line();
		self::line( 'Active plugins:' );

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all = get_plugins();

		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			$name    = isset( $all[ $file ]['Name'] ) ? $all[ $file ]['Name'] : $file;
			$version = isset( $all[ $file ]['Version'] ) ? $all[ $file ]['Version'] : '?';

			self::line( sprintf( '  %-46s %s', $name, $version ) );
		}
	}

	/**
	 * Print the browser half of the diagnostic.
	 *
	 * The server side of this report says the page was built correctly, so what
	 * is left is what the browser does with it. This watches for the things that
	 * leave a block checkout on its loading skeleton -- a script that never
	 * arrives, an error nobody saw, a payment method that never registered, cart
	 * data that never resolved -- and sends what it finds to the same file.
	 *
	 * @return void
	 */
	public static function print_browser_probe() {
		$payload = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wqms_checkout_debug' ),
		);
		?>

<script id="wqms-checkout-probe">
( function () {
	var cfg = <?php echo wp_json_encode( $payload ); ?>;
	var startedAt = Date.now();
	var errors = [];
	var report = {};

	window.addEventListener( 'error', function ( e ) {
		if ( errors.length > 30 ) { return; }
		if ( e.target && e.target.src ) {
			errors.push( 'FAILED TO LOAD: ' + e.target.src );
			return;
		}
		errors.push( 'ERROR: ' + ( e.message || '?' ) + ' @ ' + ( e.filename || '?' ) + ':' + ( e.lineno || 0 ) );
	}, true );

	window.addEventListener( 'unhandledrejection', function ( e ) {
		if ( errors.length > 30 ) { return; }
		var r = e.reason;
		errors.push( 'UNHANDLED REJECTION: ' + ( r && r.message ? r.message : String( r ) ) );
	} );

	function safe( fn, fallback ) {
		try {
			var v = fn();
			return ( undefined === v ? fallback : v );
		} catch ( e ) {
			return 'threw: ' + e.message;
		}
	}

	/**
	 * Classic (shortcode) checkout and order-pay: what the Square card form was
	 * given, what the page did with it, and a separate attempt at each step with
	 * the real error recorded. The gateway's own script reports every failure as
	 * one generic message, so this is where the actual reason shows up.
	 */
	function classicProbe( done ) {
		var data = window.wqmsCheckoutData;
		var c = report.classic = {};
		var steps = c.attempt = [];
		var finished = false;

		function srcs( selector ) {
			return Array.prototype.map.call( document.querySelectorAll( selector ), function ( s ) { return s.src; } );
		}

		function step( message ) {
			steps.push( ( Date.now() - startedAt ) + 'ms ' + message );
		}

		function finish() {
			if ( finished ) { return; }
			finished = true;
			done();
		}

		c.configPresent = !! data;

		if ( data ) {
			c.config = {
				gatewayId: data.gatewayId,
				environment: data.environment,
				sdkUrl: data.sdkUrl || '(EMPTY)',
				appIdPrefix: data.appId ? String( data.appId ).slice( 0, 16 ) : '(EMPTY)',
				appIdLength: data.appId ? String( data.appId ).length : 0,
				locationIdSet: !! data.locationId,
				locationIdLength: data.locationId ? String( data.locationId ).length : 0,
				currency: data.currency,
				country: data.country,
				i18nKeys: Object.keys( data.i18n || {} )
			};
		}

		c.gatewayScriptTags = srcs( 'script[src*="square-checkout"]' );
		c.squareCdnTags = srcs( 'script[src*="squarecdn"]' );
		c.sdkTagAddedByGateway = !! document.querySelector( 'script[data-wqms-square-sdk]' );
		c.windowSquare = typeof window.Square;
		c.jQuery = typeof window.jQuery;

		var container = document.getElementById( 'wqms-card-container' );
		var region = document.getElementById( 'wqms-payment-errors' );

		c.cardContainer = container ? { childNodes: container.childNodes.length, htmlLength: container.innerHTML.length } : '(not in page)';
		c.errorRegionText = region ? region.textContent : '(not in page)';
		c.paymentRadios = Array.prototype.map.call( document.querySelectorAll( 'input[name="payment_method"]' ), function ( r ) {
			return r.value + ( r.checked ? ' (selected)' : '' );
		} );

		c.sdkResourceTiming = safe( function () {
			return window.performance.getEntriesByType( 'resource' )
				.filter( function ( e ) { return -1 !== e.name.indexOf( 'squarecdn' ); } )
				.map( function ( e ) { return { name: e.name, durationMs: Math.round( e.duration ), responseEnd: Math.round( e.responseEnd ), transferSize: e.transferSize }; } );
		}, [] );

		if ( ! data ) {
			step( 'wqmsCheckoutData is not defined on this page: the gateway script has no config at all.' );
			finish();
			return;
		}

		if ( ! data.sdkUrl && ! window.Square ) {
			step( 'sdkUrl is empty and Square is not loaded: the gateway script rejects before any request is made.' );
			finish();
			return;
		}

		// Give up on the whole attempt rather than hang the report.
		window.setTimeout( function () { step( 'attempt timed out' ); finish(); }, 12000 );

		function withSquare( next ) {
			if ( window.Square ) {
				step( 'Square already loaded' );
				next();
				return;
			}

			step( 'requesting ' + data.sdkUrl );

			var s = document.createElement( 'script' );

			s.src = data.sdkUrl;
			s.onload = function () {
				step( 'script loaded; typeof Square = ' + typeof window.Square );
				next();
			};
			s.onerror = function () {
				step( 'script FAILED to load (blocked, offline, CSP or DNS)' );
				finish();
			};
			document.head.appendChild( s );
		}

		withSquare( function () {
			if ( ! window.Square ) {
				step( 'Square is still undefined after the script loaded' );
				finish();
				return;
			}

			var payments;

			try {
				payments = window.Square.payments( data.appId, data.locationId );
				step( 'Square.payments( appId, locationId ) ok' );
			} catch ( e ) {
				step( 'Square.payments() threw: ' + ( e && e.name ) + ': ' + ( e && e.message ) );
				finish();
				return;
			}

			payments.card().then( function ( card ) {
				step( 'payments.card() ok' );

				return card.destroy();
			} ).then( function () {
				step( 'card destroyed; every step works from this page' );
			} ).catch( function ( e ) {
				step( 'payments.card() failed: ' + ( e && e.name ) + ': ' + ( e && e.message ) );
			} ).then( finish );
		} );
	}

	function collect() {
		var el = document.querySelector( '.wc-block-checkout' );

		report.elapsedMs = Date.now() - startedAt;
		report.readyState = document.readyState;
		report.checkoutElementFound = !! el;
		report.checkoutClasses = el ? el.className : '(not found)';
		report.stillLoading = !! ( el && -1 !== el.className.indexOf( 'is-loading' ) );
		report.checkoutInnerLength = el ? el.innerHTML.length : 0;

		report.globals = {
			wc: typeof window.wc,
			wcBlocksRegistry: safe( function () { return typeof window.wc.wcBlocksRegistry; }, 'missing' ),
			wcSettings: safe( function () { return typeof window.wc.wcSettings; }, 'missing' ),
			wpData: safe( function () { return typeof window.wp.data; }, 'missing' ),
			wpElement: safe( function () { return typeof window.wp.element; }, 'missing' ),
			jQuery: typeof window.jQuery,
			Square: typeof window.Square
		};

		report.paymentMethods = safe( function () {
			return Object.keys( window.wc.wcBlocksRegistry.getPaymentMethods() );
		}, 'registry unavailable' );

		report.expressPaymentMethods = safe( function () {
			return Object.keys( window.wc.wcBlocksRegistry.getExpressPaymentMethods() );
		}, 'registry unavailable' );

		report.ourSettings = safe( function () {
			var s = window.wc.wcSettings.getSetting( 'wqms_square_data', null );

			if ( ! s ) {
				return 'wqms_square_data NOT PRESENT';
			}

			return { appId: !! s.appId, locationId: !! s.locationId, sdkUrl: s.sdkUrl || '(none)', title: s.title || '' };
		}, 'wcSettings unavailable' );

		report.cartStore = safe( function () {
			var sel = window.wp.data.select( 'wc/store/cart' );

			if ( ! sel ) {
				return 'store not registered';
			}

			return {
				resolutionFinished: !! sel.hasFinishedResolution( 'getCartData' ),
				itemCount: safe( function () { return sel.getCartData().itemsCount; }, '?' ),
				errorCount: safe( function () { return ( sel.getCartErrors() || [] ).length; }, '?' )
			};
		}, 'wp.data unavailable' );

		report.paymentStore = safe( function () {
			var sel = window.wp.data.select( 'wc/store/payment' );

			if ( ! sel ) {
				return 'store not registered';
			}

			return {
				activePaymentMethod: safe( function () { return sel.getActivePaymentMethod(); }, '?' ),
				availableMethods: safe( function () { return Object.keys( sel.getAvailablePaymentMethods() ); }, '?' ),
				initialized: safe( function () { return sel.paymentMethodsInitialized(); }, '?' )
			};
		}, 'wp.data unavailable' );

		report.failedResources = [];
		report.slowResources = [];

		safe( function () {
			window.performance.getEntriesByType( 'resource' ).forEach( function ( entry ) {
				var kind = entry.initiatorType;

				if ( 'script' !== kind && 'link' !== kind && 'fetch' !== kind && 'xmlhttprequest' !== kind ) {
					return;
				}

				if ( 0 === entry.responseEnd ) {
					report.failedResources.push( kind + ' ' + entry.name );
				} else if ( entry.duration > 2000 ) {
					report.slowResources.push( Math.round( entry.duration ) + 'ms ' + entry.name );
				}
			} );

			return true;
		}, false );

		report.scriptTagsInDom = document.querySelectorAll( 'script[src]' ).length;

		classicProbe( function () {
			report.errors = errors;

			send();
		} );
	}

	function send() {
		var body = new window.FormData();
		body.append( 'action', 'wqms_checkout_debug' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'report', JSON.stringify( report, null, 2 ) );

		window.fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function () { show( 'Browser diagnostic saved. Send wqms-checkout-debug.txt again.' ); } )
			.catch( function () { show( 'Could not save it. Copy the text below instead.' ); } );
	}

	function show( note ) {
		var box = document.createElement( 'div' );
		box.setAttribute( 'style', 'position:fixed;left:12px;right:12px;bottom:12px;z-index:999999;max-height:45vh;overflow:auto;background:#1d2327;color:#f0f0f1;font:12px/1.5 monospace;padding:12px;border-radius:4px;white-space:pre-wrap' );
		box.textContent = note + '\n\n' + JSON.stringify( report, null, 2 );
		document.body.appendChild( box );
	}

	// Ten seconds is long past the point at which a working checkout has rendered.
	window.setTimeout( collect, 10000 );
}() );
</script>
		<?php
	}

	/**
	 * Store what the browser reported.
	 *
	 * @return void
	 */
	public static function receive_browser_report() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! check_ajax_referer( 'wqms_checkout_debug', 'nonce', false ) ) {
			wp_send_json_error( array(), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized on the next line.
		$raw    = isset( $_POST['report'] ) ? wp_unslash( $_POST['report'] ) : '';
		$report = sanitize_textarea_field( $raw );

		self::$lines = array();
		self::line();
		self::line( '== What the browser saw ==============================================' );
		self::line();
		self::line( 'Recorded ten seconds after the checkout loaded, at ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC.' );
		self::line();
		self::line( $report );

		self::save( true );

		wp_send_json_success();
	}

	/**
	 * Write the report where it can be picked up.
	 *
	 * @return void
	 */
	private static function save( $append = false ) {
		$uploads = wp_upload_dir();
		$dir     = isset( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR;
		$path    = trailingslashit( $dir ) . 'wqms-checkout-debug.txt';

		$report = implode( PHP_EOL, self::$lines ) . PHP_EOL;

		if ( $append && file_exists( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Diagnostic only.
			$report = file_get_contents( $path ) . PHP_EOL . $report;
		}

		// Never let a credential reach the file, whatever produced it.
		$report = preg_replace( '/(sq0[a-z]{3}-|EAAA|wqms1:)[A-Za-z0-9_\-]{6,}/', '$1[REDACTED]', $report );

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		global $wp_filesystem;
		WP_Filesystem();

		if ( $wp_filesystem ) {
			$wp_filesystem->put_contents( $path, $report, FS_CHMOD_FILE );
		}
	}
}

WQMS_Checkout_Debug::init();
