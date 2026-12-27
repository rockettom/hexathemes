<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Live preview of a skin before it is imported.
 *
 * Every skin gets one hidden draft page (post meta _hexathemes_preview = skin slug). Opening the preview rebuilds that
 * page from the skin's sample content and shows WordPress's normal draft preview, so the visitor sees the skin
 * exactly as HexaBuilder and the active theme will render it. Preview pages are hidden from the Pages list and are
 * removed when HexaThemes is uninstalled.
 */
final class Preview {

	public const META = '_hexathemes_preview';

	public static function init(): void {
		add_action( 'admin_post_hexathemes_preview', array( self::class, 'handle' ) );
		add_action( 'pre_get_posts', array( self::class, 'hide_from_lists' ) );
		add_action( 'wp_footer', array( self::class, 'bar' ) );
		add_filter( 'wp_count_posts', array( self::class, 'count' ), 10, 2 );
	}

	public static function url( Skin $skin ): string {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=hexathemes_preview&skin=' . rawurlencode( $skin->slug ) ), 'hexathemes_preview' );
		/**
		 * Address behind the "Preview" button of a skin.
		 *
		 * @param string $url  Address.
		 * @param Skin   $skin Skin.
		 */
		return (string) apply_filters( 'hexathemes_preview_url', $url, $skin );
	}

	public static function handle(): void {
		if ( ! current_user_can( Screen::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_preview' );
		$slug = isset( $_GET['skin'] ) ? sanitize_key( wp_unslash( $_GET['skin'] ) ) : '';
		$skin = Registry::ready( $slug, Screen::content_locale() );
		if ( is_wp_error( $skin ) ) {
			wp_die( esc_html( $skin->get_error_message() ), '', array( 'response' => 503, 'back_link' => true ) );
		}
		$vals = $skin ? Forms::fill( $skin, Samples::fill( $skin, $skin->defaults() ), true ) : array();
		$id   = $skin ? self::page_for( $skin ) : 0;
		if ( $skin && $id && 'onepage' !== $skin->page_type() ) { // shop and site skins: own header, footer and menu on the preview page.
			$vals += Parts::sync( $skin, $vals, $id, true );
		}
		$tree = $skin ? Builder::build( $skin, $vals ) : null;
		if ( $tree && Builder::locked( $skin, $vals ) ) {
			wp_die(
				esc_html__( 'HexaBuilder did not save the page: the skin uses PRO widgets that need an active HexaBuilder PRO licence (shop skins also an active HexaAddOns PRO licence). Activate the licence and try again.', 'hexathemes' ),
				'',
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
		$id   = $skin && $tree ? $id : 0;
		if ( ! $skin || ! $tree || ! $id || ! Bridge::save( $id, $tree, $skin->template() ) ) {
			wp_die( esc_html__( 'The preview could not be created.', 'hexathemes' ) );
		}
		wp_safe_redirect( (string) get_preview_post_link( $id ) );
		exit;
	}

	/** The hidden preview page of a skin, created on first use. */
	private static function page_for( Skin $skin ): int {
		$found = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'any',
				'meta_key'         => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action, one row.
				'meta_value'       => $skin->slug, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'           => 'ids',
				'numberposts'      => 1,
				'suppress_filters' => false,
			)
		);
		if ( $found ) {
			return (int) $found[0];
		}
		/* translators: %s: skin name */
		$title = sprintf( __( 'Skin preview: %s', 'hexathemes' ), $skin->name() );
		$id    = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => $title,
				'meta_input'  => array( self::META => $skin->slug ),
			),
			true
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/** Lists of HexaAddOns PRO that hold the headers, footers and shop templates of skins. */
	private const PART_LISTS = array( 'hexa_site_part', 'hexa_shop_template', 'hexa_card' );

	/** @return int[] Headers, footers and templates made only for previews. */
	private static function part_ids(): array {
		static $ids = null;
		if ( null === $ids ) {
			$ids = array();
			foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => self::META, 'fields' => 'ids', 'numberposts' => 100 ) ) as $page ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one admin list, a page per skin.
				$ids = array_merge( $ids, Parts::ids( (int) $page ) );
			}
		}
		return $ids;
	}

	/** The numbers above those lists ("All (4)") leave out the preview parts too. */
	public static function count( $counts, $type ) {
		if ( is_admin() && is_object( $counts ) && in_array( $type, self::PART_LISTS, true ) ) {
			$counts = clone $counts;
			foreach ( self::part_ids() as $id ) {
				$status = get_post_type( $id ) === $type ? (string) get_post_status( $id ) : '';
				if ( ! empty( $counts->$status ) ) {
					--$counts->$status;
				}
			}
		}
		return $counts;
	}

	/** Keep preview pages out of the admin Pages list, and their headers and footers out of the lists of templates. */
	public static function hide_from_lists( $query ): void {
		if ( ! is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return;
		}
		if ( in_array( $query->get( 'post_type' ), self::PART_LISTS, true ) ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), self::part_ids() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one admin list.
			return;
		}
		if ( 'page' !== $query->get( 'post_type' ) ) {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = array(
			'key'     => self::META,
			'compare' => 'NOT EXISTS',
		);
		$query->set( 'meta_query', $meta );
	}

	/** A bar on top of the preview: what this is, and Import / Back buttons. */
	public static function bar(): void {
		if ( ! is_preview() || ! current_user_can( Screen::CAP ) ) {
			return;
		}
		$slug = (string) get_post_meta( (int) get_queried_object_id(), self::META, true );
		$skin = '' !== $slug ? Registry::get( $slug ) : null;
		if ( ! $skin ) {
			return;
		}
		$off = count( Addons::missing( $skin ) );
		$can = ! Requirements::unmet( $skin ) && License::allows( $skin );
		echo '<div id="hexathemes-preview-bar" style="position:fixed;z-index:99999;left:50%;bottom:20px;transform:translateX(-50%);display:flex;flex-wrap:wrap;align-items:center;gap:12px;max-width:calc(100% - 24px);box-sizing:border-box;padding:10px 14px;border-radius:12px;background:#1d2327;color:#fff;font:14px/1.4 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.3)">';
		/* translators: %s: skin name */
		echo '<span>' . esc_html( sprintf( __( 'Preview of the skin "%s" with sample content.', 'hexathemes' ), $skin->name() ) );
		if ( $off ) {
			/* translators: %d: number of add-ons */
			echo '<br><small>' . esc_html( sprintf( _n( '%d add-on of the skin is off here, so the preview is simpler. Importing switches it on.', '%d add-ons of the skin are off here, so the preview is simpler. Importing switches them on.', $off, 'hexathemes' ), $off ) ) . '</small>';
		}
		echo '</span>';
		if ( $can ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0">';
			echo '<input type="hidden" name="action" value="hexathemes_import"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '"><input type="hidden" name="hexathemes_images" value="sample"><input type="hidden" name="hexathemes_addons" value="1">';
			wp_nonce_field( 'hexathemes_import' );
			echo '<button type="submit" style="cursor:pointer;border:0;border-radius:8px;padding:8px 14px;background:#2271b1;color:#fff;font:inherit;font-weight:600">' . esc_html__( 'Import as a new page', 'hexathemes' ) . '</button></form>';
		}
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . Screen::PAGE ) ) . '" style="color:#fff">' . esc_html__( 'Back to skins', 'hexathemes' ) . '</a>';
		echo '<button type="button" onclick="this.parentNode.remove()" aria-label="' . esc_attr__( 'Close', 'hexathemes' ) . '" style="cursor:pointer;border:0;background:none;color:#fff;font-size:18px;line-height:1">&times;</button>';
		echo '</div>';
	}

	/** Delete every preview page (uninstall). */
	public static function delete_all(): void {
		$ids = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'any',
				'meta_key'    => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
		foreach ( $ids as $id ) {
			foreach ( Parts::ids( (int) $id ) as $part ) {
				wp_delete_post( $part, true );
			}
			wp_delete_post( (int) $id, true );
		}
	}
}
