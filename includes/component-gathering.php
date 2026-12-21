<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [agm_gathering key="sunday-worship" format="card"]
 *
 * key     agm_gatherings slug (required)
 * format  compact | card | short   (default compact)
 *         short:   when only, inline, e.g. "Sundays at 11:30 AM" (usable inside a sentence)
 *         compact: name and when
 *         card:    name, when, where (from attendance mode), online link, summary
 * icon    optional icon name, e.g. clock or church (see agm_icons())
 */
add_shortcode( 'agm_gathering', function ( $atts ) {
	$a = shortcode_atts( array(
		'key'    => '',
		'format' => 'compact',
		'icon'   => '',
	), $atts, 'agm_gathering' );

	$pod = agm_get_record( 'gathering', $a['key'] );
	if ( ! $pod ) {
		return agm_missing( 'agm_gathering', 'no published gathering with key "' . $a['key'] . '"' );
	}
	$block = 'short' !== agm_allowed( $a['format'], array( 'compact', 'card', 'short' ), 'compact' );
	return agm_with_icon( agm_render_gathering( $pod, $a ), $a['icon'], $block );
} );

/**
 * "Sundays at 11:30 AM" or "Sundays, 11:30 AM to 1:00 PM".
 */
function agm_gathering_when( $pod ) {
	$day   = trim( (string) $pod->display( 'day_of_week' ) );
	$start = agm_format_time( $pod->field( 'start_time' ) );
	$end   = agm_format_time( $pod->field( 'end_time' ) );

	if ( '' === $day || '' === $start ) {
		return '';
	}
	$days = ucfirst( strtolower( $day ) ) . 's';
	if ( '' !== $end ) {
		return $days . ', ' . $start . ' to ' . $end;
	}
	return $days . ' at ' . $start;
}

function agm_render_gathering( $pod, $args = array() ) {
	$args   = wp_parse_args( $args, array( 'format' => 'compact' ) );
	$format = agm_allowed( $args['format'], array( 'compact', 'card', 'short' ), 'compact' );

	$name = (string) $pod->field( 'post_title' );
	$when = agm_gathering_when( $pod );
	if ( '' === $when ) {
		return agm_missing( 'agm_gathering', 'gathering "' . $pod->field( 'post_name' ) . '" is missing day or start time' );
	}

	if ( 'short' === $format ) {
		return '<span class="agm-gathering agm-gathering--short">' . esc_html( $when ) . '</span>';
	}

	$html  = '<div class="agm-gathering agm-gathering--' . $format . '">';
	$html .= '<p class="agm-gathering__name">' . esc_html( $name ) . '</p>';
	$html .= '<p class="agm-gathering__when">' . esc_html( $when ) . '</p>';

	if ( 'card' === $format ) {
		$mode     = agm_normalize( $pod->field( 'attendance_mode' ) );
		$location = agm_get_record_by_id( 'location', agm_related_id( $pod, 'location' ) );
		$online   = agm_get_record_by_id( 'link', agm_related_id( $pod, 'online_link' ) );

		$where = array();
		if ( in_array( $mode, array( 'in_person', 'hybrid' ), true ) && $location ) {
			$where[] = agm_render_address( $location, array( 'format' => 'inline' ) );
		}
		if ( in_array( $mode, array( 'online', 'hybrid' ), true ) ) {
			$where[] = $online
				? agm_render_link( $online, array( 'emphasis' => 'tertiary' ) )
				: '<span class="agm-gathering__online-text">Online</span>';
		}
		foreach ( array_filter( $where ) as $line ) {
			$html .= '<p class="agm-gathering__where">' . $line . '</p>';
		}

		$summary = agm_field( $pod, 'summary' );
		if ( '' !== $summary ) {
			$html .= '<p class="agm-gathering__summary">' . agm_paragraph( $summary ) . '</p>';
		}
	}

	$html .= '</div>';
	return $html;
}
