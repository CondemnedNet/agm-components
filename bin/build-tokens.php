#!/usr/bin/env php
<?php
/**
 * Build the design token files from the DTCG sources in tokens/.
 *
 *   php bin/build-tokens.php           write assets/agm-tokens.css and includes/tokens-generated.php
 *   php bin/build-tokens.php --check   exit 1 (naming the stale file) if either differs from what would be written
 *
 * Plain PHP, no dependencies. See README.md, "Design tokens".
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

// Selectors for the dark and light surface blocks in assets/agm-tokens.css.
// They must equal the defaults of agm_dark_surface_selectors() and agm_light_surface_selectors()
// in includes/tokens.php.
const AGM_DARK_SELECTORS  = array( '.agm-on-dark', '.agm-band-dark' );
const AGM_LIGHT_SELECTORS = array( '.agm-on-light', '.agm-card' );

$root = dirname( __DIR__ );

/**
 * Print errors and stop.
 */
function agm_build_fail( array $errors ) {
	foreach ( $errors as $error ) {
		fwrite( STDERR, 'Error: ' . $error . "\n" );
	}
	exit( 1 );
}

/**
 * Read and decode one JSON file.
 */
function agm_build_read_json( $path, array &$errors ) {
	$raw = @file_get_contents( $path );
	if ( false === $raw ) {
		$errors[] = $path . ': cannot read the file.';
		return array();
	}
	try {
		$data = json_decode( $raw, true, 512, JSON_THROW_ON_ERROR );
	} catch ( Exception $e ) {
		$errors[] = $path . ': ' . $e->getMessage();
		return array();
	}
	if ( ! is_array( $data ) ) {
		$errors[] = $path . ': the top level must be an object.';
		return array();
	}
	return $data;
}

/**
 * Flatten a DTCG tree into a list of tokens: array( name, value, type, file ).
 * $type is inherited from the nearest group that sets '$type'.
 */
function agm_build_flatten( array $node, array $path, $type, $file, array &$out ) {
	foreach ( $node as $key => $child ) {
		$key = (string) $key; // json_decode turns "900" into int 900.
		if ( '' !== $key && '$' === $key[0] ) {
			continue;
		}
		if ( ! is_array( $child ) ) {
			continue;
		}
		$child_path = array_merge( $path, array( $key ) );
		$child_type = isset( $child['$type'] ) && is_string( $child['$type'] ) ? $child['$type'] : $type;
		if ( array_key_exists( '$value', $child ) ) {
			$out[] = array(
				'name'  => implode( '-', $child_path ),
				'value' => $child['$value'],
				'type'  => $child_type,
				'file'  => $file,
			);
		} else {
			agm_build_flatten( $child, $child_path, $child_type, $file, $out );
		}
	}
}

/**
 * Turn "{color.indigo.900}" into "color-indigo-900". Returns null when the value is not exactly one reference.
 */
function agm_build_ref_name( $value ) {
	if ( is_string( $value ) && preg_match( '/^\{([a-z0-9.\-]+)\}$/', $value, $m ) ) {
		return str_replace( '.', '-', $m[1] );
	}
	return null;
}

/**
 * Value as a string: numbers cast, hex colors lower-cased.
 */
function agm_build_string( $value, $type ) {
	if ( is_bool( $value ) ) {
		return $value ? 'true' : 'false';
	}
	if ( is_int( $value ) || is_float( $value ) ) {
		return (string) $value;
	}
	$value = (string) $value;
	if ( 'color' === $type && preg_match( '/^#[0-9a-f]+$/i', $value ) ) {
		$value = strtolower( $value );
	}
	return $value;
}

/**
 * Single-quoted PHP string.
 */
function agm_build_php_string( $value ) {
	return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $value ) . "'";
}

/**
 * Build both outputs. Returns array( 'css' => string, 'php' => string, 'errors' => array ).
 */
function agm_build_tokens( $root ) {
	$errors = array();
	$files  = array(
		'base'     => $root . '/tokens/base.json',
		'semantic' => $root . '/tokens/semantic.json',
		'alias'    => $root . '/tokens/aliases.json',
		'dark'     => $root . '/tokens/semantic.dark.json',
	);

	$tokens = array(); // name => array( value, type, tier, file ), in source order.
	$dark   = array(); // name => array( value, file ).

	foreach ( $files as $tier => $path ) {
		$label = 'tokens/' . basename( $path );
		$tree  = agm_build_read_json( $path, $errors );
		$list  = array();
		agm_build_flatten( $tree, array(), '', $label, $list );

		foreach ( $list as $item ) {
			$name = $item['name'];
			if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $name ) ) {
				$errors[] = $label . ': bad token name "' . $name . '" (lower case letters, digits and single dashes only).';
				continue;
			}
			if ( 'dark' === $tier ) {
				if ( isset( $dark[ $name ] ) ) {
					$errors[] = $label . ': duplicate dark entry "' . $name . '".';
					continue;
				}
				$dark[ $name ] = array( 'value' => $item['value'], 'file' => $label );
				continue;
			}
			if ( isset( $tokens[ $name ] ) ) {
				$errors[] = $label . ': duplicate token "' . $name . '" (also in ' . $tokens[ $name ]['file'] . ').';
				continue;
			}
			$tokens[ $name ] = array(
				'value' => $item['value'],
				'type'  => $item['type'],
				'tier'  => $tier,
				'file'  => $label,
			);
		}
	}

	// Validate values and collect direct references.
	$refs = array(); // name => referenced name (semantic and alias tiers), in source order.
	foreach ( $tokens as $name => $token ) {
		$value = $token['value'];
		$file  = $token['file'];
		if ( ! is_scalar( $value ) ) {
			$errors[] = $file . ': "' . $name . '" has no usable value.';
			continue;
		}
		if ( 'base' === $token['tier'] ) {
			$string = agm_build_string( $value, $token['type'] );
			if ( false !== strpos( $string, '{' ) && null !== agm_build_ref_name( $string ) ) {
				$errors[] = $file . ': base token "' . $name . '" is a reference; base tokens hold raw values.';
				continue;
			}
			if ( 'color' === $token['type'] && ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $string ) && 'transparent' !== $string && 'currentColor' !== $string ) {
				$errors[] = $file . ': "' . $name . '" is not a valid color: ' . $string;
				continue;
			}
			if ( preg_match( '/[<>{};\n\r]/', $string ) ) {
				$errors[] = $file . ': "' . $name . '" contains a forbidden character (< > { } ; or a newline).';
			}
			continue;
		}
		$ref = agm_build_ref_name( $value );
		if ( null === $ref ) {
			$errors[] = $file . ': "' . $name . '" must be exactly one reference like {color.indigo.900}.';
			continue;
		}
		$refs[ $name ] = $ref;
	}
	foreach ( $refs as $name => $ref ) {
		if ( ! isset( $tokens[ $ref ] ) ) {
			$errors[] = $tokens[ $name ]['file'] . ': "' . $name . '" references unknown token "' . $ref . '".';
			unset( $refs[ $name ] );
		}
	}

	// Cycles.
	foreach ( array_keys( $refs ) as $start ) {
		$seen = array( $start => true );
		$cur  = $start;
		while ( isset( $refs[ $cur ] ) ) {
			$cur = $refs[ $cur ];
			if ( isset( $seen[ $cur ] ) ) {
				$errors[] = 'Reference cycle through "' . $start . '".';
				unset( $refs[ $start ] );
				break;
			}
			$seen[ $cur ] = true;
		}
	}

	// Dark entries.
	$dark_refs = array();
	foreach ( $dark as $name => $entry ) {
		if ( ! isset( $tokens[ $name ] ) ) {
			$errors[] = $entry['file'] . ': dark entry "' . $name . '" is not a known token.';
			continue;
		}
		if ( 'base' === $tokens[ $name ]['tier'] ) {
			$errors[] = $entry['file'] . ': dark entry "' . $name . '" is a base token; only semantic and alias tokens can be remapped.';
			continue;
		}
		$ref = agm_build_ref_name( $entry['value'] );
		if ( null === $ref ) {
			$errors[] = $entry['file'] . ': dark entry "' . $name . '" must be exactly one reference.';
			continue;
		}
		if ( ! isset( $tokens[ $ref ] ) ) {
			$errors[] = $entry['file'] . ': dark entry "' . $name . '" references unknown token "' . $ref . '".';
			continue;
		}
		$dark_refs[ $name ] = $ref;
	}

	if ( $errors ) {
		return array( 'css' => '', 'php' => '', 'errors' => $errors );
	}

	// Resolve every token to a literal.
	$values = array();
	foreach ( $tokens as $name => $token ) {
		$cur = $name;
		while ( isset( $refs[ $cur ] ) ) {
			$cur = $refs[ $cur ];
		}
		$values[ $name ] = agm_build_string( $tokens[ $cur ]['value'], $tokens[ $cur ]['type'] );
	}
	foreach ( $values as $name => $string ) {
		if ( preg_match( '/[<>{};\n\r]/', $string ) ) {
			$errors[] = '"' . $name . '" resolves to a value with a forbidden character (< > { } ; or a newline).';
		}
	}
	if ( $errors ) {
		return array( 'css' => '', 'php' => '', 'errors' => $errors );
	}

	// Order references so every token comes after the token it references (stable by source order).
	$ordered = array();
	$visit   = function ( $name ) use ( &$visit, &$ordered, $refs ) {
		if ( isset( $ordered[ $name ] ) || ! isset( $refs[ $name ] ) ) {
			return;
		}
		$visit( $refs[ $name ] );
		$ordered[ $name ] = $refs[ $name ];
	};
	foreach ( array_keys( $refs ) as $name ) {
		$visit( $name );
	}
	$refs = $ordered;

	// Dark remaps: explicit entries plus dependents whose reference chain passes through a remapped token.
	$dark_all = $dark_refs;
	do {
		$changed = false;
		foreach ( $refs as $name => $ref ) {
			if ( ! isset( $dark_all[ $name ] ) && isset( $dark_all[ $ref ] ) ) {
				$dark_all[ $name ] = $ref;
				$changed           = true;
			}
		}
	} while ( $changed );
	$dark_ordered = array();
	foreach ( $refs as $name => $ref ) {
		if ( isset( $dark_all[ $name ] ) ) {
			$dark_ordered[ $name ] = $dark_all[ $name ];
		}
	}

	// Output 1: CSS.
	$css  = "/*\n";
	$css .= " * AGM Components design tokens.\n";
	$css .= " * Generated by bin/build-tokens.php from tokens/*.json. Do not edit by hand:\n";
	$css .= " * edit the JSON and run `php bin/build-tokens.php`.\n";
	$css .= " * Runtime values (Osmosis Theme Options, the agm_components_tokens filter) are printed inline after\n";
	$css .= " * agm-components.css and win over these defaults.\n";
	$css .= " */\n\n";
	$css .= ":root {\n";
	foreach ( $values as $name => $string ) {
		$css .= "\t--agm-" . $name . ': ' . $string . ";\n";
	}
	$css .= "}\n\n";
	$css .= implode( ",\n", AGM_DARK_SELECTORS ) . " {\n";
	foreach ( $dark_ordered as $name => $ref ) {
		$css .= "\t--agm-" . $name . ': var(--agm-' . $ref . ");\n";
	}
	$css .= "}\n\n";
	$css .= implode( ",\n", AGM_LIGHT_SELECTORS ) . " {\n";
	foreach ( $dark_ordered as $name => $ref ) {
		$css .= "\t--agm-" . $name . ': ' . $values[ $name ] . ";\n";
	}
	$css .= "}\n";

	// Output 2: PHP.
	$php  = "<?php\n";
	$php .= "/**\n";
	$php .= " * AGM Components design token defaults.\n";
	$php .= " * Generated by bin/build-tokens.php from tokens/*.json. Do not edit by hand:\n";
	$php .= " * edit the JSON and run `php bin/build-tokens.php`.\n";
	$php .= " */\n";
	$php .= "if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n";
	$php .= "return array(\n";
	foreach ( array( 'values' => $values, 'refs' => $refs, 'dark' => $dark_ordered ) as $key => $map ) {
		$php .= "\t" . str_pad( "'" . $key . "'", 9 ) . "=> array(\n";
		foreach ( $map as $name => $string ) {
			$php .= "\t\t" . agm_build_php_string( $name ) . ' => ' . agm_build_php_string( $string ) . ",\n";
		}
		$php .= "\t),\n";
	}
	$php .= ");\n";

	return array( 'css' => $css, 'php' => $php, 'errors' => array() );
}

$result = agm_build_tokens( $root );
if ( $result['errors'] ) {
	agm_build_fail( $result['errors'] );
}

$targets = array(
	'assets/agm-tokens.css'           => $result['css'],
	'includes/tokens-generated.php'   => $result['php'],
);

if ( in_array( '--check', array_slice( $argv, 1 ), true ) ) {
	$stale = array();
	foreach ( $targets as $rel => $content ) {
		$current = @file_get_contents( $root . '/' . $rel );
		if ( $current !== $content ) {
			$stale[] = $rel;
		}
	}
	if ( $stale ) {
		fwrite( STDERR, 'Stale generated file(s): ' . implode( ', ', $stale ) . ". Run: php bin/build-tokens.php\n" );
		exit( 1 );
	}
	echo "Token files are current.\n";
	exit( 0 );
}

foreach ( $targets as $rel => $content ) {
	if ( false === file_put_contents( $root . '/' . $rel, $content ) ) {
		agm_build_fail( array( 'cannot write ' . $rel ) );
	}
	echo 'Wrote ' . $rel . "\n";
}
