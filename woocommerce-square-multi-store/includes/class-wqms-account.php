<?php
/**
 * Square accounts: one Square business, one Square application, its own credentials.
 *
 * A store belongs to an account, and everything that talks to Square for that store (connecting it, renewing and revoking its
 * token, the card form at checkout) uses that account's application ID and secret. Every account is the same kind of thing:
 * its credentials are stored here, per environment, with the secret and the webhook signature key encrypted.
 *
 * Before accounts existed the whole site had one set of credentials, kept in the gateway settings. maybe_migrate() turns that
 * set into an ordinary account, once, and gives it to every store that had none. The old settings are left in the database,
 * unused, so an older version of the plugin would still find them.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registry of Square accounts and the credential lookup for a store.
 */
class WQMS_Account {

	/** Option holding the accounts. */
	const OPTION = 'wqms_accounts';

	/** Option recording that the old site-wide credentials have been turned into an account. */
	const MIGRATED_OPTION = 'wqms_accounts_migrated';

	/** The ID the built-in account had in versions that had one. It only matters to the conversion. */
	const LEGACY_ID = 'default';

	/** The environments an account holds credentials for. */
	const ENVIRONMENTS = array( 'sandbox', 'production' );

	/* ---------------------------------------------------------------------
	 * Shape
	 * ------------------------------------------------------------------ */

	/**
	 * Default shape of one environment's credentials.
	 *
	 * @return array
	 */
	private static function default_credentials() {
		return array(
			'app_id'      => '',
			'app_secret'  => '', // Encrypted.
			'webhook_key' => '', // Encrypted.
		);
	}

	/**
	 * Default shape of an account record.
	 *
	 * @return array
	 */
	public static function default_account() {
		return array(
			'id'          => '',
			'name'        => '',
			'credentials' => array(
				'sandbox'    => self::default_credentials(),
				'production' => self::default_credentials(),
			),
			'created_at'  => 0,
			'updated_at'  => 0,
		);
	}

	/**
	 * Make an account ID safe to store and to use as an array key.
	 *
	 * @param mixed $id Raw ID.
	 * @return string
	 */
	public static function sanitize_id( $id ) {
		return substr( sanitize_title( (string) $id ), 0, 40 );
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	/**
	 * The accounts as stored.
	 *
	 * @return array Account ID => record.
	 */
	private static function get_stored() {
		$stored = get_option( self::OPTION, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Every account, in the order they were added.
	 *
	 * @return array Account ID => record.
	 */
	public static function get_accounts() {
		$accounts = array();

		foreach ( self::get_stored() as $id => $account ) {
			// The name-only record the built-in account used to leave behind is not an account.
			if ( ! is_array( $account ) || ( self::LEGACY_ID === (string) $id && ! isset( $account['credentials'] ) ) ) {
				continue;
			}

			$account                = wp_parse_args( $account, self::default_account() );
			$account['id']          = (string) $id;
			$account['credentials'] = array(
				'sandbox'    => wp_parse_args( isset( $account['credentials']['sandbox'] ) ? (array) $account['credentials']['sandbox'] : array(), self::default_credentials() ),
				'production' => wp_parse_args( isset( $account['credentials']['production'] ) ? (array) $account['credentials']['production'] : array(), self::default_credentials() ),
			);

			$accounts[ (string) $id ] = $account;
		}

		return $accounts;
	}

	/**
	 * One account.
	 *
	 * @param string $account_id Account ID.
	 * @return array|null
	 */
	public static function get_account( $account_id ) {
		$accounts   = self::get_accounts();
		$account_id = (string) $account_id;

		return isset( $accounts[ $account_id ] ) ? $accounts[ $account_id ] : null;
	}

	/**
	 * The ID of the only account, when there is exactly one. A new store is given it, so the common case is one click.
	 *
	 * @return string An account ID, or an empty string.
	 */
	public static function only_account_id() {
		$accounts = self::get_accounts();

		return 1 === count( $accounts ) ? (string) key( $accounts ) : '';
	}

	/**
	 * The account a store belongs to.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return string Account ID, or an empty string when the store has no account (or one that no longer exists).
	 */
	public static function get_store_account_id( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );
		$id    = is_array( $store ) && isset( $store['account_id'] ) ? (string) $store['account_id'] : '';

		return '' !== $id && null !== self::get_account( $id ) ? $id : '';
	}

	/**
	 * The credentials of an account for an environment, decrypted. Never log, print or send the result to a browser.
	 *
	 * @param string      $account_id  Account ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return array account_id, name, app_id, app_secret, webhook_key. Empty strings for what is not set.
	 */
	public static function get_credentials( $account_id, $environment = null ) {
		$environment = WQMS::normalize_environment( $environment );
		$account     = self::get_account( $account_id );

		$result = array(
			'account_id'  => $account ? $account['id'] : '',
			'name'        => $account ? $account['name'] : '',
			'app_id'      => '',
			'app_secret'  => '',
			'webhook_key' => '',
		);

		if ( ! $account ) {
			return $result;
		}

		$stored = $account['credentials'][ $environment ];

		$result['app_id']      = (string) $stored['app_id'];
		$result['app_secret']  = '' === (string) $stored['app_secret'] ? '' : (string) WQMS::decrypt( $stored['app_secret'] );
		$result['webhook_key'] = '' === (string) $stored['webhook_key'] ? '' : (string) WQMS::decrypt( $stored['webhook_key'] );

		return $result;
	}

	/**
	 * The credentials for a store, through the account it belongs to.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return array See get_credentials().
	 */
	public static function for_store( $store, $environment = null ) {
		return self::get_credentials( self::get_store_account_id( $store ), $environment );
	}

	/**
	 * Whether a store's account has both an application ID and a secret for the environment.
	 *
	 * @param array|string $store       Store record or store ID.
	 * @param string|null  $environment Environment, defaults to the active one.
	 * @return bool
	 */
	public static function has_credentials( $store, $environment = null ) {
		$credentials = self::for_store( $store, $environment );

		return '' !== $credentials['app_id'] && '' !== $credentials['app_secret'];
	}

	/**
	 * Whether any account has an application ID for the environment (used where there is no single store to ask about).
	 *
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool
	 */
	public static function any_app_id( $environment = null ) {
		foreach ( array_keys( self::get_accounts() ) as $account_id ) {
			$credentials = self::get_credentials( $account_id, $environment );

			if ( '' !== $credentials['app_id'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * How complete an account's application credentials are for an environment.
	 *
	 * @param string      $account_id  Account ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return string complete (ID and secret), incomplete (only one of them), or empty (neither).
	 */
	public static function credential_state( $account_id, $environment = null ) {
		$credentials = self::get_credentials( $account_id, $environment );

		if ( '' === $credentials['app_id'] && '' === $credentials['app_secret'] ) {
			return 'empty';
		}

		return '' !== $credentials['app_id'] && '' !== $credentials['app_secret'] ? 'complete' : 'incomplete';
	}

	/**
	 * Whether any account has a complete application ID and secret for the environment.
	 *
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return bool
	 */
	public static function any_credentials( $environment = null ) {
		foreach ( array_keys( self::get_accounts() ) as $account_id ) {
			if ( 'complete' === self::credential_state( $account_id, $environment ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an application ID looks like it belongs to the environment.
	 *
	 * Square's sandbox application IDs begin with "sandbox-", production ones do not. A mix-up is a common setup mistake, so
	 * the account screen points it out. It is a hint only, never a reason to refuse an ID.
	 *
	 * @param string $app_id      Application ID.
	 * @param string $environment sandbox or production.
	 * @return bool True when it looks right, or when there is nothing to judge.
	 */
	public static function app_id_fits_environment( $app_id, $environment ) {
		$app_id = (string) $app_id;

		if ( '' === $app_id ) {
			return true;
		}

		$is_sandbox = 0 === strpos( $app_id, 'sandbox-' );

		return 'sandbox' === $environment ? $is_sandbox : ! $is_sandbox;
	}

	/**
	 * Every webhook signature key set for the environment, by account.
	 *
	 * Each Square application signs its notifications with its own key, so a notification is genuine when it matches any of
	 * them. The notification URL is the same for all applications.
	 *
	 * @param string|null $environment Environment, defaults to the active one.
	 * @return array Account ID => key.
	 */
	public static function webhook_keys( $environment = null ) {
		$keys = array();

		foreach ( array_keys( self::get_accounts() ) as $account_id ) {
			$credentials = self::get_credentials( $account_id, $environment );

			if ( '' !== $credentials['webhook_key'] ) {
				$keys[ (string) $account_id ] = $credentials['webhook_key'];
			}
		}

		return $keys;
	}

	/**
	 * Remember that a genuine webhook arrived for an account. Written at most once a minute per account.
	 *
	 * @param string $account_id Account ID.
	 * @return void
	 */
	public static function note_webhook( $account_id ) {
		$key  = 'wqms_acct_hook_' . self::sanitize_id( $account_id );
		$last = (int) get_transient( $key );

		if ( $last > 0 && ( time() - $last ) < MINUTE_IN_SECONDS ) {
			return;
		}

		set_transient( $key, time(), 90 * DAY_IN_SECONDS );
	}

	/**
	 * When a genuine webhook last arrived for an account.
	 *
	 * @param string $account_id Account ID.
	 * @return int Unix time, or 0 when none has been seen.
	 */
	public static function last_webhook( $account_id ) {
		return (int) get_transient( 'wqms_acct_hook_' . self::sanitize_id( $account_id ) );
	}

	/**
	 * The ID of the account that uses an application ID in an environment, if any.
	 *
	 * @param string      $app_id      Application ID.
	 * @param string|null $environment Environment, defaults to the active one.
	 * @param string      $except      An account ID to leave out (the one being edited).
	 * @return string Account ID, or an empty string.
	 */
	public static function find_by_app_id( $app_id, $environment = null, $except = '' ) {
		$app_id = (string) $app_id;

		if ( '' === $app_id ) {
			return '';
		}

		foreach ( array_keys( self::get_accounts() ) as $account_id ) {
			if ( (string) $except === (string) $account_id ) {
				continue;
			}

			$credentials = self::get_credentials( $account_id, $environment );

			if ( $credentials['app_id'] === $app_id ) {
				return (string) $account_id;
			}
		}

		return '';
	}

	/**
	 * The stores that belong to an account.
	 *
	 * @param string $account_id Account ID.
	 * @return array Store ID => store record.
	 */
	public static function get_stores_for_account( $account_id ) {
		$found = array();

		foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
			if ( self::get_store_account_id( $store ) === (string) $account_id ) {
				$found[ $store_id ] = $store;
			}
		}

		return $found;
	}

	/**
	 * The business name Square gives for the sellers connected through an account, when there is exactly one and it is not
	 * already the account's name. The card offers it as a one-click rename.
	 *
	 * An account that serves several sellers (a demo application with several test sellers) has no single name to suggest.
	 *
	 * @param string $account_id Account ID.
	 * @return string The name, or an empty string.
	 */
	public static function suggested_name( $account_id ) {
		$account = self::get_account( $account_id );
		$names   = array();

		if ( ! $account ) {
			return '';
		}

		foreach ( self::get_stores_for_account( $account_id ) as $store ) {
			foreach ( self::ENVIRONMENTS as $environment ) {
				$name = trim( (string) WQMS_Store::get_connection( $store, $environment )['merchant_name'] );

				if ( '' !== $name ) {
					$names[ strtolower( $name ) ] = $name;
				}
			}
		}

		if ( 1 !== count( $names ) ) {
			return '';
		}

		$name = reset( $names );

		return 0 === strcasecmp( $name, $account['name'] ) ? '' : $name;
	}

	/* ---------------------------------------------------------------------
	 * Turning the old site-wide credentials into an account
	 * ------------------------------------------------------------------ */

	/**
	 * Hook the one-time conversion. It runs early on init, so nothing that needs credentials runs before it.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 4 );
	}

	/**
	 * Run the conversion once. Cheap after that: it is one autoloaded option.
	 *
	 * @return void
	 */
	public static function maybe_migrate() {
		if ( get_option( self::MIGRATED_OPTION ) || get_transient( 'wqms_accounts_migrating' ) ) {
			return;
		}

		set_transient( 'wqms_accounts_migrating', 1, MINUTE_IN_SECONDS );
		self::migrate_site_credentials();
		delete_transient( 'wqms_accounts_migrating' );
	}

	/**
	 * A value for an account's credentials from the old settings: a constant (encrypted now, since the account stores it) or
	 * the ciphertext already saved in the settings, copied as it is so it needs no key to move.
	 *
	 * @param string $constant Constant name.
	 * @param string $stored   The value saved in the gateway settings (ciphertext).
	 * @return string Ciphertext, or an empty string.
	 */
	private static function sealed_value( $constant, $stored ) {
		if ( defined( $constant ) && '' !== (string) constant( $constant ) ) {
			return WQMS::encryption_available() ? (string) WQMS::encrypt( (string) constant( $constant ) ) : '';
		}

		return (string) $stored;
	}

	/**
	 * Turn the site-wide application (ID, secret and webhook key, for each environment) into an ordinary account, and give it to
	 * every store that has no account. Nothing is deleted: the old settings stay where they were.
	 *
	 * An account that already has the same application ID is used instead of adding a twin. A name chosen for the old built-in
	 * account is kept; otherwise the account is called "Demo developer account".
	 *
	 * @return array account (ID, or empty when there was nothing to convert), stores (how many were given the account), created.
	 */
	public static function migrate_site_credentials() {
		$settings = get_option( WQMS::SETTINGS_OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$stored   = self::get_stored();
		$found    = array();
		$any      = false;

		foreach ( self::ENVIRONMENTS as $environment ) {
			$upper  = strtoupper( $environment );
			$app_id = defined( "WQMS_{$upper}_APP_ID" ) && '' !== (string) constant( "WQMS_{$upper}_APP_ID" )
				? sanitize_text_field( (string) constant( "WQMS_{$upper}_APP_ID" ) )
				: ( isset( $settings[ $environment . '_app_id' ] ) ? sanitize_text_field( (string) $settings[ $environment . '_app_id' ] ) : '' );

			$secret = self::sealed_value( "WQMS_{$upper}_APP_SECRET", isset( $settings[ $environment . '_app_secret' ] ) ? (string) $settings[ $environment . '_app_secret' ] : '' );
			$hook   = self::sealed_value( "WQMS_{$upper}_WEBHOOK_SIGNATURE_KEY", isset( $settings[ 'webhook_signature_key_' . $environment ] ) ? (string) $settings[ 'webhook_signature_key_' . $environment ] : '' );

			// The single key used before there was one per environment served whichever environment had none of its own.
			if ( '' === $hook ) {
				$hook = self::sealed_value( 'WQMS_WEBHOOK_SIGNATURE_KEY', isset( $settings['webhook_signature_key'] ) ? (string) $settings['webhook_signature_key'] : '' );
			}

			$found[ $environment ] = array(
				'app_id'      => $app_id,
				'app_secret'  => $secret,
				'webhook_key' => $hook,
			);

			if ( '' !== $app_id || '' !== $secret || '' !== $hook ) {
				$any = true;
			}
		}

		$legacy_name = isset( $stored[ self::LEGACY_ID ]['name'] ) && ! isset( $stored[ self::LEGACY_ID ]['credentials'] ) ? trim( (string) $stored[ self::LEGACY_ID ]['name'] ) : '';
		$target      = '';
		$created     = false;

		if ( $any ) {
			foreach ( self::ENVIRONMENTS as $environment ) {
				if ( '' !== $found[ $environment ]['app_id'] ) {
					$same = self::find_by_app_id( $found[ $environment ]['app_id'], $environment );

					if ( '' !== $same ) {
						$target = $same;
						break;
					}
				}
			}

			if ( '' === $target ) {
				$name = '' !== $legacy_name && 'Default account' !== $legacy_name ? $legacy_name : __( 'Demo developer account', 'woocommerce-square-multi-store' );
				$id   = self::generate_id( $name );
				$now  = time();

				$account                = self::default_account();
				$account['id']          = $id;
				$account['name']        = sanitize_text_field( $name );
				$account['credentials'] = $found;
				$account['created_at']  = $now;
				$account['updated_at']  = $now;

				$stored[ $id ] = $account;
				$target        = $id;
				$created       = true;
			}
		}

		// The name-only record of the old built-in account is no longer needed.
		if ( isset( $stored[ self::LEGACY_ID ] ) && ! isset( $stored[ self::LEGACY_ID ]['credentials'] ) ) {
			unset( $stored[ self::LEGACY_ID ] );
		}

		if ( $stored !== self::get_stored() ) {
			update_option( self::OPTION, $stored, false );
		}

		$assigned = 0;

		if ( '' !== $target ) {
			foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
				if ( '' === self::get_store_account_id( $store ) && ! is_wp_error( WQMS_Store::write_account_id( $store_id, $target ) ) ) {
					++$assigned;
				}
			}
		}

		update_option(
			self::MIGRATED_OPTION,
			array(
				'at'      => time(),
				'account' => $target,
				'stores'  => $assigned,
			),
			true
		);

		WQMS::log(
			'' === $target
				? 'Square accounts: there were no site-wide credentials to turn into an account.'
				: sprintf( 'Square accounts: the site-wide credentials were %1$s as account %2$s and %3$d store(s) were given it.', $created ? 'turned into' : 'matched to', $target, $assigned ),
			'info'
		);

		return array(
			'account' => $target,
			'stores'  => $assigned,
			'created' => $created,
		);
	}

	/* ---------------------------------------------------------------------
	 * Writing
	 * ------------------------------------------------------------------ */

	/**
	 * Create or update an account.
	 *
	 * An empty secret or webhook key in $data means "keep what is stored", so a form can leave them blank without wiping them.
	 * Credentials left out of $data altogether are not touched, so a rename sends only the name.
	 *
	 * @param array $data id (omit to create), name, credentials => environment => app_id, app_secret, webhook_key.
	 * @return string|WP_Error The account ID.
	 */
	public static function save_account( array $data ) {
		$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'wqms_invalid_account_name', __( 'A Square account needs a name.', 'woocommerce-square-multi-store' ) );
		}

		$stored   = self::get_stored();
		$id       = isset( $data['id'] ) ? self::sanitize_id( $data['id'] ) : '';
		$existing = '' !== $id ? self::get_account( $id ) : null;

		if ( '' !== $id && ! $existing ) {
			return new WP_Error( 'wqms_unknown_account', __( 'That Square account no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		if ( '' === $id ) {
			$id = self::generate_id( $name );
		}

		$now = time();

		$account         = $existing ? $existing : self::default_account();
		$account['id']   = $id;
		$account['name'] = $name;

		foreach ( self::ENVIRONMENTS as $environment ) {
			$input = isset( $data['credentials'][ $environment ] ) && is_array( $data['credentials'][ $environment ] ) ? $data['credentials'][ $environment ] : array();

			if ( isset( $input['app_id'] ) ) {
				$app_id = sanitize_text_field( $input['app_id'] );
				$clash  = self::find_by_app_id( $app_id, $environment, $id );

				if ( '' !== $app_id && '' !== $clash ) {
					$other = self::get_account( $clash );

					return new WP_Error(
						'wqms_duplicate_app_id',
						sprintf(
							/* translators: %s: name of the other Square account. */
							__( 'That application ID is already used by the Square account "%s". Each Square account has its own application.', 'woocommerce-square-multi-store' ),
							$other ? $other['name'] : $clash
						)
					);
				}

				$account['credentials'][ $environment ]['app_id'] = $app_id;
			}

			foreach ( array( 'app_secret', 'webhook_key' ) as $secret ) {
				if ( ! isset( $input[ $secret ] ) || '' === trim( (string) $input[ $secret ] ) ) {
					continue;
				}

				if ( ! WQMS::encryption_available() ) {
					return new WP_Error(
						'wqms_no_encryption_key',
						__( 'Square credentials cannot be stored because the WQMS_ENCRYPTION_KEY constant is not defined in wp-config.php.', 'woocommerce-square-multi-store' )
					);
				}

				$ciphertext = WQMS::encrypt( trim( (string) $input[ $secret ] ) );

				if ( '' === $ciphertext ) {
					return new WP_Error( 'wqms_encryption_failed', __( 'Square credentials could not be encrypted.', 'woocommerce-square-multi-store' ) );
				}

				$account['credentials'][ $environment ][ $secret ] = $ciphertext;
			}
		}

		$account['created_at'] = $account['created_at'] ? (int) $account['created_at'] : $now;
		$account['updated_at'] = $now;

		$stored[ $id ] = $account;

		update_option( self::OPTION, $stored, false );

		/**
		 * Fires after a Square account is created or updated.
		 *
		 * @param string $id Account ID.
		 */
		do_action( 'wqms_account_saved', $id );

		return $id;
	}

	/**
	 * Delete an account. One that stores still use cannot be deleted.
	 *
	 * @param string $account_id Account ID.
	 * @return true|WP_Error
	 */
	public static function delete_account( $account_id ) {
		$account_id = (string) $account_id;

		$stored = self::get_stored();

		if ( ! isset( $stored[ $account_id ] ) ) {
			return new WP_Error( 'wqms_unknown_account', __( 'That Square account no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		$stores = self::get_stores_for_account( $account_id );

		if ( ! empty( $stores ) ) {
			return new WP_Error(
				'wqms_account_in_use',
				sprintf(
					/* translators: %s: store names. */
					__( 'This account is still used by: %s. Move those stores to another account first.', 'woocommerce-square-multi-store' ),
					implode( ', ', wp_list_pluck( $stores, 'name' ) )
				)
			);
		}

		unset( $stored[ $account_id ] );
		update_option( self::OPTION, $stored, false );

		do_action( 'wqms_account_deleted', $account_id );

		return true;
	}

	/**
	 * Move a store to another account.
	 *
	 * Refused while the store holds Square tokens, because a token only works with the application that issued it. The tokens
	 * would otherwise be renewed with the wrong application and fail. Disconnect the store first, then move it, then connect.
	 *
	 * @param string $store_id   Store ID.
	 * @param string $account_id Account ID.
	 * @return true|WP_Error
	 */
	public static function set_store_account( $store_id, $account_id ) {
		$store_id   = WQMS_Store::sanitize_store_id( $store_id );
		$account_id = self::sanitize_id( $account_id );
		$store      = WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			return new WP_Error( 'wqms_unknown_store', __( 'That store no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		if ( '' === $account_id ) {
			return new WP_Error( 'wqms_no_account_chosen', __( 'Choose a Square account.', 'woocommerce-square-multi-store' ) );
		}

		if ( null === self::get_account( $account_id ) ) {
			return new WP_Error( 'wqms_unknown_account', __( 'That Square account no longer exists.', 'woocommerce-square-multi-store' ) );
		}

		if ( self::get_store_account_id( $store ) === $account_id ) {
			return true;
		}

		foreach ( self::ENVIRONMENTS as $environment ) {
			$connection = WQMS_Store::get_connection( $store, $environment );

			if ( '' !== $connection['access_token'] || '' !== $connection['refresh_token'] ) {
				return new WP_Error(
					'wqms_store_connected',
					__( 'This store is connected to Square through its current account. Disconnect it first, then choose the other account and connect again.', 'woocommerce-square-multi-store' )
				);
			}
		}

		return WQMS_Store::write_account_id( $store_id, $account_id );
	}

	/**
	 * A new account ID from a name, never one already in use.
	 *
	 * @param string $name Account name.
	 * @return string
	 */
	private static function generate_id( $name ) {
		$base = self::sanitize_id( $name );
		$base = '' === $base ? 'account' : $base;
		$id   = $base;
		$i    = 2;

		while ( null !== self::get_account( $id ) ) {
			$id = substr( $base, 0, 36 ) . '-' . $i;
			++$i;
		}

		return $id;
	}
}
