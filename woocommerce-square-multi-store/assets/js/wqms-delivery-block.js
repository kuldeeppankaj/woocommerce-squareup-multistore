/**
 * Editor registration for the Pickup / Delivery switch block.
 *
 * Plain JavaScript against the wp.* globals, with no build step, matching the
 * rest of this plugin's assets. The block has no attributes and no editing
 * surface: what it renders depends on the customer's mode and on which stores
 * are selectable, so the editor shows the server's own output rather than a
 * second copy of the markup that could drift from it.
 *
 * @package WooCommerce_Square_Multi_Store
 */

( function ( blocks, element, blockEditor, serverSideRender, i18n ) {
	'use strict';

	if ( ! blocks || ! blocks.registerBlockType ) {
		return;
	}

	var el = element.createElement;
	var __ = i18n && i18n.__ ? i18n.__ : function ( text ) {
		return text;
	};

	blocks.registerBlockType( 'wqms/delivery-switch', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps ? blockEditor.useBlockProps() : {};

			// Not interactive in the editor: clicking a mode there would change
			// nothing but the editor's own cookie.
			return el(
				'div',
				blockProps,
				el( 'div', { style: { pointerEvents: 'none' } },
					serverSideRender
						? el( serverSideRender, {
							block: 'wqms/delivery-switch',
							attributes: props.attributes,
							EmptyResponsePlaceholder: function () {
								return el(
									'p',
									null,
									__( 'The switch appears once at least one pickup store is enabled.', 'woocommerce-square-multi-store' )
								);
							}
						} )
						: el( 'p', null, __( 'Pickup / Delivery switch', 'woocommerce-square-multi-store' ) )
				)
			);
		},

		// Rendered on the server, so nothing is saved into the template.
		save: function () {
			return null;
		}
	} );
}(
	window.wp && window.wp.blocks,
	window.wp && window.wp.element,
	window.wp && window.wp.blockEditor,
	window.wp && window.wp.serverSideRender,
	window.wp && window.wp.i18n
) );
