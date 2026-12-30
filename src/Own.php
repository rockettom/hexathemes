<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * A theme made from the site as it is: for a site built in HexaBuilder by hand, without a skin.
 *
 * The new theme takes over what the pages get from the theme in use (fonts, colours and styles, also those changed in the
 * site editor, the logo and the additional CSS), so the pages look the same and the old theme can be deleted.
 * Its settings are read from the pages every time the panel opens: every logo, colour, e-mail address and text shared by
 * several pages is one field. Saving replaces the old value by the new one in place, so nothing edited in the builder is lost.
 */
final class Own {

	/** Folder of the theme made from this site. */
	public const OPTION = 'hexathemes_own';

	private const MARK = 'own';

	public static function init(): void {
		add_action( 'admin_post_hexathemes_own', array( self::class, 'handle_create' ) );
		add_action( 'admin_post_hexathemes_own_save', array( self::class, 'handle_save' ) );
	}

	public static function active(): bool {
		return get_stylesheet() === (string) get_option( self::OPTION, '' );
	}

	/** The front page was built in HexaBuilder and not from a skin. */
	public static function possible(): bool {
		$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
		return $front && ! self::active() && ! Theme::page() && ! Shop::skin( $front ) && isset( self::pages()[ $front ] );
	}

	/** @return array<int,array<string,mixed>> Published pages built in HexaBuilder: post id => layout. */
	private static function pages(): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $post ) {
			$tree = Bridge::enabled( $post->ID ) ? Bridge::load( $post->ID ) : null;
			if ( $tree ) {
				$out[ $post->ID ] = $tree;
			}
		}
		return $out;
	}

	// ---------------------------------------------------------------- making the theme

	public static function handle_create(): void {
		if ( ! current_user_can( Screen::CAP ) || ! Theme::allowed() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_own' );
		$name = isset( $_POST['hexathemes_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['hexathemes_name'] ) ) ) : '';
		$name = '' !== $name ? $name : get_bloginfo( 'name', 'raw' );
		$dir  = 'hexa-site-' . ( sanitize_key( sanitize_title( $name ) ) ?: 'theme' );
		$made = self::possible() && Theme::write( $dir, self::MARK, self::files( $name, $dir ) );
		if ( ! $made ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . Screen::PAGE . '&hexathemes_msg=theme_failed' ) );
			exit;
		}
		// WordPress keeps these for each theme separately.
		$logo = get_theme_mod( 'custom_logo' );
		$css  = wp_get_custom_css();
		update_option( self::OPTION, $dir );
		switch_theme( $dir );
		if ( $logo ) {
			set_theme_mod( 'custom_logo', $logo );
		}
		if ( '' !== trim( $css ) ) {
			wp_update_custom_css_post( $css, array( 'stylesheet' => $dir ) );
		}
		wp_safe_redirect( add_query_arg( 'hexathemes_msg', 'own', Screen::settings_url() ) );
		exit;
	}

	/** @return array{text:array<string,string>,copy:array<string,string>} */
	private static function files( string $name, string $dir ): array {
		$copy = array();
		$data = \WP_Theme_JSON_Resolver::get_theme_data();
		$data->merge( \WP_Theme_JSON_Resolver::get_user_data() );
		$json = $data->get_data();
		// Fonts that live in the folder of the old theme move to the new one; uploaded fonts stay where they are.
		foreach ( (array) ( $json['settings']['typography']['fontFamilies'] ?? array() ) as $i => $family ) {
			foreach ( (array) ( $family['fontFace'] ?? array() ) as $j => $face ) {
				$src = array();
				foreach ( (array) ( $face['src'] ?? array() ) as $url ) {
					$file = self::font_file( (string) $url );
					if ( '' !== $file ) {
						$to          = 'assets/fonts/' . sanitize_file_name( basename( dirname( $file ) ) ) . '/' . sanitize_file_name( basename( $file ) );
						$copy[ $to ] = $file;
						$url         = 'file:./' . $to;
					}
					$src[] = $url;
				}
				$json['settings']['typography']['fontFamilies'][ $i ]['fontFace'][ $j ]['src'] = $src;
			}
		}
		unset( $json['customTemplates'], $json['patterns'], $json['title'], $json['styles']['blocks']['core/template-part'] );
		$json['templateParts'] = Theme::PARTS;
		// The small stylesheet of the old theme goes into theme.json: the new theme needs no PHP to load it.
		$sheet = '';
		foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $folder ) {
			$file = $folder . '/style.css';
			if ( wp_is_block_theme() && is_readable( $file ) && filesize( $file ) < 40000 ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
				$sheet .= trim( (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $file ) ) ) . "\n";
			}
		}
		$json['styles']['css'] = trim( $sheet . (string) ( $json['styles']['css'] ?? '' ) );
		if ( '' === $json['styles']['css'] ) {
			unset( $json['styles']['css'] );
		}
		$slugs  = array_column( (array) ( $json['settings']['color']['palette'] ?? array() ), 'slug' );
		$footer = in_array( 'contrast', $slugs, true ) && in_array( 'base', $slugs, true );
		$text   = Theme::templates( $footer );
		$text['theme.json'] = (string) wp_json_encode( array( '$schema' => 'https://schemas.wp.org/trunk/theme.json' ) + $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
		/* translators: %s: address of the site */
		$text['style.css'] = Theme::header( $name, sprintf( __( 'Theme of the site %s, made with HexaThemes.', 'hexathemes' ), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '1.0.0', $dir, self::MARK );
		$picture = self::picture();
		if ( '' !== $picture ) {
			$text = array( 'screenshot.png' => $picture ) + $text;
		}
		return array( 'text' => $text, 'copy' => $copy );
	}

	/** Picture for Appearance > Themes: the logo on the main colour of the site. Empty when PHP cannot draw it. */
	private static function picture(): string {
		$scan = self::scan( self::pages() );
		$id   = absint( $scan['logo'][0]['value'] ?? get_theme_mod( 'custom_logo' ) );
		$file = $id ? (string) get_attached_file( $id ) : '';
		if ( '' === $file || ! is_readable( $file ) || ! function_exists( 'imagecreatefromstring' ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- local file; a format GD does not know (SVG) only means no picture.
		$logo = @imagecreatefromstring( (string) file_get_contents( $file ) );
		$out  = imagecreatetruecolor( 1200, 900 );
		if ( ! $logo || ! $out ) {
			return '';
		}
		$rgb = array_map( 'hexdec', str_split( substr( (string) ( $scan['color'][0]['value'] ?? '#1d2327' ), 1 ), 2 ) );
		imagefill( $out, 0, 0, (int) imagecolorallocate( $out, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2] ) );
		$k = min( 800 / imagesx( $logo ), 500 / imagesy( $logo ) );
		$w = max( 1, (int) round( imagesx( $logo ) * $k ) );
		$h = max( 1, (int) round( imagesy( $logo ) * $k ) );
		imagecopyresampled( $out, $logo, intdiv( 1200 - $w, 2 ), intdiv( 900 - $h, 2 ), 0, 0, $w, $h, imagesx( $logo ), imagesy( $logo ) );
		ob_start();
		imagepng( $out );
		return (string) ob_get_clean();
	}

	/** Local file of a font that belongs to the active theme (or its parent), or an empty string. */
	private static function font_file( string $url ): string {
		foreach ( array( get_stylesheet_directory() => get_stylesheet_directory_uri(), get_template_directory() => get_template_directory_uri() ) as $dir => $base ) {
			$rel = str_starts_with( $url, 'file:./' ) ? substr( $url, 7 ) : ( str_starts_with( $url, $base . '/' ) ? substr( $url, strlen( $base ) + 1 ) : '' );
			$file = '' !== $rel ? realpath( $dir . '/' . $rel ) : false;
			if ( $file && str_starts_with( $file, (string) realpath( $dir ) . DIRECTORY_SEPARATOR ) && 1 === preg_match( '/\.(woff2?|ttf|otf)$/i', $file ) ) {
				return $file;
			}
		}
		return '';
	}

	// ---------------------------------------------------------------- settings read from the pages

	/**
	 * Everything that can be set, as it stands on the pages now.
	 *
	 * @param array<int,array<string,mixed>> $pages Pages.
	 * @return array{logo:array,color:array,email:array,text:array} kind => list of {value, pages, n, width?}
	 */
	private static function scan( array $pages ): array {
		$found = array( 'logo' => array(), 'color' => array(), 'email' => array(), 'text' => array() );
		foreach ( $pages as $id => $tree ) {
			$add = static function ( string $kind, string $value, array $more = array() ) use ( &$found, $id ): void {
				$found[ $kind ][ $value ]              = ( $found[ $kind ][ $value ] ?? $more ) + array( 'value' => $value, 'pages' => array(), 'n' => 0 );
				$found[ $kind ][ $value ]['pages'][ $id ] = $id;
				++$found[ $kind ][ $value ]['n'];
			};
			self::walk(
				(array) ( $tree['root'] ?? array() ),
				static function ( $v, string $key, string $widget, array $data ) use ( $add ) {
					if ( 'hxa/site-logo' === $widget && 'image' === $key && absint( $v ) ) {
						$add( 'logo', (string) absint( $v ), array( 'width' => (string) ( $data['width'] ?? '160' ) ) );
					}
					if ( ! is_string( $v ) ) {
						return $v;
					}
					foreach ( self::colours( $v ) as $hex ) {
						$add( 'color', $hex );
					}
					preg_match_all( self::EMAIL, $v, $m );
					foreach ( array_unique( $m[0] ) as $mail ) {
						$add( 'email', $mail );
					}
					if ( self::is_text( $v, $key, $widget ) ) {
						$add( 'text', $v );
					}
					return $v;
				}
			);
		}
		$many           = static fn( $a, $b ) => $b['n'] <=> $a['n'];
		$found['text']  = array_filter( $found['text'], static fn( $f ) => count( $f['pages'] ) > 1 );
		$found['color'] = array_filter( $found['color'], static fn( $f ) => $f['n'] > 2 );
		foreach ( $found as $kind => $list ) {
			uasort( $list, $many );
			$found[ $kind ] = array_slice( array_values( $list ), 0, 'color' === $kind ? 24 : 20 );
		}
		return $found;
	}

	private const EMAIL = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/';

	private const HEX = '/#([0-9a-f]{6})(?=(?:[0-9a-f]{2})?(?![0-9a-z]))/i';

	/** Texts of headings, paragraphs and buttons. */
	private static function is_text( string $v, string $key, string $widget ): bool {
		return in_array( $widget . '.' . $key, array( 'hxb/heading.text', 'hxb/text.content', 'hxb/button.text' ), true ) && '' !== trim( wp_strip_all_tags( $v ) );
	}

	/** @return string[] Colours in a setting (not in a text): "#rrggbb", "#rrggbbaa" or a gradient. White and black are left alone. */
	private static function colours( string $v ): array {
		if ( 1 !== preg_match( '/^#[0-9a-f]{6}([0-9a-f]{2})?$/i', $v ) && ! str_contains( $v, 'gradient(' ) ) {
			return array();
		}
		preg_match_all( self::HEX, $v, $m );
		return array_values( array_diff( array_map( static fn( $h ) => '#' . strtolower( $h ), $m[1] ), array( '#ffffff', '#000000' ) ) );
	}

	/**
	 * Run a function over every value of a layout.
	 *
	 * @param array<int|string,mixed>                                          $node Nodes, a node or a list of values.
	 * @param callable(mixed, string, string, array<string,mixed>):mixed $fn   Value, its key, widget, all values beside it => new value.
	 * @return array<int|string,mixed>
	 */
	private static function walk( array $node, callable $fn, string $widget = '' ): array {
		$widget = is_string( $node['widget'] ?? null ) ? $node['widget'] : $widget;
		$beside = $node;
		foreach ( $node as $key => $v ) {
			if ( in_array( $key, array( 'id', 'type', 'widget' ), true ) && isset( $beside['type'] ) ) {
				continue;
			}
			$node[ $key ] = is_array( $v ) ? self::walk( $v, $fn, 'children' === $key ? '' : $widget ) : $fn( $v, (string) $key, $widget, $beside );
		}
		return $node;
	}

	public static function handle_save(): void {
		if ( ! current_user_can( Screen::CAP ) || ! current_user_can( 'edit_others_pages' ) || ! current_user_can( 'publish_pages' ) || ! self::active() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_own_save' );
		$pages = self::pages();
		$now   = self::scan( $pages );
		$post  = isset( $_POST['hexathemes_own'] ) && is_array( $_POST['hexathemes_own'] ) ? wp_unslash( $_POST['hexathemes_own'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field below.
		$set   = array( 'logo' => array(), 'width' => array(), 'color' => array(), 'email' => array(), 'text' => array() );
		$msg   = 'own_saved';
		foreach ( $now as $kind => $list ) {
			foreach ( $list as $f ) {
				$old = (string) $f['value'];
				$raw = $post[ $kind ][ md5( $old ) ] ?? null; // found by the old value: a page changed meanwhile cannot get a wrong one.
				$raw = is_string( $raw ) ? trim( str_replace( "\r\n", "\n", $raw ) ) : '';
				if ( $raw === trim( str_replace( "\r\n", "\n", $old ) ) ) {
					$raw = ''; // not changed: do not clean what the builder has accepted already.
				}
				$new = match ( $kind ) {
					'logo'  => absint( $raw ) && wp_attachment_is_image( absint( $raw ) ) ? (string) absint( $raw ) : '',
					'color' => strtolower( (string) sanitize_hex_color( $raw ) ),
					'email' => sanitize_email( $raw ),
					default => wp_kses_post( $raw ),
				};
				if ( '' !== $new && $new !== $old ) {
					$set[ $kind ][ $old ] = $new;
				}
				if ( 'logo' === $kind ) {
					$w = $post['width'][ md5( $old ) ] ?? null;
					$w = is_string( $w ) ? max( 16, min( 800, absint( $w ) ) ) : 0;
					if ( $w > 16 && (string) $w !== $f['width'] ) {
						$set['width'][ $old ] = (string) $w;
					}
				}
			}
		}
		// Two colours made the same could never be told apart again.
		$after = array_map( static fn( $f ) => $set['color'][ $f['value'] ] ?? $f['value'], $now['color'] );
		if ( count( array_unique( $after ) ) < count( $after ) ) {
			$msg = 'own_same';
		} elseif ( array_filter( $set ) ) {
			foreach ( $pages as $id => $tree ) {
				$new = $tree;
				$new['root'] = self::walk( (array) ( $tree['root'] ?? array() ), static fn( $v, $key, $widget, $data ) => self::replace( $v, $key, $widget, $data, $set ) );
				if ( $new['root'] === $tree['root'] ) {
					continue;
				}
				wp_save_post_revision( $id );
				if ( ! Bridge::save( $id, $new, Bridge::template( $id ) ) ) {
					$msg = 'locked';
				}
			}
		}
		if ( App_Menu::shared() ) {
			\HexaBuilder\Admin\Site_Screen::save_posted();
		}
		wp_safe_redirect( add_query_arg( 'hexathemes_msg', $msg, Screen::settings_url() ) );
		exit;
	}

	/**
	 * @param mixed                              $v    Value.
	 * @param array<string,mixed>                $data Values beside it.
	 * @param array<string,array<string,string>> $set  kind => old value => new value.
	 * @return mixed
	 */
	private static function replace( $v, string $key, string $widget, array $data, array $set ) {
		if ( 'hxa/site-logo' === $widget ) {
			if ( 'image' === $key && isset( $set['logo'][ (string) absint( $v ) ] ) ) {
				return $set['logo'][ (string) absint( $v ) ];
			}
			if ( 'width' === $key && isset( $set['width'][ (string) absint( $data['image'] ?? 0 ) ] ) ) {
				return $set['width'][ (string) absint( $data['image'] ?? 0 ) ];
			}
		}
		if ( ! is_string( $v ) ) {
			return $v;
		}
		if ( isset( $set['text'][ $v ] ) && self::is_text( $v, $key, $widget ) ) {
			$v = $set['text'][ $v ];
		}
		if ( $set['color'] && self::colours( $v ) ) {
			// All at once, so that swapping two colours works.
			$v = (string) preg_replace_callback( self::HEX, static fn( $m ) => $set['color'][ strtolower( $m[0] ) ] ?? $m[0], $v );
		}
		if ( $set['email'] ) {
			$v = (string) preg_replace_callback( self::EMAIL, static fn( $m ) => $set['email'][ $m[0] ] ?? $m[0], $v );
		}
		return $v;
	}

	// ---------------------------------------------------------------- views

	/** Offer on the Skins screen. */
	public static function render_offer(): void {
		if ( ! self::possible() || ! Theme::allowed() ) {
			return;
		}
		echo '<div class="hxt-card"><h2>' . esc_html__( 'Make a theme from this site', 'hexathemes' ) . '</h2>';
		echo '<p>' . esc_html__( 'Your front page was built in HexaBuilder without a skin. HexaThemes can make a theme of its own from this site: the pages stay as they are, and the logo, colours, contact details and shared texts get their settings here.', 'hexathemes' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_own">';
		wp_nonce_field( 'hexathemes_own' );
		echo '<p><label>' . esc_html__( 'Name of the theme', 'hexathemes' ) . ' <input type="text" name="hexathemes_name" maxlength="60" value="' . esc_attr( get_bloginfo( 'name', 'raw' ) ) . '"></label> ';
		echo '<button class="button button-primary" type="submit">' . esc_html__( 'Make the theme and use it', 'hexathemes' ) . '</button></p></form></div>';
	}

	public static function render_panel(): void {
		$list = self::scan( self::pages() );
		echo '<h2>' . esc_html( wp_get_theme()->get( 'Name' ) ) . '</h2><div class="hxt-actions">';
		echo '<a class="button" href="' . esc_url( Bridge::editor_url( absint( get_option( 'page_on_front' ) ) ) ) . '">' . esc_html__( 'Edit the front page in the builder', 'hexathemes' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'site-editor.php?p=%2Fstyles' ) ) . '">' . esc_html__( 'Fonts and styles', 'hexathemes' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View the site', 'hexathemes' ) . '</a></div>';
		echo '<p class="description">' . esc_html__( 'These values are read from your pages. A change here replaces the value on every page listed next to it.', 'hexathemes' ) . '</p>';
		$tabs = array(
			'brand'   => array( __( 'Logo and colours', 'hexathemes' ), array( 'logo', 'color' ) ),
			'contact' => array( __( 'Texts and contact', 'hexathemes' ), array( 'email', 'text' ) ),
		);
		echo '<nav class="hxt-tabs" hidden aria-label="' . esc_attr__( 'Theme settings', 'hexathemes' ) . '">';
		foreach ( $tabs as $tab => $def ) {
			echo '<button type="button" data-tab="' . esc_attr( $tab ) . '">' . esc_html( $def[0] ) . '</button>';
		}
		echo '</nav>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="hxt-form"><input type="hidden" name="action" value="hexathemes_own_save">';
		wp_nonce_field( 'hexathemes_own_save' );
		$heads = array(
			'logo'  => __( 'Logo', 'hexathemes' ),
			'color' => __( 'Colours', 'hexathemes' ),
			'email' => __( 'E-mail addresses on the pages', 'hexathemes' ),
			'text'  => __( 'Texts shared by several pages', 'hexathemes' ),
		);
		foreach ( $tabs as $tab => $def ) {
			echo '<section data-panel="' . esc_attr( $tab ) . '"><h3>' . esc_html( $def[0] ) . '</h3>';
			if ( App_Menu::shared() && 'contact' === $tab ) {
				echo '<table class="form-table" role="presentation">';
				\HexaBuilder\Admin\Site_Screen::rows( 'contact' );
				echo '</table>';
			}
			foreach ( $def[1] as $kind ) {
				if ( ! $list[ $kind ] ) {
					continue;
				}
				echo '<h4>' . esc_html( $heads[ $kind ] ) . '</h4><table class="form-table" role="presentation">';
				foreach ( $list[ $kind ] as $i => $f ) {
					self::field( $kind, $f, $i + 1 );
				}
				echo '</table>';
			}
			if ( App_Menu::shared() && 'brand' === $tab ) {
				echo '<h4>' . esc_html__( 'New elements, documents and modules', 'hexathemes' ) . '</h4><table class="form-table" role="presentation">';
				\HexaBuilder\Admin\Site_Screen::rows( 'brand' );
				echo '</table>';
			}
			echo '</section>';
		}
		submit_button( __( 'Save and update the pages', 'hexathemes' ) );
		echo '</form>';
	}

	/** @param array<string,mixed> $f Field. */
	private static function field( string $kind, array $f, int $no ): void {
		$value = (string) $f['value'];
		$key   = md5( $value );
		$name  = 'hexathemes_own[' . $kind . '][' . $key . ']';
		$id    = 'hxt-own-' . $kind . '-' . $key;
		$where = implode( ', ', array_map( static fn( $p ) => wp_strip_all_tags( get_the_title( $p ) ), array_slice( $f['pages'], 0, 5 ) ) );
		if ( count( $f['pages'] ) > 5 ) {
			/* translators: %d: number of further pages */
			$where .= ' ' . sprintf( __( 'and %d more', 'hexathemes' ), count( $f['pages'] ) - 5 );
		}
		$labels = array(
			/* translators: %d: number */
			'logo'  => __( 'Logo %d', 'hexathemes' ),
			/* translators: %d: number */
			'color' => __( 'Colour %d', 'hexathemes' ),
			/* translators: %d: number */
			'email' => __( 'E-mail address %d', 'hexathemes' ),
			/* translators: %d: number */
			'text'  => __( 'Text %d', 'hexathemes' ),
		);
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( sprintf( $labels[ $kind ], $no ) ) . '</label></th><td>';
		if ( 'logo' === $kind ) {
			$img = (string) wp_get_attachment_image_url( absint( $value ), 'medium' );
			echo '<div class="hxt-media"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
			echo '<img class="hxt-media__preview" alt="" src="' . esc_url( $img ) . '" style="max-width:160px;height:auto;background:#1d2327;padding:8px">';
			echo ' <button type="button" class="button hxt-media__pick">' . esc_html__( 'Choose image', 'hexathemes' ) . '</button></div>';
			echo '<p><label>' . esc_html__( 'Width', 'hexathemes' ) . ' <input type="number" min="17" max="800" name="hexathemes_own[width][' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $f['width'] ) . '" class="small-text"> px</label></p>';
		} elseif ( 'color' === $kind ) {
			echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> <code>' . esc_html( $value ) . '</code>';
		} elseif ( 'email' === $kind ) {
			echo '<input type="email" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		} else {
			echo '<textarea class="large-text" rows="' . ( strlen( $value ) > 90 ? 3 : 1 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		}
		echo '<p class="description">' . esc_html( $where ) . '</p></td></tr>';
	}
}
