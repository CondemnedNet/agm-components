<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One "AGM Components" admin menu instead of five items in three places:
 *
 *   AGM Components
 *     Gatherings    (AGM Gatherings list)
 *     Links         (AGM Links list)
 *     Locations     (AGM Locations list)
 *     Ministries    (AGM Ministries list)
 *     People        (AGM People list)
 *     Sermons       (AGM Sermons list)
 *     Series        (the sermon series, a taxonomy)
 *     Categories    (the shared categories of ministries, people and other record types, a taxonomy)
 *     Audiences     (the audiences of ministries and other record types, a taxonomy)
 *     Settings      (AGM Settings, made by Pods)
 *     Sermon import (includes/sermons-import.php)
 *     Image sizes   (includes/image-sizes.php)
 *     Where Used    (includes/usage.php)
 *
 * Done with WordPress hooks, not Pods options, so it works the same whether a pod is defined in
 * the database (Pods Admin) or in the plugin (includes/schema.php).
 */

define( 'AGM_ADMIN_MENU', 'agm-components' );

/**
 * The AGM post types go under the AGM Components menu, listed by their short names.
 */
add_filter( 'register_post_type_args', function ( $args, $post_type ) {
	$short = array(
		agm_pod_name( 'gathering' ) => 'Gatherings',
		agm_pod_name( 'link' )      => 'Links',
		agm_pod_name( 'location' )  => 'Locations',
		agm_pod_name( 'ministry' )  => 'Ministries',
		agm_pod_name( 'person' )    => 'People',
		agm_pod_name( 'sermon' )    => 'Sermons',
	);
	if ( ! isset( $short[ $post_type ] ) || empty( $args['show_ui'] ) ) {
		return $args;
	}
	$args['show_in_menu'] = AGM_ADMIN_MENU;
	if ( ! isset( $args['labels'] ) || ! is_array( $args['labels'] ) ) {
		$args['labels'] = (array) ( $args['labels'] ?? array() );
	}
	$args['labels']['all_items'] = $short[ $post_type ];
	return $args;
}, 20, 2 );

add_action( 'admin_menu', function () {
	add_menu_page(
		'AGM Components',
		'AGM Components',
		'edit_posts',
		AGM_ADMIN_MENU,
		'agm_usage_render_page', // Only reached if every list below is hidden from this user.
		'dashicons-screenoptions',
		26 // Just below Comments, where the three AGM menus used to be.
	);
	$series = get_taxonomy( agm_pod_name( 'series' ) );
	if ( $series ) {
		add_submenu_page( AGM_ADMIN_MENU, 'Sermon series', 'Series', $series->cap->manage_terms, agm_series_menu_slug() );
	}
	$category = get_taxonomy( agm_pod_name( 'category' ) );
	if ( $category ) {
		add_submenu_page( AGM_ADMIN_MENU, 'Categories', 'Categories', $category->cap->manage_terms, agm_category_menu_slug() );
	}
	$audience = get_taxonomy( agm_pod_name( 'audience' ) );
	if ( $audience ) {
		add_submenu_page( AGM_ADMIN_MENU, 'Audiences', 'Audiences', $audience->cap->manage_terms, agm_audience_menu_slug() );
	}
	add_submenu_page( AGM_ADMIN_MENU, 'AGM Components: where used', 'Where Used', 'edit_posts', 'agm-where-used', 'agm_usage_render_page' );
}, 9 );

/**
 * Menu slug of the Series screen (the standard term list of the taxonomy).
 */
function agm_series_menu_slug() {
	return 'edit-tags.php?taxonomy=' . agm_pod_name( 'series' ) . '&post_type=' . agm_pod_name( 'sermon' );
}

/**
 * Menu slug of the Categories screen (the standard term list of the taxonomy).
 */
function agm_category_menu_slug() {
	return 'edit-tags.php?taxonomy=' . agm_pod_name( 'category' );
}

/**
 * Menu slug of the Audiences screen; post_type makes its Count links open the ministries list.
 */
function agm_audience_menu_slug() {
	return 'edit-tags.php?taxonomy=' . agm_pod_name( 'audience' ) . '&post_type=' . agm_pod_name( 'ministry' );
}

/**
 * While on the Series, Categories or Audiences screens, keep AGM Components open with that item highlighted.
 */
add_filter( 'parent_file', function ( $parent_file ) {
	global $taxonomy;
	if ( isset( $taxonomy ) && in_array( $taxonomy, array( agm_pod_name( 'series' ), agm_pod_name( 'category' ), agm_pod_name( 'audience' ) ), true ) ) {
		return AGM_ADMIN_MENU;
	}
	return $parent_file;
} );
add_filter( 'submenu_file', function ( $submenu_file ) {
	global $taxonomy;
	if ( isset( $taxonomy ) && agm_pod_name( 'series' ) === $taxonomy ) {
		return agm_series_menu_slug();
	}
	if ( isset( $taxonomy ) && agm_pod_name( 'category' ) === $taxonomy ) {
		return agm_category_menu_slug();
	}
	if ( isset( $taxonomy ) && agm_pod_name( 'audience' ) === $taxonomy ) {
		return agm_audience_menu_slug();
	}
	return $submenu_file;
} );

/**
 * Move Pods' AGM Settings page from Settings into this menu (same page slug, same Pods screen),
 * then put the submenu in order and drop the automatic duplicate of the top-level item.
 */
add_action( 'admin_menu', function () {
	global $submenu;

	$slug = 'pods-settings-agm_settings';
	if ( function_exists( 'pods_admin' ) && remove_submenu_page( 'options-general.php', $slug ) ) {
		add_submenu_page( AGM_ADMIN_MENU, 'AGM Settings', 'Settings', 'read', $slug, array( pods_admin(), 'admin_content_settings' ) );
	}

	if ( empty( $submenu[ AGM_ADMIN_MENU ] ) ) {
		return;
	}
	$order = array(
		'edit.php?post_type=' . agm_pod_name( 'gathering' ),
		'edit.php?post_type=' . agm_pod_name( 'link' ),
		'edit.php?post_type=' . agm_pod_name( 'location' ),
		'edit.php?post_type=' . agm_pod_name( 'ministry' ),
		'edit.php?post_type=' . agm_pod_name( 'person' ),
		'edit.php?post_type=' . agm_pod_name( 'sermon' ),
		agm_series_menu_slug(),
		agm_category_menu_slug(),
		agm_audience_menu_slug(),
		$slug,
		'agm-sermon-import',
		'agm-image-sizes',
		'agm-where-used',
	);
	$items = array();
	foreach ( $submenu[ AGM_ADMIN_MENU ] as $item ) {
		if ( AGM_ADMIN_MENU === $item[2] ) {
			continue; // The automatic "AGM Components" copy of the top-level item.
		}
		$rank            = array_search( $item[2], $order, true );
		$items[ sprintf( '%03d-%s', false === $rank ? 99 : $rank, $item[2] ) ] = $item;
	}
	ksort( $items );
	$submenu[ AGM_ADMIN_MENU ] = array_values( $items ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}, 999 );

/**
 * Old Settings > AGM Settings bookmarks still work.
 */
add_action( 'admin_init', function () {
	global $pagenow;
	if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'pods-settings-agm_settings' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( admin_url( 'admin.php?page=pods-settings-agm_settings' ) );
		exit;
	}
} );
