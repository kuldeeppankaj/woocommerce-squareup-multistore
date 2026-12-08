/**
 * Square Multi-Store settings screen.
 *
 * Tab panels over a single form, a copy button for the Square URLs, and a
 * reveal toggle for secret fields. No functional behaviour: every field still
 * submits with the one Save, exactly as before.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	/**
	 * Show one tab and hide the rest.
	 *
	 * @param {string} id Tab identifier.
	 */
	function showTab( id ) {
		var tabs = document.querySelectorAll( '[data-wqms-tab]' );
		var found = false;

		tabs.forEach( function ( tab ) {
			var isActive = tab.getAttribute( 'data-wqms-tab' ) === id;
			var panel = document.getElementById( 'wqms-panel-' + tab.getAttribute( 'data-wqms-tab' ) );

			tab.classList.toggle( 'nav-tab-active', isActive );
			tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
			tab.setAttribute( 'tabindex', isActive ? '0' : '-1' );

			if ( panel ) {
				panel.hidden = ! isActive;
			}

			if ( isActive ) {
				found = true;
			}
		} );

		return found;
	}

	/**
	 * The tab identifiers, in order.
	 *
	 * @return {Array} Identifiers.
	 */
	function tabIds() {
		return Array.prototype.map.call(
			document.querySelectorAll( '[data-wqms-tab]' ),
			function ( tab ) {
				return tab.getAttribute( 'data-wqms-tab' );
			}
		);
	}

	/**
	 * Move focus and selection to a tab by index, wrapping at both ends.
	 *
	 * @param {number} index Target index.
	 */
	function focusTab( index ) {
		var ids = tabIds();

		if ( ! ids.length ) {
			return;
		}

		var wrapped = ( index + ids.length ) % ids.length;

		showTab( ids[ wrapped ] );

		var tab = document.querySelector( '[data-wqms-tab="' + ids[ wrapped ] + '"]' );

		if ( tab ) {
			tab.focus();
		}
	}

	/**
	 * Copy a field's value to the clipboard.
	 *
	 * @param {Element} button The copy button.
	 */
	function copyField( button ) {
		var field = document.getElementById( button.getAttribute( 'data-wqms-copy' ) );

		if ( ! field ) {
			return;
		}

		var done = function () {
			var original = button.textContent;
			button.textContent = button.getAttribute( 'data-label-copied' ) || 'Copied';

			window.setTimeout( function () {
				button.textContent = original;
			}, 2000 );
		};

		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( field.value ).then( done ).catch( function () {
				field.select();
			} );

			return;
		}

		// Older browsers: select the text so it can be copied by hand.
		field.select();
		field.setSelectionRange( 0, field.value.length );
	}

	/**
	 * Toggle a secret field between hidden and visible.
	 *
	 * Only ever reveals what the administrator has just typed: the stored value
	 * is never rendered into the page.
	 *
	 * @param {Element} button The toggle button.
	 */
	function toggleSecret( button ) {
		var field = document.getElementById( button.getAttribute( 'data-wqms-reveal' ) );

		if ( ! field ) {
			return;
		}

		var reveal = 'password' === field.type;

		field.type = reveal ? 'text' : 'password';
		button.setAttribute( 'aria-pressed', reveal ? 'true' : 'false' );
		button.textContent = reveal
			? button.getAttribute( 'data-label-hide' )
			: button.getAttribute( 'data-label-show' );
	}

	/**
	 * Open whatever the URL's fragment refers to.
	 *
	 * The fragment is not always a tab: store actions redirect back with an
	 * anchor for the store they acted on, e.g. #wqms-store-bankstown. Passing
	 * that to showTab() matches nothing, which would hide every panel and leave
	 * the page blank — so an unmatched fragment falls back to the panel that
	 * actually contains the element, and finally to the first tab.
	 */
	function openFromHash() {
		var ids = tabIds();

		if ( ! ids.length ) {
			return;
		}

		var hash = window.location.hash.replace( '#', '' );

		if ( ! hash ) {
			showTab( ids[ 0 ] );

			return;
		}

		if ( showTab( hash ) ) {
			return;
		}

		var target = document.getElementById( hash );
		var panel = target ? target.closest( '.wqms-panel' ) : null;

		if ( panel ) {
			showTab( panel.id.replace( 'wqms-panel-', '' ) );
			target.scrollIntoView( { block: 'center' } );

			return;
		}

		// Nothing on the page matches; never leave every panel hidden.
		showTab( ids[ 0 ] );
	}

	/**
	 * Wire the screen up.
	 */
	function init() {
		if ( ! document.querySelector( '.wqms-settings' ) ) {
			return;
		}

		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var tab = event.target.closest( '[data-wqms-tab]' );

			if ( tab ) {
				event.preventDefault();
				showTab( tab.getAttribute( 'data-wqms-tab' ) );
				window.history.replaceState( null, '', '#' + tab.getAttribute( 'data-wqms-tab' ) );

				return;
			}

			var link = event.target.closest( '[data-wqms-tab-link]' );

			if ( link ) {
				event.preventDefault();
				showTab( link.getAttribute( 'data-wqms-tab-link' ) );
				window.history.replaceState( null, '', '#' + link.getAttribute( 'data-wqms-tab-link' ) );

				return;
			}

			var copy = event.target.closest( '[data-wqms-copy]' );

			if ( copy ) {
				event.preventDefault();
				copyField( copy );

				return;
			}

			var reveal = event.target.closest( '[data-wqms-reveal]' );

			if ( reveal ) {
				event.preventDefault();
				toggleSecret( reveal );
			}
		} );

		// Arrow-key navigation between tabs, as expected of a tablist.
		document.addEventListener( 'keydown', function ( event ) {
			if ( ! event.target.closest || ! event.target.closest( '[data-wqms-tab]' ) ) {
				return;
			}

			var ids = tabIds();
			var current = ids.indexOf( event.target.getAttribute( 'data-wqms-tab' ) );

			if ( -1 === current ) {
				return;
			}

			if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
				event.preventDefault();
				focusTab( current + 1 );
			} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				focusTab( current - 1 );
			} else if ( 'Home' === event.key ) {
				event.preventDefault();
				focusTab( 0 );
			} else if ( 'End' === event.key ) {
				event.preventDefault();
				focusTab( ids.length - 1 );
			}
		} );

		/*
		 * The postcode file rides along with the ordinary settings save, so the
		 * WooCommerce form needs an encoding that can carry it. Applied only once
		 * a file has actually been chosen: every other save keeps the plain
		 * encoding WooCommerce expects.
		 */
		document.addEventListener( 'change', function ( event ) {
			if ( ! event.target.closest || ! event.target.closest( '[data-wqms-upload]' ) ) {
				return;
			}

			var form = document.getElementById( 'mainform' );

			if ( form && event.target.files && event.target.files.length ) {
				form.setAttribute( 'enctype', 'multipart/form-data' );
			}
		} );

		/*
		 * Switching to Production is the one change here that can touch real money,
		 * so it asks first. Declining puts the selector back; nothing is saved
		 * until Save changes is pressed either way.
		 */
		var environment = document.querySelector( '[data-wqms-confirm-production]' );

		if ( environment ) {
			var previous = environment.value;

			environment.addEventListener( 'change', function () {
				if ( 'production' === environment.value && 'production' !== previous &&
					! window.confirm( environment.getAttribute( 'data-wqms-confirm-production' ) ) ) {
					environment.value = previous;
					return;
				}

				previous = environment.value;
			} );
		}

		openFromHash();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
