/**
 * In-Store Payment QR: draws the code in the browser and refreshes it on request.
 *
 * The link comes from the page (or from the Refresh answer) and is handed straight to the bundled
 * QR library. It is not sent anywhere else.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var card = document.getElementById( 'wqms-qr-card' );

	if ( ! card || ! window.qrcode || ! window.wqmsInstoreQr ) {
		return;
	}

	var box = document.getElementById( 'wqms-qr-code' );
	var label = document.getElementById( 'wqms-qr-label' );
	var hint = document.getElementById( 'wqms-qr-hint' );
	var msg = document.getElementById( 'wqms-qr-msg' );
	var button = document.getElementById( 'wqms-qr-refresh' );
	var cfg = window.wqmsInstoreQr;

	function draw( url ) {
		if ( ! url ) {
			box.textContent = '';
			box.hidden = true;
			return;
		}

		// Type 0 picks the smallest code that fits; M keeps it readable on a tablet screen.
		var qr = window.qrcode( 0, 'M' );
		qr.addData( url );
		qr.make();

		// The library returns an SVG string it built itself from the link's bits, never the link's text.
		box.innerHTML = qr.createSvgTag( 6, 4, '', '' );

		var svg = box.querySelector( 'svg' );

		if ( svg ) {
			svg.setAttribute( 'role', 'img' );
			svg.style.width = '100%';
			svg.style.height = 'auto';
			svg.style.display = 'block';
		}

		box.hidden = false;
	}

	function show( data ) {
		label.textContent = data.label || '';
		hint.textContent = data.hint || '';
		card.setAttribute( 'data-state', data.state || '' );
		card.setAttribute( 'data-url', data.url || '' );
		draw( data.url || '' );
	}

	// First draw: the link is already on the page.
	draw( card.getAttribute( 'data-url' ) || '' );

	button.addEventListener( 'click', function () {
		var body = new window.URLSearchParams();

		body.append( 'action', cfg.action );
		body.append( 'order_id', cfg.orderId );
		body.append( 'nonce', cfg.nonce );

		msg.textContent = '';
		button.disabled = true;

		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( answer ) {
				if ( answer && answer.success && answer.data ) {
					show( answer.data );
				} else {
					msg.textContent = cfg.failed;
				}
			} )
			.catch( function () {
				msg.textContent = cfg.failed;
			} )
			.then( function () {
				button.disabled = false;
			} );
	} );
}() );
