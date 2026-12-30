<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Boot: admin screens (and the skin preview), only while HexaBuilder is available.
 */
final class Plugin {

	public static function boot(): void {
		if ( Bridge::available() ) {
			Parts::init();   // a published skin page brings its header, footer and shop templates.
			Preview::init(); // also on the front end: the bar on top of a skin preview.
			Fonts::init();   // front end: the skin's bundled font pair.
			add_filter( 'hexa_editor_config', array( Fonts::class, 'editor_config' ), 10, 2 ); // the same fonts and colours in the editor.
			Theme::init();   // the skin as a real theme: its colours, its front page.
			App_Menu::init(); // the shared HexaApp menu and the data of the site.
			Forms::init();   // sample contact form shown in previews when the site has no CF7 form yet.
		}
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_notices', array( self::class, 'dependency_notice' ) );
		if ( Bridge::available() ) {
			Screen::init();
			Own::init();
			Theme_Tile::init();
			Start::init();
		}
	}

	public static function dependency_notice(): void {
		// Only on the Plugins screen, where the missing or outdated HexaBuilder can be fixed.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$problem = Bridge::problem();
		if ( '' === $problem ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>HexaThemes:</strong> ' . esc_html( $problem ) . '</p></div>';
	}
}
