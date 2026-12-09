<?php
/**
 * Removes HexaThemes' own data. The pages created from skins are normal pages and are kept.
 *
 * @package HexaThemes
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_post_meta_by_key( '_hexathemes_skin' );
