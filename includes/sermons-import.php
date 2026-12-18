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
 * - WP-Cron event "agm_sermons_import" every three hours, only after an administrator turns on
 *   "Check the playlist automatically" in AGM Settings (off by default: a new install fetches nothing),
 *   and a "Check now" button on the AGM Components > Sermon import page.
 * - Creates records only. A video that already has a sermon (any status, including the trash) or was
 *   discarded is never created again. For an existing sermon only EMPTY fields are filled in.
 * - New records get the status from the "Status of imported sermons" setting (default draft).
 * - service_date = the published time in America/New_York, moved back to that Sunday when it falls
 *   on Sunday or on Monday before 12:00 (the stream goes live after the service, often past midnight).
 * - Optional title format "<title> | <preacher> | <date>" fills title, preacher_name and service_date.
 * - A local copy of the YouTube thumbnail is cached in uploads/agm-sermons/<id>.jpg (not in the Media
 *   Library), so a page never has to request an image from YouTube. See agm_sermon_local_thumbnail_url().
 * - CSV backfill (youtube_id,title,date; the header row is optional) for videos older than the feed's
 *   newest 15. Always created as drafts.
 * - "Discard" (sermon list row action) trashes the sermon and remembers the video ID so it is never
 *   imported again; Restore on the Sermon import page undoes it.
 * - Log of the last 20 runs (option agm_sermons_import_log): time, trigger, seen, created, skipped, errors.
 */

define( 'AGM_SERMONS_DEFAULT_PLAYLIST', 'UULVcRnaPIADgVci0g9MGB98PA' );
define( 'AGM_SERMONS_IMPORT_HOOK', 'agm_sermons_import' );
define( 'AGM_SERMONS_THUMBNAILS_PER_RUN', 20 );

/* Cron */

add_filter( 'cron_schedules', function ( $schedules ) {
	$schedules['agm_every_three_hours'] = array(
		'interval' => 3 * HOUR_IN_SECONDS,
		'display'  => 'Every three hours',
	);
	return $schedules;
} );

/**
 * The automatic check is opt-in: nothing is fetched from YouTube until an administrator ticks
 * "Check the playlist automatically" in AGM Settings. Check now and the CSV upload work either way.
 */
function agm_sermons_auto_import_enabled() {
	return in_array( strtolower( agm_setting( 'sermons_auto_import', '0' ) ), array( '1', 'yes', 'true', 'on' ), true );
}

add_action( 'init', function () {
	$next = wp_next_scheduled( AGM_SERMONS_IMPORT_HOOK );
	if ( agm_sermons_auto_import_enabled() ) {
		if ( ! $next ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'agm_every_three_hours', AGM_SERMONS_IMPORT_HOOK );
		}
	} elseif ( $next ) {
		wp_clear_scheduled_hook( AGM_SERMONS_IMPORT_HOOK );
	}
}, 20 );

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
 * Entries of an Atom feed: array of array( video_id, title, published, thumbnail ). No network.
 * Returns a WP_Error when the XML cannot be read. The feed is untrusted data: no DOCTYPE or entities,
 * no network access while parsing, every value validated.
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
		$thumbnail = '';
		$media     = $entry->children( 'http://search.yahoo.com/mrss/' );
		if ( isset( $media->group ) ) {
			$group = $media->group->children( 'http://search.yahoo.com/mrss/' );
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
			'video_id'  => $video_id,
			'title'     => sanitize_text_field( (string) $entry->title ),
			'published' => trim( (string) $entry->published ),
			'thumbnail' => $thumbnail ? $thumbnail : 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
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

/**
 * Process normalised entries (video_id, title, published | date, thumbnail): create new records and
 * fill empty fields of existing ones. Returns array( seen, created, skipped, errors ).
 */
function agm_sermons_process_entries( $entries, $status ) {
	$result    = array(
		'seen'    => 0,
		'created' => 0,
		'skipped' => 0,
		'errors'  => array(),
	);
	$existing  = agm_sermons_existing_videos();
	$discarded = agm_sermons_discarded();
	$post_type = agm_pod_name( 'sermon' );
	$wanted    = array();

	foreach ( $entries as $entry ) {
		$result['seen']++;
		$video_id = $entry['video_id'];

		if ( isset( $discarded[ $video_id ] ) ) {
			$result['skipped']++;
			continue;
		}

		$parsed   = agm_sermons_parse_title( $entry['title'] );
		$title    = $parsed ? $parsed['title'] : $entry['title'];
		$preacher = $parsed ? $parsed['preacher'] : '';
		$date     = '';
		if ( ! empty( $entry['date'] ) ) {
			$date = $entry['date'];
		} elseif ( ! empty( $entry['published'] ) ) {
			$date = agm_sermons_service_date( $entry['published'] );
		}
		if ( $parsed && $parsed['date'] ) {
			$date = $parsed['date'];
		}

		if ( isset( $existing[ $video_id ] ) ) {
			$result['skipped']++;
			if ( 'trash' !== $existing[ $video_id ]['status'] ) {
				agm_sermons_fill_empty( $existing[ $video_id ]['post_id'], array(
					'service_date'  => $date,
					'thumbnail_url' => $entry['thumbnail'],
					'preacher_name' => $preacher,
				) );
			}
			continue;
		}

		// A stream that has not started yet (scheduled in the future) is picked up on a later run.
		if ( empty( $entry['date'] ) && ! empty( $entry['published'] ) && strtotime( $entry['published'] ) > time() ) {
			$result['skipped']++;
			continue;
		}

		if ( '' === $title ) {
			$title = 'Sermon ' . $video_id;
		}
		$meta = array(
			'youtube_id'    => $video_id,
			'thumbnail_url' => $entry['thumbnail'],
		);
		if ( '' !== $date ) {
			$meta['service_date'] = $date;
		}
		if ( '' !== $preacher ) {
			$meta['preacher_name'] = $preacher;
		}
		$post = array(
			'post_type'   => $post_type,
			'post_status' => $status,
			'post_title'  => mb_substr( $title, 0, 200 ),
			'post_name'   => sanitize_title( mb_substr( $title, 0, 100 ) . ( '' !== $date ? '-' . $date : '' ) ),
			'meta_input'  => $meta,
		);
		$post_id = wp_insert_post( $post, true );
		if ( is_wp_error( $post_id ) ) {
			$result['errors'][] = 'Could not create ' . $video_id . ': ' . $post_id->get_error_message();
			continue;
		}
		$result['created']++;
		$existing[ $video_id ] = array(
			'post_id' => (int) $post_id,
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

/**
 * Fill the given meta fields of a record, only where the record has no value yet.
 */
function agm_sermons_fill_empty( $post_id, $values ) {
	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			continue;
		}
		if ( '' === trim( (string) get_post_meta( $post_id, $key, true ) ) ) {
			update_post_meta( $post_id, $key, $value );
		}
	}
}

/* Log */

/**
 * Add a run to the log (newest first, 20 kept).
 */
function agm_sermons_log_add( $trigger, $result ) {
	$log = get_option( 'agm_sermons_import_log', array() );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, array(
		'time'    => time(),
		'trigger' => $trigger,
		'seen'    => (int) $result['seen'],
		'created' => (int) $result['created'],
		'skipped' => (int) $result['skipped'],
		'errors'  => array_slice( array_map( function ( $message ) {
			return mb_substr( sanitize_text_field( $message ), 0, 300 );
		}, $result['errors'] ), 0, 10 ),
	) );
	update_option( 'agm_sermons_import_log', array_slice( $log, 0, 20 ), false );
}

/* Import */

/**
 * Fetch the feed and import it. $trigger: cron, manual or cli. Returns the run result
 * (seen, created, skipped, errors); the run is added to the log.
 */
function agm_sermons_import_run( $trigger = 'manual' ) {
	$result = array(
		'seen'    => 0,
		'created' => 0,
		'skipped' => 0,
		'errors'  => array(),
	);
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
 * Import a CSV file (youtube_id,title,date; header row optional) as drafts. Returns the run result;
 * the run is added to the log.
 */
function agm_sermons_import_csv( $path ) {
	$result  = array(
		'seen'    => 0,
		'created' => 0,
		'skipped' => 0,
		'errors'  => array(),
	);
	$entries = array();
	$handle  = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $handle ) {
		$result['errors'][] = 'The file could not be read.';
		agm_sermons_log_add( 'csv', $result );
		return $result;
	}
	$row_number = 0;
	while ( false !== ( $row = fgetcsv( $handle, 2000, ',', '"', '' ) ) ) {
		$row_number++;
		if ( 1 === $row_number && isset( $row[0] ) ) {
			$row[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $row[0] );
		}
		if ( array( null ) === $row || ( 1 === count( $row ) && '' === trim( (string) $row[0] ) ) ) {
			continue;
		}
		if ( 1 === $row_number && 'youtube_id' === strtolower( trim( (string) $row[0] ) ) ) {
			continue;
		}
		if ( count( $entries ) + $result['seen'] >= 500 ) {
			$result['errors'][] = 'Only the first 500 rows are read.';
			break;
		}
		$video_id = agm_sermons_extract_video_id( isset( $row[0] ) ? $row[0] : '' );
		if ( '' === $video_id ) {
			$result['seen']++;
			$result['errors'][] = 'Row ' . $row_number . ': no valid YouTube video ID.';
			continue;
		}
		$date = isset( $row[2] ) ? agm_sermons_parse_date( $row[2] ) : '';
		if ( isset( $row[2] ) && '' !== trim( (string) $row[2] ) && '' === $date ) {
			$result['errors'][] = 'Row ' . $row_number . ': the date "' . sanitize_text_field( $row[2] ) . '" was not understood, left empty.';
		}
		$entries[] = array(
			'video_id'  => $video_id,
			'title'     => isset( $row[1] ) ? sanitize_text_field( $row[1] ) : '',
			'date'      => $date,
			'thumbnail' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
		);
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$invalid = $result;
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	$result            = agm_sermons_process_entries( $entries, 'draft' );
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
		? ( $next ? 'On. Next: ' . esc_html( wp_date( 'Y-m-d H:i', $next ) ) . ' (every three hours)' : 'On (starts within a few minutes)' )
		: 'Off. Turn it on in AGM Settings ("Check the playlist automatically").' ) . '</td></tr>';
	echo '</tbody></table>';
	echo '<p>Change the playlist, the status or the automatic check in <a href="' . esc_url( admin_url( 'admin.php?page=pods-settings-agm_settings' ) ) . '">AGM Settings</a>.</p>';

	echo '<h2>Check now</h2>';
	echo '<p>Reads the playlist feed and creates a sermon for each new video. Existing sermons are never changed, apart from empty fields.</p>';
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
	echo '<p>The feed only holds the newest 15 videos. For older ones upload a CSV file with the columns <code>youtube_id,title,date</code> (the header row is optional; the date as 2026-12-14). Videos that already exist or were discarded are skipped. New sermons are drafts.</p>';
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
		echo '<table class="widefat striped"><thead><tr><th>Time</th><th>Started by</th><th>Seen</th><th>Created</th><th>Skipped</th><th>Errors</th></tr></thead><tbody>';
		foreach ( $log as $run ) {
			$errors = isset( $run['errors'] ) && is_array( $run['errors'] ) ? $run['errors'] : array();
			echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) $run['time'] ) ) . '</td>';
			echo '<td>' . esc_html( (string) $run['trigger'] ) . '</td>';
			echo '<td>' . (int) $run['seen'] . '</td><td>' . (int) $run['created'] . '</td><td>' . (int) $run['skipped'] . '</td><td>';
			foreach ( $errors as $error ) {
				echo '<div>' . esc_html( $error ) . '</div>';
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
