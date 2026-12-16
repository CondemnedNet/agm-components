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
 *     Settings      (AGM Settings, made by Pods)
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
	add_submenu_page( AGM_ADMIN_MENU, 'AGM Components: where used', 'Where Used', 'edit_posts', 'agm-where-used', 'agm_usage_render_page' );
}, 9 );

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
		$slug,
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
