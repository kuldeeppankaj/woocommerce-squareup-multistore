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
	 * Not open for orders outside its opening hours, or within the cut-off before closing. A store with no hours
	 * configured is open. Test mode and the wqms_store_is_open filter have the last word.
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

		$hours = WQMS_Store::get_hours( $store );

		if ( null !== self::closure_at( $store, $at ) ) {
			// Closed from the website (a public holiday, an emergency): it overrides the hours from Square, whatever they say.
			$open = false;
		} elseif ( empty( $hours ) ) {
			// No hours configured means the store keeps no hours, not that it is shut.
			$open = true;
		} else {
			$period = self::get_current_period( $store, $at );
			$open   = null !== $period && self::before_cutoff( $store, $period, $at );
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
	 * Whether the store is inside its opening hours, ignoring the cut-off. The doors, not online ordering.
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

		// A closure set on the website shuts the doors too, so the "closed" message names it, not the cut-off.
		if ( null !== self::closure_at( $store, $at ) ) {
			return false;
		}

		return empty( WQMS_Store::get_hours( $store ) ) || null !== self::get_current_period( $store, $at );
	}

	/**
	 * When an opening period really ends.
	 *
	 * Square splits an overnight period, or an all-day one, into a part ending at 24:00 and a part starting at 00:00 the
	 * next day. They are one stretch of trading, so the end is where the chain stops: the cut-off must not fall at midnight
	 * in the middle of it.
	 *
	 * @param array             $store  Store record.
	 * @param array             $period The opening period (open, close).
	 * @param DateTimeInterface $moment Any moment on the day of the period, in any timezone.
	 * @return DateTimeImmutable In the store's timezone.
	 */
	private static function effective_close( array $store, array $period, DateTimeInterface $moment ) {
		$hours = WQMS_Store::get_hours( $store );
		$day   = self::now_at_store( $store, $moment )->setTime( 0, 0 );
		$close = (string) $period['close'];

		for ( $i = 0; $i < 7 && '24:00' === $close; $i++ ) {
			$day  = $day->modify( '+1 day' );
			$next = null;

			foreach ( (array) ( isset( $hours[ self::day_slug( $day ) ] ) ? $hours[ self::day_slug( $day ) ] : array() ) as $candidate ) {
				if ( isset( $candidate['open'], $candidate['close'] ) && '00:00' === $candidate['open'] ) {
					$next = $candidate;
					break;
				}
			}

			if ( null === $next ) {
				return $day; // The chain ends at midnight.
			}

			$close = (string) $next['close'];
		}

		list( $hour, $minute ) = array_map( 'intval', explode( ':', $close ) );

		return $day->setTime( $hour, $minute );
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
		return self::effective_close( $store, $period, $moment )->modify( sprintf( '-%d minutes', self::get_cutoff_minutes() ) );
	}

	/* ---------------------------------------------------------------------
	 * Closures set on the website
	 * ------------------------------------------------------------------ */

	/**
	 * The closure in force at a moment, if any.
	 *
	 * When several overlap, the one that lasts longest is returned (an open-ended one lasts longest).
	 *
	 * @param array|string           $store Store record or store ID.
	 * @param DateTimeInterface|null $at    Optional moment to evaluate.
	 * @return array|null Closure (id, kind, start, end, reason), or null.
	 */
	public static function closure_at( $store, $at = null ) {
		$ts   = $at instanceof DateTimeInterface ? $at->getTimestamp() : time();
		$best = null;

		foreach ( WQMS_Store::get_closures( $store ) as $closure ) {
			if ( $closure['start'] > $ts || ( $closure['end'] > 0 && $ts >= $closure['end'] ) ) {
				continue;
			}

			if ( null === $best || 0 === $closure['end'] || ( 0 !== $best['end'] && $closure['end'] > $best['end'] ) ) {
				$best = $closure;
			}
		}

		return $best;
	}

	/**
	 * The closure that covers the whole of a day, if any.
	 *
	 * @param array|string $store Store record or store ID.
	 * @param string       $date  Y-m-d, in the store's timezone.
	 * @return array|null
	 */
	public static function closure_on_day( $store, $date ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );
		$day   = is_array( $store ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $date, WQMS_Store::get_timezone( $store ) ) : false;

		if ( ! $day ) {
			return null;
		}

		$from = $day->getTimestamp();
		$to   = $day->modify( '+1 day' )->getTimestamp();

		foreach ( WQMS_Store::get_closures( $store ) as $closure ) {
			if ( $closure['start'] <= $from && ( 0 === $closure['end'] || $closure['end'] >= $to ) ) {
				return $closure;
			}
		}

		return null;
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

		$hours  = WQMS_Store::get_hours( $store );
		$moment = self::now_at_store( $store, $at );
		$active = self::closure_at( $store, $moment );

		if ( empty( $hours ) ) {
			// No hours to wait for: a store closed from the website simply reopens when the closure ends.
			return $active && $active['end'] > 0 ? self::now_at_store( $store, new DateTimeImmutable( '@' . $active['end'] ) ) : null;
		}

		// A closure that ends while the store would be open: it reopens then, not at the next opening time.
		if ( $active && $active['end'] > 0 ) {
			$end    = self::now_at_store( $store, new DateTimeImmutable( '@' . $active['end'] ) );
			$period = self::get_current_period( $store, $end );

			if ( null !== $period && self::before_cutoff( $store, $period, $end ) ) {
				return $end;
			}
		}

		$start = $moment;

		// The schedule repeats weekly, so a week and a bit is enough unless a closure holds the store shut for longer.
		for ( $offset = 0; $offset <= 120; $offset++ ) {
			$day  = $start->modify( sprintf( '+%d days', $offset ) );
			$slug = self::day_slug( $day );

			if ( empty( $hours[ $slug ] ) ) {
				continue;
			}

			foreach ( $hours[ $slug ] as $period ) {
				list( $hour, $minute ) = array_map( 'intval', explode( ':', $period['open'] ) );
				$candidate             = $day->setTime( $hour, $minute );

				if ( $candidate <= $moment ) {
					continue;
				}

				$closure = self::closure_at( $store, $candidate );

				if ( null === $closure ) {
					return $candidate;
				}

				// Closed at that opening time: if the closure ends while the store is still open that day, it reopens then.
				if ( $closure['end'] > 0 ) {
					$end    = self::now_at_store( $store, new DateTimeImmutable( '@' . $closure['end'] ) );
					$latest = self::last_order_time( $store, $period, $day );

					if ( $end > $candidate && $end < $latest && null === self::closure_at( $store, $end ) ) {
						return $end;
					}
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
	 * @return string Empty when the store keeps no hours.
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

		// A closure set on the website comes first, even for a store that keeps no hours.
		$closure = self::closure_at( $store );

		if ( null !== $closure ) {
			return self::closure_label( $store, $closure );
		}

		if ( empty( WQMS_Store::get_hours( $store ) ) ) {
			return '';
		}

		$period = self::get_current_period( $store );

		if ( null !== $period ) {
			$closes = self::effective_close( $store, $period, self::now_at_store( $store ) );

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
	 * The badge text while a closure set on the website is in force, such as "Closed (Christmas Day) — opens Friday at 10:00 am".
	 *
	 * @param array $store   Store record.
	 * @param array $closure The closure in force.
	 * @return string
	 */
	private static function closure_label( array $store, array $closure ) {
		$reason = trim( (string) $closure['reason'] );
		$label  = '' !== $reason
			? sprintf(
				/* translators: %s: why the store is closed, such as "Christmas Day". */
				__( 'Closed (%s)', 'woocommerce-square-multi-store' ),
				$reason
			)
			: __( 'Temporarily closed', 'woocommerce-square-multi-store' );

		$next = self::get_next_opening( $store );

		if ( null === $next ) {
			return $label;
		}

		$format   = get_option( 'time_format', 'g:i a' );
		$timezone = WQMS_Store::get_timezone( $store );

		if ( $next->format( 'Y-m-d' ) === self::now_at_store( $store )->format( 'Y-m-d' ) ) {
			return $label . ' — ' . sprintf(
				/* translators: %s: opening time. */
				__( 'opens at %s', 'woocommerce-square-multi-store' ),
				wp_date( $format, $next->getTimestamp(), $timezone )
			);
		}

		return $label . ' — ' . sprintf(
			/* translators: 1: day name, 2: opening time. */
			__( 'opens %1$s at %2$s', 'woocommerce-square-multi-store' ),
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

		if ( empty( $hours[ $today ] ) || null !== self::closure_on_day( $store, self::now_at_store( $store )->format( 'Y-m-d' ) ) ) {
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
		$format   = get_option( 'time_format', 'g:i a' );
		$timezone = WQMS_Store::get_timezone( $store );
		$closure  = self::closure_at( $store );

		// Closed from the website: say why, and when it reopens if that is known.
		if ( null !== $closure ) {
			$reason = trim( (string) $closure['reason'] );
			$base   = '' !== $reason
				? sprintf(
					/* translators: 1: store name, 2: why it is closed, such as "Christmas Day". */
					__( '%1$s is closed (%2$s) and cannot take orders.', 'woocommerce-square-multi-store' ),
					$store['name'],
					$reason
				)
				: sprintf(
					/* translators: %s: store name. */
					__( '%s is temporarily closed and cannot take orders.', 'woocommerce-square-multi-store' ),
					$store['name']
				);

			return null === $next ? $base . ' ' . __( 'Please check back later.', 'woocommerce-square-multi-store' ) : $base . ' ' . sprintf(
				/* translators: 1: when, such as "today", "tomorrow", "on Tuesday", 2: time. */
				__( 'We\'re open again %1$s at %2$s.', 'woocommerce-square-multi-store' ),
				self::describe_day( $next, $store ),
				wp_date( $format, $next->getTimestamp(), $timezone )
			);
		}

		// The doors are open but online ordering has stopped for today.
		if ( self::is_in_hours( $store ) && ! empty( WQMS_Store::get_hours( $store ) ) ) {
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
