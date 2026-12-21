<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode pickers for editors.
 *
 * Classic editor: an "AGM Component" button beside Add Media opens a dialog that builds the
 * shortcode and inserts it at the cursor (Visual and Text tabs).
 * Block-based widgets: an "AGM Component" block with the same choices and a live preview.
 *
 * Both use assets/agm-picker-core.js, which holds the option lists and builds the shortcode,
 * so they always produce the same shortcodes. Record dropdowns list published records only.
 */

/**
 * Published records of one kind for the dropdowns: [ { value: slug, label: title } ].
 */
function agm_picker_records( $kind ) {
	$out   = array();
	$posts = get_posts( array(
		'post_type'   => agm_pod_name( $kind ),
		'post_status' => 'publish',
		'numberposts' => 200,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	foreach ( $posts as $post ) {
		$out[] = array(
			'value' => $post->post_name,
			'label' => $post->post_title,
		);
	}
	return $out;
}

/**
 * Published pages (A-Z) then published posts (newest first), 200 each, for the Link dropdowns.
 * The AGM Component Library page is left out. Returns [ [ 'id' => int, 'label' => string ] ]:
 * the label is the title, plus " (slug)" when another entry has the same title.
 * Used by the pickers and by the WPBakery AGM Link element, so they always agree.
 */
function agm_picker_page_choices() {
	$posts = array_merge(
		get_posts( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'numberposts' => 200,
			'orderby'     => 'title',
			'order'       => 'ASC',
		) ),
		get_posts( array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 200,
			'orderby'     => 'date',
			'order'       => 'DESC',
		) )
	);
	$posts = array_values( array_filter( $posts, function ( $post ) {
		return 'agm-component-library' !== $post->post_name;
	} ) );

	$titles = array();
	foreach ( $posts as $post ) {
		$key            = strtolower( $post->post_title );
		$titles[ $key ] = isset( $titles[ $key ] ) ? $titles[ $key ] + 1 : 1;
	}
	$out = array();
	foreach ( $posts as $post ) {
		$label = '' !== trim( $post->post_title ) ? trim( $post->post_title ) : '(no title)';
		if ( $titles[ strtolower( $post->post_title ) ] > 1 ) {
			$label .= ' (' . $post->post_name . ')';
		}
		$out[] = array(
			'id'    => (int) $post->ID,
			'label' => $label,
		);
	}
	return $out;
}

/**
 * Pages and posts for the picker's Link field: [ { value: 'page:ID', label, group: 'pages' } ].
 * A choice is written to the shortcode as page="ID".
 */
function agm_picker_pages() {
	$out = array();
	foreach ( agm_picker_page_choices() as $choice ) {
		$out[] = array(
			'value' => 'page:' . $choice['id'],
			'label' => $choice['label'],
			'group' => 'pages',
		);
	}
	return $out;
}

/**
 * Register the shared picker script with its data (records, icon names).
 */
function agm_register_picker_core() {
	if ( wp_script_is( 'agm-picker-core', 'registered' ) ) {
		return;
	}
	wp_register_script( 'agm-picker-core', AGM_COMPONENTS_URL . 'assets/agm-picker-core.js', array(), AGM_COMPONENTS_VERSION, true );
	$data = array(
		'records' => array(
			'link'      => agm_picker_records( 'link' ),
			'location'  => agm_picker_records( 'location' ),
			'gathering' => agm_picker_records( 'gathering' ),
		),
		'pages'   => agm_picker_pages(),
		'icons'   => array_keys( agm_icons() ),
	);
	wp_add_inline_script( 'agm-picker-core', 'window.AGM_PICKER_DATA = ' . wp_json_encode( $data ) . ';', 'before' );
}

/* ---------- Classic editor ---------- */

add_action( 'media_buttons', function ( $editor_id = 'content' ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	printf(
		'<button type="button" class="button agm-picker-open" data-editor="%s">AGM Component</button>',
		esc_attr( $editor_id )
	);
}, 20 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	agm_register_picker_core();
	wp_enqueue_script( 'agm-picker-classic', AGM_COMPONENTS_URL . 'assets/agm-picker-classic.js', array( 'agm-picker-core' ), AGM_COMPONENTS_VERSION, true );
	wp_enqueue_style( 'agm-picker', AGM_COMPONENTS_URL . 'assets/agm-picker.css', array(), AGM_COMPONENTS_VERSION );
} );

/* ---------- Block (block-based widgets screen) ---------- */

/**
 * "AGM Components" category, first in the block inserter's Browse all view.
 */
add_filter( 'block_categories_all', function ( $categories ) {
	foreach ( $categories as $category ) {
		if ( isset( $category['slug'] ) && 'agm' === $category['slug'] ) {
			return $categories;
		}
	}
	array_unshift( $categories, array(
		'slug'  => 'agm',
		'title' => 'AGM Components',
		'icon'  => null,
	) );
	return $categories;
} );

add_action( 'init', function () {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	// Component styles for the editor preview. The front end loads the same file already.
	wp_register_style( 'agm-tokens', AGM_COMPONENTS_URL . 'assets/agm-tokens.css', array(), AGM_COMPONENTS_VERSION );
	wp_register_style( 'agm-components-editor', AGM_COMPONENTS_URL . 'assets/agm-components.css', array( 'agm-tokens' ), AGM_COMPONENTS_VERSION );

	register_block_type( 'agm/component', array(
		'api_version'     => 2,
		'category'        => 'agm',
		'editor_style'    => 'agm-components-editor',
		'attributes'      => array(
			'component' => array( 'type' => 'string', 'default' => '' ),
			'values'    => array( 'type' => 'object', 'default' => array() ),
			'shortcode' => array( 'type' => 'string', 'default' => '' ),
		),
		'render_callback' => 'agm_render_component_block',
	) );
} );

/**
 * The block stores the shortcode it built. Only a single AGM component shortcode is accepted,
 * or an [agm_group] holding nothing but those.
 */
function agm_render_component_block( $attributes ) {
	$shortcode = isset( $attributes['shortcode'] ) ? trim( (string) $attributes['shortcode'] ) : '';
	$single    = '\[agm_(?:link|address|gathering|contact|social)(?:\s[^\[\]]*)?\]';
	$group     = '\[agm_group\]\s*(?:' . $single . '\s*)+\[\/agm_group\]';
	if ( ! preg_match( '/^(?:' . $single . '|' . $group . ')$/', $shortcode ) ) {
		return agm_missing( 'agm/component', 'no component chosen in this block' );
	}
	return do_shortcode( $shortcode );
}

add_action( 'enqueue_block_editor_assets', function () {
	agm_register_picker_core();
	wp_enqueue_script(
		'agm-picker-block',
		AGM_COMPONENTS_URL . 'assets/agm-picker-block.js',
		array( 'agm-picker-core', 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
		AGM_COMPONENTS_VERSION,
		true
	);
	wp_enqueue_style( 'agm-picker', AGM_COMPONENTS_URL . 'assets/agm-picker.css', array(), AGM_COMPONENTS_VERSION );
} );
