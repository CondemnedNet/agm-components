/*
 * AGM Components: card filter for [agm_cards source="..." filter="..."] (category, audience, group, or any
 * facet added with the agm_card_facets filter).
 * Without JavaScript the buttons stay hidden and every card is shown.
 */
( function () {
	'use strict';

	function init( root ) {
		var bar = root.querySelector( '.agm-filter__buttons' );
		var status = root.querySelector( '.agm-filter__status' );
		var cards = root.querySelectorAll( '.agm-card' );
		var buttons = root.querySelectorAll( '.agm-filter__button' );
		if ( ! bar || ! buttons.length || ! cards.length ) {
			return;
		}

		// Which card attribute to read (data-<facet>) and which value matches every button (none, or "all" for audiences).
		var facet = root.getAttribute( 'data-facet' ) || 'audience';
		var wildcard = root.hasAttribute( 'data-wildcard' ) ? root.getAttribute( 'data-wildcard' ) : ( 'audience' === facet ? 'all' : '' );

		function values( card ) {
			return ( card.getAttribute( 'data-' + facet ) || '' ).split( /\s+/ ).filter( Boolean );
		}

		function apply( value, announce ) {
			var shown = 0;
			Array.prototype.forEach.call( cards, function ( card ) {
				var list = values( card );
				var match = '' === value || list.indexOf( value ) !== -1 || ( wildcard && list.indexOf( wildcard ) !== -1 );
				card.hidden = ! match;
				if ( match ) {
					shown++;
				}
			} );
			Array.prototype.forEach.call( buttons, function ( button ) {
				button.setAttribute( 'aria-pressed', button.getAttribute( 'data-filter' ) === value ? 'true' : 'false' );
			} );
			if ( announce && status ) {
				var noun = 1 === shown ? root.getAttribute( 'data-singular' ) : root.getAttribute( 'data-plural' );
				status.textContent = shown + ' ' + ( noun || 'items' ) + ' shown';
			}
		}

		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				apply( button.getAttribute( 'data-filter' ) || '', true );
			} );
		} );

		bar.hidden = false;
	}

	function ready() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-agm-filter]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
