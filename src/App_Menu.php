<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Place of HexaThemes in the shared HexaApp menu of HexaBuilder (1.18 and newer), and the data of the skin in use for
 * other plugins. Logo, colours, fonts, header, footer, texts and contact details have one screen each on the site: with
 * a skin in use these are the tabs of its settings. An older HexaBuilder never calls these filters.
 */
final class App_Menu {

	/** Data of the site => field of a skin. */
	private const DATA = array(
		'logo'      => 'logo',
		'primary'   => 'color_accent',
		'secondary' => 'color_dark',
		'company'   => 'company_name',
		'phone'     => 'phone',
		'email'     => 'email',
		'address'   => 'address',
	);

	public static function init(): void {
		add_filter( 'hexa_app_menu', array( self::class, 'menu' ) );
		add_filter( 'hexa_site_url', array( self::class, 'site_url' ), 20, 2 );
		add_filter( 'hexa_site_data', array( self::class, 'site_data' ) );
		add_action( 'admin_page_access_denied', array( self::class, 'old_address' ) );
		add_action( 'wp_admin_page_not_found', array( self::class, 'old_address' ) ); // WordPress 7.2 and newer.
	}

	/** HexaBuilder has the shared screens. */
	public static function shared(): bool {
		return class_exists( '\HexaBuilder\Admin\Site_Screen' ) && class_exists( '\HexaBuilder\Core\Site_Data' );
	}

	/**
	 * @param mixed $columns Columns of the menu.
	 * @return mixed
	 */
	public static function menu( $columns ) {
		if ( is_array( $columns ) ) {
			$columns['hexathemes']['sections']['']['label']          = '';
			$columns['hexathemes']['sections']['']['items']['skins'] = array(
				'label' => __( 'Skins', 'hexathemes' ),
				'url'   => admin_url( 'admin.php?page=' . Screen::PAGE ),
				'cap'   => Screen::CAP,
				'left'  => true,
				'words' => __( 'theme, templates, appearance', 'hexathemes' ),
			);
		}
		return $columns;
	}

	/** Page of the skin that visitors see: the theme of the site or its front page. 0 = none. */
	public static function live(): int {
		if ( Theme::page() ) {
			return Theme::page();
		}
		$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
		return $front && 'publish' === get_post_status( $front ) && Shop::skin( $front ) ? $front : Shop::page();
	}

	/**
	 * @param mixed $url  Address.
	 * @param mixed $part brand, fonts, header, footer or contact.
	 * @return mixed
	 */
	public static function site_url( $url, $part = '' ) {
		if ( Own::active() ) {
			return in_array( $part, array( 'brand', 'contact' ), true ) ? add_query_arg( 'section', $part, Screen::settings_url() ) : $url;
		}
		return self::live() ? add_query_arg( 'section', (string) $part, Screen::settings_url() ) : $url;
	}

	/**
	 * What the skin in use says about the site. Its sample texts ("Lumen Studio") do not count.
	 *
	 * @param mixed $data Data of the site.
	 * @return mixed
	 */
	public static function site_data( $data ) {
		$page = is_array( $data ) && ! Own::active() ? self::live() : 0;
		$skin = $page ? Shop::skin( $page ) : null;
		if ( ! $skin ) {
			return $data;
		}
		$meta     = get_post_meta( $page, Screen::META, true );
		$values   = (array) ( $meta['values'] ?? array() );
		$defaults = $skin->defaults();
		foreach ( self::DATA as $key => $field ) {
			$value = (string) ( $values[ $field ] ?? $defaults[ $field ] ?? '' );
			$own   = str_starts_with( $field, 'color_' ) || $value !== (string) ( $defaults[ $field ] ?? '' );
			if ( '' !== $value && $own ) {
				$data[ $key ] = $value;
			}
		}
		return $data;
	}

	/**
	 * A new skin starts with the logo and the contact details the site already has.
	 *
	 * @param array<string,string> $values Values of the skin.
	 * @return array<string,string>
	 */
	public static function prefill( array $values ): array {
		if ( ! self::shared() ) {
			return $values;
		}
		$site = \HexaBuilder\Core\Site_Data::stored();
		foreach ( self::DATA as $key => $field ) {
			if ( isset( $values[ $field ] ) && ! str_starts_with( $field, 'color_' ) && '' !== ( $site[ $key ] ?? '' ) ) {
				$values[ $field ] = 'address' === $key ? str_replace( array( "\r\n", "\n" ), ', ', $site[ $key ] ) : $site[ $key ];
			}
		}
		return $values;
	}

	/** Fields of the shared screens that a skin has itself. @return string[] */
	public static function covered( Skin $skin ): array {
		return array_keys( array_intersect( self::DATA, array_keys( $skin->fields() ) ) );
	}

	/** The settings were under Appearance up to 0.18: send bookmarks to where they are now. */
	public static function old_address(): void {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a redirect to the same screen, which checks the rights.
		if ( 'themes.php' === $pagenow && isset( $_GET['page'] ) && Screen::SETTINGS === $_GET['page'] && current_user_can( Screen::CAP ) ) {
			wp_safe_redirect( Screen::settings_url() );
			exit;
		}
	}
}
