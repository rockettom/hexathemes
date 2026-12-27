<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * One skin package: a folder with skin.json (manifest) and layout.json (layout tree with {{tokens}}).
 */
final class Skin {

	public const FIELD_TYPES = array( 'text', 'textarea', 'email', 'url', 'color', 'image', 'gallery', 'select', 'number' );

	public string $slug = '';
	public string $dir  = '';
	/** @var array<string,mixed> */
	public array $manifest = array();
	/** Language of the texts put on pages (a locale); empty on pages made before 0.14.0, which keep their English layout. */
	public string $lang = '';
	/** Manifest and layout pass through the hexathemes_skin_* filters. */
	public bool $filtered = true;

	/**
	 * @param string $dir     Skin folder.
	 * @param bool   $filtered Pass the manifest through the hexathemes_skin_manifest filter (false: as shipped).
	 */
	public static function from_dir( string $dir, bool $filtered = true ): ?Skin {
		$dir  = untrailingslashit( $dir );
		$file = $dir . '/skin.json';
		// Without its layout a skin is only a card in the gallery: the PRO build fetches the other files on import.
		if ( ! is_readable( $file ) || ( ! is_readable( $dir . '/layout.json' ) && ! License::is_premium_build() ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$data = json_decode( (string) file_get_contents( $file ), true );
		if ( ! is_array( $data ) || ! isset( $data['slug'], $data['name'] ) || 1 !== preg_match( '/^[a-z0-9-]{1,40}$/', (string) $data['slug'] ) ) {
			return null;
		}
		$skin           = new self();
		$skin->slug     = (string) $data['slug'];
		$skin->dir      = $dir;
		$skin->filtered = $filtered;
		if ( $filtered ) {
			/**
			 * Manifest (skin.json) of a skin, e.g. changed by a skin authoring tool (HexaStudio).
			 *
			 * @param array<string,mixed> $data Manifest.
			 * @param string              $slug Skin slug.
			 */
			$f    = apply_filters( 'hexathemes_skin_manifest', $data, $skin->slug );
			$data = is_array( $f ) && ( $f['slug'] ?? '' ) === $skin->slug ? $f : $data;
		}
		$skin->manifest = $data;
		return $skin;
	}

	/** All files are here. False: only skin.json and the thumbnail, see Registry::ready(). */
	public function complete(): bool {
		return is_readable( $this->dir . '/layout.json' );
	}

	/** A file the manifest names is here, or comes with the rest of the skin. */
	public function has_file( string $file ): bool {
		return is_readable( $this->dir . '/' . $file ) || ! $this->complete();
	}

	/** Translate a manifest string with the skin's own "translations" map (keyed by locale, e.g. pl_PL, or language, e.g. pl). */
	public function t( string $text ): string {
		$map    = (array) ( $this->manifest['translations'] ?? array() );
		$locale = determine_locale();
		foreach ( array( $locale, substr( $locale, 0, 2 ) ) as $key ) {
			if ( isset( $map[ $key ][ $text ] ) && is_string( $map[ $key ][ $text ] ) ) {
				return $map[ $key ][ $text ];
			}
		}
		return $text;
	}

	/** The same skin with its sample texts in the given language (the language of the site, not of the person in wp-admin). */
	public function in( string $locale ): Skin {
		$skin       = clone $this;
		$skin->lang = $locale;
		return $skin;
	}

	/**
	 * Sample texts of the skin in its content language: content/<locale>.json, English text => translation,
	 * plus the "translations" map of skin.json (page titles, menu, photos, sample products).
	 *
	 * @return array<string,string>
	 */
	private function content_map(): array {
		static $cache = array();
		if ( 1 !== preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?/', $this->lang, $m ) ) {
			return array();
		}
		$key = $this->dir . '|' . $m[0];
		if ( ! isset( $cache[ $key ] ) ) {
			$file = $this->dir . '/content/' . $m[0] . '.json';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			$data          = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
			$cache[ $key ] = ( is_array( $data ) ? $data : array() ) + (array) ( $this->manifest['translations'][ $m[0] ] ?? array() );
		}
		return $cache[ $key ];
	}

	/** Text that lands on the site (menu, page titles, sample products, photos): in the content language, English when none is chosen. */
	public function content( string $text ): string {
		if ( '' === $this->lang ) {
			return $text; // never the language of the person in wp-admin.
		}
		$v = $this->content_map()[ $text ] ?? $text;
		return is_string( $v ) ? $v : $text;
	}

	/**
	 * A packaged layout with its texts in the content language.
	 *
	 * @param mixed $v Layout, node or value.
	 * @return mixed
	 */
	private function translated( $v ) {
		if ( is_array( $v ) ) {
			return array_map( array( $this, 'translated' ), $v );
		}
		return is_string( $v ) && '' !== $this->lang ? $this->content( $v ) : $v;
	}

	public function name(): string {
		return $this->t( (string) $this->manifest['name'] );
	}

	public function description(): string {
		return $this->t( (string) ( $this->manifest['description'] ?? '' ) );
	}

	public function version(): string {
		return (string) ( $this->manifest['version'] ?? '1.0.0' );
	}

	/** URL of the skin's thumbnail (thumbnail.webp / .jpg / .png in the skin folder), or an empty string. */
	public function thumbnail_url(): string {
		foreach ( array( 'webp', 'jpg', 'png' ) as $ext ) {
			$file = $this->dir . '/thumbnail.' . $ext;
			if ( ! is_readable( $file ) ) {
				continue;
			}
			$file  = wp_normalize_path( $file );
			$bases = array(
				wp_normalize_path( HEXATHEMES_DIR ) => HEXATHEMES_URL,
				trailingslashit( wp_normalize_path( WP_CONTENT_DIR ) ) => trailingslashit( content_url() ),
			);
			foreach ( $bases as $base => $url ) {
				if ( 0 === strpos( $file, $base ) ) {
					// ?ver= changes with the file, so browsers and page caches pick up a new thumbnail after an update.
					return $url . str_replace( '%2F', '/', rawurlencode( substr( $file, strlen( $base ) ) ) ) . '?ver=' . ( (int) @filemtime( $file ) ?: HEXATHEMES_VERSION );
				}
			}
		}
		return '';
	}

	/** Default value of a colour field (used for the placeholder when a skin has no thumbnail). */
	public function colour( string $key, string $fallback ): string {
		$v = $this->defaults()[ $key ] ?? '';
		return 1 === preg_match( '/^#[0-9a-f]{6}$/i', $v ) ? $v : $fallback;
	}

	/** 'pro' for skins that need an active HexaThemes PRO licence. */
	public function tier(): string {
		return 'pro' === ( $this->manifest['tier'] ?? '' ) ? 'pro' : 'free';
	}

	public function template(): string {
		return 'wide' === ( $this->manifest['template'] ?? '' ) ? 'wide' : 'canvas';
	}

	/** @return array<int,array<string,string>> id => label list */
	public function groups(): array {
		$out = array();
		foreach ( (array) ( $this->manifest['groups'] ?? array() ) as $g ) {
			if ( is_array( $g ) && isset( $g['id'], $g['label'] ) ) {
				$out[] = array( 'id' => (string) $g['id'], 'label' => $this->t( (string) $g['label'] ) );
			}
		}
		return $out ? $out : array( array( 'id' => 'general', 'label' => 'General' ) );
	}

	/** @return array<string,array<string,mixed>> key => normalized field ("options" is value => label for select fields) */
	public function fields(): array {
		$groups = array_column( $this->groups(), 'id' );
		$out    = array();
		foreach ( (array) ( $this->manifest['fields'] ?? array() ) as $f ) {
			if ( ! is_array( $f ) || ! isset( $f['key'], $f['type'] ) || 1 !== preg_match( '/^[a-z0-9_]{1,32}$/', (string) $f['key'] ) || ! in_array( $f['type'], self::FIELD_TYPES, true ) ) {
				continue;
			}
			$out[ (string) $f['key'] ] = array(
				'key'     => (string) $f['key'],
				'type'    => (string) $f['type'],
				'group'   => in_array( $f['group'] ?? '', $groups, true ) ? (string) $f['group'] : $groups[0],
				'label'   => $this->t( (string) ( $f['label'] ?? $f['key'] ) ),
				'help'    => $this->t( (string) ( $f['help'] ?? '' ) ),
				'default' => '' !== $this->lang && in_array( $f['type'], array( 'text', 'textarea' ), true ) && ! in_array( $f['key'], array( 'short_name', 'company_name' ), true ) ? $this->content( (string) ( $f['default'] ?? '' ) ) : (string) ( $f['default'] ?? '' ),
				'options' => 'select' === $f['type'] ? $this->options( $f ) : array(),
				'min'     => (int) ( $f['min'] ?? 0 ),
				'max'     => (int) ( $f['max'] ?? 9999 ),
				'unit'    => (string) preg_replace( '/[^a-z%]/', '', (string) ( $f['unit'] ?? '' ) ),
			);
			if ( 'select' === $f['type'] && ( ! $out[ $f['key'] ]['options'] || ! isset( $out[ $f['key'] ]['options'][ $out[ $f['key'] ]['default'] ] ) ) ) {
				$out[ $f['key'] ]['default'] = (string) array_key_first( $out[ $f['key'] ]['options'] ?: array( '' => '' ) );
			}
		}
		return $out;
	}

	/**
	 * Choices of a "select" field: value => translated label.
	 *
	 * @param array<string,mixed> $f Raw field.
	 * @return array<string,string>
	 */
	private function options( array $f ): array {
		$out = array();
		foreach ( (array) ( $f['options'] ?? array() ) as $o ) {
			if ( is_array( $o ) && isset( $o['value'] ) && 1 === preg_match( '/^[a-z0-9_-]{1,32}$/', (string) $o['value'] ) ) {
				$out[ (string) $o['value'] ] = $this->t( (string) ( $o['label'] ?? $o['value'] ) );
			}
		}
		return $out;
	}

	/**
	 * Font pair the skin was designed with: font ids from fonts/fonts.json, or an empty array.
	 *
	 * @return array{heading?:string,body?:string}
	 */
	public function fonts(): array {
		$out = array();
		foreach ( array( 'heading', 'body' ) as $role ) {
			$id = (string) ( $this->manifest['fonts'][ $role ] ?? '' );
			if ( '' !== $id && Fonts::exists( $id ) ) {
				$out[ $role ] = $id;
			}
		}
		return $out;
	}

	/**
	 * Type scale of the skin ("type" in skin.json): font sizes and heading style, as CSS values.
	 *
	 * @return array<string,string>
	 */
	public function type(): array {
		$out = array();
		foreach ( (array) ( $this->manifest['type'] ?? array() ) as $k => $v ) {
			if ( in_array( $k, Fonts::TYPE_KEYS, true ) && is_scalar( $v ) && 1 === preg_match( '/^[a-z0-9.,+\-\s()%#]{1,80}$/i', (string) $v ) ) {
				$out[ $k ] = (string) $v;
			}
		}
		return $out;
	}

	/** @return array<string,string> */
	public function defaults(): array {
		return array_map( static fn( $f ) => $f['default'], $this->fields() );
	}

	/**
	 * Required / recommended plugins.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function requirements(): array {
		$out = array();
		foreach ( (array) ( $this->manifest['requires'] ?? array() ) as $r ) {
			if ( ! is_array( $r ) || empty( $r['name'] ) || empty( $r['file'] ) || 1 !== preg_match( '#^[a-z0-9_.-]+/[a-z0-9_.-]+\.php$#i', (string) $r['file'] ) ) {
				continue;
			}
			if ( is_string( $r['unless'] ?? null ) && Bridge::has_widget( $r['unless'] ) ) {
				continue; // e.g. Contact Form 7 while HexaAddOns provides the form.
			}
			$slug  = isset( $r['slug'] ) && 1 === preg_match( '/^[a-z0-9-]{1,60}$/', (string) $r['slug'] ) ? (string) $r['slug'] : '';
			$out[] = array(
				'name'     => (string) $r['name'],
				'slug'     => $slug,
				'file'     => (string) $r['file'],
				'reason'   => $this->t( (string) ( $r['reason'] ?? '' ) ),
				'required' => isset( $r['level'] ) ? 'required' === $r['level'] : ( ! isset( $r['required'] ) || (bool) $r['required'] ),
				'level'    => in_array( $r['level'] ?? '', array( 'required', 'recommended', 'optional' ), true ) ? (string) $r['level'] : ( ! isset( $r['required'] ) || $r['required'] ? 'required' : 'recommended' ),
			);
		}
		return $out;
	}

	/** @return string[] HexaAddOns modules the skin uses (skin.json "addons"). */
	public function addons(): array {
		return array_values( array_filter( (array) ( $this->manifest['addons'] ?? array() ), static fn( $s ) => is_string( $s ) && 1 === preg_match( '/^[a-z]{2,20}$/', $s ) ) );
	}

	/** @return array<string,array<string,mixed>> Site-wide settings of HexaAddOns modules (skin.json "extras"), see Addons. */
	public function extras(): array {
		return array_filter( (array) ( $this->manifest['extras'] ?? array() ), static fn( $v, $k ) => is_array( $v ) && 1 === preg_match( '/^[a-z]{2,20}$/', (string) $k ), ARRAY_FILTER_USE_BOTH );
	}

	/** @return array<string,mixed>|null */
	public function layout(): ?array {
		// The site's own saved version of the skin (saved in the private HexaStudio tool) wins over the packaged one.
		$data = self::own_layout( $this->slug );
		if ( null === $data && $this->complete() ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- file from the plugin package.
			$data = json_decode( (string) file_get_contents( $this->dir . '/layout.json' ), true );
			$data = is_array( $data ) ? $this->translated( $data ) : $data;
		}
		if ( is_array( $data ) && $this->filtered ) {
			/**
			 * Layout (layout.json) of a skin, e.g. sections reordered by a skin authoring tool (HexaStudio).
			 *
			 * @param array<string,mixed> $data Layout.
			 * @param string              $slug Skin slug.
			 */
			$f    = apply_filters( 'hexathemes_skin_layout', $data, $this->slug );
			$data = is_array( $f ) && isset( $f['root'] ) ? $f : $data;
		}
		return is_array( $data ) ? $data : null;
	}

	/** "onepage": one page with sections and a menu linking to them. "shop": a WooCommerce shop (home page, header, footer, shop templates). */
	public function page_type(): string {
		$kind = (string) ( $this->manifest['kind'] ?? '' );
		return in_array( $kind, array( 'shop', 'site' ), true ) ? $kind : 'onepage';
	}

	/**
	 * Extra layouts a skin brings besides its page (skin.json "parts"): the site's header and footer
	 * (HexaAddOns > Header & footer) and the product and shop page templates (HexaAddOns > Shop templates).
	 *
	 * @return array<int,array{type:string,terms:string[],file:string,name:string,sticky:string}>
	 */
	public function parts(): array {
		$out = array();
		foreach ( (array) ( $this->manifest['parts'] ?? array() ) as $p ) {
			if ( ! is_array( $p ) || ! in_array( $p['type'] ?? '', Parts::TYPES, true ) || 1 !== preg_match( '#^parts/[a-z0-9-]{1,40}\.json$#', (string) ( $p['file'] ?? '' ) ) || ! $this->has_file( (string) $p['file'] ) ) {
				continue;
			}
			$out[ (string) $p['type'] ] = array(
				'type'   => (string) $p['type'],
				'terms'  => array_values( array_filter( (array) ( $p['terms'] ?? array() ), 'is_string' ) ),
				'file'   => (string) $p['file'],
				'name'   => $this->t( (string) ( $p['name'] ?? $p['type'] ) ),
				'sticky' => in_array( $p['sticky'] ?? '', array( 'sticky', 'shrink' ), true ) ? (string) $p['sticky'] : 'no',
			);
		}
		return array_values( $out );
	}

	/**
	 * The other pages of a multi-page ("site") skin: skin.json "pages", each {slug, title, file: pages/<name>.json}.
	 *
	 * @return array<int,array{slug:string,title:string,file:string}>
	 */
	public function pages(): array {
		$out = array();
		foreach ( (array) ( $this->manifest['pages'] ?? array() ) as $p ) {
			if ( ! is_array( $p ) || 1 !== preg_match( '#^[a-z0-9-]{1,40}$#', (string) ( $p['slug'] ?? '' ) ) || 1 !== preg_match( '#^pages/[a-z0-9-]{1,40}\.json$#', (string) ( $p['file'] ?? '' ) ) || ! $this->has_file( (string) $p['file'] ) ) {
				continue;
			}
			$out[ (string) $p['slug'] ] = array(
				'slug'  => (string) $p['slug'],
				'title' => $this->content( (string) ( $p['title'] ?? $p['slug'] ) ),
				'file'  => (string) $p['file'],
			);
		}
		return array_values( $out );
	}

	/** @return array<string,mixed>|null Layout of one part file (same tokens as layout.json). */
	public function part_layout( string $file ): ?array {
		if ( 1 !== preg_match( '#^(parts|pages)/[a-z0-9-]{1,40}\.json$#', $file ) || ! is_readable( $this->dir . '/' . $file ) ) {
			return null;
		}
		// The site's own saved version of this part or page (saved in the private HexaStudio tool) wins over the packaged one.
		$own = self::own_layout( $this->slug, $file );
		if ( null !== $own ) {
			return $own;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$data = json_decode( (string) file_get_contents( $this->dir . '/' . $file ), true );
		return is_array( $data ) && isset( $data['root'] ) && is_array( $data['root'] ) ? $this->translated( $data ) : null;
	}

	/**
	 * Sample posts and events (skin.json "demo": post_categories, posts, events), see Entries.
	 *
	 * @return array{categories:array<int,mixed>,posts:array<int,mixed>,events:array<int,mixed>}
	 */
	public function entries(): array {
		$d = (array) ( $this->manifest['demo'] ?? array() );
		return array(
			'categories' => array_values( (array) ( $d['post_categories'] ?? array() ) ),
			'posts'      => array_values( (array) ( $d['posts'] ?? array() ) ),
			'events'     => array_values( (array) ( $d['events'] ?? array() ) ),
		);
	}

	/**
	 * Sample shop content (skin.json "demo"): product categories and products with the skin's photos.
	 *
	 * @return array{categories:array<int,array<string,mixed>>,products:array<int,array<string,mixed>>}
	 */
	public function demo(): array {
		$d = $this->manifest['demo'] ?? null;
		return is_array( $d ) && ! empty( $d['products'] ) ? array(
			'categories' => array_values( (array) ( $d['categories'] ?? array() ) ),
			'products'   => array_values( (array) $d['products'] ),
		) : array( 'categories' => array(), 'products' => array() );
	}

	/** Option holding the site's own saved versions of skin layouts, not autoloaded: "<slug>" (the page) or "<slug>/<parts|pages>/<name>.json" => layout. */
	public const OWN_LAYOUTS = 'hexathemes_layouts';

	/** @return array<string,array<string,mixed>> */
	private static function own_layouts(): array {
		$all = get_option( self::OWN_LAYOUTS, array() );
		return is_array( $all ) ? $all : array();
	}

	/** Key of a saved layout: the skin's page ($file empty) or one of its part or page files; empty for a wrong file name. */
	private static function own_key( string $slug, string $file ): string {
		if ( '' === $file ) {
			return sanitize_key( $slug );
		}
		return 1 === preg_match( '#^(parts|pages)/[a-z0-9-]{1,40}\.json$#', $file ) ? sanitize_key( $slug ) . '/' . $file : '';
	}

	/**
	 * The site's own saved version of a skin's layout, or null when the site uses the one from the plugin.
	 *
	 * @param string $file Empty for the skin's page, or a part or page file of the skin (parts/header.json, pages/about.json).
	 * @return array<string,mixed>|null
	 */
	public static function own_layout( string $slug, string $file = '' ): ?array {
		$key    = self::own_key( $slug, $file );
		$layout = '' !== $key ? ( self::own_layouts()[ $key ] ?? null ) : null;
		return is_array( $layout ) && isset( $layout['root'] ) && is_array( $layout['root'] ) ? $layout : null;
	}

	/** @param array<string,mixed> $layout */
	public static function save_own_layout( string $slug, array $layout, string $file = '' ): bool {
		$key = self::own_key( $slug, $file );
		if ( '' === $key ) {
			return false;
		}
		$all         = self::own_layouts();
		$all[ $key ] = $layout;
		return update_option( self::OWN_LAYOUTS, $all, false ) || self::own_layout( $slug, $file ) === $layout;
	}

	public static function delete_own_layout( string $slug, string $file = '' ): void {
		$all = self::own_layouts();
		unset( $all[ self::own_key( $slug, $file ) ] );
		if ( $all ) {
			update_option( self::OWN_LAYOUTS, $all, false );
		} else {
			delete_option( self::OWN_LAYOUTS );
		}
	}

	/** @return string[] Part and page files of a skin with a saved version on this site. */
	public static function own_files( string $slug ): array {
		$prefix = sanitize_key( $slug ) . '/';
		$out    = array();
		foreach ( array_keys( self::own_layouts() ) as $key ) {
			if ( 0 === strpos( (string) $key, $prefix ) ) {
				$out[] = substr( (string) $key, strlen( $prefix ) );
			}
		}
		return $out;
	}

	public function has_own_layout(): bool {
		return null !== self::own_layout( $this->slug );
	}

	/**
	 * Clean user input against the field definitions; missing values fall back to the defaults.
	 *
	 * @param array<string,mixed> $input Raw values (unslashed).
	 * @return array<string,string>
	 */
	public function sanitize_values( array $input ): array {
		$out = $this->defaults();
		foreach ( $this->fields() as $key => $f ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$v = is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
			switch ( $f['type'] ) {
				case 'email':
					$v = sanitize_email( $v );
					break;
				case 'url':
					$v = esc_url_raw( $v );
					break;
				case 'color':
					$v = 1 === preg_match( '/^#[0-9a-fA-F]{6}$/', trim( $v ) ) ? strtolower( trim( $v ) ) : $f['default'];
					break;
				case 'image':
					$id = absint( $v );
					$v  = ( $id && 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) ) ? (string) $id : '';
					break;
				case 'gallery':
					$ids = array();
					foreach ( explode( ',', $v ) as $part ) {
						$id = absint( $part );
						if ( $id && ! in_array( $id, $ids, true ) && 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) ) {
							$ids[] = $id;
						}
					}
					$v = implode( ',', array_slice( $ids, 0, 30 ) );
					break;
				case 'select':
					$v = isset( $f['options'][ $v ] ) ? $v : $f['default'];
					break;
				case 'number':
					$v = is_numeric( trim( $v ) ) ? (string) max( $f['min'], min( $f['max'], (int) round( (float) $v ) ) ) : $f['default'];
					break;
				case 'textarea':
					$v = trim( sanitize_textarea_field( $v ) );
					break;
				default:
					$v = trim( sanitize_text_field( $v ) );
			}
			$out[ $key ] = $v;
		}
		return $out;
	}
}
