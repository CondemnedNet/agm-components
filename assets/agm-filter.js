/*
 * AGM Components: card filter and Show More for [agm_cards source="..."] (filter="...", show_more="N").
 * One script owns the hidden state of the cards, so the two work together: a card shows when it matches the
 * filter and is among the first N matches. Show More raises that number by N; a filter button sets it back.
 * Without JavaScript the filter buttons and Show More stay hidden and every card is shown.
 */
( function () {
	'use strict';

	var each = Array.prototype.forEach;

	// root: the Show More wrapper when there is one (it holds the filter, if any), else the filter wrapper.
	function init( root ) {
		var filter = root.hasAttribute( 'data-agm-filter' ) ? root : root.querySelector( '[data-agm-filter]' );
		var cards = root.querySelectorAll( '.agm-card' );
		var buttons = filter ? filter.querySelectorAll( '.agm-filter__button' ) : [];
		var step = parseInt( root.getAttribute( 'data-agm-more' ), 10 ) || 0;
		var moreBar = step ? root.querySelector( '.agm-more__bar' ) : null;
		var status = root.querySelector( '.agm-filter__status' ) || root.querySelector( '.agm-more__status' );
		var words = filter || root; // Holds data-singular and data-plural.
		if ( ! cards.length || ( ! buttons.length && ! moreBar ) ) {
			return;
		}

		// Which card attribute to read (data-<facet>) and which value matches every button (none, or "all" for audiences).
		var facet = filter ? filter.getAttribute( 'data-facet' ) || 'audience' : '';
		var wildcard = filter ? ( filter.hasAttribute( 'data-wildcard' ) ? filter.getAttribute( 'data-wildcard' ) : ( 'audience' === facet ? 'all' : '' ) ) : '';
		var value = '';
		var most = moreBar ? step : Infinity;

		function matches( card ) {
			var list = ( card.getAttribute( 'data-' + facet ) || '' ).split( /\s+/ ).filter( Boolean );
			return '' === value || list.indexOf( value ) !== -1 || ( wildcard && list.indexOf( wildcard ) !== -1 );
		}

		// Shows the right cards; returns the matching ones, in order.
		function apply( announce ) {
			var found = [];
			each.call( cards, function ( card ) {
				var match = matches( card );
				if ( match ) {
					found.push( card );
				}
				card.hidden = ! match || found.length > most;
			} );
			each.call( buttons, function ( button ) {
				button.setAttribute( 'aria-pressed', button.getAttribute( 'data-filter' ) === value ? 'true' : 'false' );
			} );
			if ( moreBar ) {
				moreBar.hidden = found.length <= most;
			}
			if ( announce && status ) {
				var noun = 1 === found.length ? words.getAttribute( 'data-singular' ) : words.getAttribute( 'data-plural' );
				status.textContent = ( found.length > most ? most + ' of ' : '' ) + found.length + ' ' + ( noun || 'items' ) + ' shown';
			}
			return found;
		}

		// The title: its link when it is one, else the heading itself, so a screen reader reads which card this is.
		function focusCard( card ) {
			var title = card.querySelector( '.agm-card__title' );
			var target = title && ( title.querySelector( 'a' ) || title );
			if ( ! target ) {
				return;
			}
			if ( target === title ) {
				title.setAttribute( 'tabindex', '-1' );
				title.addEventListener( 'blur', function () {
					title.removeAttribute( 'tabindex' );
				}, { once: true } );
			}
			target.focus();
		}

		each.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				value = button.getAttribute( 'data-filter' ) || '';
				most = moreBar ? step : Infinity;
				apply( true );
			} );
		} );

		if ( moreBar ) {
			moreBar.querySelector( 'button' ).addEventListener( 'click', function () {
				var first = most;
				most += step;
				var found = apply( true );
				if ( found[ first ] ) {
					focusCard( found[ first ] );
				}
			} );
			apply( false );
		}

		if ( buttons.length ) {
			filter.querySelector( '.agm-filter__buttons' ).hidden = false;
		}
	}

	function ready() {
		each.call( document.querySelectorAll( '[data-agm-more], [data-agm-filter]' ), function ( root ) {
			if ( root.hasAttribute( 'data-agm-more' ) || ! root.closest( '[data-agm-more]' ) ) {
				init( root );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
