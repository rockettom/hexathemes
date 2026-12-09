<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

/**
 * Contact forms of skins that use Contact Form 7 (field "form_shortcode").
 *
 * The skin's default shortcode only points at a placeholder form. On import and in the preview it is replaced by an
 * existing Contact Form 7 form of the site (the oldest published one; CF7 creates "Contact form 1" on activation).
 * HexaThemes never creates forms itself. Without any form the preview shows a static sample form (it sends nothing)
 * and an imported page leaves the form empty until a form is chosen in the skin panel.
 */
final class Forms {

	public const FIELD     = 'form_shortcode';
	public const SHORTCODE = 'hexathemes_sample_form';

	public static function init(): void {
		add_shortcode( self::SHORTCODE, array( self::class, 'sample' ) );
	}

	public static function cf7_active(): bool {
		return post_type_exists( 'wpcf7_contact_form' );
	}

	/** @return array<int,\WP_Post> Published CF7 forms, oldest first. */
	public static function all(): array {
		if ( ! self::cf7_active() ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'publish',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
			)
		);
	}

	public static function shortcode_for( \WP_Post $form ): string {
		$title = trim( str_replace( array( '"', '[', ']' ), '', $form->post_title ) );
		return '[contact-form-7 id="' . (int) $form->ID . '" title="' . $title . '"]';
	}

	/** True when the value names a CF7 form that does not exist (or CF7 is off), i.e. the page would show an error. */
	public static function is_broken( string $value ): bool {
		if ( 1 !== preg_match( '/\[contact-form-7\s[^\]]*\bid="?([0-9a-f]+)"?/i', $value, $m ) ) {
			return false;
		}
		if ( ! self::cf7_active() ) {
			return true;
		}
		foreach ( self::all() as $form ) {
			if ( (string) $form->ID === $m[1] || 0 === strpos( (string) get_post_meta( $form->ID, '_hash', true ), $m[1] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Point the skin's form at a real form of this site, or use the sample (preview) / nothing (import).
	 *
	 * @param array<string,string> $values Values.
	 * @return array<string,string>
	 */
	public static function fill( Skin $skin, array $values, bool $preview ): array {
		$fields = $skin->fields();
		if ( ! isset( $fields[ self::FIELD ] ) ) {
			return $values;
		}
		$value = (string) ( $values[ self::FIELD ] ?? '' );
		if ( $value !== $fields[ self::FIELD ]['default'] && ! self::is_broken( $value ) ) {
			return $values; // the user's own choice.
		}
		$forms                 = self::all();
		$values[ self::FIELD ] = $forms ? self::shortcode_for( $forms[0] ) : ( $preview ? '[' . self::SHORTCODE . ']' : '' );
		return $values;
	}

	/** Static sample form for the preview: looks like a contact form, sends nothing. */
	public static function sample(): string {
		$field = static function ( string $label, string $tag = 'input' ): string {
			$control = 'textarea' === $tag ? '<textarea rows="4" disabled></textarea>' : '<input type="text" disabled>';
			return '<p><label>' . esc_html( $label ) . '<br>' . $control . '</label></p>';
		};
		return '<div class="hxt-sample-form" style="display:grid;gap:4px">'
			. '<style>.hxt-sample-form input,.hxt-sample-form textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #d1d5db;border-radius:6px;background:#fff}.hxt-sample-form p{margin:0 0 10px}</style>'
			. $field( __( 'Your name', 'hexathemes' ) )
			. $field( __( 'Your email', 'hexathemes' ) )
			. $field( __( 'Your message', 'hexathemes' ), 'textarea' )
			. '<p><button type="button" disabled style="padding:10px 22px;border:0;border-radius:6px;background:#111827;color:#fff;opacity:.85">' . esc_html__( 'Send', 'hexathemes' ) . '</button></p>'
			. '<p style="font-size:13px;opacity:.7">' . esc_html__( 'Sample form shown in the preview only. After import, choose a Contact Form 7 form in the skin panel.', 'hexathemes' ) . '</p>'
			. '</div>';
	}
}
