<?php
/**
 * The catering invoice as a PDF.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Makes the invoice PDF on request and serves it to two kinds of reader.
 *
 * - The customer, from the link in the approval email. The link carries the order's own key, so a
 *   guest can open it without logging in, and nobody can open another order's invoice.
 * - An administrator or store owner, from the Catering box on the order screen. That path checks the
 *   user's right to edit the order and needs no key.
 *
 * Nothing is stored. The PDF is built from the order each time, so it always shows the current
 * payment status and remaining balance, and there is no file on disk to protect.
 */
class WQMS_Catering_Invoice {

	/** admin-post action name. */
	const ACTION = 'wqms_catering_invoice';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_download' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle_download' ) );
	}

	/**
	 * Whether an order has an invoice: a catering order that has been approved.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_available( WC_Order $order ) {
		return WQMS_Catering::is_catering_order( $order )
			&& '' !== (string) $order->get_meta( WQMS_Catering_Admin::META_APPROVED_AT, true );
	}

	/**
	 * The download link for an order.
	 *
	 * The same link works for the customer (the key proves it is theirs) and for a logged-in admin.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function url( WC_Order $order ) {
		return add_query_arg(
			array(
				'action' => self::ACTION,
				'order'  => $order->get_id(),
				'key'    => $order->get_order_key(),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * The file name the PDF is saved as.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function filename( WC_Order $order ) {
		$data = WQMS_Catering_Emails::invoice_data( $order );

		return sanitize_file_name( 'invoice-' . $data['invoice_no'] . '.pdf' );
	}

	/**
	 * Answer a download request.
	 *
	 * @return void
	 */
	public static function handle_download() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The order key is the credential; see below.
		$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		$key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$order = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof WC_Order || ! self::is_available( $order ) || ! self::may_download( $order, $key ) ) {
			// One answer for "no such order", "not approved" and "wrong key", so a link cannot be used to probe orders.
			wp_die( esc_html__( 'This invoice is not available.', 'woocommerce-square-multi-store' ), '', array( 'response' => 404 ) );
		}

		try {
			$pdf = self::generate( $order );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Catering invoice PDF failed for order ' . $order->get_id() . ': ' . $e->getMessage(), array( 'source' => 'wqms-catering' ) );
			wp_die( esc_html__( 'The invoice could not be created. Please try again, or contact the store.', 'woocommerce-square-multi-store' ), '', array( 'response' => 500 ) );
		}

		nocache_headers();

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . self::filename( $order ) . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		header( 'X-Robots-Tag: noindex, nofollow' );

		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary PDF.
		exit;
	}

	/**
	 * Whether the current request may download this order's invoice.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $key   Key from the link.
	 * @return bool
	 */
	private static function may_download( WC_Order $order, $key ) {
		if ( '' !== $key && hash_equals( (string) $order->get_order_key(), $key ) ) {
			return true;
		}

		// Staff: whoever may edit this order. A store owner is confined to their own store's orders by the plugin.
		return is_user_logged_in() && current_user_can( 'edit_shop_order', $order->get_id() );
	}

	/**
	 * Build the PDF.
	 *
	 * @param WC_Order $order Order.
	 * @return string PDF bytes.
	 * @throws RuntimeException When the PDF library is missing.
	 */
	public static function generate( WC_Order $order ) {
		$autoload = WQMS_PLUGIN_DIR . 'lib/dompdf/vendor/autoload.php';

		if ( ! file_exists( $autoload ) ) {
			throw new RuntimeException( 'The PDF library is missing.' );
		}

		require_once $autoload;

		$data = WQMS_Catering_Emails::invoice_data( $order );
		$data = array_merge( $data, array( 'logo_src' => self::logo_data_uri() ) );

		ob_start();
		include WQMS_PLUGIN_DIR . 'templates/invoice/catering-invoice-pdf.php';
		$html = (string) ob_get_clean();

		$work = trailingslashit( get_temp_dir() ) . 'wqms-dompdf';

		if ( ! is_dir( $work ) ) {
			wp_mkdir_p( $work );
		}

		$options = new \Dompdf\Options();
		$options->set( 'isRemoteEnabled', false );
		$options->set( 'isPhpEnabled', false );
		$options->set( 'chroot', array( WQMS_PLUGIN_DIR ) );
		$options->set( 'fontDir', $work );
		$options->set( 'fontCache', $work );
		$options->set( 'tempDir', $work );
		$options->set( 'defaultFont', 'DejaVu Sans' );

		$dompdf = new \Dompdf\Dompdf( $options );
		$dompdf->loadHtml( $html, 'UTF-8' );
		$dompdf->setPaper( 'A4', 'portrait' );
		$dompdf->render();

		return (string) $dompdf->output();
	}

	/**
	 * The site logo, embedded in the PDF, so no web request is made when rendering.
	 *
	 * @return string Data URI, or an empty string when there is no usable logo.
	 */
	private static function logo_data_uri() {
		$id = (int) get_theme_mod( 'custom_logo' );

		if ( ! $id ) {
			return '';
		}

		$file = get_attached_file( $id );
		$type = $file ? wp_check_filetype( $file ) : array( 'type' => '' );

		// SVG and anything else the PDF library cannot draw is skipped; the site name is printed instead.
		if ( ! $file || ! is_readable( $file ) || ! in_array( $type['type'], array( 'image/png', 'image/jpeg' ), true ) ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		$bytes = file_get_contents( $file );

		return false === $bytes ? '' : 'data:' . $type['type'] . ';base64,' . base64_encode( $bytes );
	}
}
