<?php
/**
 * Connection health of a store: is its Square connection in order, and if not, what exactly is wrong and what to do.
 *
 * The report has two kinds of row. Most are known from what the plugin has stored, so the panel can be drawn with every page load
 * without calling Square. Two need Square itself (which permissions the token was granted, and whether the store's location can
 * be read), so they run only when an administrator presses "Check connection" and the answer is shown with the row. Square's own
 * reason is shown whenever it refused, in plain words with the thing to do, instead of the generic "Square rejected the request".
 *
 * Read-only: nothing here changes a connection, a token or a store.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Store connection health.
 */
class WQMS_Health {

	/**
	 * Hook the AJAX check.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_wqms_store_health', array( __CLASS__, 'ajax_run' ) );
	}

	/* ---------------------------------------------------------------------
	 * The report
	 * ------------------------------------------------------------------ */

	/**
	 * Build a store's health report for the active environment.
	 *
	 * @param array|string $store Store record or store ID.
	 * @param bool         $live  Whether to ask Square (permissions and location) as well.
	 * @return array|null level (ok, warn, bad), headline, next (what to do first, or empty), environment, live, checked_at, rows (list of key, label, level, text).
	 */
	public static function get_report( $store, $live = false ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return null;
		}

		$environment = WQMS::get_environment();
		$connection  = WQMS_Store::get_connection( $store, $environment );
		$credentials = WQMS_Account::for_store( $store, $environment );
		$env_label   = WQMS_Environment::label( $environment );
		$has_token   = '' !== $connection['access_token'];
		$rows        = array();
		$add         = static function ( $key, $label, $level, $text ) use ( &$rows ) {
			$rows[] = array(
				'key'   => $key,
				'label' => $label,
				'level' => $level,
				'text'  => $text,
			);
		};

		// 1. The application of the store's Square account.
		if ( '' === $credentials['account_id'] ) {
			$add(
				'application',
				__( 'Square application', 'woocommerce-square-multi-store' ),
				'bad',
				__( 'No Square account is chosen for this store. Choose one in the Square account field above, or add one under Square Accounts.', 'woocommerce-square-multi-store' )
			);
		} elseif ( 'complete' === WQMS_Account::credential_state( $credentials['account_id'], $environment ) ) {
			$add(
				'application',
				__( 'Square application', 'woocommerce-square-multi-store' ),
				'ok',
				sprintf(
					/* translators: 1: account name, 2: Sandbox or Production. */
					__( '%1$s: the %2$s application ID and secret are saved.', 'woocommerce-square-multi-store' ),
					$credentials['name'],
					$env_label
				)
			);
		} else {
			$add(
				'application',
				__( 'Square application', 'woocommerce-square-multi-store' ),
				'bad',
				sprintf(
					/* translators: 1: account name, 2: Sandbox or Production. */
					__( 'The Square account "%1$s" has no %2$s application ID and secret. Add them under Square Accounts.', 'woocommerce-square-multi-store' ),
					$credentials['name'],
					$env_label
				)
			);
		}

		// 2. Where the connection stands.
		switch ( $connection['status'] ) {
			case WQMS_Store::STATUS_CONNECTED:
				$add(
					'connection',
					__( 'Connection', 'woocommerce-square-multi-store' ),
					'ok',
					sprintf(
						/* translators: %s: Square seller name or ID. */
						__( 'Connected to %s.', 'woocommerce-square-multi-store' ),
						'' !== $connection['merchant_name'] ? $connection['merchant_name'] : $connection['merchant_id']
					)
				);
				break;

			case WQMS_Store::STATUS_NEEDS_LOCATION:
				$add( 'connection', __( 'Connection', 'woocommerce-square-multi-store' ), 'warn', __( 'Connected, but no Square location is chosen yet. Choose the location below and save.', 'woocommerce-square-multi-store' ) );
				break;

			case WQMS_Store::STATUS_REAUTH_REQUIRED:
				$add( 'connection', __( 'Connection', 'woocommerce-square-multi-store' ), 'bad', __( 'Square no longer accepts the stored connection. Press Reconnect and approve it again.', 'woocommerce-square-multi-store' ) );
				break;

			case WQMS_Store::STATUS_REVOKED:
				$add( 'connection', __( 'Connection', 'woocommerce-square-multi-store' ), 'bad', __( 'The seller withdrew this application\'s access in Square. Press Connect to approve it again.', 'woocommerce-square-multi-store' ) );
				break;

			default:
				$add(
					'connection',
					__( 'Connection', 'woocommerce-square-multi-store' ),
					empty( $store['enabled'] ) ? 'info' : 'warn',
					sprintf(
						/* translators: %s: Sandbox or Production. */
						__( 'Not connected in %s mode yet. Press Connect to Square.', 'woocommerce-square-multi-store' ),
						$env_label
					)
				);
		}

		if ( '' !== $connection['status_message'] && WQMS_Store::STATUS_CONNECTED !== $connection['status'] ) {
			$add( 'status_message', __( 'Last problem recorded', 'woocommerce-square-multi-store' ), 'info', $connection['status_message'] );
		}

		// 3. The token.
		if ( $has_token ) {
			if ( ! WQMS_OAuth::token_matches_application( $connection, $credentials ) ) {
				$add( 'token_app', __( 'Token', 'woocommerce-square-multi-store' ), 'bad', __( 'The connection was made with a different Square application than this account uses now, so it cannot be renewed. Press Reconnect.', 'woocommerce-square-multi-store' ) );
			} else {
				$expires_at = (int) $connection['expires_at'];

				if ( $expires_at <= 0 ) {
					$add( 'token', __( 'Token', 'woocommerce-square-multi-store' ), 'info', __( 'Stored. Its expiry is not known.', 'woocommerce-square-multi-store' ) );
				} elseif ( $expires_at <= time() ) {
					$add(
						'token',
						__( 'Token', 'woocommerce-square-multi-store' ),
						'' === $connection['refresh_token'] ? 'bad' : 'warn',
						'' === $connection['refresh_token']
							? __( 'The token has expired and there is no way to renew it. Press Reconnect.', 'woocommerce-square-multi-store' )
							: sprintf(
								/* translators: %s: how long ago. */
								__( 'The token expired %s ago. It is renewed the next time the store is used; press Check connection to see whether Square accepts it.', 'woocommerce-square-multi-store' ),
								human_time_diff( $expires_at, time() )
							)
					);
				} else {
					$add(
						'token',
						__( 'Token', 'woocommerce-square-multi-store' ),
						'' === $connection['refresh_token'] ? 'warn' : 'ok',
						'' === $connection['refresh_token']
							? __( 'Valid, but no way to renew it is stored. Press Reconnect before it expires.', 'woocommerce-square-multi-store' )
							: sprintf(
								/* translators: %s: how long until it expires. */
								__( 'Valid. It renews automatically (expires in %s).', 'woocommerce-square-multi-store' ),
								human_time_diff( time(), $expires_at )
							)
					);
				}
			}
		}

		// 4 and 5. What only Square can say.
		$not_yet = __( 'Not checked yet. Press Check connection.', 'woocommerce-square-multi-store' );

		if ( ! $has_token || '' === $connection['location_id'] ) {
			$add( 'permissions', __( 'Permissions', 'woocommerce-square-multi-store' ), 'info', __( 'Checked once the store is connected and has a location.', 'woocommerce-square-multi-store' ) );
			$add( 'location', __( 'Square location', 'woocommerce-square-multi-store' ), 'info', __( 'Checked once the store is connected and has a location.', 'woocommerce-square-multi-store' ) );
		} elseif ( ! $live ) {
			$add( 'permissions', __( 'Permissions', 'woocommerce-square-multi-store' ), 'info', $not_yet );
			$add( 'location', __( 'Square location', 'woocommerce-square-multi-store' ), 'info', $not_yet );
		} else {
			$rows = array_merge( $rows, self::ask_square( $store, $connection ) );
		}

		// 6. Opening hours.
		if ( '' !== $store['hours_sync_error'] ) {
			$add( 'hours', __( 'Opening hours', 'woocommerce-square-multi-store' ), 'warn', $store['hours_sync_error'] );
		} elseif ( (int) $store['hours_synced_at'] > 0 ) {
			$add(
				'hours',
				__( 'Opening hours', 'woocommerce-square-multi-store' ),
				'ok',
				sprintf(
					/* translators: %s: date and time. */
					__( 'Copied from Square on %s.', 'woocommerce-square-multi-store' ),
					wp_date( 'j M Y, g:i A', (int) $store['hours_synced_at'] )
				)
			);
		} else {
			$add( 'hours', __( 'Opening hours', 'woocommerce-square-multi-store' ), 'info', __( 'Not copied from Square yet. It happens within a few minutes of connecting, or press Sync now in the Opening hours section.', 'woocommerce-square-multi-store' ) );
		}

		// 7. Webhooks arrive per Square application, so this is the account's.
		$last = WQMS_Account::last_webhook( $credentials['account_id'] );

		$add(
			'webhook',
			__( 'Webhook', 'woocommerce-square-multi-store' ),
			$last > 0 ? 'ok' : 'info',
			$last > 0
				? sprintf(
					/* translators: 1: account name, 2: how long ago. */
					__( 'The last genuine notification from %1$s arrived %2$s ago.', 'woocommerce-square-multi-store' ),
					$credentials['name'],
					human_time_diff( $last, time() )
				)
				: sprintf(
					/* translators: %s: account name. */
					__( 'No notification from %s has arrived yet. Subscribe its Square application to the webhook URL and events shown on the Square Accounts tab.', 'woocommerce-square-multi-store' ),
					$credentials['name']
				)
		);

		// 8. Two stores on one Square location is almost always a mistake.
		if ( '' !== $connection['merchant_id'] && '' !== $connection['location_id'] ) {
			$shared = array();

			foreach ( WQMS_Store::get_stores() as $other_id => $other ) {
				if ( $other_id === $store['id'] ) {
					continue;
				}

				$other_connection = WQMS_Store::get_connection( $other, $environment );

				if ( $other_connection['merchant_id'] === $connection['merchant_id'] && $other_connection['location_id'] === $connection['location_id'] ) {
					$shared[] = $other['name'];
				}
			}

			if ( ! empty( $shared ) ) {
				$add(
					'duplicate',
					__( 'Square location', 'woocommerce-square-multi-store' ),
					'warn',
					sprintf(
						/* translators: %s: store names. */
						__( 'Also used by %s. Their payments will all go to one Square location. If that is not intended, disconnect one and connect it to the right seller.', 'woocommerce-square-multi-store' ),
						implode( ', ', $shared )
					)
				);
			}
		}

		$bad  = array_values( array_filter( $rows, static function ( $row ) { return 'bad' === $row['level']; } ) );
		$warn = array_values( array_filter( $rows, static function ( $row ) { return 'warn' === $row['level']; } ) );

		return array(
			'level'       => ! empty( $bad ) ? 'bad' : ( ! empty( $warn ) ? 'warn' : 'ok' ),
			'headline'    => ! empty( $bad )
				? __( 'Needs attention', 'woocommerce-square-multi-store' )
				: ( ! empty( $warn ) ? __( 'Working, with something to look at', 'woocommerce-square-multi-store' ) : __( 'All good', 'woocommerce-square-multi-store' ) ),
			'next'        => ! empty( $bad ) ? $bad[0]['text'] : ( ! empty( $warn ) ? $warn[0]['text'] : '' ),
			'environment' => $environment,
			'live'        => (bool) $live,
			'checked_at'  => time(),
			'rows'        => $rows,
		);
	}

	/**
	 * The two answers that need Square: the permissions of the token and whether the location can be read.
	 *
	 * @param array $store      Store record.
	 * @param array $connection Store connection for the active environment.
	 * @return array Report rows.
	 */
	private static function ask_square( array $store, array $connection ) {
		$rows = array();

		// The permissions are cached for ten minutes; a check the administrator asked for must not be answered from that.
		$token = WQMS_Store::get_access_token( $store );

		if ( '' !== $token ) {
			delete_transient( 'wqms_scopes_' . md5( $store['id'] . '|' . WQMS::get_environment() . '|' . $token ) );
		}

		$scopes = WQMS_OAuth::get_granted_scopes( $store );

		if ( is_wp_error( $scopes ) ) {
			$rows[] = array(
				'key'   => 'permissions',
				'label' => __( 'Permissions', 'woocommerce-square-multi-store' ),
				'level' => 'bad',
				'text'  => self::describe_refusal( $scopes, __( 'Square did not accept the connection.', 'woocommerce-square-multi-store' ), __( 'Press Reconnect.', 'woocommerce-square-multi-store' ) ),
			);
		} else {
			$missing = array_values( array_diff( WQMS_OAuth::get_scopes(), $scopes ) );

			$rows[] = array(
				'key'   => 'permissions',
				'label' => __( 'Permissions', 'woocommerce-square-multi-store' ),
				'level' => empty( $missing ) ? 'ok' : 'warn',
				'text'  => empty( $missing )
					? sprintf(
						/* translators: %d: number of permissions. */
						__( 'Square accepts the connection and all %d requested permissions are granted.', 'woocommerce-square-multi-store' ),
						count( WQMS_OAuth::get_scopes() )
					)
					: sprintf(
						/* translators: %s: permission names. */
						__( 'These permissions were not granted: %s. Press Reconnect and approve every permission.', 'woocommerce-square-multi-store' ),
						implode( ', ', $missing )
					),
			);
		}

		// Catering invoices need two more permissions, checked only for a store that has them switched on.
		if ( ! is_wp_error( $scopes ) && WQMS_Square_Invoice::is_enabled() && WQMS_Square_Invoice::store_enabled( $store ) ) {
			$missing_invoice = array_values( array_diff( WQMS_OAuth::invoice_scopes(), $scopes ) );

			$rows[] = array(
				'key'   => 'invoice_permissions',
				'label' => __( 'Invoice permissions', 'woocommerce-square-multi-store' ),
				'level' => empty( $missing_invoice ) ? 'ok' : 'warn',
				'text'  => empty( $missing_invoice )
					? __( 'Square has granted the permissions catering invoices need.', 'woocommerce-square-multi-store' )
					: sprintf(
						/* translators: %s: permission names. */
						__( 'Catering invoices are on for this store but Square has not granted: %s. Press Reconnect and approve every permission. Until then no invoice is made and orders carry on as before.', 'woocommerce-square-multi-store' ),
						implode( ', ', $missing_invoice )
					),
			);
		}

		$location = WQMS_Hours_Sync::fetch_location( $store );

		if ( is_wp_error( $location ) ) {
			// fetch_location() has already put Square's status, its code and what to do into the message.
			$rows[] = array(
				'key'   => 'location',
				'label' => __( 'Square location', 'woocommerce-square-multi-store' ),
				'level' => 'bad',
				'text'  => $location->get_error_message(),
			);
		} elseif ( isset( $location['status'] ) && 'INACTIVE' === $location['status'] ) {
			$rows[] = array(
				'key'   => 'location',
				'label' => __( 'Square location', 'woocommerce-square-multi-store' ),
				'level' => 'warn',
				'text'  => sprintf(
					/* translators: %s: location name. */
					__( 'The Square location "%s" is inactive. Activate it in Square, or choose another location.', 'woocommerce-square-multi-store' ),
					isset( $location['name'] ) ? $location['name'] : $connection['location_id']
				),
			);
		} else {
			$rows[] = array(
				'key'   => 'location',
				'label' => __( 'Square location', 'woocommerce-square-multi-store' ),
				'level' => 'ok',
				'text'  => sprintf(
					/* translators: %s: location name. */
					__( 'Square returns the location "%s".', 'woocommerce-square-multi-store' ),
					isset( $location['name'] ) ? $location['name'] : $connection['location_id']
				),
			);
		}

		return $rows;
	}

	/**
	 * What Square answered, in a sentence, for an error from the Square API wrapper.
	 *
	 * @param WP_Error $error    The error.
	 * @param string   $lead     What went wrong, as the first sentence.
	 * @param string   $advice   What to do.
	 * @return string
	 */
	private static function describe_refusal( WP_Error $error, $lead, $advice ) {
		$data    = $error->get_error_data();
		$summary = WQMS_Square_API::summarize_errors( WQMS_Square_API::get_error_entries( $error ) );
		$status  = isset( $data['status'] ) ? (int) $data['status'] : 0;

		if ( 0 === $status && '' === $summary ) {
			return $error->get_error_message();
		}

		return trim(
			$lead . ( 0 < $status || '' !== $summary
				? ' (' . ( $status > 0 ? 'HTTP ' . $status : '' ) . ( $status > 0 && '' !== $summary ? ', ' : '' ) . $summary . ')'
				: '' ) . ' ' . $advice
		);
	}

	/* ---------------------------------------------------------------------
	 * The panel
	 * ------------------------------------------------------------------ */

	/**
	 * The health panel for a store card.
	 *
	 * @param array|string $store Store record or store ID.
	 * @param bool         $live  Whether to ask Square too (only ever from the Check connection button).
	 * @return string
	 */
	public static function render_panel( $store, $live = false ) {
		$store  = is_array( $store ) ? $store : WQMS_Store::get_store( $store );
		$report = self::get_report( $store, $live );

		if ( ! $report ) {
			return '';
		}

		$variant = array(
			'ok'   => 'ok',
			'warn' => 'warn',
			'bad'  => 'error',
		);

		ob_start();
		?>
		<div class="wqms-health" data-wqms-health data-store="<?php echo esc_attr( $store['id'] ); ?>">
			<div class="wqms-health__head">
				<strong><?php esc_html_e( 'Connection health', 'woocommerce-square-multi-store' ); ?></strong>
				<span class="wqms-pill wqms-pill--<?php echo esc_attr( $variant[ $report['level'] ] ); ?>"><?php echo esc_html( $report['headline'] ); ?></span>
				<span class="description">
					<?php
					echo esc_html(
						$report['live']
							? sprintf(
								/* translators: 1: Sandbox or Production, 2: time. */
								__( '%1$s mode, checked with Square at %2$s', 'woocommerce-square-multi-store' ),
								WQMS_Environment::label( $report['environment'] ),
								wp_date( 'g:i:s A', $report['checked_at'] )
							)
							: sprintf(
								/* translators: %s: Sandbox or Production. */
								__( '%s mode. What is stored here; Square is asked only when you press Check connection.', 'woocommerce-square-multi-store' ),
								WQMS_Environment::label( $report['environment'] )
							)
					);
					?>
				</span>
				<button type="button" class="button" data-wqms-health-run><?php esc_html_e( 'Check connection', 'woocommerce-square-multi-store' ); ?></button>
			</div>

			<ul class="wqms-health__rows">
				<?php foreach ( $report['rows'] as $row ) : ?>
					<li class="is-<?php echo esc_attr( $row['level'] ); ?>">
						<span class="wqms-health__label"><?php echo esc_html( $row['label'] ); ?></span>
						<span class="wqms-health__text">
							<span class="wqms-account__mark" aria-hidden="true"><?php echo esc_html( 'ok' === $row['level'] ? "\u{2713}" : ( 'bad' === $row['level'] ? "\u{2717}" : ( 'warn' === $row['level'] ? '!' : 'i' ) ) ); ?></span>
							<span><?php echo esc_html( $row['text'] ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( '' !== $report['next'] ) : ?>
				<p class="wqms-health__next">
					<strong><?php esc_html_e( 'What to do first:', 'woocommerce-square-multi-store' ); ?></strong>
					<?php echo esc_html( $report['next'] ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Run the live check for a store and send the redrawn panel back.
	 *
	 * @return void
	 */
	public static function ajax_run() {
		if ( ! check_ajax_referer( WQMS_Accounts_Admin::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		if ( ! current_user_can( WQMS_Admin::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to check store connections.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$store_id = isset( $_POST['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_POST['store'] ) ) : '';
		$store    = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			wp_send_json_error( array( 'message' => __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) ), 404 );
		}

		wp_send_json_success( array( 'html' => self::render_panel( $store, true ) ) );
	}
}
