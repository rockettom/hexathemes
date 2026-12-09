<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Checks the plugins a skin depends on and builds install / activate links.
 */
final class Requirements {

	public const ACTIVE   = 'active';
	public const INACTIVE = 'inactive';
	public const MISSING  = 'missing';

	/** @param array<string,mixed> $req Requirement from Skin::requirements(). */
	public static function status( array $req ): string {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$file = (string) $req['file'];
		if ( is_plugin_active( $file ) ) {
			return self::ACTIVE;
		}
		return file_exists( WP_PLUGIN_DIR . '/' . $file ) ? self::INACTIVE : self::MISSING;
	}

	/**
	 * Requirements that block importing / applying: required and not active.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function unmet( Skin $skin ): array {
		return array_values(
			array_filter(
				$skin->requirements(),
				static fn( $r ) => $r['required'] && self::ACTIVE !== self::status( $r )
			)
		);
	}

	/** URL to install (wp.org slug) or activate the plugin; empty when the user may not do it. */
	public static function action_url( array $req ): string {
		$status = self::status( $req );
		if ( self::INACTIVE === $status && current_user_can( 'activate_plugins' ) ) {
			return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( (string) $req['file'] ) ), 'activate-plugin_' . $req['file'] );
		}
		if ( self::MISSING === $status && '' !== $req['slug'] && current_user_can( 'install_plugins' ) ) {
			return wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( (string) $req['slug'] ) ), 'install-plugin_' . $req['slug'] );
		}
		return '';
	}
}
