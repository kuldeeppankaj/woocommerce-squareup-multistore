<?php
/**
 * Store locator.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds the stores nearest a customer's postcode.
 *
 * Lookups are answered from a bundled postcode dataset rather than a geocoding
 * service: no API key, no per-request cost, and nothing about the customer's
 * location leaves the site. The dataset is third-party data (GeoNames, CC BY)
 * and is credited as such wherever results are shown.
 *
 * Postcodes resolve to a centroid, so distances are accurate to a few
 * kilometres. That is the right precision for "which store is nearest" and the
 * wrong precision for navigation, which this deliberately does not attempt.
 */
class WQMS_Locator {

	/** Option holding the parsed postcode index. Never autoloaded. */
	const INDEX_OPTION = 'wqms_postcode_index';

	/** Option holding a short summary of the imported dataset. */
	const META_OPTION = 'wqms_postcode_index_meta';

	/** Mean radius of the Earth in kilometres. */
	const EARTH_RADIUS_KM = 6371.0088;

	/**
	 * Per-request cache of the postcode index.
	 *
	 * @var array|null
	 */
	private static $index = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'wqms_store_locator', array( __CLASS__, 'render_shortcode' ) );

		add_action( 'wp_ajax_wqms_find_stores', array( __CLASS__, 'handle_ajax_lookup' ) );
		add_action( 'wp_ajax_nopriv_wqms_find_stores', array( __CLASS__, 'handle_ajax_lookup' ) );
	}

	/* ---------------------------------------------------------------------
	 * The dataset
	 * ------------------------------------------------------------------ */

	/**
	 * The postcode index, as postcode => array( lat, lng ).
	 *
	 * @return array
	 */
	public static function get_index() {
		if ( null !== self::$index ) {
			return self::$index;
		}

		$index = get_option( self::INDEX_OPTION, array() );

		self::$index = is_array( $index ) ? $index : array();

		return self::$index;
	}

	/**
	 * Whether a dataset has been imported.
	 *
	 * @return bool
	 */
	public static function has_index() {
		return ! empty( self::get_index() );
	}

	/**
	 * A short description of the imported dataset.
	 *
	 * @return array Keys: count, imported_at, source.
	 */
	public static function get_index_meta() {
		$meta = get_option( self::META_OPTION, array() );

		return wp_parse_args(
			is_array( $meta ) ? $meta : array(),
			array(
				'count'       => 0,
				'imported_at' => 0,
				'source'      => '',
			)
		);
	}

	/**
	 * Import a GeoNames postal-code export.
	 *
	 * The format is the tab-separated one GeoNames publishes: country, postal
	 * code, place name, then admin divisions, with latitude and longitude in
	 * columns 10 and 11. Several rows share a postcode; the first is kept, which
	 * is close enough given postcodes resolve to a centroid anyway.
	 *
	 * @param string $path Absolute path to the export file.
	 * @return array|WP_Error Summary on success.
	 */
	public static function import_from_file( $path ) {
		if ( ! is_readable( $path ) ) {
			return new WP_Error(
				'wqms_unreadable_dataset',
				__( 'That postcode file could not be read.', 'woocommerce-square-multi-store' )
			);
		}

		$handle = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

		if ( ! $handle ) {
			return new WP_Error( 'wqms_unreadable_dataset', __( 'That postcode file could not be opened.', 'woocommerce-square-multi-store' ) );
		}

		$index = array();
		$lines = 0;

		while ( false !== ( $line = fgets( $handle ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			++$lines;

			$parts = explode( "\t", rtrim( $line, "\r\n" ) );

			if ( count( $parts ) < 11 ) {
				continue;
			}

			$postcode = self::normalise_postcode( $parts[1] );
			$lat      = trim( $parts[9] );
			$lng      = trim( $parts[10] );

			if ( '' === $postcode || ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
				continue;
			}

			// Several localities share a postcode; the first is representative.
			if ( isset( $index[ $postcode ] ) ) {
				continue;
			}

			$index[ $postcode ] = array( round( (float) $lat, 5 ), round( (float) $lng, 5 ) );
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( empty( $index ) ) {
			return new WP_Error(
				'wqms_empty_dataset',
				sprintf(
					/* translators: %d: number of lines read. */
					__( 'No postcodes were found in that file. %d lines were read; the expected format is the tab-separated GeoNames postal-code export.', 'woocommerce-square-multi-store' ),
					$lines
				)
			);
		}

		// Deliberately not autoloaded: it is only needed when someone searches.
		update_option( self::INDEX_OPTION, $index, false );

		$meta = array(
			'count'       => count( $index ),
			'imported_at' => time(),
			'source'      => basename( $path ),
		);

		update_option( self::META_OPTION, $meta, false );

		self::$index = $index;

		WQMS::log( sprintf( 'Imported %d postcodes for the store locator.', count( $index ) ), 'info' );

		return $meta;
	}

	/**
	 * Remove the imported dataset.
	 *
	 * @return void
	 */
	public static function clear_index() {
		delete_option( self::INDEX_OPTION );
		delete_option( self::META_OPTION );
		self::$index = null;
	}

	/**
	 * Normalise a postcode for lookup.
	 *
	 * @param string $postcode Raw postcode.
	 * @return string
	 */
	public static function normalise_postcode( $postcode ) {
		$postcode = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $postcode ) );

		return substr( $postcode, 0, 12 );
	}

	/**
	 * Coordinates for a postcode.
	 *
	 * @param string $postcode Postcode to look up.
	 * @return array|null Array of latitude and longitude.
	 */
	public static function lookup( $postcode ) {
		$postcode = self::normalise_postcode( $postcode );

		if ( '' === $postcode ) {
			return null;
		}

		$index = self::get_index();

		return isset( $index[ $postcode ] ) ? $index[ $postcode ] : null;
	}

	/* ---------------------------------------------------------------------
	 * Distance
	 * ------------------------------------------------------------------ */

	/**
	 * Great-circle distance between two points, in kilometres.
	 *
	 * @param float $lat1 First latitude.
	 * @param float $lng1 First longitude.
	 * @param float $lat2 Second latitude.
	 * @param float $lng2 Second longitude.
	 * @return float
	 */
	public static function distance( $lat1, $lng1, $lat2, $lng2 ) {
		$lat1 = deg2rad( (float) $lat1 );
		$lng1 = deg2rad( (float) $lng1 );
		$lat2 = deg2rad( (float) $lat2 );
		$lng2 = deg2rad( (float) $lng2 );

		$dlat = $lat2 - $lat1;
		$dlng = $lng2 - $lng1;

		$a = sin( $dlat / 2 ) ** 2 + cos( $lat1 ) * cos( $lat2 ) * sin( $dlng / 2 ) ** 2;

		return self::EARTH_RADIUS_KM * 2 * asin( min( 1.0, sqrt( $a ) ) );
	}

	/**
	 * A store's coordinates.
	 *
	 * Uses the coordinates entered against the store, falling back to the
	 * centroid of its postcode so an administrator need not look them up.
	 *
	 * @param array|string $store Store record or store ID.
	 * @return array|null Array of latitude and longitude.
	 */
	public static function get_store_coordinates( $store ) {
		$store = is_array( $store ) ? $store : WQMS_Store::get_store( $store );

		if ( ! is_array( $store ) ) {
			return null;
		}

		if ( WQMS_Store::has_coordinates( $store ) ) {
			return array( (float) $store['latitude'], (float) $store['longitude'] );
		}

		return self::lookup( $store['postcode'] );
	}

	/**
	 * The enabled stores, nearest first.
	 *
	 * Stores whose position cannot be established are still returned, after the
	 * located ones and without a distance, so a misconfigured store is never
	 * hidden from a customer.
	 *
	 * @param string $postcode Customer's postcode.
	 * @param int    $limit    Maximum results, 0 for all.
	 * @return array|WP_Error
	 */
	public static function find_nearest( $postcode, $limit = 0 ) {
		$origin = self::lookup( $postcode );

		if ( null === $origin ) {
			if ( ! self::has_index() ) {
				return new WP_Error(
					'wqms_no_dataset',
					__( 'Store search is not available at the moment.', 'woocommerce-square-multi-store' )
				);
			}

			return new WP_Error(
				'wqms_unknown_postcode',
				__( 'We could not find that postcode. Please check it and try again.', 'woocommerce-square-multi-store' )
			);
		}

		$located = array();
		$unknown = array();

		foreach ( WQMS_Store::get_enabled_stores() as $store_id => $store ) {
			$coords = self::get_store_coordinates( $store );

			$entry = array(
				'id'       => $store_id,
				'name'     => $store['name'],
				'address'  => WQMS_Store::get_formatted_address( $store ),
				'phone'    => $store['phone'],
				'status'   => WQMS_Hours::get_status_label( $store ),
				'is_open'  => WQMS_Hours::is_open( $store ),
				'distance' => null,
			);

			if ( null === $coords ) {
				$unknown[] = $entry;
				continue;
			}

			$entry['distance'] = round( self::distance( $origin[0], $origin[1], $coords[0], $coords[1] ), 1 );
			$located[]         = $entry;
		}

		usort(
			$located,
			static function ( $a, $b ) {
				return $a['distance'] <=> $b['distance'];
			}
		);

		$results = array_merge( $located, $unknown );

		if ( $limit > 0 ) {
			$results = array_slice( $results, 0, $limit );
		}

		return $results;
	}

	/* ---------------------------------------------------------------------
	 * Front end
	 * ------------------------------------------------------------------ */

	/**
	 * Render the store locator.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'limit' => 0,
			),
			$atts,
			'wqms_store_locator'
		);

		if ( empty( WQMS_Store::get_enabled_stores() ) ) {
			return '';
		}

		wp_enqueue_style( 'wqms-store-selector' );
		wp_enqueue_script( 'wqms-store-selector' );

		ob_start();
		?>
		<div class="wqms-locator" data-wqms-locator data-wqms-locator-limit="<?php echo esc_attr( absint( $atts['limit'] ) ); ?>">
			<form class="wqms-locator__form" data-wqms-locator-form>
				<label for="wqms-locator-postcode"><?php esc_html_e( 'Find your nearest store', 'woocommerce-square-multi-store' ); ?></label>
				<div class="wqms-locator__row">
					<input type="text" id="wqms-locator-postcode" name="postcode" inputmode="numeric"
						placeholder="<?php esc_attr_e( 'Enter your postcode', 'woocommerce-square-multi-store' ); ?>"
						data-wqms-locator-input />
					<button type="submit" class="wqms-locator__submit"><?php esc_html_e( 'Find stores', 'woocommerce-square-multi-store' ); ?></button>
				</div>
			</form>
			<p class="wqms-locator__message" data-wqms-locator-message role="status" aria-live="polite"></p>
			<ul class="wqms-locator__results" data-wqms-locator-results></ul>
			<p class="wqms-locator__attribution">
				<?php
				printf(
					/* translators: %s: link to the GeoNames licence. */
					esc_html__( 'Postcode locations from GeoNames, used under %s.', 'woocommerce-square-multi-store' ),
					'<a href="https://creativecommons.org/licenses/by/4.0/" rel="nofollow noopener" target="_blank">CC BY 4.0</a>'
				);
				?>
			</p>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Answer a locator search.
	 *
	 * @return void
	 */
	public static function handle_ajax_lookup() {
		check_ajax_referer( 'wqms_select_store', 'nonce' );

		$postcode = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';
		$limit    = isset( $_POST['limit'] ) ? absint( wp_unslash( $_POST['limit'] ) ) : 0;

		if ( '' === self::normalise_postcode( $postcode ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please enter a postcode.', 'woocommerce-square-multi-store' ) ),
				400
			);
		}

		$results = self::find_nearest( $postcode, $limit );

		if ( is_wp_error( $results ) ) {
			if ( 'wqms_no_dataset' === $results->get_error_code() ) {
				WQMS::log( 'A store locator search was attempted but no postcode dataset is imported.', 'warning' );
			}

			wp_send_json_error( array( 'message' => $results->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'results' => $results,
				'message' => empty( $results )
					? __( 'No stores were found.', 'woocommerce-square-multi-store' )
					: '',
			)
		);
	}
}
