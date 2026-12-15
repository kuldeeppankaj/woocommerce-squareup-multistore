<?php
/**
 * The catering order screen: Catering Details, Payments and Square Integration cards.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Three cards on a catering order's edit screen. Catering orders only: every other
 * order screen is untouched.
 *
 * It draws and nothing more. Approve, Cancel and Retry Sync post to the same admin-post
 * handlers as before (WQMS_Catering_Actions), a payment taken at the store goes through
 * the same check and the same recording as before (WQMS_Catering_Admin::check_store_payment
 * and WQMS_Catering_Payment::record_payment), and the store and deposit fields are saved by
 * WQMS_Catering_Admin::save_fields when the order is updated.
 */
class WQMS_Catering_Screen {

	/** admin-ajax action: record a payment taken at the store. */
	const AJAX_RECORD = 'wqms_cat_record_payment';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'add_meta_boxes', array( __CLASS__, 'register' ), 11, 2 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_plain' ), 11, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_forms' ) );
		add_action( 'wp_ajax_' . self::AJAX_RECORD, array( __CLASS__, 'ajax_record' ) );
	}

	/* ---------------------------------------------------------------------
	 * Registration and assets
	 * ------------------------------------------------------------------ */

	/**
	 * Add the cards to a catering order's screen, just below the order details.
	 *
	 * @param string          $screen_id Screen the boxes are added to.
	 * @param WC_Order|object $object    The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function register( $screen_id, $object = null ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order->get_id() ) ) {
			return;
		}

		add_meta_box( 'wqms-catering-screen', __( 'Catering', 'woocommerce-square-multi-store' ), array( __CLASS__, 'render' ), $screen_id, 'normal', 'high' );

		// Put it straight after the order details, above the items.
		global $wp_meta_boxes;

		if ( isset( $wp_meta_boxes[ $screen_id ]['normal']['high'] ) && isset( $wp_meta_boxes[ $screen_id ]['normal']['high']['woocommerce-order-data'] ) ) {
			$high    = $wp_meta_boxes[ $screen_id ]['normal']['high'];
			$mine    = $high['wqms-catering-screen'];
			$ordered = array();

			unset( $high['wqms-catering-screen'] );

			foreach ( $high as $id => $box ) {
				$ordered[ $id ] = $box;

				if ( 'woocommerce-order-data' === $id ) {
					$ordered['wqms-catering-screen'] = $mine;
				}
			}

			$wp_meta_boxes[ $screen_id ]['normal']['high'] = $ordered;
		}
	}

	/**
	 * Give an ordinary (non-catering) order the same Square Integration card, so it reads the same way.
	 *
	 * Shown only when there is something to say: a Square sync state, or the environment it was paid in.
	 *
	 * @param string          $screen_id Screen the box is added to.
	 * @param WC_Order|object $object    The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function register_plain( $screen_id, $object = null ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! self::plain_order_has_card( $order ) ) {
			return;
		}

		add_meta_box( 'wqms-square-info', __( 'Square Integration', 'woocommerce-square-multi-store' ), array( __CLASS__, 'render_plain' ), $screen_id, 'normal', 'high' );

		// Straight after the order details, like the catering cards.
		global $wp_meta_boxes;

		if ( isset( $wp_meta_boxes[ $screen_id ]['normal']['high']['wqms-square-info'] ) && isset( $wp_meta_boxes[ $screen_id ]['normal']['high']['woocommerce-order-data'] ) ) {
			$high    = $wp_meta_boxes[ $screen_id ]['normal']['high'];
			$mine    = $high['wqms-square-info'];
			$ordered = array();

			unset( $high['wqms-square-info'] );

			foreach ( $high as $id => $box ) {
				$ordered[ $id ] = $box;

				if ( 'woocommerce-order-data' === $id ) {
					$ordered['wqms-square-info'] = $mine;
				}
			}

			$wp_meta_boxes[ $screen_id ]['normal']['high'] = $ordered;
		}
	}

	/**
	 * Whether an ordinary order has Square details to show.
	 *
	 * @param WC_Order|null $order Order.
	 * @return bool
	 */
	private static function plain_order_has_card( $order ) {
		if ( ! $order instanceof WC_Order || WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order->get_id() ) ) {
			return false;
		}

		return '' !== (string) $order->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true ) || '' !== WQMS::get_order_environment( $order );
	}

	/**
	 * The ordinary order open on this screen, if it has the card.
	 *
	 * @return WC_Order|null
	 */
	private static function current_plain_order() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return null;
		}

		$screen = get_current_screen();

		if ( ! $screen ) {
			return null;
		}

		$id   = 0;
		$hpos = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : '';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading which order is open; nothing changes.
		if ( '' !== $hpos && $screen->id === $hpos && isset( $_GET['action'], $_GET['id'] ) && 'edit' === $_GET['action'] ) {
			$id = absint( $_GET['id'] );
		} elseif ( 'shop_order' === $screen->id && isset( $_GET['post'] ) ) {
			$id = absint( $_GET['post'] );
		}
		// phpcs:enable

		$order = $id ? wc_get_order( $id ) : null;

		return self::plain_order_has_card( $order ) ? $order : null;
	}

	/**
	 * Draw the Square Integration card for an ordinary order.
	 *
	 * @param WC_Order|object $object The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function render_plain( $object ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		echo '<div class="wqms-cs">';
		self::render_square( $order, true );
		echo '</div>';
	}

	/**
	 * The stylesheet and script, on a catering order's screen only.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$order = WQMS_Catering_Actions::screen_order();

		if ( ! $order ) {
			// An ordinary order's Square card needs only the stylesheet.
			if ( self::current_plain_order() ) {
				$plain_css = WQMS_PLUGIN_DIR . 'assets/css/admin-catering-screen.css';

				wp_enqueue_style( 'wqms-catering-screen', WQMS_PLUGIN_URL . 'assets/css/admin-catering-screen.css', array(), WQMS_VERSION . '.' . ( file_exists( $plain_css ) ? (int) filemtime( $plain_css ) : 0 ) );
			}

			return;
		}

		$css = WQMS_PLUGIN_DIR . 'assets/css/admin-catering-screen.css';
		$js  = WQMS_PLUGIN_DIR . 'assets/js/admin-catering-screen.js';

		wp_enqueue_style( 'wqms-catering-screen', WQMS_PLUGIN_URL . 'assets/css/admin-catering-screen.css', array(), WQMS_VERSION . '.' . ( file_exists( $css ) ? (int) filemtime( $css ) : 0 ) );
		wp_enqueue_script( 'wqms-catering-screen', WQMS_PLUGIN_URL . 'assets/js/admin-catering-screen.js', array(), WQMS_VERSION . '.' . ( file_exists( $js ) ? (int) filemtime( $js ) : 0 ), true );
		wp_localize_script(
			'wqms-catering-screen',
			'wqmsCateringScreen',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'action'   => self::AJAX_RECORD,
				'orderId'  => $order->get_id(),
				'nonce'    => wp_create_nonce( self::record_nonce_name( $order->get_id() ) ),
				'recoding' => __( 'Recording…', 'woocommerce-square-multi-store' ),
				'failed'   => __( 'The payment could not be recorded. Please try again.', 'woocommerce-square-multi-store' ),
			)
		);
	}

	/**
	 * Whether this is an order on the prepay journey (the admin screen only shows these).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private static function is_prepay( WC_Order $order ) {
		return class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order );
	}

	/**
	 * The nonce action for recording a payment on one order.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function record_nonce_name( $order_id ) {
		return 'wqms_cat_record_' . (int) $order_id;
	}

	/* ---------------------------------------------------------------------
	 * The cards
	 * ------------------------------------------------------------------ */

	/**
	 * Draw the three cards.
	 *
	 * @param WC_Order|object $object The order (HPOS) or the post (legacy).
	 * @return void
	 */
	public static function render( $object ) {
		$order = $object instanceof WC_Order ? $object : ( is_object( $object ) && isset( $object->ID ) ? wc_get_order( $object->ID ) : null );

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		echo '<div class="wqms-cs">';
		self::render_details( $order );
		self::render_payments( $order );
		self::render_square( $order );
		echo '</div>';
	}

	/**
	 * The buttons the current user has for this order, by action.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	private static function buttons( WC_Order $order ) {
		$found = array();

		foreach ( WQMS_Catering_Actions::buttons_for( $order ) as $button ) {
			$found[ $button['do'] ] = $button;
		}

		return $found;
	}

	/**
	 * Card 1: the catering ID, the assigned store, Approve and Cancel.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function render_details( WC_Order $order ) {
		$store   = (string) $order->get_meta( '_wqms_store_id', true );
		$ref     = (string) $order->get_meta( WQMS_Catering::META_REF, true );
		$buttons = self::buttons( $order );
		$prepay  = self::is_prepay( $order );
		$shown   = '';

		if ( $prepay ) {
			// The store the customer chose when they placed the order: shown for reference only.
			$row   = '' !== $store ? WQMS_Store::get_store( $store ) : null;
			$shown = is_array( $row ) && isset( $row['name'] ) ? (string) $row['name'] : $store;
		}
		?>
		<section class="wqms-cs-card">
			<h3 class="wqms-cs-title"><span class="dashicons dashicons-food" aria-hidden="true"></span> <?php esc_html_e( 'Catering Details', 'woocommerce-square-multi-store' ); ?></h3>
			<div class="wqms-cs-row">
				<div class="wqms-cs-field">
					<label for="wqms-cs-ref"><?php esc_html_e( 'Catering ID:', 'woocommerce-square-multi-store' ); ?></label>
					<input type="text" id="wqms-cs-ref" value="<?php echo esc_attr( $ref ); ?>" readonly="readonly" />
				</div>
				<?php if ( $prepay ) : ?>
					<div class="wqms-cs-field wqms-cs-grow">
						<label for="wqms-cs-store-shown"><?php esc_html_e( 'Pickup Store:', 'woocommerce-square-multi-store' ); ?></label>
						<input type="text" id="wqms-cs-store-shown" value="<?php echo esc_attr( $shown ); ?>" size="<?php echo esc_attr( (string) max( 26, mb_strlen( $shown ) + 4 ) ); ?>" readonly="readonly" />
					</div>
				<?php else : ?>
					<div class="wqms-cs-field wqms-cs-grow">
						<label for="wqms_catering_store"><?php esc_html_e( 'Assign Store:', 'woocommerce-square-multi-store' ); ?></label>
						<select name="wqms_catering_store" id="wqms_catering_store">
							<option value=""><?php esc_html_e( '&mdash; Select a store &mdash;', 'woocommerce-square-multi-store' ); ?></option>
							<?php foreach ( WQMS_Store::get_stores() as $id => $row ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $store, (string) $id ); ?>><?php echo esc_html( $row['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>
				<?php $pickup_label = class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::label( $order ) : ''; ?>
				<?php if ( '' !== $pickup_label ) : ?>
					<div class="wqms-cs-field">
						<label for="wqms-cs-pickup-shown"><?php esc_html_e( 'Pickup:', 'woocommerce-square-multi-store' ); ?></label>
						<input type="text" id="wqms-cs-pickup-shown" value="<?php echo esc_attr( $pickup_label ); ?>" size="<?php echo esc_attr( (string) max( 24, mb_strlen( $pickup_label ) + 4 ) ); ?>" readonly="readonly" />
					</div>
				<?php endif; ?>
				<?php if ( isset( $buttons['approve'] ) || isset( $buttons['cancel'] ) || WQMS_Catering_Invoice::is_available( $order ) ) : ?>
					<div class="wqms-cs-actions">
						<?php if ( WQMS_Catering_Invoice::is_available( $order ) ) : ?>
							<a class="wqms-cs-btn" href="<?php echo esc_url( WQMS_Catering_Invoice::url( $order ) ); ?>"><span class="dashicons dashicons-media-document" aria-hidden="true"></span> <?php esc_html_e( 'Download Invoice (PDF)', 'woocommerce-square-multi-store' ); ?></a>
						<?php endif; ?>
						<?php if ( isset( $buttons['approve'] ) ) : ?>
							<button type="button" class="wqms-cs-btn wqms-cs-btn-approve" id="wqms-cat-open-approve"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Approve', 'woocommerce-square-multi-store' ); ?></button>
						<?php endif; ?>
						<?php if ( isset( $buttons['cancel'] ) ) : ?>
							<button type="submit" form="wqms-cs-cancel-form" class="wqms-cs-btn wqms-cs-btn-cancel" data-wqms-confirm="<?php echo esc_attr( $buttons['cancel']['confirm'] ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span> <?php esc_html_e( 'Cancel', 'woocommerce-square-multi-store' ); ?></button>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Card 2: totals, the payment taken at the store, and the history.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function render_payments( WC_Order $order ) {
		$total   = (float) $order->get_total();
		$started = '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
		$fixed   = WQMS_Catering_Admin::is_fixed_deposit( $total );
		$editable = ! $started && ! $fixed;
		$deposit = WQMS_Catering_Admin::get_deposit( $order );
		$value   = '' !== $deposit ? $deposit : WQMS_Catering_Admin::suggested_deposit( $total );
		?>
		<section class="wqms-cs-card">
			<h3 class="wqms-cs-title"><span class="dashicons dashicons-money-alt" aria-hidden="true"></span> <?php esc_html_e( 'Payments', 'woocommerce-square-multi-store' ); ?></h3>
			<?php if ( $editable ) : ?>
				<div class="wqms-cs-row">
					<div class="wqms-cs-field">
						<label for="wqms_catering_deposit">
							<?php
							/* translators: %s: currency symbol. */
							echo esc_html( sprintf( __( 'Upfront Deposit (%s):', 'woocommerce-square-multi-store' ), get_woocommerce_currency_symbol() ) );
							?>
						</label>
						<input type="text" class="wc_input_price" name="wqms_catering_deposit" id="wqms_catering_deposit" value="<?php echo esc_attr( wc_format_localized_price( $value ) ); ?>" />
					</div>
					<p class="wqms-cs-hint wqms-cs-grow"><?php esc_html_e( 'Set when you approve. Under the threshold the admin chooses it (0 for none); at or above it, it is a fixed percentage.', 'woocommerce-square-multi-store' ); ?></p>
				</div>
			<?php endif; ?>
			<div class="wqms-cs-live" id="wqms-cs-live">
				<?php self::render_payments_live( $order ); ?>
			</div>
		</section>
		<?php
	}

	/**
	 * The part of the Payments card that changes when a payment is recorded.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function render_payments_live( WC_Order $order ) {
		$total     = (float) $order->get_total();
		$paid      = WQMS_Catering_Payment::paid_total( $order );
		$remaining = WQMS_Catering_Payment::remaining( $order );
		$deposit   = WQMS_Catering_Payment::deposit_amount( $order );
		$started   = '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
		$rows      = WQMS_Catering_Payment::payments( $order );
		$can_take  = $started && $remaining > 0 && in_array( $order->get_status(), array( 'pending', 'processing', WQMS_Order_Status::PREPARED ), true );
		$prepay    = self::is_prepay( $order ); // No payment is recorded by hand on a prepay order: the store settles it in Square.
		$invoiced  = WQMS_Square_Invoice::awaiting_invoice_payment( $order ); // Nor on an order whose balance is on a Square invoice.
		?>
		<div class="wqms-cs-msg" role="status" aria-live="polite"></div>
		<div class="wqms-cs-split">
			<dl class="wqms-cs-stats">
				<div><dt><?php esc_html_e( 'Total', 'woocommerce-square-multi-store' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $total ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Upfront deposit', 'woocommerce-square-multi-store' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $deposit ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Paid', 'woocommerce-square-multi-store' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $paid ) ); ?></dd></div>
				<div class="<?php echo $remaining > 0 ? 'wqms-cs-owed' : 'wqms-cs-clear'; ?>"><dt><?php esc_html_e( 'Remaining', 'woocommerce-square-multi-store' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $remaining ) ); ?></dd></div>
			</dl>

			<?php if ( $invoiced ) : ?>
			<div class="wqms-cs-record">
				<p class="wqms-cs-hint"><?php esc_html_e( 'The balance is on a Square invoice. Take the payment in Square (Invoices, then "Take a payment" or "Mark as paid"); it appears here by itself.', 'woocommerce-square-multi-store' ); ?></p>
			</div>
			<?php elseif ( ! $prepay ) : ?>
			<div class="wqms-cs-record">
				<?php if ( $can_take ) : ?>
					<label for="wqms_catering_record_amount"><?php esc_html_e( 'Record a payment taken at the store:', 'woocommerce-square-multi-store' ); ?></label>
					<div class="wqms-cs-record-row">
						<input type="text" class="wc_input_price" name="wqms_catering_record_amount" id="wqms_catering_record_amount" value="" placeholder="<?php echo esc_attr( wc_format_localized_price( $remaining ) ); ?>" />
						<select name="wqms_catering_record_method" id="wqms_catering_record_method">
							<option value="cash"><?php esc_html_e( 'Cash', 'woocommerce-square-multi-store' ); ?></option>
							<option value="card"><?php esc_html_e( 'Card', 'woocommerce-square-multi-store' ); ?></option>
							<option value="other"><?php esc_html_e( 'Other', 'woocommerce-square-multi-store' ); ?></option>
						</select>
						<button type="button" class="wqms-cs-btn wqms-cs-btn-record"><?php esc_html_e( 'Record Payment', 'woocommerce-square-multi-store' ); ?></button>
					</div>
					<p class="wqms-cs-hint"><?php esc_html_e( 'Taking the last payment on a Prepared order marks it Picked Up.', 'woocommerce-square-multi-store' ); ?></p>
				<?php elseif ( ! $started ) : ?>
					<p class="wqms-cs-hint"><?php esc_html_e( 'Payments can be recorded once the order has been approved.', 'woocommerce-square-multi-store' ); ?></p>
				<?php elseif ( $remaining <= 0 ) : ?>
					<p class="wqms-cs-hint"><?php esc_html_e( 'Nothing is owed on this order.', 'woocommerce-square-multi-store' ); ?></p>
				<?php else : ?>
					<p class="wqms-cs-hint"><?php esc_html_e( 'A payment can be recorded while the order is Pending Payment, Preparing or Prepared.', 'woocommerce-square-multi-store' ); ?></p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>

		<h4 class="wqms-cs-subtitle"><?php esc_html_e( 'Payment history', 'woocommerce-square-multi-store' ); ?></h4>
		<?php if ( $rows ) : ?>
			<table class="wqms-cs-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'woocommerce-square-multi-store' ); ?></th>
						<th><?php esc_html_e( 'Method', 'woocommerce-square-multi-store' ); ?></th>
						<th class="wqms-cs-num"><?php esc_html_e( 'Amount', 'woocommerce-square-multi-store' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row['time'] ) ); ?></td>
							<td>
								<?php echo esc_html( ucfirst( WQMS_Catering_Payment::method_label( $row['method'] ) ) ); ?>
								<span class="wqms-cs-tag"><?php echo 'deposit' === $row['kind'] ? esc_html__( 'Deposit', 'woocommerce-square-multi-store' ) : esc_html__( 'Balance', 'woocommerce-square-multi-store' ); ?></span>
								<?php if ( 'completed' !== $row['status'] ) : ?>
									<span class="wqms-cs-tag wqms-cs-tag-warn"><?php echo esc_html( ucfirst( (string) $row['status'] ) ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $row['receipt'] ) ) : ?>
									<br /><span class="wqms-cs-hint">
										<?php esc_html_e( 'Square receipt:', 'woocommerce-square-multi-store' ); ?>
										<?php if ( ! empty( $row['receipt_url'] ) ) : ?>
											<a href="<?php echo esc_url( $row['receipt_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $row['receipt'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $row['receipt'] ); ?>
										<?php endif; ?>
									</span>
								<?php endif; ?>
							</td>
							<td class="wqms-cs-num"><?php echo wp_kses_post( wc_price( (float) $row['amount'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="wqms-cs-hint"><?php esc_html_e( 'No payments yet.', 'woocommerce-square-multi-store' ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Card 3: Square details, read-only. Retry Sync only when the sync failed.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function render_square( WC_Order $order, $plain = false ) {
		$state    = (string) $order->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true );
		$order_id = (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true );
		$customer = (string) $order->get_meta( WQMS_Square_Customers::META_ID, true );
		$error    = (string) $order->get_meta( WQMS_Order_Sync::META_SYNC_ERROR, true );
		$env      = WQMS::get_order_environment( $order );
		$env      = '' !== $env ? $env : WQMS::get_environment();
		$buttons  = $plain ? array() : self::buttons( $order ); // Retry Sync is a catering action.

		if ( in_array( $state, array( 'failed', 'blocked' ), true ) ) {
			$kind  = 'failed';
			$label = __( 'Failed', 'woocommerce-square-multi-store' );
		} elseif ( in_array( $state, array( 'pending', 'retrying' ), true ) ) {
			$kind  = 'pending';
			$label = __( 'Pending', 'woocommerce-square-multi-store' );
		} elseif ( '' !== $order_id ) {
			$kind  = 'synced';
			$label = __( 'Synced', 'woocommerce-square-multi-store' );
		} else {
			$kind  = 'none';
			$label = __( 'Not sent yet', 'woocommerce-square-multi-store' );
		}
		?>
		<section class="wqms-cs-card">
			<h3 class="wqms-cs-title"><span class="dashicons dashicons-cloud" aria-hidden="true"></span> <?php esc_html_e( 'Square Integration', 'woocommerce-square-multi-store' ); ?></h3>
			<dl class="wqms-cs-info">
				<div>
					<dt><?php esc_html_e( 'Square sync:', 'woocommerce-square-multi-store' ); ?></dt>
					<dd>
						<span class="wqms-cs-dot wqms-cs-dot-<?php echo esc_attr( $kind ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $label ); ?></strong>
						<?php if ( 'failed' === $kind && '' !== $error ) : ?>
							<span class="wqms-cs-hint"> &mdash; <?php echo esc_html( mb_substr( $error, 0, 200 ) ); ?></span>
						<?php endif; ?>
						<?php if ( isset( $buttons['retry'] ) ) : ?>
							<button type="submit" form="wqms-cs-retry-form" class="wqms-cs-btn wqms-cs-btn-retry"><span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e( 'Retry Sync', 'woocommerce-square-multi-store' ); ?></button>
						<?php endif; ?>
					</dd>
				</div>
				<?php
				$stage_labels = array(
					'PROPOSED'  => __( 'New (waiting for the store to start it)', 'woocommerce-square-multi-store' ),
					'RESERVED'  => __( 'In progress', 'woocommerce-square-multi-store' ),
					'PREPARED'  => __( 'Ready', 'woocommerce-square-multi-store' ),
					'COMPLETED' => __( 'Picked up', 'woocommerce-square-multi-store' ),
				);
				$stage = (string) $order->get_meta( WQMS_Order_Sync::META_STATE, true );
				?>
				<?php if ( '' !== $order_id && isset( $stage_labels[ $stage ] ) ) : ?>
					<div>
						<dt><?php esc_html_e( 'Square pickup status:', 'woocommerce-square-multi-store' ); ?></dt>
						<dd><?php echo esc_html( $stage_labels[ $stage ] ); ?></dd>
					</div>
				<?php endif; ?>
				<div>
					<dt><?php esc_html_e( 'Square order ID:', 'woocommerce-square-multi-store' ); ?></dt>
					<dd><?php echo '' !== $order_id ? '<code>' . esc_html( $order_id ) . '</code>' : '&mdash;'; ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Square customer ID:', 'woocommerce-square-multi-store' ); ?></dt>
					<dd><?php echo '' !== $customer ? '<code>' . esc_html( $customer ) . '</code>' : '&mdash;'; ?></dd>
				</div>
				<?php WQMS_Square_Invoice::render_card_rows( $order ); ?>
				<div>
					<dt><?php esc_html_e( 'Square environment:', 'woocommerce-square-multi-store' ); ?></dt>
					<dd>
						<?php echo esc_html( WQMS_Environment::label( $env ) ); ?>
						<?php if ( 'sandbox' === $env ) : ?>
							<span class="wqms-cs-hint">&mdash; <?php esc_html_e( 'a test; no real money moved.', 'woocommerce-square-multi-store' ); ?></span>
						<?php endif; ?>
					</dd>
				</div>
			</dl>
		</section>
		<?php
	}

	/**
	 * The Cancel and Retry Sync forms. They are outside the order form (forms cannot be
	 * nested); the buttons in the cards submit them through the `form` attribute.
	 *
	 * @return void
	 */
	public static function render_forms() {
		$order = WQMS_Catering_Actions::screen_order();

		if ( ! $order ) {
			return;
		}

		$buttons = self::buttons( $order );

		foreach ( array( 'cancel', 'retry' ) as $do ) {
			if ( ! isset( $buttons[ $do ] ) ) {
				continue;
			}
			?>
			<form id="wqms-cs-<?php echo esc_attr( $do ); ?>-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none">
				<input type="hidden" name="action" value="<?php echo esc_attr( WQMS_Catering_Actions::ACTION ); ?>" />
				<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>" />
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
				<?php wp_nonce_field( WQMS_Catering_Actions::nonce_name( $do, $order->get_id() ) ); ?>
			</form>
			<?php
		}
	}

	/* ---------------------------------------------------------------------
	 * Record Payment (Ajax)
	 * ------------------------------------------------------------------ */

	/**
	 * Record a payment taken at the store and send back the new totals and history.
	 *
	 * Same check and same recording as the Update button. If recording it changed the order's
	 * status (the last payment on a Prepared order marks it Picked Up, for instance) the page
	 * is told to reload, so the status box cannot be saved back to the old value.
	 *
	 * @return void
	 */
	public static function ajax_record() {
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked on the next line.

		check_ajax_referer( self::record_nonce_name( $order_id ), 'nonce' );

		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to change this order.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		if ( self::is_prepay( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'The balance of this order is settled in Square, not recorded here.', 'woocommerce-square-multi-store' ) ), 403 );
		}

		$raw    = isset( $_POST['amount'] ) && is_scalar( $_POST['amount'] ) ? trim( (string) wp_unslash( $_POST['amount'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$method = isset( $_POST['method'] ) && is_scalar( $_POST['method'] ) ? sanitize_key( wp_unslash( $_POST['method'] ) ) : 'cash';
		$method = in_array( $method, WQMS_Catering_Payment::METHODS, true ) ? $method : 'other';

		list( $problem, $amount ) = WQMS_Catering_Admin::check_store_payment( $order, $raw );

		if ( '' !== $problem ) {
			WQMS_Debug_Log::write( 'screen_record_refused', 'Record Payment refused: ' . $problem, $order );
			wp_send_json_error( array( 'message' => $problem ) );
		}

		$status_before = $order->get_status();

		WQMS_Debug_Log::write( 'screen_record', sprintf( 'Record Payment: %s by %s.', $amount, $method ), $order );
		WQMS_Catering_Payment::record_payment( $order, $amount, $method, 'completed', '', true );

		$fresh = wc_get_order( $order_id );

		ob_start();
		self::render_payments_live( $fresh );
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: amount recorded. */
					__( 'Payment of %s recorded.', 'woocommerce-square-multi-store' ),
					wp_strip_all_tags( wc_price( $amount ) )
				),
				'html'    => $html,
				'reload'  => $fresh->get_status() !== $status_before,
			)
		);
	}
}
