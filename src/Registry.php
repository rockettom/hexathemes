<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the skins shipped with the plugin (skins/<slug>/) and any added through the hexathemes_skin_dirs filter.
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
			if ( $skin && ! isset( $skins[ $skin->slug ] ) ) {
				$skins[ $skin->slug ] = $skin;
			}
		}
		self::$cache = $skins;
		return $skins;
	}

	/** @param string $lang Language of the texts the skin puts on pages (Skin::$lang). */
	public static function get( string $slug, string $lang = '' ): ?Skin {
		$skin = self::all()[ $slug ] ?? null;
		return $skin && '' !== $lang ? $skin->in( $lang ) : $skin;
	}
}
