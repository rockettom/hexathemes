<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Our themes on Appearance > Themes: the button of the active one leads to the skin settings. When a skin is only the front
 * page and another theme runs the site, a notice says so and has the button that makes the skin the theme.
 */
final class Theme_Tile {

	public static function init(): void {
		add_filter( 'wp_prepare_themes_for_js', array( self::class, 'link' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	/**
	 * @param mixed $themes Themes prepared for the screen.
	 * @return mixed
	 */
	public static function link( $themes ) {
		$name = get_stylesheet();
		if ( is_array( $themes ) && current_user_can( Screen::CAP ) && ( Theme::page() || Own::active() ) && isset( $themes[ $name ]['actions'] ) ) {
			$themes[ $name ]['actions']['customize'] = Screen::settings_url();
		}
		return $themes;
	}

	public static function notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'themes' !== $screen->id || ! current_user_can( Screen::CAP ) || ! Theme::allowed() || Theme::page() || Own::active() ) {
			return;
		}
		$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
		$skin  = $front ? Shop::skin( $front ) : null;
		if ( ! $skin ) {
			return;
		}
		/* translators: 1: skin name, 2: name of the active theme */
		$text = sprintf( __( 'The skin %1$s is only the front page. The theme of the site is still %2$s, so it cannot be deleted.', 'hexathemes' ), $skin->name(), wp_get_theme()->get( 'Name' ) );
		echo '<div class="notice notice-info"><p>' . esc_html( $text ) . '</p>';
		Screen::theme_button( $front );
		echo '<p></p></div>';
	}
}
