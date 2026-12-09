<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Licence state for HexaThemes PRO skins.
 *
 * The free build has no licensing code: hexathemes_fs() does not exist and every PRO check is false.
 * States: active, grace (expired less than GRACE_DAYS ago), expired, none.
 * Only "active" and "grace" allow importing or changing PRO skins. Pages already made from a skin are never touched.
 */
final class License {

	public const GRACE_DAYS = 14;

	/** True when this is the build that contains the licensing SDK. */
	public static function is_premium_build(): bool {
		return function_exists( 'hexathemes_fs' );
	}

	private static function license(): ?object {
		if ( ! self::is_premium_build() ) {
			return null;
		}
		$fs = hexathemes_fs();
		if ( is_object( $fs ) && method_exists( $fs, '_get_license' ) ) {
			$license = $fs->_get_license();
			return is_object( $license ) ? $license : null;
		}
		return null;
	}

	/** @return array{state:string,expires_at:?int,grace_until:?int} */
	public static function status( ?int $now = null ): array {
		$now     = $now ?? time();
		$license = self::license();
		if ( null === $license ) {
			return array( 'state' => 'none', 'expires_at' => null, 'grace_until' => null );
		}
		$expires = null;
		if ( ! empty( $license->expiration ) ) {
			$ts      = strtotime( (string) $license->expiration . ' UTC' );
			$expires = false === $ts ? null : $ts;
		}
		$grace = null === $expires ? null : $expires + self::GRACE_DAYS * DAY_IN_SECONDS;
		if ( null === $expires || $now <= $expires ) {
			$state = 'active';
		} elseif ( $now <= $grace ) {
			$state = 'grace';
		} else {
			$state = 'expired';
		}
		return array( 'state' => $state, 'expires_at' => $expires, 'grace_until' => $grace );
	}

	public static function allows_pro(): bool {
		return in_array( self::status()['state'], array( 'active', 'grace' ), true );
	}

	/** May this skin be imported or regenerated right now? */
	public static function allows( Skin $skin ): bool {
		return 'pro' !== $skin->tier() || self::allows_pro();
	}

	/** Licence / account page of the PRO build; empty in the free build. */
	public static function account_url(): string {
		return self::is_premium_build() ? admin_url( 'admin.php?page=hexathemes-license' ) : '';
	}
}
