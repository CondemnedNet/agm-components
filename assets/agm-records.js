/*
 * AGM Components: the Highlights bar of a record page is a native <details>, which needs no script.
 * Osmosis' smooth scrolling, though, takes the Space key from a <summary> and scrolls the page instead.
 * Keeping the key event from reaching it (it listens on window) leaves the browser's own behaviour.
 */
( function () {
	'use strict';

	document.addEventListener( 'keydown', function ( event ) {
		if ( ( ' ' === event.key || 'Spacebar' === event.key ) && event.target.closest && event.target.closest( 'summary.agm-record__highlights-summary' ) ) {
			event.stopPropagation();
		}
	} );
}() );
