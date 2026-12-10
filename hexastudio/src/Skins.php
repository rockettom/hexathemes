<?php
/**
 * Skins module: settings of HexaThemes skins (name, Free/PRO, page template, page type, plugins, fonts,
 * type scale, default panel content, section order and visibility). Saved settings apply on this site
 * at once (Patch); "Pobierz zmiany" makes one file for the HexaThemes repository
 * (python3 tools/skins/studio.py import <file>).
 *
 * @package HexaStudio
 */

namespace HexaStudio;

defined( 'ABSPATH' ) || exit;

final class Skins {

	public const PAGE  = 'hexastudio-skins';
	public const TYPES = array( 'onepage' );

	public static function init(): void {
		add_action( 'admin_post_hexathemes_studio_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_post_hexathemes_studio_reset', array( self::class, 'handle_reset' ) );
		add_action( 'admin_post_hexathemes_studio_download', array( self::class, 'handle_download' ) );
	}

	// ---------------------------------------------------------------- actions

	private static function check( string $nonce ): Skin {
		Access::guard();
		$slug = isset( $_REQUEST['skin'] ) ? sanitize_key( wp_unslash( $_REQUEST['skin'] ) ) : '';
		check_admin_referer( $nonce . $slug );
		$skin = \HexaThemes\Registry::get( $slug );
		if ( ! $skin ) {
			wp_die( esc_html( 'Nieznana skórka.' ) );
		}
		return $skin;
	}

	public static function handle_save(): void {
		$skin = self::check( 'hexathemes_studio_save_' );
		$in   = isset( $_POST['studio'] ) && is_array( $_POST['studio'] ) ? wp_unslash( $_POST['studio'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in self::check() above; sanitized below, key by key.
		$text = static fn( $k ) => sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
		$area = static fn( $k ) => sanitize_textarea_field( (string) ( $in[ $k ] ?? '' ) );
		$p    = array(
			'name'           => $text( 'name' ),
			'name_pl'        => $text( 'name_pl' ),
			'description'    => $area( 'description' ),
			'description_pl' => $area( 'description_pl' ),
			'version'        => 1 === preg_match( '/^\d+\.\d+\.\d+$/', $text( 'version' ) ) ? $text( 'version' ) : $skin->version(),
			'tier'           => 'pro' === ( $in['tier'] ?? '' ) ? 'pro' : 'free',
			'template'       => 'wide' === ( $in['template'] ?? '' ) ? 'wide' : 'canvas',
			'page_type'      => in_array( $in['page_type'] ?? '', self::TYPES, true ) ? (string) $in['page_type'] : 'onepage',
			'requires'       => array(),
			'fonts'          => array(),
			'type'           => array(),
			'defaults'       => array(),
		);
		foreach ( (array) ( $in['requires'] ?? array() ) as $r ) {
			$name = sanitize_text_field( (string) ( $r['name'] ?? '' ) );
			$file = (string) ( $r['file'] ?? '' );
			if ( '' === $name || ! empty( $r['remove'] ) || 1 !== preg_match( '#^[a-z0-9_.-]+/[a-z0-9_.-]+\.php$#i', $file ) ) {
				continue;
			}
			$p['requires'][] = array(
				'name'      => $name,
				'slug'      => sanitize_key( (string) ( $r['slug'] ?? '' ) ),
				'file'      => $file,
				'level'     => in_array( $r['level'] ?? '', Patch::LEVELS, true ) ? (string) $r['level'] : 'recommended',
				'reason'    => sanitize_text_field( (string) ( $r['reason'] ?? '' ) ),
				'reason_pl' => sanitize_text_field( (string) ( $r['reason_pl'] ?? '' ) ),
			);
		}
		foreach ( array( 'heading', 'body' ) as $role ) {
			$id = sanitize_key( (string) ( $in['fonts'][ $role ] ?? '' ) );
			if ( \HexaThemes\Fonts::exists( $id ) ) {
				$p['fonts'][ $role ] = $id;
			}
		}
		foreach ( \HexaThemes\Fonts::TYPE_KEYS as $k ) {
			$v = trim( (string) ( $in['type'][ $k ] ?? '' ) );
			if ( '' !== $v && 1 === preg_match( '/^[a-z0-9.,+\-\s()%#]{1,80}$/i', $v ) ) {
				$p['type'][ $k ] = $v;
			}
		}
		$fields = self::base( $skin )->fields();
		foreach ( (array) ( $in['defaults'] ?? array() ) as $key => $val ) {
			if ( isset( $fields[ $key ] ) ) {
				$clean = $skin->sanitize_values( array( $key => (string) $val ) )[ $key ] ?? '';
				if ( $clean !== $fields[ $key ]['default'] ) {
					$p['defaults'][ $key ] = $clean;
				}
			}
		}
		$order = array();
		foreach ( (array) ( $in['sections'] ?? array() ) as $name => $s ) {
			$order[ (string) $name ] = (int) ( $s['pos'] ?? 0 );
		}
		asort( $order );
		$sections = array(
			'order'  => array_map( 'strval', array_keys( $order ) ),
			'hidden' => array_values( array_map( 'strval', array_keys( array_filter( (array) ( $in['sections'] ?? array() ), static fn( $s ) => ! empty( $s['hide'] ) ) ) ) ),
		);
		$patch = array(
			'slug'         => $skin->slug,
			'base_version' => self::base( $skin )->version(),
			'saved'        => gmdate( 'c' ),
			'skin'         => $p,
			'sections'     => $sections,
		);
		Patch::put( $skin->slug, $patch );
		wp_safe_redirect( self::url( array( 'skin' => $skin->slug, 'msg' => 'saved' ) ) );
		exit;
	}

	public static function handle_reset(): void {
		$skin = self::check( 'hexathemes_studio_reset_' );
		Patch::delete( $skin->slug );
		wp_safe_redirect( self::url( array( 'skin' => $skin->slug, 'msg' => 'reset' ) ) );
		exit;
	}

	/** One file with the changes of one skin (or all changed skins, skin=all): studio settings plus a saved page layout. */
	public static function handle_download(): void {
		Access::guard();
		$slug = isset( $_GET['skin'] ) ? sanitize_key( wp_unslash( $_GET['skin'] ) ) : '';
		check_admin_referer( 'hexathemes_studio_download_' . $slug );
		$out = array( 'hexathemes_studio' => 1, 'plugin_version' => HEXASTUDIO_VERSION, 'created' => gmdate( 'c' ), 'skins' => array() );
		foreach ( \HexaThemes\Registry::all() as $skin ) {
			if ( 'all' !== $slug && $skin->slug !== $slug ) {
				continue;
			}
			$entry = array( 'patch' => Patch::get( $skin->slug ), 'layout' => null );
			if ( $skin->has_own_layout() ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- own file in uploads.
				$entry['layout'] = json_decode( (string) file_get_contents( \HexaThemes\Skin::own_layout_file( $skin->slug ) ), true );
			}
			if ( $entry['patch'] || $entry['layout'] ) {
				$out['skins'][ $skin->slug ] = $entry;
			}
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="hexathemes-studio-' . sanitize_file_name( $slug ) . '-' . gmdate( 'Ymd-His' ) . '.json"' );
		echo wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	// ---------------------------------------------------------------- views

	private static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/** The skin as shipped (without this site's studio patch). */
	private static function base( \HexaThemes\Skin $skin ): \HexaThemes\Skin {
		return \HexaThemes\Skin::from_dir( $skin->dir, false ) ?? $skin;
	}

	private static function download_url( string $slug ): string {
		return wp_nonce_url( add_query_arg( array( 'action' => 'hexathemes_studio_download', 'skin' => $slug ), admin_url( 'admin-post.php' ) ), 'hexathemes_studio_download_' . $slug );
	}

	public static function render(): void {
		Access::guard();
		$slug = isset( $_GET['skin'] ) ? sanitize_key( wp_unslash( $_GET['skin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view only.
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view only.
		echo '<div class="wrap hxt-wrap"><h1>' . 'Skórki – HexaStudio' . '</h1>';
		if ( 'saved' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html( 'Zapisano. Skórka działa z tymi ustawieniami na tej stronie od teraz. Pobierz plik, aby zmiany trafiły do wtyczki.' ) . '</p></div>';
		} elseif ( 'reset' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html( 'Skórka wróciła do ustawień z wtyczki.' ) . '</p></div>';
		}
		if ( ! class_exists( '\\HexaThemes\\Registry' ) ) {
			echo '<div class="notice notice-error"><p>Włącz wtyczkę HexaThemes.</p></div></div>';
			return;
		}
		$skin = '' !== $slug ? \HexaThemes\Registry::get( $slug ) : null;
		if ( $skin ) {
			self::edit( $skin );
		} else {
			self::index();
		}
		echo '</div>';
	}

	private static function index(): void {
		echo '<p class="description">' . esc_html( 'Narzędzie dla autorów skórek: zapisane tu ustawienia działają na tej stronie od razu. „Pobierz zmiany” tworzy jeden plik do repozytorium wtyczki. Zdjęć się tu nie zmienia (licencje i źródła).' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( self::download_url( 'all' ) ) . '">' . esc_html( 'Pobierz zmiany wszystkich skórek' ) . '</a></p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html( 'Skórka' ) . '</th><th>' . esc_html( 'Wersja' ) . '</th><th>' . esc_html( 'Szablon strony' ) . '</th><th>' . esc_html( 'Wtyczki' ) . '</th><th>' . esc_html( 'Zmiany na tej stronie' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( \HexaThemes\Registry::all() as $skin ) {
			$changes = array();
			if ( Patch::get( $skin->slug ) ) {
				$changes[] = 'ustawienia';
			}
			if ( $skin->has_own_layout() ) {
				$changes[] = 'zapisana strona';
			}
			echo '<tr><td><strong>' . esc_html( $skin->name() ) . '</strong><br><code>' . esc_html( $skin->slug ) . '</code></td>';
			echo '<td>' . esc_html( 'pro' === $skin->tier() ? 'PRO' : 'Free' ) . '</td>';
			echo '<td>' . esc_html( 'wide' === $skin->template() ? 'Z nagłówkiem i stopką motywu' : 'Pełny ekran (canvas)' ) . '</td>';
			echo '<td>' . esc_html( implode( ', ', array_map( static fn( $r ) => $r['name'], $skin->requirements() ) ) ) . '</td>';
			echo '<td>' . esc_html( $changes ? implode( ', ', $changes ) : '-' ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( self::url( array( 'skin' => $skin->slug ) ) ) . '">' . esc_html( 'Edytuj' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function edit( \HexaThemes\Skin $skin ): void {
		$base = self::base( $skin );
		$m    = $skin->manifest;
		$tr   = (array) ( $m['translations']['pl_PL'] ?? array() );
		$f    = static fn( $name, $value, $attrs = '' ) => '<input class="regular-text" name="studio[' . esc_attr( $name ) . ']" value="' . esc_attr( (string) $value ) . '"' . $attrs . '>';
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html( 'Wszystkie skórki' ) . '</a></p>';
		echo '<h2>' . esc_html( $skin->name() ) . ' <code>' . esc_html( $skin->slug ) . '</code></h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="hexathemes_studio_save"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '">';
		wp_nonce_field( 'hexathemes_studio_save_' . $skin->slug );

		echo '<h3>' . esc_html( 'Ogólne' ) . '</h3><table class="form-table" role="presentation">';
		self::row( 'Nazwa (angielska)', $f( 'name', $m['name'] ?? '' ) );
		self::row( 'Nazwa (polska)', $f( 'name_pl', $tr[ $m['name'] ?? '' ] ?? '' ) );
		self::row( 'Opis (angielski)', '<textarea class="large-text" rows="2" name="studio[description]">' . esc_textarea( (string) ( $m['description'] ?? '' ) ) . '</textarea>' );
		self::row( 'Opis (polski)', '<textarea class="large-text" rows="2" name="studio[description_pl]">' . esc_textarea( (string) ( $tr[ $m['description'] ?? '' ] ?? '' ) ) . '</textarea>' );
		self::row( 'Wersja skórki', $f( 'version', $skin->version(), ' style="width:8em"' ) );
		self::row( 'Wersja', self::select( 'tier', array( 'free' => 'Free', 'pro' => 'PRO' ), $skin->tier() ) . '<p class="description">' . esc_html( 'Skórki Free używają tylko widgetów Free; skórki PRO mogą używać widgetów PRO i wymagają licencji.' ) . '</p>' );
		self::row( 'Szablon strony', self::select( 'template', array( 'canvas' => 'Pełny ekran (canvas): skórka ma własny nagłówek i stopkę', 'wide' => 'Z nagłówkiem i stopką motywu' ), $skin->template() ) );
		self::row( 'Rodzaj strony', self::select( 'page_type', array( 'onepage' => 'Jedna strona (menu prowadzi do sekcji)' ), 'onepage' ) . '<p class="description">' . esc_html( 'Skórki z kilkoma podstronami nie są jeszcze obsługiwane.' ) . '</p>' );
		echo '</table>';

		echo '<h3>' . esc_html( 'Wtyczki' ) . '</h3><table class="widefat"><thead><tr><th>' . esc_html( 'Nazwa' ) . '</th><th>' . esc_html( 'Slug na WordPress.org' ) . '</th><th>' . esc_html( 'Plik główny' ) . '</th><th>' . esc_html( 'Poziom' ) . '</th><th>' . esc_html( 'Po co (angielski)' ) . '</th><th>' . esc_html( 'Po co (polski)' ) . '</th><th>' . esc_html( 'Usuń' ) . '</th></tr></thead><tbody>';
		$reqs   = (array) ( $m['requires'] ?? array() );
		$levels = array( 'required' => 'Wymagana', 'recommended' => 'Zalecana', 'optional' => 'Opcjonalna' );
		for ( $i = 0; $i < count( $reqs ) + 2; $i++ ) {
			$r     = (array) ( $reqs[ $i ] ?? array() );
			$level = (string) ( $r['level'] ?? ( isset( $r['name'] ) ? ( ! isset( $r['required'] ) || $r['required'] ? 'required' : 'recommended' ) : 'recommended' ) );
			$n     = 'requires][' . $i . '][';
			echo '<tr><td>' . $f( $n . 'name', $r['name'] ?? '', ' style="width:100%"' ) . '</td><td>' . $f( $n . 'slug', $r['slug'] ?? '', ' style="width:100%" placeholder="contact-form-7"' ) . '</td><td>' . $f( $n . 'file', $r['file'] ?? '', ' style="width:100%" placeholder="contact-form-7/wp-contact-form-7.php"' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $f.
			echo '<td>' . self::select( $n . 'level', $levels, $level ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in select().
			echo '<td>' . $f( $n . 'reason', $r['reason'] ?? '', ' style="width:100%"' ) . '</td><td>' . $f( $n . 'reason_pl', $tr[ $r['reason'] ?? '' ] ?? '', ' style="width:100%"' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $f.
			echo '<td>' . ( isset( $r['name'] ) ? '<input type="checkbox" name="studio[' . esc_attr( $n ) . 'remove]" value="1">' : '' ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html( 'Wymagane wtyczki blokują import, dopóki nie są aktywne; zalecane i opcjonalne są tylko pokazywane z przyciskiem instalacji. Pusty wiersz jest pomijany.' ) . '</p>';

		echo '<h3>' . esc_html( 'Czcionki i typografia' ) . '</h3><table class="form-table" role="presentation">';
		$fonts = array( '' => '-' );
		foreach ( \HexaThemes\Fonts::all() as $id => $font ) {
			$fonts[ $id ] = (string) ( $font['name'] ?? $id );
		}
		$pair = $skin->fonts();
		self::row( 'Czcionka nagłówków', self::select( 'fonts][heading', $fonts, $pair['heading'] ?? '' ) );
		self::row( 'Czcionka tekstu', self::select( 'fonts][body', $fonts, $pair['body'] ?? '' ) );
		$type = $skin->type();
		foreach ( \HexaThemes\Fonts::TYPE_KEYS as $k ) {
			self::row( $k, $f( 'type][' . $k, $type[ $k ] ?? '', ' placeholder="' . esc_attr( (string) ( \HexaThemes\Fonts::TYPE[ $k ] ?? '' ) ) . '"' ) );
		}
		echo '</table><p class="description">' . esc_html( 'Puste = domyślna wartość wszystkich skórek (pokazana na szaro).' ) . '</p>';

		echo '<h3>' . esc_html( 'Sekcje' ) . '</h3><table class="widefat" style="max-width:640px"><thead><tr><th>' . esc_html( 'Kolejność' ) . '</th><th>' . esc_html( 'Sekcja' ) . '</th><th>' . esc_html( 'Ukryj' ) . '</th></tr></thead><tbody>';
		$patch  = Patch::get( $skin->slug ) ?? array();
		$hidden = (array) ( $patch['sections']['hidden'] ?? array() );
		$full   = Patch::apply_layout( (array) $base->layout(), array( 'sections' => array( 'order' => (array) ( $patch['sections']['order'] ?? array() ) ) ) );
		foreach ( (array) ( $full['root'] ?? array() ) as $i => $node ) {
			$name = Patch::section_name( $node, $i );
			echo '<tr><td><input type="number" style="width:5em" name="studio[sections][' . esc_attr( $name ) . '][pos]" value="' . esc_attr( (string) ( ( $i + 1 ) * 10 ) ) . '"></td><td>' . esc_html( $name ) . '</td>';
			echo '<td><input type="checkbox" name="studio[sections][' . esc_attr( $name ) . '][hide]" value="1"' . checked( in_array( $name, $hidden, true ), true, false ) . '></td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html( 'Zmień liczby, aby zmienić kolejność (10, 20, 30...). Szczegóły sekcji zmienia się w builderze: edytuj stronę tej skórki, a potem „Zapisz jako wersję skórki” w HexaThemes > Skórki.' ) . '</p>';

		echo '<h3>' . esc_html( 'Domyślna treść panelu' ) . '</h3><table class="form-table" role="presentation">';
		foreach ( $base->fields() as $key => $field ) {
			if ( in_array( $field['type'], array( 'image', 'gallery' ), true ) ) {
				continue;
			}
			$val = $skin->fields()[ $key ]['default'] ?? $field['default'];
			if ( 'textarea' === $field['type'] ) {
				$input = '<textarea class="large-text" rows="2" name="studio[defaults][' . esc_attr( $key ) . ']">' . esc_textarea( $val ) . '</textarea>';
			} elseif ( 'select' === $field['type'] ) {
				$input = self::select( 'defaults][' . $key, $field['options'], $val );
			} else {
				$input = '<input class="regular-text" type="' . ( 'color' === $field['type'] ? 'color' : 'text' ) . '" name="studio[defaults][' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '">';
			}
			self::row( $field['label'], $input );
		}
		echo '</table>';

		echo '<p><button class="button button-primary" type="submit">' . esc_html( 'Zapisz na tej stronie' ) . '</button> ';
		echo '<a class="button" href="' . esc_url( self::download_url( $skin->slug ) ) . '">' . esc_html( 'Pobierz zmiany' ) . '</a></p></form>';
		if ( Patch::get( $skin->slug ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_studio_reset"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '">';
			wp_nonce_field( 'hexathemes_studio_reset_' . $skin->slug );
			echo '<p><button class="button" type="submit">' . esc_html( 'Wróć do ustawień z wtyczki' ) . '</button></p></form>';
		}
	}

	private static function row( string $label, string $html ): void {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/** @param array<string,string> $options value => label */
	private static function select( string $name, array $options, string $value ): string {
		$out = '<select name="studio[' . esc_attr( $name ) . ']">';
		foreach ( $options as $v => $label ) {
			$out .= '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $v, $value, false ) . '>' . esc_html( (string) $label ) . '</option>';
		}
		return $out . '</select>';
	}
}
