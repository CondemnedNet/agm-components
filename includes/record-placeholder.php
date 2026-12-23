<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Placeholders on cards for records without a photo (#24). Per record type (registry key 'placeholder'),
 * an editor picks what a card shows when the record has no usable featured image: none (the default), one
 * Media Library image, or the initials of the title.
 *
 * Shown on grid cards and on the Previous / Next cards. Never on the record's own picture, hero, gallery,
 * video cover or sharing image, and never saved to a record: nothing filters _thumbnail_id,
 * has_post_thumbnail() or get_post_thumbnail_id(). No core thumbnail filter is hooked; the placeholder
 * exists only in the two renderers (agm_render_card() and agm_record_more_card()).
 */

/** The types whose cards can have a placeholder (registry key 'placeholder'), keyed by post type. */
function agm_placeholder_types() {
	return array_filter( agm_record_types(), function ( $type ) {
		return $type['generic'] && $type['placeholder'];
	} );
}

/** The two AGM Settings field names of a type: array( 'mode' => ..., 'image' => ... ). */
function agm_placeholder_fields( $type ) {
	$source = str_replace( '-', '_', $type['source'] );
	return array( 'mode' => 'placeholder_' . $source, 'image' => 'placeholder_image_' . $source );
}

/**
 * What the editor chose for a type: null (none), array( 'image_id' => ID ) or array( 'initials' => true ).
 * 'image' without a usable image counts as none. Cached for the request.
 */
function agm_placeholder_setting( $type ) {
	static $cache = array();
	if ( empty( $type['placeholder'] ) || empty( $type['generic'] ) ) {
		return null;
	}
	$key = $type['post_type'];
	if ( ! array_key_exists( $key, $cache ) ) {
		$fields        = agm_placeholder_fields( $type );
		$mode          = agm_allowed( agm_setting( $fields['mode'], 'none' ), array( 'none', 'image', 'initials' ), 'none' );
		$cache[ $key ] = null;
		if ( 'initials' === $mode ) {
			$cache[ $key ] = array( 'initials' => true );
		} elseif ( 'image' === $mode ) {
			$id = absint( agm_setting( $fields['image'], 0 ) );
			if ( $id && agm_gallery_is_image( $id ) ) {
				$cache[ $key ] = array( 'image_id' => $id );
			}
		}
	}
	return $cache[ $key ];
}

/**
 * The placeholder of one record: null, array( 'image_id' => ID ) or array( 'initials' => 'AB' ) ('' = plain panel).
 * The caller uses it only when the record has no picture. Uses the stored title: get_the_title() adds "Protected:".
 */
function agm_record_placeholder( $id, $type ) {
	$setting = agm_placeholder_setting( $type );
	if ( $setting && isset( $setting['initials'] ) ) {
		return array( 'initials' => agm_title_initials( get_post_field( 'post_title', $id, 'raw' ) ) );
	}
	return $setting;
}

/** The initials panel. Decoration: the title beside it carries the name. '' letters = the plain panel. */
function agm_initials_html( $letters ) {
	return '<span class="agm-initials" aria-hidden="true">'
		. ( '' === $letters ? '' : '<span class="agm-initials__text">' . esc_html( $letters ) . '</span>' ) . '</span>';
}

/** A word as the lists hold it: lowercase, no trailing periods. */
function agm_initials_key( $word ) {
	$word = rtrim( (string) $word, '.' );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $word, 'UTF-8' ) : strtolower( $word );
}

/**
 * The initials of a title, for the initials placeholder, or '' (the plain panel).
 *
 * The first letter of the first and of the last word, uppercase, accents kept; one word gives one letter.
 * Leading titles (Pastor, Dr, ...) and trailing suffixes (Jr, III, ...) are skipped, with or without a
 * period, ignoring case, and so is anything after a comma. Two people joined by "and" or "&" give the first
 * letter of each first name. Words without a letter are ignored. The word lists go through the filter
 * 'agm_title_initials_words'.
 */
function agm_title_initials( $title ) {
	$lists = (array) apply_filters( 'agm_title_initials_words', array(
		'titles'   => array( 'pastor', 'rev', 'reverend', 'dr', 'mr', 'mrs', 'ms', 'miss', 'min', 'minister', 'elder', 'deacon', 'deaconess' ),
		'suffixes' => array( 'jr', 'sr', 'ii', 'iii', 'iv' ),
		'joiners'  => array( 'and', '&' ),
	) );
	foreach ( array( 'titles', 'suffixes', 'joiners' ) as $key ) {
		$lists[ $key ] = array_map( 'agm_initials_key', isset( $lists[ $key ] ) ? (array) $lists[ $key ] : array() );
	}

	$text  = wp_check_invalid_utf8( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true );
	$text  = explode( ',', $text )[0];      // Anything after a comma is a suffix.
	$text  = str_replace( '&', ' & ', $text );
	$names = array( array() );              // One list of words per person.
	foreach ( preg_split( '/[\s\p{Z}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) ?: array() as $word ) {
		if ( in_array( agm_initials_key( $word ), $lists['joiners'], true ) ) {
			$names[] = array();
		} elseif ( preg_match( '/\p{L}/u', $word ) ) { // A dash or a number alone is not a word.
			$names[ count( $names ) - 1 ][] = $word;
		}
	}
	foreach ( $names as $i => $words ) {
		while ( $words && in_array( agm_initials_key( $words[0] ), $lists['titles'], true ) ) {
			array_shift( $words );
		}
		while ( $words && in_array( agm_initials_key( end( $words ) ), $lists['suffixes'], true ) ) {
			array_pop( $words );
		}
		$names[ $i ] = $words;
	}
	$names = array_values( array_filter( $names ) ); // "Mr. and Mrs. First Last" leaves one person.
	if ( ! $names ) {
		return '';
	}

	if ( count( $names ) > 1 ) {
		$pick = array( $names[0][0], $names[1][0] );
	} else {
		$pick = 1 === count( $names[0] ) ? $names[0] : array( $names[0][0], end( $names[0] ) );
	}
	$out = '';
	foreach ( $pick as $word ) {
		preg_match( '/\p{L}\p{M}*/u', $word, $letter ); // The letter with its accents, composed or not.
		$out .= function_exists( 'mb_convert_case' ) ? mb_convert_case( $letter[0], MB_CASE_UPPER_SIMPLE, 'UTF-8' ) : strtoupper( $letter[0] );
	}
	return $out;
}

/* ---------- AGM Settings screen ---------- */

/** On AGM Components > Settings, each placeholder image field shows only while its choice is Image. */
add_action( 'admin_enqueue_scripts', function () {
	if ( ! isset( $_GET['page'] ) || 'pods-settings-agm_settings' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$fields = array_values( array_map( 'agm_placeholder_fields', agm_placeholder_types() ) );
	if ( ! $fields ) {
		return;
	}
	wp_enqueue_script( 'agm-admin-placeholder', AGM_COMPONENTS_URL . 'assets/agm-admin-placeholder.js', array(), AGM_COMPONENTS_VERSION, true );
	wp_add_inline_script( 'agm-admin-placeholder', 'window.AGM_PLACEHOLDER_FIELDS = ' . wp_json_encode( $fields ) . ';', 'before' );
} );

/* ---------- Admin list: the "No photo" view ---------- */

/** The meta query of records without a featured image. */
function agm_no_photo_meta_query() {
	return array(
		'relation' => 'OR',
		array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_thumbnail_id', 'value' => array( '', '0' ), 'compare' => 'IN' ),
	);
}

/**
 * The "No photo" link above the admin list of a type, after WordPress's own views. Left out when every
 * record has a photo, unless it is the current view.
 */
function agm_no_photo_view( $views, $post_type ) {
	$current = ! empty( $_GET['agm_no_photo'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$query   = new WP_Query( array(
		'post_type'      => $post_type,
		'post_status'    => array_values( get_post_stati( array( 'show_in_admin_all_list' => true ) ) ),
		'perm'           => 'readable',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => agm_no_photo_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	) );
	$count   = (int) $query->found_posts;
	if ( ! $count && ! $current ) {
		return $views;
	}
	$url                    = add_query_arg( array( 'post_type' => $post_type, 'agm_no_photo' => 1 ), admin_url( 'edit.php' ) );
	$views['agm_no_photo'] = '<a href="' . esc_url( $url ) . '"' . ( $current ? ' class="current" aria-current="page"' : '' ) . '>No photo <span class="count">(' . number_format_i18n( $count ) . ')</span></a>';
	return $views;
}

add_action( 'admin_init', function () {
	foreach ( array_keys( agm_placeholder_types() ) as $post_type ) {
		add_filter( 'views_edit-' . $post_type, function ( $views ) use ( $post_type ) {
			return agm_no_photo_view( $views, $post_type );
		} );
	}
} );

/** Narrows WordPress's own list to the records without a photo. */
add_action( 'pre_get_posts', function ( $query ) {
	global $pagenow;
	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || empty( $_GET['agm_no_photo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$post_type = $query->get( 'post_type' );
	if ( ! is_string( $post_type ) || ! array_key_exists( $post_type, agm_placeholder_types() ) ) {
		return;
	}
	$existing = $query->get( 'meta_query' );
	$query->set( 'meta_query', $existing ? array( 'relation' => 'AND', $existing, agm_no_photo_meta_query() ) : agm_no_photo_meta_query() );
} );
