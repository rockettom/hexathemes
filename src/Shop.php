<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Shop skins: which skin page is the shop's "home" (its fonts and colours also dress the header, footer and shop pages),
 * and the navigation menu a skin's header uses (skin.json "menu").
 */
final class Shop {

	public const OPTION = 'hexathemes_shop_page';

	/** Skin page that dresses the whole site, or 0. */
	public static function page(): int {
		$id = absint( get_option( self::OPTION, 0 ) );
		return $id && 'trash' !== get_post_status( $id ) && in_array( self::skin( $id )?->page_type() ?? '', array( 'shop', 'site' ), true ) ? $id : 0;
	}

	public static function skin( int $page_id ): ?Skin {
		$meta = get_post_meta( $page_id, Screen::META, true );
		return is_array( $meta ) && ! empty( $meta['slug'] ) ? Registry::get( (string) $meta['slug'], (string) ( $meta['lang'] ?? '' ) ) : null;
	}

	public static function activate( int $page_id ): void {
		update_option( self::OPTION, $page_id, false );
	}

	/**
	 * The skin's navigation menu: created on first use, refreshed after that. 0 when there is none to make.
	 *
	 * @param int $known Menu of an earlier import.
	 */
	public static function menu( Skin $skin, int $page_id, int $known = 0, array $pages = array(), bool $preview = false ): int {
		$items = (array) ( $skin->manifest['menu'] ?? array() );
		if ( ! $items || ! function_exists( 'wp_create_nav_menu' ) ) {
			return 0;
		}
		$menu = $known && wp_get_nav_menu_object( $known ) ? $known : 0;
		if ( ! $menu ) {
			$name = $skin->name();
			$menu = wp_get_nav_menu_object( $name ) ? (int) wp_get_nav_menu_object( $name )->term_id : 0;
			if ( ! $menu ) {
				$made = wp_create_nav_menu( $name );
				$menu = is_wp_error( $made ) ? 0 : (int) $made;
			}
		}
		if ( ! $menu ) {
			return 0;
		}
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $old ) {
			wp_delete_post( $old->ID, true );
		}
		self::add_items( $skin, $menu, $items, 0, $pages, $preview );
		return $menu;
	}

	/** @param array<int,mixed>    $items Menu entries: label, to, optional children.
	 * @param array<string,int> $pages Page slug => post id. */
	private static function add_items( Skin $skin, int $menu, array $items, int $parent, array $pages, bool $preview = false ): void {
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['label'] ) ) {
				continue;
			}
			$url = self::url( (string) ( $item['to'] ?? '' ), $pages );
			if ( '' === $url ) {
				continue;
			}
			if ( $preview && str_starts_with( (string) ( $item['to'] ?? '' ), 'page:' ) ) {
				// In a preview every page of the skin is the preview page: a fragment keeps the menu from marking all links as the current page.
				$url .= '#' . sanitize_title( substr( (string) $item['to'], 5 ) );
			}
			$id = wp_update_nav_menu_item(
				$menu,
				0,
				array(
					'menu-item-title'     => $skin->content( (string) $item['label'] ),
					'menu-item-url'       => $url,
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'custom',
					'menu-item-parent-id' => $parent,
				)
			);
			if ( ! is_wp_error( $id ) && ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
				self::add_items( $skin, $menu, $item['children'], (int) $id, $pages, $preview );
			}
		}
	}

	/** page:<slug> (another page of the skin), home, home#anchor, shop, cart, checkout, account, cat:<slug>, or a URL. */
	private static function url( string $to, array $pages = array() ): string {
		if ( str_starts_with( $to, 'page:' ) ) {
			$id = absint( $pages[ substr( $to, 5 ) ] ?? 0 );
			return $id ? (string) get_permalink( $id ) : '';
		}
		if ( 'home' === $to || str_starts_with( $to, 'home#' ) ) {
			return home_url( '/' . ( str_contains( $to, '#' ) ? '#' . substr( $to, 5 ) : '' ) );
		}
		$page = array( 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'account' => 'myaccount' );
		if ( isset( $page[ $to ] ) ) {
			return function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( $page[ $to ] ) : '';
		}
		if ( str_starts_with( $to, 'cat:' ) ) {
			$term = get_term_by( 'slug', substr( $to, 4 ), 'product_cat' );
			$link = $term instanceof \WP_Term ? get_term_link( $term ) : '';
			return is_string( $link ) ? $link : '';
		}
		return 1 === preg_match( '#^(https?://|/)#', $to ) ? $to : '';
	}
}
