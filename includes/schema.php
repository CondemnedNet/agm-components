<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The AGM content types and their fields, defined in code so a fresh site gets them from the plugin.
 *
 *   AGM Links        agm_links       post type
 *   AGM Locations    agm_locations   post type
 *   AGM Gatherings   agm_gatherings  post type
 *   AGM Settings     agm_settings    settings page (AGM Components > Settings)
 *
 * Stage 1 of moving the definitions into the plugin: a pod that already exists in the database
 * (made in Pods Admin, as on the live site) is left alone, and only groups marked
 * 'add_to_existing' are added to it. A pod the database lacks is registered from here.
 * Records are ordinary posts and post meta (options for AGM Settings) under the same names
 * either way, so moving a pod between the database and code does not touch any content.
 *
 * Keep these definitions in step with the database ones until the database ones are removed.
 *
 * Known limitation of code-defined Pods fields: Pods' dotted lookups through a relationship
 * (field( 'location.city' ), magic tags like {@location.city}) need database field IDs and return
 * nothing. field( 'location' ) works and returns the related record. The components only use that.
 * `wp eval 'print_r( agm_schema_status() );'` shows where each pod comes from.
 */

/**
 * Field builders: only the settings that differ from Pods' defaults.
 */
function agm_schema_text( $name, $label, $required = false, $extra = array() ) {
	return array_merge( array(
		'name'                   => $name,
		'label'                  => $label,
		'type'                   => 'text',
		'required'               => $required ? 1 : 0,
		'text_max_length'        => 255,
		'text_allowed_html_tags' => 'strong em a ul ol li b i',
		'text_trim'              => 1,
		'text_sanitize_html'     => 1,
	), $extra );
}

function agm_schema_website( $name, $label, $required = false ) {
	return array(
		'name'               => $name,
		'label'              => $label,
		'type'               => 'website',
		'required'           => $required ? 1 : 0,
		'website_format'     => 'normal',
		'website_max_length' => 255,
	);
}

function agm_schema_paragraph( $name, $label, $extra = array() ) {
	return array_merge( array(
		'name'                        => $name,
		'label'                       => $label,
		'type'                        => 'paragraph',
		'required'                    => 0,
		'paragraph_max_length'        => -1,
		'paragraph_allowed_html_tags' => 'strong em a ul ol li b i',
		'paragraph_trim'              => 1,
		'paragraph_sanitize_html'     => 1,
		'paragraph_wptexturize'       => 1,
		'paragraph_convert_chars'     => 1,
	), $extra );
}

function agm_schema_choice( $name, $label, $choices, $required = false, $extra = array() ) {
	$lines = array();
	foreach ( $choices as $value => $text ) {
		$lines[] = $value . '|' . $text;
	}
	return array_merge( array(
		'name'               => $name,
		'label'              => $label,
		'type'               => 'pick',
		'required'           => $required ? 1 : 0,
		'pick_object'        => 'custom-simple',
		'pick_custom'        => implode( "\n", $lines ),
		'pick_format_type'   => 'single',
		'pick_format_single' => 'dropdown',
	), $extra );
}

function agm_schema_relationship( $name, $label, $pod ) {
	return array(
		'name'               => $name,
		'label'              => $label,
		'type'               => 'pick',
		'required'           => 0,
		'pick_object'        => 'post_type',
		'pick_val'           => $pod,
		'pick_format_type'   => 'single',
		'pick_format_single' => 'dropdown',
		'pick_allow_add_new' => 0,
		'pick_post_status'   => 'publish',
	);
}

function agm_schema_time( $name, $label, $required = false ) {
	return array(
		'name'             => $name,
		'label'            => $label,
		'type'             => 'time',
		'required'         => $required ? 1 : 0,
		'time_type'        => '12',
		'time_format'      => 'h_mma',
		'time_format_24'   => 'hh_mm',
		'time_allow_empty' => 1,
	);
}

function agm_schema_phone( $name, $label ) {
	return array(
		'name'                         => $name,
		'label'                        => $label,
		'type'                         => 'phone',
		'required'                     => 0,
		'phone_format'                 => '(999) 999-9999 x999',
		'phone_max_length'             => 25,
		'phone_enable_phone_extension' => 1,
	);
}

/**
 * The definitions: pod name => [ 'type' => ..., pod options..., 'groups' => [ ... ] ].
 */
function agm_schema() {
	// Hidden from visitors: records are shown only through the components.
	$post_type = array(
		'type'                => 'post_type',
		'storage'             => 'meta',
		'public'              => 0,
		'publicly_queryable'  => 0,
		'exclude_from_search' => 1,
		'show_ui'             => 1,
		'show_in_menu'        => 1,
		'rest_enable'         => 1,
		'hierarchical'        => 0,
		'supports_title'      => 1,
		'supports_editor'     => 0,
	);

	return array(
		agm_pod_name( 'link' )      => array_merge( $post_type, array(
			'label'               => 'AGM Links',
			'label_singular'      => 'AGM Link',
			'supports_quick_edit' => 0,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'More Fields',
					'fields' => array(
						agm_schema_website( 'destination_url', 'Destination URL', true ),
						agm_schema_text( 'default_label', 'Default Label', true ),
					),
				),
				array(
					'name'            => 'agm_social_profile',
					'label'           => 'Social profile',
					'add_to_existing' => true, // Added by the plugin in 0.9.3; not in the database pod.
					'fields'          => array(
						agm_schema_choice( 'social_network', 'Social network', agm_social_networks(), false, array(
							'pick_select_text' => '— Not a social profile —',
							'description'      => 'Set this when the link is the church\'s profile on a social network. [agm_social] then uses it instead of the URL in Theme Options.',
						) ),
					),
				),
			),
		) ),

		agm_pod_name( 'location' )  => array_merge( $post_type, array(
			'label'               => 'AGM Locations',
			'label_singular'      => 'AGM Location',
			'supports_quick_edit' => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'More Fields',
					'fields' => array(
						agm_schema_text( 'street_address', 'Street Address', true ),
						agm_schema_text( 'address_line_2', 'Address Line 2' ),
						agm_schema_text( 'city', 'City', true ),
						agm_schema_text( 'state', 'State', true ),
						agm_schema_text( 'postal_code', 'Postal Code', true ),
						agm_schema_text( 'country', 'Country', true, array( 'default_value' => 'US' ) ),
						agm_schema_website( 'directions_url', 'Directions URL' ),
						agm_schema_paragraph( 'parking_information', 'Parking Information' ),
						agm_schema_paragraph( 'accessibility_information', 'Accessibility Information' ),
					),
				),
			),
		) ),

		agm_pod_name( 'gathering' ) => array_merge( $post_type, array(
			'label'               => 'AGM Gatherings',
			'label_singular'      => 'AGM Gathering',
			'supports_quick_edit' => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'More Fields',
					'fields' => array(
						agm_schema_choice( 'day_of_week', 'Day', array(
							'sunday'    => 'Sunday',
							'monday'    => 'Monday',
							'tuesday'   => 'Tuesday',
							'wednesday' => 'Wednesday',
							'thursday'  => 'Thursday',
							'friday'    => 'Friday',
							'saturday'  => 'Saturday',
						), true ),
						agm_schema_time( 'start_time', 'Start Time', true ),
						agm_schema_time( 'end_time', 'End Time' ),
						agm_schema_relationship( 'location', 'Location', agm_pod_name( 'location' ) ),
						agm_schema_relationship( 'online_link', 'Online Link', agm_pod_name( 'link' ) ),
						agm_schema_paragraph( 'summary', 'Summary', array(
							'paragraph_allow_html' => 1,
							'paragraph_wpautop'    => 1,
						) ),
						agm_schema_choice( 'attendance_mode', 'Attendance Mode', array(
							'online'    => 'Online Only',
							'hybrid'    => 'Hybrid',
							'in_person' => 'In Person Only',
						), true ),
					),
				),
			),
		) ),

		'agm_settings'              => array(
			'type'          => 'settings',
			'storage'       => 'option',
			'label'         => 'AGM Settings',
			'menu_name'     => 'AGM Settings',
			'menu_location' => 'settings',
			'ui_style'      => 'settings',
			'public'        => 1,
			'show_ui'       => 1,
			'groups'        => array(
				array(
					'name'   => 'details',
					'label'  => 'Details',
					'fields' => array(
						agm_schema_text( 'legal_name', 'Legal Name' ),
						agm_schema_phone( 'main_phone', 'Main Phone' ),
						agm_schema_phone( 'fax', 'Fax' ),
						array(
							'name'             => 'public_email',
							'label'            => 'Public Email',
							'type'             => 'email',
							'required'         => 0,
							'email_max_length' => 255,
						),
						agm_schema_text( 'mailing_line_1', 'Mailing Address Line 1' ),
						agm_schema_text( 'mailing_line_2', 'Mailing Address Line 2' ),
						agm_schema_text( 'mailing_city', 'Mailing City' ),
						agm_schema_text( 'mailing_state', 'Mailing State' ),
						agm_schema_text( 'mailing_postal_code', 'Mailing Postal Code' ),
					),
				),
			),
		),
	);
}

/**
 * Names of the AGM pods that are stored in the database (made in Pods Admin).
 */
function agm_schema_database_pods() {
	global $wpdb;
	static $names = null;
	if ( null === $names ) {
		$wanted       = array_keys( agm_schema() );
		$placeholders = implode( ', ', array_fill( 0, count( $wanted ), '%s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above.
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT post_name FROM {$wpdb->posts} WHERE post_type = '_pods_pod' AND post_name IN ( $placeholders )", $wanted ) );
	}
	return $names;
}

/**
 * Where each AGM pod is defined: pod name => 'database' or 'plugin'.
 */
function agm_schema_status() {
	$db  = agm_schema_database_pods();
	$out = array();
	foreach ( array_keys( agm_schema() ) as $name ) {
		$out[ $name ] = in_array( $name, $db, true ) ? 'database' : 'plugin';
	}
	return $out;
}

// Before Pods sets up its content types (init, priority 11).
add_action( 'init', function () {
	if ( ! function_exists( 'pods_register_type' ) || ! function_exists( 'pods_register_group' ) ) {
		return;
	}
	$in_database = agm_schema_database_pods();

	// Alphabetical, as Pods orders the ones it loads from the database (admin menu order).
	$pods = agm_schema();
	ksort( $pods );

	foreach ( $pods as $name => $pod ) {
		$groups = $pod['groups'];
		unset( $pod['groups'] );

		if ( in_array( $name, $in_database, true ) ) {
			// The database definition wins; only add what the plugin has added since.
			foreach ( $groups as $group ) {
				if ( ! empty( $group['add_to_existing'] ) ) {
					unset( $group['add_to_existing'] );
					pods_register_group( $group, $name );
				}
			}
			continue;
		}

		foreach ( $groups as $i => $group ) {
			unset( $groups[ $i ]['add_to_existing'] );
		}
		$pod['groups'] = $groups;
		pods_register_type( $pod['type'], $name, $pod );
	}
}, 5 );

/**
 * Pods formats an empty phone number as "() -" on PHP 8.2+ (an empty string splits into no digit
 * groups). Store an empty value instead, for the phone fields on AGM Settings.
 */
foreach ( array( 'agm_settings_main_phone', 'agm_settings_fax' ) as $agm_phone_option ) {
	add_filter( 'pre_update_option_' . $agm_phone_option, function ( $value ) {
		return ( is_string( $value ) && ! preg_match( '/\d/', $value ) ) ? '' : $value;
	} );
}
unset( $agm_phone_option );
