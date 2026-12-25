<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The extra layouts of a shop skin (skin.json "parts"): the site's header and footer and the product and shop page
 * templates. They are HexaBuilder layouts stored by HexaAddOns PRO (Header & footer, Shop templates), built from
 * parts/<name>.json with the same {{tokens}} and panel values as the skin's page, and refreshed whenever the page
 * is regenerated. Which of them belong to which skin page is kept in the page's meta (self::META).
 */
final class Parts {

	/** Part types and the HexaAddOns post types that hold them. */
	public const TYPES = array( 'header', 'footer', 'shop_product', 'shop_archive' );

	public const META = '_hexathemes_parts'; // on the skin page: type => post id, plus "menu" => nav menu id.
	public const MARK = '_hexathemes_part';  // on a part post: slug of the skin that made it.

	public const HOME = '_hexathemes_home';  // on a part or subpage: the skin page it belongs to.
	public const WAIT = '_hexathemes_wait';  // on a skin page: imported as a draft, the site still has its own header, footer and shop pages.

	public static function init(): void {
		add_action( 'transition_post_status', array( self::class, 'on_status' ), 10, 3 );
	}

	/** The skin page was published: from now on its header, footer and shop templates dress the whole site. */
	public static function on_status( $new, $old, $post ): void {
		if ( 'publish' !== $new || ! $post instanceof \WP_Post || ! get_post_meta( $post->ID, self::WAIT, true ) ) {
			return;
		}
		delete_post_meta( $post->ID, self::WAIT );
		$skin = Shop::skin( $post->ID );
		if ( ! $skin ) {
			return;
		}
		Shop::activate( $post->ID );
		foreach ( Pages::ids( $post->ID ) as $sub ) { // the menu links to them.
			if ( 'draft' === get_post_status( $sub ) ) {
				wp_publish_post( $sub );
			}
		}
		$known = get_post_meta( $post->ID, self::META, true );
		foreach ( $skin->parts() as $def ) {
			$id = absint( is_array( $known ) ? ( $known[ $def['type'] ] ?? 0 ) : 0 );
			if ( ! $id || ! get_post( $id ) || 'trash' === get_post_status( $id ) ) {
				continue;
			}
			delete_post_meta( $id, '_hxa_part_only' );
			self::meta( $id, $def );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) ); // also clears the list of headers and templates HexaAddOns keeps.
		}
	}

	private const CPT = array(
		'header'       => 'hexa_site_part',
		'footer'       => 'hexa_site_part',
		'shop_product' => 'hexa_shop_template',
		'shop_archive' => 'hexa_shop_template',
	);

	/** Why this skin's parts cannot be created here, or an empty string. */
	public static function problem( Skin $skin ): string {
		foreach ( $skin->parts() as $p ) {
			if ( ! post_type_exists( self::CPT[ $p['type'] ] ) ) {
				return 'hexa_site_part' === self::CPT[ $p['type'] ]
					? __( 'Switch on the "Header, footer & menu" module in HexaAddOns > Modules first.', 'hexathemes' )
					: __( 'Switch on the "WooCommerce" module in HexaAddOns > Modules first (WooCommerce must be active).', 'hexathemes' );
			}
		}
		return '';
	}

	/**
	 * Create or refresh the parts of a skin page.
	 *
	 * @param array<string,string> $values Panel values.
	 * @return array<string,string> Extra tokens for the skin's home page (page links).
	 */
	public static function sync( Skin $skin, array $values, int $page_id, bool $preview = false ): array {
		$defs = $skin->parts();
		if ( ! $defs || '' !== self::problem( $skin ) ) {
			return array();
		}
		$known = get_post_meta( $page_id, self::META, true );
		$known = is_array( $known ) ? $known : array();
		// A preview has no other pages yet: the menu and the page links all point to the preview page itself.
		$pages = $preview ? array_fill_keys( array_column( $skin->pages(), 'slug' ), $page_id ) : Pages::ensure( $skin, $page_id );
		$menu  = Shop::menu( $skin, $page_id, absint( $known['menu'] ?? 0 ), $pages );
		$values['menu_id'] = (string) $menu;
		foreach ( $pages as $slug => $pid ) {
			$values[ 'page_' . str_replace( '-', '_', $slug ) ] = (string) get_permalink( $pid ); // {{page_<slug>}}: link to another page of the skin.
		}
		$values['page_home'] = home_url( '/' );
		if ( ! $preview ) {
			Pages::fill( $skin, $values, $pages );
		}
		$wait = ! $preview && get_post_meta( $page_id, self::WAIT, true );
		$out  = array( 'menu' => $menu );
		foreach ( $defs as $def ) {
			if ( $preview && ! in_array( $def['type'], array( 'header', 'footer' ), true ) ) {
				continue;
			}
			$tree = Builder::build_layout( $skin->part_layout( $def['file'] ), $skin, $values );
			if ( ! $tree ) {
				continue;
			}
			$id = absint( $known[ $def['type'] ] ?? 0 );
			if ( ! $id || ! get_post( $id ) || 'trash' === get_post_status( $id ) ) {
				$id = (int) wp_insert_post(
					array(
						'post_type'   => self::CPT[ $def['type'] ],
						'post_status' => $wait && 'hexa_shop_template' === self::CPT[ $def['type'] ] ? 'draft' : 'publish',
						/* translators: 1: skin name, 2: part name (Header, Footer, ...) */
						'post_title'  => sprintf( __( '%1$s: %2$s', 'hexathemes' ), $skin->name(), $def['name'] ) . ( $preview ? ' (preview)' : '' ),
					)
				);
			}
			if ( ! $id ) {
				continue;
			}
			update_post_meta( $id, self::MARK, $skin->slug );
			update_post_meta( $id, self::HOME, $page_id );
			self::meta( $id, $def );
			if ( $preview || $wait ) { // shown on the skin's own pages only, whatever header the site uses.
				update_post_meta( $id, '_hxa_part_where', 'ids' );
				update_post_meta( $id, '_hxa_part_only', implode( ',', array_unique( array_merge( array( $page_id ), array_values( $pages ) ) ) ) );
			}
			Bridge::save( $id, $tree, 'default' );
			$out[ $def['type'] ] = $id;
		}
		update_post_meta( $page_id, self::META, $out );
		return array_diff_key( $values, array_flip( array_keys( (array) $skin->defaults() ) ) ); // the extra tokens: menu_id, page_<slug>.
	}

	/** The rules HexaAddOns reads: where a header or footer shows, which shop pages a template is for. */
	private static function meta( int $id, array $def ): void {
		switch ( $def['type'] ) {
			case 'header':
				update_post_meta( $id, '_hxa_part_type', 'header' );
				update_post_meta( $id, '_hxa_part_where', 'entire' );
				update_post_meta( $id, '_hxa_part_sticky', $def['sticky'] );
				break;
			case 'footer':
				update_post_meta( $id, '_hxa_part_type', 'footer' );
				update_post_meta( $id, '_hxa_part_where', 'entire' );
				break;
			case 'shop_product':
				update_post_meta( $id, '_hxa_shop_type', 'product' );
				update_post_meta( $id, '_hxa_shop_cats', '' );
				break;
			case 'shop_archive':
				update_post_meta( $id, '_hxa_shop_type', 'archive' );
				update_post_meta( $id, '_hxa_shop_cats', '' );
				break;
		}
	}

	/** @return array<int,int> Post ids of the parts of a skin page. */
	public static function ids( int $page_id ): array {
		$known = get_post_meta( $page_id, self::META, true );
		$ids   = array();
		foreach ( is_array( $known ) ? $known : array() as $type => $id ) {
			if ( 'menu' !== $type && absint( $id ) ) {
				$ids[] = absint( $id );
			}
		}
		return $ids;
	}

	/** Move the parts of a skin page to the trash (the site goes back to the theme's header, footer and shop pages). */
	public static function trash( int $page_id ): void {
		foreach ( self::ids( $page_id ) as $id ) {
			if ( '' !== (string) get_post_meta( $id, self::MARK, true ) ) {
				wp_trash_post( $id );
			}
		}
	}
}
