/*
 * AGM Components: click-to-play sermon player. Nothing is loaded from YouTube until the visitor presses
 * play; then the video comes from youtube-nocookie.com, starting at the sermon.
 */
( function () {
	'use strict';

	function play( box ) {
		var id = box.getAttribute( 'data-video' ) || '';
		if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
			return;
		}
		var start = parseInt( box.getAttribute( 'data-start' ) || '0', 10 );
		var src = 'https://www.youtube-nocookie.com/embed/' + id + '?';
		if ( start > 0 ) {
			src += 'start=' + start + '&';
		}
		src += 'autoplay=1&rel=0';

		var frame = document.createElement( 'iframe' );
		frame.className = 'agm-player__frame';
		frame.src = src;
		frame.title = 'Video: ' + ( box.getAttribute( 'data-title' ) || 'sermon' );
		frame.setAttribute( 'allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share' );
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
