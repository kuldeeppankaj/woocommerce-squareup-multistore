<?php
/**
 * Catering workflow buttons on the order screen.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Buttons that drive a catering order through its workflow, so nobody has to use the
 * status dropdown.
 *
 * Each button posts to admin-post.php (a nonce, a capability check and a status check
 * on the server) and the standard WooCommerce status changes underneath, so every
 * existing hook, email and Square step runs as it does for the dropdown. The dropdown
 * and the Update button keep working as they did.
 *
 * Administrators see Assign Store & Approve and Cancel as well as the workflow
 * buttons. A store owner sees only Mark Ready for Pickup and Mark Picked Up, and only
 * for orders of their own store.
 */
class WQMS_Catering_Actions {

	/** admin-post.php action for the one-click buttons. */
	const ACTION = 'wqms_cat_action';

	/** admin-post.php action for the Assign Store & Approve form. */
	const ACTION_APPROVE = 'wqms_cat_approve';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_footer', array( __CLASS__, 'render_modal' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_action' ) );
		add_action( 'admin_post_' . self::ACTION_APPROVE, array( __CLASS__, 'handle_approve' ) );
	}

	/* ---------------------------------------------------------------------
	 * Who can do what
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the current user can assign stores and cancel: shop managers and
	 * administrators, never a store owner.
	 *
	 * @return bool
	 */
	private static function can_admin() {
		return ! WQMS_Roles::current_user_is_store_owner() && current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Whether the current user may move this order forward: the store owner's own
	 * store's orders only (the capability is store-scoped), anyone else with order access.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private static function can_advance( WC_Order $order ) {
		return current_user_can( 'edit_shop_order', $order->get_id() );
	}

	/**
	 * The buttons the current user gets for an order in its current status.
	 *
	 * @param WC_Order $order Catering order.
	 * @return array[] Each: do, label, primary (bool), confirm (string).
	 */
	public static function buttons_for( WC_Order $order ) {
		$buttons  = array();
		$status   = $order->get_status();
		$approved = '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
		$admin    = self::can_admin();
		$advance  = self::can_advance( $order );

		// A prepay order is not approved or cancelled from the admin: the customer chose the store and paid, and the store
		// manages the order in Square. The admin screen only shows it.
		$prepay = class_exists( 'WQMS_Catering_Prepay' ) && WQMS_Catering_Prepay::is_prepay_order( $order );

		if ( 'on-hold' === $status && ! $approved && $admin && ! $prepay ) {
			$buttons[] = array(
				'do'      => 'approve',
				'label'   => __( 'Assign Store & Approve', 'woocommerce-square-multi-store' ),
				'primary' => true,
				'confirm' => '',
			);
		}

		if ( 'processing' === $status && $advance ) {
			$buttons[] = array(
				'do'      => 'ready',
				'label'   => __( 'Mark Ready for Pickup', 'woocommerce-square-multi-store' ),
				'primary' => true,
				'confirm' => '',
			);
		}

		if ( WQMS_Order_Status::PREPARED === $status && $advance ) {
			$owed    = WQMS_Catering_Payment::remaining( $order );
			$buttons[] = array(
				'do'      => 'picked',
				'label'   => __( 'Mark Picked Up', 'woocommerce-square-multi-store' ),
				'primary' => true,
				'confirm' => $owed > 0
					? sprintf(
						/* translators: %s: amount still owed. */
						__( '%s is still owed on this order. Mark it Picked Up anyway?', 'woocommerce-square-multi-store' ),
						wp_strip_all_tags( wc_price( $owed ) )
					)
					: '',
			);
		}

		// A failed Square sync can be tried again; an order that never reached Square can be sent.
		$sync_state = (string) $order->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true );

		if ( $admin && in_array( $sync_state, array( 'failed', 'blocked' ), true ) ) {
			$buttons[] = array(
				'do'      => 'retry',
				'label'   => __( 'Retry Sync', 'woocommerce-square-multi-store' ),
				'primary' => false,
				'confirm' => '',
			);
		} elseif ( $admin && self::needs_square( $order ) ) {
			// An order already past Preparing that never reached Square (for instance one moved on before the push was tied to the status).
			$buttons[] = array(
				'do'      => 'sync',
				'label'   => __( 'Send to Square', 'woocommerce-square-multi-store' ),
				'primary' => false,
				'confirm' => '',
			);
		}

		if ( in_array( $status, array( 'on-hold', 'pending', 'processing' ), true ) && $admin && ! $prepay ) {
			$paid      = WQMS_Catering_Payment::paid_total( $order );
			$buttons[] = array(
				'do'      => 'cancel',
				'label'   => __( 'Cancel', 'woocommerce-square-multi-store' ),
				'primary' => false,
				'confirm' => $paid > 0
					? sprintf(
						/* translators: %s: amount already paid. */
						__( 'Cancel this order? %s has already been paid and is not refunded automatically.', 'woocommerce-square-multi-store' ),
						wp_strip_all_tags( wc_price( $paid ) )
					)
					: __( 'Cancel this catering order?', 'woocommerce-square-multi-store' ),
			);
		}

		return $buttons;
	}

	/**
	 * Whether a catering order is Preparing or later, has a store, and is not in Square yet.
	 *
	 * @param WC_Order $order Catering order.
	 * @return bool
	 */
	private static function needs_square( WC_Order $order ) {
		return in_array( $order->get_status(), array( 'processing', WQMS_Order_Status::PREPARED, 'completed' ), true )
			&& '' !== (string) $order->get_meta( '_wqms_store_id', true )
			&& '' === (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true );
	}

	/* ---------------------------------------------------------------------
	 * The order screen
	 * ------------------------------------------------------------------ */

	/**
	 * The catering order being edited on this screen, if any.
	 *
	 * @return WC_Order|null
	 */
	public static function screen_order() {
		static $cache = false;

		if ( false !== $cache ) {
			return $cache;
		}

		$cache = null;

		if ( ! is_admin() || ! function_exists( 'get_current_screen' ) || ! function_exists( 'wc_get_order' ) ) {
			return $cache;
		}

		$screen = get_current_screen();

		if ( ! $screen ) {
			return $cache;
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

		if ( $order instanceof WC_Order && WQMS_Catering::is_catering_order( $order ) && current_user_can( 'edit_shop_order', $id ) ) {
			$cache = $order;
		}

		return $cache;
	}

	/**
	 * The Assign Store & Approve dialog. Its form is its own, outside the order form.
	 *
	 * @return void
	 */
	public static function render_modal() {
		$order = self::screen_order();

		if ( ! $order || ! in_array( 'approve', wp_list_pluck( self::buttons_for( $order ), 'do' ), true ) ) {
			return;
		}

		$total   = (float) $order->get_total();
		$fixed   = WQMS_Catering_Admin::is_fixed_deposit( $total );
		$deposit = $fixed ? WQMS_Catering_Admin::default_deposit( $total ) : (string) $order->get_meta( WQMS_Catering_Admin::META_DEPOSIT, true );

		if ( '' === $deposit ) {
			$deposit = WQMS_Catering_Admin::suggested_deposit( $total ); // The default from the plugin settings; the admin can change it.
		}
		$store   = (string) $order->get_meta( '_wqms_store_id', true );
		?>
		<dialog id="wqms-cat-approve" class="wqms-cs-dialog" aria-labelledby="wqms-cat-approve-title">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_APPROVE ); ?>" />
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
				<?php wp_nonce_field( self::nonce_name( 'approve', $order->get_id() ) ); ?>
				<div class="wqms-cs-dialog-head">
					<h2 id="wqms-cat-approve-title"><?php esc_html_e( 'Assign Store & Approve', 'woocommerce-square-multi-store' ); ?></h2>
					<button type="button" class="wqms-cs-dialog-x" data-wqms-close aria-label="<?php esc_attr_e( 'Close', 'woocommerce-square-multi-store' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
				</div>
				<div class="wqms-cs-dialog-field">
					<label for="wqms-cat-approve-store"><?php esc_html_e( 'Store', 'woocommerce-square-multi-store' ); ?> <span class="wqms-cs-req" aria-hidden="true">*</span></label>
					<div class="wqms-cs-select">
						<span class="dashicons dashicons-store" aria-hidden="true"></span>
						<select name="store" id="wqms-cat-approve-store" required>
							<option value=""><?php esc_html_e( '&mdash; Select a store &mdash;', 'woocommerce-square-multi-store' ); ?></option>
							<?php foreach ( WQMS_Store::get_stores() as $id => $row ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $store, (string) $id ); ?>><?php echo esc_html( $row['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="wqms-cs-dialog-field">
					<label for="wqms-cat-approve-deposit">
						<?php
						/* translators: %s: currency symbol. */
						echo esc_html( sprintf( __( 'Upfront deposit (%s)', 'woocommerce-square-multi-store' ), get_woocommerce_currency_symbol() ) );
						?>
						<span class="wqms-cs-req" aria-hidden="true">*</span>
					</label>
					<input type="text" class="wc_input_price" name="deposit" id="wqms-cat-approve-deposit" value="<?php echo esc_attr( wc_format_localized_price( $deposit ) ); ?>" <?php echo $fixed ? 'readonly="readonly"' : 'required'; ?> />
					<p class="wqms-cs-hint">
						<?php
						if ( $fixed ) {
							esc_html_e( 'This order is at or above the threshold, so the deposit is the fixed percentage and cannot be changed.', 'woocommerce-square-multi-store' );
						} else {
							esc_html_e( 'Filled in from the default deposit in the plugin settings; change it if needed. 0 means none: the order goes straight to Preparing, is sent to Square, and no invoice is sent.', 'woocommerce-square-multi-store' );
						}
						?>
					</p>
				</div>
				<div class="wqms-cs-dialog-foot">
					<button type="button" class="wqms-cs-btn wqms-cs-btn-outline" data-wqms-close><?php esc_html_e( 'Cancel', 'woocommerce-square-multi-store' ); ?></button>
					<button type="submit" class="wqms-cs-btn wqms-cs-btn-approve"><?php esc_html_e( 'Approve', 'woocommerce-square-multi-store' ); ?></button>
				</div>
			</form>
		</dialog>
		<script>
		( function () {
			var d = document.getElementById( 'wqms-cat-approve' ), o = document.getElementById( 'wqms-cat-open-approve' );
			if ( ! d || ! o || typeof d.showModal !== 'function' ) { return; }
			o.addEventListener( 'click', function () { d.showModal(); } );
			Array.prototype.forEach.call( d.querySelectorAll( '[data-wqms-close]' ), function ( b ) { b.addEventListener( 'click', function () { d.close(); } ); } );
			// A click on the dimmed area outside the box closes it too.
			d.addEventListener( 'click', function ( e ) { if ( e.target === d ) { d.close(); } } );
		}() );
		</script>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Doing it
	 * ------------------------------------------------------------------ */

	/**
	 * The nonce action for one button on one order.
	 *
	 * @param string $do       approve | ready | picked | cancel.
	 * @param int    $order_id Order ID.
	 * @return string
	 */
	public static function nonce_name( $do, $order_id ) {
		return 'wqms_cat_' . $do . '_' . (int) $order_id;
	}

	/**
	 * Make the status change a button asks for, after checking the user, the order and
	 * its status. Never trusts the page.
	 *
	 * @param string   $do    approve | ready | picked | cancel.
	 * @param WC_Order $order Order.
	 * @param array    $args  For approve: store, deposit.
	 * @return string An error message, or '' when it was done.
	 */
	public static function perform( $do, $order, array $args = array() ) {
		if ( ! $order instanceof WC_Order || ! WQMS_Catering::is_catering_order( $order ) ) {
			return __( 'That is not a catering order.', 'woocommerce-square-multi-store' );
		}

		WQMS_Debug_Log::write( 'button_clicked', sprintf( 'Workflow button "%s" pressed (status %s, args: store="%s" deposit="%s").', $do, $order->get_status(), isset( $args['store'] ) ? $args['store'] : '', isset( $args['deposit'] ) ? $args['deposit'] : '' ), $order );

		// Allowed only if the current user would be shown this button now.
		if ( ! in_array( $do, wp_list_pluck( self::buttons_for( $order ), 'do' ), true ) ) {
			WQMS_Debug_Log::write( 'button_refused', sprintf( 'Button "%s" refused: not available for status "%s" or for this user.', $do, $order->get_status() ), $order );

			return __( 'That action is not available for this order, or not for you.', 'woocommerce-square-multi-store' );
		}

		$by = wp_get_current_user();
		$by = $by && $by->exists() ? $by->display_name : __( 'someone', 'woocommerce-square-multi-store' );

		switch ( $do ) {
			case 'approve':
				return self::approve( $order, $args );

			case 'ready':
				$order->update_status( WQMS_Order_Status::PREPARED, sprintf( /* translators: %s: user. */ __( 'Marked ready for pickup by %s.', 'woocommerce-square-multi-store' ), $by ) . ' ' );

				return '';

			case 'picked':
				$owed = WQMS_Catering_Payment::remaining( $order );
				$note = sprintf( /* translators: %s: user. */ __( 'Marked picked up by %s.', 'woocommerce-square-multi-store' ), $by );

				if ( $owed > 0 ) {
					/* translators: %s: amount. */
					$note .= ' ' . sprintf( __( '%s was still owed.', 'woocommerce-square-multi-store' ), wp_strip_all_tags( wc_price( $owed ) ) );
				}

				$order->update_status( 'completed', $note . ' ' );

				return '';

			case 'sync':
				if ( ! WQMS_Order_Sync::is_enabled() ) {
					return __( 'Square order sync is switched off in the Square settings, so nothing was sent.', 'woocommerce-square-multi-store' );
				}

				$order->add_order_note( sprintf( /* translators: %s: user. */ __( 'Sending this order to Square, requested by %s.', 'woocommerce-square-multi-store' ), $by ) );
				// Sent now, in this request, so the button does not depend on the background runner.
				if ( ! WQMS_Order_Sync::push_now( $order->get_id() ) ) {
					return __( 'Square did not take the order straight away. It will be retried automatically; see the order notes and the Logs tab.', 'woocommerce-square-multi-store' );
				}

				return '';

			case 'retry':
				if ( ! WQMS_Order_Sync::is_enabled() ) {
					return __( 'Square order sync is switched off in the Square settings, so nothing was sent.', 'woocommerce-square-multi-store' );
				}

				$order->add_order_note( sprintf( /* translators: %s: user. */ __( 'Retrying the Square sync, requested by %s.', 'woocommerce-square-multi-store' ), $by ) );

				if ( '' !== (string) $order->get_meta( WQMS_Order_Sync::META_ORDER_ID, true ) ) {
					// Already in Square: bring its ticket up to date with what has been paid.
					$order->update_meta_data( WQMS_Order_Sync::META_SYNC_STATE, 'synced' );
					$order->delete_meta_data( WQMS_Order_Sync::META_SYNC_ERROR );
					$order->save_meta_data();
					WQMS_Order_Sync::queue_catering_update( $order );

					$fresh = wc_get_order( $order->get_id() );

					if ( $fresh && in_array( (string) $fresh->get_meta( WQMS_Order_Sync::META_SYNC_STATE, true ), array( 'failed', 'blocked' ), true ) ) {
						return __( 'Square did not take the update. See the order notes and the Logs tab.', 'woocommerce-square-multi-store' );
					}

					return '';
				}

				if ( ! WQMS_Order_Sync::push_now( $order->get_id() ) ) {
					return __( 'Square did not take the order straight away. It will be retried automatically; see the order notes and the Logs tab.', 'woocommerce-square-multi-store' );
				}

				return '';

			case 'cancel':
				$order->update_status( 'cancelled', sprintf( /* translators: %s: user. */ __( 'Catering order cancelled by %s.', 'woocommerce-square-multi-store' ), $by ) . ' ' );

				return '';
		}

		return __( 'Unknown action.', 'woocommerce-square-multi-store' );
	}

	/**
	 * Save the store and deposit, then start payment (or Preparing, for a deposit of 0).
	 *
	 * @param WC_Order $order Order.
	 * @param array    $args  store, deposit.
	 * @return string An error message, or ''.
	 */
	private static function approve( WC_Order $order, array $args ) {
		$store = isset( $args['store'] ) ? WQMS_Store::sanitize_store_id( (string) $args['store'] ) : '';

		if ( '' === $store || null === WQMS_Store::get_store( $store ) ) {
			WQMS_Debug_Log::write( 'approve_refused', 'No valid store chosen (got "' . $store . '").', $order );

			return __( 'Choose a store.', 'woocommerce-square-multi-store' );
		}

		$total = (float) $order->get_total();

		if ( WQMS_Catering_Admin::is_fixed_deposit( $total ) ) {
			// The rule sets it; anything posted is ignored.
			$order->delete_meta_data( WQMS_Catering_Admin::META_DEPOSIT );
		} else {
			$raw = isset( $args['deposit'] ) ? trim( (string) $args['deposit'] ) : '';

			if ( '' === $raw || ! preg_match( '/^[\d.,]+$/', $raw ) ) {
				return __( 'Enter the deposit as a number (0 for none).', 'woocommerce-square-multi-store' );
			}

			$amount = (float) wc_format_decimal( $raw, wc_get_price_decimals() );

			if ( $amount < 0 || $amount > $total + 0.0001 ) {
				return __( 'The deposit cannot be more than the order total.', 'woocommerce-square-multi-store' );
			}

			$order->update_meta_data( WQMS_Catering_Admin::META_DEPOSIT, wc_format_decimal( $amount, wc_get_price_decimals() ) );
		}

		$order->update_meta_data( '_wqms_store_id', $store );
		$order->save();

		if ( ! WQMS_Catering_Admin::start_payment( $order ) ) {
			WQMS_Debug_Log::write( 'approve_failed', 'start_payment() returned false; see the START_PAYMENT_* line just before this.', $order );

			return __( 'The order could not be approved. Check the store and deposit.', 'woocommerce-square-multi-store' );
		}

		return '';
	}

	/**
	 * admin-post: a one-click button.
	 *
	 * @return void
	 */
	public static function handle_action() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked just below.
		$do       = isset( $_POST['do'] ) && is_scalar( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		// phpcs:enable

		check_admin_referer( self::nonce_name( $do, $order_id ) );

		self::finish( $do, $order_id, array() );
	}

	/**
	 * admin-post: the Assign Store & Approve form.
	 *
	 * @return void
	 */
	public static function handle_approve() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked just below.
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$args     = array(
			'store'   => isset( $_POST['store'] ) && is_scalar( $_POST['store'] ) ? sanitize_text_field( wp_unslash( $_POST['store'] ) ) : '',
			'deposit' => isset( $_POST['deposit'] ) && is_scalar( $_POST['deposit'] ) ? sanitize_text_field( wp_unslash( $_POST['deposit'] ) ) : '',
		);
		// phpcs:enable

		check_admin_referer( self::nonce_name( 'approve', $order_id ) );

		self::finish( 'approve', $order_id, $args );
	}

	/**
	 * Do the action, tell the user what went wrong if anything, and go back to the order.
	 *
	 * @param string $do       Action.
	 * @param int    $order_id Order ID.
	 * @param array  $args     Action arguments.
	 * @return void
	 */
	private static function finish( $do, $order_id, array $args ) {
		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( ! $order || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_die( esc_html__( 'You are not allowed to change this order.', 'woocommerce-square-multi-store' ), '', array( 'response' => 403 ) );
		}

		$error = self::perform( $do, $order, $args );

		if ( '' !== $error ) {
			set_transient( 'wqms_cat_notice_' . get_current_user_id(), $error, 120 );
		}

		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}
}
