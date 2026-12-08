/* Square accounts: the account editor, Check setup, delete, and choosing a store's account. */
( function () {
	'use strict';

	var cfg = window.wqmsAccounts;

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

	function busy( button, on ) {
		if ( button ) {
			button.disabled = on;
		}
	}

	// Show a message in a box: plain text, or markup that the server built and escaped.
	function say( box, message, kind, isHtml ) {
		if ( ! box ) {
			return;
		}

		box.classList.remove( 'is-error', 'is-warn' );

		if ( kind ) {
			box.classList.add( 'is-' + kind );
		}

		if ( isHtml ) {
			box.innerHTML = message;
		} else {
			box.textContent = message;
		}

		box.hidden = ! message;
	}

	// Replace the whole accounts region with new markup from the server.
	function redraw( html ) {
		var region = document.querySelector( '[data-wqms-accounts]' );
		var holder = document.createElement( 'div' );

		holder.innerHTML = String( html ).trim();

		if ( region && holder.firstElementChild ) {
			region.replaceWith( holder.firstElementChild );
		}

		forgetEditorStep();

		return document.querySelector( '[data-wqms-accounts]' );
	}

	// The editor is a screen of its own, so the browser's Back button should close it, like the Back link does.
	function forgetEditorStep() {
		try {
			if ( window.history.state && window.history.state.wqmsAccountEditor ) {
				window.history.replaceState( null, '' );
			}
		} catch ( err ) {
			// History is only a convenience.
		}
	}

	// The Production note says which of the three fields are still empty (typed now, or already saved).
	function refreshEnvNote( editor ) {
		var out = editor.querySelector( '[data-wqms-env-missing]' );
		var missing = [];

		if ( ! out ) {
			return;
		}

		editor.querySelectorAll( '[data-wqms-env-fields="production"] [data-wqms-field]' ).forEach( function ( input ) {
			if ( '' === input.value.trim() && '1' !== input.getAttribute( 'data-saved' ) ) {
				missing.push( input.getAttribute( 'data-wqms-label' ) );
			}
		} );

		out.textContent = missing.length ? ( cfg.i18n.prodMissing || 'Still empty in Production: ' ) + missing.join( ', ' ) + '.' : ( cfg.i18n.prodAllSet || 'All three Production fields are filled in.' );
	}

	function openEditor( card ) {
		var editor = card.querySelector( '[data-wqms-account-editor]' );

		if ( editor ) {
			editor.hidden = false;
			editor.removeAttribute( 'data-dirty' );
			refreshEnvNote( editor );
			card.classList.add( 'is-editing' );

			try {
				window.history.pushState( { wqmsAccountEditor: true }, '' );
			} catch ( err ) {
				// History is only a convenience.
			}

			// The Add / Edit view stands alone: the rest of the list steps aside while it is open.
			var open = card.closest( '[data-wqms-accounts]' );

			if ( open ) {
				open.classList.add( 'is-editing-any' );
			}

			var first = editor.querySelector( '[data-wqms-field="name"]' );

			if ( first ) {
				first.focus();
			}
		}
	}

	function closeEditor( card, fromHistory ) {
		var editor = card.querySelector( '[data-wqms-account-editor]' );

		if ( editor ) {
			// A secret typed and then abandoned must not linger in the page.
			editor.querySelectorAll( 'input[type="password"]' ).forEach( function ( input ) {
				input.value = '';
			} );
			say( editor.querySelector( '[data-wqms-editor-message]' ), '', '' );
			editor.hidden = true;
		}

		card.classList.remove( 'is-editing' );

		var region = card.closest( '[data-wqms-accounts]' );

		if ( region ) {
			region.classList.remove( 'is-editing-any' );
			region.scrollIntoView( { block: 'start' } );
		}

		if ( ! fromHistory && window.history.state && window.history.state.wqmsAccountEditor ) {
			window.history.back();
		}
	}

	// Leaving with typed-but-unsaved changes asks first.
	function confirmLeave( card ) {
		var editor = card.querySelector( '[data-wqms-account-editor]' );

		return ! editor || ! editor.hasAttribute( 'data-dirty' ) || window.confirm( cfg.i18n.confirmDiscard );
	}

	function saveAccount( card, button ) {
		var editor = card.querySelector( '[data-wqms-account-editor]' );
		var out = editor.querySelector( '[data-wqms-editor-message]' );
		var data = { action: 'wqms_account_save', account: card.getAttribute( 'data-wqms-account' ) || '' };

		editor.querySelectorAll( '[data-wqms-field]' ).forEach( function ( input ) {
			data[ input.getAttribute( 'data-wqms-field' ) ] = input.value;
		} );

		busy( button, true );
		say( out, cfg.i18n.working, '' );

		post( data ).then( function ( res ) {
			var body = res && res.data ? res.data : {};

			busy( button, false );

			if ( res && res.success ) {
				var region = redraw( body.html );

				say( region ? region.querySelector( '[data-wqms-accounts-message]' ) : null, body.message, body.warn ? 'warn' : '' );

				return;
			}

			say( out, body.message || cfg.i18n.failed, 'error' );
		} ).catch( function () {
			busy( button, false );
			say( out, cfg.i18n.failed, 'error' );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var add = e.target.closest( '[data-wqms-account-add]' );
		var edit = e.target.closest( '[data-wqms-account-edit]' );
		var urls = e.target.closest( '[data-wqms-account-urls]' );
		var rename = e.target.closest( '[data-wqms-account-rename]' );
		var cancel = e.target.closest( '[data-wqms-account-cancel]' );
		var back = e.target.closest( '[data-wqms-account-back]' );
		var save = e.target.closest( '[data-wqms-account-save]' );
		var check = e.target.closest( '[data-wqms-account-check]' );
		var del = e.target.closest( '[data-wqms-account-delete]' );
		var tab = e.target.closest( '[data-wqms-env-tab]' );
		var card;

		if ( add ) {
			e.preventDefault();
			card = document.querySelector( '[data-wqms-account-new]' );

			if ( card ) {
				openEditor( card );
				card.scrollIntoView( { block: 'center', behavior: 'smooth' } );
			}

			return;
		}

		if ( edit ) {
			e.preventDefault();
			card = edit.closest( '[data-wqms-account]' );

			if ( card.classList.contains( 'is-editing' ) ) {
				closeEditor( card );
			} else {
				openEditor( card );
			}

			return;
		}

		if ( rename ) {
			e.preventDefault();
			card = rename.closest( '[data-wqms-account]' );
			busy( rename, true );

			post( { action: 'wqms_account_rename', account: card.getAttribute( 'data-wqms-account' ), name: rename.getAttribute( 'data-wqms-account-rename' ) } ).then( function ( res ) {
				var body = res && res.data ? res.data : {};

				if ( res && res.success ) {
					var region = redraw( body.html );

					say( region ? region.querySelector( '[data-wqms-accounts-message]' ) : null, body.message, '' );

					return;
				}

				busy( rename, false );
				say( card.querySelector( '[data-wqms-account-output]' ), body.message || cfg.i18n.failed, 'error' );
			} ).catch( function () {
				busy( rename, false );
				say( card.querySelector( '[data-wqms-account-output]' ), cfg.i18n.failed, 'error' );
			} );

			return;
		}

		if ( urls ) {
			e.preventDefault();
			card = urls.closest( '[data-wqms-account]' );
			openEditor( card );

			var panel = card.querySelector( '[data-wqms-account-square]' );

			if ( panel ) {
				panel.scrollIntoView( { block: 'center', behavior: 'smooth' } );
			}

			return;
		}

		if ( cancel || back ) {
			e.preventDefault();
			card = ( cancel || back ).closest( '[data-wqms-account]' );

			if ( back && ! confirmLeave( card ) ) {
				return;
			}

			closeEditor( card );

			return;
		}

		if ( tab ) {
			e.preventDefault();

			var env = tab.getAttribute( 'data-wqms-env-tab' );
			var editor = tab.closest( '[data-wqms-account-editor]' );

			editor.querySelectorAll( '[data-wqms-env-tab]' ).forEach( function ( other ) {
				var on = other.getAttribute( 'data-wqms-env-tab' ) === env;

				other.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			editor.querySelectorAll( '[data-wqms-env-fields]' ).forEach( function ( fields ) {
				fields.hidden = fields.getAttribute( 'data-wqms-env-fields' ) !== env;
			} );
			editor.querySelectorAll( '[data-wqms-env-note]' ).forEach( function ( note ) {
				note.hidden = note.getAttribute( 'data-wqms-env-note' ) !== env;
			} );

			return;
		}

		if ( save ) {
			e.preventDefault();
			saveAccount( save.closest( '[data-wqms-account]' ), save );

			return;
		}

		if ( check ) {
			e.preventDefault();
			card = check.closest( '[data-wqms-account]' );

			var output = card.querySelector( '[data-wqms-account-output]' );

			busy( check, true );
			say( output, cfg.i18n.working, '' );

			post( { action: 'wqms_account_check', account: card.getAttribute( 'data-wqms-account' ) } ).then( function ( res ) {
				var body = res && res.data ? res.data : {};

				busy( check, false );

				if ( res && res.success ) {
					say( output, body.html, '', true ); // Built and escaped by the server.
				} else {
					say( output, body.message || cfg.i18n.failed, 'error' );
				}
			} ).catch( function () {
				busy( check, false );
				say( output, cfg.i18n.failed, 'error' );
			} );

			return;
		}

		if ( del ) {
			e.preventDefault();

			if ( ! window.confirm( cfg.i18n.confirmDelete ) ) {
				return;
			}

			card = del.closest( '[data-wqms-account]' );
			busy( del, true );

			post( { action: 'wqms_account_delete', account: card.getAttribute( 'data-wqms-account' ) } ).then( function ( res ) {
				var body = res && res.data ? res.data : {};

				if ( res && res.success ) {
					var region = redraw( body.html );

					say( region ? region.querySelector( '[data-wqms-accounts-message]' ) : null, body.message, '' );

					return;
				}

				busy( del, false );
				say( card.querySelector( '[data-wqms-account-output]' ), body.message || cfg.i18n.failed, 'error' );
			} ).catch( function () {
				busy( del, false );
				say( card.querySelector( '[data-wqms-account-output]' ), cfg.i18n.failed, 'error' );
			} );
		}
	} );

	// Check connection: ask Square about one store and redraw its health panel.
	document.addEventListener( 'click', function ( e ) {
		var run = e.target.closest ? e.target.closest( '[data-wqms-health-run]' ) : null;

		if ( ! run ) {
			return;
		}

		e.preventDefault();

		var panel = run.closest( '[data-wqms-health]' );
		var label = run.textContent;

		run.disabled = true;
		run.textContent = cfg.i18n.working;

		post( { action: 'wqms_store_health', store: panel.getAttribute( 'data-store' ) } ).then( function ( res ) {
			var body = res && res.data ? res.data : {};
			var holder = document.createElement( 'div' );

			if ( res && res.success && body.html ) {
				holder.innerHTML = String( body.html ).trim(); // Built and escaped by the server.
				panel.replaceWith( holder.firstElementChild );

				return;
			}

			run.disabled = false;
			run.textContent = label;
			window.alert( body.message || cfg.i18n.failed );
		} ).catch( function () {
			run.disabled = false;
			run.textContent = label;
			window.alert( cfg.i18n.failed );
		} );
	} );

	// The Add card is a button: Enter and Space work on it as they do on a real one.
	document.addEventListener( 'keydown', function ( e ) {
		var add = e.target.closest ? e.target.closest( '[data-wqms-account-add][role="button"]' ) : null;

		if ( add && ( 'Enter' === e.key || ' ' === e.key ) ) {
			e.preventDefault();
			add.click();
		}
	} );

	document.addEventListener( 'input', function ( e ) {
		var editor = e.target.closest ? e.target.closest( '[data-wqms-account-editor]' ) : null;

		if ( editor ) {
			editor.setAttribute( 'data-dirty', '' );
			refreshEnvNote( editor );
		}
	} );

	window.addEventListener( 'popstate', function () {
		var card = document.querySelector( '[data-wqms-account].is-editing' );

		if ( card ) {
			closeEditor( card, true );
		}
	} );

	// Enter in a field of the editor saves the account. It must not submit the WooCommerce settings form behind it.
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' !== e.key || ! e.target.closest || ! e.target.closest( '[data-wqms-account-editor]' ) || 'INPUT' !== e.target.tagName ) {
			return;
		}

		var save = e.target.closest( '[data-wqms-account-editor]' ).querySelector( '[data-wqms-account-save]' );

		e.preventDefault();

		if ( save ) {
			save.click();
		}
	} );

	// Choosing a store's account is saved at once; it is refused while the store is connected.
	document.addEventListener( 'change', function ( e ) {
		var select = e.target.closest ? e.target.closest( '[data-wqms-store-account]' ) : null;

		if ( ! select ) {
			return;
		}

		var previous = select.getAttribute( 'data-current' );

		if ( select.value === previous || '' === select.value ) {
			select.value = previous;

			return;
		}

		if ( ! window.confirm( cfg.i18n.confirmMove ) ) {
			select.value = previous;

			return;
		}

		select.disabled = true;

		post( { action: 'wqms_store_account', store: select.getAttribute( 'data-store' ), account: select.value } ).then( function ( res ) {
			if ( res && res.success ) {
				window.location.hash = 'wqms-store-' + select.getAttribute( 'data-store' );
				window.location.reload();

				return;
			}

			select.disabled = false;
			select.value = previous;
			window.alert( ( res && res.data && res.data.message ) || cfg.i18n.failed );
		} ).catch( function () {
			select.disabled = false;
			select.value = previous;
			window.alert( cfg.i18n.failed );
		} );
	} );
}() );
