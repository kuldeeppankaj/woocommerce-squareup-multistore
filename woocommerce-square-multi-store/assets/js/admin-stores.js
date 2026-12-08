/**
 * Store image picker on the Square Multi-Store settings screen.
 *
 * Uses the WordPress media library rather than a bespoke uploader, so the
 * administrator gets the same interface as everywhere else in wp-admin.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	/**
	 * Open the media library for one store's image field.
	 *
	 * @param {Element} field The wrapper holding the input, preview and buttons.
	 */
	function chooseImage( field ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		var frame = window.wp.media( {
			title: field.getAttribute( 'data-wqms-image-title' ) || '',
			button: { text: field.getAttribute( 'data-wqms-image-button' ) || '' },
			library: { type: 'image' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			var input = field.querySelector( '[data-wqms-image-input]' );
			var preview = field.querySelector( '[data-wqms-image-preview]' );
			var size = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail : attachment;

			if ( input ) {
				input.value = attachment.id;
			}

			if ( preview ) {
				preview.innerHTML = '';
				preview.appendChild( buildImage( size.url ) );
			}

			updateHeaderThumb( field, size.url );
		} );

		frame.open();
	}

	/**
	 * Build a plain preview <img>.
	 *
	 * @param {string} url Image URL.
	 * @return {Element}
	 */
	function buildImage( url ) {
		var image = document.createElement( 'img' );
		image.src = url;
		image.alt = '';

		return image;
	}

	/**
	 * Mirror a store's image into its collapsed card header, so the change is
	 * visible immediately rather than only after the page reloads.
	 *
	 * @param {Element}     field The image field wrapper just changed.
	 * @param {string|null} url   New image URL, or null to clear the thumbnail.
	 */
	function updateHeaderThumb( field, url ) {
		var storeId = field.getAttribute( 'data-wqms-image-store' );

		if ( ! storeId ) {
			return;
		}

		var thumb = document.querySelector( '[data-wqms-thumb="' + storeId + '"]' );

		if ( ! thumb ) {
			return;
		}

		thumb.innerHTML = '';

		if ( url ) {
			thumb.appendChild( buildImage( url ) );

			return;
		}

		var icon = document.createElement( 'span' );
		icon.className = 'dashicons dashicons-store';
		icon.setAttribute( 'aria-hidden', 'true' );
		thumb.appendChild( icon );
	}

	document.addEventListener( 'click', function ( event ) {
		if ( ! event.target.closest ) {
			return;
		}

		var field = event.target.closest( '[data-wqms-image-field]' );

		if ( ! field ) {
			return;
		}

		if ( event.target.closest( '[data-wqms-image-select]' ) ) {
			event.preventDefault();
			chooseImage( field );

			return;
		}

		if ( event.target.closest( '[data-wqms-image-clear]' ) ) {
			event.preventDefault();

			var input = field.querySelector( '[data-wqms-image-input]' );
			var preview = field.querySelector( '[data-wqms-image-preview]' );

			if ( input ) {
				input.value = '0';
			}

			if ( preview ) {
				preview.innerHTML = '';
			}

			updateHeaderThumb( field, null );
		}
	} );
}() );
