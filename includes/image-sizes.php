<?php
/**
 * Image sizes: the sizes AGM components request, and an optional switch for every generated size.
 *
 * AGM Components > Image sizes lists every size WordPress knows (core, theme, AGM, other plugins).
 * Each has a "generate for new uploads" box, all ticked by default (nothing changes until someone
 * unticks one). An unticked size is skipped for NEW uploads only; existing files are never touched.
 * The page also shows, for each size, whether anything still requests it: AGM components, content
 * that names the size, and (when the optional request log is on) what the front end actually asked
 * for. A size that is turned off but still requested falls back to the full-size image: slower,
 * not broken.
 *
 * Options: agm_image_sizes_skip (size => time turned off), agm_image_sizes_log ('1' on),
 * agm_image_sizes_log_started, agm_image_sizes_seen (size => last, path), agm_asset_role_from_filename.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- The AGM sizes ---------- */

/**
 * The sizes AGM Components registers: name => array( width, height, crop ). The one list the report
 * and the README follow.
 */
function agm_image_sizes() {
	return array(
		'agm-header'  => array( 1920, 640, true ),
		'agm-hero'    => array( 1920, 720, true ),
		'agm-card'    => array( 1120, 630, true ),
		'agm-card-sm' => array( 560, 315, true ), // The 1x card, also a srcset candidate.
		'agm-detail'  => array( 1440, 810, true ),
		'agm-square'  => array( 800, 800, true ),
	);
}

add_action( 'after_setup_theme', function () {
	foreach ( agm_image_sizes() as $name => $size ) {
		add_image_size( $name, $size[0], $size[1], $size[2] );
	}
}, 20 );

/* ---------- Turning sizes off for new uploads ---------- */

/**
 * Sizes that cannot be turned off: the Media Library grid and modal use them.
 */
function agm_image_sizes_required() {
	return array( 'thumbnail', 'medium' );
}

/**
 * Size name => time it was turned off.
 */
function agm_image_sizes_skip_map() {
	$map = get_option( 'agm_image_sizes_skip', array() );
	return is_array( $map ) ? $map : array();
}

function agm_image_sizes_skipped() {
	return array_values( array_diff( array_keys( agm_image_sizes_skip_map() ), agm_image_sizes_required() ) );
}

/**
 * Applies when sizes are generated (a new upload, or a regenerate command). Files that exist are never
 * deleted or changed by this plugin.
 */
add_filter( 'intermediate_image_sizes_advanced', function ( $sizes ) {
	foreach ( agm_image_sizes_skipped() as $name ) {
		unset( $sizes[ $name ] );
	}
	return $sizes;
} );

/* ---------- Optional request log ---------- */

function agm_image_sizes_log_on() {
	return '1' === (string) get_option( 'agm_image_sizes_log', '' );
}

/**
 * While the log is on, note which named sizes the front end asks for (size name, last time, path).
 * At most a few option writes an hour: only a new size, or one not recorded for an hour, is saved.
 */
add_action( 'init', function () {
	if ( is_admin() || ! agm_image_sizes_log_on() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() || wp_doing_ajax() ) {
		return;
	}
	$seen_now = array();
	add_filter( 'image_downsize', function ( $downsize, $id, $size ) use ( &$seen_now ) {
		if ( is_string( $size ) && '' !== $size && 'full' !== $size && ! isset( $seen_now[ $size ] ) ) {
			$uri               = isset( $_SERVER['REQUEST_URI'] ) ? (string) strtok( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) : '';
			$seen_now[ $size ] = substr( $uri, 0, 200 );
		}
		return $downsize;
	}, 1, 3 );
	add_action( 'shutdown', function () use ( &$seen_now ) {
		if ( ! $seen_now ) {
			return;
		}
		$seen    = get_option( 'agm_image_sizes_seen', array() );
		$seen    = is_array( $seen ) ? $seen : array();
		$now     = time();
		$changed = false;
		foreach ( $seen_now as $size => $path ) {
			if ( ! isset( $seen[ $size ] ) || $now - (int) $seen[ $size ]['last'] > HOUR_IN_SECONDS ) {
				$seen[ $size ] = array( 'last' => $now, 'path' => $path );
				$changed       = true;
			}
		}
		if ( $changed ) {
			update_option( 'agm_image_sizes_seen', $seen, false );
		}
	} );
} );

/* ---------- The page ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( AGM_ADMIN_MENU, 'AGM Components: image sizes', 'Image sizes', 'manage_options', 'agm-image-sizes', 'agm_image_sizes_render_page' );
}, 10 );

/**
 * Where a size comes from: a label.
 */
function agm_image_size_origin( $name ) {
	if ( in_array( $name, array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' ), true ) ) {
		return 'WordPress';
	}
	if ( isset( agm_image_sizes()[ $name ] ) ) {
		return 'AGM Components';
	}
	if ( in_array( $name, agm_theme_image_sizes(), true ) ) {
		return 'Theme';
	}
	return 'Other plugin or theme';
}

/**
 * The sizes AGM components request: slot sizes, the sizes roles name, and the fallbacks of the components.
 */
function agm_image_sizes_used_by_agm() {
	$used = array_merge( array_values( agm_asset_slot_sizes() ), array( 'agm-card-sm', 'grve-image-small-rect-horizontal', 'medium_large', 'medium', 'large', 'thumbnail' ) ); // agm-card-sm: the 1x copy in a card's srcset.
	foreach ( agm_asset_roles_all() as $term ) {
		$size = trim( (string) get_term_meta( $term->term_id, 'image_size', true ) );
		if ( '' !== $size ) {
			$used[] = $size;
		}
	}
	return array_values( array_unique( $used ) );
}

/**
 * Published and draft posts whose content names this size as an attribute value
 * (img_size="grve-image-…", size="…"). Returns array( 'posts' => [ [id, title] ], 'total' => n ).
 */
function agm_image_size_named_in_content( $name ) {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $name ) . '%';
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT ID, post_title, post_content FROM {$wpdb->posts}
		WHERE post_status IN ( 'publish', 'draft', 'pending', 'future', 'private' )
		AND post_type NOT IN ( 'revision', 'attachment', 'nav_menu_item' )
		AND post_content LIKE %s LIMIT 300",
		$like
	) );
	$pattern = '/(?:img_size|image_size|thumb_size|size)=["\']' . preg_quote( $name, '/' ) . '["\']/';
	$found   = array();
	foreach ( $rows as $row ) {
		if ( preg_match( $pattern, $row->post_content ) ) {
			$found[] = array( (int) $row->ID, '' !== $row->post_title ? $row->post_title : '(no title)' );
		}
	}
	return array( 'posts' => array_slice( $found, 0, 5 ), 'total' => count( $found ) );
}

function agm_image_sizes_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$sizes     = wp_get_registered_image_subsizes();
	$skip      = agm_image_sizes_skip_map();
	$required  = agm_image_sizes_required();
	$seen      = get_option( 'agm_image_sizes_seen', array() );
	$seen      = is_array( $seen ) ? $seen : array();
	$log_on    = agm_image_sizes_log_on();
	$started   = (int) get_option( 'agm_image_sizes_log_started', 0 );
	$used_agm  = agm_image_sizes_used_by_agm();
	$date_fmt  = get_option( 'date_format' );

	echo '<div class="wrap"><h1>Image sizes</h1>';
	if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
	}
	echo '<p>Every upload makes one copy of the image for each size below. Untick a size to stop making it for <strong>new uploads</strong>; files that already exist are not changed or deleted. All sizes are ticked until someone changes that, so uploads behave as before.</p>';
	echo '<p>A size that is turned off but still requested falls back to the full-size image: slower, not broken. Check the "Status" column before turning one off. After changing the list, <code>wp media regenerate --only-missing</code> makes the missing copies of sizes that are on; plain <code>wp media regenerate</code> without <code>--skip-delete</code> also deletes the copies of sizes that are off.</p>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="agm_image_sizes_save" />';
	wp_nonce_field( 'agm_image_sizes_save' );

	echo '<p><label><input type="checkbox" name="role_from_filename" value="1"' . checked( '0' !== (string) get_option( 'agm_asset_role_from_filename', '1' ), true, false ) . ' /> Assign an asset role from the file name on upload</label><br /><span class="description">An upload named like <code>card-subject-1120x630.webp</code> gets the role whose slug is the part before the first dash, when that role exists.</span></p>';
	echo '<p><label><input type="checkbox" name="log_on" value="1"' . checked( $log_on, true, false ) . ' /> Log which sizes pages request</label><br /><span class="description">Themes ask for sizes in their templates, which cannot be read from page content. With the log on, the sizes the front end asks for are recorded (at most a few small writes an hour).'
		. ( $started ? ' Logging started ' . esc_html( wp_date( $date_fmt, $started ) ) . '.' : '' ) . '</span>';
	if ( $seen || $started ) {
		echo ' <button type="submit" name="clear_log" value="1" class="button button-small">Clear log</button>';
	}
	echo '</p>';

	echo '<table class="widefat striped"><thead><tr><th>Size</th><th>From</th><th>Generate for new uploads</th><th>Used by AGM components</th><th>Named in content</th><th>Seen on the site</th><th>Status</th></tr></thead><tbody>';
	foreach ( $sizes as $name => $data ) {
		$crop      = ! empty( $data['crop'] ) ? 'cropped' : 'scaled';
		$is_off    = isset( $skip[ $name ] ) && ! in_array( $name, $required, true );
		$by_agm    = in_array( $name, $used_agm, true );
		$content   = agm_image_size_named_in_content( $name );
		$last      = isset( $seen[ $name ] ) ? $seen[ $name ] : null;
		$seen_text = $last
			? 'Last requested ' . esc_html( wp_date( $date_fmt, (int) $last['last'] ) ) . ' on ' . esc_html( $last['path'] )
			: ( $log_on || $started ? 'Not requested since logging started' . ( $started ? ' ' . esc_html( wp_date( $date_fmt, $started ) ) : '' ) : 'Unknown: logging is off' );

		$names = array();
		foreach ( $content['posts'] as $post ) {
			$names[] = '<a href="' . esc_url( get_edit_post_link( $post[0], 'raw' ) ) . '">' . esc_html( $post[1] ) . '</a>';
		}
		$named_text = $names ? implode( ', ', $names ) . ( $content['total'] > count( $names ) ? ' and ' . ( $content['total'] - count( $names ) ) . ' more' : '' ) : 'None';

		$in_use = $by_agm || $content['total'] > 0 || $last;
		if ( $in_use ) {
			$status = 'Keep: in use';
		} elseif ( $log_on || $started ) {
			$status = 'Not seen' . ( $started ? ' since ' . esc_html( wp_date( $date_fmt, $started ) ) : '' );
		} else {
			$status = 'Unknown: check before turning off';
		}
		$requested_after_off = $is_off && ( $by_agm || $content['total'] > 0 || ( $last && (int) $last['last'] > (int) $skip[ $name ] ) );
		if ( $requested_after_off ) {
			$status = '<strong>Turned off but still requested:</strong> new uploads will show the full-size image here (slower, not broken).';
		}

		echo '<tr>';
		echo '<td><code>' . esc_html( $name ) . '</code><br />' . (int) $data['width'] . ' &times; ' . (int) $data['height'] . ', ' . esc_html( $crop ) . '</td>';
		echo '<td>' . esc_html( agm_image_size_origin( $name ) ) . '</td>';
		if ( in_array( $name, $required, true ) ) {
			echo '<td><input type="checkbox" checked disabled /> <span class="description">Needed by the Media Library</span></td>';
		} else {
			echo '<td><label><input type="checkbox" name="generate[]" value="' . esc_attr( $name ) . '"' . checked( ! $is_off, true, false ) . ' /> Generate</label></td>';
		}
		echo '<td>' . ( $by_agm ? 'Yes' : 'No' ) . '</td>';
		echo '<td>' . $named_text . '</td>'; // Escaped above.
		echo '<td>' . $seen_text . '</td>'; // Escaped above.
		echo '<td>' . ( $requested_after_off ? $status : esc_html( $status ) ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<p class="submit"><button type="submit" class="button button-primary">Save</button></p></form></div>';
}

add_action( 'admin_post_agm_image_sizes_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You do not have permission to do this.', 403 );
	}
	check_admin_referer( 'agm_image_sizes_save' );

	update_option( 'agm_asset_role_from_filename', isset( $_POST['role_from_filename'] ) ? '1' : '0' );

	if ( isset( $_POST['clear_log'] ) ) {
		delete_option( 'agm_image_sizes_seen' );
		update_option( 'agm_image_sizes_log_started', agm_image_sizes_log_on() ? time() : 0, false );
	}
	$was_on = agm_image_sizes_log_on();
	$now_on = isset( $_POST['log_on'] );
	update_option( 'agm_image_sizes_log', $now_on ? '1' : '0', false );
	if ( $now_on && ! $was_on ) {
		update_option( 'agm_image_sizes_log_started', time(), false );
	}

	$ticked = isset( $_POST['generate'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['generate'] ) ) : array();
	$old    = agm_image_sizes_skip_map();
	$map    = array();
	foreach ( array_keys( wp_get_registered_image_subsizes() ) as $name ) {
		if ( in_array( $name, agm_image_sizes_required(), true ) || in_array( $name, $ticked, true ) ) {
			continue;
		}
		$map[ $name ] = isset( $old[ $name ] ) ? (int) $old[ $name ] : time();
	}
	// Names not registered right now (another theme is active) keep their setting.
	foreach ( $old as $name => $time ) {
		if ( ! isset( wp_get_registered_image_subsizes()[ $name ] ) ) {
			$map[ $name ] = $time;
		}
	}
	if ( $map ) {
		update_option( 'agm_image_sizes_skip', $map, false );
	} else {
		delete_option( 'agm_image_sizes_skip' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=agm-image-sizes&updated=1' ) );
	exit;
} );
