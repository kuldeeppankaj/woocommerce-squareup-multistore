/**
 * Catering order screen: Record Payment without leaving the page, Cancel confirmation,
 * and keeping the Approve dialog's store in step with the Assign Store dropdown.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var cfg = window.wqmsCateringScreen || {};

	function live() {
		return document.getElementById( 'wqms-cs-live' );
	}

	function message( text, isError ) {
		var box = live() && live().querySelector( '.wqms-cs-msg' );

		if ( ! box ) {
			return;
		}

		box.textContent = text;
		box.className = 'wqms-cs-msg' + ( isError ? ' is-error' : '' );
	}

	function record( button ) {
		var scope = live();
		var amount = scope && scope.querySelector( '#wqms_catering_record_amount' );
		var method = scope && scope.querySelector( '#wqms_catering_record_method' );

		if ( ! amount || button.disabled ) {
			return;
		}

		var body = new window.FormData();
		body.append( 'action', cfg.action );
		body.append( 'nonce', cfg.nonce );
		body.append( 'order_id', cfg.orderId );
		body.append( 'amount', amount.value );
		body.append( 'method', method ? method.value : 'cash' );

		button.disabled = true;
		message( cfg.recoding || '', false );

		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( result ) {
				var data = result && result.data ? result.data : {};

				if ( ! result || ! result.success ) {
					button.disabled = false;
					message( data.message || cfg.failed || '', true );
					return;
				}

				// The order's status changed (for example, picked up): reload so the status box is not stale.
				if ( data.reload ) {
					window.location.reload();
					return;
				}

				scope.innerHTML = data.html;
				message( data.message || '', false );
			} )
			.catch( function () {
				button.disabled = false;
				message( cfg.failed || '', true );
			} );
	}

	document.addEventListener( 'click', function ( event ) {
		var recordButton = event.target.closest ? event.target.closest( '.wqms-cs-btn-record' ) : null;
		var confirmButton = event.target.closest ? event.target.closest( '[data-wqms-confirm]' ) : null;
		var approve = event.target.closest ? event.target.closest( '#wqms-cat-open-approve' ) : null;

		if ( recordButton ) {
			event.preventDefault();
			record( recordButton );
			return;
		}

		if ( confirmButton ) {
			var text = confirmButton.getAttribute( 'data-wqms-confirm' ) || 'Cancel this catering order?';

			if ( ! window.confirm( text ) ) {
				event.preventDefault();
			}
			return;
		}

		// The Approve dialog starts with the store chosen in the card.
		if ( approve ) {
			var cardStore = document.getElementById( 'wqms_catering_store' );
			var dialogStore = document.getElementById( 'wqms-cat-approve-store' );

			if ( cardStore && dialogStore && cardStore.value ) {
				dialogStore.value = cardStore.value;
			}
		}
	} );

	// Enter in the amount box records the payment; it must not submit the whole order form.
	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Enter' !== event.key || ! event.target || 'wqms_catering_record_amount' !== event.target.id ) {
			return;
		}

		event.preventDefault();

		var button = document.querySelector( '.wqms-cs-btn-record' );

		if ( button ) {
			record( button );
		}
	} );
}() );
