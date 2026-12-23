<?php
/**
 * Asset roles: a grouping on media items (taxonomy agm_asset_role) that says what an image is for.
 *
 * Editors manage the roles in Media > Asset roles. What a role does comes from its term fields, not
 * from its name: recommended size and ratio, largest file size, the picker "slots" it applies to,
 * and optionally the generated image size components use for it (see includes/image-sizes.php).
 *
 * Slots are the places an AGM image picker lives (card photo, record photo, and so on). Each picker
 * declares its slot and, by default, shows only the images whose role includes that slot, with a
 * "Show all images" switch. An image with no role, or a slot no role covers, shows all images:
 * a picker is never empty.
 *
 * Hooks: agm_asset_slots, agm_asset_slot_sizes, agm_asset_targets (see README).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Slots and targets (data, not code) ---------- */

/**
 * The image slots: key => label. Add one with the 'agm_asset_slots' filter, then tick it on a role.
 */
function agm_asset_slots() {
	return (array) apply_filters( 'agm_asset_slots', array(
		'page_header'  => 'Page header',
		'hero'         => 'Hero',
		'card_photo'   => 'Card photo',
		'card_icon'    => 'Card icon picture',
		'record_photo' => 'Record page photo',
		'person_photo' => 'Person photo',
		'gallery_photo' => 'Gallery photo',
	) );
}

/**
 * The generated image size a slot requests when no role names one: slot key => size name.
 */
function agm_asset_slot_sizes() {
	return (array) apply_filters( 'agm_asset_slot_sizes', array(
		'page_header'  => 'agm-header',
		'hero'         => 'agm-hero',
		'card_photo'   => 'agm-card',
		'card_icon'    => 'medium',
		'record_photo' => 'agm-detail',
		'person_photo' => 'agm-square',
		'gallery_photo' => 'large',
	) );
}

/**
 * Where an image is picked, so the picker knows its slot and the report knows where to look.
 *
 * Each entry is one of:
 *   WPBakery image param: array( 'shortcode' => 'agm_card', 'param' => 'image', 'slot' => 'card_photo',
 *                         'style_param' => 'image_style', 'style_slots' => array( 'icon' => 'card_icon' ) )
 *                         (style_param and style_slots pick the slot from another field of the same element)
 *   Featured image:       array( 'post_type' => 'agm_ministries', 'featured' => true, 'slot' => 'record_photo' )
 *   Pods file field:      array( 'post_type' => 'agm_people', 'pods_field' => 'gallery', 'slot' => 'gallery_photo' )
 */
function agm_asset_targets() {
	$targets = array(
		array(
			'shortcode'   => 'agm_card',
			'param'       => 'image',
			'slot'        => 'card_photo',
			'style_param' => 'image_style',
			'style_slots' => array( 'icon' => 'card_icon' ),
		),
	);
	foreach ( agm_record_types() as $type ) {
		if ( ! empty( $type['generic'] ) && ! empty( $type['image_slot'] ) ) {
			$targets[] = array( 'post_type' => $type['post_type'], 'featured' => true, 'slot' => $type['image_slot'] );
		}
		if ( ! empty( $type['generic'] ) ) {
			$targets[] = array( 'post_type' => $type['post_type'], 'pods_field' => agm_record_meta_key( $type, 'gallery' ), 'slot' => 'gallery_photo' );
			$targets[] = array( 'post_type' => $type['post_type'], 'pods_field' => agm_record_meta_key( $type, 'hero_image' ), 'slot' => 'hero' );
			$targets[] = array( 'post_type' => $type['post_type'], 'pods_field' => agm_record_meta_key( $type, 'media_cover' ), 'slot' => 'record_photo' );
		}
	}
	return (array) apply_filters( 'agm_asset_targets', $targets );
}

/**
 * Attachment IDs stored in a Pods file field of a post, in the editor's order. Pods keeps the order in
 * _pods_{field} and one meta row per ID in {field}; both are read (order first). Integers, unique, no zeros.
 */
function agm_asset_field_ids( $post_id, $field ) {
	$ids = array();
	foreach ( array( '_pods_' . $field, $field ) as $key ) {
		foreach ( (array) get_post_meta( $post_id, $key, false ) as $value ) {
			if ( is_string( $value ) ) {
				$value = is_serialized( $value ) ? maybe_unserialize( $value ) : explode( ',', $value );
			}
			// A list of IDs, or the attachment itself (as an array or an object) when Pods answers for the meta.
			if ( is_object( $value ) || ( is_array( $value ) && isset( $value['ID'] ) ) ) {
				$value = array( $value );
			}
			foreach ( (array) $value as $one ) {
				if ( is_array( $one ) ) {
					$one = isset( $one['ID'] ) ? $one['ID'] : 0;
				} elseif ( is_object( $one ) ) {
					$one = isset( $one->ID ) ? $one->ID : 0;
				}
				$ids[] = absint( $one );
			}
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/* ---------- Role helpers ---------- */

/**
 * The slots a role (term ID) applies to, as a list of slot keys. Pods may store a multi-select as
 * one meta row per value or as one serialized array: both are read.
 */
function agm_asset_role_slots( $term_id ) {
	$values = get_term_meta( $term_id, 'slots', false );
	$slots  = array();
	foreach ( (array) $values as $value ) {
		if ( is_string( $value ) && '' !== $value && ! is_serialized( $value ) && false !== strpos( $value, ',' ) ) {
			$value = explode( ',', $value );
		}
		foreach ( (array) maybe_unserialize( $value ) as $one ) {
			$one = sanitize_key( $one );
			if ( '' !== $one ) {
				$slots[] = $one;
			}
		}
	}
	return array_values( array_unique( $slots ) );
}

/**
 * Every role term (all of them, in name order), cached for the request.
 */
function agm_asset_roles_all() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$taxonomy = agm_pod_name( 'asset_role' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
	$cache = is_wp_error( $terms ) ? array() : $terms;
	return $cache;
}

/**
 * Term IDs of the roles whose slots include $slot.
 */
function agm_asset_roles_for_slot( $slot ) {
	$ids = array();
	foreach ( agm_asset_roles_all() as $term ) {
		if ( in_array( $slot, agm_asset_role_slots( $term->term_id ), true ) ) {
			$ids[] = (int) $term->term_id;
		}
	}
	return $ids;
}

/**
 * How many images have a role that covers $slot.
 */
function agm_asset_slot_image_count( $slot ) {
	static $counts = array();
	if ( isset( $counts[ $slot ] ) ) {
		return $counts[ $slot ];
	}
	$roles = agm_asset_roles_for_slot( $slot );
	if ( ! $roles ) {
		$counts[ $slot ] = 0;
		return 0;
	}
	$query = new WP_Query( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => false,
		'tax_query'      => array( array( 'taxonomy' => agm_pod_name( 'asset_role' ), 'field' => 'term_id', 'terms' => $roles ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	) );
	$counts[ $slot ] = (int) $query->found_posts;
	return $counts[ $slot ];
}

/**
 * The roles of an image, as WP_Term objects.
 */
function agm_asset_image_roles( $attachment_id ) {
	$terms = wp_get_object_terms( (int) $attachment_id, agm_pod_name( 'asset_role' ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * The image size name a component should request for this image in this slot:
 * (1) the 'image_size' of the first role of the image that covers the slot and names one,
 * (2) the slot's own size, (3) $fallback. A candidate is used only when it is registered and this
 * image has that copy (so an image uploaded before the size existed, or while it was turned off,
 * never makes WordPress serve the full original). $fallback and 'full' are always accepted.
 */
function agm_asset_image_size( $attachment_id, $slot, $fallback = 'large' ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) {
		return $fallback;
	}
	$candidates = array();
	foreach ( agm_asset_image_roles( $attachment_id ) as $term ) {
		if ( in_array( $slot, agm_asset_role_slots( $term->term_id ), true ) ) {
			$size = trim( (string) get_term_meta( $term->term_id, 'image_size', true ) );
			if ( '' !== $size ) {
				$candidates[] = $size;
				break;
			}
		}
	}
	$slot_sizes = agm_asset_slot_sizes();
	if ( isset( $slot_sizes[ $slot ] ) ) {
		$candidates[] = $slot_sizes[ $slot ];
	}
	$registered = wp_get_registered_image_subsizes();
	foreach ( $candidates as $size ) {
		if ( 'full' === $size || ( isset( $registered[ $size ] ) && agm_asset_image_has_size( $attachment_id, $size ) ) ) {
			return $size;
		}
	}
	return $fallback;
}

/**
 * Whether this image has a copy for the size: listed in its metadata, or the original is exactly that
 * size (WordPress makes no copy then, and the original serves).
 */
function agm_asset_image_has_size( $attachment_id, $size ) {
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) ) {
		return false;
	}
	if ( ! empty( $meta['sizes'][ $size ] ) ) {
		return true;
	}
	$registered = wp_get_registered_image_subsizes();
	return isset( $registered[ $size ] ) && ! empty( $meta['width'] ) && (int) $meta['width'] === (int) $registered[ $size ]['width'] && (int) $meta['height'] === (int) $registered[ $size ]['height'];
}

/* ---------- Taxonomy on media, seeding ---------- */

add_action( 'init', function () {
	$taxonomy = agm_pod_name( 'asset_role' );
	if ( taxonomy_exists( $taxonomy ) ) {
		register_taxonomy_for_object_type( $taxonomy, 'attachment' );
	}
}, 20 );

// Media > Asset roles is listed by WordPress itself (a taxonomy with a UI on attachments).

/**
 * The roles created once, then ordinary terms (rename, add, remove). Slug => name, size, ratio, file size, slot, image size, guidance.
 */
function agm_asset_roles_seed_data() {
	return array(
		'header' => array( 'Header', 1920, 640, '3:1', 250, 'page_header', 'agm-header', 'Wide band behind a page title, under a dark overlay. Keep the subject in the centre third.' ),
		'hero'   => array( 'Hero', 1920, 720, '8:3', 400, 'hero', 'agm-hero', 'Large band at the top of a page; also the still for a hero video.' ),
		'card'   => array( 'Card', 1120, 630, '16:9', 150, 'card_photo', 'agm-card', 'Photo on a card. Subject centred: cards crop on small screens.' ),
		'detail' => array( 'Detail', 1440, 810, '16:9', 250, 'record_photo', 'agm-detail', "Photo on a record's own page, shown at most 720 px wide." ),
		'icon'   => array( 'Icon', 600, 600, '1:1', 60, 'card_icon', '', 'Simple artwork for icon-style cards, transparent background.' ),
		'people' => array( 'People', 800, 800, '1:1', 120, 'person_photo', 'agm-square', 'Photo of a person, only with recorded consent.' ),
	);
}

/**
 * Create the starting roles, once. Never overwrites an existing term; a role the editors delete is not
 * re-created (the option remembers). Also runs from `wp eval 'agm_asset_roles_seed();'`.
 */
function agm_asset_roles_seed() {
	$taxonomy = agm_pod_name( 'asset_role' );
	if ( get_option( 'agm_asset_roles_seeded' ) || ! taxonomy_exists( $taxonomy ) ) {
		return;
	}
	foreach ( agm_asset_roles_seed_data() as $slug => $row ) {
		if ( term_exists( $slug, $taxonomy ) ) {
			continue;
		}
		$term = wp_insert_term( $row[0], $taxonomy, array( 'slug' => $slug, 'description' => $row[7] ) );
		if ( is_wp_error( $term ) ) {
			continue;
		}
		$id = (int) $term['term_id'];
		update_term_meta( $id, 'recommended_width', $row[1] );
		update_term_meta( $id, 'recommended_height', $row[2] );
		update_term_meta( $id, 'aspect_ratio', $row[3] );
		update_term_meta( $id, 'max_file_kb', $row[4] );
		update_term_meta( $id, 'slots', array( $row[5] ) );
		update_term_meta( $id, 'image_size', $row[6] );
	}
	update_option( 'agm_asset_roles_seeded', AGM_COMPONENTS_VERSION, false );
}
add_action( 'admin_init', 'agm_asset_roles_seed' );

/* ---------- Role from the file name ---------- */

/**
 * "card-youth-1120x630.webp" gets the role whose slug is "card", when the image has no role yet.
 * Option agm_asset_role_from_filename = '0' turns it off.
 */
add_action( 'add_attachment', function ( $attachment_id ) {
	$taxonomy = agm_pod_name( 'asset_role' );
	if ( '0' === (string) get_option( 'agm_asset_role_from_filename', '1' ) || ! taxonomy_exists( $taxonomy ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return;
	}
	if ( agm_asset_image_roles( $attachment_id ) ) {
		return;
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file ) {
		return;
	}
	$base   = strtolower( pathinfo( $file, PATHINFO_FILENAME ) );
	$prefix = sanitize_title( strtok( $base, '-' ) );
	if ( '' !== $prefix && term_exists( $prefix, $taxonomy ) ) {
		wp_set_object_terms( $attachment_id, $prefix, $taxonomy );
	}
} );

/* ---------- Guidance on the attachment (edit screen and media modal) ---------- */

/**
 * "a:b" or a decimal as a number (width divided by height), or 0.
 */
function agm_asset_ratio_value( $text ) {
	$text = trim( (string) $text );
	if ( preg_match( '/^(\d+(?:\.\d+)?)\s*[:\/x]\s*(\d+(?:\.\d+)?)$/', $text, $m ) && (float) $m[2] > 0 ) {
		return (float) $m[1] / (float) $m[2];
	}
	return is_numeric( $text ) ? (float) $text : 0.0;
}

/**
 * The guidance for one image: one block per role, with the notices that apply. Escaped HTML.
 */
function agm_asset_guidance_html( $attachment_id ) {
	$roles = agm_asset_image_roles( $attachment_id );
	if ( ! $roles ) {
		return '';
	}
	$meta   = wp_get_attachment_metadata( $attachment_id );
	$width  = is_array( $meta ) && ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
	$height = is_array( $meta ) && ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;
	$bytes  = ( is_array( $meta ) && ! empty( $meta['filesize'] ) ) ? (int) $meta['filesize'] : 0;
	if ( ! $bytes ) {
		$path  = get_attached_file( $attachment_id );
		$bytes = ( $path && file_exists( $path ) ) ? (int) filesize( $path ) : 0;
	}
	$html = '';
	foreach ( $roles as $term ) {
		$rw    = (int) get_term_meta( $term->term_id, 'recommended_width', true );
		$rh    = (int) get_term_meta( $term->term_id, 'recommended_height', true );
		$ratio = trim( (string) get_term_meta( $term->term_id, 'aspect_ratio', true ) );
		$kb    = (int) get_term_meta( $term->term_id, 'max_file_kb', true );
		$size  = trim( (string) get_term_meta( $term->term_id, 'image_size', true ) );

		$parts = array();
		if ( $rw && $rh ) {
			$parts[] = $rw . ' &times; ' . $rh . ' px' . ( '' !== $ratio ? ' (' . esc_html( $ratio ) . ')' : '' );
		} elseif ( '' !== $ratio ) {
			$parts[] = 'ratio ' . esc_html( $ratio );
		}
		if ( $kb ) {
			$parts[] = 'at most ' . (int) $kb . ' KB';
		}
		$html .= '<div class="agm-asset-guidance"><p><strong>' . esc_html( $term->name ) . ':</strong> ' . ( $parts ? implode( ', ', $parts ) . '.' : 'no size guidance set.' ) . '</p>';
		if ( '' !== trim( (string) $term->description ) ) {
			$html .= '<p class="description">' . esc_html( $term->description ) . '</p>';
		}

		$notices = array();
		if ( $width && $height && ( ( $rw && $width < $rw ) || ( $rh && $height < $rh ) ) ) {
			$notices[] = sprintf( 'Smaller than recommended (%1$d × %2$d px; recommended %3$d × %4$d).', $width, $height, $rw, $rh );
		}
		$want = agm_asset_ratio_value( $ratio );
		if ( $width && $height && $want > 0 ) {
			$actual = $width / $height;
			if ( abs( $actual / $want - 1 ) > 0.05 ) {
				$notices[] = sprintf( 'Ratio %1$s:1 is more than 5%% off %2$s: the picture will be cropped.', number_format( $actual, 2, '.', '' ), esc_html( $ratio ) );
			}
		}
		if ( $kb && $bytes > $kb * 1024 ) {
			$notices[] = sprintf( 'File is %1$d KB; the limit is %2$d KB.', (int) round( $bytes / 1024 ), $kb );
		}
		if ( '' !== $size && 'full' !== $size && isset( wp_get_registered_image_subsizes()[ $size ] ) && ! agm_asset_image_has_size( $attachment_id, $size ) ) {
			$notices[] = sprintf( 'This image has no %1$s copy (it was uploaded before the size existed, or while it was turned off). <code>wp media regenerate %2$d --only-missing</code> makes it.', esc_html( $size ), (int) $attachment_id );
		}
		foreach ( $notices as $notice ) {
			$html .= '<p class="agm-asset-notice">' . wp_kses( $notice, array( 'code' => array() ) ) . '</p>';
		}
		$html .= '</div>';
	}
	return $html;
}

add_filter( 'attachment_fields_to_edit', function ( $fields, $post ) {
	if ( ! wp_attachment_is_image( $post ) ) {
		return $fields;
	}
	$html = agm_asset_guidance_html( $post->ID );
	if ( '' !== $html ) {
		$fields['agm_asset_guidance'] = array(
			'label'         => 'Asset role guidance',
			'input'         => 'html',
			'html'          => $html,
			'show_in_edit'  => true,
			'show_in_modal' => true,
		);
	}
	return $fields;
}, 20, 2 );

/* ---------- Pickers filtered by slot: server side ---------- */

/**
 * The media modal sends agm_slot (and agm_all to switch the filter off) with its query. Keep only
 * images whose role covers the slot, unless no role covers it or none of those roles has an image
 * (the safety net: never an empty picker).
 */
add_filter( 'ajax_query_attachments_args', function ( $query ) {
	$req  = ( isset( $_REQUEST['query'] ) && is_array( $_REQUEST['query'] ) ) ? wp_unslash( $_REQUEST['query'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification -- core already checked upload_files.
	$slot = isset( $req['agm_slot'] ) ? sanitize_key( $req['agm_slot'] ) : '';
	if ( '' === $slot || ! empty( $req['agm_all'] ) || ! isset( agm_asset_slots()[ $slot ] ) ) {
		return $query;
	}
	$roles = agm_asset_roles_for_slot( $slot );
	if ( ! $roles || 0 === agm_asset_slot_image_count( $slot ) ) {
		return $query;
	}
	$query['tax_query']   = isset( $query['tax_query'] ) && is_array( $query['tax_query'] ) ? $query['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	$query['tax_query'][] = array( 'taxonomy' => agm_pod_name( 'asset_role' ), 'field' => 'term_id', 'terms' => $roles );
	return $query;
} );

/* ---------- Pickers filtered by slot: scripts ---------- */

function agm_asset_media_assets() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done  = true;
	$slots = agm_asset_slots();

	$roles  = array();
	$counts = array();
	foreach ( $slots as $key => $label ) {
		$roles[ $key ]  = array();
		$counts[ $key ] = 0;
		foreach ( agm_asset_roles_for_slot( $key ) as $term_id ) {
			$term = get_term( $term_id );
			if ( $term && ! is_wp_error( $term ) ) {
				$roles[ $key ][] = $term->name;
			}
		}
		$counts[ $key ] = agm_asset_slot_image_count( $key );
	}

	$featured = '';
	$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$post_type = $screen && ! empty( $screen->post_type ) ? $screen->post_type : '';
	$wpbakery  = array();
	$fields    = array();
	foreach ( agm_asset_targets() as $target ) {
		if ( ! empty( $target['featured'] ) && isset( $target['post_type'], $target['slot'] ) && $target['post_type'] === $post_type ) {
			$featured = $target['slot'];
		} elseif ( ! empty( $target['pods_field'] ) && isset( $target['post_type'], $target['slot'] ) && $target['post_type'] === $post_type ) {
			$fields[ $target['pods_field'] ] = $target['slot'];
		} elseif ( ! empty( $target['shortcode'] ) && ! empty( $target['param'] ) && ! empty( $target['slot'] ) ) {
			$wpbakery[] = array(
				'shortcode'   => $target['shortcode'],
				'param'       => $target['param'],
				'slot'        => $target['slot'],
				'style_param' => isset( $target['style_param'] ) ? $target['style_param'] : '',
				'style_slots' => ( isset( $target['style_slots'] ) && $target['style_slots'] ) ? (object) $target['style_slots'] : new stdClass(),
			);
		}
	}

	wp_enqueue_style( 'agm-media-slots', AGM_COMPONENTS_URL . 'assets/agm-media-slots.css', array(), AGM_COMPONENTS_VERSION );
	wp_enqueue_script( 'agm-media-slots', AGM_COMPONENTS_URL . 'assets/agm-media-slots.js', array( 'jquery', 'media-views' ), AGM_COMPONENTS_VERSION, true );
	wp_localize_script( 'agm-media-slots', 'AGM_MEDIA_SLOTS', array(
		'slots'    => $slots,
		'roles'    => $roles,
		'counts'   => $counts,
		'featured' => $featured,
		'fields'   => (object) $fields,
		'wpbakery' => $wpbakery,
		'text'     => array(
			'showAll' => 'Show all images',
			/* translators: 1: slot name, 2: role names */
			'showing' => 'Showing %1$s images (roles: %2$s)',
			'none'    => 'No images have a role for %s yet: showing all images.',
		),
	) );
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && current_user_can( 'upload_files' ) ) {
		wp_enqueue_media(); // The script wraps wp.media views; make sure they are loaded on these screens.
		agm_asset_media_assets();
	}
	if ( in_array( $hook, array( 'upload.php', 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_style( 'agm-media-slots', AGM_COMPONENTS_URL . 'assets/agm-media-slots.css', array(), AGM_COMPONENTS_VERSION );
	}
} );

// WPBakery's front-end editor loads its own scripts.
add_action( 'vc_frontend_editor_enqueue_js_css', 'agm_asset_media_assets' );
add_action( 'vc_backend_editor_enqueue_js_css', 'agm_asset_media_assets' );
