/* Opening hours controls on the store screens: Sync now and Preview Square hours. */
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

	// "Reopens" day and time: when the day is the store's today, times that have already passed there cannot be chosen.
	function syncReopenTimes( root ) {
		( root || document ).querySelectorAll( '[data-wqms-closures-box]' ).forEach( function ( box ) {
			var day = box.querySelector( '[data-wqms-closure-field="reopen_date"]' );
			var time = box.querySelector( '[data-wqms-closure-field="reopen_time"]' );

			if ( ! day || ! time ) {
				return;
			}

			var gone = day.value === day.getAttribute( 'data-wqms-today' ) ? parseInt( time.getAttribute( 'data-wqms-now-minutes' ), 10 ) : -1;
			var first = null;

			Array.prototype.forEach.call( time.options, function ( option ) {
				var parts = option.value.split( ':' );
				var past = ( parseInt( parts[ 0 ], 10 ) * 60 + parseInt( parts[ 1 ], 10 ) ) <= gone;

				option.disabled = past;
				option.hidden = past;

				if ( ! past && null === first ) {
					first = option;
				}
			} );

			// Keep the choice if it is still allowed; otherwise move to the first time that is.
			if ( time.selectedOptions.length && time.selectedOptions[ 0 ].disabled && first ) {
				time.value = first.value;
			}
		} );
	}

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.closest && e.target.closest( '[data-wqms-closure-field="reopen_date"]' ) ) {
			syncReopenTimes( e.target.closest( '[data-wqms-closures-box]' ).parentNode );
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			syncReopenTimes();
		} );
	} else {
		syncReopenTimes();
	}

	// The closures boxes sit inside WordPress's own settings form: Enter in one of their fields must not save that form.
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target.closest && e.target.closest( '[data-wqms-closures-box]' ) && 'TEXTAREA' !== e.target.tagName ) {
			e.preventDefault();
		}
	} );

	// Store closures: close now, close on days, reopen or remove. The box is redrawn from the server's reply.
	function closureAction( button ) {
		var box = button.closest( '[data-wqms-closures-box]' );
		var add = button.getAttribute( 'data-wqms-closure-add' );
		var data = { store: box.getAttribute( 'data-store' ) };

		if ( add ) {
			var form = button.closest( 'fieldset' );

			data.action = 'wqms_closure_add';
			data.kind = add;

			form.querySelectorAll( '[data-wqms-closure-field]' ).forEach( function ( field ) {
				data[ field.getAttribute( 'data-wqms-closure-field' ) ] = field.value;
			} );

			// The reopening day and time are two dropdowns in the store's own time; the server wants them as one value.
			if ( data.reopen_date ) {
				data.reopen = data.reopen_date + 'T' + ( data.reopen_time || '09:00' );
			}

			delete data.reopen_date;
			delete data.reopen_time;

			if ( 'now' === add && ! window.confirm( cfg.i18n.confirmClose ) ) {
				return;
			}
		} else {
			if ( ! window.confirm( cfg.i18n.confirmRemove ) ) {
				return;
			}

			data.action = 'wqms_closure_remove';
			data.closure = button.getAttribute( 'data-closure' );
		}

		var output = box.querySelector( '[data-wqms-closures-output]' );

		busy( button, true );
		say( box, '[data-wqms-closures-output]', cfg.i18n.working, false );

		post( data ).then( function ( res ) {
			var reply = res && res.data ? res.data : {};
			var fresh = reply.html ? swap( box, reply.html ) : box;

			busy( button, false );
			say( fresh, '[data-wqms-closures-output]', reply.message || cfg.i18n.failed, ! ( res && res.success ) );
		} ).catch( function () {
			busy( button, false );

			if ( output ) {
				say( box, '[data-wqms-closures-output]', cfg.i18n.failed, true );
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var closure = e.target.closest( '[data-wqms-closure-add], [data-wqms-closure-remove]' );

		if ( closure ) {
			e.preventDefault();
			closureAction( closure );

			return;
		}

		var sync = e.target.closest( '[data-wqms-hours-sync]' );
		var preview = e.target.closest( '[data-wqms-hours-preview]' );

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
	} );
}() );
