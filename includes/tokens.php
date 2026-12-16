<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Design tokens.
 *
 * Order of precedence:
 *   1. Defaults below (the current Osmosis palette, read off the live site 2026-12-15).
 *   2. The theme adapter, which reads the active theme's own color settings when it knows how.
 *   3. The 'agm_components_tokens' filter, for manual overrides.
 *
 * On a theme change: the adapter returns nothing for an unknown theme, the defaults apply,
 * and a new adapter (or new defaults) is the only thing to update.
 */
function agm_tokens() {
	$defaults = array(
		'color-primary'        => '#ff6863', // Osmosis accent (links, highlights)
		'color-primary-hover'  => '#ff4441',
		'color-text'           => '#6e7177',
		'color-heading'        => '#454545',
		'color-border'         => '#e4e4e4',
		'color-on-primary'     => '#1f1f1f', // Text on primary buttons. See accessibility note in the spec.
		'color-secondary'      => '#222222', // Osmosis dark (header)
		'color-on-secondary'   => '#ffffff',
		'color-surface-dark'   => '#303030', // Osmosis footer
		'color-muted'          => '#808080',
		'font-family'          => '"Open Sans", Arial, sans-serif',
		'radius'               => '0',
		'button-padding'       => '0.75em 1.5em',
		'button-font-weight'   => '600',
		'button-letter-spacing' => '0.05em',
		'button-text-transform' => 'uppercase',
		'space-xs'             => '0.25rem',
		'space-sm'             => '0.5rem',
		'space-md'             => '1rem',
		'space-lg'             => '1.5rem',
	);

	$tokens = array_merge( $defaults, agm_theme_adapter_tokens() );
	return apply_filters( 'agm_components_tokens', $tokens );
}

/**
 * Read colors from the active theme's settings, when the theme is known.
 * Returns an empty array for unknown themes, so the defaults apply.
 */
function agm_theme_adapter_tokens() {
	$theme = wp_get_theme();
	$slug  = strtolower( $theme->get_template() );

	if ( false !== strpos( $slug, 'osmosis' ) ) {
		return agm_osmosis_tokens();
	}
	return array();
}

/**
 * Osmosis adapter.
 * Reads the theme's Redux options (Theme Options in the admin). Keys confirmed from the
 * options export of 2026-12-15. Any key that is missing or invalid is skipped and its default applies.
 */
function agm_osmosis_tokens() {
	$options = get_option( 'grve_osmosis_options' );
	if ( ! is_array( $options ) ) {
		return array();
	}

	$color_map = array(
		'color-primary'       => 'body_primary_1_color',       // Accent, #ff6863 today
		'color-primary-hover' => 'body_primary_1_hover_color', // #FF4441 today
		'color-text'          => 'body_text_color',            // #6e7177 today
		'color-heading'       => 'body_heading_color',         // #454545 today
		'color-border'        => 'body_border_color',          // #e4e4e4 today
		'color-surface-dark'  => 'bottom_bar_bg_color',        // #303030 today
	);
	// Not mapped on purpose: color-secondary. Osmosis's own second color (body_primary_2_color,
	// #8E8174) does not reach readable contrast with white text, so the dark default is kept.

	$out = array();
	foreach ( $color_map as $token => $key ) {
		$value = isset( $options[ $key ] ) && is_string( $options[ $key ] ) ? $options[ $key ] : '';
		$hex   = sanitize_hex_color( $value );
		if ( $hex ) {
			$out[ $token ] = strtolower( $hex );
		}
	}

	if ( ! empty( $options['body_font']['font-family'] ) && is_string( $options['body_font']['font-family'] ) ) {
		$family = preg_replace( '/[^A-Za-z0-9 \-]/', '', $options['body_font']['font-family'] );
		if ( '' !== $family ) {
			$out['font-family'] = '"' . $family . '", Arial, sans-serif';
		}
	}

	return $out;
}

/**
 * Output tokens as CSS custom properties after the component stylesheet.
 */
add_action( 'wp_enqueue_scripts', function () {
	$css = ':root{';
	foreach ( agm_tokens() as $name => $value ) {
		$name  = preg_replace( '/[^a-z0-9\-]/', '', strtolower( $name ) );
		$value = str_replace( array( '<', '>', '{', '}', ';' ), '', (string) $value );
		$css  .= '--agm-' . $name . ':' . $value . ';';
	}
	$css .= '}';
	wp_add_inline_style( 'agm-components', $css );
}, 20 );
