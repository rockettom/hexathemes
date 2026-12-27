<?php
/**
 * Turn a page built from a skin (and then edited in HexaBuilder) back into a skin layout.
 *
 * Nodes keep their ids in the builder, so every value that is still exactly what the skin
 * produced goes back to its {{token}} (the panel keeps working); values changed by hand stay
 * as written. Nodes the skin hid because a panel field was empty ($if/$unless) are put back.
 *
 * @package HexaThemes
 */

namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

final class Export {

	/**
	 * @param Skin                 $skin   Skin the page was built from.
	 * @param array<string,mixed>  $tree   Current page tree from the builder.
	 * @param array<string,string> $values Panel values the page was built with.
	 * @return array{layout:array<string,mixed>,warnings:string[]}|null
	 */
	public static function layout( Skin $skin, array $tree, array $values ): ?array {
		return self::layout_of( $skin, $skin->layout(), $tree, $values );
	}

	/**
	 * Same for any layout of a skin: its page, one of its other pages or one of its parts (Skin::part_layout()).
	 * For the other pages and the parts, $values also hold the tokens they were built with (see Parts::tokens()).
	 *
	 * @param Skin                     $skin   Skin.
	 * @param array<string,mixed>|null $orig   The skin's layout the post was built from.
	 * @param array<string,mixed>      $tree   Current tree of the post from the builder.
	 * @param array<string,string>     $values Values the post was built with.
	 * @return array{layout:array<string,mixed>,warnings:string[]}|null
	 */
	public static function layout_of( Skin $skin, ?array $orig, array $tree, array $values ): ?array {
		if ( ! $orig || ! isset( $orig['root'] ) || ! is_array( $orig['root'] ) ) {
			return null;
		}
		// What the skin produced for this post, as the builder stored it: a value still equal to it was not edited.
		$built    = Builder::build_layout( $orig, $skin, $values );
		$expected = array();
		self::index( $built ? (array) ( Bridge::sanitize( $built )['root'] ?? array() ) : array(), $expected );
		$values   = Builder::values( array_merge( $skin->defaults(), $values ), $skin );
		$index    = array();
		$warnings = array();
		self::index( (array) ( $orig['root'] ?? array() ), $index );
		$index = array( 'orig' => $index, 'exp' => $expected );
		$root  = self::children( (array) ( $tree['root'] ?? array() ), (array) ( $orig['root'] ?? array() ), $index, $values, $warnings );
		return array(
			'layout'   => array( 'version' => (int) ( $orig['version'] ?? 2 ), 'root' => $root ),
			'warnings' => array_values( array_unique( $warnings ) ),
		);
	}

	/** @param array<string,array<string,mixed>> $index */
	private static function index( array $nodes, array &$index ): void {
		foreach ( $nodes as $n ) {
			if ( is_array( $n ) && isset( $n['id'] ) ) {
				$index[ (string) $n['id'] ] = $n;
				self::index( (array) ( $n['children'] ?? array() ), $index );
			}
		}
	}

	/**
	 * Current children, plus the original children that the skin hid (condition false) at their old place.
	 *
	 * @param array<int,mixed> $cur  Current children.
	 * @param array<int,mixed> $orig Original children of the same parent (or root).
	 */
	private static function children( array $cur, array $orig, array $index, array $values, array &$warnings ): array {
		$out = array();
		foreach ( $cur as $n ) {
			if ( is_array( $n ) ) {
				$out[] = self::node( $n, $index, $values, $warnings );
			}
		}
		$present = array();
		foreach ( $out as $n ) {
			$present[ (string) ( $n['id'] ?? '' ) ] = true;
		}
		$prev = null; // id of the previous original sibling that is in $out.
		foreach ( $orig as $o ) {
			$oid = (string) ( $o['id'] ?? '' );
			if ( isset( $present[ $oid ] ) ) {
				$prev = $oid;
				continue;
			}
			if ( ! self::hidden( $o, $values ) ) {
				continue; // deleted by hand in the builder: stays deleted.
			}
			$pos = 0;
			if ( null !== $prev ) {
				foreach ( $out as $i => $n ) {
					if ( (string) ( $n['id'] ?? '' ) === $prev ) {
						$pos = $i + 1;
						break;
					}
				}
			}
			array_splice( $out, $pos, 0, array( $o ) );
			$present[ $oid ] = true;
			$prev            = $oid;
		}
		return $out;
	}

	/** The skin itself left this node out ($if/$unless against the panel values, $has/$lacks against the add-ons). */
	private static function hidden( array $o, array $values ): bool {
		return Builder::hidden( $o, $values );
	}

	private static function node( array $n, array $index, array $values, array &$warnings ): array {
		$id = (string) ( $n['id'] ?? '' );
		$o  = $index['orig'][ $id ] ?? null;
		$e  = $index['exp'][ $id ] ?? array();
		if ( $o ) {
			foreach ( Builder::CONDITIONS as $k ) {
				if ( isset( $o[ $k ] ) ) {
					$n[ $k ] = $o[ $k ];
				}
			}
			foreach ( array( 'props', 'data', 'responsive', 'animbg' ) as $k ) {
				if ( isset( $n[ $k ] ) && isset( $o[ $k ] ) ) {
					$n[ $k ] = self::restore( $n[ $k ], $o[ $k ], $e[ $k ] ?? null, $values );
				}
			}
		}
		if ( 'hxb/image' === ( $n['widget'] ?? '' ) && is_int( $n['data']['id'] ?? null ) && $n['data']['id'] > 0 ) {
			$warnings[] = 'image';
		}
		if ( isset( $n['children'] ) && is_array( $n['children'] ) ) {
			$n['children'] = self::children( $n['children'], $o ? (array) ( $o['children'] ?? array() ) : array(), $index, $values, $warnings );
		}
		return $n;
	}

	/**
	 * A value goes back to the skin's original (with tokens) when the builder still holds exactly what the skin produced.
	 *
	 * @param mixed $cur  Current value.
	 * @param mixed $orig Skin's value.
	 * @param mixed $exp  What the skin produced (as stored by the builder), if known.
	 * @return mixed
	 */
	private static function restore( $cur, $orig, $exp, array $values ) {
		if ( is_array( $cur ) && is_array( $orig ) ) {
			if ( array_is_list( $cur ) !== array_is_list( $orig ) ) {
				return $cur;
			}
			foreach ( $cur as $k => $v ) {
				if ( array_key_exists( $k, $orig ) ) {
					$cur[ $k ] = self::restore( $v, $orig[ $k ], is_array( $exp ) ? ( $exp[ $k ] ?? null ) : null, $values );
				}
			}
			return $cur;
		}
		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- ids may come back as int or string.
		if ( is_string( $orig ) && false !== strpos( $orig, '{{' ) && ( ( null !== $exp && $exp == $cur ) || Builder::subst_value( $orig, $values ) == $cur ) ) {
			return $orig;
		}
		return $cur;
	}
}
