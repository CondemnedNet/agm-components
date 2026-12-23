/*
 * AGM Components: on the edit screen of a record with the sidebar layout, Video placement and Video cover
 * show only while Video URL has a value. Rows are only hidden: their inputs stay in the form, keep their
 * values and are posted, so hiding never clears anything. Without this script all fields are visible.
 */
( function () {
	'use strict';

	var NAMES = [ 'media_placement', 'media_cover' ];
	var URL_SELECTOR = '[name="pods_meta_media_url"]';
	var queued = false;

	function rows( name ) {
		var dash = name.replace( /_/g, '-' );
		var row = document.querySelector( '.pods-form-ui-row-name-' + dash );
		if ( row ) {
			return [ row ];
		}
		var found = [];
		Array.prototype.forEach.call( document.querySelectorAll( '[name^="pods_meta_' + name + '"], [id*="pods-meta-' + dash + '"], label[for*="pods-meta-' + dash + '"]' ), function ( node ) {
			var box = node.closest( '.pods-field__container' );
			if ( box && found.indexOf( box ) < 0 ) {
				found.push( box );
			}
		} );
		return found;
	}

	function sync() {
		var url = document.querySelector( URL_SELECTOR );
		if ( ! url ) {
			return;
		}
		var empty = '' === url.value.trim();
		NAMES.forEach( function ( name ) {
			rows( name ).forEach( function ( row ) {
				if ( row.hidden !== empty ) {
					row.hidden = empty;
				}
				var display = empty ? 'none' : '';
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
		if ( event.target.matches && event.target.matches( URL_SELECTOR ) ) {
			sync();
		}
	}

	document.addEventListener( 'input', onInput, true );
	document.addEventListener( 'change', onInput, true );
	// Pods draws its fields after the page loads, and may draw them again.
	new window.MutationObserver( schedule ).observe( document.body, { childList: true, subtree: true } );
	sync();
}() );
