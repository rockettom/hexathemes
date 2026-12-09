<?php
/**
 * Skin studio: a tool for the skin authors (not for customers) to manage the skins from wp-admin.
 *
 * Settings of a skin (name, description, Free/PRO, page template, page type, plugins, fonts, type scale,
 * default values of the panel fields, order and visibility of the sections) are kept as a "patch" in
 * uploads/hexathemes/studio/<slug>.json. The patch applies on this site at once (Skin::from_dir, Skin::layout)
 * and can be downloaded as one file, which goes into the plugin repository (tools/skins/overrides/).
 *
 * Shown only on development sites: constant HEXATHEMES_STUDIO, or a ".studio" file in the plugin folder
 * (the test-site deployment adds it; plugin packages never contain it).
 *
 * @package HexaThemes
 */

namespace HexaThemes;

defined( 'ABSPATH' ) || exit;

final class Studio {

	public const PAGE   = 'hexathemes-studio';
	public const LEVELS = array( 'required', 'recommended', 'optional' );
	public const TYPES  = array( 'onepage' );

	public static function enabled(): bool {
		return ( defined( 'HEXATHEMES_STUDIO' ) && HEXATHEMES_STUDIO ) || file_exists( HEXATHEMES_DIR . '.studio' );
	}

	public static function init(): void {
		if ( ! self::enabled() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'register' ), 21 );
		add_action( 'admin_post_hexathemes_studio_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_post_hexathemes_studio_reset', array( self::class, 'handle_reset' ) );
		add_action( 'admin_post_hexathemes_studio_download', array( self::class, 'handle_download' ) );
	}

	public static function register(): void {
		add_submenu_page( Bridge::PARENT_MENU, __( 'Skin studio', 'hexathemes' ), __( 'Skin studio', 'hexathemes' ), Screen::CAP, self::PAGE, array( self::class, 'render' ) );
	}

	// ---------------------------------------------------------------- patch storage

	public static function file( string $slug ): string {
		return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'hexathemes/studio/' . sanitize_key( $slug ) . '.json';
	}

	/** @return array<string,mixed>|null */
	public static function patch( string $slug ): ?array {
		$file = self::file( $slug );
		if ( ! is_readable( $file ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- own file in uploads.
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data ) ? $data : null;
	}

	// ---------------------------------------------------------------- applying a patch (mirrored in tools/skins/studio.py)

	/**
	 * Manifest (skin.json) with a studio patch applied.
	 *
	 * @param array<string,mixed> $m     Manifest.
	 * @param array<string,mixed> $patch Patch ("skin" part).
	 * @return array<string,mixed>
	 */
	public static function apply( array $m, array $patch ): array {
		$p  = (array) ( $patch['skin'] ?? array() );
		$tr = (array) ( $m['translations']['pl_PL'] ?? array() );
		foreach ( array( 'name', 'description', 'version', 'tier', 'template', 'page_type' ) as $k ) {
			if ( isset( $p[ $k ] ) && is_string( $p[ $k ] ) && '' !== $p[ $k ] ) {
				$m[ $k ] = $p[ $k ];
			}
		}
		foreach ( array( 'name', 'description' ) as $k ) {
			if ( ! empty( $p[ $k . '_pl' ] ) && is_string( $p[ $k . '_pl' ] ) ) {
				$tr[ (string) $m[ $k ] ] = $p[ $k . '_pl' ];
			}
		}
		if ( isset( $p['requires'] ) && is_array( $p['requires'] ) ) {
			$m['requires'] = array();
			foreach ( $p['requires'] as $r ) {
				$m['requires'][] = array(
					'name'     => (string) ( $r['name'] ?? '' ),
					'slug'     => (string) ( $r['slug'] ?? '' ),
					'file'     => (string) ( $r['file'] ?? '' ),
					'required' => 'required' === ( $r['level'] ?? '' ),
					'level'    => (string) ( $r['level'] ?? 'recommended' ),
					'reason'   => (string) ( $r['reason'] ?? '' ),
				);
				if ( ! empty( $r['reason_pl'] ) && ! empty( $r['reason'] ) ) {
					$tr[ (string) $r['reason'] ] = (string) $r['reason_pl'];
				}
			}
		}
		if ( isset( $p['fonts'] ) && is_array( $p['fonts'] ) ) {
			$m['fonts'] = $p['fonts'];
		}
		if ( isset( $p['type'] ) && is_array( $p['type'] ) ) {
			$m['type'] = $p['type'];
		}
		foreach ( (array) ( $p['defaults'] ?? array() ) as $key => $val ) {
			foreach ( (array) ( $m['fields'] ?? array() ) as $i => $f ) {
				if ( ( $f['key'] ?? '' ) === $key ) {
					$m['fields'][ $i ]['default'] = (string) $val;
				}
			}
		}
		if ( $tr ) {
			$m['translations']['pl_PL'] = $tr;
		}
		return $m;
	}

	/**
	 * Layout with the studio's section order and hidden sections (top-level nodes, by their name).
	 *
	 * @param array<string,mixed> $layout Layout.
	 * @param array<string,mixed> $patch  Patch.
	 * @return array<string,mixed>
	 */
	public static function apply_layout( array $layout, array $patch ): array {
		$s = $patch['sections'] ?? null;
		if ( ! is_array( $s ) || ! isset( $layout['root'] ) || ! is_array( $layout['root'] ) ) {
			return $layout;
		}
		$order  = array_values( array_map( 'strval', (array) ( $s['order'] ?? array() ) ) );
		$hidden = array_map( 'strval', (array) ( $s['hidden'] ?? array() ) );
		$nodes  = array();
		foreach ( $layout['root'] as $i => $n ) {
			$name = self::section_name( $n, $i );
			if ( ! in_array( $name, $hidden, true ) ) {
				$pos     = array_search( $name, $order, true );
				$nodes[] = array( false === $pos ? 1000 + $i : (int) $pos, $i, $n );
			}
		}
		usort( $nodes, static fn( $a, $b ) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1] );
		$layout['root'] = array_column( $nodes, 2 );
		return $layout;
	}

	/** Name of a top-level section (the builder's node name), or "#<n>" when it has none. */
	public static function section_name( $n, int $i ): string {
		$name = is_array( $n ) ? trim( (string) ( $n['name'] ?? '' ) ) : '';
		return '' !== $name ? $name : '#' . ( $i + 1 );
	}

	// ---------------------------------------------------------------- actions

	private static function check( string $nonce ): Skin {
		if ( ! current_user_can( Screen::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		$slug = isset( $_REQUEST['skin'] ) ? sanitize_key( wp_unslash( $_REQUEST['skin'] ) ) : '';
		check_admin_referer( $nonce . $slug );
		$skin = Registry::get( $slug );
		if ( ! $skin ) {
			wp_die( esc_html__( 'Unknown skin.', 'hexathemes' ) );
		}
		return $skin;
	}

	public static function handle_save(): void {
		$skin = self::check( 'hexathemes_studio_save_' );
		$in   = isset( $_POST['studio'] ) && is_array( $_POST['studio'] ) ? wp_unslash( $_POST['studio'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below, key by key.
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
				'level'     => in_array( $r['level'] ?? '', self::LEVELS, true ) ? (string) $r['level'] : 'recommended',
				'reason'    => sanitize_text_field( (string) ( $r['reason'] ?? '' ) ),
				'reason_pl' => sanitize_text_field( (string) ( $r['reason_pl'] ?? '' ) ),
			);
		}
		foreach ( array( 'heading', 'body' ) as $role ) {
			$id = sanitize_key( (string) ( $in['fonts'][ $role ] ?? '' ) );
			if ( Fonts::exists( $id ) ) {
				$p['fonts'][ $role ] = $id;
			}
		}
		foreach ( Fonts::TYPE_KEYS as $k ) {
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
		$file = self::file( $skin->slug );
		wp_mkdir_p( dirname( $file ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- own file in uploads.
		file_put_contents( $file, wp_json_encode( $patch, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
		wp_safe_redirect( self::url( array( 'skin' => $skin->slug, 'msg' => 'saved' ) ) );
		exit;
	}

	public static function handle_reset(): void {
		$skin = self::check( 'hexathemes_studio_reset_' );
		wp_delete_file( self::file( $skin->slug ) );
		wp_safe_redirect( self::url( array( 'skin' => $skin->slug, 'msg' => 'reset' ) ) );
		exit;
	}

	/** One file with the changes of one skin (or all changed skins, skin=all): studio settings plus a saved page layout. */
	public static function handle_download(): void {
		if ( ! current_user_can( Screen::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		$slug = isset( $_GET['skin'] ) ? sanitize_key( wp_unslash( $_GET['skin'] ) ) : '';
		check_admin_referer( 'hexathemes_studio_download_' . $slug );
		$out = array( 'hexathemes_studio' => 1, 'plugin_version' => HEXATHEMES_VERSION, 'created' => gmdate( 'c' ), 'skins' => array() );
		foreach ( Registry::all() as $skin ) {
			if ( 'all' !== $slug && $skin->slug !== $slug ) {
				continue;
			}
			$entry = array( 'patch' => self::patch( $skin->slug ), 'layout' => null );
			if ( $skin->has_own_layout() ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- own file in uploads.
				$entry['layout'] = json_decode( (string) file_get_contents( Skin::own_layout_file( $skin->slug ) ), true );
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
	private static function base( Skin $skin ): Skin {
		return Skin::from_dir( $skin->dir, false ) ?? $skin;
	}

	private static function download_url( string $slug ): string {
		return wp_nonce_url( add_query_arg( array( 'action' => 'hexathemes_studio_download', 'skin' => $slug ), admin_url( 'admin-post.php' ) ), 'hexathemes_studio_download_' . $slug );
	}

	public static function render(): void {
		if ( ! current_user_can( Screen::CAP ) ) {
			return;
		}
		$slug = isset( $_GET['skin'] ) ? sanitize_key( wp_unslash( $_GET['skin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view only.
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view only.
		echo '<div class="wrap hxt-wrap"><h1>' . esc_html__( 'Skin studio', 'hexathemes' ) . '</h1>';
		if ( 'saved' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved. The skin works with these settings on this site now. Download the file to put the changes into the plugin.', 'hexathemes' ) . '</p></div>';
		} elseif ( 'reset' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'The skin is back to the settings from the plugin.', 'hexathemes' ) . '</p></div>';
		}
		$skin = '' !== $slug ? Registry::get( $slug ) : null;
		if ( $skin ) {
			self::edit( $skin );
		} else {
			self::index();
		}
		echo '</div>';
	}

	private static function index(): void {
		echo '<p class="description">' . esc_html__( 'A tool for the skin authors: settings saved here apply on this site at once. "Download changes" makes one file for the plugin repository. Photos are not changed here (licences and credits).', 'hexathemes' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( self::download_url( 'all' ) ) . '">' . esc_html__( 'Download changes of all skins', 'hexathemes' ) . '</a></p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Skin', 'hexathemes' ) . '</th><th>' . esc_html__( 'Edition', 'hexathemes' ) . '</th><th>' . esc_html__( 'Page template', 'hexathemes' ) . '</th><th>' . esc_html__( 'Plugins', 'hexathemes' ) . '</th><th>' . esc_html__( 'Changes on this site', 'hexathemes' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( Registry::all() as $skin ) {
			$changes = array();
			if ( self::patch( $skin->slug ) ) {
				$changes[] = __( 'settings', 'hexathemes' );
			}
			if ( $skin->has_own_layout() ) {
				$changes[] = __( 'saved page', 'hexathemes' );
			}
			echo '<tr><td><strong>' . esc_html( $skin->name() ) . '</strong><br><code>' . esc_html( $skin->slug ) . '</code></td>';
			echo '<td>' . esc_html( 'pro' === $skin->tier() ? 'PRO' : 'Free' ) . '</td>';
			echo '<td>' . esc_html( 'wide' === $skin->template() ? __( 'With theme header and footer', 'hexathemes' ) : __( 'Full screen (canvas)', 'hexathemes' ) ) . '</td>';
			echo '<td>' . esc_html( implode( ', ', array_map( static fn( $r ) => $r['name'], $skin->requirements() ) ) ) . '</td>';
			echo '<td>' . esc_html( $changes ? implode( ', ', $changes ) : '-' ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( self::url( array( 'skin' => $skin->slug ) ) ) . '">' . esc_html__( 'Edit', 'hexathemes' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function edit( Skin $skin ): void {
		$base = self::base( $skin );
		$m    = $skin->manifest;
		$tr   = (array) ( $m['translations']['pl_PL'] ?? array() );
		$f    = static fn( $name, $value, $attrs = '' ) => '<input class="regular-text" name="studio[' . esc_attr( $name ) . ']" value="' . esc_attr( (string) $value ) . '"' . $attrs . '>';
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'All skins', 'hexathemes' ) . '</a></p>';
		echo '<h2>' . esc_html( $skin->name() ) . ' <code>' . esc_html( $skin->slug ) . '</code></h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="hexathemes_studio_save"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '">';
		wp_nonce_field( 'hexathemes_studio_save_' . $skin->slug );

		echo '<h3>' . esc_html__( 'General', 'hexathemes' ) . '</h3><table class="form-table" role="presentation">';
		self::row( __( 'Name (English)', 'hexathemes' ), $f( 'name', $m['name'] ?? '' ) );
		self::row( __( 'Name (Polish)', 'hexathemes' ), $f( 'name_pl', $tr[ $m['name'] ?? '' ] ?? '' ) );
		self::row( __( 'Description (English)', 'hexathemes' ), '<textarea class="large-text" rows="2" name="studio[description]">' . esc_textarea( (string) ( $m['description'] ?? '' ) ) . '</textarea>' );
		self::row( __( 'Description (Polish)', 'hexathemes' ), '<textarea class="large-text" rows="2" name="studio[description_pl]">' . esc_textarea( (string) ( $tr[ $m['description'] ?? '' ] ?? '' ) ) . '</textarea>' );
		self::row( __( 'Skin version', 'hexathemes' ), $f( 'version', $skin->version(), ' style="width:8em"' ) );
		self::row( __( 'Edition', 'hexathemes' ), self::select( 'tier', array( 'free' => 'Free', 'pro' => 'PRO' ), $skin->tier() ) . '<p class="description">' . esc_html__( 'Free skins use Free widgets only; PRO skins may use PRO widgets and need a licence.', 'hexathemes' ) . '</p>' );
		self::row( __( 'Page template', 'hexathemes' ), self::select( 'template', array( 'canvas' => __( 'Full screen (canvas): the skin has its own header and footer', 'hexathemes' ), 'wide' => __( 'With theme header and footer', 'hexathemes' ) ), $skin->template() ) );
		self::row( __( 'Page type', 'hexathemes' ), self::select( 'page_type', array( 'onepage' => __( 'One page (menu links to sections)', 'hexathemes' ) ), 'onepage' ) . '<p class="description">' . esc_html__( 'Skins with several pages are not supported yet.', 'hexathemes' ) . '</p>' );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Plugins', 'hexathemes' ) . '</h3><table class="widefat"><thead><tr><th>' . esc_html__( 'Name', 'hexathemes' ) . '</th><th>' . esc_html__( 'Slug on WordPress.org', 'hexathemes' ) . '</th><th>' . esc_html__( 'Main file', 'hexathemes' ) . '</th><th>' . esc_html__( 'Level', 'hexathemes' ) . '</th><th>' . esc_html__( 'Why (English)', 'hexathemes' ) . '</th><th>' . esc_html__( 'Why (Polish)', 'hexathemes' ) . '</th><th>' . esc_html__( 'Remove', 'hexathemes' ) . '</th></tr></thead><tbody>';
		$reqs   = (array) ( $m['requires'] ?? array() );
		$levels = array( 'required' => __( 'Required', 'hexathemes' ), 'recommended' => __( 'Recommended', 'hexathemes' ), 'optional' => __( 'Optional', 'hexathemes' ) );
		for ( $i = 0; $i < count( $reqs ) + 2; $i++ ) {
			$r     = (array) ( $reqs[ $i ] ?? array() );
			$level = (string) ( $r['level'] ?? ( isset( $r['name'] ) ? ( ! isset( $r['required'] ) || $r['required'] ? 'required' : 'recommended' ) : 'recommended' ) );
			$n     = 'requires][' . $i . '][';
			echo '<tr><td>' . $f( $n . 'name', $r['name'] ?? '', ' style="width:100%"' ) . '</td><td>' . $f( $n . 'slug', $r['slug'] ?? '', ' style="width:100%" placeholder="contact-form-7"' ) . '</td><td>' . $f( $n . 'file', $r['file'] ?? '', ' style="width:100%" placeholder="contact-form-7/wp-contact-form-7.php"' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $f.
			echo '<td>' . self::select( $n . 'level', $levels, $level ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in select().
			echo '<td>' . $f( $n . 'reason', $r['reason'] ?? '', ' style="width:100%"' ) . '</td><td>' . $f( $n . 'reason_pl', $tr[ $r['reason'] ?? '' ] ?? '', ' style="width:100%"' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $f.
			echo '<td>' . ( isset( $r['name'] ) ? '<input type="checkbox" name="studio[' . esc_attr( $n ) . 'remove]" value="1">' : '' ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'Required plugins block the import until active; recommended and optional ones are only listed with an install button. Leave a row empty to skip it.', 'hexathemes' ) . '</p>';

		echo '<h3>' . esc_html__( 'Fonts and type', 'hexathemes' ) . '</h3><table class="form-table" role="presentation">';
		$fonts = array( '' => '-' );
		foreach ( Fonts::all() as $id => $font ) {
			$fonts[ $id ] = (string) ( $font['name'] ?? $id );
		}
		$pair = $skin->fonts();
		self::row( __( 'Heading font', 'hexathemes' ), self::select( 'fonts][heading', $fonts, $pair['heading'] ?? '' ) );
		self::row( __( 'Text font', 'hexathemes' ), self::select( 'fonts][body', $fonts, $pair['body'] ?? '' ) );
		$type = $skin->type();
		foreach ( Fonts::TYPE_KEYS as $k ) {
			self::row( $k, $f( 'type][' . $k, $type[ $k ] ?? '', ' placeholder="' . esc_attr( (string) ( Fonts::TYPE[ $k ] ?? '' ) ) . '"' ) );
		}
		echo '</table><p class="description">' . esc_html__( 'Empty = the default of all skins (shown in grey).', 'hexathemes' ) . '</p>';

		echo '<h3>' . esc_html__( 'Sections', 'hexathemes' ) . '</h3><table class="widefat" style="max-width:640px"><thead><tr><th>' . esc_html__( 'Order', 'hexathemes' ) . '</th><th>' . esc_html__( 'Section', 'hexathemes' ) . '</th><th>' . esc_html__( 'Hide', 'hexathemes' ) . '</th></tr></thead><tbody>';
		$patch  = self::patch( $skin->slug ) ?? array();
		$hidden = (array) ( $patch['sections']['hidden'] ?? array() );
		$full   = Studio::apply_layout( (array) $base->layout(), array( 'sections' => array( 'order' => (array) ( $patch['sections']['order'] ?? array() ) ) ) );
		foreach ( (array) ( $full['root'] ?? array() ) as $i => $node ) {
			$name = self::section_name( $node, $i );
			echo '<tr><td><input type="number" style="width:5em" name="studio[sections][' . esc_attr( $name ) . '][pos]" value="' . esc_attr( (string) ( ( $i + 1 ) * 10 ) ) . '"></td><td>' . esc_html( $name ) . '</td>';
			echo '<td><input type="checkbox" name="studio[sections][' . esc_attr( $name ) . '][hide]" value="1"' . checked( in_array( $name, $hidden, true ), true, false ) . '></td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'Change the numbers to reorder (10, 20, 30...). Details of a section are changed in the builder: edit a page of this skin, then "Save as the skin\'s version" in HexaThemes > Skins.', 'hexathemes' ) . '</p>';

		echo '<h3>' . esc_html__( 'Default content of the panel', 'hexathemes' ) . '</h3><table class="form-table" role="presentation">';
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

		echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Save on this site', 'hexathemes' ) . '</button> ';
		echo '<a class="button" href="' . esc_url( self::download_url( $skin->slug ) ) . '">' . esc_html__( 'Download changes', 'hexathemes' ) . '</a></p></form>';
		if ( self::patch( $skin->slug ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_studio_reset"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '">';
			wp_nonce_field( 'hexathemes_studio_reset_' . $skin->slug );
			echo '<p><button class="button" type="submit">' . esc_html__( 'Back to the settings from the plugin', 'hexathemes' ) . '</button></p></form>';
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
