/**
 * AGM photo gallery: click (or Enter) on a photo opens it larger in a modal <dialog>, with manual Previous,
 * Next and Close; arrows move, Escape closes, focus stays inside and returns to the photo. Nothing moves by
 * itself. Without <dialog> support, or without this script, the link opens the large file.
 */
( function () {
	if ( 'function' !== typeof window.HTMLDialogElement ) {
		return;
	}

	var dialog, image, caption, count, prev, next, close;
	var links = [], index = 0, opener = null, touchX = null;

	function button( name, label, sign, onClick ) {
		var el = document.createElement( 'button' );
		el.type = 'button';
		el.className = 'agm-lightbox__' + name;
		el.setAttribute( 'aria-label', label );
		var span = document.createElement( 'span' );
		span.setAttribute( 'aria-hidden', 'true' );
		span.textContent = sign;
		el.appendChild( span );
		el.addEventListener( 'click', onClick );
		return el;
	}

	function show( i ) {
		index = ( i + links.length ) % links.length;
		var link = links[ index ];
		var thumb = link.querySelector( 'img' );
		var item = link.closest( '.agm-gallery__item' );
		var text = item ? item.querySelector( '.agm-gallery__caption' ) : null;

		image.removeAttribute( 'src' );
		image.removeAttribute( 'srcset' );
		image.alt = thumb ? thumb.alt : '';
		image.width = parseInt( link.getAttribute( 'data-agm-width' ), 10 ) || 0;
		image.height = parseInt( link.getAttribute( 'data-agm-height' ), 10 ) || 0;
		var srcset = link.getAttribute( 'data-agm-srcset' );
		if ( srcset ) {
			image.sizes = '100vw';
			image.srcset = srcset;
		}
		image.src = link.href;

		caption.textContent = text ? text.textContent : '';
		caption.hidden = '' === caption.textContent;
		count.textContent = 'Photo ' + ( index + 1 ) + ' of ' + links.length;
	}

	function buttons() {
		return links.length > 1 ? [ prev, next, close ] : [ close ];
	}

	function onKeydown( e ) {
		if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
			if ( links.length > 1 && ! e.altKey && ! e.ctrlKey && ! e.metaKey ) {
				e.preventDefault();
				show( index + ( 'ArrowRight' === e.key ? 1 : -1 ) );
			}
		} else if ( 'Tab' === e.key ) {
			var all = buttons();
			var at = all.indexOf( document.activeElement );
			e.preventDefault();
			at = at < 0 ? 0 : ( at + ( e.shiftKey ? -1 : 1 ) + all.length ) % all.length;
			all[ at ].focus();
		}
	}

	function build() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'agm-lightbox';
		dialog.setAttribute( 'aria-labelledby', 'agm-lightbox-count' );

		var figure = document.createElement( 'figure' );
		figure.className = 'agm-lightbox__figure';
		image = document.createElement( 'img' );
		image.className = 'agm-lightbox__img';
		image.alt = '';
		caption = document.createElement( 'figcaption' );
		caption.className = 'agm-lightbox__caption';
		figure.appendChild( image );
		figure.appendChild( caption );

		count = document.createElement( 'p' );
		count.className = 'agm-lightbox__count';
		count.id = 'agm-lightbox-count';
		count.setAttribute( 'aria-live', 'polite' );

		prev = button( 'prev', 'Previous photo', '\u2039', function () { show( index - 1 ); } );
		next = button( 'next', 'Next photo', '\u203a', function () { show( index + 1 ); } );
		close = button( 'close', 'Close', '\u00d7', function () { dialog.close(); } );

		dialog.appendChild( figure );
		dialog.appendChild( count );
		dialog.appendChild( prev );
		dialog.appendChild( next );
		dialog.appendChild( close );

		dialog.addEventListener( 'keydown', onKeydown );
		// A click on the dialog itself is a click on the dark area around the photo.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'touchstart', function ( e ) {
			touchX = 1 === e.touches.length ? e.touches[ 0 ].clientX : null;
		}, { passive: true } );
		dialog.addEventListener( 'touchend', function ( e ) {
			if ( null === touchX || links.length < 2 ) {
				return;
			}
			var moved = e.changedTouches[ 0 ].clientX - touchX;
			touchX = null;
			if ( Math.abs( moved ) >= 50 ) {
				show( index + ( moved < 0 ? 1 : -1 ) );
			}
		}, { passive: true } );
		dialog.addEventListener( 'close', function () {
			document.documentElement.classList.remove( 'agm-lightbox-open' );
			image.removeAttribute( 'srcset' );
			image.removeAttribute( 'src' );
			if ( opener ) {
				opener.focus();
			}
		} );
		document.body.appendChild( dialog );
	}

	// from: the control that opened the viewer (focus returns there), else the photo's own link.
	function open( gallery, link, from ) {
		if ( ! dialog ) {
			build();
		}
		links = Array.prototype.slice.call( gallery.querySelectorAll( '.agm-gallery__link' ) );
		opener = from || link;
		prev.hidden = next.hidden = links.length < 2;
		prev.style.display = next.style.display = links.length < 2 ? 'none' : '';
		show( links.indexOf( link ) );
		dialog.showModal();
		document.documentElement.classList.add( 'agm-lightbox-open' );
		close.focus();
	}

	// "View all" and "+N" of a preview gallery: open at the photo they name; photos hidden by CSS are included.
	document.addEventListener( 'click', function ( e ) {
		var control = e.target.closest ? e.target.closest( '[data-agm-gallery] [data-agm-gallery-open]' ) : null;
		if ( ! control || e.defaultPrevented || 0 !== e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var gallery = control.closest( '[data-agm-gallery]' );
		var all = gallery.querySelectorAll( '.agm-gallery__link' );
		if ( ! all.length ) {
			return;
		}
		e.preventDefault();
		var at = parseInt( control.getAttribute( 'data-agm-gallery-open' ), 10 ) || 0;
		open( gallery, all[ Math.max( 0, Math.min( at, all.length - 1 ) ) ], control );
	} );

	// Delegated, so galleries added after load (page builders) work too.
	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( '[data-agm-gallery] .agm-gallery__link' ) : null;
		if ( ! link || e.defaultPrevented || 0 !== e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		e.preventDefault();
		open( link.closest( '[data-agm-gallery]' ), link );
	} );
}() );
