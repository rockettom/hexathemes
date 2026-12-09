<?php
/**
 * Skin settings from the studio ("patch"), kept in uploads/hexathemes/studio/<slug>.json, applied to
 * HexaThemes skins through its hexathemes_skin_manifest / hexathemes_skin_layout filters.
 * Mirrored in hexathemes/tools/skins/studio.py, which applies the same file in the repository.
 *
 * @package HexaStudio
 */

namespace HexaStudio;

defined( 'ABSPATH' ) || exit;

final class Patch {

	public const LEVELS = array( 'required', 'recommended', 'optional' );

	public static function hook(): void {
		add_filter( 'hexathemes_skin_manifest', array( self::class, 'manifest' ), 10, 2 );
		add_filter( 'hexathemes_skin_layout', array( self::class, 'layout' ), 10, 2 );
	}

	public static function file( string $slug ): string {
		return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'hexathemes/studio/' . sanitize_key( $slug ) . '.json';
	}

	/** @return array<string,mixed>|null */
	public static function get( string $slug ): ?array {
		$file = self::file( $slug );
		if ( ! is_readable( $file ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- own file in uploads.
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data ) ? $data : null;
	}

	/** @param array<string,mixed> $patch */
	public static function put( string $slug, array $patch ): void {
		$file = self::file( $slug );
		wp_mkdir_p( dirname( $file ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- own file in uploads.
		file_put_contents( $file, wp_json_encode( $patch, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
	}

	public static function delete( string $slug ): void {
		wp_delete_file( self::file( $slug ) );
	}

	/** @param array<string,mixed> $m Manifest. */
	public static function manifest( $m, string $slug ) {
		$p = is_array( $m ) ? self::get( $slug ) : null;
		return $p ? self::apply( $m, $p ) : $m;
	}

	/** @param array<string,mixed> $layout Layout. */
	public static function layout( $layout, string $slug ) {
		$p = is_array( $layout ) ? self::get( $slug ) : null;
		return $p ? self::apply_layout( $layout, $p ) : $layout;
	}

	/**
	 * @param array<string,mixed> $m     Manifest.
	 * @param array<string,mixed> $patch Patch.
	 * @return array<string,mixed>
	 */
	public static function apply( array $m, array $patch ): array {
		$p  = (array) ( $patch['skin'] ?? array() );
		$tr = (array) ( $m['translations']['pl_PL'] ?? array() );
		foreach ( array( 'name', 'description', 'version', 'tier', 'template', 'page_type' ) as $k ) {
			if ( isset( $p[ $k ] ) && is_string( $p[ $k ] ) && '' !== $p[ $k ] ) {
				$m[ $k ] = $p[ $k ];
			}
		}
		foreach ( array( 'name', 'description' ) as $k ) {
			if ( ! empty( $p[ $k . '_pl' ] ) && is_string( $p[ $k . '_pl' ] ) ) {
				$tr[ (string) $m[ $k ] ] = $p[ $k . '_pl' ];
			}
		}
		if ( isset( $p['requires'] ) && is_array( $p['requires'] ) ) {
			$m['requires'] = array();
			foreach ( $p['requires'] as $r ) {
				$m['requires'][] = array(
					'name'     => (string) ( $r['name'] ?? '' ),
					'slug'     => (string) ( $r['slug'] ?? '' ),
					'file'     => (string) ( $r['file'] ?? '' ),
					'required' => 'required' === ( $r['level'] ?? '' ),
					'level'    => (string) ( $r['level'] ?? 'recommended' ),
					'reason'   => (string) ( $r['reason'] ?? '' ),
				);
				if ( ! empty( $r['reason_pl'] ) && ! empty( $r['reason'] ) ) {
					$tr[ (string) $r['reason'] ] = (string) $r['reason_pl'];
				}
			}
		}
		foreach ( array( 'fonts', 'type' ) as $k ) {
			if ( isset( $p[ $k ] ) && is_array( $p[ $k ] ) ) {
				$m[ $k ] = $p[ $k ];
			}
		}
		foreach ( (array) ( $p['defaults'] ?? array() ) as $key => $val ) {
			foreach ( (array) ( $m['fields'] ?? array() ) as $i => $f ) {
				if ( ( $f['key'] ?? '' ) === $key ) {
					$m['fields'][ $i ]['default'] = (string) $val;
				}
			}
		}
		if ( $tr ) {
			$m['translations']['pl_PL'] = $tr;
		}
		return $m;
	}

	/**
	 * Section order and hidden sections (top-level nodes, by their name).
	 *
	 * @param array<string,mixed> $layout Layout.
	 * @param array<string,mixed> $patch  Patch.
	 * @return array<string,mixed>
	 */
	public static function apply_layout( array $layout, array $patch ): array {
		$s = $patch['sections'] ?? null;
		if ( ! is_array( $s ) || ! isset( $layout['root'] ) || ! is_array( $layout['root'] ) ) {
			return $layout;
		}
		$order  = array_values( array_map( 'strval', (array) ( $s['order'] ?? array() ) ) );
		$hidden = array_map( 'strval', (array) ( $s['hidden'] ?? array() ) );
		$nodes  = array();
		foreach ( $layout['root'] as $i => $n ) {
			$name = self::section_name( $n, $i );
			if ( ! in_array( $name, $hidden, true ) ) {
				$pos     = array_search( $name, $order, true );
				$nodes[] = array( false === $pos ? 1000 + $i : (int) $pos, $i, $n );
			}
		}
		usort( $nodes, static fn( $a, $b ) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1] );
		$layout['root'] = array_column( $nodes, 2 );
		return $layout;
	}

	/** Name of a top-level section (the builder's node name), or "#<n>". */
	public static function section_name( $n, int $i ): string {
		$name = is_array( $n ) ? trim( (string) ( $n['name'] ?? '' ) ) : '';
		return '' !== $name ? $name : '#' . ( $i + 1 );
	}
}
