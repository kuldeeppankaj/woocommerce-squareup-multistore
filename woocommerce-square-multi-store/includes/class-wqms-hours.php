<?php
/**
 * Store opening hours.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Works out whether a store is open, and stops orders being placed when it is not.
 *
 * Every calculation happens in the store's own timezone, not the server's and not
 * necessarily the site's: stores can sit in different zones, and Australia's
 * differ both in offset and in whether they observe daylight saving. Timezone
 * identifiers rather than fixed offsets are what make that work.
 *
 * A store with no hours configured is treated as always open, so switching this
 * feature on cannot silently stop an existing store trading.
 */
class WQMS_Hours {

	/** Settings key: minutes before closing that online ordering stops. */
	const SETTING_CUTOFF = 'ordering_cutoff_minutes';

	/**
	 * The setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING_CUTOFF => array(
				'title'             => __( 'Stop online ordering before closing', 'woocommerce-square-multi-store' ),
				'type'              => 'text',
				'description'       => __( 'Minutes before a store closes at which online ordering stops, so the store is not handed an order as it shuts. 15 is the usual. 0 means ordering runs until closing time. Catering pickup times are not affected: they run up to closing time.', 'woocommerce-square-multi-store' ),
				'default'           => '15',
				'desc_tip'          => false,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'sanitize_callback' => array( __CLASS__, 'sanitize_cutoff' ),
			),
		);
	}

	/**
	 * Keep the cut-off a whole number of minutes between 0 and 180.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_cutoff( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value || '-' === $value[0] ) {
			return '0';
		}

		return (string) min( 180, max( 0, (int) preg_replace( '/[^\d]/', '', $value ) ) );
	}

	/**
	 * Minutes before closing that online ordering stops.
	 *
	 * @return int
	 */
	public static function get_cutoff_minutes() {
		$minutes = (int) WQMS::get_setting( self::SETTING_CUTOFF, '15' );

		/**
		 * Filter the online ordering cut-off, in minutes before closing.
		 *
		 * @param int $minutes Minutes.
		 */
		return min( 180, max( 0, (int) apply_filters( 'wqms_ordering_cutoff_minutes', $minutes ) ) );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Keep items out of the basket while the store is shut.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20, 3 );

		add_shortcode( 'wqms_store_hours', array( __CLASS__, 'render_shortcode' ) );
	}

	/* ---------------------------------------------------------------------
	 * Evaluation
	 * ------------------------------------------------------------------ */

	/**
	 * "Now" in a store's own timezone.
	 *
	 * @param array|string             $store Store record or store ID.
	 * @param DateTimeInterface|null   $at    Optional moment to evaluate instead.
	 * @return DateTimeImmutable
	 */
	public static function now_at_store( $store, $at = null ) {
		$timezone = WQMS_Store::get_timezone( $store );

		if ( $at instanceof DateTimeInterface ) {
			return ( new DateTimeImmutable( '@' . $at->getTimestamp() ) )->setTimezone( $timezone );
		}

		return new DateTimeImmutable( 'now', $timezone );
	}

	/**
	 * The day slug for a moment.
	 *
	 * @param DateTimeInterface $moment Moment to read.
	 * @return string
	 */
	private static function day_slug( DateTimeInterface $moment ) {
		return strtolower( $moment->format( 'D' ) );
	}

	/**
	 * Whether a store can take an online order now.
	 *
	 * Not open for orders while: the store has a temporary closure set, today is one of its closed dates, or it is within
	 * the cut-off before closing. A store with no hours configured is open (unless closed some other way). Test mode and
	 * the wqms_store_is_open filter have the last word.
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return bool
	 */
	public static function is_open( $store, $at = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return true;
		}

		if ( null !== self::get_closure( $store, $at ) ) {
			$open = false;
		} else {
			$hours = WQMS_Store::get_hours( $store );

			// No hours configured means the store keeps no hours, not that it is shut.
			if ( empty( $hours ) ) {
				$open = true;
			} else {
				$period = self::get_current_period( $store, $at );
				$open   = null !== $period && self::before_cutoff( $store, $period, $at );
			}
		}

		/**
		 * Filter whether a store counts as open.
		 *
		 * Applied in every case, including when no hours are configured, so the
		 * filter is a reliable override rather than one the default path skips.
		 *
		 * @param bool  $open  Whether the store is open.
		 * @param array $store Store record.
		 */
		return (bool) apply_filters( 'wqms_store_is_open', $open, $store );
	}

	/**
	 * Whether the store is inside its opening hours, ignoring the cut-off and any closure. The doors, not online ordering.
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return bool
	 */
	public static function is_in_hours( $store, $at = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return true;
		}

		return empty( WQMS_Store::get_hours( $store ) ) || null !== self::get_current_period( $store, $at );
	}

	/**
	 * When online ordering stops for an opening period: its closing time less the cut-off.
	 *
	 * @param array             $store  Store record.
	 * @param array             $period The opening period (open, close).
	 * @param DateTimeInterface $moment Any moment on the day of the period, in any timezone.
	 * @return DateTimeImmutable In the store's timezone.
	 */
	private static function last_order_time( array $store, array $period, DateTimeInterface $moment ) {
		list( $hour, $minute ) = array_map( 'intval', explode( ':', $period['close'] ) );

		return self::now_at_store( $store, $moment )
			->setTime( $hour, $minute )
			->modify( sprintf( '-%d minutes', self::get_cutoff_minutes() ) );
	}

	/**
	 * Whether a moment is before the end of online ordering for an opening period.
	 *
	 * @param array                  $store  Store record.
	 * @param array                  $period The opening period (open, close).
	 * @param DateTimeInterface|null $at     Optional moment to evaluate.
	 * @return bool
	 */
	private static function before_cutoff( array $store, array $period, $at = null ) {
		$now = self::now_at_store( $store, $at );

		return $now < self::last_order_time( $store, $period, $now );
	}

	/**
	 * Whether a date is one of a store's closed dates.
	 *
	 * @param array  $store Store record.
	 * @param string $date  Y-m-d, in the store's timezone.
	 * @return string|null The label ('' when it has none), or null when the store is open that date.
	 */
	public static function closed_date_label( array $store, $date ) {
		foreach ( (array) $store['closed_dates'] as $entry ) {
			if ( is_array( $entry ) && isset( $entry['date'] ) && (string) $entry['date'] === (string) $date ) {
				return isset( $entry['label'] ) ? (string) $entry['label'] : '';
			}
		}

		return null;
	}

	/**
	 * The reason a store is closed other than its regular hours, if there is one right now: a temporary closure the store
	 * set, or a closed date (a public holiday).
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return array|null type (closure or date), until (Unix time; 0 when until reopened), label.
	 */
	public static function get_closure( $store, $at = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return null;
		}

		$moment = self::now_at_store( $store, $at );
		$ts     = $moment->getTimestamp();
		$set    = is_array( $store['closure'] ) ? $store['closure'] : array();

		if ( ! empty( $set['set_at'] ) && $ts >= (int) $set['set_at'] ) {
			$until = isset( $set['until'] ) ? (int) $set['until'] : 0;

			if ( 0 === $until || $ts < $until ) {
				return array(
					'type'  => 'closure',
					'until' => $until,
					'label' => '',
				);
			}
		}

		$label = self::closed_date_label( $store, $moment->format( 'Y-m-d' ) );

		if ( null !== $label ) {
			return array(
				'type'  => 'date',
				'until' => 0,
				'label' => $label,
			);
		}

		return null;
	}

	/**
	 * The opening period covering a moment, if any.
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return array|null Period with open and close times.
	 */
	public static function get_current_period( $store, $at = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return null;
		}

		$hours  = WQMS_Store::get_hours( $store );
		$moment = self::now_at_store( $store, $at );
		$today  = self::day_slug( $moment );

		if ( empty( $hours[ $today ] ) ) {
			return null;
		}

		$clock = $moment->format( 'H:i' );

		foreach ( $hours[ $today ] as $period ) {
			// Closing time is exclusive: a store shutting at 18:00 is shut at 18:00.
			if ( strcmp( $clock, $period['open'] ) >= 0 && strcmp( $clock, $period['close'] ) < 0 ) {
				return $period;
			}
		}

		return null;
	}

	/**
	 * When a store next opens.
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return DateTimeImmutable|null Null when it never opens in the coming week.
	 */
	public static function get_next_opening( $store, $at = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return null;
		}

		$hours = WQMS_Store::get_hours( $store );

		if ( empty( $hours ) ) {
			return null;
		}

		$moment  = self::now_at_store( $store, $at );
		$closure = self::get_closure( $store, $at );

		// A temporary closure with an end time: nothing opens before then.
		if ( null !== $closure && 'closure' === $closure['type'] && $closure['until'] > 0 ) {
			$ends = ( new DateTimeImmutable( '@' . $closure['until'] ) )->setTimezone( WQMS_Store::get_timezone( $store ) );

			if ( $ends > $moment ) {
				$moment = $ends;
			}
		}

		$start = self::now_at_store( $store, $at );

		// A week and a bit is enough: the schedule repeats weekly. A closed date is skipped.
		for ( $offset = 0; $offset <= 14; $offset++ ) {
			$day  = $start->modify( sprintf( '+%d days', $offset ) );
			$slug = self::day_slug( $day );

			if ( empty( $hours[ $slug ] ) || null !== self::closed_date_label( $store, $day->format( 'Y-m-d' ) ) ) {
				continue;
			}

			foreach ( $hours[ $slug ] as $period ) {
				list( $hour, $minute ) = array_map( 'intval', explode( ':', $period['open'] ) );
				$candidate             = $day->setTime( $hour, $minute );

				if ( $candidate > $moment ) {
					return $candidate;
				}
			}
		}

		return null;
	}

	/* ---------------------------------------------------------------------
	 * Display
	 * ------------------------------------------------------------------ */

	/**
	 * A short sentence describing a store's current state.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return string Empty when the store keeps no hours and has no closure.
	 */
	public static function get_status_label( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return '';
		}

		// Test mode keeps every store open, so say so rather than naming hours that are being ignored.
		if ( class_exists( 'WQMS_Test_Mode' ) && WQMS_Test_Mode::is_on() ) {
			return empty( WQMS_Store::get_hours( $store ) ) ? '' : __( 'Open (test mode)', 'woocommerce-square-multi-store' );
		}

		$format   = get_option( 'time_format', 'g:i a' );
		$timezone = WQMS_Store::get_timezone( $store );
		$closure  = self::get_closure( $store );

		if ( null !== $closure ) {
			if ( 'date' === $closure['type'] ) {
				return '' !== $closure['label']
					/* translators: %s: reason, for example a public holiday. */
					? sprintf( __( 'Closed today (%s)', 'woocommerce-square-multi-store' ), $closure['label'] )
					: __( 'Closed today', 'woocommerce-square-multi-store' );
			}

			if ( $closure['until'] > 0 ) {
				$same_day = wp_date( 'Y-m-d', $closure['until'], $timezone ) === wp_date( 'Y-m-d', time(), $timezone );

				return sprintf(
					/* translators: %s: when the store reopens. */
					__( 'Temporarily closed — back %s', 'woocommerce-square-multi-store' ),
					wp_date( $same_day ? $format : 'D ' . $format, $closure['until'], $timezone )
				);
			}

			return __( 'Temporarily closed', 'woocommerce-square-multi-store' );
		}

		if ( empty( WQMS_Store::get_hours( $store ) ) ) {
			return '';
		}

		$period = self::get_current_period( $store );

		if ( null !== $period ) {
			list( $hour, $minute ) = array_map( 'intval', explode( ':', $period['close'] ) );
			$closes                = self::now_at_store( $store )->setTime( $hour, $minute );

			if ( ! self::before_cutoff( $store, $period ) ) {
				// The doors are still open, online ordering has stopped.
				return sprintf(
					/* translators: %s: closing time. */
					__( 'Online ordering has closed for now — store open until %s', 'woocommerce-square-multi-store' ),
					wp_date( $format, $closes->getTimestamp(), $timezone )
				);
			}

			$label = sprintf(
				/* translators: %s: closing time. */
				__( 'Open until %s', 'woocommerce-square-multi-store' ),
				wp_date( $format, $closes->getTimestamp(), $timezone )
			);

			if ( self::get_cutoff_minutes() > 0 ) {
				$last   = self::last_order_time( $store, $period, self::now_at_store( $store ) );
				$label .= ' · ' . sprintf(
					/* translators: %s: time of the last online orders. */
					__( 'last online orders %s', 'woocommerce-square-multi-store' ),
					wp_date( $format, $last->getTimestamp(), $timezone )
				);
			}

			return $label;
		}

		$next = self::get_next_opening( $store );

		if ( null === $next ) {
			return __( 'Closed', 'woocommerce-square-multi-store' );
		}

		$now      = self::now_at_store( $store );
		$same_day = $next->format( 'Y-m-d' ) === $now->format( 'Y-m-d' );

		if ( $same_day ) {
			return sprintf(
				/* translators: %s: opening time. */
				__( 'Closed — opens at %s', 'woocommerce-square-multi-store' ),
				wp_date( $format, $next->getTimestamp(), $timezone )
			);
		}

		return sprintf(
			/* translators: 1: day name, 2: opening time. */
			__( 'Closed — opens %1$s at %2$s', 'woocommerce-square-multi-store' ),
			wp_date( 'l', $next->getTimestamp(), $timezone ),
			wp_date( $format, $next->getTimestamp(), $timezone )
		);
	}

	/**
	 * Today's opening times for a store, as a single line.
	 *
	 * Separate from get_status_label(): the store chooser shows whether a store
	 * is open as a badge, and today's hours as a fact beside it.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return string Empty when the store keeps no hours.
	 */
	public static function get_today_hours( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return '';
		}

		$hours = WQMS_Store::get_hours( $store );

		if ( empty( $hours ) ) {
			return '';
		}

		$today = self::day_slug( self::now_at_store( $store ) );

		if ( empty( $hours[ $today ] ) || null !== self::closed_date_label( $store, self::now_at_store( $store )->format( 'Y-m-d' ) ) ) {
			return __( 'Closed today', 'woocommerce-square-multi-store' );
		}

		$format = get_option( 'time_format', 'g:i a' );
		$parts  = array();

		foreach ( $hours[ $today ] as $period ) {
			$parts[] = sprintf(
				'%s – %s',
				self::format_time( $period['open'], $format ),
				self::format_time( $period['close'], $format )
			);
		}

		return implode( ', ', $parts );
	}

	/**
	 * A store's weekly hours, ready for display.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return array Day label => hours text.
	 */
	public static function get_weekly_hours( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return array();
		}

		$hours  = WQMS_Store::get_hours( $store );
		$format = get_option( 'time_format', 'g:i a' );
		$rows   = array();

		foreach ( WQMS_Store::get_days() as $slug => $label ) {
			if ( empty( $hours[ $slug ] ) ) {
				$rows[ $label ] = __( 'Closed', 'woocommerce-square-multi-store' );
				continue;
			}

			$parts = array();

			foreach ( $hours[ $slug ] as $period ) {
				$parts[] = sprintf(
					'%s – %s',
					self::format_time( $period['open'], $format ),
					self::format_time( $period['close'], $format )
				);
			}

			$rows[ $label ] = implode( ', ', $parts );
		}

		return $rows;
	}

	/**
	 * Format an HH:MM string using the site's time format.
	 *
	 * @param string $time   Time as HH:MM.
	 * @param string $format Date format string.
	 * @return string
	 */
	private static function format_time( $time, $format ) {
		list( $hour, $minute ) = array_map( 'intval', explode( ':', $time ) );

		return gmdate( $format, gmmktime( $hour, $minute, 0, 1, 1, 2000 ) );
	}

	/**
	 * Render a store's opening hours.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'store' => '' ), $atts, 'wqms_store_hours' );

		$store_id = '' !== $atts['store'] ? WQMS_Store::sanitize_store_id( $atts['store'] ) : WQMS_Selector::get_selected_store_id();
		$store    = '' === $store_id ? null : WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			return '';
		}

		$rows = self::get_weekly_hours( $store );

		if ( empty( $rows ) ) {
			return '';
		}

		$label = self::get_status_label( $store );

		ob_start();
		?>
		<div class="wqms-opening-hours">
			<?php if ( '' !== $label ) : ?>
				<p class="wqms-opening-hours__status <?php echo esc_attr( self::is_open( $store ) ? 'wqms-open' : 'wqms-closed' ); ?>">
					<?php echo esc_html( $label ); ?>
				</p>
			<?php endif; ?>
			<table class="wqms-opening-hours__table">
				<tbody>
					<?php foreach ( $rows as $day => $text ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $day ); ?></th>
							<td><?php echo esc_html( $text ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Blocking orders while closed
	 * ------------------------------------------------------------------ */

	/**
	 * A customer-facing explanation that the store is shut, and when it reopens.
	 *
	 * Says only what is true of the store. What the customer can do about it is
	 * added by the caller, because the add-to-cart notice and the cart and
	 * checkout notice each add their own guidance and would otherwise repeat it.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function get_closed_message( array $store ) {
		$next     = self::get_next_opening( $store );
		$closure  = self::get_closure( $store );
		$format   = get_option( 'time_format', 'g:i a' );
		$timezone = WQMS_Store::get_timezone( $store );

		// The doors are open but online ordering has stopped for today.
		if ( null === $closure && self::is_in_hours( $store ) && ! empty( WQMS_Store::get_hours( $store ) ) ) {
			$stop = sprintf(
				/* translators: 1: store name, 2: minutes. */
				_n( '%1$s has stopped taking online orders for now (ordering stops %2$d minute before closing).', '%1$s has stopped taking online orders for now (ordering stops %2$d minutes before closing).', self::get_cutoff_minutes(), 'woocommerce-square-multi-store' ),
				$store['name'],
				self::get_cutoff_minutes()
			);

			return null === $next ? $stop : $stop . ' ' . sprintf(
				/* translators: 1: when, such as "today", "tomorrow", "on Tuesday", 2: time. */
				__( 'We\'re open again %1$s at %2$s.', 'woocommerce-square-multi-store' ),
				self::describe_day( $next, $store ),
				wp_date( $format, $next->getTimestamp(), $timezone )
			);
		}

		// A closure the store set, or a closed date.
		if ( null !== $closure ) {
			// A closure that ends while the store is still trading: the store is back when the closure ends.
			if ( 'closure' === $closure['type'] && $closure['until'] > 0 ) {
				$ends = ( new DateTimeImmutable( '@' . $closure['until'] ) )->setTimezone( $timezone );

				if ( self::is_open( $store, $ends ) ) {
					$next = $ends;
				}
			}

			$lead = 'date' === $closure['type']
				/* translators: %s: store name. */
				? sprintf( __( '%s is closed today.', 'woocommerce-square-multi-store' ), $store['name'] )
				/* translators: %s: store name. */
				: sprintf( __( '%s is temporarily closed.', 'woocommerce-square-multi-store' ), $store['name'] );

			if ( null === $next ) {
				return $lead;
			}

			return $lead . ' ' . sprintf(
				/* translators: 1: when, such as "today", "tomorrow", "on Tuesday", 2: time. */
				__( 'We\'re open again %1$s at %2$s.', 'woocommerce-square-multi-store' ),
				self::describe_day( $next, $store ),
				wp_date( $format, $next->getTimestamp(), $timezone )
			);
		}

		if ( null === $next ) {
			return sprintf(
				/* translators: %s: store name. */
				__( '%s is currently closed and cannot take orders.', 'woocommerce-square-multi-store' ),
				$store['name']
			);
		}

		return sprintf(
			/* translators: 1: store name, 2: when, such as "today", "tomorrow", "on Tuesday" or "next Tuesday", 3: time. */
			__( '%1$s is currently closed. We\'re open again %2$s at %3$s.', 'woocommerce-square-multi-store' ),
			$store['name'],
			self::describe_day( $next, $store ),
			wp_date( $format, $next->getTimestamp(), $timezone )
		);
	}

	/**
	 * Name the day of an opening relative to now, in the store's own timezone.
	 *
	 * "Tuesday" alone is ambiguous when the store reopens a full week from now
	 * (a store open on Tuesdays only, asked on a Tuesday evening), so that case
	 * reads "next Tuesday".
	 *
	 * @param DateTimeImmutable $next  The opening moment, in the store's timezone.
	 * @param array             $store Store record.
	 * @return string
	 */
	private static function describe_day( DateTimeImmutable $next, array $store ) {
		$now  = self::now_at_store( $store );
		$days = (int) $now->setTime( 0, 0 )->diff( $next->setTime( 0, 0 ) )->days;
		$name = wp_date( 'l', $next->getTimestamp(), WQMS_Store::get_timezone( $store ) );

		if ( 0 === $days ) {
			return __( 'today', 'woocommerce-square-multi-store' );
		}

		if ( 1 === $days ) {
			return __( 'tomorrow', 'woocommerce-square-multi-store' );
		}

		if ( $days >= 7 ) {
			/* translators: %s: day name, such as Tuesday. */
			return sprintf( __( 'next %s', 'woocommerce-square-multi-store' ), $name );
		}

		/* translators: %s: day name, such as Tuesday. */
		return sprintf( __( 'on %s', 'woocommerce-square-multi-store' ), $name );
	}

	/**
	 * Refuse to add to the basket while the chosen store is closed.
	 *
	 * @param bool $passed     Whether validation has passed so far.
	 * @param int  $product_id Product being added.
	 * @param int  $quantity   Quantity being added.
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed, $product_id, $quantity ) {
		if ( ! $passed ) {
			return $passed;
		}

		$store = WQMS_Selector::get_selected_store();

		if ( ! $store || self::is_open( $store ) ) {
			return $passed;
		}

		wc_add_notice(
			sprintf(
				/* translators: %s: why the store is closed and when it reopens. */
				__( '%s Please order then, or choose another store.', 'woocommerce-square-multi-store' ),
				self::get_closed_message( $store )
			),
			'error'
		);

		return false;
	}
}
