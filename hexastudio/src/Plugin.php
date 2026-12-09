<?php
/**
 * HexaStudio: menu and pages.
 *
 * @package HexaStudio
 */

namespace HexaStudio;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const MENU = 'hexastudio';

	public static function init(): void {
		// Skin settings saved in the studio apply on this site for everybody (front end and imports).
		Patch::hook();
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'all_plugins', array( Access::class, 'hide_row' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		Skins::init();
	}

	public static function menu(): void {
		if ( ! Access::allowed() ) {
			return;
		}
		add_menu_page( 'HexaStudio', 'HexaStudio', 'manage_options', self::MENU, array( self::class, 'overview' ), 'dashicons-admin-tools', 81 );
		add_submenu_page( self::MENU, 'HexaStudio', 'Przegląd', 'manage_options', self::MENU, array( self::class, 'overview' ) );
		add_submenu_page( self::MENU, 'Skórki – HexaStudio', 'Skórki', 'manage_options', Skins::PAGE, array( Skins::class, 'render' ) );
	}

	/** Overview: the HexaApp plugins on this site, and what the studio manages. */
	public static function overview(): void {
		Access::guard();
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		echo '<div class="wrap"><h1>HexaStudio</h1>';
		echo '<p>Prywatne narzędzie do zarządzania wtyczkami HexaApp. Widzisz je tylko Ty (' . esc_html( wp_get_current_user()->user_login ) . ').</p>';
		echo '<h2>Wtyczki HexaApp na tej stronie</h2><table class="widefat striped" style="max-width:760px"><thead><tr><th>Wtyczka</th><th>Wersja</th><th>Stan</th></tr></thead><tbody>';
		foreach ( get_plugins() as $file => $p ) {
			if ( 0 !== stripos( (string) $p['Name'], 'Hexa' ) ) {
				continue;
			}
			echo '<tr><td>' . esc_html( (string) $p['Name'] ) . '</td><td>' . esc_html( (string) $p['Version'] ) . '</td><td>' . ( is_plugin_active( $file ) ? 'aktywna' : 'nieaktywna' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>Moduły</h2><ul class="ul-disc">';
		echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=' . Skins::PAGE ) ) . '"><strong>Skórki</strong></a> – ustawienia skórek HexaThemes (Free/PRO, wtyczki, czcionki, sekcje, treści domyślne) i plik zmian do repozytorium.</li>';
		echo '<li><strong>Dodatki (AddOns)</strong> – w kolejnym etapie.</li>';
		echo '</ul></div>';
	}
}
