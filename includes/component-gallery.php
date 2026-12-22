<?php
/**
 * Photo gallery: justified rows of uncropped photos, click to enlarge.
 *
 * [agm_gallery images="12,34,56" label="Photos"]
 *
 * The same renderer fills the gallery slot of a record page (the Photo gallery field, between the body
 * and the details). Order is left to right, then down, in the order given: DOM, keyboard and visual order
 * agree and no JavaScript is needed (plain flexbox, assets/agm-gallery.css). Every photo links to the
 * large file; assets/agm-gallery.js opens it in a <dialog> instead. Nothing moves by itself. Alt text and
 * captions come from the Media Library.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'agm-gallery', AGM_COMPONENTS_URL . 'assets/agm-gallery.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
	wp_register_script( 'agm-gallery', AGM_COMPONENTS_URL . 'assets/agm-gallery.js', array(), AGM_COMPONENTS_VERSION, true );
} );

/**
 * images: attachment IDs in display order (required). label: accessible name of the list (default "Photos").
 * display: grid (default) or preview.
 */
add_shortcode( 'agm_gallery', function ( $atts ) {
	$atts = shortcode_atts( array( 'images' => '', 'label' => '', 'display' => 'grid' ), $atts, 'agm_gallery' );
	$args = array( 'label' => trim( (string) $atts['label'] ) );
	if ( 'preview' === agm_normalize( $atts['display'] ) ) {
		$args['display'] = 'preview';
	}
	$html = agm_render_gallery( wp_parse_id_list( $atts['images'] ), $args );
	return '' === $html ? agm_missing( 'agm_gallery', 'no images' ) : $html;
} );

/**
 * Whether an attachment can be shown in a gallery: an existing image with a file.
 */
function agm_gallery_is_image( $id ) {
	if ( 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	$src = wp_get_attachment_image_src( $id, 'full' );
	return ! empty( $src[0] );
}

/**
 * Attachment IDs of a record's gallery field, in the editor's order (agm_asset_field_ids()), images only,
 * deleted or non-image attachments dropped.
 */
function agm_record_gallery_ids( $post_id, $type ) {
	return array_values( array_filter( agm_asset_field_ids( $post_id, agm_record_meta_key( $type, 'gallery' ) ), 'agm_gallery_is_image' ) );
}

/**
 * The gallery slot of a record page. '' when empty (page output identical to a record without the field).
 */
function agm_record_gallery_html( $post, $type, $display = 'grid' ) {
	if ( ! agm_record_gallery_ids( $post->ID, $type ) ) {
		return '';
	}
	// All stored IDs go to the renderer, so it can tell editors about the ones it skips.
	return agm_render_gallery( agm_asset_field_ids( $post->ID, agm_record_meta_key( $type, 'gallery' ) ), array(
		'label'   => 'Photos: ' . wp_strip_all_tags( get_the_title( $post ) ),
		'class'   => 'agm-record__gallery',
		'display' => $display,
	) );
}

/**
 * The gallery: $ids in order; $args 'label' (accessible name), 'class' (extra classes), 'slot' ('gallery_photo'),
 * 'display' ('grid', or 'preview' for the short form of agm_render_gallery_preview())..
 * Skips IDs that are not images (deleted, wrong type); '' when nothing is left.
 */
function agm_render_gallery( $ids, $args = array() ) {
	$ids    = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	$images = array_values( array_filter( $ids, 'agm_gallery_is_image' ) );
	if ( ! $images ) {
		return '';
	}
	$args  = array_merge( array( 'label' => '', 'class' => '', 'slot' => 'gallery_photo', 'display' => 'grid' ), $args );
	$label = '' !== $args['label'] ? $args['label'] : 'Photos';
	$total = count( $images );
	if ( 'preview' === $args['display'] && $total >= 2 ) {
		$skipped = count( $ids ) - $total;
		return agm_render_gallery_preview( $images, $label, $args, $skipped > 0 ? agm_missing( 'agm_gallery', $skipped . ' missing or non-image attachment(s) skipped' ) : '' );
	}
	$items = '';
	foreach ( $images as $index => $id ) {
		$items .= agm_gallery_item_html( $id, $args['slot'], $index + 1, $total );
	}

	wp_enqueue_style( 'agm-gallery' );
	wp_enqueue_script( 'agm-gallery' );

	$classes = trim( 'agm-gallery ' . $args['class'] . ( 1 === $total ? ' agm-gallery--single' : '' ) );
	$skipped = count( $ids ) - $total;
	return '<div class="' . esc_attr( $classes ) . '" data-agm-gallery>'
		. '<ul class="agm-gallery__list" aria-label="' . esc_attr( $label ) . '">' . $items . '</ul>'
		. ( $skipped > 0 ? agm_missing( 'agm_gallery', $skipped . ' missing or non-image attachment(s) skipped' ) : '' )
		. '</div>';
}

/**
 * The short form of a gallery of two or more photos: one large photo and four small (a slim row of three and
 * a "+N" tile on narrow screens), CSS hides the rest. Every photo stays in the DOM in order, so the viewer
 * shows all of them. "View all" and "+N" open the viewer; without JavaScript they link to the gallery,
 * whose :target rule shows every photo. $images are usable image IDs.
 */
function agm_render_gallery_preview( $images, $label, $args, $note ) {
	static $n = 0;
	$n++;
	$id    = 'agm-gallery-' . $n;
	$total = count( $images );
	$items = '';
	foreach ( $images as $i => $img ) {
		$sizes  = 0 === $i ? '(max-width: 600px) 25vw, 480px' : '(max-width: 600px) 25vw, 240px';
		$items .= agm_gallery_item_html( $img, $args['slot'], $i + 1, $total, $sizes );
	}
	$all_name = sprintf( 'View all %d photos', $total );
	if ( $total >= 5 ) { // One-column: three photos and a "+N" tile.
		$items .= '<li class="agm-gallery__item agm-gallery__item--more"><a class="agm-gallery__more" href="#' . $id . '" data-agm-gallery-open="3" aria-label="' . esc_attr( $all_name ) . '"><span aria-hidden="true">+' . ( $total - 3 ) . '</span></a></li>';
	}
	$button = $total > 5 // Wide: one large and four small, and a button when there are more.
		? '<p class="agm-gallery__all-wrap"><a class="' . esc_attr( agm_button_classes( 'secondary', 'sm' ) ) . ' agm-gallery__all" href="#' . $id . '" data-agm-gallery-open="0">' . esc_html( $all_name ) . '</a></p>'
		: '';
	$classes = trim( 'agm-gallery agm-gallery--preview ' . ( $total >= 5 ? 'agm-gallery--many' : 'agm-gallery--few' ) . ' ' . $args['class'] );
	wp_enqueue_style( 'agm-gallery' );
	wp_enqueue_script( 'agm-gallery' );
	return '<div class="' . esc_attr( $classes ) . '" id="' . $id . '" data-agm-gallery style="--agm-gallery-n:' . (int) min( $total, 5 ) . '">'
		. '<ul class="agm-gallery__list" aria-label="' . esc_attr( $label ) . '">' . $items . '</ul>' . $button . $note . '</div>';
}

/**
 * One photo of the gallery. $number is its place (from 1) among $total, for the name of a photo without alt text.
 */
function agm_gallery_item_html( $id, $slot, $number, $total, $sizes = '(max-width: 600px) 100vw, 480px' ) {
	$meta  = wp_get_attachment_metadata( $id );
	$ratio = ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) ? $meta['width'] / $meta['height'] : 1;
	$ratio = number_format( min( 4, max( 0.25, $ratio ) ), 4, '.', '' );

	$img = wp_get_attachment_image( $id, agm_asset_image_size( $id, $slot, 'large' ), false, array(
		'class'    => 'agm-gallery__img',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
	) );

	// The large file: the 2048 copy, else (WordPress's own fallback) the original.
	$large  = wp_get_attachment_image_src( $id, '2048x2048' );
	$srcset = wp_get_attachment_image_srcset( $id, 'full' );
	$alt    = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
	$name   = '' !== $alt ? ', open larger' : sprintf( 'Photo %1$d of %2$d, open larger', $number, $total );

	$link = '<a class="agm-gallery__link" href="' . esc_url( $large[0] ) . '"'
		. ( $srcset ? ' data-agm-srcset="' . esc_attr( $srcset ) . '"' : '' )
		. ' data-agm-width="' . (int) $large[1] . '" data-agm-height="' . (int) $large[2] . '">'
		. $img . '<span class="agm-sr-only">' . esc_html( $name ) . '</span></a>';

	$caption = trim( (string) wp_get_attachment_caption( $id ) );
	if ( '' !== $caption ) {
		$caption = '<figcaption class="agm-gallery__caption">' . esc_html( $caption ) . '</figcaption>';
	}
	return '<li class="agm-gallery__item" style="--agm-gallery-r:' . esc_attr( $ratio ) . '">'
		. '<figure class="agm-gallery__figure">' . $link . $caption . '</figure></li>';
}
