/*
 * AGM Components: the "agm_media" WPBakery param. Opens the media library limited to one video type and
 * stores the attachment ID in the param's hidden field.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.agm-vc-media__choose', function ( event ) {
		event.preventDefault();
		var box = $( this ).closest( '.agm-vc-media' );
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		var frame = wp.media( {
			title: 'Choose a video',
			library: { type: box.attr( 'data-library' ) || 'video' },
			multiple: false,
			button: { text: 'Use this video' }
		} );
		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			box.find( 'input.wpb_vc_param_value' ).val( attachment.id ).trigger( 'change' );
			box.find( '.agm-vc-media__name' ).text( attachment.filename || attachment.title );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.agm-vc-media__clear', function ( event ) {
		event.preventDefault();
		var box = $( this ).closest( '.agm-vc-media' );
		box.find( 'input.wpb_vc_param_value' ).val( '' ).trigger( 'change' );
		box.find( '.agm-vc-media__name' ).text( 'None' );
	} );
}( window.jQuery ) );
