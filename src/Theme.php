<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * A skin as a real WordPress theme (Appearance > Themes).
 *
 * The skin page is still made and rendered by HexaBuilder. This class writes a small stand-alone block theme for it into
 * the themes folder (style.css, theme.json with the skin's fonts and colours, templates for posts, lists and the 404 page,
 * the thumbnail) and activates it, so the site needs no other theme. Everything comes from the plugin package: nothing is
 * downloaded and the theme holds no PHP. The colours and fonts chosen in the skin settings are laid over theme.json while
 * the theme is active, so the files are never rewritten by the settings.
 */
final class Theme {

	/** Theme folder => skin page it was made for. */
	public const OPTION = 'hexathemes_themes';

	private const PREFIX = 'hexa-';

	/** Line of style.css that marks our themes. */
	private const MARK = 'HexaThemes skin: ';

	/** The "templateParts" of theme.json. */
	public const PARTS = array(
		array( 'name' => 'header', 'title' => 'Header', 'area' => 'header' ),
		array( 'name' => 'footer', 'title' => 'Footer', 'area' => 'footer' ),
	);

	public static function init(): void {
		add_filter( 'wp_theme_json_data_theme', array( self::class, 'json' ) );
		add_action( 'after_switch_theme', array( self::class, 'on_switch' ) );
	}

	/** Skin page of the active theme, or 0 when the active theme is not one of ours. */
	public static function page(): int {
		$all = get_option( self::OPTION, array() );
		$id  = absint( is_array( $all ) ? ( $all[ get_stylesheet() ] ?? 0 ) : 0 );
		return $id && ! in_array( get_post_status( $id ), array( false, 'trash' ), true ) && Shop::skin( $id ) ? $id : 0;
	}

	public static function allowed(): bool {
		return current_user_can( 'switch_themes' ) && current_user_can( 'install_themes' ) && wp_is_file_mod_allowed( 'hexathemes_theme' );
	}

	/** Write the theme of a skin page. @return string Its folder name, or an empty string when the files could not be written. */
	public static function install( int $page_id ): string {
		$skin = Shop::skin( $page_id );
		if ( ! $skin || ! self::allowed() ) {
			return '';
		}
		$name = self::PREFIX . $skin->slug;
		if ( ! self::write( $name, $skin->slug, self::files( $skin ) ) ) {
			return '';
		}
		$all          = get_option( self::OPTION, array() );
		$all          = is_array( $all ) ? $all : array();
		$all[ $name ] = $page_id;
		update_option( self::OPTION, $all );
		return $name;
	}

	/**
	 * Write a theme folder.
	 *
	 * @param string $name  Folder name.
	 * @param string $mark  Mark in style.css (see header()) that tells our folders from others.
	 * @param array{text:array<string,string>,copy:array<string,string>} $files Path in the theme => contents, or file to copy.
	 */
	public static function write( string $name, string $mark, array $files ): bool {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		global $wp_filesystem;
		// Only when WordPress can write files itself: a form asking for FTP details has no place in this flow.
		if ( 'direct' !== get_filesystem_method( array(), get_theme_root() ) || ! WP_Filesystem() ) {
			return false;
		}
		$dir = trailingslashit( get_theme_root() ) . $name;
		// Never touch a folder that somebody else made.
		if ( $wp_filesystem->exists( $dir ) && ! str_contains( (string) $wp_filesystem->get_contents( $dir . '/style.css' ), self::MARK . $mark . "\n" ) ) {
			return false;
		}
		foreach ( self::folders( $dir, array_keys( $files['text'] + $files['copy'] ) ) as $folder ) {
			if ( ! $wp_filesystem->is_dir( $folder ) && ! $wp_filesystem->mkdir( $folder, FS_CHMOD_DIR ) ) {
				return false;
			}
		}
		foreach ( $files['copy'] as $to => $from ) {
			if ( ! $wp_filesystem->copy( $from, $dir . '/' . $to, true, FS_CHMOD_FILE ) ) {
				return false;
			}
		}
		foreach ( $files['text'] as $to => $text ) { // style.css is the last one: without it WordPress does not see a half-written theme.
			if ( ! $wp_filesystem->put_contents( $dir . '/' . $to, $text, FS_CHMOD_FILE ) ) {
				return false;
			}
		}
		wp_clean_themes_cache();
		return wp_get_theme( $name )->exists() && ! wp_get_theme( $name )->errors();
	}

	/** The style.css of a theme: only the header WordPress reads. */
	public static function header( string $name, string $description, string $version, string $domain, string $mark ): string {
		$line = static fn( string $s ): string => trim( (string) preg_replace( '/\s+/', ' ', str_replace( '*/', '', $s ) ) );
		// "Update URI: false": WordPress.org must never offer another theme of this name as an update.
		return "/*\nTheme Name: " . $line( $name ) . "\nAuthor: HexaThemes\nDescription: " . $line( $description ) . "\nVersion: " . $line( $version )
			. "\nRequires at least: 7.0\nRequires PHP: 8.3\nUpdate URI: false\nLicense: GPL-2.0-or-later\nLicense URI: https://www.gnu.org/licenses/gpl-2.0.html\nText Domain: "
			. $domain . "\n" . self::MARK . $mark . "\n*/\n";
	}

	/** Our theme was activated, by us or on Appearance > Themes: its page is the front page again. */
	public static function on_switch(): void {
		$id   = self::page();
		$skin = $id ? Shop::skin( $id ) : null;
		if ( ! $skin || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
		if ( (int) get_option( 'page_for_posts' ) === $id ) {
			update_option( 'page_for_posts', 0 );
		}
		if ( 'onepage' !== $skin->page_type() ) {
			Shop::activate( $id );
		}
		Parts::only( $id );
	}

	/** Colours and fonts from the skin settings, over the ones in theme.json. */
	public static function json( $data ) {
		$id   = self::page();
		$skin = $id ? Shop::skin( $id ) : null;
		if ( ! $skin || ! $data instanceof \WP_Theme_JSON_Data ) {
			return $data;
		}
		$meta   = get_post_meta( $id, Screen::META, true );
		$values = array_merge( $skin->defaults(), is_array( $meta ) ? (array) ( $meta['values'] ?? array() ) : array() );
		return $data->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'color' => array( 'palette' => self::palette( $values ) ) ),
			)
		);
	}

	/** @param array<string,string> $values Skin settings. */
	private static function palette( array $values ): array {
		$hex = static fn( string $key, string $else ): string => sanitize_hex_color( (string) ( $values[ $key ] ?? '' ) ) ?: $else;
		return array(
			array( 'slug' => 'base', 'name' => 'Base', 'color' => '#ffffff' ),
			array( 'slug' => 'contrast', 'name' => 'Contrast', 'color' => $hex( 'color_dark', '#1d2327' ) ),
			array( 'slug' => 'accent', 'name' => 'Accent', 'color' => $hex( 'color_accent', '#2271b1' ) ),
		);
	}

	/** @return array{text:array<string,string>,copy:array<string,string>} Path in the theme => contents, or file to copy. */
	private static function files( Skin $skin ): array {
		$copy  = array();
		$fonts = array();
		foreach ( $skin->fonts() as $role => $id ) {
			$src     = HEXATHEMES_DIR . 'fonts/' . $id . '/';
			$faces   = array();
			$fam     = (string) Fonts::all()[ $id ]['family'];
			$own     = 1 === preg_match( "/^'([^']+)'/", $fam, $m ) ? $m[1] : $id;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			preg_match_all( '/font-weight:([0-9 ]+);src:url\(([a-z0-9-]+\.woff2)\)[^}]*?unicode-range:([^}]+)\}/', (string) file_get_contents( $src . 'font.css' ), $rows, PREG_SET_ORDER );
			foreach ( $rows as $row ) {
				$to          = 'assets/fonts/' . $id . '/' . $row[2];
				$copy[ $to ] = $src . $row[2];
				$faces[]     = array(
					'fontFamily'   => $own,
					'fontWeight'   => $row[1],
					'fontStyle'    => 'normal',
					'fontDisplay'  => 'swap',
					'unicodeRange' => $row[3],
					'src'          => array( 'file:./' . $to ),
				);
			}
			$copy[ 'assets/fonts/' . $id . '/OFL.txt' ] = $src . 'OFL.txt';
			$fonts[]                                    = array(
				'slug'       => $role,
				'name'       => (string) Fonts::all()[ $id ]['name'],
				'fontFamily' => $fam,
				'fontFace'   => $faces,
			);
		}
		foreach ( array( 'webp', 'jpg', 'png' ) as $ext ) {
			if ( is_readable( $skin->dir . '/thumbnail.' . $ext ) ) {
				$copy[ 'screenshot.' . $ext ] = $skin->dir . '/thumbnail.' . $ext;
				break;
			}
		}
		$type = array_merge( Fonts::TYPE, $skin->type() );
		$head = array(
			'typography' => array_filter(
				array(
					'fontFamily'    => $skin->fonts() ? 'var:preset|font-family|heading' : '',
					'fontWeight'    => $type['heading_weight'],
					'letterSpacing' => $type['heading_tracking'],
					'textTransform' => $type['heading_case'],
				)
			),
		);
		$json = array(
			'$schema'       => 'https://schemas.wp.org/trunk/theme.json',
			'version'       => 3,
			'settings'      => array(
				'appearanceTools' => true,
				'layout'          => array( 'contentSize' => '720px', 'wideSize' => '1180px' ),
				'color'           => array( 'palette' => self::palette( $skin->defaults() ) ),
				'typography'      => array( 'fontFamilies' => $fonts ),
			),
			'styles'        => array(
				'color'      => array( 'background' => 'var:preset|color|base', 'text' => 'var:preset|color|contrast' ),
				'typography' => array_filter( array( 'fontFamily' => $skin->fonts() ? 'var:preset|font-family|body' : '', 'fontSize' => $type['body'], 'lineHeight' => '1.65' ) ),
				'elements'   => array(
					'heading' => $head,
					'h1'      => array( 'typography' => array( 'fontSize' => $type['h2'] ) ),
					'h2'      => array( 'typography' => array( 'fontSize' => $type['h3'] ) ),
					'link'    => array( 'color' => array( 'text' => 'var:preset|color|accent' ) ),
					'button'  => array( 'color' => array( 'background' => 'var:preset|color|accent', 'text' => 'var:preset|color|base' ) ),
				),
			),
			'templateParts' => self::PARTS,
		);
		$text = self::templates();
		$text['theme.json'] = (string) wp_json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
		$text['style.css']  = self::header( $skin->name(), $skin->description(), $skin->version(), self::PREFIX . $skin->slug, $skin->slug );
		return array( 'text' => $text, 'copy' => $copy );
	}

	/**
	 * The side padding is in the templates, not in theme.json: on the skin's own pages it would show as a strip along the edges.
	 *
	 * @param bool $dark The palette has the colours "base" and "contrast": the footer is dark.
	 * @return array<string,string> Templates for what the skin page does not cover: posts, other pages, lists, 404.
	 */
	public static function templates( bool $dark = true ): array {
		$main  = '<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"64px","right":"24px","bottom":"64px","left":"24px"},"margin":{"top":"0"}}},"layout":{"type":"constrained"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0;padding-top:64px;padding-right:24px;padding-bottom:64px;padding-left:24px">';
		$wrap  = static fn( string $in ): string => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n" . $main . $in . "</main>\n<!-- /wp:group -->\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' . "\n";
		$loop  = '<!-- wp:query {"query":{"inherit":true}} --><div class="wp-block-query"><!-- wp:post-template {"style":{"spacing":{"blockGap":"48px"}}} --><!-- wp:post-featured-image {"isLink":true} /--><!-- wp:post-title {"isLink":true} /--><!-- wp:post-date /--><!-- wp:post-excerpt /--><!-- /wp:post-template --><!-- wp:query-pagination --><!-- wp:query-pagination-previous /--><!-- wp:query-pagination-numbers /--><!-- wp:query-pagination-next /--><!-- /wp:query-pagination --><!-- wp:query-no-results --><!-- wp:search {"showLabel":false} /--><!-- /wp:query-no-results --></div><!-- /wp:query -->';
		$title = '<!-- wp:post-title {"level":1} /-->';
		return array(
			'parts/header.html'      => '<!-- wp:group {"style":{"spacing":{"padding":{"top":"20px","right":"24px","bottom":"20px","left":"24px"}}},"layout":{"type":"constrained","contentSize":"1180px"}} --><div class="wp-block-group" style="padding-top:20px;padding-right:24px;padding-bottom:20px;padding-left:24px"><!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between"}} --><div class="wp-block-group"><!-- wp:group {"layout":{"type":"flex"}} --><div class="wp-block-group"><!-- wp:site-logo {"width":120} /--><!-- wp:site-title {"level":0} /--></div><!-- /wp:group --><!-- wp:navigation /--></div><!-- /wp:group --></div><!-- /wp:group -->' . "\n",
			'parts/footer.html'      => ( $dark ? '<!-- wp:group {"backgroundColor":"contrast","textColor":"base","style":{"elements":{"link":{"color":{"text":"var:preset|color|base"}}},' : '<!-- wp:group {"style":{' ) . '"spacing":{"padding":{"top":"32px","right":"24px","bottom":"32px","left":"24px"}}},"layout":{"type":"constrained","contentSize":"1180px"}} --><div class="wp-block-group' . ( $dark ? ' has-base-color has-contrast-background-color has-text-color has-background has-link-color' : '' ) . '" style="padding-top:32px;padding-right:24px;padding-bottom:32px;padding-left:24px"><!-- wp:site-title {"level":0} /--></div><!-- /wp:group -->' . "\n",
			'templates/index.html'   => $wrap( $loop ),
			'templates/archive.html' => $wrap( '<!-- wp:query-title {"type":"archive"} /-->' . $loop ),
			'templates/search.html'  => $wrap( '<!-- wp:query-title {"type":"search"} /-->' . $loop ),
			'templates/page.html'    => $wrap( $title . '<!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /-->' ),
			'templates/single.html'  => $wrap( $title . '<!-- wp:post-date /--><!-- wp:post-featured-image /--><!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /--><!-- wp:comments --><div class="wp-block-comments"><!-- wp:comments-title /--><!-- wp:comment-template --><!-- wp:comment-author-name /--><!-- wp:comment-date /--><!-- wp:comment-content /--><!-- wp:comment-reply-link /--><!-- /wp:comment-template --><!-- wp:post-comments-form /--></div><!-- /wp:comments -->' ),
			'templates/404.html'     => $wrap( '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">404</h1><!-- /wp:heading --><!-- wp:search {"showLabel":false} /-->' ),
		);
	}

	/** @return string[] The theme folder and every folder its files need, parents first. */
	private static function folders( string $dir, array $files ): array {
		$out = array( $dir );
		foreach ( $files as $file ) {
			$path = $dir;
			foreach ( array_slice( explode( '/', $file ), 0, -1 ) as $part ) {
				$path .= '/' . $part;
				$out[] = $path;
			}
		}
		return array_values( array_unique( $out ) );
	}
}
