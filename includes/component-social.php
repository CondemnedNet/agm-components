<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_social networks="facebook,instagram,youtube" display="icons"]
 *
 * Social profile links. For each network the URL comes from a published AGM Link whose
 * "Social network" is set to it (the canonical source); a network with no such link falls back
 * to the theme's own settings, through an adapter.
 *
 * networks  optional comma-separated list, also sets the order
 *           (default: every supported network that has a URL)
 * display   icons | text | both   (default icons; icons always carry a hidden text label)
 * open      same | new-tab   (default same)
 *
 * The visible label is the AGM Link's Default Label, else the network's name.
 * A network without a valid URL in either place renders nothing.
 * Supported networks: see agm_social_networks().
 */
add_shortcode( 'agm_social', function ( $atts ) {
	$a = shortcode_atts( array(
		'networks' => '',
		'display'  => 'icons',
		'open'     => 'same',
	), $atts, 'agm_social' );

	return agm_render_social( $a );
} );

/**
 * Supported networks, in default order: key => visible label.
 * Each key has an icon of the same name in agm_icons().
 */
function agm_social_networks() {
	return array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'twitter'   => 'X (Twitter)',
		'flickr'    => 'Flickr',
	);
}

// The "Social network" field on AGM Links is defined in includes/schema.php.

/**
 * Social profiles from AGM Links: network => [ 'id' => post ID, 'url' => ..., 'label' => Default Label ].
 * Published links only, in menu order; if two links name the same network, the first wins.
 */
function agm_social_record_links() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	if ( ! function_exists( 'pods' ) ) {
		return $out;
	}
	$ids = get_posts( array(
		'post_type'        => agm_pod_name( 'link' ),
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'fields'           => 'ids',
		'meta_query'       => array(
			array(
				'key'     => 'social_network',
				'value'   => '',
				'compare' => '!=',
			),
		),
		'orderby'          => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
		'suppress_filters' => false,
	) );
	$supported = agm_social_networks();
	foreach ( $ids as $id ) {
		$pod = agm_get_record_by_id( 'link', $id );
		if ( ! $pod ) {
			continue;
		}
		$network = strtolower( trim( (string) $pod->field( 'social_network' ) ) );
		if ( ! isset( $supported[ $network ] ) || isset( $out[ $network ] ) ) {
			continue;
		}
		$out[ $network ] = array(
			'id'    => (int) $id,
			'url'   => agm_field( $pod, 'destination_url' ),
			'label' => agm_field( $pod, 'default_label' ),
		);
	}
	return $out;
}

/**
 * Social URLs: network => URL. AGM Links first, then the active theme's settings for any
 * network without a link. Only valid http(s) URLs are returned.
 * Filter 'agm_social_links' to override or to support another theme.
 */
function agm_social_links() {
	$raw   = array();
	$theme = strtolower( wp_get_theme()->get_template() );

	if ( false !== strpos( $theme, 'osmosis' ) ) {
		// Osmosis: Theme Options > Social Media, stored in grve_osmosis_options['social_options'].
		// Unused networks hold placeholder text such as "LinkedIn", which the URL check drops.
		$options = get_option( 'grve_osmosis_options' );
		if ( is_array( $options ) && ! empty( $options['social_options'] ) && is_array( $options['social_options'] ) ) {
			$raw = $options['social_options'];
		}
	}

	foreach ( agm_social_record_links() as $network => $record ) {
		$raw[ $network ] = $record['url'];
	}

	$raw   = apply_filters( 'agm_social_links', $raw );
	$links = array();
	foreach ( (array) $raw as $network => $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';
		if ( '' !== $url && preg_match( '#^https?://#i', $url ) && false !== filter_var( $url, FILTER_VALIDATE_URL ) ) {
			$links[ strtolower( (string) $network ) ] = $url;
		}
	}
	return $links;
}

/**
 * The markup of a list of social links, shared by [agm_social] and record pages.
 * $items: list of array( 'network' => key of agm_social_networks(), 'url' => valid http(s) URL, 'label' => text ).
 * $args:  'display' icons | text | both, 'open' same | new-tab, 'class' extra classes on the list ('' none).
 * Icons always carry the label as hidden text. '' when there are no items.
 */
function agm_social_list_html( $items, $args ) {
	$display = $args['display'];
	$open    = $args['open'];
	$out     = '';
	foreach ( $items as $item ) {
		$network = $item['network'];
		$label   = $item['label'];

		$inner = '';
		if ( 'text' !== $display ) {
			$inner .= agm_icon( $network );
		}
		$inner .= 'icons' === $display
			? '<span class="agm-sr-only">' . esc_html( $label ) . '</span>'
			: '<span class="agm-social__label">' . esc_html( $label ) . '</span>';

		$attrs = '';
		if ( 'new-tab' === $open ) {
			$attrs  = ' target="_blank" rel="noopener"';
			$inner .= '<span class="agm-sr-only"> (opens in a new tab)</span>';
		}

		$out .= sprintf(
			'<li class="agm-social__item"><a class="agm-social__link agm-social__link--%1$s" href="%2$s"%3$s>%4$s</a></li>',
			esc_attr( $network ),
			esc_url( $item['url'] ),
			$attrs,
			$inner
		);
	}

	if ( '' === $out ) {
		return '';
	}
	$class = '' === $args['class'] ? '' : ' ' . esc_attr( $args['class'] );
	return '<ul class="agm-social agm-social--' . $display . $class . '">' . $out . '</ul>';
}

function agm_render_social( $args ) {
	$supported = agm_social_networks();
	$links     = agm_social_links();
	$display   = agm_allowed( $args['display'], array( 'icons', 'text', 'both' ), 'icons' );
	$open      = agm_allowed( $args['open'], array( 'same', 'new-tab' ), 'same' );

	$order = array_keys( $supported );
	if ( '' !== trim( (string) $args['networks'] ) ) {
		$order = array_filter( array_map( 'trim', explode( ',', strtolower( $args['networks'] ) ) ) );
	}

	$items = array();
	foreach ( array_unique( $order ) as $network ) {
		if ( ! isset( $supported[ $network ], $links[ $network ] ) ) {
			continue;
		}
		$records = agm_social_record_links();
		$items[] = array(
			'network' => $network,
			'url'     => $links[ $network ],
			'label'   => ! empty( $records[ $network ]['label'] ) ? $records[ $network ]['label'] : $supported[ $network ],
		);
	}

	$html = agm_social_list_html( $items, array(
		'display' => $display,
		'open'    => $open,
		'class'   => '',
	) );
	if ( '' === $html ) {
		return agm_missing( 'agm_social', 'no social links with a URL in AGM Links or the theme settings' );
	}
	return $html;
}
