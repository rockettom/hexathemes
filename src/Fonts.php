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

	/** Skin page whose settings dress the request: the page itself, or for a shop skin the shop's home page. */
	private static int $ctx = 0;

	/** Keys of the type scale a skin may set in skin.json ("type"). */
	public const TYPE_KEYS = array( 'h1', 'h2', 'h3', 'body', 'nav', 'button', 'logo', 'heading_weight', 'heading_case', 'heading_tracking', 'button_case', 'form_radius', 'form_fill', 'form_border', 'card_radius' );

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
		'button_case'      => 'none',
		'form_radius'      => '8px',
		'form_fill'        => '#ffffff',
		'form_border'      => '#d1d5db',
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

	/** Find the skin that dresses a page (0 = not a page) and remember it for this request. */
	private static function use_for( int $id ): bool {
		self::$skin = $id ? self::skin_of( $id ) : null;
		$home       = $id && ! self::$skin ? absint( get_post_meta( $id, Parts::HOME, true ) ) : 0;
		if ( $home ) { // another page, or the header, of a skin.
			$id         = $home;
			self::$skin = self::skin_of( $id );
		}
		if ( ! self::$skin ) {
			// A shop skin also dresses the site header, footer, product and shop pages around it.
			$id         = Shop::page();
			self::$skin = $id ? self::skin_of( $id ) : null;
		}
		if ( ! self::$skin ) {
			return false;
		}
		self::$ctx  = $id;
		self::$pair = self::for_post( $id );
		return true;
	}

	/** The complete CSS of the skin found by use_for(). */
	private static function skin_css(): string {
		// @font-face rules inline (no extra render-blocking request), with absolute file URLs.
		$faces = '';
		foreach ( array_unique( array_values( self::$pair ) ) as $id ) {
			$faces .= self::faces( $id );
		}
		$type = self::$skin ? self::$skin->type() : array();
		// Primary / secondary HexaBuilder colours follow the skin's accent and dark colour, as in the thumbnails and the preview.
		return $faces . self::colour_css( self::$ctx ) . self::type_css( $type ) . self::css( self::$pair ) . ( self::$skin && 'shop' === self::$skin->page_type() ? self::shop_css( $type ) : '' ) . 'body.hxt-skin{--hxb-color-primary:var(--hxt-accent);--hxb-color-secondary:var(--hxt-dark)}';
	}

	/**
	 * The editor of HexaBuilder shows the page as visitors see it: the skin's fonts, sizes and colours are added to its preview.
	 *
	 * @param mixed $config Editor configuration.
	 * @param mixed $post   Edited post.
	 */
	public static function editor_config( $config, $post ) {
		if ( ! is_array( $config ) || ! $post instanceof \WP_Post || ! self::use_for( $post->ID ) ) {
			return $config;
		}
		$css = self::skin_css();
		// The preview's <body> has no classes of ours. "html:root body" weighs as much as "body.hxt-skin", and more than the theme's rules.
		$classes = array_filter( array( 'body.hxt-skin', self::$pair ? 'body.hxt-fonts' : '', 'shop' === self::$skin->page_type() ? 'body.hxt-shop' : '' ) );
		$css     = str_replace( $classes, 'html:root body', $css );
		$theme   = is_array( $config['themeCss'] ?? null ) ? $config['themeCss'] : array();
		$config['themeCss'] = array(
			'links'  => (array) ( $theme['links'] ?? array() ),
			'inline' => (string) ( $theme['inline'] ?? '' ) . "\n" . $css,
		);
		return $config;
	}

	public static function detect(): void {
		if ( ! self::use_for( is_singular( 'page' ) ? (int) get_queried_object_id() : 0 ) ) {
			return;
		}
		if ( self::$pair ) {
			add_action( 'wp_head', array( self::class, 'preload' ), 2 );
		}
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 30 ); // after HexaBuilder's page CSS (20).
		add_filter( 'body_class', array( self::class, 'body_class' ) );
		Hero::hook(); // the hero photo loads first (LCP).
	}

	public static function url( string $id, string $file ): string {
		return HEXATHEMES_URL . 'fonts/' . rawurlencode( $id ) . '/' . rawurlencode( $file );
	}

	/** Preload the Latin files of both fonts (the hero headline and text are on screen at once). */
	public static function preload(): void {
		foreach ( array_unique( array_values( self::$pair ) ) as $id ) {
			foreach ( (array) ( self::all()[ $id ]['preload'] ?? array() ) as $f ) {
				echo '<link rel="preload" href="' . esc_url( self::url( $id, (string) $f ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
			}
		}
	}

	/** The @font-face rules of a font (fonts/<id>/font.css: web font plus metric-matched local fallback) with absolute URLs. */
	public static function faces( string $id ): string {
		if ( ! self::exists( $id ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$css = (string) @file_get_contents( HEXATHEMES_DIR . 'fonts/' . $id . '/font.css' );
		$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		return (string) preg_replace_callback(
			'/url\(([a-z0-9.-]+\.woff2)\)/',
			static fn( $m ) => 'url(' . self::url( $id, $m[1] ) . ')',
			$css
		);
	}

	public static function enqueue(): void {
		wp_register_style( 'hexathemes-skin', false, array(), HEXATHEMES_VERSION );
		wp_enqueue_style( 'hexathemes-skin' );
		wp_add_inline_style( 'hexathemes-skin', self::skin_css() );
		// The mobile menu is a <details> element: close it after a link in it is followed.
		wp_register_script( 'hexathemes-skin', false, array(), HEXATHEMES_VERSION, array( 'in_footer' => true ) );
		wp_enqueue_script( 'hexathemes-skin' );
		wp_add_inline_script( 'hexathemes-skin', "document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('.hxt-burger a');if(a){a.closest('details').open=false;}});" );
	}

	/** Skin colours of the page as CSS variables (--hxt-dark, --hxt-accent), used by the form and menu styles. */
	public static function colour_css( int $post_id ): string {
		$skin = self::$skin ? self::$skin : self::skin_of( $post_id );
		if ( ! $skin ) {
			return '';
		}
		$meta   = get_post_meta( $post_id, Screen::META, true );
		$values = array_merge( $skin->defaults(), is_array( $meta ) && is_array( $meta['values'] ?? null ) ? $meta['values'] : array() );
		$css    = '';
		foreach ( array( 'dark' => 'color_dark', 'accent' => 'color_accent' ) as $var => $key ) {
			$v = (string) ( $values[ $key ] ?? '' );
			if ( 1 === preg_match( '/^#[0-9a-f]{6}$/i', $v ) ) {
				$css .= '--hxt-' . $var . ':' . $v . ';';
			}
		}
		if ( '' === $css ) {
			return '';
		}
		// Accent on dark sections (stats numbers there): lightened to keep AA contrast.
		$light = Builder::on_dark( (string) ( $values['color_accent'] ?? '' ), (string) ( $values['color_dark'] ?? '' ) );
		return 'body.hxt-skin{' . $css . '--hxt-accent-light:' . $light . '}body.hxt-skin .hxb-stats.hxt-on-dark .hxb-stats__num{color:var(--hxt-accent-light)}'
			// Numbers on a band in the accent colour take the band's text colour.
			. 'body.hxt-skin .hxt-on-accent :is(.hxb-stats__num,.hxb-counter__num){color:inherit}body.hxt-skin .hxt-on-accent :is(.hxb-stats__label,.hxb-counter__label){opacity:1}';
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
			// Links in text take the colour of the section they are in: a theme with its own link colour made them unreadable on dark sections.
			. $w . ' :is(.hxb-text,.hxb-ilist) a:not([class]){color:inherit}'
			. $w . ' .hxt-nav{font-size:' . $t['nav'] . ';letter-spacing:.01em}'
			. $w . ' .hxt-nav a{text-decoration:none}' . $w . ' .hxt-nav a:hover{text-decoration:underline;text-underline-offset:4px}'
			. $w . ' .hxt-logo{font-size:' . $t['logo'] . ';font-weight:' . $t['heading_weight'] . ';text-transform:' . $t['heading_case'] . ';line-height:1.1}'
			. $w . ' .hxt-logo p{margin:0}' . $w . ' .hxt-logo a{text-decoration:none;color:inherit}'
			. $w . ' .hxb-w.hxb-btn:not(.hxb-btn--theme){font-size:' . $t['button'] . '}'
			. $w . ' .hxb-w.hxb-btn--s:not(.hxb-btn--theme){font-size:calc(' . $t['button'] . ' * .9)}'
			. $w . ' .hxb-w.hxb-btn--l:not(.hxb-btn--theme){font-size:calc(' . $t['button'] . ' * 1.12)}'
			. $w . ' .hxb-w.hxb-btn:not(.hxb-btn--theme){text-transform:' . $t['button_case'] . '}'
			// Social icons a little larger than HexaBuilder's defaults.
			. $w . ' .hxb-social .hxb-social__link{width:46px;height:46px}' . $w . ' .hxb-social svg{width:25px;height:25px}'
			. $w . ' .hxb-social--s .hxb-social__link{width:38px;height:38px}' . $w . ' .hxb-social--s svg{width:21px;height:21px}'
			. $w . ' .hxb-social--l .hxb-social__link{width:58px;height:58px}' . $w . ' .hxb-social--l svg{width:31px;height:31px}'
			. $w . ' .hxb-social--plain .hxb-social__link{width:auto;height:auto}'
			. self::menu_css( $t ) . self::form_css( $t ) . self::addon_css( $t );
	}

	/**
	 * HexaAddOns widgets in the skin's style: forms like form_css(), headings of the skin in price lists and moving strips.
	 *
	 * @param array<string,string> $t Type scale.
	 */
	private static function addon_css( array $t ): string {
		$b = 'body.hxt-skin';
		$f = $b . ' .hxa-form';
		$r = $t['form_radius'];
		$i = $f . ' .hxa-form__field :is(input:not([type=checkbox],[type=radio]),select,textarea)';
		return $f . '{--hxa-radius:' . $r . ';--hxa-border:' . $t['form_border'] . ';--hxa-accent:var(--hxt-accent,#2563eb);text-align:left}'
			. $f . ' .hxa-form__field label{font-size:.9375rem;line-height:1.4}'
			. $i . '{padding:.8em 1em;font-size:1rem;line-height:1.4;color:var(--hxt-dark,#1f2937);background:' . $t['form_fill'] . ';box-shadow:none}'
			. $f . ' .hxa-form__field textarea{min-height:7.5em;resize:vertical}'
			. $i . ':focus{outline:none;border-color:var(--hxt-accent,#2563eb);box-shadow:0 0 0 3px color-mix(in srgb,var(--hxt-accent,#2563eb) 22%,transparent)}'
			. $f . ' .hxa-form__submit{padding:.85em 1.9em;font-size:' . $t['button'] . ';line-height:1.2;text-transform:' . $t['button_case'] . '}'
			. $f . ' .hxa-form__submit:hover{filter:brightness(.92)}'
			. $f . ' .hxa-form__submit:focus-visible{outline:3px solid color-mix(in srgb,var(--hxt-accent,#2563eb) 40%,transparent);outline-offset:2px}'
			. $b . ' .hxa-prices__section{font-size:' . $t['h3'] . ';font-weight:' . $t['heading_weight'] . ';letter-spacing:' . $t['heading_tracking'] . ';text-transform:' . $t['heading_case'] . ';line-height:1.25}'
			. $b . ' .hxa-prices__name{margin:0;font-size:1.05em;letter-spacing:0;text-transform:none;line-height:1.4}'
			. $b . ' .hxa-prices__label{white-space:normal}'
			// The theme's space between blocks would show as a strip above the footer; a closed menu must not widen a phone page.
			. $b . '{overflow-x:clip}' . $b . ' .hxa-site-footer{margin-block-start:0}'
			. $b . ' .wp-block-post-excerpt{overflow-wrap:anywhere}'
			// Titles of add-ons that are headings: the size of the skin's headings.
			. $b . ' :is(h1.hxa-hl,h1.hxa-pf,h1.hxa-arch__title){font-size:' . $t['h1'] . '}'
			// The light side of a flip box in a tint of the skin.
			. $b . ' .hxa-flip--c-light{background:color-mix(in srgb,var(--hxt-accent,#2563eb) 9%,#fff);color:var(--hxt-dark,#1f2937)}'
			// Long changing words must not make a phone page wider.
			. $b . ' .hxa-hl{overflow-x:clip}'
			. $b . ' .hxt-on-dark.hxa-hl{--hxa-hl-c:var(--hxt-accent-light)}' . $b . ' .hxt-on-dark.hxa-prices{--hxa-price-c:var(--hxt-accent-light)}'
			. $b . ' .hxa-mq :is(a,p){color:inherit}'
			// Big moving words: room for the tails of letters (y, g, j) that the strip would cut off.
			. $b . ' .hxa-mq--t-xl .hxa-mq__text{line-height:1.45;padding-bottom:.1em}';
	}

	/**
	 * Mobile menu of the skin headers (a <details> element shown only on phones, see tools/skins/dsl.py burger()).
	 *
	 * @param array<string,string> $t Type scale.
	 */
	private static function menu_css( array $t ): string {
		$b = ':where(body.hxt-skin) .hxt-burger';
		return $b . '{width:100%;font-size:' . $t['nav'] . '}'
			. $b . ' summary{display:inline-flex;align-items:center;gap:.5em;cursor:pointer;list-style:none;padding:.55em 1em;border:1px solid currentColor;border-radius:' . $t['form_radius'] . ';font-weight:600;text-transform:' . $t['button_case'] . '}'
			. $b . ' summary::-webkit-details-marker{display:none}'
			. $b . ' summary::before{content:"";width:18px;height:12px;background:linear-gradient(currentColor 0 0) top/100% 2px no-repeat,linear-gradient(currentColor 0 0) center/100% 2px no-repeat,linear-gradient(currentColor 0 0) bottom/100% 2px no-repeat}'
			. $b . '[open] summary::before{background:linear-gradient(45deg,transparent 45%,currentColor 45% 55%,transparent 55%),linear-gradient(-45deg,transparent 45%,currentColor 45% 55%,transparent 55%)}'
			. $b . ' nav{display:flex;flex-direction:column;margin-top:.75em;border-top:1px solid color-mix(in srgb,currentColor 20%,transparent)}'
			. $b . ' nav a{display:block;padding:.8em 0;text-decoration:none;color:inherit;font-weight:600;border-bottom:1px solid color-mix(in srgb,currentColor 20%,transparent)}'
			. $b . ' p{margin:0}'
			// One bar on phones: logo left, menu button right, the open menu drops over the page in the bar's colours.
			. '.hxt-mbar{position:relative;z-index:60}.hxt-mbar :is(div,details,nav){background-color:inherit}.hxt-mbar details::details-content{background-color:inherit}'
			. ':where(body.hxt-skin) .hxt-mbar .hxt-burger{width:auto}'
			. ':where(body.hxt-skin) .hxt-mbar .hxt-burger nav{position:absolute;left:0;right:0;top:100%;margin:0;padding:0 18px 18px;box-shadow:0 18px 30px rgba(0,0,0,.18)}'
			. ':where(body.hxt-skin) .hxt-mbar .hxt-burger nav a.hxt-burger__cta{margin-top:16px;padding:.85em 1em;border:0;border-radius:' . $t['form_radius'] . ';background:var(--hxt-accent,#2563eb);color:#fff;text-align:center;text-transform:' . $t['button_case'] . '}';
	}

	/**
	 * Contact Form 7 (and the preview's sample form) in the skin's style: fields, labels, button, focus and errors.
	 *
	 * @param array<string,string> $t Type scale.
	 */
	private static function form_css( array $t ): string {
		$f      = ':where(body.hxt-skin) .hxb-shortcode';
		$fields = $f . ' :is(input[type=text],input[type=email],input[type=tel],input[type=url],input[type=number],input[type=date],select,textarea)';
		$submit = $f . ' :is(input[type=submit],button[type=submit],.wpcf7-submit)';
		$r      = $t['form_radius'];
		return $f . ' form p,' . $f . ' .hxt-sample-form p{margin:0 0 1.1em}'
			. $f . ' label{display:block;font-weight:600;font-size:.9375rem;line-height:1.4}'
			. $f . ' label :is(input,select,textarea){margin-top:.4em;font-weight:400}'
			. $fields . '{display:block;width:100%;box-sizing:border-box;padding:.8em 1em;font:inherit;font-size:1rem;line-height:1.4;color:var(--hxt-dark,#1f2937);background:' . $t['form_fill'] . ';border:1px solid ' . $t['form_border'] . ';border-radius:' . $r . ';box-shadow:none;transition:border-color .15s,box-shadow .15s}'
			. $f . ' textarea{min-height:9em;resize:vertical}'
			. $fields . ':focus{outline:none;border-color:var(--hxt-accent,#2563eb);box-shadow:0 0 0 3px color-mix(in srgb,var(--hxt-accent,#2563eb) 22%,transparent)}'
			. $f . ' ::placeholder{color:color-mix(in srgb,var(--hxt-dark,#1f2937) 45%,transparent)}'
			. $f . ' :is(input[type=checkbox],input[type=radio]){accent-color:var(--hxt-accent,#2563eb);width:1.1em;height:1.1em;vertical-align:-.15em}'
			. $f . ' .wpcf7-list-item{margin:0 1em .4em 0}'
			. $submit . '{display:inline-block;width:auto;padding:.85em 1.9em;font:inherit;font-size:' . $t['button'] . ';font-weight:600;line-height:1.2;text-transform:' . $t['button_case'] . ';color:#fff;background:var(--hxt-accent,#2563eb);border:0;border-radius:' . $r . ';cursor:pointer;transition:filter .15s,transform .15s}'
			. $submit . ':hover{filter:brightness(.92)}' . $submit . ':focus-visible{outline:3px solid color-mix(in srgb,var(--hxt-accent,#2563eb) 40%,transparent);outline-offset:2px}'
			. $f . ' .wpcf7-not-valid{border-color:#dc2626!important}'
			. $f . ' .wpcf7-not-valid-tip{color:#dc2626;font-size:.875rem;font-weight:400;margin-top:.35em}'
			. $f . ' .wpcf7 form .wpcf7-response-output{margin:1em 0 0;padding:.8em 1em;border:0;border-left:4px solid var(--hxt-accent,#2563eb);border-radius:' . $r . ';background:color-mix(in srgb,var(--hxt-accent,#2563eb) 8%,#fff);font-size:.9375rem}'
			. $f . ' .wpcf7 form.sent .wpcf7-response-output{border-left-color:#16a34a;background:#f0fdf4}'
			. $f . ' .wpcf7 form:is(.invalid,.unaccepted,.payment-required) .wpcf7-response-output{border-left-color:#f59e0b;background:#fffbeb}'
			. $f . ' .wpcf7 form:is(.failed,.aborted,.spam) .wpcf7-response-output{border-left-color:#dc2626;background:#fef2f2}'
			. $f . ' .wpcf7-spinner{margin:0 0 0 .75em;vertical-align:middle}'
			. $f . ' .hxt-sample-form__note{font-size:.8125rem;opacity:.7}';
	}

	/**
	 * Shop skins: HexaAddOns shop widgets, the cart form and WooCommerce notices follow the skin's colours and shape.
	 *
	 * @param array<string,string> $type Skin type scale ("card_radius", "shop_*").
	 */
	public static function shop_css( array $type ): string {
		$r = $type['card_radius'] ?? '10px';
		return 'body.hxt-shop{--hxb-color-primary:var(--hxt-accent);--hxa-shop-accent:var(--hxt-accent)}'
			. 'body.hxt-shop .hxa-shop__media{border-radius:' . $r . '}'
			. 'body.hxt-shop .hxa-shop__title{font-size:1.0625rem;font-weight:600}'
			. 'body.hxt-shop .hxa-shop__price{color:var(--hxt-dark)}'
			. 'body.hxt-shop .hxa-shop__price ins{color:var(--hxt-accent)}'
			. 'body.hxt-shop :is(.hxa-shop__btn,.single_add_to_cart_button,.hxa-mini-cart__btn,.woocommerce a.button.alt,.woocommerce button.button.alt){background:var(--hxt-accent);color:#fff;border-radius:' . ( $type['form_radius'] ?? '8px' ) . ';border:0;text-transform:' . ( $type['button_case'] ?? 'none' ) . '}'
			. 'body.hxt-shop :is(.hxa-shop__btn,.single_add_to_cart_button):hover{filter:brightness(.92)}';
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
		if ( self::$skin && 'shop' === self::$skin->page_type() ) {
			$classes[] = 'hxt-shop';
		}
		if ( self::$pair ) {
			$classes[] = 'hxt-fonts';
		}
		return $classes;
	}
}
