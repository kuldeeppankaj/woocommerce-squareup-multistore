<?php
/**
 * The Square accounts screen: add a business, give it its application's credentials, see whether it is ready, and choose which
 * account a store belongs to.
 *
 * The settings page is one WooCommerce form with a single Save, so nothing here posts with it. The account editor's fields have no
 * name and are sent by AJAX (see assets/js/admin-accounts.js), and every handler checks a nonce and the same capability as the rest
 * of the settings. Secrets are never put back into the page: a saved secret shows only as "saved", and leaving the field blank keeps it.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens for Square accounts.
 */
class WQMS_Accounts_Admin {

	/** Nonce action for the AJAX handlers. */
	const NONCE_ACTION = 'wqms_accounts_admin';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_ajax_wqms_account_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_wqms_account_delete', array( __CLASS__, 'ajax_delete' ) );
		add_action( 'wp_ajax_wqms_account_rename', array( __CLASS__, 'ajax_rename' ) );
		add_action( 'wp_ajax_wqms_account_check', array( __CLASS__, 'ajax_check' ) );
		add_action( 'wp_ajax_wqms_store_account', array( __CLASS__, 'ajax_assign_store' ) );
	}

	/**
	 * Load the script on the plugin's settings screen.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! wp_script_is( 'wqms-admin-settings', 'enqueued' ) ) {
			return;
		}

		$file = WQMS_PLUGIN_DIR . 'assets/js/admin-accounts.js';

		wp_enqueue_script( 'wqms-admin-accounts', WQMS_PLUGIN_URL . 'assets/js/admin-accounts.js', array(), WQMS_VERSION . '.' . (int) filemtime( $file ), true );
		wp_localize_script(
			'wqms-admin-accounts',
			'wqmsAccounts',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'    => array(
					'working'       => __( 'Working…', 'woocommerce-square-multi-store' ),
					'failed'        => __( 'Something went wrong. Please try again.', 'woocommerce-square-multi-store' ),
					'confirmDelete' => __( 'Delete this Square account? This cannot be undone.', 'woocommerce-square-multi-store' ),
					'confirmMove'   => __( 'Move this store to the selected Square account?', 'woocommerce-square-multi-store' ),
					'prodMissing'    => __( 'Still empty in Production: ', 'woocommerce-square-multi-store' ),
					'prodAllSet'     => __( 'All three Production fields are filled in.', 'woocommerce-square-multi-store' ),
					'confirmDiscard' => __( 'Leave without saving? What you typed will be lost.', 'woocommerce-square-multi-store' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Markup: the tab
	 * ------------------------------------------------------------------ */

	/**
	 * The whole Square accounts tab.
	 *
	 * @return string
	 */
	public static function render_tab() {
		return self::render_list();
	}

	/**
	 * The list of accounts: a heading with the Add button, a status strip, and a grid of cards ending in the Add card.
	 * Redrawn by AJAX after every change. While an account is being added or edited, only its editor shows (see admin-ui.css).
	 *
	 * @return string
	 */
	public static function render_list() {
		$accounts    = WQMS_Account::get_accounts();
		$environment = WQMS::get_environment();
		$count       = count( $accounts );

		ob_start();
		?>
		<div class="wqms-tw wqms-accounts" data-wqms-accounts>
			<div class="tw-mb-5 tw-flex tw-flex-wrap tw-items-end tw-justify-between tw-gap-4" data-wqms-list-only>
				<div>
					<h2 class="tw-text-xl tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Square accounts', 'woocommerce-square-multi-store' ); ?></h2>
					<p class="tw-mt-1 tw-text-sm tw-text-ink-500"><?php esc_html_e( 'One account per Square business, each with its own application and credentials. Stores choose which account they use.', 'woocommerce-square-multi-store' ); ?></p>
				</div>
				<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>" data-wqms-account-add><?php echo WQMS_UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?> <?php esc_html_e( 'Add Square account', 'woocommerce-square-multi-store' ); ?></button>
			</div>

			<div class="tw-mb-5 tw-flex tw-flex-wrap tw-items-center tw-gap-x-5 tw-gap-y-2 tw-rounded-xl tw-border tw-border-ink-200 tw-bg-white tw-px-4 tw-py-3 tw-text-sm" data-wqms-list-only>
				<span class="tw-text-ink-500">
					<b class="tw-font-medium tw-text-ink-900">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of Square accounts. */
								_n( '%d Square account', '%d Square accounts', $count, 'woocommerce-square-multi-store' ),
								$count
							)
						);
						?>
					</b>
				</span>
				<span class="tw-text-ink-500 tw-ml-auto tw-text-xs"><?php esc_html_e( 'The site mode decides whether Sandbox or Production credentials are used.', 'woocommerce-square-multi-store' ); ?></span>
			</div>

			<div class="wqms-msg" data-wqms-accounts-message role="status" aria-live="polite" hidden></div>

			<?php if ( 0 === $count ) : ?>
				<p class="tw-mb-5 tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-px-4 tw-py-3 tw-text-sm tw-text-amber-800" data-wqms-list-only>
					<?php esc_html_e( 'There is no Square account yet. Add the first one, with its application credentials, to connect stores.', 'woocommerce-square-multi-store' ); ?>
				</p>
			<?php endif; ?>

			<div class="tw-grid tw-grid-cols-1 tw-gap-5 md:tw-grid-cols-2 lg:tw-grid-cols-3 min-[1400px]:tw-grid-cols-4" data-wqms-grid>
				<?php foreach ( $accounts as $account ) : ?>
					<?php echo self::render_card( $account ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
				<?php endforeach; ?>
				<?php echo self::render_card( null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The Add card, escaped in the method. ?>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * An application ID shortened in the middle, the way the mockup shows it. The whole ID is in the title.
	 *
	 * @param string $app_id Application ID.
	 * @return string
	 */
	private static function shorten_app_id( $app_id ) {
		$app_id = (string) $app_id;

		return strlen( $app_id ) > 30 ? substr( $app_id, 0, 16 ) . "\u{2026}" . substr( $app_id, -8 ) : $app_id;
	}

	/**
	 * One account's card, or the Add card when no account is given.
	 *
	 * @param array|null $account Account record, or null for a new one.
	 * @return string
	 */
	private static function render_card( $account ) {
		$is_new      = null === $account;
		$environment = WQMS::get_environment();

		ob_start();

		if ( $is_new ) {
			?>
			<div data-wqms-account="" data-wqms-account-new>
				<div data-wqms-card-only class="tw-flex tw-h-full tw-min-h-[260px] tw-cursor-pointer tw-flex-col tw-items-center tw-justify-center tw-gap-2 tw-rounded-2xl tw-border-2 tw-border-dashed tw-border-ink-300 tw-p-6 tw-text-center tw-text-ink-500 hover:tw-border-brand-500 hover:tw-bg-white" data-wqms-account-add role="button" tabindex="0">
					<span class="tw-flex tw-h-11 tw-w-11 tw-items-center tw-justify-center tw-rounded-full tw-bg-white tw-text-brand-500 tw-shadow-card"><?php echo WQMS_UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></span>
					<strong class="tw-text-sm tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Add a Square account', 'woocommerce-square-multi-store' ); ?></strong>
					<span class="tw-text-xs"><?php esc_html_e( 'Another business with its own application', 'woocommerce-square-multi-store' ); ?></span>
				</div>
				<?php echo self::render_editor( null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
			</div>
			<?php

			return ob_get_clean();
		}

		$id          = $account['id'];
		$credentials = WQMS_Account::get_credentials( $id, $environment );
		$stores      = WQMS_Account::get_stores_for_account( $id );
		$connected   = 0;

		foreach ( $stores as $store ) {
			if ( WQMS_Store::is_connected( $store ) ) {
				++$connected;
			}
		}

		$state   = WQMS_Account::credential_state( $id, $environment );
		$ready   = 'complete' === $state && '' !== $credentials['webhook_key'];
		$variant = $ready ? 'ok' : ( 'complete' === $state ? 'warn' : 'error' );
		$label   = $ready
			? __( 'Ready', 'woocommerce-square-multi-store' )
			: ( 'complete' === $state ? __( 'Webhook key missing', 'woocommerce-square-multi-store' ) : __( 'Needs setup', 'woocommerce-square-multi-store' ) );
		$last    = WQMS_Account::last_webhook( $id );
		$has_key = '' !== $credentials['webhook_key'];
		$total   = count( $stores );

		// The webhook row: one pill that says the most useful true thing.
		if ( ! $has_key ) {
			$hook_variant = 'neutral';
			$hook_text    = __( 'No key saved', 'woocommerce-square-multi-store' );
		} elseif ( $last > 0 ) {
			$hook_variant = 'ok';
			/* translators: %s: how long ago, for example "5 minutes". */
			$hook_text = sprintf( __( 'Last event %s ago', 'woocommerce-square-multi-store' ), human_time_diff( $last, time() ) );
		} else {
			$hook_variant = 'neutral';
			$hook_text    = __( 'No events yet', 'woocommerce-square-multi-store' );
		}

		// The stores row.
		if ( 0 === $total ) {
			$stores_variant = 'neutral';
			$stores_text    = __( 'No stores', 'woocommerce-square-multi-store' );
		} else {
			$stores_variant = $connected === $total ? 'ok' : ( $connected > 0 ? 'warn' : 'neutral' );
			/* translators: 1: connected stores, 2: all stores of the account. */
			$stores_text = sprintf( __( '%1$d of %2$d connected', 'woocommerce-square-multi-store' ), $connected, $total );
		}

		$suggested = WQMS_Account::suggested_name( $id );
		?>
		<div data-wqms-account="<?php echo esc_attr( $id ); ?>" class="tw-h-full">
			<div data-wqms-card-only class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-flex tw-h-full tw-flex-col">
				<div class="tw-flex tw-items-start tw-justify-between tw-gap-3 tw-px-5 tw-pt-5">
					<div class="tw-min-w-0">
						<h3 class="tw-truncate tw-text-base tw-font-semibold tw-text-ink-900"><?php echo esc_html( $account['name'] ); ?></h3>
						<p class="tw-mt-0.5 tw-text-xs tw-text-ink-500">
							<?php if ( '' !== $credentials['app_id'] ) : ?>
								<?php esc_html_e( 'App ID', 'woocommerce-square-multi-store' ); ?>
								<code class="tw-bg-transparent tw-p-0 tw-text-xs" title="<?php echo esc_attr( $credentials['app_id'] ); ?>"><?php echo esc_html( self::shorten_app_id( $credentials['app_id'] ) ); ?></code>
							<?php else : ?>
								<em><?php esc_html_e( 'App ID not entered for this mode yet', 'woocommerce-square-multi-store' ); ?></em>
							<?php endif; ?>
						</p>
					</div>
					<?php echo WQMS_UI::pill( $variant, $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
				</div>

				<?php if ( '' !== $suggested ) : ?>
					<p class="tw-mx-5 tw-mt-3 tw-rounded-lg tw-bg-brand-50 tw-px-3 tw-py-2 tw-text-xs tw-text-ink-700">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: business name from Square. */
								__( 'Square calls this business "%s".', 'woocommerce-square-multi-store' ),
								$suggested
							)
						);
						?>
						<button type="button" class="tw-border-0 tw-bg-transparent tw-p-0 tw-font-medium tw-text-brand-500 tw-underline tw-cursor-pointer" data-wqms-account-rename="<?php echo esc_attr( $suggested ); ?>"><?php esc_html_e( 'Use this name', 'woocommerce-square-multi-store' ); ?></button>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $stores ) ) : ?>
					<div class="tw-mx-5 tw-mt-3 tw-flex tw-flex-wrap tw-gap-1.5">
						<?php foreach ( $stores as $store ) : ?>
							<span class="tw-rounded-md tw-px-2 tw-py-0.5 tw-text-xs <?php echo WQMS_Store::is_connected( $store ) ? 'tw-bg-green-50 tw-text-green-700' : 'tw-bg-ink-100 tw-text-ink-500'; ?>"><?php echo esc_html( $store['name'] ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<dl class="tw-mx-5 tw-my-3 tw-divide-y tw-divide-ink-100 tw-text-sm">
					<?php foreach ( array( 'production', 'sandbox' ) as $env ) : ?>
						<?php $env_state = WQMS_Account::credential_state( $id, $env ); ?>
						<div class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-py-2.5">
							<dt class="tw-text-ink-500"><?php echo esc_html( sprintf( /* translators: %s: Sandbox or Production. */ __( '%s credentials', 'woocommerce-square-multi-store' ), WQMS_Environment::label( $env ) ) ); ?></dt>
							<dd class="tw-m-0">
								<?php echo WQMS_UI::pill( 'complete' === $env_state ? 'ok' : ( 'incomplete' === $env_state ? 'error' : 'neutral' ), 'complete' === $env_state ? __( 'Configured', 'woocommerce-square-multi-store' ) : ( 'incomplete' === $env_state ? __( 'Incomplete', 'woocommerce-square-multi-store' ) : __( 'Not set', 'woocommerce-square-multi-store' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
							</dd>
						</div>
					<?php endforeach; ?>
					<div class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-py-2.5">
						<dt class="tw-text-ink-500"><?php esc_html_e( 'Webhook', 'woocommerce-square-multi-store' ); ?></dt>
						<dd class="tw-m-0"><?php echo WQMS_UI::pill( $hook_variant, $hook_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></dd>
					</div>
					<div class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-py-2.5">
						<dt class="tw-text-ink-500"><?php esc_html_e( 'Stores', 'woocommerce-square-multi-store' ); ?></dt>
						<dd class="tw-m-0"><?php echo WQMS_UI::pill( $stores_variant, $stores_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></dd>
					</div>
				</dl>

				<div class="tw-mt-auto tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-px-5 tw-pb-5 tw-pt-1">
					<?php if ( 'complete' !== $state ) : ?>
						<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY . ' ' . WQMS_UI::BTN_SMALL ); ?>" data-wqms-account-edit><?php esc_html_e( 'Finish setup', 'woocommerce-square-multi-store' ); ?></button>
					<?php endif; ?>
					<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" data-wqms-account-edit><?php esc_html_e( 'Edit', 'woocommerce-square-multi-store' ); ?></button>
					<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" data-wqms-account-check><?php esc_html_e( 'Health check', 'woocommerce-square-multi-store' ); ?></button>
					<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND . ' ' . WQMS_UI::BTN_SMALL ); ?>" data-wqms-account-urls><?php esc_html_e( 'Copy URLs', 'woocommerce-square-multi-store' ); ?></button>
					<?php if ( empty( $stores ) ) : ?>
						<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_DANGER . ' ' . WQMS_UI::BTN_SMALL ); ?>" data-wqms-account-delete><?php esc_html_e( 'Delete', 'woocommerce-square-multi-store' ); ?></button>
					<?php endif; ?>
				</div>

				<div class="wqms-msg tw-mx-5 tw-mb-5" data-wqms-account-output role="status" aria-live="polite" hidden></div>
			</div>

			<?php echo self::render_editor( $account ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * The permissions Connect asks for, grouped by what each is for. A permission nobody has grouped yet still appears, under
	 * "Other permissions", so the list can never hide something the plugin asks for.
	 *
	 * @return array Group label => permission names.
	 */
	private static function get_scope_groups() {
		$groups = array(
			__( 'Online payments & refunds', 'woocommerce-square-multi-store' )   => array( 'PAYMENTS_READ', 'PAYMENTS_WRITE' ),
			__( 'Catering orders & receipts', 'woocommerce-square-multi-store' )  => array( 'ORDERS_READ', 'ORDERS_WRITE', 'CUSTOMERS_READ', 'CUSTOMERS_WRITE' ),
			__( 'Opening hours from Square', 'woocommerce-square-multi-store' )   => array( 'MERCHANT_PROFILE_READ' ),
		);

		$requested = WQMS_OAuth::get_scopes();
		$result    = array();

		foreach ( $groups as $label => $scopes ) {
			$present = array_values( array_intersect( $scopes, $requested ) );

			if ( ! empty( $present ) ) {
				$result[ $label ] = $present;
			}
		}

		$other = array_values( array_diff( $requested, array_merge( array(), ...array_values( $groups ) ) ) );

		if ( ! empty( $other ) ) {
			$result[ __( 'Other permissions', 'woocommerce-square-multi-store' ) ] = $other;
		}

		return $result;
	}

	/**
	 * The editor: while it is open it replaces the list. A Back link, then the account's name and credentials in one card and what to
	 * set in Square beside it in another.
	 *
	 * @param array|null $account Account record, or null for a new one.
	 * @return string
	 */
	private static function render_editor( $account ) {
		$is_new      = null === $account;
		$active      = WQMS::get_environment();
		$uid         = wp_unique_id( 'wqms-acct-' );
		$redirect_id = $uid . '-redirect';
		$webhook_id  = $uid . '-webhook';
		$can_delete  = ! $is_new && empty( WQMS_Account::get_stores_for_account( $account['id'] ) );
		$input       = WQMS_UI::INPUT . ' wc-settings-prevent-change-event';
		$dots        = "\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}\u{2022}";

		ob_start();
		?>
		<div data-wqms-account-editor hidden>
			<button type="button" class="<?php echo esc_attr( WQMS_UI::LINK . ' tw-mb-4' ); ?>" data-wqms-account-back>
				<?php echo WQMS_UI::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?>
				<?php esc_html_e( 'Back to Square accounts', 'woocommerce-square-multi-store' ); ?>
			</button>
			<div class="tw-mb-6">
				<h2 class="tw-text-xl tw-font-semibold tw-text-ink-900"><?php echo esc_html( $is_new ? __( 'Add Square account', 'woocommerce-square-multi-store' ) : __( 'Edit Square account', 'woocommerce-square-multi-store' ) ); ?></h2>
				<p class="tw-mt-1 tw-text-sm tw-text-ink-500"><?php esc_html_e( 'Enter the application details from this business\'s Square Developer Console, then copy the items on the right back into that same application.', 'woocommerce-square-multi-store' ); ?></p>
			</div>

			<div class="tw-grid tw-grid-cols-1 tw-gap-6 lg:tw-grid-cols-5">
				<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-space-y-5 tw-p-6 lg:tw-col-span-3">
					<div>
						<label class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>" for="<?php echo esc_attr( $uid ); ?>-name"><?php esc_html_e( 'Account name', 'woocommerce-square-multi-store' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $uid ); ?>-name" class="<?php echo esc_attr( $input ); ?>" data-wqms-field="name" autocomplete="off"
							value="<?php echo esc_attr( $is_new ? '' : $account['name'] ); ?>" />
						<span class="<?php echo esc_attr( WQMS_UI::HINT ); ?>"><?php esc_html_e( 'Only for you: shown here, on the store screen and in the logs.', 'woocommerce-square-multi-store' ); ?></span>
					</div>

					<div>
						<span class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>"><?php esc_html_e( 'Credentials for', 'woocommerce-square-multi-store' ); ?></span>
						<div class="tw-inline-flex tw-rounded-lg tw-bg-ink-100 tw-p-1" role="group" aria-label="<?php esc_attr_e( 'Credentials for', 'woocommerce-square-multi-store' ); ?>">
							<?php foreach ( array( 'sandbox', 'production' ) as $env ) : ?>
								<button type="button" class="tw-cursor-pointer tw-rounded-md tw-border-0 tw-bg-transparent tw-px-4 tw-py-1.5 tw-text-sm tw-font-medium tw-text-ink-500 aria-pressed:tw-bg-white aria-pressed:tw-text-ink-900 aria-pressed:tw-shadow-card" data-wqms-env-tab="<?php echo esc_attr( $env ); ?>" aria-pressed="<?php echo $env === $active ? 'true' : 'false'; ?>">
									<?php echo esc_html( WQMS_Environment::label( $env ) ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<div data-wqms-env-note="production" <?php echo 'production' === $active ? '' : 'hidden'; ?>>
						<?php
						echo WQMS_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
							'danger',
							'<strong>' . esc_html__( 'You are editing the Production credentials.', 'woocommerce-square-multi-store' ) . '</strong> '
							. esc_html__( 'They take real payments from customers once the site is in Production mode.', 'woocommerce-square-multi-store' )
							. ' <span class="tw-block tw-pt-1 tw-font-medium" data-wqms-env-missing></span>'
						);
						?>
					</div>
					<div data-wqms-env-note="sandbox" <?php echo 'sandbox' === $active ? '' : 'hidden'; ?>>
						<?php
						echo WQMS_UI::notice( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
							'info',
							'<strong>' . esc_html__( 'You are editing the Sandbox credentials.', 'woocommerce-square-multi-store' ) . '</strong> '
							. esc_html__( 'They are for testing: no real money moves.', 'woocommerce-square-multi-store' )
						);
						?>
					</div>

					<?php foreach ( array( 'sandbox', 'production' ) as $env ) : ?>
						<?php
						$stored      = $is_new ? array( 'app_id' => '', 'app_secret' => '', 'webhook_key' => '' ) : $account['credentials'][ $env ];
						$has_secret  = '' !== (string) $stored['app_secret'];
						$has_webhook = '' !== (string) $stored['webhook_key'];
						?>
						<div class="tw-space-y-5" data-wqms-env-fields="<?php echo esc_attr( $env ); ?>" <?php echo $env === $active ? '' : 'hidden'; ?>>
							<div>
								<label class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>" for="<?php echo esc_attr( $uid . '-' . $env ); ?>-appid"><?php esc_html_e( 'Application ID', 'woocommerce-square-multi-store' ); ?></label>
								<input type="text" id="<?php echo esc_attr( $uid . '-' . $env ); ?>-appid" class="<?php echo esc_attr( $input ); ?>" data-wqms-field="<?php echo esc_attr( $env ); ?>_app_id" data-wqms-label="<?php esc_attr_e( 'Application ID', 'woocommerce-square-multi-store' ); ?>" data-saved="<?php echo '' !== (string) $stored['app_id'] ? '1' : '0'; ?>" autocomplete="off" spellcheck="false"
									placeholder="<?php echo esc_attr( 'sandbox' === $env ? 'sandbox-sq0idb-…' : 'sq0idp-…' ); ?>"
									value="<?php echo esc_attr( $stored['app_id'] ); ?>" />
								<span class="<?php echo esc_attr( WQMS_UI::HINT ); ?>"><?php esc_html_e( 'Square Developer Console, Applications, Credentials.', 'woocommerce-square-multi-store' ); ?></span>
							</div>
							<div>
								<label class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>" for="<?php echo esc_attr( $uid . '-' . $env ); ?>-secret"><?php esc_html_e( 'Application secret', 'woocommerce-square-multi-store' ); ?></label>
								<input type="password" id="<?php echo esc_attr( $uid . '-' . $env ); ?>-secret" class="<?php echo esc_attr( $input ); ?>" data-wqms-field="<?php echo esc_attr( $env ); ?>_app_secret" data-wqms-label="<?php esc_attr_e( 'Application secret', 'woocommerce-square-multi-store' ); ?>" data-saved="<?php echo $has_secret ? '1' : '0'; ?>" autocomplete="new-password" spellcheck="false"
									placeholder="<?php echo esc_attr( $has_secret ? $dots : '' ); ?>" value="" />
								<span class="<?php echo esc_attr( WQMS_UI::HINT ); ?>">
									<?php echo esc_html( $has_secret ? __( 'Saved and encrypted. Type a new value to replace it, or leave blank to keep it.', 'woocommerce-square-multi-store' ) : __( 'Stored encrypted. It is never shown again or sent to the browser.', 'woocommerce-square-multi-store' ) ); ?>
								</span>
							</div>
							<div>
								<label class="<?php echo esc_attr( WQMS_UI::LABEL ); ?>" for="<?php echo esc_attr( $uid . '-' . $env ); ?>-webhook"><?php esc_html_e( 'Webhook signature key', 'woocommerce-square-multi-store' ); ?></label>
								<input type="password" id="<?php echo esc_attr( $uid . '-' . $env ); ?>-webhook" class="<?php echo esc_attr( $input ); ?>" data-wqms-field="<?php echo esc_attr( $env ); ?>_webhook_key" data-wqms-label="<?php esc_attr_e( 'Webhook signature key', 'woocommerce-square-multi-store' ); ?>" data-saved="<?php echo $has_webhook ? '1' : '0'; ?>" autocomplete="new-password" spellcheck="false"
									placeholder="<?php echo esc_attr( $has_webhook ? $dots : '' ); ?>" value="" />
								<span class="<?php echo esc_attr( WQMS_UI::HINT ); ?>">
									<?php echo esc_html( $has_webhook ? __( 'Saved and encrypted. Type a new value to replace it, or leave blank to keep it.', 'woocommerce-square-multi-store' ) : __( 'Square Developer Console, Webhooks, Subscriptions, Signature key.', 'woocommerce-square-multi-store' ) ); ?>
								</span>
							</div>
						</div>
					<?php endforeach; ?>

					<div class="wqms-msg" data-wqms-editor-message role="status" aria-live="polite" hidden></div>

					<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2 tw-border-t tw-border-ink-100 tw-pt-5">
						<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_PRIMARY ); ?>" data-wqms-account-save><?php esc_html_e( 'Save account', 'woocommerce-square-multi-store' ); ?></button>
						<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" data-wqms-account-cancel><?php esc_html_e( 'Cancel', 'woocommerce-square-multi-store' ); ?></button>
						<?php if ( $can_delete ) : ?>
							<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_DANGER . ' tw-ml-auto' ); ?>" data-wqms-account-delete><?php esc_html_e( 'Delete account', 'woocommerce-square-multi-store' ); ?></button>
						<?php endif; ?>
					</div>
					<p class="tw-text-xs tw-text-ink-500">
						<strong class="tw-font-medium tw-text-ink-700"><?php esc_html_e( 'Health check', 'woocommerce-square-multi-store' ); ?></strong>
						<?php esc_html_e( 'on the account card tells you whether the credentials are complete, whether a webhook key is saved and, through each connected store, what Square says about its connection.', 'woocommerce-square-multi-store' ); ?>
					</p>
				</div>

				<div class="tw-space-y-4 lg:tw-col-span-2" data-wqms-account-square>
					<div class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-space-y-5 tw-p-6">
						<h3 class="tw-text-base tw-font-semibold tw-text-ink-900"><?php esc_html_e( 'Set these in Square for this account', 'woocommerce-square-multi-store' ); ?></h3>

						<?php
						$steps = array(
							array( 1, __( 'Redirect URL', 'woocommerce-square-multi-store' ), __( 'OAuth tab', 'woocommerce-square-multi-store' ), $redirect_id, WQMS::oauth_callback_url() ),
							array( 2, __( 'Webhook notification URL', 'woocommerce-square-multi-store' ), __( 'The same for every account; each application signs with its own key.', 'woocommerce-square-multi-store' ), $webhook_id, WQMS::webhook_url() ),
						);
						foreach ( $steps as $step ) :
							?>
							<div class="tw-flex tw-gap-3">
								<span class="tw-flex tw-h-6 tw-w-6 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-full tw-bg-brand-500 tw-text-xs tw-font-semibold tw-text-white"><?php echo (int) $step[0]; ?></span>
								<div class="tw-min-w-0 tw-flex-1">
									<div class="tw-text-sm tw-font-medium tw-text-ink-900"><?php echo esc_html( $step[1] ); ?></div>
									<div class="tw-text-xs tw-text-ink-500"><?php echo esc_html( $step[2] ); ?></div>
									<div class="tw-mt-1.5 tw-flex tw-gap-2">
										<input type="text" id="<?php echo esc_attr( $step[3] ); ?>" class="<?php echo esc_attr( WQMS_UI::INPUT . ' tw-bg-ink-50 tw-font-mono tw-text-xs' ); ?>" value="<?php echo esc_attr( $step[4] ); ?>" readonly />
										<button type="button" class="<?php echo esc_attr( WQMS_UI::BTN_SECOND ); ?>" data-wqms-copy="<?php echo esc_attr( $step[3] ); ?>"><?php esc_html_e( 'Copy', 'woocommerce-square-multi-store' ); ?></button>
									</div>
								</div>
							</div>
						<?php endforeach; ?>

						<div class="tw-flex tw-gap-3">
							<span class="tw-flex tw-h-6 tw-w-6 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-full tw-bg-brand-500 tw-text-xs tw-font-semibold tw-text-white">3</span>
							<div class="tw-min-w-0 tw-flex-1">
								<div class="tw-text-sm tw-font-medium tw-text-ink-900"><?php esc_html_e( 'Events to subscribe to', 'woocommerce-square-multi-store' ); ?></div>
								<div class="tw-mt-2 tw-flex tw-flex-wrap tw-gap-1.5">
									<?php foreach ( WQMS_Webhooks::get_events() as $event => $purpose ) : ?>
										<span class="tw-rounded-md tw-bg-ink-100 tw-px-2 tw-py-0.5 tw-font-mono tw-text-xs tw-text-ink-700" title="<?php echo esc_attr( $purpose ); ?>"><?php echo esc_html( $event ); ?></span>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>

					<details class="<?php echo esc_attr( WQMS_UI::CARD ); ?> tw-px-6 tw-py-4 tw-text-sm">
						<summary class="tw-cursor-pointer tw-font-medium tw-text-ink-700"><?php esc_html_e( 'Permissions requested when a store connects', 'woocommerce-square-multi-store' ); ?></summary>
						<div class="tw-mt-3 tw-space-y-2">
							<?php foreach ( self::get_scope_groups() as $group => $scopes ) : ?>
								<div class="tw-rounded-lg tw-bg-ink-50 tw-px-3 tw-py-2">
									<strong class="tw-block tw-text-sm tw-text-ink-900"><?php echo esc_html( $group ); ?></strong>
									<small class="tw-text-[11px] tw-text-ink-500"><?php echo esc_html( implode( ' · ', $scopes ) ); ?></small>
								</div>
							<?php endforeach; ?>
							<p class="tw-text-xs tw-text-ink-500"><?php esc_html_e( 'A store that is missing a permission shows it in its Connection health panel, with what to do.', 'woocommerce-square-multi-store' ); ?></p>
						</div>
					</details>
				</div>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * The three steps of connecting a store, with where it stands: the Square account, the connection, the location.
	 * The first step not yet done is highlighted.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_store_stepper( array $store ) {
		$environment = WQMS::get_environment();
		$connection  = WQMS_Store::get_connection( $store, $environment );
		$credentials = WQMS_Account::for_store( $store, $environment );
		$has_token   = '' !== $connection['access_token'];

		$steps = array(
			array(
				'title' => __( '1. Square account', 'woocommerce-square-multi-store' ),
				'done'  => 'complete' === WQMS_Account::credential_state( $credentials['account_id'], $environment ),
				'sub'   => '' === $credentials['account_id']
					? __( 'Choose a Square account', 'woocommerce-square-multi-store' )
					: ( 'complete' === WQMS_Account::credential_state( $credentials['account_id'], $environment ) ? $credentials['name'] : __( 'Add its application credentials', 'woocommerce-square-multi-store' ) ),
			),
			array(
				'title' => __( '2. Connect', 'woocommerce-square-multi-store' ),
				'done'  => $has_token,
				'sub'   => $has_token
					? ( (int) $connection['connected_at'] > 0
						/* translators: %s: date. */
						? sprintf( __( 'Authorised %s', 'woocommerce-square-multi-store' ), wp_date( 'j M Y', (int) $connection['connected_at'] ) )
						: __( 'Connected', 'woocommerce-square-multi-store' ) )
					: __( 'Not connected yet', 'woocommerce-square-multi-store' ),
			),
			array(
				'title' => __( '3. Location', 'woocommerce-square-multi-store' ),
				'done'  => '' !== $connection['location_id'],
				'sub'   => '' !== $connection['location_id']
					? ( '' !== $connection['location_name'] ? $connection['location_name'] : $connection['location_id'] )
					: __( 'Choose from Square', 'woocommerce-square-multi-store' ),
			),
		);

		$current = null;

		foreach ( $steps as $index => $step ) {
			if ( ! $step['done'] ) {
				$current = $index;
				break;
			}
		}

		ob_start();
		?>
		<div class="wqms-stepper">
			<?php foreach ( $steps as $index => $step ) : ?>
				<div class="<?php echo esc_attr( $step['done'] ? 'is-done' : ( $index === $current ? 'is-now' : '' ) ); ?>">
					<strong><?php echo esc_html( $step['title'] ); ?></strong>
					<small><?php echo esc_html( $step['sub'] ); ?></small>
				</div>
			<?php endforeach; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * The "Square account" chooser for a store card.
	 *
	 * Changing it is done at once by AJAX (see admin-accounts.js) and refused while the store holds Square tokens, because a
	 * token only works with the application that issued it.
	 *
	 * @param array $store Store record.
	 * @return string
	 */
	public static function render_store_account_field( array $store ) {
		$current   = WQMS_Account::get_store_account_id( $store );
		$accounts  = WQMS_Account::get_accounts();
		$has_token = false;

		foreach ( WQMS_Account::ENVIRONMENTS as $environment ) {
			$connection = WQMS_Store::get_connection( $store, $environment );

			if ( '' !== $connection['access_token'] || '' !== $connection['refresh_token'] ) {
				$has_token = true;
			}
		}

		ob_start();
		?>
		<p class="wqms-field">
			<label class="wqms-field__label" for="wqms_store_account_<?php echo esc_attr( $store['id'] ); ?>"><?php esc_html_e( 'Square account', 'woocommerce-square-multi-store' ); ?></label>
			<select id="wqms_store_account_<?php echo esc_attr( $store['id'] ); ?>" class="wc-settings-prevent-change-event" data-wqms-store-account data-store="<?php echo esc_attr( $store['id'] ); ?>" data-current="<?php echo esc_attr( $current ); ?>" <?php disabled( $has_token ); ?>>
				<?php if ( '' === $current ) : ?>
					<option value="" selected><?php esc_html_e( '— Choose a Square account —', 'woocommerce-square-multi-store' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $accounts as $account ) : ?>
					<option value="<?php echo esc_attr( $account['id'] ); ?>" <?php selected( $current, $account['id'] ); ?>><?php echo esc_html( $account['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="wqms-field__hint">
				<?php
				echo esc_html(
					$has_token
						? __( 'This store is connected through this account. To use another account, disconnect the store first.', 'woocommerce-square-multi-store' )
						: __( 'The Square business and application this store connects through.', 'woocommerce-square-multi-store' )
				);
				?>
				<a href="#accounts" data-wqms-tab-link="accounts"><?php esc_html_e( 'Manage Square accounts', 'woocommerce-square-multi-store' ); ?></a>
			</span>
		</p>
		<?php

		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Stop unless the request is from an administrator with a valid nonce.
	 *
	 * @return void
	 */
	private static function authorize() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Please reload the page and try again.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		if ( ! current_user_can( WQMS_Admin::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage Square accounts.', 'woocommerce-square-multi-store' ) ), 403 );
		}
	}

	/**
	 * A posted value, unslashed. Nothing here is trusted: the account class sanitises what it stores.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize() verified the nonce.
		return isset( $_POST[ $key ] ) ? trim( (string) wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Create or update an account.
	 *
	 * @return void
	 */
	public static function ajax_save() {
		self::authorize();

		$id   = WQMS_Account::sanitize_id( self::posted( 'account' ) );
		$data = array(
			'name' => self::posted( 'name' ),
		);

		if ( '' !== $id ) {
			$data['id'] = $id;
		}

		$notes = array();

		foreach ( WQMS_Account::ENVIRONMENTS as $environment ) {
			$app_id = self::posted( $environment . '_app_id' );

			$data['credentials'][ $environment ] = array(
				'app_id'      => $app_id,
				'app_secret'  => self::posted( $environment . '_app_secret' ),
				'webhook_key' => self::posted( $environment . '_webhook_key' ),
			);

			if ( ! WQMS_Account::app_id_fits_environment( $app_id, $environment ) ) {
				$notes[] = sprintf(
					/* translators: %s: Sandbox or Production. */
					__( 'The %s application ID does not look like one from that environment. Check you copied it from the right tab of the Developer Console.', 'woocommerce-square-multi-store' ),
					WQMS_Environment::label( $environment )
				);
			}
		}

		$saved = WQMS_Account::save_account( $data );

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
		}

		WQMS::log( sprintf( 'Square account %s was saved by user %d.', $saved, get_current_user_id() ), 'info' );

		wp_send_json_success(
			array(
				'message' => trim( __( 'Account saved.', 'woocommerce-square-multi-store' ) . ' ' . implode( ' ', $notes ) ),
				'warn'    => ! empty( $notes ),
				'html'    => self::render_list(),
			)
		);
	}

	/**
	 * Rename an account. Only the name is sent, so its credentials are untouched.
	 *
	 * @return void
	 */
	public static function ajax_rename() {
		self::authorize();

		$id = WQMS_Account::sanitize_id( self::posted( 'account' ) );

		if ( '' === $id || null === WQMS_Account::get_account( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'That Square account no longer exists.', 'woocommerce-square-multi-store' ) ) );
		}

		$saved = WQMS_Account::save_account(
			array(
				'id'   => $id,
				'name' => self::posted( 'name' ),
			)
		);

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Account renamed.', 'woocommerce-square-multi-store' ),
				'html'    => self::render_list(),
			)
		);
	}

	/**
	 * Delete an account that no store uses.
	 *
	 * @return void
	 */
	public static function ajax_delete() {
		self::authorize();

		$deleted = WQMS_Account::delete_account( WQMS_Account::sanitize_id( self::posted( 'account' ) ) );

		if ( is_wp_error( $deleted ) ) {
			wp_send_json_error( array( 'message' => $deleted->get_error_message() ) );
		}

		WQMS::log( sprintf( 'A Square account was deleted by user %d.', get_current_user_id() ), 'info' );

		wp_send_json_success(
			array(
				'message' => __( 'Account deleted.', 'woocommerce-square-multi-store' ),
				'html'    => self::render_list(),
			)
		);
	}

	/**
	 * Choose the account a store belongs to.
	 *
	 * @return void
	 */
	public static function ajax_assign_store() {
		self::authorize();

		$moved = WQMS_Account::set_store_account( self::posted( 'store' ), self::posted( 'account' ) );

		if ( is_wp_error( $moved ) ) {
			wp_send_json_error( array( 'message' => $moved->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'The store now belongs to that Square account.', 'woocommerce-square-multi-store' ) ) );
	}

	/**
	 * Check an account's setup and say, in plain words, what is fine and what is not.
	 *
	 * Only what can be known is reported: whether the credentials are complete, whether the IDs look like they belong to the mode,
	 * whether a webhook key is saved, and, through each connected store, what Square itself says about its token. Square does
	 * not offer a way to test an application ID and secret on their own, so a store's live connection is the proof.
	 *
	 * @return void
	 */
	public static function ajax_check() {
		self::authorize();

		$id      = WQMS_Account::sanitize_id( self::posted( 'account' ) );
		$account = WQMS_Account::get_account( $id );

		if ( ! $account ) {
			wp_send_json_error( array( 'message' => __( 'That Square account no longer exists.', 'woocommerce-square-multi-store' ) ) );
		}

		$environment = WQMS::get_environment();
		$label       = WQMS_Environment::label( $environment );
		$results     = array();
		$add         = static function ( $level, $text ) use ( &$results ) {
			$results[] = array( $level, $text );
		};

		if ( ! WQMS::encryption_available() ) {
			$add( 'bad', __( 'Credentials cannot be stored: define WQMS_ENCRYPTION_KEY in wp-config.php.', 'woocommerce-square-multi-store' ) );
		}

		$credentials = WQMS_Account::get_credentials( $id, $environment );
		$state       = WQMS_Account::credential_state( $id, $environment );

		if ( 'complete' === $state ) {
			$add( 'ok', sprintf( /* translators: %s: Sandbox or Production. */ __( '%s application ID and secret are saved.', 'woocommerce-square-multi-store' ), $label ) );

			if ( ! WQMS_Account::app_id_fits_environment( $credentials['app_id'], $environment ) ) {
				$add( 'warn', sprintf( /* translators: %s: Sandbox or Production. */ __( 'The application ID does not look like a %s one. Check it was copied from the right tab of the Developer Console.', 'woocommerce-square-multi-store' ), $label ) );
			}
		} else {
			$add( 'bad', sprintf( /* translators: %s: Sandbox or Production. */ __( 'The %s application ID and secret are not both saved, so stores cannot connect in this mode.', 'woocommerce-square-multi-store' ), $label ) );
		}

		if ( '' !== $credentials['webhook_key'] ) {
			$add( 'ok', __( 'A webhook signature key is saved.', 'woocommerce-square-multi-store' ) );
		} else {
			$add( 'warn', __( 'No webhook signature key is saved, so notifications from this application are rejected.', 'woocommerce-square-multi-store' ) );
		}

		$last = WQMS_Account::last_webhook( $id );

		$add(
			$last > 0 ? 'ok' : 'info',
			$last > 0
				/* translators: %s: how long ago. */
				? sprintf( __( 'The last genuine webhook arrived %s ago.', 'woocommerce-square-multi-store' ), human_time_diff( $last, time() ) )
				: __( 'No webhook has arrived yet. Subscribe the application to the events listed in its editor.', 'woocommerce-square-multi-store' )
		);

		$stores = WQMS_Account::get_stores_for_account( $id );

		if ( empty( $stores ) ) {
			$add( 'info', __( 'No store uses this account yet, so there is no connection to check. Choose it on a store, then connect that store.', 'woocommerce-square-multi-store' ) );
		}

		foreach ( $stores as $store ) {
			$connection = WQMS_Store::get_connection( $store, $environment );

			if ( '' === $connection['access_token'] ) {
				$add( 'info', sprintf( /* translators: %s: store name. */ __( '%s is not connected in this mode yet.', 'woocommerce-square-multi-store' ), $store['name'] ) );
				continue;
			}

			if ( ! WQMS_OAuth::token_matches_application( $connection, $credentials ) ) {
				$add( 'bad', sprintf( /* translators: %s: store name. */ __( '%s was connected with a different Square application than this account uses now. Reconnect that store.', 'woocommerce-square-multi-store' ), $store['name'] ) );
				continue;
			}

			$scopes = WQMS_OAuth::get_granted_scopes( $store );

			if ( is_wp_error( $scopes ) ) {
				$entries = WQMS_Square_API::get_error_entries( $scopes );
				$detail  = WQMS_Square_API::summarize_errors( $entries );
				$data    = $scopes->get_error_data();

				$add(
					'bad',
					sprintf(
						/* translators: 1: store name, 2: what Square answered. */
						__( 'Square did not accept the connection of %1$s%2$s. Reconnect that store.', 'woocommerce-square-multi-store' ),
						$store['name'],
						'' !== $detail ? ' (' . ( isset( $data['status'] ) ? 'HTTP ' . (int) $data['status'] . ', ' : '' ) . $detail . ')' : ''
					)
				);
				continue;
			}

			$missing = array_values( array_diff( WQMS_OAuth::get_scopes(), $scopes ) );

			if ( empty( $missing ) ) {
				$add( 'ok', sprintf( /* translators: %s: store name. */ __( '%s: Square accepts the connection and all requested permissions are granted.', 'woocommerce-square-multi-store' ), $store['name'] ) );
			} else {
				$add(
					'warn',
					sprintf(
						/* translators: 1: store name, 2: permission names. */
						__( '%1$s is connected, but these permissions were not granted: %2$s. Reconnect the store and approve every permission.', 'woocommerce-square-multi-store' ),
						$store['name'],
						implode( ', ', $missing )
					)
				);
			}
		}

		ob_start();
		echo '<ul class="wqms-account__results">';

		foreach ( $results as $row ) {
			printf(
				'<li class="is-%1$s"><span class="wqms-account__mark" aria-hidden="true">%2$s</span> %3$s</li>',
				esc_attr( $row[0] ),
				esc_html( 'ok' === $row[0] ? "\u{2713}" : ( 'bad' === $row[0] ? "\u{2717}" : ( 'warn' === $row[0] ? '!' : 'i' ) ) ),
				esc_html( $row[1] )
			);
		}

		echo '</ul>';

		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}
}
