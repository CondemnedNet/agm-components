/**
 * Asset roles: filter the media modal by slot.
 *
 * The modal knows nothing about where it was opened from, so the click that opens it is the context:
 *   - inside the Featured image box (#postimagediv, or the block editor's featured image panel): the
 *     slot of the current post type (AGM_MEDIA_SLOTS.featured);
 *   - inside a WPBakery "attach_image" param (.vc_wrapper-param-type-attach_image inside the edit
 *     panel #vc_ui-panel-edit-element, which carries data-vc-shortcode="<tag>"; the param wrapper
 *     carries data-vc-shortcode-param-name): the slot of the matching target, optionally chosen by
 *     another field of the same element (for example the card's picture style).
 * That slot waits (3 seconds at most) until a library frame opens; the frame then queries with
 * agm_slot, and the server (includes/asset-roles.php) keeps only images whose role covers the slot.
 *   - inside a Pods file field that maps to a slot (AGM_MEDIA_SLOTS.fields: field name => slot, for
 *     the current post type): that slot.
 * Frames opened with no pending slot (Add Media, other Pods file fields, other WPBakery params) are
 * untouched. A slot with no images shows every image and says why: never an empty picker.
 */
( function ( $ ) {
	var cfg = window.AGM_MEDIA_SLOTS;
	if ( ! cfg || ! window.wp || ! wp.media || ! wp.media.view ) {
		return;
	}
	var pending = null, timer = null;

	function setPending( slot ) {
		pending = slot || null;
		clearTimeout( timer );
		if ( pending ) {
			timer = setTimeout( function () { pending = null; }, 3000 );
		}
	}

	function slotForWpbakery( target ) {
		var wrap = target.closest( '.vc_wrapper-param-type-attach_image' );
		if ( ! wrap ) {
			return null;
		}
		var param = wrap.getAttribute( 'data-vc-shortcode-param-name' );
		var panel = wrap.closest( '[data-vc-shortcode]' );
		var tag = panel ? panel.getAttribute( 'data-vc-shortcode' ) : '';
		for ( var i = 0; i < cfg.wpbakery.length; i++ ) {
			var t = cfg.wpbakery[ i ];
			if ( t.shortcode !== tag || t.param !== param ) {
				continue;
			}
			var slot = t.slot;
			if ( t.style_param && panel ) {
				var field = panel.querySelector( '[name="' + t.style_param + '"]' );
				var value = field ? field.value : '';
				if ( t.style_slots && Object.prototype.hasOwnProperty.call( t.style_slots, value ) ) {
					slot = t.style_slots[ value ];
				}
			}
			return slot;
		}
		return null;
	}

	document.addEventListener( 'click', function ( e ) {
		var el = e.target;
		if ( ! el || ! el.closest ) {
			return;
		}
		if ( cfg.featured && el.closest( '#postimagediv, .editor-post-featured-image' ) ) {
			setPending( cfg.featured );
			return;
		}
		var slot = slotForPodsField( el ) || slotForWpbakery( el );
		if ( slot ) {
			setPending( slot );
		}
	}, true );

	// The slot of the Pods file field the click is in, if that field maps to one.
	function slotForPodsField( target ) {
		var fields = cfg.fields || {};
		for ( var name in fields ) {
			if ( ! Object.prototype.hasOwnProperty.call( fields, name ) ) {
				continue;
			}
			var css = name.replace( /_/g, '-' );
			if ( target.closest( '.pods-form-ui-row-name-' + css + ', [data-name-clean="pods-meta-' + css + '"]' ) ) {
				return fields[ name ];
			}
		}
		return null;
	}

	function format( text, a, b ) {
		return text.replace( '%1$s', a ).replace( '%2$s', b ).replace( '%s', a );
	}

	// Apply the pending slot whenever a library frame opens.
	var Select = wp.media.view.MediaFrame.Select;
	var init = Select.prototype.initialize;
	Select.prototype.initialize = function () {
		init.apply( this, arguments );
		this.on( 'open', function () {
			var slot = pending;
			pending = null;
			var state = this.state && this.state();
			var library = state && state.get( 'library' );
			if ( ! library || ! library.props ) {
				return;
			}
			if ( slot && cfg.counts[ slot ] > 0 ) {
				this._agmSlot = slot;
				this._agmNone = '';
				library.props.set( { agm_slot: slot, agm_all: '' } );
				// Changing the query empties the library for a moment, which makes WordPress open on the
				// Upload tab: go to the library as soon as the filtered images arrive.
				var frame = this;
				library.once( 'add reset', function () {
					if ( library.length && frame.content && 'upload' === frame.content.mode() && frame.router && frame.router.get() && frame.router.get().get( 'browse' ) ) {
						frame.content.mode( 'browse' );
					}
				} );
			} else {
				this._agmSlot = '';
				this._agmNone = slot || '';
				library.props.unset( 'agm_slot' );
				library.props.unset( 'agm_all' );
			}
			this.trigger( 'agm:slot' );
		}, this );
	};

	// The toggle and the line that says what is shown.
	var AgmSlotView = wp.media.View.extend( {
		className: 'agm-media-slot',
		events: { 'change input': 'toggle' },
		initialize: function () {
			var frame = this.options.controller;
			frame.on( 'agm:slot', this.render, this ); // Not listenTo: the frame's own on() breaks Backbone's clean-up.
			this.listenTo( this.options.collection.props, 'change:agm_slot', this.render );
		},
		toggle: function ( e ) {
			this.options.collection.props.set( 'agm_all', e.target.checked ? '1' : '' );
		},
		render: function () {
			var frame = this.options.controller;
			var props = this.options.collection.props;
			var slot = props.get( 'agm_slot' );
			var html = '';
			if ( slot ) {
				var names = ( cfg.roles[ slot ] || [] ).join( ', ' );
				html = '<label><input type="checkbox"' + ( props.get( 'agm_all' ) ? ' checked' : '' ) + '> ' + _.escape( cfg.text.showAll ) + '</label>' +
					'<span>' + _.escape( format( cfg.text.showing, cfg.slots[ slot ] || slot, names ) ) + '</span>';
			} else if ( frame._agmNone ) {
				html = '<span>' + _.escape( format( cfg.text.none, cfg.slots[ frame._agmNone ] || frame._agmNone ) ) + '</span>';
			}
			this.$el.html( html ).toggle( '' !== html );
			return this;
		}
	} );

	var Browser = wp.media.view.AttachmentsBrowser;
	var createToolbar = Browser.prototype.createToolbar;
	Browser.prototype.createToolbar = function () {
		createToolbar.apply( this, arguments );
		if ( this.toolbar && this.collection && this.collection.props && this.controller ) {
			this.toolbar.set( 'agmSlot', new AgmSlotView( {
				controller: this.controller,
				collection: this.collection,
				priority: -45
			} ).render() );
		}
	};
}( jQuery ) );
