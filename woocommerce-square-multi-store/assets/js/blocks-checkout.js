/**
 * Square payment method for the WooCommerce Blocks checkout.
 *
 * Card details are entered inside Square's own iframe. Only the resulting
 * single-use token is handed to WooCommerce, which passes it to the gateway's
 * process_payment() on the server.
 *
 * Written without JSX so the plugin needs no build step.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	if ( ! window.wc || ! window.wc.wcBlocksRegistry || ! window.wp || ! window.wp.element ) {
		return;
	}

	var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
	var getSetting = window.wc.wcSettings.getSetting;
	var el = window.wp.element.createElement;
	var useEffect = window.wp.element.useEffect;
	var useRef = window.wp.element.useRef;
	var useState = window.wp.element.useState;
	var decodeEntities = window.wp.htmlEntities.decodeEntities;

	var settings = getSetting( 'wqms_square_data', {} );
	var i18n = settings.i18n || {};
	var METHOD_NAME = settings.gatewayId || 'wqms_square';

	var sdkPromise = null;

	/**
	 * Fetch the Square Web Payments SDK, once, on demand.
	 *
	 * The SDK is not a WordPress script dependency on purpose: a blocking
	 * <script src> to Square's CDN in the footer holds up every script after it,
	 * WooCommerce's checkout bundle included, and a request that hangs rather
	 * than fails leaves the checkout on its loading skeleton for good. Loading it
	 * here means a slow or blocked CDN costs this payment method its card form
	 * and nothing else.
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
			var url = settings.sdkUrl;

			if ( ! url ) {
				reject( new Error( 'No Square SDK URL' ) );

				return;
			}

			var existing = document.querySelector( 'script[data-wqms-square-sdk]' );

			if ( existing ) {
				existing.addEventListener( 'load', function () {
					if ( window.Square ) {
						resolve( window.Square );
					} else {
						reject( new Error( 'Square SDK did not initialise' ) );
					}
				} );
				existing.addEventListener( 'error', function () {
					reject( new Error( 'Square SDK failed to load' ) );
				} );

				return;
			}

			var script = document.createElement( 'script' );
			script.src = url;
			script.async = true;
			script.setAttribute( 'data-wqms-square-sdk', '' );

			script.onload = function () {
				if ( window.Square ) {
					resolve( window.Square );
				} else {
					reject( new Error( 'Square SDK did not initialise' ) );
				}
			};

			script.onerror = function () {
				sdkPromise = null;
				reject( new Error( 'Square SDK failed to load' ) );
			};

			document.head.appendChild( script );
		} );

		return sdkPromise;
	}

	/**
	 * Build the 3-D Secure verification details from the checkout's billing data.
	 *
	 * @param {Object} billing Billing data supplied by the checkout block.
	 * @return {Object|null} Verification details, or null when unavailable.
	 */
	function buildVerificationDetails( billing ) {
		if ( ! billing || ! billing.cartTotal ) {
			return null;
		}

		var minorUnit = billing.currency && 'number' === typeof billing.currency.minorUnit ? billing.currency.minorUnit : 2;
		var minor = parseInt( billing.cartTotal.value, 10 );

		if ( isNaN( minor ) ) {
			return null;
		}

		var address = billing.billingAddress || {};

		return {
			amount: ( minor / Math.pow( 10, minorUnit ) ).toFixed( minorUnit ),
			currencyCode: ( billing.currency && billing.currency.code ) || settings.currency,
			intent: 'CHARGE',
			billingContact: {
				givenName: address.first_name || '',
				familyName: address.last_name || '',
				email: address.email || '',
				addressLines: [ address.address_1 || '', address.address_2 || '' ].filter( Boolean ),
				city: address.city || '',
				state: address.state || '',
				postalCode: address.postcode || '',
				countryCode: address.country || '',
			},
		};
	}

	/**
	 * The payment fields rendered inside the checkout block.
	 *
	 * @param {Object} props Props supplied by the checkout block.
	 * @return {Object} React element.
	 */
	function SquareFields( props ) {
		var eventRegistration = props.eventRegistration;
		var emitResponse = props.emitResponse;
		var billing = props.billing;

		var containerRef = useRef( null );
		var cardRef = useRef( null );
		var paymentsRef = useRef( null );

		var errorState = useState( '' );
		var error = errorState[ 0 ];
		var setError = errorState[ 1 ];

		// Mount the Square card form once, and tear it down on unmount.
		useEffect( function () {
			var cancelled = false;
			var mounted = null;

			if ( ! settings.appId || ! settings.locationId ) {
				setError( i18n.sdkError || '' );

				return;
			}

			loadSdk()
				.then( function ( square ) {
					if ( cancelled ) {
						return null;
					}

					paymentsRef.current = square.payments( settings.appId, settings.locationId );

					return paymentsRef.current.card();
				} )
				.then( function ( card ) {
					if ( ! card ) {
						return null;
					}

					if ( cancelled ) {
						card.destroy();

						return null;
					}

					mounted = card;
					cardRef.current = card;

					return card.attach( containerRef.current );
				} )
				.catch( function () {
					if ( ! cancelled ) {
						setError( i18n.sdkError || '' );
					}
				} );

			return function () {
				cancelled = true;
				cardRef.current = null;

				if ( mounted ) {
					mounted.destroy().catch( function () {} );
				}
			};
		}, [] );

		// Hand the payment token to WooCommerce when the checkout is submitted.
		useEffect( function () {
			var unsubscribe = eventRegistration.onPaymentSetup( function () {
				if ( ! cardRef.current ) {
					return {
						type: emitResponse.responseTypes.ERROR,
						message: i18n.sdkError || '',
					};
				}

				setError( '' );

				return cardRef.current
					.tokenize()
					.then( function ( result ) {
						if ( ! result || 'OK' !== result.status || ! result.token ) {
							var message = i18n.incompleteCard || '';

							if ( result && result.errors && result.errors.length && result.errors[ 0 ].message ) {
								message = result.errors[ 0 ].message;
							}

							throw new Error( message );
						}

						var details = buildVerificationDetails( billing );

						if ( ! details || ! paymentsRef.current || ! paymentsRef.current.verifyBuyer ) {
							return { token: result.token, verificationToken: '' };
						}

						// 3-D Secure verification is best-effort: the payment still
						// proceeds without it, and Square decides whether to decline.
						return paymentsRef.current
							.verifyBuyer( result.token, details )
							.then( function ( verification ) {
								return {
									token: result.token,
									verificationToken: verification && verification.token ? verification.token : '',
								};
							} )
							.catch( function () {
								return { token: result.token, verificationToken: '' };
							} );
					} )
					.then( function ( payload ) {
						return {
							type: emitResponse.responseTypes.SUCCESS,
							meta: {
								paymentMethodData: {
									wqms_square_token: payload.token,
									wqms_square_verification_token: payload.verificationToken,
								},
							},
						};
					} )
					.catch( function ( tokenizeError ) {
						var message = tokenizeError && tokenizeError.message ? tokenizeError.message : i18n.genericError || '';

						setError( message );

						return {
							type: emitResponse.responseTypes.ERROR,
							message: message,
						};
					} );
			} );

			return unsubscribe;
		}, [ eventRegistration, emitResponse, billing ] );

		var children = [];

		if ( settings.description ) {
			children.push(
				el( 'p', { key: 'description', className: 'wqms-blocks-description' }, decodeEntities( settings.description ) )
			);
		}

		if ( settings.isSandbox ) {
			children.push(
				el(
					'p',
					{ key: 'sandbox', className: 'wqms-sandbox-notice' },
					i18n.sandboxNotice || 'Sandbox mode: no real payment will be taken.'
				)
			);
		}

		children.push(
			el( 'div', {
				key: 'container',
				className: 'wqms-card-container',
				ref: containerRef,
			} )
		);

		if ( error ) {
			children.push(
				el(
					'div',
					{
						key: 'error',
						className: 'wqms-payment-errors',
						role: 'alert',
						'aria-live': 'polite',
					},
					error
				)
			);
		}

		return el( 'div', { className: 'wqms-blocks-fields' }, children );
	}

	/**
	 * Static preview shown in the block editor, where no SDK is loaded.
	 *
	 * @return {Object} React element.
	 */
	function SquarePreview() {
		return el(
			'div',
			{ className: 'wqms-blocks-fields' },
			decodeEntities( settings.description || '' )
		);
	}

	/**
	 * The payment method label.
	 *
	 * @return {Object} React element.
	 */
	function SquareLabel() {
		return el( 'span', null, decodeEntities( settings.title || 'Card' ) );
	}

	registerPaymentMethod( {
		name: METHOD_NAME,
		label: el( SquareLabel, null ),
		content: el( SquareFields, null ),
		edit: el( SquarePreview, null ),
		ariaLabel: decodeEntities( settings.title || 'Card' ),
		canMakePayment: function () {
			// The server already decided availability: it only exposes this method
			// when the cart resolves to one connected pickup store.
			return !! ( settings.appId && settings.locationId );
		},
		supports: {
			features: settings.supports || [ 'products' ],
		},
	} );
}() );
