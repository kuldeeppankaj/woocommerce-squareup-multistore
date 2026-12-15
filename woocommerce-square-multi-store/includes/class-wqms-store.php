<?php
/**
 * Store data model and store resolution.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores, their Square connections, and the resolution of a cart or order to
 * exactly one store.
 *
 * This class is the single authority for "which store does this purchase belong
 * to". It is used by cart validation, checkout, payment processing, refunds and
 * admin diagnostics so that all of them agree.
 *
 * It never returns decrypted credentials to frontend code: callers that need a
 * token must ask for it explicitly via get_access_token().
 */
class WQMS_Store {

	/** Option holding the store configuration. */
	const OPTION = 'wqms_stores';

	/** Connection status: fully connected and usable. */
	const STATUS_CONNECTED = 'connected';

	/** Connection status: authorized, but no Square location selected yet. */
	const STATUS_NEEDS_LOCATION = 'needs_location';

	/** Connection status: the seller (or we) revoked the authorization. */
	const STATUS_REVOKED = 'revoked';

	/** Connection status: token refresh failed, reauthorization required. */
	const STATUS_REAUTH_REQUIRED = 'reauth_required';

	/** Connection status: no Square authorization at all. */
	const STATUS_NOT_CONNECTED = 'not_connected';

	/**
	 * Cached cart resolution result for the current request.
	 *
	 * @var array|WP_Error|null
	 */
	private static $cart_resolution = null;

	/**
	 * Register cart validation hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Classic cart and checkout.
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart_notice' ) );

		/*
		 * Store API (Blocks cart and checkout).
		 *
		 * Deliberately NOT hooked to woocommerce_store_api_cart_errors. That hook
		 * runs on every cart route, including the request the checkout block makes
		 * to load itself, and WooCommerce turns anything added there into an HTTP
		 * 409 -- a "the cart changed, refetch and retry" signal. A pickup store
		 * that is unchosen, closed or missing an item is not resolvable by
		 * refetching, and the Blocks checkout has no store selector of its own, so
		 * the customer was left watching a spinner with nothing to act on.
		 *
		 * The block therefore lands at place-order time instead, where it becomes
		 * an ordinary checkout error the customer can read and fix.
		 */
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'validate_before_place_order' ), 5, 2 );

		// Prevent a conflicting product from entering the cart in the first place.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 10, 3 );

		// Any cart change invalidates the cached resolution.
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'flush_cart_cache' ) );
		add_action( 'woocommerce_cart_item_removed', array( __CLASS__, 'flush_cart_cache' ) );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'flush_cart_cache' ) );
	}

	/* ---------------------------------------------------------------------
	 * Data model
	 * ------------------------------------------------------------------ */

	/**
	 * Default shape of a store record.
	 *
	 * @return array
	 */
	public static function default_store() {
		return array(
			'id'           => '',
			'name'         => '',
			// Location.
			'address'      => '',
			'address_2'    => '',
			'city'         => '',
			'state'        => '',
			'postcode'     => '',
			'country'      => '',
			'latitude'     => '',
			'longitude'    => '',
			// Contact and presentation.
			'phone'        => '',
			'email'        => '',
			'abn'          => '',
			'image_id'     => 0,
			// Where this store is ordered from for delivery. Delivery is not
			// fulfilled by this site: these are links out to the store's own
			// listing on each platform, and an empty one simply means the store
			// is not on that platform. See WQMS_Delivery.
			'ubereats_url' => '',
			'doordash_url' => '',
			// Opening hours, keyed by day slug; see sanitize_hours().
			'timezone'     => '',
			'hours'        => array(),
			// The hours come from the store's Square location (see WQMS_Hours_Sync) and are not edited here. Until a store's first sync, any
			// hours it already had stay in force.
			'hours_synced_at' => 0,
			'timezone_from_square' => false,
			'hours_sync_error' => '',
			// Closures set on this site (public holidays, emergencies): see get_closures(). Square's own hours are never touched by them.
			'closures'     => array(),
			// Whether this store's catering orders get a Square invoice for the balance (see WQMS_Square_Invoice).
			'catering_invoices' => false,
			// The Square account (business and application) this store belongs to, see WQMS_Account. Empty means the default account.
			'account_id'   => '',
			// Retained only to drive the one-time migration off the old
			// category-based routing. Nothing else reads it.
			'category_id'  => 0,
			'enabled'      => false,
			'created_at'   => 0,
			'updated_at'   => 0,
			'connections'  => array(),
		);
	}

	/**
	 * The delivery platforms a store can link out to.
	 *
	 * Keyed by the store field holding the link, so adding a third platform is
	 * one entry here plus a default in default_store() -- nothing that reads or
	 * saves them needs revisiting. The labels are the platforms' own names and
	 * are deliberately not translated.
	 *
	 * @return array Store field => platform label.
	 */
	public static function get_delivery_platforms() {
		return array(
			'ubereats_url' => 'Uber Eats',
			'doordash_url' => 'DoorDash',
		);
	}

	/**
	 * Validate a delivery platform link.
	 *
	 * An empty value is valid and means "not on this platform". Anything else
	 * must be an absolute http or https URL with a host: a scheme-less or
	 * javascript: value would either break the link or put an attacker's script
	 * behind a button the customer is invited to click.
	 *
	 * The scheme is required in the submitted value rather than added for the
	 * administrator. esc_url_raw() will happily prepend http:// to anything,
	 * which turns a typo -- or a sentence -- into a plausible-looking link that
	 * only fails once a customer has clicked it and left the site. Refusing is
	 * the kinder failure: it is reported on the settings screen, immediately.
	 *
	 * @param string $url Submitted URL.
	 * @return string|WP_Error Sanitized URL, or an error describing the refusal.
	 */
	public static function sanitize_delivery_url( $url ) {
		$url = trim( (string) $url );

		if ( '' === $url ) {
			return '';
		}

		$has_scheme = (bool) preg_match( '#^https?://#i', $url );
		$url        = $has_scheme ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		$scheme     = '' !== $url ? wp_parse_url( $url, PHP_URL_SCHEME ) : '';
		$host       = '' !== $url ? wp_parse_url( $url, PHP_URL_HOST ) : '';

		if ( '' === $url || ! in_array( $scheme, array( 'http', 'https' ), true ) || ! $host || false === strpos( $host, '.' ) ) {
			return new WP_Error(
				'wqms_invalid_delivery_url',
				__( 'A delivery link must be a full web address beginning with http:// or https://.', 'woocommerce-square-multi-store' )
			);
		}

		return $url;
	}

	/**
	 * Day slugs used as keys in a store's opening hours, Monday first.
	 *
	 * @return array Slug => translated label.
	 */
	public static function get_days() {
		return array(
			'mon' => __( 'Monday', 'woocommerce-square-multi-store' ),
			'tue' => __( 'Tuesday', 'woocommerce-square-multi-store' ),
			'wed' => __( 'Wednesday', 'woocommerce-square-multi-store' ),
			'thu' => __( 'Thursday', 'woocommerce-square-multi-store' ),
			'fri' => __( 'Friday', 'woocommerce-square-multi-store' ),
			'sat' => __( 'Saturday', 'woocommerce-square-multi-store' ),
			'sun' => __( 'Sunday', 'woocommerce-square-multi-store' ),
		);
	}

	/**
	 * Default shape of a per-environment Square connection.
	 *
	 * @return array
	 */
	public static function default_connection() {
		return array(
			'merchant_id'    => '',
			'merchant_name'  => '',
			'location_id'    => '',
			'location_name'  => '',
			'currency'       => '',
			'country'        => '',
			'access_token'   => '',
			'refresh_token'  => '',
			// The application ID that issued the tokens. Empty on connections made before accounts existed (unknown).
			'app_id'         => '',
			'expires_at'     => 0,
			'status'         => self::STATUS_NOT_CONNECTED,
			'status_message' => '',
			'connected_at'   => 0,
			'updated_at'     => 0,
		);
	}

	/**
	 * Retrieve all configured stores.
	 *
	 * @return array Store records keyed by store ID.
	 */
	public static function get_stores() {
		$stores = get_option( self::OPTION, array() );

		if ( ! is_array( $stores ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $stores as $store_id => $store ) {
			if ( ! is_array( $store ) ) {
				continue;
			}

			$store       = wp_parse_args( $store, self::default_store() );
			$store['id'] = (string) $store_id;

			if ( ! is_array( $store['connections'] ) ) {
				$store['connections'] = array();
			}

			$normalized[ (string) $store_id ] = $store;
		}

		return $normalized;
	}

	/**
	 * Retrieve a single store record.
	 *
	 * @param string $store_id Internal store ID.
	 * @return array|null
	 */
	public static function get_store( $store_id ) {
		$stores   = self::get_stores();
		$store_id = (string) $store_id;

		return isset( $stores[ $store_id ] ) ? $stores[ $store_id ] : null;
	}

	/**
	 * Retrieve only the enabled stores.
	 *
	 * @return array
	 */
	public static function get_enabled_stores() {
		return array_filter(
			self::get_stores(),
			static function ( $store ) {
				return ! empty( $store['enabled'] );
			}
		);
	}

	/**
	 * Persist the full store collection.
	 *
	 * @param array $stores Store records keyed by store ID.
	 * @return void
	 */
	private static function save_stores( array $stores ) {
		update_option( self::OPTION, $stores, false );
		self::$cart_resolution = null;

		/**
		 * Fires whenever the store registry changes.
		 *
		 * @param array $stores The stores as saved.
		 */
		do_action( 'wqms_stores_changed', $stores );
	}

	/**
	 * Create or update a store record.
	 *
	 * Only the descriptive fields are written here; Square connection data is
	 * managed separately by save_connection() so that saving the admin form can
	 * never clobber stored tokens.
	 *
	 * @param array $data Store fields: id, name, category_id, enabled.
	 * @return string|WP_Error Store ID on success.
	 */
	public static function save_store( array $data ) {
		$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'wqms_invalid_name', __( 'A store name is required.', 'woocommerce-square-multi-store' ) );
		}

		$stores   = self::get_stores();
		$store_id = isset( $data['id'] ) ? self::sanitize_store_id( $data['id'] ) : '';
		$existing = '' !== $store_id && isset( $stores[ $store_id ] ) ? $stores[ $store_id ] : null;

		if ( '' === $store_id ) {
			$store_id = self::generate_store_id( $name, $stores );
		}

		$category_id = isset( $data['category_id'] ) ? absint( $data['category_id'] ) : 0;

		if ( $category_id > 0 ) {
			$term = get_term( $category_id, 'product_cat' );

			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'wqms_invalid_category', __( 'The selected product category does not exist.', 'woocommerce-square-multi-store' ) );
			}

			$conflict = self::find_store_by_category( $category_id, $stores );

			if ( null !== $conflict && $conflict !== $store_id ) {
				return new WP_Error(
					'wqms_category_in_use',
					sprintf(
						/* translators: %s: store name. */
						__( 'That product category is already mapped to the store "%s". Each category may map to only one store.', 'woocommerce-square-multi-store' ),
						isset( $stores[ $conflict ]['name'] ) ? $stores[ $conflict ]['name'] : $conflict
					)
				);
			}
		}

		$now = time();

		$store = $existing ? $existing : self::default_store();

		$store['id']   = $store_id;
		$store['name'] = $name;

		// A new store is given the only account there is, so the common case is one click.
		if ( ! $existing && '' === (string) $store['account_id'] ) {
			$store['account_id'] = WQMS_Account::only_account_id();
		}

		// Plain text fields, each left untouched when absent from the request.
		foreach ( array( 'address', 'address_2', 'city', 'state', 'postcode', 'phone', 'abn' ) as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$store[ $field ] = sanitize_text_field( $data[ $field ] );
			}
		}

		if ( isset( $data['country'] ) ) {
			$store['country'] = self::sanitize_country( $data['country'] );
		}

		if ( isset( $data['email'] ) ) {
			$email = sanitize_email( $data['email'] );

			if ( '' !== (string) $data['email'] && ! is_email( $email ) ) {
				return new WP_Error( 'wqms_invalid_email', __( 'The store notification email address is not valid.', 'woocommerce-square-multi-store' ) );
			}

			$store['email'] = $email;
		}

		if ( isset( $data['image_id'] ) ) {
			$store['image_id'] = absint( $data['image_id'] );
		}

		/*
		 * Delivery platform links. Both are optional -- a store that is on
		 * neither platform simply shows no delivery buttons -- but a value that
		 * is present and not a usable http(s) URL is refused rather than stored,
		 * because a broken link is worse than an absent one: the customer only
		 * finds out after leaving the site.
		 */
		foreach ( self::get_delivery_platforms() as $field => $label ) {
			if ( ! isset( $data[ $field ] ) ) {
				continue;
			}

			$url = self::sanitize_delivery_url( $data[ $field ] );

			if ( is_wp_error( $url ) ) {
				return $url;
			}

			$store[ $field ] = $url;
		}

		foreach ( array( 'latitude' => 90, 'longitude' => 180 ) as $field => $limit ) {
			if ( ! isset( $data[ $field ] ) ) {
				continue;
			}

			$value = trim( (string) $data[ $field ] );

			if ( '' === $value ) {
				$store[ $field ] = '';
				continue;
			}

			if ( ! is_numeric( $value ) || abs( (float) $value ) > $limit ) {
				return new WP_Error(
					'wqms_invalid_coordinates',
					__( 'Store coordinates must be valid latitude and longitude values.', 'woocommerce-square-multi-store' )
				);
			}

			$store[ $field ] = (string) round( (float) $value, 7 );
		}

		// Hours and timezone copied from Square are written only by the sync, never by a form.
		$hours_locked    = self::hours_locked( $store );
		$timezone_locked = ! empty( $store['timezone_from_square'] );

		if ( ! $timezone_locked && isset( $data['timezone'] ) ) {
			$timezone = sanitize_text_field( $data['timezone'] );

			if ( '' !== $timezone && ! in_array( $timezone, timezone_identifiers_list(), true ) ) {
				return new WP_Error( 'wqms_invalid_timezone', __( 'The selected store timezone is not recognised.', 'woocommerce-square-multi-store' ) );
			}

			$store['timezone'] = $timezone;
		}

		if ( ! $hours_locked && isset( $data['hours'] ) ) {
			$hours = self::sanitize_hours( $data['hours'] );

			if ( is_wp_error( $hours ) ) {
				return $hours;
			}

			$store['hours'] = $hours;
		}

		$store['category_id'] = $category_id;
		$store['enabled']     = ! empty( $data['enabled'] );

		// Written only when the caller sends it, so a partial save never switches it off.
		if ( array_key_exists( 'catering_invoices', $data ) ) {
			$store['catering_invoices'] = ! empty( $data['catering_invoices'] );
		}

		$store['created_at']  = $store['created_at'] ? (int) $store['created_at'] : $now;
		$store['updated_at']  = $now;

		if ( ! isset( $store['connections'] ) || ! is_array( $store['connections'] ) ) {
			$store['connections'] = array();
		}

		$stores[ $store_id ] = $store;

		self::save_stores( $stores );

		/**
		 * Fires after a single store is created or updated.
		 *
		 * @param string $store_id Internal store ID.
		 */
		do_action( 'wqms_store_saved', $store_id );

		return $store_id;
	}

	/**
	 * Write a store's account ID and nothing else. Callers go through WQMS_Account::set_store_account(), which checks first.
	 *
	 * @param string $store_id   Internal store ID.
	 * @param string $account_id Account ID, or an empty string for the default account.
	 * @return true|WP_Error
	 */
	public static function write_account_id( $store_id, $account_id ) {
		$stores   = self::get_stores();
		$store_id = (string) $store_id;

		if ( ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$stores[ $store_id ]['account_id'] = (string) $account_id;
		$stores[ $store_id ]['updated_at'] = time();

		self::save_stores( $stores );

		do_action( 'wqms_store_saved', $store_id );

		return true;
	}

	/**
	 * Update only a store's opening hours, leaving every other field on the
	 * record untouched.
	 *
	 * Deliberately narrower than save_store(): that method treats
	 * 'category_id' and 'enabled' as always set from the request, defaulting
	 * to none/disabled when either is absent -- correct for the full admin
	 * settings form, which always submits both, but it would silently wipe
	 * the store's category mapping and disable it on any caller that only
	 * ever submits hours. This mirrors the same narrow-setter pattern
	 * WQMS_Pricing::set_store_price() and WQMS_Availability::set_store_availability()
	 * already use, so a caller scoped to one store (such as the store
	 * owner's own hours screen) can safely touch this one field.
	 *
	 * @param string $store_id Internal store ID.
	 * @param mixed  $hours    Raw hours input.
	 * @return true|WP_Error
	 */
	public static function set_store_hours( $store_id, $hours ) {
		$store_id = self::sanitize_store_id( $store_id );
		$stores   = self::get_stores();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		if ( self::hours_locked( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_hours_from_square', __( 'This store\'s opening hours come from Square. Change them in Square, or ask an administrator to switch the store to manual hours.', 'woocommerce-square-multi-store' ) );
		}

		$sanitized = self::sanitize_hours( $hours );

		if ( is_wp_error( $sanitized ) ) {
			return $sanitized;
		}

		$stores[ $store_id ]['hours']      = $sanitized;
		$stores[ $store_id ]['updated_at'] = time();

		self::save_stores( $stores );

		/** This action is documented above, in save_store(). */
		do_action( 'wqms_store_saved', $store_id );

		return true;
	}

	/* ---------------------------------------------------------------------
	 * Closures
	 *
	 * Square holds only the regular weekly hours, so a public holiday or an emergency is set here. A closure is a
	 * moment it starts and a moment it ends (0 = until someone reopens the store), kept as Unix timestamps so daylight
	 * saving cannot move it. It sits on top of the hours from Square and is never overwritten by the sync.
	 * ------------------------------------------------------------------ */

	/** Most closures a store keeps at once (ended ones are dropped). */
	const MAX_CLOSURES = 100;

	/**
	 * A store's closures that have not ended yet, soonest first.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return array[] Each: id, kind (now|dates), start, end (0 = open-ended), reason.
	 */
	public static function get_closures( $store ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		if ( ! is_array( $store ) || empty( $store['closures'] ) || ! is_array( $store['closures'] ) ) {
			return array();
		}

		$now = time();
		$out = array();

		foreach ( $store['closures'] as $closure ) {
			if ( ! is_array( $closure ) || empty( $closure['id'] ) ) {
				continue;
			}

			$start = isset( $closure['start'] ) ? (int) $closure['start'] : 0;
			$end   = isset( $closure['end'] ) ? (int) $closure['end'] : 0;

			if ( $start <= 0 || ( $end > 0 && ( $end <= $start || $end <= $now ) ) ) {
				continue;
			}

			$out[] = array(
				'id'     => (string) $closure['id'],
				'kind'   => isset( $closure['kind'] ) && 'dates' === $closure['kind'] ? 'dates' : 'now',
				'start'  => $start,
				'end'    => $end,
				'reason' => isset( $closure['reason'] ) ? (string) $closure['reason'] : '',
			);
		}

		usort(
			$out,
			static function ( $a, $b ) {
				return $a['start'] <=> $b['start'];
			}
		);

		return $out;
	}

	/**
	 * Close a store: now (optionally until a time), or on a date or range of dates.
	 *
	 * Writes the closures and nothing else on the record, so the store owner's screen can use it safely.
	 *
	 * @param string $store_id Internal store ID.
	 * @param array  $args     kind (now|dates); reason; for "now": reopen (Y-m-d\TH:i in the store's timezone, optional);
	 *                         for "dates": from (Y-m-d), to (Y-m-d, optional, the last day closed).
	 * @return string|WP_Error The closure ID.
	 */
	public static function add_closure( $store_id, array $args ) {
		$store_id = self::sanitize_store_id( $store_id );
		$stores   = self::get_stores();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$store  = $stores[ $store_id ];
		$tz     = self::get_timezone( $store );
		$now    = time();
		$kind   = isset( $args['kind'] ) && 'dates' === $args['kind'] ? 'dates' : 'now';
		$reason = isset( $args['reason'] ) ? trim( sanitize_text_field( (string) $args['reason'] ) ) : '';
		$reason = function_exists( 'mb_substr' ) ? mb_substr( $reason, 0, 80 ) : substr( $reason, 0, 80 );

		if ( 'dates' === $kind ) {
			$from = isset( $args['from'] ) ? trim( (string) $args['from'] ) : '';
			$to   = isset( $args['to'] ) && '' !== trim( (string) $args['to'] ) ? trim( (string) $args['to'] ) : $from;
			$a    = DateTimeImmutable::createFromFormat( '!Y-m-d', $from, $tz );
			$b    = DateTimeImmutable::createFromFormat( '!Y-m-d', $to, $tz );

			if ( ! $a || $a->format( 'Y-m-d' ) !== $from ) {
				return new WP_Error( 'wqms_closure_date', __( 'Please choose the first day the store is closed.', 'woocommerce-square-multi-store' ) );
			}

			if ( ! $b || $b->format( 'Y-m-d' ) !== $to || $b < $a ) {
				return new WP_Error( 'wqms_closure_date', __( 'The last day of the closure cannot be before the first day.', 'woocommerce-square-multi-store' ) );
			}

			$start = $a->getTimestamp();
			$end   = $b->modify( '+1 day' )->getTimestamp();

			if ( $end <= $now ) {
				return new WP_Error( 'wqms_closure_date', __( 'That date has already passed.', 'woocommerce-square-multi-store' ) );
			}
		} else {
			$start  = $now;
			$end    = 0;
			$reopen = isset( $args['reopen'] ) ? trim( (string) $args['reopen'] ) : '';

			if ( '' !== $reopen ) {
				$when = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $reopen, $tz );

				if ( ! $when || $when->format( 'Y-m-d\TH:i' ) !== $reopen ) {
					return new WP_Error( 'wqms_closure_date', __( 'Please enter the reopening date and time again.', 'woocommerce-square-multi-store' ) );
				}

				$end = $when->getTimestamp();

				if ( $end <= $now ) {
					return new WP_Error(
						'wqms_closure_date',
						sprintf(
							/* translators: %s: the store's date and time now. */
							__( 'The reopening time must be in the future. In the store it is now %s.', 'woocommerce-square-multi-store' ),
							wp_date( get_option( 'date_format', 'j F Y' ) . ', ' . get_option( 'time_format', 'g:i a' ), $now, $tz )
						)
					);
				}
			}
		}

		$closures = self::get_closures( $store );

		if ( count( $closures ) >= self::MAX_CLOSURES ) {
			return new WP_Error( 'wqms_closure_limit', __( 'This store has too many closures. Remove some that are no longer needed.', 'woocommerce-square-multi-store' ) );
		}

		$id         = substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 10 );
		$closures[] = array(
			'id'     => $id,
			'kind'   => $kind,
			'start'  => $start,
			'end'    => $end,
			'reason' => $reason,
		);

		$stores[ $store_id ]['closures']   = $closures;
		$stores[ $store_id ]['updated_at'] = $now;

		self::save_stores( $stores );

		/** This action is documented above, in save_store(). */
		do_action( 'wqms_store_saved', $store_id );

		return $id;
	}

	/**
	 * Remove a closure: for one that is in force this reopens the store.
	 *
	 * @param string $store_id   Internal store ID.
	 * @param string $closure_id Closure ID.
	 * @return true|WP_Error
	 */
	public static function remove_closure( $store_id, $closure_id ) {
		$store_id = self::sanitize_store_id( $store_id );
		$stores   = self::get_stores();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$closures = self::get_closures( $stores[ $store_id ] );
		$kept     = array();

		foreach ( $closures as $closure ) {
			if ( $closure['id'] !== (string) $closure_id ) {
				$kept[] = $closure;
			}
		}

		if ( count( $kept ) === count( $closures ) ) {
			return new WP_Error( 'wqms_unknown_closure', __( 'That closure no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$stores[ $store_id ]['closures']   = $kept;
		$stores[ $store_id ]['updated_at'] = time();

		self::save_stores( $stores );

		/** This action is documented above, in save_store(). */
		do_action( 'wqms_store_saved', $store_id );

		return true;
	}

	/**
	 * Whether a store's opening hours have come from Square.
	 *
	 * True once the store has had its first successful sync. From then on the hours are written only by the sync. Until
	 * then any hours the store already had stay in force, so connecting a store never leaves it without hours.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return bool
	 */
	public static function hours_locked( $store ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		return is_array( $store ) && ! empty( $store['hours_synced_at'] );
	}

	/**
	 * Whether a timezone name is one a Square location can sensibly give a store.
	 *
	 * UTC is refused: it is what Square gives a location whose timezone was never set (the sandbox always does), and a
	 * shop in Australia is never on UTC. In that case the store keeps its own timezone.
	 *
	 * @param string $timezone IANA timezone name.
	 * @return bool
	 */
	public static function is_square_timezone_usable( $timezone ) {
		$timezone = (string) $timezone;

		return '' !== $timezone
			&& in_array( $timezone, timezone_identifiers_list(), true )
			&& ! in_array( $timezone, array( 'UTC', 'GMT' ), true );
	}

	/**
	 * Write hours and timezone that came from Square.
	 *
	 * Only the sync calls this. The hours are cleaned like typed-in ones; a refusal is returned and nothing is written.
	 *
	 * @param string $store_id Internal store ID.
	 * @param array  $hours    Day slug => periods (open, close as HH:MM; close may be 24:00).
	 * @param string $timezone IANA timezone from the Square location, or ''.
	 * @return true|WP_Error
	 */
	public static function apply_synced_hours( $store_id, array $hours, $timezone = '' ) {
		$store_id = self::sanitize_store_id( $store_id );
		$stores   = self::get_stores();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$clean = self::sanitize_hours( $hours );

		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		// The website now looks at Square every half minute while it is visited, so most reads change nothing. The "store
		// saved" hook (it refreshes the availability terms) is for real changes; a read that found the same hours only
		// records that Square was checked.
		$changed = empty( $stores[ $store_id ]['hours_synced_at'] ) || $stores[ $store_id ]['hours'] !== $clean;

		$stores[ $store_id ]['hours']            = $clean;
		$stores[ $store_id ]['hours_synced_at']  = time();
		$stores[ $store_id ]['hours_sync_error'] = '';

		if ( self::is_square_timezone_usable( $timezone ) ) {
			if ( $stores[ $store_id ]['timezone'] !== $timezone || empty( $stores[ $store_id ]['timezone_from_square'] ) ) {
				$changed = true;
			}

			$stores[ $store_id ]['timezone']              = $timezone;
			$stores[ $store_id ]['timezone_from_square'] = true;
		}

		$stores[ $store_id ]['updated_at'] = time();

		self::save_stores( $stores );

		if ( $changed ) {
			do_action( 'wqms_store_saved', $store_id );
		}

		return true;
	}

	/**
	 * Remember why the last sync did not change anything, for the admin to see. The hours are left as they were.
	 *
	 * @param string $store_id Internal store ID.
	 * @param string $message  What went wrong; '' clears it.
	 * @return void
	 */
	public static function record_hours_sync_error( $store_id, $message ) {
		$store_id = self::sanitize_store_id( $store_id );
		$stores   = self::get_stores();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			return;
		}

		$stores[ $store_id ]['hours_sync_error'] = sanitize_text_field( (string) $message );

		self::save_stores( $stores );
	}

	/**
	 * Whether any order was placed against a store.
	 *
	 * Deleting a store that has orders would strand them: resolve_from_order()
	 * would no longer find the Square account that took the payment, so those
	 * orders could never be refunded through the gateway again. Callers use this
	 * to refuse the deletion rather than discover the problem at refund time.
	 *
	 * @param string $store_id Internal store ID.
	 * @return bool
	 */
	public static function has_orders( $store_id ) {
		$store_id = (string) $store_id;

		if ( '' === $store_id || ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'return'     => 'ids',
				'status'     => 'any',
				'meta_query' => array(
					array(
						'key'     => '_wqms_store_id',
						'value'   => $store_id,
						'compare' => '=',
					),
				),
			)
		);

		return ! empty( $orders );
	}

	/**
	 * Delete a store record.
	 *
	 * Does not revoke the Square authorization, and does not touch historical
	 * order metadata.
	 *
	 * @param string $store_id Internal store ID.
	 * @return bool
	 */
	public static function delete_store( $store_id ) {
		$stores   = self::get_stores();
		$store_id = (string) $store_id;

		if ( ! isset( $stores[ $store_id ] ) ) {
			return false;
		}

		unset( $stores[ $store_id ] );
		self::save_stores( $stores );

		/**
		 * Fires after a store record is removed.
		 *
		 * Lets the per-store indexes drop what they hold for it, so a store ID
		 * that is later reused cannot inherit the old store's data.
		 *
		 * @param string $store_id Internal store ID.
		 */
		do_action( 'wqms_store_deleted', $store_id );

		return true;
	}

	/**
	 * Sanitize a country code against WooCommerce's own list.
	 *
	 * @param string $country Raw country code.
	 * @return string Two-letter code, or an empty string.
	 */
	private static function sanitize_country( $country ) {
		$country = strtoupper( sanitize_text_field( $country ) );

		if ( '' === $country || ! function_exists( 'WC' ) ) {
			return '';
		}

		$countries = WC()->countries ? WC()->countries->get_countries() : array();

		return isset( $countries[ $country ] ) ? $country : '';
	}

	/**
	 * Validate and normalise a set of opening hours.
	 *
	 * The structure is one entry per day slug, each holding zero or more
	 * periods. Zero periods means closed all day. More than one period expresses
	 * a split day, e.g. 09:00-13:00 and 14:00-18:00, with the store closed in
	 * the gap.
	 *
	 * A store with no hours configured at all is treated as always open, so that
	 * adding this feature never silently stops an existing store trading.
	 *
	 * @param mixed $hours Raw hours input.
	 * @return array|WP_Error Normalised hours.
	 */
	public static function sanitize_hours( $hours ) {
		if ( ! is_array( $hours ) ) {
			return array();
		}

		$days       = self::get_days();
		$normalised = array();

		foreach ( $hours as $day => $periods ) {
			$day = sanitize_key( $day );

			if ( ! isset( $days[ $day ] ) || ! is_array( $periods ) ) {
				continue;
			}

			$clean = array();

			foreach ( $periods as $period ) {
				if ( ! is_array( $period ) ) {
					continue;
				}

				$open  = isset( $period['open'] ) ? self::sanitize_time( $period['open'] ) : '';
				$close = isset( $period['close'] ) ? self::sanitize_time( $period['close'] ) : '';

				// A period with neither end filled in is simply an unused row.
				if ( '' === $open && '' === $close ) {
					continue;
				}

				if ( '' === $open || '' === $close ) {
					return new WP_Error(
						'wqms_incomplete_period',
						sprintf(
							/* translators: %s: day name. */
							__( 'Both an opening and a closing time are required for %s.', 'woocommerce-square-multi-store' ),
							$days[ $day ]
						)
					);
				}

				if ( strcmp( $close, $open ) <= 0 ) {
					return new WP_Error(
						'wqms_invalid_period',
						sprintf(
							/* translators: %s: day name. */
							__( 'The closing time must be later than the opening time for %s. Overnight hours are not supported.', 'woocommerce-square-multi-store' ),
							$days[ $day ]
						)
					);
				}

				$clean[] = array(
					'open'  => $open,
					'close' => $close,
				);
			}

			// Earliest first, so overlap detection and display are predictable.
			usort(
				$clean,
				static function ( $a, $b ) {
					return strcmp( $a['open'], $b['open'] );
				}
			);

			$previous_close = '';

			foreach ( $clean as $period ) {
				if ( '' !== $previous_close && strcmp( $period['open'], $previous_close ) < 0 ) {
					return new WP_Error(
						'wqms_overlapping_periods',
						sprintf(
							/* translators: %s: day name. */
							__( 'The opening periods for %s overlap. Each period must start after the previous one ends.', 'woocommerce-square-multi-store' ),
							$days[ $day ]
						)
					);
				}

				$previous_close = $period['close'];
			}

			if ( ! empty( $clean ) ) {
				$normalised[ $day ] = $clean;
			}
		}

		return $normalised;
	}

	/**
	 * Sanitize a 24-hour time string.
	 *
	 * @param string $time Raw time.
	 * @return string Time as HH:MM, or an empty string when unusable.
	 */
	private static function sanitize_time( $time ) {
		$time = trim( (string) $time );

		if ( '' === $time ) {
			return '';
		}

		// Midnight at the end of the day: a store open until midnight closes at 24:00. It is never valid as an opening time.
		if ( '24:00' === $time ) {
			return '24:00';
		}

		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $matches ) ) {
			return '';
		}

		return sprintf( '%02d:%02d', (int) $matches[1], (int) $matches[2] );
	}

	/**
	 * Retrieve a store's opening hours.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return array Day slug => periods. An empty array means no hours configured.
	 */
	public static function get_hours( $store ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		if ( ! is_array( $store ) || empty( $store['hours'] ) || ! is_array( $store['hours'] ) ) {
			return array();
		}

		return $store['hours'];
	}

	/**
	 * A human-readable summary of a store's opening hours, for the
	 * collapsed store card header.
	 *
	 * Groups consecutive days that share identical hours (or are identically
	 * closed) into ranges, e.g. "Mon–Fri: 7:00 AM – 8:00 PM · Sat: ... ·
	 * Sun: Closed". A store with no hours configured at all reads "Always
	 * open", matching the same rule enforced everywhere else in this class.
	 * A week that does not collapse into three or fewer groups (every day
	 * genuinely different) falls back to a fixed, short phrase rather than
	 * growing the collapsed row to fit up to seven lines — the full
	 * breakdown is always available once the Opening hours section itself
	 * is expanded.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return string
	 */
	public static function format_hours_summary( $store ) {
		$hours = self::get_hours( $store );

		if ( empty( $hours ) ) {
			return __( 'Always open', 'woocommerce-square-multi-store' );
		}

		$days       = array_keys( self::get_days() );
		$signatures = array();

		foreach ( $days as $day ) {
			$periods = isset( $hours[ $day ] ) ? $hours[ $day ] : array();

			if ( empty( $periods ) ) {
				$signatures[ $day ] = '';
				continue;
			}

			$parts = array();

			foreach ( $periods as $period ) {
				$parts[] = self::format_time_range( $period['open'], $period['close'] );
			}

			$signatures[ $day ] = implode( ', ', $parts );
		}

		$groups        = array();
		$current_group = null;

		foreach ( $days as $day ) {
			$signature = $signatures[ $day ];

			if ( null !== $current_group && $current_group['signature'] === $signature ) {
				$current_group['days'][] = $day;
			} else {
				if ( null !== $current_group ) {
					$groups[] = $current_group;
				}

				$current_group = array(
					'signature' => $signature,
					'days'      => array( $day ),
				);
			}
		}

		if ( null !== $current_group ) {
			$groups[] = $current_group;
		}

		if ( 1 === count( $groups ) ) {
			return sprintf(
				/* translators: %s: hours, or "Closed". */
				__( 'All days: %s', 'woocommerce-square-multi-store' ),
				'' === $groups[0]['signature'] ? __( 'Closed', 'woocommerce-square-multi-store' ) : $groups[0]['signature']
			);
		}

		if ( count( $groups ) > 3 ) {
			return __( 'Hours vary by day', 'woocommerce-square-multi-store' );
		}

		$labels = self::abbreviated_day_labels();
		$parts  = array();

		foreach ( $groups as $group ) {
			$range   = self::format_day_range( $group['days'], $labels );
			$label   = '' === $group['signature'] ? __( 'Closed', 'woocommerce-square-multi-store' ) : $group['signature'];
			$parts[] = $range . ': ' . $label;
		}

		return implode( ' · ', $parts );
	}

	/**
	 * A day range for the hours summary, e.g. a single "Sat" or a run of
	 * consecutive days as "Mon–Fri" (en dash, per the required format).
	 *
	 * @param array $group_days Day slugs, already consecutive in week order.
	 * @param array $labels     Day slug => abbreviated label.
	 * @return string
	 */
	private static function format_day_range( array $group_days, array $labels ) {
		if ( 1 === count( $group_days ) ) {
			return $labels[ $group_days[0] ];
		}

		return $labels[ reset( $group_days ) ] . '–' . $labels[ end( $group_days ) ];
	}

	/**
	 * Locale-aware abbreviated weekday labels, keyed the same way as
	 * get_days(), for the compact hours summary.
	 *
	 * @return array
	 */
	private static function abbreviated_day_labels() {
		global $wp_locale;

		$weekday_numbers = array(
			'mon' => 1,
			'tue' => 2,
			'wed' => 3,
			'thu' => 4,
			'fri' => 5,
			'sat' => 6,
			'sun' => 0,
		);

		$full   = self::get_days();
		$labels = array();

		foreach ( $weekday_numbers as $key => $number ) {
			if ( $wp_locale instanceof WP_Locale ) {
				$labels[ $key ] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $number ) );
			} else {
				$labels[ $key ] = substr( $full[ $key ], 0, 3 );
			}
		}

		return $labels;
	}

	/**
	 * "7:00 AM – 8:00 PM" from two HH:MM times, en dash and locale-aware
	 * AM/PM per the required 12-hour format.
	 *
	 * @param string $open  Opening time, HH:MM.
	 * @param string $close Closing time, HH:MM.
	 * @return string
	 */
	private static function format_time_range( $open, $close ) {
		return self::format_time( $open ) . ' – ' . self::format_time( $close );
	}

	/**
	 * "7:00 AM" from an HH:MM time.
	 *
	 * @param string $time HH:MM.
	 * @return string
	 */
	private static function format_time( $time ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $time, $matches ) ) {
			return '';
		}

		$timestamp = mktime( (int) $matches[1], (int) $matches[2], 0, 1, 1, 2020 );

		return false === $timestamp ? '' : date_i18n( 'g:i A', $timestamp );
	}

	/**
	 * Retrieve the timezone a store's opening hours are expressed in.
	 *
	 * Falls back to the WordPress site timezone, never the server's.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return DateTimeZone
	 */
	public static function get_timezone( $store ) {
		$store    = is_array( $store ) ? $store : self::get_store( $store );
		$timezone = is_array( $store ) ? (string) $store['timezone'] : '';

		if ( '' !== $timezone ) {
			try {
				return new DateTimeZone( $timezone );
			} catch ( Exception $e ) {
				WQMS::log( sprintf( 'Store %s has an unusable timezone; falling back to the site timezone.', is_array( $store ) ? $store['id'] : '' ), 'warning' );
			}
		}

		return wp_timezone();
	}

	/**
	 * Whether a store has usable coordinates.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return bool
	 */
	public static function has_coordinates( $store ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		return is_array( $store ) && '' !== (string) $store['latitude'] && '' !== (string) $store['longitude'];
	}

	/**
	 * Build a single-line address for display.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return string
	 */
	public static function get_formatted_address( $store ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		if ( ! is_array( $store ) ) {
			return '';
		}

		$parts = array_filter(
			array(
				$store['address'],
				$store['address_2'],
				$store['city'],
				$store['state'],
				$store['postcode'],
			),
			static function ( $part ) {
				return '' !== trim( (string) $part );
			}
		);

		return implode( ', ', $parts );
	}

	/**
	 * Sanitize a store ID.
	 *
	 * @param string $store_id Raw store ID.
	 * @return string
	 */
	public static function sanitize_store_id( $store_id ) {
		$store_id = sanitize_key( (string) $store_id );

		return substr( $store_id, 0, 40 );
	}

	/**
	 * Generate a unique store ID from a store name.
	 *
	 * @param string $name   Store name.
	 * @param array  $stores Existing stores.
	 * @return string
	 */
	private static function generate_store_id( $name, array $stores ) {
		$base = self::sanitize_store_id( sanitize_title( $name ) );

		if ( '' === $base ) {
			$base = 'store';
		}

		$candidate = $base;
		$suffix    = 2;

		while ( isset( $stores[ $candidate ] ) ) {
			$candidate = $base . '-' . $suffix;
			++$suffix;
		}

		return $candidate;
	}

	/**
	 * Find the store mapped to a specific category.
	 *
	 * @param int        $category_id Term ID.
	 * @param array|null $stores      Optional pre-loaded stores.
	 * @return string|null Store ID.
	 */
	private static function find_store_by_category( $category_id, $stores = null ) {
		$stores = null === $stores ? self::get_stores() : $stores;

		foreach ( $stores as $store_id => $store ) {
			if ( (int) $store['category_id'] === (int) $category_id ) {
				return (string) $store_id;
			}
		}

		return null;
	}

	/* ---------------------------------------------------------------------
	 * Connections
	 * ------------------------------------------------------------------ */

	/**
	 * Retrieve a store's Square connection for an environment.
	 *
	 * The returned array still holds encrypted token values; use
	 * get_access_token() to obtain a usable token.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return array
	 */
	public static function get_connection( $store, $environment = null ) {
		$store = is_array( $store ) ? $store : self::get_store( $store );

		if ( ! is_array( $store ) ) {
			return self::default_connection();
		}

		$environment = $environment ? $environment : WQMS::get_environment();
		$connection  = isset( $store['connections'][ $environment ] ) && is_array( $store['connections'][ $environment ] )
			? $store['connections'][ $environment ]
			: array();

		return wp_parse_args( $connection, self::default_connection() );
	}

	/**
	 * Persist connection fields for a store and environment.
	 *
	 * Token fields passed in $fields must be plaintext; they are encrypted here.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param array       $fields      Connection fields to write.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool|WP_Error
	 */
	public static function save_connection( $store_id, array $fields, $environment = null ) {
		$stores   = self::get_stores();
		$store_id = (string) $store_id;

		if ( ! isset( $stores[ $store_id ] ) ) {
			return new WP_Error( 'wqms_unknown_store', __( 'Unknown store.', 'woocommerce-square-multi-store' ) );
		}

		$environment = $environment ? $environment : WQMS::get_environment();
		$connection  = self::get_connection( $stores[ $store_id ], $environment );

		foreach ( array( 'access_token', 'refresh_token' ) as $token_field ) {
			if ( ! array_key_exists( $token_field, $fields ) ) {
				continue;
			}

			$plaintext = (string) $fields[ $token_field ];

			if ( '' === $plaintext ) {
				$fields[ $token_field ] = '';
				continue;
			}

			if ( ! WQMS::encryption_available() ) {
				return new WP_Error(
					'wqms_no_encryption_key',
					__( 'Square credentials cannot be stored because the WQMS_ENCRYPTION_KEY constant is not defined in wp-config.php.', 'woocommerce-square-multi-store' )
				);
			}

			$ciphertext = WQMS::encrypt( $plaintext );

			if ( '' === $ciphertext ) {
				return new WP_Error( 'wqms_encryption_failed', __( 'Square credentials could not be encrypted.', 'woocommerce-square-multi-store' ) );
			}

			$fields[ $token_field ] = $ciphertext;
		}

		$connection               = array_merge( $connection, $fields );
		$connection['updated_at'] = time();

		$stores[ $store_id ]['connections'][ $environment ] = $connection;
		$stores[ $store_id ]['updated_at']                  = time();

		self::save_stores( $stores );

		return true;
	}

	/**
	 * Clear the stored tokens for a connection while keeping its history.
	 *
	 * @param string      $store_id    Internal store ID.
	 * @param string      $status      New connection status.
	 * @param string      $message     Human-readable status message.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool|WP_Error
	 */
	public static function clear_tokens( $store_id, $status, $message = '', $environment = null ) {
		return self::save_connection(
			$store_id,
			array(
				'access_token'   => '',
				'refresh_token'  => '',
				'expires_at'     => 0,
				'status'         => $status,
				'status_message' => sanitize_text_field( $message ),
			),
			$environment
		);
	}

	/**
	 * Retrieve the decrypted access token for a store.
	 *
	 * Callers must never pass the result to the browser, a log or a REST response.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return string Empty string when unavailable.
	 */
	public static function get_access_token( $store, $environment = null ) {
		$connection = self::get_connection( $store, $environment );

		return WQMS::decrypt( $connection['access_token'] );
	}

	/**
	 * Retrieve the decrypted refresh token for a store.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return string Empty string when unavailable.
	 */
	public static function get_refresh_token( $store, $environment = null ) {
		$connection = self::get_connection( $store, $environment );

		return WQMS::decrypt( $connection['refresh_token'] );
	}

	/**
	 * Whether a store is fully connected and usable for payments.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return bool
	 */
	public static function is_connected( $store, $environment = null ) {
		$connection = self::get_connection( $store, $environment );

		return self::STATUS_CONNECTED === $connection['status']
			&& '' !== $connection['location_id']
			&& '' !== $connection['access_token'];
	}

	/**
	 * Find the store connected to a Square merchant ID.
	 *
	 * Used by webhook handling, where Square identifies the seller rather than
	 * the WooCommerce store.
	 *
	 * @param string      $merchant_id Square merchant ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return array|null Store record.
	 */
	public static function get_store_by_merchant( $merchant_id, $environment = null ) {
		$merchant_id = (string) $merchant_id;

		if ( '' === $merchant_id ) {
			return null;
		}

		foreach ( self::get_stores() as $store ) {
			$connection = self::get_connection( $store, $environment );

			if ( $connection['merchant_id'] === $merchant_id ) {
				return $store;
			}
		}

		return null;
	}

	/**
	 * Human-readable label for a connection status.
	 *
	 * @param string $status Status constant.
	 * @return string
	 */
	public static function status_label( $status ) {
		$labels = array(
			self::STATUS_CONNECTED       => __( 'Connected', 'woocommerce-square-multi-store' ),
			self::STATUS_NEEDS_LOCATION  => __( 'Location required', 'woocommerce-square-multi-store' ),
			self::STATUS_REVOKED         => __( 'Authorization revoked', 'woocommerce-square-multi-store' ),
			self::STATUS_REAUTH_REQUIRED => __( 'Reauthorization required', 'woocommerce-square-multi-store' ),
			self::STATUS_NOT_CONNECTED   => __( 'Not connected', 'woocommerce-square-multi-store' ),
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Unknown', 'woocommerce-square-multi-store' );
	}

	/* ---------------------------------------------------------------------
	 * Store resolution
	 * ------------------------------------------------------------------ */

	/**
	 * Flush the cached cart resolution.
	 *
	 * @return void
	 */
	public static function flush_cart_cache() {
		self::$cart_resolution = null;
	}

	/**
	 * Check that every item can be bought at a store.
	 *
	 * @param array $items    Items as product ID => display name.
	 * @param array $store    Store record.
	 * @return true|WP_Error
	 */
	public static function validate_items_for_store( array $items, array $store ) {
		$unavailable = WQMS_Availability::find_unavailable( $items, $store['id'] );

		if ( empty( $unavailable ) ) {
			return true;
		}

		return new WP_Error(
			'wqms_items_unavailable',
			sprintf(
				/* translators: 1: store name, 2: comma-separated product names. */
				__( 'Some items in your basket are not sold at %1$s: %2$s. Remove them, or choose a different pickup store.', 'woocommerce-square-multi-store' ),
				$store['name'],
				implode( ', ', $unavailable )
			),
			array( 'items' => $unavailable )
		);
	}

	/**
	 * Items in the current cart, as product ID => display name.
	 *
	 * @return array
	 */
	private static function get_cart_items() {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		if ( ! $cart ) {
			return array();
		}

		$items = array();

		foreach ( $cart->get_cart() as $cart_item ) {
			$product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
			$product    = wc_get_product( $product_id );

			$items[ $product_id ] = $product ? $product->get_name() : sprintf( '#%d', $product_id );
		}

		return $items;
	}

	/**
	 * Resolve the current cart to the customer's chosen store.
	 *
	 * The choice comes from the browser, so it is validated against the registry
	 * of enabled stores on every read, and every item is re-checked against it.
	 *
	 * @return array|WP_Error
	 */
	public static function resolve_from_cart() {
		if ( null !== self::$cart_resolution ) {
			return self::$cart_resolution;
		}

		$store = WQMS_Selector::get_selected_store();

		if ( ! $store ) {
			self::$cart_resolution = new WP_Error(
				'wqms_no_store_selected',
				__( 'Please choose the store you would like to collect your order from.', 'woocommerce-square-multi-store' )
			);

			return self::$cart_resolution;
		}

		$validated = self::validate_items_for_store( self::get_cart_items(), $store );

		if ( is_wp_error( $validated ) ) {
			self::$cart_resolution = $validated;

			return self::$cart_resolution;
		}

		/*
		 * A closed store cannot take the order. This check lives on the cart path
		 * only: refunds, webhooks and admin work resolve through the order, and
		 * must keep working outside opening hours.
		 */
		if ( ! WQMS_Hours::is_open( $store ) ) {
			self::$cart_resolution = new WP_Error(
				'wqms_store_closed',
				WQMS_Hours::get_closed_message( $store ),
				array( 'store_id' => $store['id'] )
			);

			return self::$cart_resolution;
		}

		self::$cart_resolution = $store;

		return self::$cart_resolution;
	}

	/**
	 * Resolve a WooCommerce order to a single store.
	 *
	 * The store recorded on the order always wins. Once an order exists, that
	 * record is what binds it to the Square account that took the payment, so a
	 * later change to availability or to the customer's selection can never
	 * redirect a refund to a different seller.
	 *
	 * @param WC_Order $order Order object.
	 * @return array|WP_Error
	 */
	public static function resolve_from_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'wqms_invalid_order', __( 'Invalid order.', 'woocommerce-square-multi-store' ) );
		}

		$recorded_id = (string) $order->get_meta( '_wqms_store_id', true );

		if ( '' !== $recorded_id ) {
			$store = self::get_store( $recorded_id );

			if ( $store ) {
				return $store;
			}

			return new WP_Error(
				'wqms_unknown_store',
				__( 'The pickup store recorded on this order is no longer configured.', 'woocommerce-square-multi-store' ),
				array( 'store_id' => $recorded_id )
			);
		}

		// An order that has not been stamped yet falls back to the live selection.
		$store = WQMS_Selector::get_selected_store();

		if ( ! $store ) {
			return new WP_Error(
				'wqms_no_store_selected',
				__( 'Please choose the store you would like to collect your order from.', 'woocommerce-square-multi-store' )
			);
		}

		$items = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product_id           = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
			$items[ $product_id ] = $item->get_name();
		}

		$validated = self::validate_items_for_store( $items, $store );

		return is_wp_error( $validated ) ? $validated : $store;
	}

	/* ---------------------------------------------------------------------
	 * Cart validation
	 * ------------------------------------------------------------------ */

	/**
	 * Whether cart validation should run.
	 *
	 * Validation is skipped entirely when no store is configured and enabled, so
	 * an unconfigured plugin never blocks an existing shop.
	 *
	 * @return bool
	 */
	private static function validation_active() {
		return ! empty( self::get_enabled_stores() );
	}

	/**
	 * Validate the cart and surface a notice on the classic cart and checkout.
	 *
	 * Classic only. The Store API runs woocommerce_check_cart_items as well and
	 * turns any notice raised during it into an HTTP 409, which is the wrong
	 * shape for this: see the note in init().
	 *
	 * @return void
	 */
	public static function validate_cart_notice() {
		if ( ! self::validation_active() || WQMS::is_store_api_request() ) {
			return;
		}

		$resolved = self::resolve_from_cart();

		if ( ! is_wp_error( $resolved ) ) {
			return;
		}

		// Nothing is wrong yet if the customer simply has not chosen a store.
		if ( 'wqms_no_store_selected' === $resolved->get_error_code() ) {
			return;
		}

		wc_add_notice( self::get_actionable_message( $resolved ), 'error' );
	}

	/**
	 * Stop a Blocks order that the chosen pickup store cannot fulfil.
	 *
	 * Runs on the place-order request only, so the checkout page still loads and
	 * the customer gets an ordinary error naming the problem and the way out.
	 *
	 * @param WC_Order $order   Order being built.
	 * @param mixed    $request The checkout request.
	 * @return void
	 * @throws Exception When the chosen store cannot fulfil the order.
	 */
	public static function validate_before_place_order( $order, $request = null ) {
		if ( ! self::validation_active() || ! $order instanceof WC_Order ) {
			return;
		}

		$resolved = self::resolve_from_cart();

		if ( ! is_wp_error( $resolved ) ) {
			return;
		}

		/*
		 * With no store chosen there is nothing to collect from, but only this
		 * gateway actually needs one: another payment method may belong to a
		 * delivery flow this plugin knows nothing about, and refusing its orders
		 * would be an overreach.
		 */
		if ( 'wqms_no_store_selected' === $resolved->get_error_code() && WQMS::GATEWAY_ID !== $order->get_payment_method() ) {
			return;
		}

		$message = self::get_actionable_message( $resolved );

		WQMS::log( sprintf( 'Order blocked before placing: %s.', $resolved->get_error_code() ), 'notice' );

		$exception = 'Automattic\WooCommerce\StoreApi\Exceptions\RouteException';

		if ( class_exists( $exception ) ) {
			throw new $exception( $resolved->get_error_code(), $message, 400 );
		}

		throw new Exception( esc_html( $message ) );
	}

	/**
	 * Turn a cart resolution error into something a customer can act on.
	 *
	 * Each one ends with the step that clears it, because the message is all the
	 * customer has to go on.
	 *
	 * @param WP_Error $error   Resolution error.
	 * @param string   $context Where it will be read: 'order' when an order was
	 *                          refused, 'payment' when it stands in for the list
	 *                          of payment methods. Only the wording changes.
	 * @return string
	 */
	public static function get_actionable_message( $error, $context = 'order' ) {
		if ( ! is_wp_error( $error ) ) {
			return '';
		}

		switch ( $error->get_error_code() ) {
			case 'wqms_no_store_selected':
				return 'payment' === $context
					? __( 'Please choose a pickup store above to continue to payment.', 'woocommerce-square-multi-store' )
					: __( 'Please choose the pickup store you would like to collect this order from, then place your order again.', 'woocommerce-square-multi-store' );

			case 'wqms_store_closed':
				return sprintf(
					/* translators: %s: the reason the store cannot take the order now, such as its opening hours. */
					__( '%s Choose a different pickup store, or place your order once it reopens.', 'woocommerce-square-multi-store' ),
					$error->get_error_message()
				);

			case 'wqms_items_unavailable':
				return sprintf(
					/* translators: %s: explanation naming the items and the store. */
					__( '%s Remove those items from your basket, or switch to a pickup store that sells them.', 'woocommerce-square-multi-store' ),
					$error->get_error_message()
				);
		}

		return $error->get_error_message();
	}

	/**
	 * Block adding a product the chosen pickup store does not sell.
	 *
	 * With no store chosen yet nothing is blocked: the whole catalogue is on
	 * offer until the customer picks a store.
	 *
	 * @param bool $passed     Whether validation passed so far.
	 * @param int  $product_id Product ID being added.
	 * @param int  $quantity   Quantity being added.
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed, $product_id, $quantity ) {
		if ( ! $passed || ! self::validation_active() ) {
			return $passed;
		}

		$store = WQMS_Selector::get_selected_store();

		if ( ! $store || WQMS_Availability::is_available( $product_id, $store['id'] ) ) {
			return $passed;
		}

		$product = wc_get_product( $product_id );

		wc_add_notice(
			sprintf(
				/* translators: 1: product name, 2: store name. */
				__( '%1$s is not sold at %2$s. Choose a different pickup store to order it.', 'woocommerce-square-multi-store' ),
				$product ? $product->get_name() : __( 'That item', 'woocommerce-square-multi-store' ),
				$store['name']
			),
			'error'
		);

		return false;
	}
}
