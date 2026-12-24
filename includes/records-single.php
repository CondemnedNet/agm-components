<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single pages of every record type in the registry (includes/records.php): ministries, serving teams,
 * people and any type added to it (/ministries/<slug>/, /people/<slug>/, ...).
 *
 * The plugin adds the content itself through the_content, so it shows under any theme (the theme
 * only supplies the title and the surrounding page). The type's 'layout' picks one of two layouts;
 * in both, each part is left out when it is empty.
 *
 * Header (under Osmosis): header line (the type's kicker field, such as a person's role, else the type's
 * label; never the category) and title. When the record has a usable hero image, the [agm_hero] band
 * (title as h1, header line, subtitle) takes the header's place.
 * Then the previous / back / next bar, or (the registry's nav_style 'band', the sidebar default) a link back to
 * the Back page at the top and a "More from" band of the previous and next record at the end.
 *
 * 'stacked' (default): video (Video URL, plays on click), else the featured image; subtitle, highlights,
 * body; photo gallery; details.
 * 'sidebar': a narrow column (featured image (left out when it is also in the gallery) and highlights, then
 * video and details) beside a wide one (gallery, body). One column on narrow screens, in the order image, highlights, gallery, body, video,
 * details. The registry's display keys (by default, for sidebar) give a preview gallery, Highlights closed
 * behind a bar on narrow screens, and the video as a small card that plays in a dialog. The subtitle sits in
 * the header, or at the top of the wide column when there is no header. A record whose Video placement is 'lead'
 * opens the wide column with a large player (cover: Video cover, first gallery photo, featured image or a plain
 * panel), then body, then gallery, and has no video card; the featured image is not repeated when it is the cover.
 *
 * Details: kicker field when the header does not show it, category, then what is specific to the type
 * (ministry: meeting time, leaders, contact, sign-up button; person: ministries they lead), from the
 * type's details callable in the registry.
 *
 * The hero image and the featured image are separate: with a hero, the page shows no featured image
 * (nor as a player's poster); the featured image stays the card picture. A video card has no picture.
 * On sidebar pages the featured image is also left out when the gallery holds the same photo.
 *
 * A record that is not set to show on the website does not exist for visitors: the page is a 404 and
 * the record is left out of search, lists, REST (for people who cannot edit) and the sitemaps
 * (includes/records.php). The consent date of a person is never output.
 */

// Edit screen: Video placement and Video cover show only once Video URL has a value.
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	$type   = ( $screen && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) ? agm_record_type( $screen->post_type ) : null;
	if ( $type && $type['generic'] && 'sidebar' === $type['layout'] ) {
		wp_enqueue_script( 'agm-admin-video', AGM_COMPONENTS_URL . 'assets/agm-admin-video.js', array(), AGM_COMPONENTS_VERSION, true );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-records', AGM_COMPONENTS_URL . 'assets/agm-records.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
} );

/* ---------- Content ---------- */

add_filter( 'the_content', function ( $content ) {
	static $busy = false;
	$post = get_post();
	if ( $busy || ! $post || ! is_singular( agm_record_generic_post_types() ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	if ( get_queried_object_id() !== $post->ID ) {
		return $content;
	}
	if ( ! agm_record_visible( $post->ID ) && ! agm_record_can_preview( $post->ID ) ) {
		return $content; // Hidden: the page is a 404 already.
	}
	$type = agm_record_type( $post->post_type );
	if ( ! $type ) {
		return $content;
	}
	// A type may keep its body in the post's own content field instead of a meta field.
	$body_is_content = 'post_content' === agm_record_meta_key( $type, 'body' );
	$busy            = true;
	$html            = agm_render_record_single( $post, $type, $body_is_content ? $content : '' );
	$busy            = false;
	return agm_record_header( $post ) . agm_record_edit_line( $post->ID ) . ( $body_is_content ? '' : $content ) . $html;
}, 20 );

/**
 * Compact header of a record page (#10): a navy band with a small kicker line and the title as h1.
 * Shown where the theme's own title is switched off, which the plugin does under Osmosis (its title bar
 * is 350px tall; see theme-osmosis.php). Other themes keep their own title, so nothing is added there.
 * Change with the 'agm_record_header' filter (true / false, post).
 */
function agm_record_header_enabled( $post ) {
	$on = function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme();
	return (bool) apply_filters( 'agm_record_header', $on, $post );
}

function agm_record_header( $post ) {
	if ( ! agm_record_header_enabled( $post ) ) {
		return '';
	}
	$type     = agm_record_type( $post->post_type );
	$note     = '';
	$subtitle = '';
	if ( $type && $type['generic'] ) {
		$hero = agm_record_hero_html( $post, $type );
		if ( '' !== $hero ) {
			return $hero;
		}
		$note   = agm_record_hero_note( $post, $type );
		$kicker = agm_record_kicker( $post, $type );
		$kicker = $kicker['text'];
		if ( 'sidebar' === $type['layout'] ) {
			$subtitle = agm_record_field( $post->ID, $type, 'subtitle' );
		}
	} else {
		$series = function_exists( 'agm_sermon_series' ) ? agm_sermon_series( $post->ID ) : null;
		$kicker = $series ? $series->name : 'Sermons';
	}
	return $note . '<header class="agm-record-header"><p class="agm-record-header__kicker">' . esc_html( $kicker ) . '</p>'
		. '<h1 class="agm-record-header__title">' . esc_html( get_the_title( $post ) ) . '</h1>'
		. ( '' !== $subtitle ? '<p class="agm-record-header__subtitle">' . esc_html( $subtitle ) . '</p>' : '' )
		. '</header>';
}

/* ---------- Record hero ---------- */

/**
 * Attachment ID of the record's hero image when it is a usable image, else 0.
 */
function agm_record_hero_id( $post, $type ) {
	static $cache = array();
	if ( ! isset( $cache[ $post->ID ] ) ) {
		$ids = agm_asset_field_ids( $post->ID, agm_record_meta_key( $type, 'hero_image' ) );
		$id  = $ids ? $ids[0] : 0;
		$cache[ $post->ID ] = ( $id && wp_attachment_is_image( $id ) && wp_get_attachment_image_src( $id, 'full' ) ) ? $id : 0;
	}
	return $cache[ $post->ID ];
}

/**
 * Comment for editors when the hero image field holds an ID that is not a usable image (deleted), else ''.
 */
function agm_record_hero_note( $post, $type ) {
	$ids = agm_asset_field_ids( $post->ID, agm_record_meta_key( $type, 'hero_image' ) );
	if ( ! $ids || agm_record_hero_id( $post, $type ) ) {
		return '';
	}
	return agm_missing( 'agm_record', 'hero image ' . $ids[0] . ' is not a usable image; showing the compact header' );
}

/**
 * Whether the record page shows the hero in place of the compact header.
 */
function agm_record_hero_shown( $post, $type ) {
	return agm_record_header_enabled( $post ) && agm_record_hero_id( $post, $type )
		&& '' !== agm_cards_text( get_the_title( $post ) );
}

/**
 * Image size of a record hero: the 2048 copy, else the widest generated copy that keeps the whole picture
 * (same aspect ratio as the original within 1%) and is at least 1800px wide (about 1920), else the original.
 */
function agm_record_hero_size( $image_id ) {
	$meta = wp_get_attachment_metadata( $image_id );
	if ( ! empty( $meta['sizes']['2048x2048'] ) ) {
		return '2048x2048';
	}
	$best   = '';
	$best_w = 0;
	if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) && ! empty( $meta['sizes'] ) ) {
		$ratio = $meta['width'] / $meta['height'];
		foreach ( $meta['sizes'] as $name => $s ) {
			if ( empty( $s['width'] ) || empty( $s['height'] ) || $s['width'] < 1800 || $s['width'] <= $best_w ) {
				continue;
			}
			if ( abs( ( $s['width'] / $s['height'] ) / $ratio - 1 ) > 0.01 ) {
				continue; // A crop.
			}
			$best   = $name;
			$best_w = (int) $s['width'];
		}
	}
	return '' !== $best ? $best : 'full';
}

/**
 * The hero band of a record page, or ''.
 */
function agm_record_hero_html( $post, $type ) {
	if ( ! agm_record_hero_shown( $post, $type ) ) {
		return '';
	}
	$kicker   = agm_record_kicker( $post, $type );
	$image_id = agm_record_hero_id( $post, $type );
	// The whole picture, not the Hero role's centre crop: hero_focus chooses what stays in view, so the
	// crop must be left to the band. See agm_record_hero_size(): an uncropped copy of about 1920px or more,
	// else the original (WordPress's 2560px "-scaled" file at most); srcset adds the smaller uncropped copies.
	// Priority 5, so a site's own agm_hero_image_size filter still wins.
	$full = function ( $size, $id ) {
		return agm_record_hero_size( $id );
	};
	// When a copy is shown, the original is left out of srcset, so a dense screen does not fetch it.
	$lighter = null;
	if ( 'full' !== agm_record_hero_size( $image_id ) ) {
		$lighter = function ( $sources, $size_array, $image_src, $image_meta, $attachment_id ) use ( $image_id ) {
			if ( (int) $attachment_id !== (int) $image_id ) {
				return $sources;
			}
			$originals = array();
			if ( ! empty( $image_meta['file'] ) ) {
				$originals[] = wp_basename( $image_meta['file'] );
			}
			if ( ! empty( $image_meta['original_image'] ) ) {
				$originals[] = $image_meta['original_image'];
			}
			foreach ( (array) $sources as $width => $source ) {
				if ( in_array( wp_basename( $source['url'] ), $originals, true ) ) {
					unset( $sources[ $width ] );
				}
			}
			return $sources;
		};
		add_filter( 'wp_calculate_image_srcset', $lighter, 10, 5 );
	}
	add_filter( 'agm_hero_image_size', $full, 5, 2 );
	$html = agm_hero_shortcode( array(
		'image'         => $image_id,
		'heading'       => get_the_title( $post ),
		'heading_level' => 'h1',
		'height'        => 'lg',
		'focus'         => agm_record_field( $post->ID, $type, 'hero_focus' ),
		'scrim'         => 'yes',
		'kicker'        => $kicker['text'],
		'class'         => 'agm-record-hero',
	), agm_record_field( $post->ID, $type, 'subtitle' ) );
	remove_filter( 'agm_hero_image_size', $full, 5 );
	if ( $lighter ) {
		remove_filter( 'wp_calculate_image_srcset', $lighter, 10 );
	}
	return $html;
}

add_filter( 'body_class', function ( $classes ) {
	if ( is_singular( agm_record_generic_post_types() ) ) {
		$post = get_queried_object();
		$type = $post instanceof WP_Post ? agm_record_type( $post->post_type ) : null;
		// The gate of the content filter, so the class follows the hero, in previews of drafts and hidden records too.
		if ( $type && ( agm_record_visible( $post->ID ) || agm_record_can_preview( $post->ID ) ) && agm_record_hero_shown( $post, $type ) ) {
			$classes[] = 'agm-record-has-hero';
		}
	}
	return $classes;
} );

/**
 * The header line of a record page and where it came from: array( 'text', 'source' => 'field' | 'label' ). The type's
 * kicker field (a person's role), else the type's label ("Ministries", "Serving Teams", "People"). Never the category (#18).
 */
function agm_record_kicker( $post, $type ) {
	if ( '' !== $type['kicker_field'] ) {
		$value = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, $type['kicker_field'], true ) ) );
		if ( '' !== $value ) {
			return array( 'text' => $value, 'source' => 'field' );
		}
	}
	$labels = agm_record_labels( $post->ID, $type, agm_record_subtype( $post->ID, $type ) );
	return array( 'text' => $labels['label'], 'source' => 'label' );
}

/**
 * The category line of a record page: "Category: Name" (several: "Categories: A, B"), in the categories'
 * sort order, plain text (categories have no public pages). '' when the type has no categories or the record none.
 */
function agm_record_category_line( $post, $type ) {
	if ( empty( $type['category'] ) ) {
		return '';
	}
	// A parent is left out when the record also has one of its children: the line names the child.
	$terms   = agm_record_terms( $post->ID );
	$parents = array();
	foreach ( $terms as $term ) {
		if ( $term->parent ) {
			$parents[ (int) $term->parent ] = true;
		}
	}
	$names = array();
	foreach ( $terms as $term ) {
		if ( isset( $parents[ $term->term_id ] ) ) {
			continue;
		}
		if ( '' !== trim( $term->name ) ) {
			$names[] = $term->name;
		}
	}
	if ( ! $names ) {
		return '';
	}
	$taxonomy = get_taxonomy( agm_pod_name( 'category' ) );
	$singular = ( $taxonomy && ! empty( $taxonomy->labels->singular_name ) ) ? $taxonomy->labels->singular_name : 'Category';
	$plural   = ( $taxonomy && ! empty( $taxonomy->labels->name ) ) ? $taxonomy->labels->name : 'Categories';
	$label    = 1 === count( $names ) ? $singular : $plural;
	return '<p class="agm-record__category"><span class="agm-record__category-label">' . esc_html( $label ) . ': </span>'
		. esc_html( implode( ', ', $names ) ) . '</p>';
}

/**
 * Shared parts of the details slot (any registered type), before the type's own part:
 *   'field'    the kicker field value (a person's role) when the compact header does not show it
 *   'category' the category line
 */
function agm_record_shared_details_parts( $parts, $post, $type, $context ) {
	if ( '' !== $type['kicker_field'] && empty( $context['header'] ) ) {
		$value = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, $type['kicker_field'], true ) ) );
		if ( '' !== $value ) {
			$parts = agm_record_details_insert( $parts, 'field', '<p class="agm-record__' . sanitize_html_class( $type['kicker_field'] ) . '">' . esc_html( $value ) . '</p>' );
		}
	}
	return agm_record_details_insert( $parts, 'category', agm_record_category_line( $post, $type ) );
}
add_filter( 'agm_record_details_parts', 'agm_record_shared_details_parts', 5, 4 );

/**
 * Body text (a record's description or body field): stored unsanitised, so it is filtered like post content, and may hold shortcodes.
 */
function agm_record_rich_text( $post_id, $field ) {
	$value = trim( (string) get_post_meta( $post_id, $field, true ) );
	if ( '' === $value ) {
		return '';
	}
	// wpautop leaves empty paragraphs around a shortcode that outputs a block (the [agm_nav] bar).
	return preg_replace( '#<p>\s*</p>\s*#', '', do_shortcode( wpautop( wp_kses_post( $value ) ) ) );
}

/**
 * The featured image, with a class for the layout. The alt text is the one in the Media Library.
 * Most themes' single templates already show the featured image above the content, so the plugin
 * adds its own only under Osmosis, whose page template (used for these pages, see theme-osmosis.php)
 * does not. Override with the 'agm_record_show_image' filter (true / false, post ID).
 */
function agm_record_image( $post_id, $shape ) {
	$show = function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme();
	if ( ! apply_filters( 'agm_record_show_image', $show, $post_id ) || ! has_post_thumbnail( $post_id ) ) {
		return '';
	}
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	$type     = agm_record_type( get_post_type( $post_id ) );
	$slot     = ( $type && ! empty( $type['image_slot'] ) ) ? $type['image_slot'] : ( 'square' === $shape ? 'person_photo' : 'record_photo' );
	$size     = function_exists( 'agm_asset_image_size' ) ? agm_asset_image_size( $thumb_id, $slot, 'large' ) : 'large';
	$img      = get_the_post_thumbnail( $post_id, $size, array(
		'class' => 'agm-record__image',
		'sizes' => 'square' === $shape ? '(max-width: 360px) 100vw, 320px' : '(max-width: 760px) 100vw, 720px',
	) );
	return '' === $img ? '' : '<div class="agm-record__media agm-record__media--' . esc_attr( $shape ) . '">' . $img . '</div>';
}

/**
 * Whether the record's featured image is one of its gallery photos (the same Media Library item; a cropped copy
 * uploaded as its own item is a different photo).
 */
function agm_record_image_in_gallery( $post_id, $type ) {
	$thumb = (int) get_post_thumbnail_id( $post_id );
	return $thumb > 0 && in_array( $thumb, array_map( 'intval', agm_record_gallery_ids( $post_id, $type ) ), true );
}

/**
 * Contact text as a mailto or tel link when it looks like an email or a phone number, else plain text.
 */
function agm_record_contact( $value ) {
	$value = trim( wp_strip_all_tags( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( is_email( $value ) ) {
		return '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
	}
	$digits = preg_replace( '/\D/', '', $value );
	if ( preg_match( '/^[+\d][\d\s().\-+]*$/', $value ) && strlen( $digits ) >= 7 ) {
		$tel = ( '+' === $value[0] ? '+' : '' ) . $digits;
		return '<a href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $value ) . '</a>';
	}
	return esc_html( $value );
}

/**
 * The page content of a record: the slots in order, each only when it has something to show.
 * $content_body is the post's own content, for a type whose body field is 'post_content'.
 */
function agm_render_record_single( $post, $type, $content_body = '' ) {
	$classes = 'agm-record agm-record--' . sanitize_html_class( $type['source'] );
	if ( agm_pod_name( 'ministry' ) === $post->post_type ) {
		$classes .= ' agm-record--ministry'; // The classes of 0.10.1 stay, for themes that style them.
	} elseif ( agm_pod_name( 'person' ) === $post->post_type ) {
		$classes .= ' agm-record--person';
	}
	if ( 'sidebar' === $type['layout'] ) {
		return agm_render_record_sidebar( $post, $type, $content_body, $classes . ' agm-record--sidebar' );
	}
	$html = '<div class="' . esc_attr( $classes ) . '">';

	// 2: previous / back / next.
	$html .= agm_nav_for_post( $post );

	// 3: the video, else the picture.
	$html .= agm_record_slot_media( $post, $type, ! agm_record_hero_shown( $post, $type ) );

	// 4: subtitle, highlights, body.
	$html .= agm_record_slot_subtitle( $post, $type );
	$html .= agm_record_slot_highlights( $post, $type );
	$html .= agm_record_slot_body( $post, $type, $content_body );
	// 4b: photo gallery (includes/component-gallery.php), directly after the body.
	$html .= agm_record_gallery_html( $post, $type );

	// 5: details (agm_record_details()).
	$html .= agm_record_details( $post, $type );

	return $html . '</div>';
}

/**
 * The 'sidebar' layout. DOM order is the reading order of the one-column (phone) view; the CSS puts
 * the two asides in the left column.
 */
function agm_render_record_sidebar( $post, $type, $content_body, $classes ) {
	$hero  = agm_record_hero_shown( $post, $type );
	$lead  = agm_record_video_leads( $post, $type );
	$card  = ! $lead && 'card' === $type['video_display'];
	$video = ( $lead || $card ) ? '' : agm_record_slot_media( $post, $type, false );
	$cover = $lead ? agm_record_video_cover_id( $post, $type ) : 0;

	// The featured image is shown once: not with a hero, not when it is already the video's poster or cover, and
	// not when the gallery shows the same photo.
	$top  = ( $hero || '' !== $video || agm_record_image_in_gallery( $post->ID, $type )
		|| ( $cover && $cover === (int) get_post_thumbnail_id( $post ) ) ) ? '' : agm_record_image( $post->ID, $type['image_shape'] );
	$top .= 'collapsible' === $type['highlights_display'] ? agm_record_slot_highlights_collapsible( $post, $type ) : agm_record_slot_highlights( $post, $type );

	$main  = agm_record_header_enabled( $post ) ? '' : agm_record_slot_subtitle( $post, $type );
	if ( $lead ) {
		$bottom = agm_record_details( $post, $type ); // No video card with a lead video.
		// One column (nothing for the narrow one): the player takes the full content width.
		$sizes = ( '' === $top && '' === $bottom ) ? '(max-width: 1220px) 100vw, 1170px' : '(max-width: 959px) 100vw, 860px';
		$main .= agm_record_video_lead( $post, $type, $cover, $sizes );
		$main .= agm_record_slot_body( $post, $type, $content_body );
		$main .= agm_record_gallery_html( $post, $type, $type['gallery_display'] );
	} else {
		$main .= agm_record_gallery_html( $post, $type, $type['gallery_display'] );
		$main .= $video;
		$main .= agm_record_slot_body( $post, $type, $content_body );
		$bottom = ( $card ? agm_record_video_card( $post, $type ) : '' ) . agm_record_details( $post, $type );
	}

	$band   = 'band' === $type['nav_style'];
	$single = '' === $top && '' === $bottom;
	$html   = '<div class="' . esc_attr( $classes ) . '">' . ( $band ? agm_record_back_link( $post, $type ) : agm_nav_for_post( $post ) )
		. '<div class="agm-record__layout' . ( $single ? ' agm-record__layout--single' : '' ) . '">';
	if ( '' !== $top ) {
		$html .= '<div class="agm-record__aside agm-record__aside--top">' . $top . '</div>';
	}
	if ( '' !== $main ) {
		$html .= '<div class="agm-record__main">' . $main . '</div>';
	}
	if ( '' !== $bottom ) {
		$html .= '<div class="agm-record__aside agm-record__aside--bottom">' . $bottom . '</div>';
	}
	return $html . '</div>' . ( $band ? agm_record_more_band( $post, $type ) : '' ) . '</div>';
}

/* ---------- Navigation in the 'band' style: a link back at the top, "More from" at the end ---------- */

/**
 * The record's Back page as array( 'url', 'title' ), or null when there is none.
 */
function agm_record_back_target( $post, $type ) {
	$id  = (int) agm_record_back_page_for( $post->ID, $type, agm_record_subtype( $post->ID, $type ) );
	$url = $id ? agm_relative_permalink( $id ) : '';
	return '' === $url ? null : array( 'url' => $url, 'title' => wp_strip_all_tags( get_the_title( $id ) ) );
}

/**
 * The small link to the Back page at the top of a record page, or ''.
 */
function agm_record_back_link( $post, $type ) {
	$back = agm_record_back_target( $post, $type );
	if ( ! $back ) {
		return '';
	}
	return '<p class="agm-record__back"><a class="agm-record__back-link" href="' . esc_url( $back['url'] ) . '">'
		. '<span class="agm-record__back-arrow" aria-hidden="true">&#8249;</span> <span class="agm-sr-only">Back to </span>'
		. '<span class="agm-record__back-title">' . esc_html( $back['title'] ) . '</span></a></p>';
}

/**
 * One card of the "More from" band. $dir is 'prev' or 'next'.
 */
function agm_record_more_card( $id, $dir ) {
	$thumb = (int) get_post_thumbnail_id( $id );
	$attr  = array( 'alt' => '', 'class' => 'agm-record-more__img', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '96px' );
	$img   = $thumb ? wp_get_attachment_image( $thumb, 'thumbnail', false, $attr ) : '';
	$class = 'agm-record-more__media';
	if ( '' === $img ) {
		$placeholder = agm_record_placeholder( $id, agm_record_type( get_post_type( $id ) ) );
		if ( $placeholder ) {
			$img    = isset( $placeholder['image_id'] ) ? wp_get_attachment_image( $placeholder['image_id'], 'thumbnail', false, $attr ) : agm_initials_html( $placeholder['initials'] );
			$class .= ' agm-record-more__media--placeholder';
		}
	}
	return '<li class="agm-record-more__item agm-record-more__item--' . $dir . '">'
		. '<a class="agm-record-more__card' . ( '' === $img ? ' agm-record-more__card--noimage' : '' ) . '" href="' . esc_url( agm_relative_permalink( $id ) ) . '" rel="' . $dir . '">'
		. ( '' === $img ? '' : '<span class="' . $class . '">' . $img . '</span>' )
		. '<span class="agm-record-more__text"><span class="agm-record-more__dir">' . ( 'prev' === $dir ? 'Previous' : 'Next' ) . '</span>'
		. '<span class="agm-record-more__name">' . esc_html( wp_strip_all_tags( get_the_title( $id ) ) ) . '</span></span></a></li>';
}

/**
 * The full-width band at the end of a record page: the previous and next record as cards and a link to the
 * whole list, or '' when the record has neither neighbour. Only visible records are ever in the sequence.
 */
function agm_record_more_band( $post, $type ) {
	$n     = agm_record_neighbours( $post );
	$cards = ( $n['prev'] ? agm_record_more_card( $n['prev'], 'prev' ) : '' ) . ( $n['next'] ? agm_record_more_card( $n['next'], 'next' ) : '' );
	if ( '' === $cards ) {
		return '';
	}
	$back = agm_record_back_target( $post, $type );
	if ( $back ) {
		$heading = 'More from ' . $back['title'];
		$all     = '<p class="agm-record-more__all"><a class="' . esc_attr( agm_button_classes( 'secondary', 'sm' ) ) . '" href="' . esc_url( $back['url'] ) . '">' . esc_html( 'Back to ' . $back['title'] ) . '</a></p>';
	} else {
		$labels  = agm_record_labels( $post->ID, $type, agm_record_subtype( $post->ID, $type ) );
		$heading = 'More ' . $labels['label'];
		$all     = '';
	}
	return '<nav class="agm-record-more" aria-labelledby="agm-record-more-title"><div class="agm-record-more__inner">'
		. '<h2 class="agm-record-more__title" id="agm-record-more-title">' . esc_html( $heading ) . '</h2>'
		. '<ul class="agm-record-more__list">' . $cards . '</ul>' . $all . '</div></nav>';
}

/* ---------- Slots, shared by the layouts ---------- */

/**
 * The video (plays on click) when the record has one, else the featured image when $with_image.
 */
function agm_record_slot_media( $post, $type, $with_image ) {
	$player = agm_render_media_player( agm_record_field( $post->ID, $type, 'media_url' ), array(
		'title'     => get_the_title( $post ),
		'poster_id' => agm_record_hero_shown( $post, $type ) ? 0 : (int) get_post_thumbnail_id( $post ),
	) );
	if ( '' !== $player ) {
		return '<div class="agm-record__media agm-record__media--player">' . $player . '</div>';
	}
	return $with_image ? agm_record_image( $post->ID, $type['image_shape'] ) : '';
}

/**
 * The video as a small card (sidebar layout), in its own wrapper, or '' when there is no usable Video URL.
 */
function agm_record_video_card( $post, $type ) {
	$url   = agm_record_field( $post->ID, $type, 'media_url' );
	$video = agm_parse_media_url( $url );
	if ( ! $video ) {
		return '';
	}
	$label = agm_record_video_label( $post, $type, $video );
	return '<div class="agm-record__video">' . agm_render_media_card( $url, array( 'label' => $label, 'title' => get_the_title( $post ) ) ) . '</div>';
}

/** The card's text: Video title, else "Watch the playlist" / "Watch the video". */
function agm_record_video_label( $post, $type, $video ) {
	$label = agm_record_field( $post->ID, $type, 'media_title' );
	if ( '' === $label ) {
		$label = '' !== $video['list'] ? 'Watch the playlist' : 'Watch the video';
	}
	return $label;
}

/** Whether the record's video opens the story: sidebar layout, Video placement "lead", usable Video URL. */
function agm_record_video_leads( $post, $type ) {
	return 'sidebar' === $type['layout']
		&& 'lead' === strtolower( agm_record_field( $post->ID, $type, 'media_placement' ) )
		&& null !== agm_parse_media_url( agm_record_field( $post->ID, $type, 'media_url' ) );
}

/**
 * Attachment ID of the lead video's cover: Video cover, else the first gallery photo, else the featured image (not
 * with a hero), else 0 (plain panel). Only usable images (agm_gallery_is_image()).
 */
function agm_record_video_cover_id( $post, $type ) {
	$ids = agm_asset_field_ids( $post->ID, agm_record_meta_key( $type, 'media_cover' ) );
	if ( $ids && agm_gallery_is_image( $ids[0] ) ) {
		return (int) $ids[0];
	}
	$gallery = agm_record_gallery_ids( $post->ID, $type );
	if ( $gallery ) {
		return (int) $gallery[0];
	}
	$thumb = (int) get_post_thumbnail_id( $post );
	return ( $thumb && ! agm_record_hero_shown( $post, $type ) && agm_gallery_is_image( $thumb ) ) ? $thumb : 0;
}

/** The video that opens the story: a full-width player at the top of the main column, or ''. $sizes: of the cover. */
function agm_record_video_lead( $post, $type, $cover_id, $sizes = '(max-width: 959px) 100vw, 860px' ) {
	$url   = agm_record_field( $post->ID, $type, 'media_url' );
	$video = agm_parse_media_url( $url );
	if ( ! $video ) {
		return '';
	}
	$title  = agm_record_field( $post->ID, $type, 'media_title' );
	$label  = agm_record_video_label( $post, $type, $video );
	$record = wp_strip_all_tags( get_the_title( $post ) );
	$player = agm_render_media_player( $url, array(
		'title'     => '' !== $title ? $title : $record,
		'poster_id' => $cover_id,
		'label'     => $label,
		'name'      => '' !== $title ? 'Play: ' . $title : $label . ': ' . $record,
		'class'     => 'agm-player--lead',
		'sizes'     => $sizes,
		'loading'   => 'eager', // Above the fold.
	) );
	return '' === $player ? '' : '<div class="agm-record__lead">' . $player . '</div>';
}

function agm_record_slot_subtitle( $post, $type ) {
	$subtitle = agm_record_field( $post->ID, $type, 'subtitle' );
	return '' === $subtitle ? '' : '<p class="agm-record__subtitle">' . esc_html( $subtitle ) . '</p>';
}

function agm_record_slot_highlights( $post, $type ) {
	$items = '';
	foreach ( agm_record_highlights( $post->ID, $type ) as $line ) {
		$items .= '<li>' . esc_html( $line ) . '</li>';
	}
	return '' === $items ? '' : '<ul class="agm-record__list agm-record__highlights">' . $items . '</ul>';
}

/**
 * The highlights as two copies, of which CSS shows one: an open list on wide record areas, a closed
 * <details> bar on one-column ones. The hidden copy is out of the accessibility tree too (display: none).
 */
function agm_record_slot_highlights_collapsible( $post, $type ) {
	$list = agm_record_slot_highlights( $post, $type );
	if ( '' === $list ) {
		return '';
	}
	// See the script: without it a theme's smooth scrolling takes the Space key from the bar.
	wp_enqueue_script( 'agm-records', AGM_COMPONENTS_URL . 'assets/agm-records.js', array(), AGM_COMPONENTS_VERSION, true );
	return '<div class="agm-record__highlights-wide">' . $list . '</div>'
		. '<details class="agm-record__highlights-toggle"><summary class="agm-record__highlights-summary">Highlights</summary>' . $list . '</details>';
}

function agm_record_slot_body( $post, $type, $content_body ) {
	$body = '' !== trim( (string) $content_body ) ? $content_body : agm_record_rich_text( $post->ID, agm_record_meta_key( $type, 'body' ) );
	return '' === trim( (string) $body ) ? '' : '<div class="agm-record__body">' . $body . '</div>';
}

/**
 * The details slot of a record page: named parts in order, each left out when empty, in one
 * <div class="agm-record__details">. The type's own details callable gives the part 'type'. Shared
 * parts (any registered type) are added with the 'agm_record_details_parts' filter
 * ( array $parts, WP_Post $post, array $type, array $context ), part name => HTML.
 * $context: 'kicker_source' ('field' | 'label') and 'header' (the compact header is shown).
 */
function agm_record_details( $post, $type ) {
	$kicker  = agm_record_kicker( $post, $type );
	$context = array(
		'kicker_source' => $kicker['source'],
		'header'        => agm_record_header_enabled( $post ),
	);
	$parts = array();
	if ( is_callable( $type['details'] ) ) {
		$out           = call_user_func( $type['details'], $post, $type, $context );
		$parts['type'] = is_string( $out ) ? $out : '';
	}
	$parts = (array) apply_filters( 'agm_record_details_parts', $parts, $post, $type, $context );
	$html  = '';
	foreach ( $parts as $part ) {
		if ( is_string( $part ) && '' !== trim( $part ) ) {
			$html .= $part;
		}
	}
	return '' === $html ? '' : '<div class="agm-record__details">' . $html . '</div>';
}

/**
 * Puts a part into the details parts just before the part named $before (at the end when that part
 * is missing). Used by the shared parts' filters so the order does not depend on hook order alone.
 */
function agm_record_details_insert( $parts, $name, $html, $before = 'type' ) {
	unset( $parts[ $name ] );
	$out  = array();
	$done = false;
	foreach ( $parts as $key => $value ) {
		if ( ! $done && $key === $before ) {
			$out[ $name ] = $html;
			$done         = true;
		}
		$out[ $key ] = $value;
	}
	if ( ! $done ) {
		$out[ $name ] = $html;
	}
	return $out;
}

/* ---------- Privacy: the consent date ---------- */

/**
 * The consent date is never part of a REST response.
 */
add_filter( 'rest_prepare_agm_people', function ( $response ) {
	if ( $response instanceof WP_REST_Response ) {
		$data = $response->get_data();
		unset( $data['consent_recorded'] );
		if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
			unset( $data['meta']['consent_recorded'] );
		}
		$response->set_data( $data );
	}
	return $response;
} );
