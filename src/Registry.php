<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the skins shipped with the plugin (skins/<slug>/) and any added through the hexathemes_skin_dirs filter.
 * When a skin is in two folders, the first one with all its files counts.
 */
final class Registry {

	/** @var array<string,Skin>|null */
	private static ?array $cache = null;

	/** @return array<string,Skin> */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$dirs = array_merge( (array) glob( HEXATHEMES_DIR . 'skins/*', GLOB_ONLYDIR ), (array) glob( HEXATHEMES_DIR . 'skins-pro/*', GLOB_ONLYDIR ) );
		/**
		 * Extra skin folders (each containing skin.json and layout.json).
		 *
		 * @param array<int,string> $dirs Absolute folder paths.
		 */
		$dirs  = (array) apply_filters( 'hexathemes_skin_dirs', $dirs );
		$skins = array();
		foreach ( $dirs as $dir ) {
			$skin = is_string( $dir ) ? Skin::from_dir( $dir ) : null;
			if ( $skin && ( ! isset( $skins[ $skin->slug ] ) || ( $skin->complete() && ! $skins[ $skin->slug ]->complete() ) ) ) {
				$skins[ $skin->slug ] = $skin;
			}
		}
		self::$cache = $skins;
		return $skins;
	}

	/** Read the skin folders again. */
	public static function flush(): void {
		self::$cache = null;
	}

	/** @param string $lang Language of the texts the skin puts on pages (Skin::$lang). */
	public static function get( string $slug, string $lang = '' ): ?Skin {
		$skin = self::all()[ $slug ] ?? null;
		return $skin && '' !== $lang ? $skin->in( $lang ) : $skin;
	}

	/**
	 * A skin with all its files, for everything that reads its layouts and photos.
	 *
	 * @param string $lang  Language of the texts, see get().
	 * @param bool   $fresh A new import: newer files are welcome. False: what is here will do.
	 * @return Skin|\WP_Error|null Null: no such skin. WP_Error: its files could not be fetched; the code is a notice of Screen.
	 */
	public static function ready( string $slug, string $lang = '', bool $fresh = false ) {
		$skin = self::get( $slug );
		if ( ! $skin ) {
			return null;
		}
		/**
		 * Fetch the files of a skin that is not complete, or has newer files.
		 *
		 * @param true|\WP_Error $done  Result.
		 * @param Skin           $skin  Skin.
		 * @param bool           $fresh Look for newer files too.
		 */
		$done = apply_filters( 'hexathemes_skin_files', true, $skin, $fresh );
		self::flush();
		$skin = self::get( $slug, $lang );
		if ( $skin && $skin->complete() ) {
			return $skin; // also when only the check for newer files failed.
		}
		return is_wp_error( $done ) ? $done : null;
	}
}
