<?php
/**
 * Store-level order notifications.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends order notifications to the store that has to fulfil the order.
 *
 * Built on WooCommerce's own mailer rather than a separate mail system: the
 * New Order email simply gains the store's recipients, and the two events
 * WooCommerce has no admin email for — a later status change, and a refund —
 * are sent through the same mailer so they inherit its styling and settings.
 *
 * A store owner only ever hears about their own store. Nothing here notifies
 * the customer; WooCommerce's customer emails are untouched.
 */
class WQMS_Notifications {

	/** User meta holding an administrator's chosen store subscriptions. */
	const USER_META = '_wqms_notify_stores';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Add the store's recipients to WooCommerce's own admin emails.
		foreach ( array( 'new_order', 'cancelled_order', 'failed_order' ) as $email ) {
			add_filter( 'woocommerce_email_recipient_' . $email, array( __CLASS__, 'filter_admin_recipient' ), 10, 2 );
		}

		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'handle_status_change' ), 10, 4 );
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'handle_refund' ), 10, 2 );

		// Administrators choose which stores they hear about.
		add_action( 'show_user_profile', array( __CLASS__, 'render_user_field' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_user_field' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user_field' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user_field' ) );
	}

	/**
	 * Whether a notification type is switched on.
	 *
	 * @param string $type One of new_order, status_change, refund.
	 * @return bool
	 */
	public static function is_enabled( $type ) {
		return 'no' !== WQMS::get_setting( 'notify_' . $type, 'yes' );
	}

	/* ---------------------------------------------------------------------
	 * Recipients
	 * ------------------------------------------------------------------ */

	/**
	 * Email addresses that should hear about a store's orders.
	 *
	 * @param string $store_id Internal store ID.
	 * @return array Unique email addresses.
	 */
	public static function get_recipients( $store_id ) {
		$store_id = WQMS_Store::sanitize_store_id( $store_id );
		$store    = '' === $store_id ? null : WQMS_Store::get_store( $store_id );

		if ( ! $store ) {
			return array();
		}

		$recipients = array();

		// The store's own notification address, when one is configured.
		if ( '' !== $store['email'] && is_email( $store['email'] ) ) {
			$recipients[] = $store['email'];
		}

		// Every store owner assigned to this store.
		foreach ( get_users( array( 'role' => WQMS_Roles::ROLE ) ) as $user ) {
			if ( WQMS_Roles::get_assigned_store( $user->ID ) === $store_id && is_email( $user->user_email ) ) {
				$recipients[] = $user->user_email;
			}
		}

		// Administrators who asked to hear about this store.
		foreach ( get_users( array( 'role' => 'administrator' ) ) as $user ) {
			if ( self::user_subscribes_to( $user->ID, $store_id ) && is_email( $user->user_email ) ) {
				$recipients[] = $user->user_email;
			}
		}

		/**
		 * Filter the recipients for a store's order notifications.
		 *
		 * @param array  $recipients Email addresses.
		 * @param string $store_id   Internal store ID.
		 */
		$recipients = (array) apply_filters( 'wqms_notification_recipients', $recipients, $store_id );

		return array_values( array_unique( array_filter( $recipients, 'is_email' ) ) );
	}

	/**
	 * Whether an administrator has opted into a store's notifications.
	 *
	 * Opting in is explicit: an administrator already receives WooCommerce's own
	 * admin emails, so subscribing everyone by default would simply duplicate
	 * them.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $store_id Internal store ID.
	 * @return bool
	 */
	public static function user_subscribes_to( $user_id, $store_id ) {
		$stores = get_user_meta( (int) $user_id, self::USER_META, true );

		return is_array( $stores ) && in_array( (string) $store_id, $stores, true );
	}

	/**
	 * Add the store's recipients to a WooCommerce admin email.
	 *
	 * @param string   $recipient Current recipients, comma separated.
	 * @param WC_Order $order     Order the email concerns.
	 * @return string
	 */
	public static function filter_admin_recipient( $recipient, $order = null ) {
		if ( ! $order instanceof WC_Order || ! self::is_enabled( 'new_order' ) ) {
			return $recipient;
		}

		$store_id = (string) $order->get_meta( '_wqms_store_id', true );

		if ( '' === $store_id ) {
			return $recipient;
		}

		$extra = self::get_recipients( $store_id );

		if ( empty( $extra ) ) {
			return $recipient;
		}

		$existing = array_filter( array_map( 'trim', explode( ',', (string) $recipient ) ) );

		return implode( ',', array_unique( array_merge( $existing, $extra ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Events WooCommerce has no admin email for
	 * ------------------------------------------------------------------ */

	/**
	 * Notify the store when an order's status changes.
	 *
	 * The first transition is skipped: WooCommerce's New Order email already
	 * covers an order being placed, and sending both would mean two emails for
	 * one event.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Previous status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order object.
	 * @return void
	 */
	public static function handle_status_change( $order_id, $from, $to, $order = null ) {
		if ( ! self::is_enabled( 'status_change' ) ) {
			return;
		}

		if ( in_array( $from, array( '', 'pending', 'checkout-draft', 'auto-draft' ), true ) ) {
			return;
		}

		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// A catering order tells its store through its own email when it is confirmed.
		if ( 'pending' === $to && WQMS_Catering::is_catering_order( $order ) ) {
			return;
		}

		self::send(
			$order,
			sprintf(
				/* translators: 1: order number, 2: new status. */
				__( 'Order %1$s is now %2$s', 'woocommerce-square-multi-store' ),
				$order->get_order_number(),
				wc_get_order_status_name( $to )
			),
			sprintf(
				/* translators: 1: order number, 2: previous status, 3: new status. */
				__( 'Order %1$s has changed from %2$s to %3$s.', 'woocommerce-square-multi-store' ),
				$order->get_order_number(),
				wc_get_order_status_name( $from ),
				wc_get_order_status_name( $to )
			)
		);
	}

	/**
	 * Notify the store when an order is refunded.
	 *
	 * @param int $order_id  Order ID.
	 * @param int $refund_id Refund ID.
	 * @return void
	 */
	public static function handle_refund( $order_id, $refund_id ) {
		if ( ! self::is_enabled( 'refund' ) ) {
			return;
		}

		$order  = wc_get_order( $order_id );
		$refund = wc_get_order( $refund_id );

		if ( ! $order || ! $refund ) {
			return;
		}

		$amount = wc_price( abs( (float) $refund->get_amount() ), array( 'currency' => $order->get_currency() ) );

		self::send(
			$order,
			sprintf(
				/* translators: %s: order number. */
				__( 'Order %s has been refunded', 'woocommerce-square-multi-store' ),
				$order->get_order_number()
			),
			sprintf(
				/* translators: 1: refund amount, 2: order number. */
				__( '%1$s has been refunded on order %2$s.', 'woocommerce-square-multi-store' ),
				wp_strip_all_tags( $amount ),
				$order->get_order_number()
			)
		);
	}

	/**
	 * Send a notification to the store responsible for an order.
	 *
	 * @param WC_Order $order   Order concerned.
	 * @param string   $subject Email subject.
	 * @param string   $intro   Opening line.
	 * @return bool Whether anything was sent.
	 */
	private static function send( WC_Order $order, $subject, $intro ) {
		$store_id = (string) $order->get_meta( '_wqms_store_id', true );

		if ( '' === $store_id ) {
			return false;
		}

		$recipients = self::get_recipients( $store_id );

		if ( empty( $recipients ) || ! function_exists( 'WC' ) || ! WC()->mailer() ) {
			return false;
		}

		$store = WQMS_Store::get_store( $store_id );
		$name  = $store ? $store['name'] : $store_id;

		$body  = '<p>' . esc_html( $intro ) . '</p>';
		$body .= '<p>' . sprintf(
			/* translators: %s: store name. */
			esc_html__( 'Pickup store: %s', 'woocommerce-square-multi-store' ),
			esc_html( $name )
		) . '</p>';
		$body .= '<p>' . sprintf(
			/* translators: %s: customer name. */
			esc_html__( 'Customer: %s', 'woocommerce-square-multi-store' ),
			esc_html( trim( $order->get_formatted_billing_full_name() ) )
		) . '</p>';
		$body .= '<p>' . sprintf(
			/* translators: %s: order total. */
			esc_html__( 'Order total: %s', 'woocommerce-square-multi-store' ),
			wp_strip_all_tags( $order->get_formatted_order_total() )
		) . '</p>';
		$body .= '<p><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'View the order', 'woocommerce-square-multi-store' ) . '</a></p>';

		$mailer  = WC()->mailer();
		$content = $mailer->wrap_message( $subject, $body );

		$sent = $mailer->send(
			implode( ',', $recipients ),
			$subject,
			$content,
			"Content-Type: text/html\r\n"
		);

		WQMS::log(
			sprintf(
				'Store notification for order %d (%s) sent to %d recipient(s): %s',
				$order->get_id(),
				$store_id,
				count( $recipients ),
				$sent ? 'accepted' : 'not accepted by the mailer'
			),
			$sent ? 'info' : 'warning'
		);

		return (bool) $sent;
	}

	/* ---------------------------------------------------------------------
	 * Administrator subscriptions
	 * ------------------------------------------------------------------ */

	/**
	 * Render the store subscription field on an administrator's profile.
	 *
	 * @param WP_User $user User being edited.
	 * @return void
	 */
	public static function render_user_field( $user ) {
		if ( ! user_can( $user->ID, 'manage_woocommerce' ) || in_array( WQMS_Roles::ROLE, (array) $user->roles, true ) ) {
			return;
		}

		$stores = WQMS_Store::get_stores();

		if ( empty( $stores ) ) {
			return;
		}

		$subscribed = get_user_meta( $user->ID, self::USER_META, true );
		$subscribed = is_array( $subscribed ) ? $subscribed : array();
		?>
		<h2><?php esc_html_e( 'Pickup store notifications', 'woocommerce-square-multi-store' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Receive notifications for', 'woocommerce-square-multi-store' ); ?></th>
				<td>
					<?php wp_nonce_field( 'wqms_save_notify_stores', 'wqms_notify_stores_nonce' ); ?>
					<?php foreach ( $stores as $store_id => $store ) : ?>
						<label style="display:block;margin-bottom:4px">
							<input type="checkbox" name="wqms_notify_stores[]" value="<?php echo esc_attr( $store_id ); ?>"
								<?php checked( in_array( (string) $store_id, $subscribed, true ) ); ?> />
							<?php echo esc_html( $store['name'] ); ?>
						</label>
					<?php endforeach; ?>
					<p class="description">
						<?php esc_html_e( 'These are in addition to WooCommerce\'s own admin emails, which are unaffected. Leave all unticked to receive only those.', 'woocommerce-square-multi-store' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the store subscriptions.
	 *
	 * @param int $user_id User being saved.
	 * @return void
	 */
	public static function save_user_field( $user_id ) {
		if ( ! isset( $_POST['wqms_notify_stores_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wqms_notify_stores_nonce'] ) ), 'wqms_save_notify_stores' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
		$submitted = isset( $_POST['wqms_notify_stores'] ) ? (array) wp_unslash( $_POST['wqms_notify_stores'] ) : array();
		$stores    = WQMS_Store::get_stores();
		$clean     = array();

		foreach ( $submitted as $store_id ) {
			$store_id = WQMS_Store::sanitize_store_id( $store_id );

			if ( '' !== $store_id && isset( $stores[ $store_id ] ) ) {
				$clean[] = $store_id;
			}
		}

		if ( empty( $clean ) ) {
			delete_user_meta( $user_id, self::USER_META );
		} else {
			update_user_meta( $user_id, self::USER_META, array_values( array_unique( $clean ) ) );
		}
	}
}
