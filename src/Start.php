<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * HexaThemes on the HexaBuilder > Start screen: the three steps become "choose a skin, fill in your details, publish".
 */
final class Start {

	public static function init(): void {
		add_filter( 'hexa_products', array( self::class, 'product' ) );
		add_filter( 'hexa_start_steps', array( self::class, 'steps' ) );
	}

	public static function product( $list ): array {
		$list  = is_array( $list ) ? $list : array();
		$pro   = License::is_premium_build();
		$ours  = array(
			'name'    => 'HexaThemes' . ( $pro ? ' PRO' : '' ),
			'version' => HEXATHEMES_VERSION,
			'licence' => $pro ? License::status()['state'] : '',
			'url'     => License::account_url(),
			/* translators: %d: number of skins */
			'note'    => sprintf( _n( '%d ready-made skin.', '%d ready-made skins.', count( Registry::all() ), 'hexathemes' ), count( Registry::all() ) ),
		);
		return array_merge( array_slice( $list, 0, 1, true ), array( 'hexathemes' => $ours ), array_slice( $list, 1, null, true ) );
	}

	/** @return array<int,array<string,mixed>> */
	public static function steps( $steps ): array {
		$page = Screen::active();
		$live = $page && 'publish' === get_post_status( $page );
		$meta = $page ? get_post_meta( $page, Screen::META, true ) : array();
		$skin = $page ? Shop::skin( $page ) : null;
		// Something in the panel differs from what the skin came with (photos and the form are filled in by us).
		$own = false;
		foreach ( $skin ? $skin->fields() : array() as $key => $field ) {
			if ( in_array( $field['type'], array( 'text', 'textarea', 'email', 'url', 'color' ), true ) && Forms::FIELD !== $key ) {
				$own = $own || (string) ( $meta['values'][ $key ] ?? $field['default'] ) !== $field['default'];
			}
		}
		return array(
			array(
				'title'  => __( 'Choose a skin', 'hexathemes' ),
				'text'   => $skin ? sprintf( /* translators: %s: skin name */ __( 'You use: %s.', 'hexathemes' ), $skin->name() ) : __( 'A skin is a ready-made page or a whole site. Look at the previews and import the one you like.', 'hexathemes' ),
				'done'   => $page > 0,
				'button' => $page ? __( 'See other skins', 'hexathemes' ) : __( 'Choose a skin', 'hexathemes' ),
				'url'    => admin_url( 'admin.php?page=' . Screen::PAGE ),
			),
			array(
				'title'  => __( 'Fill in your details', 'hexathemes' ),
				'text'   => __( 'Logo, company name, texts, contact details and colours, all in one form.', 'hexathemes' ),
				'done'   => $own,
				'button' => __( 'Open the form', 'hexathemes' ),
				'url'    => $page ? Screen::settings_url() : '',
			),
			array(
				'title'  => __( 'Publish', 'hexathemes' ),
				'text'   => $live ? __( 'Your page is on the site.', 'hexathemes' ) : __( 'Check the page on a computer and a phone. "Publish and use as the theme of the site" is above the form.', 'hexathemes' ),
				'done'   => $live,
				'button' => $live ? __( 'View the page', 'hexathemes' ) : __( 'Go to publishing', 'hexathemes' ),
				'url'    => $live ? (string) get_permalink( $page ) : ( $page ? Screen::settings_url() : '' ),
			),
		);
	}
}
