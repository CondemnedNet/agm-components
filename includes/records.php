<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The record type registry: one entry per AGM content type that gets cards, a filter, a page of its
 * own and previous / next arrows. A new kind of content is a Pods type plus one entry here (added with
 * the 'agm_record_types' filter), with no other code.
 *
 * Also here, because they apply to every registered type alike:
 *   - the shared field vocabulary (subtitle, summary, body, highlights, media_url, media_title, media_placement, media_cover, social_links, gallery, hero_image, hero_focus, visibility, sort_order)
 *   - the visibility rule and the privacy layer (hidden records are 404, and left out of lists,
 *     search, REST and sitemaps)
 *   - the shared Categories taxonomy (agm_category); audiences are in includes/audiences.php
 *   - the previous / next sequence
 */

/* ---------- The registry ---------- */

/**
 * Entry shape (keys not listed in an entry take the defaults of agm_record_type_defaults()):
 *
 *   post_type, source (the [agm_cards source="..."] name), label (plural, for kickers and settings),
 *   singular / plural (lowercase, for "3 people shown"), generic (false: the type has its own cards,
 *   page and navigation, as sermons do), category (uses agm_category), audience (uses agm_audience: tick boxes on
 *   the record, the audience filter and audience="..."), kicker_field (meta key shown as
 *   the page's header line; the type's label when empty), fields (vocabulary name => meta key where they
 *   differ), visibility_default (true shown unless switched off, false hidden until switched on,
 *   null no visibility rule), card (style, size, image_style, subtitle keys, button, link: button | card,
 *   picture_text: the field of the text picture, a vocabulary name or 'title'; '' none), image_shape
 *   (wide | square), placeholder (true: a setting for cards of records without a photo), layout (stacked | sidebar: the page layout), details (callable returning the type's own page slot), subtypes, back_setting
 *   and back_fallback (the Back link setting and the page path used when it is empty).
 *
 *   Used by the sidebar layout only; null takes the default of the type's layout (stacked / sidebar):
 *   gallery_display (grid | preview), highlights_display (list | collapsible), video_display (player | card),
 *   nav_style (bar | band).
 */
function agm_record_types_builtin() {
	return array(
		agm_pod_name( 'ministry' ) => array(
			'source'             => 'ministries',
			'label'              => 'Ministries',
			'singular'           => 'ministry',
			'plural'             => 'ministries',
			'category'           => true,
			'audience'           => true,
			'kicker_field'       => '',
			'fields'             => array( 'body' => 'description' ),
			'visibility_default' => true,
			'card'               => array(
				'style'       => 'media',
				'size'        => 'wide',
				'image_style' => 'photo',
				'subtitle'    => array( 'subtitle' ),
				'button'      => 'Learn More',
			),
			'image_shape'        => 'wide',
			'details'            => 'agm_ministry_details',
			'back_setting'       => 'ministry',
			'back_fallback'      => 'ministries',
			'subtypes'           => array(
				'field'     => 'ministry_type',
				'attribute' => 'type',
				'default'   => 'ministry',
				'values'    => array(
					'ministry' => array(
						'label'         => 'Ministries',
						'singular'      => 'ministry',
						'plural'        => 'ministries',
						'back_setting'  => 'ministry',
						'back_fallback' => 'ministries',
					),
					'team'     => array(
						'label'         => 'Serving Teams',
						'singular'      => 'team',
						'plural'        => 'teams',
						'back_setting'  => 'team',
						'back_fallback' => 'serve',
					),
				),
			),
		),
		agm_pod_name( 'person' )   => array(
			'source'             => 'people',
			'label'              => 'People',
			'singular'           => 'person',
			'plural'             => 'people',
			'category'           => true,
			'kicker_field'       => 'role',
			'fields'             => array(),
			'visibility_default' => false,
			'card'               => array(
				'style'       => 'media',
				'size'        => 'default',
				'image_style' => 'square',
				'subtitle'    => array( 'role', 'subtitle' ),
				'button'      => 'Learn More',
				'link'        => 'card',
			),
			'image_shape'        => 'square',
			'image_slot'         => 'person_photo',
			'placeholder'        => true,
			'layout'             => 'sidebar',
			'details'            => 'agm_person_details',
			'back_setting'       => 'people',
			'back_fallback'      => 'leadership',
		),
		agm_pod_name( 'sermon' )   => array(
			'source'             => 'sermons',
			'label'              => 'Sermons',
			'singular'           => 'sermon',
			'plural'             => 'sermons',
			'generic'            => false, // Sermons keep their own cards, page and navigation (component-sermons.php).
			'visibility_default' => null,
			'card'               => array( 'picture_text' => 'scripture' ),
			'back_setting'       => 'sermons',
			'back_fallback'      => 'sermons',
		),
	);
}

/**
 * What an entry gets for every key it leaves out.
 */
function agm_record_type_defaults( $post_type ) {
	$source = preg_replace( '/^agm_/', '', (string) $post_type );
	$object = post_type_exists( $post_type ) ? get_post_type_object( $post_type ) : null;
	$label  = ( $object && ! empty( $object->labels->name ) ) ? $object->labels->name : ucfirst( $source );
	return array(
		'post_type'          => $post_type,
		'source'             => $source,
		'label'              => $label,
		'singular'           => 'item',
		'plural'             => 'items',
		'generic'            => true,
		'category'           => false,
		'audience'           => false,
		'kicker_field'       => '',
		'fields'             => array(),
		'visibility_default' => true,
		'card'               => array(
			'style'       => 'media',
			'size'        => 'default',
			'image_style' => 'photo',
			'subtitle'    => array( 'subtitle' ),
			'button'      => 'Learn More',
			'link'        => 'button',
			'picture_text' => 'subtitle',
		),
		'image_shape'        => 'wide',
		'image_slot'         => 'record_photo', // Asset slot of the featured image picker (includes/asset-roles.php).
		'placeholder'        => false, // true: AGM Settings offers a placeholder for records without a photo (includes/record-placeholder.php).
		'layout'             => 'stacked',
		'gallery_display'    => null,
		'highlights_display' => null,
		'video_display'      => null,
		'nav_style'          => null,
		'details'            => null,
		'subtypes'           => null,
		'back_setting'       => $source,
		'back_fallback'      => $source,
	);
}

/**
 * All registered types, normalised, keyed by post type. Cached once WordPress has started up (before
 * that, callers still see types added late in plugins_loaded or a theme's functions.php).
 */
function agm_record_types() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$types = array();
	foreach ( (array) apply_filters( 'agm_record_types', agm_record_types_builtin() ) as $post_type => $entry ) {
		if ( ! is_string( $post_type ) || '' === $post_type || ! is_array( $entry ) ) {
			continue;
		}
		$defaults = agm_record_type_defaults( $post_type );
		$card     = isset( $entry['card'] ) && is_array( $entry['card'] ) ? $entry['card'] : array();
		$merged   = array_merge( $defaults, $entry );
		$merged['card']      = wp_parse_args( $card, $defaults['card'] );
		$merged['card']['subtitle'] = (array) $merged['card']['subtitle'];
		$merged['card']['link']     = agm_allowed( $merged['card']['link'], array( 'button', 'card' ), 'button' );
		$merged['fields']    = (array) $merged['fields'];
		$merged['placeholder'] = ! empty( $merged['placeholder'] );
		$merged['post_type'] = $post_type;
		$merged['source']    = sanitize_key( $merged['source'] );
		$merged['layout']    = in_array( $merged['layout'], array( 'stacked', 'sidebar' ), true ) ? $merged['layout'] : 'stacked';
		// Display keys: key => array( stacked default, sidebar default ); any other value takes the layout's default.
		$displays = array(
			'gallery_display'    => array( 'grid', 'preview' ),
			'highlights_display' => array( 'list', 'collapsible' ),
			'video_display'      => array( 'player', 'card' ),
			'nav_style'          => array( 'bar', 'band' ),
		);
		foreach ( $displays as $key => $allowed ) {
			if ( ! in_array( $merged[ $key ], $allowed, true ) ) {
				$merged[ $key ] = $allowed[ 'sidebar' === $merged['layout'] ? 1 : 0 ];
			}
		}
		$types[ $post_type ] = $merged;
	}
	if ( did_action( 'init' ) ) {
		$cache = $types;
	}
	return $types;
}

function agm_record_type( $post_type ) {
	$types = agm_record_types();
	return isset( $types[ $post_type ] ) ? $types[ $post_type ] : null;
}

function agm_record_type_by_source( $source ) {
	$source = sanitize_key( $source );
	foreach ( agm_record_types() as $type ) {
		if ( $type['source'] === $source ) {
			return $type;
		}
	}
	return null;
}

/**
 * Post types of the types that use the shared cards, page and navigation.
 */
function agm_record_generic_post_types() {
	$out = array();
	foreach ( agm_record_types() as $post_type => $type ) {
		if ( $type['generic'] ) {
			$out[] = $post_type;
		}
	}
	return $out;
}

/**
 * The subtype key of a record ('' when the type has no subtypes). A missing or unknown value counts
 * as the type's default.
 */
function agm_record_subtype( $post_id, $type ) {
	if ( empty( $type['subtypes'] ) ) {
		return '';
	}
	$sub   = $type['subtypes'];
	$value = agm_normalize( get_post_meta( $post_id, $sub['field'], true ) );
	return isset( $sub['values'][ $value ] ) ? $value : $sub['default'];
}

/**
 * Labels and back-page setting of a type, with a subtype's values over the type's own.
 */
function agm_record_labels( $post_id, $type, $subtype = '' ) {
	$out = array(
		'label'         => $type['label'],
		'singular'      => $type['singular'],
		'plural'        => $type['plural'],
		'back_setting'  => $type['back_setting'],
		'back_fallback' => $type['back_fallback'],
	);
	if ( '' !== $subtype && isset( $type['subtypes']['values'][ $subtype ] ) ) {
		$out = array_merge( $out, array_intersect_key( $type['subtypes']['values'][ $subtype ], $out ) );
	}
	return $out;
}

/**
 * The meta key that holds a vocabulary field for this type.
 */
function agm_record_meta_key( $type, $name ) {
	return isset( $type['fields'][ $name ] ) ? $type['fields'][ $name ] : $name;
}

/**
 * A field of the shared vocabulary as trimmed text.
 */
function agm_record_field( $post_id, $type, $name ) {
	$key = agm_record_meta_key( $type, $name );
	if ( 'post_content' === $key ) {
		return '';
	}
	$value = get_post_meta( $post_id, $key, true );
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * The words of a record's text picture, from the field the type names (card picture_text); '' when it has none.
 */
function agm_record_picture_text( $id, $type ) {
	$name = $type && isset( $type['card']['picture_text'] ) ? (string) $type['card']['picture_text'] : '';
	if ( '' === $name ) {
		return '';
	}
	return agm_cards_text( 'title' === $name ? get_the_title( $id ) : agm_record_field( $id, $type, $name ) );
}

/**
 * The lines of the highlights field, plain text.
 */
function agm_record_highlights( $post_id, $type ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', agm_record_field( $post_id, $type, 'highlights' ) ) as $line ) {
		$line = trim( wp_strip_all_tags( $line ) );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

/* ---------- Visibility ---------- */

/**
 * True for a published record that may be shown. A type without a visibility rule is always shown;
 * a record with no visibility value takes the type's default (ministries on, people off).
 */
function agm_record_visible( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'publish' !== get_post_status( $post_id ) ) {
		return false;
	}
	$type = agm_record_type( get_post_type( $post_id ) );
	if ( ! $type || null === $type['visibility_default'] ) {
		return true;
	}
	if ( ! metadata_exists( 'post', $post_id, 'visibility' ) ) {
		return (bool) $type['visibility_default'];
	}
	$flag = get_post_meta( $post_id, 'visibility', true );
	return in_array( strtolower( trim( (string) $flag ) ), array( '1', 'yes', 'true', 'on' ), true );
}

/**
 * IDs of published records of a type that must not appear. Cached for the request.
 */
function agm_record_hidden_ids( $post_type ) {
	static $cache = array();
	static $busy = array();
	$type = agm_record_type( $post_type );
	if ( ! $type || null === $type['visibility_default'] ) {
		return array();
	}
	if ( ! isset( $cache[ $post_type ] ) ) {
		if ( ! empty( $busy[ $post_type ] ) ) {
			return array();
		}
		$busy[ $post_type ] = true;
		$all                = get_posts( array(
			'post_type'        => $post_type,
			'post_status'      => 'publish',
			'numberposts'      => 1000,
			'fields'           => 'ids',
			'suppress_filters' => true,
		) );
		$busy[ $post_type ] = false;
		$cache[ $post_type ] = array_values( array_filter( $all, function ( $id ) {
			return ! agm_record_visible( $id );
		} ) );
	}
	return $cache[ $post_type ];
}

/**
 * Pods' checkbox reads the visibility field through get_post_meta(). A record saved before the field
 * existed has no value, so the editor shows the type's default (ministries ticked) instead of unticked.
 */
add_filter( 'default_post_metadata', function ( $value, $object_id, $meta_key, $single, $meta_type = 'post' ) {
	if ( 'visibility' !== $meta_key || 'post' !== $meta_type ) {
		return $value;
	}
	$type = agm_record_type( get_post_type( $object_id ) );
	if ( ! $type || null === $type['visibility_default'] ) {
		return $value;
	}
	$flag = $type['visibility_default'] ? '1' : '0';
	return $single ? $flag : array( $flag );
}, 10, 5 );

/**
 * Registered post types that have a visibility rule.
 */
function agm_record_ruled_post_types() {
	$out = array();
	foreach ( agm_record_types() as $post_type => $type ) {
		if ( null !== $type['visibility_default'] && post_type_exists( $post_type ) ) {
			$out[] = $post_type;
		}
	}
	return $out;
}

/* ---------- Privacy layer ---------- */

/**
 * Whether the current request is a preview by someone who can edit the record. `is_preview()` alone
 * only means the `preview` query variable is present, which any visitor can add.
 */
function agm_record_can_preview( $post_id ) {
	return $post_id && is_preview() && current_user_can( 'edit_post', $post_id );
}

/**
 * Hidden records are 404 on their own page, except in a preview by someone who can edit them.
 */
add_action( 'template_redirect', function () {
	$types = agm_record_ruled_post_types();
	if ( ! $types || ! is_singular( $types ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( $id && ! agm_record_visible( $id ) && ! agm_record_can_preview( $id ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

/**
 * Hidden records are left out of every front-end query (search, lists, sitemaps, REST for visitors).
 * Not in the admin screens, admin-ajax, cron or WP-CLI, not for the page of the record itself (that
 * one is a 404 above), and not in REST for people who can edit.
 */
add_action( 'pre_get_posts', function ( $query ) {
	// Front-end page loads and REST only: never the admin (incl. admin-ajax, used by the editors'
	// relationship pickers), cron or WP-CLI, where a hidden record must still be choosable.
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	if ( $query->is_main_query() && $query->is_singular() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ) ) {
		return;
	}
	$types = (array) $query->get( 'post_type' );
	if ( empty( $types ) || '' === reset( $types ) ) {
		// A search with no type set looks in every type that is not excluded from search.
		$types = $query->is_search() ? array( 'any' ) : array( 'post' );
	}
	$hidden = array();
	foreach ( agm_record_ruled_post_types() as $post_type ) {
		if ( in_array( 'any', $types, true ) || in_array( $post_type, $types, true ) ) {
			$hidden = array_merge( $hidden, agm_record_hidden_ids( $post_type ) );
		}
	}
	if ( ! empty( $hidden ) ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
	}
} );

/**
 * REST: fetching a hidden record by ID is "not found" for people who cannot edit it (lists are already
 * filtered by pre_get_posts above).
 */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	foreach ( agm_record_ruled_post_types() as $post_type ) {
		$object = get_post_type_object( $post_type );
		$base   = ( $object && ! empty( $object->rest_base ) ) ? $object->rest_base : $post_type;
		if ( preg_match( '#^/wp/v2/' . preg_quote( $base, '#' ) . '/(\d+)#', $request->get_route(), $m ) ) {
			$id = absint( $m[1] );
			if ( get_post_type( $id ) === $post_type && ! agm_record_visible( $id ) && ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'rest_post_invalid_id', 'Invalid post ID.', array( 'status' => 404 ) );
			}
		}
	}
	return $response;
}, 10, 3 );

/**
 * Core sitemaps.
 */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( in_array( $post_type, agm_record_ruled_post_types(), true ) ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), agm_record_hidden_ids( $post_type ) );
	}
	return $args;
}, 10, 2 );

/* ---------- Categories (agm_category) ---------- */

/**
 * The shared Categories taxonomy is tied to each type that asks for it (registry key 'category').
 */
add_action( 'init', function () {
	$taxonomy = agm_pod_name( 'category' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return;
	}
	foreach ( agm_record_types() as $post_type => $type ) {
		if ( $type['category'] && post_type_exists( $post_type ) ) {
			register_taxonomy_for_object_type( $taxonomy, $post_type );
		}
	}
}, 20 );

/**
 * The root of a category: its top-level ancestor, or the category itself when it has no parent.
 * Categories are used two levels deep; a deeper one counts as part of its top-level ancestor.
 */
function agm_category_root( $term ) {
	if ( ! $term instanceof WP_Term || ! $term->parent ) {
		return $term;
	}
	$ancestors = get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' );
	$root      = $ancestors ? get_term( end( $ancestors ), $term->taxonomy ) : null;
	return ( $root instanceof WP_Term ) ? $root : $term;
}

/**
 * The children of a category (one level), in order. Empty for a category without children. Cached per request.
 */
function agm_category_children( $term ) {
	static $cache = array();
	if ( ! $term instanceof WP_Term ) {
		return array();
	}
	if ( ! isset( $cache[ $term->term_id ] ) ) {
		$kids = get_terms( array( 'taxonomy' => $term->taxonomy, 'parent' => $term->term_id, 'hide_empty' => false ) );
		$cache[ $term->term_id ] = agm_category_terms_ordered( is_wp_error( $kids ) ? array() : $kids );
	}
	return $cache[ $term->term_id ];
}

/**
 * Order of two categories: by their roots (sort order, then name, then ID), then the root itself before its
 * children, then the children by sort order and name. For top-level categories this is the order of 0.12.0
 * (sort order, then name).
 */
function agm_category_compare( $a, $b ) {
	$ra = agm_category_root( $a );
	$rb = agm_category_root( $b );
	if ( $ra->term_id !== $rb->term_id ) {
		$c = agm_category_compare_one( $ra, $rb );
		return 0 !== $c ? $c : ( $ra->term_id < $rb->term_id ? -1 : 1 );
	}
	$da = $a->term_id === $ra->term_id ? 0 : 1;
	$db = $b->term_id === $rb->term_id ? 0 : 1;
	if ( $da !== $db ) {
		return $da < $db ? -1 : 1;
	}
	return agm_category_compare_one( $a, $b );
}

/** Sort order (missing counts as 0), then name. The comparison of 0.12.0. */
function agm_category_compare_one( $a, $b ) {
	$oa = (float) get_term_meta( $a->term_id, 'sort_order', true );
	$ob = (float) get_term_meta( $b->term_id, 'sort_order', true );
	if ( $oa !== $ob ) {
		return $oa < $ob ? -1 : 1;
	}
	return strcasecmp( $a->name, $b->name );
}

/**
 * Terms in category order (agm_category_compare()).
 */
function agm_category_terms_ordered( $terms ) {
	$terms = array_values( array_filter( (array) $terms, function ( $term ) {
		return $term instanceof WP_Term;
	} ) );
	usort( $terms, 'agm_category_compare' );
	return $terms;
}

/**
 * The categories of a record, in order. Empty when the type has none.
 */
function agm_record_terms( $post_id ) {
	$taxonomy = agm_pod_name( 'category' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? agm_category_terms_ordered( $terms ) : array();
}

/**
 * The category that counts first for a record: in category order (the parent with the lowest Sort order
 * first, then its children by Sort order). Null when none.
 */
function agm_record_primary_term( $post_id ) {
	$terms = agm_record_terms( $post_id );
	return $terms ? $terms[0] : null;
}

/**
 * The categories a grid's category="..." attribute names, as slugs, with each parent followed by its
 * children (so a child added later is included without editing the page). Unknown slugs are kept as they are.
 */
function agm_category_expand_slugs( $slugs ) {
	$taxonomy = agm_pod_name( 'category' );
	$out      = array();
	foreach ( (array) $slugs as $slug ) {
		$out[] = $slug;
		$term  = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		if ( $term instanceof WP_Term ) {
			foreach ( agm_category_children( $term ) as $child ) {
				$out[] = $child->slug;
			}
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Group rank of the categories a grid names, for ordering its cards as Previous / Next does: slug => rank
 * (0 first). Named categories are taken in category order (agm_category_compare()); each is followed by its
 * children in order. A slug keeps its first rank. Empty when no named category has children: the grid then
 * keeps the order of agm_records_query().
 */
function agm_category_group_ranks( $slugs ) {
	$taxonomy = agm_pod_name( 'category' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms  = array();
	$parent = false;
	foreach ( (array) $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term instanceof WP_Term ) {
			$terms[ $term->term_id ] = $term;
			$parent = $parent || (bool) agm_category_children( $term );
		}
	}
	if ( ! $parent ) {
		return array();
	}
	$ranks = array();
	foreach ( agm_category_terms_ordered( array_values( $terms ) ) as $term ) {
		foreach ( array_merge( array( $term ), agm_category_children( $term ) ) as $one ) {
			$key = sanitize_key( $one->slug ); // Compared with the cards' sanitised values.
			if ( ! isset( $ranks[ $key ] ) ) {
				$ranks[ $key ] = count( $ranks );
			}
		}
	}
	return $ranks;
}

/* ---------- Back pages ---------- */

function agm_record_back_page_id( $type, $subtype = '' ) {
	$labels = agm_record_labels( 0, $type, $subtype );
	return agm_setting_page_id( 'nav_back_' . $labels['back_setting'], $labels['back_fallback'] );
}

/**
 * The Back page of one record: the Back page set on its first category, else on that category's root,
 * else the type's (agm_record_back_page_id()). Only a published page counts.
 */
function agm_record_back_page_for( $post_id, $type, $subtype = '' ) {
	$primary = ! empty( $type['category'] ) ? agm_record_primary_term( $post_id ) : null;
	if ( $primary ) {
		foreach ( array( $primary, agm_category_root( $primary ) ) as $term ) {
			$id = absint( get_term_meta( $term->term_id, 'back_page', true ) );
			if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				return $id;
			}
		}
	}
	return agm_record_back_page_id( $type, $subtype );
}

/**
 * One AGM Settings field per type (per subtype where a type has them), in registry order:
 * array( array( 'name' => 'nav_back_ministry', 'label' => 'Back link: ministries' ), ... ).
 */
function agm_record_back_settings() {
	$out = array();
	foreach ( agm_record_types() as $type ) {
		$rows = array();
		if ( ! empty( $type['subtypes']['values'] ) ) {
			foreach ( $type['subtypes']['values'] as $sub ) {
				$rows[] = array_merge( agm_record_labels( 0, $type ), $sub );
			}
		} else {
			$rows[] = agm_record_labels( 0, $type );
		}
		foreach ( $rows as $row ) {
			$name = 'nav_back_' . $row['back_setting'];
			if ( ! isset( $out[ $name ] ) ) {
				$out[ $name ] = array( 'name' => $name, 'label' => 'Back link: ' . strtolower( $row['label'] ) );
			}
		}
	}
	return array_values( $out );
}

/* ---------- Previous / back / next ---------- */

/**
 * IDs of the visible records in the sequence of one type, subtype and root category: the records filed on
 * the root itself, then each child in order, and within each in card order (sort_order, then title).
 * $term_id is the root's term ID, 0 the records without a category. Cached for the request.
 */
function agm_record_nav_sequence( $post_type, $subtype, $term_id ) {
	static $cache = array();
	$key = $post_type . '|' . $subtype . '|' . $term_id;
	if ( ! isset( $cache[ $key ] ) ) {
		$type  = agm_record_type( $post_type );
		$rows  = array();
		$index = 0;
		foreach ( agm_records_query( $post_type ) as $id ) {
			if ( ! agm_record_visible( $id ) ) {
				continue;
			}
			if ( '' !== $subtype && agm_record_subtype( $id, $type ) !== $subtype ) {
				continue;
			}
			$primary = $type['category'] ? agm_record_primary_term( $id ) : null;
			$root    = $primary ? agm_category_root( $primary ) : null;
			if ( (int) ( $root ? $root->term_id : 0 ) !== (int) $term_id ) {
				continue;
			}
			$rows[] = array( 'id' => (int) $id, 'term' => $primary, 'i' => $index++ );
		}
		usort( $rows, function ( $a, $b ) {
			if ( $a['term'] && $b['term'] && $a['term']->term_id !== $b['term']->term_id ) {
				$c = agm_category_compare( $a['term'], $b['term'] );
				if ( 0 !== $c ) {
					return $c;
				}
			}
			return $a['i'] - $b['i'];
		} );
		$cache[ $key ] = array_column( $rows, 'id' );
	}
	return $cache[ $key ];
}

/**
 * Arguments of agm_render_nav() for any registered record type.
 */
add_filter( 'agm_nav_context', function ( $context, $post ) {
	if ( null !== $context ) {
		return $context;
	}
	$type = agm_record_type( $post->post_type );
	if ( ! $type || ! $type['generic'] ) {
		return $context;
	}
	$labels     = agm_record_labels( $post->ID, $type, agm_record_subtype( $post->ID, $type ) );
	$neighbours = agm_record_neighbours( $post );

	$args = array( 'label' => $labels['label'], 'prev' => null, 'next' => null, 'back' => null );
	foreach ( $neighbours as $slot => $id ) {
		if ( $id ) {
			$args[ $slot ] = array( 'url' => agm_relative_permalink( $id ), 'title' => get_the_title( $id ) );
		}
	}
	return $args;
}, 10, 2 );

/**
 * Previous, next and Back of a record as IDs: array( 'prev' => int|0, 'next' => int|0, 'back' => int|0 ).
 * Hidden records are never in the sequence. All zeros for a type outside the generic registry.
 */
function agm_record_neighbours( $post ) {
	$out  = array( 'prev' => 0, 'next' => 0, 'back' => 0 );
	$post = get_post( $post );
	$type = $post ? agm_record_type( $post->post_type ) : null;
	if ( ! $type || ! $type['generic'] ) {
		return $out;
	}
	$subtype  = agm_record_subtype( $post->ID, $type );
	$primary  = $type['category'] ? agm_record_primary_term( $post->ID ) : null;
	$root     = $primary ? agm_category_root( $primary ) : null;
	$sequence = agm_record_nav_sequence( $post->post_type, $subtype, $root ? $root->term_id : 0 );

	$at = array_search( (int) $post->ID, $sequence, true );
	if ( false !== $at ) {
		if ( $at > 0 ) {
			$out['prev'] = $sequence[ $at - 1 ];
		}
		if ( $at < count( $sequence ) - 1 ) {
			$out['next'] = $sequence[ $at + 1 ];
		}
	}
	$out['back'] = (int) agm_record_back_page_for( $post->ID, $type, $subtype );
	return $out;
}
