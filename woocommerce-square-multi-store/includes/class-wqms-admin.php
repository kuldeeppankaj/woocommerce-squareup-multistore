<?php
/**
 * Admin configuration interface.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders and processes the plugin's administration screens.
 *
 * Everything lives inside WooCommerce > Settings > Payments > Square
 * Multi-Store. Store fields are part of WooCommerce's own settings form, so
 * they save with it; actions that leave the page (connect, disconnect, test,
 * delete) are nonce-protected links.
 */
class WQMS_Admin {

	/** Capability required to configure the plugin. */
	const CAPABILITY = 'manage_woocommerce';

	/** Tailwind's browser script, pinned to one version so the screens cannot change under us (filter: wqms_tailwind_script_url). */
	const TAILWIND_SCRIPT = 'https://cdn.tailwindcss.com/3.4.17';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_wqms_delete_store', array( __CLASS__, 'handle_delete_store' ) );
		add_action( 'admin_post_wqms_test_connection', array( __CLASS__, 'handle_test_connection' ) );
		add_action( 'admin_post_wqms_refresh_locations', array( __CLASS__, 'handle_refresh_locations' ) );
		add_action( 'admin_post_wqms_migrate_availability', array( __CLASS__, 'handle_migrate_availability' ) );
		add_action( 'admin_post_wqms_reindex_prices', array( __CLASS__, 'handle_reindex_prices' ) );
		add_action( 'admin_post_wqms_clear_postcodes', array( __CLASS__, 'handle_clear_postcodes' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . WQMS::GATEWAY_ID, array( __CLASS__, 'maybe_import_postcodes' ), 6 );
		add_action( 'woocommerce_update_options_payment_gateways_' . WQMS::GATEWAY_ID, array( __CLASS__, 'save_stores_from_request' ), 5 );
		add_action( 'admin_notices', array( __CLASS__, 'render_notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . WQMS_PLUGIN_BASENAME, array( __CLASS__, 'add_settings_link' ) );
	}

	/**
	 * URL of the plugin settings screen.
	 *
	 * @param string $store_id Optional store to scroll to.
	 * @return string
	 */
	public static function settings_url( $store_id = '' ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . WQMS::GATEWAY_ID );

		return '' === $store_id ? $url : $url . '#wqms-store-' . rawurlencode( $store_id );
	}

	/**
	 * Add a settings link to the plugins list.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public static function add_settings_link( $links ) {
		$link = '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'woocommerce-square-multi-store' ) . '</a>';
		array_unshift( $links, $link );

		return $links;
	}

	/**
	 * The version to put on one of the plugin's admin stylesheets or scripts.
	 *
	 * The plugin version only changes on a release, so a file changed in between (or a deploy that keeps the version) would be
	 * served from the browser's or the host's cache, and the screen would show new markup with old styles. The file's own
	 * modification time changes with every deploy.
	 *
	 * @param string $relative_path Path inside the plugin, for example assets/css/admin-settings.css.
	 * @return string
	 */
	private static function asset_version( $relative_path ) {
		$time = @filemtime( WQMS_PLUGIN_DIR . $relative_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file only means no suffix.

		return $time ? WQMS_VERSION . '.' . (int) $time : WQMS_VERSION;
	}

	/**
	 * Enqueue admin styles on the plugin settings screen.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only checks of the current screen.
		$get = wp_unslash( $_GET );

		$on_settings = 'woocommerce_page_wc-settings' === $hook_suffix
			&& WQMS::GATEWAY_ID === ( isset( $get['section'] ) ? sanitize_key( $get['section'] ) : '' );

		// The products list uses the same stylesheet for the availability column.
		$on_products = 'edit.php' === $hook_suffix
			&& 'product' === ( isset( $get['post_type'] ) ? sanitize_key( $get['post_type'] ) : '' );

		// The store owner's own screen, which reuses the opening-hours section.
		$on_store_products = 'toplevel_page_' . WQMS_Store_Admin::PAGE === $hook_suffix;

		if ( ! $on_settings && ! $on_products && ! $on_store_products ) {
			return;
		}

		wp_enqueue_style( 'wqms-admin', WQMS_PLUGIN_URL . 'assets/css/admin.css', array(), self::asset_version( 'assets/css/admin.css' ) );

		if ( $on_store_products ) {
			// Opening-hours section styling and its collapse/copy/split-shift behaviour.
			wp_enqueue_style( 'wqms-admin-settings', WQMS_PLUGIN_URL . 'assets/css/admin-settings.css', array( 'wqms-admin' ), self::asset_version( 'assets/css/admin-settings.css' ) );
			wp_enqueue_script( 'wqms-admin-store-cards', WQMS_PLUGIN_URL . 'assets/js/admin-store-cards.js', array(), self::asset_version( 'assets/js/admin-store-cards.js' ), true );
		}

		if ( ! $on_settings ) {
			return;
		}

		// The store image picker uses the standard media library.
		wp_enqueue_media();
		wp_enqueue_script( 'wqms-admin-stores', WQMS_PLUGIN_URL . 'assets/js/admin-stores.js', array(), self::asset_version( 'assets/js/admin-stores.js' ), true );

		// Settings screen layout: tabs, copy buttons, secret reveal.
		wp_enqueue_style( 'wqms-admin-settings', WQMS_PLUGIN_URL . 'assets/css/admin-settings.css', array( 'wqms-admin' ), self::asset_version( 'assets/css/admin-settings.css' ) );
		wp_enqueue_script( 'wqms-admin-settings', WQMS_PLUGIN_URL . 'assets/js/admin-settings.js', array(), self::asset_version( 'assets/js/admin-settings.js' ), true );

		// The settings screens are styled with Tailwind, scoped to .wqms-ui: the hand-written rules are in admin-ui.css and the
		// utility classes are written in the browser by Tailwind's script (see enqueue_tailwind()).
		wp_enqueue_style( 'wqms-admin-ui', WQMS_PLUGIN_URL . 'assets/css/admin-ui.css', array( 'wqms-admin-settings' ), self::asset_version( 'assets/css/admin-ui.css' ) );
		self::enqueue_tailwind();
		wp_enqueue_script( 'wqms-admin-stores-view', WQMS_PLUGIN_URL . 'assets/js/admin-stores-view.js', array(), self::asset_version( 'assets/js/admin-stores-view.js' ), true );

		if ( WQMS_Payment_Log::current_user_can_view() ) {
			wp_enqueue_script( 'wqms-admin-payment-logs', WQMS_PLUGIN_URL . 'assets/js/admin-payment-logs.js', array(), self::asset_version( 'assets/js/admin-payment-logs.js' ), true );
		}

		// Store card accordion: card/section collapse, opening-hours helpers, unsaved-changes indicator.
		wp_enqueue_script( 'wqms-admin-store-cards', WQMS_PLUGIN_URL . 'assets/js/admin-store-cards.js', array(), self::asset_version( 'assets/js/admin-store-cards.js' ), true );
	}

	/**
	 * Load the small script that brings in Tailwind's browser script for the settings screen.
	 *
	 * Only the plugin's own settings screen gets it (this is called from there and nowhere else). WordPress does not print Tailwind's
	 * script itself: a script tag it printed would hold back the page's "DOM ready" event until the download finished, and the
	 * page's own scripts wait for that event, so a slow or blocked CDN would freeze the whole screen. assets/js/admin-ui-tailwind.js
	 * adds it as an async script instead, configures it, reveals the page when its styles are in, and says so on the screen if the
	 * script cannot be loaded.
	 *
	 * @return void
	 */
	private static function enqueue_tailwind() {
		/**
		 * Filter the address of Tailwind's browser script, for example to serve a copy of it from this site instead.
		 *
		 * @param string $url Script address.
		 */
		$url = (string) apply_filters( 'wqms_tailwind_script_url', self::TAILWIND_SCRIPT );

		// In the head, not deferred: it is tiny and local, and starting the download straight away is the point.
		wp_enqueue_script( 'wqms-admin-ui-tailwind', WQMS_PLUGIN_URL . 'assets/js/admin-ui-tailwind.js', array(), self::asset_version( 'assets/js/admin-ui-tailwind.js' ), false );

		wp_add_inline_script(
			'wqms-admin-ui-tailwind',
			'window.wqmsTailwind = ' . wp_json_encode(
				array(
					'src'  => esc_url_raw( $url ),
					'i18n' => array(
						'unavailable' => __( 'The styling for this screen could not be loaded from cdn.tailwindcss.com, so it looks plain. Everything still works. Check that your network, firewall or browser is not blocking that address.', 'woocommerce-square-multi-store' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/* ---------------------------------------------------------------------
	 * Notices
	 * ------------------------------------------------------------------ */

	/**
	 * Queue a one-time notice for an administrator.
	 *
	 * @param string   $type    Notice type: success, warning or error.
	 * @param string   $message Message text.
	 * @param int|null $user_id Recipient, defaults to the current user.
	 * @return void
	 */
	public static function queue_notice( $type, $message, $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;

		if ( $user_id <= 0 ) {
			return;
		}

		$queued = get_transient( 'wqms_notices_' . $user_id );
		$queued = is_array( $queued ) ? $queued : array();

		$queued[] = array(
			'type'    => in_array( $type, array( 'success', 'warning', 'error' ), true ) ? $type : 'info',
			'message' => wp_kses_post( $message ),
		);

		set_transient( 'wqms_notices_' . $user_id, $queued, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Print queued notices and standing configuration warnings.
	 *
	 * @return void
	 */
	public static function render_notices() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		self::render_queued_notices();

		if ( ! self::on_relevant_screen() ) {
			return;
		}

		foreach ( self::get_configuration_warnings() as $warning ) {
			printf(
				'<div class="notice notice-%1$s"><p><strong>%2$s</strong> %3$s</p></div>',
				esc_attr( $warning['type'] ),
				esc_html__( 'Square Multi-Store:', 'woocommerce-square-multi-store' ),
				wp_kses_post( $warning['message'] )
			);
		}
	}

	/**
	 * Print and clear the queued one-time notices.
	 *
	 * @return void
	 */
	private static function render_queued_notices() {
		$user_id = get_current_user_id();
		$queued  = get_transient( 'wqms_notices_' . $user_id );

		if ( ! is_array( $queued ) || empty( $queued ) ) {
			return;
		}

		delete_transient( 'wqms_notices_' . $user_id );

		foreach ( $queued as $notice ) {
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $notice['type'] ),
				wp_kses_post( $notice['message'] )
			);
		}
	}

	/**
	 * Whether standing configuration warnings belong on the current screen.
	 *
	 * Limiting them to the settings and plugins screens keeps them from
	 * repeating across the whole admin.
	 *
	 * @return bool
	 */
	private static function on_relevant_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		return in_array( $screen->id, array( 'woocommerce_page_wc-settings', 'plugins' ), true );
	}

	/**
	 * Collect the standing configuration warnings.
	 *
	 * @return array
	 */
	private static function get_configuration_warnings() {
		$warnings = array();

		if ( ! WQMS::encryption_available() ) {
			$warnings[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'Square credentials cannot be stored until you define the WQMS_ENCRYPTION_KEY constant in wp-config.php with at least 32 characters.', 'woocommerce-square-multi-store' ),
			);
		}

		if ( 'yes' !== WQMS::get_setting( 'enabled', 'no' ) ) {
			return $warnings;
		}

		if ( ! WQMS_Account::any_credentials() ) {
			$warnings[] = array(
				'type'    => 'warning',
				'message' => sprintf(
					/* translators: %s: environment name. */
					esc_html__( 'The Square application ID and secret for the %s environment are not configured, so no payments can be taken.', 'woocommerce-square-multi-store' ),
					esc_html( WQMS::get_environment() )
				),
			);
		}

		if ( array() === WQMS_Account::webhook_keys() ) {
			$warnings[] = array(
				'type'    => 'warning',
				'message' => sprintf(
					/* translators: %s: environment name. */
					esc_html__( 'No webhook signature key is configured for the %s environment, so Square webhooks will be rejected.', 'woocommerce-square-multi-store' ),
					esc_html( WQMS::get_environment() )
				),
			);
		}

		$needs_attention = array();
		$destinations    = array();

		foreach ( WQMS_Store::get_enabled_stores() as $store ) {
			if ( ! WQMS_Store::is_connected( $store ) ) {
				$needs_attention[] = $store['name'];
				continue;
			}

			$connection = WQMS_Store::get_connection( $store );

			$destinations[ $connection['merchant_id'] . '|' . $connection['location_id'] ][] = $store['name'];
		}

		/*
		 * Two stores pointing at the same Square account and location is almost
		 * always an accident: the browser still held the previous seller's
		 * session, so connecting the second store silently re-authorized the
		 * first seller. It looks like success, and only shows up later as
		 * takings landing in the wrong account.
		 */
		foreach ( $destinations as $shared ) {
			if ( count( $shared ) < 2 ) {
				continue;
			}

			$warnings[] = array(
				'type'    => 'error',
				'message' => sprintf(
					/* translators: %s: comma-separated store names. */
					esc_html__( 'These pickup stores are connected to the same Square account and location, so their payments will all go to one seller: %s. If that is not intended, disconnect one and reconnect it in a separate browser profile after launching the correct seller account.', 'woocommerce-square-multi-store' ),
					esc_html( implode( ', ', $shared ) )
				),
			);
		}

		if ( ! empty( $needs_attention ) ) {
			$warnings[] = array(
				'type'    => 'warning',
				'message' => sprintf(
					/* translators: %s: comma-separated store names. */
					esc_html__( 'These pickup stores are enabled but cannot take payments yet: %s.', 'woocommerce-square-multi-store' ),
					esc_html( implode( ', ', $needs_attention ) )
				),
			);
		}

		if ( WQMS_Order_Sync::is_enabled() ) {
			$lacking = array();

			foreach ( WQMS_Store::get_enabled_stores() as $store ) {
				if ( ! WQMS_Store::is_connected( $store ) ) {
					continue;
				}

				$missing = WQMS_Order_Sync::missing_scopes( $store );

				if ( is_array( $missing ) && $missing ) {
					$lacking[] = $store['name'] . ' (' . implode( ', ', $missing ) . ')';
				}
			}

			if ( $lacking ) {
				$warnings[] = array(
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %s: store names with the missing Square permissions. */
						esc_html__( 'Square order sync is on, but these stores have not granted the permissions it needs, so their orders will not reach Square: %s. Open each store on the Pickup Stores tab and use Reconnect.', 'woocommerce-square-multi-store' ),
						esc_html( implode( '; ', $lacking ) )
					),
				);
			}
		}

		if ( 'production' === WQMS::get_environment() && ! is_ssl() ) {
			$warnings[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'The production environment is selected but this site is not served over HTTPS. The Square Web Payments SDK requires a secure context and will not load.', 'woocommerce-square-multi-store' ),
			);
		}

		return $warnings;
	}

	/* ---------------------------------------------------------------------
	 * Field rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Render a write-only secret field.
	 *
	 * The stored ciphertext is never echoed; the field shows only whether a
	 * value is saved.
	 *
	 * @param WC_Payment_Gateway $gateway Gateway instance.
	 * @param string             $key     Field key.
	 * @param array              $data    Field definition.
	 * @return string
	 */
	public static function render_secret_field( $gateway, $key, array $data ) {
		$field_key  = $gateway->get_field_key( $key );
		$stored     = (string) $gateway->get_option( $key, '' );
		$has_value  = '' !== $stored;
		$constants  = array(
			'sandbox_app_secret'    => 'WQMS_SANDBOX_APP_SECRET',
			'production_app_secret' => 'WQMS_PRODUCTION_APP_SECRET',
			'webhook_signature_key' => 'WQMS_WEBHOOK_SIGNATURE_KEY',
			'webhook_signature_key_sandbox'    => 'WQMS_SANDBOX_WEBHOOK_SIGNATURE_KEY',
			'webhook_signature_key_production' => 'WQMS_PRODUCTION_WEBHOOK_SIGNATURE_KEY',
		);
		$constant   = isset( $constants[ $key ] ) ? $constants[ $key ] : '';
		$overridden = '' !== $constant && defined( $constant ) && '' !== (string) constant( $constant );

		ob_start();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?></label>
				<?php echo $gateway->get_tooltip_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes this. ?>
			</th>
			<td class="forminp">
				<fieldset>
					<?php if ( $overridden ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: PHP constant name. */
								esc_html__( 'Defined in wp-config.php as %s. The database value is ignored.', 'woocommerce-square-multi-store' ),
								'<code>' . esc_html( $constant ) . '</code>'
							);
							?>
						</p>
					<?php else : ?>
						<span class="wqms-secret">
							<input
								class="input-text regular-input"
								type="password"
								name="<?php echo esc_attr( $field_key ); ?>"
								id="<?php echo esc_attr( $field_key ); ?>"
								value=""
								autocomplete="new-password"
								placeholder="<?php echo $has_value ? esc_attr__( 'A value is saved — leave blank to keep it', 'woocommerce-square-multi-store' ) : esc_attr__( 'Not set', 'woocommerce-square-multi-store' ); ?>"
							/>
							<?php
							/*
							 * Reveals only what has just been typed. The stored secret is
							 * never rendered into the page, so there is nothing here to
							 * expose until the administrator types a new value.
							 */
							?>
							<button type="button" class="button wqms-secret__toggle"
								data-wqms-reveal="<?php echo esc_attr( $field_key ); ?>"
								aria-pressed="false"
								data-label-show="<?php esc_attr_e( 'Show', 'woocommerce-square-multi-store' ); ?>"
								data-label-hide="<?php esc_attr_e( 'Hide', 'woocommerce-square-multi-store' ); ?>">
								<?php esc_html_e( 'Show', 'woocommerce-square-multi-store' ); ?>
							</button>
						</span>
						<p class="description">
							<?php echo wp_kses_post( isset( $data['description'] ) ? $data['description'] : '' ); ?>
							<?php if ( '' !== $constant ) : ?>
								<br />
								<?php
								printf(
									/* translators: %s: PHP constant name. */
									esc_html__( 'For stronger protection, define %s in wp-config.php instead.', 'woocommerce-square-multi-store' ),
									'<code>' . esc_html( $constant ) . '</code>'
								);
								?>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</fieldset>
			</td>
		</tr>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Settings screen
	 * ------------------------------------------------------------------ */

	/**
	 * The tabs on the settings screen.
	 *
	 * @return array Tab ID => label.
	 */
	private static function get_settings_tabs() {
		$tabs = array(
			'general'       => __( 'General Settings', 'woocommerce-square-multi-store' ),
			'accounts'      => __( 'Square Accounts', 'woocommerce-square-multi-store' ),
			'stores'        => __( 'Pickup Stores', 'woocommerce-square-multi-store' ),
			'price-index'   => __( 'Price Index', 'woocommerce-square-multi-store' ),
			'locator'       => __( 'Postcode & Store Locator', 'woocommerce-square-multi-store' ),
			'notifications' => __( 'Notifications', 'woocommerce-square-multi-store' ),
			'consent'       => __( 'Customer Consent', 'woocommerce-square-multi-store' ),
			'shortcodes'    => __( 'Shortcodes', 'woocommerce-square-multi-store' ),
			'advanced'      => __( 'Advanced', 'woocommerce-square-multi-store' ),
		);

		// Payment Logs is for administrators only; it is not offered to anyone else.
		if ( WQMS_Payment_Log::current_user_can_view() ) {
			$tabs['payment-logs'] = __( 'Logs', 'woocommerce-square-multi-store' );
		}

		return $tabs;
	}

	/**
	 * Render the whole settings screen.
	 *
	 * The tabs are panels within one form, so a single Save writes every field
	 * exactly as WooCommerce did before.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	public static function render_settings_page( $gateway ) {
		$tabs = self::get_settings_tabs();

		?>
		<div class="wqms-settings wqms-ui" data-tw-pending>
			<div class="wqms-tw tw-mb-5 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-4">
				<div>
					<h2 class="tw-text-2xl tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Square Multi-Store', 'woocommerce-square-multi-store' ); ?></h2>
					<p class="tw-mt-1 tw-text-sm tw-text-ink-500">
						<?php esc_html_e( 'Manage the global settings for WooCommerce Square Multi-Store.', 'woocommerce-square-multi-store' ); ?>
					</p>
				</div>
				<?php echo self::render_status_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>

			<?php echo self::render_environment_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>

			<nav class="wqms-tw tw-mb-6 tw-flex tw-gap-1 tw-overflow-x-auto tw-border-b tw-border-ink-200" role="tablist" aria-label="<?php esc_attr_e( 'Square Multi-Store settings', 'woocommerce-square-multi-store' ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $id => $label ) : ?>
					<a href="#<?php echo esc_attr( $id ); ?>"
						class="<?php echo $first ? 'nav-tab-active ' : ''; ?>tw--mb-px tw-whitespace-nowrap tw-border-0 tw-border-b-2 tw-border-transparent tw-px-3.5 tw-py-3 tw-text-sm tw-font-medium tw-text-ink-700 tw-no-underline hover:tw-text-ink-900 aria-selected:tw-border-brand-500 aria-selected:tw-text-brand-600 focus:tw-shadow-none"
						id="wqms-tab-<?php echo esc_attr( $id ); ?>"
						role="tab"
						aria-controls="wqms-panel-<?php echo esc_attr( $id ); ?>"
						aria-selected="<?php echo $first ? 'true' : 'false'; ?>"
						tabindex="<?php echo $first ? '0' : '-1'; ?>"
						data-wqms-tab="<?php echo esc_attr( $id ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</nav>

			<div class="wqms-settings__body">
				<div class="wqms-settings__main">
					<?php
					$first = true;

					foreach ( array_keys( $tabs ) as $id ) {
						printf(
							'<div class="wqms-panel" id="wqms-panel-%1$s" role="tabpanel" aria-labelledby="wqms-tab-%1$s" %2$s>',
							esc_attr( $id ),
							$first ? '' : 'hidden'
						);

						call_user_func( array( __CLASS__, 'render_tab_' . str_replace( '-', '_', $id ) ), $gateway );

						echo '</div>';

						$first = false;
					}
					?>
				</div>
			</div>

			<?php echo self::render_help_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
		</div>
		<?php
	}

	/**
	 * Open a settings card.
	 *
	 * @param string $title       Card heading.
	 * @param string $description Short explanation, optional.
	 * @return void
	 */
	private static function open_card( $title, $description = '' ) {
		echo WQMS_UI::card_open( $title, $description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Close a settings card.
	 *
	 * @return void
	 */
	private static function close_card() {
		echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.
	}

	/**
	 * General Settings tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_general( $gateway ) {
		self::open_card(
			__( 'Checkout', 'woocommerce-square-multi-store' ),
			__( 'How this payment method appears to customers at checkout.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( 'enabled', 'title', 'description' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes its own fields.
		self::close_card();

		self::open_card(
			__( 'Environment', 'woocommerce-square-multi-store' ),
			__( 'Choose the Square environment to use for all stores.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( 'environment' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Square applications', 'woocommerce-square-multi-store' ),
			__( 'Each Square business has its own application, with its own credentials and webhook key.', 'woocommerce-square-multi-store' )
		);
		printf(
			'<p>%s <a href="#accounts" data-wqms-tab-link="accounts">%s</a></p>',
			esc_html__( 'They are added and edited on the Square Accounts tab, together with the redirect URL, webhook URL and events to set in Square. The Environment above decides whether Sandbox or Production credentials are used.', 'woocommerce-square-multi-store' ),
			esc_html__( 'Open Square Accounts', 'woocommerce-square-multi-store' )
		);
		self::close_card();

		self::render_environments_card();

		self::open_card(
			__( 'Logging', 'woocommerce-square-multi-store' ),
			__( 'Enable logging for debugging and support.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Sync_Log::SETTING, WQMS_Sync_Log::SETTING_DAYS, 'logging' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="description">' . esc_html__( 'Payments, orders and customers are reviewed on the Logs tab. The WooCommerce log file below is a fallback for debugging.', 'woocommerce-square-multi-store' ) . '</p>';
		self::close_card();

		self::open_card(
			__( 'Test mode', 'woocommerce-square-multi-store' ),
			__( 'Keep every store open while testing orders. Leave this off on a live shop.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Test_Mode::SETTING ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Online ordering cut-off', 'woocommerce-square-multi-store' ),
			__( 'Online ordering stops a little before a store closes. Opening hours themselves are set on each store (from Square, or by hand).', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Hours::SETTING_CUTOFF ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Business details', 'woocommerce-square-multi-store' ),
			__( 'Shown on catering invoices when a store has no ABN of its own.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Catering::SETTING_ABN ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Catering order limits', 'woocommerce-square-multi-store' ),
			__( 'Control how many catering requests the form accepts. Use test mode while you test, so you are not blocked.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Catering::SETTING_TEST, WQMS_Catering::SETTING_MAX_VISITOR, WQMS_Catering::SETTING_MAX_CUSTOMER, WQMS_Catering::SETTING_MAX_DAY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Catering deposit', 'woocommerce-square-multi-store' ),
			__( 'The upfront deposit filled in when a catering order under the 25% threshold is approved.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Catering::SETTING_DEFAULT_DEPOSIT ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Catering prepay flow', 'woocommerce-square-multi-store' ),
			__( 'Skip administrator approval: the customer picks a store and pays the upfront amount on the spot. Off keeps the original approval journey.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Catering_Prepay::SETTING, WQMS_Catering_Prepay::SETTING_REMINDER, WQMS_Catering_Prepay::SETTING_CANCEL, WQMS_Catering_Prepay::SETTING_SETTLE_READY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();

		self::open_card(
			__( 'Square order sync', 'woocommerce-square-multi-store' ),
			__( 'Send paid orders to Square and bring status changes back. Off by default.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( WQMS_Order_Sync::SETTING, WQMS_Order_Sync::SETTING_LINK,WQMS_Order_Sync::SETTING_POLL, WQMS_Square_Customers::SETTING, WQMS_Square_Invoice::SETTING ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();
	}

	/**
	 * Square Accounts tab: one card per Square business, each with its own application.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_accounts( $gateway ) {
		echo WQMS_Accounts_Admin::render_tab(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Pickup Stores tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_stores( $gateway ) {
		// The panel renders its own cards; wrapping it would nest tables.
		echo self::render_stores_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Price Index tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_price_index( $gateway ) {
		echo self::render_price_index_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Postcode & Store Locator tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_locator( $gateway ) {
		echo self::render_locator_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Notifications tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_notifications( $gateway ) {
		self::open_card(
			__( 'Store notifications', 'woocommerce-square-multi-store' ),
			__( 'Sent to the store that has to fulfil the order: its notification address, and the store owners assigned to it. WooCommerce\'s own customer emails are unaffected.', 'woocommerce-square-multi-store' )
		);
		echo $gateway->render_fields( array( 'notify_new_order', 'notify_status_change', 'notify_refund' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		self::close_card();
	}

	/**
	 * Customer Consent tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_consent( $gateway ) {
		self::open_card(
			__( 'Marketing consent', 'woocommerce-square-multi-store' ),
			__( 'Choose where the "Keep me updated with Offers & Promotions!" checkbox is shown. It only records the customer\'s choice; nothing in this plugin sends marketing or subscribes anyone.', 'woocommerce-square-multi-store' )
		);

		$keys = array_map( array( 'WQMS_Auth', 'consent_setting_key' ), array_keys( WQMS_Auth::get_consent_locations() ) );

		echo $gateway->render_fields( $keys ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		self::close_card();
	}

	/**
	 * Every shortcode this plugin registers, for the Shortcodes tab.
	 *
	 * The single list the tab renders from: adding a shortcode to the plugin
	 * means adding one entry here. Entries whose tag WordPress does not know are
	 * flagged on the screen, so the list cannot quietly drift from the code.
	 *
	 * @return array List of array( tag, description, example ).
	 */
	public static function get_shortcode_reference() {
		$shortcodes = array(
			array(
				'tag'         => 'wqms_store_selector',
				'description' => __( 'A button showing the chosen pickup store. Clicking it opens the store chooser. Place it in a header or any page.', 'woocommerce-square-multi-store' ),
				'example'     => '[wqms_store_selector label="Pickup from"]',
			),
			array(
				'tag'         => 'wqms_delivery_switch',
				'description' => __( 'The Pickup / Delivery switch. Also available as the "Delivery mode switch" block for block-theme headers.', 'woocommerce-square-multi-store' ),
				'example'     => '[wqms_delivery_switch pickup="Pickup" delivery="Delivery"]',
			),
			array(
				'tag'         => 'wqms_store_hours',
				'description' => __( 'A store\'s opening hours for the week, with whether it is open now. Defaults to the customer\'s chosen store; pass a store ID to show a specific one.', 'woocommerce-square-multi-store' ),
				'example'     => '[wqms_store_hours store="bankstown-store"]',
			),
			array(
				'tag'         => 'wqms_store_locator',
				'description' => __( 'A postcode search that lists the nearest stores. Needs the postcode dataset imported on the Postcode & Store Locator tab. Optionally limit the number of results.', 'woocommerce-square-multi-store' ),
				'example'     => '[wqms_store_locator limit="3"]',
			),
			array(
				'tag'         => 'wqms_login',
				'description' => __( 'The customer sign-in and sign-up form: an emailed code, with a "Login with password" option. It already replaces the logged-out My Account screen; use this to place it on another page.', 'woocommerce-square-multi-store' ),
				'example'     => '[wqms_login]',
			),
		);

		/**
		 * Filter the shortcode reference shown in the admin.
		 *
		 * @param array $shortcodes List of array( tag, description, example ).
		 */
		return (array) apply_filters( 'wqms_shortcode_reference', $shortcodes );
	}

	/**
	 * Shortcodes tab: a read-only reference.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_shortcodes( $gateway ) {
		unset( $gateway );

		self::open_card(
			__( 'Shortcodes', 'woocommerce-square-multi-store' ),
			__( 'Paste these into any page, post or Shortcode block. Nothing on this tab needs saving.', 'woocommerce-square-multi-store' )
		);
		?>
		<table class="widefat wqms-shortcodes">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Shortcode', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'What it does', 'woocommerce-square-multi-store' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Example', 'woocommerce-square-multi-store' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( self::get_shortcode_reference() as $row ) : ?>
					<tr>
						<td>
							<code class="tw-whitespace-nowrap tw-rounded tw-bg-ink-100 tw-px-1.5 tw-py-0.5 tw-text-[13px]">[<?php echo esc_html( $row['tag'] ); ?>]</code>
							<?php if ( ! shortcode_exists( $row['tag'] ) ) : ?>
								<br /><span class="tw-text-xs tw-text-amber-700"><?php esc_html_e( 'Not registered on this site.', 'woocommerce-square-multi-store' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $row['description'] ); ?></td>
						<td><code class="tw-rounded tw-bg-ink-100 tw-px-1.5 tw-py-0.5 tw-text-[13px]"><?php echo esc_html( $row['example'] ); ?></code></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::close_card();
	}

	/**
	 * Payment Logs tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_payment_logs( $gateway ) {
		unset( $gateway );

		WQMS_Payment_Log::render_tab();
	}

	/**
	 * Advanced tab.
	 *
	 * @param WQMS_Gateway $gateway Gateway being configured.
	 * @return void
	 */
	private static function render_tab_advanced( $gateway ) {
		$migration = self::render_migration_panel();

		if ( '' !== $migration ) {
			echo $migration; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		} else {
			self::open_card(
				__( 'Advanced', 'woocommerce-square-multi-store' ),
				__( 'Nothing needs attention here at the moment.', 'woocommerce-square-multi-store' )
			);
			echo '<p class="tw-text-sm tw-text-ink-500">' . esc_html__( 'The category migration tool appears here while any store still has a legacy product category mapped.', 'woocommerce-square-multi-store' ) . '</p>';
			self::close_card();
		}
	}

	/**
	 * The status chips at the top right of the page: the environment in use, encryption, and the Square accounts.
	 * They replace the old right-hand sidebar, so every tab gets the full width.
	 *
	 * @return string Escaped markup.
	 */
	private static function render_status_chips() {
		$environment = WQMS::get_environment();
		$accounts    = count( WQMS_Account::get_accounts() );

		$html  = '<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">';
		$html .= WQMS_UI::pill( 'production' === $environment ? 'ok' : 'warn', 'production' === $environment ? __( 'Production mode', 'woocommerce-square-multi-store' ) : __( 'Sandbox mode', 'woocommerce-square-multi-store' ) );
		$html .= WQMS_UI::pill( WQMS::encryption_available() ? 'ok' : 'error', WQMS::encryption_available() ? __( 'Encryption on', 'woocommerce-square-multi-store' ) : __( 'Encryption missing', 'woocommerce-square-multi-store' ) );
		$html .= WQMS_UI::pill(
			$accounts > 0 && WQMS_Account::any_credentials() ? 'ok' : 'warn',
			/* translators: %d: number of Square accounts. */
			sprintf( _n( '%d Square account', '%d Square accounts', $accounts, 'woocommerce-square-multi-store' ), $accounts )
		);

		return $html . '</div>';
	}

	/**
	 * What is still missing for Production, in plain sentences: an account without complete production credentials or a webhook key,
	 * and an enabled store that is not connected in Production. Empty when everything is in place.
	 *
	 * @return array List of sentences.
	 */
	public static function production_gaps() {
		$gaps = array();

		foreach ( WQMS_Account::get_accounts() as $account ) {
			$id = $account['id'];

			if ( 'complete' !== WQMS_Account::credential_state( $id, 'production' ) ) {
				/* translators: %s: Square account name. */
				$gaps[] = sprintf( __( 'The Square account "%s" has no complete Production application ID and secret.', 'woocommerce-square-multi-store' ), $account['name'] );
			} elseif ( '' === WQMS_Account::get_credentials( $id, 'production' )['webhook_key'] ) {
				/* translators: %s: Square account name. */
				$gaps[] = sprintf( __( 'The Square account "%s" has no Production webhook signature key.', 'woocommerce-square-multi-store' ), $account['name'] );
			}
		}

		foreach ( WQMS_Store::get_stores() as $store ) {
			if ( ! empty( $store['enabled'] ) && ! WQMS_Store::is_connected( $store, 'production' ) ) {
				/* translators: %s: store name. */
				$gaps[] = sprintf( __( 'The store "%s" is not connected in Production.', 'woocommerce-square-multi-store' ), $store['name'] );
			}
		}

		return $gaps;
	}

	/**
	 * The highlighted notice shown on every tab while the site is in Production, with what is still missing there.
	 *
	 * @return string Escaped markup, or an empty string in Sandbox.
	 */
	private static function render_environment_notice() {
		if ( 'production' !== WQMS::get_environment() ) {
			return '';
		}

		$gaps = self::production_gaps();
		$html = '<strong>' . esc_html__( 'You are on the Production environment.', 'woocommerce-square-multi-store' ) . '</strong> ' . esc_html__( 'Customers are paying real money through Square.', 'woocommerce-square-multi-store' );

		if ( empty( $gaps ) ) {
			$html .= ' ' . esc_html__( 'Every Square account and store has what it needs here.', 'woocommerce-square-multi-store' );

			return '<div class="tw-mb-5">' . WQMS_UI::notice( 'warning', $html ) . '</div>';
		}

		$html .= '<ul class="tw-mb-0 tw-mt-2 tw-list-disc tw-space-y-0.5 tw-pl-5">';

		foreach ( $gaps as $gap ) {
			$html .= '<li>' . esc_html( $gap ) . '</li>';
		}

		return '<div class="tw-mb-5">' . WQMS_UI::notice( 'danger', $html . '</ul>' ) . '</div>';
	}

	/**
	 * The help links and the version, at the foot of the page.
	 *
	 * @return string Escaped markup.
	 */
	private static function render_help_footer() {
		/**
		 * Filter the links shown in the settings help footer.
		 *
		 * @param array $links Label => URL.
		 */
		$links = (array) apply_filters(
			'wqms_help_links',
			array(
				__( 'Square Developer Dashboard', 'woocommerce-square-multi-store' ) => 'https://developer.squareup.com/apps',
				__( 'Square Web Payments documentation', 'woocommerce-square-multi-store' ) => 'https://developer.squareup.com/docs/web-payments/overview',
				__( 'Square OAuth documentation', 'woocommerce-square-multi-store' ) => 'https://developer.squareup.com/docs/oauth-api/overview',
			)
		);

		$html = '<div class="wqms-tw tw-mt-8 tw-flex tw-flex-wrap tw-items-center tw-gap-x-5 tw-gap-y-2 tw-border-t tw-border-ink-200 tw-pt-4 tw-text-xs tw-text-ink-500">';
		/* translators: %s: version number. */
		$html .= '<span>' . esc_html( sprintf( __( 'WooCommerce Square Multi-Store %s', 'woocommerce-square-multi-store' ), WQMS_VERSION ) ) . '</span>';

		foreach ( $links as $label => $url ) {
			$html .= '<a class="tw-text-brand-600 tw-no-underline hover:tw-underline" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'woocommerce-square-multi-store' ) . '</span></a>';
		}

		return $html . '</div>';
	}

	/**
	 * Both environments side by side: what is configured, and each store's connection.
	 *
	 * Display only. The inactive environment's secrets are never shown, just
	 * whether a value is stored.
	 *
	 * @return void
	 */
	private static function render_environments_card() {
		$active = WQMS::get_environment();
		$stores = WQMS_Store::get_stores();

		self::open_card(
			__( 'Sandbox and Production', 'woocommerce-square-multi-store' ),
			__( 'Both sets of credentials and store connections are kept at the same time. Only the environment selected above is used for payments, refunds and order sync.', 'woocommerce-square-multi-store' )
		);
		?>
		<table class="widefat wqms-status-table">
			<thead>
				<tr>
					<th></th>
					<?php foreach ( array( 'sandbox', 'production' ) as $environment ) : ?>
						<th>
							<?php echo esc_html( WQMS_Environment::label( $environment ) ); ?>
							<?php if ( $active === $environment ) : ?>
								<?php echo WQMS_UI::pill( 'ok', __( 'Active', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
							<?php endif; ?>
						</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Square accounts with credentials', 'woocommerce-square-multi-store' ); ?></th>
					<?php foreach ( array( 'sandbox', 'production' ) as $environment ) : ?>
						<td><?php self::render_badge( WQMS_Account::any_credentials( $environment ), __( 'Configured', 'woocommerce-square-multi-store' ), __( 'Not set', 'woocommerce-square-multi-store' ) ); ?></td>
					<?php endforeach; ?>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Webhook signature keys', 'woocommerce-square-multi-store' ); ?></th>
					<?php foreach ( array( 'sandbox', 'production' ) as $environment ) : ?>
						<td><?php self::render_badge( array() !== WQMS_Account::webhook_keys( $environment ), __( 'Configured', 'woocommerce-square-multi-store' ), __( 'Missing', 'woocommerce-square-multi-store' ) ); ?></td>
					<?php endforeach; ?>
				</tr>
				<?php foreach ( $stores as $store ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $store['name'] ); ?></th>
						<?php foreach ( array( 'sandbox', 'production' ) as $environment ) : ?>
							<?php $connection = WQMS_Store::get_connection( $store, $environment ); ?>
							<td>
								<?php self::render_badge( WQMS_Store::is_connected( $store, $environment ), __( 'Connected', 'woocommerce-square-multi-store' ), WQMS_Store::status_label( $connection['status'] ) ); ?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="tw-mb-0 tw-mt-3 tw-text-sm tw-text-ink-500">
			<?php esc_html_e( 'To connect or reconnect a store in the other environment, switch to it, save, then use that store\'s Connect button.', 'woocommerce-square-multi-store' ); ?>
		</p>
		<?php
		self::close_card();
	}

	/**
	 * Render a compact status badge.
	 *
	 * @param bool   $ok       Whether the thing is in order.
	 * @param string $good     Label when it is.
	 * @param string $bad      Label when it is not.
	 * @return void
	 */
	private static function render_badge( $ok, $good, $bad ) {
		echo WQMS_UI::pill( $ok ? 'ok' : 'neutral', $ok ? $good : $bad ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
	}

	/**
	 * Render the store management panel: a heading, a status strip, and a grid of store cards ending in the Add card.
	 *
	 * Choosing Edit on a card opens that store's editor in place of the list (see assets/js/admin-stores-view.js). The editors are
	 * hidden, never removed, so every store's fields still post with the one Save of the WooCommerce settings form.
	 *
	 * @return string
	 */
	public static function render_stores_panel() {
		$stores      = WQMS_Store::get_stores();
		$environment = WQMS::get_environment();
		$connected   = 0;

		foreach ( $stores as $store ) {
			if ( WQMS_Store::is_connected( $store, $environment ) ) {
				++$connected;
			}
		}


		ob_start();
		?>
		<div class="wqms-tw wqms-stores" data-wqms-stores>
			<div class="tw-mb-5 tw-flex tw-flex-wrap tw-items-end tw-justify-between tw-gap-4" data-wqms-list-only>
				<div>
					<h2 class="tw-text-xl tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Pickup stores', 'woocommerce-square-multi-store' ); ?></h2>
					<p class="tw-mt-1 tw-text-sm tw-text-ink-500"><?php esc_html_e( 'Each card is one store and its Square location. Choose a store to edit its details, hours and connection.', 'woocommerce-square-multi-store' ); ?></p>
				</div>
				<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>" data-wqms-store-add><?php echo WQMS_UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?> <?php esc_html_e( 'Add pickup store', 'woocommerce-square-multi-store' ); ?></button>
			</div>

			<div class="tw-mb-6 tw-flex tw-flex-wrap tw-items-center tw-gap-x-5 tw-gap-y-2 tw-rounded-xl tw-border tw-border-ink-200 tw-bg-white tw-px-4 tw-py-3 tw-text-sm" data-wqms-list-only>
				<span class="tw-text-ink-500">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of stores. */
							_n( '%d store', '%d stores', count( $stores ), 'woocommerce-square-multi-store' ),
							count( $stores )
						)
					);
					?>
					&middot;
					<b class="tw-font-medium tw-text-ink-900">
						<?php
						/* translators: %d: number of connected stores. */
						echo esc_html( sprintf( __( '%d connected', 'woocommerce-square-multi-store' ), $connected ) );
						?>
					</b>
				</span>
				<span class="tw-ml-auto tw-text-xs tw-text-ink-500">
					<?php
					printf(
						/* translators: %s: shortcode. */
						esc_html__( 'Put the store chooser in your header with %s.', 'woocommerce-square-multi-store' ),
						'<code class="tw-rounded tw-bg-ink-100 tw-px-1.5 tw-py-0.5">[wqms_store_selector]</code>'
					);
					?>
				</span>
			</div>

			<?php if ( empty( $stores ) ) : ?>
				<p class="tw-mb-5 tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-px-4 tw-py-3 tw-text-sm tw-text-amber-800" data-wqms-list-only>
					<?php esc_html_e( 'There is no pickup store yet. Add your first location to start offering local pickup.', 'woocommerce-square-multi-store' ); ?>
				</p>
			<?php endif; ?>

			<div class="tw-grid tw-grid-cols-1 tw-gap-5 md:tw-grid-cols-2 lg:tw-grid-cols-3 min-[1400px]:tw-grid-cols-4" data-wqms-grid data-wqms-list-only>
				<?php foreach ( $stores as $store ) : ?>
					<?php echo self::render_store_summary( $store, $environment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
				<?php endforeach; ?>

				<button type="button" class="tw-flex tw-min-h-[330px] tw-cursor-pointer tw-flex-col tw-items-center tw-justify-center tw-gap-2 tw-rounded-2xl tw-border-2 tw-border-dashed tw-border-ink-300 tw-bg-transparent tw-p-6 tw-text-center tw-text-ink-500 hover:tw-border-brand-500 hover:tw-bg-white" data-wqms-store-add>
					<span class="tw-flex tw-h-11 tw-w-11 tw-items-center tw-justify-center tw-rounded-full tw-bg-white tw-text-brand-500 tw-shadow-card"><?php echo WQMS_UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span>
					<span class="tw-text-sm tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Add a pickup store', 'woocommerce-square-multi-store' ); ?></span>
					<span class="tw-text-xs"><?php esc_html_e( 'A new location for local pickup', 'woocommerce-square-multi-store' ); ?></span>
				</button>
			</div>

			<?php foreach ( $stores as $store ) : ?>
				<?php echo self::render_store_editor( $store, $environment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			<?php endforeach; ?>

			<?php /* The editor for a new store: its fields post as wqms_new_store[...] with the one Save, as before. */ ?>
			<div id="wqms-add-store-fields" data-wqms-store-editor="__new" hidden>
				<button type="button" class="<?php echo esc_attr( WQMS_UI::LINK . ' tw-mb-4' ); ?>" data-wqms-store-back>
					<?php echo WQMS_UI::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
					<?php esc_html_e( 'Back to pickup stores', 'woocommerce-square-multi-store' ); ?>
				</button>
				<div class="tw-mb-6">
					<h2 class="tw-text-xl tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Add a pickup store', 'woocommerce-square-multi-store' ); ?></h2>
					<p class="tw-mt-1 tw-text-sm tw-text-ink-500"><?php esc_html_e( 'Save changes to create the store, then connect it to a Square account.', 'woocommerce-square-multi-store' ); ?></p>
				</div>
				<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-max-w-3xl tw-p-6">
					<div class="tw-grid tw-grid-cols-1 tw-gap-4 md:tw-grid-cols-2">
						<?php
						$new_fields = array(
							'name'     => array( __( 'Store name', 'woocommerce-square-multi-store' ), true ),
							'address'  => array( __( 'Street address', 'woocommerce-square-multi-store' ), true ),
							'city'     => array( __( 'City', 'woocommerce-square-multi-store' ), false ),
							'postcode' => array( __( 'Postcode', 'woocommerce-square-multi-store' ), false ),
						);
						foreach ( $new_fields as $key => $meta ) :
							?>
							<div class="<?php echo $meta[1] ? 'md:tw-col-span-2' : ''; ?>">
								<label class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>" for="wqms_new_store_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $meta[0] ); ?></label>
								<input type="text" id="wqms_new_store_<?php echo esc_attr( $key ); ?>" name="wqms_new_store[<?php echo esc_attr( $key ); ?>]" value="" class="<?php echo esc_attr( WQMS_UI::INPUT ); ?>" />
							</div>
						<?php endforeach; ?>
					</div>
					<div class="tw-mt-6 tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-border-t tw-border-ink-100 tw-pt-5">
						<?php /* Mirrors WooCommerce's own save button (name="save"), which is what WC_Admin_Settings checks for. */ ?>
						<button type="submit" name="save" value="<?php esc_attr_e( 'Save changes', 'woocommerce-square-multi-store' ); ?>" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>"><?php esc_html_e( 'Create store', 'woocommerce-square-multi-store' ); ?></button>
						<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" data-wqms-store-back><?php esc_html_e( 'Cancel', 'woocommerce-square-multi-store' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the legacy category migration tool.
	 *
	 * Only shown while at least one store still carries a legacy category
	 * mapping, so it disappears once the migration is done and forgotten.
	 *
	 * @return string
	 */
	private static function render_migration_panel() {
		$mapped = array_filter(
			WQMS_Store::get_stores(),
			static function ( $store ) {
				return (int) $store['category_id'] > 0;
			}
		);

		if ( empty( $mapped ) ) {
			return '';
		}

		ob_start();
		echo WQMS_UI::card_open( __( 'Convert category mapping to product availability', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		?>
		<div class="tw-space-y-3 tw-text-sm tw-text-ink-700">
			<p><?php esc_html_e( 'Stores used to be identified by a product category. Now customers choose their pickup store and each product records where it is sold. This tool reads each store\'s old category and marks the products in it as available at that store.', 'woocommerce-square-multi-store' ); ?></p>
			<p><?php esc_html_e( 'It only adds availability. It never removes availability, deletes products or changes product categories, and it is safe to run more than once. Reorganising products into your new shared categories remains a separate, manual step.', 'woocommerce-square-multi-store' ); ?></p>
			<p class="tw-flex tw-flex-wrap tw-gap-2 tw-pt-1">
				<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" href="<?php echo esc_url( self::migration_url( 'preview' ) ); ?>"><?php esc_html_e( 'Preview changes', 'woocommerce-square-multi-store' ); ?></a>
				<a class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>" href="<?php echo esc_url( self::migration_url( 'apply' ) ); ?>"><?php esc_html_e( 'Run migration', 'woocommerce-square-multi-store' ); ?></a>
			</p>
		</div>
		<?php
		echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.

		return ob_get_clean();
	}

	/**
	 * Render the price index tool.
	 *
	 * @return string
	 */
	private static function render_price_index_panel() {
		ob_start();
		echo WQMS_UI::card_open( __( 'Store price index', 'woocommerce-square-multi-store' ), __( 'Store prices are indexed so catalogue sorting and price filters show the right figures for the chosen store.', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		?>
		<div class="tw-space-y-4 tw-text-sm tw-text-ink-700">
			<p><?php esc_html_e( 'The index updates itself whenever a product or a store price is saved. Rebuild it after importing products, or after changing prices directly in the database.', 'woocommerce-square-multi-store' ); ?></p>
			<p>
				<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wqms_reindex_prices' ), admin_url( 'admin-post.php' ) ), 'wqms_reindex_prices' ) ); ?>"><?php esc_html_e( 'Rebuild price index', 'woocommerce-square-multi-store' ); ?></a>
			</p>
		</div>
		<?php
		echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.

		return ob_get_clean();
	}

	/**
	 * Build a nonce-protected migration URL.
	 *
	 * @param string $mode Either 'preview' or 'apply'.
	 * @return string
	 */
	private static function migration_url( $mode ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'wqms_migrate_availability',
					'mode'   => $mode,
				),
				admin_url( 'admin-post.php' )
			),
			'wqms_migrate_availability'
		);
	}

	/**
	 * Run the legacy category migration.
	 *
	 * @return void
	 */
	public static function handle_migrate_availability() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage pickup stores.', 'woocommerce-square-multi-store' ), 403 );
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'wqms_migrate_availability' ) ) {
			wp_die( esc_html__( 'This link has expired. Please reload the settings page and try again.', 'woocommerce-square-multi-store' ), 403 );
		}

		$mode    = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'preview';
		$dry_run = 'apply' !== $mode;

		WQMS_Availability::sync_terms();
		$report = WQMS_Availability::migrate_from_categories( $dry_run );

		$summary = sprintf(
			/* translators: 1: number scanned, 2: number changed, 3: number already correct. */
			__( '%1$d products scanned, %2$d to update, %3$d already correct.', 'woocommerce-square-multi-store' ),
			(int) $report['scanned'],
			(int) $report['updated'],
			(int) $report['skipped']
		);

		if ( $dry_run ) {
			self::queue_notice(
				'info',
				sprintf(
					/* translators: %s: migration summary. */
					__( 'Preview only, nothing was changed. %s', 'woocommerce-square-multi-store' ),
					$summary
				)
			);
		} else {
			WQMS::log( sprintf( 'Availability migration applied: %s', $summary ), 'info' );

			self::queue_notice(
				'success',
				sprintf(
					/* translators: %s: migration summary. */
					__( 'Migration complete. %s', 'woocommerce-square-multi-store' ),
					$summary
				)
			);
		}

		self::redirect_back();
	}

	/**
	 * A store's summary card in the grid: photo, name, where it is, its hours, its Square account, and the next thing to do.
	 *
	 * @param array  $store       Store record.
	 * @param string $environment Active environment.
	 * @return string
	 */
	private static function render_store_summary( array $store, $environment ) {
		$store_id     = $store['id'];
		$connection   = WQMS_Store::get_connection( $store, $environment );
		$pill_variant = self::pill_variant( $store, $connection );
		$pill_label   = empty( $store['enabled'] )
			? __( 'Disabled', 'woocommerce-square-multi-store' )
			: WQMS_Store::status_label( $connection['status'] );
		$account      = WQMS_Account::for_store( $store, $environment );
		$line         = self::location_line( $store );
		$connected    = WQMS_Store::STATUS_CONNECTED === $connection['status'];

		ob_start();
		?>
		<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-relative tw-flex tw-flex-col tw-overflow-hidden" id="wqms-store-card-<?php echo esc_attr( $store_id ); ?>">
			<div class="tw-relative tw-flex tw-h-36 tw-items-center tw-justify-center tw-bg-gradient-to-br tw-from-ink-100 tw-to-ink-200 tw-text-ink-300" data-wqms-thumb="<?php echo esc_attr( $store_id ); ?>">
				<?php if ( $store['image_id'] > 0 ) : ?>
					<?php echo wp_get_attachment_image( (int) $store['image_id'], 'medium', false, array( 'alt' => '' ) ); ?>
				<?php else : ?>
					<span class="dashicons dashicons-store" aria-hidden="true"></span>
				<?php endif; ?>
			</div>
			<div class="tw-absolute tw-right-3 tw-top-3" data-wqms-card-pill><?php echo WQMS_UI::pill( $pill_variant, $pill_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></div>
			<div class="tw-flex tw-flex-1 tw-flex-col tw-gap-3 tw-p-4">
				<div class="tw-min-w-0">
					<h3 class="tw-text-base tw-font-semibold tw-text-ink-900"><?php echo esc_html( $store['name'] ); ?></h3>
					<code class="tw-mt-1 tw-inline-block tw-rounded tw-bg-ink-100 tw-px-1.5 tw-py-0.5 tw-text-xs tw-text-ink-500"><?php echo esc_html( $store_id ); ?></code>
				</div>
				<ul class="tw-m-0 tw-space-y-1.5 tw-p-0 tw-text-sm tw-text-ink-700">
					<li class="tw-m-0 tw-flex tw-items-start tw-gap-2"><span class="tw-mt-0.5 tw-text-ink-500"><?php echo WQMS_UI::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span><span><?php echo esc_html( '' !== $line ? $line : __( 'No address yet', 'woocommerce-square-multi-store' ) ); ?></span></li>
					<li class="tw-m-0 tw-flex tw-items-start tw-gap-2"><span class="tw-mt-0.5 tw-text-ink-500"><?php echo WQMS_UI::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span><span class="tw-line-clamp-2" title="<?php echo esc_attr( WQMS_Store::format_hours_summary( $store ) ); ?>"><?php echo esc_html( WQMS_Store::format_hours_summary( $store ) ); ?></span></li>
					<li class="tw-m-0 tw-flex tw-items-start tw-gap-2"><span class="tw-mt-0.5 tw-text-ink-500"><?php echo WQMS_UI::icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span><span class="<?php echo '' === $account['account_id'] ? 'tw-text-amber-700' : ''; ?>"><?php echo esc_html( '' === $account['account_id'] ? __( 'No Square account chosen', 'woocommerce-square-multi-store' ) : $account['name'] ); ?></span></li>
				</ul>
				<div class="tw-mt-auto tw-flex tw-gap-2 tw-pt-2">
					<?php if ( ! $connected ) : ?>
						<a class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY . ' tw-flex-1' ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_connect_store', $store_id ) ); ?>">
							<?php echo esc_html( '' === $connection['merchant_id'] ? __( 'Connect to Square', 'woocommerce-square-multi-store' ) : __( 'Reconnect', 'woocommerce-square-multi-store' ) ); ?>
						</a>
					<?php endif; ?>
					<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ( $connected ? ' tw-flex-1' : '' ) ); ?>" data-wqms-store-edit="<?php echo esc_attr( $store_id ); ?>"><?php echo esc_html( $connected ? __( 'Edit store', 'woocommerce-square-multi-store' ) : __( 'Edit', 'woocommerce-square-multi-store' ) ); ?></button>
				</div>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * A store's editor: a Back link and heading, the store's own sections on the left, and its Square connection on the right.
	 * Hidden until the card's Edit is chosen, but always in the page so it posts with the one Save.
	 *
	 * @param array  $store       Store record.
	 * @param string $environment Active environment.
	 * @return string
	 */
	private static function render_store_editor( array $store, $environment ) {
		$store_id     = $store['id'];
		$connection   = WQMS_Store::get_connection( $store, $environment );
		$name         = 'wqms_store[' . $store_id . ']';
		$has_issue    = '' !== $connection['status_message'];
		$pill_variant = self::pill_variant( $store, $connection );
		$pill_label   = empty( $store['enabled'] )
			? __( 'Disabled', 'woocommerce-square-multi-store' )
			: WQMS_Store::status_label( $connection['status'] );

		ob_start();
		?>
		<div class="wqms-store" id="wqms-store-<?php echo esc_attr( $store_id ); ?>" data-wqms-store-editor="<?php echo esc_attr( $store_id ); ?>" hidden>
			<button type="button" class="<?php echo esc_attr( WQMS_UI::LINK . ' tw-mb-4' ); ?>" data-wqms-store-back>
				<?php echo WQMS_UI::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				<?php esc_html_e( 'Back to pickup stores', 'woocommerce-square-multi-store' ); ?>
			</button>
			<div class="tw-mb-6 tw-flex tw-flex-wrap tw-items-center tw-gap-3">
				<h2 class="tw-text-xl tw-font-semibold tw-text-ink-900"><?php echo esc_html( $store['name'] ); ?></h2>
				<code class="tw-rounded tw-bg-ink-100 tw-px-1.5 tw-py-0.5 tw-text-xs tw-text-ink-500"><?php echo esc_html( $store_id ); ?></code>
				<?php echo WQMS_UI::pill( $pill_variant, $pill_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>

			<?php if ( $has_issue ) : ?>
				<div class="tw-mb-5 tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-px-4 tw-py-3 tw-text-sm tw-text-amber-800"><?php echo esc_html( $connection['status_message'] ); ?></div>
			<?php endif; ?>

			<div class="tw-grid tw-grid-cols-1 tw-gap-6 xl:tw-grid-cols-3">
				<div class="tw-min-w-0 tw-space-y-6 xl:tw-col-span-2">
					<?php echo self::section_start( 'basic-' . $store_id, __( 'Basic information', 'woocommerce-square-multi-store' ), false, false, 'store' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<div class="wqms-fields">
						<p class="wqms-field">
							<label class="wqms-field__label" for="wqms_store_name_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Store name', 'woocommerce-square-multi-store' ); ?></label>
							<input type="text" id="wqms_store_name_<?php echo esc_attr( $store_id ); ?>"
								name="<?php echo esc_attr( $name . '[name]' ); ?>"
								value="<?php echo esc_attr( $store['name'] ); ?>" />
						</p>
						<p class="wqms-field">
							<label class="wqms-field__label" for="wqms_store_email_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Notification email', 'woocommerce-square-multi-store' ); ?></label>
							<input type="email" id="wqms_store_email_<?php echo esc_attr( $store_id ); ?>"
								name="<?php echo esc_attr( $name . '[email]' ); ?>"
								value="<?php echo esc_attr( $store['email'] ); ?>" />
							<span class="wqms-field__hint"><?php esc_html_e( 'Leave blank to use the assigned store owner account email.', 'woocommerce-square-multi-store' ); ?></span>
						</p>
					</div>
					<?php echo self::section_end(); ?>

					<?php echo self::section_start( 'location-' . $store_id, __( 'Location', 'woocommerce-square-multi-store' ), true, true, 'location-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<?php echo self::render_location_fields( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<?php echo self::section_end(); ?>

					<?php echo self::section_start( 'image-' . $store_id, __( 'Store image', 'woocommerce-square-multi-store' ), true, true, 'format-image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<?php echo self::render_store_image_field( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<?php echo self::section_end(); ?>

					<?php echo self::render_hours_fields( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>

					<?php echo self::render_closures_fields( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>

					<?php
					/**
					 * Render additional fields inside a store's card.
					 *
					 * Anything echoed here is inside WooCommerce's own settings
					 * form, so fields named wqms_store[<store id>][<field>] post
					 * with "Save changes" like every other store field. A field
					 * added here must also be handled in save_stores_from_request(),
					 * or it is silently discarded on save.
					 *
					 * Not wrapped in a section here: this action may in principle
					 * carry more than one listener, so it is left to each listener
					 * to wrap its own output with section_start()/section_end() if
					 * it wants the collapsible treatment, labelled for what it
					 * actually renders. WQMS_Delivery does this for its own fields.
					 *
					 * @param array $store The store being rendered.
					 */
					do_action( 'wqms_store_card_fields', $store );

					// Catering invoices: a switch for this store, shown only while the site-wide setting is on.
					if ( WQMS_Square_Invoice::is_enabled() ) :
						?>
						<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-px-5 tw-py-4">
							<input type="hidden" name="<?php echo esc_attr( $name . '[catering_invoices_shown]' ); ?>" value="1" />
							<label class="tw-flex tw-items-center tw-gap-2 tw-text-sm tw-text-ink-900">
								<input type="checkbox" name="<?php echo esc_attr( $name . '[catering_invoices]' ); ?>" value="1" <?php checked( WQMS_Square_Invoice::store_enabled( $store ) ); ?> />
								<?php esc_html_e( 'Give this store\'s catering orders a Square invoice for the balance', 'woocommerce-square-multi-store' ); ?>
							</label>
							<p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-ink-500"><?php esc_html_e( 'Reconnect this store once after switching it on, so Square grants the invoice permissions.', 'woocommerce-square-multi-store' ); ?></p>
						</div>
						<?php
					endif;
					?>

					<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-px-5 tw-py-4">
						<label class="tw-flex tw-items-center tw-gap-2 tw-text-sm tw-text-ink-900">
							<input type="checkbox" name="<?php echo esc_attr( $name . '[enabled]' ); ?>" value="1" <?php checked( ! empty( $store['enabled'] ) ); ?> />
							<?php esc_html_e( 'Accept online payments for this pickup store', 'woocommerce-square-multi-store' ); ?>
						</label>
					</div>
				</div>

				<div class="tw-min-w-0 xl:tw-col-span-1">
					<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> wqms-square-col tw-p-5">
						<h3 class="tw-text-base tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Square connection', 'woocommerce-square-multi-store' ); ?></h3>
						<p class="tw-mb-4 tw-mt-0.5 tw-text-sm tw-text-ink-500"><?php esc_html_e( 'Which Square business takes this store\'s payments.', 'woocommerce-square-multi-store' ); ?></p>

						<?php echo WQMS_Accounts_Admin::render_store_stepper( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>

						<div class="wqms-fields">
							<?php echo WQMS_Accounts_Admin::render_store_account_field( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
							<?php if ( ! WQMS_Account::has_credentials( $store ) ) : ?>
								<?php $store_account = WQMS_Account::for_store( $store ); ?>
								<p class="wqms-field wqms-field--full">
									<span class="wqms-account__warn">
										<?php
										echo esc_html(
											'' === $store_account['account_id']
												? __( 'No Square account is chosen for this store. Choose one above, or add one under Square Accounts, then connect the store.', 'woocommerce-square-multi-store' )
												: sprintf(
													/* translators: 1: Square account name, 2: Sandbox or Production. */
													__( 'The Square account "%1$s" has no %2$s application ID and secret yet, so this store cannot connect in this mode. Add them under Square Accounts.', 'woocommerce-square-multi-store' ),
													$store_account['name'],
													WQMS_Environment::label( $environment )
												)
										);
										?>
									</span>
								</p>
							<?php endif; ?>

							<p class="wqms-field wqms-field--full">
								<span class="wqms-field__label"><?php esc_html_e( 'Connected seller', 'woocommerce-square-multi-store' ); ?></span>
								<span class="wqms-field__static">
									<?php if ( '' !== $connection['merchant_id'] ) : ?>
										<?php echo esc_html( '' !== $connection['merchant_name'] ? $connection['merchant_name'] : $connection['merchant_id'] ); ?>
										<code><?php echo esc_html( $connection['merchant_id'] ); ?></code>
									<?php else : ?>
										<em><?php esc_html_e( 'Not connected', 'woocommerce-square-multi-store' ); ?></em>
									<?php endif; ?>
								</span>
							</p>

							<?php if ( '' !== $connection['merchant_id'] ) : ?>
								<p class="wqms-field wqms-field--full">
									<label class="wqms-field__label" for="wqms_store_location_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Square location', 'woocommerce-square-multi-store' ); ?></label>
									<?php echo self::render_location_selector( $store_id, $connection ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
								</p>
								<p class="wqms-field wqms-field--full">
									<span class="wqms-field__label"><?php esc_html_e( 'Token status', 'woocommerce-square-multi-store' ); ?></span>
									<span class="wqms-field__static"><?php echo esc_html( self::describe_token( $connection ) ); ?></span>
								</p>
							<?php endif; ?>

							<?php if ( (int) $store['category_id'] > 0 ) : ?>
								<p class="wqms-field wqms-field--full">
									<label class="wqms-field__label" for="wqms_store_category_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Legacy category', 'woocommerce-square-multi-store' ); ?></label>
									<?php
									wp_dropdown_categories(
										array(
											'taxonomy'          => 'product_cat',
											'name'              => $name . '[category_id]',
											'id'                => 'wqms_store_category_' . $store_id,
											'hide_empty'        => false,
											'hierarchical'      => true,
											'show_option_none'  => __( '&mdash; None &mdash;', 'woocommerce-square-multi-store' ),
											'option_none_value' => '0',
											'selected'          => (int) $store['category_id'],
										)
									);
									?>
									<span class="wqms-field__hint"><?php esc_html_e( 'Left over from the old category-based routing, and read only by the migration tool. Set it to None once migrated and this disappears.', 'woocommerce-square-multi-store' ); ?></span>
								</p>
							<?php endif; ?>
						</div>

						<div class="tw-mt-4 tw-flex tw-flex-wrap tw-gap-2">
							<?php if ( '' === $connection['merchant_id'] ) : ?>
								<a class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY . ' tw-w-full' ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_connect_store', $store_id ) ); ?>"><?php esc_html_e( 'Connect to Square', 'woocommerce-square-multi-store' ); ?></a>
							<?php else : ?>
								<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_connect_store', $store_id ) ); ?>"><?php esc_html_e( 'Reconnect', 'woocommerce-square-multi-store' ); ?></a>
								<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_test_connection', $store_id ) ); ?>"><?php esc_html_e( 'Test connection', 'woocommerce-square-multi-store' ); ?></a>
								<a class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_refresh_locations', $store_id ) ); ?>"><?php esc_html_e( 'Reload locations', 'woocommerce-square-multi-store' ); ?></a>
								<a class="<?php echo esc_attr( WQMS_UI::BTN_DANGER . ' ' . WQMS_UI::BTN_SMALL ); ?>" href="<?php echo esc_url( self::action_url( 'wqms_disconnect_store', $store_id ) ); ?>"><?php esc_html_e( 'Disconnect', 'woocommerce-square-multi-store' ); ?></a>
							<?php endif; ?>
						</div>

						<div class="tw-mt-5">
							<?php echo WQMS_Health::render_panel( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
						</div>
					</div>
				</div>
			</div>

			<div class="tw-sticky tw-bottom-0 tw-z-10 tw-mt-6 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-rounded-2xl tw-border tw-border-ink-200 tw-bg-white tw-px-5 tw-py-3 tw-shadow-lift">
				<span class="tw-text-sm tw-text-amber-700" data-wqms-unsaved hidden><?php esc_html_e( 'Unsaved changes', 'woocommerce-square-multi-store' ); ?></span>
				<span class="tw-ml-auto tw-flex tw-flex-wrap tw-items-center tw-gap-2">
					<?php if ( WQMS_Store::has_orders( $store_id ) ) : ?>
						<span class="wqms-delete wqms-delete--blocked tw-text-xs tw-text-ink-500">
							<?php esc_html_e( 'Cannot be deleted: orders reference this store.', 'woocommerce-square-multi-store' ); ?>
						</span>
					<?php else : ?>
						<a class="<?php echo esc_attr( WQMS_UI::BTN_DANGER ); ?> wqms-delete" href="<?php echo esc_url( self::action_url( 'wqms_delete_store', $store_id ) ); ?>">
							<?php esc_html_e( 'Delete store', 'woocommerce-square-multi-store' ); ?>
						</a>
					<?php endif; ?>
					<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" data-wqms-store-back><?php esc_html_e( 'Back to stores', 'woocommerce-square-multi-store' ); ?></button>
					<?php /* Mirrors WooCommerce's own save button exactly (name="save"), which is what WC_Admin_Settings checks for; a plain submit button here would post nothing and silently skip the save. */ ?>
					<button type="submit" name="save" value="<?php esc_attr_e( 'Save changes', 'woocommerce-square-multi-store' ); ?>" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>"><?php esc_html_e( 'Save changes', 'woocommerce-square-multi-store' ); ?></button>
				</span>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Which colour a store's status pill should use.
	 *
	 * A disabled store is always shown as such, regardless of its connection.
	 * An enabled store's pill follows its connection state, so a store that is
	 * enabled but revoked or needing reauthorization stays visibly distinct
	 * from one that is simply connected.
	 *
	 * @param array $store      Store record.
	 * @param array $connection Connection record.
	 * @return string One of ok, warn, error, neutral.
	 */
	private static function pill_variant( array $store, array $connection ) {
		if ( empty( $store['enabled'] ) ) {
			return 'warn';
		}

		$variants = array(
			WQMS_Store::STATUS_CONNECTED       => 'ok',
			WQMS_Store::STATUS_NEEDS_LOCATION  => 'warn',
			WQMS_Store::STATUS_REVOKED         => 'error',
			WQMS_Store::STATUS_REAUTH_REQUIRED => 'error',
			WQMS_Store::STATUS_NOT_CONNECTED   => 'neutral',
		);

		return isset( $variants[ $connection['status'] ] ) ? $variants[ $connection['status'] ] : 'neutral';
	}

	/**
	 * A store's "City, State · Country" summary line for the collapsed card header.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	private static function location_line( array $store ) {
		$parts = array_filter( array( $store['city'], $store['state'] ) );
		$line  = implode( ', ', $parts );

		if ( '' === $store['country'] ) {
			return $line;
		}

		$countries = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
		$country   = isset( $countries[ $store['country'] ] ) ? $countries[ $store['country'] ] : $store['country'];
		$country   = wp_strip_all_tags( html_entity_decode( $country, ENT_QUOTES ) );

		return '' === $line ? $country : $line . ' · ' . $country;
	}

	/**
	 * Open the markup for one collapsible (or static) section inside a store card.
	 *
	 * Pair with section_end(). Basic information is the only static section: it
	 * is short enough to always be visible and is not worth a click to reach.
	 *
	 * Public so a listener on the generic wqms_store_card_fields action (see
	 * render_store_card()) can wrap its own output in a section of its own,
	 * labelled for what it actually renders. The action itself stays
	 * unwrapped, since it may in principle carry more than one listener.
	 *
	 * @param string $id          Unique id suffix for this section's body.
	 * @param string $title       Section heading, already translated.
	 * @param bool   $collapsible Whether the section can be collapsed.
	 * @param bool   $open        Initial state for a collapsible section.
	 * @param string $icon        Dashicon slug, without the "dashicons-" prefix.
	 * @return string
	 */
	public static function section_start( $id, $title, $collapsible = true, $open = false, $icon = 'admin-generic' ) {
		$body_id = 'wqms-section-' . sanitize_html_class( $id );

		ob_start();

		if ( $collapsible ) {
			?>
			<div class="wqms-section" data-wqms-section>
				<button type="button" class="wqms-section__toggle" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $body_id ); ?>">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?> wqms-section__icon" aria-hidden="true"></span>
					<span class="wqms-section__title"><?php echo esc_html( $title ); ?></span>
					<span class="dashicons dashicons-arrow-down-alt2 wqms-section__chevron" aria-hidden="true"></span>
				</button>
				<div class="wqms-section__body" id="<?php echo esc_attr( $body_id ); ?>" <?php echo $open ? '' : 'hidden'; ?>>
			<?php
		} else {
			?>
			<div class="wqms-section wqms-section--static">
				<h4 class="wqms-section__heading">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?> wqms-section__icon" aria-hidden="true"></span>
					<?php echo esc_html( $title ); ?>
				</h4>
				<div class="wqms-section__body">
			<?php
		}

		return ob_get_clean();
	}

	/**
	 * Close a section opened with section_start().
	 *
	 * @return string
	 */
	public static function section_end() {
		return '</div></div>';
	}

	/**
	 * Render the address, coordinate and timezone fields for a store.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	private static function render_location_fields( array $store ) {
		$store_id = $store['id'];
		$name     = 'wqms_store[' . $store_id . ']';
		$base     = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '';
		$country  = '' !== $store['country'] ? $store['country'] : $base;

		$text_fields = array(
			'address'   => __( 'Street address', 'woocommerce-square-multi-store' ),
			'address_2' => __( 'Address line 2', 'woocommerce-square-multi-store' ),
			'city'      => __( 'City', 'woocommerce-square-multi-store' ),
			'state'     => __( 'State / region', 'woocommerce-square-multi-store' ),
			'postcode'  => __( 'Postcode', 'woocommerce-square-multi-store' ),
			'phone'     => __( 'Phone', 'woocommerce-square-multi-store' ),
			'abn'       => __( 'ABN', 'woocommerce-square-multi-store' ),
		);

		ob_start();
		?>
		<div class="wqms-fields">
			<?php foreach ( $text_fields as $key => $label ) : ?>
				<p class="wqms-field">
					<label class="wqms-field__label" for="wqms_store_<?php echo esc_attr( $key . '_' . $store_id ); ?>"><?php echo esc_html( $label ); ?></label>
					<input type="text" id="wqms_store_<?php echo esc_attr( $key . '_' . $store_id ); ?>"
						name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>"
						value="<?php echo esc_attr( $store[ $key ] ); ?>" />
				</p>
			<?php endforeach; ?>

			<p class="wqms-field">
				<label class="wqms-field__label" for="wqms_store_country_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Country', 'woocommerce-square-multi-store' ); ?></label>
				<select id="wqms_store_country_<?php echo esc_attr( $store_id ); ?>" name="<?php echo esc_attr( $name . '[country]' ); ?>">
					<option value=""><?php esc_html_e( '&mdash; Select &mdash;', 'woocommerce-square-multi-store' ); ?></option>
					<?php
					$countries = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries() : array();
					foreach ( $countries as $code => $label ) :
						?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $country, $code ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="wqms-field">
				<label class="wqms-field__label" for="wqms_store_timezone_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Timezone', 'woocommerce-square-multi-store' ); ?></label>
				<select id="wqms_store_timezone_<?php echo esc_attr( $store_id ); ?>" name="<?php echo esc_attr( $name . '[timezone]' ); ?>" <?php disabled( ! empty( $store['timezone_from_square'] ) ); ?>>
					<option value=""><?php esc_html_e( 'Use the site timezone', 'woocommerce-square-multi-store' ); ?></option>
					<?php foreach ( timezone_identifiers_list() as $identifier ) : ?>
						<option value="<?php echo esc_attr( $identifier ); ?>" <?php selected( $store['timezone'], $identifier ); ?>><?php echo esc_html( $identifier ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="wqms-field__hint"><?php echo esc_html( ! empty( $store['timezone_from_square'] ) ? __( 'Taken from the store\'s Square location, together with its opening hours.', 'woocommerce-square-multi-store' ) : __( 'Used to work out whether this store is open.', 'woocommerce-square-multi-store' ) ); ?></span>
			</p>

			<p class="wqms-field">
				<label class="wqms-field__label" for="wqms_store_latitude_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Latitude', 'woocommerce-square-multi-store' ); ?></label>
				<input type="text" id="wqms_store_latitude_<?php echo esc_attr( $store_id ); ?>"
					name="<?php echo esc_attr( $name . '[latitude]' ); ?>" value="<?php echo esc_attr( $store['latitude'] ); ?>" />
			</p>

			<p class="wqms-field">
				<label class="wqms-field__label" for="wqms_store_longitude_<?php echo esc_attr( $store_id ); ?>"><?php esc_html_e( 'Longitude', 'woocommerce-square-multi-store' ); ?></label>
				<input type="text" id="wqms_store_longitude_<?php echo esc_attr( $store_id ); ?>"
					name="<?php echo esc_attr( $name . '[longitude]' ); ?>" value="<?php echo esc_attr( $store['longitude'] ); ?>" />
				<span class="wqms-field__hint"><?php esc_html_e( 'Leave blank and the postcode is used for the store locator.', 'woocommerce-square-multi-store' ); ?></span>
			</p>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the store image picker.
	 *
	 * Split out from render_location_fields() so it can be its own collapsible
	 * section; the field name and behaviour are unchanged.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	private static function render_store_image_field( array $store ) {
		$store_id = $store['id'];
		$name     = 'wqms_store[' . $store_id . ']';

		ob_start();
		?>
		<div class="wqms-fields">
			<p class="wqms-field wqms-field--full wqms-store-image" data-wqms-image-field
				data-wqms-image-store="<?php echo esc_attr( $store_id ); ?>"
				data-wqms-image-title="<?php esc_attr_e( 'Choose a store image', 'woocommerce-square-multi-store' ); ?>"
				data-wqms-image-button="<?php esc_attr_e( 'Use this image', 'woocommerce-square-multi-store' ); ?>">
				<span class="wqms-field__label"><?php esc_html_e( 'Store image', 'woocommerce-square-multi-store' ); ?></span>
				<span class="wqms-store-image__preview" data-wqms-image-preview>
					<?php
					if ( $store['image_id'] > 0 ) {
						echo wp_get_attachment_image( (int) $store['image_id'], 'thumbnail', false, array( 'alt' => '' ) );
					}
					?>
				</span>
				<input type="hidden" data-wqms-image-input
					name="<?php echo esc_attr( $name . '[image_id]' ); ?>"
					value="<?php echo esc_attr( $store['image_id'] ); ?>" />
				<span class="wqms-store-image__actions">
					<button type="button" class="button" data-wqms-image-select><?php esc_html_e( 'Choose image', 'woocommerce-square-multi-store' ); ?></button>
					<button type="button" class="button-link" data-wqms-image-clear><?php esc_html_e( 'Remove', 'woocommerce-square-multi-store' ); ?></button>
				</span>
			</p>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the opening hours section for a store.
	 *
	 * The hours are copied from the store's Square location and are not edited here, so the section is a header, the hours
	 * as a read-only list, and when they were last copied (see WQMS_Hours_Admin).
	 *
	 * It builds its own collapsible wrapper with the same `.wqms-section` / `.wqms-section__toggle` / aria-expanded /
	 * aria-controls contract as the other sections, so the shared collapse JS in admin-store-cards.js drives it.
	 *
	 * Public so WQMS_Store_Admin can reuse it on the store owner's own screen.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_hours_fields( array $store ) {
		$store_id = $store['id'];
		$body_id  = 'wqms-section-hours-' . sanitize_html_class( $store_id );

		ob_start();
		?>
		<div class="wqms-section wqms-hours-section" data-wqms-section>
			<div class="wqms-hours-section__header">
				<button type="button" class="wqms-section__toggle wqms-hours-section__toggle" aria-expanded="true" aria-controls="<?php echo esc_attr( $body_id ); ?>">
					<span class="wqms-hours-section__icon" aria-hidden="true">
						<span class="dashicons dashicons-clock"></span>
					</span>
					<span class="wqms-hours-section__titles">
						<span class="wqms-hours-section__title"><?php esc_html_e( 'Opening hours', 'woocommerce-square-multi-store' ); ?></span>
						<span class="wqms-hours-section__subtitle"><?php esc_html_e( 'Copied from the store\'s Square location.', 'woocommerce-square-multi-store' ); ?></span>
					</span>
					<span class="dashicons dashicons-arrow-down-alt2 wqms-section__chevron" aria-hidden="true"></span>
				</button>
			</div>
			<div class="wqms-section__body" id="<?php echo esc_attr( $body_id ); ?>">
				<?php echo WQMS_Hours_Admin::render_controls( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the "Store closures" section for a store: close it now, or on a public holiday or other day.
	 *
	 * Same collapsible wrapper as the opening hours section above, which the shared collapse JS in admin-store-cards.js
	 * drives. Public so WQMS_Store_Admin can reuse it on the store owner's own screen.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_closures_fields( array $store ) {
		$body_id = 'wqms-section-closures-' . sanitize_html_class( $store['id'] );

		ob_start();
		?>
		<div class="wqms-section wqms-hours-section" data-wqms-section>
			<div class="wqms-hours-section__header">
				<button type="button" class="wqms-section__toggle wqms-hours-section__toggle" aria-expanded="true" aria-controls="<?php echo esc_attr( $body_id ); ?>">
					<span class="wqms-hours-section__icon" aria-hidden="true">
						<span class="dashicons dashicons-calendar-alt"></span>
					</span>
					<span class="wqms-hours-section__titles">
						<span class="wqms-hours-section__title"><?php esc_html_e( 'Store closures', 'woocommerce-square-multi-store' ); ?></span>
						<span class="wqms-hours-section__subtitle"><?php esc_html_e( 'Close the store online for a public holiday or an emergency.', 'woocommerce-square-multi-store' ); ?></span>
					</span>
					<span class="dashicons dashicons-arrow-down-alt2 wqms-section__chevron" aria-hidden="true"></span>
				</button>
			</div>
			<div class="wqms-section__body" id="<?php echo esc_attr( $body_id ); ?>">
				<?php echo WQMS_Hours_Admin::render_closures_box( $store ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render the Square location selector for a connected store.
	 *
	 * @param string $store_id   Internal store ID.
	 * @param array  $connection Connection record.
	 * @return string
	 */
	private static function render_location_selector( $store_id, array $connection ) {
		$locations = WQMS_OAuth::get_locations( $store_id );

		ob_start();

		if ( is_wp_error( $locations ) ) {
			if ( '' !== $connection['location_id'] ) {
				printf(
					'%s <code>%s</code>',
					esc_html( $connection['location_name'] ),
					esc_html( $connection['location_id'] )
				);
			}

			echo '<p class="description">' . esc_html__( 'The location list could not be loaded from Square. Use "Reload locations" to try again.', 'woocommerce-square-multi-store' ) . '</p>';

			return ob_get_clean();
		}

		if ( empty( $locations ) ) {
			echo '<p class="description">' . esc_html__( 'This Square account has no active locations.', 'woocommerce-square-multi-store' ) . '</p>';

			return ob_get_clean();
		}
		?>
		<select name="wqms_store[<?php echo esc_attr( $store_id ); ?>][location_id]" id="wqms_store_location_<?php echo esc_attr( $store_id ); ?>">
			<option value=""><?php esc_html_e( '— Select a location —', 'woocommerce-square-multi-store' ); ?></option>
			<?php foreach ( $locations as $location ) : ?>
				<option value="<?php echo esc_attr( $location['id'] ); ?>" <?php selected( $connection['location_id'], $location['id'] ); ?>>
					<?php
					echo esc_html(
						'' !== $location['currency']
							? sprintf( '%1$s (%2$s)', $location['name'], $location['currency'] )
							: $location['name']
					);
					?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php

		return ob_get_clean();
	}

	/**
	 * Describe a connection's token state without revealing the token.
	 *
	 * @param array $connection Connection record.
	 * @return string
	 */
	private static function describe_token( array $connection ) {
		if ( '' === $connection['access_token'] ) {
			return __( 'No token stored', 'woocommerce-square-multi-store' );
		}

		$expires_at = (int) $connection['expires_at'];

		if ( $expires_at <= 0 ) {
			return __( 'Stored; expiry unknown', 'woocommerce-square-multi-store' );
		}

		if ( $expires_at <= time() ) {
			return __( 'Expired — will be renewed on the next use', 'woocommerce-square-multi-store' );
		}

		return sprintf(
			/* translators: %s: human-readable time difference, e.g. "20 days". */
			__( 'Valid, renews automatically (expires in %s)', 'woocommerce-square-multi-store' ),
			human_time_diff( time(), $expires_at )
		);
	}

	/**
	 * Build a nonce-protected admin action URL.
	 *
	 * @param string $action   Admin-post action name.
	 * @param string $store_id Internal store ID.
	 * @return string
	 */
	private static function action_url( $action, $store_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => $action,
					'store'  => $store_id,
				),
				admin_url( 'admin-post.php' )
			),
			$action . '_' . $store_id
		);
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	/**
	 * Save the store fields submitted with the WooCommerce settings form.
	 *
	 * @return void
	 */
	public static function save_stores_from_request() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'woocommerce-settings' ) ) {
			return;
		}

		// The environment may be changing in this same request; use the submitted value.
		$environment = isset( $_POST['woocommerce_' . WQMS::GATEWAY_ID . '_environment'] )
			? sanitize_key( wp_unslash( $_POST['woocommerce_' . WQMS::GATEWAY_ID . '_environment'] ) )
			: WQMS::get_environment();
		$environment = 'production' === $environment ? 'production' : 'sandbox';

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized individually below.
		$submitted = isset( $_POST['wqms_store'] ) && is_array( $_POST['wqms_store'] ) ? wp_unslash( $_POST['wqms_store'] ) : array();

		foreach ( $submitted as $store_id => $fields ) {
			if ( ! is_array( $fields ) ) {
				continue;
			}

			$store_id = WQMS_Store::sanitize_store_id( $store_id );

			if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
				continue;
			}

			$existing = WQMS_Store::get_store( $store_id );

			$payload = array(
				'id'          => $store_id,
				'name'        => isset( $fields['name'] ) ? $fields['name'] : '',
				/*
				 * The legacy category field is only rendered while a store still
				 * has one, so its absence from the request must not be read as a
				 * request to clear it.
				 */
				'category_id' => isset( $fields['category_id'] ) ? $fields['category_id'] : (int) $existing['category_id'],
				'enabled'     => ! empty( $fields['enabled'] ),
			);

			// The catering-invoice switch is only on the card while the site-wide setting is on: leave it alone otherwise.
			if ( isset( $fields['catering_invoices_shown'] ) ) {
				$payload['catering_invoices'] = ! empty( $fields['catering_invoices'] );
			}

			/*
			 * Location, contact and presentation fields are always rendered, so
			 * an absent key here really does mean "cleared". Every one of these
			 * must appear in the store card's markup: a field rendered but left
			 * out of this list is silently discarded on save, which is how the
			 * store image went missing.
			 */
			foreach ( array( 'address', 'address_2', 'city', 'state', 'postcode', 'country', 'phone', 'abn', 'email', 'timezone', 'latitude', 'longitude', 'image_id' ) as $field ) {
				$payload[ $field ] = isset( $fields[ $field ] ) ? $fields[ $field ] : '';
			}

			// Delivery links are rendered on the card by WQMS_Delivery, so they
			// follow the same rule: always present, an absent key means cleared.
			foreach ( array_keys( WQMS_Store::get_delivery_platforms() ) as $field ) {
				$payload[ $field ] = isset( $fields[ $field ] ) ? $fields[ $field ] : '';
			}

			/*
			 * A store is validated as a whole, so one bad value would otherwise
			 * throw away every other edit in the same submission -- an image the
			 * administrator just picked would vanish because of a typo in the
			 * opening hours, with nothing on screen connecting the two. Each
			 * fragile group is checked first and, if it is wrong, left at its
			 * stored value so the rest of the edits still land.
			 */
			// A timezone that came from Square is shown but not posted: leave it as it is.
			if ( ! empty( $existing['timezone_from_square'] ) ) {
				unset( $payload['timezone'] );
			}

			$rejected = self::reject_invalid_fields( $payload, $existing );

			foreach ( $rejected as $message ) {
				WC_Admin_Settings::add_error(
					sprintf(
						/* translators: 1: store name, 2: reason the value was not saved. */
						__( '%1$s: %2$s Your other changes to this store were saved.', 'woocommerce-square-multi-store' ),
						$payload['name'],
						$message
					)
				);
			}

			$saved = WQMS_Store::save_store( $payload );

			if ( is_wp_error( $saved ) ) {
				WC_Admin_Settings::add_error(
					sprintf(
						/* translators: 1: store name, 2: error message. */
						__( '%1$s: %2$s', 'woocommerce-square-multi-store' ),
						$payload['name'],
						$saved->get_error_message()
					)
				);

				continue;
			}

			if ( isset( $fields['location_id'] ) ) {
				self::save_location_choice( $store_id, sanitize_text_field( $fields['location_id'] ), $environment );
			}
		}

		self::create_store_from_request();

		WQMS::flush_settings_cache();
	}

	/**
	 * Replace values that would fail validation with the ones already stored.
	 *
	 * Keeps a single mistyped field from discarding an entire store's worth of
	 * edits. Only the groups WQMS_Store::save_store() refuses on are checked
	 * here; everything else it sanitises quietly.
	 *
	 * @param array $payload  Payload being assembled, modified in place.
	 * @param array $existing The store as currently stored.
	 * @return array Messages describing each value that was not applied.
	 */
	private static function reject_invalid_fields( array &$payload, array $existing ) {
		$messages = array();

		if ( isset( $payload['hours'] ) ) {
			$hours = WQMS_Store::sanitize_hours( $payload['hours'] );

			if ( is_wp_error( $hours ) ) {
				$messages[]        = $hours->get_error_message();
				$payload['hours'] = isset( $existing['hours'] ) ? $existing['hours'] : array();
			}
		}

		if ( isset( $payload['email'] ) && '' !== trim( (string) $payload['email'] ) && ! is_email( sanitize_email( $payload['email'] ) ) ) {
			$messages[]        = __( 'That notification email address is not valid, so it was not changed.', 'woocommerce-square-multi-store' );
			$payload['email'] = isset( $existing['email'] ) ? $existing['email'] : '';
		}

		foreach ( array( 'latitude' => 90, 'longitude' => 180 ) as $field => $limit ) {
			if ( ! isset( $payload[ $field ] ) ) {
				continue;
			}

			$value = trim( (string) $payload[ $field ] );

			if ( '' === $value ) {
				continue;
			}

			if ( ! is_numeric( $value ) || abs( (float) $value ) > $limit ) {
				$messages[]         = sprintf(
					/* translators: %s: field name, already translated. */
					__( 'The %s is not a valid coordinate, so it was not changed.', 'woocommerce-square-multi-store' ),
					'latitude' === $field ? __( 'latitude', 'woocommerce-square-multi-store' ) : __( 'longitude', 'woocommerce-square-multi-store' )
				);
				$payload[ $field ] = isset( $existing[ $field ] ) ? $existing[ $field ] : '';
			}
		}

		if ( isset( $payload['timezone'] ) ) {
			$timezone = sanitize_text_field( $payload['timezone'] );

			if ( '' !== $timezone && ! in_array( $timezone, timezone_identifiers_list(), true ) ) {
				$messages[]           = __( 'That timezone is not recognised, so it was not changed.', 'woocommerce-square-multi-store' );
				$payload['timezone'] = isset( $existing['timezone'] ) ? $existing['timezone'] : '';
			}
		}

		foreach ( WQMS_Store::get_delivery_platforms() as $field => $label ) {
			if ( ! isset( $payload[ $field ] ) || ! is_wp_error( WQMS_Store::sanitize_delivery_url( $payload[ $field ] ) ) ) {
				continue;
			}

			$messages[]        = sprintf(
				/* translators: %s: delivery platform name, e.g. Uber Eats. */
				__( 'That %s link is not a full web address, so it was not changed.', 'woocommerce-square-multi-store' ),
				$label
			);
			$payload[ $field ] = isset( $existing[ $field ] ) ? $existing[ $field ] : '';
		}

		return $messages;
	}

	/**
	 * Validate and store an administrator's Square location choice.
	 *
	 * The submitted ID is checked against the locations Square reports for this
	 * seller, so an arbitrary or another seller's location cannot be assigned.
	 *
	 * @param string $store_id    Internal store ID.
	 * @param string $location_id Submitted location ID.
	 * @param string $environment Environment.
	 * @return void
	 */
	private static function save_location_choice( $store_id, $location_id, $environment ) {
		$connection = WQMS_Store::get_connection( $store_id, $environment );

		if ( $connection['location_id'] === $location_id ) {
			return;
		}

		if ( '' === $location_id ) {
			WQMS_Store::save_connection(
				$store_id,
				array(
					'location_id'   => '',
					'location_name' => '',
					'currency'      => '',
					'country'       => '',
					'status'        => WQMS_Store::STATUS_NEEDS_LOCATION,
				),
				$environment
			);

			return;
		}

		$locations = WQMS_OAuth::get_locations( $store_id, $environment );

		if ( is_wp_error( $locations ) || ! isset( $locations[ $location_id ] ) ) {
			WC_Admin_Settings::add_error(
				sprintf(
					/* translators: %s: store name. */
					__( 'The selected Square location is not available for the store "%s" and was not saved.', 'woocommerce-square-multi-store' ),
					$store_id
				)
			);

			return;
		}

		$assigned = WQMS_OAuth::assign_location( $store_id, $locations[ $location_id ], $environment );

		if ( is_wp_error( $assigned ) ) {
			WC_Admin_Settings::add_error( $assigned->get_error_message() );
		}
	}

	/**
	 * Create a store from the "add a pickup store" fields.
	 *
	 * @return void
	 */
	private static function create_store_from_request() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized below.
		$new = isset( $_POST['wqms_new_store'] ) && is_array( $_POST['wqms_new_store'] ) ? wp_unslash( $_POST['wqms_new_store'] ) : array();

		$name = isset( $new['name'] ) ? sanitize_text_field( $new['name'] ) : '';

		if ( '' === $name ) {
			return;
		}

		$created = WQMS_Store::save_store(
			array(
				'name'     => $name,
				'address'  => isset( $new['address'] ) ? $new['address'] : '',
				'city'     => isset( $new['city'] ) ? $new['city'] : '',
				'postcode' => isset( $new['postcode'] ) ? $new['postcode'] : '',
				'enabled'  => false,
			)
		);

		if ( is_wp_error( $created ) ) {
			WC_Admin_Settings::add_error( $created->get_error_message() );

			return;
		}

		WC_Admin_Settings::add_message(
			sprintf(
				/* translators: %s: store name. */
				__( 'The pickup store "%s" was created. Connect it to a Square account to start taking payments.', 'woocommerce-square-multi-store' ),
				$name
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin actions
	 * ------------------------------------------------------------------ */

	/**
	 * Verify an admin action request, or stop it.
	 *
	 * @param string $action Admin-post action name.
	 * @return string The validated store ID.
	 */
	private static function verify_action( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage pickup stores.', 'woocommerce-square-multi-store' ), 403 );
		}

		$store_id = isset( $_GET['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_GET['store'] ) ) : '';
		$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $action . '_' . $store_id ) ) {
			wp_die( esc_html__( 'This link has expired. Please reload the settings page and try again.', 'woocommerce-square-multi-store' ), 403 );
		}

		if ( '' === $store_id || null === WQMS_Store::get_store( $store_id ) ) {
			wp_die( esc_html__( 'Unknown pickup store.', 'woocommerce-square-multi-store' ), 404 );
		}

		return $store_id;
	}

	/**
	 * Delete a pickup store.
	 *
	 * @return void
	 */
	public static function handle_delete_store() {
		$store_id = self::verify_action( 'wqms_delete_store' );
		$store    = WQMS_Store::get_store( $store_id );

		if ( WQMS_Store::is_connected( $store ) ) {
			self::queue_notice(
				'error',
				__( 'Disconnect this store from Square before deleting it.', 'woocommerce-square-multi-store' )
			);

			self::redirect_back( $store_id );
		}

		/*
		 * An order carries the store ID that decides which Square account a
		 * refund goes back to. Deleting the store would break that link, so the
		 * store stays and can be disabled instead.
		 */
		if ( WQMS_Store::has_orders( $store_id ) ) {
			self::queue_notice(
				'error',
				__( 'This pickup store cannot be deleted because orders were placed against it — deleting it would leave those orders unrefundable. Disable the store instead to stop new orders.', 'woocommerce-square-multi-store' )
			);

			self::redirect_back( $store_id );
		}

		WQMS_Store::delete_store( $store_id );
		WQMS::log( sprintf( 'Pickup store %s was deleted.', $store_id ), 'info' );

		self::queue_notice(
			'success',
			__( 'The pickup store was deleted. Existing orders and their Square payment records are unchanged.', 'woocommerce-square-multi-store' )
		);

		self::redirect_back();
	}

	/**
	 * Test a store's Square connection.
	 *
	 * @return void
	 */
	public static function handle_test_connection() {
		$store_id = self::verify_action( 'wqms_test_connection' );
		$store    = WQMS_Store::get_store( $store_id );
		$token    = WQMS_OAuth::get_usable_token( $store );

		if ( is_wp_error( $token ) ) {
			WQMS::log( sprintf( 'Store %s connection test failed: no usable token.', $store_id ), 'error' );
			self::queue_notice( 'error', $token->get_error_message() );
			self::redirect_back( $store_id );
		}

		$connection = WQMS_Store::get_connection( $store );

		if ( '' === $connection['location_id'] ) {
			self::queue_notice( 'error', __( 'No Square location is selected for this store.', 'woocommerce-square-multi-store' ) );
			self::redirect_back( $store_id );
		}

		$response = WQMS_Square_API::get_location( $token, $connection['location_id'] );

		if ( is_wp_error( $response ) ) {
			WQMS::log( sprintf( 'Store %s connection test failed.', $store_id ), 'error' );
			self::queue_notice(
				'error',
				__( 'The connection test failed. Square could not confirm the configured location.', 'woocommerce-square-multi-store' )
			);
			self::redirect_back( $store_id );
		}

		$location = isset( $response['location'] ) && is_array( $response['location'] ) ? $response['location'] : array();
		$currency = isset( $location['currency'] ) ? sanitize_text_field( (string) $location['currency'] ) : '';
		$name     = isset( $location['name'] ) ? sanitize_text_field( (string) $location['name'] ) : $connection['location_id'];

		WQMS::log( sprintf( 'Store %s connection test succeeded.', $store_id ), 'info' );

		if ( '' !== $currency && strtoupper( $currency ) !== strtoupper( get_woocommerce_currency() ) ) {
			self::queue_notice(
				'warning',
				sprintf(
					/* translators: 1: Square location name, 2: location currency, 3: WooCommerce currency. */
					__( 'Connected to "%1$s", but that Square location transacts in %2$s while this store sells in %3$s. Payments will be refused until the currencies match.', 'woocommerce-square-multi-store' ),
					$name,
					$currency,
					get_woocommerce_currency()
				)
			);

			self::redirect_back( $store_id );
		}

		self::queue_notice(
			'success',
			sprintf(
				/* translators: %s: Square location name. */
				__( 'Connection test succeeded. Square confirmed the location "%s".', 'woocommerce-square-multi-store' ),
				$name
			)
		);

		self::redirect_back( $store_id );
	}

	/**
	 * Reload a store's Square locations.
	 *
	 * @return void
	 */
	public static function handle_refresh_locations() {
		$store_id = self::verify_action( 'wqms_refresh_locations' );
		$token    = WQMS_OAuth::get_usable_token( $store_id );

		if ( is_wp_error( $token ) ) {
			self::queue_notice( 'error', $token->get_error_message() );
			self::redirect_back( $store_id );
		}

		$locations = WQMS_OAuth::refresh_location_cache( $store_id, $token, WQMS::get_environment() );

		if ( is_wp_error( $locations ) ) {
			self::queue_notice( 'error', __( 'The Square locations could not be loaded.', 'woocommerce-square-multi-store' ) );
			self::redirect_back( $store_id );
		}

		self::queue_notice(
			'success',
			sprintf(
				/* translators: %d: number of locations. */
				_n( 'Loaded %d active Square location.', 'Loaded %d active Square locations.', count( $locations ), 'woocommerce-square-multi-store' ),
				count( $locations )
			)
		);

		self::redirect_back( $store_id );
	}

	/**
	 * Render the postcode dataset panel.
	 *
	 * @return string
	 */
	private static function render_locator_panel() {
		$meta    = WQMS_Locator::get_index_meta();
		$has     = WQMS_Locator::has_index();
		$action  = admin_url( 'admin-post.php' );

		ob_start();
		echo WQMS_UI::card_open( __( 'Store locator postcode data', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method.
		?>
		<div class="tw-space-y-4 tw-text-sm tw-text-ink-700">
			<?php if ( $has ) : ?>
				<p class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
					<?php echo WQMS_UI::pill( 'ok', __( 'Imported', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<span>
						<?php
						printf(
							/* translators: 1: number of postcodes, 2: file name, 3: date. */
							esc_html__( '%1$s postcodes from %2$s on %3$s.', 'woocommerce-square-multi-store' ),
							esc_html( number_format_i18n( $meta['count'] ) ),
							esc_html( $meta['source'] ),
							esc_html( wp_date( get_option( 'date_format' ), $meta['imported_at'] ) )
						);
						?>
					</span>
				</p>
			<?php else : ?>
				<p class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
					<?php echo WQMS_UI::pill( 'warn', __( 'Not imported', 'woocommerce-square-multi-store' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
					<span><?php esc_html_e( 'The store locator cannot answer searches until postcode data is imported.', 'woocommerce-square-multi-store' ); ?></span>
				</p>
			<?php endif; ?>

			<p class="tw-text-ink-500">
				<?php
				printf(
					/* translators: 1: link to GeoNames, 2: file name. */
					esc_html__( 'Download the free postal-code export for your country from %1$s and upload the %2$s file from inside the archive. It is third-party data, used under CC BY 4.0, and credited on the locator.', 'woocommerce-square-multi-store' ),
					'<a class="tw-text-brand-600" href="https://download.geonames.org/export/zip/" rel="nofollow noopener" target="_blank">GeoNames</a>',
					'<code>AU.txt</code>'
				);
				?>
			</p>
			<p class="tw-text-ink-500">
				<?php esc_html_e( 'Nothing about a customer\'s location leaves this site: searches are answered from the imported data, with no external service and no API key.', 'woocommerce-square-multi-store' ); ?>
			</p>

			<?php
			/*
			 * No <form> of its own: this panel renders inside WooCommerce's
			 * settings form, and a nested form makes the browser close the outer
			 * one early, which silently detaches Save changes from every field
			 * after it. The file rides along with the ordinary save instead.
			 */
			?>
			<div class="tw-rounded-xl tw-border tw-border-dashed tw-border-ink-300 tw-bg-ink-50 tw-p-4">
				<label class="screen-reader-text" for="wqms-postcodes-file"><?php esc_html_e( 'Postcode file', 'woocommerce-square-multi-store' ); ?></label>
				<input type="file" id="wqms-postcodes-file" name="wqms_postcodes" accept=".txt,text/plain" data-wqms-upload />
				<p class="tw-mb-0 tw-mt-2 tw-text-xs tw-text-ink-500"><?php esc_html_e( 'Choose the file, then use Save changes at the bottom of this page to import it.', 'woocommerce-square-multi-store' ); ?></p>
			</div>
			<?php if ( $has ) : ?>
				<p>
					<a class="<?php echo esc_attr( WQMS_UI::BTN_DANGER ); ?>" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wqms_clear_postcodes' ), $action ), 'wqms_clear_postcodes' ) ); ?>"><?php esc_html_e( 'Remove data', 'woocommerce-square-multi-store' ); ?></a>
				</p>
			<?php endif; ?>

			<p class="tw-text-ink-500">
				<?php
				printf(
					/* translators: %s: shortcode. */
					esc_html__( 'Place the locator on a page with the %s shortcode.', 'woocommerce-square-multi-store' ),
					'<code>[wqms_store_locator]</code>'
				);
				?>
			</p>
		</div>
		<?php
		echo WQMS_UI::card_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.

		return ob_get_clean();
	}

	/**
	 * Import a postcode dataset submitted with the settings form.
	 *
	 * Runs on the ordinary settings save, so the panel needs no form of its own.
	 *
	 * @return void
	 */
	public static function maybe_import_postcodes() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'woocommerce-settings' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Presence check only; the file is validated below.
		if ( empty( $_FILES['wqms_postcodes']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wqms_postcodes']['tmp_name'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$result = WQMS_Locator::import_from_file( $_FILES['wqms_postcodes']['tmp_name'] );

		if ( is_wp_error( $result ) ) {
			WC_Admin_Settings::add_error( $result->get_error_message() );

			return;
		}

		WC_Admin_Settings::add_message(
			sprintf(
				/* translators: %s: number of postcodes. */
				__( 'Imported %s postcodes for the store locator.', 'woocommerce-square-multi-store' ),
				number_format_i18n( $result['count'] )
			)
		);
	}

	/**
	 * Remove the imported postcode dataset.
	 *
	 * @return void
	 */
	public static function handle_clear_postcodes() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage pickup stores.', 'woocommerce-square-multi-store' ), 403 );
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'wqms_clear_postcodes' ) ) {
			wp_die( esc_html__( 'This link has expired. Please reload the settings page and try again.', 'woocommerce-square-multi-store' ), 403 );
		}

		WQMS_Locator::clear_index();
		self::queue_notice( 'success', __( 'The postcode data was removed.', 'woocommerce-square-multi-store' ) );
		self::redirect_back();
	}

	/**
	 * Rebuild the store price index.
	 *
	 * @return void
	 */
	public static function handle_reindex_prices() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage pickup stores.', 'woocommerce-square-multi-store' ), 403 );
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'wqms_reindex_prices' ) ) {
			wp_die( esc_html__( 'This link has expired. Please reload the settings page and try again.', 'woocommerce-square-multi-store' ), 403 );
		}

		$indexed = WQMS_Pricing::reindex_all();

		WQMS::log( sprintf( 'Rebuilt the store price index for %d products.', $indexed ), 'info' );

		self::queue_notice(
			'success',
			sprintf(
				/* translators: %d: number of products. */
				_n( 'Price index rebuilt for %d product with store pricing.', 'Price index rebuilt for %d products with store pricing.', $indexed, 'woocommerce-square-multi-store' ),
				$indexed
			)
		);

		self::redirect_back();
	}

	/**
	 * Redirect back to the settings screen.
	 *
	 * @param string $store_id Optional store to focus.
	 * @return void
	 */
	private static function redirect_back( $store_id = '' ) {
		wp_safe_redirect( self::settings_url( $store_id ) );
		exit;
	}
}
