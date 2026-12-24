<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sermon import: creates AGM Sermon records from a YouTube playlist feed.
 *
 * Source: the public Atom feed https://www.youtube.com/feeds/videos.xml?playlist_id=<ID> (no API key).
 * The playlist ID is the "YouTube playlist ID" setting (AGM Settings); empty means the channel's
 * automatic "Live streams" playlist.
 *
 * - WP-Cron event "agm_sermons_import", twice a day or once a day (the "How often to check" setting),
 *   only after an administrator turns on "Check the playlist automatically" in AGM Settings (off by
 *   default: a new install fetches nothing), and a "Check now" button on the AGM Components >
 *   Sermon import page.
 * - A video that already has a sermon (any status, including the trash) or was discarded is never
 *   created again. Trashed and discarded ones are not touched. A record's status is never changed.
 * - New records get the status from the "Status of imported sermons" setting (default draft).
 * - Title format "<title> | <preacher> | <date>" (optional) fills title, preacher_name and service_date.
 *   Without a date, service_date = the published time in America/New_York, moved back to that Sunday
 *   when it falls on Sunday or on Monday before 12:00 (the stream goes live after the service).
 * - The description may hold lines "Scripture: ...", "Series: ..." and "Sermon start: ...". Without
 *   the last, the first chapter named "Message" or "Sermon" gives the start.
 * - Existing records follow later edits on YouTube. The protected meta _agm_import_values holds what
 *   the import last wrote; a field is updated only when it is empty or still holds that value. On a
 *   record's first run (no meta yet) a field equal to what would be written now counts as the
 *   import's. The slug follows title and date while the record is a never-published draft.
 * - A local copy of the YouTube thumbnail is cached in uploads/agm-sermons/<id>.jpg (not in the Media
 *   Library), so a page never has to request an image from YouTube. See agm_sermon_local_thumbnail_url().
 * - CSV backfill (youtube_id,title,date,preacher,scripture,series,sermon_start; all but the first are
 *   optional, as is the header row) for videos older than the feed's newest 15. Creates drafts and
 *   fills empty fields only; it never reads or writes _agm_import_values.
 * - "Discard" (sermon list row action) trashes the sermon and remembers the video ID so it is never
 *   imported again; Restore on the Sermon import page undoes it.
 * - Log of the last 20 runs (option agm_sermons_import_log): time, trigger, seen, created, updated,
 *   skipped, errors, notes, changes.
 */

define( 'AGM_SERMONS_DEFAULT_PLAYLIST', 'UULVcRnaPIADgVci0g9MGB98PA' );
define( 'AGM_SERMONS_IMPORT_HOOK', 'agm_sermons_import' );
define( 'AGM_SERMONS_THUMBNAILS_PER_RUN', 20 );

/* Cron */

/**
 * The automatic check is opt-in: nothing is fetched from YouTube until an administrator ticks
 * "Check the playlist automatically" in AGM Settings. Check now and the CSV upload work either way.
 */
function agm_sermons_auto_import_enabled() {
	return in_array( strtolower( agm_setting( 'sermons_auto_import', '0' ) ), array( '1', 'yes', 'true', 'on' ), true );
}

/**
 * The "How often to check" setting. The values are WordPress's own schedule names.
 */
function agm_sermons_check_frequency() {
	return agm_allowed( agm_setting( 'sermons_check_frequency', 'twicedaily' ), array( 'twicedaily', 'daily' ), 'twicedaily' );
}

/**
 * Keep exactly one event at the chosen frequency, or none when the automatic check is off. Also
 * replaces the three-hour event of 0.16.0 on the first request after the update.
 */
function agm_sermons_sync_schedule() {
	$next = wp_next_scheduled( AGM_SERMONS_IMPORT_HOOK );
	if ( ! agm_sermons_auto_import_enabled() ) {
		if ( $next ) {
			wp_clear_scheduled_hook( AGM_SERMONS_IMPORT_HOOK );
		}
		return;
	}
	$wanted = agm_sermons_check_frequency();
	if ( $next && wp_get_schedule( AGM_SERMONS_IMPORT_HOOK ) === $wanted ) {
		return;
	}
	wp_clear_scheduled_hook( AGM_SERMONS_IMPORT_HOOK ); // Removes every event of the hook, the 0.16.0 one included.
	wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, $wanted, AGM_SERMONS_IMPORT_HOOK );
}
add_action( 'init', 'agm_sermons_sync_schedule', 20 );

add_action( AGM_SERMONS_IMPORT_HOOK, function () {
	if ( agm_sermons_auto_import_enabled() ) {
		agm_sermons_import_run( 'cron' );
	}
} );

function agm_sermons_clear_schedule() {
	wp_clear_scheduled_hook( AGM_SERMONS_IMPORT_HOOK );
}
register_deactivation_hook( AGM_COMPONENTS_DIR . 'agm-components.php', 'agm_sermons_clear_schedule' );

/* Settings */

/**
 * The playlist ID to read: the setting when it looks like a playlist ID, else the default.
 */
function agm_sermons_playlist_id() {
	$id = agm_setting( 'sermons_playlist_id', AGM_SERMONS_DEFAULT_PLAYLIST );
	return preg_match( '/^[A-Za-z0-9_-]{10,64}$/', $id ) ? $id : AGM_SERMONS_DEFAULT_PLAYLIST;
}

function agm_sermons_feed_url() {
	return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode( agm_sermons_playlist_id() );
}

/**
 * Status for new imported records: draft (default) or publish.
 */
function agm_sermons_import_status() {
	return agm_allowed( agm_setting( 'sermons_import_status', 'draft' ), array( 'draft', 'publish' ), 'draft' );
}

/* Feed */

/**
 * Download the feed. Returns the XML string, or a WP_Error (network error or a status other than 200).
 */
function agm_sermons_fetch_feed() {
	$response = wp_safe_remote_get( agm_sermons_feed_url(), array(
		'timeout'             => 15,
		'redirection'         => 2,
		'limit_response_size' => 2 * MB_IN_BYTES,
	) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		return new WP_Error( 'agm_feed_status', sprintf( 'The feed returned HTTP %d. Check the playlist ID: it must be a public playlist.', $code ) );
	}
	return (string) wp_remote_retrieve_body( $response );
}

/**
 * Entries of an Atom feed: array of array( video_id, title, published, thumbnail, description ). No network.
 * Returns a WP_Error when the XML cannot be read. The feed is untrusted data: no DOCTYPE or entities,
 * no network access while parsing, every value validated. The one exception is the description: it is
 * returned raw (sanitizing would join its lines), is only read by agm_sermons_parse_description(), and is
 * never stored or printed.
 */
function agm_sermons_parse_feed( $xml ) {
	if ( ! is_string( $xml ) || '' === trim( $xml ) || preg_match( '/<!(DOCTYPE|ENTITY)/i', $xml ) ) {
		return new WP_Error( 'agm_feed_xml', 'The feed is empty or not valid XML.' );
	}
	$previous = libxml_use_internal_errors( true );
	$feed     = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( false === $feed ) {
		return new WP_Error( 'agm_feed_xml', 'The feed is empty or not valid XML.' );
	}

	$entries = array();
	foreach ( $feed->entry as $entry ) {
		$yt       = $entry->children( 'http://www.youtube.com/xml/schemas/2015' );
		$video_id = isset( $yt->videoId ) ? trim( (string) $yt->videoId ) : '';
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
			continue;
		}
		$thumbnail   = '';
		$description = '';
		$media       = $entry->children( 'http://search.yahoo.com/mrss/' );
		if ( isset( $media->group ) ) {
			$group = $media->group->children( 'http://search.yahoo.com/mrss/' );
			$description = isset( $group->description ) ? (string) $group->description : '';
			if ( isset( $group->thumbnail ) ) {
				$attributes = $group->thumbnail->attributes();
				$thumbnail  = isset( $attributes['url'] ) ? esc_url_raw( (string) $attributes['url'], array( 'https' ) ) : '';
			}
		}
		$host = $thumbnail ? wp_parse_url( $thumbnail, PHP_URL_HOST ) : '';
		if ( ! $host || ! preg_match( '/(^|\.)ytimg\.com$/i', $host ) ) {
			$thumbnail = '';
		}
		$entries[] = array(
			'video_id'    => $video_id,
			'title'       => sanitize_text_field( (string) $entry->title ),
			'published'   => trim( (string) $entry->published ),
			'thumbnail'   => $thumbnail ? $thumbnail : 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
			'description' => $description,
		);
	}
	return $entries;
}

/* Dates and titles */

/**
 * service_date (Y-m-d) from a feed "published" time: America/New_York, moved back to the Sunday when
 * it falls on Sunday or on Monday before 12:00. '' when the time cannot be read.
 */
function agm_sermons_service_date( $published ) {
	try {
		$date = new DateTime( $published );
	} catch ( Exception $e ) {
		return '';
	}
	$date->setTimezone( new DateTimeZone( 'America/New_York' ) );
	if ( 1 === (int) $date->format( 'N' ) && (int) $date->format( 'G' ) < 12 ) {
		$date->modify( '-1 day' );
	}
	return $date->format( 'Y-m-d' );
}

/**
 * A human written date ("2026-12-14", "14 Dec 2026", "December 14, 2026") as Y-m-d, '' when it
 * is not clearly a date with a year.
 */
function agm_sermons_parse_date( $text ) {
	$text = trim( (string) $text );
	if ( '' === $text || ! preg_match( '/\b(19|20)\d{2}\b/', $text ) ) {
		return '';
	}
	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $text, $m ) ) {
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $m[1] . '-' . $m[2] . '-' . $m[3] : '';
	}
	$date = date_create( $text, new DateTimeZone( 'America/New_York' ) );
	return $date ? $date->format( 'Y-m-d' ) : '';
}

/**
 * Optional title format "<title> | <preacher> | <date>". Returns array( title, preacher, date ) with
 * empty strings for missing parts, or null when the title has no " | " (taken as it is).
 */
function agm_sermons_parse_title( $title ) {
	if ( false === strpos( $title, '|' ) ) {
		return null;
	}
	$parts = array_map( 'trim', explode( '|', $title ) );
	if ( '' === $parts[0] ) {
		return null;
	}
	return array(
		'title'    => $parts[0],
		'preacher' => isset( $parts[1] ) ? sanitize_text_field( $parts[1] ) : '',
		'date'     => isset( $parts[2] ) ? agm_sermons_parse_date( $parts[2] ) : '',
	);
}

/**
 * A start time as h:mm:ss, from h:mm:ss, mm:ss or seconds. '' when it is not a time below 24 hours.
 */
function agm_sermons_parse_start( $text ) {
	$text = trim( (string) $text );
	if ( ! preg_match( '/^(?:\d{1,5}|(?:\d{1,2}:)?\d{1,2}:\d{2})$/', $text ) ) {
		return '';
	}
	$seconds = agm_sermon_start_seconds( $text );
	if ( ( 0 === $seconds && preg_match( '/[1-9]/', $text ) ) || $seconds >= 86400 ) {
		return ''; // Minutes or seconds above 59, or a day or more.
	}
	return sprintf( '%d:%02d:%02d', intdiv( $seconds, 3600 ), intdiv( $seconds % 3600, 60 ), $seconds % 60 );
}

/**
 * Plain text of one line; '' when it is longer than $max or holds a web address.
 */
function agm_sermons_clean_text( $text, $max ) {
	$text = sanitize_text_field( (string) $text );
	return ( mb_strlen( $text ) > $max || false !== strpos( $text, '://' ) ) ? '' : $text;
}

/**
 * The labeled lines and the sermon chapter of a video description: scripture, series, sermon_start,
 * ignored (keys of unusable lines).
 */
function agm_sermons_parse_description( $text ) {
	$out   = array( 'scripture' => '', 'series' => '', 'sermon_start' => '', 'ignored' => array() );
	$lines = array();
	$names = array();
	foreach ( (array) apply_filters( 'agm_sermons_chapter_names', array( 'Message', 'Sermon' ) ) as $name ) {
		if ( is_string( $name ) && '' !== trim( $name ) ) {
			$names[] = preg_quote( trim( $name ), '/' );
		}
	}
	$chapter = '';
	$text    = (string) preg_replace( '/[\x{200B}\x{200E}\x{200F}\x{2060}\x{FEFF}]/u', '', (string) $text );
	foreach ( preg_split( '/\R/u', $text ) ?: array() as $line ) {
		if ( preg_match( '/^\h*(scripture|series|sermon\h+start)\h*:\h*(\S.*)$/iu', $line, $m ) ) {
			$key = strtolower( preg_replace( '/\h+/u', '_', $m[1] ) );
			if ( ! isset( $lines[ $key ] ) ) {
				$lines[ $key ] = preg_replace( '/^\h+|\h+$/u', '', $m[2] );
			}
		} elseif ( '' === $chapter && $names
			&& preg_match( '/^\h*[(\[]?((?:\d{1,2}:)?\d{1,2}:\d{2})[)\]]?\h*(?:[-–—:|]\h*)?(\S.*)$/u', $line, $m )
			&& preg_match( '/^(?:' . implode( '|', $names ) . ')(?![\p{L}\p{N}])/iu', $m[2] ) ) {
			$chapter = agm_sermons_parse_start( $m[1] );
		}
	}
	foreach ( $lines as $key => $value ) {
		$out[ $key ] = 'sermon_start' === $key ? agm_sermons_parse_start( $value ) : agm_sermons_clean_text( $value, 'series' === $key ? 200 : 255 );
		if ( '' === $out[ $key ] ) {
			$out['ignored'][] = $key;
		}
	}
	if ( '' === $out['sermon_start'] ) {
		$out['sermon_start'] = $chapter;
	}
	return $out;
}

/**
 * The values one entry (from the feed or a CSV row) has for a record: title, preacher_name,
 * service_date, scripture, series, sermon_start (strings, '' = no value), date_guess and ignored.
 * date_guess is the date guessed from the publish time (feed only): it fills an empty date, but never
 * replaces one.
 */
function agm_sermons_entry_values( $entry ) {
	$parsed = agm_sermons_parse_title( $entry['title'] );
	$values = array(
		'title'         => mb_substr( $parsed ? $parsed['title'] : $entry['title'], 0, 200 ),
		'preacher_name' => $parsed ? $parsed['preacher'] : '',
		'service_date'  => $parsed ? $parsed['date'] : '',
		'scripture'     => '',
		'series'        => '',
		'sermon_start'  => '',
		'date_guess'    => empty( $entry['published'] ) ? '' : agm_sermons_service_date( $entry['published'] ),
		'ignored'       => array(),
	);
	if ( array_key_exists( 'description', $entry ) ) {
		return array_merge( $values, agm_sermons_parse_description( $entry['description'] ) );
	}
	foreach ( array( 'preacher_name' => 'preacher', 'service_date' => 'date', 'scripture' => 'scripture', 'series' => 'series', 'sermon_start' => 'sermon_start' ) as $key => $column ) {
		if ( '' === $values[ $key ] && isset( $entry[ $column ] ) ) {
			$values[ $key ] = $entry[ $column ];
		}
	}
	return $values;
}

/**
 * The 11 character video ID in a plain ID or a YouTube address, '' when there is none.
 */
function agm_sermons_extract_video_id( $text ) {
	$text = trim( (string) $text );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $text ) ) {
		return $text;
	}
	if ( preg_match( '~(?:[?&]v=|youtu\.be/|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~', $text, $m ) ) {
		return $m[1];
	}
	return '';
}

/* Thumbnails */

function agm_sermons_thumbnail_dir() {
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( $uploads['basedir'] ) . 'agm-sermons/';
}

/**
 * URL of the locally cached thumbnail of a video (uploads/agm-sermons/<id>.jpg), '' when there is none.
 * Pages use this for the sermon poster, so no request goes to YouTube before the visitor plays.
 */
function agm_sermon_local_thumbnail_url( $youtube_id ) {
	if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $youtube_id ) ) {
		return '';
	}
	if ( ! file_exists( agm_sermons_thumbnail_dir() . $youtube_id . '.jpg' ) ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( $uploads['baseurl'] ) . 'agm-sermons/' . $youtube_id . '.jpg';
}

/**
 * Download hqdefault.jpg for a video into the cache folder. Returns true or an error message.
 */
function agm_sermons_cache_thumbnail( $youtube_id ) {
	$dir  = agm_sermons_thumbnail_dir();
	$file = $dir . $youtube_id . '.jpg';
	if ( file_exists( $file ) ) {
		return true;
	}
	$response = wp_safe_remote_get( 'https://i.ytimg.com/vi/' . $youtube_id . '/hqdefault.jpg', array(
		'timeout'             => 15,
		'redirection'         => 2,
		'limit_response_size' => 2 * MB_IN_BYTES,
	) );
	if ( is_wp_error( $response ) ) {
		return $response->get_error_message();
	}
	if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return 'HTTP ' . (int) wp_remote_retrieve_response_code( $response );
	}
	$body = (string) wp_remote_retrieve_body( $response );
	$info = '' !== $body ? getimagesizefromstring( $body ) : false;
	if ( ! $info || IMAGETYPE_JPEG !== $info[2] || $info[0] > 4000 || $info[1] > 4000 ) {
		return 'not a JPEG image';
	}
	if ( ! wp_mkdir_p( $dir ) || false === file_put_contents( $file, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return 'cannot write to uploads/agm-sermons';
	}
	return true;
}

/**
 * Cache the thumbnail for the given video IDs, at most $budget downloads (a failed video is not tried
 * again for a day). Returns error messages.
 */
function agm_sermons_cache_thumbnails( $youtube_ids, $budget ) {
	$errors = array();
	$failed = get_option( 'agm_sermons_thumb_failed', array() );
	$failed = is_array( $failed ) ? $failed : array();
	$dirty  = false;
	foreach ( $youtube_ids as $youtube_id ) {
		if ( $budget < 1 ) {
			break;
		}
		if ( file_exists( agm_sermons_thumbnail_dir() . $youtube_id . '.jpg' ) ) {
			continue;
		}
		if ( isset( $failed[ $youtube_id ] ) && time() - (int) $failed[ $youtube_id ] < DAY_IN_SECONDS ) {
			continue;
		}
		$budget--;
		$result = agm_sermons_cache_thumbnail( $youtube_id );
		if ( true === $result ) {
			if ( isset( $failed[ $youtube_id ] ) ) {
				unset( $failed[ $youtube_id ] );
				$dirty = true;
			}
		} else {
			$failed[ $youtube_id ] = time();
			$dirty                 = true;
			$errors[]              = 'Thumbnail for ' . $youtube_id . ' not saved: ' . $result . '.';
		}
	}
	if ( $dirty ) {
		update_option( 'agm_sermons_thumb_failed', $failed, false );
	}
	return $errors;
}

/* Records */

/**
 * Every sermon that has a youtube_id, in any status including the trash: id => array( post ID, status ).
 */
function agm_sermons_existing_videos() {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, p.post_status, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'youtube_id' AND p.post_type = %s ORDER BY p.ID ASC",
		agm_pod_name( 'sermon' )
	) );
	$map = array();
	foreach ( (array) $rows as $row ) {
		$id = trim( (string) $row->meta_value );
		if ( '' === $id ) {
			continue;
		}
		// A live post wins over a trashed duplicate.
		if ( ! isset( $map[ $id ] ) || 'trash' === $map[ $id ]['status'] ) {
			$map[ $id ] = array(
				'post_id' => (int) $row->ID,
				'status'  => $row->post_status,
			);
		}
	}
	return $map;
}

/**
 * The discard list: video ID => time it was discarded.
 */
function agm_sermons_discarded() {
	$list = get_option( 'agm_sermons_discarded', array() );
	return is_array( $list ) ? $list : array();
}

/* Comparing what is stored with what YouTube says */

/**
 * A stored value as plain text for comparing: entities decoded, spaces collapsed, Pods' empty date as ''.
 * WordPress stores "A & B" as "A &amp; B" when cron (no user) saves a title, and Pods does the same to
 * text fields saved in the editor.
 */
function agm_sermons_plain( $value ) {
	$value = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$clean = preg_replace( '/\s+/u', ' ', $value );
	$value = trim( null === $clean ? $value : $clean );
	return '0000-00-00' === $value ? '' : $value;
}

function agm_sermons_same( $key, $a, $b ) {
	$a = agm_sermons_plain( $a );
	$b = agm_sermons_plain( $b );
	if ( 'sermon_start' === $key && '' !== agm_sermons_parse_start( $a ) && '' !== agm_sermons_parse_start( $b ) ) {
		return agm_sermons_parse_start( $a ) === agm_sermons_parse_start( $b );
	}
	return $a === $b;
}

/**
 * 'write', 'adopt' (remember without writing) or 'keep'. $memory: array of remembered values, null on
 * the record's first run.
 */
function agm_sermons_decide( $key, $current, $wanted, $memory, $is_guess = false ) {
	if ( '' === $wanted ) {
		return 'keep';
	}
	if ( '' === agm_sermons_plain( $current ) ) {
		return 'write';
	}
	$same = agm_sermons_same( $key, $current, $wanted );
	if ( null === $memory ) {
		return $same ? 'adopt' : 'keep';
	}
	if ( $same || $is_guess || ! isset( $memory[ $key ] ) || ! agm_sermons_same( $key, $current, $memory[ $key ] ) ) {
		return 'keep';
	}
	return 'write';
}

/**
 * The post slug of a sermon from its title and service date.
 */
function agm_sermons_slug( $title, $date ) {
	return sanitize_title( mb_substr( agm_sermons_plain( $title ), 0, 100 ) . ( '' !== $date ? '-' . $date : '' ) );
}

/* Series */

/**
 * The series terms, oldest first. Loaded once per request; $refresh after a term was created.
 */
function agm_sermons_series_terms( $refresh = false ) {
	static $terms = null;
	if ( null === $terms || $refresh ) {
		$terms = get_terms( array(
			'taxonomy'   => agm_pod_name( 'series' ),
			'hide_empty' => false,
			'orderby'    => 'term_id',
		) );
		$terms = is_array( $terms ) ? $terms : array();
	}
	return $terms;
}

/**
 * Term ID of the series with this name, or 0. Matched by name without case, then by slug, so a series
 * renamed in WordPress (its slug stays) is still found.
 */
function agm_sermons_find_series( $name ) {
	$lower = function ( $text ) {
		$text = agm_sermons_plain( $text );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	};
	$terms = agm_sermons_series_terms();
	foreach ( $terms as $term ) {
		if ( $lower( $term->name ) === $lower( $name ) ) {
			return (int) $term->term_id;
		}
	}
	$slug = sanitize_title( $name );
	foreach ( $terms as $term ) {
		if ( '' !== $slug && $term->slug === $slug ) {
			return (int) $term->term_id;
		}
	}
	return 0;
}

/**
 * Term ID of the series with this name, created when there is none. 0 when that fails.
 */
function agm_sermons_ensure_series( $name, $video_id, &$result ) {
	$term_id = agm_sermons_find_series( $name );
	if ( $term_id ) {
		return $term_id;
	}
	$term = wp_insert_term( wp_slash( $name ), agm_pod_name( 'series' ) );
	if ( is_wp_error( $term ) ) {
		if ( 'term_exists' === $term->get_error_code() ) {
			return (int) $term->get_error_data();
		}
		$result['errors'][] = 'Could not create the series "' . $name . '": ' . $term->get_error_message();
		return 0;
	}
	agm_sermons_series_terms( true );
	$result['notes'][] = 'New series "' . $name . '" created for ' . $video_id . '. Check the spelling.';
	return (int) $term['term_id'];
}

/**
 * Put a record into a series. Returns true when the term was set.
 */
function agm_sermons_set_series( $post_id, $term_id, &$result ) {
	$set = wp_set_object_terms( $post_id, array( (int) $term_id ), agm_pod_name( 'series' ) );
	if ( is_wp_error( $set ) ) {
		$result['errors'][] = 'Could not set the series of sermon ' . $post_id . ': ' . $set->get_error_message();
		return false;
	}
	return true;
}

/**
 * The series of an existing record. $memory is null on the record's first run and receives nothing when
 * $source is 'csv', which only fills an empty series. Returns true when the series of the record changed.
 */
function agm_sermons_update_series( $post_id, $video_id, $name, &$memory, $source, &$result ) {
	$taxonomy = agm_pod_name( 'series' );
	if ( '' === $name || ! taxonomy_exists( $taxonomy ) ) {
		return false;
	}
	$current = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
	if ( is_wp_error( $current ) ) {
		return false;
	}
	$current    = array_map( 'intval', $current );
	$remembered = isset( $memory['series']['term'], $memory['series']['name'] ) ? $memory['series'] : null;

	if ( ! $current ) {
		$term_id = agm_sermons_ensure_series( $name, $video_id, $result );
		if ( ! $term_id || ! agm_sermons_set_series( $post_id, $term_id, $result ) ) {
			return false;
		}
		if ( 'feed' === $source ) {
			$memory['series'] = array( 'name' => $name, 'term' => $term_id );
		}
		return true;
	}
	if ( 'feed' !== $source || 1 !== count( $current ) ) {
		return false; // A series chosen by hand.
	}
	if ( null === $memory ) {
		if ( agm_sermons_find_series( $name ) === $current[0] ) {
			$memory = array( 'series' => array( 'name' => $name, 'term' => $current[0] ) );
		}
		return false;
	}
	if ( ! $remembered || (int) $remembered['term'] !== $current[0] || agm_sermons_plain( $remembered['name'] ) === agm_sermons_plain( $name ) ) {
		return false;
	}
	$term_id = agm_sermons_ensure_series( $name, $video_id, $result );
	if ( ! $term_id || ( $term_id !== $current[0] && ! agm_sermons_set_series( $post_id, $term_id, $result ) ) ) {
		return false;
	}
	$memory['series'] = array( 'name' => $name, 'term' => $term_id );
	return $term_id !== $current[0];
}

/* Creating and updating */

/**
 * The "not usable" notes for the labeled lines of a video that were ignored.
 */
function agm_sermons_note_ignored( $title, $video_id, $ignored, &$result ) {
	$labels = array( 'scripture' => 'Scripture', 'series' => 'Series', 'sermon_start' => 'Sermon start' );
	foreach ( $ignored as $key ) {
		$result['notes'][] = agm_sermons_plain( $title ) . ' (' . $video_id . '): the "' . $labels[ $key ] . '" line was not usable.';
	}
}

/**
 * Bring an existing record up to date with the values of an entry. $values is agm_sermons_entry_values();
 * $source is 'feed' or 'csv' (which only fills empty fields). Returns the labels of the changed fields.
 */
function agm_sermons_update_record( $post_id, $video_id, $values, $thumbnail, $source, &$result ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return array();
	}
	// Saving in an open editor would put the old values back and make them look edited by hand.
	$lock = explode( ':', (string) get_post_meta( $post_id, '_edit_lock', true ) );
	if ( (int) $lock[0] > time() - (int) apply_filters( 'wp_check_post_lock_window', 150 ) ) {
		$result['notes'][] = agm_sermons_plain( $post->post_title ) . ' (' . $post_id . ') is open in the editor, left for the next check.';
		return array();
	}

	$stored = null;
	$memory = array(); // CSV: nothing remembered, so decide() only ever fills empty fields.
	if ( 'feed' === $source ) {
		if ( metadata_exists( 'post', $post_id, '_agm_import_values' ) ) {
			$stored = get_post_meta( $post_id, '_agm_import_values', true );
			$memory = is_array( $stored ) ? $stored : array();
		} else {
			$memory = null; // The record's first run.
		}
	}
	$remember = array();
	$changed  = array();
	$labels   = array(
		'title'         => 'title',
		'preacher_name' => 'preacher',
		'service_date'  => 'date',
		'scripture'     => 'scripture',
		'sermon_start'  => 'sermon start',
	);

	$old_title = (string) $post->post_title;
	$old_date  = substr( agm_sermons_plain( get_post_meta( $post_id, 'service_date', true ) ), 0, 10 );
	$title     = $old_title;
	$date      = $old_date;
	$update    = array();

	foreach ( array_keys( $labels ) as $key ) {
		$wanted   = $values[ $key ];
		$is_guess = false;
		if ( 'service_date' === $key && '' === $wanted ) {
			$wanted   = $values['date_guess'];
			$is_guess = true;
		}
		if ( 'title' === $key ) {
			$current = 'Sermon ' . $video_id === $old_title ? '' : $old_title; // The import's stand-in title.
		} else {
			$current = (string) get_post_meta( $post_id, $key, true );
		}
		$decision = agm_sermons_decide( $key, $current, $wanted, $memory, $is_guess );
		if ( 'keep' === $decision ) {
			continue;
		}
		if ( 'write' === $decision ) {
			if ( 'title' === $key ) {
				$update['post_title'] = $title = $wanted;
				continue; // Remembered once the post is saved.
			}
			update_post_meta( $post_id, $key, wp_slash( $wanted ) );
			if ( 'service_date' === $key ) {
				$date = $wanted;
			}
			$changed[] = $labels[ $key ];
		}
		$remember[ $key ] = $wanted;
	}

	// The slug follows title and date only while the record is a draft that was never published.
	$wrote_title = isset( $update['post_title'] );
	if ( ( $wrote_title || $date !== $old_date )
		&& in_array( $post->post_status, array( 'draft', 'pending' ), true )
		&& '0000-00-00 00:00:00' === $post->post_date_gmt ) {
		$ours = array( '', agm_sermons_slug( $old_title, $old_date ), agm_sermons_slug( $old_title, $values['date_guess'] ) );
		if ( isset( $memory['slug'] ) ) {
			$ours[] = $memory['slug'];
		}
		$slug = agm_sermons_slug( $title, $date );
		if ( '' !== $slug && $slug !== $post->post_name && in_array( $post->post_name, $ours, true ) ) {
			$update['post_name'] = $slug;
		}
	}
	if ( $update ) {
		$saved = wp_update_post( wp_slash( array( 'ID' => $post_id ) + $update ), true );
		if ( is_wp_error( $saved ) ) {
			$result['errors'][] = 'Could not update ' . $video_id . ': ' . $saved->get_error_message();
		} else {
			if ( $wrote_title ) {
				$remember['title'] = $title;
				array_unshift( $changed, $labels['title'] );
			}
			if ( isset( $update['post_name'] ) ) {
				$remember['slug'] = (string) get_post_field( 'post_name', $post_id );
				$changed[]        = 'address';
			}
		}
	}

	$series_memory = $memory;
	if ( agm_sermons_update_series( $post_id, $video_id, $values['series'], $series_memory, $source, $result ) ) {
		$changed[] = 'series';
	}

	if ( '' !== $thumbnail && '' === trim( (string) get_post_meta( $post_id, 'thumbnail_url', true ) ) ) {
		update_post_meta( $post_id, 'thumbnail_url', wp_slash( $thumbnail ) );
		$changed[] = 'thumbnail';
	}

	if ( 'feed' === $source ) {
		$new = array_merge( (array) $memory, $remember );
		if ( isset( $series_memory['series'] ) ) {
			$new['series'] = $series_memory['series'];
		}
		if ( $new !== $stored ) {
			update_post_meta( $post_id, '_agm_import_values', wp_slash( $new ) );
		}
	}
	return $changed;
}

/**
 * Create a record from the values of an entry. Returns the post ID, or 0 (the error is added).
 */
function agm_sermons_create_record( $video_id, $values, $thumbnail, $status, $source, &$result ) {
	$title = '' !== $values['title'] ? $values['title'] : 'Sermon ' . $video_id;
	$date  = '' !== $values['service_date'] ? $values['service_date'] : $values['date_guess'];
	$meta  = array(
		'youtube_id'    => $video_id,
		'thumbnail_url' => $thumbnail,
	);
	$written = array_filter( array(
		'preacher_name' => $values['preacher_name'],
		'service_date'  => $date,
		'scripture'     => $values['scripture'],
		'sermon_start'  => $values['sermon_start'],
	), 'strlen' );
	$post_id = wp_insert_post( wp_slash( array(
		'post_type'   => agm_pod_name( 'sermon' ),
		'post_status' => $status,
		'post_title'  => $title,
		'post_name'   => agm_sermons_slug( $title, $date ),
		'meta_input'  => $meta + $written,
	) ), true );
	if ( is_wp_error( $post_id ) ) {
		$result['errors'][] = 'Could not create ' . $video_id . ': ' . $post_id->get_error_message();
		return 0;
	}
	if ( '' !== $values['series'] && taxonomy_exists( agm_pod_name( 'series' ) ) ) {
		$term_id = agm_sermons_ensure_series( $values['series'], $video_id, $result );
		if ( $term_id && agm_sermons_set_series( $post_id, $term_id, $result ) ) {
			$written['series'] = array( 'name' => $values['series'], 'term' => $term_id );
		}
	}
	if ( 'feed' === $source ) {
		if ( '' !== $values['title'] ) {
			$written['title'] = $values['title'];
		}
		$written['slug'] = (string) get_post_field( 'post_name', $post_id );
		update_post_meta( $post_id, '_agm_import_values', wp_slash( $written ) );
	}
	return (int) $post_id;
}

/**
 * An empty run result.
 */
function agm_sermons_empty_result() {
	return array(
		'seen'    => 0,
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
		'errors'  => array(),
		'notes'   => array(),
		'changes' => array(),
	);
}

/**
 * Process normalised entries (video_id, title, thumbnail, and from the feed published and description,
 * from a CSV date, preacher, scripture, series, sermon_start): create new records and bring existing
 * ones up to date. $source: 'feed' or 'csv'. Returns a run result.
 */
function agm_sermons_process_entries( $entries, $status, $source = 'feed' ) {
	$result    = agm_sermons_empty_result();
	$existing  = agm_sermons_existing_videos();
	$discarded = agm_sermons_discarded();
	$wanted    = array();

	foreach ( $entries as $entry ) {
		$result['seen']++;
		$video_id = $entry['video_id'];

		if ( isset( $discarded[ $video_id ] ) || ( isset( $existing[ $video_id ] ) && 'trash' === $existing[ $video_id ]['status'] ) ) {
			$result['skipped']++;
			continue;
		}

		$values = agm_sermons_entry_values( $entry );

		if ( isset( $existing[ $video_id ] ) ) {
			$post_id = $existing[ $video_id ]['post_id'];
			$errors  = count( $result['errors'] );
			$changed = agm_sermons_update_record( $post_id, $video_id, $values, $entry['thumbnail'], $source, $result );
			$title   = get_post_field( 'post_title', $post_id );
			agm_sermons_note_ignored( $title, $video_id, $values['ignored'], $result );
			if ( $changed ) {
				$result['updated']++;
				$result['changes'][] = agm_sermons_plain( $title ) . ' (' . $video_id . '): ' . implode( ', ', $changed );
			} elseif ( count( $result['errors'] ) === $errors ) {
				$result['skipped']++;
			}
			continue;
		}

		// A stream that has not started yet (scheduled in the future) is picked up on a later run.
		if ( ! empty( $entry['published'] ) && strtotime( $entry['published'] ) > time() ) {
			$result['skipped']++;
			continue;
		}

		$post_id = agm_sermons_create_record( $video_id, $values, $entry['thumbnail'], $status, $source, $result );
		if ( ! $post_id ) {
			continue;
		}
		agm_sermons_note_ignored( '' !== $values['title'] ? $values['title'] : 'Sermon ' . $video_id, $video_id, $values['ignored'], $result );
		$result['created']++;
		$existing[ $video_id ] = array(
			'post_id' => $post_id,
			'status'  => $status,
		);
	}

	// Thumbnails: the videos of this batch first, then any other sermon still without a local copy.
	foreach ( $entries as $entry ) {
		if ( isset( $existing[ $entry['video_id'] ] ) && 'trash' !== $existing[ $entry['video_id'] ]['status'] ) {
			$wanted[] = $entry['video_id'];
		}
	}
	foreach ( $existing as $video_id => $info ) {
		if ( 'trash' !== $info['status'] && ! isset( $discarded[ $video_id ] ) ) {
			$wanted[] = $video_id;
		}
	}
	$result['errors'] = array_merge( $result['errors'], agm_sermons_cache_thumbnails( array_unique( $wanted ), AGM_SERMONS_THUMBNAILS_PER_RUN ) );
	return $result;
}

/* Log */

/**
 * Add a run to the log (newest first, 20 kept).
 */
function agm_sermons_log_add( $trigger, $result ) {
	$log   = get_option( 'agm_sermons_import_log', array() );
	$log   = is_array( $log ) ? $log : array();
	$clean = function ( $messages, $max ) {
		$more     = count( $messages ) - $max;
		$messages = array_map( function ( $message ) {
			return mb_substr( sanitize_text_field( $message ), 0, 300 );
		}, array_slice( $messages, 0, $max ) );
		if ( $more > 0 ) {
			$messages[] = 'and ' . $more . ' more';
		}
		return $messages;
	};
	array_unshift( $log, array(
		'time'    => time(),
		'trigger' => $trigger,
		'seen'    => (int) $result['seen'],
		'created' => (int) $result['created'],
		'updated' => (int) $result['updated'],
		'skipped' => (int) $result['skipped'],
		'errors'  => array_slice( $clean( $result['errors'], 10 ), 0, 10 ),
		'notes'   => array_slice( $clean( $result['notes'], 20 ), 0, 20 ),
		'changes' => $clean( $result['changes'], 50 ),
	) );
	update_option( 'agm_sermons_import_log', array_slice( $log, 0, 20 ), false );
}

/* Import */

/**
 * Fetch the feed and import it. $trigger: cron, manual or cli. Returns the run result
 * (see agm_sermons_empty_result()); the run is added to the log.
 */
function agm_sermons_import_run( $trigger = 'manual' ) {
	$result = agm_sermons_empty_result();
	if ( get_transient( 'agm_sermons_import_lock' ) ) {
		$result['errors'][] = 'Another import is still running.';
		return $result;
	}
	set_transient( 'agm_sermons_import_lock', 1, 5 * MINUTE_IN_SECONDS );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$xml = agm_sermons_fetch_feed();
	if ( is_wp_error( $xml ) ) {
		$result['errors'][] = $xml->get_error_message();
	} else {
		$entries = agm_sermons_parse_feed( $xml );
		if ( is_wp_error( $entries ) ) {
			$result['errors'][] = $entries->get_error_message();
		} elseif ( empty( $entries ) ) {
			$result['errors'][] = 'The feed has no entries. Check the playlist ID and that the playlist is public.';
		} else {
			$result = agm_sermons_process_entries( $entries, agm_sermons_import_status() );
		}
	}

	delete_transient( 'agm_sermons_import_lock' );
	agm_sermons_log_add( $trigger, $result );
	return $result;
}

/**
 * Import a CSV file as drafts and fill empty fields of existing sermons. Columns, when there is no header
 * row: youtube_id,title,date,preacher,scripture,series,sermon_start (all but the first optional). A header
 * row (one of its cells is youtube_id) names the columns in any order. Returns the run result; the run is
 * added to the log.
 */
function agm_sermons_import_csv( $path ) {
	$result  = agm_sermons_empty_result();
	$entries = array();
	$handle  = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $handle ) {
		$result['errors'][] = 'The file could not be read.';
		agm_sermons_log_add( 'csv', $result );
		return $result;
	}
	$known      = array( 'youtube_id', 'title', 'date', 'preacher', 'scripture', 'series', 'sermon_start' );
	$columns    = array_flip( $known ); // Name => position.
	$row_number = 0;
	while ( false !== ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) ) {
		$row_number++;
		if ( 1 === $row_number && isset( $row[0] ) ) {
			$row[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $row[0] );
		}
		if ( array( null ) === $row || ( 1 === count( $row ) && '' === trim( (string) $row[0] ) ) ) {
			continue;
		}
		if ( 1 === $row_number ) {
			$names = array_map( function ( $cell ) {
				return preg_replace( '/[\s-]+/', '_', strtolower( trim( (string) $cell ) ) );
			}, $row );
			if ( in_array( 'youtube_id', $names, true ) ) {
				$columns = array();
				foreach ( $names as $position => $name ) {
					if ( in_array( $name, $known, true ) ) {
						$columns += array( $name => $position );
					} elseif ( '' !== $name ) {
						$result['errors'][] = 'Column "' . sanitize_text_field( (string) $row[ $position ] ) . '" is not known and was ignored.';
					}
				}
				continue;
			}
		}
		if ( count( $entries ) + $result['seen'] >= 500 ) {
			$result['errors'][] = 'Only the first 500 rows are read.';
			break;
		}
		// Otherwise WordPress silently empties a cell with a curly quote or a dash in another encoding.
		if ( ! preg_match( '//u', implode( '', $row ) ) ) {
			$result['seen']++;
			$result['errors'][] = 'Row ' . $row_number . ': not saved as UTF-8. Save the file as "CSV UTF-8".';
			continue;
		}
		$cell = array();
		foreach ( $known as $name ) {
			$cell[ $name ] = isset( $columns[ $name ], $row[ $columns[ $name ] ] ) ? trim( (string) $row[ $columns[ $name ] ] ) : '';
		}
		$video_id = agm_sermons_extract_video_id( $cell['youtube_id'] );
		if ( '' === $video_id ) {
			$result['seen']++;
			$result['errors'][] = 'Row ' . $row_number . ': no valid YouTube video ID.';
			continue;
		}
		$values = array(
			'date'         => array( 'date', agm_sermons_parse_date( $cell['date'] ) ),
			'preacher'     => array( 'preacher', agm_sermons_clean_text( $cell['preacher'], 255 ) ),
			'scripture'    => array( 'scripture', agm_sermons_clean_text( $cell['scripture'], 255 ) ),
			'series'       => array( 'series', agm_sermons_clean_text( $cell['series'], 200 ) ),
			'sermon_start' => array( 'sermon start', agm_sermons_parse_start( $cell['sermon_start'] ) ),
		);
		$entry  = array(
			'video_id'  => $video_id,
			'title'     => sanitize_text_field( $cell['title'] ),
			'thumbnail' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
		);
		foreach ( $values as $name => list( $label, $value ) ) {
			if ( '' !== $cell[ $name ] && '' === $value ) {
				$result['errors'][] = 'Row ' . $row_number . ': the ' . $label . ' "' . mb_substr( sanitize_text_field( $cell[ $name ] ), 0, 100 ) . '" was not understood, left empty.';
			}
			$entry[ $name ] = $value;
		}
		$entries[] = $entry;
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$invalid = $result;
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	$result            = agm_sermons_process_entries( $entries, 'draft', 'csv' );
	$result['seen']   += $invalid['seen'];
	$result['errors']  = array_merge( $invalid['errors'], $result['errors'] );
	agm_sermons_log_add( 'csv', $result );
	return $result;
}

/* Discard */

/**
 * Remember the video ID of a sermon so it is never imported again, and move the sermon to the trash.
 * Returns false when the post is not a sermon with a video ID.
 */
function agm_sermons_discard( $post_id ) {
	$post_id  = absint( $post_id );
	$video_id = get_post_meta( $post_id, 'youtube_id', true );
	if ( get_post_type( $post_id ) !== agm_pod_name( 'sermon' ) || ! preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $video_id ) ) {
		return false;
	}
	$list              = agm_sermons_discarded();
	$list[ $video_id ] = time();
	update_option( 'agm_sermons_discarded', $list, false );
	wp_trash_post( $post_id );
	$file = agm_sermons_thumbnail_dir() . $video_id . '.jpg';
	if ( file_exists( $file ) ) {
		wp_delete_file( $file );
	}
	return true;
}

/**
 * Take a video off the discard list. A sermon that was trashed by Discard comes back as a draft;
 * with none, the next import creates one again.
 */
function agm_sermons_restore( $video_id ) {
	$list = agm_sermons_discarded();
	if ( ! isset( $list[ $video_id ] ) ) {
		return false;
	}
	unset( $list[ $video_id ] );
	update_option( 'agm_sermons_discarded', $list, false );
	$existing = agm_sermons_existing_videos();
	if ( isset( $existing[ $video_id ] ) && 'trash' === $existing[ $video_id ]['status'] ) {
		wp_untrash_post( $existing[ $video_id ]['post_id'] );
	}
	return true;
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( agm_pod_name( 'sermon' ) !== $post->post_type || ! current_user_can( 'delete_post', $post->ID ) ) {
		return $actions;
	}
	if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) get_post_meta( $post->ID, 'youtube_id', true ) ) ) {
		return $actions;
	}
	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=agm_sermon_discard&post=' . (int) $post->ID ),
		'agm_sermon_discard_' . $post->ID
	);
	$actions['agm_discard'] = '<a href="' . esc_url( $url ) . '" title="Move to the trash and never import this video again">Discard</a>';
	return $actions;
}, 10, 2 );

add_action( 'admin_post_agm_sermon_discard', function () {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'agm_sermon_discard_' . $post_id );
	if ( ! $post_id || ! current_user_can( 'delete_post', $post_id ) ) {
		wp_die( 'You are not allowed to discard this sermon.', '', array( 'response' => 403 ) );
	}
	$done = agm_sermons_discard( $post_id ) ? 1 : 0;
	wp_safe_redirect( add_query_arg( array(
		'post_type'      => agm_pod_name( 'sermon' ),
		'agm_discarded'  => $done,
	), admin_url( 'edit.php' ) ) );
	exit;
} );

add_action( 'admin_notices', function () {
	global $pagenow;
	if ( 'edit.php' !== $pagenow || ! isset( $_GET['agm_discarded'] ) || ( $_GET['post_type'] ?? '' ) !== agm_pod_name( 'sermon' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( '1' === $_GET['agm_discarded'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>Sermon discarded. It is in the trash and its video will not be imported again. Restore it on the Sermon import page.</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>That sermon has no YouTube video ID, so it was not discarded.</p></div>';
	}
} );

/* Admin page */

add_action( 'admin_menu', function () {
	add_submenu_page( AGM_ADMIN_MENU, 'Sermon import', 'Sermon import', 'edit_posts', 'agm-sermon-import', 'agm_sermons_render_import_page' );
} );

function agm_sermons_import_page_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'agm-sermon-import' ), $args ), admin_url( 'admin.php' ) );
}

add_action( 'admin_post_agm_sermons_check', function () {
	check_admin_referer( 'agm_sermons_check' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to run the import.', '', array( 'response' => 403 ) );
	}
	agm_sermons_import_run( 'manual' );
	wp_safe_redirect( agm_sermons_import_page_url( array( 'agm_msg' => 'checked' ) ) );
	exit;
} );

add_action( 'admin_post_agm_sermons_csv', function () {
	check_admin_referer( 'agm_sermons_csv' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to upload sermons.', '', array( 'response' => 403 ) );
	}
	$message = 'nofile';
	$file    = isset( $_FILES['agm_csv'] ) ? $_FILES['agm_csv'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( $file && UPLOAD_ERR_OK === (int) $file['error'] && is_uploaded_file( $file['tmp_name'] ) ) {
		$extension = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, array( 'csv', 'txt' ), true ) || (int) $file['size'] > MB_IN_BYTES ) {
			$message = 'badfile';
		} else {
			agm_sermons_import_csv( $file['tmp_name'] );
			$message = 'csv';
		}
	}
	wp_safe_redirect( agm_sermons_import_page_url( array( 'agm_msg' => $message ) ) );
	exit;
} );

add_action( 'admin_post_agm_sermons_restore', function () {
	$video_id = isset( $_GET['video'] ) ? sanitize_text_field( wp_unslash( $_GET['video'] ) ) : '';
	check_admin_referer( 'agm_sermons_restore_' . $video_id );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to change the discard list.', '', array( 'response' => 403 ) );
	}
	agm_sermons_restore( $video_id );
	wp_safe_redirect( agm_sermons_import_page_url( array( 'agm_msg' => 'restored' ) ) );
	exit;
} );

/**
 * AGM Components > Sermon import.
 */
function agm_sermons_render_import_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'You are not allowed to see this page.', '', array( 'response' => 403 ) );
	}
	$can_run  = current_user_can( 'manage_options' );
	$messages = array(
		'checked'  => array( 'success', 'The playlist was checked. The result is the first row of the log.' ),
		'csv'      => array( 'success', 'The CSV file was imported. The result is the first row of the log.' ),
		'nofile'   => array( 'error', 'No file was uploaded.' ),
		'badfile'  => array( 'error', 'The file must be a .csv file of 1 MB or less.' ),
		'restored' => array( 'success', 'The video was taken off the discard list.' ),
	);
	$msg = isset( $_GET['agm_msg'] ) ? sanitize_key( wp_unslash( $_GET['agm_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$next = wp_next_scheduled( AGM_SERMONS_IMPORT_HOOK );
	$log  = get_option( 'agm_sermons_import_log', array() );
	$log  = is_array( $log ) ? $log : array();

	echo '<div class="wrap"><h1>Sermon import</h1>';
	if ( isset( $messages[ $msg ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $messages[ $msg ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $msg ][1] ) . '</p></div>';
	}

	echo '<h2>Settings</h2><table class="form-table" role="presentation"><tbody>';
	echo '<tr><th scope="row">Playlist</th><td><code>' . esc_html( agm_sermons_playlist_id() ) . '</code> ';
	echo '(<a href="' . esc_url( agm_sermons_feed_url() ) . '" rel="noopener noreferrer" target="_blank">feed</a>)</td></tr>';
	echo '<tr><th scope="row">New sermons are</th><td>' . esc_html( 'publish' === agm_sermons_import_status() ? 'published' : 'saved as drafts' ) . '</td></tr>';
	echo '<tr><th scope="row">Automatic check</th><td>' . ( agm_sermons_auto_import_enabled()
		? ( $next ? 'On. Next: ' . esc_html( wp_date( 'Y-m-d H:i', $next ) ) . ' (' . ( 'daily' === agm_sermons_check_frequency() ? 'once a day' : 'twice a day' ) . ')' : 'On (starts within a few minutes)' )
		: 'Off. Turn it on in AGM Settings ("Check the playlist automatically").' ) . '</td></tr>';
	echo '</tbody></table>';
	echo '<p>Change the playlist, the status, the automatic check or how often it checks in <a href="' . esc_url( admin_url( 'admin.php?page=pods-settings-agm_settings' ) ) . '">AGM Settings</a>.</p>';

	echo '<h2>Check now</h2>';
	echo '<p>Reads the playlist feed. Creates a sermon for each new video, and updates existing sermons with what changed on YouTube. A field that someone edited here is left alone.</p>';
	if ( $can_run ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="agm_sermons_check">';
		wp_nonce_field( 'agm_sermons_check' );
		submit_button( 'Check now', 'primary', 'submit', false );
		echo '</form>';
	} else {
		echo '<p><em>Only administrators can run the import.</em></p>';
	}

	echo '<h2>Import older videos from a CSV file</h2>';
	echo '<p>The feed only holds the newest 15 videos. For older ones upload a CSV file with the columns <code>youtube_id,title,date,preacher,scripture,series,sermon_start</code>. Only the first is required, and the header row is optional. Write the date as 2026-12-14 and the sermon start as 1:05:20. Save the file as CSV UTF-8. For a video that already has a sermon, only empty fields are filled in. Discarded videos and sermons in the trash are skipped. New sermons are drafts.</p>';
	if ( $can_run ) {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="agm_sermons_csv">';
		wp_nonce_field( 'agm_sermons_csv' );
		echo '<p><label for="agm_csv">CSV file</label> <input type="file" id="agm_csv" name="agm_csv" accept=".csv,text/csv" required></p>';
		submit_button( 'Upload and import', 'secondary', 'submit', false );
		echo '</form>';
	} else {
		echo '<p><em>Only administrators can upload a file.</em></p>';
	}

	echo '<h2>Log</h2>';
	if ( empty( $log ) ) {
		echo '<p>Nothing has run yet.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Time</th><th>Started by</th><th>Seen</th><th>Created</th><th>Updated</th><th>Skipped</th><th>Errors</th><th>Changes</th></tr></thead><tbody>';
		foreach ( $log as $run ) {
			$errors  = isset( $run['errors'] ) && is_array( $run['errors'] ) ? $run['errors'] : array();
			$details = array(); // Runs logged before 0.17.0 have no notes, changes or updated count.
			foreach ( array( 'notes', 'changes' ) as $part ) {
				if ( isset( $run[ $part ] ) && is_array( $run[ $part ] ) ) {
					$details = array_merge( $details, $run[ $part ] );
				}
			}
			echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) $run['time'] ) ) . '</td>';
			echo '<td>' . esc_html( (string) $run['trigger'] ) . '</td>';
			echo '<td>' . (int) $run['seen'] . '</td><td>' . (int) $run['created'] . '</td>';
			echo '<td>' . ( isset( $run['updated'] ) ? (int) $run['updated'] : '' ) . '</td><td>' . (int) $run['skipped'] . '</td><td>';
			foreach ( $errors as $error ) {
				echo '<div>' . esc_html( $error ) . '</div>';
			}
			echo '</td><td>';
			foreach ( $details as $detail ) {
				echo '<div>' . esc_html( $detail ) . '</div>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	echo '<h2>Discarded videos</h2>';
	$discarded = agm_sermons_discarded();
	if ( empty( $discarded ) ) {
		echo '<p>None. Use "Discard" in the sermon list to keep a video (a duplicate stream, a non-service stream) from being imported again.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Video ID</th><th>Discarded</th><th></th></tr></thead><tbody>';
		foreach ( $discarded as $video_id => $time ) {
			echo '<tr><td><code>' . esc_html( (string) $video_id ) . '</code></td><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) $time ) ) . '</td><td>';
			if ( $can_run ) {
				$url = wp_nonce_url(
					admin_url( 'admin-post.php?action=agm_sermons_restore&video=' . rawurlencode( (string) $video_id ) ),
					'agm_sermons_restore_' . $video_id
				);
				echo '<a href="' . esc_url( $url ) . '">Restore</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
