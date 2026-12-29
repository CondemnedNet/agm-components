<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the components as WPBakery elements (Add Element > AGM Components),
 * with dropdowns of published records so editors never type shortcode syntax.
 */
add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}

	$category = 'AGM Components';

	// Lean (lazy) mapping: the page and post list is only queried when an editor opens WPBakery,
	// not on every front-end request.
	vc_lean_map( 'agm_link', function () use ( $category ) {
		return array(
			'name'        => 'AGM Link',
			'base'        => 'agm_link',
			'category'    => $category,
			'description' => 'Giving, livestream and other shared links',
			'params'      => array(
				array(
					'type'        => 'dropdown',
					'heading'     => 'Link',
					'param_name'  => 'key',
					'value'       => agm_vc_options( 'link' ),
					'admin_label' => true,
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Emphasis',
					'param_name'  => 'emphasis',
					'value'       => array(
						'Default (text link, or the old style if one is set)' => '',
						'Primary: filled button, the main action' => 'primary',
						'Secondary: outline button'               => 'secondary',
						'Tertiary: text link'                     => 'tertiary',
					),
					'description' => 'See Emphasis in the README. Old links with a style keep it until you choose an emphasis.',
				),
				array(
					'type'       => 'dropdown',
					'heading'    => 'Size',
					'param_name' => 'size',
					'value'       => array( 'Default' => '', 'Small' => 'sm' ),
					// No dependency on Emphasis: an older link has a variant and an empty emphasis, and a hidden
					// field must not lose its size="sm" when the element is saved.
					'description' => 'Buttons only (primary and secondary).',
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Or a page or post',
					'param_name'  => 'page',
					'value'       => agm_vc_page_options(),
					'description' => 'Used when Link is empty. Pages A to Z, then posts, newest first. Stays correct if the page\'s address changes.',
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Label override',
					'param_name'  => 'label',
					'description' => 'Leave empty to use the link\'s (or the page\'s) default label.',
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Opens in',
					'param_name'  => 'open',
					'value'       => array(
						'Same tab'                  => 'same',
						'New tab'                   => 'new-tab',
						'Church Center pop-up'      => 'modal',
					),
					'description' => 'Pop-up only works for Church Center links. On phones it opens a new window instead. Ignored for email, phone and text links.',
				),
				agm_vc_icon_param(),
			),
		);
	} );

	vc_map( array(
		'name'        => 'AGM Address',
		'base'        => 'agm_address',
		'category'    => $category,
		'description' => 'An address from AGM Locations',
		'params'      => array(
			array(
				'type'        => 'dropdown',
				'heading'     => 'Location',
				'param_name'  => 'location',
				'value'       => agm_vc_options( 'location' ),
				'admin_label' => true,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Format',
				'param_name' => 'format',
				'value'      => array(
					'Inline (one line)'                   => 'inline',
					'Short (street | city, state zip)'    => 'short',
					'Stacked'                             => 'stacked',
					'Full (with directions and details)' => 'full',
				),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Directions link',
				'param_name' => 'directions',
				'value'      => array( 'No' => 'no', 'Yes' => 'yes' ),
				'dependency' => array( 'element' => 'format', 'value' => array( 'inline', 'short', 'stacked' ) ),
			),
			array(
				'type'        => 'textfield',
				'heading'     => 'Separator',
				'param_name'  => 'separator',
				'value'       => '|',
				'description' => 'Text between the fields in the Short format. Up to 3 characters.',
				'dependency'  => array( 'element' => 'format', 'value' => array( 'short' ) ),
			),
			agm_vc_icon_param(),
		),
	) );

	vc_map( array(
		'name'        => 'AGM Gathering',
		'base'        => 'agm_gathering',
		'category'    => $category,
		'description' => 'Service and meeting times',
		'params'      => array(
			array(
				'type'        => 'dropdown',
				'heading'     => 'Gathering',
				'param_name'  => 'key',
				'value'       => agm_vc_options( 'gathering' ),
				'admin_label' => true,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Format',
				'param_name' => 'format',
				'value'      => array(
					'Compact (name and time)'          => 'compact',
					'Card (with location and link)'   => 'card',
					'Short (day and time only)'       => 'short',
				),
			),
			agm_vc_icon_param(),
		),
	) );

	vc_map( array(
		'name'        => 'AGM Contact',
		'base'        => 'agm_contact',
		'category'    => $category,
		'description' => 'Phone, fax, email or mailing address from AGM Settings',
		'params'      => array(
			array(
				'type'        => 'dropdown',
				'heading'     => 'Item',
				'param_name'  => 'item',
				'value'       => array(
					'(choose one)'    => '',
					'Main phone'      => 'phone',
					'Fax'             => 'fax',
					'Public email'    => 'email',
					'Mailing address' => 'mailing-address',
					'Legal name'      => 'legal-name',
				),
				'admin_label' => true,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Format',
				'param_name' => 'format',
				'value'      => array( 'Inline (one line)' => 'inline', 'Stacked' => 'stacked' ),
				'dependency' => array( 'element' => 'item', 'value' => array( 'mailing-address' ) ),
			),
			array(
				'type'        => 'textfield',
				'heading'     => 'Label before value',
				'param_name'  => 'label',
				'description' => 'Optional, e.g. "Fax: ". Leave empty for none.',
			),
			agm_vc_icon_param(),
		),
	) );

	vc_map( array(
		'name'        => 'AGM Social',
		'base'        => 'agm_social',
		'category'    => $category,
		'description' => 'Social profile links from AGM Links (or Theme Options)',
		'params'      => array(
			array(
				'type'        => 'textfield',
				'heading'     => 'Networks',
				'param_name'  => 'networks',
				'description' => 'Optional, comma-separated, sets the order, e.g. facebook,instagram,youtube. Leave empty for every network with a URL (AGM Links, or Theme Options).',
				'admin_label' => true,
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Display',
				'param_name' => 'display',
				'value'      => array( 'Icons' => 'icons', 'Text' => 'text', 'Icons and text' => 'both' ),
			),
			array(
				'type'       => 'dropdown',
				'heading'    => 'Opens in',
				'param_name' => 'open',
				'value'      => array( 'Same tab' => 'same', 'New tab' => 'new-tab' ),
			),
		),
	) );

	/*
	 * AGM Group: a container for the other AGM elements, saved as [agm_group]...[/agm_group].
	 * Groups already typed inside a Text Block stay text and render as before.
	 */
	agm_vc_group_class();
	vc_map( array(
		'name'                    => 'AGM Group',
		'base'                    => 'agm_group',
		'category'                => $category,
		'description'             => 'Several AGM components kept together, each on its own line',
		'as_parent'               => array( 'only' => 'agm_link,agm_address,agm_gathering,agm_contact,agm_social' ),
		'content_element'         => true,
		'is_container'            => true,
		'show_settings_on_create' => false,
		'controls'                => array( 'move', 'add', 'clone', 'delete' ), // No settings, so no Edit.
		'js_view'                 => 'VcColumnView',
		'params'                  => array(),
	) );
} );

/**
 * WPBakery looks up a class named after the shortcode to treat an element as a container.
 */
function agm_vc_group_class() {
	if ( class_exists( 'WPBakeryShortCodesContainer' ) && ! class_exists( 'WPBakeryShortCode_Agm_Group' ) ) {
		class WPBakeryShortCode_Agm_Group extends WPBakeryShortCodesContainer {
			/**
			 * Name the group in the backend editor. WPBakery shows only an icon for containers.
			 */
			protected function outputTitle( $title ) {
				return '<h4 class="wpb_element_title agm-vc-group__title">' . esc_html( $title ) . '</h4>';
			}
		}
	}
}

/**
 * Shared "Icon" dropdown for every element.
 */
function agm_vc_icon_param() {
	return array(
		'type'        => 'dropdown',
		'heading'     => 'Icon',
		'param_name'  => 'icon',
		'value'       => agm_icon_choices(),
		'description' => 'Optional. Decorative only: the text must make sense without it.',
	);
}

/**
 * Dropdown values: "Record title" => slug, published records only.
 */
function agm_vc_options( $kind ) {
	$options = array( '(choose one)' => '' );
	$posts   = get_posts( array(
		'post_type'   => agm_pod_name( $kind ),
		'post_status' => 'publish',
		'numberposts' => 200,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	foreach ( $posts as $post ) {
		$options[ $post->post_title . ' (' . $post->post_name . ')' ] = $post->post_name;
	}
	return $options;
}

/**
 * Dropdown values for "Or a page or post": "Title" => post ID, same list and order as the editor pickers.
 */
function agm_vc_page_options() {
	$options = array( '(none)' => '' );
	foreach ( agm_picker_page_choices() as $choice ) {
		$options[ $choice['label'] ] = (string) $choice['id'];
	}
	return $options;
}

/**
 * AGM Cards: a container for AGM Card elements, saved as [agm_cards]...[/agm_cards].
 * AGM Card (the child) offers a page or post dropdown, so both are mapped lazily with vc_lean_map():
 * the page list is only queried when an editor opens WPBakery.
 */
add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_lean_map' ) ) {
		return;
	}
	agm_vc_cards_classes();

	vc_lean_map( 'agm_cards', function () {
		return array(
			'name'                    => 'AGM Cards',
			'base'                    => 'agm_cards',
			'category'                => 'AGM Components',
			'description'             => 'A grid of equal-height cards',
			'as_parent'               => array( 'only' => 'agm_card' ),
			'content_element'         => true,
			'is_container'            => true,
			'show_settings_on_create' => false,
			'js_view'                 => 'VcColumnView',
			'params'                  => array(
				array(
					'type'        => 'dropdown',
					'heading'     => 'Source',
					'param_name'  => 'source',
					'value'       => agm_vc_record_sources(),
					'description' => 'With a source, the cards come from the records and any AGM Card elements inside are ignored.',
					'admin_label' => true,
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Layout',
					'param_name'  => 'layout',
					'value'       => array( 'Grid' => '', 'Timeline' => 'timeline' ),
					'description' => 'Timeline: the cards sit along a line, in the order they are entered, with the photo pinned behind each card. Style and Card size are not used. Put it in a full-width column. If your theme offers an entrance animation (CSS Animation) for the row or column, leave it at None: it stops the photo from staying in place.',
					'dependency'  => array( 'element' => 'source', 'is_empty' => true ),
					'admin_label' => true,
				),
				array(
					'type'       => 'dropdown',
					'heading'    => 'Show',
					'param_name' => 'type',
					'value'      => array( 'Ministries and serving teams' => '', 'Ministries only' => 'ministry', 'Serving teams only' => 'team' ),
					'dependency' => array( 'element' => 'source', 'value' => array( 'ministries' ) ),
				),
				array(
					'type'        => 'checkbox',
					'heading'     => 'Audience',
					'param_name'  => 'audience',
					'value'       => agm_vc_audience_options(),
					'description' => 'Tick to show only records for those audiences. Leave all unticked for every record. Audiences are managed under AGM Components > Audiences.',
					'dependency'  => array( 'element' => 'source', 'value' => agm_vc_generic_sources( 'audience' ) ),
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Filter buttons',
					'param_name'  => 'filter',
					'value'       => array( 'None' => '', 'By category' => 'category', 'By audience' => 'audience', 'By group' => 'group' ),
					'description' => 'Buttons above the cards that show one value at a time. Category works for types with categories, audience for types with audiences, group for people. They only appear when JavaScript runs.',
					'dependency'  => array( 'element' => 'source', 'value' => agm_vc_generic_sources() ),
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Categories',
					'param_name'  => 'category',
					'description' => 'Category slugs separated by commas. A parent includes all its children. Leave empty for all.',
					'dependency'  => array( 'element' => 'source', 'value' => agm_vc_generic_sources( true ) ),
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Button label',
					'param_name'  => 'button',
					'description' => 'Default: Learn More. Not shown when the whole card is the link.',
					'dependency'  => array( 'element' => 'source', 'value' => agm_vc_generic_sources() ),
				),
				array(
					'type'        => 'checkbox',
					'heading'     => 'Group',
					'param_name'  => 'group',
					'value'       => array( 'Pastors' => 'pastor', 'Staff' => 'staff', 'Leaders' => 'leader', 'Members' => 'member' ),
					'description' => 'Tick to show only people in those groups. Leave all unticked for everyone set to show on the website.',
					'dependency'  => array( 'element' => 'source', 'value' => array( 'people' ) ),
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Series',
					'param_name'  => 'series',
					'value'       => agm_vc_series_options(),
					'description' => 'Optional: only the sermons of one series.',
					'dependency'  => array( 'element' => 'source', 'value' => array( 'sermons' ) ),
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Most cards to show',
					'param_name'  => 'limit',
					'description' => 'A number, e.g. 6. Leave empty to show them all.',
					'dependency'  => array( 'element' => 'source', 'value' => array_merge( agm_vc_generic_sources(), array( 'sermons', 'series' ) ) ),
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Skip the first',
					'param_name'  => 'skip',
					'description' => 'A number. Leaves out that many cards from the start, for example 1 when the newest record is already shown above the grid.',
					'dependency'  => array( 'element' => 'source', 'not_empty' => true ),
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Show More',
					'param_name'  => 'show_more',
					'description' => 'A number, e.g. 6. Shows that many cards and a Show More button for the next ones. Leave empty to show them all at once.',
					'dependency'  => array( 'element' => 'source', 'not_empty' => true ),
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Text pictures',
					'param_name'  => 'text_picture',
					'value'       => array( 'No' => '', 'Yes' => 'yes' ),
					'description' => 'For cards with no featured image: a picture made from text (sermons: the scripture; series: the name; other records: the subtitle). It replaces a video thumbnail.',
					'dependency'  => array( 'element' => 'source', 'not_empty' => true ),
				),
				array(
					'type'        => 'attach_image',
					'heading'     => 'Text picture background',
					'param_name'  => 'text_picture_image',
					'description' => 'Optional. Darkened so the text stays readable. Without one the background is navy.',
					'dependency'  => array( 'element' => 'text_picture', 'value' => array( 'yes' ) ),
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Style',
					'param_name'  => 'style',
					'value'       => array(
						'Default (bordered; media for ministries, people, sermons and series)' => '',
						'Bordered'                                                            => 'bordered',
						'Media (picture on top, no border; use on a light band)'              => 'media',
					),
				),
				array(
					'type'       => 'dropdown',
					'heading'    => 'Card size',
					'param_name' => 'size',
					'value'      => array(
						'Default (narrow; wide for ministries)' => '',
						'Narrow'                                => 'default',
						'Wide (directory pages)'                => 'wide',
					),
				),
				array(
					'type'       => 'dropdown',
					'heading'    => 'Rounded corners',
					'param_name' => 'rounded',
					'value'      => array( 'Yes' => 'yes', 'No' => 'no' ),
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Button emphasis',
					'param_name'  => 'button_emphasis',
					'value'       => array(
						'Default (secondary: outline; tertiary in a timeline)' => '',
						'Primary: filled'              => 'primary',
						'Secondary: outline'           => 'secondary',
						'Tertiary: text link'          => 'tertiary',
					),
					'description' => 'For the cards\' buttons. A card can override it.',
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Card link',
					'param_name'  => 'card_link',
					'value'       => agm_vc_card_link_options(),
					'description' => 'Button: a button at the bottom of each card. Whole card: no button; the title is the link and a click anywhere on the card opens it. ' . agm_vc_card_link_default() . ' A button label is not shown with Whole card.',
				),
				array(
					'type'       => 'textfield',
					'heading'    => 'Extra class name',
					'param_name' => 'class',
				),
			),
		);
	} );

	vc_lean_map( 'agm_card', function () {
		return array(
			'name'        => 'AGM Card',
			'base'        => 'agm_card',
			'category'    => 'AGM Components',
			'description' => 'One card: title, picture, text and a button',
			'as_child'    => array( 'only' => 'agm_cards' ),
			'params'      => array(
				array(
					'type'        => 'textfield',
					'heading'     => 'Title',
					'param_name'  => 'title',
					'admin_label' => true,
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Accessible name for the title',
					'param_name'  => 'label',
					'description' => 'Optional. Read by screen readers instead of the title, e.g. "Grace Multiplies" for the title "…Multiplies".',
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Marker',
					'param_name'  => 'marker',
					'description' => 'Optional short text above the card, for example years. Only shown in the Timeline layout.',
					'admin_label' => true,
				),
				array(
					'type'       => 'attach_image',
					'heading'    => 'Image',
					'param_name' => 'image',
				),
				array(
					'type'       => 'dropdown',
					'heading'    => 'Image style',
					'param_name' => 'image_style',
					'value'      => array( 'Icon (small, framed)' => 'icon', 'Photo (16:9)' => 'photo', 'Square (1:1)' => 'square' ),
					'description' => 'Not used in the Timeline layout.',
					'dependency' => array( 'element' => 'image', 'not_empty' => true ),
				),
				array(
					'type'       => 'textfield',
					'heading'    => 'Subtitle',
					'param_name' => 'subtitle',
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Link',
					'param_name'  => 'link',
					'description' => 'An internal path such as /history/ or the key of an AGM link. Leave empty when you choose a page below.',
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Or a page or post',
					'param_name'  => 'page',
					'value'       => agm_vc_page_options(),
					'description' => 'Stays correct if the page\'s address changes. Wins over Link.',
				),
				array(
					'type'        => 'textfield',
					'heading'     => 'Button label',
					'param_name'  => 'button',
					'description' => 'Optional. Without a button the title becomes the link. Not shown when Card link on AGM Cards is Whole card.',
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Button emphasis',
					'param_name'  => 'button_emphasis',
					'value'       => array(
						'Default (from the grid)' => '',
						'Primary: filled'         => 'primary',
						'Secondary: outline'      => 'secondary',
						'Tertiary: text link'     => 'tertiary',
					),
					'description' => 'Overrides the grid\'s button emphasis for this card.',
					'dependency'  => array( 'element' => 'button', 'not_empty' => true ),
				),
				array(
					'type'        => 'textarea',
					'heading'     => 'Text',
					'param_name'  => 'content',
					'description' => 'One short line of plain text.',
				),
			),
		);
	} );
} );

/**
 * WPBakery looks up a class named after the shortcode to treat an element as a container (AGM Cards)
 * or as a child element (AGM Card).
 */
function agm_vc_cards_classes() {
	if ( class_exists( 'WPBakeryShortCodesContainer' ) && ! class_exists( 'WPBakeryShortCode_Agm_Cards' ) ) {
		class WPBakeryShortCode_Agm_Cards extends WPBakeryShortCodesContainer {
		}
	}
	if ( class_exists( 'WPBakeryShortCode' ) && ! class_exists( 'WPBakeryShortCode_Agm_Card' ) ) {
		class WPBakeryShortCode_Agm_Card extends WPBakeryShortCode {
		}
	}
}

/**
 * Ministry, person, sermon and previous / next elements. They list records or terms, so they are
 * mapped lazily with vc_lean_map(): the lists are only queried when an editor opens WPBakery.
 */
add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_lean_map' ) ) {
		return;
	}
	$category = 'AGM Components';

	vc_lean_map( 'agm_ministry', function () use ( $category ) {
		return array(
			'name'        => 'AGM Ministry',
			'base'        => 'agm_ministry',
			'category'    => $category,
			'description' => 'One ministry or serving team as a card',
			'params'      => array_merge(
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => 'Ministry or team',
						'param_name'  => 'key',
						'value'       => agm_vc_options( 'ministry' ),
						'admin_label' => true,
					),
				),
				agm_vc_card_look_params( true )
			),
		);
	} );

	vc_lean_map( 'agm_person', function () use ( $category ) {
		return array(
			'name'        => 'AGM Person',
			'base'        => 'agm_person',
			'category'    => $category,
			'description' => 'One person as a card',
			'params'      => array_merge(
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => 'Person',
						'param_name'  => 'key',
						'value'       => agm_vc_person_options(),
						'description' => 'Only people set to show on the website are listed.',
						'admin_label' => true,
					),
				),
				agm_vc_card_look_params( false )
			),
		);
	} );

	vc_lean_map( 'agm_sermon', function () use ( $category ) {
		return array(
			'name'        => 'AGM Sermon',
			'base'        => 'agm_sermon',
			'category'    => $category,
			'description' => 'A sermon with its video player',
			'params'      => array(
				array(
					'type'        => 'dropdown',
					'heading'     => 'Newest sermon',
					'param_name'  => 'latest',
					'value'       => array( 'No, I will choose one' => '', 'Yes, always show the newest' => 'yes' ),
					'admin_label' => true,
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Sermon',
					'param_name'  => 'key',
					'value'       => agm_vc_sermon_options(),
					'description' => 'Newest first. Published sermons only.',
					'dependency'  => array( 'element' => 'latest', 'is_empty' => true ),
					'admin_label' => true,
				),
				array(
					'type'        => 'dropdown',
					'heading'     => 'Only from the series',
					'param_name'  => 'series',
					'value'       => agm_vc_series_options(),
					'description' => 'Optional: the newest sermon of one series.',
					'dependency'  => array( 'element' => 'latest', 'value' => array( 'yes' ) ),
				),
				array(
					'type'       => 'textfield',
					'heading'    => 'Extra class name',
					'param_name' => 'class',
				),
			),
		);
	} );

	vc_lean_map( 'agm_nav', function () use ( $category ) {
		return array(
			'name'                    => 'AGM Previous / Next',
			'base'                    => 'agm_nav',
			'category'                => $category,
			'description'             => 'Previous, back and next links of a ministry, team, person or sermon page',
			'show_settings_on_create' => false,
			'params'                  => array(),
		);
	} );
} );

/**
 * Style, size, rounded and class parameters for AGM Ministry and AGM Person. The first choice is empty, so the
 * shortcode's own default applies (media style; wide cards for ministries).
 */
function agm_vc_card_look_params( $wide_default ) {
	return array(
		array(
			'type'       => 'dropdown',
			'heading'    => 'Style',
			'param_name' => 'style',
			'value'      => array(
				'Default (media: picture on top, no border; use on a light band)' => '',
				'Bordered'                                                       => 'bordered',
			),
		),
		array(
			'type'       => 'dropdown',
			'heading'    => 'Card size',
			'param_name' => 'size',
			'value'      => array(
				( $wide_default ? 'Default (wide)' : 'Default (narrow)' ) => '',
				'Narrow'                                                  => 'default',
				'Wide (directory pages)'                                  => 'wide',
			),
		),
		array(
			'type'       => 'dropdown',
			'heading'    => 'Rounded corners',
			'param_name' => 'rounded',
			'value'      => array( 'Yes' => 'yes', 'No' => 'no' ),
		),
		array(
			'type'        => 'dropdown',
			'heading'     => 'Card link',
			'param_name'  => 'card_link',
			'value'       => agm_vc_card_link_options(),
			'description' => 'Whole card: no button; a click anywhere on the card opens it. ' . agm_vc_card_link_default(),
		),
		array(
			'type'       => 'textfield',
			'heading'    => 'Extra class name',
			'param_name' => 'class',
		),
	);
}

/**
 * Dropdown values of the Card link parameter.
 */
function agm_vc_card_link_options() {
	return array( 'Default for this type' => '', 'Button' => 'button', 'Whole card' => 'card' );
}

/**
 * What "Default for this type" means, naming the types that link with the whole card (from the registry).
 */
function agm_vc_card_link_default() {
	$names = array();
	foreach ( agm_record_types() as $type ) {
		if ( $type['generic'] && 'card' === $type['card']['link'] ) {
			$names[] = strtolower( $type['label'] );
		}
	}
	if ( ! $names ) {
		return 'Default: button.';
	}
	$last = array_pop( $names );
	$list = $names ? implode( ', ', $names ) . ' and ' . $last : $last;
	return 'Default: whole card for ' . $list . ', button for everything else.';
}

/**
 * Dropdown values for AGM Person: "Name (slug)" => slug, published people who are set to show on the website.
 */
function agm_vc_person_options() {
	$options = array( '(choose one)' => '' );
	foreach ( agm_records_query( agm_pod_name( 'person' ) ) as $id ) {
		if ( agm_person_visible( $id ) ) {
			$post = get_post( $id );
			$options[ $post->post_title . ' (' . $post->post_name . ')' ] = $post->post_name;
		}
	}
	return $options;
}

/**
 * Dropdown values for AGM Sermon: "Title (slug)" => slug, newest first, 200 at most.
 */
function agm_vc_sermon_options() {
	$options = array( '(choose one)' => '' );
	foreach ( agm_sermon_ids( array( 'limit' => 200 ) ) as $id ) {
		$post = get_post( $id );
		$options[ $post->post_title . ' (' . $post->post_name . ')' ] = $post->post_name;
	}
	return $options;
}

/**
 * Source names of the registered record types that use the shared cards (includes/records.php).
 * $uses: only the types with this registry key (true: 'category').
 */
function agm_vc_generic_sources( $uses = '' ) {
	$key = true === $uses ? 'category' : (string) $uses;
	$out = array();
	foreach ( agm_record_types() as $type ) {
		if ( $type['generic'] && ( '' === $key || ! empty( $type[ $key ] ) ) ) {
			$out[] = $type['source'];
		}
	}
	return $out;
}

/**
 * Audience tick boxes of AGM Cards: name => slug, in list order. A repeated name also shows its slug.
 */
function agm_vc_audience_options() {
	$options = array();
	foreach ( agm_audience_choices() as $slug => $name ) {
		$options[ isset( $options[ $name ] ) ? $name . ' (' . $slug . ')' : $name ] = $slug;
	}
	return $options;
}

/**
 * Source dropdown of AGM Cards: label => source.
 */
function agm_vc_record_sources() {
	$out = array( 'None (add AGM Card elements)' => '' );
	foreach ( agm_record_types() as $type ) {
		if ( $type['generic'] ) {
			$out[ 'ministries' === $type['source'] ? 'Ministries and serving teams' : $type['label'] ] = $type['source'];
		}
	}
	$out['Sermons']       = 'sermons';
	$out['Sermon series'] = 'series';
	return $out;
}

/**
 * Dropdown values for a sermon series: "Name" => slug.
 */
function agm_vc_series_options() {
	$options = array( '(any series)' => '' );
	$terms   = get_terms( array(
		'taxonomy'   => agm_pod_name( 'series' ),
		'hide_empty' => false,
		'number'     => 200,
		'orderby'    => 'name',
	) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$options[ $term->name ] = $term->slug;
		}
	}
	return $options;
}

/**
 * AGM Hero (#14): a band with an image or video background. The video params use a small custom
 * param type, "agm_media", that opens the media library limited to one video type and stores the
 * attachment ID (so the video stays self-hosted and visible in Where Used).
 */
add_action( 'vc_before_init', function () {
	if ( function_exists( 'vc_add_shortcode_param' ) ) {
		vc_add_shortcode_param( 'agm_media', 'agm_vc_media_param', AGM_COMPONENTS_URL . 'assets/agm-vc-media.js' );
	}
	if ( ! function_exists( 'vc_lean_map' ) ) {
		return;
	}

	vc_lean_map( 'agm_hero', function () {
		$params = array(
			array(
				'type'        => 'attach_image',
				'heading'     => 'Background image (poster)',
				'param_name'  => 'image',
				'description' => 'Required. 1920 x 720. Shown until the video plays, and instead of it on phones and tablets unless video is turned on for them.',
			),
			array(
				'type'        => 'agm_media',
				'heading'     => 'Background video (MP4)',
				'param_name'  => 'video',
				'library'     => 'video/mp4',
				'description' => 'Optional. Silent loop, 10 to 20 s, under 5 MB.',
			),
			array(
				'type'       => 'agm_media',
				'heading'    => 'Second video file (WebM, optional)',
				'param_name' => 'video_webm',
				'library'    => 'video/webm',
				'dependency' => array( 'element' => 'video', 'not_empty' => true ),
			),
			array(
				'type'        => 'textfield',
				'heading'     => 'Heading',
				'param_name'  => 'heading',
				'admin_label' => true,
			),
			array(
				'type'        => 'dropdown',
				'heading'     => 'Heading level',
				'param_name'  => 'heading_level',
				'value'       => array(
					'Automatic (h1 when the page title is hidden, otherwise h2)' => 'auto',
					'h1' => 'h1',
					'h2' => 'h2',
					'h3' => 'h3',
				),
				'description' => 'Choose by the page outline, never by size.',
			),
			array(
				'type'        => 'textarea',
				'heading'     => 'Intro',
				'param_name'  => 'content',
				'description' => 'Two sentences at most.',
			),
		);
		foreach ( array( 1, 2 ) as $n ) {
			$p        = 'button' . $n . '_';
			$params[] = array(
				'type'        => 'dropdown',
				'heading'     => 'Button ' . $n . ': page or post',
				'param_name'  => $p . 'page',
				'value'       => agm_vc_page_options(),
				'group'       => 'Buttons',
			);
			$params[] = array(
				'type'        => 'textfield',
				'heading'     => 'Button ' . $n . ': or a link',
				'param_name'  => $p . 'link',
				'description' => 'An internal path such as /visit/, or the key of an AGM link. Used when no page is chosen.',
				'group'       => 'Buttons',
			);
			$params[] = array(
				'type'        => 'textfield',
				'heading'     => 'Button ' . $n . ': label',
				'param_name'  => $p . 'label',
				'description' => 'Leave empty to use the page\'s or link\'s own label.',
				'group'       => 'Buttons',
			);
			$params[] = array(
				'type'       => 'dropdown',
				'heading'    => 'Button ' . $n . ': emphasis',
				'param_name' => $p . 'emphasis',
				'value'      => array(
					( 1 === $n ? 'Default (primary)' : 'Default (secondary)' ) => '',
					'Primary: filled button'     => 'primary',
					'Secondary: outline button'  => 'secondary',
					'Tertiary: text link'        => 'tertiary',
				),
				'group'      => 'Buttons',
			);
			$params[] = array(
				'type'       => 'dropdown',
				'heading'    => 'Button ' . $n . ': opens in',
				'param_name' => $p . 'open',
				'value'      => array(
					'Same tab'             => 'same',
					'New tab'              => 'new-tab',
					'Church Center pop-up' => 'modal',
				),
				'group'      => 'Buttons',
			);
		}
		$params[] = array(
			'type'        => 'dropdown',
			'heading'     => 'Overlay',
			'param_name'  => 'overlay',
			'value'       => array(
				'70% (default)'          => '',
				'60% (dark media only)'  => '60',
				'80%'                    => '80',
				'90%'                    => '90',
			),
			'description' => 'The dark layer over the picture that keeps the white text readable. Check the brightest frame of a video.',
			'group'       => 'Look',
		);
		$params[] = array(
			'type'       => 'dropdown',
			'heading'    => 'Height',
			'param_name' => 'height',
			'value'      => array(
				'Default (medium, about 470px on desktop)' => '',
				'Small' => 'sm',
				'Large' => 'lg',
			),
			'group'      => 'Look',
		);
		$params[] = array(
			'type'        => 'dropdown',
			'heading'     => 'Focal point',
			'param_name'  => 'focus',
			'value'       => array(
				'Center (default)' => '',
				'Top'          => 'top',
				'Bottom'       => 'bottom',
				'Left'         => 'left',
				'Right'        => 'right',
				'Top left'     => 'top-left',
				'Top right'    => 'top-right',
				'Bottom left'  => 'bottom-left',
				'Bottom right' => 'bottom-right',
			),
			'description' => 'The part of the picture that stays in view when it is cropped.',
			'group'       => 'Look',
		);
		$params[] = array(
			'type'        => 'dropdown',
			'heading'     => 'Video on phones and tablets',
			'param_name'  => 'devices',
			'value'       => array(
				'Poster only on phones and tablets (default)' => '',
				'Play video on phones and tablets'            => 'yes',
			),
			'description' => 'Playing video on a phone uses mobile data. Keep the file under 5 MB if you turn it on.',
			'group'       => 'Look',
		);
		$params[] = array(
			'type'        => 'textfield',
			'heading'     => 'Extra CSS class',
			'param_name'  => 'class',
			'group'       => 'Look',
		);

		return array(
			'name'        => 'AGM Hero',
			'base'        => 'agm_hero',
			'category'    => 'AGM Components',
			'description' => 'Full-width band with a background image or video, a heading and buttons',
			'params'      => $params,
		);
	} );
} );

/**
 * Markup of the "agm_media" param: a file name, Choose and Remove buttons and a hidden field holding the attachment ID.
 */
function agm_vc_media_param( $settings, $value ) {
	$id   = absint( $value );
	$name = 'None';
	if ( $id ) {
		$file = get_attached_file( $id );
		if ( $file ) {
			$name = basename( $file );
		}
	}
	$param = isset( $settings['param_name'] ) ? $settings['param_name'] : '';
	$type  = isset( $settings['type'] ) ? $settings['type'] : 'agm_media';
	return '<div class="agm-vc-media" data-library="' . esc_attr( isset( $settings['library'] ) ? $settings['library'] : 'video' ) . '">'
		. '<input type="hidden" name="' . esc_attr( $param ) . '" class="wpb_vc_param_value ' . esc_attr( $param . ' ' . $type ) . '" value="' . ( $id ? esc_attr( (string) $id ) : '' ) . '" />'
		. '<span class="agm-vc-media__name">' . esc_html( $name ) . '</span> '
		. '<button type="button" class="button agm-vc-media__choose">Choose</button> '
		. '<button type="button" class="button-link agm-vc-media__clear">Remove</button>'
		. '</div>';
}

/**
 * The media library script is needed on post edit screens (WPBakery backend editor) and in the front-end editor.
 */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
		wp_enqueue_media();
	}
} );
add_action( 'vc_frontend_editor_enqueue_js_css', 'wp_enqueue_media' );
