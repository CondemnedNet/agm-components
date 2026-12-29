<?php
/**
 * Plugin Name: AGM Components
 * Description: Reusable display components for AGM content stored in Pods (links, locations, gatherings). Use the shortcodes or the "AGM Components" elements in WPBakery. See the AGM Component Library page for examples.
 * Version: 0.18.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: pods
 * License: MIT
 * License URI: https://opensource.org/license/mit
 * Text Domain: agm-components
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGM_COMPONENTS_VERSION', '0.18.0' );
define( 'AGM_COMPONENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGM_COMPONENTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Pod (post type) names. Change here if the pods are ever renamed.
 */
function agm_pod_name( $kind ) {
	$map = array(
		'link'      => 'agm_links',
		'location'  => 'agm_locations',
		'gathering' => 'agm_gatherings',
		'ministry'  => 'agm_ministries',
		'person'    => 'agm_people',
		'sermon'    => 'agm_sermons',
		'series'    => 'agm_series', // Taxonomy of sermons; agm_get_record() does not apply to it.
		'category'  => 'agm_category', // Shared taxonomy of the record types (includes/records.php); not a record.
		'asset_role' => 'agm_asset_role', // Taxonomy of media items (includes/asset-roles.php); not a record.
		'audience'  => 'agm_audience', // Shared taxonomy of record types (includes/audiences.php); not a record.
	);
	return isset( $map[ $kind ] ) ? $map[ $kind ] : '';
}

require_once AGM_COMPONENTS_DIR . 'includes/helpers.php';
require_once AGM_COMPONENTS_DIR . 'includes/tokens.php';
require_once AGM_COMPONENTS_DIR . 'includes/records.php';
require_once AGM_COMPONENTS_DIR . 'includes/record-placeholder.php';
require_once AGM_COMPONENTS_DIR . 'includes/edit-links.php';
require_once AGM_COMPONENTS_DIR . 'includes/schema.php';
require_once AGM_COMPONENTS_DIR . 'includes/audiences.php';
require_once AGM_COMPONENTS_DIR . 'includes/link-destination.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-link.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-address.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-gathering.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-contact.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-social.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-group.php';
require_once AGM_COMPONENTS_DIR . 'includes/theme-osmosis.php';
require_once AGM_COMPONENTS_DIR . 'includes/wpbakery.php';
require_once AGM_COMPONENTS_DIR . 'includes/picker.php';
require_once AGM_COMPONENTS_DIR . 'includes/usage.php';
require_once AGM_COMPONENTS_DIR . 'includes/asset-roles.php';
require_once AGM_COMPONENTS_DIR . 'includes/image-sizes.php';
require_once AGM_COMPONENTS_DIR . 'includes/asset-report.php';
require_once AGM_COMPONENTS_DIR . 'includes/admin-menu.php';

require_once AGM_COMPONENTS_DIR . 'includes/content-types.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-cards.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-player.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-filter.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-hero.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-gallery.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-nav.php';
require_once AGM_COMPONENTS_DIR . 'includes/records-single.php';
require_once AGM_COMPONENTS_DIR . 'includes/sermons-import.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-ministries.php';
require_once AGM_COMPONENTS_DIR . 'includes/component-sermons.php';

/* Styles */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-tokens', AGM_COMPONENTS_URL . 'assets/agm-tokens.css', array(), AGM_COMPONENTS_VERSION );
	wp_enqueue_style( 'agm-components', AGM_COMPONENTS_URL . 'assets/agm-components.css', array( 'agm-tokens' ), AGM_COMPONENTS_VERSION );

	// Church Center pop-up script, in <head> on every page, as Planning Center recommends.
	// Covers AGM links and any hand-made Church Center link (data attribute or
	// ?open-in-church-center-modal=true). Replaces the WPCode header snippet.
	// To turn it off: add_filter( 'agm_load_church_center_modal', '__return_false' );
	if ( apply_filters( 'agm_load_church_center_modal', true ) ) {
		agm_enqueue_church_center_modal( false );
	}
} );

/* Shortcodes in text widgets (footer, sidebars). */
add_filter( 'widget_text', 'do_shortcode' );

/* Admin notice if Pods is missing. */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'pods' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>AGM Components needs the Pods plugin to be active.</p></div>';
	}
} );
