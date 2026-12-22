<?php
/**
 * Where Used > Site images: images used by AGM components whose role does not fit the slot they sit
 * in, and images used by AGM components that have no role. Added to the Where Used page through the
 * 'agm_usage_report_after' action. The places come from agm_asset_targets() (includes/asset-roles.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every use of an image by an AGM component, from the targets:
 * [ [ 'id' => attachment ID, 'slots' => accepted slots, 'label' => place title, 'url' => edit link ] ].
 * Filter: 'agm_asset_uses'.
 */
function agm_asset_uses() {
	$uses    = array();
	$targets = agm_asset_targets();

	$by_tag = array();
	foreach ( $targets as $target ) {
		if ( ! empty( $target['shortcode'] ) && ! empty( $target['param'] ) && ! empty( $target['slot'] ) ) {
			$by_tag[ $target['shortcode'] ][] = $target;
		}
	}
	if ( $by_tag ) {
		foreach ( agm_usage_places() as $place ) {
			foreach ( $place['shortcodes'] as $shortcode ) {
				if ( ! isset( $by_tag[ $shortcode['tag'] ] ) ) {
					continue;
				}
				foreach ( $by_tag[ $shortcode['tag'] ] as $target ) {
					$id = isset( $shortcode['atts'][ $target['param'] ] ) ? absint( $shortcode['atts'][ $target['param'] ] ) : 0;
					if ( ! $id ) {
						continue;
					}
					$slots = array( $target['slot'] );
					if ( ! empty( $target['style_param'] ) && ! empty( $target['style_slots'] ) ) {
						$style = isset( $shortcode['atts'][ $target['style_param'] ] ) ? (string) $shortcode['atts'][ $target['style_param'] ] : '';
						if ( '' === $style ) {
							$slots = array_merge( $slots, array_values( $target['style_slots'] ) ); // Not chosen: either picture kind is fine.
						} elseif ( isset( $target['style_slots'][ $style ] ) ) {
							$slots = array( $target['style_slots'][ $style ] );
						}
					}
					$uses[] = array( 'id' => $id, 'slots' => array_values( array_unique( $slots ) ), 'label' => $place['label'], 'url' => $place['url'] );
				}
			}
		}
	}

	foreach ( $targets as $target ) {
		if ( empty( $target['featured'] ) || empty( $target['post_type'] ) || empty( $target['slot'] ) || ! post_type_exists( $target['post_type'] ) ) {
			continue;
		}
		$posts = get_posts( array(
			'post_type'      => $target['post_type'],
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		) );
		foreach ( $posts as $post_id ) {
			$id = (int) get_post_thumbnail_id( $post_id );
			if ( $id ) {
				$uses[] = array( 'id' => $id, 'slots' => array( $target['slot'] ), 'label' => get_the_title( $post_id ), 'url' => get_edit_post_link( $post_id, 'raw' ) );
			}
		}
	}

	foreach ( $targets as $target ) {
		if ( empty( $target['pods_field'] ) || empty( $target['post_type'] ) || empty( $target['slot'] ) || ! post_type_exists( $target['post_type'] ) ) {
			continue;
		}
		$posts = get_posts( array(
			'post_type'      => $target['post_type'],
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_key'       => $target['pods_field'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		) );
		foreach ( $posts as $post_id ) {
			foreach ( agm_asset_field_ids( $post_id, $target['pods_field'] ) as $id ) {
				$uses[] = array( 'id' => $id, 'slots' => array( $target['slot'] ), 'label' => get_the_title( $post_id ), 'url' => get_edit_post_link( $post_id, 'raw' ) );
			}
		}
	}
	return (array) apply_filters( 'agm_asset_uses', $uses );
}

function agm_asset_report_image_cell( $id ) {
	$thumb = wp_get_attachment_image( $id, array( 60, 60 ), false, array( 'style' => 'width:60px;height:auto;vertical-align:middle;margin-right:8px', 'alt' => '' ) );
	$title = get_the_title( $id );
	$link  = get_edit_post_link( $id, 'raw' );
	$title = '' !== $title ? $title : 'Image ' . $id;
	return $thumb . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
}

add_action( 'agm_usage_report_after', function () {
	$slots   = agm_asset_slots();
	$misfit  = array();
	$no_role = array();
	foreach ( agm_asset_uses() as $use ) {
		if ( ! wp_attachment_is_image( $use['id'] ) ) {
			continue;
		}
		$roles = agm_asset_image_roles( $use['id'] );
		$place = ( ! empty( $use['url'] ) ? '<a href="' . esc_url( $use['url'] ) . '">' . esc_html( $use['label'] ) . '</a>' : esc_html( $use['label'] ) );
		$wanted = array();
		foreach ( $use['slots'] as $slot ) {
			$wanted[] = isset( $slots[ $slot ] ) ? $slots[ $slot ] : $slot;
		}
		if ( ! $roles ) {
			$no_role[ $use['id'] ]['places'][] = $place;
			continue;
		}
		$fits = false;
		foreach ( $roles as $term ) {
			if ( array_intersect( $use['slots'], agm_asset_role_slots( $term->term_id ) ) ) {
				$fits = true;
				break;
			}
		}
		if ( ! $fits ) {
			$misfit[] = array(
				'id'     => $use['id'],
				'roles'  => implode( ', ', wp_list_pluck( $roles, 'name' ) ),
				'slots'  => implode( ' or ', $wanted ),
				'place'  => $place,
			);
		}
	}

	echo '<h2>Site images</h2>';
	echo '<p class="description">Images used by AGM components, checked against their asset roles (Media > Asset roles). Nothing here stops an image from showing; it only points out images that were likely picked by mistake or never given a role. <a href="' . esc_url( admin_url( 'admin.php?page=agm-image-sizes' ) ) . '">AGM Components &gt; Image sizes</a> shows which generated sizes are still requested.</p>';

	echo '<h3>Role does not fit the slot</h3>';
	if ( ! $misfit ) {
		echo '<p>None.</p>';
	} else {
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Image</th><th>Its roles</th><th>Used as</th><th>Used in</th></tr></thead><tbody>';
		foreach ( $misfit as $row ) {
			echo '<tr><td>' . agm_asset_report_image_cell( $row['id'] ) . '</td><td>' . esc_html( $row['roles'] ) . '</td><td>' . esc_html( $row['slots'] ) . '</td><td>' . $row['place'] . '</td></tr>'; // Escaped above.
		}
		echo '</tbody></table>';
	}

	echo '<h3>Images with no role</h3>';
	if ( ! $no_role ) {
		echo '<p>None.</p>';
	} else {
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Image</th><th>Used in</th></tr></thead><tbody>';
		foreach ( $no_role as $id => $row ) {
			echo '<tr><td>' . agm_asset_report_image_cell( $id ) . '</td><td>' . implode( ', ', array_unique( $row['places'] ) ) . '</td></tr>'; // Escaped above.
		}
		echo '</tbody></table>';
	}
} );
