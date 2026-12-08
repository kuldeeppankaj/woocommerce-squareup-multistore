/**
 * Square Web Payments SDK integration for the classic WooCommerce checkout
 * and the order-pay page.
 *
 * Card details are entered inside Square's own iframe and never touch this
 * site. Only the resulting single-use token is submitted to WordPress.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	var data = window.wqmsCheckoutData || {};
	var i18n = data.i18n || {};

	var payments = null;
	var card = null;
	var cardShowsError = false;
	var attachedTo = null;
	var busy = false;
	var failures = 0;
	var MAX_MOUNT_ATTEMPTS = 3;

	var sdkPromise = null;

	/**
	 * Fetch the Square Web Payments SDK, once, on demand.
	 *
	 * Not a WordPress script dependency on purpose: a blocking <script src> to
	 * Square's CDN in the footer holds up every script printed after it, and a
	 * request that hangs rather than fails takes the whole page down with it.
	 * Fetched here, a slow or blocked CDN costs this gateway its card form and
	 * nothing else.
	 *
	 * @return {Promise} Resolves with window.Square, rejects if it cannot load.
	 */
	function loadSdk() {
		if ( window.Square ) {
			return Promise.resolve( window.Square );
		}

		if ( sdkPromise ) {
			return sdkPromise;
		}

		sdkPromise = new Promise( function ( resolve, reject ) {
			if ( ! data.sdkUrl ) {
				reject( new Error( 'No Square SDK URL' ) );

				return;
			}

			var script = document.querySelector( 'script[data-wqms-square-sdk]' );

			if ( ! script ) {
				script = document.createElement( 'script' );
				script.src = data.sdkUrl;
				script.async = true;
				script.setAttribute( 'data-wqms-square-sdk', '' );
				document.head.appendChild( script );
			}

			script.addEventListener( 'load', function () {
				if ( window.Square ) {
					resolve( window.Square );
				} else {
					reject( new Error( 'Square SDK did not initialise' ) );
				}
			} );

			script.addEventListener( 'error', function () {
				sdkPromise = null;
				reject( new Error( 'Square SDK failed to load' ) );
			} );
		} );

		return sdkPromise;
	}

	/**
	 * Show a message in the payment error region.
	 *
	 * @param {string} message Message to display, or an empty string to clear.
	 */
	function showError( message ) {
		var region = document.getElementById( 'wqms-payment-errors' );

		// Square is already showing a red error inside the card form: do not repeat it here.
		if ( message && cardShowsError ) {
			message = '';
		}

		if ( region ) {
			region.textContent = message || '';
		}
	}

	/**
	 * Whether this gateway is the selected payment method.
	 *
	 * @return {boolean} True when selected.
	 */
	function isSelected() {
		var chosen = document.querySelector( 'input[name="payment_method"]:checked' );

		return !! chosen && chosen.value === data.gatewayId;
	}

	/**
	 * Mount the Square card form into the current container.
	 *
	 * WooCommerce replaces the payment fields whenever the checkout updates, so
	 * the form is re-attached when a new container appears.
	 *
	 * @return {Promise<void>} Resolves once attached, or on a handled failure.
	 */
	function mountCard() {
		var container = document.getElementById( 'wqms-card-container' );

		if ( ! container || container === attachedTo ) {
			return Promise.resolve();
		}

		/*
		 * Already working on a container (or tokenizing). When this was a plain
		 * return, an updated_checkout that replaced the payment area mid-setup was
		 * dropped, and the new, empty container was never mounted. The finish step
		 * below looks again, so nothing is lost by waiting.
		 */
		if ( busy ) {
			return Promise.resolve();
		}

		busy = true;

		var target = container;
		var previous = card ? card.destroy().catch( function () {} ) : Promise.resolve();

		return previous
			.then( function () {
				card = null;

				return loadSdk();
			} )
			.then( function ( square ) {
				if ( ! payments ) {
					payments = square.payments( data.appId, data.locationId );
				}

				// Look only: rounded light-border fields. Square draws the iframe, so
				// these are the only properties it lets a site change.
				return payments.card( {
					style: {
						'.input-container': { borderRadius: '12px', borderColor: '#ded8c8', borderWidth: '1px' },
						'.input-container.is-focus': { borderColor: '#66692a' },
						'.input-container.is-error': { borderColor: '#c0392b' },
						input: { color: '#101c3a', fontSize: '14px' },
						'input::placeholder': { color: '#8b8d80' },
						'.message-text': { color: '#6b6d5e' },
						'.message-icon': { color: '#6b6d5e' },
					},
				} );
			} )
			.then( function ( instance ) {
				card = instance;
				cardShowsError = false;

				// Track whether Square's own inline error is on screen, whatever its wording.
				try {
					card.addEventListener( 'errorClassAdded', function () {
						cardShowsError = true;
					} );
					card.addEventListener( 'errorClassRemoved', function () {
						cardShowsError = false;
					} );
				} catch ( e ) {} // Older SDK builds: the duplicate check below still applies.

				return card.attach( target );
			} )
			.then( function () {
				attachedTo = target;
				failures = 0;
				showError( '' );
			} )
			.catch( function ( error ) {
				failures++;

				// The customer sees one message; the cause goes to the console.
				if ( window.console && window.console.error ) {
					window.console.error( '[WQMS] Square card form could not be mounted:', error && error.name, error && error.message );
				}

				if ( failures >= MAX_MOUNT_ATTEMPTS ) {
					showError( i18n.sdkError );
				}
			} )
			.then( function () {
				busy = false;

				var current = document.getElementById( 'wqms-card-container' );

				// The payment area was replaced while we worked, or the attempt failed:
				// mount into whatever container is there now, a few times at most.
				if ( current && current !== attachedTo && failures < MAX_MOUNT_ATTEMPTS ) {
					window.setTimeout( mountCard, failures ? 400 : 0 );
				}
			} );
	}

	/**
	 * Tokenize the entered card details.
	 *
	 * @return {Promise<string>} The single-use payment token.
	 */
	function tokenize() {
		if ( ! card ) {
			return Promise.reject( new Error( i18n.sdkError ) );
		}

		return card.tokenize().then( function ( result ) {
			if ( result && 'OK' === result.status && result.token ) {
				return result.token;
			}

			var message = i18n.incompleteCard;

			if ( result && result.errors && result.errors.length && result.errors[ 0 ].message ) {
				message = result.errors[ 0 ].message;
			}

			var failure = new Error( message );

			// Card errors (invalid number, expiry, CVV) are already shown by Square
			// inside the card form; repeating them below the form would show the
			// same problem twice. Other errors still go to the message area.
			if ( result && result.errors && result.errors.length ) {
				failure.shownInline = true;
			}

			throw failure;
		} );
	}

	/**
	 * Store the token on the checkout form.
	 *
	 * @param {string} token Payment token.
	 */
	function setToken( token ) {
		var field = document.getElementById( 'wqms_square_token' );

		if ( field ) {
			field.value = token;
		}
	}

	/**
	 * Clear any previously stored token so a retry re-tokenizes.
	 */
	function clearToken() {
		setToken( '' );
	}

	/**
	 * Put the form into WooCommerce's "processing" look, once.
	 *
	 * @param {jQuery} $form The checkout or order-pay form.
	 */
	function holdForm( $form ) {
		if ( $form.data && 1 === $form.data( 'blockUI.isBlocked' ) ) {
			return;
		}

		$form.addClass( 'processing' );

		if ( $form.block ) {
			$form.block( {
				message: null,
				overlayCSS: { background: '#fff', opacity: 0.6 },
			} );
		}
	}

	/**
	 * Undo holdForm().
	 *
	 * The "processing" class matters beyond looks: WooCommerce's own submit
	 * handler refuses a form that carries it, so it has to be gone before the
	 * form is submitted again with its token.
	 *
	 * @param {jQuery} $form The checkout or order-pay form.
	 */
	function releaseForm( $form ) {
		$form.removeClass( 'processing' );

		if ( $form.unblock ) {
			$form.unblock();
		}
	}

	/**
	 * Decide what a submit of this gateway's form should do.
	 *
	 * @param {jQuery} $form The checkout or order-pay form.
	 * @return {boolean} True to let WooCommerce carry on; false when the card is
	 *                   being tokenized first and the form will be submitted again.
	 */
	function placeOrder( $form ) {
		if ( ! isSelected() ) {
			return true;
		}

		var field = document.getElementById( 'wqms_square_token' );

		// A token is already held for this submission; let it through.
		if ( field && field.value ) {
			return true;
		}

		if ( busy ) {
			return false;
		}

		busy = true;
		showError( '' );
		holdForm( $form );

		tokenize()
			.then( function ( token ) {
				setToken( token );
				busy = false;
				releaseForm( $form );
				$form.trigger( 'submit' );
			} )
			.catch( function ( error ) {
				busy = false;
				clearToken();
				releaseForm( $form );
				showError( error && error.shownInline ? '' : ( error && error.message ? error.message : i18n.genericError ) );
			} );

		return false;
	}

	/**
	 * Wire up the classic checkout and the order-pay page.
	 *
	 * WooCommerce's classic checkout is driven by jQuery events that it already
	 * loads on the page; no additional library is introduced here.
	 */
	function bindClassicCheckout() {
		var $ = window.jQuery;

		if ( ! $ ) {
			return;
		}

		$( document.body ).on( 'updated_checkout', function () {
			failures = 0;
			mountCard();
		} );

		$( document.body ).on( 'payment_method_selected', function () {
			failures = 0;
			mountCard();
		} );

		$( document.body ).on( 'checkout_error', function () {
			clearToken();
		} );

		/*
		 * Checkout. WooCommerce asks gateways to act on the place-order with
		 * $form.triggerHandler( 'checkout_place_order_<gateway>' ). triggerHandler
		 * runs the handlers bound on that one element and never bubbles, so this has
		 * to be bound on the form itself: bound on document it was silently never
		 * called, and the order was submitted with no card token.
		 */
		var $checkout = $( 'form.checkout' );

		if ( $checkout.length ) {
			$checkout.on( 'checkout_place_order_' + data.gatewayId, function () {
				return placeOrder( $checkout );
			} );
		}

		/*
		 * Order-pay. WooCommerce only blocks the screen here and never asks
		 * gateways anything, so the submit itself is intercepted. Only when a token
		 * is still needed: with one held, or another gateway chosen, nothing is
		 * touched. stopImmediatePropagation keeps WooCommerce's own submit handler
		 * from also running for the submit that is cancelled.
		 */
		var $pay = $( 'form#order_review' );

		if ( $pay.length ) {
			$pay.on( 'submit', function ( event ) {
				if ( placeOrder( $pay ) ) {
					return true;
				}

				event.preventDefault();
				event.stopImmediatePropagation();

				return false;
			} );
		}
	}

	/**
	 * Initialise.
	 */
	function init() {
		if ( ! data.appId || ! data.locationId ) {
			return;
		}

		mountCard();
		bindClassicCheckout();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
