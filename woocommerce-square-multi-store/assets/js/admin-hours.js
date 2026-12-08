/* Opening hours controls on the store screens: Sync now, Preview Square hours, Temporarily closed and closed dates. */
( function () {
	'use strict';

	var cfg = window.wqmsHours;

	if ( ! cfg ) {
		return;
	}

	function post( data ) {
		var body = new URLSearchParams();

		body.append( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json();
		} );
	}

	// Swap an element for new markup from the server (it is built and escaped there).
	function swap( old, html ) {
		var holder = document.createElement( 'div' );

		holder.innerHTML = String( html ).trim();

		var fresh = holder.firstElementChild;

		old.replaceWith( fresh );

		return fresh;
	}

	function say( box, selector, message, isError ) {
		var out = box.querySelector( selector );

		if ( ! out ) {
			return;
		}

		out.textContent = message;
		out.hidden = ! message;
		out.classList.toggle( 'is-error', !! isError );
	}

	function busy( button, on ) {
		button.disabled = on;
		button.classList.toggle( 'is-busy', on );
	}

	document.addEventListener( 'click', function ( e ) {
		var sync = e.target.closest( '[data-wqms-hours-sync]' );
		var preview = e.target.closest( '[data-wqms-hours-preview]' );
		var closure = e.target.closest( '[data-wqms-closure-op]' );

		if ( sync || preview ) {
			var button = sync || preview;
			var box = button.closest( '[data-wqms-source-box]' );
			var output = box.querySelector( '[data-wqms-hours-output]' );

			e.preventDefault();
			busy( button, true );
			output.hidden = false;
			output.classList.remove( 'is-error' );
			output.textContent = cfg.i18n.working;

			post( { action: sync ? 'wqms_hours_sync_now' : 'wqms_hours_preview', store: box.getAttribute( 'data-store' ) } ).then( function ( res ) {
				var data = res && res.data ? res.data : {};

				if ( preview ) {
					busy( button, false );

					if ( res && res.success ) {
						output.innerHTML = data.html; // Built and escaped by the server.
					} else {
						output.textContent = data.message || cfg.i18n.failed;
						output.classList.add( 'is-error' );
					}

					return;
				}

				// Sync: the box is redrawn with the new status; new hours need the table redrawn too, so reload.
				var fresh = data.html ? swap( box, data.html ) : box;

				say( fresh, '[data-wqms-hours-output]', data.message || cfg.i18n.failed, ! ( res && res.success ) );

				if ( res && res.success && data.changed ) {
					window.setTimeout( function () {
						window.location.reload();
					}, 1100 );
				}
			} ).catch( function () {
				busy( button, false );
				output.textContent = cfg.i18n.failed;
				output.classList.add( 'is-error' );
			} );

			return;
		}

		if ( closure ) {
			var wrap = closure.closest( '[data-wqms-closure]' );
			var op = closure.getAttribute( 'data-wqms-closure-op' );
			var data = { action: 'wqms_store_closure', store: wrap.getAttribute( 'data-store' ), op: op };

			e.preventDefault();

			if ( 'close_for' === op ) {
				data.minutes = closure.getAttribute( 'data-minutes' ) || '60';
			} else if ( 'close_until' === op ) {
				data.until = wrap.querySelector( '[data-wqms-closure-until]' ).value;
			} else if ( 'add_date' === op ) {
				data.date = wrap.querySelector( '[data-wqms-closure-date]' ).value;
				data.label = wrap.querySelector( '[data-wqms-closure-label]' ).value;
			} else if ( 'remove_date' === op ) {
				data.date = closure.getAttribute( 'data-date' );
			}

			busy( closure, true );
			say( wrap, '[data-wqms-closure-message]', cfg.i18n.working, false );

			post( data ).then( function ( res ) {
				var out = res && res.data ? res.data : {};

				if ( res && res.success && out.html ) {
					var fresh = swap( wrap, out.html );

					say( fresh, '[data-wqms-closure-message]', out.message, false );
				} else {
					busy( closure, false );
					say( wrap, '[data-wqms-closure-message]', out.message || cfg.i18n.failed, true );
				}
			} ).catch( function () {
				busy( closure, false );
				say( wrap, '[data-wqms-closure-message]', cfg.i18n.failed, true );
			} );
		}
	} );
}() );
