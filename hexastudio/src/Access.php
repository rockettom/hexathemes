<?php
/**
 * Only one person uses HexaStudio: the owner, i.e. the user who activated the plugin.
 * Other administrators do not see its menu nor its row on the plugin list.
 *
 * @package HexaStudio
 */

namespace HexaStudio;

defined( 'ABSPATH' ) || exit;

final class Access {

	public const OPTION = 'hexastudio_owner';

	public static function activate(): void {
		if ( ! get_option( self::OPTION ) && get_current_user_id() ) {
			update_option( self::OPTION, get_current_user_id(), false );
		}
	}

	public static function owner(): int {
		return (int) get_option( self::OPTION, 0 );
	}

	public static function allowed(): bool {
		$owner = self::owner();
		return $owner > 0 && get_current_user_id() === $owner && current_user_can( 'manage_options' );
	}

	/** Stop with 403 unless the owner is asking. */
	public static function guard(): void {
		if ( ! self::allowed() ) {
			wp_die( 'Brak dostępu.', '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Hide the plugin's row from other administrators.
	 *
	 * @param array<string,mixed> $plugins All plugins.
	 * @return array<string,mixed>
	 */
	public static function hide_row( $plugins ) {
		if ( is_array( $plugins ) && ! self::allowed() && self::owner() > 0 ) {
			unset( $plugins[ plugin_basename( HEXASTUDIO_FILE ) ] );
		}
		return $plugins;
	}
}
