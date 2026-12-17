<?php
/**
 * AGM shortcodes inside Osmosis theme elements.
 *
 * Some elements from the Osmosis VC Extension plugin print their text content as is, without
 * running shortcodes in it, so an AGM shortcode placed there shows as raw text. For those
 * elements, the AGM shortcodes in their output are rendered. Nothing else in that output changes:
 * other shortcodes stay as the element left them.
 *
 * The elements wrap their content in a paragraph, so components render in their inline form where
 * they have one (agm_inline_context): a stacked address or mailing address becomes lines joined by
 * <br>, like typed text. Gathering cards, social lists and groups stay blocks.
 *
 * Elements that already run shortcodes (grve_image_text, grve_media_box, grve_message_box) need
 * nothing. Add more tags with the 'agm_theme_content_tags' filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme element shortcodes whose content gets AGM shortcodes rendered.
 */
function agm_theme_content_tags() {
	return (array) apply_filters( 'agm_theme_content_tags', array(
		'grve_icon_box',
		'grve_callout',
		'grve_promo',
		'grve_quote',
		'grve_slogan',
		'grve_list',
	) );
}

/**
 * Render only the AGM shortcodes in a piece of HTML. [[agm_…]] stays escaped, as usual.
 */
function agm_do_agm_shortcodes( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, '[agm_' ) ) {
		return $html;
	}
	$tags = array_values( array_filter(
		array( 'agm_link', 'agm_address', 'agm_gathering', 'agm_contact', 'agm_social', 'agm_group' ),
		'shortcode_exists'
	) );
	if ( ! $tags ) {
		return $html;
	}
	$old  = agm_inline_context( true );
	$html = preg_replace_callback( '/' . get_shortcode_regex( $tags ) . '/', 'do_shortcode_tag', $html );
	agm_inline_context( $old );
	return $html;
}

add_filter( 'do_shortcode_tag', function ( $output, $tag ) {
	if ( is_string( $output ) && in_array( $tag, agm_theme_content_tags(), true ) ) {
		return agm_do_agm_shortcodes( $output );
	}
	return $output;
}, 10, 2 );
