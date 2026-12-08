/**
 * Order screen: show the estimated preparing time only while the order is being
 * set to Preparing (WooCommerce's `wc-processing`). A catering order always shows it.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var row = document.getElementById( 'wqms-prep-field' );
	var select = document.getElementById( 'order_status' );

	// A catering order's estimate is always shown: it is set before the order is confirmed.
	if ( ! row || ! select || row.getAttribute( 'data-always' ) ) {
		return;
	}

	function sync() {
		row.style.display = 'wc-processing' === select.value ? '' : 'none';
	}

	select.addEventListener( 'change', sync );

	// WooCommerce turns the status box into a select2, which announces changes through jQuery.
	if ( window.jQuery ) {
		window.jQuery( select ).on( 'change select2:select', sync );
	}

	sync();
}() );
