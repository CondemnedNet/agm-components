<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_address location="eldridge-st" format="stacked" directions="yes"]
 *
 * location    agm_locations slug (required)
 * format      inline | short | stacked | full   (default inline)
 *             short: street | city, state zip (no address line 2)
 * directions  yes | no   (default no; always shown in full)
 * separator   short format only: text between fields, Directions included (default |)
 * icon        optional icon name, e.g. church or map-pin (see agm_icons())
 */
add_shortcode( 'agm_address', function ( $atts ) {
	$a = shortcode_atts( array(
		'location'   => '',
		'format'     => 'inline',
		'directions' => 'no',
		'separator'  => '|',
		'icon'       => '',
	), $atts, 'agm_address' );

	$pod = agm_get_record( 'location', $a['location'] );
	if ( ! $pod ) {
		return agm_missing( 'agm_address', 'no published location with slug "' . $a['location'] . '"' );
	}
	$block = ! in_array( agm_allowed( $a['format'], array( 'inline', 'short', 'stacked', 'full' ), 'inline' ), array( 'inline', 'short' ), true );
	return agm_with_icon( agm_render_address( $pod, $a ), $a['icon'], $block );
} );

/**
 * Address parts from a location record.
 */
function agm_address_parts( $pod ) {
	return array(
		'street' => agm_field( $pod, 'street_address' ),
		'line2'  => agm_field( $pod, 'address_line_2' ),
		'city'   => agm_field( $pod, 'city' ),
		'state'  => agm_field( $pod, 'state' ),
		'zip'    => agm_field( $pod, 'postal_code' ),
	);
}

/**
 * "New York, NY 10002", built only from the parts that exist.
 */
function agm_city_line( $p ) {
	$state_zip = trim( $p['state'] . ' ' . $p['zip'] );
	return implode( ', ', array_filter( array( $p['city'], $state_zip ) ) );
}

/**
 * Directions URL: the record's override, else a Google Maps search for the address.
 */
function agm_directions_url( $pod, $p ) {
	$override = agm_field( $pod, 'directions_url' );
	if ( '' !== $override ) {
		return $override;
	}
	$query = implode( ', ', array_filter( array( $p['street'], $p['city'], trim( $p['state'] . ' ' . $p['zip'] ) ) ) );
	return '' === $query ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
}

/**
 * Render a location record. Shared with the gathering component.
 */
function agm_render_address( $pod, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'format'     => 'inline',
		'directions' => 'no',
		'separator'  => '|',
	) );

	$format = agm_allowed( $args['format'], array( 'inline', 'short', 'stacked', 'full' ), 'inline' );
	$p      = agm_address_parts( $pod );

	if ( '' === $p['street'] || '' === $p['city'] ) {
		return agm_missing( 'agm_address', 'location "' . $pod->field( 'post_name' ) . '" is missing street or city' );
	}

	$city_line = agm_city_line( $p );
	$show_dir  = ( 'full' === $format || 'yes' === strtolower( $args['directions'] ) );
	$dir_html  = '';
	if ( $show_dir ) {
		$dir_url = agm_directions_url( $pod, $p );
		if ( '' !== $dir_url ) {
			$dir_html = sprintf(
				'<a class="agm-address__directions" href="%s" target="_blank" rel="noopener">Directions<span class="agm-sr-only"> (opens in a new tab)</span></a>',
				esc_url( $dir_url )
			);
		}
	}

	if ( 'inline' === $format ) {
		$parts = array_filter( array( $p['street'], $p['line2'], $city_line ) );
		$html  = '<span class="agm-address agm-address--inline">' . esc_html( implode( ', ', $parts ) ) . '</span>';
		if ( $dir_html ) {
			$html .= ' ' . $dir_html;
		}
		return $html;
	}

	if ( 'short' === $format ) {
		// Separator between every field, Directions included. Screen readers hear a comma instead.
		$char = sanitize_text_field( $args['separator'] );
		$char = '' === trim( $char ) ? '|' : trim( $char );
		$char = function_exists( 'mb_substr' ) ? mb_substr( $char, 0, 3 ) : substr( $char, 0, 3 );
		$sep  = '<span class="agm-address__sep" aria-hidden="true"> ' . esc_html( $char ) . ' </span><span class="agm-sr-only">, </span>';

		$parts = array_map( 'esc_html', array_filter( array( $p['street'], $city_line ) ) );
		if ( $dir_html ) {
			$parts[] = $dir_html;
		}
		return '<span class="agm-address agm-address--short">' . implode( $sep, $parts ) . '</span>';
	}

	$lines = array( esc_html( $p['street'] ) );
	if ( '' !== $p['line2'] ) {
		$lines[] = esc_html( $p['line2'] );
	}
	if ( '' !== $city_line ) {
		$lines[] = esc_html( $city_line );
	}

	if ( 'stacked' === $format && agm_inline_context() ) {
		$html = '<span class="agm-address agm-address--stacked"><span class="agm-address__lines agm-address__lines--inline">' . implode( '<br>', $lines ) . '</span>';
		if ( $dir_html ) {
			$html .= '<br>' . $dir_html;
		}
		return $html . '</span>';
	}

	$html  = '<div class="agm-address agm-address--' . $format . '">';
	$html .= '<address class="agm-address__lines">' . implode( '<br>', $lines ) . '</address>';

	if ( $dir_html ) {
		$html .= '<p class="agm-address__action">' . $dir_html . '</p>';
	}

	if ( 'full' === $format ) {
		$getting_here = agm_field( $pod, 'accessibility_information' );
		$parking      = agm_field( $pod, 'parking_information' );
		if ( '' !== $getting_here ) {
			$html .= '<div class="agm-address__note"><p class="agm-address__heading">Getting here</p><p>' . agm_paragraph( $getting_here ) . '</p></div>';
		}
		if ( '' !== $parking ) {
			$html .= '<div class="agm-address__note"><p class="agm-address__heading">Parking</p><p>' . agm_paragraph( $parking ) . '</p></div>';
		}
	}

	$html .= '</div>';
	return $html;
}
