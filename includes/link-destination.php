<?php
/**
 * Destinations of link records (destination_url): web, email, phone and text message.
 *
 * The field keeps the Pods type "website", so web addresses are checked and saved by Pods as before.
 * Pods would rewrite mailto:, tel: and sms: values, so for those the hooks below step around its handling.
 * They go by pod and field name, not by where the pod is defined.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The schemes a destination may use.
 */
function agm_link_destination_schemes() {
	return array( 'http', 'https', 'mailto', 'tel', 'sms' );
}

/**
 * Check a destination and put an email address or number in its stored form. Saves nothing.
 *
 * Returns array( 'kind' => 'web'|'mailto'|'tel'|'sms'|'', 'value' => string, 'error' => string ).
 * kind '' with no error means empty. A web address is returned exactly as given. With an error the value is ''.
 */
function agm_link_destination( $raw ) {
	if ( ! is_string( $raw ) ) {
		return agm_link_destination_refused( 'scheme' );
	}
	$v = preg_replace( '/^[\s\p{Z}\p{Cf}]+|[\s\p{Z}\p{Cf}]+$/u', '', $raw );
	if ( null === $v || agm_link_destination_has_controls( $v ) ) {
		return agm_link_destination_refused( 'control' );
	}
	if ( '' === $v ) {
		return array( 'kind' => '', 'value' => '', 'error' => '' );
	}
	$web = array( 'kind' => 'web', 'value' => $raw, 'error' => '' );

	if ( preg_match( '#^https?://#i', $v ) ) {
		return $web;
	}
	if ( ! preg_match( '/^(mailto|tel|sms):/i', $v, $m ) ) {
		$start = preg_split( '#[/?\#]#', $v, 2 );
		$start = $start[0];
		if ( false !== strpos( $start, '@' ) ) {
			return agm_link_destination( 'mailto:' . $v );
		}
		if ( preg_match( '/^\+?[\d\s().\-]+$/u', $start ) && preg_match_all( '/\d/u', $start ) >= 3 && ! filter_var( $start, FILTER_VALIDATE_IP ) ) {
			return agm_link_destination_refused( 'phone' );
		}
		if ( '' === $start
			|| preg_match( '/^[\p{L}\p{N}-]+(\.[\p{L}\p{N}-]+)+\.?(:\d{1,5})?$/u', $start )
			|| preg_match( '/^localhost(:\d{1,5})?$/i', $start ) ) {
			return $web;
		}
		return agm_link_destination_refused( 'scheme' );
	}

	$kind = strtolower( $m[1] );
	$rest = substr( $v, strlen( $m[0] ) );
	if ( 'mailto' === $kind ) {
		$result = agm_link_destination_mail( $rest );
	} elseif ( 'sms' === $kind ) {
		$result = agm_link_destination_sms( $rest );
	} else {
		$result = agm_link_destination_number( $rest, 'tel' );
	}
	if ( '' !== $result['error'] ) {
		return agm_link_destination_refused( $result['error'] );
	}
	$value = $kind . ':' . $result['value'];
	if ( strlen( $value ) > 255 ) {
		return agm_link_destination_refused( 'long' );
	}
	return array( 'kind' => $kind, 'value' => $value, 'error' => '' );
}

/**
 * The result for a refused value. $code picks the message; it never repeats what was typed.
 */
function agm_link_destination_refused( $code ) {
	$messages = array(
		'scheme'    => 'Use a web address (https://example.org), an email address (name@example.org), a phone number (tel:212-555-0100) or a text number (sms:212-555-0100).',
		'phone'     => 'Put tel: (to call) or sms: (to text) in front of the phone number.',
		'email'     => 'That is not a valid email address. Use one address, for example name@example.org.',
		'mail'      => 'An email address can only carry a subject, for example name@example.org?subject=Hello.',
		'number'    => 'That is not a phone number we can use. Use 10 digits, or + and the country code.',
		'short'     => 'That short code cannot be used. Short codes have 3, 5 or 6 digits for sms: and 3 digits for tel:.',
		'extension' => 'An extension only works with tel: and a full phone number, for example tel:212-555-0100 x123.',
		'sms'       => 'A text number can only carry a message, for example sms:212-555-0100?body=HELLO.',
		'long'      => 'It is longer than 255 characters.',
		'control'   => 'It holds a line break or another character that cannot be used.',
	);
	return array( 'kind' => '', 'value' => '', 'error' => 'Destination was not saved. ' . $messages[ $code ] );
}

/**
 * True when a string is not valid UTF-8 or holds a control character or line separator.
 */
function agm_link_destination_has_controls( $text ) {
	// preg_match() returns false on invalid UTF-8.
	return 0 !== preg_match( '/[\x00-\x1f\x7f\x{85}\x{2028}\x{2029}]/u', $text );
}

/**
 * The part after "mailto:". Returns array( 'value' => stored form, 'error' => message code ).
 */
function agm_link_destination_mail( $rest ) {
	$parts   = explode( '?', $rest, 2 );
	$address = rawurldecode( $parts[0] );
	if ( agm_link_destination_has_controls( $address ) ) {
		return array( 'value' => '', 'error' => 'control' );
	}
	$address = trim( $address );
	if ( '' === $address || is_email( $address ) !== $address ) {
		return array( 'value' => '', 'error' => 'email' );
	}
	$at    = strrpos( $address, '@' );
	$value = str_replace( array( '%2B', '%27' ), array( '+', "'" ), rawurlencode( substr( $address, 0, $at ) ) )
		. '@' . strtolower( substr( $address, $at + 1 ) );

	$query = isset( $parts[1] ) ? $parts[1] : '';
	if ( '' !== $query ) {
		$option = explode( '=', $query, 2 );
		if ( 0 !== strcasecmp( $option[0], 'subject' ) ) {
			return array( 'value' => '', 'error' => 'mail' );
		}
		$text = agm_link_destination_text( isset( $option[1] ) ? $option[1] : '' );
		if ( '' !== $text['error'] ) {
			return array( 'value' => '', 'error' => 'option' === $text['error'] ? 'mail' : $text['error'] );
		}
		if ( '' !== $text['value'] ) {
			$value .= '?subject=' . $text['value'];
		}
	}
	return array( 'value' => $value, 'error' => '' );
}

/**
 * The part after "sms:": a number and an optional message.
 */
function agm_link_destination_sms( $rest ) {
	// Some instructions write "&body=" or ";body=".
	preg_match( '/^([^?&;]*)(?:[?&;](.*))?$/s', $rest, $m );
	$number = agm_link_destination_number( $m[1], 'sms' );
	if ( '' !== $number['error'] ) {
		return $number;
	}
	$query = isset( $m[2] ) ? $m[2] : '';
	if ( '' !== $query ) {
		$option = explode( '=', $query, 2 );
		if ( 0 !== strcasecmp( $option[0], 'body' ) ) {
			return array( 'value' => '', 'error' => 'sms' );
		}
		$text = agm_link_destination_text( isset( $option[1] ) ? $option[1] : '' );
		if ( '' !== $text['error'] ) {
			return array( 'value' => '', 'error' => 'option' === $text['error'] ? 'sms' : $text['error'] );
		}
		if ( '' !== $text['value'] ) {
			$number['value'] .= '?body=' . $text['value'];
		}
	}
	return $number;
}

/**
 * A subject or message: decoded once and encoded again, so a second save gives the same value.
 * A "+" stays a plus. Returns array( 'value' => encoded text, 'error' => '' | 'option' | 'control' ).
 */
function agm_link_destination_text( $text ) {
	if ( preg_match( '/&(amp;)?[a-z-]+=/i', $text ) ) {
		return array( 'value' => '', 'error' => 'option' );
	}
	$text = rawurldecode( $text );
	if ( agm_link_destination_has_controls( $text ) ) {
		return array( 'value' => '', 'error' => 'control' );
	}
	return array( 'value' => rawurlencode( trim( $text ) ), 'error' => '' );
}

/**
 * A number for "tel" or "sms". Returns array( 'value' => stored form, 'error' => message code ).
 */
function agm_link_destination_number( $text, $kind ) {
	$text = rawurldecode( $text );
	if ( agm_link_destination_has_controls( $text ) ) {
		return array( 'value' => '', 'error' => 'control' );
	}
	$text      = trim( $text );
	$extension = '';
	if ( preg_match( '/\s*(?:;ext=|,?\s*(?:extension|ext\.?|x|#)|,)\s*([0-9]{1,6})$/iu', $text, $m ) ) {
		$extension = $m[1];
		$text      = trim( substr( $text, 0, -strlen( $m[0] ) ) );
	}
	$fail = function ( $code ) {
		return array( 'value' => '', 'error' => $code );
	};
	if ( '' !== $extension && 'sms' === $kind ) {
		return $fail( 'extension' );
	}
	if ( preg_match( '/^[0-9]{1,6}$/', $text ) ) {
		if ( '' !== $extension ) {
			return $fail( 'extension' );
		}
		$lengths = 'sms' === $kind ? array( 3, 5, 6 ) : array( 3 );
		return in_array( strlen( $text ), $lengths, true ) ? array( 'value' => $text, 'error' => '' ) : $fail( 'short' );
	}
	if ( ! preg_match( '/^\+?[0-9\p{Zs}().\-]+$/u', $text ) ) {
		return $fail( 'number' );
	}
	$digits = preg_replace( '/[^0-9]+/', '', $text );
	if ( '+' === $text[0] ) {
		if ( ! preg_match( '/^[1-9][0-9]{7,14}$/', $digits ) || ( '1' === $digits[0] && 11 !== strlen( $digits ) ) ) {
			return $fail( 'number' );
		}
		$value = '+' . $digits;
	} elseif ( preg_match( '/^([2-9][0-9]{9}|1[2-9][0-9]{9})$/', $digits ) ) {
		// Not for numbers with a "+": agm_tel_url() reads any 10 digits as a US number.
		$value = substr( agm_tel_url( $digits ), 4 );
	} else {
		return $fail( 'number' );
	}
	if ( '' !== $extension ) {
		$value .= ',' . $extension; // A pause, then the digits.
	}
	return array( 'value' => $value, 'error' => '' );
}

/**
 * True for a result that is an email address or number.
 */
function agm_link_destination_is_app( $result ) {
	return in_array( $result['kind'], array( 'mailto', 'tel', 'sms' ), true );
}

/* ---------- Saving ---------- */

/**
 * True for the destination field of the links pod. Other website fields use the same Pods hooks.
 *
 * $pod: a Pods object, its pod data, or an array.
 */
function agm_is_link_destination_field( $name, $pod ) {
	if ( 'destination_url' !== $name ) {
		return false;
	}
	$pod_name = $pod instanceof Pods ? $pod->pod : pods_v( 'name', $pod );
	return agm_pod_name( 'link' ) === $pod_name;
}

/**
 * True when post meta of this post and key is the destination of a link record.
 */
function agm_is_link_destination_meta( $post_id, $meta_key ) {
	return 'destination_url' === $meta_key && get_post_type( $post_id ) === agm_pod_name( 'link' );
}

/**
 * Edit screen, Pods API and REST saves.
 */
add_filter( 'pods_field_website_validate', function ( $validate, $value, $name = null, $options = null, $fields = null, $pod = null, $id = null, $type = null, $params = null ) {
	if ( ! agm_is_link_destination_field( $name, $pod ) ) {
		return $validate;
	}
	$result = is_string( $value ) ? agm_link_destination( $value ) : null;
	$app    = $result && agm_link_destination_is_app( $result );
	// The field object is shared within the request, so set this on every call. 0: Pods must not rewrite the value.
	if ( is_object( $options ) || is_array( $options ) ) {
		$options['field_pre_save'] = $app ? 0 : 1;
	}
	if ( ! $result ) {
		return $validate;
	}
	if ( '' !== $result['error'] ) {
		return array( $result['error'] );
	}
	return $app ? true : $validate;
}, 10, 9 );

/**
 * Everything that writes meta, Pods included: the one place that puts a value in its stored form.
 */
add_filter( 'sanitize_post_meta_destination_url_for_' . agm_pod_name( 'link' ), function ( $value ) {
	if ( ! is_string( $value ) ) {
		return $value;
	}
	$result = agm_link_destination( $value );
	return agm_link_destination_is_app( $result ) ? $result['value'] : $value;
} );

/**
 * The reason a meta value must not be written, or '' when it may be.
 */
function agm_link_destination_meta_error( $value ) {
	if ( null === $value || '' === $value ) {
		return '';
	}
	$result = agm_link_destination( $value );
	if ( '' !== $result['error'] && defined( 'WP_CLI' ) && WP_CLI ) {
		WP_CLI::warning( $result['error'] );
	}
	return $result['error'];
}

// Priority 99: Pods' own metadata integration, at 10, returns a post ID even when it refused.
$agm_refuse_meta = function ( $check, $post_id, $meta_key, $meta_value ) {
	if ( agm_is_link_destination_meta( $post_id, $meta_key ) && '' !== agm_link_destination_meta_error( $meta_value ) ) {
		return false;
	}
	return $check;
};
add_filter( 'update_post_metadata', $agm_refuse_meta, 99, 4 );
add_filter( 'add_post_metadata', $agm_refuse_meta, 99, 4 );
unset( $agm_refuse_meta );

add_filter( 'update_post_metadata_by_mid', function ( $check, $meta_id, $meta_value, $meta_key = false ) {
	$meta = get_metadata_by_mid( 'post', $meta_id );
	if ( ! $meta ) {
		return $check;
	}
	$key = false === $meta_key ? $meta->meta_key : $meta_key;
	if ( agm_is_link_destination_meta( $meta->post_id, $key ) && '' !== agm_link_destination_meta_error( $meta_value ) ) {
		return false;
	}
	return $check;
}, 99, 4 );

/**
 * REST: refuse before anything is written. Pods would answer 500 after the title was saved.
 */
add_filter( 'rest_pre_insert_' . agm_pod_name( 'link' ), function ( $prepared, $request ) {
	$value = $request->get_param( 'destination_url' );
	if ( is_wp_error( $prepared ) || null === $value || '' === $value ) {
		return $prepared;
	}
	$result = agm_link_destination( $value );
	if ( '' !== $result['error'] ) {
		return new WP_Error( 'agm_link_destination', $result['error'], array( 'status' => 400 ) );
	}
	return $prepared;
}, 10, 2 );

/**
 * Edit form. A url input refuses a plain email address, and Pods would show a stored mailto: as
 * http://example.org/, which the next save would then store. Changes this one render, not the field.
 */
add_filter( 'pods_form_ui_field_website_options', function ( $options, $value = null, $name = null, $pod = null, $id = null ) {
	if ( ! agm_is_link_destination_field( pods_v( 'name', $options ), $pod ) ) {
		return $options;
	}
	$change = array( 'website_html5' => 0 );
	if ( is_string( $value ) && agm_link_opens_app( $value ) ) {
		$change['website_format']     = 'none';
		$change['website_max_length'] = -1;
	}
	foreach ( $change as $option => $setting ) {
		$options[ $option ] = $setting;
	}
	// Pods builds the script-rendered input from the field object again, so change a copy of that too.
	if ( ! empty( $options['_field_object'] ) && is_object( $options['_field_object'] ) ) {
		$field = clone $options['_field_object'];
		foreach ( $change as $option => $setting ) {
			$field->set_arg( $option, $setting );
		}
		$options['_field_object'] = $field;
	}
	return $options;
}, 10, 5 );

/* ---------- Output ---------- */

/**
 * True for an address that opens an email, phone or text message app.
 */
function agm_link_opens_app( $url ) {
	return (bool) preg_match( '/^\s*(mailto|tel|sms):/i', (string) $url );
}

/**
 * The href of a stored email address or number, not yet escaped. An email address is obfuscated here,
 * before esc_url(): antispambot() must never run on escaped text.
 */
function agm_link_destination_href( $value ) {
	if ( ! preg_match( '/^\s*mailto:/i', $value, $m ) ) {
		return $value;
	}
	$parts = explode( '?', substr( $value, strlen( $m[0] ) ), 2 );
	return 'mailto:' . antispambot( $parts[0] ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/**
 * Obfuscate the email addresses in already escaped HTML text of an email link, such as a label that
 * is the address.
 */
function agm_obfuscate_emails( $html, $url ) {
	if ( ! preg_match( '/^\s*mailto:/i', (string) $url ) ) {
		return $html;
	}
	return preg_replace_callback( '/[A-Z0-9._%+\-]+@[A-Z0-9\-]+(\.[A-Z0-9\-]+)+/i', function ( $m ) {
		return antispambot( $m[0] );
	}, $html );
}
