/*
 * AGM Components: click-to-play video player (YouTube via youtube-nocookie.com, Vimeo with dnt=1).
 * Nothing is loaded from either until the visitor presses play.
 */
( function () {
	'use strict';

	function play( box ) {
		var provider = box.getAttribute( 'data-provider' ) || 'youtube';
		var id = box.getAttribute( 'data-video' ) || '';
		var start = parseInt( box.getAttribute( 'data-start' ) || '0', 10 );
		var src;
		var allow;

		if ( 'vimeo' === provider ) {
			if ( ! /^\d{6,12}$/.test( id ) ) {
				return;
			}
			var hash = box.getAttribute( 'data-hash' ) || '';
			if ( ! /^[A-Za-z0-9]{6,20}$/.test( hash ) ) {
				hash = '';
			}
			src = 'https://player.vimeo.com/video/' + id + '?dnt=1&autoplay=1' + ( hash ? '&h=' + hash : '' ) + ( start > 0 ? '#t=' + start + 's' : '' );
			allow = 'autoplay; fullscreen; picture-in-picture';
		} else {
			if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
				return;
			}
			src = 'https://www.youtube-nocookie.com/embed/' + id + '?';
			if ( start > 0 ) {
				src += 'start=' + start + '&';
			}
			src += 'autoplay=1&rel=0';
			allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		}

		var frame = document.createElement( 'iframe' );
		frame.className = 'agm-player__frame';
		frame.src = src;
		frame.title = 'Video: ' + ( box.getAttribute( 'data-title' ) || 'video' );
		frame.setAttribute( 'allow', allow );
		frame.setAttribute( 'allowfullscreen', '' );
		frame.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );

		box.textContent = '';
		box.classList.add( 'agm-player--playing' );
		box.appendChild( frame );
		frame.focus();
	}

	// The server renders the poster as a link to the video on YouTube (it works without JavaScript).
	// With JavaScript it becomes a real button that plays the video in place.
	function upgrade() {
		Array.prototype.forEach.call( document.querySelectorAll( 'a.agm-player__button' ), function ( link ) {
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = link.className;
			button.setAttribute( 'aria-label', link.getAttribute( 'aria-label' ) || '' );
			while ( link.firstChild ) {
				button.appendChild( link.firstChild );
			}
			link.parentNode.replaceChild( button, link );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', upgrade );
	} else {
		upgrade();
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.agm-player__button' ) : null;
		if ( button && button.parentNode ) {
			event.preventDefault();
			play( button.parentNode );
		}
	} );
}() );
