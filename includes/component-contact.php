<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_contact item="phone" label="Call us: "]
 *
 * item    phone | fax | email | mailing-address | legal-name   (required)
 * format  inline | stacked   (mailing-address only; default inline)
 * label   optional text shown before the value, e.g. "Fax: "
 * icon    optional icon name, e.g. mail or phone (see agm_icons())
 *
 * Values come from the AGM Settings page (Pods settings pod agm_settings).
 * An empty value renders nothing.
 */
add_shortcode( 'agm_contact', function ( $atts ) {
	$a = shortcode_atts( array(
		'item'   => '',
		'format' => 'inline',
		'label'  => '',
		'icon'   => '',
	), $atts, 'agm_contact' );

	$item = agm_allowed( $a['item'], array( 'phone', 'fax', 'email', 'mailing-address', 'legal-name' ), '' );
	if ( '' === $item ) {
		return agm_missing( 'agm_contact', 'unknown item "' . $a['item'] . '"' );
	}

	$html = agm_render_contact( $item, $a );
	if ( '' === $html ) {
		return agm_missing( 'agm_contact', 'no value set for "' . $item . '" in AGM Settings' );
	}

	$label = sanitize_text_field( $a['label'] );
	if ( '' !== $label ) {
		$html = '<span class="agm-contact__label">' . esc_html( $label ) . '</span>' . $html;
	}
	$out   = '<span class="agm-contact agm-contact--' . esc_attr( $item ) . '">' . $html . '</span>';
	$block = ( 'mailing-address' === $item && 'stacked' === agm_allowed( $a['format'], array( 'inline', 'stacked' ), 'inline' ) );
	return agm_with_icon( $out, $a['icon'], $block );
} );

/**
 * Read one value from the AGM Settings page.
 * Uses the Pods API, with a fallback to the option Pods stores it in ("agm_settings_<field>").
 */
function agm_setting( $field ) {
	static $pod = null;
	if ( null === $pod && function_exists( 'pods' ) ) {
		$pod = pods( 'agm_settings' );
	}
	$value = '';
	if ( $pod ) {
		$value = $pod->field( $field );
	}
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		$value = get_option( 'agm_settings_' . $field, '' );
	}
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * tel: URL from a displayed US number. "(212) 614-0370" becomes "tel:+12126140370".
 */
function agm_tel_url( $number ) {
	$digits = preg_replace( '/\D+/', '', $number );
	if ( 10 === strlen( $digits ) ) {
		$digits = '1' . $digits;
	}
	return '' === $digits ? '' : 'tel:+' . $digits;
}

function agm_render_contact( $item, $args ) {
	switch ( $item ) {
		case 'phone':
			$phone = agm_setting( 'main_phone' );
			if ( ! preg_match( '/\d/', $phone ) ) { // Empty, or a leftover like "() -".
				return '';
			}
			return sprintf( '<a class="agm-contact__value" href="%s">%s</a>', esc_attr( agm_tel_url( $phone ) ), esc_html( $phone ) );

		case 'fax':
			// Plain text: a fax number is not something a visitor can call from the page.
			$fax = agm_setting( 'fax' );
			return ! preg_match( '/\d/', $fax ) ? '' : '<span class="agm-contact__value">' . esc_html( $fax ) . '</span>';

		case 'email':
			$email = sanitize_email( agm_setting( 'public_email' ) );
			if ( '' === $email ) {
				return '';
			}
			$shown = antispambot( $email );
			return sprintf( '<a class="agm-contact__value" href="mailto:%s">%s</a>', $shown, $shown );

		case 'legal-name':
			$name = agm_setting( 'legal_name' );
			return '' === $name ? '' : '<span class="agm-contact__value">' . esc_html( $name ) . '</span>';

		case 'mailing-address':
			$line1 = agm_setting( 'mailing_line_1' );
			$line2 = agm_setting( 'mailing_line_2' );
			$city  = agm_setting( 'mailing_city' );
			$state = agm_setting( 'mailing_state' );
			$zip   = agm_setting( 'mailing_postal_code' );
			if ( '' === $line1 ) {
				return '';
			}
			$city_line = implode( ', ', array_filter( array( $city, trim( $state . ' ' . $zip ) ) ) );
			$parts     = array_filter( array( $line1, $line2, $city_line ) );
			$format    = agm_allowed( $args['format'], array( 'inline', 'stacked' ), 'inline' );
			if ( 'stacked' === $format && agm_inline_context() ) {
				return '<span class="agm-contact__value agm-address__lines agm-address__lines--inline">' . implode( '<br>', array_map( 'esc_html', $parts ) ) . '</span>';
			}
			if ( 'stacked' === $format ) {
				return '<address class="agm-contact__value agm-address__lines">' . implode( '<br>', array_map( 'esc_html', $parts ) ) . '</address>';
			}
			return '<span class="agm-contact__value">' . esc_html( implode( ', ', $parts ) ) . '</span>';
	}
	return '';
}
