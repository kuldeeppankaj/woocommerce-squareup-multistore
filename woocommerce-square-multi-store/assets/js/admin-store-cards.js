/**
 * Store card accordion on the Square Multi-Store settings screen.
 *
 * Progressive enhancement over plain, always-visible markup: every field
 * still renders and still posts with "Save changes" exactly as before, this
 * only adds collapsing, the opening-hours helpers and an unsaved-changes hint.
 *
 * @package WooCommerce_Square_Multi_Store
 */
( function () {
	'use strict';

	/**
	 * Expand or collapse one toggle/target pair.
	 *
	 * @param {Element} toggle Element carrying aria-expanded.
	 * @param {Element} target Element hidden via the `hidden` attribute.
	 * @param {boolean} open   Desired state.
	 */
	function setExpanded( toggle, target, open ) {
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );

		if ( open ) {
			target.removeAttribute( 'hidden' );
		} else {
			target.setAttribute( 'hidden', '' );
		}
	}

	/**
	 * Toggle an expand/collapse pair found by the trigger's aria-controls.
	 *
	 * @param {Element} trigger Element carrying aria-expanded and aria-controls.
	 */
	function toggleExpanded( trigger ) {
		var target = document.getElementById( trigger.getAttribute( 'aria-controls' ) );

		if ( ! target ) {
			return;
		}

		setExpanded( trigger, target, 'true' !== trigger.getAttribute( 'aria-expanded' ) );
	}

	/**
	 * Whether a day's row currently reads as closed: no time in either period.
	 *
	 * @param {Element} row One row of the opening-hours table.
	 * @return {boolean}
	 */
	function rowIsBlank( row ) {
		var filled = row.querySelectorAll( '[data-wqms-hours-input]' );

		return Array.prototype.every.call( filled, function ( input ) {
			return '' === input.value;
		} );
	}

	/**
	 * Apply a row's open/closed state to its own time inputs and split-shift
	 * controls, and to the "Open"/"Closed" label beside the toggle. Disabled
	 * time fields do not submit, which is exactly what an empty/closed day
	 * already means to WQMS_Store::sanitize_hours().
	 *
	 * @param {Element} row  One row of the opening-hours table.
	 * @param {boolean} open Whether the day is marked open.
	 */
	function applyOpen( row, open ) {
		row.classList.toggle( 'is-closed', ! open );

		Array.prototype.forEach.call( row.querySelectorAll( '[data-wqms-hours-input]' ), function ( input ) {
			input.disabled = ! open;
		} );

		Array.prototype.forEach.call( row.querySelectorAll( '[data-wqms-add-split], [data-wqms-remove-split]' ), function ( button ) {
			button.disabled = ! open;
		} );

		var label = row.querySelector( '[data-wqms-status-label]' );

		if ( label ) {
			label.textContent = open ? label.getAttribute( 'data-label-open' ) || 'Open' : label.getAttribute( 'data-label-closed' ) || 'Closed';
		}
	}

	/**
	 * Reveal a day's second (split-shift) period.
	 *
	 * @param {Element} row One row of the opening-hours table.
	 */
	function revealSplit( row ) {
		var fields = row.querySelector( '[data-wqms-split-fields]' );
		var add = row.querySelector( '[data-wqms-add-split]' );

		if ( fields ) {
			fields.removeAttribute( 'hidden' );

			var first = fields.querySelector( '[data-wqms-hours-input]' );

			if ( first && ! first.disabled ) {
				first.focus();
			}
		}

		if ( add ) {
			add.setAttribute( 'hidden', '' );
		}
	}

	/**
	 * Hide and clear a day's second (split-shift) period.
	 *
	 * @param {Element} row One row of the opening-hours table.
	 */
	function removeSplit( row ) {
		var fields = row.querySelector( '[data-wqms-split-fields]' );
		var add = row.querySelector( '[data-wqms-add-split]' );

		if ( fields ) {
			Array.prototype.forEach.call( fields.querySelectorAll( '[data-wqms-hours-input]' ), function ( input ) {
				input.value = '';
			} );
			fields.setAttribute( 'hidden', '' );
		}

		if ( add ) {
			add.removeAttribute( 'hidden' );
		}
	}

	/**
	 * Copy Monday's hours onto every other day in the same store's table.
	 *
	 * @param {Element} table The opening-hours table for one store.
	 */
	function copyMondayToAll( table ) {
		var monday = table.querySelector( '[data-wqms-hours-row][data-day="mon"]' );

		if ( ! monday ) {
			return;
		}

		var mondayInputs = monday.querySelectorAll( '[data-wqms-hours-input]' );
		var mondayOpen = monday.querySelector( '[data-wqms-hours-open]' ).checked;
		var mondaySplit = ! monday.querySelector( '[data-wqms-split-fields]' ).hasAttribute( 'hidden' );

		Array.prototype.forEach.call( table.querySelectorAll( '[data-wqms-hours-row]' ), function ( row ) {
			if ( row === monday ) {
				return;
			}

			var rowInputs = row.querySelectorAll( '[data-wqms-hours-input]' );

			Array.prototype.forEach.call( rowInputs, function ( input, index ) {
				input.value = mondayInputs[ index ] ? mondayInputs[ index ].value : '';
			} );

			if ( mondaySplit ) {
				revealSplit( row );
			} else {
				removeSplit( row );
			}

			var openToggle = row.querySelector( '[data-wqms-hours-open]' );

			if ( openToggle ) {
				openToggle.checked = mondayOpen;
			}

			applyOpen( row, mondayOpen );
		} );
	}

	/**
	 * Show a card's "Unsaved changes" hint the first time a field inside it
	 * changes. WooCommerce's own Save button already tracks this for the whole
	 * form; this only makes it visible per card, since the form covers every
	 * store at once.
	 *
	 * @param {Element} card A .wqms-store card.
	 */
	function watchForChanges( card ) {
		var hint = card.querySelector( '[data-wqms-unsaved]' );

		if ( ! hint ) {
			return;
		}

		var reveal = function () {
			hint.removeAttribute( 'hidden' );
		};

		card.addEventListener( 'input', reveal );
		card.addEventListener( 'change', reveal );
	}

	/**
	 * Wire up everything on the settings screen and, for the opening-hours
	 * section specifically, on the store owner's own "My Store" screen too.
	 */
	function init() {
		var root = document.querySelector( '.wqms-settings, .wqms-store-products' );

		if ( ! root ) {
			return;
		}

		// Opening-hours "Open" toggle starts from whichever state the stored
		// values already imply, so it agrees with the server before any click.
		Array.prototype.forEach.call( root.querySelectorAll( '[data-wqms-hours-row]' ), function ( row ) {
			var openToggle = row.querySelector( '[data-wqms-hours-open]' );

			if ( openToggle ) {
				openToggle.checked = ! rowIsBlank( row );
				applyOpen( row, openToggle.checked );
			}
		} );

		Array.prototype.forEach.call( root.querySelectorAll( '.wqms-store' ), watchForChanges );

		root.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest ) {
				return;
			}

			var sectionToggle = event.target.closest( '.wqms-section__toggle' );

			if ( sectionToggle ) {
				toggleExpanded( sectionToggle );

				return;
			}

			var copyHours = event.target.closest( '[data-wqms-copy-hours]' );

			if ( copyHours ) {
				var table = document.querySelector( '[data-wqms-hours-table="' + copyHours.getAttribute( 'data-wqms-copy-hours' ) + '"]' );

				if ( table ) {
					copyMondayToAll( table );
				}

				return;
			}

			var addSplit = event.target.closest( '[data-wqms-add-split]' );

			if ( addSplit ) {
				revealSplit( addSplit.closest( '[data-wqms-hours-row]' ) );

				return;
			}

			var removeSplitButton = event.target.closest( '[data-wqms-remove-split]' );

			if ( removeSplitButton ) {
				removeSplit( removeSplitButton.closest( '[data-wqms-hours-row]' ) );
			}
		} );

		root.addEventListener( 'change', function ( event ) {
			var openToggle = event.target.closest && event.target.closest( '[data-wqms-hours-open]' );

			if ( openToggle ) {
				applyOpen( openToggle.closest( '[data-wqms-hours-row]' ), openToggle.checked );
			}
		} );

	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
