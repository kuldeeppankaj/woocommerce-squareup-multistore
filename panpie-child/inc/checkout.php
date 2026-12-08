<?php
/**
 * Checkout payment section: card-style heading and a "Pay $x" button.
 * Display only; the gateway, its fields and the order flow are untouched.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

const MANOUSH_CARD_GATEWAY = 'wqms_square';

// Heading of the card payment method.
add_filter(
	'woocommerce_gateway_title',
	function ( $title, $gateway_id ) {
		return MANOUSH_CARD_GATEWAY === $gateway_id ? __( 'Pay with Card', 'panpie' ) : $title;
	},
	10,
	2
);

// Button text: "Pay $4.40" for the card method; other methods keep their own text.
add_filter(
	'woocommerce_order_button_text',
	function ( $text ) {
		// The pay page takes the amount of the order being paid, not the cart total.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			// A catering order made on the website is paid in two parts, so the button says which one and how much.
			if ( class_exists( 'WQMS_Catering_Prepay' ) && class_exists( 'WQMS_Catering_Payment' ) ) {
				$pay_order = absint( get_query_var( 'order-pay' ) ) ? wc_get_order( absint( get_query_var( 'order-pay' ) ) ) : null;

				if ( $pay_order && WQMS_Catering_Prepay::is_prepay_order( $pay_order ) ) {
					$pay_due = (float) WQMS_Catering_Payment::amount_due( $pay_order );

					if ( $pay_due > 0 ) {
						/* translators: %s: amount */
						$pay_label = WQMS_Catering_Payment::due_is_deposit( $pay_order ) ? __( 'Pay upfront %s', 'panpie' ) : __( 'Pay remaining %s', 'panpie' );

						return sprintf( $pay_label, wp_strip_all_tags( wc_price( $pay_due ) ) );
					}
				}
			}

			return __( 'Pay for Order', 'panpie' );
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
			return $text;
		}
		if ( WC()->session->get( 'chosen_payment_method' ) !== MANOUSH_CARD_GATEWAY && count( WC()->payment_gateways->get_available_payment_gateways() ) > 1 ) {
			return $text;
		}
		$total = (float) WC()->cart->get_total( 'edit' );

		/* translators: %s: order total */
		return $total > 0 ? sprintf( __( 'Pay %s', 'panpie' ), wp_strip_all_tags( wc_price( $total ) ) ) : $text;
	}
);

// No "Have a coupon?" link on checkout for now: the coupon field is on the cart page.
// To bring it back, delete this block (and the matching rule at the end of assets/checkout.css).
add_action(
	'wp',
	function () {
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
	}
);

// The cart's promo code button just says "Apply", to sit inside the field (see custom-design.css).
add_filter(
	'gettext',
	function ( $translation, $text, $domain ) {
		if ( 'Apply coupon' === $text && 'woocommerce' === $domain && function_exists( 'is_cart' ) && is_cart() ) {
			return __( 'Apply', 'panpie' );
		}

		return $translation;
	},
	10,
	3
);

// Cart totals read like the checkout: Subtotal (ex GST), Discount, GST, Total.
// The coupon row is just "Discount", on the cart and on checkout.
add_filter(
	'woocommerce_cart_totals_coupon_label',
	function ( $label ) {
		return ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ? __( 'Discount', 'panpie' ) : $label;
	}
);

// The rest only applies while the cart totals box is being printed, so the header mini-cart and
// anything else that shows a subtotal keep WooCommerce's own figures.
$manoush_in_cart_totals = false;

add_action(
	'woocommerce_before_cart_totals',
	function () use ( &$manoush_in_cart_totals ) {
		$manoush_in_cart_totals = true;
	}
);
add_action(
	'woocommerce_after_cart_totals',
	function () use ( &$manoush_in_cart_totals ) {
		$manoush_in_cart_totals = false;
	}
);

// Prices are shown with GST, so the subtotal and the discount are shown without it and GST gets its
// own row: the rows then add up to the total. (With prices shown without GST, WooCommerce already
// lists the tax itself and none of this applies.)
$manoush_split_gst = function () use ( &$manoush_in_cart_totals ) {
	return $manoush_in_cart_totals && function_exists( 'wc_tax_enabled' ) && wc_tax_enabled() && WC()->cart && WC()->cart->display_prices_including_tax();
};

add_filter(
	'woocommerce_cart_subtotal',
	function ( $html, $compound, $cart ) use ( $manoush_split_gst ) {
		if ( $compound || ! $manoush_split_gst() ) {
			return $html;
		}

		return wc_price( $cart->get_subtotal() ) . ' <small class="tax_label">' . esc_html__( '(ex GST)', 'panpie' ) . '</small>';
	},
	20,
	3
);

add_filter(
	'woocommerce_coupon_discount_amount_html',
	function ( $html, $coupon ) use ( $manoush_split_gst ) {
		if ( ! $manoush_split_gst() ) {
			return $html;
		}

		$amount = WC()->cart->get_coupon_discount_amount( $coupon->get_code(), true );

		return $amount ? '-' . wc_price( $amount ) : $html;
	},
	20,
	2
);

add_action(
	'woocommerce_cart_totals_before_order_total',
	function () use ( $manoush_split_gst ) {
		if ( ! $manoush_split_gst() ) {
			return;
		}

		foreach ( WC()->cart->get_tax_totals() as $code => $tax ) {
			$label = $tax->label ? $tax->label : __( 'GST', 'panpie' );
			printf(
				'<tr class="tax-rate tax-rate-%1$s"><th>%2$s</th><td data-title="%2$s">%3$s</td></tr>',
				esc_attr( sanitize_title( $code ) ),
				esc_html( $label ),
				wp_kses_post( $tax->formatted_amount )
			);
		}
	}
);

// The "(includes $x Tax)" note after the total repeats the GST row.
add_filter(
	'woocommerce_cart_totals_order_total_html',
	function ( $html ) use ( $manoush_split_gst ) {
		return $manoush_split_gst() ? preg_replace( '/\s*<small class="includes_tax">.*?<\/small>/s', '', (string) $html ) : $html;
	}
);

/**
 * Whether an order's Order details show prices without GST, with GST on its own row.
 *
 * True when prices are shown with tax, the order has tax, and it has no shipping or fees (their
 * amounts include tax, so the rows would not add up).
 *
 * @param WC_Order $order Order.
 * @return bool
 */
function manoush_order_splits_gst( $order ) {
	return $order instanceof WC_Order
		&& 'incl' === get_option( 'woocommerce_tax_display_cart' )
		&& (float) $order->get_total_tax() > 0
		&& (float) $order->get_shipping_total() <= 0
		&& ! $order->get_items( 'fee' );
}

/**
 * An item's line total for the Order details table: without GST when the totals below are split,
 * so the lines add up to the subtotal; as WooCommerce shows it otherwise.
 *
 * @param WC_Order         $order Order.
 * @param WC_Order_Item $item  Line item.
 * @return string HTML.
 */
function manoush_order_line_total_html( $order, $item ) {
	if ( manoush_order_splits_gst( $order ) ) {
		return wc_price( (float) $order->get_line_subtotal( $item, false ), array( 'currency' => $order->get_currency() ) );
	}

	return $order->get_formatted_line_subtotal( $item );
}

/**
 * The totals of a placed order as Subtotal (ex GST), Discount, GST, Total.
 *
 * WooCommerce folds the GST into the total ("includes $x Tax") when prices are shown with tax. On the
 * Order details cards that becomes four plain rows that add up. Left alone when prices are shown
 * without tax (WooCommerce lists the tax itself), when there is no tax, and when the order has
 * shipping or fees (their amounts include tax, so the rows would not add up).
 *
 * @param WC_Order $order  Order.
 * @param array    $totals From $order->get_order_item_totals().
 * @return array
 */
function manoush_order_totals_with_gst( $order, $totals ) {
	if ( ! is_array( $totals ) || ! isset( $totals['cart_subtotal'], $totals['order_total'] ) || ! manoush_order_splits_gst( $order ) ) {
		return $totals;
	}

	$tax = (float) $order->get_total_tax();

	$currency  = array( 'currency' => $order->get_currency() );
	$tax_rows  = array_values( $order->get_tax_totals() );
	$tax_label = 1 === count( $tax_rows ) && $tax_rows[0]->label ? $tax_rows[0]->label : __( 'GST', 'panpie' );
	$out       = array();

	foreach ( $totals as $key => $row ) {
		if ( 'cart_subtotal' === $key ) {
			$row['label'] = __( 'Subtotal (ex GST):', 'panpie' );
			$row['value'] = wc_price( (float) $order->get_subtotal(), $currency );
		}

		if ( 'discount' === $key ) {
			$row['value'] = '-' . wc_price( (float) $order->get_total_discount( true ), $currency );
		}

		if ( 'order_total' === $key ) {
			$out['manoush_gst'] = array(
				'label' => $tax_label . ':',
				'value' => wc_price( $tax, $currency ),
			);
			$row['value']       = preg_replace( '/\s*<small class="includes_tax">.*?<\/small>/s', '', (string) $row['value'] );
		}

		$out[ $key ] = $row;
	}

	return $out;
}

// Site-wide fonts: Barlow (headings) and Inter (body).
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'manoush-google-fonts', 'https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		$file = get_stylesheet_directory() . '/assets/typography.css';
		wp_enqueue_style( 'manoush-typography', get_stylesheet_directory_uri() . '/assets/typography.css', array( 'manoush-google-fonts', 'panpie-child-style' ), file_exists( $file ) ? filemtime( $file ) : null );
	},
	10000
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		$file = get_stylesheet_directory() . '/assets/checkout.css';
		wp_enqueue_style( 'manoush-checkout', get_stylesheet_directory_uri() . '/assets/checkout.css', array(), file_exists( $file ) ? filemtime( $file ) : null );
	},
	30
);

/**
 * Checkout loader: the site logo flips while an order is placed and while totals refresh, instead of
 * WooCommerce's grey spinner. Styles in assets/checkout-loader.css. The logo is the one set under
 * Theme Options (falls back to the Customizer logo); with no logo at all the default spinner stays.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) ) {
			return;
		}

		$logo_id = 0;
		if ( class_exists( 'PanpieTheme' ) && ! empty( PanpieTheme::$options['logo'] ) ) {
			$logo_id = (int) PanpieTheme::$options['logo'];
		}
		if ( ! $logo_id ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
		}
		$logo = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
		if ( ! $logo ) {
			return;
		}

		$file = get_stylesheet_directory() . '/assets/checkout-loader.css';
		wp_enqueue_style( 'manoush-checkout-loader', get_stylesheet_directory_uri() . '/assets/checkout-loader.css', array( 'manoush-checkout' ), file_exists( $file ) ? filemtime( $file ) : null );

		// Both values go into CSS strings: escape quotes, backslashes and line breaks.
		$css_string = function ( $value ) {
			return preg_replace( '/[\r\n]+/', ' ', addcslashes( (string) $value, '"\\' ) );
		};
		wp_add_inline_style(
			'manoush-checkout-loader',
			sprintf(
				'body.woocommerce-checkout{--manoush-loader-logo:url("%1$s");--manoush-loader-text:"%2$s";}',
				$css_string( esc_url_raw( $logo ) ),
				$css_string( __( 'Placing your order…', 'panpie' ) )
			)
		);
	},
	31
);
