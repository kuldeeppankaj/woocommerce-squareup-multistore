<?php
/**
 * Catering pickup date and time.
 *
 * The customer chooses when they will collect the order, on the catering form. The choice is required,
 * must be at least 24 hours ahead, and follows the opening hours of the chosen store (the new prepay
 * journey, where a store is chosen on the form) or a default window (the original journey, where no store
 * is chosen yet). It is saved on the order, shown on the invoice, the emails and the order screens, sent to
 * Square as a scheduled pickup, and the customer gets a reminder 12 hours before.
 *
 * It only adds a value to the order. It never touches payments, totals or statuses, and an order without a
 * pickup time (made before this existed) behaves exactly as it did.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pickup date and time for catering orders.
 */
class WQMS_Catering_Pickup {

	/** Order meta: the pickup moment, a Unix timestamp. */
	const META_AT = '_wqms_pickup_at';

	/** Order meta: the pickup day (Y-m-d) of an order booked for today with no set time. */
	const META_DAY = '_wqms_pickup_day';

	/** Order meta: the timezone the customer chose it in (the store's, or the site's). */
	const META_TZ = '_wqms_pickup_tz';

	/** Order meta: when the pickup reminder was sent. */
	const META_REMINDER_SENT = '_wqms_pickup_reminder_sent';

	/** admin-ajax action: the times available on a date. */
	const AJAX_SLOTS = 'wqms_catering_pickup_slots';

	/** Cron hook: send the pickup reminders that are due. */
	const CRON_HOOK = 'wqms_pickup_reminders';

	/** Cron schedule shared with the unpaid-order check. */
	const INTERVAL = 'wqms_ten_minutes';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		// The field sits after the store choice (priority 10 in the prepay module), so a store is known first.
		add_action( 'wqms_catering_form_after_details', array( __CLASS__, 'open_row' ), 5 );
		add_action( 'wqms_catering_form_after_details', array( __CLASS__, 'render_field' ), 20 );
		add_action( 'wqms_catering_form_after_details', array( __CLASS__, 'close_row' ), 30 );
		add_filter( 'wqms_catering_script_data', array( __CLASS__, 'filter_script_data' ), 20 );
		add_filter( 'wqms_catering_submit_checks', array( __CLASS__, 'filter_submit_checks' ), 20, 3 );
		add_action( 'wqms_catering_order_prepare', array( __CLASS__, 'prepare_order' ), 20 );

		add_action( 'wp_ajax_' . self::AJAX_SLOTS, array( __CLASS__, 'ajax_slots' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_SLOTS, array( __CLASS__, 'ajax_slots' ) );

		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Ten minutes is deliberate.
		add_action( 'init', array( __CLASS__, 'schedule_reminders' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'send_due_reminders' ) );
	}

	/* ---------------------------------------------------------------------
	 * The rules (each can be changed with a filter)
	 * ------------------------------------------------------------------ */

	/**
	 * Hours of notice the store needs.
	 *
	 * @return int
	 */
	public static function notice_hours() {
		return max( 0, (int) apply_filters( 'wqms_catering_pickup_notice_hours', 24 ) );
	}

	/**
	 * Minutes between the pickup times offered.
	 *
	 * @return int
	 */
	public static function slot_minutes() {
		return max( 5, min( 240, (int) apply_filters( 'wqms_catering_pickup_slot_minutes', 30 ) ) );
	}

	/**
	 * How many days ahead a pickup can be booked.
	 *
	 * @return int
	 */
	public static function max_days() {
		return max( 1, (int) apply_filters( 'wqms_catering_pickup_max_days', 90 ) );
	}

	/**
	 * Preparation time sent to Square with the scheduled pickup, in hours.
	 *
	 * @return int
	 */
	public static function prep_hours() {
		return max( 0, (int) apply_filters( 'wqms_catering_pickup_prep_hours', 24 ) );
	}

	/**
	 * Hours before the pickup that the customer is reminded.
	 *
	 * @return int
	 */
	public static function reminder_hours() {
		return max( 1, (int) apply_filters( 'wqms_catering_pickup_reminder_hours', 12 ) );
	}

	/**
	 * Opening window used when there is no store, or a store keeps no hours: 8:00 to 18:00.
	 *
	 * @return array{open:string,close:string}
	 */
	private static function default_window() {
		$window = (array) apply_filters( 'wqms_catering_pickup_default_window', array( 'open' => '08:00', 'close' => '18:00' ) );

		return array(
			'open'  => isset( $window['open'] ) ? (string) $window['open'] : '08:00',
			'close' => isset( $window['close'] ) ? (string) $window['close'] : '18:00',
		);
	}

	/* ---------------------------------------------------------------------
	 * Times
	 * ------------------------------------------------------------------ */

	/**
	 * The store a request is for: the posted store when the prepay journey is on, else none.
	 *
	 * @param string $posted Store ID from the request.
	 * @return array|null Store record, or null.
	 */
	private static function store_record( $posted ) {
		if ( '' === $posted || ! class_exists( 'WQMS_Catering_Prepay' ) || ! WQMS_Catering_Prepay::is_enabled() ) {
			return null;
		}

		$id = WQMS_Store::sanitize_store_id( $posted );

		return '' !== $id ? WQMS_Store::get_store( $id ) : null;
	}

	/**
	 * Timezone a pickup is chosen in.
	 *
	 * @param array|null $store Store record, or null.
	 * @return DateTimeZone
	 */
	public static function timezone( $store ) {
		$name = is_array( $store ) && ! empty( $store['timezone'] ) ? (string) $store['timezone'] : '';

		foreach ( array( $name, self::default_timezone_name() ) as $candidate ) {
			if ( '' === $candidate ) {
				continue;
			}

			try {
				return new DateTimeZone( $candidate );
			} catch ( Exception $e ) {
				continue;
			}
		}

		return new DateTimeZone( 'Australia/Sydney' );
	}

	/**
	 * The timezone used when no store is chosen, or a store has none set: Australian Eastern time.
	 *
	 * Pickup times are always Australian time (the stores' and Square's time), whatever timezone the site or the
	 * customer's device is in.
	 *
	 * @return string
	 */
	public static function default_timezone_name() {
		return (string) apply_filters( 'wqms_catering_pickup_default_timezone', 'Australia/Sydney' );
	}

	/**
	 * A short name for the timezone a store's pickup times are in, for example AEDT.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string
	 */
	public static function timezone_label( $store = null ) {
		return wp_date( 'T', time(), self::timezone( $store ) );
	}

	/**
	 * Today's date in the store's (Australian) timezone.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string Y-m-d.
	 */
	public static function today( $store = null ) {
		return wp_date( 'Y-m-d', time(), self::timezone( $store ) );
	}

	/**
	 * Whether the store can still be collected from today: it is open at some point later today.
	 *
	 * Today is the one day that needs no notice and no set time ("as soon as possible"), so it is offered only
	 * while the store has opening time left on it.
	 *
	 * @param array|null $store Store record, or null.
	 * @return bool
	 */
	public static function today_available( $store = null ) {
		$tz  = self::timezone( $store );
		$now = new DateTimeImmutable( 'now', $tz );

		if ( ! self::periods( $store, $now ) ) {
			return false;
		}

		$clock = $now->format( 'H:i' );

		foreach ( self::periods( $store, $now ) as $period ) {
			if ( ! isset( $period['close'] ) || strcmp( (string) $period['close'], $clock ) <= 0 ) {
				continue;
			}

			// Still open later today, unless a closure set on the website covers the rest of it.
			list( $hour, $minute ) = array_map( 'intval', explode( ':', (string) $period['close'] ) );
			$last                  = $now->setTime( $hour, $minute )->modify( '-1 minute' );

			if ( ! self::closed_at( $store, $now->getTimestamp() ) || ! self::closed_at( $store, $last->getTimestamp() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a closure set on the website covers a moment at a store. Test mode ignores closures, as it ignores hours.
	 *
	 * @param array|null $store Store record, or null.
	 * @param int        $ts    Unix timestamp.
	 * @return bool
	 */
	private static function closed_at( $store, $ts ) {
		if ( ! is_array( $store ) || self::test_mode() || ! class_exists( 'WQMS_Hours' ) ) {
			return false;
		}

		return null !== WQMS_Hours::closure_at( $store, new DateTimeImmutable( '@' . (int) $ts ) );
	}

	/**
	 * The sentence for a day the store is closed all day from the website, or '' when it is not.
	 *
	 * @param array|null $store Store record, or null.
	 * @param string     $date  Y-m-d.
	 * @return string
	 */
	private static function closed_day_message( $store, $date ) {
		if ( ! is_array( $store ) || self::test_mode() || ! class_exists( 'WQMS_Hours' ) || null === WQMS_Hours::closure_on_day( $store, $date ) ) {
			return '';
		}

		return __( 'The store is closed on that day. Please choose another day.', 'woocommerce-square-multi-store' );
	}

	/**
	 * Whether the plugin's Test mode is on (every store treated as open, whatever its hours).
	 *
	 * @return bool
	 */
	private static function test_mode() {
		return class_exists( 'WQMS_Test_Mode' ) && WQMS_Test_Mode::is_on();
	}

	/**
	 * The opening periods on a day.
	 *
	 * @param array|null        $store Store record, or null.
	 * @param DateTimeImmutable $day   Any moment on that day, in the store's timezone.
	 * @return array[] Each with open and close as HH:MM.
	 */
	private static function periods( $store, DateTimeImmutable $day ) {
		// Test mode keeps every store open (the plugin's Test mode setting), so any hour of any day can be picked.
		if ( self::test_mode() ) {
			return array( array( 'open' => '00:00', 'close' => '24:00' ) );
		}

		$hours = is_array( $store ) ? WQMS_Store::get_hours( $store ) : array();

		if ( empty( $hours ) ) {
			return array( self::default_window() );
		}

		$slug = strtolower( $day->format( 'D' ) );

		return ! empty( $hours[ $slug ] ) && is_array( $hours[ $slug ] ) ? $hours[ $slug ] : array();
	}

	/**
	 * The pickup times that can be booked on a date.
	 *
	 * @param string     $date  Y-m-d, in the store's (or the site's) timezone.
	 * @param array|null $store Store record, or null.
	 * @return array[] Each: value (HH:MM), label (site time format), ts.
	 */
	public static function slots_for_date( $date, $store = null ) {
		$tz  = self::timezone( $store );
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $date, $tz );

		if ( ! $day || $day->format( 'Y-m-d' ) !== (string) $date ) {
			return array();
		}

		$periods = self::periods( $store, $day );
		// Test mode also drops the notice, otherwise tomorrow stays shut for a tester working late in the evening.
		$min_ts  = time() + ( self::test_mode() ? 0 : self::notice_hours() * HOUR_IN_SECONDS );
		$max_ts  = time() + self::max_days() * DAY_IN_SECONDS;
		$step    = self::slot_minutes();
		$slots   = array();

		if ( ! $periods ) {
			return array();
		}

		for ( $minute = 0; $minute < 1440; $minute += $step ) {
			$clock = sprintf( '%02d:%02d', intdiv( $minute, 60 ), $minute % 60 );
			$open  = false;

			foreach ( $periods as $period ) {
				// Closing time is exclusive, as everywhere else in the plugin.
				if ( isset( $period['open'], $period['close'] ) && strcmp( $clock, $period['open'] ) >= 0 && strcmp( $clock, $period['close'] ) < 0 ) {
					$open = true;
					break;
				}
			}

			if ( ! $open ) {
				continue;
			}

			$moment = $day->setTime( intdiv( $minute, 60 ), $minute % 60 );
			$ts     = $moment->getTimestamp();

			if ( $ts < $min_ts || $ts > $max_ts ) {
				continue;
			}

			// Closed from the website (a public holiday, an emergency): nothing can be booked in that time.
			if ( self::closed_at( $store, $ts ) ) {
				continue;
			}

			$slots[] = array(
				'value' => $clock,
				'label' => wp_date( get_option( 'time_format', 'g:i a' ), $ts, $tz ),
				'ts'    => $ts,
			);
		}

		return $slots;
	}

	/**
	 * The first date that has a pickup time free.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string Y-m-d, or '' when nothing is bookable.
	 */
	public static function earliest_date( $store = null ) {
		$tz  = self::timezone( $store );
		$day = new DateTimeImmutable( 'today', $tz );

		for ( $i = 0; $i <= min( 60, self::max_days() ); $i++ ) {
			$date = $day->modify( sprintf( '+%d days', $i ) )->format( 'Y-m-d' );

			if ( self::slots_for_date( $date, $store ) ) {
				return $date;
			}
		}

		return '';
	}

	/**
	 * The earliest moment that can be booked, as a datetime-local value in the store's timezone.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string Y-m-d\TH:i, or '' when nothing is bookable.
	 */
	public static function earliest_moment( $store = null ) {
		$date = self::earliest_date( $store );

		if ( '' === $date ) {
			return '';
		}

		$slots = self::slots_for_date( $date, $store );

		return $slots ? wp_date( 'Y-m-d\TH:i', (int) $slots[0]['ts'], self::timezone( $store ) ) : '';
	}

	/**
	 * The latest moment that can be booked, as a datetime-local value in the store's timezone.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string Y-m-d\TH:i.
	 */
	public static function latest_moment( $store = null ) {
		return wp_date( 'Y-m-d\TH:i', time() + self::max_days() * DAY_IN_SECONDS, self::timezone( $store ) );
	}

	/**
	 * The last date that can be booked.
	 *
	 * @param array|null $store Store record, or null.
	 * @return string Y-m-d.
	 */
	public static function latest_date( $store = null ) {
		return ( new DateTimeImmutable( '@' . ( time() + self::max_days() * DAY_IN_SECONDS ) ) )->setTimezone( self::timezone( $store ) )->format( 'Y-m-d' );
	}

	/**
	 * Read and check the pickup the form posted.
	 *
	 * @param array|null $store Store record, or null.
	 * @return array{0:int,1:string,2:string} The timestamp (0 when refused or for a today-only pickup), the message for
	 *                                        the customer, and the day (Y-m-d) of a today-only pickup ('' otherwise).
	 */
	private static function read_posted( $store ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce was checked by the caller.
		$date = isset( $_POST['pickup_date'] ) && is_scalar( $_POST['pickup_date'] ) ? sanitize_text_field( wp_unslash( $_POST['pickup_date'] ) ) : '';
		$time = isset( $_POST['pickup_time'] ) && is_scalar( $_POST['pickup_time'] ) ? sanitize_text_field( wp_unslash( $_POST['pickup_time'] ) ) : '';
		// phpcs:enable

		// The pickup is optional: nothing chosen means the store confirms it later.
		if ( '' === $date && '' === $time ) {
			return array( 0, '', '' );
		}

		if ( '' === $date ) {
			return array( 0, __( 'Please choose your pickup date and time.', 'woocommerce-square-multi-store' ), '' );
		}

		// Today needs no time: the order is ready as soon as possible. Any other day needs a time.
		if ( '' === $time && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && self::today( $store ) === $date ) {
			if ( self::today_available( $store ) ) {
				return array( 0, '', $date );
			}

			return array( 0, __( 'The store is closed for the rest of today. Please choose another day.', 'woocommerce-square-multi-store' ), '' );
		}

		if ( '' === $time || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
			return array( 0, __( 'Please choose your pickup date and time.', 'woocommerce-square-multi-store' ), '' );
		}

		foreach ( self::slots_for_date( $date, $store ) as $slot ) {
			if ( $slot['value'] === $time ) {
				return array( (int) $slot['ts'], '', '' );
			}
		}

		$closed = self::closed_day_message( $store, $date );

		if ( '' !== $closed ) {
			return array( 0, $closed, '' );
		}

		return array(
			0,
			sprintf(
				/* translators: %d: hours of notice. */
				_n(
					'That pickup time is not available. We need at least %d hour of notice, and your pickup must be within the store\'s opening hours.',
					'That pickup time is not available. We need at least %d hours of notice, and your pickup must be within the store\'s opening hours.',
					self::notice_hours(),
					'woocommerce-square-multi-store'
				),
				self::notice_hours()
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * The form
	 * ------------------------------------------------------------------ */

	/**
	 * Open the row the pickup store and the pickup date sit side by side in.
	 *
	 * @return void
	 */
	public static function open_row() {
		echo '<div class="wqms-catering__pickup-grid">';
	}

	/**
	 * Close the pickup row.
	 *
	 * @return void
	 */
	public static function close_row() {
		echo '</div>';
	}

	/**
	 * Draw the pickup date and time field: one field that opens a calendar and the times on the chosen day.
	 *
	 * The script fills in the days and times from the server (the store's opening hours decide them). The chosen
	 * moment is kept in a hidden field as Y-m-dTH:i, in the store's timezone.
	 *
	 * @return void
	 */
	public static function render_field() {
		?>
		<fieldset class="wqms-catering__pickup" data-pickup>
			<legend class="wqms-catering__sr"><?php esc_html_e( 'Pickup date and time', 'woocommerce-square-multi-store' ); ?></legend>
			<div class="wqms-pickup-row">
				<div class="wqms-pickup" data-pickup-picker>
					<input type="hidden" name="pickup" value="" data-pickup-at data-min="<?php echo esc_attr( self::earliest_moment( null ) ); ?>" data-max="<?php echo esc_attr( self::latest_moment( null ) ); ?>" data-today="<?php echo esc_attr( self::today( null ) ); ?>" data-today-ok="<?php echo self::today_available( null ) ? '1' : '0'; ?>" />

					<label class="wqms-pickup__label" id="wqms-pickup-label"><?php esc_html_e( 'Schedule your catering order', 'woocommerce-square-multi-store' ); ?> <span class="wqms-pickup__opt"><?php esc_html_e( '(optional)', 'woocommerce-square-multi-store' ); ?></span></label>
					<button type="button" class="wqms-pickup__field" id="wqms-cat-pickup" aria-haspopup="dialog" aria-expanded="false" aria-labelledby="wqms-pickup-label wqms-cat-pickup" data-pickup-open>
						<span class="wqms-pickup__text" data-pickup-text><?php esc_html_e( 'Choose date and time', 'woocommerce-square-multi-store' ); ?></span>
						<svg class="wqms-pickup__icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><line x1="3.5" y1="10" x2="20.5" y2="10"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/></svg>
					</button>

					<div class="wqms-pickup__pop" role="dialog" aria-label="<?php esc_attr_e( 'Choose your pickup date and time', 'woocommerce-square-multi-store' ); ?>" hidden data-pickup-pop>
						<div class="wqms-pickup__cal">
							<div class="wqms-pickup__head">
								<button type="button" class="wqms-pickup__nav" aria-label="<?php esc_attr_e( 'Previous month', 'woocommerce-square-multi-store' ); ?>" data-pickup-prev>&lsaquo;</button>
								<strong class="wqms-pickup__month" aria-live="polite" data-pickup-month></strong>
								<button type="button" class="wqms-pickup__nav" aria-label="<?php esc_attr_e( 'Next month', 'woocommerce-square-multi-store' ); ?>" data-pickup-next>&rsaquo;</button>
							</div>
							<div class="wqms-pickup__week" data-pickup-week aria-hidden="true"></div>
							<div class="wqms-pickup__days" data-pickup-days></div>
							<button type="button" class="wqms-pickup__today" data-pickup-today><?php esc_html_e( 'Today', 'woocommerce-square-multi-store' ); ?></button>
						</div>
						<div class="wqms-pickup__times">
							<strong class="wqms-pickup__times-title" data-pickup-times-title><?php esc_html_e( 'Choose a day', 'woocommerce-square-multi-store' ); ?></strong>
							<div class="wqms-pickup__slots" data-pickup-slots></div>
						</div>
					</div>
				</div>
			</div>
			<p class="wqms-pickup__today-note" data-pickup-note hidden></p>
			<p class="wqms-catering__pickup-hint" role="status" aria-live="polite" data-pickup-hint hidden></p>
		</fieldset>
		<?php
	}

	/**
	 * Tell the form's script the pickup rules and wording.
	 *
	 * @param array $data Script data.
	 * @return array
	 */
	public static function filter_script_data( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		$data['pickup'] = array(
			'action' => self::AJAX_SLOTS,
		);

		$data['i18n'] = array_merge(
			isset( $data['i18n'] ) && is_array( $data['i18n'] ) ? $data['i18n'] : array(),
			array(
				'needPickup'      => __( 'Please choose your pickup date and time.', 'woocommerce-square-multi-store' ),
				'pickupTime'      => __( 'Pickup date and time', 'woocommerce-square-multi-store' ),
				'pickupChoose'    => __( 'Choose date and time', 'woocommerce-square-multi-store' ),
				'pickupChooseDay' => __( 'Choose a day to see the times.', 'woocommerce-square-multi-store' ),
				'pickupLoading'   => __( 'Loading times…', 'woocommerce-square-multi-store' ),
				'pickupToday'     => __( 'Today', 'woocommerce-square-multi-store' ),
				'pickupAsap'      => __( 'as soon as possible', 'woocommerce-square-multi-store' ),
				'pickupTodayNote' => __( 'Your order will be ready as soon as possible, and the store will confirm the time with you.', 'woocommerce-square-multi-store' ),
				'pickupTodayShut' => __( 'The store is closed for the rest of today. Please choose another day.', 'woocommerce-square-multi-store' ),
				/* translators: %s: a date, for example Sat 5 Dec. */
				'pickupTimesOn'   => __( 'Times on %s', 'woocommerce-square-multi-store' ),
				'pickupStoreChanged' => __( 'The time you chose is not available at this store. Please choose a new pickup time.', 'woocommerce-square-multi-store' ),
			)
		);

		return $data;
	}

	/**
	 * Refuse a submission without a valid pickup time.
	 *
	 * @param WP_Error|null $refused Earlier refusal, if any.
	 * @param array         $quote   Quote.
	 * @param string        $email   Customer email.
	 * @return WP_Error|null
	 */
	public static function filter_submit_checks( $refused, $quote = array(), $email = '' ) {
		unset( $quote, $email );

		if ( is_wp_error( $refused ) ) {
			return $refused;
		}

		$read = self::read_posted( self::posted_store() );

		return '' === (string) $read[1] ? $refused : new WP_Error( 'wqms_bad_pickup', $read[1] );
	}

	/**
	 * Save the pickup on the order being made.
	 *
	 * @param WC_Order $order Order, not yet saved as a request.
	 * @return void
	 */
	public static function prepare_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$store = self::posted_store();

		$read = self::read_posted( $store );
		$ts   = (int) $read[0];
		$day  = isset( $read[2] ) ? (string) $read[2] : '';

		if ( ! $ts && '' === $day ) {
			return; // The submission check refuses this before an order is made.
		}

		if ( $ts ) {
			$order->update_meta_data( self::META_AT, $ts );
		} else {
			// Today, no set time: only the day is kept. Square gets an "as soon as possible" pickup and no reminder is sent.
			$order->update_meta_data( self::META_DAY, $day );
		}

		$order->update_meta_data( self::META_TZ, self::timezone( $store )->getName() );
	}

	/**
	 * The store the current request chose.
	 *
	 * @return array|null
	 */
	private static function posted_store() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce was checked by the caller.
		$posted = isset( $_POST['store'] ) && is_scalar( $_POST['store'] ) ? sanitize_text_field( wp_unslash( $_POST['store'] ) ) : '';

		return self::store_record( $posted );
	}

	/**
	 * admin-ajax: the times that can be booked on a date at a store.
	 *
	 * @return void
	 */
	public static function ajax_slots() {
		if ( ! check_ajax_referer( 'wqms_catering', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		$store = self::posted_store();
		$date  = isset( $_POST['date'] ) && is_scalar( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$slots = '' !== $date ? self::slots_for_date( $date, $store ) : array();
		$out   = array();
		$today = self::today( $store ) === $date;

		foreach ( $slots as $slot ) {
			$out[] = array(
				'value' => $slot['value'],
				'label' => $slot['label'],
			);
		}

		$message = '';

		if ( $today ) {
			// Today has no times to choose from: it is "as soon as possible", if the store is still open.
			$message = self::today_available( $store ) ? '' : __( 'The store is closed for the rest of today. Please choose another day.', 'woocommerce-square-multi-store' );
		} elseif ( '' !== $date && ! $out ) {
			$closed  = self::closed_day_message( $store, $date );
			$message = '' !== $closed ? $closed : __( 'The store has no pickup times on that day. Please choose another day.', 'woocommerce-square-multi-store' );
		}

		wp_send_json_success(
			array(
				'slots'    => $out,
				'today_ok' => self::today_available( $store ),
				'day_only' => $today && self::today_available( $store ),
				'min'     => self::earliest_moment( $store ),
				'max'     => self::latest_moment( $store ),
				'today'   => self::today( $store ),
				'tz'      => self::timezone_label( $store ),
				'message' => $message,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Reading it back
	 * ------------------------------------------------------------------ */

	/**
	 * The pickup moment of an order.
	 *
	 * @param WC_Order $order Order.
	 * @return int Unix timestamp, or 0 when the order has none.
	 */
	public static function get_timestamp( $order ) {
		return $order instanceof WC_Order ? (int) $order->get_meta( self::META_AT, true ) : 0;
	}

	/**
	 * The day (Y-m-d) of an order booked for today with no set time.
	 *
	 * @param WC_Order $order Order.
	 * @return string Empty when the order has a set time, or no pickup at all.
	 */
	public static function get_day( $order ) {
		if ( ! $order instanceof WC_Order || self::get_timestamp( $order ) ) {
			return '';
		}

		$day = (string) $order->get_meta( self::META_DAY, true );

		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ? $day : '';
	}

	/**
	 * The pickup as a sentence part, in the timezone it was chosen in.
	 *
	 * @param WC_Order $order Order.
	 * @param bool     $long  Whether to include the weekday and full month.
	 * @return string Empty when the order has no pickup time.
	 */
	public static function label( $order, $long = true ) {
		$ts = self::get_timestamp( $order );

		if ( ! $ts ) {
			$day = self::get_day( $order );

			if ( '' === $day ) {
				return '';
			}

			// Booked for the day with no set time.
			$when = DateTimeImmutable::createFromFormat( '!Y-m-d', $day, self::order_timezone( $order ) );

			return $when ? sprintf(
				/* translators: %s: date. */
				__( '%s (as soon as possible)', 'woocommerce-square-multi-store' ),
				wp_date( $long ? 'l, j F Y' : 'D j M Y', $when->getTimestamp(), self::order_timezone( $order ) )
			) : '';
		}

		$tz     = self::order_timezone( $order );
		$time   = wp_date( get_option( 'time_format', 'g:i a' ), $ts, $tz );
		$format = $long ? 'l, j F Y' : 'D j M Y';

		/* translators: 1: date, 2: time. */
		return sprintf( __( '%1$s at %2$s', 'woocommerce-square-multi-store' ), wp_date( $format, $ts, $tz ), $time );
	}

	/**
	 * The timezone an order's pickup was chosen in.
	 *
	 * @param WC_Order $order Order.
	 * @return DateTimeZone
	 */
	public static function order_timezone( $order ) {
		$name = $order instanceof WC_Order ? (string) $order->get_meta( self::META_TZ, true ) : '';

		if ( '' !== $name ) {
			try {
				return new DateTimeZone( $name );
			} catch ( Exception $e ) {
				return self::timezone( null );
			}
		}

		return self::timezone( null );
	}

	/**
	 * A short name for the timezone an order's pickup was chosen in, for example AEDT.
	 *
	 * @param WC_Order $order Order.
	 * @return string Empty when the order has no pickup time.
	 */
	public static function order_timezone_label( $order ) {
		$ts = self::get_timestamp( $order );

		return $ts ? wp_date( 'T', $ts, self::order_timezone( $order ) ) : '';
	}

	/**
	 * What is added to the Square pickup of a catering order: a scheduled time.
	 *
	 * Square holds the order back from the store's Active list until the pickup time minus the preparation
	 * time, so the store sees it when it should start work.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array Empty when the order has no pickup time.
	 */
	public static function square_details( $order ) {
		$ts = self::get_timestamp( $order );

		if ( ! $ts ) {
			return array();
		}

		$details = array(
			'schedule_type' => 'SCHEDULED',
			'pickup_at'     => gmdate( 'Y-m-d\TH:i:s\Z', $ts ),
		);

		if ( self::prep_hours() > 0 ) {
			$details['prep_time_duration'] = 'PT' . self::prep_hours() . 'H';
		}

		return $details;
	}

	/* ---------------------------------------------------------------------
	 * The reminder
	 * ------------------------------------------------------------------ */

	/**
	 * Add the ten-minute schedule, if the unpaid-order check has not already.
	 *
	 * @param array $schedules Cron schedules.
	 * @return array
	 */
	public static function add_cron_schedule( $schedules ) {
		if ( ! isset( $schedules[ self::INTERVAL ] ) ) {
			$schedules[ self::INTERVAL ] = array(
				'interval' => 10 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every ten minutes', 'woocommerce-square-multi-store' ),
			);
		}

		return $schedules;
	}

	/**
	 * Make sure the reminder check is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_reminders() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, self::INTERVAL, self::CRON_HOOK );
		}
	}

	/**
	 * Send the reminder to every customer whose pickup is within the next 12 hours.
	 *
	 * Only orders that are being prepared or ready are looked at (not unpaid, cancelled or picked-up orders),
	 * and each order is reminded once. Never throws.
	 *
	 * @return int How many were sent.
	 */
	public static function send_due_reminders() {
		$sent = 0;

		try {
			$now    = time();
			$orders = wc_get_orders(
				array(
					'limit'      => 50,
					'status'     => array( 'processing', WQMS_Order_Status::PREPARED ),
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A small query every ten minutes, limited to 50 orders.
						'relation' => 'AND',
						array(
							'key'     => self::META_AT,
							'value'   => array( $now, $now + self::reminder_hours() * HOUR_IN_SECONDS ),
							'compare' => 'BETWEEN',
							'type'    => 'NUMERIC',
						),
						array(
							'key'     => self::META_REMINDER_SENT,
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);

			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
					continue;
				}

				if ( WQMS_Catering_Emails::send_pickup_reminder( $order ) ) {
					++$sent;
				}
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering pickup reminders failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		return $sent;
	}
}
