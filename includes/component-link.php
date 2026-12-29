<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_link key="giving-online" emphasis="primary" label="Give Now" open="modal"]
 * [agm_link page="1383" emphasis="secondary"]
 * [agm_link href="/history/" label="Our story"]
 *
 * key      agm_links slug. The target is a link record.
 * page     ID of a published page or post (an internal link that survives slug changes).
 *          The label defaults to the title.
 * href     internal relative path only, e.g. /history/ (starts with one "/", no scheme).
 *          The label defaults to the title of the page the path belongs to.
 *          Use one of key, page or href. If several are given, key wins, then page, then href.
 *          External addresses always go through a link record.
 * emphasis primary | secondary | tertiary   (default tertiary, a text link; see Emphasis in the README)
 * size     sm   (buttons only, so primary and secondary: a smaller button; ignored for tertiary)
 * variant  older names, still work: inline (= tertiary), button-primary (= primary), button-secondary (= primary,
 *          it used to be a filled dark button), button-outline and button-brand (= secondary), button-accent (= primary).
 *          emphasis wins when both are given. Where Used lists the links that still use variant.
 * label    optional text override (default: the record's Default Label, then its title)
 * open     same | new-tab | modal   (default same; modal only applies to Church Center URLs; ignored for
 *          email, phone and text links)
 * icon     optional icon name, shown inside the link before the label (see agm_icons())
 */
add_shortcode( 'agm_link', function ( $atts ) {
	$a = shortcode_atts( array(
		'key'     => '',
		'page'    => '',
		'href'    => '',
		'emphasis' => '',
		'variant'  => '',
		'size'     => '',
		'label'    => '',
		'open'     => 'same',
		'icon'     => '',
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
 * 'url' is ready for an href attribute (callers still escape it with esc_url()). The address in a
 * mailto: url is already obfuscated with antispambot().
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

	$raw = agm_field( $pod, 'destination_url' );
	if ( agm_link_opens_app( $raw ) ) {
		// No remove_query_arg() here: it would turn "%20" in a subject or message into "+".
		$result = agm_link_destination( $raw );
		$url    = esc_url( agm_link_destination_href( '' === $result['error'] ? $result['value'] : $raw ) );
	} else {
		// Remove the Church Center modal parameter if it was stored with the URL. How a link opens
		// is decided by the placement (the "open" attribute), never by the record.
		$url = esc_url( remove_query_arg( 'open-in-church-center-modal', $raw ) );
	}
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
 * The emphasis levels, from the most to the least prominent.
 */
function agm_emphasis_levels() {
	return array( 'primary', 'secondary', 'tertiary' );
}

/**
 * Emphasis for each older [agm_link] variant. button-secondary was a filled dark button; it now
 * shows as a filled primary button and Where Used lists it to be tidied up by hand.
 */
function agm_legacy_variant_map() {
	return array(
		'inline'           => 'tertiary',
		'button-primary'   => 'primary',
		'button-secondary' => 'primary',
		'button-outline'   => 'secondary',
		'button-brand'     => 'secondary',
		'button-accent'    => 'primary',
	);
}

/**
 * Resolve the emphasis of a link from its two attributes.
 *
 * A valid $emphasis wins. Otherwise a known older $variant maps through agm_legacy_variant_map().
 * Otherwise tertiary. Returns array( 'emphasis' => level, 'variant' => the older variant that decided it, or '' ).
 */
function agm_link_emphasis( $emphasis, $variant ) {
	$emphasis = agm_allowed( $emphasis, agm_emphasis_levels(), '' );
	if ( '' !== $emphasis ) {
		return array( 'emphasis' => $emphasis, 'variant' => '' );
	}
	$variant = strtolower( trim( (string) $variant ) );
	$map     = agm_legacy_variant_map();
	if ( isset( $map[ $variant ] ) ) {
		return array( 'emphasis' => $map[ $variant ], 'variant' => $variant );
	}
	return array( 'emphasis' => 'tertiary', 'variant' => '' );
}

/**
 * CSS classes of a button, for components that print their own links (cards, navigation).
 *
 * $emphasis: primary | secondary | tertiary. The older names outline, brand and accent, and the older
 *            variants button-primary | button-outline | button-brand | button-accent still work.
 *            button-secondary (the old filled dark button) gives a primary button.
 * $size: '' or 'sm' (ignored for tertiary).
 * Returns e.g. 'agm-button agm-button--secondary agm-button--sm', or '' for an unknown value.
 */
function agm_button_classes( $emphasis, $size = '' ) {
	$modifier = strtolower( trim( (string) $emphasis ) );
	if ( 0 === strpos( $modifier, 'button-' ) ) {
		$modifier = 'button-secondary' === $modifier ? 'primary' : substr( $modifier, 7 );
	}
	$modifier = agm_allowed( $modifier, array( 'primary', 'secondary', 'tertiary', 'outline', 'brand', 'accent' ), '' );
	if ( '' === $modifier ) {
		return '';
	}
	$classes = 'agm-button agm-button--' . $modifier;
	if ( 'tertiary' !== $modifier && 'sm' === agm_allowed( $size, array( 'sm' ), '' ) ) {
		$classes .= ' agm-button--sm';
	}
	return $classes;
}

/**
 * Render a link. Shared with other components (e.g. a gathering's online link).
 *
 * $pod_or_target: a link record (Pods object) or a target from agm_link_target().
 * $args: emphasis, variant (older names), size, label, open, class, icon.
 */
function agm_render_link( $pod_or_target, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'emphasis' => '',
		'variant'  => '',
		'size'     => '',
		'label'    => '',
		'open'     => 'same',
		'class'    => '',
		'icon'     => '',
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

	$resolved = agm_link_emphasis( $args['emphasis'], $args['variant'] );
	$open     = agm_allowed( $args['open'], array( 'same', 'new-tab', 'modal' ), 'same' );
	if ( agm_link_opens_app( $url ) ) {
		$open = 'same';
	}

	$classes = array( 'agm-link' );
	if ( 'inline' === $resolved['variant'] ) {
		$classes[] = 'agm-link--inline';
	} elseif ( '' !== $resolved['variant'] ) {
		// Older variant: keep its class and take the button classes from it, so the markup is as before.
		$classes[] = 'agm-link--' . $resolved['variant'];
		$classes[] = agm_button_classes( $resolved['variant'], $args['size'] );
	} elseif ( 'tertiary' === $resolved['emphasis'] ) {
		$classes[] = 'agm-link--tertiary';
	} else {
		$classes[] = agm_button_classes( $resolved['emphasis'], $args['size'] );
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
		agm_icon( $args['icon'] ) . agm_obfuscate_emails( esc_html( $label ), $url ),
		$suffix
	);
}
