<?php
/**
 * Removes HexaThemes' own data. The pages created from skins are normal pages and are kept.
 *
 * @package HexaThemes
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Hidden skin preview pages (see HexaThemes\Preview).
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_hexathemes_preview', 'fields' => 'ids', 'numberposts' => -1 ) ) as $hexathemes_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
	wp_delete_post( (int) $hexathemes_id, true );
}

// Sample photos that no page uses any more (photos used on pages stay in the media library).
require_once __DIR__ . '/src/Samples.php';
\HexaThemes\Samples::delete_unused();

delete_post_meta_by_key( '_hexathemes_skin' );
delete_post_meta_by_key( '_hexathemes_extras' );

// The shop page remembered by shop skins (the page itself is kept).
delete_option( 'hexathemes_shop_page' );

// Which skin page each theme was made for (the themes themselves are kept: one of them may be the active theme).
delete_option( 'hexathemes_themes' );
delete_option( 'hexathemes_own' );

// The site's own saved versions of skin layouts ("Save as the skin's version").
delete_option( 'hexathemes_layouts' );
