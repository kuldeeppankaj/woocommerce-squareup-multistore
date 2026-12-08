<?php
/**
 * Payment attempt log.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * One row per payment attempt made through the gateway, so a payment that did
 * not arrive where it should can be traced instead of going unnoticed.
 *
 * The log only observes. Every public write method swallows its own failures:
 * a problem here must never change what the customer, the order or Square sees.
 * It records identifiers, amounts, statuses and Square's own error text. It
 * never records a card detail, a Web Payments SDK token, an access or refresh
 * token, an application secret or an encryption key, and the free text it does
 * keep is passed through a redaction filter first.
 *
 * Lifecycle: a row is created as Pending when an attempt starts, then the same
 * row is updated by the result, and later by a Square webhook if the first
 * response could not confirm the payment.
 *
 * Where a payment landed is decided from Square's own `location_id` on the
 * payment, compared with the location of the store the order was charged to. It
 * is never inferred from products, categories or customers.
 */
class WQMS_Payment_Log {

	/**
	 * Capability required to see the log. Granted to administrators only for
	 * now; store owner access can be added later by granting this to a role.
	 */
	const CAPABILITY = 'wqms_view_payment_logs';

	/** Schema version, kept in an option so the table is only built when needed. */
	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'wqms_payment_log_db_version';

	/** Daily cleanup event. */
	const CRON_HOOK = 'wqms_payment_log_cleanup';

	/** Rows older than this are removed. Fixed, deliberately not a setting. */
	const RETENTION_DAYS = 90;

	/** Rows per page on the admin screen. */
	const PER_PAGE = 20;

	/** Statuses. */
	const STATUS_PENDING           = 'pending';
	const STATUS_SUCCESSFUL        = 'successful';
	const STATUS_FAILED            = 'failed';
	const STATUS_LOCATION_MISMATCH = 'location_mismatch';
	const STATUS_ERROR             = 'error';

	/** Location check results. */
	const CHECK_MATCHED        = 'matched';
	const CHECK_MISMATCH       = 'mismatch';
	const CHECK_UNVERIFIED     = 'unverified';
	const CHECK_NOT_APPLICABLE = 'not_applicable';

	/**
	 * The row for the attempt running in this request.
	 *
	 * @var int
	 */
	private static $current = 0;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup' ) );
		add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
	}

	/* ---------------------------------------------------------------------
	 * Table, capability and schedule
	 * ------------------------------------------------------------------ */

	/**
	 * The table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . 'wqms_payment_log';
	}

	/**
	 * Create or update the table, and grant the capability.
	 *
	 * @param bool $force Rebuild even when the schema version is current.
	 * @return void
	 */
	public static function install( $force = false ) {
		self::install_capability();

		if ( ! $force && self::DB_VERSION === get_option( self::DB_VERSION_OPTION, '' ) && self::table_exists() ) {
			return;
		}

		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table_name();
		$collate = $wpdb->has_cap( 'collation' ) ? $wpdb->get_charset_collate() : '';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
		dbDelta(
			"CREATE TABLE {$table} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				order_number VARCHAR(64) NOT NULL DEFAULT '',
				store_id VARCHAR(40) NOT NULL DEFAULT '',
				store_name VARCHAR(191) NOT NULL DEFAULT '',
				environment VARCHAR(12) NOT NULL DEFAULT '',
				expected_location_id VARCHAR(64) NOT NULL DEFAULT '',
				returned_location_id VARCHAR(64) NOT NULL DEFAULT '',
				payment_id VARCHAR(192) NOT NULL DEFAULT '',
				amount DECIMAL(19,4) NOT NULL DEFAULT 0,
				currency VARCHAR(3) NOT NULL DEFAULT '',
				status VARCHAR(20) NOT NULL DEFAULT 'pending',
				location_check VARCHAR(20) NOT NULL DEFAULT 'unverified',
				error_code VARCHAR(100) NOT NULL DEFAULT '',
				failure_reason TEXT NULL,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY order_id (order_id),
				KEY order_number (order_number),
				KEY store_status (store_id, status),
				KEY status_created (status, created_at),
				KEY payment_id (payment_id)
			) {$collate};"
		);

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Whether the table exists.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', self::table_name() ) );
	}

	/**
	 * Grant the log capability to administrators only.
	 *
	 * Capabilities live in the database rather than being re-read from code, so
	 * this runs on activation and on every upgrade.
	 *
	 * @return void
	 */
	public static function install_capability() {
		$administrator = get_role( 'administrator' );

		if ( $administrator && ! $administrator->has_cap( self::CAPABILITY ) ) {
			$administrator->add_cap( self::CAPABILITY );
		}
	}

	/**
	 * Make sure the daily cleanup is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Remove rows older than the retention period.
	 *
	 * Touches only this table. Orders and Square payments are never involved.
	 *
	 * @return int Rows removed.
	 */
	public static function cleanup() {
		global $wpdb;

		if ( ! self::table_exists() ) {
			return 0;
		}

		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( self::RETENTION_DAYS * DAY_IN_SECONDS ) );
		$removed = 0;

		// In batches, so a large backlog cannot hold the table for long.
		for ( $i = 0; $i < 50; $i++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
			$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table_name() . ' WHERE created_at < %s LIMIT 1000', $cutoff ) );

			if ( ! $deleted ) {
				break;
			}

			$removed += (int) $deleted;
		}

		return $removed;
	}

	/* ---------------------------------------------------------------------
	 * Writing: called from the gateway lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Start a row for a payment attempt, as Pending.
	 *
	 * @param WC_Order $order    Order being paid.
	 * @param float    $amount   Amount, in the order's currency.
	 * @param string   $currency Currency code.
	 * @return void
	 */
	public static function begin( $order, $amount, $currency ) {
		self::$current = 0;

		try {
			if ( ! $order instanceof WC_Order || ! self::table_exists() ) {
				return;
			}

			$now = gmdate( 'Y-m-d H:i:s' );

			self::$current = self::insert(
				array(
					'order_id'       => (int) $order->get_id(),
					'order_number'   => substr( (string) $order->get_order_number(), 0, 64 ),
					'environment'    => WQMS::get_environment(),
					'amount'         => (float) $amount,
					'currency'       => strtoupper( substr( (string) $currency, 0, 3 ) ),
					'status'         => self::STATUS_PENDING,
					'location_check' => self::CHECK_UNVERIFIED,
					'created_at'     => $now,
					'updated_at'     => $now,
				)
			);
		} catch ( \Throwable $e ) {
			self::$current = 0;
		}
	}

	/**
	 * Record the store the attempt is charged to and the location expected.
	 *
	 * @param array $store Store record.
	 * @return void
	 */
	public static function attach_store( $store ) {
		try {
			if ( ! self::$current || ! is_array( $store ) ) {
				return;
			}

			$connection = WQMS_Store::get_connection( $store );

			self::update(
				self::$current,
				array(
					'store_id'             => substr( (string) $store['id'], 0, 40 ),
					'store_name'           => substr( sanitize_text_field( (string) $store['name'] ), 0, 191 ),
					'expected_location_id' => substr( sanitize_text_field( (string) $connection['location_id'] ), 0, 64 ),
				)
			);
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * The attempt was refused by this plugin before Square was contacted.
	 *
	 * Only acts while the attempt is still Pending, so it never overwrites a
	 * result that is already recorded.
	 *
	 * @param string $message Customer-facing message, used when no better reason is known.
	 * @param string $code    Internal code, when there is one.
	 * @return void
	 */
	public static function fail( $message, $code = '' ) {
		try {
			if ( ! self::$current || ! self::is_pending( self::$current ) ) {
				return;
			}

			$code = '' === (string) $code ? 'wqms_payment_blocked' : sanitize_key( $code );

			self::update(
				self::$current,
				array(
					'status'         => self::STATUS_FAILED,
					'location_check' => self::CHECK_NOT_APPLICABLE,
					'error_code'     => substr( $code, 0, 100 ),
					'failure_reason' => self::clean( self::reason_for_code( $code, $message ) ),
				)
			);
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Square rejected the request, or the call to Square failed.
	 *
	 * Square's own error list becomes the code and reason. A declined or invalid
	 * request is a Failed payment; an authentication, rate limit, server or
	 * transport problem is an Error, because the payment never got a verdict.
	 *
	 * @param WP_Error $error Error from the API client.
	 * @return void
	 */
	public static function record_api_error( $error ) {
		try {
			if ( ! self::$current || ! is_wp_error( $error ) ) {
				return;
			}

			$entries = WQMS_Square_API::get_error_entries( $error );

			if ( ! empty( $entries ) ) {
				$first    = $entries[0];
				$code     = isset( $first['code'] ) ? (string) $first['code'] : '';
				$category = isset( $first['category'] ) ? (string) $first['category'] : '';
				$reason   = WQMS_Square_API::summarize_errors( $entries );
				$failed   = in_array( $category, array( 'PAYMENT_METHOD_ERROR', 'INVALID_REQUEST_ERROR' ), true );
			} else {
				$code   = (string) $error->get_error_code();
				$reason = (string) $error->get_error_message();
				$failed = false;

				/*
				 * The API client wraps a transport or parsing problem in a
				 * customer-safe sentence and keeps the real cause in the error
				 * data. That cause is the useful part: keep it rather than the
				 * generic wrapper alone.
				 */
				$data = $error->get_error_data();

				if ( is_array( $data ) ) {
					if ( ! empty( $data['detail'] ) ) {
						$reason .= ' ' . (string) $data['detail'];
					}

					if ( ! empty( $data['status'] ) ) {
						$reason .= ' (HTTP ' . (int) $data['status'] . ')';
					}
				}
			}

			self::update(
				self::$current,
				array(
					'status'         => $failed ? self::STATUS_FAILED : self::STATUS_ERROR,
					'location_check' => self::CHECK_NOT_APPLICABLE,
					'error_code'     => substr( sanitize_text_field( '' === $code ? 'wqms_square_error' : $code ), 0, 100 ),
					'failure_reason' => self::clean( $reason ),
				)
			);
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Something unexpected stopped the attempt after Square was contacted.
	 *
	 * @param string $code   Internal code.
	 * @param string $reason Safe troubleshooting text.
	 * @return void
	 */
	public static function record_error( $code, $reason ) {
		try {
			if ( ! self::$current ) {
				return;
			}

			self::update(
				self::$current,
				array(
					'status'         => self::STATUS_ERROR,
					'location_check' => self::CHECK_NOT_APPLICABLE,
					'error_code'     => substr( sanitize_key( $code ), 0, 100 ),
					'failure_reason' => self::clean( $reason ),
				)
			);
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Square returned a payment: store it and verify where it landed.
	 *
	 * @param array $payment Square payment object.
	 * @return void
	 */
	public static function record_payment( $payment ) {
		try {
			if ( ! self::$current || ! is_array( $payment ) || empty( $payment['id'] ) ) {
				return;
			}

			$row = self::get_row( self::$current );

			if ( ! $row ) {
				return;
			}

			self::update( self::$current, array_merge( array( 'payment_id' => substr( sanitize_text_field( (string) $payment['id'] ), 0, 192 ) ), self::evaluate( $payment, $row['expected_location_id'] ) ) );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * A Square webhook reported on a payment.
	 *
	 * Only resolves a row that is still Pending: the first response could not
	 * confirm the payment or its location, and this is the confirmation.
	 *
	 * @param array $payment Square payment object from the event.
	 * @return void
	 */
	public static function apply_webhook( $payment ) {
		try {
			if ( ! is_array( $payment ) || empty( $payment['id'] ) || ! self::table_exists() ) {
				return;
			}

			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE payment_id = %s AND status = %s ORDER BY id DESC LIMIT 1', sanitize_text_field( (string) $payment['id'] ), self::STATUS_PENDING ), ARRAY_A );

			if ( ! $row ) {
				return;
			}

			self::update( (int) $row['id'], self::evaluate( $payment, $row['expected_location_id'] ) );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Turn a Square payment into a status, a location check and a reason.
	 *
	 * @param array  $payment  Square payment object.
	 * @param string $expected Location ID the store is expected to take payment at.
	 * @return array Columns to write.
	 */
	private static function evaluate( array $payment, $expected ) {
		$square   = isset( $payment['status'] ) ? strtoupper( sanitize_text_field( (string) $payment['status'] ) ) : '';
		$returned = isset( $payment['location_id'] ) ? substr( sanitize_text_field( (string) $payment['location_id'] ), 0, 64 ) : '';
		$expected = (string) $expected;

		if ( '' === $returned || '' === $expected ) {
			$check = self::CHECK_UNVERIFIED;
		} elseif ( $returned === $expected ) {
			$check = self::CHECK_MATCHED;
		} else {
			$check = self::CHECK_MISMATCH;
		}

		$columns = array(
			'returned_location_id' => $returned,
			'location_check'       => $check,
			'error_code'           => '',
			'failure_reason'       => '',
		);

		if ( in_array( $square, array( 'FAILED', 'CANCELED' ), true ) ) {
			$detail = isset( $payment['card_details']['errors'][0] ) && is_array( $payment['card_details']['errors'][0] ) ? $payment['card_details']['errors'][0] : array();

			$columns['status']         = self::STATUS_FAILED;
			$columns['location_check'] = '' === $returned ? self::CHECK_NOT_APPLICABLE : $check;
			$columns['error_code']     = substr( sanitize_text_field( isset( $detail['code'] ) ? (string) $detail['code'] : 'SQUARE_PAYMENT_' . $square ), 0, 100 );
			$columns['failure_reason'] = self::clean( isset( $detail['detail'] ) && '' !== $detail['detail'] ? (string) $detail['detail'] : 'Square reported the payment as ' . $square . '.' );

			return $columns;
		}

		if ( self::CHECK_MISMATCH === $check ) {
			$columns['status']         = self::STATUS_LOCATION_MISMATCH;
			$columns['error_code']     = 'wqms_location_mismatch';
			$columns['failure_reason'] = self::clean( sprintf( 'Square recorded the payment at location %1$s, but the selected store expects location %2$s.', $returned, $expected ) );

			return $columns;
		}

		if ( 'COMPLETED' === $square && self::CHECK_MATCHED === $check ) {
			$columns['status'] = self::STATUS_SUCCESSFUL;

			return $columns;
		}

		// Authorised but not completed, or completed without a location to check.
		$columns['status'] = self::STATUS_PENDING;

		return $columns;
	}

	/* ---------------------------------------------------------------------
	 * Storage helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Insert a row.
	 *
	 * @param array $data Column => value.
	 * @return int Row ID, or 0 on failure.
	 */
	private static function insert( array $data ) {
		global $wpdb;

		$suppress = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$result = $wpdb->insert( self::table_name(), $data );
		$wpdb->suppress_errors( $suppress );

		return $result ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Update a row and stamp the time.
	 *
	 * @param int   $id   Row ID.
	 * @param array $data Column => value.
	 * @return void
	 */
	private static function update( $id, array $data ) {
		global $wpdb;

		$data['updated_at'] = gmdate( 'Y-m-d H:i:s' );

		$suppress = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( self::table_name(), $data, array( 'id' => (int) $id ) );
		$wpdb->suppress_errors( $suppress );
	}

	/**
	 * Read one row.
	 *
	 * @param int $id Row ID.
	 * @return array|null
	 */
	public static function get_row( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', (int) $id ), ARRAY_A );

		return $row ? $row : null;
	}

	/**
	 * Whether a row is still Pending.
	 *
	 * @param int $id Row ID.
	 * @return bool
	 */
	private static function is_pending( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is built from the WordPress prefix.
		return self::STATUS_PENDING === $wpdb->get_var( $wpdb->prepare( 'SELECT status FROM ' . self::table_name() . ' WHERE id = %d', (int) $id ) );
	}

	/**
	 * Make free text safe to keep.
	 *
	 * Strips markup, removes anything shaped like a Square credential or payment
	 * token, and caps the length.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function clean( $text ) {
		$text = sanitize_textarea_field( (string) $text );
		$text = preg_replace( '/(sq0[a-z]{3}-|EAAA|wqms1:)[A-Za-z0-9_\-]{6,}/', '$1[REDACTED]', $text );
		$text = preg_replace( '/\b(cnon|ccof|verf|cmon):[A-Za-z0-9_\-=.]{6,}/i', '$1:[REDACTED]', (string) $text );

		return substr( (string) $text, 0, 500 );
	}

	/**
	 * A specific, internal reason for a plugin-generated refusal.
	 *
	 * The customer-facing sentence passed to the gateway's failure helper is
	 * deliberately vague; the log keeps the reason an administrator needs.
	 *
	 * @param string $code    Internal code.
	 * @param string $message Fallback message.
	 * @return string
	 */
	private static function reason_for_code( $code, $message ) {
		$reasons = array(
			'wqms_store_not_connected'  => 'The store has no usable Square connection for the active environment.',
			'wqms_currency_mismatch'    => 'The shop currency differs from the currency of the store\'s Square location.',
			'wqms_pricing_mismatch'     => 'The order lines do not match the pricing for the store being charged.',
			'wqms_missing_payment_token' => 'No usable Square payment token reached the gateway.',
			'wqms_no_usable_access_token' => 'No usable Square access token could be obtained for the store.',
		);

		return isset( $reasons[ $code ] ) ? $reasons[ $code ] : wp_strip_all_tags( (string) $message );
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	/**
	 * The statuses, as slug => label.
	 *
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			self::STATUS_PENDING           => __( 'Pending', 'woocommerce-square-multi-store' ),
			self::STATUS_SUCCESSFUL        => __( 'Successful', 'woocommerce-square-multi-store' ),
			self::STATUS_FAILED            => __( 'Failed', 'woocommerce-square-multi-store' ),
			self::STATUS_LOCATION_MISMATCH => __( 'Location Mismatch', 'woocommerce-square-multi-store' ),
			self::STATUS_ERROR             => __( 'Error', 'woocommerce-square-multi-store' ),
		);
	}

	/**
	 * Location check results, as slug => label.
	 *
	 * @return array
	 */
	public static function get_checks() {
		return array(
			self::CHECK_MATCHED        => __( 'Matched', 'woocommerce-square-multi-store' ),
			self::CHECK_MISMATCH       => __( 'Mismatch', 'woocommerce-square-multi-store' ),
			self::CHECK_UNVERIFIED     => __( 'Not yet verified', 'woocommerce-square-multi-store' ),
			self::CHECK_NOT_APPLICABLE => __( 'Not applicable', 'woocommerce-square-multi-store' ),
		);
	}

	/**
	 * Read the filters from a set of request values, validated.
	 *
	 * @param array $source Request values, usually $_GET.
	 * @return array
	 */
	public static function read_filters( array $source ) {
		$filters = array(
			'q'      => '',
			'store'  => '',
			'status' => '',
			'pid'    => '',
			'from'   => '',
			'to'     => '',
			'paged'  => 1,
		);

		if ( isset( $source['wqms_log_q'] ) ) {
			$filters['q'] = substr( sanitize_text_field( wp_unslash( $source['wqms_log_q'] ) ), 0, 64 );
		}

		if ( isset( $source['wqms_log_store'] ) ) {
			$store = WQMS_Store::sanitize_store_id( wp_unslash( $source['wqms_log_store'] ) );

			// Only a store that exists can be filtered on; a stale value filters nothing.
			$filters['store'] = null !== WQMS_Store::get_store( $store ) ? $store : '';
		}

		if ( isset( $source['wqms_log_status'] ) ) {
			$status = sanitize_key( wp_unslash( $source['wqms_log_status'] ) );

			$filters['status'] = isset( self::get_statuses()[ $status ] ) ? $status : '';
		}

		if ( isset( $source['wqms_log_pid'] ) ) {
			$filters['pid'] = substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $source['wqms_log_pid'] ) ), 0, 192 );
		}

		foreach ( array(
			'from' => 'wqms_log_from',
			'to'   => 'wqms_log_to',
		) as $key => $param ) {
			if ( isset( $source[ $param ] ) ) {
				$date = sanitize_text_field( wp_unslash( $source[ $param ] ) );

				$filters[ $key ] = self::valid_date( $date ) ? $date : '';
			}
		}

		if ( isset( $source['wqms_log_paged'] ) ) {
			// Not absint(): that would turn -4 into page 4.
			$filters['paged'] = max( 1, (int) $source['wqms_log_paged'] );
		}

		return $filters;
	}

	/**
	 * Whether a string is a real Y-m-d date.
	 *
	 * @param string $date Date.
	 * @return bool
	 */
	private static function valid_date( $date ) {
		$parsed = DateTime::createFromFormat( '!Y-m-d', $date );

		return $parsed && $parsed->format( 'Y-m-d' ) === $date;
	}

	/**
	 * Query the log: filtered, newest first, one page at a time.
	 *
	 * The filtering and paging happen in SQL; the whole log is never loaded.
	 *
	 * @param array $filters Filters from read_filters().
	 * @return array array( rows, total ).
	 */
	public static function query( array $filters ) {
		global $wpdb;

		if ( ! self::table_exists() ) {
			return array( array(), 0 );
		}

		$where = array( '1=1' );
		$args  = array();

		if ( '' !== $filters['q'] ) {
			if ( ctype_digit( $filters['q'] ) ) {
				$where[] = '( order_id = %d OR order_number = %s )';
				$args[]  = (int) $filters['q'];
				$args[]  = $filters['q'];
			} else {
				$where[] = 'order_number = %s';
				$args[]  = $filters['q'];
			}
		}

		if ( '' !== $filters['store'] ) {
			$where[] = 'store_id = %s';
			$args[]  = $filters['store'];
		}

		if ( '' !== $filters['status'] ) {
			$where[] = 'status = %s';
			$args[]  = $filters['status'];
		}

		if ( '' !== $filters['pid'] ) {
			$where[] = 'payment_id LIKE %s';
			$args[]  = $wpdb->esc_like( $filters['pid'] ) . '%';
		}

		// The dates are the site's own days; the table holds UTC.
		if ( '' !== $filters['from'] ) {
			$where[] = 'created_at >= %s';
			$args[]  = self::day_to_utc( $filters['from'], false );
		}

		if ( '' !== $filters['to'] ) {
			$where[] = 'created_at <= %s';
			$args[]  = self::day_to_utc( $filters['to'], true );
		}

		$clause = implode( ' AND ', $where );
		$table  = self::table_name();
		$offset = ( max( 1, (int) $filters['paged'] ) - 1 ) * self::PER_PAGE;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Table name from the prefix; every value goes through prepare().
		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$clause}";
		$total     = (int) ( empty( $args ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) );

		$rows_sql = "SELECT * FROM {$table} WHERE {$clause} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d";
		$rows     = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $args, array( self::PER_PAGE, $offset ) ) ), ARRAY_A );
		// phpcs:enable

		return array( is_array( $rows ) ? $rows : array(), $total );
	}

	/**
	 * Convert a site-local day boundary to a UTC datetime string.
	 *
	 * @param string $day Y-m-d in the site's timezone.
	 * @param bool   $end True for the last second of the day.
	 * @return string
	 */
	private static function day_to_utc( $day, $end ) {
		$moment = new DateTimeImmutable( $day . ( $end ? ' 23:59:59' : ' 00:00:00' ), wp_timezone() );

		return $moment->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/* ---------------------------------------------------------------------
	 * Admin tab
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the current user may see the log.
	 *
	 * @return bool
	 */
	public static function current_user_can_view() {
		return current_user_can( self::CAPABILITY );
	}

	/**
	 * The query arguments this screen uses, to clear when building links.
	 *
	 * @return array
	 */
	private static function param_names() {
		return array( 'wqms_log', 'wqms_log_paged', 'wqms_log_type', 'wqms_log_q', 'wqms_log_store', 'wqms_log_status', 'wqms_log_level', 'wqms_log_dir', 'wqms_log_pid', 'wqms_log_from', 'wqms_log_to' );
	}

	/**
	 * The settings screen URL without this tab's own arguments.
	 *
	 * @return string
	 */
	private static function base_url() {
		return remove_query_arg( self::param_names(), add_query_arg( array() ) );
	}

	/**
	 * Format a stored UTC datetime in the site's timezone.
	 *
	 * @param string $utc Y-m-d H:i:s in UTC.
	 * @return string
	 */
	private static function format_time( $utc ) {
		$timestamp = strtotime( $utc . ' UTC' );

		return $timestamp ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) : '';
	}

	/**
	 * The admin edit URL for an order, without loading the order.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function order_url( $order_id ) {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && method_exists( '\Automattic\WooCommerce\Utilities\OrderUtil', 'get_order_admin_edit_url' ) ) {
			return \Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_edit_url( (int) $order_id );
		}

		return admin_url( 'post.php?post=' . (int) $order_id . '&action=edit' );
	}

	/**
	 * A status badge.
	 *
	 * @param string $status Status slug.
	 * @return string Escaped HTML.
	 */
	private static function badge( $status ) {
		$labels = self::get_statuses();

		return sprintf(
			'<span class="wqms-log-status wqms-log-status--%1$s">%2$s</span>',
			esc_attr( $status ),
			esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status )
		);
	}

	/**
	 * Render the Payment Logs tab: the table, or one entry's details.
	 *
	 * @return void
	 */
	public static function render_tab() {
		if ( ! self::current_user_can_view() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen; the capability is checked above.
		$detail = isset( $_GET['wqms_log'] ) ? absint( $_GET['wqms_log'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; validated in read_type().
		$type = WQMS_Sync_Log::read_type( $_GET );

		echo WQMS_UI::card_open( __( 'Logs', 'woocommerce-square-multi-store' ), __( 'Choose a type. Payment: every payment attempt, always recorded and kept for 90 days. Order and Customer: sync events with Square, recorded when the sync log is switched on.', 'woocommerce-square-multi-store' ), 'data-wqms-logs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.

		if ( ! self::table_exists() ) {
			echo '<p>' . esc_html__( 'The payment log table has not been created yet. Reload this page, or deactivate and reactivate the plugin.', 'woocommerce-square-multi-store' ) . '</p>';
			echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.

			return;
		}

		if ( WQMS_Sync_Log::TYPE_PAYMENT !== $type ) {
			WQMS_Sync_Log::render_list( WQMS_Sync_Log::read_filters( $_GET ), self::base_url() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters, each validated in read_filters().
		} elseif ( $detail ) {
			self::render_detail( $detail );
		} else {
			self::render_list();
		}

		echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.
	}

	/**
	 * The filter bar and the table.
	 *
	 * The controls carry no `name`, so the settings form around them never
	 * submits them; a small script turns them into a normal GET request. A real
	 * form cannot be nested inside the settings form.
	 *
	 * @return void
	 */
	private static function render_list() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filters, each validated in read_filters().
		$filters = self::read_filters( $_GET );

		list( $rows, $total ) = self::query( $filters );

		$statuses = self::get_statuses();
		$base     = self::base_url();
		?>
		<div class="wqms-logs__filters">
			<?php WQMS_Sync_Log::render_type_select( WQMS_Sync_Log::TYPE_PAYMENT ); ?>
			<label>
				<span><?php esc_html_e( 'Order number / ID', 'woocommerce-square-multi-store' ); ?></span>
				<input type="text" data-wqms-log-param="wqms_log_q" value="<?php echo esc_attr( $filters['q'] ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></span>
				<select data-wqms-log-param="wqms_log_store">
					<option value=""><?php esc_html_e( 'All stores', 'woocommerce-square-multi-store' ); ?></option>
					<?php foreach ( WQMS_Store::get_stores() as $store_id => $store ) : ?>
						<option value="<?php echo esc_attr( $store_id ); ?>" <?php selected( $filters['store'], (string) $store_id ); ?>><?php echo esc_html( $store['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span><?php esc_html_e( 'Status', 'woocommerce-square-multi-store' ); ?></span>
				<select data-wqms-log-param="wqms_log_status">
					<option value=""><?php esc_html_e( 'All statuses', 'woocommerce-square-multi-store' ); ?></option>
					<?php foreach ( $statuses as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['status'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span><?php esc_html_e( 'Square payment ID', 'woocommerce-square-multi-store' ); ?></span>
				<input type="text" data-wqms-log-param="wqms_log_pid" value="<?php echo esc_attr( $filters['pid'] ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'From', 'woocommerce-square-multi-store' ); ?></span>
				<input type="date" data-wqms-log-param="wqms_log_from" value="<?php echo esc_attr( $filters['from'] ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'To', 'woocommerce-square-multi-store' ); ?></span>
				<input type="date" data-wqms-log-param="wqms_log_to" value="<?php echo esc_attr( $filters['to'] ); ?>" />
			</label>
			<span class="wqms-logs__actions">
				<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>" data-wqms-log-apply><?php esc_html_e( 'Filter', 'woocommerce-square-multi-store' ); ?></button>
				<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" href="<?php echo esc_url( $base . '#payment-logs' ); ?>"><?php esc_html_e( 'Reset', 'woocommerce-square-multi-store' ); ?></a>
			</span>
		</div>

		<table class="widefat striped wqms-logs__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date / Time', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Order', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Amount', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Square Payment ID', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Location Check', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Failure Reason', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Details', 'woocommerce-square-multi-store' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="9"><?php esc_html_e( 'No payment attempts match.', 'woocommerce-square-multi-store' ); ?></td></tr>
				<?php endif; ?>
				<?php
				$checks = self::get_checks();
				foreach ( $rows as $row ) :
					$detail_url = add_query_arg( 'wqms_log', (int) $row['id'], $base ) . '#payment-logs';
					?>
					<tr>
						<td><?php echo esc_html( self::format_time( $row['created_at'] ) ); ?></td>
						<td>
							<?php if ( (int) $row['order_id'] ) : ?>
								<a href="<?php echo esc_url( self::order_url( $row['order_id'] ) ); ?>">#<?php echo esc_html( '' !== $row['order_number'] ? $row['order_number'] : $row['order_id'] ); ?></a>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<td><?php echo '' !== $row['store_name'] ? esc_html( $row['store_name'] ) : '&mdash;'; ?></td>
						<td><?php echo wp_kses_post( wc_price( (float) $row['amount'], array( 'currency' => $row['currency'] ) ) ); ?></td>
						<td><?php echo self::badge( $row['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></td>
						<td><?php echo '' !== $row['payment_id'] ? '<code>' . esc_html( $row['payment_id'] ) . '</code>' : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inline. ?></td>
						<td><?php echo esc_html( isset( $checks[ $row['location_check'] ] ) ? $checks[ $row['location_check'] ] : $row['location_check'] ); ?></td>
						<td><?php echo '' !== (string) $row['failure_reason'] ? esc_html( wp_trim_words( (string) $row['failure_reason'], 14 ) ) : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inline. ?></td>
						<td><a href="<?php echo esc_url( $detail_url ); ?>"><?php esc_html_e( 'View Details', 'woocommerce-square-multi-store' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php

		$pages = (int) ceil( $total / self::PER_PAGE );

		if ( $pages > 1 ) {
			$query = array();

			foreach ( array(
				'q'      => 'wqms_log_q',
				'store'  => 'wqms_log_store',
				'status' => 'wqms_log_status',
				'pid'    => 'wqms_log_pid',
				'from'   => 'wqms_log_from',
				'to'     => 'wqms_log_to',
			) as $key => $param ) {
				if ( '' !== $filters[ $key ] ) {
					$query[ $param ] = $filters[ $key ];
				}
			}

			echo '<div class="wqms-logs__pagination">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'         => add_query_arg( 'wqms_log_paged', '%#%', add_query_arg( $query, $base ) ),
						'format'       => '',
						'current'      => (int) $filters['paged'],
						'total'        => $pages,
						'add_fragment' => '#payment-logs',
					)
				)
			);
			echo '</div>';
		}

		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %d: number of payment attempts matching the filters. */
				_n( '%d payment attempt.', '%d payment attempts.', $total, 'woocommerce-square-multi-store' ),
				$total
			)
		) . '</p>';
	}

	/**
	 * One entry's details.
	 *
	 * @param int $id Row ID.
	 * @return void
	 */
	private static function render_detail( $id ) {
		$row  = self::get_row( $id );
		$back = self::base_url() . '#payment-logs';

		echo '<p><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back to payment logs', 'woocommerce-square-multi-store' ) . '</a></p>';

		if ( ! $row ) {
			echo '<p>' . esc_html__( 'That payment log entry could not be found. It may have been removed after 90 days.', 'woocommerce-square-multi-store' ) . '</p>';

			return;
		}

		$checks = self::get_checks();
		$none   = '&mdash;';
		$items  = array(
			__( 'Order', 'woocommerce-square-multi-store' )                 => (int) $row['order_id'] ? '<a href="' . esc_url( self::order_url( $row['order_id'] ) ) . '">#' . esc_html( '' !== $row['order_number'] ? $row['order_number'] : $row['order_id'] ) . '</a>' : $none,
			__( 'Store', 'woocommerce-square-multi-store' )                 => '' !== $row['store_name'] ? esc_html( $row['store_name'] ) . ( '' !== $row['store_id'] ? ' <code>' . esc_html( $row['store_id'] ) . '</code>' : '' ) : $none,
			__( 'Environment', 'woocommerce-square-multi-store' )           => '' !== $row['environment'] ? esc_html( $row['environment'] ) : $none,
			__( 'Amount / currency', 'woocommerce-square-multi-store' )     => wp_kses_post( wc_price( (float) $row['amount'], array( 'currency' => $row['currency'] ) ) ) . ' ' . esc_html( $row['currency'] ),
			__( 'Payment status', 'woocommerce-square-multi-store' )        => self::badge( $row['status'] ),
			__( 'Expected location ID', 'woocommerce-square-multi-store' )  => '' !== $row['expected_location_id'] ? '<code>' . esc_html( $row['expected_location_id'] ) . '</code>' : $none,
			__( 'Returned location ID', 'woocommerce-square-multi-store' )  => '' !== $row['returned_location_id'] ? '<code>' . esc_html( $row['returned_location_id'] ) . '</code>' : $none,
			__( 'Location verification', 'woocommerce-square-multi-store' ) => esc_html( isset( $checks[ $row['location_check'] ] ) ? $checks[ $row['location_check'] ] : $row['location_check'] ),
			__( 'Square payment ID', 'woocommerce-square-multi-store' )     => '' !== $row['payment_id'] ? '<code>' . esc_html( $row['payment_id'] ) . '</code>' : $none,
			__( 'Square error code', 'woocommerce-square-multi-store' )     => '' !== $row['error_code'] ? '<code>' . esc_html( $row['error_code'] ) . '</code>' : $none,
			__( 'Failure reason', 'woocommerce-square-multi-store' )        => '' !== (string) $row['failure_reason'] ? esc_html( $row['failure_reason'] ) : $none,
			__( 'Attempt time', 'woocommerce-square-multi-store' )          => esc_html( self::format_time( $row['created_at'] ) ),
			__( 'Last updated', 'woocommerce-square-multi-store' )          => esc_html( self::format_time( $row['updated_at'] ) ),
		);

		echo '<table class="widefat striped wqms-logs__detail"><tbody>';

		foreach ( $items as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $value . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped where it is built above.
		}

		echo '</tbody></table>';
	}
}
