<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a skin layout plus the user's values into a layout tree.
 *
 * Tokens: {{key}} is replaced by the field value. Escaping depends on where the token sits: inside a string that
 * contains HTML the value is HTML-escaped; a string that is only the token gets the raw value (image ids, colours).
 * Built-in tokens: {{year}}, {{phone_href}}, {{home_url}}, {{logo_href}} (logo link, or the home page),
 * {{address_q}} (the address, URL-encoded, for map links), {{color_accent_light}} (the accent, lightened to read on the dark colour) and {{<image field>_url}} (full-size image URL, for backgrounds).
 * Nodes may carry "$if": "key" / "$unless": "key" to appear only when that value is not empty / empty, and
 * "$has": "hxa/..." / "$lacks": "hxa/..." to appear only when that widget is available / not available here
 * (widgets of HexaAddOns, whose modules can be switched off).
 */
final class Builder {

	/**
	 * @param array<string,string> $values Sanitized values (see Skin::sanitize_values()).
	 * @return array<string,mixed>|null
	 */
	public static function build( Skin $skin, array $values ): ?array {
		return self::build_layout( $skin->layout(), $skin, $values );
	}

	/**
	 * PRO widgets in everything a skin creates (the page, its header/footer/shop parts and its other pages)
	 * that the current licences do not allow to add. HexaBuilder PRO would refuse to save those layouts.
	 *
	 * @param Skin                 $skin   Skin.
	 * @param array<string,string> $values Panel values.
	 * @return string[] Widget IDs.
	 */
	public static function locked( Skin $skin, array $values ): array {
		$trees = array( self::build( $skin, $values ) );
		foreach ( array_merge( $skin->parts(), $skin->pages() ) as $def ) {
			$trees[] = self::build_layout( $skin->part_layout( (string) $def['file'] ), $skin, $values );
		}
		$out = array();
		foreach ( array_filter( $trees ) as $tree ) {
			$out = array_merge( $out, Bridge::locked( $tree ) );
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Any layout of a skin (the page, or one of its parts) with the tokens filled in.
	 *
	 * @param array<string,mixed>|null $layout Layout (root nodes).
	 * @param array<string,string>     $values Sanitized values.
	 * @return array<string,mixed>|null
	 */
	public static function build_layout( ?array $layout, Skin $skin, array $values ): ?array {
		if ( ! $layout || ! isset( $layout['root'] ) || ! is_array( $layout['root'] ) ) {
			return null;
		}
		$values               = self::values( array_merge( $skin->defaults(), $values ), $skin );
		$root                 = array();
		foreach ( $layout['root'] as $node ) {
			$n = self::node( $node, $values );
			if ( null !== $n ) {
				$root[] = $n;
			}
		}
		return array( 'version' => 2, 'root' => $root );
	}

	/**
	 * Panel values plus the built-in tokens ({{year}}, {{phone_href}}, ...).
	 *
	 * @param array<string,mixed> $values Panel values (with defaults).
	 * @param Skin|null           $skin   Skin, for the {{<image field>_url}} tokens.
	 * @return array<string,mixed>
	 */
	public static function values( array $values, ?Skin $skin = null ): array {
		$values['year']       = gmdate( 'Y' );
		$values['phone_href'] = 'tel:' . preg_replace( '/[^0-9+]/', '', (string) ( $values['phone'] ?? '' ) );
		$values['home_url']   = home_url( '/' );
		$values['logo_href']  = '' !== trim( (string) ( $values['logo_link'] ?? '' ) ) ? (string) $values['logo_link'] : $values['home_url'];
		$values['address_q']  = rawurlencode( (string) ( $values['address'] ?? '' ) );
		// Accent for text on dark sections: lightened until it reads on the dark colour (WCAG AA).
		$values['color_accent_light'] = self::on_dark( (string) ( $values['color_accent'] ?? '' ), (string) ( $values['color_dark'] ?? '' ) );
		// {{<image field>_url}}: full-size URL of a chosen image, for container backgrounds (e.g. a full-width hero).
		foreach ( $skin ? $skin->fields() : array() as $key => $f ) {
			if ( 'image' === $f['type'] ) {
				$id                     = absint( $values[ $key ] ?? 0 );
				$values[ $key . '_url' ] = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
			}
		}
		return $values;
	}

	/**
	 * One layout value with the tokens filled in (as build() does it).
	 *
	 * @param mixed $v Value.
	 * @return mixed
	 */
	public static function subst_value( $v, array $values ) {
		return self::subst( $v, $values );
	}

	/**
	 * Lighten an accent colour until its contrast with the dark colour reaches 4.6:1 (WCAG AA for text).
	 *
	 * @param string $accent Accent (#rrggbb).
	 * @param string $dark   Dark background (#rrggbb).
	 */
	public static function on_dark( string $accent, string $dark ): string {
		if ( 1 !== preg_match( '/^#[0-9a-f]{6}$/i', $accent ) ) {
			return '#ffffff';
		}
		if ( 1 !== preg_match( '/^#[0-9a-f]{6}$/i', $dark ) ) {
			$dark = '#111111';
		}
		$rgb = array_map( static fn( $h ) => hexdec( $h ) / 255, str_split( substr( $accent, 1 ), 2 ) );
		$hsl = self::to_hsl( ...$rgb );
		$out = $accent;
		for ( $l = $hsl[2]; $l <= 1.0; $l += 0.01 ) {
			$out = self::from_hsl( $hsl[0], $hsl[1], $l );
			if ( self::contrast( $out, $dark ) >= 4.6 ) {
				return $out;
			}
		}
		return '#ffffff';
	}

	/** WCAG contrast ratio of two #rrggbb colours. */
	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	private static function luminance( string $hex ): float {
		$c = array_map(
			static function ( $h ) {
				$v = hexdec( $h ) / 255;
				return $v <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( substr( $hex, 1 ), 2 )
		);
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/** @return float[] Hue, saturation, lightness (0-1). */
	private static function to_hsl( float $r, float $g, float $b ): array {
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		if ( $max === $min ) {
			return array( 0.0, 0.0, $l );
		}
		$d = $max - $min;
		$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
		if ( $max === $r ) {
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		return array( $h / 6, $s, $l );
	}

	private static function from_hsl( float $h, float $s, float $l ): string {
		$l = min( 1.0, $l );
		if ( 0.0 === $s ) {
			$r = $g = $b = $l;
		} else {
			$q   = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
			$p   = 2 * $l - $q;
			$hue = static function ( $t ) use ( $p, $q ) {
				$t = $t < 0 ? $t + 1 : ( $t > 1 ? $t - 1 : $t );
				if ( $t < 1 / 6 ) {
					return $p + ( $q - $p ) * 6 * $t;
				}
				if ( $t < 1 / 2 ) {
					return $q;
				}
				if ( $t < 2 / 3 ) {
					return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
				}
				return $p;
			};
			$r   = $hue( $h + 1 / 3 );
			$g   = $hue( $h );
			$b   = $hue( $h - 1 / 3 );
		}
		return sprintf( '#%02x%02x%02x', (int) round( $r * 255 ), (int) round( $g * 255 ), (int) round( $b * 255 ) );
	}

	/** Keys that decide if a node appears. */
	public const CONDITIONS = array( '$if', '$unless', '$has', '$lacks' );

	/**
	 * The conditions of a node leave it out with these values, on this site.
	 *
	 * @param array<string,mixed> $node   Node.
	 * @param array<string,mixed> $values Values.
	 */
	public static function hidden( array $node, array $values ): bool {
		$filled = static fn( string $k ): bool => '' !== trim( (string) ( $values[ (string) $node[ $k ] ] ?? '' ) );
		return ( isset( $node['$if'] ) && ! $filled( '$if' ) )
			|| ( isset( $node['$unless'] ) && $filled( '$unless' ) )
			|| ( isset( $node['$has'] ) && ! Bridge::has_widget( (string) $node['$has'] ) )
			|| ( isset( $node['$lacks'] ) && Bridge::has_widget( (string) $node['$lacks'] ) );
	}

	/**
	 * @param mixed               $node   Node.
	 * @param array<string,string> $values Values.
	 * @return array<string,mixed>|null
	 */
	private static function node( $node, array $values ): ?array {
		if ( ! is_array( $node ) ) {
			return null;
		}
		if ( self::hidden( $node, $values ) ) {
			return null;
		}
		foreach ( self::CONDITIONS as $key ) {
			unset( $node[ $key ] );
		}
		if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
			$kids = array();
			foreach ( $node['children'] as $child ) {
				$c = self::node( $child, $values );
				if ( null !== $c ) {
					$kids[] = $c;
				}
			}
			$node['children'] = $kids;
		}
		foreach ( array( 'props', 'data', 'responsive', 'animbg' ) as $key ) {
			if ( isset( $node[ $key ] ) ) {
				$node[ $key ] = self::subst( $node[ $key ], $values );
			}
		}
		return $node;
	}

	/**
	 * @param mixed               $v      Value.
	 * @param array<string,string> $values Values.
	 * @return mixed
	 */
	private static function subst( $v, array $values ) {
		if ( is_array( $v ) ) {
			return array_map( static fn( $x ) => self::subst( $x, $values ), $v );
		}
		if ( ! is_string( $v ) || false === strpos( $v, '{{' ) ) {
			return $v;
		}
		if ( 1 === preg_match( '/^\{\{([a-z0-9_]+)\}\}$/', $v, $m ) ) {
			return (string) ( $values[ $m[1] ] ?? '' );
		}
		$is_html = $v !== wp_strip_all_tags( $v );
		return (string) preg_replace_callback(
			'/\{\{([a-z0-9_]+)\}\}/',
			static function ( $m ) use ( $values, $is_html ) {
				$val = (string) ( $values[ $m[1] ] ?? '' );
				return $is_html ? esc_html( $val ) : $val;
			},
			$v
		);
	}
}
