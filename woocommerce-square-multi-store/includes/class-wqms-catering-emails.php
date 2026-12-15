<?php
/**
 * Catering requests: the email suite.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the catering emails and builds the data the invoice shows.
 *
 * Emails here are normal WooCommerce emails, so each can be switched off, and
 * its subject and heading edited, under WooCommerce > Settings > Emails.
 *
 * - Acknowledgement (customer, plain text): sent when the request is submitted.
 * - New request (admin, minimal HTML): sent when the request is submitted.
 * - Invoice and payment request (customer, branded HTML): sent once, when the
 *   order moves to Pending Payment with a store and a deposit. It carries "Pay Now"
 *   and "Pay at Store". Off until you switch it on, once payments are tested.
 * - Order confirmed (store owner, minimal HTML): Email 3.1, sent when the customer
 *   pays the deposit online or confirms they will pay at the store.
 * - Pay Remaining (customer, off by default): sent when the order is Prepared and a
 *   balance is still owed.
 *
 * The sync failure email comes with the Square step.
 */
class WQMS_Catering_Emails {

	/** Order meta: when the invoice email was sent (timestamp). Stops a second send. */
	const META_INVOICE_SENT = '_wqms_catering_invoice_sent';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_emails' ) );

		add_action( 'wqms_catering_request_created', array( __CLASS__, 'send_request_emails' ) );
		add_action( 'wqms_catering_approved', array( __CLASS__, 'send_invoice' ) );
	}

	/**
	 * Add the emails to WooCommerce's list.
	 *
	 * @param array $emails Email objects by class name.
	 * @return array
	 */
	public static function register_emails( $emails ) {
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-ack.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-admin.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-invoice.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-store.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-balance.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-prepay-reminder.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-prepay-confirmed.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-prepay-paid.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-prepay-cancelled.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-prepay-admin.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-pickup-reminder.php';
		require_once WQMS_PLUGIN_DIR . 'includes/emails/class-wqms-email-catering-unpaid-pickup.php';

		$emails['WQMS_Email_Catering_Ack']     = new WQMS_Email_Catering_Ack();
		$emails['WQMS_Email_Catering_Admin']   = new WQMS_Email_Catering_Admin();
		$emails['WQMS_Email_Catering_Invoice'] = new WQMS_Email_Catering_Invoice();
		$emails['WQMS_Email_Catering_Store']   = new WQMS_Email_Catering_Store();
		$emails['WQMS_Email_Catering_Balance'] = new WQMS_Email_Catering_Balance();
		$emails['WQMS_Email_Catering_Prepay_Reminder'] = new WQMS_Email_Catering_Prepay_Reminder();
		$emails['WQMS_Email_Catering_Prepay_Confirmed'] = new WQMS_Email_Catering_Prepay_Confirmed();
		$emails['WQMS_Email_Catering_Prepay_Paid'] = new WQMS_Email_Catering_Prepay_Paid();
		$emails['WQMS_Email_Catering_Prepay_Cancelled'] = new WQMS_Email_Catering_Prepay_Cancelled();
		$emails['WQMS_Email_Catering_Prepay_Admin'] = new WQMS_Email_Catering_Prepay_Admin();
		$emails['WQMS_Email_Catering_Pickup_Reminder'] = new WQMS_Email_Catering_Pickup_Reminder();
		$emails['WQMS_Email_Catering_Unpaid_Pickup'] = new WQMS_Email_Catering_Unpaid_Pickup();

		return $emails;
	}

	/**
	 * One of the catering emails, or null if WooCommerce has not loaded it.
	 *
	 * @param string $class Email class name.
	 * @return WC_Email|null
	 */
	private static function email( $class ) {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->mailer() ) {
			return null;
		}

		$emails = WC()->mailer()->get_emails();

		return isset( $emails[ $class ] ) ? $emails[ $class ] : null;
	}

	/**
	 * Send the acknowledgement and the admin alert for a new request.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_request_emails( $order ) {
		/**
		 * Filter whether the request acknowledgement and admin alert are sent now.
		 *
		 * @param bool     $send  True by default.
		 * @param WC_Order $order Order.
		 */
		if ( ! apply_filters( 'wqms_catering_send_request_emails', true, $order ) ) {
			return;
		}

		try {
			foreach ( array( 'WQMS_Email_Catering_Ack', 'WQMS_Email_Catering_Admin' ) as $class ) {
				$email = self::email( $class );

				if ( $email ) {
					$email->trigger( $order->get_id(), $order );
				}
			}
		} catch ( Throwable $e ) {
			// A mail problem must never lose the request itself.
			wc_get_logger()->error( 'Catering request emails failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Send the invoice for an approved order.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_invoice( $order ) {
		/**
		 * Filter whether the invoice email is sent when the order is approved.
		 *
		 * @param bool     $send  True by default.
		 * @param WC_Order $order Order.
		 */
		if ( ! apply_filters( 'wqms_catering_send_invoice', true, $order ) ) {
			return;
		}

		try {
			$email = self::email( 'WQMS_Email_Catering_Invoice' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering invoice email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Email 3.1: tell the store a catering order is confirmed. Sent once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_store_email( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Store' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering store email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Tell the store and the admin a catering order was picked up in Square while its balance is unpaid.
	 * The caller sends it once per order.
	 *
	 * @param WC_Order $order Order.
	 * @return bool Whether it was sent.
	 */
	public static function send_unpaid_pickup( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Unpaid_Pickup' );

			return $email ? (bool) $email->trigger( $order->get_id(), $order ) : false;
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering unpaid pickup email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );

			return false;
		}
	}

	/**
	 * Tell a customer their prepay catering order is confirmed and where it stands. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_prepay_confirmed( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Prepay_Confirmed' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering order confirmed email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Tell a customer their unpaid prepay catering request was cancelled. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_prepay_cancelled( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Prepay_Cancelled' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering request cancelled email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Tell the admin a prepay catering order has been paid upfront and confirmed. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_prepay_admin( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Prepay_Admin' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering admin paid email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Tell a customer their prepay catering order is now paid in full. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_prepay_paid( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Prepay_Paid' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering paid in full email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Remind a customer that their prepay catering order is waiting for its upfront payment. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_prepay_reminder( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Prepay_Reminder' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering payment reminder email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/**
	 * Remind a customer that their pickup is coming up. Once per order.
	 *
	 * @param WC_Order $order Order.
	 * @return bool Whether the email was sent.
	 */
	public static function send_pickup_reminder( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Pickup_Reminder' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );

				return '' !== (string) wc_get_order( $order->get_id() )->get_meta( WQMS_Catering_Pickup::META_REMINDER_SENT, true );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering pickup reminder email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}

		return false;
	}

	/**
	 * Ask the customer to pay what is left, now that the order is Prepared. Once.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function send_balance_email( $order ) {
		try {
			$email = self::email( 'WQMS_Email_Catering_Balance' );

			if ( $email ) {
				$email->trigger( $order->get_id(), $order );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering balance email failed: ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Invoice data
	 * ------------------------------------------------------------------ */

	/**
	 * The ABN for a store, falling back to the site-wide one.
	 *
	 * @param array|null $store Store record.
	 * @return string
	 */
	public static function get_abn( $store ) {
		$abn = is_array( $store ) && isset( $store['abn'] ) ? trim( (string) $store['abn'] ) : '';

		if ( '' === $abn ) {
			$abn = trim( (string) WQMS::get_setting( WQMS_Catering::SETTING_ABN, '' ) );
		}

		return $abn;
	}

	/**
	 * The logo from the Customizer, as a URL.
	 *
	 * @return string Empty when the site has no logo.
	 */
	public static function get_logo_url() {
		$id = (int) get_theme_mod( 'custom_logo' );

		if ( ! $id ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $id, 'full' );

		return $url ? $url : '';
	}

	/**
	 * Where the "View Order Details" button goes.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function view_url( WC_Order $order ) {
		return (string) apply_filters( 'wqms_catering_view_url', $order->get_checkout_order_received_url(), $order );
	}

	/**
	 * Where "Pay Now" goes: the standard order-pay link of the catering order, which charges the amount due.
	 *
	 * @param WC_Order $order Order.
	 * @return string Empty when there is no deposit to pay.
	 */
	public static function deposit_url( WC_Order $order ) {
		return (string) apply_filters( 'wqms_catering_deposit_url', WQMS_Catering_Payment::pay_now_url( $order ), $order );
	}

	/**
	 * Where the order stands on payment, in words for the customer.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function payment_status( WC_Order $order ) {
		$paid  = WQMS_Catering_Payment::paid_total( $order );
		$total = (float) $order->get_total();

		if ( $total > 0 && $paid >= $total ) {
			return __( 'Paid in full', 'woocommerce-square-multi-store' );
		}

		if ( $paid > 0 ) {
			return __( 'Upfront payment received', 'woocommerce-square-multi-store' );
		}

		if ( 'store' === (string) $order->get_meta( WQMS_Catering_Payment::META_VIA, true ) ) {
			return __( 'To be paid at the store', 'woocommerce-square-multi-store' );
		}

		return __( 'Awaiting upfront payment', 'woocommerce-square-multi-store' );
	}

	/**
	 * How the order is being paid, in words for the customer.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function payment_method( WC_Order $order ) {
		switch ( (string) $order->get_meta( WQMS_Catering_Payment::META_VIA, true ) ) {
			case 'deposit':
				return __( 'Online (card)', 'woocommerce-square-multi-store' );
			case 'store':
				return __( 'Pay at store', 'woocommerce-square-multi-store' );
			case 'recorded':
				return __( 'Paid at the store', 'woocommerce-square-multi-store' );
			case 'waived':
				return __( 'No upfront payment required', 'woocommerce-square-multi-store' );
			default:
				return __( 'Not yet chosen', 'woocommerce-square-multi-store' );
		}
	}

	/**
	 * Everything the invoice template shows.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public static function invoice_data( WC_Order $order ) {
		$total    = (float) $order->get_total();
		$tax      = (float) $order->get_total_tax();
		$subtotal = $total - $tax;
		$deposit  = WQMS_Catering_Admin::get_deposit( $order );
		$deposit  = '' === $deposit ? 0.0 : (float) $deposit;
		$store_id = (string) $order->get_meta( '_wqms_store_id', true );
		$store    = '' !== $store_id ? WQMS_Store::get_store( $store_id ) : null;

		$address = array();

		if ( is_array( $store ) ) {
			$address = array_filter(
				array(
					WQMS_Store::get_formatted_address( $store ),
					'' !== (string) $store['country'] && function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_countries()[ $store['country'] ] ?? '' : '',
				)
			);
		}

		$labels = array_map(
			static function ( $row ) {
				return $row->label;
			},
			array_values( $order->get_tax_totals() )
		);

		$gst_label = $labels ? $labels[0] : __( 'GST', 'woocommerce-square-multi-store' );
		$gst_rate  = $subtotal > 0 && $tax > 0 ? round( $tax / $subtotal * 100 ) : 0;

		$items = array();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			$qty     = (int) $item->get_quantity();
			$line    = (float) $item->get_total() + (float) $item->get_total_tax();
			$line_ex = (float) $item->get_total(); // Ex GST: these add up to the subtotal.

			$thumb = '';

			if ( $product && $product->get_image_id() ) {
				$url   = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
				$thumb = $url ? $url : '';
			}

			$items[] = array(
				'name'  => wp_strip_all_tags( $item->get_name() ),
				'thumb' => $thumb,
				'meta'  => wp_strip_all_tags( wc_display_item_meta( $item, array( 'echo' => false, 'before' => '', 'after' => '', 'separator' => ', ', 'label_before' => '', 'label_after' => ': ' ) ) ),
				'qty'   => $qty,
				'unit'  => $qty > 0 ? $line / $qty : $line,
				'line'  => $line,
				'unit_ex' => $qty > 0 ? $line_ex / $qty : $line_ex,
				'line_ex' => $line_ex,
			);
		}

		return array(
			'invoice_no' => '' !== (string) $order->get_meta( WQMS_Catering::META_REF, true ) ? (string) $order->get_meta( WQMS_Catering::META_REF, true ) : 'INV-' . $order->get_order_number(),
			'pdf_url'    => WQMS_Catering_Invoice::url( $order ),
			'payment_status' => self::payment_status( $order ),
			'payment_method' => self::payment_method( $order ),
			'logo'       => self::get_logo_url(),
			'site'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'number'     => $order->get_order_number(),
			'reference'  => (string) $order->get_meta( WQMS_Catering::META_REF, true ),
			'date'       => $order->get_date_created() ? wc_format_datetime( $order->get_date_created(), 'j F Y' ) : '',
			'time'       => $order->get_date_created() ? wc_format_datetime( $order->get_date_created(), get_option( 'time_format' ) ) : '',
			'pickup'     => class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::label( $order ) : '',
			'pickup_tz'  => class_exists( 'WQMS_Catering_Pickup' ) ? WQMS_Catering_Pickup::order_timezone_label( $order ) : '',
			'view_url'   => self::view_url( $order ),
			'pay_url'    => self::deposit_url( $order ),
			'store_url'  => self::view_url( $order ),
			'via'        => (string) $order->get_meta( WQMS_Catering_Payment::META_VIA, true ),
			'total'      => $total,
			'subtotal'   => $subtotal,
			'tax'        => $tax,
			'gst_label'  => $gst_label,
			'gst_rate'   => $gst_rate,
			'deposit'    => $deposit,
			'remaining'  => max( 0.0, $total - $deposit ),
			'paid'       => WQMS_Catering_Payment::paid_total( $order ),
			'owed'       => WQMS_Catering_Payment::remaining( $order ),
			'due_now'    => WQMS_Catering_Payment::amount_due( $order ),
			'percent'    => $total > 0 ? round( $deposit / $total * 100 ) : 0,
			'store'      => array(
				'name'    => is_array( $store ) ? $store['name'] : '',
				'address' => implode( ', ', $address ),
				'phone'   => is_array( $store ) ? (string) $store['phone'] : '',
				'email'   => is_array( $store ) ? (string) $store['email'] : '',
				'abn'     => self::get_abn( $store ),
			),
			'billing'    => array(
				'name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'address' => trim( wp_strip_all_tags( WC()->countries->get_formatted_address( array_merge( $order->get_address( 'billing' ), array( 'first_name' => '', 'last_name' => '', 'company' => '' ) ), ', ' ) ) ), // The name is shown on its own line.
				'email'   => $order->get_billing_email(),
				'phone'   => $order->get_billing_phone(),
			),
			'items'      => $items,
		);
	}

	/**
	 * A price as plain text.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}
}
