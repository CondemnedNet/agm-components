<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Record cards: the cards of any type in the record registry (includes/records.php), and the page
 * details of ministries and people.
 *
 * [agm_cards source="ministries" type="team" audience="women,youth" category="care" limit="3" filter="audience"]
 * [agm_cards source="people" group="leader" filter="category" button="Meet them"]
 * [agm_ministry key="youth"]
 * [agm_person key="jane-doe"]
 *
 * [agm_cards source="..."]   source is ministries, people, or the source name of any type added to the registry.
 * category  one or more category slugs, separated by commas; keeps records in at least one of them
 *           (any type that uses categories; default: all). A parent category includes all its children.
 * limit     most cards to show (default: all)
 * button    the button label on every card (default: the type's own, "Learn More"); not shown with card_link card
 * card_link button | card   how each card links (default: the type's own, people card, others button)
 * filter    category | audience | group   adds a row of buttons above the grid that shows only the cards for
 *           one value. category works for every type that uses categories, audience for ministries, group
 *           for people. The buttons appear only when JavaScript runs; without it every card stays visible.
 *           More facets can be added with the agm_card_facets filter (includes/component-filter.php).
 * Records are shown in their sort order, then by title. Records that are not set to show on the website
 * are left out. Cards use the type's own style and size unless the shortcode sets them (ministries: media,
 * wide; people: media).
 *
 * [agm_cards source="ministries"]
 * type      ministry | team   (default: both)
 * audience  one or more audience slugs (AGM Components > Audiences), separated by commas; keeps ministries
 *           ticked for at least one of them (default: every ministry). "all" means every ministry.
 *
 * [agm_cards source="people"]
 * group     one or more of pastor, staff, leader, member, separated by commas (default: everyone)
 *
 * [agm_ministry] / [agm_person]
 * key       the slug of the record. Shows one card; nothing when the record is not published
 *           (or is not set to show on the website).
 * style, size, rounded, class   same as [agm_cards]
 * card_link   button | card   (default: the type's own, ministries button, people card; see [agm_cards])
 */

/* ---------- Card sources ---------- */

add_filter( 'agm_cards_defaults', function ( $defaults, $source ) {
	$type = agm_record_type_by_source( $source );
	if ( $type && $type['generic'] ) {
		return array( 'style' => $type['card']['style'], 'size' => $type['card']['size'], 'card_link' => $type['card']['link'] );
	}
	return $defaults;
}, 10, 2 );

add_filter( 'agm_cards_source', function ( $cards, $source, $raw ) {
	if ( null !== $cards ) {
		return $cards;
	}
	$type = agm_record_type_by_source( $source );
	if ( $type && $type['generic'] ) {
		return agm_record_cards( $type, $raw );
	}
	return $cards;
}, 10, 3 );

/**
 * A comma separated attribute as a list of lowercase keys.
 */
function agm_list_attr( $value ) {
	return array_values( array_filter( array_map( 'sanitize_key', explode( ',', (string) $value ) ) ) );
}

/**
 * Cards for a registered type. Returns an array of cards (empty when nothing matches).
 * Cards follow agm_records_query() order; a grid naming a parent category is grouped as Previous / Next
 * (agm_category_group_ranks()), with `limit` after ordering.
 */
function agm_record_cards( $type, $raw ) {
	$limit   = isset( $raw['limit'] ) ? absint( $raw['limit'] ) : 0;
	$subtype = '';
	if ( ! empty( $type['subtypes']['attribute'] ) && isset( $raw[ $type['subtypes']['attribute'] ] ) && '' !== trim( (string) $raw[ $type['subtypes']['attribute'] ] ) ) {
		$subtype = strtolower( trim( (string) $raw[ $type['subtypes']['attribute'] ] ) );
		if ( ! isset( $type['subtypes']['values'][ $subtype ] ) ) {
			return array();
		}
	}

	// Facets the shortcode narrows by (audience="women", group="staff", category="slug"). Narrowing has no
	// wildcard; a facet's 'any' value (audience="all") switches narrowing by that facet off.
	$facets = agm_card_facets_for( $type );
	$narrow   = array();
	$ranks    = array();
	$rank_key = '';
	foreach ( $facets as $key => $facet ) {
		if ( isset( $raw[ $key ] ) && agm_list_attr( $raw[ $key ] ) ) {
			$named = agm_list_attr( $raw[ $key ] );
			if ( ! empty( $facet['any'] ) && in_array( $facet['any'], $named, true ) ) {
				continue;
			}
			$list = $named;
			if ( ! empty( $facet['expand'] ) && is_callable( $facet['expand'] ) ) {
				// Sanitised like the records' values they are compared with.
				$list = array_map( 'sanitize_key', (array) call_user_func( $facet['expand'], $list, $type ) );
			}
			$narrow[ $key ] = $list;
			if ( ! $ranks && ! empty( $facet['rank'] ) && is_callable( $facet['rank'] ) ) {
				$ranks    = array_map( 'intval', (array) call_user_func( $facet['rank'], $named, $type ) );
				$rank_key = $ranks ? $key : '';
			}
		}
	}

	$cards = array();
	$sort  = array(); // With $ranks: array( group rank, index in $cards ) per card.
	foreach ( agm_records_query( $type['post_type'] ) as $id ) {
		if ( ! agm_record_visible( $id ) ) {
			continue;
		}
		if ( '' !== $subtype && agm_record_subtype( $id, $type ) !== $subtype ) {
			continue;
		}
		$values = array();
		foreach ( $facets as $key => $facet ) {
			$values[ $key ] = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) call_user_func( $facet['values'], $id, $type ) ) ) ) );
		}
		foreach ( $narrow as $key => $wanted ) {
			if ( ! array_intersect( $wanted, $values[ $key ] ) ) {
				continue 2;
			}
		}
		$card = agm_record_card( $id, $type, $raw );
		if ( $card ) {
			$card['data'] = array();
			foreach ( $values as $key => $list ) {
				if ( $list || ! empty( $facets[ $key ]['keep_empty'] ) ) {
					$card['data'][ $key ] = implode( ' ', $list );
				}
			}
			if ( $ranks ) {
				$rank = PHP_INT_MAX;
				foreach ( $values[ $rank_key ] as $value ) {
					if ( isset( $ranks[ $value ] ) ) {
						$rank = min( $rank, $ranks[ $value ] );
					}
				}
				$sort[] = array( $rank, count( $cards ) );
			}
			$cards[] = $card;
		}
		if ( ! $ranks && $limit && count( $cards ) >= $limit ) {
			break;
		}
	}
	if ( $ranks ) {
		usort( $sort, function ( $a, $b ) {
			return $a[0] !== $b[0] ? $a[0] <=> $b[0] : $a[1] <=> $b[1];
		} );
		$ordered = array();
		foreach ( $sort as $one ) {
			$ordered[] = $cards[ $one[1] ];
		}
		$cards = $limit ? array_slice( $ordered, 0, $limit ) : $ordered;
	}
	return $cards;
}

/**
 * The card of one record of a registered type, or null when it has no title or is not shown.
 */
function agm_record_card( $id, $type, $raw = array() ) {
	if ( ! $type || ! agm_record_visible( $id ) ) {
		return null;
	}
	$title = agm_cards_text( get_the_title( $id ) );
	if ( '' === $title ) {
		return null;
	}
	$subtitle = '';
	foreach ( $type['card']['subtitle'] as $name ) {
		$subtitle = agm_cards_text( agm_record_field( $id, $type, $name ) );
		if ( '' !== $subtitle ) {
			break;
		}
	}
	$url    = agm_relative_permalink( $id );
	$button = isset( $raw['button'] ) ? agm_cards_text( $raw['button'] ) : '';
	$card = array(
		'title'       => $title,
		'record_id'   => (int) $id,
		'image_id'    => (int) get_post_thumbnail_id( $id ),
		'image_style' => $type['card']['image_style'],
		'subtitle'    => $subtitle,
		'text'        => agm_cards_text( agm_record_field( $id, $type, 'summary' ) ),
		'url'         => $url,
		'button'      => '' !== $url ? ( '' !== $button ? $button : $type['card']['button'] ) : '',
	);
	$card['picture_text'] = agm_record_picture_text( $id, $type ); // Shown only with text_picture="yes".
	$placeholder = agm_record_placeholder( $id, $type );
	if ( $placeholder ) {
		$card['placeholder'] = $placeholder; // Used by agm_render_card() only when there is no picture.
	}
	return $card;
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
	$type = agm_record_type( agm_pod_name( $kind ) );
	$a    = shortcode_atts( array(
		'key'     => '',
		'style'   => 'media',
		'size'    => $type ? $type['card']['size'] : 'default',
		'rounded' => '',
		'class'   => '',
		'card_link' => '',
	), $atts, $tag );

	if ( '' === trim( (string) $a['key'] ) ) {
		return agm_missing( $tag, 'needs key="slug"' );
	}
	$id = agm_ministries_post_by_key( agm_pod_name( $kind ), $a['key'] );
	if ( ! $id ) {
		return agm_missing( $tag, 'no published record "' . $a['key'] . '"' );
	}
	$card = agm_record_card( $id, $type );
	if ( ! $card ) {
		return agm_missing( $tag, 'record "' . $a['key'] . '" cannot be shown' );
	}
	$a['style'] = agm_allowed( $a['style'], array( 'bordered', 'media' ), 'media' );
	$a['size']  = agm_allowed( $a['size'], array( 'default', 'wide' ), 'default' );
	$link       = agm_allowed( $a['card_link'], array( 'button', 'card' ), $type ? $type['card']['link'] : 'button' );
	return agm_render_cards_grid( array( agm_render_card( $card, array( 'style' => $a['style'], 'size' => $a['size'], 'card_link' => $link ) ) ), $a );
}

add_shortcode( 'agm_ministry', function ( $atts ) {
	return agm_single_record_card( 'agm_ministry', 'ministry', $atts );
} );

add_shortcode( 'agm_person', function ( $atts ) {
	return agm_single_record_card( 'agm_person', 'person', $atts );
} );

/* ---------- Page details ---------- */

/**
 * The type-specific part of a ministry's page (the details slot of the shared record page): meeting
 * time, leaders, contact and the sign-up button.
 * Signature of every details renderer: ( WP_Post $post, array $type, array $context ): HTML.
 * $context: 'kicker_source' ('field' | 'label') and 'header' (the compact header is shown).
 */
function agm_ministry_details( $post, $type, $context ) {
	$pod = function_exists( 'pods' ) ? pods( $post->post_type, $post->ID ) : null;
	if ( ! $pod ) {
		return '';
	}
	$ministry_type = agm_record_subtype( $post->ID, $type );
	$html          = '';

	$gathering = agm_get_record_by_id( 'gathering', agm_related_id( $pod, 'gathering' ) );
	if ( $gathering ) {
		$html .= '<div class="agm-record__meeting">' . agm_render_gathering( $gathering, array( 'format' => 'card' ) ) . '</div>';
	}

	$leaders = '';
	foreach ( agm_related_ids( $pod, 'leaders' ) as $person_id ) {
		if ( ! agm_person_visible( $person_id ) ) {
			continue;
		}
		$role     = trim( (string) get_post_meta( $person_id, 'role', true ) );
		$leaders .= '<li><a href="' . esc_url( agm_relative_permalink( $person_id ) ) . '">' . esc_html( get_the_title( $person_id ) ) . '</a>' . ( '' !== $role ? ', ' . esc_html( $role ) : '' ) . '</li>';
	}
	if ( '' !== $leaders ) {
		$html .= '<div class="agm-record__leaders"><h2 class="agm-record__heading">Leaders</h2><ul class="agm-record__list">' . $leaders . '</ul></div>';
	}

	$contact = agm_record_contact( get_post_meta( $post->ID, 'contact', true ) );
	if ( '' !== $contact ) {
		$html .= '<p class="agm-record__contact"><span class="agm-record__contact-label">Contact: </span>' . $contact . '</p>';
	}

	$signup = agm_get_record_by_id( 'link', agm_related_id( $pod, 'signup_link' ) );
	if ( $signup ) {
		$label = trim( (string) get_post_meta( $post->ID, 'signup_label', true ) );
		if ( '' === $label ) {
			$label = 'team' === $ministry_type ? 'Join the Team' : 'Learn More';
		}
		$html .= '<div class="agm-record__action">' . agm_render_link( $signup, array( 'emphasis' => 'primary', 'label' => $label, 'open' => 'modal' ) ) . '</div>';
	}
	return $html;
}

/**
 * The type-specific part of a person's page: the ministries and teams they lead.
 */
function agm_person_details( $post, $type, $context ) {
	$html = '';
	// Ministries and teams this person leads (derived from the ministries' leaders field).
	$led = '';
	foreach ( agm_records_query( agm_pod_name( 'ministry' ), array( 'meta' => array( 'leaders' => (string) $post->ID ) ) ) as $ministry_id ) {
		if ( ! agm_record_visible( $ministry_id ) ) {
			continue;
		}
		$led .= '<li><a href="' . esc_url( agm_relative_permalink( $ministry_id ) ) . '">' . esc_html( get_the_title( $ministry_id ) ) . '</a></li>';
	}
	if ( '' !== $led ) {
		$html .= '<div class="agm-record__ministries"><h2 class="agm-record__heading">Leads</h2><ul class="agm-record__list">' . $led . '</ul></div>';
	}
	return $html;
}
