/* Order review form: comment counter and double-submit guard. The form works without this file. */
( function () {
	'use strict';

	var form = document.querySelector( '.mor-form' );
	if ( ! form ) {
		return;
	}

	var area = form.querySelector( 'textarea' );
	var count = form.querySelector( '.mor-count' );

	function update() {
		if ( ! area || ! count ) {
			return;
		}
		count.textContent = area.value.length + ' / ' + count.getAttribute( 'data-max' );
	}

	if ( area ) {
		area.addEventListener( 'input', update );
		update();
	}

	form.addEventListener( 'submit', function () {
		var btn = form.querySelector( 'button[type="submit"]' );
		if ( btn ) {
			// Disabled after the browser has gathered the form data; a second click cannot send it twice.
			window.setTimeout( function () {
				btn.disabled = true;
				btn.classList.add( 'is-busy' );
			}, 0 );
		}
	} );
}() );
