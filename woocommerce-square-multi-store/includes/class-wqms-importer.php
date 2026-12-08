<?php
/**
 * Store-wise product CSV import.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Imports a standard WooCommerce product CSV into one pickup store.
 *
 * WHY THIS WRAPS WOOCOMMERCE'S IMPORTER RATHER THAN PARSING THE CSV ITSELF
 *
 * WooCommerce's own importer already does everything hard: the column-mapping
 * screen, chunked AJAX batches with time and memory guards, encoding detection,
 * images, attributes, variations and an error log. It also already refuses to
 * duplicate a product: with "update existing" off, a row whose SKU is already on
 * the site is skipped outright and never processed.
 *
 * The only thing missing is the store. So this class adds a step in front of
 * WooCommerce's importer to choose one, and listens to two importer hooks to
 * assign it:
 *
 *   woocommerce_product_import_before_import   fires for EVERY row, before the
 *                                              skip decision, so it catches the
 *                                              rows WooCommerce is about to skip
 *                                              as already existing
 *   woocommerce_product_import_inserted_product_object
 *                                              fires only when a product was
 *                                              actually created or saved
 *
 * WHAT ASSIGNING A STORE MEANS
 *
 * Availability is inverted — see WQMS_Availability. A product carrying no store
 * terms is sold at every store; terms restrict it to the stores named. So
 * assigning a store to a product that currently has none takes it off the shelf
 * everywhere else. The preview step counts those rows separately as "narrowed"
 * before anything is written, and the summary reports them again afterwards.
 *
 * WHAT IS NEVER CHANGED
 *
 * An existing product's own fields. The row's price is written as that store's
 * price through WQMS_Pricing::set_store_price(), which merges one store's entry
 * and leaves every other store's pricing — and WooCommerce's own price — exactly
 * as it was. Nothing else on a matched product is rewritten, so importing a
 * second store's file cannot disturb the first store.
 */
class WQMS_Importer {

	/** Our admin page slug. */
	const PAGE = 'wqms-import-by-store';

	/** Nonce action for the upload form. */
	const NONCE = 'wqms_import_by_store';

	/** admin-post.php action for the upload form. */
	const ACTION = 'wqms_import_by_store';

	/** How long a started run stays claimable, in seconds. */
	const RUN_TTL = 6 * HOUR_IN_SECONDS;

	/** Rows the preview reads before it stops counting. */
	const PREVIEW_LIMIT = 5000;

	/**
	 * The run this request belongs to, false when there is none, null when we
	 * have not looked yet.
	 *
	 * @var array|false|null
	 */
	private static $run = null;

	/**
	 * Transient key of the current run.
	 *
	 * @var string
	 */
	private static $run_key = '';

	/**
	 * Product IDs already handled during this request, so one row cannot be
	 * counted twice by both importer hooks.
	 *
	 * @var array
	 */
	private static $handled = array();

	/**
	 * Register hooks.
	 *
	 * The importer hooks are registered unconditionally but do nothing unless
	 * the request belongs to a run started here, so an ordinary WooCommerce
	 * product import is never touched.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_upload' ) );
		add_action( 'admin_footer-edit.php', array( __CLASS__, 'print_button_script' ) );
		add_action( 'admin_notices', array( __CLASS__, 'print_summary' ) );

		add_filter( 'woocommerce_product_importer_parsed_data', array( __CLASS__, 'match_row_by_name' ) );
		add_action( 'woocommerce_product_import_before_import', array( __CLASS__, 'on_row' ) );
		add_action( 'woocommerce_product_import_inserted_product_object', array( __CLASS__, 'on_insert' ), 10, 2 );
	}

	/**
	 * Whether the current user may run a store import.
	 *
	 * WooCommerce's importer requires 'import' and 'edit_products'; the store
	 * registry is administrator territory, so 'manage_woocommerce' is required
	 * on top. A store owner holds none of the product capabilities and so can
	 * never reach this.
	 *
	 * @return bool
	 */
	public static function user_can_import() {
		return current_user_can( 'manage_woocommerce' )
			&& current_user_can( 'edit_products' )
			&& current_user_can( 'import' );
	}

	/* ---------------------------------------------------------------------
	 * The run record
	 *
	 * WooCommerce's AJAX import builds its parameters from a fixed list of POST
	 * keys, with no filter, so an extra field cannot be carried through the
	 * batches. The chosen store is therefore recorded server-side, keyed to the
	 * user AND the uploaded file: a record that does not match the file being
	 * imported is ignored, so a stale one cannot silently tag a later import
	 * that has nothing to do with pickup stores.
	 * ------------------------------------------------------------------ */

	/**
	 * Transient key for a file.
	 *
	 * @param string $file Absolute path to the uploaded CSV.
	 * @return string
	 */
	private static function key_for( $file ) {
		return 'wqms_import_' . md5( get_current_user_id() . '|' . wp_normalize_path( (string) $file ) );
	}

	/**
	 * Transient holding the key of this user's most recent run.
	 *
	 * @return string
	 */
	private static function last_key() {
		return 'wqms_import_last_' . get_current_user_id();
	}

	/**
	 * Start a run.
	 *
	 * @param string $file          Absolute path to the uploaded CSV.
	 * @param string $store_id      Internal store ID.
	 * @param string $store_name    Store display name.
	 * @param bool   $name_fallback Whether rows without a SKU may match by name.
	 * @param string $delimiter     CSV delimiter.
	 * @return array The run record.
	 */
	private static function start_run( $file, $store_id, $store_name, $name_fallback, $delimiter ) {
		$run = array(
			'file'          => wp_normalize_path( $file ),
			'store_id'      => $store_id,
			'store_name'    => $store_name,
			'name_fallback' => (bool) $name_fallback,
			'delimiter'     => $delimiter,
			'started'       => time(),
			'created'       => 0,
			'assigned'      => 0,
			'already'       => 0,
			'narrowed'      => 0,
			'prices'        => 0,
			'ambiguous'     => 0,
			'errors'        => array(),
		);

		self::$run     = $run;
		self::$run_key = self::key_for( $file );

		set_transient( self::$run_key, $run, self::RUN_TTL );

		/*
		 * WooCommerce's "Done" screen is reached by a URL carrying no file
		 * parameter, so the summary has nothing to key on. This pointer is how
		 * that last screen finds the run it belongs to.
		 */
		set_transient( self::last_key(), self::$run_key, self::RUN_TTL );

		return $run;
	}

	/**
	 * The run this request belongs to, if any.
	 *
	 * @return array|null
	 */
	private static function run() {
		if ( null !== self::$run ) {
			return self::$run ? self::$run : null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Identifies the file being imported; WooCommerce verifies its own nonce for the request itself.
		$file = isset( $_REQUEST['file'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['file'] ) ) : '';

		if ( '' === $file ) {
			self::$run = false;

			return null;
		}

		self::$run_key = self::key_for( $file );
		$stored        = get_transient( self::$run_key );
		self::$run     = is_array( $stored ) && ! empty( $stored['store_id'] ) ? $stored : false;

		return self::$run ? self::$run : null;
	}

	/**
	 * Load this user's most recent run, for a screen that names no file.
	 *
	 * @return array|null
	 */
	private static function restore_last_run() {
		$key = get_transient( self::last_key() );

		if ( ! is_string( $key ) || '' === $key ) {
			return null;
		}

		$stored = get_transient( $key );

		if ( ! is_array( $stored ) || empty( $stored['store_id'] ) ) {
			return null;
		}

		self::$run     = $stored;
		self::$run_key = $key;

		return $stored;
	}

	/**
	 * Persist the counters after a change.
	 *
	 * @return void
	 */
	private static function save_run() {
		if ( self::$run && self::$run_key ) {
			set_transient( self::$run_key, self::$run, self::RUN_TTL );
		}
	}

	/* ---------------------------------------------------------------------
	 * Stores
	 * ------------------------------------------------------------------ */

	/**
	 * Make sure the availability term for a store exists.
	 *
	 * WQMS_Availability::sync_terms() creates these when a store is saved; this
	 * covers a registry that has not been re-saved since.
	 *
	 * @param array $store Store record.
	 * @return bool
	 */
	private static function ensure_term( array $store ) {
		if ( get_term_by( 'slug', $store['id'], WQMS_Availability::TAXONOMY ) ) {
			return true;
		}

		$created = wp_insert_term( $store['name'], WQMS_Availability::TAXONOMY, array( 'slug' => $store['id'] ) );

		return ! is_wp_error( $created );
	}

	/* ---------------------------------------------------------------------
	 * Matching an existing product
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a product ID belongs to a real product rather than a placeholder.
	 *
	 * WooCommerce creates products with the status 'importing' part-way through
	 * a run. Matching one of those would count a half-built row as an existing
	 * product, so they are ignored exactly as WooCommerce ignores them.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	private static function is_real_product( $product_id ) {
		$product = $product_id ? wc_get_product( $product_id ) : false;

		return $product && 'importing' !== $product->get_status();
	}

	/**
	 * Find the product a CSV row refers to.
	 *
	 * @param array $row Parsed row.
	 * @return array id (int) and ambiguous (bool).
	 */
	private static function find_existing( array $row ) {
		$result = array(
			'id'        => 0,
			'ambiguous' => false,
		);

		if ( ! empty( $row['id'] ) && self::is_real_product( (int) $row['id'] ) ) {
			$result['id'] = (int) $row['id'];

			return $result;
		}

		if ( ! empty( $row['sku'] ) ) {
			$by_sku = wc_get_product_id_by_sku( $row['sku'] );

			if ( $by_sku && self::is_real_product( $by_sku ) ) {
				$result['id'] = (int) $by_sku;
			}

			/*
			 * A row that carries a SKU is answered by the SKU alone. Falling
			 * through to the name here would let a row with a new SKU attach
			 * itself to an unrelated product that happens to share a title.
			 */
			return $result;
		}

		$run = self::run();

		if ( ! $run || empty( $run['name_fallback'] ) ) {
			return $result;
		}

		return self::find_by_name( isset( $row['name'] ) ? $row['name'] : '' );
	}

	/**
	 * Find a product by exact title.
	 *
	 * Only used for rows with no SKU, and only when the administrator asked for
	 * it. Two products sharing a title cannot be told apart, so that case
	 * reports itself as ambiguous and is left alone rather than guessed at.
	 *
	 * @param string $name Product name.
	 * @return array id (int) and ambiguous (bool).
	 */
	private static function find_by_name( $name ) {
		$result = array(
			'id'        => 0,
			'ambiguous' => false,
		);

		$name = trim( (string) $name );

		if ( '' === $name ) {
			return $result;
		}

		$matches = get_posts(
			array(
				'post_type'        => 'product',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
				'title'            => $name,
				'numberposts'      => 2,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);

		if ( count( $matches ) > 1 ) {
			$result['ambiguous'] = true;

			return $result;
		}

		if ( 1 === count( $matches ) && self::is_real_product( $matches[0] ) ) {
			$result['id'] = (int) $matches[0];
		}

		return $result;
	}

	/* ---------------------------------------------------------------------
	 * The importer hooks
	 * ------------------------------------------------------------------ */

	/**
	 * Give a name-matched row the ID of the product it matches.
	 *
	 * WooCommerce matches rows by ID and SKU only. A row with no SKU whose name
	 * matches an existing product would therefore be imported as a second,
	 * duplicate product — the exact thing this feature exists to prevent.
	 * Writing the ID onto the row makes WooCommerce recognise it as existing and
	 * skip it, which is the same outcome a matching SKU produces.
	 *
	 * WooCommerce applies this filter in two places with two different shapes:
	 * once per parsed row, and once over the whole list of rows. Only the
	 * single-row form is acted on.
	 *
	 * @param mixed $data Parsed row, or the full list of parsed rows.
	 * @return mixed
	 */
	public static function match_row_by_name( $data ) {
		$run = self::run();

		if ( ! $run || empty( $run['name_fallback'] ) || ! self::is_single_row( $data ) ) {
			return $data;
		}

		if ( ! empty( $data['id'] ) || ! empty( $data['sku'] ) ) {
			return $data;
		}

		if ( isset( $data['type'] ) && 'variation' === $data['type'] ) {
			return $data;
		}

		$match = self::find_by_name( isset( $data['name'] ) ? $data['name'] : '' );

		if ( $match['id'] ) {
			$data['id'] = $match['id'];
		}

		return $data;
	}

	/**
	 * Whether a value is one parsed row rather than a list of them.
	 *
	 * @param mixed $data Value passed to the parsed-data filter.
	 * @return bool
	 */
	private static function is_single_row( $data ) {
		if ( ! is_array( $data ) || empty( $data ) || wp_is_numeric_array( $data ) ) {
			return false;
		}

		return array_key_exists( 'sku', $data )
			|| array_key_exists( 'name', $data )
			|| array_key_exists( 'type', $data );
	}

	/**
	 * Every row, before WooCommerce decides whether to skip it.
	 *
	 * This is where an existing product gains the store. WooCommerce is about to
	 * skip these rows without processing them, so no later hook sees them.
	 *
	 * @param array $row Parsed row.
	 * @return void
	 */
	public static function on_row( $row ) {
		$run = self::run();

		if ( ! $run || ! is_array( $row ) ) {
			return;
		}

		$found = self::find_existing( $row );

		if ( $found['ambiguous'] ) {
			++self::$run['ambiguous'];
			self::save_run();

			return;
		}

		if ( ! $found['id'] ) {
			return;
		}

		self::apply_to_product( $found['id'], $row, 'existing' );
	}

	/**
	 * A product WooCommerce has just created or saved.
	 *
	 * @param WC_Product $product The saved product.
	 * @param array      $row     Parsed row.
	 * @return void
	 */
	public static function on_insert( $product, $row ) {
		$run = self::run();

		if ( ! $run || ! $product instanceof WC_Product ) {
			return;
		}

		self::apply_to_product( $product->get_id(), is_array( $row ) ? $row : array(), 'created' );
	}

	/**
	 * Assign the store to one product and record the row's price for it.
	 *
	 * @param int    $product_id Product or variation ID.
	 * @param array  $row        Parsed row.
	 * @param string $kind       'existing' or 'created'.
	 * @return void
	 */
	private static function apply_to_product( $product_id, array $row, $kind ) {
		$product_id = (int) $product_id;

		if ( $product_id <= 0 || isset( self::$handled[ $product_id ] ) ) {
			return;
		}

		self::$handled[ $product_id ] = true;

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return;
		}

		$store_id = self::$run['store_id'];

		/*
		 * Availability lives on the parent, never on a variation: every
		 * availability read resolves a variation through its parent, so a term
		 * on the variation itself would be ignored. The parent's own row carries
		 * the assignment. A variation's price, however, is its own, so the price
		 * below still applies to it.
		 */
		if ( ! $product->is_type( 'variation' ) ) {
			$current = wp_get_object_terms( $product_id, WQMS_Availability::TAXONOMY, array( 'fields' => 'slugs' ) );
			$current = is_wp_error( $current ) ? array() : array_map( 'strval', (array) $current );

			if ( in_array( (string) $store_id, $current, true ) ) {
				++self::$run['already'];
			} else {
				/*
				 * No terms today means sold everywhere. Adding one restricts the
				 * product to this store, which is a real change to where it can
				 * be bought, so it is counted separately rather than reported as
				 * an ordinary assignment.
				 */
				if ( 'existing' === $kind && empty( $current ) ) {
					++self::$run['narrowed'];
				}

				$set = wp_set_object_terms( $product_id, array( (string) $store_id ), WQMS_Availability::TAXONOMY, true );

				if ( is_wp_error( $set ) ) {
					self::$run['errors'][] = sprintf( '#%d: %s', $product_id, $set->get_error_message() );
				} elseif ( 'existing' === $kind ) {
					++self::$run['assigned'];
				} else {
					++self::$run['created'];
				}

				WQMS_Availability::flush_cache();
			}
		}

		/*
		 * The row's price becomes this store's price rather than the product's.
		 * set_store_price() merges one store's entry, so another store's pricing
		 * and WooCommerce's own price are both left exactly as they were, and
		 * the per-store price index is rebuilt for this product automatically.
		 *
		 * Only rows for products that already existed carry a price worth
		 * recording this way: a product created by this import has no other
		 * store, so WooCommerce's own price is already the right one.
		 */
		if ( 'existing' === $kind ) {
			$regular = isset( $row['regular_price'] ) ? (string) $row['regular_price'] : '';
			$sale    = isset( $row['sale_price'] ) ? (string) $row['sale_price'] : '';

			if ( '' !== $regular || '' !== $sale ) {
				WQMS_Pricing::set_store_price( $product_id, $store_id, $regular, $sale );
				++self::$run['prices'];
			}
		}

		self::save_run();
	}

	/* ---------------------------------------------------------------------
	 * Admin page
	 * ------------------------------------------------------------------ */

	/**
	 * Register the page under Products.
	 *
	 * @return void
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'Import Products By Store', 'woocommerce-square-multi-store' ),
			__( 'Import By Store', 'woocommerce-square-multi-store' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Put a button beside WooCommerce's own Import and Export buttons.
	 *
	 * WooCommerce adds those two from JavaScript rather than PHP, so there is no
	 * hook to render beside them; this appends a third in the same way. The page
	 * is also in the Products menu, so a browser that never runs this script —
	 * or a shop with no products, where WooCommerce hides the buttons entirely —
	 * still has a way in.
	 *
	 * @return void
	 */
	public static function print_button_script() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'edit-product' !== $screen->id || ! self::user_can_import() ) {
			return;
		}

		$url   = admin_url( 'edit.php?post_type=product&page=' . self::PAGE );
		$label = __( 'Import By Store', 'woocommerce-square-multi-store' );
		?>
		<script>
		( function () {
			function addButton() {
				var wrap = document.querySelector( '.wrap' );
				if ( ! wrap || document.getElementById( 'wqms-import-by-store-button' ) ) {
					return;
				}
				var actions = wrap.querySelectorAll( '.page-title-action' );
				if ( ! actions.length ) {
					return;
				}
				var link = document.createElement( 'a' );
				link.id = 'wqms-import-by-store-button';
				link.className = 'page-title-action';
				link.href = <?php echo wp_json_encode( $url ); ?>;
				link.textContent = <?php echo wp_json_encode( $label ); ?>;
				actions[ actions.length - 1 ].insertAdjacentElement( 'afterend', link );
			}
			// WooCommerce adds its own buttons on ready; queue behind it.
			if ( 'loading' === document.readyState ) {
				document.addEventListener( 'DOMContentLoaded', function () {
					window.setTimeout( addButton, 0 );
				} );
			} else {
				window.setTimeout( addButton, 0 );
			}
		}() );
		</script>
		<?php
	}

	/**
	 * Render whichever step of our own flow we are on.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! self::user_can_import() ) {
			wp_die(
				esc_html__( 'You do not have permission to import products.', 'woocommerce-square-multi-store' ),
				esc_html__( 'Not allowed', 'woocommerce-square-multi-store' ),
				array( 'response' => 403 )
			);
		}

		echo '<div class="wrap woocommerce"><h1>' . esc_html__( 'Import Products By Store', 'woocommerce-square-multi-store' ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses a view only; every write is nonce-checked.
		$step = isset( $_GET['wqms_step'] ) ? sanitize_key( wp_unslash( $_GET['wqms_step'] ) ) : 'start';

		if ( 'preview' === $step ) {
			self::render_preview();
		} else {
			self::render_start();
		}

		echo '</div>';
	}

	/**
	 * Step one: choose a store and upload the file.
	 *
	 * @return void
	 */
	private static function render_start() {
		$stores = WQMS_Store::get_stores();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display of a message set by our own redirect.
		$error = isset( $_GET['wqms_error'] ) ? sanitize_text_field( wp_unslash( $_GET['wqms_error'] ) ) : '';

		if ( '' !== $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}

		if ( empty( $stores ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'No pickup stores are configured yet. Add one under WooCommerce > Settings > Payments > Square Multi-Store first.', 'woocommerce-square-multi-store' ) . '</p></div>';

			return;
		}

		$max = size_format( apply_filters( 'import_upload_size_limit', wp_max_upload_size() ) );
		?>
		<p>
			<?php esc_html_e( 'Upload a standard WooCommerce product CSV and choose the pickup store it belongs to. A product that already exists is never imported twice: it gains the store chosen here, and the row\'s price becomes that store\'s price.', 'woocommerce-square-multi-store' ); ?>
		</p>

		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::NONCE ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wqms-import-store"><?php esc_html_e( 'Pickup store', 'woocommerce-square-multi-store' ); ?></label></th>
					<td>
						<select name="wqms_store" id="wqms-import-store" required>
							<option value=""><?php esc_html_e( 'Choose a store...', 'woocommerce-square-multi-store' ); ?></option>
							<?php foreach ( $stores as $store_id => $store ) : ?>
								<option value="<?php echo esc_attr( $store_id ); ?>">
									<?php
									echo esc_html( $store['name'] );
									echo empty( $store['enabled'] ) ? ' ' . esc_html__( '(disabled)', 'woocommerce-square-multi-store' ) : '';
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Every product in this file will be sold at this store.', 'woocommerce-square-multi-store' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wqms-import-file"><?php esc_html_e( 'CSV file', 'woocommerce-square-multi-store' ); ?></label></th>
					<td>
						<input type="file" id="wqms-import-file" name="import" accept=".csv,.txt,text/csv" required />
						<p class="description">
							<?php
							printf(
								/* translators: %s: maximum upload size, already formatted. */
								esc_html__( 'Maximum size: %s. Same format as WooCommerce\'s own importer.', 'woocommerce-square-multi-store' ),
								esc_html( $max )
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rows without a SKU', 'woocommerce-square-multi-store' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wqms_name_fallback" value="1" checked />
							<?php esc_html_e( 'Match them to an existing product by name', 'woocommerce-square-multi-store' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Without this, a row that has no SKU is always imported as a new product, even when a product of the same name already exists. With it, two existing products sharing a name are reported rather than guessed at.', 'woocommerce-square-multi-store' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wqms-import-delimiter"><?php esc_html_e( 'CSV delimiter', 'woocommerce-square-multi-store' ); ?></label></th>
					<td><input type="text" id="wqms-import-delimiter" name="wqms_delimiter" value="," size="2" /></td>
				</tr>
			</table>

			<?php submit_button( __( 'Continue', 'woocommerce-square-multi-store' ), 'primary', 'submit', true ); ?>
		</form>
		<?php
	}

	/**
	 * Step two: say what the file would do before anything is written.
	 *
	 * @return void
	 */
	private static function render_preview() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified immediately below.
		$file  = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'This link has expired. Start the import again.', 'woocommerce-square-multi-store' ) . '</p></div>';
			self::render_start();

			return;
		}

		$run = self::run();

		if ( ! $run || wp_normalize_path( $file ) !== $run['file'] ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That upload could not be found. Start the import again.', 'woocommerce-square-multi-store' ) . '</p></div>';
			self::render_start();

			return;
		}

		if ( empty( $run['delimiter'] ) ) {
			$run['delimiter'] = ',';
		}

		$scan = self::scan_file( $run );

		if ( is_wp_error( $scan ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $scan->get_error_message() ) . '</p></div>';
			self::render_start();

			return;
		}

		$continue = add_query_arg(
			array(
				'post_type'       => 'product',
				'page'            => 'product_importer',
				'step'            => 'mapping',
				'file'            => rawurlencode( $run['file'] ),
				'delimiter'       => rawurlencode( $run['delimiter'] ),
				'update_existing' => 0,
				'_wpnonce'        => wp_create_nonce( 'woocommerce-csv-importer' ),
			),
			admin_url( 'edit.php' )
		);
		?>
		<h2>
			<?php
			printf(
				/* translators: %s: pickup store name. */
				esc_html__( 'Importing into %s', 'woocommerce-square-multi-store' ),
				esc_html( $run['store_name'] )
			);
			?>
		</h2>
		<p><?php esc_html_e( 'Nothing has been written yet. This is what the file looks like against the catalogue as it stands.', 'woocommerce-square-multi-store' ); ?></p>

		<table class="widefat striped" style="max-width:640px">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rows read', 'woocommerce-square-multi-store' ); ?></th>
					<td>
						<?php
						echo esc_html( $scan['rows'] );
						echo $scan['truncated'] ? ' ' . esc_html__( '(counting stopped here; the import itself reads the whole file)', 'woocommerce-square-multi-store' ) : '';
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'New products to create', 'woocommerce-square-multi-store' ); ?></th>
					<td><?php echo esc_html( $scan['new'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Existing products that will gain this store', 'woocommerce-square-multi-store' ); ?></th>
					<td><?php echo esc_html( $scan['existing'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Already sold at this store', 'woocommerce-square-multi-store' ); ?></th>
					<td><?php echo esc_html( $scan['already'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Variation rows', 'woocommerce-square-multi-store' ); ?></th>
					<td>
						<?php
						echo esc_html( $scan['variations'] );
						echo ' ' . esc_html__( '(priced for this store; availability follows the parent)', 'woocommerce-square-multi-store' );
						?>
					</td>
				</tr>
				<?php if ( $scan['ambiguous'] ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Ambiguous names', 'woocommerce-square-multi-store' ); ?></th>
						<td>
							<?php
							echo esc_html( $scan['ambiguous'] );
							echo ' ' . esc_html__( '(two or more products share the name; these are left alone)', 'woocommerce-square-multi-store' );
							?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $scan['narrowed'] ) : ?>
			<div class="notice notice-warning inline" style="max-width:640px;margin:1em 0">
				<p>
					<?php
					printf(
						/* translators: 1: number of products, 2: pickup store name. */
						esc_html__( '%1$d of the existing products are currently sold at every store. A product with no store set is available everywhere; assigning a store restricts it to the stores named. These will become available at %2$s only.', 'woocommerce-square-multi-store' ),
						(int) $scan['narrowed'],
						esc_html( $run['store_name'] )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( $scan['no_sku'] && empty( $run['name_fallback'] ) ) : ?>
			<div class="notice notice-info inline" style="max-width:640px;margin:1em 0">
				<p>
					<?php
					printf(
						/* translators: %d: number of rows. */
						esc_html__( '%d rows have no SKU and will be created as new products, because name matching is switched off.', 'woocommerce-square-multi-store' ),
						(int) $scan['no_sku']
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<p>
			<?php esc_html_e( 'Next comes WooCommerce\'s own column-mapping screen, and then the import itself. Rows for products that already exist will be listed there as errors reading "A product with this SKU already exists". That is expected: it is WooCommerce declining to create a duplicate, and the store has been assigned to the existing product instead. The summary at the end reports what actually happened.', 'woocommerce-square-multi-store' ); ?>
		</p>

		<p>
			<a class="button button-primary" href="<?php echo esc_url( $continue ); ?>"><?php esc_html_e( 'Continue to column mapping', 'woocommerce-square-multi-store' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=' . self::PAGE ) ); ?>"><?php esc_html_e( 'Start over', 'woocommerce-square-multi-store' ); ?></a>
		</p>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Upload
	 * ------------------------------------------------------------------ */

	/**
	 * Validate the form and hand the file to WooCommerce's own upload handler.
	 *
	 * Reusing that handler means the file lands in the same protected import
	 * directory, with the same type and path validation, as an ordinary product
	 * import.
	 *
	 * @return void
	 */
	public static function handle_upload() {
		if ( ! self::user_can_import() ) {
			wp_die(
				esc_html__( 'You do not have permission to import products.', 'woocommerce-square-multi-store' ),
				esc_html__( 'Not allowed', 'woocommerce-square-multi-store' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( self::NONCE );

		$store_id      = isset( $_POST['wqms_store'] ) ? sanitize_text_field( wp_unslash( $_POST['wqms_store'] ) ) : '';
		$name_fallback = ! empty( $_POST['wqms_name_fallback'] );
		$delimiter     = isset( $_POST['wqms_delimiter'] ) ? sanitize_text_field( wp_unslash( $_POST['wqms_delimiter'] ) ) : ',';
		$delimiter     = '' === $delimiter ? ',' : substr( $delimiter, 0, 1 );

		$stores   = WQMS_Store::get_stores();
		$store_id = WQMS_Store::sanitize_store_id( $store_id );

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			self::bail( __( 'Choose a pickup store to import into.', 'woocommerce-square-multi-store' ) );
		}

		if ( ! self::ensure_term( $stores[ $store_id ] ) ) {
			self::bail( __( 'The availability term for that store could not be created.', 'woocommerce-square-multi-store' ) );
		}

		$file = self::upload_csv();

		if ( is_wp_error( $file ) ) {
			self::bail( $file->get_error_message() );
		}

		$run = self::start_run( $file, $store_id, $stores[ $store_id ]['name'], $name_fallback, $delimiter );

		WQMS::log(
			sprintf( 'Store import: file uploaded for store %s.', $store_id ),
			'info'
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => 'product',
					'page'      => self::PAGE,
					'wqms_step' => 'preview',
					'file'      => rawurlencode( $run['file'] ),
					'_wpnonce'  => wp_create_nonce( self::NONCE ),
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Run the uploaded file through WooCommerce's importer upload handler.
	 *
	 * @return string|WP_Error Absolute path to the stored CSV.
	 */
	private static function upload_csv() {
		if ( ! defined( 'WC_ABSPATH' ) ) {
			return new WP_Error( 'wqms_import_no_woocommerce', __( 'WooCommerce is not active.', 'woocommerce-square-multi-store' ) );
		}

		if ( ! class_exists( 'WP_Importer' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-importer.php';
		}

		include_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
		include_once WC_ABSPATH . 'includes/admin/importers/class-wc-product-csv-importer-controller.php';

		if ( ! class_exists( 'WC_Product_CSV_Importer_Controller' ) ) {
			return new WP_Error( 'wqms_import_no_importer', __( 'WooCommerce\'s product importer could not be loaded.', 'woocommerce-square-multi-store' ) );
		}

		$controller = new WC_Product_CSV_Importer_Controller();
		$file       = $controller->handle_upload();

		if ( is_wp_error( $file ) ) {
			return $file;
		}

		if ( ! $file || ! is_readable( $file ) ) {
			return new WP_Error( 'wqms_import_unreadable', __( 'The uploaded file could not be read.', 'woocommerce-square-multi-store' ) );
		}

		return $file;
	}

	/**
	 * Return to the first step with a message.
	 *
	 * @param string $message What went wrong.
	 * @return void
	 */
	private static function bail( $message ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type'  => 'product',
					'page'       => self::PAGE,
					'wqms_error' => rawurlencode( $message ),
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Preview scan
	 * ------------------------------------------------------------------ */

	/**
	 * Read the file and count what it would do.
	 *
	 * This is advisory. It reads the raw columns rather than the mapping the
	 * administrator is about to confirm, so a renamed column can make a count
	 * low; the import itself uses the mapping and is authoritative.
	 *
	 * @param array $run The run record.
	 * @return array|WP_Error
	 */
	private static function scan_file( array $run ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, Generic.PHP.NoSilencedErrors.Discouraged -- Local import file read line by line; failure handled below.
		$handle = @fopen( $run['file'], 'r' );

		if ( ! $handle ) {
			return new WP_Error( 'wqms_import_unreadable', __( 'The uploaded file could not be read.', 'woocommerce-square-multi-store' ) );
		}

		$delimiter = $run['delimiter'];
		$header    = fgetcsv( $handle, 0, $delimiter );

		if ( ! is_array( $header ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );

			return new WP_Error( 'wqms_import_empty', __( 'That file has no rows in it.', 'woocommerce-square-multi-store' ) );
		}

		// Strip a byte-order mark from the first header, or nothing matches it.
		$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );

		$columns = array();

		foreach ( $header as $index => $label ) {
			$columns[ strtolower( trim( (string) $label ) ) ] = $index;
		}

		$col_id   = self::column( $columns, array( 'id', 'post_id' ) );
		$col_sku  = self::column( $columns, array( 'sku' ) );
		$col_name = self::column( $columns, array( 'name', 'title', 'post_title' ) );
		$col_type = self::column( $columns, array( 'type', 'product type' ) );

		$scan = array(
			'rows'       => 0,
			'new'        => 0,
			'existing'   => 0,
			'already'    => 0,
			'narrowed'   => 0,
			'variations' => 0,
			'ambiguous'  => 0,
			'no_sku'     => 0,
			'truncated'  => false,
		);

		while ( false !== ( $row = fgetcsv( $handle, 0, $delimiter ) ) ) {
			if ( ! is_array( $row ) || ( 1 === count( $row ) && ( null === $row[0] || '' === trim( (string) $row[0] ) ) ) ) {
				continue;
			}

			if ( $scan['rows'] >= self::PREVIEW_LIMIT ) {
				$scan['truncated'] = true;
				break;
			}

			++$scan['rows'];

			$type = null !== $col_type && isset( $row[ $col_type ] ) ? strtolower( trim( (string) $row[ $col_type ] ) ) : '';

			if ( 'variation' === $type ) {
				++$scan['variations'];
				continue;
			}

			$candidate = array(
				'id'   => null !== $col_id && isset( $row[ $col_id ] ) ? trim( (string) $row[ $col_id ] ) : '',
				'sku'  => null !== $col_sku && isset( $row[ $col_sku ] ) ? trim( (string) $row[ $col_sku ] ) : '',
				'name' => null !== $col_name && isset( $row[ $col_name ] ) ? trim( (string) $row[ $col_name ] ) : '',
			);

			if ( '' === $candidate['sku'] ) {
				++$scan['no_sku'];
			}

			$found = self::find_existing( $candidate );

			if ( $found['ambiguous'] ) {
				++$scan['ambiguous'];
				continue;
			}

			if ( ! $found['id'] ) {
				++$scan['new'];
				continue;
			}

			$current = wp_get_object_terms( $found['id'], WQMS_Availability::TAXONOMY, array( 'fields' => 'slugs' ) );
			$current = is_wp_error( $current ) ? array() : array_map( 'strval', (array) $current );

			if ( in_array( (string) $run['store_id'], $current, true ) ) {
				++$scan['already'];
				continue;
			}

			++$scan['existing'];

			if ( empty( $current ) ) {
				++$scan['narrowed'];
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );

		return $scan;
	}

	/**
	 * Index of the first header that matches one of several names.
	 *
	 * @param array $columns Header name to index.
	 * @param array $names   Acceptable names, lowercase.
	 * @return int|null
	 */
	private static function column( array $columns, array $names ) {
		foreach ( $names as $name ) {
			if ( isset( $columns[ $name ] ) ) {
				return (int) $columns[ $name ];
			}
		}

		return null;
	}

	/* ---------------------------------------------------------------------
	 * Summary
	 * ------------------------------------------------------------------ */

	/**
	 * Report what the run did, on WooCommerce's own "Done" screen.
	 *
	 * That view has no hook of its own, so the summary is printed as an admin
	 * notice above it. The run record is cleared afterwards, so a marker cannot
	 * outlive the import it belongs to.
	 *
	 * @return void
	 */
	public static function print_summary() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only; WooCommerce verifies the nonce for the screen itself.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'product_importer' !== $page || 'done' !== $step ) {
			return;
		}

		$run = self::run();

		if ( ! $run ) {
			$run = self::restore_last_run();
		}

		if ( ! $run ) {
			return;
		}

		delete_transient( self::$run_key );
		delete_transient( self::last_key() );
		self::$run = false;

		WQMS::log(
			sprintf(
				'Store import finished for %1$s: %2$d created, %3$d existing assigned, %4$d already assigned, %5$d store prices written.',
				$run['store_id'],
				(int) $run['created'],
				(int) $run['assigned'],
				(int) $run['already'],
				(int) $run['prices']
			),
			'info'
		);

		$rows = array(
			__( 'Products created and assigned', 'woocommerce-square-multi-store' )      => (int) $run['created'],
			__( 'Existing products given this store', 'woocommerce-square-multi-store' ) => (int) $run['assigned'],
			__( 'Already sold at this store', 'woocommerce-square-multi-store' )         => (int) $run['already'],
			__( 'Store prices written', 'woocommerce-square-multi-store' )               => (int) $run['prices'],
		);

		?>
		<div class="notice notice-success">
			<p>
				<strong>
					<?php
					printf(
						/* translators: %s: pickup store name. */
						esc_html__( 'Import By Store - %s', 'woocommerce-square-multi-store' ),
						esc_html( $run['store_name'] )
					);
					?>
				</strong>
			</p>
			<table class="widefat striped" style="max-width:520px;margin-bottom:1em">
				<tbody>
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $run['narrowed'] ) ) : ?>
				<p>
					<?php
					printf(
						/* translators: 1: number of products, 2: pickup store name. */
						esc_html__( '%1$d of those existing products were previously sold at every store and are now restricted to %2$s.', 'woocommerce-square-multi-store' ),
						(int) $run['narrowed'],
						esc_html( $run['store_name'] )
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $run['ambiguous'] ) ) : ?>
				<p>
					<?php
					printf(
						/* translators: %d: number of rows. */
						esc_html__( '%d rows matched more than one product by name and were left alone. Give those rows a SKU and import again.', 'woocommerce-square-multi-store' ),
						(int) $run['ambiguous']
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $run['errors'] ) ) : ?>
				<p>
					<?php esc_html_e( 'Some assignments failed:', 'woocommerce-square-multi-store' ); ?>
					<?php echo esc_html( implode( '; ', array_slice( (array) $run['errors'], 0, 10 ) ) ); ?>
				</p>
			<?php endif; ?>

			<p class="description">
				<?php esc_html_e( 'Any "A product with this SKU already exists" error listed below is WooCommerce declining to create a duplicate. Those products were given the store instead, and are counted above.', 'woocommerce-square-multi-store' ); ?>
			</p>
		</div>
		<?php
	}
}
