<?php
/**
 * Square API client.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Centralised Square API communication.
 *
 * Every HTTP call to Square goes through this class, so timeouts, API version
 * pinning, status-code handling and error sanitisation are defined once.
 */
class WQMS_Square_API {

	/** Request timeout in seconds. */
	const TIMEOUT = 20;

	/**
	 * Perform a request against the Square API.
	 *
	 * @param string      $method       HTTP method.
	 * @param string      $path         API path, e.g. '/v2/locations'.
	 * @param array|null  $body         Request body, JSON-encoded when present.
	 * @param string      $access_token Seller-scoped OAuth access token.
	 * @param array       $headers      Additional headers.
	 * @param int|null    $timeout      Seconds; defaults to self::TIMEOUT. Calls made while a customer waits use a short one.
	 * @return array|WP_Error Decoded response body on success.
	 */
	public static function request( $method, $path, $body = null, $access_token = '', array $headers = array(), $timeout = null ) {
		$url = WQMS::api_base_url() . $path;

		$request_headers = array_merge(
			array(
				'Square-Version' => WQMS_SQUARE_API_VERSION,
				'Accept'         => 'application/json',
				'Content-Type'   => 'application/json',
			),
			$headers
		);

		if ( '' !== $access_token && ! isset( $request_headers['Authorization'] ) ) {
			$request_headers['Authorization'] = 'Bearer ' . $access_token;
		}

		$args = array(
			'method'      => strtoupper( $method ),
			'headers'     => $request_headers,
			'timeout'     => null === $timeout ? self::TIMEOUT : max( 1, (int) $timeout ),
			'redirection' => 0,
			'user-agent'  => 'WooCommerce-Square-Multi-Store/' . WQMS_VERSION . ' (WordPress/' . get_bloginfo( 'version' ) . ')',
		);

		if ( null !== $body ) {
			$encoded = wp_json_encode( $body );

			if ( false === $encoded ) {
				return new WP_Error( 'wqms_encode_failed', __( 'The request to Square could not be encoded.', 'woocommerce-square-multi-store' ) );
			}

			$args['body'] = $encoded;
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			WQMS::log(
				sprintf( 'Square request %s %s failed at the transport layer: %s', $args['method'], $path, $response->get_error_message() ),
				'error'
			);

			return new WP_Error(
				'wqms_transport_error',
				__( 'Square could not be reached. Please try again.', 'woocommerce-square-multi-store' ),
				array( 'detail' => $response->get_error_message() )
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$raw    = wp_remote_retrieve_body( $response );
		$data   = json_decode( $raw, true );

		if ( '' !== $raw && ( null === $data || ! is_array( $data ) ) ) {
			WQMS::log( sprintf( 'Square request %s %s returned a malformed response (HTTP %d).', $args['method'], $path, $status ), 'error' );

			return new WP_Error(
				'wqms_malformed_response',
				__( 'Square returned an unexpected response.', 'woocommerce-square-multi-store' ),
				array( 'status' => $status )
			);
		}

		if ( $status < 200 || $status >= 300 ) {
			return self::build_api_error( $status, is_array( $data ) ? $data : array(), $args['method'], $path );
		}

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Build a sanitised WP_Error from a Square error response.
	 *
	 * The error data keeps Square's machine-readable category and code (useful
	 * and non-sensitive) and a truncated detail string. It never carries the
	 * request body or credentials.
	 *
	 * @param int    $status HTTP status code.
	 * @param array  $data   Decoded response body.
	 * @param string $method HTTP method, for logging.
	 * @param string $path   API path, for logging.
	 * @return WP_Error
	 */
	private static function build_api_error( $status, array $data, $method, $path ) {
		$errors = array();

		if ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
			foreach ( $data['errors'] as $error ) {
				if ( ! is_array( $error ) ) {
					continue;
				}

				$errors[] = array(
					'category' => isset( $error['category'] ) ? sanitize_text_field( (string) $error['category'] ) : '',
					'code'     => isset( $error['code'] ) ? sanitize_text_field( (string) $error['code'] ) : '',
					'detail'   => isset( $error['detail'] ) ? substr( sanitize_text_field( (string) $error['detail'] ), 0, 300 ) : '',
					'field'    => isset( $error['field'] ) ? sanitize_text_field( (string) $error['field'] ) : '',
				);
			}
		}

		WQMS::log(
			sprintf(
				'Square request %s %s failed (HTTP %d): %s',
				$method,
				$path,
				$status,
				'' === self::summarize_errors( $errors ) ? 'no error detail returned' : self::summarize_errors( $errors )
			),
			'error'
		);

		return new WP_Error(
			'wqms_api_error',
			__( 'Square rejected the request.', 'woocommerce-square-multi-store' ),
			array(
				'status' => $status,
				'errors' => $errors,
			)
		);
	}

	/**
	 * Build a short, log-safe summary of Square errors.
	 *
	 * @param array $errors Sanitised error entries.
	 * @return string
	 */
	public static function summarize_errors( array $errors ) {
		$parts = array();

		foreach ( $errors as $error ) {
			$parts[] = trim( $error['category'] . '/' . $error['code'] . ( '' !== $error['detail'] ? ' ' . $error['detail'] : '' ) );
		}

		return implode( '; ', $parts );
	}

	/**
	 * Extract the error entries carried by a WP_Error from this class.
	 *
	 * @param WP_Error $error Error object.
	 * @return array
	 */
	public static function get_error_entries( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return array();
		}

		$data = $error->get_error_data();

		return isset( $data['errors'] ) && is_array( $data['errors'] ) ? $data['errors'] : array();
	}

	/**
	 * Whether an error indicates the seller's access token is no longer usable.
	 *
	 * @param WP_Error $error Error object.
	 * @return bool
	 */
	public static function is_authentication_error( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return false;
		}

		$data = $error->get_error_data();

		if ( isset( $data['status'] ) && 401 === (int) $data['status'] ) {
			return true;
		}

		foreach ( self::get_error_entries( $error ) as $entry ) {
			if ( in_array( $entry['code'], array( 'UNAUTHORIZED', 'ACCESS_TOKEN_EXPIRED', 'ACCESS_TOKEN_REVOKED', 'INVALID_TOKEN' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/* ---------------------------------------------------------------------
	 * OAuth
	 * ------------------------------------------------------------------ */

	/**
	 * Call the Square OAuth token endpoint.
	 *
	 * The client secret travels in the request body, never in a log or response.
	 *
	 * @param array      $params      Grant-specific parameters.
	 * @param array|null $credentials An account's credentials (WQMS_Account::for_store()). Without them nothing is sent.
	 * @return array|WP_Error
	 */
	public static function oauth_token( array $params, $credentials = null ) {
		$app_id     = is_array( $credentials ) ? (string) $credentials['app_id'] : '';
		$app_secret = is_array( $credentials ) ? (string) $credentials['app_secret'] : '';

		if ( '' === $app_id || '' === $app_secret ) {
			return new WP_Error(
				'wqms_missing_app_credentials',
				__( 'The Square application ID and secret must be configured first.', 'woocommerce-square-multi-store' )
			);
		}

		$body = array_merge(
			array(
				'client_id'     => $app_id,
				'client_secret' => $app_secret,
			),
			$params
		);

		return self::request( 'POST', '/oauth2/token', $body );
	}

	/**
	 * Exchange an authorization code for tokens.
	 *
	 * @param string     $code         Authorization code from the OAuth callback.
	 * @param string     $redirect_uri Redirect URI used in the authorization request.
	 * @param array|null $credentials  An account's credentials.
	 * @return array|WP_Error
	 */
	public static function exchange_code( $code, $redirect_uri, $credentials = null ) {
		return self::oauth_token(
			array(
				'grant_type'   => 'authorization_code',
				'code'         => $code,
				'redirect_uri' => $redirect_uri,
			),
			$credentials
		);
	}

	/**
	 * Obtain a fresh access token using a refresh token.
	 *
	 * @param string     $refresh_token Stored refresh token.
	 * @param array|null $credentials   The credentials of the application that issued it.
	 * @return array|WP_Error
	 */
	public static function refresh_token( $refresh_token, $credentials = null ) {
		return self::oauth_token(
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $refresh_token,
			),
			$credentials
		);
	}

	/**
	 * Revoke a seller's authorization.
	 *
	 * @param string     $merchant_id Square merchant ID.
	 * @param array|null $credentials The credentials of the application the seller authorised. Without them nothing is sent.
	 * @return array|WP_Error
	 */
	public static function revoke_token( $merchant_id, $credentials = null ) {
		$app_id     = is_array( $credentials ) ? (string) $credentials['app_id'] : '';
		$app_secret = is_array( $credentials ) ? (string) $credentials['app_secret'] : '';

		if ( '' === $app_id || '' === $app_secret ) {
			return new WP_Error(
				'wqms_missing_app_credentials',
				__( 'The Square application ID and secret must be configured first.', 'woocommerce-square-multi-store' )
			);
		}

		return self::request(
			'POST',
			'/oauth2/revoke',
			array(
				'client_id'   => $app_id,
				'merchant_id' => $merchant_id,
			),
			'',
			array( 'Authorization' => 'Client ' . $app_secret )
		);
	}

	/* ---------------------------------------------------------------------
	 * Merchants and locations
	 * ------------------------------------------------------------------ */

	/**
	 * Retrieve the authorising merchant.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $merchant_id  Merchant ID, or 'me' for the token's own merchant.
	 * @return array|WP_Error
	 */
	public static function get_merchant( $access_token, $merchant_id = 'me' ) {
		return self::request( 'GET', '/v2/merchants/' . rawurlencode( $merchant_id ), null, $access_token );
	}

	/**
	 * List the seller's locations.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @return array|WP_Error
	 */
	public static function get_locations( $access_token ) {
		return self::request( 'GET', '/v2/locations', null, $access_token );
	}

	/**
	 * Retrieve a single location.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $location_id  Square location ID.
	 * @param int    $timeout      Seconds to wait for Square; null for the usual wait.
	 * @return array|WP_Error
	 */
	public static function get_location( $access_token, $location_id, $timeout = null ) {
		return self::request( 'GET', '/v2/locations/' . rawurlencode( $location_id ), null, $access_token, array(), $timeout );
	}

	/* ---------------------------------------------------------------------
	 * Payments and refunds
	 * ------------------------------------------------------------------ */

	/**
	 * Create a payment.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Create-payment request body.
	 * @return array|WP_Error
	 */
	public static function create_payment( $access_token, array $body ) {
		return self::request( 'POST', '/v2/payments', $body, $access_token );
	}

	/**
	 * Retrieve a payment.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $payment_id   Square payment ID.
	 * @return array|WP_Error
	 */
	public static function get_payment( $access_token, $payment_id ) {
		return self::request( 'GET', '/v2/payments/' . rawurlencode( $payment_id ), null, $access_token );
	}

	/**
	 * Cancel a payment that has not been completed (status APPROVED or PENDING).
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $payment_id   Square payment ID.
	 * @return array|WP_Error
	 */
	public static function cancel_payment( $access_token, $payment_id ) {
		return self::request( 'POST', '/v2/payments/' . rawurlencode( $payment_id ) . '/cancel', new stdClass(), $access_token );
	}

	/**
	 * Refund a payment.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Refund-payment request body.
	 * @return array|WP_Error
	 */
	public static function refund_payment( $access_token, array $body ) {
		return self::request( 'POST', '/v2/refunds', $body, $access_token );
	}

	/* ---------------------------------------------------------------------
	 * Orders
	 * ------------------------------------------------------------------ */

	/**
	 * The permissions an access token actually holds, and when it expires.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function retrieve_token_status( $access_token, $timeout = null ) {
		return self::request( 'POST', '/oauth2/token/status', null, $access_token, array(), $timeout );
	}

	/**
	 * Create an order.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Create-order request body.
	 * @return array|WP_Error
	 */
	public static function create_order( $access_token, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/orders', $body, $access_token, array(), $timeout );
	}

	/**
	 * Search a seller's customers.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Search-customers request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function search_customers( $access_token, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/customers/search', $body, $access_token, array(), $timeout );
	}

	/**
	 * Create a customer.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Create-customer request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function create_customer( $access_token, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/customers', $body, $access_token, array(), $timeout );
	}

	/**
	 * Retrieve an order.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $order_id     Square order ID.
	 * @return array|WP_Error
	 */
	public static function get_order( $access_token, $order_id, $timeout = null ) {
		return self::request( 'GET', '/v2/orders/' . rawurlencode( $order_id ), null, $access_token, array(), $timeout );
	}

	/**
	 * Update an order with a sparse order object and its current version.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $order_id     Square order ID.
	 * @param array  $body         Update-order request body.
	 * @return array|WP_Error
	 */
	public static function update_order( $access_token, $order_id, array $body, $timeout = null ) {
		return self::request( 'PUT', '/v2/orders/' . rawurlencode( $order_id ), $body, $access_token, array(), $timeout );
	}

	/**
	 * Pay an order with the payments already made against it (none, for an order whose total is zero).
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $order_id     Square order ID.
	 * @param array  $body         Pay-order request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function pay_order( $access_token, $order_id, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/orders/' . rawurlencode( $order_id ) . '/pay', $body, $access_token, array(), $timeout );
	}

	/**
	 * Retrieve a refund.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $refund_id    Square refund ID.
	 * @return array|WP_Error
	 */
	public static function get_refund( $access_token, $refund_id ) {
		return self::request( 'GET', '/v2/refunds/' . rawurlencode( $refund_id ), null, $access_token );
	}

	/* ---------------------------------------------------------------------
	 * Invoices (catering balance invoices; see WQMS_Invoice_Lab)
	 * ------------------------------------------------------------------ */

	/**
	 * Create an invoice for an open order. Needs the INVOICES_WRITE and ORDERS_WRITE permissions.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Create-invoice request body (idempotency_key, invoice).
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function create_invoice( $access_token, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/invoices', $body, $access_token, array(), $timeout );
	}

	/**
	 * Retrieve an invoice.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $invoice_id   Square invoice ID.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function get_invoice( $access_token, $invoice_id, $timeout = null ) {
		return self::request( 'GET', '/v2/invoices/' . rawurlencode( $invoice_id ), null, $access_token, array(), $timeout );
	}

	/**
	 * Publish a draft invoice (body: version, idempotency_key).
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $invoice_id   Square invoice ID.
	 * @param array  $body         Publish request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function publish_invoice( $access_token, $invoice_id, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/invoices/' . rawurlencode( $invoice_id ) . '/publish', $body, $access_token, array(), $timeout );
	}

	/**
	 * Cancel a published invoice (body: version). Square also cancels the invoice's order.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $invoice_id   Square invoice ID.
	 * @param array  $body         Cancel request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function cancel_invoice( $access_token, $invoice_id, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/invoices/' . rawurlencode( $invoice_id ) . '/cancel', $body, $access_token, array(), $timeout );
	}

	/**
	 * Delete a draft invoice.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param string $invoice_id   Square invoice ID.
	 * @param int    $version      The invoice's current version.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function delete_invoice( $access_token, $invoice_id, $version, $timeout = null ) {
		return self::request( 'DELETE', '/v2/invoices/' . rawurlencode( $invoice_id ) . '?version=' . (int) $version, null, $access_token, array(), $timeout );
	}

	/**
	 * Search invoices at a location.
	 *
	 * @param string $access_token Seller-scoped access token.
	 * @param array  $body         Search-invoices request body.
	 * @param int    $timeout      Seconds.
	 * @return array|WP_Error
	 */
	public static function search_invoices( $access_token, array $body, $timeout = null ) {
		return self::request( 'POST', '/v2/invoices/search', $body, $access_token, array(), $timeout );
	}
}
