<?php
/**
 * The store screens' opening-hours controls: where the hours come from, and closing a store on demand.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a store's "Opening hours" section shows, on the administrator's store card and on the store owner's own screen:
 *
 * - The hours, read-only, written the way Square writes them ("7:00 AM–12:00 PM"), with when they were last copied from
 *   Square, "Sync now" and a read-only "Preview Square hours" (administrator). They are changed in Square, never here.
 * - Temporarily closed (administrator and the store's own owner): close the store for the rest of today, for a set time,
 *   until reopened, or on certain dates (public holidays). The website then treats the store as closed straight away.
 *
 * Both work by AJAX so they sit inside the existing forms without nesting a form in a form.
 */
class WQMS_Hours_Admin {

	/** Nonce action for every request from these boxes. */
	const NONCE_ACTION = 'wqms_hours_admin';

	/** The longest a closure can be set for, in days. */
	const MAX_CLOSURE_DAYS = 60;

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_ajax_wqms_hours_sync_now', array( __CLASS__, 'ajax_sync' ) );
		add_action( 'wp_ajax_wqms_hours_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_wqms_store_closure', array( __CLASS__, 'ajax_closure' ) );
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
					'confirm' => __( 'Close this store for online orders now?', 'woocommerce-square-multi-store' ),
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
		$html = self::render_status_box( $store );

		if ( class_exists( 'WQMS_Store_Admin' ) && WQMS_Store_Admin::can_manage_store( $store['id'] ) ) {
			$html .= self::render_closure_box( $store );
		}

		return $html;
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
							__( 'Copied from Square on %1$s. Change the hours in Square and they update here by themselves.', 'woocommerce-square-multi-store' ),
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

	/**
	 * "Temporarily closed" and the closed dates.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_closure_box( array $store ) {
		$timezone = WQMS_Store::get_timezone( $store );
		$closure  = WQMS_Hours::get_closure( $store );
		$today    = WQMS_Hours::now_at_store( $store )->format( 'Y-m-d' );
		$format   = 'D j M, ' . get_option( 'time_format' );

		ob_start();
		?>
		<div class="wqms-closure" data-wqms-closure data-store="<?php echo esc_attr( $store['id'] ); ?>">
			<p class="wqms-closure__title"><strong><?php esc_html_e( 'Temporarily closed', 'woocommerce-square-multi-store' ); ?></strong></p>
			<p class="description"><?php esc_html_e( 'Stops online ordering at this store straight away, whatever its opening hours say. Closing the store in Square does not reach the website, so use this for a sudden closure. Pickup times for catering are not affected, except "today".', 'woocommerce-square-multi-store' ); ?></p>

			<p class="wqms-closure__state" role="status">
				<?php
				if ( null === $closure ) {
					esc_html_e( 'Taking online orders as normal (within its opening hours).', 'woocommerce-square-multi-store' );
				} elseif ( 'date' === $closure['type'] ) {
					echo esc_html( '' !== $closure['label'] ? sprintf( /* translators: %s: reason. */ __( 'Closed today: it is a closed date (%s).', 'woocommerce-square-multi-store' ), $closure['label'] ) : __( 'Closed today: it is a closed date.', 'woocommerce-square-multi-store' ) );
				} elseif ( $closure['until'] > 0 ) {
					echo esc_html( sprintf( /* translators: %s: date and time. */ __( 'Closed now, until %s.', 'woocommerce-square-multi-store' ), wp_date( $format, $closure['until'], $timezone ) ) );
				} else {
					esc_html_e( 'Closed now, until you reopen it.', 'woocommerce-square-multi-store' );
				}
				?>
			</p>

			<p class="wqms-closure__actions">
				<button type="button" class="button" data-wqms-closure-op="close_today"><?php esc_html_e( 'Closed for the rest of today', 'woocommerce-square-multi-store' ); ?></button>
				<button type="button" class="button" data-wqms-closure-op="close_for" data-minutes="60"><?php esc_html_e( 'Closed for 1 hour', 'woocommerce-square-multi-store' ); ?></button>
				<button type="button" class="button" data-wqms-closure-op="close_open_ended"><?php esc_html_e( 'Closed until I reopen', 'woocommerce-square-multi-store' ); ?></button>
				<?php if ( null !== $closure && 'closure' === $closure['type'] ) : ?>
					<button type="button" class="button button-primary" data-wqms-closure-op="reopen"><?php esc_html_e( 'Reopen now', 'woocommerce-square-multi-store' ); ?></button>
				<?php endif; ?>
			</p>

			<p class="wqms-closure__until">
				<label>
					<?php esc_html_e( 'Closed until (store time):', 'woocommerce-square-multi-store' ); ?>
					<input type="datetime-local" data-wqms-closure-until />
				</label>
				<button type="button" class="button" data-wqms-closure-op="close_until"><?php esc_html_e( 'Close until then', 'woocommerce-square-multi-store' ); ?></button>
			</p>

			<p class="wqms-closure__title"><strong><?php esc_html_e( 'Closed dates', 'woocommerce-square-multi-store' ); ?></strong></p>
			<?php
			$upcoming = array_filter(
				(array) $store['closed_dates'],
				static function ( $entry ) use ( $today ) {
					return is_array( $entry ) && isset( $entry['date'] ) && (string) $entry['date'] >= $today;
				}
			);
			?>
			<?php if ( $upcoming ) : ?>
				<ul class="wqms-closure__dates">
					<?php foreach ( $upcoming as $entry ) : ?>
						<li>
							<?php echo esc_html( wp_date( 'D j M Y', strtotime( $entry['date'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) ); ?>
							<?php echo '' !== $entry['label'] ? esc_html( ' · ' . $entry['label'] ) : ''; ?>
							<button type="button" class="button-link" data-wqms-closure-op="remove_date" data-date="<?php echo esc_attr( $entry['date'] ); ?>"><?php esc_html_e( 'Remove', 'woocommerce-square-multi-store' ); ?></button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No closed dates. Add a public holiday or any day the store will not trade.', 'woocommerce-square-multi-store' ); ?></p>
			<?php endif; ?>

			<p class="wqms-closure__add">
				<input type="date" min="<?php echo esc_attr( $today ); ?>" data-wqms-closure-date />
				<input type="text" maxlength="60" placeholder="<?php esc_attr_e( 'Reason (optional)', 'woocommerce-square-multi-store' ); ?>" data-wqms-closure-label />
				<button type="button" class="button" data-wqms-closure-op="add_date"><?php esc_html_e( 'Add closed date', 'woocommerce-square-multi-store' ); ?></button>
			</p>
			<p class="wqms-closure__message" data-wqms-closure-message role="status" aria-live="polite" hidden></p>
		</div>
		<?php

		return ob_get_clean();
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

	/**
	 * Close or reopen a store, or change its closed dates.
	 *
	 * @return void
	 */
	public static function ajax_closure() {
		$store = self::request_store( false );
		$op    = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in request_store().
		$tz    = WQMS_Store::get_timezone( $store );
		$now   = WQMS_Hours::now_at_store( $store );
		$user  = get_current_user_id();
		$text  = '';
		$saved = true;

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in request_store().
		switch ( $op ) {
			case 'close_today':
				// Until midnight at the end of the store's day.
				$saved = WQMS_Store::set_closure( $store['id'], array( 'until' => $now->setTime( 24, 0 )->getTimestamp(), 'set_by' => $user ) );
				$text  = __( 'The store is closed for the rest of today.', 'woocommerce-square-multi-store' );
				break;

			case 'close_for':
				$minutes = isset( $_POST['minutes'] ) ? min( 24 * 60, max( 5, absint( $_POST['minutes'] ) ) ) : 60;
				$saved   = WQMS_Store::set_closure( $store['id'], array( 'until' => time() + $minutes * 60, 'set_by' => $user ) );
				$text    = __( 'The store is closed for now.', 'woocommerce-square-multi-store' );
				break;

			case 'close_open_ended':
				$saved = WQMS_Store::set_closure( $store['id'], array( 'until' => 0, 'set_by' => $user ) );
				$text  = __( 'The store is closed until you reopen it.', 'woocommerce-square-multi-store' );
				break;

			case 'close_until':
				$raw   = isset( $_POST['until'] ) ? sanitize_text_field( wp_unslash( $_POST['until'] ) ) : '';
				$until = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $raw, $tz );

				if ( ! $until || $until->getTimestamp() <= time() || $until->getTimestamp() > time() + self::MAX_CLOSURE_DAYS * DAY_IN_SECONDS ) {
					wp_send_json_error( array( 'message' => __( 'Choose a time in the future, within the next 60 days.', 'woocommerce-square-multi-store' ) ) );
				}

				$saved = WQMS_Store::set_closure( $store['id'], array( 'until' => $until->getTimestamp(), 'set_by' => $user ) );
				$text  = __( 'The store is closed until then.', 'woocommerce-square-multi-store' );
				break;

			case 'reopen':
				$saved = WQMS_Store::set_closure( $store['id'], null );
				$text  = __( 'The store is open again.', 'woocommerce-square-multi-store' );
				break;

			case 'add_date':
				$date  = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
				$label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';

				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date < $now->format( 'Y-m-d' ) ) {
					wp_send_json_error( array( 'message' => __( 'Choose today or a day in the future.', 'woocommerce-square-multi-store' ) ) );
				}

				$dates   = (array) $store['closed_dates'];
				$dates[] = array( 'date' => $date, 'label' => $label );
				$saved   = WQMS_Store::set_closed_dates( $store['id'], $dates );
				$text    = __( 'Closed date added.', 'woocommerce-square-multi-store' );
				break;

			case 'remove_date':
				$date  = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
				$dates = array_filter(
					(array) $store['closed_dates'],
					static function ( $entry ) use ( $date ) {
						return ! is_array( $entry ) || ! isset( $entry['date'] ) || (string) $entry['date'] !== $date;
					}
				);
				$saved = WQMS_Store::set_closed_dates( $store['id'], array_values( $dates ) );
				$text  = __( 'Closed date removed.', 'woocommerce-square-multi-store' );
				break;

			default:
				wp_send_json_error( array( 'message' => __( 'That action is not recognised.', 'woocommerce-square-multi-store' ) ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
		}

		// For support: who closed which store, and how.
		WQMS::log( sprintf( 'Store %1$s: closure action "%2$s" by user %3$d.', $store['id'], $op, $user ), 'info' );

		wp_send_json_success(
			array(
				'message' => $text,
				'html'    => self::render_closure_box( WQMS_Store::get_store( $store['id'] ) ),
			)
		);
	}
}
