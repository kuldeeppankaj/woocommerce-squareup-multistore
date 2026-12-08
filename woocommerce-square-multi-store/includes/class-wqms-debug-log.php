<?php
/**
 * A plain log file in the plugin folder that follows a catering order from approval to Square.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Writes `wqms-square-debug.log.php` in the plugin's root folder.
 *
 * Why a file: when an order never reaches Square the Logs tab and order notes may say
 * nothing at all, because the step that should have written them never ran. This file is
 * written by every step on the way (the admin saving the store and deposit, the status
 * change, the hooks, the Square call), so the first step that is missing, or that says
 * why it stopped, is the answer.
 *
 * Safety:
 * - The file is a PHP file whose first line stops execution, so a browser that requests
 *   its URL gets a blank page, not the log. Open it in an editor.
 * - It never holds a token, a secret or a card detail. Emails and phone numbers are masked.
 * - It is capped at about 2 MB; the previous file is kept once as `.1.log.php`.
 * - `add_filter( 'wqms_debug_log_enabled', '__return_false' )` switches it off.
 */
class WQMS_Debug_Log {

	/** File name, in the plugin root. */
	const FILE = 'wqms-square-debug.log.php';

	/** Largest size before the file is rotated. */
	const MAX_BYTES = 2097152;

	/** First line: stops anyone reading the log through the browser. */
	const GUARD = "<?php exit; // WQMS debug log. Do not remove this line; it keeps the log private. ?>\n";

	/**
	 * Whether the first line of a request has been written (the request header).
	 *
	 * @var bool
	 */
	private static $header_done = false;

	/**
	 * The full path of the log file.
	 *
	 * @return string
	 */
	public static function path() {
		return WQMS_PLUGIN_DIR . self::FILE;
	}

	/**
	 * Whether logging is on.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) apply_filters( 'wqms_debug_log_enabled', true );
	}

	/**
	 * What kind of request this is, so the log shows which route an order took.
	 *
	 * @return string
	 */
	private static function request_kind() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return 'wp-cli';
		}

		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return 'wp-cron';
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return 'ajax';
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return 'rest';
		}

		return is_admin() ? 'admin' : 'frontend';
	}

	/**
	 * The path of the request, without its query string (which can hold a signature).
	 *
	 * @return string
	 */
	private static function request_path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return substr( (string) strtok( $uri, '?' ), 0, 200 );
	}

	/**
	 * Write one line. Never throws; a failure to write is reported once per request to the
	 * WooCommerce log instead.
	 *
	 * @param string       $event   Short event name.
	 * @param string       $message What happened.
	 * @param WC_Order|int $order   Order or its ID, if the line is about one.
	 * @param bool         $scrub   Mask emails and phone numbers in the message.
	 * @return void
	 */
	public static function write( $event, $message, $order = 0, $scrub = true ) {
		try {
			if ( ! self::is_enabled() ) {
				return;
			}

			$order_id = $order instanceof WC_Order ? $order->get_id() : (int) $order;
			$file     = self::path();

			if ( ! file_exists( $file ) ) {
				if ( false === @file_put_contents( $file, self::GUARD, LOCK_EX ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
					self::report_unwritable();

					return;
				}
			} elseif ( @filesize( $file ) > self::MAX_BYTES ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				@rename( $file, WQMS_PLUGIN_DIR . 'wqms-square-debug.1.log.php' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
				@file_put_contents( $file, self::GUARD, LOCK_EX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}

			$lines = '';

			if ( ! self::$header_done ) {
				self::$header_done = true;
				$lines            .= sprintf(
					"--- request %s %s | pid %d | user %d | plugin %s | wp %s | wc %s | php %s ---\n",
					strtoupper( self::request_kind() ),
					self::request_path(),
					function_exists( 'getmypid' ) ? (int) getmypid() : 0,
					function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0,
					defined( 'WQMS_VERSION' ) ? WQMS_VERSION : '?',
					get_bloginfo( 'version' ),
					defined( 'WC_VERSION' ) ? WC_VERSION : '?',
					PHP_VERSION
				);
			}

			// Free text is masked (emails, phone numbers). A snapshot holds only statuses, IDs and times.
			$message = $scrub ? WQMS_Sync_Log::scrub( (string) $message ) : (string) $message;
			$message = preg_replace( '/\s+/', ' ', $message );

			$lines .= sprintf(
				"%s [%s] %s%s %s\n",
				gmdate( 'Y-m-d H:i:s' ) . ' UTC',
				self::request_kind(),
				$order_id ? 'order=' . $order_id . ' ' : '',
				strtoupper( sanitize_key( $event ) ),
				$message
			);

			if ( false === @file_put_contents( $file, $lines, FILE_APPEND | LOCK_EX ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				self::report_unwritable();
			}
		} catch ( Throwable $e ) {
			unset( $e ); // Logging must never get in the way.
		}
	}

	/**
	 * Say once per request that the plugin folder cannot be written to.
	 *
	 * @return void
	 */
	private static function report_unwritable() {
		static $said = false;

		if ( $said || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		$said = true;
		wc_get_logger()->warning( 'The WQMS debug log file could not be written: ' . self::path() . ' (check that the plugin folder is writable).', array( 'source' => 'wqms-catering-sync' ) );
	}

	/**
	 * The things that decide whether a catering order can reach Square, in one line, so
	 * a wrong setting is visible next to the order it affected. No secrets.
	 *
	 * @param WC_Order|int $order Order or its ID.
	 * @param string       $event Event name for the line.
	 * @return void
	 */
	public static function snapshot( $order, $event = 'snapshot' ) {
		try {
			if ( ! self::is_enabled() ) {
				return;
			}

			// Always the saved order: the object passed in may be older than a push made a moment ago.
			$order    = wc_get_order( $order instanceof WC_Order ? $order->get_id() : (int) $order );
			$store_id = $order ? (string) $order->get_meta( '_wqms_store_id', true ) : '';
			$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;
			$conn     = $store ? WQMS_Store::get_connection( $store ) : array();

			self::write(
				$event,
				sprintf(
					'status=%s | catering=%s | store_id="%s" store_found=%s | env_site=%s env_on_order="%s" | order_sync=%s | link=%s | customers=%s | conn_status=%s conn_location=%s conn_merchant=%s conn_token_expires=%s | deposit_meta="%s" approved_at="%s" via="%s" | sync_state="%s" square_order_id="%s" sync_error="%s" | as_available=%s as_enqueue_async=%s | DISABLE_WP_CRON=%s | on_preparing_hooked(pending)=%s on_preparing_hooked(on-hold)=%s',
					$order ? $order->get_status() : 'n/a',
					$order && WQMS_Catering::is_catering_order( $order ) ? 'yes' : 'NO',
					$store_id,
					$store ? 'yes' : 'NO',
					WQMS::get_environment(),
					$order ? (string) $order->get_meta( '_wqms_environment', true ) : '',
					WQMS_Order_Sync::is_enabled() ? 'yes' : 'NO',
					WQMS_Order_Sync::is_link_enabled() ? 'yes' : 'no',
					WQMS_Square_Customers::is_enabled() ? 'yes' : 'no',
					isset( $conn['status'] ) ? $conn['status'] : 'n/a',
					! empty( $conn['location_id'] ) ? 'set' : 'MISSING',
					! empty( $conn['merchant_id'] ) ? 'set' : 'MISSING',
					! empty( $conn['expires_at'] ) ? gmdate( 'Y-m-d H:i', (int) $conn['expires_at'] ) . ' UTC' : 'unknown',
					$order ? (string) $order->get_meta( '_wqms_catering_deposit', true ) : '',
					$order ? (string) $order->get_meta( '_wqms_catering_approved_at', true ) : '',
					$order ? (string) $order->get_meta( '_wqms_catering_confirmed_via', true ) : '',
					$order ? (string) $order->get_meta( '_wqms_sync_state', true ) : '',
					$order ? (string) $order->get_meta( '_wqms_square_order_id', true ) : '',
					$order ? (string) $order->get_meta( '_wqms_sync_error', true ) : '',
					function_exists( 'as_schedule_single_action' ) ? 'yes' : 'NO',
					function_exists( 'as_enqueue_async_action' ) ? 'yes' : 'NO',
					defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'YES' : 'no',
					has_action( 'woocommerce_order_status_pending_to_processing', array( 'WQMS_Catering_Payment', 'on_preparing' ) ) ? 'yes' : 'NO',
					has_action( 'woocommerce_order_status_on-hold_to_processing', array( 'WQMS_Catering_Payment', 'on_preparing' ) ) ? 'yes' : 'NO'
				),
				$order,
				false
			);
		} catch ( Throwable $e ) {
			self::write( 'snapshot_error', get_class( $e ) . ': ' . $e->getMessage() );
		}
	}
}
