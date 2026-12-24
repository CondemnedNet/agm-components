<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generated token defaults: array( 'values' => name => literal, 'refs' => name => referenced name,
 * 'dark' => name => referenced name ). Built from tokens/*.json by bin/build-tokens.php.
 * Always returns all three keys, even if the file is missing or broken.
 */
function agm_tokens_generated() {
	static $generated = null;
	if ( null === $generated ) {
		$generated = array( 'values' => array(), 'refs' => array(), 'dark' => array() );
		$file      = AGM_COMPONENTS_DIR . 'includes/tokens-generated.php';
		if ( is_readable( $file ) ) {
			$loaded = include $file;
			if ( is_array( $loaded ) ) {
				foreach ( array_keys( $generated ) as $key ) {
					if ( isset( $loaded[ $key ] ) && is_array( $loaded[ $key ] ) ) {
						$generated[ $key ] = $loaded[ $key ];
					}
				}
			}
		}
	}
	return $generated;
}

/**
 * Re-resolve references. $refs is ordered so every token comes after the token it references.
 * Names in $fixed (set by the theme or by a contrast check) keep their value.
 */
function agm_tokens_resolve( array $tokens, array $refs, array $fixed ) {
	foreach ( $refs as $name => $ref ) {
		if ( ! isset( $fixed[ $name ] ) && isset( $tokens[ $ref ] ) ) {
			$tokens[ $name ] = $tokens[ $ref ];
		}
	}
	return $tokens;
}

/**
 * Text/background pairs that must reach 4.5:1. array( text token => background token ).
 * The first two are also checked for dark surfaces in agm_dark_tokens().
 */
function agm_token_contrast_pairs() {
	return array(
		'color-action-primary-text'         => 'color-action-primary-bg',
		'color-action-secondary-text-hover' => 'color-action-secondary-bg-hover',
		'color-on-secondary'                => 'color-secondary',
		'color-on-accent'                   => 'color-accent',
	);
}

/**
 * Design tokens.
 *
 * Order of precedence:
 *   1. Generated defaults (includes/tokens-generated.php, built from tokens/*.json by bin/build-tokens.php).
 *   2. The theme adapter, which reads the active theme's own color settings when it knows how.
 *      Tokens that depend on a changed token are resolved again from it.
 *   3. Contrast checks: a text color under 4.5:1 on its background is replaced by white or near-black
 *      (see agm_token_contrast_pairs() and agm_on_color()). Dependents are resolved again.
 *   4. The 'agm_components_tokens' filter, for manual overrides. It runs last, so it also overrides the computed colors.
 *
 * On a theme change: the adapter returns nothing for an unknown theme, the defaults apply,
 * and a new adapter (or new defaults) is the only thing to update.
 */
function agm_tokens() {
	$gen    = agm_tokens_generated();
	$tokens = $gen['values'];

	$theme  = agm_theme_adapter_tokens();
	$tokens = array_merge( $tokens, $theme );
	$fixed  = array_fill_keys( array_keys( $theme ), true );
	$tokens = agm_tokens_resolve( $tokens, $gen['refs'], $fixed );

	// Text colors follow the resolved background colors, so a palette change cannot produce unreadable buttons.
	foreach ( agm_token_contrast_pairs() as $text => $bg ) {
		if ( ! isset( $tokens[ $text ], $tokens[ $bg ] ) || ! agm_hex_to_rgb( $tokens[ $text ] ) || ! agm_hex_to_rgb( $tokens[ $bg ] ) ) {
			continue;
		}
		if ( agm_contrast_ratio( $tokens[ $text ], $tokens[ $bg ] ) < 4.5 ) {
			$tokens[ $text ] = agm_on_color( $tokens[ $bg ] );
			$fixed[ $text ]  = true;
		}
	}
	$tokens = agm_tokens_resolve( $tokens, $gen['refs'], $fixed );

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
 * CSS selectors for light surfaces: they reset the dark-surface remap, so a white card inside a dark band
 * keeps light-surface button colors. '.agm-on-light' is the documented wrapper class.
 * Filter 'agm_light_surface_selectors' to add or remove selectors.
 */
function agm_light_surface_selectors() {
	$selectors = apply_filters( 'agm_light_surface_selectors', array( '.agm-on-light', '.agm-card' ) );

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
 * Token values for dark surfaces: name => CSS value. Only the tokens remapped in
 * tokens/semantic.dark.json (and the tokens that depend on them) are listed; the values are var() references,
 * so they follow the resolved palette. A text color that would fail 4.5:1 on its dark background is replaced
 * by white or near-black. Filter 'agm_components_dark_tokens' to change the list.
 */
function agm_dark_tokens( $tokens = null ) {
	if ( null === $tokens ) {
		$tokens = agm_tokens();
	}
	$gen  = agm_tokens_generated();
	$dark = $gen['dark'];

	// Dark values resolved to literals, for the contrast check.
	$resolved = $tokens;
	foreach ( $dark as $name => $ref ) {
		if ( isset( $resolved[ $ref ] ) ) {
			$resolved[ $name ] = $resolved[ $ref ];
		}
	}

	$override = array();
	foreach ( array_slice( agm_token_contrast_pairs(), 0, 2, true ) as $text => $bg ) {
		if ( ! isset( $resolved[ $text ], $resolved[ $bg ] ) || ! agm_hex_to_rgb( $resolved[ $text ] ) || ! agm_hex_to_rgb( $resolved[ $bg ] ) ) {
			continue;
		}
		if ( agm_contrast_ratio( $resolved[ $text ], $resolved[ $bg ] ) < 4.5 ) {
			$override[ $text ] = agm_on_color( $resolved[ $bg ] );
		}
	}

	$out = array();
	foreach ( $dark as $name => $ref ) {
		$out[ $name ] = isset( $override[ $name ] ) ? $override[ $name ] : 'var(--agm-' . $ref . ')';
	}
	return apply_filters( 'agm_components_dark_tokens', $out, $tokens );
}

/**
 * CSS for dark surfaces: re-scope the action tokens, and reset them on light surfaces (cards, '.agm-on-light').
 * Sermon details and the card filter's buttons, which have colors of their own, get rules for dark surfaces.
 * Osmosis forces footer link colors with '#grve-footer-area a' (and ':hover'), so the footer gets
 * rules with a higher specificity instead of !important.
 */
function agm_dark_surface_css() {
	$selectors = agm_dark_surface_selectors();
	if ( ! $selectors ) {
		return '';
	}

	$clean_name  = function ( $name ) {
		return preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $name ) );
	};
	$clean_value = function ( $value ) {
		return str_replace( array( '<', '>', '{', '}', ';' ), '', (string) $value );
	};

	$tokens = agm_tokens();
	$dark   = agm_dark_tokens( $tokens );

	$css = implode( ',', $selectors ) . '{';
	foreach ( $dark as $name => $value ) {
		$css .= '--agm-' . $clean_name( $name ) . ':' . $clean_value( $value ) . ';';
	}
	$css .= '}';

	$light = agm_light_surface_selectors();
	if ( $light ) {
		$css .= implode( ',', $light ) . '{';
		foreach ( array_keys( $dark ) as $name ) {
			if ( isset( $tokens[ $name ] ) ) {
				$css .= '--agm-' . $clean_name( $name ) . ':' . $clean_value( $tokens[ $name ] ) . ';';
			}
		}
		$css .= '}';
	}

	// Only outside a light surface inside the dark one.
	$not = $light ? ':not(:is(' . implode( ',', $light ) . ') *)' : '';
	foreach ( $selectors as $s ) {
		$css .= $s . ' .agm-sermon__details' . $not . '{color:var(--agm-color-heading);}';
		// The second selector beats Osmosis: #grve-main-content h3.
		$css .= $s . ' .agm-sermon__title' . $not . ',#grve-main-content ' . $s . ' .agm-sermon__title' . $not . '{color:var(--agm-color-heading);}';
		$css .= $s . ' .agm-sermon__row a' . $not . '{color:inherit;text-decoration:underline;text-decoration-color:var(--agm-color-action-tertiary-underline);text-decoration-thickness:2px;text-underline-offset:3px;}';
		// The filter's buttons are navy: white on dark, inverted when hovered or pressed.
		$css .= $s . ' .agm-filter__button' . $not . '{border-color:var(--agm-color-white);color:var(--agm-color-white);}';
		$css .= $s . ' .agm-filter__button:hover' . $not . ',' . $s . ' .agm-filter__button[aria-pressed="true"]' . $not . '{background:var(--agm-color-white);color:var(--agm-color-brand-navy);}';
		$css .= $s . ' .agm-filter__button:focus-visible' . $not . '{outline-color:var(--agm-color-white);}';
	}

	if ( in_array( '#grve-footer', $selectors, true ) ) {
		$primary   = array( '.agm-button--primary', '.agm-button--accent', '.agm-link--button-primary', '.agm-link--button-accent', '.agm-link--button-secondary' );
		$secondary = array( '.agm-button--secondary', '.agm-button--outline', '.agm-button--brand', '.agm-link--button-outline', '.agm-link--button-brand' );
		$rules     = array(
			array( $primary, 'color-action-primary-text', 'color-action-primary-text-hover' ),
			array( $secondary, 'color-action-secondary-text', 'color-action-secondary-text-hover' ),
		);
		foreach ( $rules as $rule ) {
			$base  = array();
			$hover = array();
			foreach ( $rule[0] as $class ) {
				$base[]  = '#grve-footer ' . $class;
				$hover[] = '#grve-footer ' . $class . ':hover';
				$hover[] = '#grve-footer ' . $class . ':focus';
			}
			$css .= implode( ',', $base ) . '{color:var(--agm-' . $rule[1] . ');}';
			$css .= implode( ',', $hover ) . '{color:var(--agm-' . $rule[2] . ');}';
		}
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
		'color-indigo-900' => 'body_primary_1_color',       // Primary 1 color
		'color-indigo-600' => 'body_primary_1_hover_color', // Primary 1 hover color
		'color-gold-400'   => 'body_primary_2_color',       // Primary 2 color
		'color-navy-950'   => 'bottom_bar_bg_color',        // Footer
		'color-text'       => 'body_text_color',
		'color-heading'    => 'body_heading_color',
		'color-border'     => 'body_border_color',
	);
	// Not mapped on purpose: color-secondary (the dark default is kept) and color-navy-800 / color-brand-navy (fixed).
	// The text colors on buttons are computed in agm_tokens(), not read from the theme.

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
			$out['font-family-body'] = '"' . $family . '", Arial, sans-serif';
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
