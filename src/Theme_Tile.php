<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The skin in use on Appearance > Themes: a tile next to the active theme, with a button to the skin settings.
 * It is only a tile in the list; the site keeps running its real theme.
 */
final class Theme_Tile {

	public static function init(): void {
		add_filter( 'wp_prepare_themes_for_js', array( self::class, 'add' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'style' ) );
	}

	/**
	 * @param mixed $themes Themes prepared for the screen.
	 * @return mixed
	 */
	public static function add( $themes ) {
		if ( ! is_array( $themes ) || ! current_user_can( Screen::CAP ) ) {
			return $themes;
		}
		if ( Theme::page() || Own::active() ) { // the skin is the active theme itself: only its button leads to our settings.
			$name = get_stylesheet();
			if ( isset( $themes[ $name ]['actions'] ) ) {
				$themes[ $name ]['actions']['customize'] = Screen::settings_url();
			}
			return $themes;
		}
		$id   = Screen::active();
		$skin = $id ? Shop::skin( $id ) : null;
		if ( ! $skin ) {
			return $themes;
		}
		$tile = array(
			'id'           => 'hexathemes-skin',
			'name'         => $skin->name(),
			'screenshot'   => array_filter( array( $skin->thumbnail_url() ) ),
			/* translators: %s: title of the page made from the skin */
			'description'  => $skin->description() . ' ' . sprintf( __( 'Page made from this skin: %s.', 'hexathemes' ), get_the_title( $id ) ),
			'author'       => 'HexaThemes',
			'authorAndUri' => 'HexaThemes',
			'version'      => $skin->version(),
			'tags'         => '',
			'parent'       => false,
			'active'       => true,
			'hasUpdate'    => false,
			'hasPackage'   => false,
			'update'       => false,
			'actions'      => array(
				'activate'  => null,
				'customize' => Screen::settings_url(),
				'delete'    => null,
			),
		);
		$out = array();
		foreach ( $themes as $key => $theme ) {
			$out[ $key ] = $theme;
			if ( ! empty( $theme['active'] ) ) {
				// Other keys the screen expects (compatibility, auto-updates...) come from the real theme, without its update controls.
				$out['hexathemes-skin']               = array_merge( $theme, $tile );
				$out['hexathemes-skin']['autoupdate'] = array(
					'enabled'   => false,
					'supported' => false,
					'forced'    => null,
				);
			}
		}
		return $out;
	}

	/** WordPress labels the first tiles "Active:"; ours says "Skin:". */
	public static function style( $hook ): void {
		if ( 'themes.php' !== $hook ) {
			return;
		}
		$label = (string) wp_json_encode( __( 'Skin:', 'hexathemes' ) . ' ', JSON_HEX_TAG | JSON_UNESCAPED_UNICODE );
		wp_register_style( 'hexathemes-tile', false, array(), HEXATHEMES_VERSION );
		wp_enqueue_style( 'hexathemes-tile' );
		wp_add_inline_style( 'hexathemes-tile', '.theme[data-slug="hexathemes-skin"] .theme-name span{font-size:0}.theme[data-slug="hexathemes-skin"] .theme-name span::before{content:' . $label . ';font-size:15px;font-weight:600}' );
	}
}
