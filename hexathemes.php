<?php
/**
 * Plugin Name:       HexaThemes
 * Plugin URI:        https://hexaapp.org/
 * Description:       Ready-made website skins for the HexaBuilder page builder: import a complete page, then change the logo, texts, contact details and colours from one simple panel.
 * Version:           0.14.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            HexaApp
 * Author URI:        https://hexaapp.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hexathemes
 *
 * @package HexaThemes
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'hexathemes_deactivate_free_copy' ) ) {
	/** Switch off the wp.org Free copy (hexathemes/hexathemes.php) if it is active. */
	function hexathemes_deactivate_free_copy() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( 'hexathemes/hexathemes.php' ) ) {
			deactivate_plugins( 'hexathemes/hexathemes.php' );
		}
	}
}

// Free and PRO copies must never run together (same classes and constants).
// Plugins load in alphabetical order, so "hexathemes-pro/" runs before "hexathemes/": whichever copy
// gets here second, the wp.org Free copy is the one switched off.
if ( defined( 'HEXATHEMES_VERSION' ) ) {
	add_action( 'admin_init', 'hexathemes_deactivate_free_copy' );
	add_action(
		'admin_notices',
		static function () {
			if ( 'plugins.php' === ( $GLOBALS['pagenow'] ?? '' ) && current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'HexaThemes Free and HexaThemes PRO cannot run together. The Free version is switched off while PRO is active - reload this page.', 'hexathemes' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'HEXATHEMES_VERSION', '0.14.0' );
define( 'HEXATHEMES_FILE', __FILE__ );
define( 'HEXATHEMES_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEXATHEMES_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( 'plugins.php' === ( $GLOBALS['pagenow'] ?? '' ) ) {
				echo '<div class="notice notice-error"><p>HexaThemes requires PHP 8.3 or newer.</p></div>';
			}
		}
	);
	return;
}

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'HexaThemes\\';
		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$file = HEXATHEMES_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// The PRO build (it contains the freemius/ folder) loads its licensing SDK and translations here; the free build has neither.
if ( file_exists( HEXATHEMES_DIR . 'freemius/start.php' ) ) {
	require_once HEXATHEMES_DIR . 'src/Licensing/bootstrap.php';
	// PRO replaces Free: switch the Free copy off even if it is an older version without the guard above.
	if ( 'hexathemes/hexathemes.php' !== plugin_basename( HEXATHEMES_FILE ) ) {
		add_action( 'admin_init', 'hexathemes_deactivate_free_copy' );
	}
}

// HexaBuilder boots on plugins_loaded; wait until every plugin is loaded so its classes and constants exist.
add_action( 'plugins_loaded', array( \HexaThemes\Plugin::class, 'boot' ), 20 );
