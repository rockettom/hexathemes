<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The extra layouts of a shop or site skin (skin.json "parts"): the site's header and footer, the product and shop page
 * templates, the card of posts in lists ({{card_id}}) and the templates of single posts, archives and the 404 page.
 * They are HexaBuilder layouts stored by HexaAddOns PRO (Header & footer, Shop templates, Loop, Site templates), built from
 * parts/<name>.json with the same {{tokens}} and panel values as the skin's page, and refreshed whenever the page
 * is regenerated. Which of them belong to which skin page is kept in the page's meta (self::META).
 */
final class Parts {

	/** Part types and the HexaAddOns post types that hold them. */
	public const TYPES = array( 'card', 'header', 'footer', 'shop_product', 'shop_archive', 'post_single', 'post_archive', 'not_found' );

	public const META = '_hexathemes_parts'; // on the skin page: type => post id, plus "menu" => nav menu id.
	public const MARK = '_hexathemes_part';  // on a part post: slug of the skin that made it.

	public const HOME = '_hexathemes_home';  // on a part or subpage: the skin page it belongs to.
	public const WAIT = '_hexathemes_wait';  // on a skin page: imported as a draft, the site still has its own header, footer and shop pages.

	public static function init(): void {
		add_action( 'transition_post_status', array( self::class, 'on_status' ), 10, 3 );
		add_action( 'before_delete_post', array( Addons::class, 'remove' ) ); // deleted for good without the trash.
	}

	/** The skin page was published: from now on its header, footer and shop templates dress the whole site. */
	public static function on_status( $new, $old, $post ): void {
		if ( 'trash' === $new && $post instanceof \WP_Post && metadata_exists( 'post', $post->ID, Addons::META ) ) {
			Addons::remove( $post->ID ); // also from the list of pages, not only from the skin screen.
			return;
		}
		if ( 'publish' !== $new || ! $post instanceof \WP_Post || ! get_post_meta( $post->ID, self::WAIT, true ) ) {
			if ( 'publish' === $new && 'publish' !== $old && $post instanceof \WP_Post && 'page' === $post->post_type ) {
				$skin = metadata_exists( 'post', $post->ID, Addons::META ) ? Shop::skin( $post->ID ) : null; // a one-page skin.
				if ( $skin ) {
					self::extras( $skin, $post->ID );
				}
			}
			return;
		}
		if ( Theme::page() && Theme::page() !== $post->ID ) {
			return; // another skin is the theme of the site: this one keeps waiting until it becomes the theme.
		}
		self::dress( $post->ID );
	}

	/** Give the whole site the header, footer, templates and subpages of a skin page that was waiting. */
	private static function dress( int $page_id ): void {
		$skin = Shop::skin( $page_id );
		delete_post_meta( $page_id, self::WAIT );
		if ( ! $skin ) {
			return;
		}
		self::extras( $skin, $page_id );
		Shop::activate( $page_id );
		foreach ( Pages::ids( $page_id ) as $sub ) { // the menu links to them.
			if ( 'draft' === get_post_status( $sub ) ) {
				// A draft may carry the address of a page the site already has ("contact"); wp_publish_post() would keep it.
				wp_update_post(
					array(
						'ID'          => $sub,
						'post_status' => 'publish',
						'post_name'   => wp_unique_post_slug( (string) get_post_field( 'post_name', $sub ), $sub, 'publish', 'page', 0 ),
					)
				);
			}
		}
		$known = get_post_meta( $page_id, self::META, true );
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

	/** The skin became the theme of the site: only its own header, footer and templates stay on, those of other skins become drafts. */
	public static function only( int $page_id ): void {
		if ( get_post_meta( $page_id, self::WAIT, true ) ) {
			self::dress( $page_id );
		}
		foreach ( get_posts( array( 'post_type' => array_values( array_unique( self::CPT ) ), 'post_status' => array( 'publish', 'draft' ), 'meta_key' => self::MARK, 'fields' => 'ids', 'numberposts' => -1 ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only when the theme changes.
			$home = absint( get_post_meta( $id, self::HOME, true ) );
			// Parts of previews and of waiting skins show on their own pages only, and cards nowhere by themselves.
			if ( ! $home || 'hexa_card' === get_post_type( $id ) || metadata_exists( 'post', $home, Preview::META ) || get_post_meta( $home, self::WAIT, true ) ) {
				continue;
			}
			$status = $home === $page_id ? 'publish' : 'draft';
			if ( get_post_status( $id ) !== $status ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
			}
		}
	}

	/** Site-wide settings of add-ons, if the person asked for them on import. */
	private static function extras( Skin $skin, int $page_id ): void {
		if ( ! metadata_exists( 'post', $page_id, Addons::META ) ) {
			return;
		}
		$meta = get_post_meta( $page_id, Screen::META, true );
		Addons::apply( $skin, (array) ( is_array( $meta ) ? ( $meta['values'] ?? array() ) : array() ), $page_id );
	}

	private const CPT = array(
		'header'       => 'hexa_site_part',
		'footer'       => 'hexa_site_part',
		'shop_product' => 'hexa_shop_template',
		'shop_archive' => 'hexa_shop_template',
		'card'         => 'hexa_card',
		'post_single'  => 'hexa_site_template',
		'post_archive' => 'hexa_site_template',
		'not_found'    => 'hexa_site_template',
	);

	/** Parts a skin can do without: left out while their module (Loop, Site templates) is off. */
	private const OPTIONAL = array( 'hexa_card', 'hexa_site_template' );

	/** Why this skin's parts cannot be created here, or an empty string. */
	public static function problem( Skin $skin ): string {
		foreach ( $skin->parts() as $p ) {
			if ( ! post_type_exists( self::CPT[ $p['type'] ] ) && ! in_array( self::CPT[ $p['type'] ], self::OPTIONAL, true ) ) {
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
		$menu  = Shop::menu( $skin, $page_id, absint( $known['menu'] ?? 0 ), $pages, $preview );
		$values['menu_id'] = (string) $menu;
		foreach ( $pages as $slug => $pid ) {
			$values[ 'page_' . str_replace( '-', '_', $slug ) ] = (string) get_permalink( $pid ); // {{page_<slug>}}: link to another page of the skin.
		}
		$values['page_home'] = home_url( '/' );
		$values              = array_merge( $values, Entries::tokens( $skin ) );
		$values['card_id']   = '0';
		$wait = ! $preview && get_post_meta( $page_id, self::WAIT, true );
		$out  = array( 'menu' => $menu );
		usort( $defs, static fn( $a, $b ) => ( 'card' === $b['type'] ) <=> ( 'card' === $a['type'] ) ); // the other parts need its id.
		foreach ( $defs as $def ) {
			if ( ( $preview && ! in_array( $def['type'], array( 'header', 'footer', 'card' ), true ) ) || ! post_type_exists( self::CPT[ $def['type'] ] ) ) {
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
						'post_status' => $wait && in_array( self::CPT[ $def['type'] ], array( 'hexa_shop_template', 'hexa_site_template' ), true ) ? 'draft' : 'publish',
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
			if ( ( $preview || $wait ) && 'hexa_site_part' === self::CPT[ $def['type'] ] ) { // shown on the skin's own pages only, whatever header the site uses.
				update_post_meta( $id, '_hxa_part_where', 'ids' );
				update_post_meta( $id, '_hxa_part_only', implode( ',', array_unique( array_merge( array( $page_id ), array_values( $pages ) ) ) ) );
			}
			Bridge::save( $id, $tree, 'default' );
			$out[ $def['type'] ] = $id;
			if ( 'card' === $def['type'] ) {
				$values['card_id'] = (string) $id;
			}
		}
		if ( ! $preview ) {
			Pages::fill( $skin, $values, $pages );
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
			case 'card':
				update_post_meta( $id, '_hxa_card_type', 'post' );
				break;
			case 'post_single':
				update_post_meta( $id, '_hxa_tpl_for', 'one:post' );
				break;
			case 'post_archive':
				update_post_meta( $id, '_hxa_tpl_for', 'tax:category' );
				update_post_meta( $id, '_hxa_tpl_terms', '' );
				break;
			case 'not_found':
				update_post_meta( $id, '_hxa_tpl_for', '404' );
				break;
		}
	}

	/**
	 * The tokens the parts and other pages of a skin page were built with (menu, links to the pages, entries, card),
	 * as sync() sets them. Used to tell a value edited in the builder from one the skin made.
	 *
	 * @return array<string,string>
	 */
	public static function tokens( Skin $skin, int $page_id ): array {
		$known  = get_post_meta( $page_id, self::META, true );
		$known  = is_array( $known ) ? $known : array();
		$values = array( 'menu_id' => (string) absint( $known['menu'] ?? 0 ) );
		foreach ( Pages::ids( $page_id ) as $slug => $pid ) {
			$values[ 'page_' . str_replace( '-', '_', $slug ) ] = (string) get_permalink( $pid );
		}
		$values['page_home'] = home_url( '/' );
		$values              = array_merge( $values, Entries::tokens( $skin ) );
		$values['card_id']   = (string) absint( $known['card'] ?? 0 );
		return $values;
	}

	/** @return array<string,int> Part type => post id of the parts of a skin page. */
	public static function by_type( int $page_id ): array {
		$known = get_post_meta( $page_id, self::META, true );
		$out   = array();
		foreach ( is_array( $known ) ? $known : array() as $type => $id ) {
			if ( 'menu' !== $type && absint( $id ) && get_post( absint( $id ) ) && 'trash' !== get_post_status( absint( $id ) ) ) {
				$out[ (string) $type ] = absint( $id );
			}
		}
		return $out;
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
