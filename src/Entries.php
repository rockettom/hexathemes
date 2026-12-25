<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Sample posts and events of a multi-page skin (skin.json "demo": post_categories, posts, events), so its lists, filters
 * and calendars are not empty. Like the sample shop (Demo): everything is marked with the meta _hexathemes_demo
 * ("<skin>/<slug>"), made once and deleted with one button.
 *
 * The layouts reach them through tokens: {{term_<slug>}} ("category:12", for the Loop widget; empty while the category
 * does not exist) and {{events_ready}} ("1" when the site has an event).
 */
final class Entries {

	public static function has( Skin $skin ): bool {
		$e = $skin->entries();
		return $e['posts'] || $e['events'];
	}

	/** @return array<string,string> */
	public static function tokens( Skin $skin ): array {
		$out = array();
		foreach ( $skin->entries()['categories'] as $c ) {
			$slug = sanitize_title( (string) ( $c['slug'] ?? '' ) );
			$term = self::term( $skin, $slug );
			$out[ 'term_' . str_replace( '-', '_', $slug ) ] = $term ? 'category:' . $term : '';
			$link = $term ? get_term_link( $term, 'category' ) : '';
			$out[ 'term_url_' . str_replace( '-', '_', $slug ) ] = is_string( $link ) ? $link : '';
		}
		$n                   = post_type_exists( 'hexa_event' ) ? (int) ( wp_count_posts( 'hexa_event' )->publish ?? 0 ) : 0;
		$out['events_ready'] = $n ? '1' : '';
		return $out;
	}

	/** Category made for the skin, 0 when there is none. */
	private static function term( Skin $skin, string $slug ): int {
		$found = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'meta_key' => Demo::META, 'meta_value' => $skin->slug . '/' . $slug, 'fields' => 'ids', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
		return is_array( $found ) && $found ? (int) $found[0] : 0;
	}

	public static function import( Skin $skin ): void {
		$e    = $skin->entries();
		$cats = array();
		foreach ( $e['categories'] as $c ) {
			$slug = sanitize_title( (string) ( $c['slug'] ?? '' ) );
			if ( '' === $slug || empty( $c['name'] ) ) {
				continue;
			}
			$id = self::term( $skin, $slug );
			if ( ! $id ) {
				$parent = $cats[ (string) ( $c['parent'] ?? '' ) ] ?? 0;
				$made   = wp_insert_term( $skin->content( (string) $c['name'] ), 'category', array( 'slug' => $skin->slug . '-' . $slug, 'parent' => $parent, 'description' => $skin->content( (string) ( $c['description'] ?? '' ) ) ) );
				$id     = is_wp_error( $made ) ? 0 : (int) $made['term_id'];
				if ( ! $id ) {
					continue; // the site has its own category of that name: it is left alone.
				}
				update_term_meta( $id, Demo::META, $skin->slug . '/' . $slug );
			}
			$cats[ $slug ] = $id;
		}
		foreach ( $e['posts'] as $i => $p ) {
			self::entry( $skin, (array) $p, 'post', $cats, (int) $i );
		}
		if ( post_type_exists( 'hexa_event' ) && class_exists( '\HexaAddOns\Pro\Events\Events' ) ) {
			foreach ( $e['events'] as $i => $p ) {
				self::entry( $skin, (array) $p, 'hexa_event', array(), (int) $i );
			}
		}
	}

	/** @param array<string,int> $cats Category slug => id. */
	private static function entry( Skin $skin, array $p, string $type, array $cats, int $i ): void {
		$slug = sanitize_title( (string) ( $p['slug'] ?? '' ) );
		if ( '' === $slug || empty( $p['title'] ) ) {
			return;
		}
		$tag   = $skin->slug . '/' . $slug;
		$found = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => Demo::META, 'meta_value' => $tag, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
		if ( $found ) {
			return;
		}
		$title = $skin->content( (string) $p['title'] );
		$body  = '';
		foreach ( (array) ( $p['text'] ?? array() ) as $par ) {
			$body .= "<!-- wp:paragraph -->\n<p>" . esc_html( $skin->content( (string) $par ) ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		$id = wp_insert_post(
			array(
				'post_type'     => $type,
				'post_status'   => 'publish',
				'post_title'    => $title,
				'post_name'     => sanitize_title( $title, $slug ),
				'post_excerpt'  => $skin->content( (string) ( $p['excerpt'] ?? '' ) ),
				'post_content'  => $body,
				'post_date'     => wp_date( 'Y-m-d H:i:s', time() - 60 * ( $i + 1 ) ), // the first one in the list is the newest.
				'post_category' => array_values( array_intersect_key( $cats, array_flip( (array) ( $p['cats'] ?? array() ) ) ) ),
				'meta_input'    => array( Demo::META => $tag ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return;
		}
		if ( ! empty( $p['image'] ) ) {
			$img = Samples::attachment( $skin, (string) $p['image'], $skin->content( (string) ( $p['alt'] ?? $p['title'] ) ) );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
		}
		foreach ( (array) ( $p['meta'] ?? array() ) as $key => $value ) {
			update_post_meta( $id, sanitize_key( (string) $key ), $skin->content( (string) $value ) );
		}
		if ( 'hexa_event' === $type ) {
			$in        = array_map( static fn( $v ) => is_string( $v ) ? $skin->content( $v ) : $v, (array) ( $p['event'] ?? array() ) );
			$in['day'] = wp_date( 'Y-m-d', time() + DAY_IN_SECONDS * max( 1, (int) ( $p['in_days'] ?? 7 ) ) );
			\HexaAddOns\Pro\Events\Events::store( $id, $in );
		}
	}

	/** @return int Sample posts and events on the site. */
	public static function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type IN ( 'post', 'hexa_event' ) AND p.post_status <> 'trash'", Demo::META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- admin-only count.
	}

	/** Delete the sample posts and events, and the sample categories nothing else uses. */
	public static function delete(): void {
		// The type of events is registered only while their module is on: with "any" they would be missed.
		foreach ( array( 'post', 'hexa_event' ) as $type ) {
			foreach ( get_posts( array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'meta_key' => Demo::META, 'fields' => 'ids', 'numberposts' => -1 ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
				wp_delete_post( (int) $id, true );
			}
		}
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'meta_key' => Demo::META, 'meta_compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- admin action.
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$own = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'cat' => $term->term_id, 'fields' => 'ids', 'numberposts' => 1 ) );
			if ( ! $own ) {
				wp_delete_term( $term->term_id, 'category' );
			}
		}
	}
}
