<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Sample photos shipped with a skin (skin.json "samples": field key => list of {file, alt}).
 *
 * On import (and for the preview) the photos are copied into the media library once, so WordPress makes its usual
 * sizes and srcset for them, and they fill the skin's empty image and gallery fields. Each copy is marked with the
 * post meta _hexathemes_sample ("<skin>/<file>"), so it is reused by later imports and can be removed again when no
 * page uses it. The files are WebP: small, and understood by every WordPress image editor and current browser.
 */
final class Samples {

	public const META = '_hexathemes_sample';

	/** Preview pages and imported skin pages (see Preview::META, Screen::META); literal so uninstall.php can use this class alone. */
	private const PREVIEW_META = '_hexathemes_preview';
	private const SKIN_META    = '_hexathemes_skin';

	/** @return array<string,array<int,array{file:string,alt:string}>> field key => photos */
	public static function of( Skin $skin ): array {
		$fields = $skin->fields();
		$out    = array();
		foreach ( (array) ( $skin->manifest['samples'] ?? array() ) as $key => $items ) {
			$type = $fields[ $key ]['type'] ?? '';
			if ( 'image' !== $type && 'gallery' !== $type ) {
				continue;
			}
			$list = array();
			foreach ( (array) $items as $item ) {
				$file = is_array( $item ) ? (string) ( $item['file'] ?? '' ) : (string) $item;
				if ( 1 !== preg_match( '#^images/[a-z0-9-]{1,60}\.(webp|jpg|jpeg|png)$#', $file ) || ! $skin->has_file( $file ) ) {
					continue;
				}
				$list[] = array(
					'file' => $file,
					'alt'  => is_array( $item ) ? $skin->content( (string) ( $item['alt'] ?? '' ) ) : '',
				);
			}
			if ( $list ) {
				$out[ (string) $key ] = 'image' === $type ? array( $list[0] ) : array_slice( $list, 0, 30 );
			}
		}
		return $out;
	}

	public static function has( Skin $skin ): bool {
		return (bool) self::of( $skin );
	}

	/**
	 * Put sample photos into the image and gallery fields that are still empty.
	 *
	 * @param array<string,string> $values Values.
	 * @return array<string,string>
	 */
	public static function fill( Skin $skin, array $values ): array {
		foreach ( self::of( $skin ) as $key => $items ) {
			if ( '' !== trim( (string) ( $values[ $key ] ?? '' ) ) ) {
				continue;
			}
			$ids = array();
			foreach ( $items as $item ) {
				$id = self::attachment( $skin, $item['file'], $item['alt'] );
				if ( $id ) {
					$ids[] = $id;
				}
			}
			if ( $ids ) {
				$values[ $key ] = implode( ',', $ids );
			}
		}
		return $values;
	}

	/** The media library copy of one sample photo, added on first use. 0 when it cannot be added. */
	public static function attachment( Skin $skin, string $file, string $alt ): int {
		$tag   = $skin->slug . '/' . $file;
		$found = get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'meta_key'         => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action, one row.
				'meta_value'       => $tag, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'           => 'ids',
				'numberposts'      => 1,
				'suppress_filters' => false,
			)
		);
		if ( $found && wp_attachment_is_image( (int) $found[0] ) ) {
			return (int) $found[0];
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$name = 'hexathemes-' . $skin->slug . '-' . basename( $file );
		$tmp  = wp_tempnam( $name );
		if ( ! $tmp || ! copy( $skin->dir . '/' . $file, $tmp ) ) {
			return 0;
		}
		$title = '' !== $alt ? $alt : $name;
		$id    = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $tmp,
			),
			0,
			$title
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		update_post_meta( $id, self::META, $tag );
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}
		return (int) $id;
	}

	/** @return array<int,int> Ids of every sample photo in the media library. */
	public static function all(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'meta_key'    => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery -- admin only.
					'fields'      => 'ids',
					'numberposts' => -1,
				)
			)
		);
	}

	/**
	 * Sample photos that no page or post uses: not in a skin page's values, not in any content (other than the
	 * hidden skin previews and revisions) and not a featured image.
	 *
	 * @return array<int,int>
	 */
	public static function unused(): array {
		global $wpdb;
		$all = self::all();
		if ( ! $all ) {
			return array();
		}
		$used = array();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- admin-only maintenance queries, nothing to cache.
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", self::SKIN_META ) ) as $raw ) {
			$m = maybe_unserialize( $raw );
			foreach ( (array) ( is_array( $m ) ? ( $m['values'] ?? array() ) : array() ) as $v ) {
				foreach ( explode( ',', (string) $v ) as $part ) {
					$used[ absint( $part ) ] = true;
				}
			}
		}
		// Hidden preview drafts do not count as "using" a picture. A preview that was published (a public skin demo) does: its pictures stay.
		$previews = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_status <> 'publish'", self::PREVIEW_META ) ) );
		$out      = array();
		foreach ( $all as $id ) {
			if ( isset( $used[ $id ] ) ) {
				continue;
			}
			$file = (string) get_post_meta( $id, '_wp_attached_file', true );
			$stem = '' !== $file ? pathinfo( $file, PATHINFO_FILENAME ) : '';
			// Pages that mention the file; hidden preview pages do not count as "used" (enough rows are read to skip them all).
			$users = '' === $stem ? array() : array_map(
				'intval',
				$wpdb->get_col(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_status <> 'auto-draft' AND post_content LIKE %s LIMIT %d",
						'%' . $wpdb->esc_like( $stem ) . '%',
						count( $previews ) + 1
					)
				)
			);
			if ( array_diff( $users, $previews ) ) {
				continue;
			}
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1", (string) $id ) ) ) {
				continue;
			}
			// Sample shop: product galleries and product category pictures.
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_product_image_gallery' AND CONCAT( ',', meta_value, ',' ) LIKE %s LIMIT 1", '%,' . (int) $id . ',%' ) )
				|| $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->termmeta} WHERE meta_key = 'thumbnail_id' AND meta_value = %s LIMIT 1", (string) $id ) ) ) {
				continue;
			}
			$out[] = $id;
		}
		// phpcs:enable
		return $out;
	}

	/** Delete the sample photos nothing uses. @return int How many were deleted. */
	public static function delete_unused(): int {
		$n = 0;
		foreach ( self::unused() as $id ) {
			if ( wp_delete_attachment( $id, true ) ) {
				++$n;
			}
		}
		return $n;
	}
}
