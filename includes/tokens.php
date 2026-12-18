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
 *   3. The text colors on primary, secondary and accent, computed from the resolved colors (see agm_on_color()).
 *   4. The 'agm_components_tokens' filter, for manual overrides. It runs last, so it also overrides the computed colors.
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
		'color-on-primary'     => '#1f1f1f', // Text on primary buttons. Computed below from color-primary.
		'color-secondary'      => '#222222', // Osmosis dark (header)
		'color-on-secondary'   => '#ffffff', // Computed below from color-secondary.
		'color-accent'         => '#e0b84f', // Gold accent: buttons and links on dark surfaces
		'color-accent-hover'   => '#f0cf7a',
		'color-on-accent'      => '#262262', // Falls back to white or near-black if it fails 4.5:1 on color-accent.
		'color-brand-navy'     => '#262262', // Fixed brand navy (cards, brand buttons). Not mapped to the theme.
		'color-surface-dark'   => '#303030', // Osmosis footer
		'color-muted'          => '#808080',
		'font-family'          => '"Open Sans", Arial, sans-serif',
		'radius'               => '0',
		'radius-button'        => '6px',     // Same as Osmosis grve-round buttons (a fixed 6px in the theme, no option drives it)
		'radius-card'          => '6px',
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

	// Text colors follow the resolved background colors, so a palette change cannot produce unreadable buttons.
	$tokens['color-on-primary']   = agm_on_color( $tokens['color-primary'] );
	$tokens['color-on-secondary'] = agm_on_color( $tokens['color-secondary'] );
	if ( agm_contrast_ratio( $tokens['color-on-accent'], $tokens['color-accent'] ) < 4.5 ) {
		$tokens['color-on-accent'] = agm_on_color( $tokens['color-accent'] );
	}

	return apply_filters( 'agm_components_tokens', $tokens );
}

/**
 * Parse #rgb or #rrggbb into array( r, g, b ) (0-255). Returns null for anything else.
 */
function agm_hex_to_rgb( $hex ) {
	$hex = sanitize_hex_color( is_string( $hex ) ? trim( $hex ) : '' );
	if ( ! $hex ) {
		return null;
	}
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * WCAG relative luminance of a hex color (0 = black, 1 = white). Invalid colors count as black.
 */
function agm_relative_luminance( $hex ) {
	$rgb = agm_hex_to_rgb( $hex );
	if ( ! $rgb ) {
		return 0.0;
	}
	$channels = array();
	foreach ( $rgb as $value ) {
		$value      = $value / 255;
		$channels[] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * WCAG contrast ratio between two hex colors (1 to 21).
 */
function agm_contrast_ratio( $a, $b ) {
	$la = agm_relative_luminance( $a );
	$lb = agm_relative_luminance( $b );
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Text color for a background: white when it reaches 4.5:1 on it, otherwise near-black.
 */
function agm_on_color( $bg ) {
	return agm_contrast_ratio( '#ffffff', $bg ) >= 4.5 ? '#ffffff' : '#1f1f1f';
}

/**
 * Is the Osmosis theme (or a child of it) active?
 */
function agm_is_osmosis_theme() {
	return false !== strpos( strtolower( wp_get_theme()->get_template() ), 'osmosis' );
}

/**
 * CSS selectors for dark surfaces. Inside them the accent replaces the primary color, so icons,
 * underlines and primary buttons stay visible. '.agm-on-dark' is the documented wrapper class;
 * '.agm-band-dark' is an alias for content that already uses it. Osmosis adds its footer.
 * Filter 'agm_dark_surface_selectors' to add or remove selectors.
 */
function agm_dark_surface_selectors() {
	$selectors = array( '.agm-on-dark', '.agm-band-dark' );
	// The Osmosis footer switches to the accent only when the accent is readable on the footer color
	// (4.5:1). With the old palette (taupe accent #8E8174 on #303030, 3.4:1) the footer keeps the
	// primary color, so installing the plugin does not change the footer before the palette changes.
	if ( agm_is_osmosis_theme() ) {
		$tokens = agm_tokens();
		if ( agm_contrast_ratio( $tokens['color-accent'], $tokens['color-surface-dark'] ) >= 4.5 ) {
			$selectors[] = '#grve-footer';
		}
	}
	$selectors = apply_filters( 'agm_dark_surface_selectors', $selectors );

	$clean = array();
	foreach ( (array) $selectors as $selector ) {
		$selector = trim( str_replace( array( '<', '>', '{', '}', ';' ), '', (string) $selector ) );
		if ( '' !== $selector ) {
			$clean[] = $selector;
		}
	}
	return array_values( array_unique( $clean ) );
}

/**
 * CSS for dark surfaces: re-scope the primary tokens to the accent, and keep primary buttons readable on hover.
 * Osmosis forces footer link colors with '#grve-footer-area a' (and ':hover'), so the footer gets
 * rules with a higher specificity instead of !important.
 */
function agm_dark_surface_css() {
	$selectors = agm_dark_surface_selectors();
	if ( ! $selectors ) {
		return '';
	}

	$css  = implode( ',', $selectors );
	$css .= '{--agm-color-primary:var(--agm-color-accent);--agm-color-primary-hover:var(--agm-color-accent-hover);--agm-color-on-primary:var(--agm-color-on-accent);}';

	$hover = array();
	foreach ( $selectors as $selector ) {
		$hover[] = $selector . ' .agm-button--primary:hover';
		$hover[] = $selector . ' .agm-button--primary:focus';
	}
	$css .= implode( ',', $hover ) . '{color:var(--agm-color-primary);}';

	if ( in_array( '#grve-footer', $selectors, true ) ) {
		$css .= '#grve-footer .agm-button--primary{color:var(--agm-color-on-primary);}';
		$css .= '#grve-footer .agm-button--primary:hover,#grve-footer .agm-button--primary:focus{color:var(--agm-color-primary);}';
		$css .= '#grve-footer .agm-button--outline{color:var(--agm-color-primary);}';
		$css .= '#grve-footer .agm-button--outline:hover,#grve-footer .agm-button--outline:focus{color:var(--agm-color-on-primary);}';
		$css .= '#grve-footer .agm-button--secondary{color:var(--agm-color-on-secondary);}';
		$css .= '#grve-footer .agm-button--secondary:hover,#grve-footer .agm-button--secondary:focus{color:var(--agm-color-on-primary);}';
		$css .= '#grve-footer .agm-button--accent{color:var(--agm-color-on-accent);}';
		$css .= '#grve-footer .agm-button--accent:hover,#grve-footer .agm-button--accent:focus{color:var(--agm-color-accent);}';
	}
	return $css;
}

/**
 * Read colors from the active theme's settings, when the theme is known.
 * Returns an empty array for unknown themes, so the defaults apply.
 */
function agm_theme_adapter_tokens() {
	if ( agm_is_osmosis_theme() ) {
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
		'color-accent'        => 'body_primary_2_color',       // Gold accent, #E0B84F today
		'color-text'          => 'body_text_color',            // #6e7177 today
		'color-heading'       => 'body_heading_color',         // #454545 today
		'color-border'        => 'body_border_color',          // #e4e4e4 today
		'color-surface-dark'  => 'bottom_bar_bg_color',        // #303030 today
	);
	// Not mapped on purpose: color-secondary (the dark default is kept) and color-brand-navy (fixed).
	// The text colors on primary, secondary and accent are computed in agm_tokens(), not read from the theme.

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
	$css .= agm_dark_surface_css();
	wp_add_inline_style( 'agm-components', $css );
}, 20 );
