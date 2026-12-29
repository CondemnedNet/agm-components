<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The filter above a card grid: [agm_cards source="people" filter="category"].
 *
 * One component for every registered type (includes/records.php) and every facet. A facet is a way to
 * sort records into buttons: category (the shared Categories), audience (ministries), group (people).
 * Add one with the 'agm_card_facets' filter; no other code is needed.
 *
 * The buttons appear only when JavaScript runs; without it every card stays visible.
 */

/**
 * The facets, key => array(
 *   'label'    lowercase noun for "Filter by category",
 *   'applies'  callable( array $type ): bool   whether the facet works for a record type,
 *   'values'   callable( int $post_id, array $type ): array   the facet values (slugs) of a record,
 *   'choices'  callable( array $type ): array   every choice, value => label, in button order,
 *   'wildcard' a value that matches every button, '' for none,
 *   optional: 'order' => 'appearance' puts the buttons in the order the values first appear on the cards
 *   (default: the order of 'choices'), and 'keep_empty' => true keeps an empty data attribute on cards
 *   with no value (audiences use it)
 *   optional, for any facet: 'any' => a shortcode value that means "do not narrow" ('all' for audiences)
 *   optional, for any facet: 'expand' => callable( array $slugs, array $type ): array widens the values a
 *   grid narrows by (a parent category includes its children), and 'scope' =>
 *   callable( array $choices, array $atts, array $type ): array returns the choices the buttons may use
 *   for this grid
 *   optional, for any facet: 'rank' => callable( array $named_slugs, array $type ): array gives value =>
 *   group rank for a grid that names these values; when non-empty, cards are ordered by the lowest rank among
 *   their values, then in their usual order, and `limit` counts after that ordering. Empty: the usual order.
 * ).
 */
function agm_card_facets() {
	$facets = array(
		'category' => array(
			'label'    => 'category',
			'applies'  => function ( $type ) {
				return ! empty( $type['category'] );
			},
			'values'   => function ( $post_id, $type ) {
				$slugs = array();
				foreach ( agm_record_terms( $post_id ) as $term ) {
					$slugs[] = $term->slug;
				}
				return $slugs;
			},
			'choices'  => function ( $type ) {
				$taxonomy = agm_pod_name( 'category' );
				$terms    = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) : array();
				$out      = array();
				foreach ( agm_category_terms_ordered( is_wp_error( $terms ) ? array() : $terms ) as $term ) {
					$out[ $term->slug ] = $term->name;
				}
				return $out;
			},
			'wildcard' => '',
			'expand'   => 'agm_category_expand_slugs',
			'rank'     => 'agm_category_group_ranks',
			'scope'    => function ( $choices, $raw, $type ) {
				$named    = isset( $raw['category'] ) ? agm_list_attr( $raw['category'] ) : array();
				$taxonomy = agm_pod_name( 'category' );
				$parents  = array();
				foreach ( $named as $slug ) {
					$term = get_term_by( 'slug', $slug, $taxonomy );
					if ( $term instanceof WP_Term && agm_category_children( $term ) ) {
						$parents[] = $term;
					}
				}
				if ( ! $parents ) {
					return $choices; // No parent named: the buttons of 0.12.0.
				}
				$keep = array();
				foreach ( $named as $slug ) { // Each named parent becomes its children; other named categories stay.
					$term = get_term_by( 'slug', $slug, $taxonomy );
					$kids = $term instanceof WP_Term ? agm_category_children( $term ) : array();
					if ( $kids ) {
						foreach ( $kids as $kid ) {
							$keep[ $kid->slug ] = true;
						}
					} else {
						$keep[ $slug ] = true;
					}
				}
				return array_intersect_key( $choices, $keep ); // Keeps the choices' order (category order).
			},
		),
		'audience' => array(
			'label'    => 'audience',
			'applies'  => function ( $type ) {
				return ! empty( $type['audience'] );
			},
			'values'   => function ( $post_id, $type ) {
				return wp_list_pluck( agm_record_audiences( $post_id ), 'slug' );
			},
			'choices'  => function ( $type ) {
				return agm_audience_choices();
			},
			'wildcard'   => '',
			'any'        => 'all', // audience="all" does not narrow, so it never gives an empty grid.
			'keep_empty' => true,
		),
		'group'    => array(
			'label'    => 'group',
			'applies'  => function ( $type ) {
				return agm_pod_name( 'person' ) === $type['post_type'];
			},
			'values'   => function ( $post_id, $type ) {
				return array_values( array_unique( array_map( 'sanitize_key', (array) get_post_meta( $post_id, 'people_group', false ) ) ) );
			},
			'choices'  => function ( $type ) {
				return agm_people_group_choices();
			},
			'wildcard' => '',
		),
	);
	return (array) apply_filters( 'agm_card_facets', $facets );
}

/**
 * The facets that work for a type, key => facet. Malformed entries are skipped.
 */
function agm_card_facets_for( $type ) {
	$out = array();
	foreach ( agm_card_facets() as $key => $facet ) {
		$key = is_string( $key ) ? sanitize_key( $key ) : '';
		if ( '' === $key || ! is_array( $facet ) || empty( $facet['applies'] ) || empty( $facet['values'] ) || empty( $facet['choices'] )
			|| ! is_callable( $facet['applies'] ) || ! is_callable( $facet['values'] ) || ! is_callable( $facet['choices'] ) ) {
			continue;
		}
		if ( call_user_func( $facet['applies'], $type ) ) {
			$facet           = wp_parse_args( $facet, array( 'label' => $key, 'wildcard' => '' ) );
			$out[ $key ]     = $facet;
		}
	}
	return $out;
}

/**
 * filter="<facet>" on a grid of a registered type: a row of buttons (hidden until JavaScript runs), a
 * live region with the count, and the grid itself. The script is loaded only when a filter is on the page.
 */
add_filter( 'agm_cards_output', function ( $html, $cards, $raw ) {
	if ( ! is_array( $raw ) || empty( $raw['source'] ) || empty( $raw['filter'] ) ) {
		return $html;
	}
	$type = agm_record_type_by_source( $raw['source'] );
	if ( ! $type || ! $type['generic'] ) {
		return $html;
	}
	$key    = sanitize_key( strtolower( trim( (string) $raw['filter'] ) ) );
	$facets = agm_card_facets_for( $type );
	if ( ! isset( $facets[ $key ] ) ) {
		return $html;
	}
	$facet    = $facets[ $key ];
	$wildcard = (string) $facet['wildcard'];

	// The choices that at least one shown card has, in the order of the choice list.
	$found = array();
	foreach ( (array) $cards as $card ) {
		$tokens = isset( $card['data'][ $key ] ) ? preg_split( '/\s+/', trim( (string) $card['data'][ $key ] ) ) : array();
		foreach ( $tokens as $token ) {
			if ( '' !== $token && $token !== $wildcard ) {
				$found[ $token ] = true;
			}
		}
	}
	$choices = (array) call_user_func( $facet['choices'], $type );
	if ( ! empty( $facet['scope'] ) && is_callable( $facet['scope'] ) ) {
		$choices = (array) call_user_func( $facet['scope'], $choices, $raw, $type );
	}
	$present = array();
	if ( isset( $facet['order'] ) && 'appearance' === $facet['order'] ) {
		foreach ( array_keys( $found ) as $value ) {
			if ( isset( $choices[ $value ] ) ) {
				$present[ $value ] = $choices[ $value ];
			}
		}
	} else {
		foreach ( $choices as $value => $label ) {
			if ( isset( $found[ $value ] ) ) {
				$present[ $value ] = $label;
			}
		}
	}
	if ( ! $present ) {
		return $html;
	}

	wp_enqueue_script( 'agm-filter', AGM_COMPONENTS_URL . 'assets/agm-filter.js', array(), AGM_COMPONENTS_VERSION, true );

	$labels = agm_cards_nouns( $raw );

	$buttons = '<button type="button" class="agm-filter__button" data-filter="" aria-pressed="true">All</button>';
	foreach ( $present as $value => $label ) {
		$buttons .= '<button type="button" class="agm-filter__button" data-filter="' . esc_attr( $value ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
	}

	return '<div class="agm-filter" data-agm-filter data-facet="' . esc_attr( $key ) . '"' . ( '' !== $wildcard ? ' data-wildcard="' . esc_attr( $wildcard ) . '"' : '' )
		. ' data-singular="' . esc_attr( $labels['singular'] ) . '" data-plural="' . esc_attr( $labels['plural'] ) . '">'
		. '<div class="agm-filter__buttons" role="group" aria-label="' . esc_attr( 'Filter by ' . $facet['label'] ) . '" hidden>' . $buttons . '</div>'
		. '<div class="agm-filter__status" role="status" aria-live="polite"></div>'
		. $html
		. '</div>';
}, 10, 3 );

/**
 * The words for the cards of a grid, as array( 'singular', 'plural' ): "1 team shown" for type="team",
 * "2 people shown" for people.
 */
function agm_cards_nouns( $raw ) {
	$source = isset( $raw['source'] ) ? sanitize_key( $raw['source'] ) : '';
	if ( 'series' === $source ) {
		return array( 'singular' => 'series', 'plural' => 'series' );
	}
	$type = agm_record_type_by_source( $source );
	if ( ! $type ) {
		return array( 'singular' => 'item', 'plural' => 'items' );
	}
	$subtype = '';
	if ( ! empty( $type['subtypes']['attribute'] ) && ! empty( $raw[ $type['subtypes']['attribute'] ] ) ) {
		$wanted = strtolower( trim( (string) $raw[ $type['subtypes']['attribute'] ] ) );
		if ( isset( $type['subtypes']['values'][ $wanted ] ) ) {
			$subtype = $wanted;
		}
	}
	$labels = agm_record_labels( 0, $type, $subtype );
	return array( 'singular' => $labels['singular'], 'plural' => $labels['plural'] );
}

/**
 * show_more="N" on a grid with a source: a wrapper with the Show More button around the grid (and around its
 * filter, which runs first). assets/agm-filter.js hides the cards after the first N and shows the button;
 * without JavaScript every card is shown.
 */
add_filter( 'agm_cards_output', function ( $html, $cards, $raw ) {
	if ( ! is_array( $raw ) || empty( $raw['source'] ) || '' === sanitize_key( $raw['source'] ) ) {
		return $html;
	}
	$step = isset( $raw['show_more'] ) ? (int) $raw['show_more'] : 0;
	if ( $step < 1 ) {
		return $html;
	}
	$count = 0;
	foreach ( (array) $cards as $card ) {
		$card = (array) $card;
		if ( isset( $card['title'] ) && '' !== trim( (string) $card['title'] ) ) {
			$count++;
		}
	}
	if ( $count <= $step ) {
		return $html;
	}

	wp_enqueue_script( 'agm-filter', AGM_COMPONENTS_URL . 'assets/agm-filter.js', array(), AGM_COMPONENTS_VERSION, true );

	$nouns = agm_cards_nouns( $raw );
	// The filter's status line speaks for a filtered grid: never two live regions for one grid.
	$status = false === strpos( $html, 'data-agm-filter' ) ? '<div class="agm-more__status agm-sr-only" role="status"></div>' : '';

	return '<div class="agm-more" data-agm-more="' . $step . '" data-singular="' . esc_attr( $nouns['singular'] ) . '" data-plural="' . esc_attr( $nouns['plural'] ) . '">'
		. $html
		. '<div class="agm-more__bar" hidden><button type="button" class="' . esc_attr( agm_button_classes( 'secondary' ) ) . ' agm-more__button">Show More</button></div>'
		. $status
		. '</div>';
}, 20, 3 );
