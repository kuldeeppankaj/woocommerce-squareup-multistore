/**
 * Payment Logs tab: turns the filter controls into an ordinary GET request.
 *
 * The controls have no `name`, because they sit inside WooCommerce's settings
 * form and must never be submitted with it; a real form cannot be nested there.
 * Pressing Enter in a text box would otherwise submit that settings form.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-wqms-logs]' );

	if ( ! root ) {
		return;
	}

	var PARAMS = [ 'wqms_log', 'wqms_log_paged', 'wqms_log_type', 'wqms_log_q', 'wqms_log_store', 'wqms_log_status', 'wqms_log_level', 'wqms_log_dir', 'wqms_log_pid', 'wqms_log_from', 'wqms_log_to' ];

	function apply() {
		var url = new window.URL( window.location.href );

		PARAMS.forEach( function ( name ) {
			url.searchParams.delete( name );
		} );

		root.querySelectorAll( '[data-wqms-log-param]' ).forEach( function ( control ) {
			var value = control.value.trim();

			if ( '' !== value ) {
				url.searchParams.set( control.getAttribute( 'data-wqms-log-param' ), value );
			}
		} );

		url.hash = 'payment-logs';
		window.location.href = url.toString();
	}

	// Each type has its own filters, so changing the type starts that type's view afresh.
	var type = root.querySelector( '[data-wqms-log-type]' );

	if ( type ) {
		type.addEventListener( 'change', function () {
			var url = new window.URL( window.location.href );

			PARAMS.forEach( function ( name ) {
				url.searchParams.delete( name );
			} );

			url.searchParams.set( 'wqms_log_type', type.value );
			url.hash = 'payment-logs';
			window.location.href = url.toString();
		} );
	}

	var button = root.querySelector( '[data-wqms-log-apply]' );

	if ( button ) {
		button.addEventListener( 'click', apply );
	}

	root.querySelectorAll( 'input[data-wqms-log-param]' ).forEach( function ( input ) {
		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				apply();
			}
		} );
	} );
}() );
