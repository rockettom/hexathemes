<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Boot: admin screens (and the skin preview), only while HexaBuilder is available.
 */
final class Plugin {

	public static function boot(): void {
		if ( Bridge::available() ) {
			Preview::init(); // also on the front end: the bar on top of a skin preview.
			Fonts::init();   // front end: the skin's bundled font pair.
			Forms::init();   // sample contact form shown in previews when the site has no CF7 form yet.
		}
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_notices', array( self::class, 'dependency_notice' ) );
		if ( Bridge::available() ) {
			Screen::init();
			Studio::init(); // skin authors only: HEXATHEMES_STUDIO or a .studio file.
		}
	}

	public static function dependency_notice(): void {
		$problem = Bridge::problem();
		if ( '' === $problem || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>HexaThemes:</strong> ' . esc_html( $problem ) . '</p></div>';
	}
}
