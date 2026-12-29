<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Audiences: a flat list that editors manage under AGM Components > Audiences (the taxonomy agm_audience,
 * defined in includes/schema.php). A record type opts in with the registry key 'audience'
 * (includes/records.php). Audiences feed the filter and the grid (includes/component-filter.php); they do
 * not change categories, Previous / Next, card order or Back links.
 *
 * Also here: the one-time move of the old `audience` meta into the list, and its admin notice.
 */

define( 'AGM_AUDIENCE_MOVE', 'agm_audience_move' ); // The option with the move's state.

/* ---------- The list ---------- */

/**
 * Terms by Sort order (missing counts as 0), then name, then ID. Parents are ignored.
 */
function agm_audiences_ordered( $terms ) {
	$terms = array_values( array_filter( (array) $terms, function ( $term ) {
		return $term instanceof WP_Term;
	} ) );
	usort( $terms, function ( $a, $b ) {
		$c = agm_category_compare_one( $a, $b );
		return 0 !== $c ? $c : $a->term_id <=> $b->term_id;
	} );
	return $terms;
}

/**
 * Every audience, slug => name, in button order. Empty before the taxonomy is registered.
 */
function agm_audience_choices() {
	$taxonomy = agm_pod_name( 'audience' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
	$out   = array();
	foreach ( agm_audiences_ordered( is_wp_error( $terms ) ? array() : $terms ) as $term ) {
		$out[ sanitize_key( $term->slug ) ] = $term->name; // Sanitised like the cards' and the shortcode's values.
	}
	return $out;
}

/**
 * The audiences of a record, in order.
 */
function agm_record_audiences( $post_id ) {
	$taxonomy = agm_pod_name( 'audience' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? agm_audiences_ordered( $terms ) : array();
}

/**
 * The post types that use audiences (registry key 'audience').
 */
function agm_audience_post_types() {
	$out = array();
	foreach ( agm_record_types() as $post_type => $type ) {
		if ( ! empty( $type['audience'] ) && post_type_exists( $post_type ) ) {
			$out[] = $post_type;
		}
	}
	return $out;
}

/**
 * The taxonomy is tied to each type that asks for it. By code, so it also works where a pod is in the
 * database.
 */
add_action( 'init', function () {
	$taxonomy = agm_pod_name( 'audience' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return;
	}
	foreach ( agm_audience_post_types() as $post_type ) {
		register_taxonomy_for_object_type( $taxonomy, $post_type );
	}
}, 20 );

/* ---------- Editing screens ---------- */

/**
 * Audiences are made on their own screen: the record shows tick boxes only (no "+ Add New Audience"),
 * and no screen offers a parent.
 */
add_action( 'admin_head', function () {
	$screen   = get_current_screen();
	$taxonomy = agm_pod_name( 'audience' );
	if ( ! $screen ) {
		return;
	}
	if ( 'post' === $screen->base && in_array( $screen->post_type, agm_audience_post_types(), true ) ) {
		echo '<style>#' . esc_attr( $taxonomy ) . '-adder{display:none}</style>';
	}
	if ( $taxonomy === $screen->taxonomy ) {
		echo '<style>.term-parent-wrap{display:none}</style>';
	}
} );

/**
 * The block editor offers its Add form, with a Parent choice, only when the record's REST response has
 * the create link.
 */
add_action( 'init', function () {
	foreach ( agm_audience_post_types() as $post_type ) {
		add_filter( 'rest_prepare_' . $post_type, function ( $response ) {
			$object = get_taxonomy( agm_pod_name( 'audience' ) );
			if ( $object ) {
				$base = ! empty( $object->rest_base ) ? $object->rest_base : $object->name;
				$response->remove_link( 'https://api.w.org/action-create-' . $base );
			}
			return $response;
		} );
	}
}, 20 );

// The list is flat: a parent sent another way (REST, WP-CLI) is dropped.
add_filter( 'wp_update_term_parent', function ( $parent, $term_id, $taxonomy ) {
	return agm_pod_name( 'audience' ) === $taxonomy ? 0 : $parent;
}, 20, 3 );

add_action( 'created_' . agm_pod_name( 'audience' ), function ( $term_id ) {
	$term = get_term( $term_id, agm_pod_name( 'audience' ) );
	if ( $term instanceof WP_Term && $term->parent ) {
		wp_update_term( $term->term_id, $term->taxonomy, array( 'parent' => 0 ) );
	}
} );

/* ---------- The one-time move of the `audience` meta ---------- */

/**
 * The audiences the move creates, slug => name, in order. "all" is not one of them.
 */
function agm_audience_move_terms() {
	return array(
		'women'    => 'Women',
		'men'      => 'Men',
		'youth'    => 'Youth',
		'kids'     => 'Kids',
		'families' => 'Families',
	);
}

/**
 * The move's state: 'terms' slug => term ID (never made twice), 'last' the last record done, 'left' the
 * records that had values but got no audience, 'done' the version that finished it, 'retry' a time.
 */
function agm_audience_move_state() {
	$state = get_option( AGM_AUDIENCE_MOVE );
	return array_merge(
		array( 'terms' => array(), 'last' => 0, 'left' => array(), 'done' => '', 'retry' => 0 ),
		is_array( $state ) ? $state : array()
	);
}

function agm_audience_move_save( $state ) {
	update_option( AGM_AUDIENCE_MOVE, $state, true );
}

/**
 * Creates the former choices as terms and ticks them on the records from their `audience` meta, which is
 * read here only and never changed. Runs on every request until done, one request at a time (the others wait
 * for it, so their pages have the audiences too), and picks up where an interrupted run stopped.
 */
function agm_audience_move() {
	global $wpdb;

	$state = agm_audience_move_state();
	if ( $state['done'] || $state['retry'] > time() ) {
		return;
	}
	// Without Pods there is no taxonomy or record type: try again later, nothing is marked done.
	if ( wp_installing() || ! taxonomy_exists( agm_pod_name( 'audience' ) ) || ! post_type_exists( agm_pod_name( 'ministry' ) ) ) {
		return;
	}
	$lock = 'agm_audience_' . md5( DB_NAME . $wpdb->prefix );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 5 )', $lock ) ) ) {
		return; // Another request is still doing it after 5 seconds: this page is not cached (below).
	}
	try {
		// This request read the options before it had the lock: another may have finished since.
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( AGM_AUDIENCE_MOVE, 'options' );
		$state = agm_audience_move_state();
		if ( $state['done'] ) {
			return;
		}
		if ( ! agm_audience_move_create_terms( $state ) || ! agm_audience_move_records( $state ) ) {
			$state['retry'] = time() + 300;
			agm_audience_move_save( $state );
			return;
		}
		$state['done']  = AGM_COMPONENTS_VERSION;
		$state['retry'] = 0;
		agm_audience_move_save( $state );
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );
	}
}
add_action( 'init', 'agm_audience_move', 30 ); // Every request: a visitor must not see a grid without audiences.

/**
 * While the move is not finished (it failed, or takes longer than the wait), a page may show some of the
 * audiences only: keep it out of page caches.
 */
add_action( 'template_redirect', function () {
	if ( agm_audience_move_state()['done'] || ! taxonomy_exists( agm_pod_name( 'audience' ) ) || ! post_type_exists( agm_pod_name( 'ministry' ) ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! headers_sent() ) {
		nocache_headers();
	}
}, 0 );

/**
 * A term already made by the move is skipped, even if it has been renamed or deleted since. An existing
 * term with the slug is used as it is. False when a term could not be made.
 */
function agm_audience_move_create_terms( &$state ) {
	$taxonomy = agm_pod_name( 'audience' );
	$order    = 0;
	foreach ( agm_audience_move_terms() as $slug => $name ) {
		$order += 10;
		if ( isset( $state['terms'][ $slug ] ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $slug, $taxonomy ); // Not term_exists(), which also matches names.
		if ( $term instanceof WP_Term ) {
			$id = (int) $term->term_id;
			if ( ! metadata_exists( 'term', $id, 'sort_order' ) ) {
				update_term_meta( $id, 'sort_order', $order ); // A run stopped between making the term and this.
			}
		} else {
			$made = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			if ( is_wp_error( $made ) ) {
				return false;
			}
			$id = (int) $made['term_id'];
			update_term_meta( $id, 'sort_order', $order );
		}
		$state['terms'][ $slug ] = $id;
		agm_audience_move_save( $state );
	}
	return true;
}

/**
 * Ticks the terms on each record that has `audience` meta, in ID order, after the last one done. The meta
 * is read with a direct query: Pods filters get_post_meta() where the field is in the database.
 */
function agm_audience_move_records( &$state ) {
	global $wpdb;
	$taxonomy = agm_pod_name( 'audience' );
	$rows     = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
		WHERE p.post_type = %s AND p.post_status <> 'auto-draft' AND m.meta_key = 'audience' AND p.ID > %d
		ORDER BY p.ID, m.meta_id",
		agm_pod_name( 'ministry' ),
		(int) $state['last']
	) );
	if ( $wpdb->last_error ) {
		return false;
	}
	$records = array();
	foreach ( $rows as $row ) {
		$items = is_serialized( $row->meta_value ) ? (array) maybe_unserialize( $row->meta_value ) : array( $row->meta_value );
		if ( ! isset( $records[ $row->ID ] ) ) {
			$records[ $row->ID ] = array();
		}
		foreach ( $items as $item ) {
			$value = is_scalar( $item ) ? sanitize_key( $item ) : '';
			if ( '' !== $value ) {
				$records[ $row->ID ][ $value ] = true;
			}
		}
	}
	foreach ( $records as $id => $values ) {
		$ids = array();
		foreach ( array_keys( $values ) as $value ) { // "all" and unknown values match no term.
			if ( isset( $state['terms'][ $value ] ) && get_term( $state['terms'][ $value ], $taxonomy ) instanceof WP_Term ) {
				$ids[] = (int) $state['terms'][ $value ];
			}
		}
		$set = $ids ? wp_set_object_terms( (int) $id, $ids, $taxonomy, true ) : null;
		if ( $values && ( ! $ids || is_wp_error( $set ) ) ) {
			$state['left'][] = (int) $id;
			$state['left']   = array_values( array_unique( $state['left'] ) );
		}
		$state['last'] = (int) $id;
		agm_audience_move_save( $state );
	}
	return true;
}

/* ---------- Admin notices ---------- */

/**
 * The capability of the people who see and hide the notice: Editors and administrators.
 */
function agm_audience_notice_cap() {
	$object = get_post_type_object( agm_pod_name( 'ministry' ) );
	return $object ? $object->cap->edit_others_posts : 'edit_others_posts';
}

/**
 * The records the move left without an audience that still have none, ordered by title.
 */
function agm_audience_left_records() {
	$left = array_filter( array_map( 'absint', (array) agm_audience_move_state()['left'] ) );
	if ( ! $left ) {
		return array();
	}
	$posts = get_posts( array(
		'post_type'   => agm_pod_name( 'ministry' ),
		'post__in'    => $left,
		'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'numberposts' => -1,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	return array_values( array_filter( $posts, function ( $post ) {
		return ! agm_record_audiences( $post->ID );
	} ) );
}

add_action( 'admin_notices', function () {
	$screen   = get_current_screen();
	$ministry = agm_pod_name( 'ministry' );
	$screens  = array( 'dashboard', 'plugins', 'edit-' . $ministry, $ministry, 'edit-' . agm_pod_name( 'audience' ) );
	if ( ! $screen || ! in_array( $screen->id, $screens, true ) || ! current_user_can( agm_audience_notice_cap() ) ) {
		return;
	}
	$posts = agm_audience_left_records();
	if ( ! $posts ) {
		return;
	}
	$items = '';
	foreach ( array_slice( $posts, 0, 20 ) as $post ) {
		$title  = '' !== trim( $post->post_title ) ? $post->post_title : '(no title)';
		$link   = get_edit_post_link( $post->ID );
		$items .= '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</li>';
	}
	if ( count( $posts ) > 20 ) {
		$items .= '<li>and ' . (int) ( count( $posts ) - 20 ) . ' more</li>';
	}
	echo '<div class="notice notice-warning"><p>' . esc_html( 'Audiences are now a list under AGM Components > Audiences, and "All" is no longer one of them. These records had no other audience, so they show only when no filter button is chosen. Tick the audiences that fit, or leave them as they are:' ) . '</p>'
		. '<ul class="ul-disc">' . $items . '</ul>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="agm_audience_notice">';
	wp_nonce_field( 'agm_audience_notice' );
	echo '<p><button type="submit" class="button">Hide this notice</button></p></form></div>';
} );

add_action( 'admin_post_agm_audience_notice', function () {
	if ( ! current_user_can( agm_audience_notice_cap() ) ) {
		wp_die( 'You are not allowed to do this.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'agm_audience_notice' );
	$state         = agm_audience_move_state();
	$state['left'] = array();
	agm_audience_move_save( $state );
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . agm_pod_name( 'ministry' ) ) );
	exit;
} );

/**
 * Where the ministries pod is in the database, its old Audience field stays on the edit screen until it is
 * removed in Pods Admin. Say that nothing reads it.
 */
add_action( 'admin_notices', function () {
	$screen   = get_current_screen();
	$ministry = agm_pod_name( 'ministry' );
	if ( ! $screen || 'post' !== $screen->base || $ministry !== $screen->post_type || ! function_exists( 'pods_api' ) ) {
		return;
	}
	$pod = pods_api()->load_pod( array( 'name' => $ministry ), false );
	if ( ! $pod || ! $pod->get_field( 'audience' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html( 'The old Audience field on this screen is no longer used. Tick audiences in the Audiences box. An administrator can remove the field in Pods Admin.' ) . '</p></div>';
} );
