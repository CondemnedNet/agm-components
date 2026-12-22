/*
 * AGM Components: click-to-play video player (YouTube via youtube-nocookie.com, Vimeo with dnt=1).
 * Nothing is loaded from either until the visitor presses play.
 */
( function () {
	'use strict';

	// The iframe address and allow list of a player or card, or null when its data is not valid.
	function source( box ) {
		var provider = box.getAttribute( 'data-provider' ) || 'youtube';
		var id = box.getAttribute( 'data-video' ) || '';
		var start = parseInt( box.getAttribute( 'data-start' ) || '0', 10 );
		var src;
		var allow;

		if ( 'vimeo' === provider ) {
			if ( ! /^\d{6,12}$/.test( id ) ) {
				return null;
			}
			var hash = box.getAttribute( 'data-hash' ) || '';
			if ( ! /^[A-Za-z0-9]{6,20}$/.test( hash ) ) {
				hash = '';
			}
			src = 'https://player.vimeo.com/video/' + id + '?dnt=1&autoplay=1' + ( hash ? '&h=' + hash : '' ) + ( start > 0 ? '#t=' + start + 's' : '' );
			allow = 'autoplay; fullscreen; picture-in-picture';
		} else {
			var list = box.getAttribute( 'data-list' ) || '';
			if ( list ) {
				if ( ! /^[A-Za-z0-9_-]{10,64}$/.test( list ) ) {
					return null;
				}
				src = 'https://www.youtube-nocookie.com/embed/videoseries?list=' + list + '&autoplay=1&rel=0';
			} else {
				if ( ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
					return null;
				}
				src = 'https://www.youtube-nocookie.com/embed/' + id + '?';
				if ( start > 0 ) {
					src += 'start=' + start + '&';
				}
				src += 'autoplay=1&rel=0';
			}
			allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		}
		return { src: src, allow: allow };
	}

	function iframe( box, from ) {
		var frame = document.createElement( 'iframe' );
		frame.src = from.src;
		frame.title = 'Video: ' + ( box.getAttribute( 'data-title' ) || 'video' );
		frame.setAttribute( 'allow', from.allow );
		frame.setAttribute( 'allowfullscreen', '' );
		frame.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
		return frame;
	}

	function play( box ) {
		var from = source( box );
		if ( ! from ) {
			return;
		}
		var frame = iframe( box, from );
		frame.className = 'agm-player__frame';

		box.textContent = '';
		box.classList.add( 'agm-player--playing' );
		box.appendChild( frame );
		frame.focus();
	}

	/* ---------- Video card: plays in a dialog ---------- */

	var dialog, holder, closer, opener = null;

	function buildDialog() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'agm-video-dialog';
		closer = document.createElement( 'button' );
		closer.type = 'button';
		closer.className = 'agm-video-dialog__close';
		closer.setAttribute( 'aria-label', 'Close video' );
		var sign = document.createElement( 'span' );
		sign.setAttribute( 'aria-hidden', 'true' );
		sign.textContent = '\u00d7';
		closer.appendChild( sign );
		closer.addEventListener( 'click', function () { dialog.close(); } );
		holder = document.createElement( 'div' );
		holder.className = 'agm-video-dialog__frame';
		dialog.appendChild( closer );
		dialog.appendChild( holder );
		// A click on the dialog itself is a click on the dark area around the video.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', function () {
			holder.textContent = ''; // Stops playback.
			document.documentElement.classList.remove( 'agm-video-open' );
			if ( opener ) {
				opener.focus();
			}
		} );
		document.body.appendChild( dialog );
	}

	function openDialog( card ) {
		var from = source( card );
		if ( ! from ) {
			return;
		}
		if ( ! dialog ) {
			buildDialog();
		}
		var label = card.querySelector( '.agm-video-card__label' );
		dialog.setAttribute( 'aria-label', label ? label.textContent : 'Video' );
		opener = card.querySelector( '.agm-video-card__button' );
		holder.textContent = '';
		holder.appendChild( iframe( card, from ) );
		dialog.showModal();
		document.documentElement.classList.add( 'agm-video-open' );
		closer.focus();
	}

	function toButton( link ) {
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = link.className;
		while ( link.firstChild ) {
			button.appendChild( link.firstChild );
		}
		link.parentNode.replaceChild( button, link );
		return button;
	}

	// The server renders the poster as a link to the video on YouTube (it works without JavaScript).
	// With JavaScript it becomes a real button that plays the video in place.
	function upgrade() {
		Array.prototype.forEach.call( document.querySelectorAll( 'a.agm-player__button' ), function ( link ) {
			var label = link.getAttribute( 'aria-label' ) || '';
			toButton( link ).setAttribute( 'aria-label', label );
		} );
		if ( window.HTMLDialogElement ) { // Else the card stays a link to the video.
			Array.prototype.forEach.call( document.querySelectorAll( 'a.agm-video-card__button' ), function ( link ) {
				toButton( link ).setAttribute( 'aria-haspopup', 'dialog' );
			} );
		}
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
			return;
		}
		var card = event.target.closest ? event.target.closest( 'button.agm-video-card__button' ) : null;
		if ( card ) {
			event.preventDefault();
			openDialog( card.closest( '.agm-video-card' ) );
		}
	} );
}() );
