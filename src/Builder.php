<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a skin layout plus the user's values into a layout tree.
 *
 * Tokens: {{key}} is replaced by the field value. Escaping depends on where the token sits: inside a string that
 * contains HTML the value is HTML-escaped; a string that is only the token gets the raw value (image ids, colours).
 * Built-in tokens: {{year}}, {{phone_href}}, {{home_url}}, {{logo_href}} (logo link, or the home page),
 * {{address_q}} (the address, URL-encoded, for map links) and {{<image field>_url}} (full-size image URL, for backgrounds).
 * Nodes may carry "$if": "key" / "$unless": "key" to appear only when that value is not empty / empty.
 */
final class Builder {

	/**
	 * @param array<string,string> $values Sanitized values (see Skin::sanitize_values()).
	 * @return array<string,mixed>|null
	 */
	public static function build( Skin $skin, array $values ): ?array {
		$layout = $skin->layout();
		if ( ! $layout || ! isset( $layout['root'] ) || ! is_array( $layout['root'] ) ) {
			return null;
		}
		$values               = array_merge( $skin->defaults(), $values );
		$values['year']       = gmdate( 'Y' );
		$values['phone_href'] = 'tel:' . preg_replace( '/[^0-9+]/', '', (string) ( $values['phone'] ?? '' ) );
		$values['home_url']   = home_url( '/' );
		$values['logo_href']  = '' !== trim( (string) ( $values['logo_link'] ?? '' ) ) ? (string) $values['logo_link'] : $values['home_url'];
		$values['address_q']  = rawurlencode( (string) ( $values['address'] ?? '' ) );
		// {{<image field>_url}}: full-size URL of a chosen image, for container backgrounds (e.g. a full-width hero).
		foreach ( $skin->fields() as $key => $f ) {
			if ( 'image' === $f['type'] ) {
				$id                     = absint( $values[ $key ] ?? 0 );
				$values[ $key . '_url' ] = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
			}
		}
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
	 * @param mixed               $node   Node.
	 * @param array<string,string> $values Values.
	 * @return array<string,mixed>|null
	 */
	private static function node( $node, array $values ): ?array {
		if ( ! is_array( $node ) ) {
			return null;
		}
		if ( isset( $node['$if'] ) && '' === trim( (string) ( $values[ $node['$if'] ] ?? '' ) ) ) {
			return null;
		}
		if ( isset( $node['$unless'] ) && '' !== trim( (string) ( $values[ $node['$unless'] ] ?? '' ) ) ) {
			return null;
		}
		unset( $node['$if'], $node['$unless'] );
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
		foreach ( array( 'props', 'data', 'responsive' ) as $key ) {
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
