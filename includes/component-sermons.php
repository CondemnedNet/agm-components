<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_sermon latest="1"]
 * [agm_sermon key="sermon-slug"]
 *
 * One sermon: a click-to-play poster (the video loads from youtube-nocookie.com only after the visitor
 * presses play, so nothing is requested from YouTube or Google before that), then the title, date,
 * preacher, series, scripture and a "Watch the full service" link. A sermon with no video but an
 * audio file shows an audio player.
 *
 * latest   1 shows the newest published sermon (by service date)
 * key      the slug of a sermon (wins over latest)
 * series   optional with latest: the slug of a series, for the newest sermon of that series
 * class    optional extra CSS class
 *
 * Lists of sermons and series are cards:
 * [agm_cards source="sermons" series="series-slug" limit="6" order="desc"]   (order: desc newest first, asc oldest first)
 * [agm_cards source="series" limit="6"]
 *
 * Also in this file: the single sermon page (player, details, notes, previous / back / next bar within
 * the series) and the series page /sermons/series/<slug>/ (templates/agm-series.php).
 * Developers: filter agm_series_wrapper changes the markup the series page sits in.
 */

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'agm-sermons', AGM_COMPONENTS_URL . 'assets/agm-sermons.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
} );

add_shortcode( 'agm_sermon', function ( $atts ) {
	$a = shortcode_atts( array(
		'latest' => '',
		'key'    => '',
		'series' => '',
		'class'  => '',
	), $atts, 'agm_sermon' );

	$key = agm_slug( $a['key'] );
	if ( '' !== $key ) {
		$ids = get_posts( array(
			'post_type'        => agm_pod_name( 'sermon' ),
			'name'             => $key,
			'post_status'      => 'publish',
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		) );
		$id = $ids ? (int) $ids[0] : 0;
		if ( ! $id ) {
			return agm_missing( 'agm_sermon', 'no published sermon "' . $key . '"' );
		}
	} elseif ( in_array( strtolower( trim( (string) $a['latest'] ) ), array( '1', 'yes', 'true' ), true ) ) {
		$ids = agm_sermon_ids( array( 'series' => $a['series'], 'limit' => 1 ) );
		$id  = $ids ? (int) $ids[0] : 0;
		if ( ! $id ) {
			return agm_missing( 'agm_sermon', 'there is no published sermon yet' );
		}
	} else {
		return agm_missing( 'agm_sermon', 'use latest="1" or key="sermon-slug"' );
	}

	$class = '';
	foreach ( preg_split( '/\s+/', trim( (string) $a['class'] ) ) as $c ) {
		if ( '' !== sanitize_html_class( $c ) ) {
			$class .= ' ' . sanitize_html_class( $c );
		}
	}
	return '<div class="agm-sermon' . $class . '">' . agm_render_sermon( $id, array( 'title' => true ) ) . '</div>';
} );

/* ---------- Data helpers ---------- */

/**
 * Seconds from a start time: "0:42:10", "42:10" or plain seconds ("2530"). Anything else is 0.
 */
function agm_sermon_start_seconds( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^\d+$/', $value ) ) {
		return (int) $value;
	}
	if ( preg_match( '/^(?:(\d+):)?(\d{1,2}):(\d{1,2})$/', $value, $m ) ) {
		if ( (int) $m[2] > 59 || (int) $m[3] > 59 ) {
			return 0;
		}
		return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
	}
	return 0;
}

/**
 * The service date (Y-m-d) of a sermon, '' when missing or not a date.
 */
function agm_sermon_date( $post_id ) {
	$date = substr( trim( (string) get_post_meta( $post_id, 'service_date', true ) ), 0, 10 );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
}

/**
 * "<time datetime="2026-12-13">December 13, 2026</time>" or '' (site date format; the date has no time zone).
 */
function agm_sermon_time_html( $date ) {
	if ( '' === $date ) {
		return '';
	}
	$stamp = strtotime( $date . ' 12:00:00 UTC' );
	if ( ! $stamp ) {
		return '';
	}
	return '<time datetime="' . esc_attr( $date ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $stamp, new DateTimeZone( 'UTC' ) ) ) . '</time>';
}

/**
 * IDs of published sermons in order. $args: series (slug or term ID), order (desc newest first, asc oldest first), limit.
 * Sorted by service date, then ID. Small sets, capped at 500.
 */
function agm_sermon_ids( $args = array() ) {
	$args  = wp_parse_args( $args, array( 'series' => '', 'order' => 'desc', 'limit' => 0 ) );
	$query = array(
		'post_type'        => agm_pod_name( 'sermon' ),
		'post_status'      => 'publish',
		'numberposts'      => 500,
		'fields'           => 'ids',
		'suppress_filters' => false,
	);
	$series = trim( (string) $args['series'] );
	if ( '' !== $series ) {
		$term = is_numeric( $series ) ? get_term( absint( $series ), agm_pod_name( 'series' ) ) : get_term_by( 'slug', sanitize_title( $series ), agm_pod_name( 'series' ) );
		if ( ! $term || is_wp_error( $term ) ) {
			return array();
		}
		$query['tax_query'] = array( array(
			'taxonomy' => agm_pod_name( 'series' ),
			'field'    => 'term_id',
			'terms'    => array( (int) $term->term_id ),
		) );
	}
	$ids = get_posts( $query );
	if ( ! $ids ) {
		return array();
	}
	update_meta_cache( 'post', $ids );
	$rows = array();
	foreach ( $ids as $id ) {
		$rows[] = array( 'id' => (int) $id, 'date' => agm_sermon_date( $id ) );
	}
	$asc = 'asc' === strtolower( (string) $args['order'] );
	usort( $rows, function ( $x, $y ) use ( $asc ) {
		$cmp = strcmp( $x['date'], $y['date'] );
		if ( 0 === $cmp ) {
			$cmp = $x['id'] <=> $y['id'];
		}
		return $asc ? $cmp : -$cmp;
	} );
	$ids = wp_list_pluck( $rows, 'id' );
	return $args['limit'] ? array_slice( $ids, 0, absint( $args['limit'] ) ) : $ids;
}

/**
 * The series (term) of a sermon, or null. A sermon in several series uses the first by name.
 */
function agm_sermon_series( $post_id ) {
	$terms = get_the_terms( $post_id, agm_pod_name( 'series' ) );
	return ( is_array( $terms ) && $terms ) ? reset( $terms ) : null;
}

/**
 * Relative link of a series page ('' when it has none).
 */
function agm_series_url( $term ) {
	$url = get_term_link( $term );
	return is_wp_error( $url ) ? '' : wp_make_link_relative( $url );
}

/**
 * The preacher as HTML: a link to the person's page when the person shows on the website, else the
 * plain-text name, else ''. A hidden person is never linked and never named.
 */
function agm_sermon_preacher_html( $post_id ) {
	$person = absint( get_post_meta( $post_id, 'preacher', true ) );
	if ( $person ) {
		if ( agm_person_visible( $person ) ) {
			return '<a href="' . esc_url( agm_relative_permalink( $person ) ) . '">' . esc_html( get_the_title( $person ) ) . '</a>';
		}
		return esc_html( trim( wp_strip_all_tags( (string) get_post_meta( $post_id, 'preacher_name', true ) ) ) );
	}
	return esc_html( trim( wp_strip_all_tags( (string) get_post_meta( $post_id, 'preacher_name', true ) ) ) );
}

/**
 * Plain text of the preacher for cards ('' when unknown). A hidden person's page is never linked;
 * the text name is used when there is one.
 */
function agm_sermon_preacher_text( $post_id ) {
	$person = absint( get_post_meta( $post_id, 'preacher', true ) );
	if ( $person && agm_person_visible( $person ) ) {
		return get_the_title( $person );
	}
	return trim( wp_strip_all_tags( (string) get_post_meta( $post_id, 'preacher_name', true ) ) );
}

/**
 * Poster picture of a sermon: the featured image, else the local copy of the YouTube thumbnail
 * (cached at import, see agm_sermon_local_thumbnail_url()). Never a YouTube URL. Returns array( 'id' => attachment ID,
 * 'url' => local URL ) with one of them empty, or both empty for a text-only poster.
 */
function agm_sermon_poster( $post_id ) {
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		return array( 'id' => (int) $thumb, 'url' => '' );
	}
	$url = function_exists( 'agm_sermon_local_thumbnail_url' ) ? agm_sermon_local_thumbnail_url( get_post_meta( $post_id, 'youtube_id', true ) ) : '';
	return array( 'id' => 0, 'url' => $url );
}

/* ---------- Sermon output ---------- */

/**
 * The player, or '' when the sermon has neither a valid video nor an audio file.
 */
function agm_render_sermon_player( $post_id ) {
	$title = get_the_title( $post_id );
	$video = trim( (string) get_post_meta( $post_id, 'youtube_id', true ) );

	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $video ) ) {
		wp_enqueue_script( 'agm-player', AGM_COMPONENTS_URL . 'assets/agm-player.js', array(), AGM_COMPONENTS_VERSION, true );

		$poster = agm_sermon_poster( $post_id );
		if ( $poster['id'] ) {
			$picture = wp_get_attachment_image( $poster['id'], 'large', false, array( 'alt' => '', 'class' => 'agm-player__img', 'loading' => 'lazy', 'decoding' => 'async' ) );
		} elseif ( '' !== $poster['url'] ) {
			$picture = '<img class="agm-player__img" src="' . esc_url( wp_make_link_relative( $poster['url'] ) ) . '" alt="" loading="lazy" decoding="async" />';
		} else {
			$picture = '';
		}
		$start = agm_sermon_start_seconds( get_post_meta( $post_id, 'sermon_start', true ) );

		$html  = '<div class="agm-player' . ( '' === $picture ? ' agm-player--text' : '' ) . '" data-video="' . esc_attr( $video ) . '"' . ( $start > 0 ? ' data-start="' . (int) $start . '"' : '' ) . ' data-title="' . esc_attr( $title ) . '">';
		// A real link to the video at the sermon start, so it works without JavaScript; agm-player.js turns it
		// into a play button that loads the privacy-enhanced player in place. A link fetches nothing until clicked.
		$watch = 'https://www.youtube.com/watch?v=' . rawurlencode( $video ) . ( $start > 0 ? '&t=' . (int) $start . 's' : '' );
		$html .= '<a class="agm-player__button" href="' . esc_url( $watch ) . '" aria-label="' . esc_attr( 'Play: ' . $title ) . '">';
		$html .= $picture;
		if ( '' === $picture ) {
			$html .= '<span class="agm-player__title" aria-hidden="true">' . esc_html( $title ) . '</span>';
		}
		$html .= '<span class="agm-player__icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M8 5v14l11-7z"/></svg></span>';
		$html .= '</a></div>';
		return $html;
	}

	$audio = trim( (string) get_post_meta( $post_id, 'audio_url', true ) );
	if ( '' !== $audio && '' !== esc_url( $audio ) ) {
		return '<div class="agm-player agm-player--audio"><audio controls preload="none" src="' . esc_url( $audio ) . '">'
			. '<a href="' . esc_url( $audio ) . '">' . esc_html( 'Listen: ' . $title ) . '</a></audio></div>';
	}
	return '';
}

/**
 * Title (optional), date, preacher, series, scripture and the full-service link.
 */
function agm_render_sermon_details( $post_id, $with_title ) {
	$html = '<div class="agm-sermon__details">';
	if ( $with_title ) {
		$html .= '<h3 class="agm-sermon__title">' . esc_html( get_the_title( $post_id ) ) . '</h3>';
		$html .= agm_record_edit_line( $post_id );
	}

	$rows = array();
	$time = agm_sermon_time_html( agm_sermon_date( $post_id ) );
	if ( '' !== $time ) {
		$rows[] = array( 'Date', $time );
	}
	$preacher = agm_sermon_preacher_html( $post_id );
	if ( '' !== $preacher ) {
		$rows[] = array( 'Preacher', $preacher );
	}
	$series = agm_sermon_series( $post_id );
	if ( $series ) {
		$url    = agm_series_url( $series );
		$rows[] = array( 'Series', '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $series->name ) . '</a>' : esc_html( $series->name ) );
	}
	$scripture = trim( wp_strip_all_tags( (string) get_post_meta( $post_id, 'scripture', true ) ) );
	if ( '' !== $scripture ) {
		$rows[] = array( 'Scripture', esc_html( $scripture ) );
	}
	if ( $rows ) {
		$html .= '<dl class="agm-sermon__meta">';
		foreach ( $rows as $row ) {
			$html .= '<div class="agm-sermon__row"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . $row[1] . '</dd></div>';
		}
		$html .= '</dl>';
	}

	$video = trim( (string) get_post_meta( $post_id, 'youtube_id', true ) );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $video ) ) {
		// No start time on purpose: the player above starts at the sermon, this link at 0:00.
		$html .= '<p class="agm-sermon__full"><a class="agm-link agm-link--tertiary" href="' . esc_url( 'https://www.youtube.com/watch?v=' . $video ) . '" rel="noopener" target="_blank">Watch the full service<span class="screen-reader-text"> (opens YouTube in a new tab)</span></a></p>';
	}
	return $html . '</div>';
}

/**
 * Player and details of one sermon. $args: title (bool, show the title).
 */
function agm_render_sermon( $post_id, $args = array() ) {
	$args = wp_parse_args( $args, array( 'title' => true ) );
	return agm_render_sermon_player( $post_id ) . agm_render_sermon_details( $post_id, $args['title'] );
}

/* ---------- Cards: sources "sermons" and "series" ---------- */

add_filter( 'agm_cards_defaults', function ( $defaults, $source ) {
	if ( in_array( $source, array( 'sermons', 'series' ), true ) ) {
		$defaults          = (array) $defaults;
		$defaults['style'] = 'media';
	}
	return $defaults;
}, 10, 2 );

add_filter( 'agm_cards_source', function ( $cards, $source, $raw ) {
	if ( null !== $cards || ! in_array( $source, array( 'sermons', 'series' ), true ) ) {
		return $cards;
	}
	$raw   = is_array( $raw ) ? $raw : array();
	$skip  = isset( $raw['skip'] ) ? max( 0, (int) $raw['skip'] ) : 0; // $raw['limit'] already includes it.
	$limit = isset( $raw['limit'] ) ? absint( $raw['limit'] ) : 0;
	if ( $limit ) {
		$limit = min( $limit, 100 + $skip );
	} elseif ( isset( $raw['show_more'] ) && (int) $raw['show_more'] > 0 ) {
		$limit = 100 + $skip; // Show More without a limit: all of them, up to the cap.
	} else {
		$limit = ( 'sermons' === $source ? 12 : 24 ) + $skip;
	}

	if ( 'series' === $source ) {
		return agm_series_cards( $limit );
	}
	$order = ( isset( $raw['order'] ) && 'asc' === strtolower( trim( (string) $raw['order'] ) ) ) ? 'asc' : 'desc';
	$list  = array();
	foreach ( agm_sermon_ids( array( 'series' => isset( $raw['series'] ) ? $raw['series'] : '', 'order' => $order, 'limit' => $limit ) ) as $id ) {
		$list[] = agm_sermon_card( $id );
	}
	return $list;
}, 10, 3 );

/**
 * The card array (see agm_render_card()) of a sermon.
 */
function agm_sermon_card( $post_id ) {
	$poster = agm_sermon_poster( $post_id );
	$meta   = array();
	$time   = agm_sermon_time_html( agm_sermon_date( $post_id ) );
	if ( '' !== $time ) {
		$meta[] = $time;
	}
	$preacher = agm_sermon_preacher_text( $post_id );
	if ( '' !== $preacher ) {
		$meta[] = '<span class="agm-card__preacher">' . esc_html( $preacher ) . '</span>';
	}
	return array(
		'title'       => get_the_title( $post_id ),
		'image_id'    => $poster['id'],
		'image_url'   => '' !== $poster['url'] ? wp_make_link_relative( $poster['url'] ) : '',
		'picture_text' => agm_record_picture_text( $post_id, agm_record_type( get_post_type( $post_id ) ) ),
		'image_style' => 'photo',
		'meta'        => $meta,
		'url'         => agm_relative_permalink( $post_id ),
		'button'      => 'Watch',
		'record_id'   => (int) $post_id,
	);
}

/**
 * The dates of a series as "<time>..</time> - <time>..</time>" HTML, from the term fields (display only).
 */
function agm_series_dates_html( $term_id ) {
	$from = agm_series_date( $term_id, 'start_date' );
	$to   = agm_series_date( $term_id, 'end_date' );
	if ( '' === $from ) {
		return agm_sermon_time_html( $to );
	}
	$html = agm_sermon_time_html( $from );
	return ( '' !== $to && $to !== $from ) ? $html . ' &ndash; ' . agm_sermon_time_html( $to ) : $html;
}

function agm_series_date( $term_id, $field ) {
	$date = substr( trim( (string) get_term_meta( $term_id, $field, true ) ), 0, 10 );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
}

/**
 * Attachment ID of a series' artwork (0 when none).
 */
function agm_series_artwork_id( $term_id ) {
	$value = get_term_meta( $term_id, 'artwork', true );
	if ( is_array( $value ) ) {
		$value = isset( $value['ID'] ) ? $value['ID'] : reset( $value );
	}
	$id = absint( $value );
	return ( $id && 'attachment' === get_post_type( $id ) ) ? $id : 0;
}

/**
 * Cards of the series that have published sermons, newest first (start date, else term ID).
 */
function agm_series_cards( $limit ) {
	$terms = get_terms( array(
		'taxonomy'   => agm_pod_name( 'series' ),
		'hide_empty' => true,
		'number'     => 200,
	) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}
	usort( $terms, function ( $x, $y ) {
		$cmp = strcmp( agm_series_date( $y->term_id, 'start_date' ), agm_series_date( $x->term_id, 'start_date' ) );
		return 0 !== $cmp ? $cmp : $y->term_id <=> $x->term_id;
	} );
	$cards = array();
	foreach ( array_slice( $terms, 0, $limit ) as $term ) {
		$dates   = agm_series_dates_html( $term->term_id );
		$cards[] = array(
			'title'       => $term->name,
			'image_id'    => agm_series_artwork_id( $term->term_id ),
			'picture_text' => agm_cards_text( $term->name ),
			'image_style' => 'photo',
			'meta'        => '' !== $dates ? array( $dates ) : array(),
			'text'        => wp_trim_words( agm_cards_text( $term->description ), 25 ),
			'url'         => agm_series_url( $term ),
			'button'      => 'View series',
		);
	}
	return $cards;
}

/* ---------- Single sermon page ---------- */

add_filter( 'the_content', function ( $content ) {
	static $busy = false;
	$post = get_post();
	if ( $busy || ! $post || ! is_singular( agm_pod_name( 'sermon' ) ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	if ( get_queried_object_id() !== $post->ID ) {
		return $content;
	}
	$busy   = true;
	// The previous / back / next bar comes first, directly under the page header, as on ministry and people pages.
	$html   = '<div class="agm-sermon agm-sermon--single">' . agm_nav_for_post( $post );
	$player = agm_render_sermon_player( $post->ID );
	// With a video the picture is the player's poster; without one the featured image shows where the theme does not.
	if ( '' === $player && function_exists( 'agm_record_image' ) ) {
		$html .= agm_record_image( $post->ID, 'wide' );
	}
	$html .= $player . agm_render_sermon_details( $post->ID, false );
	$notes = function_exists( 'agm_record_rich_text' ) ? agm_record_rich_text( $post->ID, 'notes' ) : '';
	if ( '' !== $notes ) {
		$html .= '<div class="agm-sermon__notes"><h2 class="agm-sermon__heading">Notes</h2>' . $notes . '</div>';
	}
	$html .= '</div>';
	$busy  = false;
	return ( function_exists( 'agm_record_header' ) ? agm_record_header( $post ) : '' ) . agm_record_edit_line( $post->ID ) . $content . $html;
}, 20 );

/**
 * Previous / back / next bar of a sermon. The sequence is the sermons of its series by service date,
 * oldest first (previous = earlier); a sermon with no series is placed among all sermons. Back goes
 * to the series page, or to the Sermons page (AGM Settings) when there is no series.
 */
add_filter( 'agm_nav_context', function ( $context, $post ) {
	if ( null !== $context || agm_pod_name( 'sermon' ) !== $post->post_type ) {
		return $context;
	}
	$series   = agm_sermon_series( $post->ID );
	$sequence = agm_sermon_ids( array( 'series' => $series ? $series->term_id : '', 'order' => 'asc' ) );
	$link     = function ( $id ) {
		return array( 'url' => agm_relative_permalink( $id ), 'title' => get_the_title( $id ) );
	};
	$args = array( 'label' => 'Sermons', 'prev' => null, 'next' => null, 'back' => null );
	$at   = array_search( (int) $post->ID, $sequence, true );
	if ( false !== $at ) {
		if ( $at > 0 ) {
			$args['prev'] = $link( $sequence[ $at - 1 ] );
		}
		if ( $at < count( $sequence ) - 1 ) {
			$args['next'] = $link( $sequence[ $at + 1 ] );
		}
	}
	if ( $series ) {
		$args['back'] = array( 'url' => agm_series_url( $series ), 'title' => $series->name );
	} else {
		$page = agm_setting_page_id( 'nav_back_sermons', 'sermons' );
		if ( $page ) {
			$args['back'] = array( 'url' => agm_relative_permalink( $page ), 'title' => get_the_title( $page ) );
		}
	}
	return $args;
}, 10, 2 );

/* ---------- Series page ---------- */

add_filter( 'template_include', function ( $template ) {
	if ( is_tax( agm_pod_name( 'series' ) ) ) {
		$own = AGM_COMPONENTS_DIR . 'templates/agm-series.php';
		if ( file_exists( $own ) ) {
			return $own;
		}
	}
	return $template;
}, 15 );

/**
 * The page of a series: artwork, title, dates, description and its sermons (oldest first).
 */
function agm_render_series_page( $term ) {
	$html  = '<div class="agm-series">';
	$image = agm_series_artwork_id( $term->term_id );
	if ( $image ) {
		$img = wp_get_attachment_image( $image, 'large', false, array( 'alt' => '', 'class' => 'agm-series__img', 'decoding' => 'async' ) );
		if ( '' !== $img ) {
			$html .= '<div class="agm-series__artwork">' . $img . '</div>';
		}
	}
	$html .= '<h1 class="agm-series__title">' . esc_html( $term->name ) . '</h1>';
	$dates = agm_series_dates_html( $term->term_id );
	if ( '' !== $dates ) {
		$html .= '<p class="agm-series__dates">' . $dates . '</p>';
	}
	$description = trim( (string) $term->description );
	if ( '' !== $description ) {
		$html .= '<div class="agm-series__description">' . wpautop( wp_kses_post( $description ) ) . '</div>';
	}
	$cards = do_shortcode( '[agm_cards source="sermons" series="' . (int) $term->term_id . '" order="asc" limit="100"]' );
	if ( '' !== $cards ) {
		$html .= '<div class="agm-series__sermons"><h2 class="agm-series__heading">Sermons in this series</h2>' . $cards . '</div>';
	}
	$page = agm_setting_page_id( 'nav_back_sermons', 'sermons' );
	if ( $page ) {
		$html .= agm_render_nav( array(
			'label' => 'Sermons',
			'back'  => array( 'url' => agm_relative_permalink( $page ), 'title' => get_the_title( $page ) ),
		) );
	}
	return $html . '</div>';
}

/**
 * The markup the series page sits in, as array( opening, closing ). Osmosis puts it in its content container.
 */
add_filter( 'agm_series_wrapper', function ( $wrapper ) {
	if ( function_exists( 'agm_is_osmosis_theme' ) && agm_is_osmosis_theme() ) {
		return array(
			'<div id="grve-main-content"><div class="grve-container"><div id="grve-content-area">',
			'</div></div></div>',
		);
	}
	return $wrapper;
} );
