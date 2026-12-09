<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Bundled web fonts of the skins (fonts/<id>/, SIL Open Font License, served from this plugin, no external requests).
 *
 * A skin names its pair in skin.json ("fonts": {"heading": "<id>", "body": "<id>"}). On a page made from that skin
 * (and on its preview) the pair is loaded with font-display: swap, the heading font is preloaded and the page gets
 * the body class "hxt-fonts". The skin panel field "font_mode" = "theme" switches this off, so the active theme's
 * fonts are used instead. Every skin page also gets the body class "hxt-skin" and the skin's type scale (font sizes).
 */
final class Fonts {

	public const MODE_FIELD = 'font_mode';

	/** @var array<string,array<string,mixed>>|null */
	private static ?array $list = null;

	/** @var array{heading?:string,body?:string} Pair used on the current request. */
	private static array $pair = array();

	private static ?Skin $skin = null;

	/** Keys of the type scale a skin may set in skin.json ("type"). */
	public const TYPE_KEYS = array( 'h1', 'h2', 'h3', 'body', 'nav', 'button', 'logo', 'heading_weight', 'heading_case', 'heading_tracking' );

	/** Default type scale: large headings, compact body text and menu (the theme's own sizes are often the other way round). */
	public const TYPE = array(
		'h1'               => 'clamp(2.5rem, 1.6rem + 3vw, 4rem)',
		'h2'               => 'clamp(2rem, 1.5rem + 1.8vw, 2.875rem)',
		'h3'               => 'clamp(1.25rem, 1.15rem + .4vw, 1.5rem)',
		'body'             => '1rem',
		'nav'              => '.9375rem',
		'button'           => '1.0625rem',
		'logo'             => '1.75rem',
		'heading_weight'   => '700',
		'heading_case'     => 'none',
		'heading_tracking' => '-0.01em',
	);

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

	/** The skin a page was made from (or previews), or null. */
	public static function skin_of( int $post_id ): ?Skin {
		$meta = get_post_meta( $post_id, Screen::META, true );
		if ( is_array( $meta ) && ! empty( $meta['slug'] ) ) {
			return Registry::get( (string) $meta['slug'] );
		}
		$preview = (string) get_post_meta( $post_id, Preview::META, true );
		return '' !== $preview ? Registry::get( $preview ) : null;
	}

	/**
	 * Font pair a page should use, or an empty array (not a skin page, theme fonts chosen, or no pair declared).
	 *
	 * @return array{heading?:string,body?:string}
	 */
	public static function for_post( int $post_id ): array {
		$skin = self::skin_of( $post_id );
		if ( ! $skin ) {
			return array();
		}
		$meta = get_post_meta( $post_id, Screen::META, true );
		$mode = is_array( $meta ) ? (string) ( $meta['values'][ self::MODE_FIELD ] ?? 'skin' ) : 'skin';
		return 'theme' !== $mode ? $skin->fonts() : array();
	}

	public static function detect(): void {
		if ( ! is_singular( 'page' ) ) {
			return;
		}
		$id         = (int) get_queried_object_id();
		self::$skin = self::skin_of( $id );
		if ( ! self::$skin ) {
			return;
		}
		self::$pair = self::for_post( $id );
		if ( self::$pair ) {
			add_action( 'wp_head', array( self::class, 'preload' ), 2 );
		}
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 30 ); // after HexaBuilder's page CSS (20).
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
		$deps = array();
		foreach ( array_unique( array_values( self::$pair ) ) as $id ) {
			wp_enqueue_style( 'hexathemes-font-' . $id, HEXATHEMES_URL . 'fonts/' . $id . '/font.css', array(), HEXATHEMES_VERSION );
			$deps[] = 'hexathemes-font-' . $id;
		}
		wp_register_style( 'hexathemes-skin', false, $deps, HEXATHEMES_VERSION );
		wp_enqueue_style( 'hexathemes-skin' );
		wp_add_inline_style( 'hexathemes-skin', self::type_css( self::$skin ? self::$skin->type() : array() ) . self::css( self::$pair ) );
	}

	/**
	 * Type scale of a skin page (always applied on skin pages, also with the theme's fonts).
	 * Rules sit behind :where() where a widget's own font size or weight from the builder must still win.
	 *
	 * @param array<string,string> $type Skin overrides (Skin::type()).
	 */
	public static function type_css( array $type ): string {
		$t = array_merge( self::TYPE, $type );
		$w = ':where(body.hxt-skin)';
		return 'body.hxt-skin{font-size:' . $t['body'] . ';line-height:1.65}'
			. $w . ' .hxb-text,' . $w . ' .hxb-ilist,' . $w . ' .hxb-quote{font-size:' . $t['body'] . '}'
			. $w . ' .hxb-heading{font-weight:' . $t['heading_weight'] . ';letter-spacing:' . $t['heading_tracking'] . ';text-transform:' . $t['heading_case'] . ';line-height:1.12}'
			. $w . ' h1.hxb-heading{font-size:' . $t['h1'] . ';line-height:1.06}'
			. $w . ' h2.hxb-heading{font-size:' . $t['h2'] . '}'
			. $w . ' h3.hxb-heading{font-size:' . $t['h3'] . ';line-height:1.25}'
			. $w . ' .hxt-nav{font-size:' . $t['nav'] . ';letter-spacing:.01em}'
			. $w . ' .hxt-nav a{text-decoration:none}' . $w . ' .hxt-nav a:hover{text-decoration:underline;text-underline-offset:4px}'
			. $w . ' .hxt-logo{font-size:' . $t['logo'] . ';font-weight:' . $t['heading_weight'] . ';text-transform:' . $t['heading_case'] . ';line-height:1.1}'
			. $w . ' .hxt-logo p{margin:0}' . $w . ' .hxt-logo a{text-decoration:none;color:inherit}'
			. $w . ' .hxb-w.hxb-btn:not(.hxb-btn--theme){font-size:' . $t['button'] . '}'
			. $w . ' .hxb-w.hxb-btn--s:not(.hxb-btn--theme){font-size:calc(' . $t['button'] . ' * .9)}'
			. $w . ' .hxb-w.hxb-btn--l:not(.hxb-btn--theme){font-size:calc(' . $t['button'] . ' * 1.12)}';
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
			$css .= 'body.hxt-fonts :is(h1,h2,h3,h4,h5,h6,.hxb-stats__num,.hxt-logo){font-family:' . $head . '}';
		}
		return $css;
	}

	/**
	 * @param array<int,string> $classes Body classes.
	 * @return array<int,string>
	 */
	public static function body_class( array $classes ): array {
		$classes[] = 'hxt-skin';
		if ( self::$pair ) {
			$classes[] = 'hxt-fonts';
		}
		return $classes;
	}
}
