/*
 * AGM Components: hero band background video. The page HTML holds no video address in a src. This script
 * adds the sources and starts playback only when it is allowed: not with reduced motion, Save-Data or an
 * earlier pause by the visitor, and not on phones and tablets unless the hero asks for it. In every other
 * case the visitor sees the poster picture and a working Play button (or no button on phones).
 */
( function () {
	'use strict';

	var KEY = 'agmHeroPaused';

	function mq( query ) {
		return !! ( window.matchMedia && window.matchMedia( query ).matches );
	}

	function readStored() {
		try {
			return window.localStorage.getItem( KEY ) === '1';
		} catch ( e ) {
			return false;
		}
	}

	function store( value ) {
		try {
			window.localStorage.setItem( KEY, value );
		} catch ( e ) {}
	}

	function init( hero ) {
		var video = hero.querySelector( 'video.agm-hero__video' );
		var btn = hero.querySelector( '.agm-hero__toggle' );
		var label = hero.querySelector( '.agm-hero__toggle-label' );
		var status = hero.querySelector( '.agm-hero__status' );
		if ( ! video || ! btn || ! label ) {
			return;
		}

		var bp = hero.getAttribute( 'data-breakpoint' ) || '1023px';
		var device = mq( '(max-width: ' + bp + ')' ) || mq( '(hover: none) and (pointer: coarse)' );
		if ( device && hero.getAttribute( 'data-devices' ) !== 'yes' ) {
			return; // Poster only: no button, no request.
		}

		var reduce = mq( '(prefers-reduced-motion: reduce)' );
		var saveData = !! ( navigator.connection && navigator.connection.saveData );
		var loaded = false;
		var userActed = false;
		var autoPaused = false;
		var autoStart = false;

		function setState( playing ) {
			hero.classList.toggle( 'is-playing', playing );
			label.textContent = playing ? 'Pause background video' : 'Play background video';
			if ( userActed && status ) {
				status.textContent = playing ? 'Background video playing' : 'Background video paused';
			}
		}

		function load() {
			if ( loaded ) {
				return;
			}
			loaded = true;
			video.muted = video.defaultMuted = true;
			video.playsInline = true;
			video.loop = true;
			video.autoplay = true;
			video.setAttribute( 'muted', '' );
			video.setAttribute( 'playsinline', '' );
			video.setAttribute( 'autoplay', '' );
			[ [ 'data-src-webm', 'video/webm' ], [ 'data-src-mp4', 'video/mp4' ] ].forEach( function ( s ) {
				var url = video.getAttribute( s[ 0 ] );
				if ( url ) {
					var source = document.createElement( 'source' );
					source.src = url;
					source.type = s[ 1 ];
					video.appendChild( source );
				}
			} );
			video.load();
		}

		function play() {
			load();
			var p = video.play();
			if ( p && p.catch ) {
				p.catch( function () {
					setState( false );
				} );
			}
		}

		video.addEventListener( 'playing', function () {
			hero.classList.add( 'has-played' );
			setState( true );
		} );
		video.addEventListener( 'pause', function () {
			if ( ! autoPaused ) {
				setState( false );
			}
		} );

		btn.hidden = false;
		btn.addEventListener( 'click', function () {
			userActed = true;
			autoStart = false;
			if ( video.paused || ! loaded ) {
				store( '0' );
				play();
			} else {
				store( '1' );
				video.pause();
			}
		} );

		setState( false );
		autoStart = ! ( reduce || saveData || readStored() );

		// Nothing is downloaded before the band is on screen: autoplay starts the first time it becomes
		// visible. After that, motion pauses while the band is off screen and resumes when it is back.
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				var visible = entries[ entries.length - 1 ].isIntersecting;
				if ( visible && autoStart ) {
					autoStart = false;
					play();
				} else if ( ! visible && loaded && ! video.paused ) {
					autoPaused = true;
					video.pause();
				} else if ( visible && autoPaused ) {
					autoPaused = false;
					var p = video.play();
					if ( p && p.catch ) {
						p.catch( function () {
							setState( false );
						} );
					}
				}
			}, { threshold: 0 } ).observe( hero );
		} else if ( autoStart ) {
			play();
		}
	}

	function start() {
		var heroes = document.querySelectorAll( '[data-agm-hero]' );
		for ( var i = 0; i < heroes.length; i++ ) {
			init( heroes[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
