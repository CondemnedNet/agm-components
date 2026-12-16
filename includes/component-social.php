<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_social networks="facebook,instagram,youtube" display="icons"]
 *
 * Social profile links. The URLs are read from the theme's own settings (single source),
 * through an adapter, so a theme change only needs a new adapter.
 *
 * networks  optional comma-separated list, also sets the order
 *           (default: every supported network that has a URL)
 * display   icons | text | both   (default icons; icons always carry a hidden text label)
 * open      same | new-tab   (default same)
 *
 * A network without a valid URL in the theme settings renders nothing.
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

/**
 * Social URLs from the active theme: network => URL. Only valid http(s) URLs are returned.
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

function agm_render_social( $args ) {
	$supported = agm_social_networks();
	$links     = agm_social_links();
	$display   = agm_allowed( $args['display'], array( 'icons', 'text', 'both' ), 'icons' );
	$open      = agm_allowed( $args['open'], array( 'same', 'new-tab' ), 'same' );

	$order = array_keys( $supported );
	if ( '' !== trim( (string) $args['networks'] ) ) {
		$order = array_filter( array_map( 'trim', explode( ',', strtolower( $args['networks'] ) ) ) );
	}

	$items = '';
	foreach ( array_unique( $order ) as $network ) {
		if ( ! isset( $supported[ $network ], $links[ $network ] ) ) {
			continue;
		}
		$label = $supported[ $network ];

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

		$items .= sprintf(
			'<li class="agm-social__item"><a class="agm-social__link agm-social__link--%1$s" href="%2$s"%3$s>%4$s</a></li>',
			esc_attr( $network ),
			esc_url( $links[ $network ] ),
			$attrs,
			$inner
		);
	}

	if ( '' === $items ) {
		return agm_missing( 'agm_social', 'no social links with a URL in the theme settings' );
	}
	return '<ul class="agm-social agm-social--' . $display . '">' . $items . '</ul>';
}
