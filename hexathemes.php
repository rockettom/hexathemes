<?php
/**
 * Plugin Name:       HexaThemes
 * Plugin URI:        https://hexaapp.org/hexathemes/
 * Description:       Ready-made website skins for the HexaBuilder page builder: import a complete page, then change the logo, texts, contact details and colours from one simple panel.
 * Version:           0.1.1
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            HexaApp
 * Author URI:        https://hexaapp.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hexathemes
 * Domain Path:       /languages
 *
 * @package HexaThemes
 */

defined( 'ABSPATH' ) || exit;

define( 'HEXATHEMES_VERSION', '0.1.1' );
define( 'HEXATHEMES_FILE', __FILE__ );
define( 'HEXATHEMES_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEXATHEMES_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>HexaThemes requires PHP 8.3 or newer.</p></div>';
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
}

// HexaBuilder boots on plugins_loaded; wait until every plugin is loaded so its classes and constants exist.
add_action( 'plugins_loaded', array( \HexaThemes\Plugin::class, 'boot' ), 20 );
