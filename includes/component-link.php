<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_link key="giving-online" variant="button-primary" label="Give Now" open="modal"]
 * [agm_link page="1383" variant="button-outline"]
 * [agm_link href="/history/" label="Our story"]
 *
 * key      agm_links slug. The target is a link record.
 * page     ID of a published page or post (an internal link that survives slug changes).
 *          The label defaults to the title.
 * href     internal relative path only, e.g. /history/ (starts with one "/", no scheme).
 *          The label defaults to the title of the page the path belongs to.
 *          Use one of key, page or href. If several are given, key wins, then page, then href.
 *          External addresses always go through a link record.
 * variant  inline | button-primary | button-secondary | button-outline | button-brand | button-accent   (default inline)
 * size     sm   (buttons only: a smaller button; ignored for inline links)
 * label    optional text override (default: the record's Default Label, then its title)
 * open     same | new-tab | modal   (default same; modal only applies to Church Center URLs)
 * icon     optional icon name, shown inside the link before the label (see agm_icons())
 */
add_shortcode( 'agm_link', function ( $atts ) {
	$a = shortcode_atts( array(
		'key'     => '',
		'page'    => '',
		'href'    => '',
		'variant' => 'inline',
		'size'    => '',
		'label'   => '',
		'open'    => 'same',
		'icon'    => '',
	), $atts, 'agm_link' );

	$target = agm_link_target( $a );
	if ( '' !== $target['error'] ) {
		return agm_missing( 'agm_link', $target['error'] );
	}
	return agm_render_link( $target, $a );
} );

/**
 * Resolve what a link points to. Used by [agm_link] and by components with their own link attributes.
 *
 * $atts: key (link record slug), page (post ID), href (internal path), label (optional, used for href).
 * Precedence when several are given: key, then page, then href.
 *
 * Returns array( 'url' => '', 'label' => '', 'pod' => Pods|null, 'error' => '' ).
 * 'error' is set (and 'url' empty) when the target cannot be shown; callers pass it to agm_missing().
 * 'url' is ready for an href attribute (callers still escape it with esc_url()).
 */
function agm_link_target( $atts ) {
	$atts = wp_parse_args( $atts, array(
		'key'   => '',
		'page'  => '',
		'href'  => '',
		'label' => '',
	) );

	$target = array(
		'url'   => '',
		'label' => '',
		'pod'   => null,
		'error' => '',
	);

	$key  = trim( (string) $atts['key'] );
	$page = trim( (string) $atts['page'] );
	$href = trim( (string) $atts['href'] );

	if ( '' !== $key ) {
		$pod = agm_get_record( 'link', $key );
		if ( ! $pod ) {
			$target['error'] = 'no published link with key "' . $key . '"';
			return $target;
		}
		return agm_link_target_from_record( $pod );
	}

	if ( '' !== $page ) {
		$id   = absint( $page );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) || 'attachment' === $post->post_type ) {
			$target['error'] = 'no published page or post with ID "' . $page . '"';
			return $target;
		}
		$url = wp_make_link_relative( (string) get_permalink( $post ) );
		if ( '' === $url ) {
			$target['error'] = 'page ' . $id . ' has no address';
			return $target;
		}
		$target['url']   = $url;
		$target['label'] = get_the_title( $post );
		return $target;
	}

	if ( '' !== $href ) {
		// Internal relative paths only: one leading "/", no scheme, no backslash, no whitespace or control characters.
		if ( ! preg_match( '#^/(?!/)[^\\\\\s\x00-\x1f\x7f]*$#D', $href ) ) {
			$target['error'] = 'href "' . $href . '" is not an internal path (it must start with a single "/")';
			return $target;
		}
		$label = sanitize_text_field( $atts['label'] );
		if ( '' === $label ) {
			$post_id = url_to_postid( home_url( $href ) );
			$post    = $post_id ? get_post( $post_id ) : null;
			if ( ! $post || 'publish' !== $post->post_status ) {
				$target['error'] = 'href "' . $href . '" needs a label (no published page found at that path)';
				return $target;
			}
			$label = get_the_title( $post );
		}
		$target['url']   = esc_url( $href );
		$target['label'] = $label;
		return $target;
	}

	$target['error'] = 'give a key, page or href';
	return $target;
}

/**
 * Target of a link record (Pods object). See agm_link_target() for the returned array.
 */
function agm_link_target_from_record( $pod ) {
	$target = array(
		'url'   => '',
		'label' => '',
		'pod'   => $pod,
		'error' => '',
	);

	// Remove the Church Center modal parameter if it was stored with the URL. How a link opens
	// is decided by the placement (the "open" attribute), never by the record.
	$url = esc_url( remove_query_arg( 'open-in-church-center-modal', agm_field( $pod, 'destination_url' ) ) );
	if ( '' === $url ) {
		$target['error'] = 'link "' . $pod->field( 'post_name' ) . '" has no destination URL';
		return $target;
	}

	$label = agm_field( $pod, 'default_label' );
	if ( '' === $label ) {
		$label = (string) $pod->field( 'post_title' );
	}
	$target['url']   = $url;
	$target['label'] = $label;
	return $target;
}

/**
 * CSS classes of a button, for components that print their own links (cards, navigation).
 *
 * $variant: button-primary | button-secondary | button-outline | button-brand | button-accent
 *           (the "button-" prefix is optional). $size: '' or 'sm'.
 * Returns e.g. 'agm-button agm-button--brand agm-button--sm', or '' for an unknown variant.
 */
function agm_button_classes( $variant, $size = '' ) {
	$variant = preg_replace( '/^button-/', '', strtolower( trim( (string) $variant ) ) );
	$variant = agm_allowed( $variant, array( 'primary', 'secondary', 'outline', 'brand', 'accent' ), '' );
	if ( '' === $variant ) {
		return '';
	}
	$classes = 'agm-button agm-button--' . $variant;
	if ( 'sm' === agm_allowed( $size, array( 'sm' ), '' ) ) {
		$classes .= ' agm-button--sm';
	}
	return $classes;
}

/**
 * Render a link. Shared with other components (e.g. a gathering's online link).
 *
 * $pod_or_target: a link record (Pods object) or a target from agm_link_target().
 * $args: variant, size, label, open, class, icon.
 */
function agm_render_link( $pod_or_target, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'variant' => 'inline',
		'size'    => '',
		'label'   => '',
		'open'    => 'same',
		'class'   => '',
		'icon'    => '',
	) );

	if ( is_array( $pod_or_target ) ) {
		$target = $pod_or_target;
	} else {
		$target = agm_link_target_from_record( $pod_or_target );
	}
	if ( ! empty( $target['error'] ) || empty( $target['url'] ) ) {
		return agm_missing( 'agm_link', ! empty( $target['error'] ) ? $target['error'] : 'no destination URL' );
	}

	$url   = esc_url( $target['url'] );
	$label = sanitize_text_field( $args['label'] );
	if ( '' === $label ) {
		$label = (string) $target['label'];
	}

	$variant = agm_allowed( $args['variant'], array( 'inline', 'button-primary', 'button-secondary', 'button-outline', 'button-brand', 'button-accent' ), 'inline' );
	$open    = agm_allowed( $args['open'], array( 'same', 'new-tab', 'modal' ), 'same' );

	$classes = array( 'agm-link', 'agm-link--' . $variant );
	if ( 'inline' !== $variant ) {
		$classes[] = agm_button_classes( $variant, $args['size'] );
	}
	if ( '' !== $args['class'] ) {
		$classes[] = sanitize_html_class( $args['class'] );
	}

	$attrs  = '';
	$suffix = '';

	if ( 'modal' === $open ) {
		if ( agm_is_church_center( $url ) ) {
			$attrs .= ' data-open-in-church-center-modal="true"';
			agm_enqueue_church_center_modal( true );
		} else {
			$open = 'same'; // Modal is only supported for Church Center pages.
		}
	}

	if ( 'new-tab' === $open ) {
		$attrs  .= ' target="_blank" rel="noopener"';
		$suffix  = '<span class="agm-sr-only"> (opens in a new tab)</span>';
	}

	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
		esc_attr( implode( ' ', $classes ) ),
		$url,
		$attrs,
		agm_icon( $args['icon'] ) . esc_html( $label ),
		$suffix
	);
}
