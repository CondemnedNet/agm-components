<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Edit" links on records (#29), for signed-in people who may edit that record. Everyone else gets nothing:
 * no link, no script, no style. Whether a link shows is decided per record by current_user_can( 'edit_post' ).
 * Never keep HTML that may hold these links in a transient or an object cache.
 */

/**
 * Whether this request may hold edit links. Not cached: the last check changes during a request.
 */
function agm_edit_links_context() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}
	// Conditional tags do not work before 'wp'.
	if ( ! did_action( 'wp' ) || is_feed() || is_embed() || is_customize_preview() ) {
		return false;
	}
	// The page builder's front-end editor.
	if ( ( function_exists( 'vc_is_page_editable' ) && vc_is_page_editable() ) || ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) ) {
		return false;
	}
	// SEO plugins render content here for descriptions, and may store it.
	return ! doing_action( 'wp_head' ) && ! doing_filter( 'get_the_excerpt' );
}

/**
 * Whether a user (default: the current one) has switched the links off.
 */
function agm_edit_links_hidden( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	return '1' === get_user_meta( $user_id, 'agm_hide_edit_links', true );
}

/**
 * Whether a user can edit records of at least one type, by capability. Only decides who is offered the switch,
 * the profile setting and the early stylesheet, never whether a record gets a link.
 */
function agm_can_edit_some_records( $user ) {
	foreach ( array_keys( agm_record_types() ) as $post_type ) {
		$object = get_post_type_object( $post_type );
		if ( ! $object ) {
			continue;
		}
		foreach ( array( 'edit_posts', 'edit_published_posts', 'edit_others_posts' ) as $cap ) {
			if ( isset( $object->cap->$cap ) && user_can( $user, $object->cap->$cap ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Whether this page has a record the current user may edit (also when the links are switched off).
 */
function agm_edit_links_found( $set = false ) {
	static $found = false;
	if ( $set ) {
		$found = true;
	}
	return $found;
}

function agm_edit_links_enqueue_style() {
	wp_enqueue_style( 'agm-edit', AGM_COMPONENTS_URL . 'assets/agm-edit.css', array( 'agm-components' ), AGM_COMPONENTS_VERSION );
}

/**
 * The edit link of one record, or ''.
 */
function agm_record_edit_link( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! agm_edit_links_context() ) {
		return '';
	}
	$types = agm_record_types();
	if ( ! isset( $types[ (string) get_post_type( $post_id ) ] ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return '';
	}
	$url = get_edit_post_link( $post_id, 'raw' );
	if ( ! $url ) {
		return '';
	}
	agm_edit_links_found( true );
	if ( agm_edit_links_hidden() ) {
		return '';
	}
	agm_edit_links_enqueue_style(); // For people the early check missed; WordPress prints it in the footer.

	$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	// aria-label and not hidden text: Chromium reads hidden text in a flex box as a separate piece.
	$name = ( '' !== $title ? 'Edit: ' . $title : 'Edit' ) . ' (opens in a new tab)';

	return '<a class="agm-edit" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $name ) . '">Edit</a>';
}

/**
 * The edit link on a line of its own, or ''.
 */
function agm_record_edit_line( $post_id ) {
	$link = agm_record_edit_link( $post_id );
	return '' !== $link ? '<p class="agm-edit-line">' . $link . '</p>' : '';
}

/*
 * A page for a signed-in visitor must not land in a shared cache: it may hold edit links. All signed-in visitors,
 * because a right to one record can come from a filter that no general capability check sees.
 */
add_action( 'template_redirect', function () {
	if ( ! agm_edit_links_context() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! headers_sent() ) {
		nocache_headers();
	}
}, 0 );

/* ---------- The switch ---------- */

// The stylesheet, early, for people who may edit records. It also hides the toolbar item until it is wanted.
add_action( 'wp_enqueue_scripts', function () {
	if ( agm_edit_links_context() && agm_can_edit_some_records( wp_get_current_user() ) ) {
		agm_edit_links_enqueue_style();
	}
}, 20 );

/*
 * The toolbar may be printed before the content, when nobody knows yet whether the page has a record. So the
 * item is always added, hidden by agm-edit.css, and shown by a rule in the footer.
 */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! agm_edit_links_context() || ! agm_can_edit_some_records( wp_get_current_user() ) ) {
		return;
	}
	$hidden = agm_edit_links_hidden();
	$here   = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	// Not wp_nonce_url(): it escapes, and the toolbar escapes again.
	$bar->add_node( array(
		'id'    => 'agm-edit-links',
		'title' => $hidden ? 'Show edit links' : 'Hide edit links',
		'href'  => add_query_arg( array(
			'action'      => 'agm_edit_links',
			'show'        => $hidden ? '1' : '0',
			'redirect_to' => rawurlencode( $here ),
			'_wpnonce'    => wp_create_nonce( 'agm_edit_links' ),
		), admin_url( 'admin-post.php' ) ),
	) );
}, 81 );

// Below 783px WordPress hides plugin items in the toolbar; the profile setting works there.
add_action( 'wp_footer', function () {
	if ( agm_edit_links_found() && is_admin_bar_showing() ) {
		echo '<style id="agm-edit-links-switch">@media (min-width: 783px){#wpadminbar #wp-admin-bar-agm-edit-links{display:list-item}}</style>';
	}
}, 5 );

// Signed-in only (no nopriv hook), and only ever the current user's own setting.
add_action( 'admin_post_agm_edit_links', function () {
	check_admin_referer( 'agm_edit_links' );
	if ( ! agm_can_edit_some_records( wp_get_current_user() ) ) {
		wp_die( 'You are not allowed to change this setting.', '', array( 'response' => 403 ) );
	}
	$show = isset( $_GET['show'] ) && is_string( $_GET['show'] ) ? $_GET['show'] : '';
	if ( '1' === $show ) {
		delete_user_meta( get_current_user_id(), 'agm_hide_edit_links' );
	} elseif ( '0' === $show ) {
		update_user_meta( get_current_user_id(), 'agm_hide_edit_links', '1' );
	}
	$to = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : '';
	wp_safe_redirect( wp_validate_redirect( '' !== $to ? $to : home_url( '/' ), home_url( '/' ) ) );
	exit;
} );

/* The same setting on the profile screen, for people without the toolbar. */
add_action( 'personal_options', function ( $user ) {
	if ( ! agm_can_edit_some_records( $user ) ) {
		return;
	}
	echo '<tr><th scope="row">Edit links</th><td>'
		. '<input type="hidden" name="agm_edit_links_field" value="1" />'
		. '<label for="agm_show_edit_links"><input type="checkbox" name="agm_show_edit_links" id="agm_show_edit_links" value="1"'
		. checked( agm_edit_links_hidden( $user->ID ), false, false ) . ' /> Show an Edit link on records when viewing the site</label>'
		. '</td></tr>';
} );

// WordPress has checked the form's nonce before these two actions.
function agm_edit_links_save_profile( $user_id ) {
	if ( ! isset( $_POST['agm_edit_links_field'] ) || ! current_user_can( 'edit_user', $user_id ) ) {
		return; // A form without the row changes nothing.
	}
	if ( isset( $_POST['agm_show_edit_links'] ) ) {
		delete_user_meta( $user_id, 'agm_hide_edit_links' );
	} else {
		update_user_meta( $user_id, 'agm_hide_edit_links', '1' );
	}
}
add_action( 'personal_options_update', 'agm_edit_links_save_profile' );
add_action( 'edit_user_profile_update', 'agm_edit_links_save_profile' );
