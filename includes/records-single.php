<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single pages of ministries, serving teams and people (/ministries/<slug>/, /people/<slug>/).
 *
 * The plugin adds the content itself through the_content, so it shows under any theme (the theme
 * only supplies the title and the surrounding page):
 *   ministry: previous / back / next bar, photo, type, meeting time, leaders, contact, description, sign-up button
 *   person:   previous / back / next bar, photo, role, highlights, bio, ministries they lead
 *
 * A person who is not set to show on the website does not exist for visitors: the page is a 404 and
 * the person is left out of search, lists, REST (for people who cannot edit) and the sitemaps.
 * The consent date is never output.
 */

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-records', AGM_COMPONENTS_URL . 'assets/agm-records.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
} );

/* ---------- Content ---------- */

add_filter( 'the_content', function ( $content ) {
	static $busy = false;
	$post = get_post();
	if ( $busy || ! $post || ! is_singular( array( agm_pod_name( 'ministry' ), agm_pod_name( 'person' ) ) ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	if ( get_queried_object_id() !== $post->ID ) {
		return $content;
	}
	if ( agm_pod_name( 'person' ) === $post->post_type && ! agm_person_visible( $post->ID ) && ! is_preview() ) {
		return $content;
	}
	$busy = true;
	$html = agm_pod_name( 'ministry' ) === $post->post_type ? agm_render_ministry_single( $post ) : agm_render_person_single( $post );
	$busy = false;
	return agm_record_header( $post ) . $content . $html;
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
	if ( agm_pod_name( 'ministry' ) === $post->post_type ) {
		$kicker = 'team' === agm_ministry_type( $post->ID ) ? 'Serving Teams' : 'Ministries';
	} elseif ( agm_pod_name( 'person' ) === $post->post_type ) {
		$kicker = 'People';
	} else {
		$series = function_exists( 'agm_sermon_series' ) ? agm_sermon_series( $post->ID ) : null;
		$kicker = $series ? $series->name : 'Sermons';
	}
	return '<header class="agm-record-header"><p class="agm-record-header__kicker">' . esc_html( $kicker ) . '</p>'
		. '<h1 class="agm-record-header__title">' . esc_html( get_the_title( $post ) ) . '</h1></header>';
}

/**
 * Description / bio text: stored unsanitised, so it is filtered like post content, and may hold shortcodes.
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
	$img = get_the_post_thumbnail( $post_id, 'large', array( 'class' => 'agm-record__image' ) );
	return '' === $img ? '' : '<div class="agm-record__media agm-record__media--' . esc_attr( $shape ) . '">' . $img . '</div>';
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

function agm_render_ministry_single( $post ) {
	$pod  = function_exists( 'pods' ) ? pods( $post->post_type, $post->ID ) : null;
	$type = agm_ministry_type( $post->ID );

	$html  = '<div class="agm-record agm-record--ministry">';
	$html .= agm_nav_for_post( $post );
	$html .= agm_record_image( $post->ID, 'wide' );

	$html .= '<div class="agm-record__meta">';
	$html .= '<p class="agm-record__type">' . esc_html( 'team' === $type ? 'Serving team' : 'Ministry' ) . '</p>';

	if ( $pod ) {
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
	}

	$contact = agm_record_contact( get_post_meta( $post->ID, 'contact', true ) );
	if ( '' !== $contact ) {
		$html .= '<p class="agm-record__contact"><span class="agm-record__contact-label">Contact: </span>' . $contact . '</p>';
	}
	$html .= '</div>';

	$body = agm_record_rich_text( $post->ID, 'description' );
	if ( '' !== $body ) {
		$html .= '<div class="agm-record__body">' . $body . '</div>';
	}

	if ( $pod ) {
		$signup = agm_get_record_by_id( 'link', agm_related_id( $pod, 'signup_link' ) );
		if ( $signup ) {
			$label = trim( (string) get_post_meta( $post->ID, 'signup_label', true ) );
			if ( '' === $label ) {
				$label = 'team' === $type ? 'Join the Team' : 'Learn More';
			}
			$html .= '<div class="agm-record__action">' . agm_render_link( $signup, array( 'variant' => 'button-primary', 'label' => $label, 'open' => 'modal' ) ) . '</div>';
		}
	}

	return $html . '</div>';
}

function agm_render_person_single( $post ) {
	$html  = '<div class="agm-record agm-record--person">';
	$html .= agm_nav_for_post( $post );
	$html .= agm_record_image( $post->ID, 'square' );

	$role = trim( (string) get_post_meta( $post->ID, 'role', true ) );
	if ( '' !== $role ) {
		$html .= '<p class="agm-record__role">' . esc_html( $role ) . '</p>';
	}

	$items = '';
	foreach ( preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $post->ID, 'highlights', true ) ) as $line ) {
		$line = trim( wp_strip_all_tags( $line ) );
		if ( '' !== $line ) {
			$items .= '<li>' . esc_html( $line ) . '</li>';
		}
	}
	if ( '' !== $items ) {
		$html .= '<ul class="agm-record__list agm-record__highlights">' . $items . '</ul>';
	}

	$body = agm_record_rich_text( $post->ID, 'bio' );
	if ( '' !== $body ) {
		$html .= '<div class="agm-record__body">' . $body . '</div>';
	}

	// Ministries and teams this person leads (derived from the ministries' leaders field).
	$led = '';
	foreach ( agm_records_query( agm_pod_name( 'ministry' ), array( 'meta' => array( 'leaders' => (string) $post->ID ) ) ) as $ministry_id ) {
		$led .= '<li><a href="' . esc_url( agm_relative_permalink( $ministry_id ) ) . '">' . esc_html( get_the_title( $ministry_id ) ) . '</a></li>';
	}
	if ( '' !== $led ) {
		$html .= '<div class="agm-record__ministries"><h2 class="agm-record__heading">Leads</h2><ul class="agm-record__list">' . $led . '</ul></div>';
	}

	return $html . '</div>';
}

/* ---------- Privacy: people who are not set to show on the website ---------- */

/**
 * IDs of published people who must not appear. Cached for the request (people are few).
 */
function agm_hidden_people_ids() {
	static $ids = null;
	static $busy = false;
	if ( null === $ids ) {
		if ( $busy ) {
			return array();
		}
		$busy = true;
		$all  = get_posts( array(
			'post_type'        => agm_pod_name( 'person' ),
			'post_status'      => 'publish',
			'numberposts'      => 1000,
			'fields'           => 'ids',
			'suppress_filters' => true,
		) );
		$busy = false;
		$ids  = array_values( array_filter( $all, function ( $id ) {
			return ! agm_person_visible( $id );
		} ) );
	}
	return $ids;
}

/**
 * Hidden people are 404 on their own page, except in the editor's preview.
 */
add_action( 'template_redirect', function () {
	if ( ! is_singular( agm_pod_name( 'person' ) ) || is_preview() ) {
		return;
	}
	$id = get_queried_object_id();
	if ( $id && ! agm_person_visible( $id ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

/**
 * Hidden people are left out of every front-end query (search, lists, sitemaps, REST for visitors).
 * Not in the admin screens, admin-ajax, cron or WP-CLI, not for the page of the person itself (that one is a 404 above), and not
 * in REST for people who can edit.
 */
add_action( 'pre_get_posts', function ( $query ) {
	// Front-end page loads and REST only: never the admin (incl. admin-ajax, used by the editors'
	// relationship pickers), cron or WP-CLI, where a hidden person must still be choosable.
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
		$types = array( 'post' );
	}
	if ( ! in_array( 'any', $types, true ) && ! in_array( agm_pod_name( 'person' ), $types, true ) ) {
		return;
	}
	$hidden = agm_hidden_people_ids();
	if ( ! empty( $hidden ) ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
	}
} );

/**
 * REST: fetching a hidden person by ID is "not found" for people who cannot edit it (lists are already
 * filtered by pre_get_posts above).
 */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( preg_match( '#^/wp/v2/' . agm_pod_name( 'person' ) . '/(\d+)#', $request->get_route(), $m ) ) {
		$id = absint( $m[1] );
		if ( get_post_type( $id ) === agm_pod_name( 'person' ) && ! agm_person_visible( $id ) && ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'rest_post_invalid_id', 'Invalid post ID.', array( 'status' => 404 ) );
		}
	}
	return $response;
}, 10, 3 );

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

/**
 * Core sitemaps.
 */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( agm_pod_name( 'person' ) === $post_type ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), agm_hidden_people_ids() );
	}
	return $args;
}, 10, 2 );
