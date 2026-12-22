<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_nav]
 *
 * Previous / back / next bar for the single page of a record (ministry, team, person, or any type in the
 * record registry). The order is the first category's root (a parent and all its children, see
 * includes/records.php), then the categories in order, then sort order, then title; records that are not
 * shown are skipped.
 * Takes no attributes: it shows the bar of the page being viewed, and nothing on any other page.
 * Single pages already start with the bar; use the shortcode to place it again, for example at the
 * end of a long description.
 *
 * Other record types add their own bar through the agm_nav_context filter (sermons do).
 */
add_shortcode( 'agm_nav', function () {
	$post = get_queried_object();
	if ( ! ( $post instanceof WP_Post ) ) {
		return agm_missing( 'agm_nav', 'it only works on the page of a record' );
	}
	$html = agm_nav_for_post( $post );
	if ( '' === $html ) {
		return agm_missing( 'agm_nav', 'there is no previous / next bar for this page' );
	}
	return $html;
} );

/**
 * The bar for a post, or '' when its type has none. Filter agm_nav_context returns the arguments
 * of agm_render_nav() for the post, or null when it is not a record of that filter's type.
 */
function agm_nav_for_post( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$args = apply_filters( 'agm_nav_context', null, $post );
	return is_array( $args ) ? agm_render_nav( $args ) : '';
}

/**
 * Render the bar.
 *
 * $args: label (aria-label of the nav), prev / next / back = array( 'url' => '/path/', 'title' => 'Name' ) or null.
 * The arrows are decorative. The links read "Previous: Youth", "Back to Ministries", "Next: Vessels of Honor".
 * An empty previous or next keeps its slot so that Back stays centred. Returns '' when all three are empty.
 */
function agm_render_nav( $args ) {
	$args = wp_parse_args( $args, array(
		'label' => '',
		'prev'  => null,
		'next'  => null,
		'back'  => null,
	) );

	$item = function ( $link ) {
		if ( ! is_array( $link ) || empty( $link['url'] ) || '' === trim( (string) ( isset( $link['title'] ) ? $link['title'] : '' ) ) ) {
			return null;
		}
		return array( 'url' => esc_url( $link['url'] ), 'title' => esc_html( wp_strip_all_tags( $link['title'] ) ) );
	};
	$prev = $item( $args['prev'] );
	$next = $item( $args['next'] );
	$back = $item( $args['back'] );
	if ( ! $prev && ! $next && ! $back ) {
		return '';
	}

	$html = '<nav class="agm-nav"' . ( '' !== trim( (string) $args['label'] ) ? ' aria-label="' . esc_attr( $args['label'] ) . '"' : '' ) . '>';

	$html .= '<div class="agm-nav__slot agm-nav__slot--prev">';
	if ( $prev ) {
		$html .= '<a class="agm-nav__link agm-nav__link--prev" href="' . $prev['url'] . '" rel="prev"><span class="agm-nav__arrow" aria-hidden="true">&lsaquo;</span><span class="agm-nav__label">Previous:&nbsp;</span><span class="agm-nav__title">' . $prev['title'] . '</span></a>';
	}
	$html .= '</div>';

	$html .= '<div class="agm-nav__slot agm-nav__slot--back">';
	if ( $back ) {
		$html .= '<a class="' . esc_attr( agm_button_classes( 'secondary' ) ) . ' agm-nav__back" href="' . $back['url'] . '">Back to ' . $back['title'] . '</a>';
	}
	$html .= '</div>';

	$html .= '<div class="agm-nav__slot agm-nav__slot--next">';
	if ( $next ) {
		$html .= '<a class="agm-nav__link agm-nav__link--next" href="' . $next['url'] . '" rel="next"><span class="agm-nav__label">Next:&nbsp;</span><span class="agm-nav__title">' . $next['title'] . '</span><span class="agm-nav__arrow" aria-hidden="true">&rsaquo;</span></a>';
	}
	$html .= '</div>';

	return $html . '</nav>';
}

/**
 * 'ministry' or 'team' for a ministry record (a record saved without a type counts as a ministry).
 */
function agm_ministry_type( $post_id ) {
	return agm_record_subtype( $post_id, agm_record_type( agm_pod_name( 'ministry' ) ) );
}
