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

	vc_map( array(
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
				'type'       => 'dropdown',
				'heading'    => 'Style',
				'param_name' => 'variant',
				'value'      => array(
					'Inline link'      => 'inline',
					'Button: primary'  => 'button-primary',
					'Button: secondary' => 'button-secondary',
					'Button: outline'  => 'button-outline',
				),
			),
			array(
				'type'        => 'textfield',
				'heading'     => 'Label override',
				'param_name'  => 'label',
				'description' => 'Leave empty to use the link\'s default label.',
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
				'description' => 'Pop-up only works for Church Center links. On phones it opens a new window instead.',
			),
			agm_vc_icon_param(),
		),
	) );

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
