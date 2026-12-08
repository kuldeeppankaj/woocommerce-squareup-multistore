<?php
/**
 * Order and Customer sync log.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * One row per sync event between WooCommerce and Square: orders, customers,
 * status changes and the order webhooks Square sends back.
 *
 * It sits beside the Payment Log and is shown with it, on the same Logs tab,
 * through that tab's Type filter. Payment logging is separate and always on; this
 * log is off by default and, while off, does no work at all.
 *
 * The log only observes. Every method here swallows its own failures: a problem
 * here must never change what a customer, an order or Square sees. Writes are
 * held in memory and made once the request is finished, so checkout and payment
 * never wait on them.
 *
 * Privacy: names are never logged. Emails and phone numbers that turn up in
 * free text are masked, and tokens, secrets and card tokens are redacted, so the
 * log is safe to read and share when debugging.
 */
class WQMS_Sync_Log {

	/** Settings keys: the switch and the retention period, for these events only. */
	const SETTING      = 'sync_log';
	const SETTING_DAYS = 'sync_log_days';

	/** Schema version, kept in an option so the table is only built when needed. */
	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'wqms_sync_log_db_version';

	/** Daily cleanup event. */
	const CRON_HOOK = 'wqms_sync_log_cleanup';

	/** Admin action that empties one type's rows. */
	const ACTION_CLEAR = 'wqms_clear_sync_log';

	/** Days to keep rows unless the setting says otherwise. */
	const DEFAULT_DAYS = 30;

	/** Rows per page on the admin screen. */
	const PER_PAGE = 20;

	/** The most events held in memory in one request. */
	const BUFFER_LIMIT = 100;

	/** Log types. Payment is the Payment Log's own. */
	const TYPE_PAYMENT  = 'payment';
	const TYPE_ORDER    = 'order';
	const TYPE_CUSTOMER = 'customer';

	/** Directions. */
	const OUT = 'outbound';
	const IN  = 'inbound';

	/**
	 * Events waiting to be written.
	 *
	 * @var array
	 */
	private static $buffer = array();

	/**
	 * Whether the write at the end of the request is registered.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup' ) );
		add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
		add_action( 'admin_post_' . self::ACTION_CLEAR, array( __CLASS__, 'handle_clear' ) );
		add_action( 'init', array( __CLASS__, 'migrate_default' ), 5 );
	}

	/** Option that records the one-time switch of the log to on by default. */
	const DEFAULT_ON_OPTION = 'wqms_sync_log_default_on';

	/**
	 * The log used to be off until someone found the setting, so a site could be
	 * losing sync events without knowing. Once, a stored "off" is turned on; after
	 * that the setting is the site's own choice again.
	 *
	 * @return void
	 */
	public static function migrate_default() {
		if ( get_option( self::DEFAULT_ON_OPTION ) ) {
			return;
		}

		update_option( self::DEFAULT_ON_OPTION, time(), false );

		$stored = get_option( WQMS::SETTINGS_OPTION, array() );

		if ( is_array( $stored ) && isset( $stored[ self::SETTING ] ) && 'yes' !== $stored[ self::SETTING ] ) {
			$stored[ self::SETTING ] = 'yes';
			update_option( WQMS::SETTINGS_OPTION, $stored );
			WQMS::flush_settings_cache();
		}
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Whether sync events are being recorded.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === WQMS::get_setting( self::SETTING, 'yes' );
	}

	/**
	 * Days a row is kept.
	 *
	 * @return int
	 */
	public static function retention_days() {
		$days = (int) WQMS::get_setting( self::SETTING_DAYS, self::DEFAULT_DAYS );

		return $days < 1 ? self::DEFAULT_DAYS : min( 365, $days );
	}

	/**
	 * The settings, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING      => array(
				'title'       => __( 'Order and customer sync log', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Record order and customer sync events in the Logs tab', 'woocommerce-square-multi-store' ),
				'description' => __( 'Sync attempts (successful or not), the order webhooks Square sends, and errors. Emails and phone numbers are masked; tokens and secrets are never written. Payment logging is separate and always on.', 'woocommerce-square-multi-store' ),
				'default'     => 'yes',
			),
			self::SETTING_DAYS => array(
				'title'             => __( 'Keep the sync log for (days)', 'woocommerce-square-multi-store' ),
				'type'              => 'number',
				'description'       => __( 'Older sync events are removed automatically every day.', 'woocommerce-square-multi-store' ),
				'default'           => (string) self::DEFAULT_DAYS,
				'custom_attributes' => array(
					'min'  => 1,
					'max'  => 365,
					'step' => 1,
				),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Table and schedule
	 * ------------------------------------------------------------------ */

	/**
	 * The table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . 'wqms_sync_log';
	}

	/**
	 * Create or update the table. Safe to run any number of times.
	 *
	 * @param bool $force Rebuild even when the schema version is current.
	 * @return void
	 */
	public static function install( $force = false ) {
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
				created_at DATETIME NOT NULL,
				level VARCHAR(10) NOT NULL DEFAULT 'info',
				log_type VARCHAR(12) NOT NULL DEFAULT 'order',
				direction VARCHAR(10) NOT NULL DEFAULT 'outbound',
				event VARCHAR(40) NOT NULL DEFAULT '',
				order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				order_number VARCHAR(64) NOT NULL DEFAULT '',
				store_id VARCHAR(40) NOT NULL DEFAULT '',
				reference VARCHAR(64) NOT NULL DEFAULT '',
				message TEXT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY type_created (log_type, created_at),
				KEY level_created (level, created_at),
				KEY order_id (order_id),
				KEY order_number (order_number)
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
	 * Remove rows older than the retention period. Runs whether or not logging is
	 * on, so switching it off still lets old rows age out. Touches only this table.
	 *
	 * @return int Rows removed.
	 */
	public static function cleanup() {
		global $wpdb;

		if ( ! self::table_exists() ) {
			return 0;
		}

		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( self::retention_days() * DAY_IN_SECONDS ) );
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
	 * Writing
	 * ------------------------------------------------------------------ */

	/**
	 * Record one sync event. Does nothing, and costs almost nothing, while the log
	 * is off. Never throws.
	 *
	 * @param string $type      order | customer.
	 * @param string $direction outbound | inbound.
	 * @param string $level     info | warning | error.
	 * @param string $event     Short event name, such as order_create.
	 * @param string $message   What happened. Masked before it is kept.
	 * @param array  $context   Optional: order_id, store_id, reference (a Square ID).
	 * @return void
	 */
	public static function record( $type, $direction, $level, $event, $message, array $context = array() ) {
		try {
			if ( ! self::is_enabled() || ! in_array( $type, array( self::TYPE_ORDER, self::TYPE_CUSTOMER ), true ) ) {
				return;
			}

			$message  = self::scrub( $message );
			$order_id = isset( $context['order_id'] ) ? (int) $context['order_id'] : 0;

			// Most messages already name the order; pick it up so the row can be filtered by it.
			if ( ! $order_id && preg_match( '/\border\s+#?(\d+)/i', $message, $found ) ) {
				$order_id = (int) $found[1];
			}

			if ( count( self::$buffer ) >= self::BUFFER_LIMIT ) {
				return;
			}

			// An event anyone can trigger from outside (a rejected webhook) is kept at most once per window.
			if ( ! empty( $context['throttle'] ) ) {
				$gate = 'wqms_slog_' . md5( $event . '|' . $message );

				if ( false !== get_transient( $gate ) ) {
					return;
				}

				set_transient( $gate, 1, (int) $context['throttle'] );
			}

			self::$buffer[] = array(
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'level'      => in_array( $level, array( 'info', 'warning', 'error' ), true ) ? $level : 'info',
				'log_type'   => $type,
				'direction'  => self::IN === $direction ? self::IN : self::OUT,
				'event'      => substr( sanitize_key( $event ), 0, 40 ),
				'order_id'   => $order_id,
				'store_id'   => isset( $context['store_id'] ) ? substr( sanitize_key( (string) $context['store_id'] ), 0, 40 ) : '',
				'reference'  => isset( $context['reference'] ) ? substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $context['reference'] ), 0, 64 ) : '',
				'message'    => $message,
			);

			if ( ! self::$hooked ) {
				self::$hooked = true;
				add_action( 'shutdown', array( __CLASS__, 'flush' ), 5 );
			}
		} catch ( Throwable $e ) {
			unset( $e ); // Logging must never get in the way.
		}
	}

	/**
	 * Write the held events. Runs after the response has been prepared.
	 *
	 * @return void
	 */
	public static function flush() {
		global $wpdb;

		$rows         = self::$buffer;
		self::$buffer = array();

		if ( ! $rows ) {
			return;
		}

		try {
			if ( ! self::table_exists() ) {
				self::install();
			}

			$numbers = array();

			foreach ( $rows as $row ) {
				$order_id = (int) $row['order_id'];

				if ( $order_id && ! isset( $numbers[ $order_id ] ) ) {
					$order                = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
					$numbers[ $order_id ] = $order ? substr( (string) $order->get_order_number(), 0, 64 ) : '';

					// The store the order was charged to, when the event did not say.
					if ( $order && '' === $row['store_id'] ) {
						$numbers[ 'store_' . $order_id ] = substr( sanitize_key( (string) $order->get_meta( '_wqms_store_id', true ) ), 0, 40 );
					}
				}
			}

			foreach ( $rows as $row ) {
				$order_id = (int) $row['order_id'];

				$row['order_number'] = $order_id && isset( $numbers[ $order_id ] ) ? $numbers[ $order_id ] : '';

				if ( '' === $row['store_id'] && isset( $numbers[ 'store_' . $order_id ] ) ) {
					$row['store_id'] = $numbers[ 'store_' . $order_id ];
				}

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->insert( self::table_name(), $row );
			}
		} catch ( Throwable $e ) {
			unset( $e );
		}
	}

	/* ---------------------------------------------------------------------
	 * Masking
	 * ------------------------------------------------------------------ */

	/**
	 * Make free text safe to keep: tokens redacted, emails and phone numbers masked.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function scrub( $text ) {
		// Tokens, secrets and card tokens first, with the same rules as the Payment Log.
		$text = WQMS_Payment_Log::clean( wp_strip_all_tags( (string) $text ) );

		$text = (string) preg_replace_callback(
			'/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/',
			static function ( $m ) {
				return self::mask_email( $m[0] );
			},
			$text
		);

		return (string) preg_replace_callback(
			'/\+?\d[\d\s().\-]{6,}\d/',
			static function ( $m ) {
				return self::mask_phone( $m[0] );
			},
			$text
		);
	}

	/**
	 * An email with only its first letter and domain left.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	public static function mask_email( $email ) {
		$parts = explode( '@', (string) $email, 2 );

		return 2 === count( $parts ) && '' !== $parts[0] ? substr( $parts[0], 0, 1 ) . '***@' . $parts[1] : '[email]';
	}

	/**
	 * A phone number with only its last two digits left.
	 *
	 * @param string $phone Phone number.
	 * @return string
	 */
	public static function mask_phone( $phone ) {
		$digits = preg_replace( '/\D/', '', (string) $phone );

		return strlen( $digits ) >= 2 ? '***' . substr( $digits, -2 ) : '[phone]';
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	/**
	 * The log types, as slug => label.
	 *
	 * @return array
	 */
	public static function get_types() {
		return array(
			self::TYPE_PAYMENT  => __( 'Payment', 'woocommerce-square-multi-store' ),
			self::TYPE_ORDER    => __( 'Order', 'woocommerce-square-multi-store' ),
			self::TYPE_CUSTOMER => __( 'Customer', 'woocommerce-square-multi-store' ),
		);
	}

	/**
	 * The log type asked for, validated. Payment when none is given.
	 *
	 * @param array $source Request values, usually $_GET.
	 * @return string
	 */
	public static function read_type( array $source ) {
		$type = isset( $source['wqms_log_type'] ) ? sanitize_key( wp_unslash( $source['wqms_log_type'] ) ) : '';

		return isset( self::get_types()[ $type ] ) ? $type : self::TYPE_PAYMENT;
	}

	/**
	 * The levels, as slug => label.
	 *
	 * @return array
	 */
	public static function get_levels() {
		return array(
			'error'   => __( 'Error', 'woocommerce-square-multi-store' ),
			'warning' => __( 'Warning', 'woocommerce-square-multi-store' ),
			'info'    => __( 'Info', 'woocommerce-square-multi-store' ),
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
			'type'  => self::read_type( $source ),
			'q'     => '',
			'store' => '',
			'level' => '',
			'dir'   => '',
			'from'  => '',
			'to'    => '',
			'paged' => 1,
		);

		if ( isset( $source['wqms_log_q'] ) ) {
			$filters['q'] = substr( sanitize_text_field( wp_unslash( $source['wqms_log_q'] ) ), 0, 64 );
		}

		if ( isset( $source['wqms_log_store'] ) ) {
			$store            = WQMS_Store::sanitize_store_id( wp_unslash( $source['wqms_log_store'] ) );
			$filters['store'] = null !== WQMS_Store::get_store( $store ) ? $store : '';
		}

		if ( isset( $source['wqms_log_level'] ) ) {
			$level            = sanitize_key( wp_unslash( $source['wqms_log_level'] ) );
			$filters['level'] = isset( self::get_levels()[ $level ] ) ? $level : '';
		}

		if ( isset( $source['wqms_log_dir'] ) ) {
			$dir            = sanitize_key( wp_unslash( $source['wqms_log_dir'] ) );
			$filters['dir'] = in_array( $dir, array( self::OUT, self::IN ), true ) ? $dir : '';
		}

		foreach ( array(
			'from' => 'wqms_log_from',
			'to'   => 'wqms_log_to',
		) as $key => $param ) {
			if ( isset( $source[ $param ] ) ) {
				$date = sanitize_text_field( wp_unslash( $source[ $param ] ) );
				$day  = DateTime::createFromFormat( '!Y-m-d', $date );

				$filters[ $key ] = $day && $day->format( 'Y-m-d' ) === $date ? $date : '';
			}
		}

		if ( isset( $source['wqms_log_paged'] ) ) {
			$filters['paged'] = max( 1, (int) $source['wqms_log_paged'] );
		}

		return $filters;
	}

	/**
	 * Query the log: filtered, newest first, one page at a time.
	 *
	 * @param array $filters Filters from read_filters().
	 * @return array array( rows, total ).
	 */
	public static function query( array $filters ) {
		global $wpdb;

		if ( ! self::table_exists() ) {
			return array( array(), 0 );
		}

		$where = array( 'log_type = %s' );
		$args  = array( $filters['type'] );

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

		foreach ( array(
			'store' => 'store_id',
			'level' => 'level',
			'dir'   => 'direction',
		) as $key => $column ) {
			if ( '' !== $filters[ $key ] ) {
				$where[] = $column . ' = %s';
				$args[]  = $filters[ $key ];
			}
		}

		// The dates are the site's own days; the table holds UTC.
		if ( '' !== $filters['from'] ) {
			$where[] = 'created_at >= %s';
			$args[]  = ( new DateTimeImmutable( $filters['from'] . ' 00:00:00', wp_timezone() ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		}

		if ( '' !== $filters['to'] ) {
			$where[] = 'created_at <= %s';
			$args[]  = ( new DateTimeImmutable( $filters['to'] . ' 23:59:59', wp_timezone() ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		}

		$clause = implode( ' AND ', $where );
		$table  = self::table_name();
		$offset = ( max( 1, (int) $filters['paged'] ) - 1 ) * self::PER_PAGE;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Table name from the prefix; every value goes through prepare().
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$clause}", $args ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$clause} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", array_merge( $args, array( self::PER_PAGE, $offset ) ) ), ARRAY_A );
		// phpcs:enable

		return array( is_array( $rows ) ? $rows : array(), $total );
	}

	/**
	 * Empty one type's rows. Admin-only, nonce-checked, then back to the Logs tab.
	 *
	 * @return void
	 */
	public static function handle_clear() {
		if ( ! WQMS_Payment_Log::current_user_can_view() ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'woocommerce-square-multi-store' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ACTION_CLEAR );

		global $wpdb;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above.
		$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';

		if ( in_array( $type, array( self::TYPE_ORDER, self::TYPE_CUSTOMER ), true ) && self::table_exists() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( self::table_name(), array( 'log_type' => $type ), array( '%s' ) );
		}

		$back = wp_get_referer();

		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Admin: the Order and Customer views of the Logs tab
	 * ------------------------------------------------------------------ */

	/**
	 * The filter bar and the table for the Order or Customer type.
	 *
	 * Same layout as the Payment view: controls without a name, turned into a GET
	 * request by the Logs tab's script.
	 *
	 * @param array  $filters Filters from read_filters().
	 * @param string $base    The settings screen URL without this tab's arguments.
	 * @return void
	 */
	public static function render_list( array $filters, $base ) {
		list( $rows, $total ) = self::query( $filters );

		$stores = WQMS_Store::get_stores();
		$levels = self::get_levels();
		$orders = self::TYPE_ORDER === $filters['type'];
		$clear  = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION_CLEAR,
					'type'   => $filters['type'],
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION_CLEAR
		);

		if ( ! self::is_enabled() ) {
			echo '<p class="description">' . esc_html__( 'The order and customer sync log is switched off, so nothing new is being recorded. Turn it on under Settings, Logging.', 'woocommerce-square-multi-store' ) . '</p>';
		}
		?>
		<div class="wqms-logs__filters">
			<?php self::render_type_select( $filters['type'] ); ?>
			<label>
				<span><?php esc_html_e( 'Order number / ID', 'woocommerce-square-multi-store' ); ?></span>
				<input type="text" data-wqms-log-param="wqms_log_q" value="<?php echo esc_attr( $filters['q'] ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></span>
				<select data-wqms-log-param="wqms_log_store">
					<option value=""><?php esc_html_e( 'All stores', 'woocommerce-square-multi-store' ); ?></option>
					<?php foreach ( $stores as $store_id => $store ) : ?>
						<option value="<?php echo esc_attr( $store_id ); ?>" <?php selected( $filters['store'], (string) $store_id ); ?>><?php echo esc_html( $store['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span><?php esc_html_e( 'Level', 'woocommerce-square-multi-store' ); ?></span>
				<select data-wqms-log-param="wqms_log_level">
					<option value=""><?php esc_html_e( 'All levels', 'woocommerce-square-multi-store' ); ?></option>
					<?php foreach ( $levels as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['level'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span><?php esc_html_e( 'Direction', 'woocommerce-square-multi-store' ); ?></span>
				<select data-wqms-log-param="wqms_log_dir">
					<option value=""><?php esc_html_e( 'Both', 'woocommerce-square-multi-store' ); ?></option>
					<option value="<?php echo esc_attr( self::OUT ); ?>" <?php selected( $filters['dir'], self::OUT ); ?>><?php esc_html_e( 'Outbound (WooCommerce to Square)', 'woocommerce-square-multi-store' ); ?></option>
					<option value="<?php echo esc_attr( self::IN ); ?>" <?php selected( $filters['dir'], self::IN ); ?>><?php esc_html_e( 'Inbound (Square to WooCommerce)', 'woocommerce-square-multi-store' ); ?></option>
				</select>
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
				<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" href="<?php echo esc_url( add_query_arg( 'wqms_log_type', $filters['type'], $base ) . '#payment-logs' ); ?>"><?php esc_html_e( 'Reset', 'woocommerce-square-multi-store' ); ?></a>
			</span>
		</div>

		<table class="widefat striped wqms-logs__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date / Time', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Level', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Direction', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Event', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Order', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php echo esc_html( $orders ? __( 'Square order ID', 'woocommerce-square-multi-store' ) : __( 'Square customer ID', 'woocommerce-square-multi-store' ) ); ?></th>
					<th scope="col"><?php esc_html_e( 'Message', 'woocommerce-square-multi-store' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'No events match.', 'woocommerce-square-multi-store' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( self::format_time( $row['created_at'] ) ); ?></td>
						<td><span class="wqms-log-status wqms-log-status--<?php echo esc_attr( $row['level'] ); ?>"><?php echo esc_html( isset( $levels[ $row['level'] ] ) ? $levels[ $row['level'] ] : $row['level'] ); ?></span></td>
						<td><?php echo esc_html( self::IN === $row['direction'] ? __( 'Inbound', 'woocommerce-square-multi-store' ) : __( 'Outbound', 'woocommerce-square-multi-store' ) ); ?></td>
						<td><code><?php echo esc_html( $row['event'] ); ?></code></td>
						<td>
							<?php if ( (int) $row['order_id'] ) : ?>
								<a href="<?php echo esc_url( self::order_url( $row['order_id'] ) ); ?>">#<?php echo esc_html( '' !== $row['order_number'] ? $row['order_number'] : $row['order_id'] ); ?></a>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( isset( $stores[ $row['store_id'] ]['name'] ) ? $stores[ $row['store_id'] ]['name'] : ( '' !== $row['store_id'] ? $row['store_id'] : '—' ) ); ?></td>
						<td><?php echo '' !== $row['reference'] ? '<code>' . esc_html( $row['reference'] ) . '</code>' : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inline. ?></td>
						<td><?php echo esc_html( (string) $row['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php

		$pages = (int) ceil( $total / self::PER_PAGE );

		if ( $pages > 1 ) {
			$query = array( 'wqms_log_type' => $filters['type'] );

			foreach ( array(
				'q'     => 'wqms_log_q',
				'store' => 'wqms_log_store',
				'level' => 'wqms_log_level',
				'dir'   => 'wqms_log_dir',
				'from'  => 'wqms_log_from',
				'to'    => 'wqms_log_to',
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
				/* translators: 1: number of events matching the filters, 2: days the sync log is kept. */
				_n( '%1$d event. Kept for %2$d days.', '%1$d events. Kept for %2$d days.', $total, 'woocommerce-square-multi-store' ),
				$total,
				self::retention_days()
			)
		) . ' <a href="' . esc_url( $clear ) . '" onclick="return window.confirm(\'' . esc_js( __( 'Remove every event of this type from the log?', 'woocommerce-square-multi-store' ) ) . '\');">' . esc_html__( 'Clear these events', 'woocommerce-square-multi-store' ) . '</a></p>';
	}

	/**
	 * The Type selector, shown at the start of every view's filter bar.
	 *
	 * @param string $current Current type.
	 * @return void
	 */
	public static function render_type_select( $current ) {
		?>
		<label>
			<span><?php esc_html_e( 'Type', 'woocommerce-square-multi-store' ); ?></span>
			<select data-wqms-log-param="wqms_log_type" data-wqms-log-type>
				<?php foreach ( self::get_types() as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php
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
}
