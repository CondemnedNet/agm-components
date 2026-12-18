<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ministries, serving teams and people as cards.
 *
 * [agm_cards source="ministries" type="team" audience="women,youth" limit="3" filter="audience"]
 * [agm_cards source="people" group="leader" limit="6"]
 * [agm_ministry key="youth"]
 * [agm_person key="jane-doe"]
 *
 * [agm_cards source="ministries"]
 * type      ministry | team   (default: both)
 * audience  one or more of all, women, men, youth, kids, families, separated by commas; keeps ministries
 *           that list at least one of them (default: every ministry)
 * limit     most cards to show (default: all)
 * filter    audience   adds a row of buttons above the grid that shows only the cards for one audience.
 *           The buttons appear only when JavaScript runs; without it every card stays visible.
 * Ministries are shown in their sort order, then by title. Cards use the media style and wide size unless
 * the shortcode sets style or size.
 *
 * [agm_cards source="people"]
 * group     one or more of pastor, staff, leader, member, separated by commas (default: everyone)
 * limit     most cards to show
 * Only people set to show on the website appear. Cards use the media style unless the shortcode sets one.
 *
 * [agm_ministry] / [agm_person]
 * key       the slug of the record. Shows one card; nothing when the record is not published
 *           (or, for a person, is not set to show on the website).
 * style, size, rounded, class   same as [agm_cards]
 */

/* ---------- Card sources ---------- */

add_filter( 'agm_cards_defaults', function ( $defaults, $source ) {
	if ( 'ministries' === $source ) {
		return array( 'style' => 'media', 'size' => 'wide' );
	}
	if ( 'people' === $source ) {
		return array( 'style' => 'media' );
	}
	return $defaults;
}, 10, 2 );

add_filter( 'agm_cards_source', function ( $cards, $source, $raw ) {
	if ( 'ministries' === $source ) {
		return agm_ministry_cards( $raw );
	}
	if ( 'people' === $source ) {
		return agm_person_cards( $raw );
	}
	return $cards;
}, 10, 3 );

/**
 * A comma separated attribute as a list of lowercase keys.
 */
function agm_ministries_list( $value ) {
	return array_values( array_filter( array_map( 'sanitize_key', explode( ',', (string) $value ) ) ) );
}

/**
 * The audiences ministries can have, key => label (the choice list of the audience field).
 */
function agm_ministry_audiences() {
	return agm_audience_choices(); // includes/schema.php
}

/**
 * Cards for source="ministries". Returns an array of cards (empty when nothing matches).
 */
function agm_ministry_cards( $raw ) {
	$type     = isset( $raw['type'] ) ? strtolower( trim( (string) $raw['type'] ) ) : '';
	$audience = isset( $raw['audience'] ) ? agm_ministries_list( $raw['audience'] ) : array();
	$limit    = isset( $raw['limit'] ) ? absint( $raw['limit'] ) : 0;
	if ( '' !== $type && ! in_array( $type, array( 'ministry', 'team' ), true ) ) {
		return array();
	}

	$cards = array();
	foreach ( agm_records_query( agm_pod_name( 'ministry' ) ) as $id ) {
		if ( '' !== $type && agm_ministry_type( $id ) !== $type ) {
			continue;
		}
		$audiences = array_values( array_unique( array_map( 'sanitize_key', (array) get_post_meta( $id, 'audience', false ) ) ) );
		if ( $audience && ! array_intersect( $audience, $audiences ) ) {
			continue;
		}
		$card = agm_ministry_card( $id );
		if ( $card ) {
			$card['data'] = array( 'audience' => implode( ' ', $audiences ) );
			$cards[]      = $card;
		}
		if ( $limit && count( $cards ) >= $limit ) {
			break;
		}
	}
	return $cards;
}

/**
 * The card of one ministry or team (a published record), or null.
 */
function agm_ministry_card( $id ) {
	$title = agm_cards_text( get_the_title( $id ) );
	$url   = agm_relative_permalink( $id );
	if ( '' === $title ) {
		return null;
	}
	return array(
		'title'       => $title,
		'image_id'    => (int) get_post_thumbnail_id( $id ),
		'image_style' => 'photo',
		'text'        => agm_cards_text( get_post_meta( $id, 'summary', true ) ),
		'url'         => $url,
		'button'      => '' !== $url ? 'Learn More' : '',
	);
}

/**
 * Cards for source="people": published people set to show on the website only.
 */
function agm_person_cards( $raw ) {
	$group = isset( $raw['group'] ) ? agm_ministries_list( $raw['group'] ) : array();
	$limit = isset( $raw['limit'] ) ? absint( $raw['limit'] ) : 0;

	$args = $group ? array( 'meta' => array( 'people_group' => $group ) ) : array();
	$cards = array();
	foreach ( agm_records_query( agm_pod_name( 'person' ), $args ) as $id ) {
		$card = agm_person_card( $id );
		if ( $card ) {
			$cards[] = $card;
		}
		if ( $limit && count( $cards ) >= $limit ) {
			break;
		}
	}
	return $cards;
}

/**
 * The card of one person, or null when they are not published and set to show on the website.
 */
function agm_person_card( $id ) {
	if ( ! agm_person_visible( $id ) ) {
		return null;
	}
	$title = agm_cards_text( get_the_title( $id ) );
	$url   = agm_relative_permalink( $id );
	if ( '' === $title ) {
		return null;
	}
	return array(
		'title'       => $title,
		'image_id'    => (int) get_post_thumbnail_id( $id ),
		'image_style' => 'square',
		'subtitle'    => agm_cards_text( get_post_meta( $id, 'role', true ) ),
		'url'         => $url,
		'button'      => '' !== $url ? 'Learn More' : '',
	);
}

/* ---------- One record ---------- */

/**
 * The published post of a type with this slug, or 0.
 */
function agm_ministries_post_by_key( $post_type, $key ) {
	$key = sanitize_title( $key );
	if ( '' === $key ) {
		return 0;
	}
	$ids = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'name'           => $key,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	return $ids ? (int) $ids[0] : 0;
}

/**
 * One card in a grid, for [agm_ministry] and [agm_person].
 */
function agm_single_record_card( $tag, $kind, $atts ) {
	$a = shortcode_atts( array(
		'key'     => '',
		'style'   => 'media',
		'size'    => 'ministry' === $kind ? 'wide' : 'default',
		'rounded' => '',
		'class'   => '',
	), $atts, $tag );

	if ( '' === trim( (string) $a['key'] ) ) {
		return agm_missing( $tag, 'needs key="slug"' );
	}
	$id = agm_ministries_post_by_key( agm_pod_name( $kind ), $a['key'] );
	if ( ! $id ) {
		return agm_missing( $tag, 'no published record "' . $a['key'] . '"' );
	}
	$card = 'ministry' === $kind ? agm_ministry_card( $id ) : agm_person_card( $id );
	if ( ! $card ) {
		return agm_missing( $tag, 'record "' . $a['key'] . '" cannot be shown' );
	}
	$a['style'] = agm_allowed( $a['style'], array( 'bordered', 'media' ), 'media' );
	$a['size']  = agm_allowed( $a['size'], array( 'default', 'wide' ), 'default' );
	return agm_render_cards_grid( array( agm_render_card( $card, array( 'style' => $a['style'], 'size' => $a['size'] ) ) ), $a );
}

add_shortcode( 'agm_ministry', function ( $atts ) {
	return agm_single_record_card( 'agm_ministry', 'ministry', $atts );
} );

add_shortcode( 'agm_person', function ( $atts ) {
	return agm_single_record_card( 'agm_person', 'person', $atts );
} );

/* ---------- Audience filter ---------- */

/**
 * filter="audience" on a ministries grid: a row of buttons (hidden until JavaScript runs), a live region
 * with the count, and the grid itself. The script is loaded only when a filter is on the page.
 */
add_filter( 'agm_cards_output', function ( $html, $cards, $raw ) {
	if ( ! is_array( $raw ) || 'ministries' !== ( isset( $raw['source'] ) ? sanitize_key( $raw['source'] ) : '' )
		|| 'audience' !== ( isset( $raw['filter'] ) ? strtolower( trim( (string) $raw['filter'] ) ) : '' ) ) {
		return $html;
	}

	$labels  = agm_ministry_audiences();
	$present = array();
	foreach ( (array) $cards as $card ) {
		$tokens = isset( $card['data']['audience'] ) ? preg_split( '/\s+/', trim( (string) $card['data']['audience'] ) ) : array();
		foreach ( $tokens as $token ) {
			if ( '' !== $token && 'all' !== $token && isset( $labels[ $token ] ) ) {
				$present[ $token ] = $labels[ $token ];
			}
		}
	}
	if ( ! $present ) {
		return $html;
	}

	wp_enqueue_script( 'agm-filter', AGM_COMPONENTS_URL . 'assets/agm-filter.js', array(), AGM_COMPONENTS_VERSION, true );

	$teams  = isset( $raw['type'] ) && 'team' === strtolower( trim( (string) $raw['type'] ) );
	$buttons = '<button type="button" class="agm-filter__button" data-filter="" aria-pressed="true">All</button>';
	foreach ( $present as $key => $label ) {
		$buttons .= '<button type="button" class="agm-filter__button" data-filter="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
	}

	return '<div class="agm-filter" data-agm-filter data-singular="' . ( $teams ? 'team' : 'ministry' ) . '" data-plural="' . ( $teams ? 'teams' : 'ministries' ) . '">'
		. '<div class="agm-filter__buttons" role="group" aria-label="Filter by audience" hidden>' . $buttons . '</div>'
		. '<div class="agm-filter__status" role="status" aria-live="polite"></div>'
		. $html
		. '</div>';
}, 10, 3 );
