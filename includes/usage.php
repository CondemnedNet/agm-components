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
		'agm_ministry'  => array( 'ministry', 'key' ),
		'agm_person'    => array( 'person', 'key' ),
		'agm_sermon'    => array( 'sermon', 'key' ),
	);
}

function agm_usage_kind_labels() {
	return array(
		'link'      => 'AGM Links',
		'location'  => 'AGM Locations',
		'gathering' => 'AGM Gatherings',
		'ministry'  => 'AGM Ministries',
		'person'    => 'AGM People',
		'sermon'    => 'AGM Sermons',
	);
}

/**
 * What a shortcode points at: [ [ 'type' => 'key'|'page'|'href', 'value' => string ], ... ].
 * [agm_link] takes one target, with the render precedence key, then page, then href; with none
 * given it is an empty key (rendered as nothing, and reported). Other tags return nothing: their
 * references are the record attributes in agm_usage_reference_attrs(). Other components that link
 * (such as cards) add their attributes here.
 */
function agm_usage_link_targets( $tag, $atts ) {
	$atts = is_array( $atts ) ? $atts : array();
	if ( 'agm_card' === $tag ) {
		// A card's page wins over its link; a link starting with "/" is a path, anything else a link record key.
		if ( isset( $atts['page'] ) && '' !== trim( (string) $atts['page'] ) ) {
			return array( array( 'type' => 'page', 'value' => trim( (string) $atts['page'] ) ) );
		}
		if ( isset( $atts['link'] ) && '' !== trim( (string) $atts['link'] ) ) {
			$link = trim( (string) $atts['link'] );
			return array( array( 'type' => 0 === strpos( $link, '/' ) ? 'href' : 'key', 'value' => $link ) );
		}
		return array();
	}
	if ( 'agm_hero' === $tag ) {
		// Up to two buttons, each with the same rule as a card (page wins over link).
		$targets = array();
		foreach ( array( 1, 2 ) as $n ) {
			$page = isset( $atts[ 'button' . $n . '_page' ] ) ? trim( (string) $atts[ 'button' . $n . '_page' ] ) : '';
			$link = isset( $atts[ 'button' . $n . '_link' ] ) ? trim( (string) $atts[ 'button' . $n . '_link' ] ) : '';
			if ( '' !== $page ) {
				$targets[] = array( 'type' => 'page', 'value' => $page );
			} elseif ( '' !== $link ) {
				$targets[] = array( 'type' => 0 === strpos( $link, '/' ) ? 'href' : 'key', 'value' => $link );
			}
		}
		return $targets;
	}
	if ( 'agm_link' !== $tag ) {
		return array();
	}
	foreach ( array( 'key', 'page', 'href' ) as $type ) {
		if ( isset( $atts[ $type ] ) && '' !== trim( (string) $atts[ $type ] ) ) {
			return array( array( 'type' => $type, 'value' => trim( (string) $atts[ $type ] ) ) );
		}
	}
	return array( array( 'type' => 'key', 'value' => '' ) );
}

/**
 * Media library files a shortcode uses: [ [ 'id' => attachment ID, 'field' => 'image'|'video'|'video_webm' ], ... ].
 * Only [agm_hero] uses media this way; other tags return nothing (a card's image is a decoration and
 * is reported by the asset roles, not here).
 */
function agm_usage_media_refs( $tag, $atts ) {
	$refs = array();
	if ( 'agm_hero' !== $tag || ! is_array( $atts ) ) {
		return $refs;
	}
	foreach ( array( 'image', 'video', 'video_webm' ) as $field ) {
		if ( isset( $atts[ $field ] ) && ctype_digit( trim( (string) $atts[ $field ] ) ) && (int) $atts[ $field ] > 0 ) {
			$refs[] = array( 'id' => (int) $atts[ $field ], 'field' => $field );
		}
	}
	return $refs;
}

/**
 * The internal path an href="..." value stands for ("/history/"), or '' when it is not an internal
 * relative path (same rule as [agm_link]: starts with one slash, no scheme, backslash or whitespace).
 */
function agm_usage_internal_path( $href ) {
	$href = (string) $href;
	if ( '' === $href || '/' !== $href[0] || 0 === strpos( $href, '//' ) || preg_match( '/[\\\\\\s]/', $href ) ) {
		return '';
	}
	$path = (string) strtok( $href, '?#' );
	if ( '' === $path ) {
		return '';
	}
	// "/history" and "/history/" are the same place; files such as /doc.pdf keep no trailing slash.
	return preg_match( '#\.[A-Za-z0-9]{2,5}$#', $path ) ? $path : trailingslashit( $path );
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
 *   variants[ variant, plus '|emphasis' when a valid emphasis is also given ][ place id ] = same, for [agm_link variant="..."]
 *   other[ label ][ place id ]       = [ 'place' => ..., 'count' => n ]   (contact, social, group)
 *   pages[ post ID or value as written ][ place id ], hrefs[ internal path ][ place id ],
 *   badhrefs[ href as written ][ place id ]   (page= and href= targets, see agm_usage_link_targets)
 */
function agm_usage_index() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = array(
		'refs'        => array(),
		'underscored' => array(),
		'variants'    => array(),
		'other'       => array(),
		'pages'       => array(),
		'hrefs'       => array(),
		'badhrefs'    => array(),
		'media'       => array(),
		'hero'        => array(),
	);
	$map = agm_usage_reference_attrs();
	foreach ( agm_usage_places() as $place_id => $place ) {
		foreach ( $place['shortcodes'] as $sc ) {
			// page="ID" and href="/path/" targets of links; a key= target goes on to the record index below.
			$sc_keys = array();
			foreach ( agm_usage_link_targets( $sc['tag'], $sc['atts'] ) as $target ) {
				if ( 'key' === $target['type'] ) {
					$sc_keys[] = $target['value'];
					continue;
				}
				if ( 'page' === $target['type'] ) {
					$bucket_name = 'pages';
					$bucket_key  = ctype_digit( $target['value'] ) ? (string) (int) $target['value'] : $target['value'];
				} else {
					$path        = agm_usage_internal_path( $target['value'] );
					$bucket_name = '' !== $path ? 'hrefs' : 'badhrefs';
					$bucket_key  = '' !== $path ? $path : $target['value'];
				}
				$bucket = &$index[ $bucket_name ][ $bucket_key ];
				if ( ! isset( $bucket[ $place_id ] ) ) {
					$bucket[ $place_id ] = array(
						'place' => $place,
						'count' => 0,
					);
				}
				$bucket[ $place_id ]['count']++;
				unset( $bucket );
			}
			if ( 'agm_hero' === $sc['tag'] ) {
				// A hero without a heading or a background image renders nothing.
				$hero_reasons = array();
				if ( '' === agm_cards_text( isset( $sc['atts']['heading'] ) ? $sc['atts']['heading'] : '' ) ) {
					$hero_reasons[] = 'no heading; the hero renders nothing';
				}
				if ( empty( $sc['atts']['image'] ) || ! ctype_digit( trim( (string) $sc['atts']['image'] ) ) ) {
					$hero_reasons[] = 'no background image; the hero renders nothing';
				}
				foreach ( $hero_reasons as $reason ) {
					if ( ! isset( $index['hero'][ $reason ][ $place_id ] ) ) {
						$index['hero'][ $reason ][ $place_id ] = array( 'place' => $place, 'count' => 0 );
					}
					$index['hero'][ $reason ][ $place_id ]['count']++;
				}
			}
			foreach ( agm_usage_media_refs( $sc['tag'], $sc['atts'] ) as $ref ) {
				$media = &$index['media'][ $ref['id'] ][ $place_id ];
				if ( ! isset( $media ) ) {
					$media = array( 'place' => $place, 'count' => 0, 'fields' => array() );
				}
				$media['count']++;
				$media['fields'][ $ref['field'] ] = true;
				unset( $media );
			}
			// Older [agm_link variant="..."]: it still works, but emphasis is the current name.
			if ( 'agm_link' === $sc['tag'] && isset( $sc['atts']['variant'] ) && '' !== trim( (string) $sc['atts']['variant'] ) ) {
				$has_emphasis = isset( $sc['atts']['emphasis'] ) && '' !== agm_allowed( $sc['atts']['emphasis'], agm_emphasis_levels(), '' );
				$variant_key  = strtolower( trim( (string) $sc['atts']['variant'] ) ) . ( $has_emphasis ? '|emphasis' : '' );
				if ( ! isset( $index['variants'][ $variant_key ][ $place_id ] ) ) {
					$index['variants'][ $variant_key ][ $place_id ] = array( 'place' => $place, 'count' => 0 );
				}
				$index['variants'][ $variant_key ][ $place_id ]['count']++;
			}
			if ( 'agm_link' === $sc['tag'] ) {
				if ( ! $sc_keys ) {
					continue; // Points at a page or path, not a record.
				}
				$sc['atts']['key'] = $sc_keys[0];
			} elseif ( in_array( $sc['tag'], array( 'agm_card', 'agm_hero' ), true ) ) {
				// A card or hero button that links to a link record counts as a use of that record
				// (and the component is listed under its own tag below).
				foreach ( $sc_keys as $sc_key ) {
					$raw  = sanitize_title( $sc_key );
					$slug = agm_slug( $raw );
					if ( $raw !== $slug ) {
						if ( ! isset( $index['underscored']['link'][ $raw ][ $place_id ] ) ) {
							$index['underscored']['link'][ $raw ][ $place_id ] = array( 'place' => $place, 'count' => 0 );
						}
						$index['underscored']['link'][ $raw ][ $place_id ]['count']++;
					}
					if ( ! isset( $index['refs']['link'][ $slug ][ $place_id ] ) ) {
						$index['refs']['link'][ $slug ][ $place_id ] = array( 'place' => $place, 'count' => 0 );
					}
					$index['refs']['link'][ $slug ][ $place_id ]['count']++;
				}
			}
			// [agm_sermon latest="1"] names no record: it shows whichever sermon is newest.
			$latest = 'agm_sermon' === $sc['tag'] && empty( $sc['atts']['key'] ) && ! empty( $sc['atts']['latest'] )
				&& in_array( strtolower( trim( (string) $sc['atts']['latest'] ) ), array( '1', 'yes', 'true' ), true );
			if ( isset( $map[ $sc['tag'] ] ) && ! $latest ) {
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
				} elseif ( 'agm_cards' === $sc['tag'] && ! empty( $sc['atts']['source'] ) ) {
					$label = '[agm_cards source="' . sanitize_key( $sc['atts']['source'] ) . '"]';
				} elseif ( $latest ) {
					$label = '[agm_sermon latest="1"]';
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
 * Why text for an older [agm_link variant="..."] row of Where Used.
 */
function agm_usage_variant_note( $variant, $has_emphasis ) {
	$variant = strtolower( trim( (string) $variant ) );
	if ( $has_emphasis ) {
		return 'old style attribute; emphasis wins, so remove variant="' . $variant . '"';
	}
	if ( 'inline' === $variant ) {
		return 'old style; it still works. Remove it (a text link is the default)';
	}
	if ( 'button-secondary' === $variant ) {
		return 'old style, now shown as a filled primary button (it used to be filled in the dark secondary colour). Change it to emphasis="primary", or emphasis="secondary" for an outline';
	}
	$map = agm_legacy_variant_map();
	if ( isset( $map[ $variant ] ) ) {
		return 'old style; it still works. Change it to emphasis="' . $map[ $variant ] . '"';
	}
	return 'unknown style; shown as a text link. Use emphasis="primary", "secondary" or "tertiary"';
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
			} elseif ( 'person' === $kind && ! agm_person_visible( $records[ $slug ]->ID ) ) {
				$reason = 'person is not set to show on the website';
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
			if ( 'person' === $kind && 'publish' === $post->post_status && ! agm_person_visible( $post->ID ) ) {
				$status = ' <span class="description">(not set to show on the website)</span>';
			}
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

	// Older [agm_link variant="..."] values: still work, to tidy up by hand.
	ksort( $index['variants'] );
	foreach ( $index['variants'] as $variant_key => $uses ) {
		$parts        = explode( '|', $variant_key );
		$has_emphasis = isset( $parts[1] );
		$problems[]   = '<tr><td>[agm_link] style (to tidy up)</td><td><code>variant="' . esc_html( $parts[0] ) . '"</code></td><td>'
			. esc_html( agm_usage_variant_note( $parts[0], $has_emphasis ) )
			. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}

	// Links to pages and posts (page="ID"), by the post they point at.
	$page_rows = array();
	foreach ( $index['pages'] as $ref => $uses ) {
		$ref  = (string) $ref;
		$post = ctype_digit( $ref ) ? get_post( (int) $ref ) : null;
		if ( ! $post || 'attachment' === $post->post_type || ! is_post_type_viewable( $post->post_type ) ) {
			$problems[] = '<tr><td>Page / post link</td><td><code>' . esc_html( $ref ) . '</code></td><td>'
				. esc_html( ctype_digit( $ref ) ? 'no page or post with this ID' : 'not a page or post ID' )
				. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
			continue;
		}
		$title = '' !== $post->post_title ? $post->post_title : '(no title)';
		if ( 'publish' !== $post->post_status ) {
			$problems[] = '<tr><td>Page / post link</td><td><code>' . esc_html( $ref ) . '</code> ' . esc_html( $title ) . '</td><td>'
				. esc_html( 'page or post is not published (' . $post->post_status . ')' )
				. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
		}
		$name = esc_html( $title );
		$edit = get_edit_post_link( $post->ID, 'raw' );
		if ( $edit ) {
			$name = '<a href="' . esc_url( $edit ) . '">' . $name . '</a>';
		}
		$status      = 'publish' !== $post->post_status ? ' <span class="description">(' . esc_html( $post->post_status ) . ')</span>' : '';
		$page_rows[ strtolower( $title ) . '-' . $post->ID ] = '<tr><td><strong>' . $name . '</strong>' . $status . '</td><td><code>' . (int) $post->ID . '</code></td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}
	ksort( $page_rows );

	// Links to internal paths (href="/path/"), by path.
	$href_rows = array();
	ksort( $index['hrefs'] );
	foreach ( $index['hrefs'] as $path => $uses ) {
		$post_id = url_to_postid( home_url( $path ) );
		$target  = $post_id ? get_the_title( $post_id ) : '';
		$href_rows[] = '<tr><td><code>' . esc_html( $path ) . '</code></td><td>'
			. ( '' !== $target ? esc_html( $target ) : '<span class="description">not a page or post</span>' )
			. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}
	foreach ( $index['badhrefs'] as $href => $uses ) {
		$problems[] = '<tr><td>Internal path (href)</td><td><code>' . esc_html( $href ) . '</code></td><td>'
			. esc_html( 'not an internal path (must start with one slash, no scheme or spaces); renders nothing' )
			. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}

	// Media used by components: heroes (images and videos), with a Problems row for a missing or wrong file.
	$media_labels = array( 'image' => 'Background image', 'video' => 'Video (MP4)', 'video_webm' => 'Video (WebM)' );
	$media_rows   = array();
	foreach ( $index['hero'] as $reason => $uses ) {
		$problems[] = '<tr><td>[agm_hero]</td><td></td><td>' . esc_html( $reason ) . '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}
	foreach ( $index['media'] as $attachment_id => $uses ) {
		$post   = get_post( (int) $attachment_id );
		$fields = array();
		foreach ( $uses as $use ) {
			$fields = array_merge( $fields, array_keys( $use['fields'] ) );
		}
		$fields = array_values( array_intersect( array_keys( $media_labels ), $fields ) );
		if ( ! $post || 'attachment' !== $post->post_type ) {
			$problems[] = '<tr><td>[agm_hero] media</td><td><code>' . (int) $attachment_id . '</code></td><td>no file in the media library with this ID</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
			continue;
		}
		$mime  = (string) get_post_mime_type( $post );
		$wants = array( 'image' => 'an image', 'video' => 'an MP4 video (video/mp4)', 'video_webm' => 'a WebM video (video/webm)' );
		foreach ( $fields as $field ) {
			$ok = 'image' === $field ? wp_attachment_is_image( $post ) : ( 'video' === $field ? 'video/mp4' === $mime : 'video/webm' === $mime );
			if ( ! $ok ) {
				$problems[] = '<tr><td>[agm_hero] media</td><td><code>' . esc_html( $field ) . '="' . (int) $attachment_id . '"</code> ' . esc_html( $post->post_title ) . '</td><td>'
					. esc_html( 'this file is ' . ( '' !== $mime ? $mime : 'of unknown type' ) . ', but ' . $field . ' needs ' . $wants[ $field ] . ( 'image' === $field ? '; the hero renders nothing' : '; it is ignored' ) )
					. '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
			}
		}
		$file  = get_attached_file( $post->ID );
		$title = esc_html( '' !== $post->post_title ? $post->post_title : '(no title)' );
		$edit  = get_edit_post_link( $post->ID, 'raw' );
		if ( $edit ) {
			$title = '<a href="' . esc_url( $edit ) . '">' . $title . '</a>';
		}
		$used_as = array();
		foreach ( $fields as $field ) {
			$used_as[] = $media_labels[ $field ];
		}
		$media_rows[ strtolower( $post->post_title ) . '-' . $post->ID ] = '<tr><td><strong>' . $title . '</strong>'
			. ( $file ? ' <span class="description">' . esc_html( basename( $file ) ) . '</span>' : '' )
			. '</td><td>' . esc_html( implode( ', ', $used_as ) ) . '</td><td>' . agm_usage_places_html( $uses ) . '</td></tr>';
	}
	ksort( $media_rows );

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

	echo '<h2>Pages and posts linked from components</h2>';
	echo $page_rows
		? '<table class="widefat striped agm-usage"><thead><tr><th>Page or post</th><th>ID</th><th>Linked from</th></tr></thead><tbody>' . implode( '', $page_rows ) . '</tbody></table>'
		: '<p class="description">None: no component uses page="..." yet.</p>';

	echo '<h2>Internal paths (href)</h2>';
	echo $href_rows
		? '<table class="widefat striped agm-usage"><thead><tr><th>Path</th><th>Goes to</th><th>Used in</th></tr></thead><tbody>' . implode( '', $href_rows ) . '</tbody></table>'
		: '<p class="description">None: no component uses href="..." yet.</p>';

	echo '<h2>Media used by components</h2>';
	echo $media_rows
		? '<table class="widefat striped agm-usage"><thead><tr><th>Media</th><th>Used as</th><th>Used in</th></tr></thead><tbody>' . implode( '', $media_rows ) . '</tbody></table>'
		: '<p class="description">None: no component uses a media file yet (heroes are listed here).</p>';

	echo '<h2>Other components</h2>';
	echo $other
		? '<table class="widefat striped agm-usage"><thead><tr><th>Shortcode</th><th>Used in</th></tr></thead><tbody>' . $other . '</tbody></table>'
		: '<p class="description">None used.</p>';
	echo '<style>.agm-usage__places{margin:0}.agm-usage__places li{margin:0 0 2px}.agm-usage td{vertical-align:top}</style>';
	do_action( 'agm_usage_report_after' );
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
	} elseif ( $uses && agm_pod_name( 'person' ) === $post->post_type && ! agm_person_visible( $post->ID ) ) {
		echo '<p><strong>This person is not set to show on the website, so these places show nothing to visitors.</strong></p>';
	}
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=agm-where-used' ) ) . '">All AGM records: where used</a></p>';
}
