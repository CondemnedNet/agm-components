<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_link key="giving-online" variant="button-primary" label="Give Now" open="modal"]
 *
 * key      agm_links slug (required)
 * variant  inline | button-primary | button-secondary | button-outline   (default inline)
 * label    optional text override (default: the record's Default Label, then its title)
 * open     same | new-tab | modal   (default same; modal only applies to Church Center URLs)
 * icon     optional icon name, shown inside the link before the label (see agm_icons())
 */
add_shortcode( 'agm_link', function ( $atts ) {
	$a = shortcode_atts( array(
		'key'     => '',
		'variant' => 'inline',
		'label'   => '',
		'open'    => 'same',
		'icon'    => '',
	), $atts, 'agm_link' );

	$pod = agm_get_record( 'link', $a['key'] );
	if ( ! $pod ) {
		return agm_missing( 'agm_link', 'no published link with key "' . $a['key'] . '"' );
	}
	return agm_render_link( $pod, $a );
} );

/**
 * Render a link record. Shared with other components (e.g. a gathering's online link).
 */
function agm_render_link( $pod, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'variant' => 'inline',
		'label'   => '',
		'open'    => 'same',
		'class'   => '',
		'icon'    => '',
	) );

	// Remove the Church Center modal parameter if it was stored with the URL. How a link opens
	// is decided by the placement (the "open" attribute), never by the record.
	$url = esc_url( remove_query_arg( 'open-in-church-center-modal', agm_field( $pod, 'destination_url' ) ) );
	if ( '' === $url ) {
		return agm_missing( 'agm_link', 'link "' . $pod->field( 'post_name' ) . '" has no destination URL' );
	}

	$label = sanitize_text_field( $args['label'] );
	if ( '' === $label ) {
		$label = agm_field( $pod, 'default_label' );
	}
	if ( '' === $label ) {
		$label = (string) $pod->field( 'post_title' );
	}

	$variant = agm_allowed( $args['variant'], array( 'inline', 'button-primary', 'button-secondary', 'button-outline' ), 'inline' );
	$open    = agm_allowed( $args['open'], array( 'same', 'new-tab', 'modal' ), 'same' );

	$classes = array( 'agm-link', 'agm-link--' . $variant );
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
