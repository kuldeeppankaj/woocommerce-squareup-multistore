/**
 * Account form: Sign in / Create account tabs, and a Forgot password view.
 *
 * Sign in and Create account run the same emailed-code flow against the same
 * server endpoints. Forgot password is not a tab: it opens from the "Forgot
 * password?" link in the password form and asks WooCommerce for its reset email.
 * Every view is already in the page and only shown or hidden here, with the
 * `hidden` attribute. Without JavaScript the forms still post to WooCommerce.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var config = window.wqmsAuth;

	if ( ! config ) {
		return;
	}

	function post( action, data ) {
		var body = new URLSearchParams();

		body.append( 'action', action );
		body.append( 'nonce', config.nonce );

		Object.keys( data ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function busy( form, label ) {
		var button = form.querySelector( '[data-wqms-auth-submit]' );

		if ( ! button ) {
			return function () {};
		}

		var original = button.textContent;

		button.disabled = true;
		button.textContent = label;

		return function () {
			button.disabled = false;
			button.textContent = original;
		};
	}

	function init( root ) {
		// Never set a form up twice: its handlers would then run twice per click.
		if ( root.hasAttribute( 'data-wqms-ready' ) ) {
			return;
		}

		root.setAttribute( 'data-wqms-ready', '1' );

		var message = root.querySelector( '[data-wqms-auth-message]' );
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '[data-wqms-tab]' ) );
		var panels = {};

		root.querySelectorAll( '[data-wqms-panel]' ).forEach( function ( panel ) {
			panels[ panel.getAttribute( 'data-wqms-panel' ) ] = panel;
		} );

		function say( text, isError ) {
			message.textContent = text || '';
			message.classList.toggle( 'is-error', !! isError );
		}

		function fail( res ) {
			say( res && res.data && res.data.message ? res.data.message : config.i18n.network, true );
		}

		/* ----------------------------------------------------------- tabs */

		function isTab( name ) {
			return tabs.some( function ( tab ) {
				return tab.getAttribute( 'data-wqms-tab' ) === name;
			} );
		}

		// Opens a view. A tab view highlights its tab; the Forgot password view is not a
		// tab, so while it is open no tab is highlighted and the first stays reachable.
		function showTab( name, focusTab ) {
			if ( ! panels[ name ] ) {
				return;
			}

			var onTab = isTab( name );

			tabs.forEach( function ( tab, index ) {
				var on = tab.getAttribute( 'data-wqms-tab' ) === name;

				tab.classList.toggle( 'is-active', on );
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on || ( ! onTab && 0 === index ) ? 0 : -1;

				if ( on && focusTab ) {
					tab.focus();
				}
			} );

			Object.keys( panels ).forEach( function ( key ) {
				var on = key === name;

				panels[ key ].hidden = ! on;
				panels[ key ].classList.toggle( 'is-active', on );
			} );

			say( '' );

			if ( ! onTab ) {
				var field = panels[ name ].querySelector( 'input:not([type="hidden"])' );

				if ( field ) {
					field.focus();
				}
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function () {
				showTab( tab.getAttribute( 'data-wqms-tab' ), false );
			} );

			// Arrow keys move between tabs, as for any tab list.
			tab.addEventListener( 'keydown', function ( event ) {
				var next = null;

				if ( 'ArrowRight' === event.key ) {
					next = tabs[ ( index + 1 ) % tabs.length ];
				} else if ( 'ArrowLeft' === event.key ) {
					next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
				} else if ( 'Home' === event.key ) {
					next = tabs[ 0 ];
				} else if ( 'End' === event.key ) {
					next = tabs[ tabs.length - 1 ];
				}

				if ( next ) {
					event.preventDefault();
					showTab( next.getAttribute( 'data-wqms-tab' ), true );
				}
			} );
		} );

		// Links that open a view, such as "Forgot password?" and "Back to sign in".
		root.querySelectorAll( '[data-wqms-tab-link]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				showTab( link.getAttribute( 'data-wqms-tab-link' ), false );
			} );
		} );

		/* ------------------------------------------- email code flows */

		function initOtp( panel ) {
			var otp = panel.querySelector( '[data-wqms-auth-otp]' );
			var passwordPanel = panel.querySelector( '[data-wqms-auth-password]' );
			var intent = otp.getAttribute( 'data-wqms-intent' );
			var steps = {};
			var email = '';

			panel.querySelectorAll( '[data-wqms-auth-step]' ).forEach( function ( form ) {
				steps[ form.getAttribute( 'data-wqms-auth-step' ) ] = form;
			} );

			function show( name ) {
				Object.keys( steps ).forEach( function ( key ) {
					steps[ key ].hidden = key !== name;
				} );

				var field = steps[ name ].querySelector( 'input:not([type="hidden"]):not([type="checkbox"])' );

				if ( field ) {
					field.focus();
				}
			}

			function sendCode( form, label ) {
				var done = busy( form, label );

				say( '' );

				return post( config.actions.send, { email: email } ).then( function ( res ) {
					done();

					if ( res.success ) {
						say( res.data.message, false );
						show( 'code' );
					} else {
						fail( res );
					}
				} ).catch( function () {
					done();
					say( config.i18n.network, true );
				} );
			}

			steps.email.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				email = steps.email.elements.email.value.trim();
				sendCode( steps.email, config.i18n.sending );
			} );

			steps.code.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var done = busy( steps.code, config.i18n.checking );

				say( '' );

				post( config.actions.verify, { email: email, code: steps.code.elements.code.value } ).then( function ( res ) {
					if ( ! res.success ) {
						done();
						fail( res );

						return;
					}

					if ( 'logged_in' === res.data.status ) {
						// Create account with an email that already has one signs in; say so briefly.
						if ( res.data.existing && 'signup' === intent ) {
							say( config.i18n.existing, false );
							window.setTimeout( function () {
								window.location.href = res.data.redirect;
							}, 900 );

							return;
						}

						window.location.href = res.data.redirect;

						return;
					}

					// No account: nobody is signed in. They add their details to create one.
					done();
					steps.register.elements.token.value = res.data.token;
					say( 'signin' === intent ? config.i18n.noAccount : '', false );
					show( 'register' );
				} ).catch( function () {
					done();
					say( config.i18n.network, true );
				} );
			} );

			steps.register.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var form = steps.register;
				var done = busy( form, config.i18n.creating );

				say( '' );

				post( config.actions.register, {
					token: form.elements.token.value,
					first_name: form.elements.first_name.value,
					last_name: form.elements.last_name.value,
					mobile: form.elements.mobile.value,
					consent: form.elements.consent && form.elements.consent.checked ? '1' : ''
				} ).then( function ( res ) {
					if ( res.success ) {
						window.location.href = res.data.redirect;

						return;
					}

					done();

					// A rejected submission comes with a fresh token so it can be corrected.
					if ( res.data && res.data.token ) {
						form.elements.token.value = res.data.token;
					}

					fail( res );
				} ).catch( function () {
					done();
					say( config.i18n.network, true );
				} );
			} );

			panel.querySelector( '[data-wqms-auth-resend]' ).addEventListener( 'click', function ( event ) {
				event.preventDefault();
				sendCode( steps.code, config.i18n.sending );
			} );

			panel.querySelector( '[data-wqms-auth-back]' ).addEventListener( 'click', function ( event ) {
				event.preventDefault();
				say( '' );
				show( 'email' );
			} );

			// Password sign-in lives inside the Sign in tab only.
			var toPassword = panel.querySelector( '[data-wqms-auth-show-password]' );
			var toOtp = panel.querySelector( '[data-wqms-auth-show-otp]' );

			if ( toPassword && passwordPanel ) {
				toPassword.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					say( '' );
					otp.hidden = true;
					passwordPanel.hidden = false;
					passwordPanel.querySelector( 'input[name="username"]' ).focus();
				} );
			}

			if ( toOtp && passwordPanel ) {
				toOtp.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					passwordPanel.hidden = true;
					otp.hidden = false;
					show( 'email' );
				} );
			}
		}

		/* -------------------------------------------- forgot password */

		function initForgot( panel ) {
			var form = panel.querySelector( '[data-wqms-forgot]' );

			if ( ! form ) {
				return;
			}

			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var done = busy( form, config.i18n.sending );

				say( '' );

				post( config.actions.forgot, { user_login: form.elements.user_login.value.trim() } ).then( function ( res ) {
					done();

					if ( res.success ) {
						say( res.data.message, false );
						form.elements.user_login.value = '';
					} else {
						fail( res );
					}
				} ).catch( function () {
					done();
					say( config.i18n.network, true );
				} );
			} );
		}

		[ 'signin', 'signup' ].forEach( function ( name ) {
			if ( panels[ name ] ) {
				initOtp( panels[ name ] );
			}
		} );

		if ( panels.forgot ) {
			initForgot( panels.forgot );
		}

		// A link such as /my-account/#signup opens that tab. Forgot password is never opened from the address.
		var wanted = window.location.hash.replace( '#', '' );

		if ( isTab( wanted ) ) {
			showTab( wanted, false );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-wqms-auth]' ).forEach( init );
	} );
}() );
