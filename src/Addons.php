<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * What a skin takes from HexaAddOns (Free or PRO).
 *
 * "addons" in skin.json: modules whose widgets or settings the layouts use. Nodes that need one carry
 * "$has": "<widget>" (left out without it) or "$lacks": "<widget>" (what the skin shows instead), see Builder.
 * On import the missing modules can be switched on.
 *
 * "extras" in skin.json: settings of modules that work on the whole site (back to top, announcement bar, side cart, ...),
 * module => settings, with the skin's {{tokens}}. They are saved when the skin page is published, only for modules whose
 * settings nobody has saved yet, and removed again with the page unless they were changed in the meantime.
 */
final class Addons {

	public const META   = '_hexathemes_extras'; // on the skin page: module => md5 of the settings the skin saved.
	private const PREFIX = 'hexa_addons_set_';  // see HexaAddOns\Admin\Options.

	public static function available(): bool {
		return class_exists( '\HexaAddOns\Modules' ) && method_exists( '\HexaAddOns\Modules', 'switched_on' );
	}

	/** @return array<string,bool> Modules of the skin that this copy of HexaAddOns has: slug => works now. */
	public static function of( Skin $skin ): array {
		$out = array();
		foreach ( self::available() ? $skin->addons() : array() as $slug ) {
			if ( \HexaAddOns\Modules::get( $slug ) ) {
				$out[ $slug ] = \HexaAddOns\Modules::enabled( $slug );
			}
		}
		return $out;
	}

	/** @return string[] Modules of the skin that are switched off (not those that cannot run here, e.g. without WooCommerce). */
	public static function missing( Skin $skin ): array {
		return array_values(
			array_filter(
				array_keys( self::of( $skin ) ),
				static fn( $slug ) => ! \HexaAddOns\Modules::switched_on( $slug ) && '' === \HexaAddOns\Modules::get( $slug )->problem()
			)
		);
	}

	public static function title( string $slug ): string {
		$module = self::available() ? \HexaAddOns\Modules::get( $slug ) : null;
		return $module ? $module->title() : $slug;
	}

	/** Switch on the modules the skin uses. Their widgets register with the next request. */
	public static function switch_on( Skin $skin ): void {
		$missing = self::missing( $skin );
		if ( ! $missing ) {
			return;
		}
		$states = array();
		foreach ( array_keys( \HexaAddOns\Modules::all() ) as $slug ) {
			$states[ $slug ] = \HexaAddOns\Modules::switched_on( $slug ) || in_array( $slug, $missing, true );
		}
		\HexaAddOns\Modules::save( $states );
	}

	// ---- settings for the whole site ----

	/**
	 * Save the site-wide settings of the skin, or bring the ones it saved before up to date with the panel.
	 *
	 * @param array<string,string> $values Panel values.
	 */
	public static function apply( Skin $skin, array $values, int $page_id ): void {
		if ( ! self::available() || ! class_exists( '\HexaAddOns\Admin\Options' ) ) {
			return;
		}
		self::take_over( $page_id );
		$known  = self::known( $page_id );
		$values = Builder::values( array_merge( $skin->defaults(), $values ), $skin );
		foreach ( Pages::ids( $page_id ) as $slug => $id ) {
			$values[ 'page_' . str_replace( '-', '_', $slug ) ] = (string) get_permalink( $id );
		}
		foreach ( $skin->extras() as $slug => $settings ) {
			$module = \HexaAddOns\Modules::get( $slug );
			if ( ! $module || ! \HexaAddOns\Modules::enabled( $slug ) ) {
				continue;
			}
			$now = get_option( self::PREFIX . $slug );
			if ( false !== $now && ( $known[ $slug ] ?? '' ) !== self::hash( $now ) ) {
				continue; // somebody's own settings.
			}
			$input = array();
			foreach ( $settings as $key => $v ) {
				$input[ $key ] = is_string( $v ) ? Builder::subst_value( $skin->content( $v ), $values ) : $v;
			}
			\HexaAddOns\Admin\Options::save( $module, array_merge( \HexaAddOns\Admin\Options::raw( $slug ), $input ) );
			$known[ $slug ] = self::hash( get_option( self::PREFIX . $slug ) );
		}
		update_post_meta( $page_id, self::META, $known );
	}

	/** One skin dresses the site: untouched settings of the skin published before make room for this one's. */
	private static function take_over( int $page_id ): void {
		$others = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'post__not_in'   => array( $page_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one page, admin only.
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, on publishing a skin.
			)
		);
		foreach ( $others as $id ) {
			if ( self::known( (int) $id ) ) {
				self::remove( (int) $id );
			}
		}
	}

	/** The skin page goes to the trash: take back the settings that are still as the skin saved them. */
	public static function remove( int $page_id ): void {
		foreach ( self::known( $page_id ) as $slug => $hash ) {
			$name = self::PREFIX . sanitize_key( $slug );
			$now  = get_option( $name );
			if ( false !== $now && self::hash( $now ) === $hash ) {
				delete_option( $name );
			}
		}
		delete_post_meta( $page_id, self::META );
	}

	/** @return array<string,string> */
	public static function known( int $page_id ): array {
		$known = get_post_meta( $page_id, self::META, true );
		return is_array( $known ) ? array_map( 'strval', $known ) : array();
	}

	/** @param mixed $settings */
	private static function hash( $settings ): string {
		return md5( (string) wp_json_encode( $settings ) );
	}
}
