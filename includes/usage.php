<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where used: which pages, posts and widgets reference each AGM record, and which references
 * point at nothing (no record with that slug, or a record that is not published, so visitors
 * see nothing there).
 *
 * AGM Components > Where Used lists everything. Each AGM record's edit screen has a "Where used" box.
 * Scanned: post content of every post type (WPBakery pages included; drafts and private too)
 * and every widget (shortcodes and the AGM Component block).
 * Not scanned: Slider Revolution slides, theme options and other plugins' settings.
 */

/**
 * Shortcodes that point at a record: tag => [ kind, attribute holding the slug ].
 */
function agm_usage_reference_attrs() {
	return array(
		'agm_link'      => array( 'link', 'key' ),
		'agm_gathering' => array( 'gathering', 'key' ),
		'agm_address'   => array( 'location', 'location' ),
	);
}

function agm_usage_kind_labels() {
	return array(
		'link'      => 'AGM Links',
		'location'  => 'AGM Locations',
		'gathering' => 'AGM Gatherings',
	);
}

/**
 * Every AGM shortcode in a piece of content: [ [ 'tag' => 'agm_link', 'atts' => [...] ], ... ].
 * Covers typed shortcodes and the shortcode stored by the AGM Component block.
 * Escaped examples ([[agm_link ...]]) are not uses and are skipped.
 */
function agm_usage_shortcodes( $content ) {
	$found = array();
	if ( ! is_string( $content ) || false === strpos( $content, 'agm' ) ) {
		return $found;
	}

	// Block comments hold block settings as JSON, not shortcodes: read those through parse_blocks.
	$texts = array( preg_replace( '/<!--\s+\/?wp:.*?-->/s', '', $content ) );
	if ( false !== strpos( $content, 'wp:agm/component' ) && function_exists( 'parse_blocks' ) ) {
		$stack = parse_blocks( $content );
		while ( $stack ) {
			$block = array_shift( $stack );
			if ( 'agm/component' === $block['blockName'] && ! empty( $block['attrs']['shortcode'] ) ) {
				$texts[] = (string) $block['attrs']['shortcode'];
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$stack = array_merge( $stack, $block['innerBlocks'] );
			}
		}
	}

	foreach ( $texts as $text ) {
		if ( preg_match_all( '/(?<!\[)\[(agm_[a-z_]+)(\s[^\[\]]*)?\](?!\])/', $text, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$atts    = shortcode_parse_atts( isset( $match[2] ) ? trim( $match[2] ) : '' );
				$found[] = array(
					'tag'  => $match[1],
					'atts' => is_array( $atts ) ? $atts : array(),
				);
			}
		}
	}
	return $found;
}

/**
 * Every place that uses AGM shortcodes:
 * [ id => [ 'label', 'url', 'note', 'shortcodes' => [...] ] ], posts first, then widgets.
 */
function agm_usage_places() {
	global $wpdb, $wp_registered_sidebars;
	$places = array();

	// Posts of any type. Revisions, autosaves and trash are left out.
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_type, post_status, post_title, post_content FROM {$wpdb->posts}
		WHERE post_type NOT IN ( 'revision', 'customize_changeset', 'oembed_cache' )
		AND post_status NOT IN ( 'auto-draft', 'inherit', 'trash' )
		AND ( post_content LIKE %s OR post_content LIKE %s )
		ORDER BY post_type, post_title",
		'%' . $wpdb->esc_like( '[agm_' ) . '%',
		'%' . $wpdb->esc_like( 'wp:agm/component' ) . '%'
	) );
	foreach ( $rows as $row ) {
		$shortcodes = agm_usage_shortcodes( $row->post_content );
		if ( ! $shortcodes ) {
			continue;
		}
		$type   = get_post_type_object( $row->post_type );
		$status = get_post_status_object( $row->post_status );
		$places[ 'post-' . $row->ID ] = array(
			'label'      => ( '' !== $row->post_title ? $row->post_title : '(no title)' ),
			'url'        => get_edit_post_link( $row->ID, 'raw' ),
			'note'       => trim( ( $type ? $type->labels->singular_name : $row->post_type ) . ( 'publish' !== $row->post_status ? ', ' . ( $status ? $status->label : $row->post_status ) : '' ) ),
			'shortcodes' => $shortcodes,
		);
	}

	// Widgets: find which widget area each one is in.
	$area_of = array();
	foreach ( (array) wp_get_sidebars_widgets() as $sidebar => $ids ) {
		foreach ( (array) $ids as $widget_id ) {
			$area_of[ $widget_id ] = $sidebar;
		}
	}
	$options = $wpdb->get_col( $wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND ( option_value LIKE %s OR option_value LIKE %s )",
		$wpdb->esc_like( 'widget_' ) . '%',
		'%' . $wpdb->esc_like( '[agm_' ) . '%',
		'%' . $wpdb->esc_like( 'agm/component' ) . '%'
	) );
	foreach ( $options as $option ) {
		$base = substr( $option, strlen( 'widget_' ) );
		foreach ( (array) get_option( $option ) as $number => $instance ) {
			if ( ! is_array( $instance ) ) {
				continue;
			}
			$text       = implode( "\n", array_filter( $instance, 'is_string' ) );
			$shortcodes = agm_usage_shortcodes( $text );
			if ( ! $shortcodes ) {
				continue;
			}
			$widget_id = $base . '-' . $number;
			$sidebar   = isset( $area_of[ $widget_id ] ) ? $area_of[ $widget_id ] : '';
			if ( 'wp_inactive_widgets' === $sidebar || '' === $sidebar ) {
				$area = 'Inactive widgets';
			} elseif ( isset( $wp_registered_sidebars[ $sidebar ]['name'] ) ) {
				$area = $wp_registered_sidebars[ $sidebar ]['name'];
			} else {
				$area = $sidebar;
			}
			$places[ 'widget-' . $widget_id ] = array(
				'label'      => 'Widget in ' . $area,
				'url'        => admin_url( 'widgets.php' ),
				'note'       => ( 'Inactive widgets' === $area ? 'not shown on the site' : $widget_id ),
				'shortcodes' => $shortcodes,
			);
		}
	}

	return $places;
}

/**
 * Usage, indexed:
 *   refs[ kind ][ slug ][ place id ] = [ 'place' => ..., 'count' => n ]   (slug in dashed form)
 *   underscored[ kind ][ key as written ][ place id ] = same, for keys written with underscores
 *   other[ label ][ place id ]       = [ 'place' => ..., 'count' => n ]   (contact, social, group)
 */
function agm_usage_index() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = array(
		'refs'        => array(),
		'underscored' => array(),
		'other'       => array(),
	);
	$map = agm_usage_reference_attrs();
	foreach ( agm_usage_places() as $place_id => $place ) {
		foreach ( $place['shortcodes'] as $sc ) {
			if ( isset( $map[ $sc['tag'] ] ) ) {
				list( $kind, $attr ) = $map[ $sc['tag'] ];
				$raw  = isset( $sc['atts'][ $attr ] ) ? sanitize_title( $sc['atts'][ $attr ] ) : '';
				$slug = agm_slug( $raw );
				if ( $raw !== $slug ) {
					if ( ! isset( $index['underscored'][ $kind ][ $raw ][ $place_id ] ) ) {
						$index['underscored'][ $kind ][ $raw ][ $place_id ] = array(
							'place' => $place,
							'count' => 0,
						);
					}
					$index['underscored'][ $kind ][ $raw ][ $place_id ]['count']++;
				}
				$bucket = &$index['refs'][ $kind ][ $slug ];
			} else {
				$label = '[' . $sc['tag'] . ']';
				if ( 'agm_contact' === $sc['tag'] && ! empty( $sc['atts']['item'] ) ) {
					$label = '[agm_contact item="' . $sc['atts']['item'] . '"]';
				}
				$bucket = &$index['other'][ $label ];
			}
			if ( ! isset( $bucket[ $place_id ] ) ) {
				$bucket[ $place_id ] = array(
					'place' => $place,
					'count' => 0,
				);
			}
			$bucket[ $place_id ]['count']++;
			unset( $bucket );
		}
	}
	return $index;
}

/**
 * AGM records of one kind, any status but trash: slug (dashed form) => WP_Post.
 */
function agm_usage_records( $kind ) {
	$out   = array();
	$posts = get_posts( array(
		'post_type'   => agm_pod_name( $kind ),
		'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ),
		'numberposts' => -1,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	foreach ( $posts as $post ) {
		if ( '' !== $post->post_name ) {
			$slug = agm_slug( $post->post_name );
			if ( ! isset( $out[ $slug ] ) || false === strpos( $post->post_name, '_' ) ) {
				$out[ $slug ] = $post;
			}
		}
	}
	return $out;
}

/**
 * "Page title (Page, Draft) ×2" items as an HTML list.
 */
function agm_usage_places_html( $uses ) {
	$items = array();
	foreach ( $uses as $use ) {
		$place = $use['place'];
		$label = esc_html( $place['label'] );
		if ( ! empty( $place['url'] ) ) {
			$label = '<a href="' . esc_url( $place['url'] ) . '">' . $label . '</a>';
		}
		$note    = '' !== $place['note'] ? ' <span class="description">(' . esc_html( $place['note'] ) . ')</span>' : '';
		$count   = $use['count'] > 1 ? ' &times;' . (int) $use['count'] : '';
		$items[] = '<li>' . $label . $note . $count . '</li>';
	}
	return '<ul class="agm-usage__places">' . implode( '', $items ) . '</ul>';
}

/**
 * An AGM Link that is a social profile is used wherever [agm_social] lists it, without being
 * named in a shortcode. Returns that note and those places, or '' for other records.
 */
function agm_usage_social_html( $post ) {
	if ( agm_pod_name( 'link' ) !== $post->post_type ) {
		return '';
	}
	$networks = agm_social_networks();
	$network  = (string) get_post_meta( $post->ID, 'social_network', true );
	if ( ! isset( $networks[ $network ] ) ) {
		return '';
	}
	$label = 'Social profile (' . $networks[ $network ] . '): ';
	$used  = agm_social_record_links();
	if ( 'publish' !== $post->post_status ) {
		return '<p class="description">' . esc_html( $label . 'not shown, because the link is not published.' ) . '</p>';
	}
	if ( ! isset( $used[ $network ] ) || $used[ $network ]['id'] !== (int) $post->ID ) {
		return '<p class="description">' . esc_html( $label . 'not shown, because another published link for this network comes first.' ) . '</p>';
	}
	$index = agm_usage_index();
	$uses  = isset( $index['other']['[agm_social]'] ) ? $index['other']['[agm_social]'] : array();
	$note  = $label . 'shown by [agm_social]' . ( $uses ? ', which is used in:' : ', which is not used anywhere yet.' );
	return '<p class="description">' . esc_html( $note ) . '</p>' . ( $uses ? agm_usage_places_html( $uses ) : '' );
}

/* ---------- AGM Components > Where Used (menu item: includes/admin-menu.php) ---------- */

function agm_usage_render_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$index    = agm_usage_index();
	$problems = array();
	$sections = '';

	foreach ( agm_usage_kind_labels() as $kind => $title ) {
		$records = agm_usage_records( $kind );
		$refs    = isset( $index['refs'][ $kind ] ) ? $index['refs'][ $kind ] : array();

		// References that render nothing for visitors.
		foreach ( $refs as $slug => $uses ) {
			if ( '' === $slug ) {
				$reason = 'no record chosen (empty key)';
			} elseif ( ! isset( $records[ $slug ] ) ) {
				$reason = 'no record with this slug';
			} elseif ( 'publish' !== $records[ $slug ]->post_status ) {
				$reason = 'record is not published (' . $records[ $slug ]->post_status . ')';
			} else {
				continue;
			}
			$problems[] = '<tr><td>' . esc_html( $title ) . '</td><td><code>' . esc_html( $slug ) . '</code></td><td>' . esc_html( $reason ) . '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
		}

		// Keys written with underscores: they still work, but slugs use dashes.
		if ( ! empty( $index['underscored'][ $kind ] ) ) {
			foreach ( $index['underscored'][ $kind ] as $raw => $uses ) {
				$problems[] = '<tr><td>' . esc_html( $title ) . '</td><td><code>' . esc_html( $raw ) . '</code></td><td>'
					. esc_html( 'written with underscores; it still works, but change it to ' . agm_slug( $raw ) )
					. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
			}
		}

		// Records whose slug still has underscores (saved before dashes were enforced).
		foreach ( $records as $slug => $post ) {
			if ( false !== strpos( $post->post_name, '_' ) ) {
				$problems[] = '<tr><td>' . esc_html( $title ) . '</td><td><code>' . esc_html( $post->post_name ) . '</code></td><td>'
					. esc_html( 'record slug has underscores; it becomes ' . $slug . ' the next time the record is saved while published, and existing shortcodes keep working' )
					. '</td><td><span class="description">Open the record and click Update.</span></td></tr>';
			}
		}

		// Two published links for the same social network: [agm_social] uses only the first.
		if ( 'link' === $kind ) {
			$by_network = array();
			foreach ( $records as $slug => $post ) {
				$network = (string) get_post_meta( $post->ID, 'social_network', true );
				if ( '' !== $network && 'publish' === $post->post_status ) {
					$by_network[ $network ][] = $post->post_name;
				}
			}
			$used_links = agm_social_record_links();
			foreach ( $by_network as $network => $slugs ) {
				if ( count( $slugs ) > 1 ) {
					$problems[] = '<tr><td>' . esc_html( $title ) . '</td><td><code>' . esc_html( implode( ', ', $slugs ) ) . '</code></td><td>'
						. esc_html( 'several published links for ' . $network . '; [agm_social] uses only the first by menu order' . ( isset( $used_links[ $network ] ) ? ' (' . $used_links[ $network ]['url'] . ')' : '' ) )
						. '</td><td><span class="description">Set "Social network" on one link only.</span></td></tr>';
				}
			}
		}

		$rows = '';
		foreach ( $records as $slug => $post ) {
			$name = esc_html( '' !== $post->post_title ? $post->post_title : '(no title)' );
			$edit = get_edit_post_link( $post->ID, 'raw' );
			if ( $edit ) {
				$name = '<a href="' . esc_url( $edit ) . '">' . $name . '</a>';
			}
			$status = 'publish' !== $post->post_status ? ' <span class="description">(' . esc_html( $post->post_status ) . ')</span>' : '';
			$used   = ( isset( $refs[ $slug ] ) ? agm_usage_places_html( $refs[ $slug ] ) : '' ) . agm_usage_social_html( $post );
			if ( '' === $used ) {
				$used = '<span class="description">Not used</span>';
			}
			$rows  .= '<tr><td><strong>' . $name . '</strong>' . $status . '</td><td><code>' . esc_html( $post->post_name ) . '</code></td><td>' . $used . '</td></tr>';
		}
		if ( '' === $rows ) {
			$rows = '<tr><td colspan="3"><span class="description">No records.</span></td></tr>';
		}
		$sections .= '<h2>' . esc_html( $title ) . '</h2>'
			. '<table class="widefat striped agm-usage"><thead><tr><th>Record</th><th>Slug (key)</th><th>Used in</th></tr></thead><tbody>' . $rows . '</tbody></table>';
	}

	$other = '';
	ksort( $index['other'] );
	foreach ( $index['other'] as $label => $uses ) {
		$other .= '<tr><td><code>' . esc_html( $label ) . '</code></td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}

	echo '<div class="wrap"><h1>AGM Components: where used</h1>';
	echo '<p>Where each AGM record is used, across pages, posts (drafts and private ones too) and widgets. '
		. 'A shortcode finds its record by slug, so renaming a slug breaks the places listed for it. '
		. 'Not checked: Slider Revolution slides, theme options and other plugins\' settings.</p>';

	echo '<h2>Problems</h2>';
	if ( $problems ) {
		echo '<p>Unless the Why column says it still works, these render nothing for visitors (logged-in editors see an HTML comment explaining why).</p>';
		echo '<table class="widefat striped agm-usage"><thead><tr><th>Kind</th><th>Slug (key)</th><th>Why</th><th>Used in</th></tr></thead><tbody>'
			. implode( '', $problems ) . '</tbody></table>'; // Built from escaped parts above.
	} else {
		echo '<p>None: every reference points at a published record.</p>';
	}

	echo $sections; // Built from escaped parts above.

	echo '<h2>Other components</h2>';
	echo $other
		? '<table class="widefat striped agm-usage"><thead><tr><th>Shortcode</th><th>Used in</th></tr></thead><tbody>' . $other . '</tbody></table>'
		: '<p class="description">None used.</p>';
	echo '<style>.agm-usage__places{margin:0}.agm-usage__places li{margin:0 0 2px}.agm-usage td{vertical-align:top}</style>';
	echo '</div>';
}

/* ---------- "Where used" box on each record's edit screen ---------- */

add_action( 'add_meta_boxes', function () {
	foreach ( array_keys( agm_usage_kind_labels() ) as $kind ) {
		add_meta_box( 'agm-where-used', 'Where used', 'agm_usage_render_box', agm_pod_name( $kind ), 'side', 'low', array( 'kind' => $kind ) );
	}
} );

function agm_usage_render_box( $post, $box ) {
	$kind  = $box['args']['kind'];
	$index = agm_usage_index();
	$slug  = agm_slug( $post->post_name );
	$uses  = ( '' !== $slug && isset( $index['refs'][ $kind ][ $slug ] ) ) ? $index['refs'][ $kind ][ $slug ] : array();

	$social = agm_usage_social_html( $post );
	if ( $uses ) {
		echo agm_usage_places_html( $uses ); // Escaped inside.
		echo '<p class="description">Shortcodes find this record by its slug, <code>' . esc_html( $post->post_name ) . '</code>. Changing the slug breaks these places unless you update them too.</p>';
	} elseif ( '' === $social ) {
		echo '<p class="description">Not used in any page, post or widget.</p>';
	}
	echo $social; // Escaped inside.
	if ( 'publish' !== $post->post_status && $uses ) {
		echo '<p><strong>This record is not published, so these places show nothing to visitors.</strong></p>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=agm-where-used' ) ) . '">All AGM records: where used</a></p>';
}
