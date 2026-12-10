/*
 * Order review: the pop-up and the compact form.
 *
 *  - "Rate Your Order" in the My Account orders list opens a pop-up with the form (no page change). Without JavaScript, or
 *    in a browser without <dialog>, the link works as before and opens the standalone review page.
 *  - Any form marked [data-mor-form] (in the pop-up now, inline on pages later) is sent by AJAX and replaced in place by a
 *    thank-you. Without JavaScript it posts to the standalone page.
 *
 * The server decides who may review and whether the review is accepted; this file only carries the data.
 */
( function () {
	'use strict';

	var cfg = window.manoushReview;

	if ( ! cfg || ! window.fetch ) {
		return;
	}

	var dialog = null;
	var trigger = null;

	// Lets the stylesheet show the Cancel button, which only works with JavaScript.
	document.documentElement.classList.add( 'mor-js' );

	function stars( rating ) {
		var n = Math.max( 0, Math.min( 5, parseInt( rating, 10 ) || 0 ) );

		return new Array( n + 1 ).join( '★' ) + new Array( 6 - n ).join( '☆' );
	}

	function focusTitle( root ) {
		var title = root && root.querySelector ? root.querySelector( '.mor-c__title' ) : null;

		if ( title ) {
			title.focus( { preventScroll: true } );
		}
	}

	function message( text, isError ) {
		var p = document.createElement( 'p' );

		p.className = 'mor-c-loading' + ( isError ? ' mor-c-loading--error' : '' );
		p.textContent = text;

		return p;
	}

	/* ------------------------------------------------------------ Pop-up */

	function ensureDialog() {
		if ( dialog ) {
			return dialog;
		}

		dialog = document.createElement( 'dialog' );
		dialog.className = 'mor-c-dialog';
		dialog.setAttribute( 'aria-label', cfg.i18n.title );
		dialog.innerHTML = '<button type="button" class="mor-c-dialog__close" data-mor-close></button><div class="mor-c-dialog__body" data-mor-body></div>';

		var close = dialog.querySelector( '.mor-c-dialog__close' );

		close.setAttribute( 'aria-label', cfg.i18n.close );
		close.textContent = '×';

		document.body.appendChild( dialog );

		// A click on the dark area around the card closes it.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );

		dialog.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'mor-c-lock' );
		} );

		return dialog;
	}

	function openDialog( order, key, link ) {
		var d = ensureDialog();
		var body = d.querySelector( '[data-mor-body]' );
		var data = new URLSearchParams();

		trigger = link;
		body.textContent = '';
		body.appendChild( message( cfg.i18n.loading, false ) );

		document.documentElement.classList.add( 'mor-c-lock' );
		d.showModal();

		data.append( 'action', 'manoush_or_form' );
		data.append( 'order', order );
		data.append( 'key', key );

		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( res && res.success ) {
					body.innerHTML = res.data.html; // Built and escaped by the server.
					focusTitle( body );

					if ( 'done' === res.data.state && trigger ) {
						markReviewed( trigger, res.data.rating );
					}

					return;
				}

				body.textContent = '';
				body.appendChild( message( res && res.data && res.data.message ? res.data.message : cfg.i18n.failed, true ) );
			} )
			.catch( function () {
				body.textContent = '';
				body.appendChild( message( cfg.i18n.failed, true ) );
			} );
	}

	// The button in the orders list becomes the customer's stars.
	function markReviewed( link, rating ) {
		if ( ! link || ! link.parentNode ) {
			return;
		}

		var chip = document.createElement( 'span' );
		var s = document.createElement( 'span' );

		chip.className = 'mor-c-chip';
		s.setAttribute( 'aria-hidden', 'true' );
		s.textContent = stars( rating );
		chip.appendChild( s );
		chip.appendChild( document.createTextNode( ' ' + cfg.i18n.reviewed ) );

		link.replaceWith( chip );
		trigger = null;
	}

	/* ------------------------------------------------------------- Events */

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( 'a.manoush_rate' ) : null;

		if ( link && 'function' === typeof HTMLDialogElement ) {
			var url;

			try {
				url = new URL( link.href, window.location.href );
			} catch ( err ) {
				return; // Not a link we can read: let it open the standalone page.
			}

			var order = url.searchParams.get( 'order' );

			if ( order ) {
				e.preventDefault();
				openDialog( order, url.searchParams.get( 'key' ) || '', link );
			}

			return;
		}

		// Cancel: closes the pop-up; on a page it clears the form (stars and text) so nothing is half-sent.
		var cancel = e.target.closest ? e.target.closest( '[data-mor-cancel]' ) : null;

		if ( cancel ) {
			if ( dialog && dialog.contains( cancel ) ) {
				dialog.close();

				return;
			}

			var cform = cancel.closest( 'form' );

			if ( cform ) {
				var chint = cform.querySelector( '[data-mor-hint]' );
				var ccount = cform.querySelector( '[data-mor-count]' );
				var cerr = cform.querySelector( '[data-mor-error]' );

				cform.reset();
				cform.querySelectorAll( '.mor-c__stars input' ).forEach( function ( input ) {
					input.checked = false;
				} );

				if ( chint ) {
					chint.textContent = ' ';
				}

				if ( ccount ) {
					ccount.textContent = '0 / ' + ccount.getAttribute( 'data-max' );
				}

				if ( cerr ) {
					cerr.hidden = true;
				}
			}

			return;
		}

		var closer = e.target.closest ? e.target.closest( '[data-mor-close]' ) : null;

		if ( closer && dialog && dialog.contains( closer ) ) {
			dialog.close();
		}
	} );

	// Stars: the word under them ("Very good"), and the missing-stars message goes away.
	document.addEventListener( 'change', function ( e ) {
		var input = e.target;

		if ( ! input.matches || ! input.matches( '.mor-c__stars input' ) ) {
			return;
		}

		var form = input.closest( 'form' );
		var hint = form.querySelector( '[data-mor-hint]' );
		var err = form.querySelector( '[data-mor-error]' );

		hint.textContent = input.getAttribute( 'data-label' ) || '';

		if ( err ) {
			err.hidden = true;
		}
	} );

	// Comment counter.
	document.addEventListener( 'input', function ( e ) {
		var area = e.target;

		if ( ! area.matches || ! area.matches( '[data-mor-form] textarea' ) ) {
			return;
		}

		var count = area.closest( 'form' ).querySelector( '[data-mor-count]' );

		if ( count ) {
			count.textContent = area.value.length + ' / ' + count.getAttribute( 'data-max' );
		}
	} );

	// Sending.
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;

		if ( ! form.matches || ! form.matches( '[data-mor-form]' ) ) {
			return;
		}

		e.preventDefault();

		var chosen = form.querySelector( 'input[name="manoush_rating"]:checked' );
		var err = form.querySelector( '[data-mor-error]' );
		var button = form.querySelector( '[data-mor-submit]' );

		function fail( text ) {
			err.textContent = text;
			err.hidden = false;
			button.disabled = false;
			button.textContent = button.getAttribute( 'data-label' );
		}

		if ( ! chosen ) {
			err.textContent = cfg.i18n.noStars;
			err.hidden = false;

			var first = form.querySelector( '.mor-c__stars input' );

			if ( first ) {
				first.focus();
			}

			return;
		}

		err.hidden = true;
		button.setAttribute( 'data-label', button.textContent );
		button.disabled = true;
		button.textContent = cfg.i18n.sending;

		var data = new FormData( form );

		data.append( 'action', 'manoush_or_submit' );

		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! ( res && res.success ) ) {
					fail( res && res.data && res.data.message ? res.data.message : cfg.i18n.failed );

					return;
				}

				var host = form.closest( '[data-mor-host]' );
				var holder = document.createElement( 'div' );

				holder.innerHTML = res.data.html; // Built and escaped by the server.

				var fresh = holder.firstElementChild;

				host.replaceWith( fresh );
				focusTitle( fresh );

				if ( trigger && dialog && dialog.contains( fresh ) ) {
					markReviewed( trigger, res.data.rating );
				}
			} )
			.catch( function () {
				fail( cfg.i18n.failed );
			} );
	} );
}() );
