/* Product page reviews: "View all reviews" loads the next page in place. Without JavaScript the button is a normal link
   to ?mor_page=2#reviews, so nothing depends on this file. */
( function () {
	'use strict';

	var cfg = window.manoushOrProduct;
	var list = document.querySelector( '[data-mor-list]' );
	var more = document.querySelector( '[data-mor-more]' );

	if ( ! cfg || ! list || ! more ) {
		return;
	}

	var loading = false;

	// After the first click the button reads "Load more reviews".
	function relabel() {
		more.textContent = cfg.more;
	}

	more.addEventListener( 'click', function ( e ) {
		e.preventDefault();

		if ( loading ) {
			return;
		}

		loading = true;
		more.setAttribute( 'aria-busy', 'true' );

		var body = new URLSearchParams();
		body.append( 'action', cfg.action );
		body.append( 'product', list.getAttribute( 'data-product' ) );
		body.append( 'page', more.getAttribute( 'data-next' ) );

		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					throw new Error( 'failed' );
				}

				var before = list.children.length;
				list.insertAdjacentHTML( 'beforeend', res.data.html );

				if ( list.children[ before ] ) {
					list.children[ before ].setAttribute( 'tabindex', '-1' );
					list.children[ before ].focus( { preventScroll: false } );
				}

				if ( res.data.next ) {
					more.setAttribute( 'data-next', String( res.data.next ) );
					more.setAttribute( 'href', more.getAttribute( 'href' ).replace( /mor_page=\d+/, 'mor_page=' + res.data.next ) );
					relabel();
				} else {
					more.parentNode.removeChild( more );
				}
			} )
			.catch( function () {
				// Leave the link as it is: it still works as a normal page link.
				window.location.assign( more.getAttribute( 'href' ) );
			} )
			.then( function () {
				loading = false;
				more.removeAttribute( 'aria-busy' );
			} );
	} );
}() );
