<?php
/**
 * Administrator-approved advertisement codes.
 *
 * Custom HTML/JavaScript ad code is NEVER stored in block attributes (which any
 * author can edit). It lives in a private "Ad code" post type that only users
 * with the plugin admin capability can open, and it is only saved when the
 * current user also has the "unfiltered_html" capability. The Advertisement
 * block stores just the ad code's id.
 *
 * At render time the code is printed only if the user who last saved it still
 * has "unfiltered_html" (for example, a demoted administrator's code stops
 * rendering).
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Ad code store.
 */
final class Ad_Codes {

	/**
	 * Post type.
	 */
	const POST_TYPE = 'advercio_ad_code';

	/**
	 * Meta: code.
	 */
	const META_CODE = '_advercio_ad_code';

	/**
	 * Meta: user who saved the code.
	 */
	const META_AUTHOR = '_advercio_ad_code_saved_by';

	/**
	 * Nonce.
	 */
	const NONCE = 'advercio_news_blocks_ad_code';

	/**
	 * Max code length (bytes).
	 */
	const MAX_LENGTH = 65535;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_filter( 'post_updated_messages', array( $this, 'messages' ) );
	}

	/**
	 * Register the private post type.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$cap = Plugin::admin_capability();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Ad codes', 'advercio-news-blocks' ),
					'singular_name' => __( 'Ad code', 'advercio-news-blocks' ),
					'add_new_item'  => __( 'Add ad code', 'advercio-news-blocks' ),
					'edit_item'     => __( 'Edit ad code', 'advercio-news-blocks' ),
					'all_items'     => __( 'Ad codes', 'advercio-news-blocks' ),
					'not_found'     => __( 'No ad codes yet.', 'advercio-news-blocks' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => Admin::parent_slug(),
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	/**
	 * Meta box for the code.
	 *
	 * @return void
	 */
	public function add_meta_box(): void {
		add_meta_box( 'advercio-ad-code', __( 'Advertisement code', 'advercio-news-blocks' ), array( $this, 'render_meta_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Meta box HTML.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_meta_box( \WP_Post $post ): void {
		$code = (string) get_post_meta( $post->ID, self::META_CODE, true );
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your account cannot save unfiltered HTML, so the code below is read-only. Ask a site administrator (or the network super admin on multisite).', 'advercio-news-blocks' ) . '</p></div>';
		}
		printf(
			'<textarea name="advercio_ad_code" id="advercio-ad-code" class="large-text code" rows="12" spellcheck="false"%s>%s</textarea>',
			current_user_can( 'unfiltered_html' ) ? '' : ' readonly',
			esc_textarea( $code )
		);
		echo '<p class="description">' . esc_html__( 'Paste the code from your ad network (for example a Google AdSense unit). It is printed exactly as entered wherever an Advercio Advertisement block selects this ad code. Only add code from sources you trust.', 'advercio-news-blocks' ) . '</p>';
	}

	/**
	 * Save the code (requires admin capability + unfiltered_html + nonce).
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		if ( ! current_user_can( Plugin::admin_capability() ) || ! current_user_can( 'unfiltered_html' ) || ! isset( $_POST['advercio_ad_code'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw ad code is intentional for users with unfiltered_html; it is never shown to or editable by other roles.
		$code = (string) wp_unslash( $_POST['advercio_ad_code'] );
		$code = substr( $code, 0, self::MAX_LENGTH );
		update_post_meta( $post_id, self::META_CODE, wp_slash( $code ) );
		update_post_meta( $post_id, self::META_AUTHOR, get_current_user_id() );
	}

	/**
	 * Admin messages for the post type.
	 *
	 * @param array<string, array<int, string>> $messages Messages.
	 * @return array<string, array<int, string>>
	 */
	public function messages( $messages ) {
		$messages[ self::POST_TYPE ] = array(
			1 => __( 'Ad code updated.', 'advercio-news-blocks' ),
			6 => __( 'Ad code saved.', 'advercio-news-blocks' ),
		);
		return $messages;
	}

	/**
	 * Code to print for an ad code id, or empty string when it must not be printed.
	 *
	 * @param int $id Ad code post id.
	 * @return string Raw, administrator-approved code.
	 */
	public static function code( int $id ): string {
		if ( $id <= 0 ) {
			return '';
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return '';
		}
		$author = (int) get_post_meta( $id, self::META_AUTHOR, true );
		if ( $author <= 0 || ! user_can( $author, 'unfiltered_html' ) ) {
			return '';
		}
		$code = (string) get_post_meta( $id, self::META_CODE, true );
		/**
		 * Filters an ad code right before output.
		 *
		 * @param string $code Code.
		 * @param int    $id   Ad code id.
		 */
		return (string) apply_filters( 'advercio_news_blocks_ad_code', $code, $id );
	}

	/**
	 * Published ad codes for the editor dropdown (titles only, never the code).
	 *
	 * @return array<int, array{id: int, title: string}>
	 */
	public static function choices(): array {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$out[] = array(
				'id'    => (int) $post->ID,
				'title' => '' !== $post->post_title ? html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) : '#' . $post->ID,
			);
		}
		return $out;
	}
}
