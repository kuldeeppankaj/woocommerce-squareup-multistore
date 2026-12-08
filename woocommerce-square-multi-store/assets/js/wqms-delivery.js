/**
 * Pickup / delivery mode switch.
 *
 * The mode decides nothing on the server beyond which class the page carries,
 * so switching is a class change and a cookie write -- no request, no reload.
 * Both sets of buttons are already in the page; CSS decides which are visible.
 *
 * The page may have been served from a full-page cache in the other mode, so
 * the stored mode is asserted on load rather than trusted from the markup.
 *
 * @package WooCommerce_Square_Multi_Store
 */

( function () {
	'use strict';

	var data = window.wqmsDelivery || {};
	var PICKUP = data.pickup || 'pickup';
	var DELIVERY = data.delivery || 'delivery';
	var STORAGE_KEY = 'wqmsDeliveryMode';

	/**
	 * Read the stored mode, preferring what this browser last chose.
	 *
	 * localStorage outlives the cookie's own lifetime and survives the cookie
	 * being dropped by a cache layer; the cookie is what lets the server render
	 * the right mode first time. Either can be unavailable, so neither is relied on.
	 *
	 * @return {string} A known mode.
	 */
	function storedMode() {
		var stored = null;

		try {
			stored = window.localStorage.getItem( STORAGE_KEY );
		} catch ( e ) {
			// Private browsing can refuse this; the cookie still answers.
		}

		if ( DELIVERY === stored || PICKUP === stored ) {
			return stored;
		}

		return DELIVERY === data.mode ? DELIVERY : PICKUP;
	}

	/**
	 * Tell the server which mode this is.
	 *
	 * The session is what actually decides whether the website checkout is
	 * offered, so this is not optional bookkeeping -- it is the write that makes
	 * the choice real. The visual switch does not wait for it: a failure leaves
	 * the server on the previous mode, and the page corrects itself on the next
	 * load. Failing that way round lands on pickup, which is the mode that lets
	 * the customer buy something.
	 *
	 * @param {string} mode The chosen mode.
	 * @return {Promise} Settled once the server has answered.
	 */
	function push( mode ) {
		if ( ! data.ajaxUrl || ! window.fetch ) {
			return Promise.resolve();
		}

		var body = new window.URLSearchParams();

		body.append( 'action', 'wqms_set_mode' );
		body.append( 'nonce', data.nonce || '' );
		body.append( 'mode', mode );

		return window.fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} ).catch( function () {
			// The next page load re-reads the session and puts this right.
		} );
	}

	/**
	 * Remember the mode in both places, ignoring either refusing.
	 *
	 * @param {string} mode The chosen mode.
	 */
	function remember( mode ) {
		try {
			window.localStorage.setItem( STORAGE_KEY, mode );
		} catch ( e ) {
			// Nothing to do: the cookie below still carries it.
		}

		var path = data.cookiePath || '/';
		var secure = 'https:' === window.location.protocol ? '; secure' : '';

		document.cookie = ( data.cookie || 'wqms_mode' ) + '=' + encodeURIComponent( mode ) +
			'; path=' + path + '; max-age=' + ( 60 * 60 * 24 * 30 ) + '; samesite=lax' + secure;
	}

	/**
	 * Apply a mode to the page and to every switch on it.
	 *
	 * @param {string}  mode  The mode to apply.
	 * @param {boolean} store Whether to remember it and tell the server.
	 * @return {Promise} Settled once the server has been told, if it was.
	 */
	function apply( mode, store ) {
		mode = DELIVERY === mode ? DELIVERY : PICKUP;

		document.body.classList.toggle( 'wqms-mode-' + DELIVERY, DELIVERY === mode );
		document.body.classList.toggle( 'wqms-mode-' + PICKUP, PICKUP === mode );

		var options = document.querySelectorAll( '[data-wqms-mode]' );

		Array.prototype.forEach.call( options, function ( option ) {
			var active = option.getAttribute( 'data-wqms-mode' ) === mode;

			option.classList.toggle( 'is-active', active );
			option.setAttribute( 'aria-checked', active ? 'true' : 'false' );
			option.setAttribute( 'tabindex', active ? '0' : '-1' );
		} );

		if ( ! store ) {
			return Promise.resolve();
		}

		remember( mode );

		return push( mode );
	}

	/**
	 * The current mode, read from the page rather than held in a variable, so
	 * two switches on one page cannot disagree.
	 *
	 * @return {string} A known mode.
	 */
	function currentMode() {
		return document.body.classList.contains( 'wqms-mode-' + DELIVERY ) ? DELIVERY : PICKUP;
	}

	/**
	 * Move focus between the two options with the arrow keys, as a radio group does.
	 *
	 * @param {Element} group   The switch.
	 * @param {number}  offset  -1 or 1.
	 */
	function step( group, offset ) {
		var options = Array.prototype.slice.call( group.querySelectorAll( '[data-wqms-mode]' ) );

		if ( ! options.length ) {
			return;
		}

		var index = options.indexOf( document.activeElement );
		var next = options[ ( ( ( -1 === index ? 0 : index ) + offset ) + options.length ) % options.length ];

		if ( next ) {
			apply( next.getAttribute( 'data-wqms-mode' ), true );
			next.focus();
		}
	}

	/**
	 * Wire the switches up.
	 */
	function init() {
		var stored = storedMode();

		apply( stored, false );

		/*
		 * A page can arrive with the server on one mode and this browser
		 * remembering another -- a new session, an expired one, or a page served
		 * from a cache. The browser's own choice wins, so it is pushed back to
		 * the session before the customer does anything that depends on it.
		 */
		if ( stored !== data.mode ) {
			remember( stored );
			push( stored );
		}

		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var option = event.target.closest( '[data-wqms-mode]' );

			if ( ! option ) {
				return;
			}

			event.preventDefault();

			var reload = option.hasAttribute( 'data-wqms-mode-reload' );

			apply( option.getAttribute( 'data-wqms-mode' ), true ).then( function () {
				// The cart and checkout are rendered by the server against the
				// mode, so switching from there has to fetch them again.
				if ( reload ) {
					window.location.reload();
				}
			} );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var group = event.target.closest( '[data-wqms-mode-switch]' );

			if ( ! group ) {
				return;
			}

			if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
				event.preventDefault();
				step( group, 1 );
			} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				step( group, -1 );
			} else if ( ' ' === event.key || 'Enter' === event.key ) {
				var option = event.target.closest( '[data-wqms-mode]' );

				if ( option ) {
					event.preventDefault();
					apply( option.getAttribute( 'data-wqms-mode' ), true );
				}
			}
		} );

		/*
		 * A hook for analytics. Nothing is sent from here -- the event carries
		 * the platform, the store and the destination, and whoever wants to
		 * record it listens for it.
		 */
		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var link = event.target.closest( '[data-wqms-delivery-platform]' );

			if ( ! link ) {
				return;
			}

			document.dispatchEvent( new CustomEvent( 'wqms-delivery-click', {
				detail: {
					platform: link.getAttribute( 'data-wqms-delivery-platform' ),
					store: link.getAttribute( 'data-wqms-delivery-store' ),
					url: link.getAttribute( 'href' ),
					mode: currentMode()
				}
			} ) );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
