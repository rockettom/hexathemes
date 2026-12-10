<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * The "HexaThemes PRO" tile at the end of the skin list.
 *
 * Shown in the free build and in the PRO build while no licence is active; hidden once PRO is active.
 * The button opens the Freemius checkout (PRO build: the SDK's own upgrade page; free build: the hosted checkout,
 * which needs the plan id). Without a known URL the tile still informs, just without a button.
 */
final class Upsell {

	public const PRODUCT_ID = 48392;

	/** Freemius plan id of the PRO plan (Freemius dashboard > Plans). 0 = not set yet. */
	public const PLAN_ID = 85578;

	/**
	 * Master switch for the tile. Off until the first PRO skins are released and PLAN_ID is set:
	 * the tile must not promise skins that do not exist yet (HexaApp rule; also a WordPress.org review risk).
	 */
	public const ENABLED = false;

	public static function visible(): bool {
		/** Filters whether the "HexaThemes PRO" tile is shown. */
		return (bool) apply_filters( 'hexathemes_show_pro_tile', self::ENABLED && ! License::allows_pro() );
	}

	public static function url(): string {
		$url = '';
		if ( License::is_premium_build() && method_exists( hexathemes_fs(), 'get_upgrade_url' ) ) {
			$url = (string) hexathemes_fs()->get_upgrade_url();
		} elseif ( self::PLAN_ID > 0 ) {
			$url = 'https://checkout.freemius.com/product/' . self::PRODUCT_ID . '/plan/' . self::PLAN_ID . '/';
		}
		/** Filters the URL of the "Get HexaThemes PRO" button (empty = no button). */
		return (string) apply_filters( 'hexathemes_pro_url', $url );
	}

	public static function render(): void {
		if ( ! self::visible() ) {
			return;
		}
		$points = array(
			__( 'More skins for more kinds of business, added with updates', 'hexathemes' ),
			__( 'Richer pages: price tables, tabs, testimonials, FAQ and post grids from HexaBuilder PRO', 'hexathemes' ),
			__( 'Every skin keeps its own settings panel, preview and sample photos', 'hexathemes' ),
			__( 'Updates and support for a year', 'hexathemes' ),
		);
		$url = self::url();
		echo '<div class="hxt-card hxt-card--skin hxt-card--pro">';
		echo '<div class="hxt-thumb hxt-pro__head"><span class="hxt-pro__badge">PRO</span><span class="hxt-pro__title">' . esc_html__( 'More skins, more possibilities', 'hexathemes' ) . '</span></div>';
		echo '<h3>HexaThemes PRO</h3>';
		echo '<p>' . esc_html__( 'Upgrade to PRO for skins with more sections and features, built on HexaBuilder PRO widgets.', 'hexathemes' ) . '</p>';
		echo '<ul class="hxt-pro__list">';
		foreach ( $points as $p ) {
			echo '<li>' . esc_html( $p ) . '</li>';
		}
		echo '</ul>';
		echo '<p class="description">' . esc_html__( 'PRO skins need HexaBuilder PRO. Free skins keep working without it.', 'hexathemes' ) . '</p>';
		if ( '' !== $url ) {
			echo '<div class="hxt-pro__actions"><a class="button button-primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get HexaThemes PRO', 'hexathemes' ) . '</a>';
			if ( '' !== License::account_url() ) {
				echo '<a class="button" href="' . esc_url( License::account_url() ) . '">' . esc_html__( 'I have a licence', 'hexathemes' ) . '</a>';
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
