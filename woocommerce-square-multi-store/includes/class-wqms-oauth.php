<?php
/**
 * Square OAuth authorization and token lifecycle.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Implements the Square OAuth authorization-code flow and keeps the resulting
 * seller tokens valid.
 *
 * No checkout logic lives here.
 */
class WQMS_OAuth {

	/** Capability required to manage Square connections. */
	const CAPABILITY = 'manage_woocommerce';

	/** Lifetime of a pending OAuth state, in seconds. */
	const STATE_TTL = 900;

	/** Refresh an access token once it is within this many seconds of expiry. */
	const REFRESH_WINDOW = 604800; // 7 days.

	/** Lifetime of the cached location list offered to the administrator. */
	const LOCATIONS_TTL = 900;

	/**
	 * Administrator the OAuth callback should deliver its notice to.
	 *
	 * The callback runs as a REST request initiated by Square's redirect, so the
	 * recipient is taken from the server-side state record rather than assumed.
	 *
	 * @var int
	 */
	private static $notice_user_id = 0;

	/**
	 * Square OAuth permissions requested.
	 *
	 * Kept in one place so the set is easy to audit. Only the permissions needed
	 * to identify the seller, list locations, take payments and issue refunds
	 * are requested.
	 *
	 * @return array
	 */
	public static function get_scopes() {
		return array(
			'MERCHANT_PROFILE_READ',
			'PAYMENTS_READ',
			'PAYMENTS_WRITE',
			'ORDERS_READ',
			'ORDERS_WRITE',
			'CUSTOMERS_READ',
			'CUSTOMERS_WRITE',
		);
	}

	/**
	 * The permissions Square's Invoices API needs. Kept apart from get_scopes() on purpose: that list is also the
	 * "permissions granted" health check, and an invoice permission must not make every existing store look
	 * under-permissioned.
	 *
	 * @return array
	 */
	public static function invoice_scopes() {
		return array( 'INVOICES_READ', 'INVOICES_WRITE' );
	}

	/**
	 * The permissions asked for when a store connects: the usual set, plus the invoice permissions only while the
	 * Square invoice test tool is switched on (WQMS_INVOICE_LAB in wp-config.php) or a filter asks for them.
	 *
	 * @return array
	 */
	public static function authorization_scopes() {
		$scopes = self::get_scopes();

		/**
		 * Filter whether the invoice permissions are requested when a store connects.
		 *
		 * @param bool $request Default: true while the invoice test tool is on, or catering invoices are switched on.
		 */
		if ( apply_filters( 'wqms_request_invoice_scopes', ( defined( 'WQMS_INVOICE_LAB' ) && WQMS_INVOICE_LAB ) || ( class_exists( 'WQMS_Square_Invoice' ) && WQMS_Square_Invoice::is_enabled() ) ) ) {
			$scopes = array_values( array_unique( array_merge( $scopes, self::invoice_scopes() ) ) );
		}

		return $scopes;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_post_wqms_connect_store', array( __CLASS__, 'handle_connect_request' ) );
		add_action( 'admin_post_wqms_disconnect_store', array( __CLASS__, 'handle_disconnect_request' ) );
		add_action( WQMS::CRON_HOOK, array( __CLASS__, 'run_token_maintenance' ) );
	}

	/**
	 * Register the OAuth callback route.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'wqms/v1',
			'/oauth/callback',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_callback' ),
				// Square redirects the browser here; authenticity is established by
				// the single-use, server-generated state value, not by a cookie.
				'permission_callback' => '__return_true',
				'args'                => array(
					'code'  => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'state' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Authorization request
	 * ------------------------------------------------------------------ */

	/**
	 * Create a single-use OAuth state bound to a store, user and environment.
	 *
	 * The store ID is never taken from the browser on the way back: it is read
	 * from the server-side record this state points at.
	 *
	 * @param string $store_id Internal store ID.
	 * @return string The opaque state value.
	 */
	private static function create_state( $store_id ) {
		$state = bin2hex( random_bytes( 32 ) );

		set_transient(
			self::state_key( $state ),
			array(
				'store_id'    => (string) $store_id,
				'account_id'  => WQMS_Account::get_store_account_id( $store_id ),
				'user_id'     => get_current_user_id(),
				'environment' => WQMS::get_environment(),
				'created_at'  => time(),
			),
			self::STATE_TTL
		);

		return $state;
	}

	/**
	 * Transient key for a state value.
	 *
	 * The state itself is hashed so the raw value is not stored verbatim.
	 *
	 * @param string $state State value.
	 * @return string
	 */
	private static function state_key( $state ) {
		return 'wqms_oauth_' . hash( 'sha256', (string) $state );
	}

	/**
	 * Consume a state value, returning the record it points at.
	 *
	 * @param string $state State value.
	 * @return array|null
	 */
	private static function consume_state( $state ) {
		$key    = self::state_key( $state );
		$record = get_transient( $key );

		// Single use: delete regardless of validity.
		delete_transient( $key );

		return is_array( $record ) ? $record : null;
	}

	/**
	 * Build the Square authorization URL for a store.
	 *
	 * @param string $store_id Internal store ID.
	 * @return string
	 */
	public static function get_authorization_url( $store_id ) {
		$args = array(
			// The application of the Square account this store belongs to (the site-wide one for a store with no account).
			'client_id'    => WQMS_Account::for_store( $store_id )['app_id'],
			'scope'        => implode( ' ', self::authorization_scopes() ),
			'state'        => self::create_state( $store_id ),
			/*
			 * Sent explicitly rather than relying on the application's configured
			 * redirect URL. Square must be given the same value here and at the
			 * token exchange, and stating it makes a mismatch fail loudly at the
			 * authorization step instead of silently later.
			 */
			'redirect_uri' => WQMS::oauth_callback_url(),
		);

		/*
		 * In production, force an explicit sign-in rather than reusing whatever
		 * Square session the browser happens to hold. With several stores each
		 * authorizing a different seller, reusing a session is how the wrong
		 * account ends up connected to a store.
		 *
		 * Sandbox is the opposite: Square requires the seller test account to
		 * have been launched from the Developer Console first, and the OAuth
		 * flow then uses that session. Asking it to ignore the session there
		 * would defeat the only way in.
		 */
		if ( ! WQMS::is_sandbox() ) {
			$args['session'] = 'false';
		}

		/**
		 * Filter the Square authorization request parameters.
		 *
		 * @param array  $args     Query parameters for the authorization URL.
		 * @param string $store_id Internal store ID being connected.
		 */
		$args = apply_filters( 'wqms_oauth_authorize_args', $args, $store_id );

		return add_query_arg( array_map( 'rawurlencode', $args ), WQMS::api_base_url() . '/oauth2/authorize' );
	}

	/**
	 * Handle the admin "Connect" action and redirect the seller to Square.
	 *
	 * @return void
	 */
	public static function handle_connect_request() {
		$store_id = isset( $_GET['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_GET['store'] ) ) : '';

		WQMS::log( sprintf( 'Received a Connect to Square request for store %s.', '' === $store_id ? '(none)' : $store_id ), 'info' );

		self::verify_admin_request( 'wqms_connect_store_' . $store_id );

		$store = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			self::redirect_with_notice( 'error', __( 'Unknown store.', 'woocommerce-square-multi-store' ) );
		}

		if ( ! WQMS::encryption_available() ) {
			self::redirect_with_notice(
				'error',
				__( 'Define the WQMS_ENCRYPTION_KEY constant in wp-config.php before connecting a Square account.', 'woocommerce-square-multi-store' )
			);
		}

		if ( ! WQMS_Account::has_credentials( $store ) ) {
			$account = WQMS_Account::for_store( $store );

			WQMS::log( sprintf( 'Connect request for store %1$s stopped: %2$s.', $store_id, '' === $account['account_id'] ? 'no Square account is chosen' : 'the application credentials of account ' . $account['account_id'] . ' are incomplete' ), 'error' );

			self::redirect_with_notice(
				'error',
				'' === $account['account_id']
					? __( 'Choose a Square account for this store first. Add one under Square Accounts if there is none yet.', 'woocommerce-square-multi-store' )
					: sprintf(
						/* translators: %s: Square account name. */
						__( 'The Square account "%s" has no application ID and secret for this mode yet. Add them to the account before connecting this store.', 'woocommerce-square-multi-store' ),
						$account['name']
					)
			);
		}

		WQMS::log( sprintf( 'Sending store %s to Square for authorization (%s).', $store_id, WQMS::get_environment() ), 'info' );

		self::leave_for( self::get_authorization_url( $store_id ), __( 'Continue to Square', 'woocommerce-square-multi-store' ) );
	}

	/**
	 * Send the administrator to a URL, and never leave them looking at nothing.
	 *
	 * admin-post.php prints no output of its own, so a redirect that fails to
	 * send — because something else on the site already started output, or a
	 * filter cancelled it — would otherwise leave a blank page behind. When the
	 * header cannot be sent, a minimal page with the link is printed instead.
	 *
	 * @param string $url   Destination URL.
	 * @param string $label Link text for the fallback page.
	 * @return void
	 */
	private static function leave_for( $url, $label ) {
		$is_external = 0 !== strpos( $url, admin_url() );

		if ( ! headers_sent() ) {
			$sent = $is_external ? wp_redirect( $url ) : wp_safe_redirect( $url );

			if ( false !== $sent ) {
				exit;
			}
		}

		WQMS::log( 'A redirect could not be sent because output had already started; showing the fallback link instead.', 'warning' );

		// Fallback: a self-contained page that still gets the administrator there.
		printf(
			'<!DOCTYPE html><html><head><meta charset="utf-8" /><meta http-equiv="refresh" content="0;url=%1$s" /><title>%2$s</title></head><body style="font-family:sans-serif;padding:2em"><p>%3$s</p><p><a href="%1$s">%2$s</a></p></body></html>',
			esc_url( $url ),
			esc_html( $label ),
			esc_html__( 'Your site produced output before this page could redirect, so the redirect was not sent automatically. Use the link below to continue. This usually means another plugin or the theme is printing something early — worth fixing, as it breaks other redirects too.', 'woocommerce-square-multi-store' )
		);

		exit;
	}

	/* ---------------------------------------------------------------------
	 * Authorization callback
	 * ------------------------------------------------------------------ */

	/**
	 * Handle Square's OAuth redirect.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function handle_callback( $request ) {
		WQMS::log( 'Received an OAuth callback from Square.', 'info' );

		$state  = (string) $request->get_param( 'state' );
		$record = self::consume_state( $state );

		if ( null === $record ) {
			WQMS::log( 'Rejected an OAuth callback with an unknown or expired state value.', 'warning' );

			return self::callback_redirect( 'error', __( 'The Square authorization link has expired or is invalid. Please try connecting again.', 'woocommerce-square-multi-store' ) );
		}

		$store_id             = (string) $record['store_id'];
		$environment          = 'production' === $record['environment'] ? 'production' : 'sandbox';
		self::$notice_user_id = isset( $record['user_id'] ) ? (int) $record['user_id'] : 0;

		if ( $environment !== WQMS::get_environment() ) {
			return self::callback_redirect(
				'error',
				__( 'The Square environment changed while the authorization was in progress. Please try connecting again.', 'woocommerce-square-multi-store' ),
				$store_id
			);
		}

		$error = $request->get_param( 'error' );

		if ( ! empty( $error ) ) {
			WQMS::log( sprintf( 'Seller declined or failed authorization for store %s.', $store_id ), 'warning' );

			return self::callback_redirect( 'error', __( 'Square authorization was not completed.', 'woocommerce-square-multi-store' ), $store_id );
		}

		$code = (string) $request->get_param( 'code' );

		if ( '' === $code ) {
			return self::callback_redirect( 'error', __( 'Square did not return an authorization code.', 'woocommerce-square-multi-store' ), $store_id );
		}

		$store = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			return self::callback_redirect( 'error', __( 'The store being connected no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		// The code was issued to the application the store was sent to Square with, so it is exchanged with that one. If the store
		// was moved to another account in the meantime, the authorization is for the wrong application and must be started again.
		$record_account = isset( $record['account_id'] ) ? (string) $record['account_id'] : WQMS_Account::get_store_account_id( $store );

		if ( WQMS_Account::get_store_account_id( $store ) !== $record_account ) {
			return self::callback_redirect( 'error', __( 'The store was moved to another Square account while the authorization was in progress. Please try connecting again.', 'woocommerce-square-multi-store' ), $store_id );
		}

		$credentials = WQMS_Account::get_credentials( $record_account, $environment );
		$tokens      = WQMS_Square_API::exchange_code( $code, WQMS::oauth_callback_url(), $credentials );

		if ( is_wp_error( $tokens ) ) {
			WQMS::log( sprintf( 'Authorization code exchange failed for store %s.', $store_id ), 'error' );

			return self::callback_redirect( 'error', __( 'Square rejected the authorization. Please check the application credentials and redirect URL, then try again.', 'woocommerce-square-multi-store' ), $store_id );
		}

		$access_token  = isset( $tokens['access_token'] ) ? (string) $tokens['access_token'] : '';
		$refresh_token = isset( $tokens['refresh_token'] ) ? (string) $tokens['refresh_token'] : '';
		$merchant_id   = isset( $tokens['merchant_id'] ) ? sanitize_text_field( (string) $tokens['merchant_id'] ) : '';

		if ( '' === $access_token || '' === $merchant_id ) {
			return self::callback_redirect( 'error', __( 'Square returned an incomplete authorization response.', 'woocommerce-square-multi-store' ), $store_id );
		}

		$saved = WQMS_Store::save_connection(
			$store_id,
			array(
				'merchant_id'    => $merchant_id,
				'merchant_name'  => self::fetch_merchant_name( $access_token, $merchant_id ),
				'access_token'   => $access_token,
				'refresh_token'  => $refresh_token,
				'app_id'         => $credentials['app_id'],
				'expires_at'     => self::parse_expiry( $tokens ),
				'status'         => WQMS_Store::STATUS_NEEDS_LOCATION,
				'status_message' => '',
				'connected_at'   => time(),
			),
			$environment
		);

		if ( is_wp_error( $saved ) ) {
			return self::callback_redirect( 'error', $saved->get_error_message(), $store_id );
		}

		WQMS::log( sprintf( 'Store %s authorized a Square seller account (%s environment).', $store_id, $environment ), 'info' );

		$locations = self::refresh_location_cache( $store_id, $access_token, $environment );

		if ( is_wp_error( $locations ) ) {
			return self::callback_redirect(
				'warning',
				__( 'The Square account was connected, but its locations could not be loaded. Open the store and try again.', 'woocommerce-square-multi-store' ),
				$store_id
			);
		}

		// A seller with exactly one active location needs no further choice.
		if ( 1 === count( $locations ) ) {
			$only = reset( $locations );
			self::assign_location( $store_id, $only, $environment );

			return self::callback_redirect(
				'success',
				sprintf(
					/* translators: %s: Square location name. */
					__( 'Square account connected and location "%s" selected.', 'woocommerce-square-multi-store' ),
					$only['name']
				),
				$store_id
			);
		}

		return self::callback_redirect(
			'success',
			__( 'Square account connected. Select the Square location this store should take payments at.', 'woocommerce-square-multi-store' ),
			$store_id
		);
	}

	/**
	 * Read the token expiry timestamp from a Square OAuth response.
	 *
	 * @param array $tokens Decoded token response.
	 * @return int Unix timestamp, or 0 when unknown.
	 */
	private static function parse_expiry( array $tokens ) {
		if ( empty( $tokens['expires_at'] ) ) {
			return 0;
		}

		$timestamp = strtotime( (string) $tokens['expires_at'] );

		return $timestamp ? (int) $timestamp : 0;
	}

	/**
	 * Look up the seller's business name for display in the admin.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $merchant_id  Square merchant ID.
	 * @return string
	 */
	private static function fetch_merchant_name( $access_token, $merchant_id ) {
		$response = WQMS_Square_API::get_merchant( $access_token, $merchant_id );

		if ( is_wp_error( $response ) || empty( $response['merchant']['business_name'] ) ) {
			return '';
		}

		return sanitize_text_field( (string) $response['merchant']['business_name'] );
	}

	/* ---------------------------------------------------------------------
	 * Locations
	 * ------------------------------------------------------------------ */

	/**
	 * Transient key for a store's cached location list.
	 *
	 * @param string $store_id    Internal store ID.
	 * @param string $environment Environment.
	 * @return string
	 */
	private static function locations_key( $store_id, $environment ) {
		return 'wqms_locations_' . $environment . '_' . $store_id;
	}

	/**
	 * Fetch and cache the seller's active locations.
	 *
	 * Only non-sensitive display information is cached.
	 *
	 * @param string $store_id     Internal store ID.
	 * @param string $access_token Seller-scoped access token.
	 * @param string $environment  Environment.
	 * @return array|WP_Error Locations keyed by location ID.
	 */
	public static function refresh_location_cache( $store_id, $access_token, $environment ) {
		$response = WQMS_Square_API::get_locations( $access_token );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$locations = array();

		if ( ! empty( $response['locations'] ) && is_array( $response['locations'] ) ) {
			foreach ( $response['locations'] as $location ) {
				if ( empty( $location['id'] ) ) {
					continue;
				}

				// Skip locations the seller has deactivated.
				if ( isset( $location['status'] ) && 'ACTIVE' !== $location['status'] ) {
					continue;
				}

				$id = sanitize_text_field( (string) $location['id'] );

				$locations[ $id ] = array(
					'id'       => $id,
					'name'     => isset( $location['name'] ) ? sanitize_text_field( (string) $location['name'] ) : $id,
					'currency' => isset( $location['currency'] ) ? sanitize_text_field( (string) $location['currency'] ) : '',
					'country'  => isset( $location['country'] ) ? sanitize_text_field( (string) $location['country'] ) : '',
				);
			}
		}

		set_transient( self::locations_key( $store_id, $environment ), $locations, self::LOCATIONS_TTL );

		return $locations;
	}

	/**
	 * Retrieve the cached location list, refreshing it when absent.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return array|WP_Error
	 */
	public static function get_locations( $store_id, $environment = null ) {
		$environment = $environment ? $environment : WQMS::get_environment();
		$cached      = get_transient( self::locations_key( $store_id, $environment ) );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$token = self::get_usable_token( $store_id, $environment );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		return self::refresh_location_cache( $store_id, $token, $environment );
	}

	/**
	 * Assign a Square location to a store and mark the connection complete.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param array       $location    Location data: id, name, currency, country.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool|WP_Error
	 */
	public static function assign_location( $store_id, array $location, $environment = null ) {
		$environment = $environment ? $environment : WQMS::get_environment();

		$saved = WQMS_Store::save_connection(
			$store_id,
			array(
				'location_id'    => isset( $location['id'] ) ? sanitize_text_field( $location['id'] ) : '',
				'location_name'  => isset( $location['name'] ) ? sanitize_text_field( $location['name'] ) : '',
				'currency'       => isset( $location['currency'] ) ? sanitize_text_field( $location['currency'] ) : '',
				'country'        => isset( $location['country'] ) ? sanitize_text_field( $location['country'] ) : '',
				'status'         => WQMS_Store::STATUS_CONNECTED,
				'status_message' => '',
			),
			$environment
		);

		if ( ! is_wp_error( $saved ) ) {
			/**
			 * Fires once a store has been given a Square location.
			 *
			 * @param string $store_id    Internal store ID.
			 * @param string $environment Environment it was assigned in.
			 */
			do_action( 'wqms_location_assigned', (string) $store_id, (string) $environment );
		}

		return $saved;
	}

	/* ---------------------------------------------------------------------
	 * Token lifecycle
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a connection's access token should be renewed.
	 *
	 * Square recommends proactive renewal rather than waiting for a failed call.
	 *
	 * @param array $connection Connection record.
	 * @return bool
	 */
	public static function needs_refresh( array $connection ) {
		if ( '' === $connection['refresh_token'] ) {
			return false;
		}

		$expires_at = (int) $connection['expires_at'];

		// An unknown expiry is treated as due for renewal.
		if ( $expires_at <= 0 ) {
			return true;
		}

		return ( $expires_at - time() ) < self::REFRESH_WINDOW;
	}

	/**
	 * Whether a connection's token could have been issued by the application these credentials belong to.
	 *
	 * True when it is not known which application issued the token (connections made before accounts existed), so those keep
	 * working exactly as they did. False only when both are known and differ.
	 *
	 * @param array $connection  Store connection (WQMS_Store::get_connection()).
	 * @param array $credentials Account credentials (WQMS_Account::for_store()).
	 * @return bool
	 */
	public static function token_matches_application( array $connection, array $credentials ) {
		$issued_by = isset( $connection['app_id'] ) ? (string) $connection['app_id'] : '';

		return '' === $issued_by || '' === (string) $credentials['app_id'] || $issued_by === (string) $credentials['app_id'];
	}

	/**
	 * The permissions a store's current token was granted, from Square.
	 *
	 * Cached briefly, keyed on the token itself so a reconnection is seen at once.
	 * Read-only; it never renews or changes a token.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return string[]|WP_Error Scope names.
	 */
	public static function get_granted_scopes( $store, $environment = null ) {
		$store       = is_array( $store ) ? $store : WQMS_Store::get_store( $store );
		$environment = $environment ? $environment : WQMS::get_environment();

		if ( ! is_array( $store ) || $environment !== WQMS::get_environment() ) {
			return new WP_Error( 'wqms_unknown_store', 'Unknown store.' );
		}

		$token = WQMS_Store::get_access_token( $store, $environment );

		if ( '' === $token ) {
			return new WP_Error( 'wqms_no_token', 'No token.' );
		}

		$key    = 'wqms_scopes_' . md5( $store['id'] . '|' . $environment . '|' . $token );
		$cached = get_transient( $key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$status = WQMS_Square_API::retrieve_token_status( $token, 8 );

		if ( is_wp_error( $status ) ) {
			return $status;
		}

		$scopes = isset( $status['scopes'] ) && is_array( $status['scopes'] ) ? array_map( 'strval', $status['scopes'] ) : array();

		set_transient( $key, $scopes, 600 );

		return $scopes;
	}

	/**
	 * Obtain a usable access token for a store, renewing it when required.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return string|WP_Error Access token on success.
	 */
	public static function get_usable_token( $store, $environment = null ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'Unknown store.', 'woocommerce-square-multi-store' ) );
		}

		$environment = $environment ? $environment : WQMS::get_environment();
		$connection  = WQMS_Store::get_connection( $store, $environment );

		if ( in_array( $connection['status'], array( WQMS_Store::STATUS_REVOKED, WQMS_Store::STATUS_NOT_CONNECTED ), true ) ) {
			return new WP_Error(
				'wqms_not_connected',
				__( 'This pickup store is not connected to a Square account.', 'woocommerce-square-multi-store' )
			);
		}

		if ( self::needs_refresh( $connection ) ) {
			$refreshed = self::refresh_store_token( $store['id'], $environment );

			if ( ! is_wp_error( $refreshed ) ) {
				return $refreshed;
			}

			$expires_at = (int) $connection['expires_at'];

			// A failed renewal is only fatal once the current token has actually expired.
			if ( $expires_at > 0 && $expires_at > time() ) {
				WQMS::log(
					sprintf( 'Token renewal failed for store %s; continuing with the current token until it expires.', $store['id'] ),
					'warning'
				);
			} else {
				return $refreshed;
			}
		}

		$token = WQMS_Store::get_access_token( $store, $environment );

		if ( '' === $token ) {
			return new WP_Error(
				'wqms_no_token',
				__( 'No usable Square credentials are stored for this pickup store.', 'woocommerce-square-multi-store' )
			);
		}

		return $token;
	}

	/**
	 * Renew a store's access token using its refresh token.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return string|WP_Error The new access token on success.
	 */
	public static function refresh_store_token( $store_id, $environment = null ) {
		$environment = $environment ? $environment : WQMS::get_environment();
		$lock_key    = 'wqms_refresh_lock_' . $environment . '_' . $store_id;

		if ( get_transient( $lock_key ) ) {
			$existing = WQMS_Store::get_access_token( $store_id, $environment );

			return '' !== $existing
				? $existing
				: new WP_Error( 'wqms_refresh_in_progress', __( 'A Square token renewal is already in progress.', 'woocommerce-square-multi-store' ) );
		}

		set_transient( $lock_key, 1, MINUTE_IN_SECONDS );

		$refresh_token = WQMS_Store::get_refresh_token( $store_id, $environment );

		if ( '' === $refresh_token ) {
			delete_transient( $lock_key );

			return new WP_Error( 'wqms_no_refresh_token', __( 'No Square refresh token is stored for this pickup store.', 'woocommerce-square-multi-store' ) );
		}

		// A refresh token only works with the application that issued it: use the store's account, and say so plainly if the
		// token is known to come from a different application.
		$credentials = WQMS_Account::for_store( $store_id, $environment );

		if ( ! self::token_matches_application( WQMS_Store::get_connection( $store_id, $environment ), $credentials ) ) {
			delete_transient( $lock_key );

			WQMS::log( sprintf( 'Token renewal for store %s skipped: its token was issued by a different Square application than the one its account now has.', $store_id ), 'warning' );

			return new WP_Error( 'wqms_app_mismatch', __( 'This store\'s Square connection was made with a different Square application than its account uses now. Reconnect the store.', 'woocommerce-square-multi-store' ) );
		}

		$response = WQMS_Square_API::refresh_token( $refresh_token, $credentials );

		delete_transient( $lock_key );

		if ( is_wp_error( $response ) ) {
			self::handle_refresh_failure( $store_id, $response, $environment );

			return $response;
		}

		$access_token = isset( $response['access_token'] ) ? (string) $response['access_token'] : '';

		if ( '' === $access_token ) {
			return new WP_Error( 'wqms_refresh_incomplete', __( 'Square returned an incomplete token renewal response.', 'woocommerce-square-multi-store' ) );
		}

		$fields = array(
			'access_token'   => $access_token,
			// Square just accepted this application for this token, so which application issued it is now known.
			'app_id'         => $credentials['app_id'],
			'expires_at'     => self::parse_expiry( $response ),
			'status'         => WQMS_Store::STATUS_CONNECTED,
			'status_message' => '',
		);

		// Square may return a replacement refresh token; adopt it when it does.
		if ( ! empty( $response['refresh_token'] ) ) {
			$fields['refresh_token'] = (string) $response['refresh_token'];
		}

		$connection = WQMS_Store::get_connection( $store_id, $environment );

		// Do not promote a connection that still has no location selected.
		if ( '' === $connection['location_id'] ) {
			$fields['status'] = WQMS_Store::STATUS_NEEDS_LOCATION;
		}

		$saved = WQMS_Store::save_connection( $store_id, $fields, $environment );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		WQMS::log( sprintf( 'Renewed the Square access token for store %s (%s).', $store_id, $environment ), 'info' );

		return $access_token;
	}

	/**
	 * Record a failed token renewal against the store.
	 *
	 * @param string   $store_id    Internal store ID.
	 * @param WP_Error $error       Failure from Square.
	 * @param string   $environment Environment.
	 * @return void
	 */
	private static function handle_refresh_failure( $store_id, $error, $environment ) {
		WQMS::log( sprintf( 'OAuth token refresh failed for store %s (%s).', $store_id, $environment ), 'error' );

		if ( ! WQMS_Square_API::is_authentication_error( $error ) ) {
			return;
		}

		// The refresh token itself is no longer accepted: the seller must reconnect.
		WQMS_Store::clear_tokens(
			$store_id,
			WQMS_Store::STATUS_REAUTH_REQUIRED,
			__( 'Square rejected the stored credentials. Reconnect this store.', 'woocommerce-square-multi-store' ),
			$environment
		);
	}

	/**
	 * Scheduled proactive token maintenance across all stores.
	 *
	 * @return void
	 */
	public static function run_token_maintenance() {
		foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
			foreach ( array( 'sandbox', 'production' ) as $environment ) {
				$connection = WQMS_Store::get_connection( $store, $environment );

				if ( WQMS_Store::STATUS_REVOKED === $connection['status'] || '' === $connection['refresh_token'] ) {
					continue;
				}

				if ( ! self::needs_refresh( $connection ) ) {
					continue;
				}

				self::refresh_store_token( $store_id, $environment );
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Disconnect
	 * ------------------------------------------------------------------ */

	/**
	 * Handle the admin "Disconnect" action.
	 *
	 * @return void
	 */
	public static function handle_disconnect_request() {
		$store_id = isset( $_GET['store'] ) ? WQMS_Store::sanitize_store_id( wp_unslash( $_GET['store'] ) ) : '';

		self::verify_admin_request( 'wqms_disconnect_store_' . $store_id );

		$store = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			self::redirect_with_notice( 'error', __( 'Unknown store.', 'woocommerce-square-multi-store' ) );
		}

		$result = self::disconnect_store( $store_id );

		if ( is_wp_error( $result ) ) {
			self::redirect_with_notice( 'warning', $result->get_error_message(), $store_id );
		}

		self::redirect_with_notice( 'success', __( 'The Square account was disconnected from this store.', 'woocommerce-square-multi-store' ), $store_id );
	}

	/**
	 * Revoke the seller authorization and clear the stored credentials.
	 *
	 * The store mapping and historical order metadata are left untouched.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool|WP_Error
	 */
	public static function disconnect_store( $store_id, $environment = null ) {
		$environment = $environment ? $environment : WQMS::get_environment();
		$connection  = WQMS_Store::get_connection( $store_id, $environment );
		$revoked     = true;

		if ( '' !== $connection['merchant_id'] && '' !== $connection['access_token'] ) {
			$credentials = WQMS_Account::for_store( $store_id, $environment );

			// Revoking needs the application that issued the token; with another one Square would only refuse.
			$response = self::token_matches_application( $connection, $credentials )
				? WQMS_Square_API::revoke_token( $connection['merchant_id'], $credentials )
				: new WP_Error( 'wqms_app_mismatch', 'The token was issued by a different application.' );

			if ( is_wp_error( $response ) ) {
				$revoked = false;
				WQMS::log( sprintf( 'Square did not confirm revocation for store %s; clearing local credentials anyway.', $store_id ), 'warning' );
			}
		}

		delete_transient( self::locations_key( $store_id, $environment ) );

		$cleared = WQMS_Store::clear_tokens( $store_id, WQMS_Store::STATUS_NOT_CONNECTED, '', $environment );

		if ( is_wp_error( $cleared ) ) {
			return $cleared;
		}

		WQMS_Store::save_connection(
			$store_id,
			array(
				'merchant_id'   => '',
				'merchant_name' => '',
				'location_id'   => '',
				'location_name' => '',
				'currency'      => '',
				'country'       => '',
				'app_id'        => '',
				'connected_at'  => 0,
			),
			$environment
		);

		if ( ! $revoked ) {
			return new WP_Error(
				'wqms_revoke_unconfirmed',
				__( 'The stored credentials were removed, but Square did not confirm the revocation. Check the seller\'s Square account.', 'woocommerce-square-multi-store' )
			);
		}

		WQMS::log( sprintf( 'Store %s was disconnected from Square (%s).', $store_id, $environment ), 'info' );

		return true;
	}

	/**
	 * Mark a store as revoked after Square reports the seller withdrew consent.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return void
	 */
	public static function mark_revoked( $store_id, $environment = null ) {
		WQMS_Store::clear_tokens(
			$store_id,
			WQMS_Store::STATUS_REVOKED,
			__( 'The seller revoked this application\'s access in Square. Reconnect the store to resume payments.', 'woocommerce-square-multi-store' ),
			$environment
		);

		WQMS::log( sprintf( 'Square reported that authorization was revoked for store %s.', $store_id ), 'warning' );
	}

	/* ---------------------------------------------------------------------
	 * Admin request helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Verify capability and nonce for an admin-post action, or stop the request.
	 *
	 * @param string $nonce_action Nonce action name.
	 * @return void
	 */
	private static function verify_admin_request( $nonce_action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Square connections.', 'woocommerce-square-multi-store' ), 403 );
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_die( esc_html__( 'This link has expired. Please reload the settings page and try again.', 'woocommerce-square-multi-store' ), 403 );
		}
	}

	/**
	 * Redirect back to the settings screen carrying a one-time notice.
	 *
	 * @param string $type     Notice type: success, warning or error.
	 * @param string $message  Message text.
	 * @param string $store_id Optional store to focus.
	 * @return void
	 */
	private static function redirect_with_notice( $type, $message, $store_id = '' ) {
		WQMS_Admin::queue_notice( $type, $message );

		self::leave_for(
			WQMS_Admin::settings_url( $store_id ),
			__( 'Back to Square Multi-Store settings', 'woocommerce-square-multi-store' )
		);
	}

	/**
	 * Return the administrator to the settings screen at the end of the callback.
	 *
	 * This issues a real redirect rather than handing the REST layer a 302
	 * response: some hosts and security layers drop the Location header on a
	 * REST response, which would leave the administrator looking at a blank
	 * /wp-json/ page instead of the settings screen. The REST response is kept
	 * only as a fallback for when output has already started.
	 *
	 * @param string $type     Notice type.
	 * @param string $message  Message text.
	 * @param string $store_id Optional store to focus.
	 * @return WP_REST_Response
	 */
	private static function callback_redirect( $type, $message, $store_id = '' ) {
		require_once WQMS_PLUGIN_DIR . 'includes/class-wqms-admin.php';

		WQMS_Admin::queue_notice( $type, $message, self::$notice_user_id );

		$url = WQMS_Admin::settings_url( $store_id );

		WQMS::log( sprintf( 'OAuth callback finished (%s); returning to the settings screen.', $type ), 'info' );

		if ( ! headers_sent() ) {
			wp_safe_redirect( $url );
			exit;
		}

		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', $url );

		return $response;
	}
}
