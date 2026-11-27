/**
 * TBE Accessibility Statement: list of content that is not accessible.
 * Items are reordered with buttons, not by dragging (WCAG 2.2, 2.5.7).
 */
( function () {
	'use strict';

	var l10n = window.tbeAsL10n || {};

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var n = 0;
		return String( text ).replace( /%(\d\$)?d/g, function ( match, pos ) {
			var i = pos ? parseInt( pos, 10 ) - 1 : n++;
			return args[ i ];
		} );
	}

	var summary = document.getElementById( 'tbe-as-error-summary' );
	if ( summary ) {
		summary.focus();
	}

	var list = document.querySelector( '[data-tbe-as-items]' );
	var template = document.getElementById( 'tbe-as-item-template' );
	var addButton = document.querySelector( '[data-tbe-as-add]' );
	var live = document.querySelector( '[data-tbe-as-live]' );
	if ( ! list || ! template || ! addButton ) {
		return;
	}

	var counter = list.querySelectorAll( '[data-tbe-as-item]' ).length;

	function announce( message ) {
		if ( ! live ) {
			return;
		}
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = message;
		}, 50 );
	}

	function items() {
		return Array.prototype.slice.call( list.querySelectorAll( '[data-tbe-as-item]' ) );
	}

	function renumber() {
		var all = items();
		all.forEach( function ( item, i ) {
			var legend = item.querySelector( '[data-tbe-as-legend]' );
			if ( legend ) {
				legend.textContent = format( l10n.item || 'Item %d', i + 1 );
			}
			var up = item.querySelector( '[data-tbe-as-up]' );
			var down = item.querySelector( '[data-tbe-as-down]' );
			if ( up ) {
				up.disabled = i === 0;
			}
			if ( down ) {
				down.disabled = i === all.length - 1;
			}
		} );
	}

	addButton.addEventListener( 'click', function () {
		var index = 'n' + counter++;
		var html = template.innerHTML.replace( /__INDEX__/g, index );
		var wrapper = document.createElement( 'div' );
		wrapper.innerHTML = html;
		var item = wrapper.firstElementChild;
		list.appendChild( item );
		renumber();
		var first = item.querySelector( 'select, textarea, input' );
		if ( first ) {
			first.focus();
		}
		announce( l10n.added || 'Item added.' );
	} );

	list.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		var item = button.closest( '[data-tbe-as-item]' );
		if ( ! item ) {
			return;
		}
		var all = items();
		var position = all.indexOf( item );

		if ( button.hasAttribute( 'data-tbe-as-up' ) && position > 0 ) {
			list.insertBefore( item, all[ position - 1 ] );
			renumber();
			focusButton( item, 'data-tbe-as-up', 'data-tbe-as-down' );
			announce( format( l10n.moved || 'Item %1$d moved to position %2$d.', position + 1, position ) );
		} else if ( button.hasAttribute( 'data-tbe-as-down' ) && position < all.length - 1 ) {
			list.insertBefore( all[ position + 1 ], item );
			renumber();
			focusButton( item, 'data-tbe-as-down', 'data-tbe-as-up' );
			announce( format( l10n.moved || 'Item %1$d moved to position %2$d.', position + 1, position + 2 ) );
		} else if ( button.hasAttribute( 'data-tbe-as-remove' ) ) {
			var next = all[ position + 1 ] || all[ position - 1 ];
			item.parentNode.removeChild( item );
			renumber();
			if ( next ) {
				next.querySelector( 'select, textarea, input' ).focus();
			} else {
				addButton.focus();
			}
			announce( l10n.removed || 'Item removed.' );
		}
	} );

	// Keeps the focus on the button that was pressed, or on its pair when
	// the item has reached the top or the bottom of the list.
	function focusButton( item, attr, fallback ) {
		var target = item.querySelector( '[' + attr + ']' );
		if ( target && target.disabled ) {
			target = item.querySelector( '[' + fallback + ']' );
		}
		if ( target ) {
			target.focus();
		}
	}

	renumber();
}() );
