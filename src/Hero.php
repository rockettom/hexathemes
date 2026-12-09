<?php
/**
 * Hero photo of a skin page: loaded first, not lazily.
 *
 * HexaBuilder saves image widgets with loading="lazy". On a skin page the photo in the hero
 * (the first <section>) is usually the largest element on screen (LCP), so it should load at once
 * and with high priority. WordPress already adds srcset/sizes to the image.
 *
 * @package HexaThemes
 */

namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

final class Hero {

	private static bool $done = false;

	/** Called on skin pages only (Fonts::detect). */
	public static function hook(): void {
		add_filter( 'the_content', array( self::class, 'content' ), 15 );
	}

	/**
	 * @param string $html Post content.
	 */
	public static function content( $html ) {
		if ( self::$done || ! is_string( $html ) || (int) get_the_ID() !== (int) get_queried_object_id() ) {
			return $html;
		}
		$out = self::eager( $html );
		if ( $out !== $html ) {
			self::$done = true;
		}
		return $out;
	}

	/**
	 * Builder images inside the first <section> (the hero): no lazy loading,
	 * and fetchpriority="high" on the largest of them.
	 */
	public static function eager( string $html ): string {
		$start = stripos( $html, '<section' );
		if ( false === $start ) {
			return $html;
		}
		$end = stripos( $html, '</section>', $start );
		$len = false === $end ? strlen( $html ) - $start : $end - $start;
		$seg = substr( $html, $start, $len );
		if ( ! preg_match_all( '/<img\b[^>]*\bclass="[^"]*\bhxb-img\b[^"]*"[^>]*>/i', $seg, $m ) ) {
			return $html;
		}
		$big  = 0;
		$area = -1;
		foreach ( $m[0] as $k => $tag ) {
			$w = preg_match( '/\swidth="(\d+)"/', $tag, $a ) ? (int) $a[1] : 0;
			$h = preg_match( '/\sheight="(\d+)"/', $tag, $b ) ? (int) $b[1] : 0;
			if ( $w * $h > $area ) {
				$area = $w * $h;
				$big  = $k;
			}
		}
		$new_seg = $seg;
		foreach ( $m[0] as $k => $tag ) {
			$new = (string) preg_replace( '/\sloading=("|\')lazy\1/i', '', $tag );
			$new = (string) preg_replace( '/\ssizes=("|\')auto,\s*/i', ' sizes=$1', $new ); // "auto" sizes only applies to lazy images.
			if ( $k === $big && false === stripos( $new, 'fetchpriority=' ) ) {
				$new = (string) preg_replace( '/^<img\b/i', '<img fetchpriority="high"', $new );
			}
			$pos     = strpos( $new_seg, $tag );
			$new_seg = false === $pos ? $new_seg : substr_replace( $new_seg, $new, $pos, strlen( $tag ) );
		}
		return substr_replace( $html, $new_seg, $start, $len );
	}
}
