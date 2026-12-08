<?php
/**
 * WooCommerce Blocks checkout integration.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Registers the Square Multi-Store payment method with the Blocks checkout.
 *
 * The block only collects the Square payment token; it delegates the actual
 * payment to WQMS_Gateway::process_payment(), which is also what the classic
 * checkout uses.
 */
final class WQMS_Blocks_Support extends AbstractPaymentMethodType {

	/**
	 * Payment method name, matching the gateway ID.
	 *
	 * @var string
	 */
	protected $name = WQMS::GATEWAY_ID;

	/**
	 * Cached gateway instance.
	 *
	 * @var WQMS_Gateway|null
	 */
	private $gateway = null;

	/**
	 * Initialise the integration.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->settings = get_option( WQMS::SETTINGS_OPTION, array() );
	}

	/**
	 * Retrieve the gateway instance registered with WooCommerce.
	 *
	 * @return WQMS_Gateway|null
	 */
	private function get_gateway() {
		if ( null !== $this->gateway ) {
			return $this->gateway;
		}

		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();

		if ( isset( $gateways[ $this->name ] ) && $gateways[ $this->name ] instanceof WQMS_Gateway ) {
			$this->gateway = $gateways[ $this->name ];
		}

		return $this->gateway;
	}

	/**
	 * Whether the payment method should be offered.
	 *
	 * @return bool
	 */
	public function is_active() {
		$gateway = $this->get_gateway();

		return $gateway instanceof WQMS_Gateway && $gateway->is_available();
	}

	/**
	 * Register and return the script handles for the payment method.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles() {
		/*
		 * The Square SDK is deliberately not a dependency of this script. It
		 * lives on Square's CDN, and WordPress would print it as a blocking
		 * <script src> in the footer ahead of WooCommerce's own checkout bundle:
		 * if that request is slow or never answers, nothing after it executes and
		 * the checkout sits on its loading skeleton forever. The payment method
		 * registers immediately without it, and fetches it only when the card
		 * fields are actually mounted.
		 */
		wp_register_script(
			'wqms-square-blocks',
			WQMS_PLUGIN_URL . 'assets/js/blocks-checkout.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
			WQMS_VERSION,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wqms-square-blocks', 'woocommerce-square-multi-store', WQMS_PLUGIN_DIR . 'languages' );
		}

		return array( 'wqms-square-blocks' );
	}

	/**
	 * Data exposed to the payment method in the browser.
	 *
	 * Only public values are included: the Square application ID and location ID
	 * are required by the Web Payments SDK. No token, secret or key is exposed.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$gateway = $this->get_gateway();

		if ( ! $gateway instanceof WQMS_Gateway ) {
			return array();
		}

		$config = $gateway->get_frontend_config();

		return array_merge(
			$config,
			array(
				'title'       => $this->get_setting( 'title', __( 'Credit / Debit Card', 'woocommerce-square-multi-store' ) ),
				'description' => $this->get_setting( 'description', '' ),
				'isSandbox'   => WQMS::is_sandbox(),
				'supports'    => array_filter( $gateway->supports, array( $gateway, 'supports' ) ),
			)
		);
	}
}
