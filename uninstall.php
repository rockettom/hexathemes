<?php
/**
 * Removes HexaThemes' own data. The pages created from skins are normal pages and are kept.
 *
 * @package HexaThemes
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_post_meta_by_key( '_hexathemes_skin' );

// Hidden skin preview pages (see HexaThemes\Preview).
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_hexathemes_preview', 'fields' => 'ids', 'numberposts' => -1 ) ) as $hexathemes_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
	wp_delete_post( (int) $hexathemes_id, true );
}
