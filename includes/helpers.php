<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True while AGM shortcodes render where only inline markup fits, such as inside a theme element
 * that wraps its content in a paragraph (includes/theme-osmosis.php). Components that can, then
 * use spans and <br> instead of blocks. Pass true or false to switch it; returns the old value.
 */
function agm_inline_context( $set = null ) {
	static $on = false;
	if ( null === $set ) {
		return $on;
	}
	$old = $on;
	$on  = (bool) $set;
	return $old;
}

/**
 * A record slug in its canonical form: sanitized, with dashes instead of underscores.
 */
function agm_slug( $slug ) {
	return str_replace( '_', '-', sanitize_title( (string) $slug ) );
}

/**
 * Get a published record by slug as a Pods object, or null.
 * Only published posts are returned: draft, pending, private and trashed records render nothing.
 * Slugs use dashes (see agm_enforce_slug_dashes). A key written with underscores still finds its
 * record, and so does a dashed key for a record whose slug still has underscores.
 */
function agm_get_record( $kind, $slug ) {
	$type = agm_pod_name( $kind );
	$raw  = sanitize_title( (string) $slug );
	if ( ! $type || '' === $raw || ! function_exists( 'pods' ) ) {
		return null;
	}
	foreach ( array_unique( array( agm_slug( $raw ), $raw, str_replace( '-', '_', $raw ) ) ) as $name ) {
		$ids = get_posts( array(
			'post_type'        => $type,
			'name'             => $name,
			'post_status'      => 'publish',
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => false,
		) );
		if ( ! empty( $ids ) ) {
			return agm_get_record_by_id( $kind, $ids[0] );
		}
	}
	return null;
}

/**
 * Every AGM post type: links, locations, gatherings, ministries, people, sermons, and any type
 * added to the record registry (includes/records.php).
 */
function agm_record_post_types() {
	return array_values( array_unique( array_merge( array(
		agm_pod_name( 'link' ),
		agm_pod_name( 'location' ),
		agm_pod_name( 'gathering' ),
		agm_pod_name( 'ministry' ),
		agm_pod_name( 'person' ),
		agm_pod_name( 'sermon' ),
	), array_keys( agm_record_types() ) ) ) );
}

/**
 * AGM records get slugs with dashes, not underscores, whenever they are saved (editor, Quick Edit,
 * REST or code). Uniqueness is checked again on the dashed slug.
 */
function agm_enforce_slug_dashes( $slug, $post_id, $post_status, $post_type, $post_parent = 0, $original_slug = '' ) {
	if ( false === strpos( (string) $slug, '_' ) || ! in_array( $post_type, agm_record_post_types(), true ) ) {
		return $slug;
	}
	remove_filter( 'wp_unique_post_slug', 'agm_enforce_slug_dashes', 10 );
	$slug = wp_unique_post_slug( str_replace( '_', '-', $slug ), $post_id, $post_status, $post_type, $post_parent );
	add_filter( 'wp_unique_post_slug', 'agm_enforce_slug_dashes', 10, 6 );
	return $slug;
}
add_filter( 'wp_unique_post_slug', 'agm_enforce_slug_dashes', 10, 6 );

/**
 * Get a published record by post ID as a Pods object, or null.
 */
function agm_get_record_by_id( $kind, $id ) {
	$type = agm_pod_name( $kind );
	$id   = absint( $id );
	if ( ! $type || ! $id || ! function_exists( 'pods' ) ) {
		return null;
	}
	if ( get_post_type( $id ) !== $type || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	$pod = pods( $type, $id );
	return ( $pod && $pod->exists() ) ? $pod : null;
}

/**
 * Get the ID of a single related record from a relationship field.
 * Pods can return an ID, an array of post data, or a list depending on settings.
 */
function agm_related_id( $pod, $field ) {
	$value = $pod->field( $field );
	if ( empty( $value ) ) {
		return 0;
	}
	if ( is_numeric( $value ) ) {
		return absint( $value );
	}
	if ( is_array( $value ) ) {
		if ( isset( $value['ID'] ) ) {
			return absint( $value['ID'] );
		}
		$first = reset( $value );
		if ( is_array( $first ) && isset( $first['ID'] ) ) {
			return absint( $first['ID'] );
		}
		if ( is_numeric( $first ) ) {
			return absint( $first );
		}
	}
	if ( is_object( $value ) && isset( $value->ID ) ) {
		return absint( $value->ID );
	}
	return 0;
}

/**
 * IDs of the records in a relationship field that holds several (people for a ministry), in the order
 * they were saved. Published or not: callers filter. Works for single relationships too.
 */
function agm_related_ids( $pod, $field ) {
	$value = $pod->field( $field );
	if ( empty( $value ) ) {
		return array();
	}
	if ( is_object( $value ) ) {
		$value = array( $value );
	} elseif ( ! is_array( $value ) || isset( $value['ID'] ) ) {
		$value = array( $value );
	}
	$ids = array();
	foreach ( $value as $item ) {
		if ( is_array( $item ) && isset( $item['ID'] ) ) {
			$item = $item['ID'];
		} elseif ( is_object( $item ) && isset( $item->ID ) ) {
			$item = $item->ID;
		}
		if ( is_numeric( $item ) && absint( $item ) ) {
			$ids[] = absint( $item );
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Read one value from the AGM Settings page ($default when empty).
 * Text comes through the Pods API (so it is formatted as on the Settings page), with a fallback to
 * the option Pods stores it in ("agm_settings_<field>"). A page chosen in a settings field comes back
 * as its ID, whatever shape Pods stored it in.
 */
function agm_setting( $field, $default = '' ) {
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
	if ( is_array( $value ) ) {
		$first = reset( $value );
		if ( isset( $value['ID'] ) ) {
			$value = $value['ID'];
		} elseif ( is_array( $first ) && isset( $first['ID'] ) ) {
			$value = $first['ID'];
		} else {
			$value = is_scalar( $first ) ? $first : '';
		}
	}
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	return '' !== $value ? $value : $default;
}

/**
 * ID of the published page chosen in an AGM Settings field, else the published page at $fallback_path
 * ("serve"), else 0. For the Back links of the previous / next bars.
 */
function agm_setting_page_id( $field, $fallback_path ) {
	$id = absint( agm_setting( $field, 0 ) );
	if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	$page = get_page_by_path( $fallback_path, OBJECT, 'page' );
	return ( $page && 'publish' === $page->post_status ) ? (int) $page->ID : 0;
}

/**
 * Relative permalink ("/history/") of a published post, '' otherwise.
 */
function agm_relative_permalink( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'publish' !== get_post_status( $post_id ) ) {
		return '';
	}
	$url = get_permalink( $post_id );
	return $url ? wp_make_link_relative( $url ) : '';
}

/**
 * True only for a published person who is set to show on the website. Everything that outputs a
 * person (components, single page, navigation, search, REST, sitemap) goes through the shared
 * visibility rule of the record registry (agm_record_visible() in includes/records.php).
 */
function agm_person_visible( $post_id ) {
	$post_id = absint( $post_id );
	return $post_id && get_post_type( $post_id ) === agm_pod_name( 'person' ) && agm_record_visible( $post_id );
}

/**
 * Published records of a type as IDs in display order: sort_order ascending (missing counts as 0),
 * then title. Sorted in PHP, so for the small sets these types hold (capped at 500).
 * $args: 'meta' => array( key => value or list of values ) keeps records whose meta matches (any of a
 * list; pick lists with several values are stored as one meta row per value); 'limit' => max IDs.
 */
function agm_records_query( $post_type, $args = array() ) {
	$query = array(
		'post_type'        => $post_type,
		'post_status'      => 'publish',
		'numberposts'      => 500,
		'fields'           => 'ids',
		'suppress_filters' => false,
	);
	$meta = ( isset( $args['meta'] ) && is_array( $args['meta'] ) ) ? $args['meta'] : array();
	foreach ( $meta as $key => $value ) {
		$query['meta_query'][] = array(
			'key'     => $key,
			'value'   => $value,
			'compare' => is_array( $value ) ? 'IN' : '=',
		);
	}
	$ids = get_posts( $query );
	if ( empty( $ids ) ) {
		return array();
	}
	update_meta_cache( 'post', $ids );
	$rows = array();
	foreach ( $ids as $id ) {
		$rows[] = array(
			'id'    => (int) $id,
			'order' => (float) get_post_meta( $id, 'sort_order', true ),
			'title' => strtolower( get_the_title( $id ) ),
		);
	}
	usort( $rows, function ( $a, $b ) {
		if ( $a['order'] !== $b['order'] ) {
			return $a['order'] < $b['order'] ? -1 : 1;
		}
		return strcmp( $a['title'], $b['title'] );
	} );
	$ids = wp_list_pluck( $rows, 'id' );
	if ( ! empty( $args['limit'] ) ) {
		$ids = array_slice( $ids, 0, absint( $args['limit'] ) );
	}
	return $ids;
}

/**
 * Plain text field value, trimmed.
 */
function agm_field( $pod, $field ) {
	$value = $pod->field( $field );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Normalize a pick-list value: "In Person", "in-person" and "in_person" all become "in_person".
 */
function agm_normalize( $value ) {
	return str_replace( array( ' ', '-' ), '_', strtolower( trim( (string) $value ) ) );
}

/**
 * Paragraph text: escaped, line breaks kept.
 */
function agm_paragraph( $text ) {
	return nl2br( esc_html( $text ) );
}

/**
 * What to output when a component cannot render.
 * Visitors get nothing. Logged-in editors get an HTML comment explaining why (view source to see it).
 */
function agm_missing( $component, $reason ) {
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		return '<!-- ' . esc_html( $component . ': ' . $reason ) . ' -->';
	}
	return '';
}

/**
 * Pick an allowed value, or fall back to the default.
 */
function agm_allowed( $value, $allowed, $default ) {
	$value = strtolower( trim( (string) $value ) );
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/**
 * True when a URL is a Church Center page, which supports the Church Center modal.
 */
function agm_is_church_center( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host ) {
		return false;
	}
	$host = strtolower( $host );
	return 'churchcenter.com' === $host || substr( $host, -strlen( '.churchcenter.com' ) ) === '.churchcenter.com';
}

/**
 * Load Planning Center's modal script once.
 */
function agm_enqueue_church_center_modal( $in_footer = true ) {
	if ( wp_script_is( 'church-center-modal', 'enqueued' ) ) {
		return;
	}
	wp_enqueue_script( 'church-center-modal', 'https://js.churchcenter.com/modal/v1', array(), null, $in_footer );
}

/**
 * Format a stored time ("11:30:00", "11:30 AM") for display ("11:30 AM").
 */
function agm_format_time( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	$ts = strtotime( '1970-01-01 ' . $value . ' UTC' );
	return false === $ts ? $value : gmdate( 'g:i A', $ts );
}

/**
 * Icons. A fixed list (rule 4): an unknown name renders no icon.
 * Outline icons from Tabler Icons (https://tabler.io/icons), MIT license, see icons-LICENSE.txt.
 * Tabler name in brackets where it differs. Drawn in the current text color.
 * Decorative only (aria-hidden), so the text next to an icon must carry the meaning on its own.
 * To add one: copy the <path> elements from the Tabler outline SVG into a new entry.
 */
function agm_icons() {
	return array(
		'church'      => '<path d="M3 21l18 0"/><path d="M10 21v-4a2 2 0 0 1 4 0v4"/><path d="M10 5l4 0"/><path d="M12 3l0 5"/><path d="M6 21v-7m-2 2l8 -8l8 8m-2 -2v7"/>', // building-church
		'map-pin'     => '<path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0"/>',
		'clock'       => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"/><path d="M12 7v5l3 3"/>',
		'calendar'    => '<path d="M4 7a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M4 11h16"/><path d="M11 15h1"/><path d="M12 15v3"/>',
		'mail'        => '<path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10"/><path d="M3 7l9 6l9 -6"/>',
		'phone'       => '<path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/>',
		'fax'         => '<path d="M17 17h2a2 2 0 0 0 2 -2v-4a2 2 0 0 0 -2 -2h-14a2 2 0 0 0 -2 2v4a2 2 0 0 0 2 2h2"/><path d="M17 9v-4a2 2 0 0 0 -2 -2h-6a2 2 0 0 0 -2 2v4"/><path d="M7 15a2 2 0 0 1 2 -2h6a2 2 0 0 1 2 2v4a2 2 0 0 1 -2 2h-6a2 2 0 0 1 -2 -2l0 -4"/>', // printer
		'heart'       => '<path d="M19.5 12.572l-7.5 7.428l-7.5 -7.428a5 5 0 1 1 7.5 -6.566a5 5 0 1 1 7.5 6.572"/>',
		'video'       => '<path d="M15 10l4.553 -2.276a1 1 0 0 1 1.447 .894v6.764a1 1 0 0 1 -1.447 .894l-4.553 -2.276v-4"/><path d="M3 8a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2l0 -8"/>',
		'arrow-right' => '<path d="M5 12l14 0"/><path d="M13 18l6 -6"/><path d="M13 6l6 6"/>',
		// Card icons (#7).
		'desktop'        => '<path d="M3 5a1 1 0 0 1 1 -1h16a1 1 0 0 1 1 1v10a1 1 0 0 1 -1 1h-16a1 1 0 0 1 -1 -1v-10z"/><path d="M7 20h10"/><path d="M9 16v4"/><path d="M15 16v4"/>', // device-desktop
		'mobile'         => '<path d="M6 5a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2v-14z"/><path d="M11 4h2"/><path d="M12 17v.01"/>', // device-mobile
		'chart-line'     => '<path d="M4 19l16 0"/><path d="M4 15l4 -6l4 2l4 -5l4 4"/>',
		'calendar-check' => '<path d="M11.5 21h-5.5a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v6"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M4 11h16"/><path d="M15 19l2 2l4 -4"/>',
		'key'            => '<path d="M16.555 3.843l3.602 3.602a2.877 2.877 0 0 1 0 4.069l-2.643 2.643a2.877 2.877 0 0 1 -4.069 0l-.301 -.301l-6.558 6.558a2 2 0 0 1 -1.239 .578l-.175 .008h-1.172a1 1 0 0 1 -.993 -.883l-.007 -.117v-1.172a2 2 0 0 1 .467 -1.284l.119 -.13l.414 -.414h2v-2h2v-2l2.144 -2.144l-.301 -.301a2.877 2.877 0 0 1 0 -4.069l2.643 -2.643a2.877 2.877 0 0 1 4.069 0z"/><path d="M15 9h.01"/>',
		'lifebuoy'       => '<path d="M8 12a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M15 15l3.35 3.35"/><path d="M9 15l-3.35 3.35"/><path d="M5.65 5.65l3.35 3.35"/><path d="M18.35 5.65l-3.35 3.35"/>',
		// Hero background video control (#14).
		'player-pause' => '<path d="M6 6a1 1 0 0 1 1 -1h2a1 1 0 0 1 1 1v12a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1z"/><path d="M14 6a1 1 0 0 1 1 -1h2a1 1 0 0 1 1 1v12a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1z"/>',
		'player-play'  => '<path d="M7 4v16l13 -8z"/>',
		// Social networks, used by agm_social.
		'facebook'    => '<path d="M7 10v4h3v7h4v-7h3l1 -4h-4v-2a1 1 0 0 1 1 -1h3v-4h-3a5 5 0 0 0 -5 5v2h-3"/>', // brand-facebook
		'instagram'   => '<path d="M4 8a4 4 0 0 1 4 -4h8a4 4 0 0 1 4 4v8a4 4 0 0 1 -4 4h-8a4 4 0 0 1 -4 -4l0 -8"/><path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/><path d="M16.5 7.5v.01"/>', // brand-instagram
		'youtube'     => '<path d="M2 8a4 4 0 0 1 4 -4h12a4 4 0 0 1 4 4v8a4 4 0 0 1 -4 4h-12a4 4 0 0 1 -4 -4v-8"/><path d="M10 9l5 3l-5 3l0 -6"/>', // brand-youtube
		'twitter'     => '<path d="M4 4l11.733 16h4.267l-11.733 -16l-4.267 0"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/>', // brand-x
		'flickr'      => '<path d="M4 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/><path d="M14 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/>', // brand-flickr
	);
}

/**
 * Names for the WPBakery dropdowns: "Label" => name.
 */
function agm_icon_choices() {
	$choices = array( 'None' => '' );
	foreach ( array_keys( agm_icons() ) as $name ) {
		$choices[ ucfirst( str_replace( '-', ' ', $name ) ) ] = $name;
	}
	return $choices;
}

function agm_icon( $name ) {
	$icons = agm_icons();
	$name  = strtolower( trim( (string) $name ) );
	if ( '' === $name || ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="agm-icon agm-icon--' . $name . '" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $icons[ $name ] . '</svg>';
}

/**
 * Put an icon beside a component's output. $block: true for multi-line output (stacked address,
 * gathering), so the icon sits at the top of the block. The block form is a full-width wrapper
 * around an inline-flex group, so the group follows the container's text alignment.
 * Empty output is returned unwrapped.
 */
function agm_with_icon( $html, $name, $block = false ) {
	$icon  = agm_icon( $name );
	$block = $block && ! agm_inline_context();
	if ( '' === $icon || '' === trim( wp_strip_all_tags( $html, true ) ) ) {
		return $html;
	}
	if ( $block ) {
		return '<div class="agm-with-icon agm-with-icon--block"><div class="agm-with-icon__inner">' . $icon . '<div class="agm-with-icon__body">' . $html . '</div></div></div>';
	}
	return '<span class="agm-with-icon">' . $icon . '<span class="agm-with-icon__body">' . $html . '</span></span>';
}

