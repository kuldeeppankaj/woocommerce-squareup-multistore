<?php
/**
 * Plugin orchestrator and plugin-wide primitives.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 *
 * Acts as the orchestrator (loading classes and registering hooks) and owns the
 * plugin-wide primitives every other class needs: settings access, authenticated
 * encryption, logging and currency conversion.
 *
 * No Square business logic lives here.
 */
final class WQMS {

	/** Option holding the plugin settings (also the gateway's settings option). */
	const SETTINGS_OPTION = 'woocommerce_wqms_square_settings';

	/** Option holding the stored plugin version. */
	const VERSION_OPTION = 'wqms_version';

	/** WooCommerce logger source. */
	const LOG_SOURCE = 'woocommerce-square-multi-store';

	/** WooCommerce payment gateway ID. */
	const GATEWAY_ID = 'wqms_square';

	/** Cron hook for proactive OAuth token maintenance. */
	const CRON_HOOK = 'wqms_token_maintenance';

	/** Prefix used for all ciphertext produced by this plugin. */
	const CIPHER_PREFIX = 'wqms1:';

	/**
	 * Singleton instance.
	 *
	 * @var WQMS|null
	 */
	private static $instance = null;

	/**
	 * Cached settings array.
	 *
	 * @var array|null
	 */
	private static $settings_cache = null;

	/**
	 * Cached derived encryption key.
	 *
	 * @var string|null
	 */
	private static $key_cache = null;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return WQMS
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor. Loads dependencies and registers hooks.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Load plugin classes.
	 *
	 * @return void
	 */
	private function includes() {
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-store.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-account.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-availability.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-selector.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-hours.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-hours-sync.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-hours-admin.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-locator.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-pricing.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-roles.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-notifications.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-square-api.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-oauth.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-gateway.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-webhooks.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-delivery.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-auth.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-payment-log.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-sync-log.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-debug-log.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-order-status.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-test-mode.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-square-customers.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-order-sync.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-environment.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-order-list.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-order-type.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-qr.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-admin.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-emails.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-invoice.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-square-invoice.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-invoice-admin.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-invoice-lab.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-payment.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-actions.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-screen.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-visibility.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-products.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-prepay.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-catering-pickup.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-email-templates.php';

		if ( is_admin() ) {
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-admin.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-ui.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-accounts-admin.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-health.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-store-admin.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-customers.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-importer.php';
			require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-owner-menu.php';
		}
	}

	/**
	 * Register WordPress and WooCommerce hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'remember_rest_route' ), 10, 3 );
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateway' ) );
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_blocks_support' ) );

		WQMS_Store::init();
		WQMS_Account::init();
		WQMS_Availability::init();
		WQMS_Selector::init();
		WQMS_Hours::init();
		WQMS_Hours_Sync::init();
		WQMS_Hours_Admin::init();
		WQMS_Locator::init();
		WQMS_Pricing::init();
		WQMS_Roles::init();
		WQMS_Notifications::init();
		WQMS_OAuth::init();
		WQMS_Webhooks::init();
		WQMS_Delivery::init();
		WQMS_Auth::init();
		WQMS_Payment_Log::init();
		WQMS_Sync_Log::init();
		WQMS_Order_Status::init();
		WQMS_Test_Mode::init();
		WQMS_Order_Sync::init();
		WQMS_Environment::init();
		WQMS_Order_List::init();
		WQMS_Order_Type::init();
		WQMS_Catering_QR::init();
		WQMS_Catering::init();
		WQMS_Catering_Admin::init();
		WQMS_Catering_Emails::init();
		WQMS_Catering_Invoice::init();
		WQMS_Square_Invoice::init();
		WQMS_Invoice_Admin::init();
		WQMS_Invoice_Lab::init();
		WQMS_Catering_Payment::init();
		WQMS_Catering_Actions::init();
		WQMS_Catering_Screen::init();
		WQMS_Catering_Visibility::init();
		WQMS_Catering_Products::init();
		WQMS_Catering_Prepay::init();
		WQMS_Catering_Pickup::init();
		WQMS_Email_Templates::init();

		if ( is_admin() ) {
			WQMS_Admin::init();
			WQMS_Accounts_Admin::init();
			WQMS_Health::init();
			WQMS_Store_Admin::init();
			WQMS_Customers::init();
			WQMS_Importer::init();
			WQMS_Owner_Menu::init();
		}
	}

	/**
	 * Bring stored data up to date after the plugin files are replaced.
	 *
	 * Uploading new files does not fire the activation hook, so anything the new
	 * version needs in the database has to be reconciled here. In particular the
	 * availability terms are normally created when a store is saved, which would
	 * leave stores created by an earlier version without one.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		$stored = (string) get_option( self::VERSION_OPTION, '' );

		if ( WQMS_VERSION === $stored ) {
			return;
		}

		WQMS_Availability::sync_terms();
		WQMS_Pricing::install_table();
		WQMS_Roles::install_role();
		WQMS_Payment_Log::install();
		WQMS_Sync_Log::install();
		$this->migrate_webhook_key();

		update_option( self::VERSION_OPTION, WQMS_VERSION );

		self::log(
			sprintf( 'Reconciled plugin data after an update from %s.', '' === $stored ? 'an unknown version' : $stored ),
			'info'
		);
	}

	/**
	 * Give the active environment the webhook key that used to be shared.
	 *
	 * The single key was working for whichever environment was active, so it is
	 * copied to that environment's own field, once, and only where that field is
	 * empty. The old value is left in place as a fallback.
	 *
	 * @return void
	 */
	private function migrate_webhook_key() {
		$settings = get_option( self::SETTINGS_OPTION, array() );

		if ( ! is_array( $settings ) || empty( $settings['webhook_signature_key'] ) ) {
			return;
		}

		$field = 'webhook_signature_key_' . ( isset( $settings['environment'] ) && 'production' === $settings['environment'] ? 'production' : 'sandbox' );

		if ( ! empty( $settings[ $field ] ) ) {
			return;
		}

		$settings[ $field ] = $settings['webhook_signature_key'];
		update_option( self::SETTINGS_OPTION, $settings );
		self::flush_settings_cache();
	}

	/**
	 * Load the plugin text domain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'woocommerce-square-multi-store', false, dirname( WQMS_PLUGIN_BASENAME ) . '/languages' );
	}

	/**
	 * Register the payment gateway with WooCommerce.
	 *
	 * @param array $gateways Registered gateway class names.
	 * @return array
	 */
	public function register_gateway( $gateways ) {
		$gateways[] = 'WQMS_Gateway';

		return $gateways;
	}

	/**
	 * Register the WooCommerce Blocks checkout integration.
	 *
	 * @return void
	 */
	public function register_blocks_support() {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}

		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-blocks.php';

		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			static function ( $registry ) {
				$registry->register( new WQMS_Blocks_Support() );
			}
		);
	}

	/**
	 * Whether WooCommerce is active and loaded.
	 *
	 * @return bool
	 */
	public static function woocommerce_is_active() {
		return class_exists( 'WooCommerce' ) && class_exists( 'WC_Payment_Gateway' );
	}

	/**
	 * Admin notice shown when WooCommerce is unavailable.
	 *
	 * @return void
	 */
	public static function render_missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		esc_html_e( 'WooCommerce Square Multi-Store requires WooCommerce to be installed and active.', 'woocommerce-square-multi-store' );
		echo '</p></div>';
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'enabled'               => 'no',
			'title'                 => __( 'Credit / Debit Card', 'woocommerce-square-multi-store' ),
			'description'           => __( 'Pay securely with your card. Your payment is processed by Square.', 'woocommerce-square-multi-store' ),
			'environment'           => 'sandbox',
			'sandbox_app_id'        => '',
			'sandbox_app_secret'    => '',
			'production_app_id'     => '',
			'production_app_secret' => '',
			'webhook_signature_key' => '',
			'webhook_signature_key_sandbox'    => '',
			'webhook_signature_key_production' => '',
			'logging'               => 'no',
			'sync_log'              => 'yes',
			'business_abn'          => '',
			'catering_default_deposit' => '10',
			'catering_prepay_enabled' => 'no',
			'catering_prepay_reminder_minutes' => '60',
			'catering_prepay_cancel_minutes' => '1440',
			'catering_prepay_settle_at_ready' => 'no',
			'catering_test_mode'    => 'no',
			'catering_max_per_visitor_hour' => '5',
			'catering_max_per_customer_day' => '0',
			'catering_max_per_day'  => '0',
			'sync_log_days'         => '30',
			'notify_new_order'      => 'yes',
			'notify_status_change'  => 'yes',
			'notify_refund'         => 'yes',
		);
	}

	/**
	 * Retrieve all plugin settings, merged over defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		if ( null === self::$settings_cache ) {
			$stored               = get_option( self::SETTINGS_OPTION, array() );
			self::$settings_cache = wp_parse_args( is_array( $stored ) ? $stored : array(), self::default_settings() );
		}

		return self::$settings_cache;
	}

	/**
	 * Retrieve a single setting.
	 *
	 * @param string $key           Setting key.
	 * @param mixed  $default_value Fallback when the key is absent.
	 * @return mixed
	 */
	public static function get_setting( $key, $default_value = '' ) {
		$settings = self::get_settings();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default_value;
	}

	/**
	 * Flush the in-memory settings cache.
	 *
	 * @return void
	 */
	public static function flush_settings_cache() {
		self::$settings_cache = null;
	}

	/**
	 * Current Square environment.
	 *
	 * @return string Either 'sandbox' or 'production'.
	 */
	public static function get_environment() {
		return 'production' === self::get_setting( 'environment', 'sandbox' ) ? 'production' : 'sandbox';
	}

	/**
	 * Reduce any value to 'sandbox' or 'production'; null means the active one.
	 *
	 * @param string|null $environment Environment.
	 * @return string
	 */
	public static function normalize_environment( $environment = null ) {
		if ( null === $environment || '' === $environment ) {
			return self::get_environment();
		}

		return 'production' === $environment ? 'production' : 'sandbox';
	}

	/**
	 * The environment recorded on an order when it was paid.
	 *
	 * @param WC_Order $order Order.
	 * @return string 'sandbox', 'production', or '' when none was recorded.
	 */
	public static function get_order_environment( $order ) {
		$recorded = $order instanceof WC_Order ? (string) $order->get_meta( '_wqms_environment', true ) : '';

		return in_array( $recorded, array( 'sandbox', 'production' ), true ) ? $recorded : '';
	}

	/**
	 * Whether an order was paid in a different environment from the one now active.
	 *
	 * An order with no recorded environment is never a mismatch, so orders that
	 * pre-date the record behave exactly as they always have.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function order_environment_mismatch( $order ) {
		$recorded = self::get_order_environment( $order );

		return '' !== $recorded && $recorded !== self::get_environment();
	}

	/**
	 * Whether the plugin is operating against the Square sandbox.
	 *
	 * @return bool
	 */
	public static function is_sandbox() {
		return 'sandbox' === self::get_environment();
	}

	/**
	 * The REST route currently being dispatched, if any.
	 *
	 * @var string
	 */
	private static $rest_route = '';

	/**
	 * Record the REST route being dispatched.
	 *
	 * Read by is_store_api_request(). The route is taken from the request object
	 * rather than the URL, so it is correct whatever the permalink structure.
	 *
	 * @param mixed            $result  Short-circuit value, passed through untouched.
	 * @param WP_REST_Server   $server  REST server.
	 * @param WP_REST_Request  $request Request being dispatched.
	 * @return mixed
	 */
	public static function remember_rest_route( $result, $server, $request ) {
		if ( $request instanceof WP_REST_Request ) {
			self::$rest_route = (string) $request->get_route();
		}

		return $result;
	}

	/**
	 * Whether the current request is being served by the WooCommerce Store API.
	 *
	 * The Store API is what the Blocks cart and checkout talk to. It turns any
	 * error raised during cart validation into an HTTP 409 that the client is
	 * expected to resolve by refetching -- so validation meant for the classic
	 * checkout, which a customer clears by reading a notice and acting on it,
	 * must not run here.
	 *
	 * @return bool
	 */
	public static function is_store_api_request() {
		if ( '' !== self::$rest_route ) {
			return 0 === strpos( self::$rest_route, '/wc/store/' );
		}

		// Before dispatch, fall back to the requested path.
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		return false !== strpos( $uri, '/wc/store/' );
	}

	/**
	 * Base URL of the Square API for the active environment.
	 *
	 * @return string
	 */
	public static function api_base_url() {
		return self::is_sandbox() ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
	}

	/**
	 * URL of the Square Web Payments SDK for the active environment.
	 *
	 * @return string
	 */
	public static function sdk_url() {
		return self::is_sandbox() ? 'https://sandbox.web.squarecdn.com/v1/square.js' : 'https://web.squarecdn.com/v1/square.js';
	}

	/**
	 * OAuth redirect URL that must be registered in the Square application dashboard.
	 *
	 * @return string
	 */
	public static function oauth_callback_url() {
		return rest_url( 'wqms/v1/oauth/callback' );
	}

	/**
	 * Webhook notification URL registered in the Square application dashboard.
	 *
	 * Square signs each notification using the exact URL configured there, so the
	 * same value is used for signature verification.
	 *
	 * @return string
	 */
	public static function webhook_url() {
		$override = (string) self::get_setting( 'webhook_url_override', '' );

		return '' !== $override ? $override : rest_url( 'wqms/v1/webhook' );
	}

	/* ---------------------------------------------------------------------
	 * Authenticated encryption
	 * ------------------------------------------------------------------ */

	/**
	 * Whether credential encryption is available.
	 *
	 * Requires the WQMS_ENCRYPTION_KEY constant. The key is deliberately never
	 * generated automatically nor stored in the database.
	 *
	 * @return bool
	 */
	public static function encryption_available() {
		return '' !== self::encryption_key();
	}

	/**
	 * Derive the 32-byte encryption key from the configured constant.
	 *
	 * @return string Raw key, or an empty string when unavailable.
	 */
	private static function encryption_key() {
		if ( null !== self::$key_cache ) {
			return self::$key_cache;
		}

		self::$key_cache = '';

		if ( ! defined( 'WQMS_ENCRYPTION_KEY' ) ) {
			return self::$key_cache;
		}

		$raw = (string) constant( 'WQMS_ENCRYPTION_KEY' );

		if ( strlen( $raw ) < 32 ) {
			return self::$key_cache;
		}

		// Derive a fixed-length key so any sufficiently long secret is usable.
		self::$key_cache = sodium_crypto_generichash( $raw, 'wqms-credential-key', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES );

		return self::$key_cache;
	}

	/**
	 * Encrypt a credential using XChaCha20-Poly1305 authenticated encryption.
	 *
	 * @param string $plaintext Value to encrypt.
	 * @return string Portable ciphertext, or an empty string on failure.
	 */
	public static function encrypt( $plaintext ) {
		$plaintext = (string) $plaintext;

		if ( '' === $plaintext ) {
			return '';
		}

		$key = self::encryption_key();

		if ( '' === $key ) {
			self::log( 'Refusing to encrypt a credential: WQMS_ENCRYPTION_KEY is not configured.', 'error' );

			return '';
		}

		try {
			$nonce      = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $plaintext, self::CIPHER_PREFIX, $nonce, $key );
		} catch ( Exception $e ) {
			self::log( 'Credential encryption failed.', 'error' );

			return '';
		}

		return self::CIPHER_PREFIX . base64_encode( $nonce . $ciphertext );
	}

	/**
	 * Decrypt a credential produced by self::encrypt().
	 *
	 * @param string $ciphertext Stored ciphertext.
	 * @return string Plaintext, or an empty string when the value cannot be decrypted.
	 */
	public static function decrypt( $ciphertext ) {
		$ciphertext = (string) $ciphertext;

		if ( '' === $ciphertext || 0 !== strpos( $ciphertext, self::CIPHER_PREFIX ) ) {
			return '';
		}

		$key = self::encryption_key();

		if ( '' === $key ) {
			return '';
		}

		$payload = base64_decode( substr( $ciphertext, strlen( self::CIPHER_PREFIX ) ), true );

		if ( false === $payload || strlen( $payload ) <= SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES ) {
			return '';
		}

		$nonce = substr( $payload, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		$body  = substr( $payload, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );

		try {
			$plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( $body, self::CIPHER_PREFIX, $nonce, $key );
		} catch ( Exception $e ) {
			return '';
		}

		// A false return means the ciphertext failed authentication, e.g. the key changed.
		return false === $plaintext ? '' : $plaintext;
	}

	/**
	 * Whether a stored value is ciphertext produced by this plugin.
	 *
	 * @param string $value Stored value.
	 * @return bool
	 */
	public static function is_encrypted( $value ) {
		return is_string( $value ) && 0 === strpos( $value, self::CIPHER_PREFIX );
	}

	/* ---------------------------------------------------------------------
	 * Logging
	 * ------------------------------------------------------------------ */

	/**
	 * Whether logging is enabled.
	 *
	 * @return bool
	 */
	public static function logging_enabled() {
		return 'yes' === self::get_setting( 'logging', 'no' );
	}

	/**
	 * Write a message to the WooCommerce log.
	 *
	 * Callers are responsible for passing already-safe messages: never pass
	 * tokens, secrets, keys, card data or raw API payloads.
	 *
	 * @param string $message Safe, human-readable message.
	 * @param string $level   WooCommerce log level.
	 * @return void
	 */
	public static function log( $message, $level = 'info' ) {
		if ( ! self::logging_enabled() || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->log( $level, (string) $message, array( 'source' => self::LOG_SOURCE ) );
	}

	/* ---------------------------------------------------------------------
	 * Currency helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Number of decimal places Square uses for a currency.
	 *
	 * @param string $currency ISO 4217 currency code.
	 * @return int
	 */
	public static function currency_exponent( $currency ) {
		$currency = strtoupper( (string) $currency );

		$zero_decimal  = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
		$three_decimal = array( 'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' );

		if ( in_array( $currency, $zero_decimal, true ) ) {
			return 0;
		}

		if ( in_array( $currency, $three_decimal, true ) ) {
			return 3;
		}

		return 2;
	}

	/**
	 * Convert a decimal amount into Square's smallest-denomination integer.
	 *
	 * @param float|string $amount   Decimal amount.
	 * @param string       $currency ISO 4217 currency code.
	 * @return int
	 */
	public static function to_minor_units( $amount, $currency ) {
		return (int) round( (float) $amount * pow( 10, self::currency_exponent( $currency ) ) );
	}

	/**
	 * Convert Square's smallest-denomination integer back into a decimal amount.
	 *
	 * @param int    $minor    Amount in the smallest denomination.
	 * @param string $currency ISO 4217 currency code.
	 * @return float
	 */
	public static function from_minor_units( $minor, $currency ) {
		return (float) ( (int) $minor / pow( 10, self::currency_exponent( $currency ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Activation routine.
	 *
	 * Registers defaults only. It never contacts Square and never modifies
	 * existing products or orders.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( self::SETTINGS_OPTION, false ) ) {
			add_option( self::SETTINGS_OPTION, self::default_settings() );
		}

		if ( false === get_option( 'wqms_stores', false ) ) {
			add_option( 'wqms_stores', array() );
		}

		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-pricing.php';
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-roles.php';
		WQMS_Pricing::install_table();
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-payment-log.php';
		WQMS_Payment_Log::install();
		WQMS_Payment_Log::schedule_cleanup();
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-sync-log.php';
		WQMS_Sync_Log::install();
		WQMS_Sync_Log::schedule_cleanup();

		update_option( self::VERSION_OPTION, WQMS_VERSION );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::CRON_HOOK );
		}
	}

	/**
	 * Deactivation routine. Configuration and orders are left untouched, and
	 * seller OAuth authorizations are never revoked automatically.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_clear_scheduled_hook( 'wqms_payment_log_cleanup' );
		wp_clear_scheduled_hook( 'wqms_sync_log_cleanup' );
		wp_clear_scheduled_hook( 'wqms_catering_catch_up' );
		wp_clear_scheduled_hook( 'wqms_prepay_sweep' );
		wp_clear_scheduled_hook( 'wqms_pickup_reminders' );
		wp_clear_scheduled_hook( 'wqms_hours_sync' );
	}
}
