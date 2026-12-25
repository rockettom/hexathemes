<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Sample shop content of a shop skin (skin.json "demo"): product categories and products with the skin's CC0 photos,
 * so the shop pages are not empty. Everything it creates is marked with the meta _hexathemes_demo ("<skin>/<slug>"),
 * is created once (importing again reuses it) and can be deleted again with one button.
 */
final class Demo {

	public const META = '_hexathemes_demo';

	public static function available(): bool {
		return class_exists( '\WC_Product_Simple' ) && function_exists( 'wc_get_product' );
	}

	public static function has( Skin $skin ): bool {
		return $skin->demo()['products'] && self::available();
	}

	/** @return int Number of products now in the shop for this skin. */
	public static function import( Skin $skin ): int {
		if ( ! self::has( $skin ) ) {
			return 0;
		}
		$demo = $skin->demo();
		$cats = array();
		foreach ( $demo['categories'] as $c ) {
			$slug = sanitize_title( (string) ( $c['slug'] ?? '' ) );
			if ( '' === $slug || empty( $c['name'] ) ) {
				continue;
			}
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $term instanceof \WP_Term ) {
				$made = wp_insert_term( $skin->content( (string) $c['name'] ), 'product_cat', array( 'slug' => $slug, 'description' => $skin->content( (string) ( $c['description'] ?? '' ) ) ) );
				$term = is_wp_error( $made ) ? null : get_term( (int) $made['term_id'], 'product_cat' );
			}
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			update_term_meta( $term->term_id, self::META, $skin->slug . '/' . $slug );
			if ( ! empty( $c['image'] ) && ! absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) ) ) {
				$img = Samples::attachment( $skin, (string) $c['image'], $skin->content( (string) ( $c['alt'] ?? '' ) ) );
				if ( $img ) {
					update_term_meta( $term->term_id, 'thumbnail_id', $img );
				}
			}
			$cats[ $slug ] = (int) $term->term_id;
		}
		$n = 0;
		foreach ( $demo['products'] as $p ) {
			$n += self::product( $skin, (array) $p, $cats ) ? 1 : 0;
		}
		return $n;
	}

	/** @param array<string,int> $cats Category slug => id. */
	private static function product( Skin $skin, array $p, array $cats ): int {
		$slug = sanitize_title( (string) ( $p['slug'] ?? '' ) );
		if ( '' === $slug || empty( $p['name'] ) ) {
			return 0;
		}
		$tag   = $skin->slug . '/' . $slug;
		$found = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => self::META, 'meta_value' => $tag, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
		if ( $found && 'trash' !== get_post_status( (int) $found[0] ) ) {
			return (int) $found[0];
		}
		$variable = 'variable' === ( $p['type'] ?? '' ) && ! empty( $p['options'] );
		$prod     = $variable ? new \WC_Product_Variable() : new \WC_Product_Simple();
		$prod->set_name( $skin->content( (string) $p['name'] ) );
		$prod->set_slug( $slug );
		$prod->set_status( 'publish' );
		$prod->set_catalog_visibility( 'visible' );
		$prod->set_short_description( $skin->content( (string) ( $p['short'] ?? '' ) ) );
		$prod->set_description( $skin->content( (string) ( $p['desc'] ?? '' ) ) );
		$prod->set_featured( ! empty( $p['featured'] ) );
		$prod->set_sku( strtoupper( substr( $skin->slug, 0, 3 ) ) . '-' . strtoupper( substr( md5( $slug ), 0, 5 ) ) );
		if ( ! $variable ) {
			$prod->set_regular_price( (string) ( $p['price'] ?? '10' ) );
			if ( ! empty( $p['sale'] ) ) {
				$prod->set_sale_price( (string) $p['sale'] );
			}
			$prod->set_manage_stock( false );
			$prod->set_stock_status( empty( $p['out_of_stock'] ) ? 'instock' : 'outofstock' );
		}
		$cat_ids = array();
		foreach ( (array) ( $p['cats'] ?? array() ) as $c ) {
			if ( isset( $cats[ $c ] ) ) {
				$cat_ids[] = $cats[ $c ];
			}
		}
		$prod->set_category_ids( $cat_ids );
		if ( ! empty( $p['image'] ) ) {
			$prod->set_image_id( Samples::attachment( $skin, (string) $p['image'], $skin->content( (string) ( $p['alt'] ?? $p['name'] ) ) ) );
		}
		$gallery = array();
		foreach ( (array) ( $p['gallery'] ?? array() ) as $g ) {
			$id = Samples::attachment( $skin, (string) ( $g['file'] ?? '' ), $skin->content( (string) ( $g['alt'] ?? '' ) ) );
			if ( $id ) {
				$gallery[] = $id;
			}
		}
		$prod->set_gallery_image_ids( $gallery );

		$attrs = array();
		if ( $variable ) {
			$a = new \WC_Product_Attribute();
			$a->set_name( $skin->content( (string) ( $p['option_name'] ?? 'Size' ) ) );
			$a->set_options( array_map( static fn( $o ) => $skin->content( (string) $o ), (array) $p['options'] ) );
			$a->set_position( 0 );
			$a->set_visible( true );
			$a->set_variation( true );
			$attrs[] = $a;
		}
		$pos = 1;
		foreach ( (array) ( $p['attributes'] ?? array() ) as $name => $value ) {
			$a = new \WC_Product_Attribute();
			$a->set_name( $skin->content( (string) $name ) );
			$a->set_options( array( $skin->content( (string) $value ) ) );
			$a->set_position( $pos++ );
			$a->set_visible( true );
			$a->set_variation( false );
			$attrs[] = $a;
		}
		$prod->set_attributes( $attrs );
		$pid = (int) $prod->save();
		if ( ! $pid ) {
			return 0;
		}
		update_post_meta( $pid, self::META, $tag );
		if ( $variable ) {
			$name = $skin->content( (string) ( $p['option_name'] ?? 'Size' ) );
			foreach ( array_values( (array) $p['options'] ) as $i => $opt ) {
				$v = new \WC_Product_Variation();
				$v->set_parent_id( $pid );
				$v->set_attributes( array( sanitize_title( $name ) => $skin->content( (string) $opt ) ) );
				$v->set_regular_price( (string) ( $p['prices'][ $i ] ?? $p['prices'][0] ?? '10' ) );
				$v->set_manage_stock( false );
				$v->set_stock_status( 'instock' );
				$v->save();
			}
			\WC_Product_Variable::sync( $pid );
		}
		foreach ( (array) ( $p['reviews'] ?? array() ) as $r ) {
			wp_insert_comment(
				array(
					'comment_post_ID'      => $pid,
					'comment_author'       => $skin->content( (string) ( $r['author'] ?? 'Customer' ) ),
					'comment_author_email' => 'sample@example.invalid',
					'comment_content'      => $skin->content( (string) ( $r['text'] ?? '' ) ),
					'comment_type'         => 'review',
					'comment_approved'     => 1,
					'comment_meta'         => array( 'rating' => max( 1, min( 5, (int) ( $r['rating'] ?? 5 ) ) ), 'verified' => 1 ),
				)
			);
		}
		if ( ! empty( $p['reviews'] ) && class_exists( '\WC_Comments' ) ) {
			\WC_Comments::clear_transients( $pid );
		}
		return $pid;
	}

	/** @return array{products:int,categories:int} What the sample shop holds now. */
	public static function count(): array {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- admin-only counts.
		return array(
			'products'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = 'product' AND p.post_status <> 'trash'", self::META ) ),
			'categories' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->termmeta} tm JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id WHERE tm.meta_key = %s AND tt.taxonomy = 'product_cat'", self::META ) ),
		);
		// phpcs:enable
	}

	/** Delete the sample products (with their reviews) and categories. */
	public static function delete(): int {
		$n   = 0;
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => self::META, 'fields' => 'ids', 'numberposts' => -1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
		foreach ( $ids as $id ) {
			foreach ( get_children( array( 'post_parent' => $id, 'post_type' => 'product_variation', 'fields' => 'ids' ) ) as $v ) {
				wp_delete_post( (int) $v, true );
			}
			$n += wp_delete_post( (int) $id, true ) ? 1 : 0;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- admin action.
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key = %s", self::META ) ) as $term ) {
			if ( get_term( (int) $term, 'product_cat' ) instanceof \WP_Term ) {
				wp_delete_term( (int) $term, 'product_cat' );
			}
		}
		return $n;
	}
}
