<?php
/**
 * Square customer lookup, creation and linking for synced orders.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds the buyer in the store's own Square customer directory, creates them if
 * they are not there, and records the Square customer ID on the order so the
 * Square order (and payment) can be linked to it.
 *
 * Customer IDs belong to one Square seller account in one environment, so they
 * are only ever looked up and saved against that seller: never reused for another
 * store, and never carried between Sandbox and Production.
 *
 * Nothing here may stop an order. Every failure returns an empty ID and the order
 * carries on without a customer link.
 */
class WQMS_Square_Customers {

	/** Settings key (in the gateway's settings). */
	const SETTING = 'order_sync_customers';

	/** Order meta. */
	const META_ID     = '_wqms_square_customer_id';
	const META_SOURCE = '_wqms_square_customer_source';

	/** Seconds a customer call may take while a buyer is waiting at checkout. */
	const CHECKOUT_TIMEOUT = 8;

	/**
	 * Whether customer sync is switched on.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === WQMS::get_setting( self::SETTING, 'no' );
	}

	/**
	 * The setting, for the gateway's settings form.
	 *
	 * @return array
	 */
	public static function get_form_fields() {
		return array(
			self::SETTING => array(
				'title'       => __( 'Square customers', 'woocommerce-square-multi-store' ),
				'type'        => 'checkbox',
				'label'       => __( 'Find or create the buyer in the store\'s Square customer directory and link the order to them', 'woocommerce-square-multi-store' ),
				'description' => __( 'Matches by email, then phone, in the pickup store\'s own Square account, and creates the customer if there is none. This puts the buyer\'s name, email and phone in that seller\'s directory. Needs Square order sync; each store must be reconnected once to grant the customers permission.', 'woocommerce-square-multi-store' ),
				'default'     => 'no',
			),
		);
	}

	/**
	 * A phone number in the international form Square accepts, or ''.
	 *
	 * A number Square cannot parse can reject a whole request, so anything that
	 * cannot be made +E.164 with certainty is dropped, never guessed.
	 *
	 * @param string $raw     Phone as entered.
	 * @param string $country ISO country code, used to expand a national number.
	 * @return string
	 */
	public static function normalize_phone( $raw, $country = '' ) {
		$digits = preg_replace( '/[^0-9+]/', '', (string) $raw );

		if ( '' === $digits ) {
			return '';
		}

		if ( 0 !== strpos( $digits, '+' ) && '' !== $country && function_exists( 'WC' ) && WC()->countries ) {
			$code = WC()->countries->get_country_calling_code( strtoupper( $country ) );
			$code = is_array( $code ) ? (string) reset( $code ) : (string) $code;
			$code = ltrim( $code, '+' );

			if ( '' !== $code ) {
				if ( 0 === strpos( $digits, '0' ) ) {
					$digits = '+' . $code . substr( $digits, 1 );
				} elseif ( 0 === strpos( $digits, $code ) && strlen( $digits ) >= strlen( $code ) + 9 ) {
					$digits = '+' . $digits; // Already carries the country code, just without the plus.
				} elseif ( strlen( $digits ) >= 8 && strlen( $digits ) <= 10 ) {
					$digits = '+' . $code . $digits; // A national number typed without its leading zero.
				}
			}
		}

		return preg_match( '/^\+[1-9][0-9]{6,14}$/', $digits ) ? $digits : '';
	}

	/**
	 * Resolve the order's buyer to a Square customer ID, and remember it.
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $context Seller context: token, merchant_id.
	 * @param int|null $timeout Seconds per call.
	 * @return string Square customer ID, or '' when there is none.
	 */
	public static function resolve( WC_Order $order, array $context, $timeout = null ) {
		try {
			if ( ! self::is_enabled() ) {
				return '';
			}

			$existing = (string) $order->get_meta( self::META_ID, true );

			if ( '' !== $existing ) {
				return $existing;
			}

			$email = is_email( $order->get_billing_email() ) ? strtolower( $order->get_billing_email() ) : '';
			$phone = self::normalize_phone( $order->get_billing_phone(), $order->get_billing_country() );

			if ( '' === $email && '' === $phone ) {
				return '';
			}

			$token = (string) $context['token'];

			// Email first, then phone: an email is the more reliable identity.
			foreach ( array(
				'email' => $email,
				'phone' => $phone,
			) as $kind => $value ) {
				if ( '' === $value ) {
					continue;
				}

				$found = self::search( $token, $kind, $value, $timeout );

				if ( is_wp_error( $found ) ) {
					return self::fail( $order, $found );
				}

				if ( '' !== $found ) {
					return self::remember( $order, $found, 'existing' );
				}
			}

			$created = self::create( $order, $context, $email, $phone, $timeout );

			if ( is_wp_error( $created ) ) {
				return self::fail( $order, $created );
			}

			return self::remember( $order, $created, 'new' );
		} catch ( Throwable $e ) {
			WQMS::log( sprintf( 'Square customer sync for order %d hit an unexpected error: %s', $order->get_id(), $e->getMessage() ), 'error' );
			WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_CUSTOMER, WQMS_Sync_Log::OUT, 'error', 'customer_error', sprintf( 'Customer sync for order %d hit an unexpected error: %s', $order->get_id(), $e->getMessage() ), array( 'order_id' => $order->get_id() ) );

			return '';
		}
	}

	/**
	 * Look a customer up by exact email or phone.
	 *
	 * @param string   $token   Access token.
	 * @param string   $kind    'email' or 'phone'.
	 * @param string   $value   Value to match.
	 * @param int|null $timeout Seconds.
	 * @return string|WP_Error Customer ID, '' when none matches.
	 */
	private static function search( $token, $kind, $value, $timeout ) {
		$field = 'email' === $kind ? 'email_address' : 'phone_number';

		$response = WQMS_Square_API::search_customers(
			$token,
			array(
				'limit' => 1,
				'query' => array(
					'filter' => array( $field => array( 'exact' => $value ) ),
					// Oldest first, so a buyer with duplicates always resolves to the same profile.
					'sort'   => array(
						'field' => 'CREATED_AT',
						'order' => 'ASC',
					),
				),
			),
			$timeout
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$customers = isset( $response['customers'] ) && is_array( $response['customers'] ) ? $response['customers'] : array();

		return ( ! empty( $customers[0]['id'] ) ) ? sanitize_text_field( (string) $customers[0]['id'] ) : '';
	}

	/**
	 * Create the customer.
	 *
	 * The idempotency key is a pure function of the seller and the email or phone,
	 * so two orders placed at once cannot make two profiles.
	 *
	 * @param WC_Order $order   Order.
	 * @param array    $context Seller context.
	 * @param string   $email   Email, or ''.
	 * @param string   $phone   Phone in +E.164, or ''.
	 * @param int|null $timeout Seconds.
	 * @return string|WP_Error Customer ID.
	 */
	private static function create( WC_Order $order, array $context, $email, $phone, $timeout ) {
		$identity = '' !== $email ? $email : $phone;
		$body     = array(
			'idempotency_key' => substr( hash( 'sha256', implode( '|', array( 'customer', $context['merchant_id'], $identity ) ) ), 0, 45 ),
			'reference_id'    => $order->get_customer_id() ? 'wc-user-' . $order->get_customer_id() : '',
		);

		if ( '' === $body['reference_id'] ) {
			unset( $body['reference_id'] );
		}

		if ( '' !== $order->get_billing_first_name() ) {
			$body['given_name'] = mb_substr( $order->get_billing_first_name(), 0, 300 );
		}

		if ( '' !== $order->get_billing_last_name() ) {
			$body['family_name'] = mb_substr( $order->get_billing_last_name(), 0, 300 );
		}

		if ( '' !== $email ) {
			$body['email_address'] = $email;
		}

		if ( '' !== $phone ) {
			$body['phone_number'] = $phone;
		}

		$response = WQMS_Square_API::create_customer( (string) $context['token'], $body, $timeout );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return ! empty( $response['customer']['id'] ) ? sanitize_text_field( (string) $response['customer']['id'] ) : new WP_Error( 'wqms_malformed_response', 'Square returned no customer.' );
	}

	/**
	 * Save the link on the order.
	 *
	 * @param WC_Order $order  Order.
	 * @param string   $id     Square customer ID.
	 * @param string   $source 'existing' or 'new'.
	 * @return string The ID.
	 */
	private static function remember( WC_Order $order, $id, $source ) {
		$order->update_meta_data( self::META_ID, $id );
		$order->update_meta_data( self::META_SOURCE, $source );
		$order->save_meta_data();

		WQMS_Sync_Log::record(
			WQMS_Sync_Log::TYPE_CUSTOMER,
			WQMS_Sync_Log::OUT,
			'info',
			'new' === $source ? 'customer_created' : 'customer_matched',
			sprintf( 'Order %d linked to the %s Square customer.', $order->get_id(), 'new' === $source ? 'new' : 'existing' ),
			array(
				'order_id'  => $order->get_id(),
				'reference' => $id,
			)
		);

		$order->add_order_note(
			sprintf(
				/* translators: 1: "existing" or "new", 2: Square customer ID. */
				__( 'Linked to the %1$s Square customer %2$s.', 'woocommerce-square-multi-store' ),
				'new' === $source ? __( 'new', 'woocommerce-square-multi-store' ) : __( 'existing', 'woocommerce-square-multi-store' ),
				$id
			)
		);

		return $id;
	}

	/**
	 * A customer failure never blocks the order: log it, say so on the order, move on.
	 *
	 * @param WC_Order $order Order.
	 * @param WP_Error $error Error.
	 * @return string Always ''.
	 */
	private static function fail( WC_Order $order, $error ) {
		$summary = WQMS_Square_API::summarize_errors( WQMS_Square_API::get_error_entries( $error ) );
		$summary = '' !== $summary ? $summary : $error->get_error_message();

		WQMS::log( sprintf( 'Square customer sync for order %d skipped: %s', $order->get_id(), $summary ), 'warning' );
		WQMS_Sync_Log::record( WQMS_Sync_Log::TYPE_CUSTOMER, WQMS_Sync_Log::OUT, 'warning', 'customer_failed', sprintf( 'Customer sync for order %d failed; the order carries no customer: %s', $order->get_id(), $summary ), array( 'order_id' => $order->get_id() ) );

		if ( '1' !== (string) $order->get_meta( '_wqms_customer_note_sent', true ) ) {
			$order->update_meta_data( '_wqms_customer_note_sent', '1' );
			$order->save_meta_data();
			$order->add_order_note(
				sprintf(
					/* translators: %s: Square's error. */
					__( 'The Square customer could not be linked, so the order carries no customer: %s', 'woocommerce-square-multi-store' ),
					$summary
				)
			);
		}

		return '';
	}
}
