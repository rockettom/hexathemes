<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The other pages of a multi-page ("site") skin (skin.json "pages"): About, Services, Contact and so on.
 * They are made together with the skin's home page, from pages/<name>.json with the same {{tokens}} and panel values,
 * and refreshed when the home page is regenerated. Which pages belong to which skin page is kept in META on the home page.
 */
final class Pages {

	public const META = '_hexathemes_pages';   // on the home page: slug => post id.
	public const MARK = '_hexathemes_subpage'; // on a made page: slug of the skin.

	/**
	 * Make the draft pages that do not exist yet (so that the menu can link to them).
	 *
	 * @return array<string,int> Page slug => post id.
	 */
	public static function ensure( Skin $skin, int $home ): array {
		$known = get_post_meta( $home, self::META, true );
		$known = is_array( $known ) ? $known : array();
		$out   = array();
		foreach ( $skin->pages() as $def ) {
			$id = absint( $known[ $def['slug'] ] ?? 0 );
			if ( ! $id || ! get_post( $id ) || 'trash' === get_post_status( $id ) ) {
				$id = (int) wp_insert_post(
					array(
						'post_type'   => 'page',
						'post_status' => 'draft',
						'post_title'  => $def['title'],
						'post_name'   => sanitize_title( $def['title'], $def['slug'] ),
					)
				);
			}
			if ( $id ) {
				update_post_meta( $id, self::MARK, $skin->slug );
				update_post_meta( $id, Parts::HOME, $home );
				$out[ $def['slug'] ] = $id;
			}
		}
		update_post_meta( $home, self::META, $out );
		return $out;
	}

	/**
	 * Build the content of the pages.
	 *
	 * @param array<string,string> $values Panel values.
	 * @param array<string,int>    $ids    Page slug => post id.
	 */
	public static function fill( Skin $skin, array $values, array $ids ): void {
		foreach ( $skin->pages() as $def ) {
			$id   = $ids[ $def['slug'] ] ?? 0;
			$tree = $id ? Builder::build_layout( $skin->part_layout( $def['file'] ), $skin, $values ) : null;
			if ( $tree ) {
				Bridge::save( (int) $id, $tree, $skin->template() );
			}
		}
	}

	/** @return array<string,int> Page slug => post id of a skin's home page. */
	public static function ids( int $home ): array {
		$known = get_post_meta( $home, self::META, true );
		$out   = array();
		foreach ( is_array( $known ) ? $known : array() as $slug => $id ) {
			if ( absint( $id ) && get_post( absint( $id ) ) ) {
				$out[ (string) $slug ] = absint( $id );
			}
		}
		return $out;
	}

	/** Move the pages of a skin to the trash. */
	public static function trash( int $home ): void {
		foreach ( self::ids( $home ) as $id ) {
			if ( '' !== (string) get_post_meta( $id, self::MARK, true ) ) {
				wp_trash_post( $id );
			}
		}
	}
}
