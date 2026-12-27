<?php
namespace HexaThemes;

defined( 'ABSPATH' ) || exit;


/**
 * Admin screen "Skins": gallery with import, and a customization panel for every imported skin.
 *
 * An imported skin is a normal page (Canvas template) built from the skin layout. The page remembers which skin
 * and which values it was generated from (post meta _hexathemes_skin), so the panel can regenerate it after the
 * logo, texts, contact data or colours change.
 */
final class Screen {

	public const CAP  = 'manage_options';
	public const PAGE = 'hexathemes';
	public const META = '_hexathemes_skin';

	/** Settings of the skin in use, whichever page it is. */
	public const SETTINGS = 'hexathemes-settings';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register' ), 20 );
		add_action( 'admin_post_hexathemes_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_post_hexathemes_apply', array( self::class, 'handle_apply' ) );
		add_action( 'admin_post_hexathemes_samples_clean', array( self::class, 'handle_samples_clean' ) );
		add_action( 'admin_post_hexathemes_version_save', array( self::class, 'handle_version_save' ) );
		add_action( 'admin_post_hexathemes_version_download', array( self::class, 'handle_version_download' ) );
		add_action( 'admin_post_hexathemes_version_reset', array( self::class, 'handle_version_reset' ) );
		add_action( 'admin_post_hexathemes_trash', array( self::class, 'handle_trash' ) );
		add_action( 'admin_post_hexathemes_front', array( self::class, 'handle_front' ) );
		add_action( 'admin_post_hexathemes_theme', array( self::class, 'handle_theme' ) );
		add_filter( 'submenu_file', array( self::class, 'submenu_file' ) );
		add_action( 'admin_post_hexathemes_demo_delete', array( self::class, 'handle_demo_delete' ) );
		add_action( 'admin_post_hexathemes_entries_delete', array( self::class, 'handle_entries_delete' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function register(): void {
		// Right after HexaBuilder (58), before HexaAddOns.
		add_menu_page( 'HexaThemes', 'HexaThemes', self::CAP, Bridge::PARENT_MENU, array( self::class, 'render' ), 'dashicons-art', 58.99998 );
		add_submenu_page( Bridge::PARENT_MENU, __( 'Skins', 'hexathemes' ), __( 'Skins', 'hexathemes' ), self::CAP, self::PAGE, array( self::class, 'render' ) );
		if ( Theme::page() || Own::active() ) { // the skin is the site's theme: its settings are where WordPress keeps the settings of themes.
			add_theme_page( Own::active() ? __( 'Theme settings', 'hexathemes' ) : __( 'Skin settings', 'hexathemes' ), Own::active() ? __( 'Theme settings', 'hexathemes' ) : __( 'Skin settings', 'hexathemes' ), self::CAP, self::SETTINGS, array( self::class, 'render' ), 1 );
			return;
		}
		add_submenu_page( Bridge::PARENT_MENU, __( 'Skin settings', 'hexathemes' ), __( 'Skin settings', 'hexathemes' ), self::CAP, self::SETTINGS, array( self::class, 'render' ) );
	}

	/** Highlight "Skin settings" also while the settings of a chosen skin page are open. */
	public static function submenu_file( $file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only marks the menu item.
		return isset( $_GET['page'], $_GET['skin'] ) && self::PAGE === $_GET['page'] ? self::SETTINGS : $file;
	}

	public static function settings_url(): string {
		return admin_url( ( Theme::page() || Own::active() ? 'themes.php' : 'admin.php' ) . '?page=' . self::SETTINGS );
	}

	/** Page of the skin in use: the front page, else the page of the skin that dresses the whole site, else the newest imported one. 0 = none. */
	public static function active(): int {
		if ( Theme::page() ) {
			return Theme::page();
		}
		$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
		if ( $front && self::meta( $front ) && 'trash' !== get_post_status( $front ) ) {
			return $front;
		}
		$site = Shop::page();
		return $site ? $site : (int) ( self::instances( 1 )[0]->ID ?? 0 );
	}

	public static function assets( $hook ): void {
		if ( ! in_array( (string) preg_replace( '/^.*_page_/', '', (string) $hook ), array( self::PAGE, self::SETTINGS ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'hexathemes', HEXATHEMES_URL . 'assets/hexathemes.css', array(), HEXATHEMES_VERSION );
		wp_enqueue_script( 'hexathemes', HEXATHEMES_URL . 'assets/hexathemes.js', array( 'jquery' ), HEXATHEMES_VERSION, true );
		wp_localize_script(
			'hexathemes',
			'hexathemesL10n',
			array(
				'choose' => __( 'Choose image', 'hexathemes' ),
				'use'    => __( 'Use this image', 'hexathemes' ),
				'many'   => __( 'Choose images', 'hexathemes' ),
				'useAll' => __( 'Use these images', 'hexathemes' ),
			)
		);
	}

	/** @return array{slug:string,values:array<string,string>,hash:string,version:string}|null */
	private static function meta( int $post_id ): ?array {
		$m = get_post_meta( $post_id, self::META, true );
		if ( ! is_array( $m ) || empty( $m['slug'] ) ) {
			return null;
		}
		return array(
			'slug'    => (string) $m['slug'],
			'values'  => is_array( $m['values'] ?? null ) ? array_map( 'strval', $m['values'] ) : array(),
			'hash'    => (string) ( $m['hash'] ?? '' ),
			'version' => (string) ( $m['version'] ?? '' ),
			'lang'    => (string) ( $m['lang'] ?? '' ),
		);
	}

	private static function tree_hash( int $post_id ): string {
		return md5( (string) wp_json_encode( Bridge::load( $post_id ) ) );
	}

	/**
	 * Language of the sample texts a skin puts on pages: English by default, on every site.
	 * A site can opt in to its own language (for example get_locale()) with this filter.
	 */
	public static function content_locale(): string {
		return (string) apply_filters( 'hexathemes_content_locale', '' );
	}

	private static function url( array $args = array() ): string {
		if ( isset( $args['skin'] ) && Theme::page() === (int) $args['skin'] ) { // stay under Appearance.
			unset( $args['skin'] );
			return add_query_arg( $args, self::settings_url() );
		}
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/** @return array<int,\WP_Post> */
	private static function instances( int $limit = 100 ): array {
		return get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, admin only.
				'posts_per_page' => $limit,
				'no_found_rows'  => true,
			)
		);
	}

	// ---------------------------------------------------------------- actions

	public static function handle_import(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_import' );
		$slug = isset( $_POST['skin'] ) ? sanitize_key( wp_unslash( $_POST['skin'] ) ) : '';
		$skin = Registry::get( $slug, self::content_locale() ); // sample texts are English unless a site opts in.
		if ( ! $skin ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'nokskin' ) ) );
			exit;
		}
		if ( Requirements::unmet( $skin ) ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'requires' ) ) );
			exit;
		}
		if ( ! License::allows( $skin ) ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'license' ) ) );
			exit;
		}
		if ( ! empty( $_POST['hexathemes_addons'] ) && Addons::missing( $skin ) && ! isset( $_GET['addons_on'] ) ) {
			// Their widgets register when a request starts, so the import goes on in a new one (307: the browser sends the same form again).
			Addons::switch_on( $skin );
			wp_safe_redirect( admin_url( 'admin-post.php?addons_on=1' ), 307 );
			exit;
		}
		if ( '' !== Parts::problem( $skin ) ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'modules' ) ) );
			exit;
		}
		$values = $skin->defaults();
		$images = isset( $_POST['hexathemes_images'] ) ? sanitize_key( wp_unslash( $_POST['hexathemes_images'] ) ) : 'sample';
		if ( 'none' !== $images ) {
			$values = Samples::fill( $skin, $values );
		}
		$values = Forms::fill( $skin, $values, false );
		$tree = Builder::build( $skin, $values );
		// HexaBuilder PRO refuses to save PRO widgets without an active licence: stop before anything is created.
		if ( $tree && Builder::locked( $skin, $values ) ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'locked' ) ) );
			exit;
		}
		$id   = $tree ? wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => $skin->name(),
			),
			true
		) : 0;
		if ( ! $tree || is_wp_error( $id ) || ! $id ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'failed' ) ) );
			exit;
		}
		if ( 'onepage' !== $skin->page_type() ) {
			// Sample products first (the menu links to their categories), then the header, footer and shop templates.
			if ( ! empty( $_POST['hexathemes_demo'] ) ) {
				Demo::import( $skin );
				Entries::import( $skin );
			}
			update_post_meta( (int) $id, Parts::WAIT, 1 ); // the site keeps its header, footer and shop pages until this page is published.
		}
		if ( $skin->extras() && ! empty( $_POST['hexathemes_extras'] ) ) {
			update_post_meta( (int) $id, Addons::META, array() ); // saved for the site when the page is published.
		}
		self::save_page( (int) $id, $skin, $tree, $values );
		self::refresh_links( $skin, $values, (int) $id, Parts::sync( $skin, $values, (int) $id ) );
		wp_safe_redirect( self::url( array( 'skin' => (int) $id, 'hexathemes_msg' => 'imported' ) ) );
		exit;
	}

	public static function handle_apply(): void {
		$id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		if ( ! current_user_can( self::CAP ) || ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_apply_' . $id );
		$meta = self::meta( $id );
		$skin = $meta ? Registry::get( $meta['slug'], $meta['lang'] ) : null;
		if ( ! $meta || ! $skin ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'nokskin' ) ) );
			exit;
		}
		if ( ! License::allows( $skin ) ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'license' ) ) );
			exit;
		}
		// The page was changed in the builder after the skin generated it: ask before overwriting.
		$edited = '' !== $meta['hash'] && self::tree_hash( $id ) !== $meta['hash'];
		if ( $edited && empty( $_POST['hexathemes_overwrite'] ) ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'edited' ) ) );
			exit;
		}
		$raw    = isset( $_POST['hexathemes_skin'] ) && is_array( $_POST['hexathemes_skin'] ) ? map_deep( wp_unslash( $_POST['hexathemes_skin'] ), 'strval' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field type below.
		$values = Forms::fill( $skin, $skin->sanitize_values( $raw ), false );
		$tree   = Builder::build( $skin, $values );
		if ( ! $tree ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'failed' ) ) );
			exit;
		}
		wp_save_post_revision( $id ); // a way back if the result is not what was expected.
		if ( ! self::save_page( $id, $skin, $tree, $values ) ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'locked' ) ) );
			exit;
		}
		self::refresh_links( $skin, $values, $id, Parts::sync( $skin, $values, $id ) );
		if ( Addons::known( $id ) ) {
			Addons::apply( $skin, $values, $id );
		}
		wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'saved' ) ) );
		exit;
	}

	public static function handle_samples_clean(): void {
		if ( ! current_user_can( self::CAP ) || ! current_user_can( 'delete_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_samples_clean' );
		$n = Samples::delete_unused();
		wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'cleaned', 'n' => $n ) ) );
		exit;
	}

	/**
	 * @param array<string,mixed>  $tree   Layout tree.
	 * @param array<string,string> $values Values it was built from.
	 */
	/** Post and skin of a skin page for the version actions, or exit with an error. */
	private static function version_target( string $nonce ): array {
		$id = isset( $_REQUEST['post'] ) ? absint( $_REQUEST['post'] ) : 0;
		if ( ! current_user_can( self::CAP ) || ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce . $id );
		$meta = self::meta( $id );
		$skin = $meta ? Registry::get( $meta['slug'], $meta['lang'] ) : null;
		$tree = Bridge::load( $id );
		if ( ! $meta || ! $skin || ! is_array( $tree ) ) {
			wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'nokskin' ) ) );
			exit;
		}
		return array( $id, $meta, $skin, $tree );
	}

	/** Delete the sample products and categories a shop skin added. */
	public static function handle_demo_delete(): void {
		if ( ! current_user_can( self::CAP ) || ! current_user_can( 'delete_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_demo_delete' );
		Demo::delete();
		wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'demo_deleted' ) ) );
		exit;
	}

	/** Delete the sample posts, events and categories a skin added. */
	public static function handle_entries_delete(): void {
		if ( ! current_user_can( self::CAP ) || ! current_user_can( 'delete_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_entries_delete' );
		Entries::delete();
		wp_safe_redirect( self::url( array( 'hexathemes_msg' => 'entries_deleted' ) ) );
		exit;
	}

	/** Delete an imported skin page: it goes to the trash (Pages > Trash can restore it). */
	public static function handle_trash(): void {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! current_user_can( self::CAP ) || ! $id || ! current_user_can( 'delete_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_trash_' . $id );
		$ok = self::meta( $id ) && wp_trash_post( $id );
		if ( $ok ) {
			Parts::trash( $id );
			Pages::trash( $id );
			Addons::remove( $id );
		}
		wp_safe_redirect( self::url( array( 'hexathemes_msg' => $ok ? 'trashed' : 'failed' ) ) );
		exit;
	}

	/** Make a skin page the front page of the site; a draft is published first. */
	public static function handle_front(): void {
		$id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		if ( ! current_user_can( self::CAP ) || ! $id || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_front_' . $id );
		$ok = null !== self::meta( $id ) && 'trash' !== get_post_status( $id );
		if ( $ok && 'publish' !== get_post_status( $id ) ) {
			wp_publish_post( $id );
			$ok = 'publish' === get_post_status( $id );
		}
		if ( $ok ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
			if ( (int) get_option( 'page_for_posts' ) === $id ) {
				update_option( 'page_for_posts', 0 );
			}
		}
		wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => $ok ? 'front' : 'failed' ) ) );
		exit;
	}

	/** Make the skin the theme of the site: publish its page, write the theme and activate it. */
	public static function handle_theme(): void {
		$id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		if ( ! current_user_can( self::CAP ) || ! Theme::allowed() || ! $id || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexathemes' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexathemes_theme_' . $id );
		// The files first: when they cannot be written, nothing on the site has changed yet.
		$name = null !== self::meta( $id ) && 'trash' !== get_post_status( $id ) ? Theme::install( $id ) : '';
		if ( '' === $name ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'theme_failed' ) ) );
			exit;
		}
		switch_theme( $name ); // before publishing, so that the page brings its header and footer as the theme of the site.
		if ( 'publish' !== get_post_status( $id ) ) {
			wp_publish_post( $id );
		}
		Theme::on_switch();
		wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'theme' ) ) );
		exit;
	}

	/** Save the page, as edited in the builder, as the skin's own version on this site. */
	public static function handle_version_save(): void {
		list( $id, $meta, $skin, $tree ) = self::version_target( 'hexathemes_version_save_' );
		if ( '' !== $meta['version'] && $meta['version'] !== $skin->version() ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'version_old' ) ) );
			exit;
		}
		$out = Export::layout( $skin, $tree, $meta['values'] );
		if ( ! $out ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'failed' ) ) );
			exit;
		}
		if ( ! Skin::save_own_layout( $skin->slug, $out['layout'] ) ) {
			wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'failed' ) ) );
			exit;
		}
		// The page now is the skin: panel changes no longer count as overwriting builder edits.
		$meta['hash'] = self::tree_hash( $id );
		update_post_meta( $id, self::META, $meta );
		wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => $out['warnings'] ? 'version_img' : 'version' ) ) );
		exit;
	}

	/** Download the page, as edited, as a layout.json for the skin's folder in the plugin. */
	public static function handle_version_download(): void {
		list( $id, $meta, $skin, $tree ) = self::version_target( 'hexathemes_version_download_' );
		$out = Export::layout( $skin, $tree, $meta['values'] );
		if ( ! $out ) {
			wp_die( esc_html__( 'The skin layout could not be read.', 'hexathemes' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $skin->slug . '-layout.json' ) . '"' );
		echo wp_json_encode( $out['layout'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	/** Go back to the skin layout from the plugin package. */
	public static function handle_version_reset(): void {
		list( $id, , $skin ) = self::version_target( 'hexathemes_version_reset_' );
		Skin::delete_own_layout( $skin->slug );
		wp_safe_redirect( self::url( array( 'skin' => $id, 'hexathemes_msg' => 'reset' ) ) );
		exit;
	}

	/** The home page links to the skin's other pages: rebuild it once their addresses are known. */
	private static function refresh_links( Skin $skin, array $values, int $id, array $extra ): void {
		if ( ! $extra ) {
			return;
		}
		$tree = Builder::build( $skin, $values + $extra );
		if ( $tree ) {
			self::save_page( $id, $skin, $tree, $values );
		}
	}

	/**
	 * Store the page; false when HexaBuilder refused the layout (the page then stays as it was).
	 *
	 * @param int                  $id     Page ID.
	 * @param Skin                 $skin   Skin.
	 * @param array<string,mixed>  $tree   Layout tree.
	 * @param array<string,string> $values Values it was built from.
	 */
	private static function save_page( int $id, Skin $skin, array $tree, array $values ): bool {
		if ( ! Bridge::save( $id, $tree, $skin->template() ) ) {
			return false;
		}
		update_post_meta(
			$id,
			self::META,
			array(
				'slug'    => $skin->slug,
				'version' => $skin->version(),
				'values'  => $values,
				'hash'    => self::tree_hash( $id ),
				'lang'    => $skin->lang,
			)
		);
		return true;
	}

	// ---------------------------------------------------------------- views

	public static function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only display parameters.
		$post_id = isset( $_GET['skin'] ) ? absint( $_GET['skin'] ) : 0;
		$msg     = isset( $_GET['hexathemes_msg'] ) ? sanitize_key( wp_unslash( $_GET['hexathemes_msg'] ) ) : '';
		$own     = isset( $_GET['page'] ) && self::SETTINGS === $_GET['page'];
		// phpcs:enable
		if ( $own && ! $post_id && Own::active() ) {
			echo '<div class="wrap hexathemes"><h1>' . esc_html__( 'Theme settings', 'hexathemes' ) . '</h1>';
			self::notice( $msg );
			Own::render_panel();
			echo '</div>';
			return;
		}
		if ( $own && ! $post_id ) {
			$post_id = self::active();
		}
		$panel = $post_id && self::meta( $post_id ) && current_user_can( 'edit_post', $post_id );
		echo '<div class="wrap hexathemes"><h1>' . esc_html( $panel || $own ? __( 'Skin settings', 'hexathemes' ) : __( 'Skins', 'hexathemes' ) ) . '</h1>';
		self::notice( $msg );
		if ( $panel ) {
			self::render_panel( $post_id );
		} elseif ( $own ) {
			echo '<p>' . esc_html__( 'No skin is in use yet. Import one and its logo, texts, contact details and colours will be here.', 'hexathemes' ) . '</p>';
			echo '<p><a class="button button-primary" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Choose a skin', 'hexathemes' ) . '</a></p>';
		} else {
			self::render_gallery();
		}
		echo '</div>';
	}

	private static function notice( string $msg ): void {
		$map = array(
			'imported' => array( 'success', __( 'Skin imported as a draft page. Customize it below, then use it as the theme of the site.', 'hexathemes' ) ),
			'saved'    => array( 'success', __( 'Skin updated.', 'hexathemes' ) ),
			'license'  => array( 'error', __( 'This skin needs an active HexaThemes PRO licence.', 'hexathemes' ) ),
			'modules'  => array( 'error', __( 'This skin needs HexaAddOns modules that are switched off. Open HexaAddOns > Modules and switch on "Header, footer & menu" and "WooCommerce".', 'hexathemes' ) ),
			'front'    => array( 'success', __( 'This page is now the front page of the site.', 'hexathemes' ) ),
			'theme'    => array( 'success', __( 'The skin is now the theme of the site. You can delete the other themes on Appearance > Themes.', 'hexathemes' ) ),
			'own'      => array( 'success', __( 'The site has its own theme now. You can delete the other themes on Appearance > Themes; its settings are here.', 'hexathemes' ) ),
			'own_saved' => array( 'success', __( 'Saved. The pages were updated.', 'hexathemes' ) ),
			'own_same' => array( 'error', __( 'Nothing was saved: two colours would become the same and could not be changed separately any more. Choose slightly different ones.', 'hexathemes' ) ),
			'theme_failed' => array( 'error', __( 'The theme could not be saved in the themes folder. Check that WordPress may write files there.', 'hexathemes' ) ),
			'demo_deleted' => array( 'success', __( 'The sample products and categories were deleted.', 'hexathemes' ) ),
			'entries_deleted' => array( 'success', __( 'The sample entries were deleted. Save the skin settings once more to refresh the lists on its pages.', 'hexathemes' ) ),
			'requires' => array( 'error', __( 'Install and activate the required plugins first.', 'hexathemes' ) ),
			'failed'   => array( 'error', __( 'The skin could not be built.', 'hexathemes' ) ),
			'nokskin'  => array( 'error', __( 'This skin is not available.', 'hexathemes' ) ),
			'locked'   => array( 'error', __( 'HexaBuilder did not save the page: the skin uses PRO widgets that need an active HexaBuilder PRO licence (shop skins also an active HexaAddOns PRO licence). Activate the licence and try again.', 'hexathemes' ) ),
			'cleaned'  => array( 'success', __( 'Unused sample photos deleted from the media library.', 'hexathemes' ) ),
			'version'  => array( 'success', __( 'Saved as this skin\'s version: new imports and previews of the skin on this site now use it. Download the file to put it into the plugin package.', 'hexathemes' ) ),
			'version_img' => array( 'warning', __( 'Saved as this skin\'s version. Note: images added by hand in the builder point to this site\'s media library; on another site they stay empty until replaced. Images chosen in the skin panel are fine.', 'hexathemes' ) ),
			'version_old' => array( 'warning', __( 'This page was built with an older version of the skin. Click "Save and update the page" first, then make your changes in the builder and save the version again.', 'hexathemes' ) ),
			'trashed'  => array( 'success', __( 'The page was moved to the trash. You can restore it from Pages > Trash.', 'hexathemes' ) ),
			'reset'    => array( 'success', __( 'The skin uses the version from the plugin package again.', 'hexathemes' ) ),
			'edited'   => array( 'warning', __( 'This page was changed in the builder after the skin generated it. Tick the confirmation box to overwrite those changes.', 'hexathemes' ) ),
		);
		if ( isset( $map[ $msg ] ) ) {
			printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $map[ $msg ][0] ), esc_html( $map[ $msg ][1] ) );
		}
	}

	/** @param array<string,mixed> $req Requirement. */
	private static function requirement_line( array $req ): void {
		$status = Requirements::status( $req );
		$labels = array(
			Requirements::ACTIVE   => __( 'Active', 'hexathemes' ),
			Requirements::INACTIVE => __( 'Installed, not active', 'hexathemes' ),
			Requirements::MISSING  => __( 'Not installed', 'hexathemes' ),
		);
		echo '<li class="hxt-req hxt-req--' . esc_attr( $status ) . '"><strong>' . esc_html( (string) $req['name'] ) . '</strong> ';
		echo '<span class="hxt-badge">' . esc_html( $labels[ $status ] ) . '</span> ';
		$levels = array(
			'required'    => __( '(required)', 'hexathemes' ),
			'recommended' => __( '(recommended)', 'hexathemes' ),
			'optional'    => __( '(optional)', 'hexathemes' ),
		);
		echo esc_html( $levels[ $req['level'] ?? ( $req['required'] ? 'required' : 'recommended' ) ] ?? '' );
		if ( '' !== $req['reason'] ) {
			echo '<br><span class="description">' . esc_html( (string) $req['reason'] ) . '</span>';
		}
		$url = Requirements::action_url( $req );
		if ( '' !== $url ) {
			$text = Requirements::INACTIVE === $status ? __( 'Activate', 'hexathemes' ) : __( 'Install', 'hexathemes' );
			echo ' <a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
		}
		echo '</li>';
	}

	/** PRO build only: one line with the licence state. */
	private static function licence_line(): void {
		if ( ! License::is_premium_build() ) {
			return;
		}
		$st     = License::status();
		$labels = array(
			'active'  => __( 'Licence: active.', 'hexathemes' ),
			'grace'   => __( 'Licence: expired, in the grace period. Renew it soon to keep importing and changing PRO skins.', 'hexathemes' ),
			'expired' => __( 'Licence: expired. PRO skins cannot be imported or changed; pages already made from them are not affected.', 'hexathemes' ),
			'none'    => __( 'Licence: none. Free skins work; activate a licence to use PRO skins.', 'hexathemes' ),
		);
		echo '<p class="hxt-licence hxt-licence--' . esc_attr( $st['state'] ) . '">' . esc_html( $labels[ $st['state'] ] ) . ' <a href="' . esc_url( License::account_url() ) . '">' . esc_html__( 'Manage licence', 'hexathemes' ) . '</a></p>';
	}

	private static function render_gallery(): void {
		$skins = Registry::all();
		self::licence_line();
		Own::render_offer();
		self::render_instances();
		echo '<h2>' . esc_html__( 'Available skins', 'hexathemes' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'A skin is a ready-made page. Import it, then change the logo, texts, contact details and colours here, or fine-tune it in the builder.', 'hexathemes' ) . '</p>';
		if ( ! $skins ) {
			echo '<p>' . esc_html__( 'No skins are installed.', 'hexathemes' ) . '</p>';
		}
		self::render_filters( $skins );
		echo '<div class="hxt-grid">';
		foreach ( $skins as $skin ) {
			$unmet   = Requirements::unmet( $skin );
			$locked  = ! License::allows( $skin );
			$preview = Preview::url( $skin );
			$thumb   = $skin->thumbnail_url();
			echo '<div class="hxt-card hxt-card--skin" data-kinds="' . esc_attr( implode( ' ', self::kinds( $skin ) ) ) . '">';
			echo '<a class="hxt-thumb" href="' . esc_url( $preview ) . '" target="_blank" rel="noopener" title="' . esc_attr__( 'Open a full preview in a new tab', 'hexathemes' ) . '">';
			if ( '' !== $thumb ) {
				echo '<img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( sprintf( /* translators: %s: skin name */ __( 'Preview of the skin %s', 'hexathemes' ), $skin->name() ) ) . '" loading="lazy" width="1200" height="900">';
			} else {
				echo '<span class="hxt-thumb__empty" style="background:linear-gradient(135deg,' . esc_attr( $skin->colour( 'color_dark', '#1d2327' ) ) . ',' . esc_attr( $skin->colour( 'color_accent', '#2271b1' ) ) . ')">' . esc_html( $skin->name() ) . '</span>';
			}
			echo '<span class="hxt-thumb__hint">' . esc_html__( 'Preview', 'hexathemes' ) . '</span></a>';
			echo '<h3>' . esc_html( $skin->name() ) . ' <small>v' . esc_html( $skin->version() ) . '</small>' . ( 'pro' === $skin->tier() ? ' <span class="hxt-badge hxt-badge--pro">PRO</span>' : '' ) . '</h3>';
			echo '<p>' . esc_html( $skin->description() ) . '</p>';
			self::requirements( $skin );
			self::addons( $skin );
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="hexathemes_import"><input type="hidden" name="skin" value="' . esc_attr( $skin->slug ) . '">';
			wp_nonce_field( 'hexathemes_import' );
			if ( Samples::has( $skin ) ) {
				echo '<fieldset class="hxt-images"><legend class="screen-reader-text">' . esc_html__( 'Images', 'hexathemes' ) . '</legend>';
				echo '<label><input type="radio" name="hexathemes_images" value="sample" checked> ' . esc_html__( 'With sample photos', 'hexathemes' ) . '</label> ';
				echo '<label><input type="radio" name="hexathemes_images" value="none"> ' . esc_html__( 'Clean skin (colour panels instead of photos)', 'hexathemes' ) . '</label>';
				echo '</fieldset>';
			}
			if ( 'onepage' !== $skin->page_type() ) {
				if ( Demo::has( $skin ) || Entries::has( $skin ) ) {
					echo '<p class="hxt-demo"><label><input type="checkbox" name="hexathemes_demo" value="1" checked> ' . esc_html( 'shop' === $skin->page_type() ? __( 'Add sample products, posts and events', 'hexathemes' ) : __( 'Add sample entries (posts, events). They are published at once; one button deletes them again.', 'hexathemes' ) ) . '</label></p>';
				}
				echo '<p class="description">' . esc_html__( 'This skin also brings a header and footer for the whole site, its other pages and a menu. The site changes only when you publish the skin page; you can switch them off again under HexaAddOns > Templates, or by deleting the skin here.', 'hexathemes' ) . '</p>';
			}
			self::addon_options( $skin );
			echo '<a class="button" href="' . esc_url( $preview ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'hexathemes' ) . '</a> ';
			echo '<button class="button button-primary" type="submit"' . ( $unmet || $locked ? ' disabled' : '' ) . '>' . esc_html__( 'Import as a new page', 'hexathemes' ) . '</button>';
			if ( $locked ) {
				echo ' <span class="description">' . esc_html__( 'Needs an active HexaThemes PRO licence.', 'hexathemes' ) . '</span>';
				if ( '' !== License::account_url() ) {
					echo ' <a href="' . esc_url( License::account_url() ) . '">' . esc_html__( 'Licence', 'hexathemes' ) . '</a>';
				}
			} elseif ( $unmet ) {
				echo ' <span class="description">' . esc_html__( 'Install and activate the required plugins to import this skin.', 'hexathemes' ) . '</span>';
			}
			echo '</form></div>';
		}
		Upsell::render();
		echo '</div>';
		self::render_samples();
	}

	/** @return string[] Filters of the gallery a skin belongs to. */
	private static function kinds( Skin $skin ): array {
		return array_values( array_filter( array( $skin->tier(), 'onepage' === $skin->page_type() ? '' : $skin->page_type() ) ) );
	}

	/** @param array<string,Skin> $skins Skins in the gallery. */
	private static function render_filters( array $skins ): void {
		$labels = array(
			'free' => __( 'Free', 'hexathemes' ),
			'pro'  => 'PRO',
			'shop' => __( 'Shop', 'hexathemes' ),
			'site' => __( 'Whole site', 'hexathemes' ),
		);
		$counts = array_count_values( array_merge( ...array_values( array_map( array( self::class, 'kinds' ), $skins ) ) ) );
		if ( count( $counts ) < 2 ) {
			return;
		}
		echo '<div class="hxt-filters" role="group" aria-label="' . esc_attr__( 'Show', 'hexathemes' ) . '" hidden><button type="button" data-kind="" aria-pressed="true">' . esc_html__( 'All', 'hexathemes' ) . ' <small>' . count( $skins ) . '</small></button>';
		foreach ( $labels as $kind => $label ) {
			if ( ! empty( $counts[ $kind ] ) ) {
				echo '<button type="button" data-kind="' . esc_attr( $kind ) . '" aria-pressed="false">' . esc_html( $label ) . ' <small>' . (int) $counts[ $kind ] . '</small></button>';
			}
		}
		echo '</div>';
	}

	/** Plugins a skin needs: one closed line when everything is ready, the open list when something is missing. */
	private static function requirements( Skin $skin ): void {
		if ( ! $skin->requirements() ) {
			return;
		}
		$ready = ! Requirements::unmet( $skin );
		echo '<details class="hxt-reqbox"' . ( $ready ? '' : ' open' ) . '><summary>' . esc_html( $ready ? __( 'Required plugins: ready', 'hexathemes' ) : __( 'Required plugins', 'hexathemes' ) ) . '</summary><ul class="hxt-reqs">';
		foreach ( $skin->requirements() as $req ) {
			self::requirement_line( $req );
		}
		echo '</ul></details>';
	}

	/** Add-ons (HexaAddOns modules) the skin uses: one closed line with the list inside. */
	private static function addons( Skin $skin ): void {
		$list = Addons::of( $skin );
		if ( ! $list ) {
			return;
		}
		/* translators: 1: add-ons that are switched on, 2: all add-ons of the skin */
		echo '<details class="hxt-reqbox"><summary>' . esc_html( sprintf( __( 'Add-ons: %1$d of %2$d on', 'hexathemes' ), count( array_filter( $list ) ), count( $list ) ) ) . '</summary><ul class="hxt-reqs">';
		foreach ( $list as $slug => $on ) {
			echo '<li class="hxt-req hxt-req--' . esc_attr( $on ? 'active' : 'inactive' ) . '">' . esc_html( Addons::title( $slug ) ) . ' <span class="hxt-badge">' . esc_html( $on ? __( 'On', 'hexathemes' ) : __( 'Off', 'hexathemes' ) ) . '</span></li>';
		}
		echo '</ul></details>';
	}

	/** Checkboxes of the import form about add-ons. */
	private static function addon_options( Skin $skin ): void {
		$off = count( Addons::missing( $skin ) );
		if ( $off ) {
			/* translators: %d: number of add-ons */
			echo '<p class="hxt-demo"><label><input type="checkbox" name="hexathemes_addons" value="1" checked> ' . esc_html( sprintf( _n( 'Switch on the %d add-on the skin uses', 'Switch on the %d add-ons the skin uses', $off, 'hexathemes' ), $off ) ) . '</label></p>';
		}
		$extras = array_intersect_key( $skin->extras(), Addons::of( $skin ) );
		if ( $extras ) {
			/* translators: %s: list of add-ons */
			echo '<p class="hxt-demo"><label><input type="checkbox" name="hexathemes_extras" value="1"' . checked( 'onepage' !== $skin->page_type() || 'page' !== get_option( 'show_on_front' ), true, false ) . '> ' . esc_html( sprintf( __( 'After publishing, also set up for the whole site: %s (add-ons you have set yourself stay as they are)', 'hexathemes' ), implode( ', ', array_map( array( Addons::class, 'title' ), array_keys( $extras ) ) ) ) ) . '</label></p>';
		}
	}

	/** Pages made from skins, with their actions. */
	private static function render_instances(): void {
		$items = self::instances();
		if ( ! $items ) {
			return;
		}
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		echo '<h2>' . esc_html__( 'Your skins', 'hexathemes' ) . '</h2>';
		echo '<table class="widefat striped hxt-mine"><thead><tr><th>' . esc_html__( 'Page', 'hexathemes' ) . '</th><th>' . esc_html__( 'Skin', 'hexathemes' ) . '</th><th>' . esc_html__( 'Status', 'hexathemes' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $items as $p ) {
			$meta = self::meta( $p->ID );
			$skin = $meta ? Registry::get( $meta['slug'], $meta['lang'] ) : null;
			$warn = '';
			if ( $skin && Requirements::unmet( $skin ) ) {
				$warn = ' <span class="hxt-badge hxt-badge--warn">' . esc_html__( 'Required plugin missing', 'hexathemes' ) . '</span>';
			}
			if ( $front === $p->ID ) {
				$warn .= ' <span class="hxt-badge hxt-badge--front">' . esc_html__( 'Front page', 'hexathemes' ) . '</span>';
			}
			echo '<tr><td>' . esc_html( get_the_title( $p ) ) . '</td><td>' . esc_html( $skin ? $skin->name() : ( $meta['slug'] ?? '' ) ) . $warn . '</td><td>' . esc_html( get_post_status_object( $p->post_status )->label ?? $p->post_status ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $warn is built only from escaped strings above.
			if ( $skin ) {
				echo '<a class="button button-primary" href="' . esc_url( self::url( array( 'skin' => $p->ID ) ) ) . '">' . esc_html__( 'Customize', 'hexathemes' ) . '</a> ';
			}
			echo '<a class="button" href="' . esc_url( Bridge::editor_url( $p->ID ) ) . '">' . esc_html__( 'Edit in builder', 'hexathemes' ) . '</a> ';
			if ( current_user_can( 'delete_post', $p->ID ) ) {
				$del     = wp_nonce_url( add_query_arg( array( 'action' => 'hexathemes_trash', 'post' => $p->ID ), admin_url( 'admin-post.php' ) ), 'hexathemes_trash_' . $p->ID );
				/* translators: %s: page title */
				$confirm = sprintf( __( 'Move the page "%s" to the trash? You can restore it from Pages > Trash.', 'hexathemes' ), get_the_title( $p ) );
				echo '<a class="hxt-delete" href="' . esc_url( $del ) . '" onclick="return confirm(' . esc_attr( (string) wp_json_encode( $confirm ) ) . ');">' . esc_html__( 'Delete', 'hexathemes' ) . '</a>';
			}
			if ( $skin ) {
				self::theme_button( $p->ID, false );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/** Sample photos in the media library, with a button to delete the unused ones. */
	private static function render_samples(): void {
		$all = Samples::all();
		if ( ! $all ) {
			return;
		}
		$unused = count( Samples::unused() );
		echo '<p class="hxt-samples description">';
		/* translators: 1: number of sample photos, 2: number not used on any page */
		echo esc_html( sprintf( __( 'Sample photos in the media library: %1$d (not used on any page: %2$d). They are free to use (CC0 licence); replace them with your own photos when you can.', 'hexathemes' ), count( $all ), $unused ) );
		if ( $unused && current_user_can( 'delete_posts' ) ) {
			echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_samples_clean">';
			wp_nonce_field( 'hexathemes_samples_clean' );
			echo '<button class="button" type="submit">' . esc_html__( 'Delete unused sample photos', 'hexathemes' ) . '</button></form>';
			return;
		}
		echo '</p>';
	}

	private static function render_panel( int $post_id ): void {
		$meta = self::meta( $post_id );
		$skin = $meta ? Registry::get( $meta['slug'], $meta['lang'] ) : null;
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'All skins', 'hexathemes' ) . '</a></p>';
		if ( ! $meta || ! $skin ) {
			echo '<p>' . esc_html__( 'The skin used by this page is no longer installed.', 'hexathemes' ) . '</p>';
			return;
		}
		$values = array_merge( $skin->defaults(), $meta['values'] );
		$edited = '' !== $meta['hash'] && self::tree_hash( $post_id ) !== $meta['hash'];
		$title  = get_the_title( $post_id );
		$own    = (string) get_post_field( 'post_title', $post_id, 'raw' ) !== $skin->name(); // compared raw: the shown title has typographic dashes.
		echo '<h2>' . esc_html( $title ) . ( $own ? ' <small>' . esc_html( $skin->name() ) . '</small>' : '' ) . '</h2>';
		echo '<div class="hxt-actions"><a class="button" href="' . esc_url( Bridge::editor_url( $post_id ) ) . '">' . esc_html__( 'Edit in builder', 'hexathemes' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( (string) get_edit_post_link( $post_id ) ) . '">' . esc_html__( 'Page settings', 'hexathemes' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( (string) get_preview_post_link( $post_id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'hexathemes' ) . '</a> ';
		self::theme_button( $post_id );
		self::front_button( $post_id );
		echo '</div>';

		$fields = $skin->fields();
		$groups = array_filter( $skin->groups(), static fn( $g ) => in_array( $g['id'], array_column( $fields, 'group' ), true ) );
		// Tabs work with JavaScript; without it every part is shown one under another.
		echo '<nav class="hxt-tabs" hidden aria-label="' . esc_attr__( 'Skin settings', 'hexathemes' ) . '">';
		foreach ( $groups as $group ) {
			echo '<button type="button" data-tab="' . esc_attr( $group['id'] ) . '">' . esc_html( $group['label'] ) . '</button>';
		}
		echo '<button type="button" data-tab="parts">' . esc_html__( 'Pages and plugins', 'hexathemes' ) . '</button><button type="button" data-tab="version">' . esc_html__( 'Skin version', 'hexathemes' ) . '</button></nav>';

		echo '<form class="hxt-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="hexathemes_apply"><input type="hidden" name="post" value="' . esc_attr( (string) $post_id ) . '">';
		wp_nonce_field( 'hexathemes_apply_' . $post_id );
		foreach ( $groups as $group ) {
			$in_group = array_filter( $fields, static fn( $f ) => $f['group'] === $group['id'] );
			echo '<section data-panel="' . esc_attr( $group['id'] ) . '"><h3>' . esc_html( $group['label'] ) . '</h3><table class="form-table" role="presentation">';
			foreach ( $in_group as $f ) {
				echo '<tr><th scope="row"><label for="hexathemes-f-' . esc_attr( $f['key'] ) . '">' . esc_html( $f['label'] ) . '</label></th><td>';
				self::field( $f, (string) ( $values[ $f['key'] ] ?? '' ) );
				if ( Forms::FIELD === $f['key'] ) {
					self::form_hint( (string) ( $values[ $f['key'] ] ?? '' ) );
				}
				if ( '' !== $f['help'] ) {
					echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
				}
				echo '</td></tr>';
			}
			echo '</table></section>';
		}
		echo '<div class="hxt-save">';
		if ( $edited ) {
			echo '<div class="notice notice-warning inline"><p><label><input type="checkbox" name="hexathemes_overwrite" value="1"> ' . esc_html__( 'This page was changed in the builder. Saving here regenerates it from the skin and overwrites those changes (a revision is kept).', 'hexathemes' ) . '</label></p></div>';
		}
		$locked = ! License::allows( $skin );
		if ( $locked ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This skin needs an active HexaThemes PRO licence to be changed here. You can still edit the page in the builder.', 'hexathemes' ) . '</p></div>';
		}
		echo '<p><button class="button button-primary" type="submit"' . ( $locked ? ' disabled' : '' ) . '>' . esc_html__( 'Save and update the page', 'hexathemes' ) . '</button></p></div></form>';

		echo '<section data-panel="parts"><h3>' . esc_html__( 'Pages and plugins', 'hexathemes' ) . '</h3>';
		if ( 'onepage' !== $skin->page_type() ) {
			self::shop_box( $post_id, $skin );
		}
		if ( $skin->requirements() ) {
			echo '<div class="hxt-card">';
			self::requirements( $skin );
			echo '</div>';
		} elseif ( 'onepage' === $skin->page_type() ) {
			echo '<p>' . esc_html__( 'This skin is a single page and needs no other plugins.', 'hexathemes' ) . '</p>';
		}
		echo '</section><section data-panel="version">';
		self::version_box( $post_id, $skin, $locked );
		echo '</section>';
	}

	/** The main step: the skin becomes the theme of the site. Or a note that it already is. */
	public static function theme_button( int $post_id, bool $main = true ): void {
		if ( Theme::page() === $post_id ) {
			echo '<span class="hxt-badge hxt-badge--front">' . esc_html__( 'Active theme', 'hexathemes' ) . '</span>';
			return;
		}
		if ( ! Theme::allowed() || ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_theme"><input type="hidden" name="post" value="' . esc_attr( (string) $post_id ) . '">';
		wp_nonce_field( 'hexathemes_theme_' . $post_id );
		$text = 'publish' === get_post_status( $post_id ) ? __( 'Use as the theme of the site', 'hexathemes' ) : __( 'Publish and use as the theme of the site', 'hexathemes' );
		echo '<button class="button' . ( $main ? ' button-primary' : '' ) . '" type="submit">' . esc_html( $text ) . '</button></form>';
	}

	/** Only the front page, the theme stays: the second choice, or the main one where themes cannot be installed. */
	private static function front_button( int $post_id ): void {
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post_id ) {
			echo '<span class="hxt-badge hxt-badge--front">' . esc_html__( 'Front page', 'hexathemes' ) . '</span>';
			return;
		}
		if ( ! current_user_can( 'publish_pages' ) || Theme::page() === $post_id ) {
			return;
		}
		$draft = 'publish' !== get_post_status( $post_id );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_front"><input type="hidden" name="post" value="' . esc_attr( (string) $post_id ) . '">';
		wp_nonce_field( 'hexathemes_front_' . $post_id );
		echo '<button class="button' . ( Theme::allowed() ? '' : ' button-primary' ) . '" type="submit">' . esc_html( $draft ? __( 'Publish only as the front page', 'hexathemes' ) : __( 'Set only as the front page', 'hexathemes' ) ) . '</button></form>';
	}

	/** Shop skin: where its header, footer and shop templates are, sample products. */
	private static function shop_box( int $post_id, Skin $skin ): void {
		echo '<div class="hxt-card"><h4>' . esc_html( 'shop' === $skin->page_type() ? __( 'Shop', 'hexathemes' ) : __( 'Site', 'hexathemes' ) ) . '</h4><ul>';
		if ( get_post_meta( $post_id, Parts::WAIT, true ) ) {
			echo '<li>' . esc_html__( 'The header, footer and templates below appear on the whole site once you publish this page.', 'hexathemes' ) . '</li>';
		}
		$have = array_column( $skin->parts(), 'type' );
		$ids   = get_post_meta( $post_id, Parts::META, true );
		$ids   = is_array( $ids ) ? $ids : array();
		$names = array(
			'header'       => __( 'Header (whole site)', 'hexathemes' ),
			'footer'       => __( 'Footer (whole site)', 'hexathemes' ),
			'shop_product' => __( 'Product page template', 'hexathemes' ),
			'shop_archive' => __( 'Shop and category pages template', 'hexathemes' ),
			'card'         => __( 'Card of an entry in the lists', 'hexathemes' ),
			'post_single'  => __( 'Template of a single entry', 'hexathemes' ),
			'post_archive' => __( 'Template of the lists of entries', 'hexathemes' ),
			'not_found'    => __( '404 page', 'hexathemes' ),
		);
		foreach ( $names as $type => $label ) {
			$id = in_array( $type, $have, true ) ? absint( $ids[ $type ] ?? 0 ) : 0;
			if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
				echo '<li>' . esc_html( $label ) . ': <a href="' . esc_url( Bridge::editor_url( $id ) ) . '">' . esc_html__( 'Edit in builder', 'hexathemes' ) . '</a></li>';
			}
		}
		foreach ( $skin->pages() as $def ) {
			$id = Pages::ids( $post_id )[ $def['slug'] ] ?? 0;
			if ( $id && 'trash' !== get_post_status( $id ) ) {
				echo '<li>' . esc_html( $def['title'] ) . ' (' . esc_html( get_post_status( $id ) ) . '): <a href="' . esc_url( Bridge::editor_url( $id ) ) . '">' . esc_html__( 'Edit in builder', 'hexathemes' ) . '</a></li>';
			}
		}
		echo '</ul>';
		$n = Demo::count();
		$entries = Entries::count();
		if ( $entries && current_user_can( 'delete_others_posts' ) ) {
			/* translators: %d: number of sample entries */
			echo '<p>' . esc_html( sprintf( _n( 'The site holds %d sample entry from a skin.', 'The site holds %d sample entries from a skin.', $entries, 'hexathemes' ), $entries ) ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_entries_delete">';
			wp_nonce_field( 'hexathemes_entries_delete' );
			echo '<button class="button" type="submit" onclick="return confirm(' . esc_attr( (string) wp_json_encode( __( 'Delete the sample posts, events and their categories? Your own entries stay.', 'hexathemes' ) ) ) . ');">' . esc_html__( 'Delete the sample entries', 'hexathemes' ) . '</button></form>';
		}
		if ( $n['products'] && current_user_can( 'delete_products' ) ) {
			/* translators: %d: number of sample products */
			echo '<p>' . esc_html( sprintf( _n( 'The shop holds %d sample product from a skin.', 'The shop holds %d sample products from a skin.', $n['products'], 'hexathemes' ), $n['products'] ) ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexathemes_demo_delete">';
			wp_nonce_field( 'hexathemes_demo_delete' );
			echo '<button class="button" type="submit" onclick="return confirm(' . esc_attr( (string) wp_json_encode( __( 'Delete the sample products, their reviews and the sample categories? Your own products stay.', 'hexathemes' ) ) ) . ');">' . esc_html__( 'Delete the sample products', 'hexathemes' ) . '</button></form>';
		}
		echo '</div>';
	}

	/** "Save as the skin's version": the page as edited in the builder becomes the skin (on this site, and as a file for the package). */
	private static function version_box( int $post_id, Skin $skin, bool $locked ): void {
		$post = admin_url( 'admin-post.php' );
		echo '<div class="hxt-card"><h3>' . esc_html__( 'Skin version', 'hexathemes' ) . '</h3>';
		echo '<p class="description">' . esc_html__( 'Improved this page in the builder? Save it as the skin\'s version: new imports and previews of this skin on this site will look like this page. Texts, photos and colours from the panel above stay editable; what you changed by hand in the builder is kept as you made it.', 'hexathemes' ) . '</p>';
		if ( $skin->has_own_layout() ) {
			echo '<p><strong>' . esc_html__( 'This site uses its own saved version of this skin.', 'hexathemes' ) . '</strong></p>';
		}
		echo '<form method="post" action="' . esc_url( $post ) . '" style="display:inline">';
		echo '<input type="hidden" name="action" value="hexathemes_version_save"><input type="hidden" name="post" value="' . esc_attr( (string) $post_id ) . '">';
		wp_nonce_field( 'hexathemes_version_save_' . $post_id );
		echo '<button class="button button-primary" type="submit"' . ( $locked ? ' disabled' : '' ) . '>' . esc_html__( 'Save as the skin\'s version', 'hexathemes' ) . '</button></form> ';
		$dl = wp_nonce_url( add_query_arg( array( 'action' => 'hexathemes_version_download', 'post' => $post_id ), $post ), 'hexathemes_version_download_' . $post_id );
		echo '<a class="button" href="' . esc_url( $dl ) . '">' . esc_html__( 'Download layout.json', 'hexathemes' ) . '</a> ';
		if ( $skin->has_own_layout() ) {
			echo '<form method="post" action="' . esc_url( $post ) . '" style="display:inline">';
			echo '<input type="hidden" name="action" value="hexathemes_version_reset"><input type="hidden" name="post" value="' . esc_attr( (string) $post_id ) . '">';
			wp_nonce_field( 'hexathemes_version_reset_' . $post_id );
			echo '<button class="button" type="submit">' . esc_html__( 'Use the version from the plugin again', 'hexathemes' ) . '</button></form>';
		}
		echo '<p class="description">' . esc_html__( 'To ship it with the plugin (also on new sites), the file goes into the skin\'s folder in the package: skins/<skin>/layout.json.', 'hexathemes' ) . '</p></div>';
	}

	/** Warn when the skin's form is empty or points at a missing Contact Form 7 form, and list the site's forms. */
	private static function form_hint( string $value ): void {
		$forms = Forms::all();
		if ( '' === trim( $value ) && Bridge::has_widget( Forms::WIDGET ) ) {
			echo '<p class="description">' . esc_html__( 'Empty: the page shows the form of HexaAddOns. Its fields and texts are edited in the builder, messages are under HexaBuilder > Form messages. Paste a shortcode to use another form.', 'hexathemes' ) . '</p>';
		} elseif ( '' === trim( $value ) || Forms::is_broken( $value ) ) {
			$link = Forms::cf7_active() ? ' <a href="' . esc_url( admin_url( 'admin.php?page=wpcf7-new' ) ) . '">' . esc_html__( 'Create a form', 'hexathemes' ) . '</a>' : '';
			echo '<p class="hxt-warn">' . esc_html__( 'The page shows no contact form: no existing Contact Form 7 form is set here.', 'hexathemes' ) . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		if ( $forms ) {
			echo '<p class="description">' . esc_html__( 'Your forms:', 'hexathemes' ) . ' ';
			foreach ( $forms as $i => $form ) {
				echo ( $i ? ', ' : '' ) . '<code>' . esc_html( Forms::shortcode_for( $form ) ) . '</code>';
			}
			echo '</p>';
		}
	}

	/** @param array<string,mixed> $f Field definition. */
	private static function field( array $f, string $value ): void {
		$name = 'hexathemes_skin[' . $f['key'] . ']';
		$id   = 'hexathemes-f-' . $f['key'];
		switch ( $f['type'] ) {
			case 'number':
				echo '<input class="small-text" type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( (string) $f['min'] ) . '" max="' . esc_attr( (string) $f['max'] ) . '"> ' . esc_html( $f['unit'] );
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f['options'] as $v => $label ) {
					echo '<option value="' . esc_attr( (string) $v ) . '"' . selected( $value, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'color':
				echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'image':
				$src = $value ? wp_get_attachment_image_url( (int) $value, 'thumbnail' ) : '';
				echo '<div class="hxt-media"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				echo '<img class="hxt-media__preview" alt="" src="' . esc_url( (string) $src ) . '"' . ( $src ? '' : ' hidden' ) . '> ';
				echo '<button type="button" class="button hxt-media__pick">' . esc_html__( 'Choose image', 'hexathemes' ) . '</button> ';
				echo '<button type="button" class="button-link hxt-media__clear"' . ( $src ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'hexathemes' ) . '</button></div>';
				break;
			case 'gallery':
				echo '<div class="hxt-gallery"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				echo '<span class="hxt-gallery__thumbs">';
				foreach ( array_filter( array_map( 'absint', explode( ',', $value ) ) ) as $img ) {
					$src = wp_get_attachment_image_url( $img, 'thumbnail' );
					if ( $src ) {
						echo '<img alt="" src="' . esc_url( $src ) . '">';
					}
				}
				echo '</span> <button type="button" class="button hxt-gallery__pick">' . esc_html__( 'Choose images', 'hexathemes' ) . '</button> ';
				echo '<button type="button" class="button-link hxt-gallery__clear"' . ( '' === $value ? ' hidden' : '' ) . '>' . esc_html__( 'Remove all', 'hexathemes' ) . '</button></div>';
				break;
			default:
				$type = 'email' === $f['type'] ? 'email' : ( 'url' === $f['type'] ? 'url' : 'text' );
				echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
	}
}
