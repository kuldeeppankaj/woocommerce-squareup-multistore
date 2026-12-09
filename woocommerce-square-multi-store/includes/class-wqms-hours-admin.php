<?php
/**
 * The store screens' opening-hours controls: where the hours come from.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a store's "Opening hours" section shows, on the administrator's store card and on the store owner's own screen:
 *
 * - The hours, read-only, written the way Square writes them ("7:00 AM–12:00 PM"), with when they were last copied from
 *   Square, "Sync now" and a read-only "Preview Square hours" (administrator). They are changed in Square, never here.
 *
 * The buttons work by AJAX so they sit inside the existing forms without nesting a form in a form.
 */
class WQMS_Hours_Admin {

	/** Nonce action for every request from these boxes. */
	const NONCE_ACTION = 'wqms_hours_admin';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_ajax_wqms_hours_sync_now', array( __CLASS__, 'ajax_sync' ) );
		add_action( 'wp_ajax_wqms_hours_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_wqms_closure_add', array( __CLASS__, 'ajax_closure_add' ) );
		add_action( 'wp_ajax_wqms_closure_remove', array( __CLASS__, 'ajax_closure_remove' ) );
	}

	/**
	 * Load the script on the screens that show the opening-hours section.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! wp_script_is( 'wqms-admin-store-cards', 'enqueued' ) ) {
			return;
		}

		$file = WQMS_PLUGIN_DIR . 'assets/js/admin-hours.js';

		wp_enqueue_script( 'wqms-admin-hours', WQMS_PLUGIN_URL . 'assets/js/admin-hours.js', array(), WQMS_VERSION . '.' . (int) filemtime( $file ), true );
		wp_localize_script(
			'wqms-admin-hours',
			'wqmsHours',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'    => array(
					'working' => __( 'Working…', 'woocommerce-square-multi-store' ),
					'failed'  => __( 'Something went wrong. Please try again.', 'woocommerce-square-multi-store' ),
					'confirmRemove' => __( 'Remove this closure? If the store is closed by it, it reopens now.', 'woocommerce-square-multi-store' ),
					'confirmClose'  => __( 'Stop online orders at this store now?', 'woocommerce-square-multi-store' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Markup
	 * ------------------------------------------------------------------ */

	/**
	 * Everything the hours section shows for a store, as the user looking at the screen may use it.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_controls( array $store ) {
		return self::render_status_box( $store );
	}

	/**
	 * "A time as Square writes it": 7:00 AM–12:00 PM. Midnight at the end of the day reads 12:00 AM.
	 *
	 * @param string $open  Opening time, HH:MM.
	 * @param string $close Closing time, HH:MM (24:00 for midnight).
	 * @return string
	 */
	public static function format_range( $open, $close ) {
		return self::format_time( $open ) . '–' . self::format_time( $close );
	}

	/**
	 * One time as Square writes it: 7:00 AM.
	 *
	 * @param string $time HH:MM; 24:00 reads as 12:00 AM.
	 * @return string
	 */
	private static function format_time( $time ) {
		list( $hour, $minute ) = array_map( 'intval', explode( ':', $time ) );

		return gmdate( 'g:i A', gmmktime( $hour % 24, $minute, 0, 1, 1, 2000 ) );
	}

	/**
	 * The week's hours, read-only, one line a day, the way Square lists them.
	 *
	 * @param array $hours Day slug => periods.
	 * @return string
	 */
	private static function render_hours_list( array $hours ) {
		ob_start();
		?>
		<dl class="wqms-hours-list">
			<?php foreach ( WQMS_Store::get_days() as $slug => $label ) : ?>
				<dt><?php echo esc_html( $label ); ?></dt>
				<dd>
					<?php
					if ( empty( $hours[ $slug ] ) ) {
						esc_html_e( 'Closed', 'woocommerce-square-multi-store' );
					} else {
						$parts = array();

						foreach ( $hours[ $slug ] as $period ) {
							$parts[] = self::format_range( $period['open'], $period['close'] );
						}

						echo esc_html( implode( ', ', $parts ) );
					}
					?>
				</dd>
			<?php endforeach; ?>
		</dl>
		<?php

		return ob_get_clean();
	}

	/**
	 * The store's hours, where they came from, and (administrator) Sync now and Preview.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_status_box( array $store ) {
		// Opening the screen checks Square first (if the hours are more than half a minute old), so nobody has to press Sync now.
		// Not in AJAX: those replies come straight after a sync that was just asked for.
		if ( ! wp_doing_ajax() ) {
			$store = WQMS_Hours_Sync::refresh_if_due( $store, 'admin', WQMS_Hours_Sync::VISIT_TIMEOUT );
		}

		$admin     = current_user_can( 'manage_woocommerce' );
		$connected = WQMS_Store::is_connected( $store );
		$format    = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$timezone  = WQMS_Store::get_timezone( $store );
		$hours     = WQMS_Store::get_hours( $store );

		ob_start();
		?>
		<div class="wqms-hours-source" data-wqms-source-box data-store="<?php echo esc_attr( $store['id'] ); ?>">
			<p class="wqms-hours-source__status">
				<?php
				if ( ! empty( $store['hours_synced_at'] ) ) {
					echo esc_html(
						sprintf(
							/* translators: 1: date and time. */
							__( 'Last checked with Square on %1$s. Change the hours in Square and the website follows by itself within a few minutes; there is no need to press Sync now.', 'woocommerce-square-multi-store' ),
							wp_date( $format, (int) $store['hours_synced_at'], $timezone )
						)
					);
				} elseif ( $connected ) {
					esc_html_e( 'Not copied from Square yet. It happens within a few minutes, or press Sync now.', 'woocommerce-square-multi-store' );
				} else {
					esc_html_e( 'The hours come from the store\'s Square location. Connect this store to Square and choose its location first.', 'woocommerce-square-multi-store' );
				}
				?>
			</p>

			<?php if ( '' !== (string) $store['hours_sync_error'] ) : ?>
				<p class="wqms-hours-source__error"><span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<?php echo esc_html( sprintf( /* translators: %s: what went wrong. */ __( 'The last check of Square did not change the hours: %s', 'woocommerce-square-multi-store' ), $store['hours_sync_error'] ) ); ?>
				</p>
			<?php endif; ?>

			<?php if ( $hours ) : ?>
				<?php echo self::render_hours_list( $hours ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No opening hours yet: until Square\'s hours are copied, this store counts as always open.', 'woocommerce-square-multi-store' ); ?></p>
			<?php endif; ?>

			<?php if ( $admin ) : ?>
				<p class="wqms-hours-source__actions">
					<button type="button" class="button" data-wqms-hours-sync <?php disabled( ! $connected ); ?>><?php esc_html_e( 'Sync now', 'woocommerce-square-multi-store' ); ?></button>
					<button type="button" class="button" data-wqms-hours-preview <?php disabled( ! $connected ); ?>><?php esc_html_e( 'Preview Square hours', 'woocommerce-square-multi-store' ); ?></button>
				</p>
				<div class="wqms-hours-source__output" data-wqms-hours-output aria-live="polite" hidden></div>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Closures (public holidays, emergencies)
	 * ------------------------------------------------------------------ */

	/**
	 * A closure in words, in the store's own timezone: "Fri 25 Dec 2026, all day", "From 11:05 am until 3:00 pm".
	 *
	 * @param array        $closure Closure.
	 * @param DateTimeZone $tz      The store's timezone.
	 * @return string
	 */
	private static function describe_closure( array $closure, DateTimeZone $tz ) {
		$date_format = get_option( 'date_format', 'j F Y' );
		$both        = $date_format . ' ' . get_option( 'time_format', 'g:i a' );

		if ( 'dates' === $closure['kind'] && $closure['end'] > 0 ) {
			$first = wp_date( $date_format, $closure['start'], $tz );
			$last  = wp_date( $date_format, $closure['end'] - 1, $tz );

			return $first === $last
				? sprintf( /* translators: %s: a date. */ __( '%s, all day', 'woocommerce-square-multi-store' ), $first )
				: sprintf( /* translators: 1: first date, 2: last date. */ __( '%1$s to %2$s, all day', 'woocommerce-square-multi-store' ), $first, $last );
		}

		if ( $closure['end'] > 0 ) {
			return sprintf(
				/* translators: 1: when it starts, 2: when it ends. */
				__( 'From %1$s until %2$s', 'woocommerce-square-multi-store' ),
				wp_date( $both, $closure['start'], $tz ),
				wp_date( $both, $closure['end'], $tz )
			);
		}

		return sprintf(
			/* translators: %s: when it started. */
			__( 'From %s until someone reopens the store', 'woocommerce-square-multi-store' ),
			wp_date( $both, $closure['start'], $tz )
		);
	}

	/**
	 * The days from today, counted in the store's own timezone, as <option>s (value Y-m-d).
	 *
	 * A browser's date picker works from the computer's clock, which can be a day off from the store's. These days start from
	 * the store's today, so "Today" really is the store's today.
	 *
	 * @param DateTimeZone $tz   The store's timezone.
	 * @param int          $days How many days to list.
	 * @return string
	 */
	private static function day_options( DateTimeZone $tz, $days ) {
		$day    = new DateTimeImmutable( 'today', $tz );
		$format = 'D j M Y';
		$html   = '';

		for ( $i = 0; $i < (int) $days; $i++ ) {
			$date  = $day->modify( sprintf( '+%d days', $i ) );
			$label = wp_date( $format, $date->getTimestamp(), $tz );

			if ( 0 === $i ) {
				$label .= ' — ' . __( 'today', 'woocommerce-square-multi-store' );
			} elseif ( 1 === $i ) {
				$label .= ' — ' . __( 'tomorrow', 'woocommerce-square-multi-store' );
			}

			$html .= '<option value="' . esc_attr( $date->format( 'Y-m-d' ) ) . '">' . esc_html( $label ) . '</option>';
		}

		return $html;
	}

	/**
	 * Times of day every 15 minutes, as <option>s (value HH:MM, in the store's timezone).
	 *
	 * @param DateTimeZone $tz The store's timezone.
	 * @return string
	 */
	private static function time_options( DateTimeZone $tz ) {
		$format = get_option( 'time_format', 'g:i a' );
		$html   = '';

		for ( $minute = 0; $minute < 1440; $minute += 15 ) {
			$value  = sprintf( '%02d:%02d', intdiv( $minute, 60 ), $minute % 60 );
			$label  = wp_date( $format, gmmktime( intdiv( $minute, 60 ), $minute % 60, 0, 1, 1, 2000 ), new DateTimeZone( 'UTC' ) );
			$html  .= '<option value="' . esc_attr( $value ) . '"' . selected( '09:00', $value, false ) . '>' . esc_html( $label ) . '</option>';
		}

		unset( $tz );

		return $html;
	}
	/**
	 * The "Store closures" controls: close the store now, close it on a day, and the list of closures.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_closures_box( array $store ) {
		if ( '' === (string) $store['id'] || null === WQMS_Store::get_store( $store['id'] ) ) {
			return '<div class="wqms-closures" data-wqms-closures-box><p class="description">' . esc_html__( 'Save the store first, then you can close it for a public holiday or an emergency here.', 'woocommerce-square-multi-store' ) . '</p></div>';
		}

		$tz       = WQMS_Store::get_timezone( $store );
		$closures = WQMS_Store::get_closures( $store );
		$active   = WQMS_Hours::closure_at( $store );
		$now      = time();

		ob_start();
		?>
		<div class="wqms-closures" data-wqms-closures-box data-store="<?php echo esc_attr( $store['id'] ); ?>">
			<p class="wqms-closures__clock">
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: timezone name such as Australia/Sydney, 2: short name such as AEDT, 3: the store's date and time now. */
						__( 'All dates and times here are in the store\'s time: %1$s (%2$s). Right now it is %3$s there.', 'woocommerce-square-multi-store' ),
						$tz->getName(),
						wp_date( 'T', $now, $tz ),
						wp_date( get_option( 'date_format', 'j F Y' ) . ', ' . get_option( 'time_format', 'g:i a' ), $now, $tz )
					)
				);
				?>
			</p>
			<?php if ( class_exists( 'WQMS_Test_Mode' ) && WQMS_Test_Mode::is_on() ) : ?>
				<p class="wqms-hours-source__error"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php esc_html_e( 'Test mode is on, which keeps every store open. Closures are saved but do not stop orders until Test mode is switched off.', 'woocommerce-square-multi-store' ); ?></p>
			<?php endif; ?>

			<?php if ( $active ) : ?>
				<div class="wqms-closures__state is-closed" role="status">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e( 'Online ordering is stopped for this store.', 'woocommerce-square-multi-store' ); ?></strong>
						<?php echo esc_html( '' !== $active['reason'] ? $active['reason'] . '. ' : '' ); ?>
						<?php echo esc_html( self::describe_closure( $active, $tz ) ); ?>.
					</span>
					<button type="button" class="button" data-wqms-closure-remove data-closure="<?php echo esc_attr( $active['id'] ); ?>"><?php esc_html_e( 'Reopen now', 'woocommerce-square-multi-store' ); ?></button>
				</div>
			<?php else : ?>
				<p class="wqms-closures__state is-open"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Taking online orders within the opening hours from Square.', 'woocommerce-square-multi-store' ); ?></p>
			<?php endif; ?>

			<div class="wqms-closures__forms">
				<fieldset class="wqms-closures__form">
					<legend><?php esc_html_e( 'Close the store now', 'woocommerce-square-multi-store' ); ?></legend>
					<p class="description"><?php esc_html_e( 'For an emergency or an early close. Online ordering stops at once.', 'woocommerce-square-multi-store' ); ?></p>
					<p>
						<label><?php esc_html_e( 'Reason (shown to customers, optional)', 'woocommerce-square-multi-store' ); ?>
							<input type="text" maxlength="80" data-wqms-closure-field="reason" placeholder="<?php esc_attr_e( 'For example: closed early today', 'woocommerce-square-multi-store' ); ?>" />
						</label>
					</p>
					<p class="wqms-closures__label"><?php esc_html_e( 'Reopens (optional)', 'woocommerce-square-multi-store' ); ?></p>
					<p class="wqms-closures__dates">
						<label><span class="screen-reader-text"><?php esc_html_e( 'Reopening day', 'woocommerce-square-multi-store' ); ?></span>
							<select data-wqms-closure-field="reopen_date" data-wqms-today="<?php echo esc_attr( wp_date( 'Y-m-d', $now, $tz ) ); ?>">
								<option value=""><?php esc_html_e( 'Not set: closed until I reopen it', 'woocommerce-square-multi-store' ); ?></option>
								<?php echo self::day_options( $tz, 90 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
							</select>
						</label>
						<label><span class="screen-reader-text"><?php esc_html_e( 'Reopening time', 'woocommerce-square-multi-store' ); ?></span>
							<select data-wqms-closure-field="reopen_time" data-wqms-now-minutes="<?php echo esc_attr( (int) wp_date( 'G', $now, $tz ) * 60 + (int) wp_date( 'i', $now, $tz ) ); ?>">
								<?php echo self::time_options( $tz ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
							</select>
						</label>
					</p>
					<p><button type="button" class="button button-primary" data-wqms-closure-add="now"><?php esc_html_e( 'Close store now', 'woocommerce-square-multi-store' ); ?></button></p>
				</fieldset>

				<fieldset class="wqms-closures__form">
					<legend><?php esc_html_e( 'Close on a day or days', 'woocommerce-square-multi-store' ); ?></legend>
					<p class="description"><?php esc_html_e( 'For a public holiday or a special day. The store is closed all day, and customers cannot book a catering pickup on it.', 'woocommerce-square-multi-store' ); ?></p>
					<p>
						<label><?php esc_html_e( 'Reason (shown to customers, optional)', 'woocommerce-square-multi-store' ); ?>
							<input type="text" maxlength="80" data-wqms-closure-field="reason" placeholder="<?php esc_attr_e( 'For example: Christmas Day', 'woocommerce-square-multi-store' ); ?>" />
						</label>
					</p>
					<p class="wqms-closures__dates">
						<label><?php esc_html_e( 'First day', 'woocommerce-square-multi-store' ); ?>
							<select data-wqms-closure-field="from"><option value=""><?php esc_html_e( 'Choose a day', 'woocommerce-square-multi-store' ); ?></option><?php echo self::day_options( $tz, 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></select>
						</label>
						<label><?php esc_html_e( 'Last day (optional)', 'woocommerce-square-multi-store' ); ?>
							<select data-wqms-closure-field="to"><option value=""><?php esc_html_e( 'Same day', 'woocommerce-square-multi-store' ); ?></option><?php echo self::day_options( $tz, 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></select>
						</label>
					</p>
					<p><button type="button" class="button button-primary" data-wqms-closure-add="dates"><?php esc_html_e( 'Add closed day(s)', 'woocommerce-square-multi-store' ); ?></button></p>
				</fieldset>
			</div>

			<div class="wqms-closures__output" data-wqms-closures-output aria-live="polite" hidden></div>

			<h4 class="wqms-closures__heading"><?php esc_html_e( 'Current and upcoming closures', 'woocommerce-square-multi-store' ); ?></h4>
			<?php if ( ! $closures ) : ?>
				<p class="description"><?php esc_html_e( 'None. Dates that have passed disappear by themselves.', 'woocommerce-square-multi-store' ); ?></p>
			<?php else : ?>
				<ul class="wqms-closures__list">
					<?php foreach ( $closures as $closure ) : ?>
						<li>
							<span class="wqms-closures__tag <?php echo $closure['start'] <= $now ? 'is-active' : 'is-upcoming'; ?>"><?php echo $closure['start'] <= $now ? esc_html__( 'In force', 'woocommerce-square-multi-store' ) : esc_html__( 'Upcoming', 'woocommerce-square-multi-store' ); ?></span>
							<span class="wqms-closures__what">
								<strong><?php echo esc_html( '' !== $closure['reason'] ? $closure['reason'] : __( 'Closed', 'woocommerce-square-multi-store' ) ); ?></strong>
								<span class="description"><?php echo esc_html( self::describe_closure( $closure, $tz ) ); ?></span>
							</span>
							<button type="button" class="button-link button-link-delete" data-wqms-closure-remove data-closure="<?php echo esc_attr( $closure['id'] ); ?>"><?php echo $closure['start'] <= $now ? esc_html__( 'Reopen now', 'woocommerce-square-multi-store' ) : esc_html__( 'Remove', 'woocommerce-square-multi-store' ); ?></button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'The opening hours still come from Square. Closures sit on top of them and are never overwritten by the sync.', 'woocommerce-square-multi-store' ); ?></p>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Add a closure to a store.
	 *
	 * @return void
	 */
	public static function ajax_closure_add() {
		$store = self::request_store( false );
		$read  = static function ( $key ) {
			return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in request_store().
		};

		$kind = 'dates' === $read( 'kind' ) ? 'dates' : 'now';
		$id   = WQMS_Store::add_closure(
			$store['id'],
			array(
				'kind'   => $kind,
				'reason' => $read( 'reason' ),
				'reopen' => $read( 'reopen' ),
				'from'   => $read( 'from' ),
				'to'     => $read( 'to' ),
			)
		);

		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ) );
		}

		$user = wp_get_current_user();

		WQMS::log( sprintf( 'Store %1$s closed from the website (%2$s) by %3$s.', $store['id'], $kind, $user && $user->exists() ? $user->user_login : 'unknown' ), 'info' );

		wp_send_json_success(
			array(
				'message' => 'dates' === $kind ? __( 'The day(s) were added. The store will be closed then.', 'woocommerce-square-multi-store' ) : __( 'The store is closed now.', 'woocommerce-square-multi-store' ),
				'html'    => self::render_closures_box( WQMS_Store::get_store( $store['id'] ) ),
			)
		);
	}

	/**
	 * Remove a closure (this reopens the store if it was in force).
	 *
	 * @return void
	 */
	public static function ajax_closure_remove() {
		$store   = self::request_store( false );
		$closure = isset( $_POST['closure'] ) && is_scalar( $_POST['closure'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) wp_unslash( $_POST['closure'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in request_store().
		$result  = WQMS_Store::remove_closure( $store['id'], $closure );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'html'    => self::render_closures_box( WQMS_Store::get_store( $store['id'] ) ),
				)
			);
		}

		$user = wp_get_current_user();

		WQMS::log( sprintf( 'A closure on store %1$s was removed by %2$s.', $store['id'], $user && $user->exists() ? $user->user_login : 'unknown' ), 'info' );

		wp_send_json_success(
			array(
				'message' => __( 'Done. If the store was closed by it, it is open again.', 'woocommerce-square-multi-store' ),
				'html'    => self::render_closures_box( WQMS_Store::get_store( $store['id'] ) ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Read the store id from the request, after the nonce and the permission have been checked.
	 *
	 * @param bool $admin_only Whether only an administrator may do this.
	 * @return array The store record. Sends a JSON error and stops otherwise.
	 */
	private static function request_store( $admin_only ) {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		$store_id = isset( $_POST['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_POST['store'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		$store    = '' === $store_id ? null : WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			wp_send_json_error( array( 'message' => __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) ), 404 );
		}

		$allowed = $admin_only ? current_user_can( 'manage_woocommerce' ) : WQMS_Store_Admin::can_manage_store( $store_id );

		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage that store.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		return $store;
	}

	/**
	 * Sync a store's hours from Square now.
	 *
	 * @return void
	 */
	public static function ajax_sync() {
		$store = self::request_store( true );

		$result = WQMS_Hours_Sync::sync_store( $store['id'], 'manual' );
		$fresh  = WQMS_Store::get_store( $store['id'] );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'html'    => self::render_status_box( $fresh ),
				)
			);
		}

		wp_send_json_success(
			array(
				'message' => $result['changed']
					? __( 'The hours were updated from Square.', 'woocommerce-square-multi-store' )
					: __( 'Checked Square: the hours are already up to date.', 'woocommerce-square-multi-store' ),
				'changed' => (bool) $result['changed'] || empty( $store['hours_synced_at'] ),
				'html'    => self::render_status_box( $fresh ),
			)
		);
	}

	/**
	 * Show what Square sends for a store, without saving anything.
	 *
	 * @return void
	 */
	public static function ajax_preview() {
		$store    = self::request_store( true );
		$location = WQMS_Hours_Sync::fetch_location( $store );

		if ( is_wp_error( $location ) ) {
			wp_send_json_error( array( 'message' => $location->get_error_message() ) );
		}

		$parsed = WQMS_Hours_Sync::parse_location( $location );

		wp_send_json_success( array( 'html' => self::render_preview( $location, $parsed ) ) );
	}

	/**
	 * The preview: the hours Square holds for the location, as Square writes them. Nothing is saved.
	 *
	 * @param array $location Square location object.
	 * @param array $parsed   WQMS_Hours_Sync::parse_location() result.
	 * @return string
	 */
	private static function render_preview( array $location, array $parsed ) {
		unset( $location );

		ob_start();
		?>
		<div class="wqms-hours-preview">
			<?php if ( empty( $parsed['hours'] ) ) : ?>
				<p class="wqms-hours-source__error"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php esc_html_e( 'Square has no opening hours for this location, so there is nothing to copy. Set them in the Square Dashboard under Account & Settings, Business, Locations.', 'woocommerce-square-multi-store' ); ?></p>
			<?php else : ?>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: Square location name. */
							__( 'The hours Square holds for "%s". Nothing has been changed on the website.', 'woocommerce-square-multi-store' ),
							'' !== $parsed['name'] ? $parsed['name'] : __( 'this location', 'woocommerce-square-multi-store' )
						)
					);
					?>
				</p>
				<?php echo self::render_hours_list( $parsed['hours'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			<?php endif; ?>
			<?php if ( ! WQMS_Store::is_square_timezone_usable( $parsed['timezone'] ) ) : ?>
				<p class="description"><?php esc_html_e( 'Square gives this location no timezone (or UTC), so the store keeps its own timezone to work out when it is open.', 'woocommerce-square-multi-store' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $parsed['notes'] as $note ) : ?>
				<p class="description"><?php echo esc_html( $note ); ?></p>
			<?php endforeach; ?>
		</div>
		<?php

		return ob_get_clean();
	}
}
