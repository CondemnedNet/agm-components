<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Video on a record page, from the record's Video URL (media_url): YouTube or Vimeo.
 *
 * Nothing is requested from either service until the visitor presses play (assets/agm-player.js then
 * loads youtube-nocookie.com, or player.vimeo.com with dnt=1). No thumbnail is ever fetched from
 * them: the poster is the record's own featured image, or the title on a plain panel. Without
 * JavaScript the poster is a link to the video on its own site.
 */

/**
 * "1h2m3s", "2m10s", "90s" or plain seconds as a number of seconds (0 when not a time).
 */
function agm_media_seconds( $value ) {
	$value = strtolower( trim( (string) $value ) );
	if ( '' === $value ) {
		return 0;
	}
	if ( ctype_digit( $value ) ) {
		return (int) $value;
	}
	if ( preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $value, $m ) ) {
		return ( isset( $m[1] ) ? (int) $m[1] : 0 ) * 3600 + ( isset( $m[2] ) ? (int) $m[2] : 0 ) * 60 + ( isset( $m[3] ) ? (int) $m[3] : 0 );
	}
	return 0;
}

/**
 * A video address as array( 'provider' => 'youtube' | 'vimeo', 'id' => ..., 'hash' => ..., 'start' => seconds,
 * 'watch' => public page address ), or null when it is not an address of either.
 */
function agm_parse_media_url( $url ) {
	$url   = trim( (string) $url );
	$parts = wp_parse_url( $url );
	if ( ! $parts || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return null;
	}
	$host = preg_replace( '/^(www|m)\./', '', strtolower( $parts['host'] ) );
	$path = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$segs = '' === $path ? array() : explode( '/', $path );
	$qs   = array();
	if ( ! empty( $parts['query'] ) ) {
		parse_str( $parts['query'], $qs );
	}

	// YouTube.
	$id = '';
	if ( 'youtu.be' === $host && $segs ) {
		$id = $segs[0];
	} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
		if ( 'youtube.com' === $host && 'watch' === ( isset( $segs[0] ) ? $segs[0] : '' ) && isset( $qs['v'] ) && is_string( $qs['v'] ) ) {
			$id = $qs['v'];
		} elseif ( isset( $segs[1] ) && in_array( $segs[0], array( 'embed', 'shorts', 'live' ), true ) && ( 'youtube.com' === $host || 'embed' === $segs[0] ) ) {
			$id = $segs[1];
		}
	}
	if ( '' !== $id ) {
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return null;
		}
		$start = 0;
		foreach ( array( 't', 'start' ) as $name ) {
			if ( ! $start && isset( $qs[ $name ] ) && is_string( $qs[ $name ] ) ) {
				$start = agm_media_seconds( $qs[ $name ] );
			}
		}
		return array(
			'provider' => 'youtube',
			'id'       => $id,
			'hash'     => '',
			'start'    => $start,
			'watch'    => 'https://www.youtube.com/watch?v=' . $id . ( $start > 0 ? '&t=' . $start . 's' : '' ),
		);
	}

	// Vimeo.
	if ( 'vimeo.com' === $host || 'player.vimeo.com' === $host ) {
		$id   = '';
		$hash = '';
		if ( 'player.vimeo.com' === $host ) {
			if ( isset( $segs[0], $segs[1] ) && 'video' === $segs[0] ) {
				$id = $segs[1];
			}
			if ( isset( $qs['h'] ) && is_string( $qs['h'] ) ) {
				$hash = $qs['h'];
			}
		} else {
			foreach ( $segs as $i => $seg ) {
				if ( ctype_digit( $seg ) ) {
					$id = $seg;
					if ( isset( $segs[ $i + 1 ] ) ) {
						$hash = $segs[ $i + 1 ];
					}
					break;
				}
			}
		}
		if ( ! preg_match( '/^\d{6,12}$/', $id ) ) {
			return null;
		}
		if ( '' !== $hash && ! preg_match( '/^[A-Za-z0-9]{6,20}$/', $hash ) ) {
			$hash = '';
		}
		$start = 0;
		if ( ! empty( $parts['fragment'] ) && preg_match( '/^t=(.+)$/', $parts['fragment'], $m ) ) {
			$start = agm_media_seconds( $m[1] );
		} elseif ( isset( $qs['t'] ) && is_string( $qs['t'] ) ) {
			$start = agm_media_seconds( $qs['t'] );
		}
		return array(
			'provider' => 'vimeo',
			'id'       => $id,
			'hash'     => $hash,
			'start'    => $start,
			'watch'    => 'https://vimeo.com/' . $id . ( '' !== $hash ? '/' . $hash : '' ),
		);
	}

	return null;
}

/**
 * The click-to-play player for a video address, or '' when it is empty or not YouTube / Vimeo.
 * $args: title (accessible name and text on the panel), poster_id (attachment ID of the picture).
 */
function agm_render_media_player( $url, $args = array() ) {
	$video = agm_parse_media_url( $url );
	if ( ! $video ) {
		return '';
	}
	$args  = wp_parse_args( $args, array( 'title' => '', 'poster_id' => 0 ) );
	$title = wp_strip_all_tags( (string) $args['title'] );
	wp_enqueue_script( 'agm-player', AGM_COMPONENTS_URL . 'assets/agm-player.js', array(), AGM_COMPONENTS_VERSION, true );

	$picture = '';
	if ( absint( $args['poster_id'] ) ) {
		$picture = wp_get_attachment_image( absint( $args['poster_id'] ), function_exists( 'agm_asset_image_size' ) ? agm_asset_image_size( absint( $args['poster_id'] ), 'record_photo', 'large' ) : 'large', false, array( 'alt' => '', 'class' => 'agm-player__img', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 100vw, 720px' ) );
	}

	$html  = '<div class="agm-player' . ( '' === $picture ? ' agm-player--text' : '' ) . '" data-provider="' . esc_attr( $video['provider'] ) . '" data-video="' . esc_attr( $video['id'] ) . '"';
	$html .= '' !== $video['hash'] ? ' data-hash="' . esc_attr( $video['hash'] ) . '"' : '';
	$html .= $video['start'] > 0 ? ' data-start="' . (int) $video['start'] . '"' : '';
	$html .= ' data-title="' . esc_attr( $title ) . '">';
	// A real link to the video on its own site, so it works without JavaScript; agm-player.js turns it into a button.
	$html .= '<a class="agm-player__button" href="' . esc_url( $video['watch'] ) . '" aria-label="' . esc_attr( 'Play: ' . $title ) . '">';
	if ( '' !== $picture ) {
		$html .= $picture;
	} else {
		$html .= '<span class="agm-player__title" aria-hidden="true">' . esc_html( $title ) . '</span>';
	}
	$html .= '<span class="agm-player__icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M8 5v14l11-7z"/></svg></span>';
	$html .= '</a></div>';
	return $html;
}
