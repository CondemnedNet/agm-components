<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routing for the public content types in the record registry (includes/records.php): ministries
 * (/ministries/<slug>/), people (/people/<slug>/), sermons (/sermons/<slug>/), any type added to the
 * registry, and the sermon series (/sermons/series/<slug>/).
 *
 * The types have no archive, so /ministries/, /serve/ and /sermons/ stay ordinary WordPress pages.
 * A page that sits under one of the bases (/sermons/toolbox/ is a child of the Sermons page) wins
 * over a record with the same slug, and such a slug cannot be given to a record.
 */

/**
 * Post type => the base of its single pages (the rewrite slug of each registered type that has one).
 */
function agm_record_bases() {
	$bases = array();
	foreach ( array_keys( agm_record_types() ) as $post_type ) {
		$object = post_type_exists( $post_type ) ? get_post_type_object( $post_type ) : null;
		if ( $object && ! empty( $object->rewrite['slug'] ) ) {
			$bases[ $post_type ] = $object->rewrite['slug'];
		}
	}
	return $bases;
}

/**
 * True when a page (not in the trash) sits at <base>/<slug>/.
 */
function agm_child_page_exists( $base, $slug, $published_only = false ) {
	$page = get_page_by_path( $base . '/' . $slug, OBJECT, 'page' );
	if ( ! $page || 'trash' === $page->post_status ) {
		return false;
	}
	return $published_only ? 'publish' === $page->post_status : true;
}

/**
 * Rewrite rules are rebuilt once whenever the plugin version or the slugs change, so a new site (or
 * an update) has them without anyone visiting Settings > Permalinks.
 */
add_action( 'init', function () {
	$slugs = array();
	foreach ( array_merge( array_keys( agm_record_bases() ), array( agm_pod_name( 'series' ) ) ) as $name ) {
		$object = post_type_exists( $name ) ? get_post_type_object( $name ) : get_taxonomy( $name );
		if ( $object && ! empty( $object->rewrite['slug'] ) ) {
			$slugs[] = $name . '=' . $object->rewrite['slug'];
		}
	}
	if ( empty( $slugs ) ) {
		return; // Pods is not active.
	}
	$signature = md5( AGM_COMPONENTS_VERSION . '|' . implode( ',', $slugs ) );
	if ( get_option( 'agm_rewrite_signature' ) !== $signature ) {
		flush_rewrite_rules( false );
		update_option( 'agm_rewrite_signature', $signature, false );
	}
}, 99 );

/**
 * A request for a record whose <base>/<slug>/ is also a published page is served as the page.
 */
add_filter( 'request', function ( $vars ) {
	foreach ( agm_record_bases() as $type => $base ) {
		if ( empty( $vars[ $type ] ) || ! is_string( $vars[ $type ] ) || false !== strpos( $vars[ $type ], '/' ) ) {
			continue;
		}
		if ( agm_child_page_exists( $base, $vars[ $type ], true ) ) {
			$path = $base . '/' . $vars[ $type ];
			unset( $vars[ $type ], $vars['name'], $vars['post_type'], $vars['page'] );
			$vars['pagename'] = $path;
		}
		break;
	}
	return $vars;
} );

/**
 * A record cannot take a slug that a page under its base already has (and the sermons cannot take
 * "series", which is the series path). It gets "-2", "-3", ... instead.
 */
add_filter( 'wp_unique_post_slug', function ( $slug, $post_id, $post_status, $post_type ) {
	$bases = agm_record_bases();
	if ( ! isset( $bases[ $post_type ] ) ) {
		return $slug;
	}
	$base      = $bases[ $post_type ];
	$candidate = $slug;
	$suffix    = 2;
	while (
		agm_child_page_exists( $base, $candidate )
		|| ( agm_pod_name( 'sermon' ) === $post_type && 'series' === $candidate )
		|| ( $candidate !== $slug && agm_record_slug_taken( $post_type, $candidate, $post_id ) )
	) {
		$candidate = _truncate_post_slug( $slug, 200 - ( strlen( (string) $suffix ) + 1 ) ) . '-' . $suffix;
		++$suffix;
	}
	return $candidate;
}, 20, 4 );

/**
 * True when another record of the type already has this slug.
 */
function agm_record_slug_taken( $post_type, $slug, $except_id ) {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s AND ID != %d AND post_status NOT IN ( 'trash', 'auto-draft' ) LIMIT 1", $post_type, $slug, absint( $except_id ) ) );
}
