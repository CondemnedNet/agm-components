<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_group]
 * [agm_gathering key="sunday-worship" format="short"]
 * [agm_address location="eldridge-st" format="stacked"]
 * [/agm_group]
 *
 * Keeps several components together as one unit, each on its own line, for when they
 * belong under one heading. The heading itself stays in the page content.
 * Only shortcodes inside are shown; any other text is ignored.
 */
add_shortcode( 'agm_group', function ( $atts, $content = '' ) {
	// WPBakery front-end editor: the content holds WPBakery's own wrapper around each child
	// (so each one can be edited) and an anchor for new ones. Keep it all as it is.
	$content = (string) $content;
	if ( false !== strpos( $content, 'vc_container_anchor' ) || ( function_exists( 'vc_is_page_editable' ) && vc_is_page_editable() ) ) {
		return '<div class="agm-group agm-group--editing">' . do_shortcode( $content ) . '</div>';
	}

	$items = '';
	if ( preg_match_all( '/' . get_shortcode_regex() . '/s', (string) $content, $m ) ) {
		foreach ( $m[0] as $shortcode ) {
			$out = trim( do_shortcode( $shortcode ) );
			if ( '' !== trim( wp_strip_all_tags( $out, true ) ) ) {
				$items .= '<div class="agm-group__item">' . $out . '</div>';
			}
		}
	}
	if ( '' === $items ) {
		return agm_missing( 'agm_group', 'nothing to show inside the group' );
	}
	return '<div class="agm-group">' . $items . '</div>';
} );
