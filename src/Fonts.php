<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Bundled web fonts of the skins (fonts/<id>/, SIL Open Font License, served from this plugin, no external requests).
 *
 * A skin names its pair in skin.json ("fonts": {"heading": "<id>", "body": "<id>"}). On a page made from that skin
 * (and on its preview) the pair is loaded with font-display: swap, the heading font is preloaded and the page gets
 * the body class "hxt-fonts". The skin panel field "font_mode" = "theme" switches this off, so the active theme's
 * fonts are used instead.
 */
final class Fonts {

	public const MODE_FIELD = 'font_mode';

	/** @var array<string,array<string,mixed>>|null */
	private static ?array $list = null;

	/** @var array{heading?:string,body?:string} Pair used on the current request. */
	private static array $pair = array();

	public static function init(): void {
		add_action( 'wp', array( self::class, 'detect' ) );
	}

	/** @return array<string,array<string,mixed>> id => {name, family, preload} */
	public static function all(): array {
		if ( null === self::$list ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			$data       = json_decode( (string) @file_get_contents( HEXATHEMES_DIR . 'fonts/fonts.json' ), true );
			self::$list = is_array( $data ) ? $data : array();
		}
		return self::$list;
	}

	public static function exists( string $id ): bool {
		return 1 === preg_match( '/^[a-z0-9-]{1,40}$/', $id ) && isset( self::all()[ $id ]['family'] );
	}

	/**
	 * Font pair a page should use, or an empty array (not a skin page, theme fonts chosen, or no pair declared).
	 *
	 * @return array{heading?:string,body?:string}
	 */
	public static function for_post( int $post_id ): array {
		$meta = get_post_meta( $post_id, Screen::META, true );
		if ( is_array( $meta ) && ! empty( $meta['slug'] ) ) {
			$skin = Registry::get( (string) $meta['slug'] );
			$mode = (string) ( $meta['values'][ self::MODE_FIELD ] ?? 'skin' );
			return $skin && 'theme' !== $mode ? $skin->fonts() : array();
		}
		$preview = (string) get_post_meta( $post_id, Preview::META, true );
		$skin    = '' !== $preview ? Registry::get( $preview ) : null;
		return $skin ? $skin->fonts() : array();
	}

	public static function detect(): void {
		if ( ! is_singular( 'page' ) ) {
			return;
		}
		self::$pair = self::for_post( (int) get_queried_object_id() );
		if ( ! self::$pair ) {
			return;
		}
		add_action( 'wp_head', array( self::class, 'preload' ), 2 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_filter( 'body_class', array( self::class, 'body_class' ) );
	}

	public static function url( string $id, string $file ): string {
		return HEXATHEMES_URL . 'fonts/' . rawurlencode( $id ) . '/' . rawurlencode( $file );
	}

	/** Preload the heading font (the hero headline is usually the largest element on screen). */
	public static function preload(): void {
		$id = self::$pair['heading'] ?? ( self::$pair['body'] ?? '' );
		$f  = self::all()[ $id ]['preload'] ?? '';
		if ( '' !== $f ) {
			echo '<link rel="preload" href="' . esc_url( self::url( $id, (string) $f ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	}

	public static function enqueue(): void {
		$ids = array_unique( array_values( self::$pair ) );
		foreach ( $ids as $id ) {
			wp_enqueue_style( 'hexathemes-font-' . $id, HEXATHEMES_URL . 'fonts/' . $id . '/font.css', array(), HEXATHEMES_VERSION );
		}
		$handle = 'hexathemes-font-' . end( $ids );
		wp_add_inline_style( $handle, self::css( self::$pair ) );
	}

	/**
	 * Rules that apply the pair to the whole skin page.
	 *
	 * @param array{heading?:string,body?:string} $pair Font ids.
	 */
	public static function css( array $pair ): string {
		$all  = self::all();
		$body = $all[ $pair['body'] ?? '' ]['family'] ?? '';
		$head = $all[ $pair['heading'] ?? '' ]['family'] ?? $body;
		$css  = '';
		if ( '' !== $body ) {
			// Text elements inherit, so a theme rule such as "p { font-family: ... }" does not win and links in headings keep the heading font.
			$css .= 'body.hxt-fonts{font-family:' . $body . '}body.hxt-fonts :is(p,li,a,span,strong,em,blockquote,cite,label,button,input,select,textarea){font-family:inherit}';
		}
		if ( '' !== $head ) {
			$css .= 'body.hxt-fonts :is(h1,h2,h3,h4,h5,h6,.hxb-stats__num){font-family:' . $head . '}';
		}
		return $css;
	}

	/**
	 * @param array<int,string> $classes Body classes.
	 * @return array<int,string>
	 */
	public static function body_class( array $classes ): array {
		$classes[] = 'hxt-fonts';
		return $classes;
	}
}
