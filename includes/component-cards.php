<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_cards style="media" size="wide" rounded="yes"]
 * [agm_card title="Faith" image="2369" link="/about/"]Keep Christ central in every aspect of life.[/agm_card]
 * [agm_card title="…Multiplies" label="Grace Multiplies" image="1285" image_style="photo" subtitle="Read Pastor Lou's Vision" page="1383" button="Envision Tomorrow"]Face the future together.[/agm_card]
 * [/agm_cards]
 *
 * A grid of equal-height cards. Only [agm_card] shortcodes inside are shown; any other text is ignored.
 *
 * [agm_cards]
 * class    optional extra CSS class on the grid
 * rounded  yes | no   (default yes: card corners use the radius-card token)
 * style    bordered | media   (default bordered; media = borderless white cards with the picture edge to edge,
 *          meant to sit on a light band)
 * button_emphasis  primary | secondary | tertiary (default secondary; see Emphasis in the README). The default for
 *          the buttons of all its cards, including cards from a source. A card can override it.
 * size     default | wide   (default: narrow cards, 260px at most; wide: 360px at most, for directory pages)
 * card_link  button | card   (default button, or the source's own: people link with the whole card). button: a button
 *          at the bottom of each card. card: no button; the title is the link and a click anywhere on the card opens
 *          it. Works with sources and with [agm_card] items. An unknown value counts as not set.
 * source   optional name of a data source (see the agm_cards_source filter). With a source there are no
 *          [agm_card] children; any other attributes are passed to the source.
 * skip     with a source: leaves out the first N cards of the grid's own order (default 0). Order of work: filter,
 *          sort, skip, then limit (the most cards in the grid after skipping).
 * show_more  with a source: N cards at first, and a Show More button that reveals N more each time (default: off).
 *          All cards are in the page, so without JavaScript all of them show.
 * text_picture        with a source: yes | no (default no). Cards with no featured image show a picture made from
 *          text (the card's picture_text), over text_picture_image, instead of a video thumbnail or placeholder.
 * text_picture_image  attachment ID of the background picture (default, or not an image: plain navy).
 * layout   grid | timeline   (default grid). timeline: the cards sit along a line, in the order they are entered,
 *          with the photo pinned behind each card. style and size are ignored. With a source it counts as grid.
 *
 * [agm_card]
 * title        required, shown as a heading (level 3). A leading or trailing "…" is kept together with its word.
 * label        optional accessible name for the title (aria-label), e.g. title="…Multiplies" label="Grace Multiplies"
 * image        optional attachment ID. The picture is decoration (empty alt text) and never a link.
 * image_style  icon | photo | square   (default icon: small framed picture; photo: 16:9; square: 1:1)
 * subtitle     optional line under the title
 * link         optional: an internal path starting with "/" or the key of an AGM link record
 * page         optional ID of a published page or post (wins over link)
 * button       optional button label (needs a link). Without a button the title itself becomes the link.
 *              Not shown when the grid's card_link is card.
 * button_emphasis  primary | secondary | tertiary (default secondary; see Emphasis in the README). Overrides the grid's.
 * icon         optional icon name from agm_icons(), shown above the title (unknown name: no icon)
 * icon_size    md (36px, default) | sm (30px)
 * open         same | new-tab | modal (modal: Church Center pop-up, Church Center links only)
 * marker       optional short plain text above the card, such as a number. Shown only in the timeline layout.
 * content      optional text. Line breaks are kept, other markup is removed. These components may sit
 *              in the text and render in place: [agm_contact], [agm_address], [agm_gathering], [agm_link].
 *
 * Developers: filters agm_cards_source (supply cards for a source), agm_cards_defaults (default style, size and
 * card_link per source) and agm_cards_output (change the finished grid). agm_render_card() and agm_render_cards_grid()
 * are the building blocks.
 */
// The text picture's background in the media picker and in Where Used.
add_filter( 'agm_asset_targets', function ( $targets ) {
	$targets   = is_array( $targets ) ? $targets : array();
	$targets[] = array( 'shortcode' => 'agm_cards', 'param' => 'text_picture_image', 'slot' => 'card_photo' );
	return $targets;
} );

add_shortcode( 'agm_cards', function ( $atts, $content = '' ) {
	$raw = is_array( $atts ) ? $atts : array();
	$a   = shortcode_atts( array(
		'class'   => '',
		'rounded' => '',
		'style'   => '',
		'size'    => '',
		'source'  => '',
		'button_emphasis' => '',
		'card_link' => '',
		'layout' => '',
		'skip' => '',
		'show_more' => '',
		'text_picture' => '',
		'text_picture_image' => '',
	), $raw, 'agm_cards' );

	$source = sanitize_key( $a['source'] );
	// An unknown value counts as not set, so the source's default can still fill it.
	$a['card_link'] = agm_allowed( $a['card_link'], array( 'button', 'card' ), '' );

	// Defaults a source asks for (such as media style) apply only to attributes the editor left out.
	if ( '' !== $source ) {
		$defaults = apply_filters( 'agm_cards_defaults', array(), $source, $raw );
		if ( is_array( $defaults ) ) {
			foreach ( array( 'style', 'size', 'rounded', 'button_emphasis', 'card_link' ) as $name ) {
				if ( '' === trim( (string) $a[ $name ] ) && isset( $defaults[ $name ] ) ) {
					$a[ $name ] = $defaults[ $name ];
				}
			}
		}
	}
	// The timeline is for hand-written cards; with a source it counts as grid.
	$a['layout'] = '' === $source ? agm_allowed( $a['layout'], array( 'grid', 'timeline' ), 'grid' ) : 'grid';
	$timeline    = 'timeline' === $a['layout'];
	if ( $timeline ) {
		$a['style'] = 'media';
		$a['size']  = 'default';
	}
	$a['style']   = agm_allowed( $a['style'], array( 'bordered', 'media' ), 'bordered' );
	$a['size']    = agm_allowed( $a['size'], array( 'default', 'wide' ), 'default' );
	$a['rounded'] = agm_allowed( $a['rounded'], array( 'yes', 'no' ), 'yes' );
	$ctx          = array(
		'style'           => $a['style'],
		'size'            => $a['size'],
		'button_emphasis' => agm_allowed( $a['button_emphasis'], agm_emphasis_levels(), $timeline ? 'tertiary' : 'secondary' ),
		'card_link'       => agm_allowed( $a['card_link'], array( 'button', 'card' ), 'button' ),
		'layout'          => $a['layout'],
	);

	// A data source supplies the cards.
	if ( '' !== $source ) {
		if ( 'yes' === agm_allowed( $a['text_picture'], array( 'yes', 'no' ), 'no' ) ) {
			$background          = absint( $a['text_picture_image'] );
			$ctx['text_picture'] = $background && agm_gallery_is_image( $background ) ? $background : 0;
		}
		$skip = max( 0, (int) $a['skip'] );
		$ask  = $raw;
		if ( $skip ) {
			$ask['skip'] = $skip; // For a source with a default or highest number of cards of its own.
			if ( isset( $raw['limit'] ) && absint( $raw['limit'] ) ) {
				$ask['limit'] = (string) ( absint( $raw['limit'] ) + $skip ); // The first $skip are dropped below.
			}
		}
		$cards = apply_filters( 'agm_cards_source', null, $source, $ask );
		if ( null === $cards ) {
			return agm_missing( 'agm_cards', 'unknown source "' . $source . '"' );
		}
		if ( $skip && is_array( $cards ) ) {
			$cards = array_slice( $cards, $skip );
		}
		if ( ! is_array( $cards ) || ! $cards ) {
			return agm_missing( 'agm_cards', 'source "' . $source . '" has nothing to show' );
		}
		$items = '';
		foreach ( $cards as $card ) {
			$items .= agm_render_card( (array) $card, $ctx );
		}
		return apply_filters( 'agm_cards_output', agm_render_cards_grid( array( $items ), $a ), $cards, $raw );
	}

	// WPBakery front-end editor: the content holds WPBakery's own wrapper around each child
	// (so each one can be edited) and an anchor for new ones. Keep it all as it is.
	$content = (string) $content;
	if ( false !== strpos( $content, 'vc_container_anchor' ) || ( function_exists( 'vc_is_page_editable' ) && vc_is_page_editable() ) ) {
		// A plain media grid: a timeline item is an <li>, which cannot sit in the editor's <div>.
		$a['layout'] = $ctx['layout'] = 'grid';
		agm_cards_context( $ctx );
		$inner = do_shortcode( $content );
		agm_cards_context( null );
		return '<div class="agm-cards agm-cards--editing' . agm_cards_modifier_classes( $a ) . '">' . $inner . '</div>';
	}

	// Only [agm_card] children count. Whatever the editor put between them (wpautop adds paragraphs
	// and line breaks) is dropped.
	$items = array();
	agm_cards_context( $ctx );
	if ( preg_match_all( '/' . get_shortcode_regex( array( 'agm_card' ) ) . '/s', $content, $m ) ) {
		foreach ( $m[0] as $shortcode ) {
			$html = trim( do_shortcode( $shortcode ) );
			if ( '' !== $html ) {
				$items[] = $html;
			}
		}
	}
	agm_cards_context( null );

	if ( ! $items ) {
		return agm_missing( 'agm_cards', 'no cards to show (add [agm_card] items or a source)' );
	}
	return apply_filters( 'agm_cards_output', agm_render_cards_grid( $items, $a ), array(), $raw );
} );

/**
 * [agm_card] on its own renders a grid with one card; inside [agm_cards] it renders the card only.
 */
add_shortcode( 'agm_card', function ( $atts, $content = '' ) {
	$a = shortcode_atts( array(
		'title'       => '',
		'label'       => '',
		'image'       => '',
		'image_style' => '',
		'subtitle'    => '',
		'link'        => '',
		'page'        => '',
		'button'      => '',
		'icon'        => '',
		'icon_size'   => '',
		'open'        => '',
		'button_emphasis' => '',
		'marker'      => '',
	), $atts, 'agm_card' );

	$title = agm_cards_text( $a['title'] );
	if ( '' === $title ) {
		return agm_missing( 'agm_card', 'a card needs a title' );
	}

	$note = '';
	$card = array(
		'title'       => $title,
		'label'       => agm_cards_text( $a['label'] ),
		'image_id'    => absint( $a['image'] ),
		'image_style' => $a['image_style'],
		'subtitle'    => agm_cards_text( $a['subtitle'] ),
		'body_html'   => agm_cards_body_html( $content ),
		'button'      => agm_cards_text( $a['button'] ),
		'icon'        => $a['icon'],
		'icon_size'   => $a['icon_size'],
		'open'        => $a['open'],
		'button_emphasis' => $a['button_emphasis'],
	);

	if ( '' !== trim( (string) $a['page'] ) || '' !== trim( (string) $a['link'] ) ) {
		$link = trim( (string) $a['link'] );
		$ref  = array(
			'page'  => $a['page'],
			'label' => '' !== $card['button'] ? $card['button'] : $title,
		);
		if ( '' !== $link && 0 === strpos( $link, '/' ) ) {
			$ref['href'] = $link;
		} else {
			$ref['key'] = $link;
		}
		$target = agm_link_target( $ref );
		if ( '' !== $target['error'] ) {
			$note = agm_missing( 'agm_card', $target['error'] );
		} else {
			$card['url'] = $target['url'];
		}
	}

	$ctx = agm_cards_context();
	if ( $ctx ) {
		if ( isset( $ctx['layout'] ) && 'timeline' === $ctx['layout'] ) {
			return agm_render_timeline_item( $card, $ctx, agm_cards_text( $a['marker'] ), $note );
		}
		return agm_render_card( $card, $ctx ) . $note;
	}
	$ctx = array(
		'style'           => 'bordered',
		'size'            => 'default',
		'button_emphasis' => 'secondary',
	);
	return agm_render_cards_grid( array( agm_render_card( $card, $ctx ) . $note ), array() );
} );

/**
 * One entry of the timeline layout: the pinned backdrop, the marker and the card are siblings in the <li>.
 */
function agm_render_timeline_item( array $card, array $ctx, $marker = '', $note = '' ) {
	$card['image_style']     = 'photo';
	$card['image_uncropped'] = true;
	$html = agm_render_card( $card, $ctx );
	if ( '' === $html ) {
		return $note;
	}
	return '<li class="agm-timeline__item">' . agm_timeline_backdrop_html( isset( $card['image_id'] ) ? $card['image_id'] : 0 )
		. ( '' !== $marker ? '<div class="agm-timeline__marker">' . esc_html( $marker ) . '</div>' : '' ) . $html . $note . '</li>';
}

/**
 * The same photo again, behind the card. One small file, no srcset: the browser would pick a screen-wide one.
 * Loaded at once, at low priority: Chromium counts only the clipped part, so a lazy backdrop would start loading
 * when its card is already on the screen. Both attributes are written out so that WordPress adds none of its own.
 */
function agm_timeline_backdrop_html( $image_id ) {
	$src = $image_id ? wp_get_attachment_image_src( $image_id, agm_cards_uncropped_size( $image_id ) ) : false;
	if ( ! $src ) {
		return '';
	}
	return '<div class="agm-timeline__backdrop" aria-hidden="true"><img alt="" src="' . esc_url( $src[0] ) . '" loading="eager" fetchpriority="low" decoding="async" /></div>';
}

/**
 * The smallest uncropped size an image has, about 768px wide or more.
 */
function agm_cards_uncropped_size( $image_id ) {
	$meta = wp_get_attachment_metadata( $image_id );
	foreach ( array( 'medium_large', 'large' ) as $size ) {
		if ( ! empty( $meta['sizes'][ $size ] ) ) {
			return $size;
		}
	}
	return 'full';
}

/**
 * The style and size of the [agm_cards] being rendered, so its [agm_card] children know them.
 * Call with an array to set, null to clear; without an argument it returns the current value.
 */
function agm_cards_context( $set = false ) {
	static $ctx = null;
	if ( false !== $set ) {
		$ctx = $set;
	}
	return $ctx;
}

/**
 * One line of plain text from a shortcode attribute or from its content: markup removed, entities
 * decoded (WPBakery stores &#8230; and the like), whitespace collapsed.
 */
function agm_cards_text( $value ) {
	$value = wp_strip_all_tags( html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ), true );
	return trim( preg_replace( '/\s+/u', ' ', $value ) );
}

/**
 * The HTML of a card's text (#8): text lines (line breaks kept, other markup removed, escaped) and the
 * allowed AGM components rendered in place, each in its own <div> so wpautop never wraps them in <p>.
 */
function agm_cards_body_html( $content ) {
	$content = (string) $content;
	if ( '' === trim( $content ) ) {
		return '';
	}
	$allowed = apply_filters( 'agm_card_body_shortcodes', array( 'agm_contact', 'agm_address', 'agm_gathering', 'agm_link' ) );
	$html    = '';
	$pos     = 0;
	preg_match_all( '/' . get_shortcode_regex( $allowed ) . '/s', $content, $m, PREG_OFFSET_CAPTURE );
	foreach ( $m[0] as $match ) {
		$html .= agm_cards_body_text( substr( $content, $pos, $match[1] - $pos ) );
		$out   = trim( do_shortcode( $match[0] ) );
		if ( '' !== $out ) {
			$html .= '<div class="agm-card__component">' . $out . '</div>';
		}
		$pos = $match[1] + strlen( $match[0] );
	}
	$html .= agm_cards_body_text( substr( $content, $pos ) );
	return $html;
}

/**
 * Text lines of a card body: line breaks kept, other markup and shortcodes removed, each line escaped.
 */
function agm_cards_body_text( $text ) {
	$text  = strip_shortcodes( (string) $text );
	$text  = preg_replace( '#<br\s*/?>|</p>\s*<p[^>]*>|</div>\s*<div[^>]*>#i', "\n", $text );
	$text  = wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
	$lines = array();
	foreach ( preg_split( '/\R/u', $text ) as $line ) {
		$line = trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', $line ) );
		if ( '' !== $line ) {
			$lines[] = esc_html( $line );
		}
	}
	return $lines ? '<div class="agm-card__text">' . implode( '<br>', $lines ) . '</div>' : '';
}

/**
 * Keep an ellipsis (U+2026) at the start or end of a title together with the word next to it, using
 * U+2060 WORD JOINER, so "…Transforms" never wraps with the dots alone on a line.
 */
function agm_cards_title_html( $title ) {
	$title = (string) $title;
	$title = preg_replace( '/^(\x{2026})(?=[^\s\x{2060}])/u', "$1\u{2060}", $title );
	$title = preg_replace( '/(?<=[^\s\x{2060}])(\x{2026})$/u', "\u{2060}$1", $title );
	return str_replace( "\u{2060}", '&#8288;', esc_html( $title ) );
}

/**
 * Modifier classes of the grid (leading space), from the normalised attributes.
 */
function agm_cards_modifier_classes( $a ) {
	$classes = '';
	if ( isset( $a['style'] ) && 'media' === $a['style'] ) {
		$classes .= ' agm-cards--media';
	}
	if ( isset( $a['layout'] ) && 'timeline' === $a['layout'] ) {
		$classes .= ' agm-cards--timeline';
	}
	if ( isset( $a['size'] ) && 'wide' === $a['size'] ) {
		$classes .= ' agm-cards--wide';
	}
	if ( isset( $a['rounded'] ) && 'no' === $a['rounded'] ) {
		$classes .= ' agm-cards--square-corners';
	}
	if ( ! empty( $a['class'] ) ) {
		foreach ( preg_split( '/\s+/', (string) $a['class'] ) as $class ) {
			if ( '' !== sanitize_html_class( $class ) ) {
				$classes .= ' ' . sanitize_html_class( $class );
			}
		}
	}
	return $classes;
}

/**
 * The grid around finished cards.
 *
 * $cards_html: array of card HTML strings. $atts: style, size, rounded, class, layout (normalised or not).
 * layout=timeline: the grid is an <ol> and each entry of $cards_html is an <li> (agm_render_timeline_item()).
 */
function agm_render_cards_grid( array $cards_html, array $atts ) {
	$atts = array(
		'style'   => agm_allowed( isset( $atts['style'] ) ? $atts['style'] : '', array( 'bordered', 'media' ), 'bordered' ),
		'size'    => agm_allowed( isset( $atts['size'] ) ? $atts['size'] : '', array( 'default', 'wide' ), 'default' ),
		'rounded' => agm_allowed( isset( $atts['rounded'] ) ? $atts['rounded'] : '', array( 'yes', 'no' ), 'yes' ),
		'class'   => isset( $atts['class'] ) ? $atts['class'] : '',
		'layout'  => agm_allowed( isset( $atts['layout'] ) ? $atts['layout'] : '', array( 'grid', 'timeline' ), 'grid' ),
	);
	$classes = 'agm-cards' . agm_cards_modifier_classes( $atts );
	// role="list": Safari with VoiceOver drops list semantics when list-style is none.
	$html = 'timeline' === $atts['layout']
		? '<ol class="' . $classes . '" role="list">' . implode( '', $cards_html ) . '</ol>'
		: '<div class="' . $classes . '">' . implode( '', $cards_html ) . '</div>';
	return str_replace( array( "\r", "\n" ), '', $html );
}

/**
 * How a card's link opens: extra attributes for the <a>, and the note for screen readers ('' for the same tab).
 * Email, phone and text links always open in the same tab.
 */
function agm_cards_open( $open, $url ) {
	if ( agm_link_opens_app( $url ) ) {
		return array( 'attrs' => '', 'note' => '' );
	}
	$open = agm_allowed( $open, array( 'same', 'new-tab', 'modal' ), 'same' );
	if ( 'modal' === $open && agm_is_church_center( $url ) ) {
		agm_enqueue_church_center_modal( true );
		return array( 'attrs' => ' data-open-in-church-center-modal="true"', 'note' => '' );
	}
	if ( 'new-tab' === $open ) {
		return array( 'attrs' => ' target="_blank" rel="noopener"', 'note' => ' (opens in a new tab)' );
	}
	return array( 'attrs' => '', 'note' => '' );
}

/**
 * One card.
 *
 * $card: title, label, image_id | image_url (+ image_alt, default empty), image_style (icon|photo|square),
 *        subtitle, text (plain), body_html (ready-made, from agm_cards_body_html), icon, icon_size (md|sm),
 *        open (same|new-tab|modal), meta (array of ready-made inline HTML strings, each shown on its own line),
 *        url, button, button_emphasis (primary|secondary|tertiary, default from $ctx), classes (array),
 *        data (array of data-* name => value), placeholder (null | array( 'image_id' => ID ) |
 *        array( 'initials' => 'AB' )): shown when the card has no picture. image_uncropped (bool, default false):
 *        a photo picture uses an uncropped size instead of the card crop. picture_text (plain): the words of the
 *        text picture, used only when $ctx has text_picture.
 * $ctx:  style (bordered|media), size (default|wide), button_emphasis (primary|secondary|tertiary, default secondary),
 *        card_link (button|card, default button). card: no button; the title is the link and covers the whole card
 *        (CSS). Without a url the card does not change. layout (grid|timeline, default grid): timeline puts the card's
 *        title into the button's accessible name. text_picture (int, absent = off): the background attachment ID (0 =
 *        plain) of the text picture, which comes after the card's own image and before image_url and the placeholder.
 * $card also takes record_id (default 0): the post ID of the record it stands for; people who may edit it get an Edit link.
 * Returns '' when the card has no title.
 */
function agm_render_card( array $card, array $ctx ) {
	$card = wp_parse_args( $card, array(
		'title'       => '',
		'label'       => '',
		'image_id'    => 0,
		'image_url'   => '',
		'image_alt'   => '',
		'picture_text' => '',
		'image_style' => '',
		'subtitle'    => '',
		'text'        => '',
		'body_html'   => '',
		'icon'        => '',
		'icon_size'   => '',
		'open'        => '',
		'meta'        => array(),
		'url'         => '',
		'button'      => '',
		'button_emphasis' => '',
		'classes'     => array(),
		'data'        => array(),
		'placeholder' => null,
		'image_uncropped' => false,
		'record_id'   => 0,
	) );
	$media = isset( $ctx['style'] ) && 'media' === $ctx['style'];

	$title = trim( (string) $card['title'] );
	if ( '' === $title ) {
		return '';
	}

	$url = '' !== trim( (string) $card['url'] ) ? esc_url( $card['url'] ) : '';

	// Image. Always decoration: the title and the button carry the meaning, and the picture is never a link.
	$image_style = agm_allowed( $card['image_style'], array( 'icon', 'photo', 'square' ), 'icon' );
	$image       = '';
	$text        = isset( $ctx['text_picture'] ) ? trim( (string) $card['picture_text'] ) : '';
	$with_text   = false;
	if ( '' !== $text ) {
		$image = agm_cards_image_html( array_merge( $card, array( 'image_url' => '' ) ), $image_style ); // The card's own image only.
		if ( '' === $image ) {
			$with_text   = true;
			$image_style = 'icon' === $image_style ? 'photo' : $image_style; // The small icon frame cannot hold text.
			$image       = agm_text_picture_html( $text, (int) $ctx['text_picture'], $image_style, agm_cards_text( $title ) === $text );
		}
	} else {
		$image = agm_cards_image_html( $card, $image_style );
	}
	$placeholder = '';
	if ( '' === $image && is_array( $card['placeholder'] ) ) {
		$placeholder = isset( $card['placeholder']['image_id'] )
			? agm_cards_image_html( array( 'image_id' => $card['placeholder']['image_id'], 'image_url' => '', 'image_alt' => '' ), $image_style )
			: agm_initials_html( isset( $card['placeholder']['initials'] ) ? (string) $card['placeholder']['initials'] : '' );
		$image = $placeholder;
	}
	$has_image = '' !== $image;

	$classes = array( 'agm-card', $has_image ? 'agm-card--' . $image_style : 'agm-card--noimage' );
	if ( '' !== $placeholder ) {
		$classes[] = 'agm-card--placeholder';
	}
	if ( $with_text ) {
		$classes[] = 'agm-card--text-picture';
	}
	foreach ( (array) $card['classes'] as $class ) {
		if ( '' !== sanitize_html_class( $class ) ) {
			$classes[] = sanitize_html_class( $class );
		}
	}

	// Title: a link when the card has a link but no button.
	$button = agm_cards_text( $card['button'] );
	$fallback = agm_allowed( isset( $ctx['button_emphasis'] ) ? $ctx['button_emphasis'] : '', agm_emphasis_levels(), 'secondary' );
	$emphasis = agm_allowed( $card['button_emphasis'], agm_emphasis_levels(), $fallback );
	$heading = agm_obfuscate_emails( agm_cards_title_html( $title ), $url );
	$whole = '' !== $url && 'card' === agm_allowed( isset( $ctx['card_link'] ) ? $ctx['card_link'] : '', array( 'button', 'card' ), 'button' );
	$label = trim( (string) $card['label'] );
	if ( $whole ) {
		// The whole card is the click area of the title's link (CSS). No button.
		$button    = '';
		$open      = agm_cards_open( $card['open'], $url );
		$name      = '' !== $label || '' !== $open['note'] ? ( '' !== $label ? $label : $title ) . $open['note'] : '';
		$heading   = '<a class="agm-card__link" href="' . $url . '"' . $open['attrs'] . ( '' !== $name ? ' aria-label="' . agm_obfuscate_emails( esc_attr( $name ), $url ) . '"' : '' ) . '>' . $heading . '</a>'
			. '<span class="agm-card__arrow" aria-hidden="true">&#160;&#8594;</span>';
		$classes[] = 'agm-card--link';
	} elseif ( '' !== $url && '' === $button ) {
		$heading = '<a href="' . $url . '">' . $heading . '</a>';
	}
	$h3 = '<h3 class="agm-card__title"' . ( ! $whole && '' !== $label ? ' aria-label="' . agm_obfuscate_emails( esc_attr( $card['label'] ), $url ) . '"' : '' ) . '>' . $heading . '</h3>';

	$rest = '';
	// Not the words the text picture already shows: they would be read twice.
	if ( '' !== trim( (string) $card['subtitle'] ) && ! ( $with_text && trim( (string) $card['subtitle'] ) === $text ) ) {
		$rest .= '<div class="agm-card__subtitle">' . esc_html( $card['subtitle'] ) . '</div>';
	}
	foreach ( (array) $card['meta'] as $meta ) {
		if ( '' !== trim( (string) $meta ) ) {
			$rest .= '<div class="agm-card__meta">' . wp_kses( $meta, array(
				'time' => array( 'datetime' => true ),
				'span' => array( 'class' => true ),
				'a'    => array( 'href' => true ),
			) ) . '</div>';
		}
	}
	if ( '' !== trim( (string) $card['text'] ) ) {
		$rest .= '<div class="agm-card__text">' . esc_html( $card['text'] ) . '</div>';
	}
	$rest .= (string) $card['body_html'];
	if ( '' !== $url && '' !== $button ) {
		$open   = agm_cards_open( $card['open'], $url );
		$suffix = '' !== $open['note'] ? '<span class="agm-sr-only">' . $open['note'] . '</span>' : '';
		$attrs  = $open['attrs'];
		// Timeline buttons usually share one label, so the name includes the title. aria-label and not hidden
		// text: Chromium reads hidden text in a flex button as "Label : Title".
		if ( isset( $ctx['layout'] ) && 'timeline' === $ctx['layout'] ) {
			$attrs .= ' aria-label="' . agm_obfuscate_emails( esc_attr( $button . ': ' . ( '' !== $label ? $label : $title ) . $open['note'] ), $url ) . '"';
			$suffix = '';
		}
		$rest .= '<div class="agm-card__action"><a class="' . esc_attr( agm_button_classes( $emphasis, 'sm' ) ) . '" href="' . $url . '"' . $attrs . '>' . agm_obfuscate_emails( esc_html( $button ), $url ) . $suffix . '</a></div>';
	}

	$icon = agm_icon( $card['icon'] );
	if ( '' !== $icon ) {
		$size = agm_allowed( $card['icon_size'], array( 'md', 'sm' ), 'md' );
		$h3   = '<div class="agm-card__icon agm-card__icon--' . $size . '">' . $icon . '</div>' . $h3;
		$classes[] = 'agm-card--has-icon';
	}

	// For signed-in people who may edit the record; '' for everyone else (includes/edit-links.php).
	$edit = $card['record_id'] ? agm_record_edit_link( (int) $card['record_id'] ) : '';
	if ( '' !== $edit && $has_image && ( $media || ! in_array( 'agm-card--icon', $classes, true ) ) ) {
		$image .= $edit; // In the corner of the picture.
		$edit   = '';
	}

	if ( $media ) {
		$inner = ( $has_image ? '<div class="agm-card__media">' . $image . '</div>' : '' )
			. '<div class="agm-card__body">' . $h3 . $rest . '</div>';
	} else {
		$inner = $h3 . ( $has_image ? '<div class="agm-card__media">' . $image . '</div>' : '' ) . $rest;
	}
	$inner .= $edit; // No picture, or a small icon: in the corner of the card.

	$data = '';
	foreach ( (array) $card['data'] as $name => $value ) {
		$name = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) $name ) );
		if ( '' !== $name && is_scalar( $value ) ) {
			$data .= ' data-' . $name . '="' . esc_attr( (string) $value ) . '"';
		}
	}

	return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $data . '>' . $inner . '</div>';
}

/**
 * A picture made from text: the words over the background attachment ($image_id, 0 = plain navy). The words are real
 * text, read by screen readers, because the card shows them nowhere else; $hidden when they repeat the title.
 */
function agm_text_picture_html( $text, $image_id, $image_style, $hidden ) {
	$img = $image_id ? agm_cards_image_html( array( 'image_id' => $image_id, 'image_url' => '', 'image_alt' => '' ), $image_style, 'agm-text-picture__img' ) : '';
	return '<span class="agm-text-picture"' . ( $hidden ? ' aria-hidden="true"' : '' ) . '>' . $img
		. '<span class="agm-text-picture__text">' . esc_html( $text ) . '</span></span>';
}

/**
 * The <img> of a card, or '' when there is no usable picture.
 */
function agm_cards_image_html( $card, $image_style, $class = 'agm-card__img' ) {
	$id = absint( $card['image_id'] );
	if ( $id ) {
		$attr = array(
			'alt'      => '',
			'loading'  => 'lazy',
			'class'    => $class,
			'decoding' => 'async',
		);
		$has_sizes = function_exists( 'agm_asset_image_size' );
		if ( 'photo' === $image_style && ! empty( $card['image_uncropped'] ) ) {
			$size          = agm_cards_uncropped_size( $id );
			$attr['sizes'] = '(max-width: 759px) 88vw, 500px';
		} elseif ( 'photo' === $image_style ) {
			$sizes = wp_get_registered_image_subsizes();
			$size  = isset( $sizes['grve-image-small-rect-horizontal'] ) ? 'grve-image-small-rect-horizontal' : 'medium_large';
			if ( $has_sizes ) {
				$size          = agm_asset_image_size( $id, 'card_photo', $size );
				$attr['sizes'] = '(max-width: 600px) 92vw, 360px';
			}
		} elseif ( 'square' === $image_style && $has_sizes ) {
			$size          = agm_asset_image_size( $id, 'person_photo', 'medium' );
			$attr['sizes'] = '(max-width: 600px) 92vw, 360px';
		} else {
			$size = 'medium';
		}
		return wp_get_attachment_image( $id, $size, false, $attr );
	}
	$src = '' !== trim( (string) $card['image_url'] ) ? esc_url( $card['image_url'] ) : '';
	if ( '' !== $src ) {
		return '<img class="' . esc_attr( $class ) . '" src="' . $src . '" alt="' . esc_attr( $card['image_alt'] ) . '" loading="lazy" decoding="async" />';
	}
	return '';
}
