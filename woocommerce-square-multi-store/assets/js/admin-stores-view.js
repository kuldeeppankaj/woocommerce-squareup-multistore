/**
 * Pickup Stores: the card grid and the store editor.
 *
 * The editors are always in the page (so every store's fields post with the one Save of the settings form); this only decides which
 * of the grid or one editor is shown. Nothing is removed or reloaded, so what has been typed in an editor is still there after
 * going Back to the grid. The browser's own Back button closes an editor too.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	function region() {
		return document.querySelector( '[data-wqms-stores]' );
	}

	function editorFor( id ) {
		var found = null;

		document.querySelectorAll( '[data-wqms-store-editor]' ).forEach( function ( editor ) {
			if ( editor.getAttribute( 'data-wqms-store-editor' ) === id ) {
				found = editor;
			}
		} );

		return found;
	}

	function openEditor( id, push ) {
		var root = region();
		var editor = editorFor( id );

		if ( ! root || ! editor ) {
			return false;
		}

		root.querySelectorAll( '[data-wqms-store-editor]' ).forEach( function ( other ) {
			other.hidden = other !== editor;
		} );
		root.classList.add( 'is-editing-any' );

		if ( push ) {
			try {
				window.history.pushState( { wqmsStoreEditor: true }, '' );
			} catch ( err ) {
				// History is only a convenience.
			}
		}

		root.scrollIntoView( { block: 'start' } );

		return true;
	}

	function closeEditor( fromHistory ) {
		var root = region();

		if ( ! root ) {
			return;
		}

		root.querySelectorAll( '[data-wqms-store-editor]' ).forEach( function ( editor ) {
			editor.hidden = true;
		} );
		root.classList.remove( 'is-editing-any' );
		root.scrollIntoView( { block: 'start' } );

		if ( ! fromHistory && window.history.state && window.history.state.wqmsStoreEditor ) {
			window.history.back();
		}
	}

	// A link back from a store action (Connect, Test connection, ...) names the store: #wqms-store-<id>.
	function openFromHash() {
		var hash = window.location.hash.replace( '#', '' );

		if ( 0 !== hash.indexOf( 'wqms-store-' ) ) {
			return;
		}

		var editor = document.getElementById( hash );

		if ( editor && editor.hasAttribute( 'data-wqms-store-editor' ) ) {
			openEditor( editor.getAttribute( 'data-wqms-store-editor' ), false );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}

		var edit = e.target.closest( '[data-wqms-store-edit]' );
		var add = e.target.closest( '[data-wqms-store-add]' );
		var back = e.target.closest( '[data-wqms-store-back]' );

		if ( edit ) {
			e.preventDefault();
			openEditor( edit.getAttribute( 'data-wqms-store-edit' ), true );

			return;
		}

		if ( add ) {
			e.preventDefault();

			if ( openEditor( '__new', true ) ) {
				var first = editorFor( '__new' ).querySelector( 'input' );

				if ( first ) {
					first.focus();
				}
			}

			return;
		}

		if ( back ) {
			e.preventDefault();
			closeEditor( false );
		}
	} );

	window.addEventListener( 'popstate', function () {
		var root = region();

		if ( root && root.classList.contains( 'is-editing-any' ) ) {
			closeEditor( true );
		}
	} );

	function init() {
		openFromHash();
		window.addEventListener( 'hashchange', openFromHash );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
