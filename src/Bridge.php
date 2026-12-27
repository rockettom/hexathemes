<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The only place that talks to HexaBuilder (Free or PRO). If HexaBuilder's internals change, only this file does.
 */
final class Bridge {

	public const MIN_VERSION = '1.6.0';
	public const PARENT_MENU = 'hexathemes'; // Our own top-level menu (Screen::register()).

	/** HexaBuilder is active and recent enough. */
	public static function available(): bool {
		return defined( 'HEXA_VERSION' )
			&& version_compare( (string) HEXA_VERSION, self::MIN_VERSION, '>=' )
			&& class_exists( '\HexaBuilder\Builder\Storage' )
			&& class_exists( '\HexaBuilder\Builder\Tree' );
	}

	/** Why HexaBuilder cannot be used, or an empty string when it can. */
	public static function problem(): string {
		if ( ! defined( 'HEXA_VERSION' ) ) {
			return __( 'HexaThemes needs the HexaBuilder plugin (Free or PRO). Install and activate it first.', 'hexathemes' );
		}
		if ( ! self::available() ) {
			/* translators: %s: minimum HexaBuilder version */
			return sprintf( __( 'HexaThemes needs HexaBuilder %s or newer. Please update HexaBuilder.', 'hexathemes' ), self::MIN_VERSION );
		}
		return '';
	}

	/**
	 * Store a layout tree in a page and switch the page to the given template.
	 *
	 * @param array<string,mixed> $tree Layout tree (version 2).
	 * @return bool
	 */
	public static function save( int $post_id, array $tree, string $template ): bool {
		$r = \HexaBuilder\Builder\Storage::save( $post_id, $tree, $template );
		return ! is_wp_error( $r );
	}

	/**
	 * PRO widgets of a new layout that the current licences do not allow to add (HexaBuilder PRO refuses
	 * to save such a layout). Empty with HexaBuilder Free, or when every licence the layout needs is active.
	 *
	 * @param array<string,mixed> $tree Layout tree (version 2).
	 * @return string[] Widget IDs.
	 */
	public static function locked( array $tree ): array {
		if ( ! class_exists( '\HexaBuilder\Licensing\License_Guard' ) ) {
			return array();
		}
		$warnings = array();
		$clean    = \HexaBuilder\Builder\Tree::sanitize( $tree, $warnings );
		return array_values( \HexaBuilder\Licensing\License_Guard::violations( $clean, null ) );
	}

	/** A widget is registered: its plugin is active and its module is switched on. */
	public static function has_widget( string $id ): bool {
		return class_exists( '\HexaBuilder\Widgets\Registry' ) && null !== \HexaBuilder\Widgets\Registry::get( $id );
	}

	/** @return array<string,mixed>|null */
	public static function load( int $post_id ): ?array {
		return \HexaBuilder\Builder\Storage::load( $post_id );
	}

	/** The page is built in HexaBuilder. */
	public static function enabled( int $post_id ): bool {
		return \HexaBuilder\Builder\Storage::is_enabled( $post_id );
	}

	/** Template of a page built in HexaBuilder: default, wide or canvas. */
	public static function template( int $post_id ): string {
		return \HexaBuilder\Builder\Storage::template( $post_id );
	}

	public static function editor_url( int $post_id ): string {
		return \HexaBuilder\Builder\Gutenberg_Bridge::editor_url( $post_id );
	}

	/**
	 * Run a layout through HexaBuilder's own validator.
	 *
	 * @param array<string,mixed> $tree Tree.
	 * @return array<int,string> Warnings.
	 */
	public static function warnings( array $tree ): array {
		$w = array();
		\HexaBuilder\Builder\Tree::sanitize( $tree, $w );
		return $w;
	}

	/**
	 * A layout as HexaBuilder stores it (validated and cleaned).
	 *
	 * @param array<string,mixed> $tree Tree.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $tree ): array {
		$w = array();
		return \HexaBuilder\Builder\Tree::sanitize( $tree, $w );
	}
}
