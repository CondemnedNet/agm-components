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
 *   AGM Ministries   agm_ministries  public post type, /ministries/<slug>/
 *   AGM People       agm_people      public post type, /people/<slug>/
 *   AGM Sermons      agm_sermons     public post type, /sermons/<slug>/
 *   Series           agm_series      taxonomy of sermons, /sermons/series/<slug>/
 *   Categories       agm_category    shared taxonomy of the record types, no public pages
 *   Audiences        agm_audience    shared taxonomy of record types (ministries), no public pages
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

/**
 * A pick list where several values can be ticked (checkboxes).
 */
function agm_schema_choice_multi( $name, $label, $choices, $required = false, $extra = array() ) {
	return agm_schema_choice( $name, $label, $choices, $required, array_merge( array(
		'pick_format_type'  => 'multi',
		'pick_format_multi' => 'checkbox',
	), $extra ) );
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

/**
 * A relationship that holds several records (people for ministries). Stored as one meta row per record.
 */
function agm_schema_relationship_multi( $name, $label, $pod, $extra = array() ) {
	return array_merge( agm_schema_relationship( $name, $label, $pod ), array(
		'pick_format_type'  => 'multi',
		'pick_format_multi' => 'autocomplete',
		'pick_limit'        => 0,
	), $extra );
}

function agm_schema_number( $name, $label, $extra = array() ) {
	return array_merge( array(
		'name'               => $name,
		'label'              => $label,
		'type'               => 'number',
		'required'           => 0,
		'number_format_type' => 'number',
		'number_format'      => '9999.99',
		'number_decimals'    => 0,
		'number_max_length'  => 8,
		'number_html5'       => 1,
	), $extra );
}

function agm_schema_boolean( $name, $label, $default = 0, $extra = array() ) {
	return array_merge( array(
		'name'                => $name,
		'label'               => $label,
		'type'                => 'boolean',
		'required'            => 0,
		'default_value'       => $default ? 1 : 0,
		'boolean_format_type' => 'checkbox',
		'boolean_yes_label'   => 'Yes',
		'boolean_no_label'    => 'No',
	), $extra );
}

/**
 * A date, stored as Y-m-d, entered as yyyy-mm-dd.
 */
function agm_schema_date( $name, $label, $extra = array() ) {
	return array_merge( array(
		'name'             => $name,
		'label'            => $label,
		'type'             => 'date',
		'required'         => 0,
		'date_type'        => 'format',
		'date_format'      => 'ymd_dash',
		'date_allow_empty' => 1,
		'date_html5'       => 1,
	), $extra );
}

function agm_schema_wysiwyg( $name, $label, $extra = array() ) {
	return array_merge( array(
		'name'                    => $name,
		'label'                   => $label,
		'type'                    => 'wysiwyg',
		'required'                => 0,
		'wysiwyg_editor'          => 'tinymce',
		'wysiwyg_media_buttons'   => 0,
		'wysiwyg_editor_height'   => 220,
		'wysiwyg_allow_shortcode' => 1,
		'wysiwyg_wpautop'         => 1,
	), $extra );
}

/**
 * One image from the Media Library.
 */
function agm_schema_image( $name, $label, $extra = array() ) {
	return array_merge( array(
		'name'             => $name,
		'label'            => $label,
		'type'             => 'file',
		'required'         => 0,
		'file_uploader'    => 'attachment',
		'file_type'        => 'images',
		'file_format_type' => 'single',
		'file_limit'       => 1,
	), $extra );
}

/**
 * Several images from the Media Library, in the order the editor drags them into.
 */
function agm_schema_gallery() {
	return agm_schema_image( 'gallery', 'Photo gallery', array(
		'file_format_type'    => 'multi',
		'file_limit'          => 30,
		'file_add_button'     => 'Add photos',
		'file_field_template' => 'tiles',
		'description'         => 'Photos for the page, shown in this order (drag to sort), uncropped. Alt text and captions come from the Media Library. Consent: the person the record is about needs recorded consent. Any recognisable child needs written consent from a parent or guardian, also in the background. Adults in the background at a public or church event need none, as long as they are not named or singled out by the crop, focus or caption.',
	) );
}

function agm_schema_hero_image() {
	return agm_schema_image( 'hero_image', 'Hero image', array(
		'description' => 'Optional. Setting it shows a large photo band at the top of the page, with the name on it; clearing it brings back the compact header. Separate from the featured image, which stays the card picture. Use a wide photo (Hero role, 1920 × 720 or larger).',
	) );
}

function agm_schema_hero_focus() {
	return agm_schema_choice( 'hero_focus', 'Hero focus', array(
		'center'       => 'Centre',
		'top'          => 'Top (faces in portrait photos)',
		'bottom'       => 'Bottom',
		'left'         => 'Left',
		'right'        => 'Right',
		'top-left'     => 'Top left',
		'top-right'    => 'Top right',
		'bottom-left'  => 'Bottom left',
		'bottom-right' => 'Bottom right',
	), false, array(
		'default_value' => 'center',
		'description'   => 'Which part of the hero image stays in view when the band crops it (narrow screens crop the sides).',
	) );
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
 * Choices of a person's Group field, key => label. Also used by the group filter
 * (includes/component-filter.php), so the labels are defined once.
 */
function agm_people_group_choices() {
	return array(
		'pastor' => 'Pastor',
		'staff'  => 'Staff',
		'leader' => 'Leader',
		'member' => 'Member',
	);
}

/**
 * Fields of the shared vocabulary (includes/records.php). The same name and meaning on every type.
 */
function agm_schema_subtitle() {
	return agm_schema_text( 'subtitle', 'Subtitle', false, array(
		'text_max_length' => 120,
		'description'     => 'One line under the title, on cards and on the page.',
	) );
}

function agm_schema_media_url() {
	return array_merge( agm_schema_website( 'media_url', 'Video URL' ), array(
		'description' => 'A YouTube video or playlist address (unlisted ones work too), or a Vimeo address. Video files cannot be uploaded here. Nothing loads from YouTube or Vimeo until a visitor presses play.',
	) );
}

function agm_schema_media_title() {
	return agm_schema_text( 'media_title', 'Video title', false, array(
		'text_max_length' => 80,
		'description'     => 'Optional. The text on the video card, or on the cover of a video that opens the story. Empty: "Watch the video" (or "Watch the playlist").',
	) );
}

function agm_schema_media_placement() {
	return agm_schema_choice( 'media_placement', 'Video placement', array(
		'card' => 'Small card',
		'lead' => 'Opens the story',
	), false, array(
		'default_value'         => 'card',
		'pick_format_single'    => 'radio',
		'pick_show_select_text' => 0,
		'description'           => 'Small card: a play button beside the text. Opens the story: a large player at the top of the page, above the text. Used only when Video URL has a value.',
	) );
}

function agm_schema_media_cover() {
	return agm_schema_image( 'media_cover', 'Video cover', array(
		'description' => 'Optional. The picture on a video that opens the story: 16:9, 1280 × 720 or larger. Empty: the first gallery photo, else the featured image, else a plain panel. Nothing is loaded from YouTube or Vimeo for it.',
	) );
}

/** The four video fields of a record type with the sidebar layout, as their own "Video" box on the edit screen. */
function agm_schema_video_group() {
	return array(
		'name'   => 'agm_video',
		'label'  => 'Video',
		'fields' => array( agm_schema_media_url(), agm_schema_media_title(), agm_schema_media_placement(), agm_schema_media_cover() ),
	);
}

function agm_schema_highlights() {
	return agm_schema_paragraph( 'highlights', 'Highlights', array(
		'paragraph_allowed_html_tags' => '',
		'paragraph_allow_html'        => 0,
		'paragraph_sanitize_html'     => 1,
		'description'                 => 'One item per line. Plain text.',
	) );
}

function agm_schema_social_links() {
	$names = implode( ', ', array_values( agm_social_networks() ) );
	return agm_schema_paragraph( 'social_links', 'Social links', array(
		'paragraph_allowed_html_tags' => '',
		'paragraph_allow_html'        => 0,
		'paragraph_sanitize_html'     => 1,
		'paragraph_wptexturize'       => 0,
		'paragraph_convert_chars'     => 0,
		'description'                 => 'One profile address per line, for example https://www.instagram.com/name. Shown as icons on the page. Supported: ' . $names . '. Other addresses, including email addresses, are not shown.',
	) );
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

	// Public: these have a page of their own at /<base>/<slug>/ (content-types.php), no archive.
	$public_type = array(
		'type'                => 'post_type',
		'storage'             => 'meta',
		'public'              => 1,
		'publicly_queryable'  => 1,
		'exclude_from_search' => 0,
		'show_ui'             => 1,
		'show_in_menu'        => 1,
		'rest_enable'         => 1,
		'hierarchical'        => 0,
		'has_archive'         => 0,
		'rewrite'             => 1,
		'rewrite_with_front'  => 0,
		'supports_title'      => 1,
		'supports_editor'     => 0,
		'supports_thumbnail'  => 1,
	);

	// One Back link field per registered record type (ministries, serving teams, people, sermons, ...).
	$back_links = array();
	foreach ( agm_record_back_settings() as $setting ) {
		$back_links[] = agm_schema_relationship( $setting['name'], $setting['label'], 'page' );
	}

	// Placeholder fields, two per record type that opts in (registry key 'placeholder').
	$placeholders = array();
	foreach ( agm_placeholder_types() as $type ) {
		$names          = agm_placeholder_fields( $type );
		$placeholders[] = agm_schema_choice( $names['mode'], $type['label'] . ': placeholder for records without a photo', array(
			'image'    => 'Image',
			'initials' => 'Initials',
		), false, array(
			'pick_select_text' => 'None', // Pods always lists an empty choice first: it is the "none" of this field.
			'description'      => 'Shown on cards and on Previous / Next cards. A real photo always replaces the placeholder.',
		) );
		$placeholders[] = agm_schema_image( $names['image'], $type['label'] . ': placeholder image', array(
			'description' => 'Square, 600 x 600 or larger. A real photo always replaces the placeholder.',
		) );
	}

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
						array_merge( agm_schema_website( 'destination_url', 'Destination', true ), array(
							'description' => 'A web address (https://example.org), an email address (name@example.org), a phone number to call (tel:212-555-0100) or to text (sms:212-555-0100). Optional: name@example.org?subject=Hello, sms:212-555-0100?body=HELLO. Calls and texts often do nothing on a computer, so put the number in the label.',
						) ),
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

		agm_pod_name( 'ministry' )  => array_merge( $public_type, array(
			'label'               => 'AGM Ministries',
			'label_singular'      => 'AGM Ministry',
			'rewrite_custom_slug' => 'ministries',
			'supports_quick_edit' => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Ministry details',
					'fields' => array(
						agm_schema_choice( 'ministry_type', 'Type', array(
							'ministry' => 'Ministry',
							'team'     => 'Serving team',
						), true, array(
							'default_value'         => 'ministry',
							'pick_show_select_text' => 0,
							'description'           => 'Ministries are listed on the Ministries page, serving teams on the Serve page.',
						) ),
						agm_schema_subtitle(),
						agm_schema_text( 'summary', 'Summary', false, array(
							'text_max_length' => 160,
							'description'     => 'Card text: who it is for and when it meets (160 characters at most).',
						) ),
						agm_schema_wysiwyg( 'description', 'Description', array(
							'description' => 'The body of the ministry\'s own page.',
						) ),
						agm_schema_highlights(),
						agm_schema_media_url(),
						agm_schema_relationship( 'gathering', 'Gathering', agm_pod_name( 'gathering' ) ),
						agm_schema_text( 'contact', 'Contact', false, array(
							'description' => 'An email address or phone number (optional).',
						) ),
						agm_schema_relationship( 'signup_link', 'Sign-up link', agm_pod_name( 'link' ) ),
						agm_schema_text( 'signup_label', 'Sign-up button label', false, array(
							'description' => 'Optional. Default: "Join the Team" for a serving team, "Learn More" for a ministry.',
						) ),
						agm_schema_relationship_multi( 'leaders', 'Leaders', agm_pod_name( 'person' ) ),
						agm_schema_boolean( 'visibility', 'Show on the website', 1, array(
							'description' => 'On by default. Switch off to take the ministry off the website: its page returns "not found" and it is left out of every list.',
						) ),
						agm_schema_number( 'sort_order', 'Sort order', array(
							'default_value' => 0,
							'description'   => 'Lowest first. Ties are ordered by title.',
						) ),
					),
				),
			),
		) ),

		agm_pod_name( 'person' )    => array_merge( $public_type, array(
			'label'               => 'AGM People',
			'label_singular'      => 'AGM Person',
			'rewrite_custom_slug' => 'people',
			'exclude_from_search' => 1,
			'supports_quick_edit' => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Person details',
					'fields' => array(
						agm_schema_text( 'role', 'Role', false, array(
							'description' => 'For example "Senior Pastor" or "Kids Ministry Lead".',
						) ),
						agm_schema_subtitle(),
						agm_schema_text( 'summary', 'Summary', false, array(
							'text_max_length' => 160,
							'description'     => 'Card text (160 characters at most).',
						) ),
						agm_schema_wysiwyg( 'body', 'Body', array(
							'description' => 'The text of the person\'s own page.',
						) ),
						agm_schema_highlights(),
						agm_schema_gallery(),
						agm_schema_hero_image(),
						agm_schema_hero_focus(),
						agm_schema_choice_multi( 'people_group', 'Group', agm_people_group_choices(), false, array(
							'description' => 'Group drives behaviour (such as which people a page lists). Use Categories for browsing and filtering.',
						) ),
						agm_schema_social_links(),
						agm_schema_boolean( 'visibility', 'Show on the website', 0, array(
							'description' => 'Off by default. A person who is not shown appears nowhere on the site and their page returns "not found".',
						) ),
						agm_schema_number( 'sort_order', 'Sort order', array(
							'default_value' => 0,
							'description'   => 'Lowest first. Ties are ordered by title.',
						) ),
					),
				),
				agm_schema_video_group(),
				array(
					'name'        => 'agm_consent',
					'label'       => 'Consent (admin only, never shown on the site)',
					'admin_only'  => 1,
					'fields'      => array(
						agm_schema_date( 'consent_recorded', 'Consent recorded on' ),
					),
				),
			),
		) ),

		agm_pod_name( 'sermon' )    => array_merge( $public_type, array(
			'label'               => 'AGM Sermons',
			'label_singular'      => 'AGM Sermon',
			'rewrite_custom_slug' => 'sermons',
			'supports_quick_edit' => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Sermon details',
					'fields' => array(
						agm_schema_date( 'service_date', 'Service date' ),
						agm_schema_text( 'youtube_id', 'YouTube video ID', false, array(
							'text_max_length' => 11,
							'description'     => 'The 11 characters after v= in the video address. Filled in by the import.',
						) ),
						agm_schema_text( 'sermon_start', 'Sermon start', false, array(
							'text_max_length' => 10,
							'description'     => 'Where the sermon begins in the full service video, as h:mm:ss or seconds. The player starts here.',
						) ),
						agm_schema_relationship( 'preacher', 'Preacher', agm_pod_name( 'person' ) ),
						agm_schema_text( 'preacher_name', 'Preacher (name)', false, array(
							'description' => 'Used when no person is chosen above, or the person is not shown on the site.',
						) ),
						agm_schema_text( 'scripture', 'Scripture', false, array(
							'description' => 'For example "Psalm 23".',
						) ),
						agm_schema_website( 'audio_url', 'Audio URL' ),
						agm_schema_wysiwyg( 'notes', 'Notes', array(
							'description' => 'Outline or discussion questions (optional).',
						) ),
					),
				),
				array(
					'name'   => 'agm_youtube_import',
					'label'  => 'YouTube import',
					'fields' => array(
						agm_schema_website( 'thumbnail_url', 'Thumbnail URL' ),
					),
				),
			),
		) ),

		agm_pod_name( 'series' )    => array(
			'type'                      => 'taxonomy',
			'label'                     => 'Series',
			'label_singular'            => 'Series',
			'menu_name'                 => 'Series',
			'public'                    => 1,
			'publicly_queryable'        => 1,
			'show_ui'                   => 1,
			'show_in_menu'              => 0, // Listed under AGM Components by includes/admin-menu.php.
			'show_in_nav_menus'         => 0,
			'show_admin_column'         => 1,
			'hierarchical'              => 0,
			'rewrite'                   => 1,
			'rewrite_custom_slug'       => 'sermons/series',
			'rewrite_with_front'        => 0,
			'rest_enable'               => 1,
			'built_in_post_types_' . agm_pod_name( 'sermon' ) => 1,
			'groups'                    => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Series details',
					'fields' => array(
						agm_schema_image( 'artwork', 'Artwork' ),
						agm_schema_date( 'start_date', 'Start date' ),
						agm_schema_date( 'end_date', 'End date' ),
					),
				),
			),
		),

		agm_pod_name( 'category' )  => array(
			'type'                => 'taxonomy',
			'label'               => 'Categories',
			'label_singular'      => 'Category',
			'menu_name'           => 'Categories',
			'public'              => 0,
			'publicly_queryable'  => 0,
			'show_ui'             => 1,
			'show_in_menu'        => 0, // Listed under AGM Components by includes/admin-menu.php.
			'show_in_nav_menus'   => 0,
			'show_admin_column'   => 1,
			'hierarchical'        => 1, // Two levels: a parent and its children (see the README, Categories). The editor shows tick boxes, so no one types a new term by mistake.
			'rewrite'             => 0,
			'rest_enable'         => 1,
			'groups'              => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Category details',
					'fields' => array(
						agm_schema_number( 'sort_order', 'Sort order', array(
							'default_value' => 0,
							'description'   => 'Lowest first: the order of the filter buttons and of Previous / Next, and which category counts first for a record in several. Children are ordered within their parent.',
						) ),
						array_merge( agm_schema_relationship( 'back_page', 'Back page', 'page' ), array(
							'description' => 'Optional. The page that Back links of its records go to: records whose first category is this one or one of its children. Empty: the Back link in AGM Settings.',
						) ),
					),
				),
			),
		),

		agm_pod_name( 'audience' )  => array(
			'type'                         => 'taxonomy',
			'label'                        => 'Audiences',
			'label_singular'               => 'Audience',
			'menu_name'                    => 'Audiences',
			'public'                       => 0,
			'publicly_queryable'           => 0,
			'show_ui'                      => 1,
			'show_in_menu'                 => 0, // Listed under AGM Components by includes/admin-menu.php.
			'show_in_nav_menus'            => 0,
			'show_admin_column'            => 1,
			'hierarchical'                 => 1, // For tick boxes on the record. The list is flat: parents are ignored (includes/audiences.php).
			'rewrite'                      => 0,
			'rest_enable'                  => 1,
			'label_slug_field_description' => 'Used in audience="..." on pages. Changing it breaks pages that name this audience.',
			'groups'                       => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Audience details',
					'fields' => array(
						agm_schema_number( 'sort_order', 'Sort order', array(
							'default_value' => 0,
							'description'   => 'Lowest first: the order of the filter buttons. Ties are ordered by name. Empty counts as 0.',
						) ),
					),
				),
			),
		),

		agm_pod_name( 'asset_role' ) => array(
			'type'               => 'taxonomy',
			'label'              => 'Asset roles',
			'label_singular'     => 'Asset role',
			'menu_name'          => 'Asset roles',
			'public'             => 0,
			'publicly_queryable' => 0,
			'show_ui'            => 1,
			'show_in_menu'       => 1,
			'show_in_nav_menus'  => 0,
			'show_admin_column'  => 1,
			'hierarchical'       => 0,
			'rewrite'            => 0,
			'rest_enable'        => 1,
			'groups'             => array(
				array(
					'name'   => 'more_fields',
					'label'  => 'Role details',
					'fields' => array(
						agm_schema_number( 'recommended_width', 'Recommended width (px)' ),
						agm_schema_number( 'recommended_height', 'Recommended height (px)' ),
						agm_schema_text( 'aspect_ratio', 'Aspect ratio', false, array( 'text_max_length' => 10, 'description' => 'Width:height, for example 16:9.' ) ),
						agm_schema_number( 'max_file_kb', 'Largest file size (KB)' ),
						agm_schema_choice_multi( 'slots', 'Slots', agm_asset_slots(), false, array( 'description' => 'The image pickers that offer images with this role.' ) ),
						agm_schema_text( 'image_size', 'Image size', false, array( 'text_max_length' => 64, 'description' => 'Optional: the generated size components use for images with this role, for example agm-card. Leave empty for the slot\'s own size.' ) ),
					),
				),
			),
		),

		'agm_settings'              => array(
			'type'          => 'settings',
			'storage'       => 'option',
			'label'         => 'AGM Settings',
			'menu_name'     => 'AGM Settings',
			'menu_location' => 'settings',
			'ui_style'      => 'settings',
			'public'        => 1,
			'show_ui'       => 1,
			'groups'        => array_merge( array(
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
				array(
					'name'            => 'agm_pages_sermons',
					'label'           => 'Pages and sermons',
					'add_to_existing' => true, // Added by the plugin with issues 5 and 6; not in the database pod.
					'fields'          => array_merge( $back_links, array(
						agm_schema_text( 'sermons_playlist_id', 'YouTube playlist ID', false, array(
							'description' => 'The sermon import reads this playlist. Empty: the channel\'s automatic Live streams playlist (UULVcRnaPIADgVci0g9MGB98PA).',
						) ),
						agm_schema_boolean( 'sermons_auto_import', 'Check the playlist automatically', 0, array(
							'description' => 'Create a sermon for each new video in the playlist, and pick up later edits on YouTube. Off: nothing is read from YouTube except when someone clicks Check now on the Sermon import page.',
						) ),
						agm_schema_choice( 'sermons_check_frequency', 'How often to check', array(
							'twicedaily' => 'Twice a day',
							'daily'      => 'Once a day',
						), false, array(
							'default_value'         => 'twicedaily',
							'pick_show_select_text' => 0,
							'description'           => 'WordPress checks when someone visits the site, so a check can be late on a quiet day.',
						) ),
						agm_schema_choice( 'sermons_import_status', 'Status of imported sermons', array(
							'draft'   => 'Draft (review first)',
							'publish' => 'Published',
						), false, array(
							'default_value'         => 'draft',
							'pick_show_select_text' => 0,
						) ),
					) ),
				),
			), $placeholders ? array(
				array(
					'name'            => 'agm_placeholders',
					'label'           => 'Placeholders',
					'add_to_existing' => true, // Reaches a settings pod kept in the database too.
					'fields'          => $placeholders,
				),
			) : array() ),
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
