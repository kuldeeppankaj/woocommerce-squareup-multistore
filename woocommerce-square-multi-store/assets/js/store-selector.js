/**
 * Pickup store selection.
 *
 * Shows the first-visit prompt and handles switching stores. The page itself is
 * always fully rendered; this script only decides whether to overlay the prompt,
 * so crawlers and link previews see the real content.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var data = window.wqmsSelector || {};
	var i18n = data.i18n || {};
	var busy = false;

	/**
	 * Read a cookie value.
	 *
	 * The cookie mirrors the server-side selection so a cached page can still
	 * tell whether to prompt.
	 *
	 * @param {string} name Cookie name.
	 * @return {string} Value, or an empty string.
	 */
	function readCookie( name ) {
		var match = document.cookie.match( new RegExp( '(^|;\\s*)' + name + '=([^;]*)' ) );

		return match ? decodeURIComponent( match[ 2 ] ) : '';
	}

	/**
	 * Whether a store has been chosen.
	 *
	 * @return {boolean} True when a selection exists.
	 */
	function hasSelection() {
		return !! ( data.selected || readCookie( data.cookie ) );
	}

	/**
	 * Show a status message inside the prompt.
	 *
	 * @param {string} message Message text.
	 */
	function setStatus( message ) {
		var status = document.querySelector( '[data-wqms-store-status]' );

		if ( status ) {
			status.textContent = message || '';
		}
	}

	/**
	 * Post an action to admin-ajax.
	 *
	 * @param {string} action Action name.
	 * @param {Object} extra  Additional fields.
	 * @return {Promise<Object>} The response payload.
	 */
	function post( action, extra ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', data.nonce );

		Object.keys( extra || {} ).forEach( function ( key ) {
			body.append( key, extra[ key ] );
		} );

		return window.fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( result ) {
				if ( ! result || ! result.success ) {
					throw new Error( ( result && result.data && result.data.message ) || '' );
				}

				return result.data || {};
			} );
	}

	/**
	 * Reload the page.
	 *
	 * Deliberate rather than a partial update: catalogue visibility, prices and
	 * basket contents all depend on the chosen store.
	 */
	function reload() {
		window.location.reload();
	}

	/**
	 * Show the keep-or-remove decision for items the new store does not sell.
	 *
	 * Nothing is removed unless the customer asks for it.
	 *
	 * @param {string} message Explanation naming the affected items.
	 */
	function showWarning( message ) {
		var warning = document.querySelector( '[data-wqms-store-warning]' );
		var text = document.querySelector( '[data-wqms-store-warning-text]' );

		if ( ! warning || ! text ) {
			// Nowhere to ask, so leave the basket untouched and let the cart and
			// checkout notices explain it on the next page.
			reload();

			return;
		}

		setStatus( '' );
		text.textContent = message;
		warning.hidden = false;

		var choices = document.querySelector( '.wqms-store-modal__list' );

		if ( choices ) {
			choices.hidden = true;
		}
	}

	/**
	 * Send the chosen store to the server.
	 *
	 * @param {string} storeId Chosen store ID.
	 */
	function selectStore( storeId ) {
		if ( busy || ! storeId ) {
			return;
		}

		busy = true;
		setStatus( i18n.switching || '' );

		post( 'wqms_select_store', { store: storeId } )
			.then( function ( result ) {
				busy = false;

				if ( result.unavailable && result.unavailable.length ) {
					showWarning( result.message || '' );

					return;
				}

				reload();
			} )
			.catch( function ( error ) {
				busy = false;
				setStatus( ( error && error.message ) || i18n.failed || '' );
			} );
	}

	/**
	 * Remove the items the chosen store does not sell, at the customer's request.
	 */
	function removeUnavailable() {
		if ( busy ) {
			return;
		}

		busy = true;
		setStatus( i18n.switching || '' );

		post( 'wqms_remove_unavailable', {} )
			.then( reload )
			.catch( function ( error ) {
				busy = false;
				setStatus( ( error && error.message ) || i18n.failed || '' );
			} );
	}

	/**
	 * The store the customer has picked in the prompt but not yet confirmed.
	 *
	 * @type {string}
	 */
	var pending = data.selected || '';

	/**
	 * Open the store prompt.
	 *
	 * @param {boolean} dismissible Whether the customer may close it without choosing.
	 */
	function openModal( dismissible ) {
		var modal = document.querySelector( '[data-wqms-store-modal]' );

		if ( ! modal ) {
			return;
		}

		modal.hidden = false;
		modal.classList.add( 'is-open' );

		// Closing is only offered once a store is already chosen; otherwise the
		// customer could dismiss it and be left with nothing selected.
		var close = modal.querySelector( '[data-wqms-store-close]' );

		if ( close ) {
			close.hidden = ! dismissible;
		}

		var checked = modal.querySelector( '[data-wqms-store-radio]:checked' );

		( checked || modal.querySelector( '[data-wqms-store-radio]' ) || modal ).focus();
	}

	/**
	 * Close the store prompt.
	 */
	function closeModal() {
		var modal = document.querySelector( '[data-wqms-store-modal]' );

		if ( ! modal ) {
			return;
		}

		modal.hidden = true;
		modal.classList.remove( 'is-open' );

		// Whoever borrowed the prompt is done with it; put it back as it was.
		endChooser();
	}

	/**
	 * Another feature borrowing the prompt (the catering form), or null.
	 *
	 * In this mode Continue hands the picked store to a callback instead of switching the site's store, so
	 * the session, the basket and the page are left alone and nothing the customer has typed is lost. Only
	 * the stores in `allowed` are listed, "I'll choose later" is hidden and closing is always allowed. The
	 * prompt returns to normal when it closes.
	 *
	 * @type {?{onSelect: function(string), allowed: ?Array, title: string, intro: string}}
	 */
	var chooser = null;

	/**
	 * Tick the radio of one store, and no other.
	 *
	 * @param {string} storeId Store ID, or an empty string for none.
	 */
	function setPickedRadio( storeId ) {
		document.querySelectorAll( '[data-wqms-store-radio]' ).forEach( function ( radio ) {
			radio.checked = !! storeId && radio.value === storeId;
		} );
	}

	/**
	 * Open the prompt for another feature.
	 *
	 * @param {Object}   options          Options.
	 * @param {Function} options.onSelect Called with the store ID when the customer presses Continue.
	 * @param {Array}    [options.allowed]  Store IDs that may be chosen; the rest are hidden.
	 * @param {string}   [options.selected] Store to show as chosen.
	 * @param {string}   [options.title]    Replacement heading.
	 * @param {string}   [options.intro]    Replacement sentence under the heading.
	 * @return {boolean} False when the prompt is not on the page.
	 */
	function openFor( options ) {
		var modal = document.querySelector( '[data-wqms-store-modal]' );

		if ( ! modal || ! options || 'function' !== typeof options.onSelect ) {
			return false;
		}

		var title = modal.querySelector( '.wqms-store-modal__title' );
		var intro = modal.querySelector( '.wqms-store-modal__intro' );
		var later = modal.querySelector( '[data-wqms-store-later]' );

		chooser = {
			onSelect: options.onSelect,
			allowed: options.allowed || null,
			title: title ? title.textContent : '',
			intro: intro ? intro.textContent : '',
		};

		modal.querySelectorAll( '[data-wqms-store-option]' ).forEach( function ( option ) {
			var hide = !! chooser.allowed && -1 === chooser.allowed.indexOf( option.getAttribute( 'data-wqms-store-option' ) );

			option.style.display = hide ? 'none' : '';
		} );

		if ( title && options.title ) {
			title.textContent = options.title;
		}

		if ( intro && options.intro ) {
			intro.textContent = options.intro;
		}

		if ( later ) {
			later.style.display = 'none';
		}

		setPickedRadio( options.selected || '' );
		markPending( options.selected || '' );
		setStatus( '' );
		openModal( true );

		return true;
	}

	/**
	 * Hand the prompt back: show every store again, restore the wording and the site's own choice.
	 */
	function endChooser() {
		if ( ! chooser ) {
			return;
		}

		var modal = document.querySelector( '[data-wqms-store-modal]' );
		var saved = chooser;

		chooser = null;

		if ( modal ) {
			var title = modal.querySelector( '.wqms-store-modal__title' );
			var intro = modal.querySelector( '.wqms-store-modal__intro' );
			var later = modal.querySelector( '[data-wqms-store-later]' );

			modal.querySelectorAll( '[data-wqms-store-option]' ).forEach( function ( option ) {
				option.style.display = '';
			} );

			if ( title ) {
				title.textContent = saved.title;
			}

			if ( intro ) {
				intro.textContent = saved.intro;
			}

			if ( later ) {
				later.style.display = '';
			}
		}

		setPickedRadio( data.selected || '' );
		markPending( data.selected || '' );
	}

	window.WQMSStoreChooser = { open: openFor };

	/**
	 * Reflect the picked card and enable Continue.
	 *
	 * Picking is separate from committing: nothing changes until Continue, so a
	 * customer can look through the options without the page reloading under them.
	 *
	 * @param {string} storeId Picked store.
	 */
	function markPending( storeId ) {
		pending = storeId;

		document.querySelectorAll( '[data-wqms-store-option]' ).forEach( function ( option ) {
			option.classList.toggle( 'is-selected', option.getAttribute( 'data-wqms-store-option' ) === storeId );
		} );

		var confirm = document.querySelector( '[data-wqms-store-continue]' );

		if ( confirm ) {
			confirm.disabled = ! storeId;
		}
	}

	/**
	 * Remember that the customer asked to decide later.
	 *
	 * Held for this browsing session only, so the prompt returns on a later visit
	 * rather than being dismissed for good.
	 */
	function rememberDeferral() {
		try {
			window.sessionStorage.setItem( 'wqmsStorePromptDeferred', '1' );
		} catch ( e ) {
			// Private browsing can refuse this; the prompt simply reappears.
		}
	}

	/**
	 * Whether the prompt was already dismissed this session.
	 *
	 * @return {boolean} True when it was.
	 */
	function deferred() {
		try {
			return '1' === window.sessionStorage.getItem( 'wqmsStorePromptDeferred' );
		} catch ( e ) {
			return false;
		}
	}

	/**
	 * Search for the nearest stores from inside the prompt.
	 */
	function searchFromModal() {
		var input = document.querySelector( '[data-wqms-store-postcode]' );

		if ( ! input || busy ) {
			return;
		}

		busy = true;
		setStatus( i18n.searching || '' );

		post( 'wqms_find_stores', { postcode: input.value, limit: 0 } )
			.then( function ( result ) {
				busy = false;

				var results = result.results || [];

				// A feature borrowing the prompt may allow only some stores.
				if ( chooser && chooser.allowed ) {
					results = results.filter( function ( store ) {
						return -1 !== chooser.allowed.indexOf( store.id );
					} );
				}

				if ( ! results.length ) {
					setStatus( result.message || '' );

					return;
				}

				// Reorder the cards so the nearest comes first, and label each
				// with its distance. The cards themselves are left alone.
				var list = document.querySelector( '[data-wqms-store-list]' );

				if ( ! list ) {
					return;
				}

				results.forEach( function ( store ) {
					var option = list.querySelector( '[data-wqms-store-option="' + store.id + '"]' );

					if ( ! option ) {
						return;
					}

					list.appendChild( option );

					var body = option.querySelector( '.wqms-store-option__body' );

					if ( ! body ) {
						return;
					}

					var existing = body.querySelector( '.wqms-store-option__distance' );

					if ( null === store.distance || undefined === store.distance ) {
						if ( existing ) {
							existing.remove();
						}

						return;
					}

					var label = existing || document.createElement( 'span' );
					label.className = 'wqms-store-option__detail wqms-store-option__distance';
					label.textContent = store.distance + ' km';

					if ( ! existing ) {
						body.appendChild( label );
					}
				} );

				setStatus( '' );
				markPending( results[ 0 ].id );
			} )
			.catch( function ( error ) {
				busy = false;
				setStatus( ( error && error.message ) || i18n.failed || '' );
			} );
	}

	/**
	 * Render locator results.
	 *
	 * @param {Element} root    The locator wrapper.
	 * @param {Array}   results Stores, nearest first.
	 */
	function renderResults( root, results ) {
		var list = root.querySelector( '[data-wqms-locator-results]' );

		if ( ! list ) {
			return;
		}

		list.innerHTML = '';

		results.forEach( function ( store ) {
			var item = document.createElement( 'li' );
			item.className = 'wqms-locator__result';

			var name = document.createElement( 'span' );
			name.className = 'wqms-locator__name';
			name.textContent = store.name;
			item.appendChild( name );

			if ( null !== store.distance && undefined !== store.distance ) {
				var distance = document.createElement( 'span' );
				distance.className = 'wqms-locator__distance';
				distance.textContent = store.distance + ' km';
				item.appendChild( distance );
			}

			[ 'address', 'phone', 'status' ].forEach( function ( key ) {
				if ( ! store[ key ] ) {
					return;
				}

				var line = document.createElement( 'span' );
				line.className = 'wqms-locator__line' + ( 'status' === key ? ( store.is_open ? ' wqms-open' : ' wqms-closed' ) : '' );
				line.textContent = store[ key ];
				item.appendChild( line );
			} );

			var choose = document.createElement( 'button' );
			choose.type = 'button';
			choose.className = 'wqms-locator__choose';
			choose.setAttribute( 'data-wqms-store-choice', store.id );
			choose.textContent = i18n.chooseStore || 'Select store';
			item.appendChild( choose );

			list.appendChild( item );
		} );
	}

	/**
	 * Run a locator search.
	 *
	 * @param {Element} root The locator wrapper.
	 */
	function findStores( root ) {
		var input = root.querySelector( '[data-wqms-locator-input]' );
		var message = root.querySelector( '[data-wqms-locator-message]' );

		if ( ! input || busy ) {
			return;
		}

		busy = true;

		if ( message ) {
			message.textContent = i18n.searching || '';
		}

		post( 'wqms_find_stores', {
			postcode: input.value,
			limit: root.getAttribute( 'data-wqms-locator-limit' ) || 0,
		} )
			.then( function ( result ) {
				busy = false;

				if ( message ) {
					message.textContent = result.message || '';
				}

				renderResults( root, result.results || [] );
			} )
			.catch( function ( error ) {
				busy = false;

				if ( message ) {
					message.textContent = ( error && error.message ) || i18n.failed || '';
				}

				renderResults( root, [] );
			} );
	}

	/**
	 * Wire up the chooser.
	 */
	function init() {
		document.addEventListener( 'submit', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var form = event.target.closest( '[data-wqms-locator-form]' );

			if ( ! form ) {
				return;
			}

			event.preventDefault();

			var root = form.closest( '[data-wqms-locator]' );

			if ( root ) {
				findStores( root );
			}
		} );

		document.addEventListener( 'change', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var radio = event.target.closest( '[data-wqms-store-radio]' );

			if ( radio && radio.checked ) {
				markPending( radio.value );
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			// Opening and closing a card's hours must not pick the store.
			if ( event.target.closest( '[data-wqms-hours-panel]' ) ) {
				return;
			}

			// Picking a card only marks it; Continue commits it.
			var option = event.target.closest( '[data-wqms-store-option]' );

			if ( option ) {
				markPending( option.getAttribute( 'data-wqms-store-option' ) );

				return;
			}

			if ( event.target.closest( '[data-wqms-store-continue]' ) ) {
				event.preventDefault();

				// Borrowed by another feature: hand the store over, change nothing on the site.
				if ( chooser ) {
					var picked = pending;
					var handOver = chooser.onSelect;

					closeModal();

					if ( picked ) {
						handOver( picked );
					}

					return;
				}

				selectStore( pending );

				return;
			}

			if ( event.target.closest( '[data-wqms-store-search]' ) ) {
				event.preventDefault();
				searchFromModal();

				return;
			}

			if ( event.target.closest( '[data-wqms-store-later]' ) ) {
				event.preventDefault();
				rememberDeferral();
				closeModal();

				return;
			}

			// Keep the basket as it is; the cart and checkout explain what is wrong.
			if ( event.target.closest( '[data-wqms-store-keep]' ) ) {
				event.preventDefault();
				reload();

				return;
			}

			if ( event.target.closest( '[data-wqms-store-remove]' ) ) {
				event.preventDefault();
				removeUnavailable();

				return;
			}

			// "Change store" on the cart and checkout banner.
			if ( event.target.closest( '[data-wqms-store-change]' ) ) {
				event.preventDefault();
				openModal( hasSelection() );

				return;
			}

			if ( event.target.closest( '[data-wqms-store-close]' ) || event.target.closest( '.wqms-store-modal__backdrop' ) ) {
				event.preventDefault();

				if ( chooser || hasSelection() ) {
					closeModal();
				}
			}
		} );

		// Enter in the postcode box searches rather than submitting anything.
		document.addEventListener( 'keypress', function ( event ) {
			if ( 'Enter' !== event.key || ! event.target.closest ) {
				return;
			}

			if ( event.target.closest( '[data-wqms-store-postcode]' ) ) {
				event.preventDefault();
				searchFromModal();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ( chooser || hasSelection() ) ) {
				closeModal();
			}
		} );

		if ( data.promptOnce && ! hasSelection() && ! deferred() ) {
			openModal( false );
		}

		watchPaymentNotice();
	}

	/* ---------------------------------------------------------------------
	 * Payment section notice
	 * ------------------------------------------------------------------ */

	var WC_NOTICE = '.wc-block-checkout__no-payment-methods-notice';
	var OUR_NOTICE = 'wqms-payment-notice';

	/**
	 * Build a notice that matches WooCommerce's own, in its informational form.
	 *
	 * The classes are WooCommerce's, so it inherits the checkout's spacing,
	 * border, icon treatment and colours with no styling of our own.
	 *
	 * @param {string} message Text to show.
	 * @return {Element} The notice.
	 */
	function buildNotice( message ) {
		var notice = document.createElement( 'div' );
		notice.className = 'wc-block-components-notice-banner is-info ' + OUR_NOTICE;

		var icon = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		icon.setAttribute( 'viewBox', '0 0 24 24' );
		icon.setAttribute( 'width', '24' );
		icon.setAttribute( 'height', '24' );
		icon.setAttribute( 'aria-hidden', 'true' );
		icon.setAttribute( 'focusable', 'false' );

		var path = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
		path.setAttribute( 'd', 'M12 3.2c-4.8 0-8.8 3.9-8.8 8.8 0 4.8 3.9 8.8 8.8 8.8 4.8 0 8.8-3.9 8.8-8.8 0-4.8-4-8.8-8.8-8.8zm0 16c-4 0-7.2-3.3-7.2-7.2C4.8 8 8 4.8 12 4.8s7.2 3.3 7.2 7.2c0 4-3.2 7.2-7.2 7.2zM11 17h2v-6h-2v6zm0-8h2V7h-2v2z' );
		icon.appendChild( path );

		var content = document.createElement( 'div' );
		content.className = 'wc-block-components-notice-banner__content';
		content.textContent = message;

		notice.appendChild( icon );
		notice.appendChild( content );

		return notice;
	}

	/**
	 * Say why there are no payment methods, when the reason is the pickup store.
	 *
	 * WooCommerce renders "There are no payment methods available. Please contact
	 * us for help placing your order." whenever the list is empty. When the only
	 * gateway is this one and the cart has no resolved store, that is both
	 * alarming and unhelpful: nothing has failed, and the customer can fix it
	 * themselves. The server works out whether that is the case and what to say;
	 * an empty message means leave WooCommerce's wording alone.
	 *
	 * The checkout re-renders as the customer types, so this runs again on every
	 * change rather than once.
	 *
	 * @return void
	 */
	function syncPaymentNotice() {
		if ( ! data.paymentNotice ) {
			return;
		}

		var theirs = document.querySelector( WC_NOTICE );
		var ours = document.querySelector( '.' + OUR_NOTICE );

		if ( ! theirs ) {
			// Payment methods are available again; take ours back down.
			if ( ours && ours.parentNode ) {
				ours.parentNode.removeChild( ours );
			}

			return;
		}

		theirs.hidden = true;

		if ( ours ) {
			return;
		}

		theirs.parentNode.insertBefore( buildNotice( data.paymentNotice ), theirs );
	}

	/**
	 * Keep the notice in step with the checkout as React re-renders it.
	 *
	 * @return void
	 */
	function watchPaymentNotice() {
		var checkout = document.querySelector( '.wc-block-checkout' );

		if ( ! checkout || ! data.paymentNotice ) {
			return;
		}

		syncPaymentNotice();

		if ( ! window.MutationObserver ) {
			return;
		}

		new window.MutationObserver( syncPaymentNotice ).observe( checkout, {
			childList: true,
			subtree: true,
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
