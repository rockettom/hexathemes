<?php
/**
 * Renders every skin (sample content) to a standalone HTML file for thumbnails.
 * Usage: php tools/skins/render-html.php <hexabuilder-plugin-folder> <output-folder>
 * Then screenshot each file at 1280x960 (e.g. headless Chrome) and compare it with skins/<slug>/thumbnail.webp (made by pictures.mjs).
 */
/**
 * Standalone unit tests (no WordPress needed): php tests/run.php
 * Covers Css_Compiler, Tree, Renderer, widgets (with minimal WP function stubs).
 */

define( 'ABSPATH', '/tmp/' ); define('DAY_IN_SECONDS',86400);

// Sample photos as fake attachments (id => file), so thumbnails show the skins with their photos.
$GLOBALS['hxt_att'] = array();
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function get_post_type( $id = null ) { return isset( $GLOBALS['hxt_att'][ (int) $id ] ) ? 'attachment' : false; }
function get_post_meta( $id, $k = '', $s = false ) { return ''; }
function wp_attachment_is_image( $id ) { return isset( $GLOBALS['hxt_att'][ (int) $id ] ); }
// Background images must be http(s) URLs: serve / over HTTP (e.g. python3 -m http.server -d / 8765) and set HXT_IMG_BASE=http://127.0.0.1:8765.
function hxt_img_url( $f ) { return ( getenv( 'HXT_IMG_BASE' ) ?: 'file://' ) . $f; }
function wp_get_attachment_image_url( $id ) { return isset( $GLOBALS['hxt_att'][ (int) $id ] ) ? hxt_img_url( $GLOBALS['hxt_att'][ (int) $id ] ) : ''; }
function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	$f = $GLOBALS['hxt_att'][ (int) $id ] ?? '';
	if ( '' === $f ) { return ''; }
	list( $w, $h ) = getimagesize( $f );
	$a = array_merge( array( 'alt' => '' ), (array) $attr );
	$out = '<img src="' . htmlspecialchars( hxt_img_url( $f ) ) . '" width="' . $w . '" height="' . $h . '"';
	foreach ( $a as $k => $v ) { $out .= ' ' . $k . '="' . htmlspecialchars( (string) $v ) . '"'; }
	return $out . '>';
}

// --- Minimal WordPress stubs -------------------------------------------------
function __( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }

// Minimal stand-in for WP_HTML_Tag_Processor (only the first tag, enough for Renderer::decorate()).
class WP_HTML_Tag_Processor {
	private string $html; private array $add = array(); private array $attrs = array();
	public function __construct( string $html ) { $this->html = $html; }
	public function next_tag(): bool { return 1 === preg_match( '/^\s*<[a-z0-9]+/i', $this->html ); }
	public function add_class( string $c ): void { $this->add[] = $c; }
	public function get_attribute( string $n ) { return 1 === preg_match( '/^\s*<[^>]*\s' . $n . '="([^"]*)"/i', $this->html, $m ) ? $m[1] : null; }
	public function set_attribute( string $n, string $v ): void { $this->attrs[ $n ] = $v; }
	public function get_updated_html(): string {
		$h = $this->html;
		if ( 1 === preg_match( '/^(\s*<[a-z0-9]+[^>]*?\sclass=")([^"]*)"/i', $h, $m ) ) {
			$h = preg_replace( '/^(\s*<[a-z0-9]+[^>]*?\sclass=")([^"]*)"/i', '${1}' . trim( $m[2] . ' ' . implode( ' ', array_diff( $this->add, explode( ' ', $m[2] ) ) ) ) . '"', $h, 1 );
		} else {
			$h = preg_replace( '/^(\s*<[a-z0-9]+)/i', '$1 class="' . implode( ' ', $this->add ) . '"', $h, 1 );
		}
		foreach ( $this->attrs as $n => $v ) { $h = preg_replace( '/^(\s*<[a-z0-9]+)/i', '$1 ' . $n . '="' . htmlspecialchars( $v ) . '"', $h, 1 ); }
		return $h;
	}
}
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return preg_match( '#^(https?://|/|\#)#i', (string) $s ) ? htmlspecialchars( (string) $s, ENT_QUOTES ) : ''; }
function esc_url_raw( $s ) { return preg_match( '#^https?://#i', (string) $s ) ? (string) $s : ''; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses_post( $s ) { return strip_tags( (string) $s, '<p><a><strong><em><ul><ol><li><br><details><summary><nav>' ); }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function esc_attr__( $s ) { return esc_attr( $s ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( (string) $s ) ); }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
if ( ! function_exists( 'absint' ) ) { function absint( $n ) { return abs( (int) $n ); } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id = null ) { return false; } }
if ( ! function_exists( 'wp_attachment_is_image' ) ) { function wp_attachment_is_image( $id ) { return false; } }
if ( ! function_exists( 'wp_get_attachment_image' ) ) { function wp_get_attachment_image() { return ''; } }
$GLOBALS['t_filters'] = array();
function apply_filters( $tag, $value, ...$args ) {
	foreach ( $GLOBALS['t_filters'][ $tag ] ?? array() as $cb ) {
		$value = $cb( $value, ...$args );
	}
	return $value;
}

require $argv[1] . '/src/Core/Autoloader.php';
\HexaBuilder\Core\Autoloader::register( $argv[1] . '/src/' );

function number_format_i18n( $n, $d = 0 ) { return number_format( (float) $n, $d ); }
if ( ! function_exists( 'esc_html__' ) ) { function esc_html__( $s ) { return esc_html( $s ); } }
if ( ! function_exists( '_n' ) ) { function _n( $a, $b, $n ) { return 1 == $n ? $a : $b; } }
if ( ! function_exists( '_x' ) ) { function _x( $a ) { return $a; } }
if ( ! function_exists( 'wp_get_attachment_image_url' ) ) { function wp_get_attachment_image_url() { return ''; } }
if ( ! function_exists( 'is_ssl' ) ) { function is_ssl() { return true; } }
if ( ! function_exists( 'wp_parse_url' ) ) { function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); } }
if ( ! function_exists( 'add_query_arg' ) ) { function add_query_arg( $a, $u ) { return $u . '?' . http_build_query( $a ); } }
if ( ! function_exists( 'get_shortcode_regex' ) ) { function get_shortcode_regex() { return '\[(\[?)(contact-form-7|hexathemes_sample_form)([^\]]*)\](\]?)'; } }
if ( ! function_exists( 'do_shortcode' ) ) { function do_shortcode( $s ) { return \HexaThemes\Forms::sample(); } } // forms render as the preview's sample form.
if ( ! function_exists( 'is_email' ) ) { function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ) ? $s : false; } }
if ( ! function_exists( 'sanitize_email' ) ) { function sanitize_email( $s ) { return (string) $s; } }
if ( ! function_exists( 'wp_unique_id' ) ) { function wp_unique_id( $p = '' ) { static $i = 0; return $p . ++$i; } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title() { return 'T'; } }
if ( ! function_exists( 'wp_get_attachment_caption' ) ) { function wp_get_attachment_caption() { return ''; } }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $s ) { return esc_html( $s ); } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
function determine_locale() { return $GLOBALS['t_locale'] ?? 'en_US'; }
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); }
require dirname( __DIR__, 2 ) . '/src/Skin.php';
require dirname( __DIR__, 2 ) . '/src/Builder.php';
require dirname( __DIR__, 2 ) . '/src/Samples.php';
require dirname( __DIR__, 2 ) . '/src/Fonts.php';
require dirname( __DIR__, 2 ) . '/src/Forms.php';
if ( ! defined( 'HEXATHEMES_DIR' ) ) define( 'HEXATHEMES_DIR', dirname( __DIR__, 2 ) . '/' );
if ( ! defined( 'HEXATHEMES_URL' ) ) define( 'HEXATHEMES_URL', 'file://' . HEXATHEMES_DIR );
\HexaBuilder\Widgets\Registry::init();

$HB = rtrim( $argv[1], '/' ) . '/';
$settings = \HexaBuilder\Core\Settings::defaults();
foreach ( glob( dirname( __DIR__, 2 ) . '/skins/*', GLOB_ONLYDIR ) as $dir ) {
	$skin = \HexaThemes\Skin::from_dir( $dir );
	$vals = $skin->defaults();
	foreach ( \HexaThemes\Samples::of( $skin ) as $key => $items ) {
		if ( '' !== $vals[ $key ] ) { continue; }
		$ids = array();
		foreach ( $items as $it ) { $ids[] = $n = 9000 + count( $GLOBALS['hxt_att'] ); $GLOBALS['hxt_att'][ $n ] = $skin->dir . '/' . $it['file']; }
		$vals[ $key ] = implode( ',', $ids );
	}
	$tree = \HexaThemes\Builder::build( $skin, $vals );
	$w = array();
	$clean = \HexaBuilder\Builder\Tree::sanitize( $tree, $w );
	$html = \HexaBuilder\Builder\Renderer::render( $clean, false );
	// Dynamic widgets (the contact form shortcode) are rendered on the real page; show the sample form here.
	$html = (string) preg_replace( '/<!--hxb:dyn id="[^"]*"-->/', '<div class="hxb-w hxb-shortcode">' . \HexaThemes\Forms::sample() . '</div>', $html );
	$css  = \HexaBuilder\Builder\Css_Compiler::compile( $clean, array( 'tablet' => 1024, 'mobile' => 768 ) );
	$s = $settings; $s['tokens']['color-primary'] = $vals['color_accent'] ?? '#2563eb'; $s['tokens']['color-secondary'] = $vals['color_dark'] ?? '#0f172a';
	$links = '<link rel="stylesheet" href="file://' . $HB . 'assets/frontend/core.css">';
	foreach ( \HexaBuilder\Builder\Tree::used_widgets( $clean ) as $wid ) {
		$o = \HexaBuilder\Widgets\Registry::get( $wid ); $a = $o ? $o->assets() : array();
		if ( ! empty( $a['css'] ) ) $links .= '<link rel="stylesheet" href="file://' . $HB . 'assets/widgets/' . $a['css'] . '">';
	}
	// The skin's bundled font pair, as Fonts adds it on the real page.
	// As on the real page (Fonts::preload() and Fonts::enqueue()): preloaded Latin files, @font-face rules inline.
	$faces = '';
	foreach ( array_unique( $skin->fonts() ) as $fid ) {
		foreach ( (array) \HexaThemes\Fonts::all()[ $fid ]['preload'] as $pf ) $links .= '<link rel="preload" href="' . \HexaThemes\Fonts::url( $fid, $pf ) . '" as="font" type="font/woff2" crossorigin>';
		$faces .= \HexaThemes\Fonts::faces( $fid );
	}
	$css = $faces . $css;
	$css .= 'body.hxt-skin{--hxt-dark:' . $vals['color_dark'] . ';--hxt-accent:' . $vals['color_accent'] . ';--hxt-accent-light:' . \HexaThemes\Builder::on_dark( $vals['color_accent'], $vals['color_dark'] ) . '}body.hxt-skin .hxb-stats.hxt-on-dark .hxb-stats__num{color:var(--hxt-accent-light)}' . \HexaThemes\Fonts::type_css( $skin->type() ) . \HexaThemes\Fonts::css( $skin->fonts() );
	$doc = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">' . $links . '<style>body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;line-height:1.55;color:#1f2937}h1{font-size:46px;line-height:1.15;margin:0}h2{font-size:34px;line-height:1.2;margin:0}h3{font-size:21px;margin:0}p{margin:0 0 .6em}a{color:inherit}' . \HexaBuilder\Builder\Css_Compiler::global_css( $s ) . $css . '</style></head><body class="hxb-canvas hxt-skin hxt-fonts"><main class="hxb-canvas__main">' . $html . '</main></body></html>';
	file_put_contents( rtrim( $argv[2], '/' ) . "/{$skin->slug}.html", $doc );
	echo "shot html {$skin->slug}\n";
}
exit;
