/*
 * AGM Components: on AGM Components > Settings, a placeholder image field shows only while its choice
 * (None, Image, Initials) is Image. Rows are only hidden: their inputs stay in the form, keep their
 * values and are posted, so hiding never clears anything. Without this script both fields are visible.
 */
( function () {
	'use strict';

	var PAIRS = window.AGM_PLACEHOLDER_FIELDS || [];
	var queued = false;

	function modeControl( name ) {
		return document.querySelector( 'select[name="pods_field_' + name + '"]' ) ||
			document.querySelector( '[name="pods_field_' + name + '"]' );
	}

	function rows( name ) {
		var dash = name.replace( /_/g, '-' );
		var row = document.querySelector( '.pods-form-ui-row-name-' + dash );
		if ( row ) {
			return [ row ];
		}
		var found = [];
		// The full name followed by its end or a sub-key, so one field never matches a longer one.
		var selector = '[name="pods_field_' + name + '"], [name^="pods_field_' + name + '["], ' +
			'[id="pods-form-ui-pods-field-' + dash + '"], label[for="pods-form-ui-pods-field-' + dash + '"]';
		Array.prototype.forEach.call( document.querySelectorAll( selector ), function ( node ) {
			var box = node.closest( '.pods-field__container' );
			if ( box && found.indexOf( box ) < 0 ) {
				found.push( box );
			}
		} );
		return found;
	}

	function sync() {
		PAIRS.forEach( function ( pair ) {
			var mode = modeControl( pair.mode );
			if ( ! mode ) {
				return;
			}
			var hide = 'image' !== mode.value;
			rows( pair.image ).forEach( function ( row ) {
				if ( row.hidden !== hide ) {
					row.hidden = hide;
				}
				var display = hide ? 'none' : '';
				if ( row.style.display !== display ) {
					row.style.display = display;
				}
			} );
		} );
	}

	function schedule() {
		if ( queued ) {
			return;
		}
		queued = true;
		window.requestAnimationFrame( function () {
			queued = false;
			sync();
		} );
	}

	function onInput( event ) {
		if ( event.target.name && 0 === event.target.name.indexOf( 'pods_field_placeholder_' ) ) {
			sync();
		}
	}

	document.addEventListener( 'input', onInput, true );
	document.addEventListener( 'change', onInput, true );
	// Pods draws its fields after the page loads, and may draw them again.
	new window.MutationObserver( schedule ).observe( document.body, { childList: true, subtree: true } );
	sync();
}() );
