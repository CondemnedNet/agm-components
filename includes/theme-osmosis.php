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

/**
 * The registered record types that exist as post types, for the Osmosis page template and header.
 */
function agm_record_page_types() {
	return array_values( array_filter( array_keys( agm_record_types() ), 'post_type_exists' ) );
}

/**
 * Under Osmosis, the single pages of every registered record type (ministries, people, sermons and
 * any type added to the registry) use the theme's page template.
 * Its post template (single.php) would add a second featured image, the date / author / comments
 * line and an empty About the Author box around the plugin's own content. Other themes are left as
 * they are. Change the list with the 'agm_osmosis_page_template_types' filter.
 */
add_filter( 'template_include', function ( $template ) {
	if ( ! function_exists( 'agm_is_osmosis_theme' ) || ! agm_is_osmosis_theme() ) {
		return $template;
	}
	$types = (array) apply_filters( 'agm_osmosis_page_template_types', agm_record_page_types() );
	if ( ! is_singular( $types ) ) {
		return $template;
	}
	$page = locate_template( 'page.php' );
	return $page ? $page : $template;
}, 20 );

/**
 * Under Osmosis, record pages show the plugin's compact header (agm_record_header) instead of the
 * theme's 350px title bar, as if "Disable title" were ticked on the page.
 */
add_filter( 'get_post_metadata', function ( $value, $object_id, $meta_key ) {
	if ( 'grve_disable_title' !== $meta_key || is_admin() || ! did_action( 'wp' ) || ! function_exists( 'agm_record_header_enabled' ) ) {
		return $value;
	}
	$types = agm_record_page_types();
	if ( ! is_singular( $types ) || (int) $object_id !== get_queried_object_id() ) {
		return $value;
	}
	return agm_record_header_enabled( get_post( $object_id ) ) ? array( 'yes' ) : $value;
}, 10, 3 );

/**
 * Image sizes the Osmosis theme registers (names start with "grve-"), for the Image sizes page.
 * The pruning itself (includes/image-sizes.php) works under any theme; only the naming is here.
 */
function agm_theme_image_sizes() {
	$names = array_keys( wp_get_registered_image_subsizes() );
	$theme = ( function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme() )
		? array_values( array_filter( $names, function ( $name ) {
			return 0 === strpos( $name, 'grve-' );
		} ) )
		: array();
	return (array) apply_filters( 'agm_theme_image_sizes', $theme );
}
