/**
 * Loads Tailwind's browser script for the plugin's settings screen, configures it, and copes with it not being available.
 *
 * Why this file loads the script instead of WordPress doing it: a script tag WordPress prints (even a deferred one) holds back the
 * page's "DOM ready" event until it has downloaded, and the plugin's own scripts (tabs, editors) and jQuery's ready handlers wait
 * for that event. A slow or blocked CDN would then leave the whole settings page dead. Here the script is added as an async
 * script, which never delays anything: the page works at once, and only the styling waits for the download.
 *
 * Tailwind reads its settings from `tailwind.config`, and only when they are set AFTER its script has run: set earlier they are
 * ignored and Tailwind would apply its own reset to the whole of wp-admin. So they are set in the script's load handler, and
 * Tailwind then writes its styles once, already scoped:
 *
 * - prefix "tw-": no class can collide with WordPress, WooCommerce or another plugin.
 * - important ".wqms-ui": every utility is scoped under the settings page's wrapper, so nothing outside it can change.
 * - preflight off: Tailwind's reset would restyle all of wp-admin.
 *
 * Until the styles exist the wrapper carries `data-tw-pending` (see admin-ui.css), which keeps it invisible so it does not flash
 * unstyled. It is revealed as soon as a Tailwind utility is really applied. If the CDN is blocked or down, it is revealed anyway
 * after a couple of seconds with a notice saying why: the screen then looks plain, but every button and field still works (and if
 * the script arrives later, it styles the page and the notice goes).
 */
( function () {
	'use strict';

	var settings = window.wqmsTailwind || {};
	var i18n = settings.i18n || {};
	var loaded = false;
	var failed = false;
	var notice = null;

	var config = {
		prefix: 'tw-',
		important: '.wqms-ui',
		corePlugins: { preflight: false },
		theme: {
			extend: {
				colors: {
					brand: { 50: '#eef1ff', 100: '#dfe5ff', 500: '#3858e9', 600: '#2f4ad0', 700: '#2740b3' },
					ink: { 900: '#1d2327', 700: '#3c434a', 500: '#646970', 300: '#c3c4c7', 200: '#dcdcde', 100: '#f0f0f1', 50: '#f6f7f7' }
				},
				boxShadow: { card: '0 1px 2px rgba(16,24,40,.05)', lift: '0 6px 18px rgba(16,24,40,.10)' }
			}
		}
	};

	/* 1. Start the download now, without holding anything up. */
	if ( settings.src ) {
		var script = document.createElement( 'script' );

		script.src = settings.src;
		script.async = true;

		script.onload = function () {
			if ( window.tailwind ) {
				window.tailwind.config = config;
				loaded = true;

				if ( notice && notice.parentNode ) { // It arrived after we had given up: the notice no longer applies.
					notice.parentNode.removeChild( notice );
					notice = null;
					document.querySelector( '.wqms-ui' ).removeAttribute( 'data-tw-failed' );
				}
			} else {
				failed = true;
			}
		};

		script.onerror = function () {
			failed = true;
		};

		( document.head || document.documentElement ).appendChild( script );
	} else {
		failed = true;
	}

	/* 2. Once the page exists, reveal it when the styles are in, or say why they are not. */
	function whenPageExists() {
		var root = document.querySelector( '.wqms-ui[data-tw-pending]' );
		var probe;
		var tries = 0;
		var revealed = false;

		if ( ! root ) {
			return;
		}

		function reveal() {
			revealed = true;
			root.removeAttribute( 'data-tw-pending' );
		}

		function giveUp() {
			reveal();
			root.setAttribute( 'data-tw-failed', '' ); // Lets admin-ui.css keep the icons icon-sized without Tailwind.

			notice = document.createElement( 'div' );
			notice.className = 'wqms-tw-fallback';
			notice.setAttribute( 'role', 'alert' );
			notice.textContent = i18n.unavailable || 'The styling for this screen could not be loaded from cdn.tailwindcss.com, so it looks plain. Everything still works. Check that your network, firewall or browser is not blocking that address.';
			root.insertBefore( notice, root.firstChild );
		}

		// A throwaway element with a utility class: when it is really hidden, Tailwind's styles are in.
		probe = document.createElement( 'i' );
		probe.className = 'tw-hidden';
		probe.setAttribute( 'aria-hidden', 'true' );
		root.appendChild( probe );

		( function check() {
			if ( revealed ) {
				return;
			}

			if ( loaded && window.getComputedStyle( probe ).display === 'none' ) {
				probe.parentNode.removeChild( probe );
				reveal();
				return;
			}

			tries++;

			if ( failed || tries > 80 ) { // About 2.4 seconds.
				probe.parentNode.removeChild( probe );
				giveUp();
				return;
			}

			window.setTimeout( check, 30 );
		}() );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', whenPageExists );
	} else {
		whenPageExists();
	}
}() );
