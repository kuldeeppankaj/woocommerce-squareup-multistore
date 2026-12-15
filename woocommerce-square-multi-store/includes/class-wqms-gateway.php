<?php
/**
 * WooCommerce payment gateway.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * A single Square payment method that routes each order to the Square seller
 * account and location belonging to the order's pickup store.
 *
 * Customers see one payment method. The seller is resolved server-side from the
 * order's products; nothing about routing, amounts or credentials is taken from
 * the browser.
 */
class WQMS_Gateway extends WC_Payment_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = WQMS::GATEWAY_ID;
		$this->has_fields         = true;
		$this->method_title       = __( 'Square Multi-Store', 'woocommerce-square-multi-store' );
		$this->method_description = __( 'Take card payments with Square, routing each order to the Square account and location of the pickup store its products belong to.', 'woocommerce-square-multi-store' );
		$this->supports           = array( 'products', 'refunds' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_assets' ) );
	}

	/* ---------------------------------------------------------------------
	 * Admin settings
	 * ------------------------------------------------------------------ */

	/**
	 * Define the gateway settings fields.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'               => array(
				'title'   => __( 'Enable/Disable', 'woocommerce-square-multi-store' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Square Multi-Store', 'woocommerce-square-multi-store' ),
				'default' => 'no',
			),
			'title'                 => array(
				'title'       => __( 'Title', 'woocommerce-square-multi-store' ),
				'type'        => 'text',
				'description' => __( 'The payment method name shown to customers at checkout.', 'woocommerce-square-multi-store' ),
				'default'     => __( 'Credit / Debit Card', 'woocommerce-square-multi-store' ),
				'desc_tip'    => true,
			),
			'description'           => array(
				'title'       => __( 'Description', 'woocommerce-square-multi-store' ),
				'type'        => 'textarea',
				'description' => __( 'The text shown beneath the payment method name at checkout.', 'woocommerce-square-multi-store' ),
				'default'     => __( 'Pay securely with your card. Your payment is processed by Square.', 'woocommerce-square-multi-store' ),
				'desc_tip'    => true,
			),
			'environment_section'   => array(
				'title' => __( 'Square application', 'woocommerce-square-multi-store' ),
				'type'  => 'title',
			),
			'environment'           => array(
				'title'       => __( 'Environment', 'woocommerce-square-multi-store' ),
				'type'        => 'select',
				'description' => __( 'Connections, credentials and payments are kept separate per environment. Switching environments never mixes sandbox and production credentials.', 'woocommerce-square-multi-store' ),
				'default'     => 'sandbox',
				'options'     => array(
					'sandbox'    => __( 'Sandbox', 'woocommerce-square-multi-store' ),
					'production' => __( 'Production', 'woocommerce-square-multi-store' ),
				),
				'custom_attributes' => array(
					'data-wqms-confirm-production' => __( 'Switch to PRODUCTION? Real cards will be charged and real orders will be created. Orders paid in Sandbox cannot be refunded or synced while Production is active. Continue?', 'woocommerce-square-multi-store' ),
				),
			),
			'logging'               => array(
				'title'       => __( 'Logging', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Log events to WooCommerce > Status > Logs', 'woocommerce-square-multi-store' ),
				'description' => __( 'Credentials, tokens and card data are never written to the log.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
			'notifications_section' => array(
				'title'       => __( 'Store notifications', 'woocommerce-square-multi-store' ),
				'type'        => 'title',
				'description' => __( 'Sent to the store that has to fulfil the order: its notification address, and the store owners assigned to it. WooCommerce\'s own customer emails are unaffected.', 'woocommerce-square-multi-store' ),
			),
			'notify_new_order'      => array(
				'title'   => __( 'New order', 'woocommerce-square-multi-store' ),
				'type'    => 'checkbox',
				'label'   => __( 'Tell the store when an order is placed', 'woocommerce-square-multi-store' ),
				'default' => 'yes',
			),
			'notify_status_change'  => array(
				'title'       => __( 'Status change', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Tell the store when an order changes status', 'woocommerce-square-multi-store' ),
				'description' => __( 'Order placement is covered by the new order notification, so it is not repeated here.', 'woocommerce-square-multi-store' ),
				'default'     => 'yes',
			),
			'notify_refund'         => array(
				'title'   => __( 'Refund', 'woocommerce-square-multi-store' ),
				'type'    => 'checkbox',
				'label'   => __( 'Tell the store when an order is refunded', 'woocommerce-square-multi-store' ),
				'default' => 'yes',
			),
			'stores_panel'          => array(
				'type' => 'wqms_stores',
			),
		) + WQMS_Auth::get_consent_form_fields() + WQMS_Test_Mode::get_form_fields() + WQMS_Hours::get_form_fields() + WQMS_Order_Sync::get_form_fields() + WQMS_Square_Customers::get_form_fields() + WQMS_Sync_Log::get_form_fields() + WQMS_Catering::get_form_fields() + WQMS_Catering_Prepay::get_form_fields() + WQMS_Square_Invoice::get_form_fields();
	}

	/**
	 * Render the settings screen.
	 *
	 * Replaces WooCommerce's single form table with a tabbed, card-based layout.
	 * Every field keeps the name, hook and save path it already had: the fields
	 * themselves are still produced by generate_settings_html(), only the markup
	 * around them changes, so process_admin_options() behaves identically.
	 *
	 * @return void
	 */
	public function admin_options() {
		WQMS_Admin::render_settings_page( $this );
	}

	/**
	 * Render a subset of the settings fields as a WooCommerce form table.
	 *
	 * @param array $keys Field keys to render, in order.
	 * @return string
	 */
	public function render_fields( array $keys ) {
		$fields = array_intersect_key( $this->get_form_fields(), array_flip( $keys ) );

		if ( empty( $fields ) ) {
			return '';
		}

		return '<table class="form-table">' . $this->generate_settings_html( $fields, false ) . '</table>';
	}

	/**
	 * Render a field as a hidden input carrying its stored value.
	 *
	 * Used for the credentials of the environment that is not currently in use.
	 * They are not shown, but they must still be submitted: process_admin_options()
	 * reads every field it knows about, so a text field that is absent from the
	 * request would be saved as empty and the stored value lost.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public function render_preserved_field( $key ) {
		return sprintf(
			'<input type="hidden" name="%1$s" value="%2$s" />',
			esc_attr( $this->get_field_key( $key ) ),
			esc_attr( (string) $this->get_option( $key ) )
		);
	}

	/**
	 * Render the store management panel.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field definition.
	 * @return string
	 */
	public function generate_wqms_stores_html( $key, $data ) {
		return WQMS_Admin::render_stores_panel();
	}

	/**
	 * Render a write-only secret field.
	 *
	 * The stored value is never echoed back into the page.
	 *
	 * @param string $key  Field key.
	 * @param array  $data Field definition.
	 * @return string
	 */
	public function generate_wqms_secret_html( $key, $data ) {
		return WQMS_Admin::render_secret_field( $this, $key, $data );
	}

	/**
	 * Validate and encrypt a secret field.
	 *
	 * An empty submission keeps the previously stored value, so the field can be
	 * rendered empty without destroying the saved secret.
	 *
	 * @param string $key   Field key.
	 * @param string $value Submitted value.
	 * @return string Ciphertext to store.
	 */
	public function validate_wqms_secret_field( $key, $value ) {
		$submitted = is_string( $value ) ? trim( wp_unslash( $value ) ) : '';
		$existing  = (string) $this->get_option( $key, '' );

		if ( '' === $submitted ) {
			return $existing;
		}

		if ( ! WQMS::encryption_available() ) {
			WC_Admin_Settings::add_error(
				__( 'The secret was not saved: define the WQMS_ENCRYPTION_KEY constant in wp-config.php first.', 'woocommerce-square-multi-store' )
			);

			return $existing;
		}

		$ciphertext = WQMS::encrypt( $submitted );

		if ( '' === $ciphertext ) {
			WC_Admin_Settings::add_error( __( 'The secret could not be encrypted and was not saved.', 'woocommerce-square-multi-store' ) );

			return $existing;
		}

		return $ciphertext;
	}

	/**
	 * Persist settings and flush the cached copy.
	 *
	 * @return bool
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();
		WQMS::flush_settings_cache();

		return $saved;
	}

	/* ---------------------------------------------------------------------
	 * Availability
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the gateway can be offered for the current cart or order.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}

		if ( ! WQMS::encryption_available() ) {
			return false;
		}

		// The settings screen must be able to show the gateway regardless of cart state, once any Square account has an application ID.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return WQMS_Account::any_app_id();
		}

		$store = $this->get_context_store();

		if ( is_wp_error( $store ) || ! WQMS_Store::is_connected( $store ) ) {
			return false;
		}

		// The card form needs the application ID of the Square account this store belongs to.
		if ( '' === WQMS_Account::for_store( $store )['app_id'] ) {
			return false;
		}

		return ! is_wp_error( $this->check_currency( $store, get_woocommerce_currency() ) );
	}

	/**
	 * Resolve the store for the current frontend context.
	 *
	 * Uses the order being paid on the order-pay page, and the cart otherwise.
	 *
	 * @return array|WP_Error
	 */
	private function get_context_store() {
		global $wp;

		if ( ! empty( $wp->query_vars['order-pay'] ) ) {
			$order = wc_get_order( absint( $wp->query_vars['order-pay'] ) );

			if ( $order ) {
				return WQMS_Store::resolve_from_order( $order );
			}
		}

		return WQMS_Store::resolve_from_cart();
	}

	/**
	 * Verify the order currency is the one the Square location transacts in.
	 *
	 * No conversion is attempted.
	 *
	 * @param array  $store    Store record.
	 * @param string $currency WooCommerce currency code.
	 * @return true|WP_Error
	 */
	private function check_currency( array $store, $currency ) {
		$connection = WQMS_Store::get_connection( $store );

		if ( '' === $connection['currency'] ) {
			// The location currency is unknown; Square will reject a mismatch itself.
			return true;
		}

		if ( strtoupper( (string) $currency ) === strtoupper( $connection['currency'] ) ) {
			return true;
		}

		return new WP_Error(
			'wqms_currency_mismatch',
			__( 'This order cannot be paid online because the store currency does not match the Square location currency.', 'woocommerce-square-multi-store' ),
			array(
				'store_currency'    => $currency,
				'location_currency' => $connection['currency'],
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Checkout rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Enqueue the Web Payments SDK and the checkout script.
	 *
	 * Loaded only on the checkout, and only when the gateway can actually be used.
	 *
	 * @return void
	 */
	public function enqueue_checkout_assets() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}

		/*
		 * The Blocks checkout has its own payment method script; this one drives
		 * the classic checkout's jQuery form and has nothing to do there. Loading
		 * it anyway put a second copy of the Square SDK on the page, ahead of
		 * WooCommerce's own checkout bundle in the footer.
		 */
		if ( self::is_block_checkout() ) {
			return;
		}

		if ( ! $this->is_available() ) {
			return;
		}

		$this->register_assets();
		wp_enqueue_script( 'wqms-square-checkout' );
	}

	/**
	 * Whether the checkout page is built from the checkout block.
	 *
	 * @return bool
	 */
	private static function is_block_checkout() {
		if ( ! class_exists( 'WC_Blocks_Utils' ) || ! function_exists( 'wc_get_page_id' ) ) {
			return false;
		}

		return WC_Blocks_Utils::has_block_in_page( wc_get_page_id( 'checkout' ), 'woocommerce/checkout' );
	}

	/**
	 * Register the checkout scripts and their configuration.
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( wp_script_is( 'wqms-square-checkout', 'registered' ) ) {
			return;
		}

		/*
		 * The Square SDK is NOT registered as a dependency. It is a third-party
		 * script on Square's CDN, and a classic <script src> for it in the footer
		 * blocks every script after it -- including WooCommerce's own checkout
		 * bundle -- for as long as the request takes. Where that request hangs
		 * rather than fails, the checkout never boots and the customer is left
		 * watching a spinner. It is fetched on demand instead, by the script that
		 * needs it, at the moment the card fields are mounted.
		 */
		wp_register_script(
			'wqms-square-checkout',
			WQMS_PLUGIN_URL . 'assets/js/square-checkout.js',
			array(),
			WQMS_VERSION . '.' . (int) filemtime( WQMS_PLUGIN_DIR . 'assets/js/square-checkout.js' ),
			true
		);

		wp_localize_script( 'wqms-square-checkout', 'wqmsCheckoutData', $this->get_frontend_config() );
	}

	/**
	 * Public configuration handed to the browser.
	 *
	 * Contains only values the Web Payments SDK legitimately needs. No token,
	 * secret or key is ever included.
	 *
	 * @return array
	 */
	public function get_frontend_config() {
		$store      = $this->get_context_store();
		$connection = is_wp_error( $store ) ? WQMS_Store::default_connection() : WQMS_Store::get_connection( $store );

		return array(
			'gatewayId'   => $this->id,
			'sdkUrl'      => WQMS::sdk_url(),
			// The application ID of the store's own Square account.
			'appId'       => is_wp_error( $store ) ? '' : WQMS_Account::for_store( $store )['app_id'],
			'locationId'  => $connection['location_id'],
			'environment' => WQMS::get_environment(),
			'currency'    => get_woocommerce_currency(),
			'country'     => $connection['country'],
			'i18n'        => array(
				'genericError'   => __( 'Payment could not be completed. Please check your payment details and try again.', 'woocommerce-square-multi-store' ),
				'sdkError'       => __( 'The secure payment form could not be loaded. Please refresh the page and try again.', 'woocommerce-square-multi-store' ),
				'incompleteCard' => __( 'Please complete your card details.', 'woocommerce-square-multi-store' ),
				'processing'     => __( 'Processing payment…', 'woocommerce-square-multi-store' ),
				'sandboxNotice'  => __( 'Sandbox mode: no real payment will be taken.', 'woocommerce-square-multi-store' ),
			),
		);
	}

	/**
	 * Render the payment fields on the classic checkout.
	 *
	 * Card details are collected by the Square Web Payments SDK inside an iframe,
	 * never by inputs belonging to this site.
	 *
	 * @return void
	 */
	public function payment_fields() {
		$this->register_assets();
		wp_enqueue_script( 'wqms-square-checkout' );

		if ( $this->description ) {
			echo wpautop( wp_kses_post( $this->description ) );
		}

		if ( WQMS::is_sandbox() ) {
			echo '<p class="wqms-sandbox-notice"><strong>' . esc_html__( 'Sandbox mode:', 'woocommerce-square-multi-store' ) . '</strong> ';
			esc_html_e( 'no real payment will be taken.', 'woocommerce-square-multi-store' );
			echo '</p>';
		}

		echo '<div id="wqms-card-container" class="wqms-card-container"></div>';
		echo '<div id="wqms-payment-errors" class="wqms-payment-errors" role="alert" aria-live="polite"></div>';
		echo '<input type="hidden" name="wqms_square_token" id="wqms_square_token" value="" />';
		echo '<input type="hidden" name="wqms_square_verification_token" id="wqms_square_verification_token" value="" />';
	}

	/**
	 * Validate the submitted checkout fields.
	 *
	 * @return bool
	 */
	public function validate_fields() {
		$store = WQMS_Store::resolve_from_cart();

		if ( is_wp_error( $store ) ) {
			wc_add_notice( $store->get_error_message(), 'error' );

			return false;
		}

		if ( '' === $this->get_posted_token() ) {
			wc_add_notice(
				__( 'Your payment details could not be read. Please re-enter your card details and try again.', 'woocommerce-square-multi-store' ),
				'error'
			);

			return false;
		}

		return true;
	}

	/**
	 * Read the single-use payment token submitted by the browser.
	 *
	 * @return string
	 */
	private function get_posted_token() {
		return $this->read_opaque_token( 'wqms_square_token' );
	}

	/**
	 * Read the optional 3-D Secure verification token submitted by the browser.
	 *
	 * @return string
	 */
	private function get_posted_verification_token() {
		return $this->read_opaque_token( 'wqms_square_verification_token' );
	}

	/**
	 * Read an opaque Square token from the request.
	 *
	 * Square's tokens carry a scheme prefix and a base64url-encoded payload —
	 * "cnon:CA4SEHQe…" for a card nonce, "verf:…" for a buyer verification — so
	 * colons, dots, dashes, underscores and padding are all legitimate and the
	 * length runs well past a couple of hundred characters. The check exists to
	 * reject control characters and whitespace, not to second-guess a format
	 * Square owns.
	 *
	 * The token itself is never logged.
	 *
	 * @param string $key Request key to read.
	 * @return string Empty string when absent or malformed.
	 */
	private function read_opaque_token( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce authenticates the checkout request itself; the token is a single-use, non-privileged value.
		if ( ! isset( $_POST[ $key ] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
		$token = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );

		if ( '' === $token ) {
			return '';
		}

		if ( ! preg_match( '/^[A-Za-z0-9_\-:.=]{1,2048}$/', $token ) ) {
			WQMS::log(
				sprintf( 'Rejected a %1$s of an unexpected format (%2$d characters).', $key, strlen( $token ) ),
				'error'
			);

			return '';
		}

		return $token;
	}

	/* ---------------------------------------------------------------------
	 * Payment processing
	 * ------------------------------------------------------------------ */

	/**
	 * Process a payment for an order.
	 *
	 * Every value that matters — the store, the seller, the location, the amount
	 * and the currency — is derived from the WooCommerce order. The only thing
	 * taken from the browser is the single-use Square payment token.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return $this->payment_failure( null, __( 'This order could not be found.', 'woocommerce-square-multi-store' ) );
		}

		// A catering order is paid in parts (deposit, then balance) against this one order.
		// Its pay page offers only what is still due, and a part is never charged twice.
		$catering = WQMS_Catering::is_catering_order( $order );

		// An order that is already paid must never be charged a second time.
		if ( ! $catering && ( $order->is_paid() || '' !== (string) $order->get_meta( '_wqms_square_payment_id', true ) ) ) {
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		if ( ! $order->needs_payment() ) {
			return $this->payment_failure( $order, __( 'This order does not require payment.', 'woocommerce-square-multi-store' ) );
		}

		$currency = $order->get_currency();
		$total    = $catering ? WQMS_Catering_Payment::amount_due( $order ) : (float) $order->get_total();

		if ( $total <= 0 ) {
			return $this->payment_failure( $order, __( 'This order has no payable amount.', 'woocommerce-square-multi-store' ) );
		}

		// Start the payment log entry for this attempt (observation only).
		WQMS_Payment_Log::begin( $order, $total, $currency );

		// Resolve the store from the order itself, never from the request.
		$store = WQMS_Store::resolve_from_order( $order );

		if ( is_wp_error( $store ) ) {
			return $this->payment_failure( $order, $store->get_error_message(), $store->get_error_code() );
		}

		WQMS_Payment_Log::attach_store( $store );

		if ( ! WQMS_Store::is_connected( $store ) ) {
			WQMS::log( sprintf( 'Payment blocked for order %d: store %s has no usable Square connection.', $order->get_id(), $store['id'] ), 'error' );

			return $this->payment_failure(
				$order,
				__( 'This pickup store cannot take online payments at the moment. Please contact us.', 'woocommerce-square-multi-store' ),
				'wqms_store_not_connected'
			);
		}

		$currency_check = $this->check_currency( $store, $currency );

		if ( is_wp_error( $currency_check ) ) {
			WQMS::log( sprintf( 'Payment blocked for order %d: currency mismatch for store %s.', $order->get_id(), $store['id'] ), 'error' );

			return $this->payment_failure( $order, $currency_check->get_error_message(), 'wqms_currency_mismatch' );
		}

		/*
		 * The basket was priced for whichever store was selected while shopping.
		 * Re-derive every line from the store this order is actually being
		 * charged to, so a basket priced for one store can never be charged
		 * through another.
		 */
		$mismatches = $catering ? array() : WQMS_Pricing::audit_order( $order, $store['id'] );

		if ( ! empty( $mismatches ) ) {
			WQMS::log(
				sprintf(
					'Payment blocked for order %d: %d line(s) do not match the pricing for store %s.',
					$order->get_id(),
					count( $mismatches ),
					$store['id']
				),
				'error'
			);

			return $this->payment_failure(
				$order,
				__( 'The prices in your basket are out of date for your chosen pickup store. Please review your basket and try again.', 'woocommerce-square-multi-store' ),
				'wqms_pricing_mismatch'
			);
		}

		$token = $this->get_posted_token();

		if ( '' === $token ) {
			WQMS::log(
				sprintf( 'No usable Square payment token reached the gateway for order %d.', $order->get_id() ),
				'error'
			);

			return $this->payment_failure(
				$order,
				__( 'Your payment details could not be read. Please re-enter your card details and try again.', 'woocommerce-square-multi-store' ),
				'wqms_missing_payment_token'
			);
		}

		$access_token = WQMS_OAuth::get_usable_token( $store );

		if ( is_wp_error( $access_token ) ) {
			WQMS::log( sprintf( 'Payment blocked for order %d: no usable token for store %s.', $order->get_id(), $store['id'] ), 'error' );

			return $this->payment_failure(
				$order,
				__( 'This pickup store cannot take online payments at the moment. Please contact us.', 'woocommerce-square-multi-store' ),
				'wqms_no_usable_access_token'
			);
		}

		$connection      = WQMS_Store::get_connection( $store );
		$amount_minor    = WQMS::to_minor_units( $total, $currency );
		$idempotency_key = $this->build_idempotency_key( $order, $token, $amount_minor, $currency, $catering ? (string) count( WQMS_Catering_Payment::payments( $order ) ) : '' );

		// Record the routing decision before contacting Square, so a timed-out
		// request can still be reconciled against the right seller.
		$order->update_meta_data( '_wqms_store_id', $store['id'] );
		$order->update_meta_data( '_wqms_square_location_id', $connection['location_id'] );
		$order->update_meta_data( '_wqms_square_merchant_id', $connection['merchant_id'] );
		$order->update_meta_data( '_wqms_environment', WQMS::get_environment() );
		$order->update_meta_data( '_wqms_payment_attempt_id', $idempotency_key );
		$order->save();

		$request = array(
			'source_id'       => $token,
			'idempotency_key' => $idempotency_key,
			'amount_money'    => array(
				'amount'   => $amount_minor,
				'currency' => strtoupper( $currency ),
			),
			'location_id'     => $connection['location_id'],
			'autocomplete'    => true,
			'reference_id'    => substr( (string) $order->get_order_number(), 0, 40 ),
			'note'            => $this->build_payment_note( $order ),
		);

		if ( $catering ) {
			// Square payments have no metadata field: the order is named in the note and the reference.
			$request['note'] = WQMS_Catering_Payment::payment_note( $order );
		}

		$billing_email = $order->get_billing_email();

		if ( is_email( $billing_email ) ) {
			$request['buyer_email_address'] = $billing_email;
		}

		$verification_token = $this->get_posted_verification_token();

		if ( '' !== $verification_token ) {
			$request['verification_token'] = $verification_token;
		}

		/*
		 * Optional: pay against a Square order made first, so the order and its payment
		 * are one paid record. Off by default. It returns '' whenever it cannot be used,
		 * and the payment is then made exactly as it always was.
		 */
		// A catering payment is linked to a Square order only when it pays the whole order total: Square
		// refuses a payment smaller than the order it is made against (ORDER_TOTAL_MISMATCH). A deposit or
		// balance is therefore always a standalone payment; the one Square order is pushed at Preparing.
		$catering_order_minor = $catering ? WQMS::to_minor_units( $order->get_total(), $currency ) : 0;
		$link_allowed         = ! $catering || $amount_minor === $catering_order_minor;
		$linked_order_id      = $link_allowed ? WQMS_Order_Sync::maybe_create_linked_order( $order, $store, $access_token, $connection ) : '';

		// A deposit or balance cannot be paid against the full order, so it gets a small Square order of its own,
		// naming the order, the customer and the items, instead of showing as a nameless receipt.
		$payment_order_id = '';

		// On by default (setting "Receipt for each catering payment", it needs the order link): a Square order of its own for
		// each part payment is what gives it a Square receipt number, with the GST and the catering order named on it. A
		// receipt is never edited afterwards: the balance payment makes a new one. Return false from the filter to turn it off.
		if ( $catering && ! $link_allowed && WQMS_Order_Sync::catering_receipts_enabled() && apply_filters( 'wqms_catering_payment_creates_order', true, $order ) ) {
			$payment_order_id = WQMS_Order_Sync::create_payment_order( $order, $store, $access_token, $connection, $amount_minor );
			$linked_order_id  = $payment_order_id;
		}

		if ( $catering ) {
			WQMS_Order_Sync::trace(
				$order,
				'info',
				'catering_payment_link',
				'' !== $linked_order_id
					? ( '' !== $payment_order_id
						? sprintf( 'Paying %1$s of an order total of %2$s (minor units) against its own Square order %3$s, which names the order, the customer and the items.', $amount_minor, $catering_order_minor, $linked_order_id )
						: sprintf( 'Paying %s (minor units) against Square order %s: it is the whole order total.', $amount_minor, $linked_order_id ) )
					: ( $link_allowed
						? 'Paying the whole order total without a linked Square order (linking is off, or the order could not be created first).'
						: sprintf( 'Paying %1$s of an order total of %2$s (minor units) as a standalone payment: Square will not take a part payment against an order.', $amount_minor, $catering_order_minor ) ),
				false,
				$linked_order_id
			);
		}

		if ( '' !== $linked_order_id ) {
			$request['order_id'] = $linked_order_id;
			$linked_customer     = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );

			if ( '' !== $linked_customer ) {
				$request['customer_id'] = $linked_customer;
			}
		}

		$response = WQMS_Square_API::create_payment( $access_token, $request );

		// Square refused the payment because of the order it was made against: pay without it.
		if ( '' !== $linked_order_id && is_wp_error( $response ) && WQMS_Order_Sync::is_order_rejection( $response ) ) {
			WQMS::log( sprintf( 'Square refused the linked order for order %d; paying without it.', $order->get_id() ), 'warning' );
			WQMS_Order_Sync::trace( $order, 'warning', 'catering_link_refused', 'Square refused the payment against the order, so it is being paid on its own. Square said: ' . WQMS_Order_Sync::describe_for_log( $response ), false, $linked_order_id );
			WQMS_Order_Sync::abandon_linked_order( $order, $access_token, $connection['location_id'] );

			if ( '' !== $payment_order_id ) {
				WQMS_Order_Sync::cancel_payment_order( $access_token, $connection['location_id'], $payment_order_id );
				$payment_order_id = '';
			}

			unset( $request['order_id'], $request['customer_id'] );
			$request['idempotency_key'] = substr( hash( 'sha256', $idempotency_key . '|unlinked' ), 0, 45 );
			$response                   = WQMS_Square_API::create_payment( $access_token, $request );

			// The outcome of the second attempt, so a failure here is visible in the log.
			if ( is_wp_error( $response ) ) {
				WQMS::log( sprintf( 'Unlinked retry for order %d failed: %s', $order->get_id(), WQMS_Order_Sync::describe_for_log( $response ) ), 'error' );
				WQMS_Order_Sync::trace( $order, 'error', 'link_fallback_failed', 'The payment made on its own after the refused link also failed. Square said: ' . WQMS_Order_Sync::describe_for_log( $response ), true );
			} else {
				WQMS_Order_Sync::trace( $order, 'info', 'link_fallback_paid', 'The payment made on its own after the refused link was accepted by Square.', true );
			}
		}

		if ( is_wp_error( $response ) ) {
			// The card was declined or the payment failed: do not leave the unpaid payment order open in Square.
			if ( '' !== $payment_order_id ) {
				WQMS_Order_Sync::cancel_payment_order( $access_token, $connection['location_id'], $payment_order_id );
			}

			return $this->handle_payment_error( $order, $store, $response );
		}

		$payment = isset( $response['payment'] ) && is_array( $response['payment'] ) ? $response['payment'] : array();

		if ( empty( $payment['id'] ) ) {
			WQMS::log( sprintf( 'Square payment creation returned no payment for order %d.', $order->get_id() ), 'error' );
			WQMS_Payment_Log::record_error( 'wqms_no_payment_in_response', 'Square accepted the request but returned no payment object.' );

			return $this->payment_failure( $order, __( 'Payment could not be completed. Please try again.', 'woocommerce-square-multi-store' ) );
		}

		// The payment is in: close the Square order made for it, so it is complete and not waiting in the store's queue.
		if ( '' !== $payment_order_id ) {
			WQMS_Order_Sync::complete_payment_order( $order, $payment_order_id );
		}

		return $this->record_payment_result( $order, $store, $payment );
	}

	/**
	 * The text shown against the payment in the Square Dashboard.
	 *
	 * Item names as Square's own point of sale lists them ("Garlic Pizza, BBQ Chicken
	 * Pizza x 2"), then the order number. Display only: nothing reads it back. Cut at
	 * an item boundary with an ellipsis when it would pass Square's 500 characters.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	private function build_payment_note( WC_Order $order ) {
		$suffix = sprintf(
			/* translators: %s: order number. */
			__( ' - Online Order #%s', 'woocommerce-square-multi-store' ),
			$order->get_order_number()
		);
		$limit  = 500 - mb_strlen( $suffix );
		$names  = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$product = $item->get_product();
			$name    = $item->get_name();

			// The base product only: no variation or option text.
			if ( $product && $product->is_type( 'variation' ) ) {
				$parent = wc_get_product( $product->get_parent_id() );
				$name   = $parent ? $parent->get_name() : $name;
			}

			$name = trim( html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ) );
			$qty  = (float) $item->get_quantity();

			if ( '' === $name ) {
				continue;
			}

			$names[] = $qty > 1 ? $name . ' x ' . (float) $qty : $name;
		}

		if ( ! $names ) {
			return mb_substr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . $suffix, 0, 500 );
		}

		$text = '';

		foreach ( $names as $index => $entry ) {
			$next = '' === $text ? $entry : $text . ', ' . $entry;

			if ( mb_strlen( $next ) > $limit - 1 && '' !== $text ) {
				return $text . '…' . $suffix;
			}

			$text = $next;
		}

		return mb_strlen( $text ) > $limit ? mb_substr( $text, 0, $limit - 1 ) . '…' . $suffix : $text . $suffix;
	}

	/**
	 * Build the idempotency key for a payment attempt.
	 *
	 * The key is a pure function of the order, its amount, its currency and the
	 * single-use payment token. A retry of the same attempt — a browser refresh,
	 * an AJAX retry, a network timeout — therefore reuses the key, and Square
	 * returns the original payment instead of charging again.
	 *
	 * @param WC_Order $order        Order object.
	 * @param string   $token        Square payment token.
	 * @param int      $amount_minor Amount in the smallest denomination.
	 * @param string   $currency     Currency code.
	 * @param string   $part         Payment number on a catering order, otherwise empty.
	 * @return string
	 */
	private function build_idempotency_key( WC_Order $order, $token, $amount_minor, $currency, $part = '' ) {
		$parts = array(
			'payment',
			$order->get_id(),
			$order->get_order_key(),
			$amount_minor,
			strtoupper( $currency ),
			$token,
		);

		// A catering order has several payments: each part gets its own key.
		if ( '' !== $part ) {
			$parts[] = 'part' . $part;
		}

		$material = implode( '|', $parts );

		// Square accepts at most 45 characters.
		return substr( hash( 'sha256', $material ), 0, 45 );
	}

	/**
	 * Record a Square payment against the order and finish the checkout.
	 *
	 * @param WC_Order $order   Order object.
	 * @param array    $store   Store record.
	 * @param array    $payment Square payment object.
	 * @return array
	 */
	private function record_payment_result( WC_Order $order, array $store, array $payment ) {
		$payment_id = sanitize_text_field( (string) $payment['id'] );
		$status     = isset( $payment['status'] ) ? sanitize_text_field( (string) $payment['status'] ) : '';

		WQMS_Payment_Log::record_payment( $payment );

		if ( WQMS_Catering::is_catering_order( $order ) ) {
			return $this->record_catering_payment( $order, $store, $payment, $payment_id, $status );
		}

		$order->update_meta_data( '_wqms_square_payment_id', $payment_id );
		$order->update_meta_data( '_wqms_payment_status', $status );
		$order->update_meta_data( '_wqms_payment_timestamp', time() );

		if ( in_array( $status, array( 'FAILED', 'CANCELED' ), true ) ) {
			$order->save();
			$order->add_order_note(
				sprintf(
					/* translators: 1: Square payment status, 2: Square payment ID. */
					__( 'Square did not complete the payment (status %1$s, payment %2$s).', 'woocommerce-square-multi-store' ),
					$status,
					$payment_id
				)
			);

			WQMS::log( sprintf( 'Square payment %s for order %d ended with status %s.', $payment_id, $order->get_id(), $status ), 'error' );

			return $this->payment_failure( $order, __( 'Payment could not be completed. Please check your payment details and try again.', 'woocommerce-square-multi-store' ) );
		}

		if ( 'COMPLETED' === $status ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: store name, 2: Square payment ID, 3: Square location ID. */
					__( 'Square payment completed via %1$s (payment %2$s, location %3$s).', 'woocommerce-square-multi-store' ),
					$store['name'],
					$payment_id,
					isset( $payment['location_id'] ) ? sanitize_text_field( (string) $payment['location_id'] ) : ''
				)
			);

			$order->payment_complete( $payment_id );

			WQMS::log( sprintf( 'Square payment completed for order %d via store %s.', $order->get_id(), $store['id'] ), 'info' );
		} else {
			// APPROVED or PENDING: authorised but not yet captured or settled.
			$order->set_transaction_id( $payment_id );
			$order->update_status(
				'on-hold',
				sprintf(
					/* translators: 1: Square payment status, 2: Square payment ID. */
					__( 'Square payment is awaiting completion (status %1$s, payment %2$s).', 'woocommerce-square-multi-store' ),
					$status,
					$payment_id
				)
			);

			WQMS::log( sprintf( 'Square payment %s for order %d is pending (status %s).', $payment_id, $order->get_id(), $status ), 'info' );
		}

		$order->save();

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Record a payment towards a catering order.
	 *
	 * The order is not completed or marked paid here: the payment goes into the
	 * order's list, and the order moves on only as WQMS_Catering_Payment decides.
	 *
	 * @param WC_Order $order      Order object.
	 * @param array    $store      Store record.
	 * @param array    $payment    Square payment object.
	 * @param string   $payment_id Square payment ID.
	 * @param string   $status     Square payment status.
	 * @return array
	 */
	private function record_catering_payment( WC_Order $order, array $store, array $payment, $payment_id, $status ) {
		$order->update_meta_data( '_wqms_square_payment_id', $payment_id );
		$order->update_meta_data( '_wqms_payment_status', $status );
		$order->update_meta_data( '_wqms_payment_timestamp', time() );
		$order->save();

		if ( in_array( $status, array( 'FAILED', 'CANCELED' ), true ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: Square payment status, 2: Square payment ID. */
					__( 'Square did not complete the payment (status %1$s, payment %2$s).', 'woocommerce-square-multi-store' ),
					$status,
					$payment_id
				)
			);

			WQMS::log( sprintf( 'Square payment %s for catering order %d ended with status %s.', $payment_id, $order->get_id(), $status ), 'error' );

			return $this->payment_failure( $order, __( 'Payment could not be completed. Please check your payment details and try again.', 'woocommerce-square-multi-store' ) );
		}

		$minor  = isset( $payment['amount_money']['amount'] ) ? (int) $payment['amount_money']['amount'] : -1;
		$amount = $minor >= 0 ? WQMS::from_minor_units( $minor, $order->get_currency() ) : WQMS_Catering_Payment::amount_due( $order );

		// Whether Square attached this payment to an order of its own: read from the response, no extra call.
		WQMS_Order_Sync::trace(
			$order,
			'info',
			'catering_payment_result',
			sprintf(
				'Square payment %1$s is %2$s for %3$s (minor units). Square order_id on the payment: %4$s.',
				$payment_id,
				$status,
				$minor,
				isset( $payment['order_id'] ) && '' !== (string) $payment['order_id'] ? (string) $payment['order_id'] : '(none)'
			),
			false,
			$payment_id
		);

		// Square's receipt for this payment (the number Square shows as "Receipt", and its link).
		$receipt = array(
			'receipt'     => isset( $payment['receipt_number'] ) ? (string) $payment['receipt_number'] : '',
			'receipt_url' => isset( $payment['receipt_url'] ) ? (string) $payment['receipt_url'] : '',
		);

		WQMS_Catering_Payment::record_payment( $order, $amount, 'square', 'COMPLETED' === $status ? 'completed' : 'pending', $payment_id, false, $receipt );

		WQMS::log( sprintf( 'Square payment %s (%s) recorded for catering order %d via store %s.', $payment_id, $status, $order->get_id(), $store['id'] ), 'info' );

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Turn a Square API failure into a customer-safe checkout failure.
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $store Store record.
	 * @param WP_Error $error Error from the API client.
	 * @return array
	 */
	private function handle_payment_error( WC_Order $order, array $store, $error ) {
		WQMS_Payment_Log::record_api_error( $error );

		$entries = WQMS_Square_API::get_error_entries( $error );
		$summary = WQMS_Square_API::summarize_errors( $entries );

		WQMS::log(
			sprintf(
				'Square payment creation failed for order %d (store %s): %s',
				$order->get_id(),
				$store['id'],
				'' === $summary ? $error->get_error_code() : $summary
			),
			'error'
		);

		// A rejected token means this seller's credentials need attention.
		if ( WQMS_Square_API::is_authentication_error( $error ) ) {
			WQMS_Store::save_connection(
				$store['id'],
				array(
					'status'         => WQMS_Store::STATUS_REAUTH_REQUIRED,
					'status_message' => __( 'Square rejected the stored credentials during a payment.', 'woocommerce-square-multi-store' ),
				)
			);
		}

		$order->add_order_note(
			sprintf(
				/* translators: %s: sanitised Square error summary. */
				__( 'Square declined the payment. %s', 'woocommerce-square-multi-store' ),
				'' === $summary ? __( 'No further detail was returned.', 'woocommerce-square-multi-store' ) : $summary
			)
		);

		return $this->payment_failure( $order, $this->get_customer_message( $entries ) );
	}

	/**
	 * Map Square error codes to an understandable customer message.
	 *
	 * Raw Square errors are never shown to the customer.
	 *
	 * @param array $entries Sanitised Square error entries.
	 * @return string
	 */
	private function get_customer_message( array $entries ) {
		$codes = wp_list_pluck( $entries, 'code' );

		$known = array(
			'CVV_FAILURE'               => __( 'The security code could not be verified. Please check your card details and try again.', 'woocommerce-square-multi-store' ),
			'ADDRESS_VERIFICATION_FAILURE' => __( 'The billing address could not be verified. Please check your billing details and try again.', 'woocommerce-square-multi-store' ),
			'INVALID_EXPIRATION'        => __( 'The card expiry date is not valid. Please check your card details and try again.', 'woocommerce-square-multi-store' ),
			'EXPIRED_CARD'              => __( 'That card has expired. Please try a different card.', 'woocommerce-square-multi-store' ),
			'INSUFFICIENT_FUNDS'        => __( 'The payment was declined for insufficient funds. Please try a different card.', 'woocommerce-square-multi-store' ),
			'CARD_DECLINED'             => __( 'Your card was declined. Please try a different payment method.', 'woocommerce-square-multi-store' ),
			'GENERIC_DECLINE'           => __( 'Your card was declined. Please try a different payment method.', 'woocommerce-square-multi-store' ),
			'CARD_DECLINED_VERIFICATION_REQUIRED' => __( 'Your bank requires additional verification for this payment. Please try again or use a different card.', 'woocommerce-square-multi-store' ),
			'PAYMENT_LIMIT_EXCEEDED'    => __( 'This payment exceeds the limit allowed for this card. Please try a different card.', 'woocommerce-square-multi-store' ),
		);

		foreach ( $codes as $code ) {
			if ( isset( $known[ $code ] ) ) {
				return $known[ $code ];
			}
		}

		return __( 'Payment could not be completed. Please check your payment details and try again.', 'woocommerce-square-multi-store' );
	}

	/**
	 * Return a WooCommerce checkout failure result.
	 *
	 * @param WC_Order|null $order   Order object, when known.
	 * @param string        $message Customer-safe message.
	 * @param string        $code    Optional internal code, for logging only.
	 * @return array
	 */
	private function payment_failure( $order, $message, $code = '' ) {
		WQMS_Payment_Log::fail( $message, $code );

		wc_add_notice( $message, 'error' );

		if ( $order instanceof WC_Order && '' !== $code ) {
			WQMS::log( sprintf( 'Checkout blocked for order %d (%s).', $order->get_id(), $code ), 'warning' );
		}

		return array(
			'result'   => 'failure',
			'message'  => $message,
			'redirect' => '',
		);
	}

	/* ---------------------------------------------------------------------
	 * Refunds
	 * ------------------------------------------------------------------ */

	/**
	 * Refund a Square payment from the WooCommerce order screen.
	 *
	 * The refund is always issued against the original payment, through the
	 * Square account that took it.
	 *
	 * @param int        $order_id Order ID.
	 * @param float|null $amount   Refund amount.
	 * @param string     $reason   Refund reason.
	 * @return bool|WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return new WP_Error( 'wqms_invalid_order', __( 'This order could not be found.', 'woocommerce-square-multi-store' ) );
		}

		$payment_id = (string) $order->get_meta( '_wqms_square_payment_id', true );

		if ( '' === $payment_id ) {
			return new WP_Error(
				'wqms_no_payment',
				__( 'This order has no Square payment to refund.', 'woocommerce-square-multi-store' )
			);
		}

		/*
		 * A payment lives in the Square environment it was taken in. Sending this
		 * refund through the other one would address the wrong Square system, so it
		 * is refused outright rather than rerouted.
		 */
		if ( WQMS::order_environment_mismatch( $order ) ) {
			$paid_in = WQMS::get_order_environment( $order );

			WQMS::log( sprintf( 'Refund blocked for order %d: paid in %s but the %s environment is active.', $order->get_id(), $paid_in, WQMS::get_environment() ), 'warning' );
			$order->add_order_note(
				sprintf(
					/* translators: 1: environment the order was paid in, 2: environment now active. */
					__( 'Refund blocked: this order was paid in the Square %1$s environment but the %2$s environment is active.', 'woocommerce-square-multi-store' ),
					$paid_in,
					WQMS::get_environment()
				)
			);

			return new WP_Error(
				'wqms_environment_mismatch',
				sprintf(
					/* translators: 1: environment the order was paid in, 2: environment now active. */
					__( 'Refund blocked: this order was paid in the Square %1$s environment, but the plugin is set to %2$s. It was not sent to Square, so it cannot reach the wrong account. Switch the environment back to %1$s to refund this order.', 'woocommerce-square-multi-store' ),
					$paid_in,
					WQMS::get_environment()
				)
			);
		}

		$currency = $order->get_currency();
		$amount   = null === $amount ? (float) $order->get_total() : (float) $amount;

		if ( $amount <= 0 ) {
			return new WP_Error( 'wqms_invalid_amount', __( 'The refund amount must be greater than zero.', 'woocommerce-square-multi-store' ) );
		}

		// A catering order has up to two online payments: refund from one that can cover it.
		if ( WQMS_Catering::is_catering_order( $order ) ) {
			$payment_id = WQMS_Catering_Payment::refundable_payment( $order, $amount );

			if ( '' === $payment_id ) {
				return new WP_Error(
					'wqms_catering_refund',
					__( 'No single online payment on this catering order can cover that refund (it was paid in parts, or the part was taken at the store). Refund a smaller amount that fits one online payment, or refund the rest outside the website.', 'woocommerce-square-multi-store' )
				);
			}
		}

		/*
		 * WooCommerce creates the refund object before calling the gateway, so the
		 * running refunded total already includes this request. Refusing once that
		 * total passes the captured amount covers both a single oversized refund
		 * and a series of partial refunds that together exceed the payment.
		 */
		if ( (float) $order->get_total_refunded() > (float) $order->get_total() + 0.0001 ) {
			return new WP_Error(
				'wqms_amount_too_large',
				__( 'The refund amount exceeds the amount captured for this order.', 'woocommerce-square-multi-store' )
			);
		}

		$store = WQMS_Store::resolve_from_order( $order );

		if ( is_wp_error( $store ) ) {
			return new WP_Error(
				'wqms_unknown_store',
				__( 'The pickup store that took this payment could not be identified, so the refund was not sent to Square.', 'woocommerce-square-multi-store' )
			);
		}

		$access_token = WQMS_OAuth::get_usable_token( $store );

		if ( is_wp_error( $access_token ) ) {
			WQMS::log( sprintf( 'Refund blocked for order %d: no usable token for store %s.', $order->get_id(), $store['id'] ), 'error' );

			return new WP_Error(
				'wqms_not_connected',
				__( 'The Square connection for this pickup store is not usable. Reconnect the store and try the refund again.', 'woocommerce-square-multi-store' )
			);
		}

		$amount_minor    = WQMS::to_minor_units( $amount, $currency );
		$idempotency_key = substr(
			hash(
				'sha256',
				implode( '|', array( 'refund', $order->get_id(), $payment_id, $amount_minor, count( $order->get_refunds() ) ) )
			),
			0,
			45
		);

		$request = array(
			'idempotency_key' => $idempotency_key,
			'payment_id'      => $payment_id,
			'amount_money'    => array(
				'amount'   => $amount_minor,
				'currency' => strtoupper( $currency ),
			),
		);

		if ( '' !== $reason ) {
			$request['reason'] = substr( sanitize_text_field( $reason ), 0, 192 );
		}

		$response = WQMS_Square_API::refund_payment( $access_token, $request );

		if ( is_wp_error( $response ) ) {
			$summary = WQMS_Square_API::summarize_errors( WQMS_Square_API::get_error_entries( $response ) );

			WQMS::log(
				sprintf( 'Square refund failed for order %d: %s', $order->get_id(), '' === $summary ? $response->get_error_code() : $summary ),
				'error'
			);

			return new WP_Error(
				'wqms_refund_failed',
				'' === $summary
					? __( 'Square rejected the refund.', 'woocommerce-square-multi-store' )
					: sprintf(
						/* translators: %s: sanitised Square error summary. */
						__( 'Square rejected the refund: %s', 'woocommerce-square-multi-store' ),
						$summary
					)
			);
		}

		$refund = isset( $response['refund'] ) && is_array( $response['refund'] ) ? $response['refund'] : array();

		if ( empty( $refund['id'] ) ) {
			return new WP_Error( 'wqms_refund_failed', __( 'Square did not confirm the refund.', 'woocommerce-square-multi-store' ) );
		}

		$refund_id     = sanitize_text_field( (string) $refund['id'] );
		$refund_status = isset( $refund['status'] ) ? sanitize_text_field( (string) $refund['status'] ) : '';

		if ( in_array( $refund_status, array( 'REJECTED', 'FAILED' ), true ) ) {
			WQMS::log( sprintf( 'Square refund %s for order %d was %s.', $refund_id, $order->get_id(), $refund_status ), 'error' );

			return new WP_Error(
				'wqms_refund_rejected',
				sprintf(
					/* translators: %s: Square refund status. */
					__( 'Square did not accept the refund (status %s).', 'woocommerce-square-multi-store' ),
					$refund_status
				)
			);
		}

		$recorded = $order->get_meta( '_wqms_square_refund_ids', true );
		$recorded = is_array( $recorded ) ? $recorded : array();

		if ( ! in_array( $refund_id, $recorded, true ) ) {
			$recorded[] = $refund_id;
		}

		$order->update_meta_data( '_wqms_square_refund_ids', $recorded );
		$order->save();

		if ( WQMS_Catering::is_catering_order( $order ) ) {
			WQMS_Catering_Payment::note_refunded( $order, $payment_id, $amount );
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: refund amount, 2: Square refund ID, 3: Square refund status. */
				__( 'Refunded %1$s through Square (refund %2$s, status %3$s).', 'woocommerce-square-multi-store' ),
				wc_price( $amount, array( 'currency' => $currency ) ),
				$refund_id,
				$refund_status
			)
		);

		WQMS::log( sprintf( 'Square refund %s created for order %d via store %s.', $refund_id, $order->get_id(), $store['id'] ), 'info' );

		return true;
	}
}
