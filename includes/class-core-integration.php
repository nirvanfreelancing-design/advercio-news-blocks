<?php
/**
 * Integration with Advercio News Core (the news-management plugin).
 *
 * Every call into the core plugin goes through this adapter. It only uses
 * interfaces verified in the core's source (see docs/COMPATIBILITY.md):
 *
 * - Documented REST routes, dispatched internally with rest_do_request():
 *   GET /advercio-news-core/v1/breaking, GET /advercio-news-core/v1/trending.
 * - Documented template tags: advercio_news_core_get_label(),
 *   advercio_news_core_get_views(), advercio_news_core_get_meta().
 * - Documented storage: taxonomy "advercio_label", term meta "advercio_label_color".
 * - Documented actions: advercio_news_core_breaking_changed, advercio_news_core_featured_changed.
 * - One public static method that is not in the core README's API list:
 *   \Advercio\NewsCore\Featured_News::get_posts( $limit, $category_id ), guarded by is_callable().
 *
 * When the core plugin is missing, every method returns null/empty and blocks
 * fall back to plain WordPress data. Nothing here writes core data.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Core plugin adapter.
 */
final class Core_Integration {

	/**
	 * Minimum supported core version.
	 */
	const MIN_VERSION = '1.0.0';

	/**
	 * REST namespace of the core plugin.
	 */
	const REST_NAMESPACE = '/advercio-news-core/v1';

	/**
	 * Editorial labels taxonomy registered by the core plugin.
	 */
	const LABEL_TAXONOMY = 'advercio_label';

	/**
	 * Term meta holding a label colour.
	 */
	const LABEL_COLOR_META = 'advercio_label_color';

	/**
	 * Transient for breaking items.
	 */
	const BREAKING_CACHE = 'advercio_news_blocks_breaking';

	/**
	 * Trending periods supported by the core REST route.
	 */
	const PERIODS = array( 'day', 'week', 'month', 'all' );

	/**
	 * User meta flag for the dismissed "core missing" notice.
	 */
	const NOTICE_META = 'advercio_news_blocks_core_notice_dismissed';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'advercio_news_core_breaking_changed', array( __CLASS__, 'flush_breaking_cache' ) );
		add_action( 'admin_notices', array( $this, 'missing_core_notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss_notice' ) );
	}

	/**
	 * Whether Advercio News Core is active in a supported version.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		$active = defined( 'ADVERCIO_NEWS_CORE_VERSION' )
			&& version_compare( (string) constant( 'ADVERCIO_NEWS_CORE_VERSION' ), self::MIN_VERSION, '>=' )
			&& function_exists( 'advercio_news_core_get_label' );
		/**
		 * Filters whether the Advercio News Core integration is used.
		 *
		 * Return false to force WordPress-only fallbacks (for example while testing).
		 *
		 * @param bool $active Detected state.
		 */
		return (bool) apply_filters( 'advercio_news_blocks_core_active', $active );
	}

	/**
	 * Installed core version, or empty string.
	 *
	 * @return string
	 */
	public static function version(): string {
		return defined( 'ADVERCIO_NEWS_CORE_VERSION' ) ? (string) constant( 'ADVERCIO_NEWS_CORE_VERSION' ) : '';
	}

	/**
	 * Feature availability for the editor and the status screen.
	 *
	 * @return array<string, bool>
	 */
	public static function features(): array {
		$active = self::is_active();
		return array(
			'active'   => $active,
			'breaking' => $active,
			'trending' => $active,
			'featured' => $active && is_callable( array( '\Advercio\NewsCore\Featured_News', 'get_posts' ) ),
			'labels'   => $active && taxonomy_exists( self::LABEL_TAXONOMY ),
			'views'    => $active && function_exists( 'advercio_news_core_get_views' ),
			'meta'     => $active && function_exists( 'advercio_news_core_get_meta' ),
		);
	}

	/**
	 * Dispatch a documented core REST route internally (no HTTP request).
	 *
	 * @param string               $route  Route below the core namespace, e.g. "/breaking".
	 * @param array<string, mixed> $params Query parameters.
	 * @return array<int, mixed>|null Response data, or null on any error.
	 */
	private static function rest_get( string $route, array $params = array() ): ?array {
		if ( ! function_exists( 'rest_do_request' ) ) {
			return null;
		}
		$request = new \WP_REST_Request( 'GET', self::REST_NAMESPACE . $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$response = rest_do_request( $request );
		if ( $response->is_error() || 200 !== $response->get_status() ) {
			return null;
		}
		$data = $response->get_data();
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Live breaking headlines from the core plugin.
	 *
	 * @param int $limit Max items (1–50).
	 * @return array<int, array{id: int, headline: string, url: string}>|null Null when unavailable.
	 */
	public static function breaking_items( int $limit ): ?array {
		if ( ! self::is_active() ) {
			return null;
		}
		$items = get_transient( self::BREAKING_CACHE );
		if ( ! is_array( $items ) ) {
			$data = self::rest_get( '/breaking' );
			if ( null === $data ) {
				return null;
			}
			$items = array();
			foreach ( $data as $row ) {
				if ( ! is_array( $row ) || empty( $row['headline'] ) ) {
					continue;
				}
				$items[] = array(
					'id'       => isset( $row['id'] ) ? (int) $row['id'] : 0,
					'headline' => (string) $row['headline'],
					'url'      => isset( $row['url'] ) ? (string) $row['url'] : '',
				);
			}
			// Short cache: the core clears it through advercio_news_core_breaking_changed; schedules are re-checked every minute.
			set_transient( self::BREAKING_CACHE, $items, MINUTE_IN_SECONDS );
		}
		return array_slice( $items, 0, max( 1, min( 50, $limit ) ) );
	}

	/**
	 * Clear cached breaking items.
	 *
	 * @return void
	 */
	public static function flush_breaking_cache(): void {
		delete_transient( self::BREAKING_CACHE );
	}

	/**
	 * Featured posts chosen in the core plugin (published, enabled, not expired, in editorial order).
	 *
	 * @param int $limit       Max posts.
	 * @param int $category_id Optional category.
	 * @return \WP_Post[]|null Null when unavailable.
	 */
	public static function featured_posts( int $limit, int $category_id = 0 ): ?array {
		$callable = array( '\Advercio\NewsCore\Featured_News', 'get_posts' );
		if ( ! self::is_active() || ! is_callable( $callable ) ) {
			return null;
		}
		$posts = call_user_func( $callable, max( 1, min( 50, $limit ) ), max( 0, $category_id ) );
		return is_array( $posts ) ? array_values( array_filter( $posts, static fn( $p ) => $p instanceof \WP_Post ) ) : null;
	}

	/**
	 * Trending posts ranked by the core plugin's view counts.
	 *
	 * @param string $period      day|week|month|all.
	 * @param int    $limit       1–20 (the core route maximum).
	 * @param int    $category_id Optional category.
	 * @return array<int, array{post: \WP_Post, views: int}>|null Null when unavailable.
	 */
	public static function trending( string $period, int $limit, int $category_id = 0 ): ?array {
		if ( ! self::is_active() ) {
			return null;
		}
		$period = in_array( $period, self::PERIODS, true ) ? $period : 'week';
		$limit  = max( 1, min( 20, $limit ) );
		$key    = 'advercio_news_blocks_trending_' . md5( $period . '|' . $limit . '|' . $category_id );
		$rows   = get_transient( $key );
		if ( ! is_array( $rows ) ) {
			$data = self::rest_get(
				'/trending',
				array(
					'period'   => $period,
					'count'    => $limit,
					'category' => max( 0, $category_id ),
				)
			);
			if ( null === $data ) {
				return null;
			}
			$rows = array();
			foreach ( $data as $row ) {
				if ( is_array( $row ) && ! empty( $row['id'] ) ) {
					$rows[] = array(
						'id'    => (int) $row['id'],
						'views' => isset( $row['views'] ) ? (int) $row['views'] : 0,
					);
				}
			}
			set_transient( $key, $rows, 5 * MINUTE_IN_SECONDS );
		}//end if
		if ( empty( $rows ) ) {
			return array();
		}
		$ids   = array_column( $rows, 'id' );
		$views = array_column( $rows, 'views', 'id' );
		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => $ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => count( $ids ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$out[] = array(
				'post'  => $post,
				'views' => (int) ( $views[ $post->ID ] ?? 0 ),
			);
		}
		return $out;
	}

	/**
	 * Editorial label of a post.
	 *
	 * @param \WP_Post $post Post.
	 * @return array{name: string, slug: string, color: string, id: int}|null
	 */
	public static function label( \WP_Post $post ): ?array {
		if ( ! self::is_active() ) {
			return null;
		}
		$term = advercio_news_core_get_label( $post );
		if ( ! $term instanceof \WP_Term ) {
			return null;
		}
		$color = sanitize_hex_color( (string) get_term_meta( $term->term_id, self::LABEL_COLOR_META, true ) );
		return array(
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'slug'  => $term->slug,
			'color' => $color ? $color : '',
		);
	}

	/**
	 * All-time views of a post, or null when unavailable.
	 *
	 * @param \WP_Post $post Post.
	 * @return int|null
	 */
	public static function views( \WP_Post $post ): ?int {
		if ( ! self::is_active() || ! function_exists( 'advercio_news_core_get_views' ) ) {
			return null;
		}
		return (int) advercio_news_core_get_views( $post );
	}

	/**
	 * Article meta from the core plugin (subtitle, reporter, editor, image_caption, image_credit, update_note).
	 *
	 * @param \WP_Post $post Post.
	 * @param string   $key  Key.
	 * @return string
	 */
	public static function meta( \WP_Post $post, string $key ): string {
		if ( ! self::is_active() || ! function_exists( 'advercio_news_core_get_meta' ) ) {
			return '';
		}
		return (string) advercio_news_core_get_meta( $key, $post );
	}

	/**
	 * Editorial labels for editor dropdowns.
	 *
	 * @return array<int, array{id: int, name: string}>
	 */
	public static function label_terms(): array {
		if ( ! self::is_active() || ! taxonomy_exists( self::LABEL_TAXONOMY ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => self::LABEL_TAXONOMY,
				'hide_empty' => false,
				'number'     => 100,
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$out[] = array(
					'id'   => (int) $term->term_id,
					'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			}
		}
		return $out;
	}

	/**
	 * Admin notice when the core plugin is missing.
	 *
	 * @return void
	 */
	public function missing_core_notice(): void {
		if ( self::is_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$pages  = array( 'dashboard', 'plugins', 'toplevel_page_' . Admin::PAGE, 'advercio-news_page_' . Admin::PAGE );
		if ( ! $screen || ! in_array( $screen->id, $pages, true ) ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( add_query_arg( 'advercio_news_blocks_dismiss_core', '1' ), 'advercio_news_blocks_dismiss_core' );
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Advercio News Blocks', 'advercio-news-blocks' ) . ':</strong> ';
		esc_html_e( 'Advercio News Core is not active. Breaking News, Featured News and Trending News blocks use plain WordPress fallbacks (posts from a category, sticky posts, most-commented posts), and editorial labels and view counts are hidden. Activate Advercio News Core to use its editorial data.', 'advercio-news-blocks' );
		echo ' <a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', 'advercio-news-blocks' ) . '</a></p></div>';
	}

	/**
	 * Handle the notice dismissal link.
	 *
	 * @return void
	 */
	public function maybe_dismiss_notice(): void {
		if ( ! isset( $_GET['advercio_news_blocks_dismiss_core'] ) ) {
			return;
		}
		check_admin_referer( 'advercio_news_blocks_dismiss_core' );
		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		wp_safe_redirect( remove_query_arg( array( 'advercio_news_blocks_dismiss_core', '_wpnonce' ) ) );
		exit;
	}
}
