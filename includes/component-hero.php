<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_hero image="2401" video="2405" video_webm="2406" heading="Welcome home"]Intro text.[/agm_hero]
 *
 * A full-width band: a still image or a self-hosted video as the background, an overlay, and real HTML
 * on top (a heading, an optional intro, up to two buttons).
 *
 * image          required. Attachment ID of an image: the still background, and the poster when there is a video.
 * video          optional. Attachment ID of an MP4 (video/mp4) from the media library.
 * video_webm     optional. Attachment ID of a WebM (video/webm), offered before the MP4. Needs a valid video.
 * heading        required. Plain text.
 * heading_level  auto | h1 | h2 | h3 (default auto: h1 when the theme shows no page title and this is the
 *                first auto hero on the page, otherwise h2)
 * (content)      optional intro: plain text, line breaks kept, other markup and shortcodes removed.
 * button1_page, button1_link, button1_label, button1_emphasis, button1_open  (and the same for button2_*)
 *                _page is a post ID; _link is an internal path ("/visit/") or the key of an AGM link (_page wins).
 *                _emphasis: primary | secondary | tertiary (button 1 defaults to primary, button 2 to secondary).
 *                _open: same | new-tab | modal.
 * overlay        60 | 70 | 80 | 90 (percent, default 70)
 * height         sm | md | lg (default md)
 * focus          center | top | bottom | left | right | top-left | top-right | bottom-left | bottom-right,
 *                or "X% Y%" (default center). Which part of the picture stays in view when it is cropped.
 * devices        no | yes (default no): play the video on phones and tablets
 * class          optional extra CSS classes
 * kicker         optional. Plain text: a small line above the heading.
 * scrim          no | yes (default no). yes: no flat overlay; the text sits at the bottom of the band on a
 *                gradient that darkens only the text area (white text 4.5:1 or better over a white photo).
 *
 * The page HTML never holds a video address in a src: the script adds the sources, and only when
 * playback is allowed. Without the script, or when playback is not allowed, visitors see the poster.
 *
 * Developers: filters agm_hero_heading_level and agm_hero_image_size.
 */
add_shortcode( 'agm_hero', 'agm_hero_shortcode' );

function agm_hero_shortcode( $atts, $content = '' ) {
	static $count = 0;
	static $auto  = 0;

	$defaults = array(
		'image'         => '',
		'video'         => '',
		'video_webm'    => '',
		'heading'       => '',
		'heading_level' => '',
		'overlay'       => '',
		'height'        => '',
		'focus'         => '',
		'devices'       => '',
		'class'         => '',
		'kicker'        => '',
		'scrim'         => '',
	);
	foreach ( array( 1, 2 ) as $n ) {
		foreach ( array( 'page', 'link', 'label', 'emphasis', 'open' ) as $field ) {
			$defaults[ 'button' . $n . '_' . $field ] = '';
		}
	}
	$a = shortcode_atts( $defaults, $atts, 'agm_hero' );

	$heading = agm_cards_text( $a['heading'] );
	if ( '' === $heading ) {
		return agm_missing( 'agm_hero', 'a hero needs a heading' );
	}
	$image_id = absint( $a['image'] );
	if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
		return agm_missing( 'agm_hero', 'a hero needs a background image (attachment ID of an image)' );
	}

	$notes = '';

	$video_mp4  = '';
	$video_webm = '';
	if ( '' !== trim( (string) $a['video'] ) ) {
		$video_mp4 = agm_hero_video_url( $a['video'], 'video/mp4' );
		if ( '' === $video_mp4 ) {
			$notes .= agm_missing( 'agm_hero', 'video "' . $a['video'] . '" is not an MP4 file in the media library; showing the image only' );
		}
	}
	if ( '' !== $video_mp4 && '' !== trim( (string) $a['video_webm'] ) ) {
		$video_webm = agm_hero_video_url( $a['video_webm'], 'video/webm' );
		if ( '' === $video_webm ) {
			$notes .= agm_missing( 'agm_hero', 'video_webm "' . $a['video_webm'] . '" is not a WebM file in the media library; ignored' );
		}
	}
	$has_video = '' !== $video_mp4;

	$overlay = agm_allowed( $a['overlay'], array( '60', '70', '80', '90' ), '70' );
	$height  = agm_allowed( $a['height'], array( 'sm', 'md', 'lg' ), 'md' );
	$focus   = agm_hero_focus( $a['focus'] );
	$devices = agm_allowed( $a['devices'], array( 'no', 'yes' ), 'no' );
	$scrim   = agm_allowed( $a['scrim'], array( 'no', 'yes' ), 'no' );

	// Heading level. The counter of auto heroes only moves when the level is "auto".
	$requested = agm_allowed( $a['heading_level'], array( 'auto', 'h1', 'h2', 'h3' ), 'auto' );
	$first_auto = false;
	if ( 'auto' === $requested ) {
		$first_auto = 0 === $auto;
		$auto++;
	}
	$level = agm_hero_heading_level( $requested, $first_auto );

	$count++;
	$id = 'agm-hero-' . $count . '-title';

	// Background picture (also the poster).
	$size   = agm_hero_image_size( $image_id );
	$poster = wp_get_attachment_image( $image_id, $size, false, array(
		'class'         => 'agm-hero__poster',
		'alt'           => '',
		'sizes'         => '100vw',
		'loading'       => 'eager',
		'fetchpriority' => 'high',
		'decoding'      => 'async',
	) );
	$media = '<div class="agm-hero__media" aria-hidden="true">' . $poster;
	if ( $has_video ) {
		$media .= '<video class="agm-hero__video" muted playsinline loop preload="none" tabindex="-1"'
			. ( '' !== $video_webm ? ' data-src-webm="' . esc_url( $video_webm ) . '"' : '' )
			. ' data-src-mp4="' . esc_url( $video_mp4 ) . '"></video>';
	}
	$media .= '</div>';

	$intro   = agm_hero_intro_html( $content );
	$buttons = agm_hero_buttons( $a );
	$notes  .= $buttons['notes'];

	$kicker = agm_cards_text( $a['kicker'] );
	$body   = '' !== $kicker ? '<p class="agm-hero__kicker">' . esc_html( $kicker ) . '</p>' : '';
	$body  .= '<' . $level . ' class="agm-hero__heading" id="' . esc_attr( $id ) . '">' . esc_html( $heading ) . '</' . $level . '>';
	if ( '' !== $intro ) {
		$body .= '<div class="agm-hero__intro">' . $intro . '</div>';
	}
	if ( '' !== $buttons['html'] ) {
		$body .= '<div class="agm-hero__actions">' . $buttons['html'] . '</div>';
	}

	$classes = array( 'agm-hero', 'agm-hero--' . $height, $has_video ? 'agm-hero--video' : 'agm-hero--image', 'agm-on-dark' );
	if ( 'yes' === $scrim ) {
		$classes[] = 'agm-hero--scrim';
	}
	foreach ( preg_split( '/\s+/', trim( (string) $a['class'] ) ) as $extra ) {
		$extra = sanitize_html_class( $extra );
		if ( '' !== $extra ) {
			$classes[] = $extra;
		}
	}

	$toggle = '';
	if ( $has_video ) {
		wp_enqueue_script( 'agm-hero' );
		$toggle = '<button type="button" class="agm-hero__toggle" hidden>'
			. '<span class="agm-hero__icon agm-hero__icon--pause">' . agm_icon( 'player-pause' ) . '</span>'
			. '<span class="agm-hero__icon agm-hero__icon--play">' . agm_icon( 'player-play' ) . '</span>'
			. '<span class="agm-sr-only agm-hero__toggle-label">Pause background video</span>'
			. '</button>'
			. '<span class="agm-sr-only agm-hero__status" role="status"></span>';
	}

	$html = '<section class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-labelledby="' . esc_attr( $id ) . '" data-agm-hero'
		. ' data-devices="' . esc_attr( $devices ) . '" data-breakpoint="' . esc_attr( agm_hero_breakpoint() ) . '"'
		. ' style="--agm-hero-overlay:' . esc_attr( (string) ( (int) $overlay / 100 ) ) . ';--agm-hero-focus:' . esc_attr( $focus ) . '">'
		. $media
		. '<div class="agm-hero__overlay" aria-hidden="true"></div>'
		. '<div class="agm-hero__content">' . $body . '</div>'
		. $toggle
		. '</section>';

	// wpautop turns line breaks inside shortcode output into <br> and <p>; send none.
	return str_replace( array( "\r", "\n" ), '', $html ) . $notes;
}

/**
 * Hero stylesheet on every front-end page (it is above the fold, so it must not arrive late); the
 * script is registered here and enqueued by the shortcode, for video heroes only.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-hero', AGM_COMPONENTS_URL . 'assets/agm-hero.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
	wp_register_script( 'agm-hero', AGM_COMPONENTS_URL . 'assets/agm-hero.js', array(), AGM_COMPONENTS_VERSION, true );
	wp_script_add_data( 'agm-hero', 'strategy', 'defer' );
} );

/**
 * With the asset roles (#13): hero images get the Hero role in the picker and in Where Used.
 * Without them the filter is never applied.
 */
add_filter( 'agm_asset_targets', function ( $targets ) {
	$targets   = is_array( $targets ) ? $targets : array();
	$targets[] = array( 'shortcode' => 'agm_hero', 'param' => 'image', 'slot' => 'hero' );
	return $targets;
} );

/**
 * Image size for the hero picture: the "hero" crop when the image has it (needs #13), else the full image.
 */
function agm_hero_image_size( $image_id ) {
	$size = function_exists( 'agm_asset_image_size' )
		? agm_asset_image_size( $image_id, 'hero', 'full' )
		: ( has_image_size( 'agm-hero' ) ? 'agm-hero' : 'full' );
	return apply_filters( 'agm_hero_image_size', $size, $image_id );
}

/**
 * URL of a media-library video of the given MIME type ('video/mp4' or 'video/webm'), or ''.
 */
function agm_hero_video_url( $id, $mime ) {
	$id = absint( $id );
	if ( ! $id || get_post_mime_type( $id ) !== $mime ) {
		return '';
	}
	$url = wp_get_attachment_url( $id );
	return $url ? (string) $url : '';
}

/**
 * Heading level: h1/h2/h3 as asked; "auto" gives h1 for the first auto hero when the theme (Osmosis) shows
 * no page title, otherwise h2.
 */
function agm_hero_heading_level( $requested, $first_auto = false ) {
	$requested = agm_allowed( $requested, array( 'auto', 'h1', 'h2', 'h3' ), 'auto' );
	if ( 'auto' !== $requested ) {
		$level = $requested;
	} else {
		$level = 'h2';
		if ( $first_auto && is_singular() && function_exists( 'grve_check_title_visibility' ) && ! grve_check_title_visibility() ) {
			$level = 'h1';
		}
	}
	return apply_filters( 'agm_hero_heading_level', $level, $requested );
}

/**
 * Focal point as "X% Y%". Names or two integers 0 to 100; anything else gives the centre.
 */
function agm_hero_focus( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$names = array(
		'center'       => '50% 50%',
		'top'          => '50% 0%',
		'bottom'       => '50% 100%',
		'left'         => '0% 50%',
		'right'        => '100% 50%',
		'top-left'     => '0% 0%',
		'top-right'    => '100% 0%',
		'bottom-left'  => '0% 100%',
		'bottom-right' => '100% 100%',
	);
	if ( isset( $names[ $value ] ) ) {
		return $names[ $value ];
	}
	if ( preg_match( '/^(\d{1,3})%\s+(\d{1,3})%$/', $value, $m ) && (int) $m[1] <= 100 && (int) $m[2] <= 100 ) {
		return (int) $m[1] . '% ' . (int) $m[2] . '%';
	}
	return '50% 50%';
}

/**
 * The buttons of a hero: array( 'html' => up to two buttons, 'notes' => editor comments for skipped ones ).
 */
function agm_hero_buttons( $a ) {
	$out = array( 'html' => '', 'notes' => '' );
	foreach ( array( 1, 2 ) as $n ) {
		$p    = 'button' . $n . '_';
		$page = trim( (string) $a[ $p . 'page' ] );
		$link = trim( (string) $a[ $p . 'link' ] );
		if ( '' === $page && '' === $link ) {
			continue;
		}
		$label = agm_cards_text( $a[ $p . 'label' ] );
		$ref   = array( 'label' => $label );
		if ( '' !== $page ) {
			$ref['page'] = $page;
		} elseif ( 0 === strpos( $link, '/' ) ) {
			$ref['href'] = $link;
		} else {
			$ref['key'] = $link;
		}
		$target = agm_link_target( $ref );
		if ( '' !== $target['error'] ) {
			$out['notes'] .= agm_missing( 'agm_hero', 'button ' . $n . ': ' . $target['error'] . '; button skipped' );
			continue;
		}
		$out['html'] .= agm_render_link( $target, array(
			'emphasis' => agm_allowed( $a[ $p . 'emphasis' ], agm_emphasis_levels(), 1 === $n ? 'primary' : 'secondary' ),
			'label'    => $label,
			'open'     => $a[ $p . 'open' ],
		) );
	}
	return $out;
}

/**
 * Intro text: line breaks kept, other markup and shortcodes removed, each line escaped.
 */
function agm_hero_intro_html( $content ) {
	$text = strip_shortcodes( (string) $content );
	$text = preg_replace( '#<br\s*/?>|</p>\s*<p[^>]*>|</div>\s*<div[^>]*>#i', "\n", $text );
	$text = wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
	$lines = array();
	foreach ( preg_split( '/\R/u', $text ) as $line ) {
		$line = trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', $line ) );
		if ( '' !== $line ) {
			$lines[] = esc_html( $line );
		}
	}
	return implode( '<br>', $lines );
}

/**
 * Widest screen (CSS length) treated as a phone or tablet. From the size-breakpoint-device token.
 */
function agm_hero_breakpoint() {
	$tokens = function_exists( 'agm_tokens' ) ? agm_tokens() : array();
	$value  = isset( $tokens['size-breakpoint-device'] ) ? (string) $tokens['size-breakpoint-device'] : '';
	return preg_match( '/^\d+(\.\d+)?(px|em)$/', $value ) ? $value : '1023px';
}
