<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single pages of every record type in the registry (includes/records.php): ministries, serving teams,
 * people and any type added to it (/ministries/<slug>/, /people/<slug>/, ...).
 *
 * The plugin adds the content itself through the_content, so it shows under any theme (the theme
 * only supplies the title and the surrounding page). One layout for every type, each part left out
 * when it is empty:
 *   1 header (under Osmosis): header line (the type's kicker field, such as a person's role, else the type's label; never the category) and title
 *   2 previous / back / next bar
 *   3 video (Video URL, plays on click), else the featured image
 *   4 subtitle, highlights, body
 *   5 details: kicker field when the header does not show it, category, then what is specific to the type
 *     (ministry: meeting time, leaders, contact, sign-up button; person: ministries they lead), from the
 *     type's details callable in the registry
 *
 * A record that is not set to show on the website does not exist for visitors: the page is a 404 and
 * the record is left out of search, lists, REST (for people who cannot edit) and the sitemaps
 * (includes/records.php). The consent date of a person is never output.
 */

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-records', AGM_COMPONENTS_URL . 'assets/agm-records.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
} );

/* ---------- Content ---------- */

add_filter( 'the_content', function ( $content ) {
	static $busy = false;
	$post = get_post();
	if ( $busy || ! $post || ! is_singular( agm_record_generic_post_types() ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	if ( get_queried_object_id() !== $post->ID ) {
		return $content;
	}
	if ( ! agm_record_visible( $post->ID ) && ! agm_record_can_preview( $post->ID ) ) {
		return $content; // Hidden: the page is a 404 already.
	}
	$type = agm_record_type( $post->post_type );
	if ( ! $type ) {
		return $content;
	}
	// A type may keep its body in the post's own content field instead of a meta field.
	$body_is_content = 'post_content' === agm_record_meta_key( $type, 'body' );
	$busy            = true;
	$html            = agm_render_record_single( $post, $type, $body_is_content ? $content : '' );
	$busy            = false;
	return agm_record_header( $post ) . ( $body_is_content ? '' : $content ) . $html;
}, 20 );

/**
 * Compact header of a record page (#10): a navy band with a small kicker line and the title as h1.
 * Shown where the theme's own title is switched off, which the plugin does under Osmosis (its title bar
 * is 350px tall; see theme-osmosis.php). Other themes keep their own title, so nothing is added there.
 * Change with the 'agm_record_header' filter (true / false, post).
 */
function agm_record_header_enabled( $post ) {
	$on = function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme();
	return (bool) apply_filters( 'agm_record_header', $on, $post );
}

function agm_record_header( $post ) {
	if ( ! agm_record_header_enabled( $post ) ) {
		return '';
	}
	$type = agm_record_type( $post->post_type );
	if ( $type && $type['generic'] ) {
		$kicker = agm_record_kicker( $post, $type );
		$kicker = $kicker['text'];
	} else {
		$series = function_exists( 'agm_sermon_series' ) ? agm_sermon_series( $post->ID ) : null;
		$kicker = $series ? $series->name : 'Sermons';
	}
	return '<header class="agm-record-header"><p class="agm-record-header__kicker">' . esc_html( $kicker ) . '</p>'
		. '<h1 class="agm-record-header__title">' . esc_html( get_the_title( $post ) ) . '</h1></header>';
}

/**
 * The header line of a record page and where it came from: array( 'text', 'source' => 'field' | 'label' ). The type's
 * kicker field (a person's role), else the type's label ("Ministries", "Serving Teams", "People"). Never the category (#18).
 */
function agm_record_kicker( $post, $type ) {
	if ( '' !== $type['kicker_field'] ) {
		$value = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, $type['kicker_field'], true ) ) );
		if ( '' !== $value ) {
			return array( 'text' => $value, 'source' => 'field' );
		}
	}
	$labels = agm_record_labels( $post->ID, $type, agm_record_subtype( $post->ID, $type ) );
	return array( 'text' => $labels['label'], 'source' => 'label' );
}

/**
 * The category line of a record page: "Category: Name" (several: "Categories: A, B"), in the categories'
 * sort order, plain text (categories have no public pages). '' when the type has no categories or the record none.
 */
function agm_record_category_line( $post, $type ) {
	if ( empty( $type['category'] ) ) {
		return '';
	}
	$names = array();
	foreach ( agm_record_terms( $post->ID ) as $term ) {
		if ( '' !== trim( $term->name ) ) {
			$names[] = $term->name;
		}
	}
	if ( ! $names ) {
		return '';
	}
	$taxonomy = get_taxonomy( agm_pod_name( 'category' ) );
	$singular = ( $taxonomy && ! empty( $taxonomy->labels->singular_name ) ) ? $taxonomy->labels->singular_name : 'Category';
	$plural   = ( $taxonomy && ! empty( $taxonomy->labels->name ) ) ? $taxonomy->labels->name : 'Categories';
	$label    = 1 === count( $names ) ? $singular : $plural;
	return '<p class="agm-record__category"><span class="agm-record__category-label">' . esc_html( $label ) . ': </span>'
		. esc_html( implode( ', ', $names ) ) . '</p>';
}

/**
 * Shared parts of the details slot (any registered type), before the type's own part:
 *   'field'    the kicker field value (a person's role) when the compact header does not show it
 *   'category' the category line
 */
function agm_record_shared_details_parts( $parts, $post, $type, $context ) {
	if ( '' !== $type['kicker_field'] && empty( $context['header'] ) ) {
		$value = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, $type['kicker_field'], true ) ) );
		if ( '' !== $value ) {
			$parts = agm_record_details_insert( $parts, 'field', '<p class="agm-record__' . sanitize_html_class( $type['kicker_field'] ) . '">' . esc_html( $value ) . '</p>' );
		}
	}
	return agm_record_details_insert( $parts, 'category', agm_record_category_line( $post, $type ) );
}
add_filter( 'agm_record_details_parts', 'agm_record_shared_details_parts', 5, 4 );

/**
 * Body text (a record's description or body field): stored unsanitised, so it is filtered like post content, and may hold shortcodes.
 */
function agm_record_rich_text( $post_id, $field ) {
	$value = trim( (string) get_post_meta( $post_id, $field, true ) );
	if ( '' === $value ) {
		return '';
	}
	// wpautop leaves empty paragraphs around a shortcode that outputs a block (the [agm_nav] bar).
	return preg_replace( '#<p>\s*</p>\s*#', '', do_shortcode( wpautop( wp_kses_post( $value ) ) ) );
}

/**
 * The featured image, with a class for the layout. The alt text is the one in the Media Library.
 * Most themes' single templates already show the featured image above the content, so the plugin
 * adds its own only under Osmosis, whose page template (used for these pages, see theme-osmosis.php)
 * does not. Override with the 'agm_record_show_image' filter (true / false, post ID).
 */
function agm_record_image( $post_id, $shape ) {
	$show = function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme();
	if ( ! apply_filters( 'agm_record_show_image', $show, $post_id ) || ! has_post_thumbnail( $post_id ) ) {
		return '';
	}
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	$type     = agm_record_type( get_post_type( $post_id ) );
	$slot     = ( $type && ! empty( $type['image_slot'] ) ) ? $type['image_slot'] : ( 'square' === $shape ? 'person_photo' : 'record_photo' );
	$size     = function_exists( 'agm_asset_image_size' ) ? agm_asset_image_size( $thumb_id, $slot, 'large' ) : 'large';
	$img      = get_the_post_thumbnail( $post_id, $size, array(
		'class' => 'agm-record__image',
		'sizes' => 'square' === $shape ? '(max-width: 360px) 100vw, 320px' : '(max-width: 760px) 100vw, 720px',
	) );
	return '' === $img ? '' : '<div class="agm-record__media agm-record__media--' . esc_attr( $shape ) . '">' . $img . '</div>';
}

/**
 * Contact text as a mailto or tel link when it looks like an email or a phone number, else plain text.
 */
function agm_record_contact( $value ) {
	$value = trim( wp_strip_all_tags( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( is_email( $value ) ) {
		return '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
	}
	$digits = preg_replace( '/\D/', '', $value );
	if ( preg_match( '/^[+\d][\d\s().\-+]*$/', $value ) && strlen( $digits ) >= 7 ) {
		$tel = ( '+' === $value[0] ? '+' : '' ) . $digits;
		return '<a href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $value ) . '</a>';
	}
	return esc_html( $value );
}

/**
 * The page content of a record: the slots in order, each only when it has something to show.
 * $content_body is the post's own content, for a type whose body field is 'post_content'.
 */
function agm_render_record_single( $post, $type, $content_body = '' ) {
	$classes = 'agm-record agm-record--' . sanitize_html_class( $type['source'] );
	if ( agm_pod_name( 'ministry' ) === $post->post_type ) {
		$classes .= ' agm-record--ministry'; // The classes of 0.10.1 stay, for themes that style them.
	} elseif ( agm_pod_name( 'person' ) === $post->post_type ) {
		$classes .= ' agm-record--person';
	}
	$html = '<div class="' . esc_attr( $classes ) . '">';

	// 2: previous / back / next.
	$html .= agm_nav_for_post( $post );

	// 3: the video, else the picture.
	$html .= agm_record_slot_media( $post, $type, true );

	// 4: subtitle, highlights, body.
	$html .= agm_record_slot_subtitle( $post, $type );
	$html .= agm_record_slot_highlights( $post, $type );
	$html .= agm_record_slot_body( $post, $type, $content_body );
	// 4b: photo gallery (includes/component-gallery.php), directly after the body.
	$html .= agm_record_gallery_html( $post, $type );

	// 5: details (agm_record_details()).
	$html .= agm_record_details( $post, $type );

	return $html . '</div>';
}

/* ---------- Slots, shared by the layouts ---------- */

/**
 * The video (plays on click) when the record has one, else the featured image when $with_image.
 */
function agm_record_slot_media( $post, $type, $with_image ) {
	$player = agm_render_media_player( agm_record_field( $post->ID, $type, 'media_url' ), array(
		'title'     => get_the_title( $post ),
		'poster_id' => (int) get_post_thumbnail_id( $post ),
	) );
	if ( '' !== $player ) {
		return '<div class="agm-record__media agm-record__media--player">' . $player . '</div>';
	}
	return $with_image ? agm_record_image( $post->ID, $type['image_shape'] ) : '';
}

function agm_record_slot_subtitle( $post, $type ) {
	$subtitle = agm_record_field( $post->ID, $type, 'subtitle' );
	return '' === $subtitle ? '' : '<p class="agm-record__subtitle">' . esc_html( $subtitle ) . '</p>';
}

function agm_record_slot_highlights( $post, $type ) {
	$items = '';
	foreach ( agm_record_highlights( $post->ID, $type ) as $line ) {
		$items .= '<li>' . esc_html( $line ) . '</li>';
	}
	return '' === $items ? '' : '<ul class="agm-record__list agm-record__highlights">' . $items . '</ul>';
}

function agm_record_slot_body( $post, $type, $content_body ) {
	$body = '' !== trim( (string) $content_body ) ? $content_body : agm_record_rich_text( $post->ID, agm_record_meta_key( $type, 'body' ) );
	return '' === trim( (string) $body ) ? '' : '<div class="agm-record__body">' . $body . '</div>';
}

/**
 * The details slot of a record page: named parts in order, each left out when empty, in one
 * <div class="agm-record__details">. The type's own details callable gives the part 'type'. Shared
 * parts (any registered type) are added with the 'agm_record_details_parts' filter
 * ( array $parts, WP_Post $post, array $type, array $context ), part name => HTML.
 * $context: 'kicker_source' ('field' | 'label') and 'header' (the compact header is shown).
 */
function agm_record_details( $post, $type ) {
	$kicker  = agm_record_kicker( $post, $type );
	$context = array(
		'kicker_source' => $kicker['source'],
		'header'        => agm_record_header_enabled( $post ),
	);
	$parts = array();
	if ( is_callable( $type['details'] ) ) {
		$out           = call_user_func( $type['details'], $post, $type, $context );
		$parts['type'] = is_string( $out ) ? $out : '';
	}
	$parts = (array) apply_filters( 'agm_record_details_parts', $parts, $post, $type, $context );
	$html  = '';
	foreach ( $parts as $part ) {
		if ( is_string( $part ) && '' !== trim( $part ) ) {
			$html .= $part;
		}
	}
	return '' === $html ? '' : '<div class="agm-record__details">' . $html . '</div>';
}

/**
 * Puts a part into the details parts just before the part named $before (at the end when that part
 * is missing). Used by the shared parts' filters so the order does not depend on hook order alone.
 */
function agm_record_details_insert( $parts, $name, $html, $before = 'type' ) {
	unset( $parts[ $name ] );
	$out  = array();
	$done = false;
	foreach ( $parts as $key => $value ) {
		if ( ! $done && $key === $before ) {
			$out[ $name ] = $html;
			$done         = true;
		}
		$out[ $key ] = $value;
	}
	if ( ! $done ) {
		$out[ $name ] = $html;
	}
	return $out;
}

/* ---------- Privacy: the consent date ---------- */

/**
 * The consent date is never part of a REST response.
 */
add_filter( 'rest_prepare_agm_people', function ( $response ) {
	if ( $response instanceof WP_REST_Response ) {
		$data = $response->get_data();
		unset( $data['consent_recorded'] );
		if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
			unset( $data['meta']['consent_recorded'] );
		}
		$response->set_data( $data );
	}
	return $response;
} );
