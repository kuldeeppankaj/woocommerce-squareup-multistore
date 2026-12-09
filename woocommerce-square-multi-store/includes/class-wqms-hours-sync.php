<?php
/**
 * Opening hours and timezone from Square.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Copies a store's weekly opening hours and timezone from its Square location into the store record, so the hours are
 * kept in one place (Square) instead of twice.
 *
 * Every store connected to Square follows its location: there is no typed-in alternative. The website never asks Square while
 * a customer is browsing: the hours are copied into the store (the same fields the hours have always lived in) and everything
 * that reads them carries on unchanged. They are refreshed when the store is connected, when Square says the location changed
 * (the location.updated webhook), every time the website is opened and the stored hours are more than half a minute old (so a
 * refresh of the page shows a change made in Square), every five minutes as a backup, when an administrator or store owner opens
 * the store's hours screen, and on request. Nobody has to press Sync now; it is only there to force a check at once.
 *
 * Safety first: if Square cannot be reached, or sends no hours, the last good hours are kept. A store with no hours counts
 * as always open, so wiping them would open the store round the clock.
 *
 * What Square holds is only the regular weekly hours. It has no public-holiday or temporary-closure setting in its API.
 */
class WQMS_Hours_Sync {

	/** Cron hook: refresh the stores whose hours are due. */
	const CRON_HOOK = 'wqms_hours_sync';

	/** Cron schedule: every five minutes (it was ten; a change in Square should reach the website sooner). */
	const INTERVAL = 'wqms_five_minutes';

	/** A store's hours are read again once they are this old, in seconds (checked when the website is opened). */
	const MAX_AGE = 30;

	/** After a failed read (Square down, connection revoked) a store is left alone this long, so a customer never waits twice. */
	const RETRY_AFTER_FAILURE = 300;

	/** Seconds a customer's page waits for Square at most when it has to refresh the hours. */
	const VISIT_TIMEOUT = 4;

	/** Pause between two "are any hours due?" checks made on visits, in seconds. */
	const VISIT_GATE = 10;

	/** Square's weekday codes, as the plugin's day slugs. */
	const DAYS = array(
		'MON' => 'mon',
		'TUE' => 'tue',
		'WED' => 'wed',
		'THU' => 'thu',
		'FRI' => 'fri',
		'SAT' => 'sat',
		'SUN' => 'sun',
	);

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Ten minutes is deliberate.
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_cron' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'wp', array( __CLASS__, 'maybe_refresh_on_visit' ) );
		add_action( 'wqms_location_assigned', array( __CLASS__, 'on_location_assigned' ), 10, 2 );
	}

	/**
	 * Add the five-minute schedule.
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_cron_schedule( $schedules ) {
		if ( ! isset( $schedules[ self::INTERVAL ] ) ) {
			$schedules[ self::INTERVAL ] = array(
				'interval' => 300,
				'display'  => __( 'Every five minutes', 'woocommerce-square-multi-store' ),
			);
		}

		return $schedules;
	}

	/**
	 * Make sure the check is scheduled every five minutes (an older ten-minute or hourly schedule is replaced).
	 *
	 * @return void
	 */
	public static function schedule() {
		$event = wp_get_scheduled_event( self::CRON_HOOK );

		if ( $event && self::INTERVAL !== $event->schedule ) {
			wp_unschedule_event( $event->timestamp, self::CRON_HOOK );
			$event = false;
		}

		if ( ! $event ) {
			wp_schedule_event( time() + 120, self::INTERVAL, self::CRON_HOOK );
		}
	}

	/* ---------------------------------------------------------------------
	 * Reading Square
	 * ------------------------------------------------------------------ */

	/**
	 * Read a store's location from Square.
	 *
	 * @param array|string $store   Store record or store ID.
	 * @param int|null     $timeout Seconds to wait for Square; null for the usual wait.
	 * @return array|WP_Error The Square location object.
	 */
	public static function fetch_location( $store, $timeout = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$connection = WQMS_Store::get_connection( $store );

		if ( '' === $connection['location_id'] ) {
			return new WP_Error( 'wqms_no_location', __( 'This store has no Square location yet.', 'woocommerce-square-multi-store' ) );
		}

		$token = WQMS_OAuth::get_usable_token( $store );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = WQMS_Square_API::get_location( $token, $connection['location_id'], $timeout );

		if ( is_wp_error( $response ) ) {
			return self::explain_square_error( $response, $store, $connection['location_id'] );
		}

		$location = isset( $response['location'] ) && is_array( $response['location'] ) ? $response['location'] : array();

		if ( empty( $location ) ) {
			return new WP_Error( 'wqms_empty_location', __( 'Square did not return the location.', 'woocommerce-square-multi-store' ) );
		}

		return $location;
	}

	/**
	 * Say why Square refused to give a location, in words a store owner can act on.
	 *
	 * The API wrapper only says "Square rejected the request." and keeps the real reason in the error data, so the hours
	 * screen used to show nothing useful. This keeps the same error code and data and only replaces the message with
	 * Square's HTTP status, its error code, and what to do about it. Read-only: it changes nothing in Square or in the store.
	 *
	 * @param WP_Error $error       The error from WQMS_Square_API::get_location().
	 * @param array    $store       Store record.
	 * @param string   $location_id The Square location the store points at.
	 * @return WP_Error
	 */
	private static function explain_square_error( WP_Error $error, array $store, $location_id ) {
		$data    = $error->get_error_data();
		$status  = isset( $data['status'] ) ? (int) $data['status'] : 0;
		$entries = WQMS_Square_API::get_error_entries( $error );
		$codes   = array();

		foreach ( $entries as $entry ) {
			if ( ! empty( $entry['code'] ) ) {
				$codes[] = $entry['code'];
			}
		}

		// Not a Square answer at all (no network, timeout): the wrapper's own message is the best there is.
		if ( 0 === $status && empty( $codes ) ) {
			return $error;
		}

		$summary = WQMS_Square_API::summarize_errors( $entries );
		$missing = false;

		if ( 401 === $status || 403 === $status ) {
			$scopes  = WQMS_OAuth::get_granted_scopes( $store );
			$missing = is_array( $scopes ) && ! in_array( 'MERCHANT_PROFILE_READ', $scopes, true );
		}

		if ( $missing ) {
			$hint = __( 'The connection to Square does not include the permission to read locations (MERCHANT_PROFILE_READ). Disconnect this store and connect it again, and approve every permission Square asks for.', 'woocommerce-square-multi-store' );
		} elseif ( 401 === $status || in_array( 'ACCESS_TOKEN_EXPIRED', $codes, true ) || in_array( 'ACCESS_TOKEN_REVOKED', $codes, true ) || in_array( 'UNAUTHORIZED', $codes, true ) ) {
			$hint = __( 'Square no longer accepts this store\'s connection (it expired or was revoked). Disconnect this store and connect it again.', 'woocommerce-square-multi-store' );
		} elseif ( 403 === $status || in_array( 'INSUFFICIENT_SCOPES', $codes, true ) ) {
			$hint = __( 'The connected Square account is not allowed to read this location. Connect the store again with a Square user that has full access to it.', 'woocommerce-square-multi-store' );
		} elseif ( 404 === $status || in_array( 'NOT_FOUND', $codes, true ) ) {
			$hint = sprintf(
				/* translators: %s: Square location ID. */
				__( 'Square has no location with ID %s for the connected account. Choose the location again for this store.', 'woocommerce-square-multi-store' ),
				$location_id
			);
		} elseif ( 429 === $status ) {
			$hint = __( 'Square is limiting requests right now. It will be tried again automatically.', 'woocommerce-square-multi-store' );
		} elseif ( $status >= 500 ) {
			$hint = __( 'Square had a problem on its side. It will be tried again automatically.', 'woocommerce-square-multi-store' );
		} else {
			$hint = __( 'Check the store\'s Square connection and location, then press Sync now.', 'woocommerce-square-multi-store' );
		}

		$message = sprintf(
			/* translators: 1: HTTP status, 2: Square error code and detail, 3: what to do. */
			__( 'Square answered HTTP %1$d%2$s. %3$s', 'woocommerce-square-multi-store' ),
			$status,
			'' !== $summary ? ' (' . $summary . ')' : '',
			$hint
		);

		return new WP_Error( $error->get_error_code(), $message, $data );
	}

	/**
	 * Turn a Square location into the plugin's hours.
	 *
	 * Square sends periods of a weekday with a local start and end time ("09:00" or "09:00:00"). The plugin keeps, per
	 * weekday, a list of opening and closing times:
	 * - a period ending at midnight ("00:00") closes at 24:00 (the end of that day);
	 * - a period that starts and ends at the same time is a whole day (00:00 to 24:00);
	 * - an overnight period (it ends earlier than it starts) is split: the evening part on its day, the small hours on
	 *   the next day;
	 * - overlapping periods on a day are joined.
	 *
	 * @param array $location Square location object.
	 * @return array hours (day slug => periods), timezone, status, name, periods (how many Square sent), notes (strings).
	 */
	public static function parse_location( array $location ) {
		$periods = isset( $location['business_hours']['periods'] ) && is_array( $location['business_hours']['periods'] )
			? $location['business_hours']['periods']
			: array();
		$order   = array_values( self::DAYS );
		$hours   = array();
		$notes   = array();

		foreach ( $periods as $period ) {
			if ( ! is_array( $period ) || empty( $period['day_of_week'] ) ) {
				continue;
			}

			$code = strtoupper( (string) $period['day_of_week'] );

			if ( ! isset( self::DAYS[ $code ] ) ) {
				continue;
			}

			$day   = self::DAYS[ $code ];
			$start = self::clean_time( isset( $period['start_local_time'] ) ? $period['start_local_time'] : '' );
			$end   = self::clean_time( isset( $period['end_local_time'] ) ? $period['end_local_time'] : '' );

			if ( '' === $start || '' === $end ) {
				continue;
			}

			if ( $start === $end ) {
				$hours[ $day ][] = array( 'open' => '00:00', 'close' => '24:00' );
				$notes[]         = 'A period with the same start and end was read as open all day.';
			} elseif ( '00:00' === $end ) {
				$hours[ $day ][] = array( 'open' => $start, 'close' => '24:00' );
			} elseif ( strcmp( $end, $start ) < 0 ) {
				// Overnight: the evening on this day, the small hours on the next.
				$next             = $order[ ( array_search( $day, $order, true ) + 1 ) % 7 ];
				$hours[ $day ][]  = array( 'open' => $start, 'close' => '24:00' );
				$hours[ $next ][] = array( 'open' => '00:00', 'close' => $end );
				$notes[]          = 'An overnight period was split across two days.';
			} else {
				$hours[ $day ][] = array( 'open' => $start, 'close' => $end );
			}
		}

		// Sorted and joined where they touch or overlap; Monday first.
		$clean = array();

		foreach ( $order as $day ) {
			if ( empty( $hours[ $day ] ) ) {
				continue;
			}

			usort(
				$hours[ $day ],
				static function ( $a, $b ) {
					return strcmp( $a['open'], $b['open'] );
				}
			);

			$joined = array();

			foreach ( $hours[ $day ] as $slot ) {
				$last = count( $joined ) - 1;

				if ( $last >= 0 && strcmp( $slot['open'], $joined[ $last ]['close'] ) <= 0 ) {
					if ( strcmp( $slot['close'], $joined[ $last ]['close'] ) > 0 ) {
						$joined[ $last ]['close'] = $slot['close'];
					}
				} else {
					$joined[] = $slot;
				}
			}

			$clean[ $day ] = $joined;
		}

		return array(
			'hours'    => $clean,
			'timezone' => isset( $location['timezone'] ) ? (string) $location['timezone'] : '',
			'status'   => isset( $location['status'] ) ? (string) $location['status'] : '',
			'name'     => isset( $location['name'] ) ? (string) $location['name'] : '',
			'periods'  => count( $periods ),
			'notes'    => array_values( array_unique( $notes ) ),
		);
	}

	/**
	 * "HH:MM" from Square's "HH:MM" or "HH:MM:SS".
	 *
	 * @param mixed $time Raw time.
	 * @return string Empty when unusable.
	 */
	private static function clean_time( $time ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim( (string) $time ), $found ) ) {
			return '';
		}

		$hour   = (int) $found[1];
		$minute = (int) $found[2];

		if ( 24 === $hour && 0 === $minute ) {
			return '00:00'; // Midnight, written as 24:00.
		}

		if ( $hour > 23 || $minute > 59 ) {
			return '';
		}

		return sprintf( '%02d:%02d', $hour, $minute );
	}

	/* ---------------------------------------------------------------------
	 * Syncing
	 * ------------------------------------------------------------------ */

	/**
	 * Copy a store's hours and timezone from Square, keeping the old ones if anything is wrong.
	 *
	 * @param string $store_id Internal store ID.
	 * @param string   $reason   Why: manual, webhook, cron, visit, admin, connect. Only for the log.
	 * @param int|null $timeout  Seconds to wait for Square; null for the usual wait.
	 * @return array|WP_Error array( changed => bool, parsed => array ) or the reason nothing was changed.
	 */
	public static function sync_store( $store_id, $reason = 'manual', $timeout = null ) {
		$store = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$fail = static function ( WP_Error $error ) use ( $store, $reason ) {
			WQMS_Store::record_hours_sync_error( $store['id'], $error->get_error_message() );
			WQMS::log( sprintf( 'Opening hours for store %1$s could not be synced from Square (%2$s): %3$s The hours were left as they were.', $store['id'], $reason, $error->get_error_message() ), 'warning' );

			return $error;
		};

		$location = self::fetch_location( $store, $timeout );

		if ( is_wp_error( $location ) ) {
			return $fail(
				new WP_Error(
					$location->get_error_code(),
					sprintf(
						/* translators: %s: reason. */
						__( 'Square could not be read: %s', 'woocommerce-square-multi-store' ),
						$location->get_error_message()
					)
				)
			);
		}

		$parsed = self::parse_location( $location );

		if ( 'INACTIVE' === $parsed['status'] ) {
			return $fail( new WP_Error( 'wqms_location_inactive', __( 'This Square location is inactive, so its hours were not copied.', 'woocommerce-square-multi-store' ) ) );
		}

		if ( empty( $parsed['hours'] ) ) {
			return $fail( new WP_Error( 'wqms_no_square_hours', __( 'Square sent no opening hours for this location. Set them in the Square Dashboard under Account & Settings, Business, Locations. The website kept the hours it had.', 'woocommerce-square-multi-store' ) ) );
		}

		$before = array( 'hours' => $store['hours'], 'timezone' => $store['timezone'] );
		$saved  = WQMS_Store::apply_synced_hours( $store['id'], $parsed['hours'], $parsed['timezone'] );

		if ( is_wp_error( $saved ) ) {
			return $fail( $saved );
		}

		$after   = WQMS_Store::get_store( $store['id'] );
		$changed = $before['hours'] !== $after['hours'] || $before['timezone'] !== $after['timezone'];

		WQMS::log(
			sprintf( 'Opening hours for store %1$s synced from Square (%2$s): %3$s.', $store['id'], $reason, $changed ? 'changed' : 'no change' ),
			'info'
		);

		return array(
			'changed' => $changed,
			'parsed'  => $parsed,
		);
	}

	/**
	 * Whether a store's hours should be read from Square now.
	 *
	 * Due once they are MAX_AGE old, or at once if never synced, or if the last attempt failed. A store tried a moment ago
	 * is not due again until MAX_AGE has passed, so a store that keeps failing is not hammered.
	 *
	 * @param array $store Store record.
	 * @return bool
	 */
	private static function is_due( array $store ) {
		if ( ! WQMS_Store::is_connected( $store ) ) {
			return false;
		}

		$age = time() - (int) $store['hours_synced_at'];

		if ( $age < self::MAX_AGE && '' === (string) $store['hours_sync_error'] ) {
			return false;
		}

		return ! get_transient( 'wqms_hours_try_' . $store['id'] );
	}

	/**
	 * Read a store's hours from Square if they are due, and return the store as it is afterwards.
	 *
	 * The one place that decides and records a refresh: the store is marked as tried first (so two visitors at once do not
	 * both ask Square), and after a failure it is left alone for a few minutes.
	 *
	 * @param array    $store   Store record.
	 * @param string   $reason  Why, for the log: cron, visit, admin.
	 * @param int|null $timeout Seconds to wait for Square; null for the usual wait.
	 * @return array The store record, fresh if it was refreshed.
	 */
	public static function refresh_if_due( array $store, $reason, $timeout = null ) {
		if ( ! self::is_due( $store ) ) {
			return $store;
		}

		$throttle = 'wqms_hours_try_' . $store['id'];

		set_transient( $throttle, 1, self::MAX_AGE );

		$result = self::sync_store( $store['id'], $reason, $timeout );

		if ( is_wp_error( $result ) ) {
			set_transient( $throttle, 1, self::RETRY_AFTER_FAILURE );
		}

		$fresh = WQMS_Store::get_store( $store['id'] );

		return is_array( $fresh ) ? $fresh : $store;
	}

	/**
	 * Refresh the connected stores whose hours are due. Run by the five-minute cron.
	 *
	 * @return void
	 */
	public static function run_cron() {
		foreach ( WQMS_Store::get_stores() as $store ) {
			self::refresh_if_due( $store, 'cron' );
		}
	}

	/**
	 * A visitor opens a page of the website: bring any store's hours that are more than half a minute old up to date first.
	 *
	 * This is what makes a change in Square show on the website when the page is refreshed, with nobody pressing Sync now. It
	 * runs before the page is built, so the page the visitor gets already has the new hours. Only the visitor who happens to
	 * arrive when the hours are due pays for it (one short call to Square); everyone else in the next half minute reads the
	 * stored hours as always. The call waits a few seconds at most, and a store whose read failed is left alone for five
	 * minutes, so Square being down never slows the website down for long. The check itself is throttled to once every ten
	 * seconds.
	 *
	 * Front-end pages only: the hook does not fire in the admin, for AJAX, the REST API (webhooks) or cron.
	 *
	 * @return void
	 */
	public static function maybe_refresh_on_visit() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		if ( false !== get_transient( 'wqms_hours_visit_gate' ) ) {
			return;
		}

		set_transient( 'wqms_hours_visit_gate', 1, self::VISIT_GATE );

		foreach ( WQMS_Store::get_stores() as $store ) {
			self::refresh_if_due( $store, 'visit', self::VISIT_TIMEOUT );
		}
	}
	/**
	 * The Square location a location notice is about.
	 *
	 * Square puts the location's ID in the notice's data (data.id); older or other shapes carry it as location_id or
	 * inside the location object, so all are read.
	 *
	 * @param array $event The webhook event.
	 * @return string Empty when the notice names no location.
	 */
	public static function location_id_from_event( array $event ) {
		if ( ! empty( $event['location_id'] ) ) {
			return (string) $event['location_id'];
		}

		if ( ! empty( $event['data']['id'] ) ) {
			return (string) $event['data']['id'];
		}

		if ( ! empty( $event['data']['object']['location']['id'] ) ) {
			return (string) $event['data']['object']['location']['id'];
		}

		return '';
	}

	/**
	 * Square says a location changed: re-read the stores that use it.
	 *
	 * The notice carries no hours, only that something changed, so the location is read again.
	 *
	 * @param array  $event       The webhook event.
	 * @param string $merchant_id Square merchant ID.
	 * @return void
	 */
	public static function handle_location_event( array $event, $merchant_id ) {
		$location_id = self::location_id_from_event( $event );

		if ( '' === $location_id ) {
			return;
		}

		foreach ( WQMS_Store::get_stores() as $store ) {
			$connection = WQMS_Store::get_connection( $store );

			if ( $connection['location_id'] !== $location_id ) {
				continue;
			}

			if ( '' !== (string) $merchant_id && $connection['merchant_id'] !== (string) $merchant_id ) {
				continue;
			}

			self::sync_store( $store['id'], 'webhook' );
		}
	}

	/**
	 * A store has just been given a Square location: copy its hours now.
	 *
	 * @param string $store_id    Internal store ID.
	 * @param string $environment Environment the location was assigned in.
	 * @return void
	 */
	public static function on_location_assigned( $store_id, $environment = '' ) {
		if ( '' !== (string) $environment && WQMS::get_environment() !== (string) $environment ) {
			return;
		}

		if ( WQMS_Store::get_store( $store_id ) ) {
			self::sync_store( $store_id, 'connect' );
		}
	}
}
