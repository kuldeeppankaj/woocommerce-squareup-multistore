<?php
/**
 * Customer order emails: what each one carries.
 *
 * - Order confirmation ("processing"): the order table, with Subtotal, GST and Total rows.
 * - Order picked up ("completed"): a thank-you only. The "ready for pickup" email is the
 *   plugin's own template (templates/emails/customer-prepared-order.php).
 *
 * The invoice or order summary is sent once, with the confirmation.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email template overrides and the GST rows.
 */
class WQMS_Email_Templates {

	/**
	 * Whether the order table being built belongs to the customer's confirmation email.
	 *
	 * @var bool
	 */
	private static $in_confirmation = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'locate_template' ), 10, 3 );

		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'start_confirmation' ), 1, 4 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'end_confirmation' ), 99, 4 );
		add_filter( 'woocommerce_get_order_item_totals', array( __CLASS__, 'filter_totals' ), 20, 3 );
	}

	/**
	 * Use the plugin's "picked up" email in place of WooCommerce's, unless the theme has its own.
	 *
	 * @param string $template      Template path found.
	 * @param string $template_name Template name.
	 * @param string $template_path Template path inside a theme.
	 * @return string
	 */
	public static function locate_template( $template, $template_name, $template_path = '' ) {
		unset( $template_path );

		if ( ! in_array( $template_name, array( 'emails/customer-completed-order.php', 'emails/plain/customer-completed-order.php' ), true ) ) {
			return $template;
		}

		// A copy in the theme wins: only WooCommerce's own file is replaced.
		$core = wp_normalize_path( trailingslashit( WC()->plugin_path() ) . 'templates/' );

		if ( 0 !== strpos( wp_normalize_path( (string) $template ), $core ) ) {
			return $template;
		}

		$own = WQMS_PLUGIN_DIR . 'templates/' . $template_name;

		return file_exists( $own ) ? $own : $template;
	}

	/**
	 * The order table of the customer's confirmation email is about to be built.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether the email is for the store.
	 * @param bool     $plain_text    Whether the email is plain text.
	 * @param WC_Email $email         Email.
	 * @return void
	 */
	public static function start_confirmation( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		unset( $order, $plain_text );

		self::$in_confirmation = ! $sent_to_admin && is_object( $email ) && 'customer_processing_order' === $email->id;
	}

	/**
	 * The order table has been built.
	 *
	 * @return void
	 */
	public static function end_confirmation() {
		self::$in_confirmation = false;
	}

	/**
	 * Subtotal, then GST on its own row, then Total.
	 *
	 * WooCommerce folds the tax into the total ("includes GST") when prices are shown with tax.
	 * In the confirmation email that becomes three plain rows. When prices are shown without
	 * tax WooCommerce already lists the tax separately, so nothing is changed.
	 *
	 * @param array    $rows        Total rows.
	 * @param WC_Order $order       Order.
	 * @param string   $tax_display Tax display setting ('incl' or 'excl').
	 * @return array
	 */
	public static function filter_totals( $rows, $order, $tax_display = '' ) {
		if ( ! self::$in_confirmation || ! $order instanceof WC_Order || 'incl' !== $tax_display ) {
			return $rows;
		}

		$tax = (float) $order->get_total_tax();

		if ( $tax <= 0 || ! isset( $rows['cart_subtotal'], $rows['order_total'] ) ) {
			return $rows;
		}

		$currency  = array( 'currency' => $order->get_currency() );
		$tax_rows  = array_values( $order->get_tax_totals() );
		$tax_label = 1 === count( $tax_rows ) ? $tax_rows[0]->label : __( 'GST', 'woocommerce-square-multi-store' );
		$out       = array();

		foreach ( $rows as $key => $row ) {
			if ( 'cart_subtotal' === $key ) {
				// Item prices without GST; the GST row follows.
				$row['value'] = wc_price( (float) $order->get_subtotal(), $currency );
			}

			if ( 'order_total' === $key ) {
				$row['value'] = preg_replace( '/\s*<small class="includes_tax">.*?<\/small>/s', '', (string) $row['value'] );
			}

			$out[ $key ] = $row;

			if ( 'cart_subtotal' === $key ) {
				$out['wqms_gst'] = array(
					'label' => $tax_label . ':',
					'value' => wc_price( $tax, $currency ),
				);
			}
		}

		return $out;
	}
}
