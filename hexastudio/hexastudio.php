<?php
/**
 * Plugin Name:       HexaStudio
 * Description:       Prywatne narzędzie autora wtyczek HexaApp: zarządzanie skórkami HexaThemes (a w kolejnych etapach dodatkami). Dostęp ma tylko właściciel – użytkownik, który włączył wtyczkę.
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            HexaApp
 * License:           Proprietary
 * Text Domain:       hexastudio
 *
 * @package HexaStudio
 */

defined( 'ABSPATH' ) || exit;

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	return;
}

define( 'HEXASTUDIO_VERSION', '0.1.0' );
define( 'HEXASTUDIO_FILE', __FILE__ );
define( 'HEXASTUDIO_DIR', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'HexaStudio\\';
		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$file = HEXASTUDIO_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( \HexaStudio\Access::class, 'activate' ) );
add_action( 'plugins_loaded', array( \HexaStudio\Plugin::class, 'init' ), 20 );
