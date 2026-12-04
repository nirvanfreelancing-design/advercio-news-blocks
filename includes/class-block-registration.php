<?php
/**
 * Registers the block category and every block from build/blocks/<slug>/block.json.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

use Advercio\NewsBlocks\Blocks\Block;

defined( 'ABSPATH' ) || exit;

/**
 * Block registration.
 */
final class Block_Registration {

	/**
	 * Block category slug.
	 */
	const CATEGORY = 'advercio-news-blocks';

	/**
	 * Renderer classes, keyed by slug.
	 *
	 * @return array<string, class-string<Block>>
	 */
	public static function blocks(): array {
		return array(
			'breaking-news'   => Blocks\Breaking_News::class,
			'featured-news'   => Blocks\Featured_News::class,
			'latest-news'     => Blocks\Latest_News::class,
			'category-news'   => Blocks\Category_News::class,
			'trending-news'   => Blocks\Trending_News::class,
			'news-grid'       => Blocks\News_Grid::class,
			'news-list'       => Blocks\News_List::class,
			'video-news'      => Blocks\Video_News::class,
			'photo-gallery'   => Blocks\Photo_Gallery::class,
			'special-news'    => Blocks\Special_News::class,
			'advertisement'   => Blocks\Advertisement::class,
			'section-heading' => Blocks\Section_Heading::class,
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_blocks' ), 20 );
		add_filter( 'block_categories_all', array( $this, 'add_category' ) );
		add_filter( 'block_type_metadata', array( $this, 'filter_metadata' ) );
		add_action( 'admin_notices', array( $this, 'missing_build_notice' ) );
	}

	/**
	 * Path of the compiled blocks.
	 *
	 * @return string
	 */
	public static function build_path(): string {
		return ADVERCIO_NEWS_BLOCKS_PATH . 'build/blocks/';
	}

	/**
	 * Whether compiled assets exist.
	 *
	 * @return bool
	 */
	public static function is_built(): bool {
		return is_readable( ADVERCIO_NEWS_BLOCKS_PATH . 'build/editor.asset.php' );
	}

	/**
	 * Register every block type.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		if ( ! self::is_built() ) {
			return;
		}
		foreach ( self::blocks() as $slug => $class ) {
			$dir = self::build_path() . $slug;
			if ( ! is_readable( $dir . '/block.json' ) ) {
				continue;
			}
			$renderer = new $class();
			register_block_type(
				$dir,
				array(
					'render_callback' => static function ( $attributes, $content = '', $block = null ) use ( $renderer ) {
						return $renderer->render( is_array( $attributes ) ? $attributes : array(), (string) $content, $block );
					},
				)
			);
		}
	}

	/**
	 * Drop front-end styles from our blocks when the site disables them (themes that style the blocks themselves).
	 *
	 * @param array<string, mixed> $metadata Block metadata.
	 * @return array<string, mixed>
	 */
	public function filter_metadata( $metadata ) {
		if ( is_array( $metadata ) && isset( $metadata['name'] ) && is_string( $metadata['name'] ) && 0 === strpos( $metadata['name'], 'advercio-news-blocks/' ) ) {
			if ( ! Settings::get( 'advanced', 'load_frontend_css', true ) ) {
				unset( $metadata['style'] );
			}
		}
		return $metadata;
	}

	/**
	 * Add the "Advercio News Blocks" category at the top of the inserter.
	 *
	 * @param array<int, array<string, mixed>> $categories Categories.
	 * @return array<int, array<string, mixed>>
	 */
	public function add_category( $categories ) {
		foreach ( (array) $categories as $category ) {
			if ( isset( $category['slug'] ) && self::CATEGORY === $category['slug'] ) {
				return $categories;
			}
		}
		array_unshift(
			$categories,
			array(
				'slug'  => self::CATEGORY,
				'title' => __( 'Advercio News Blocks', 'advercio-news-blocks' ),
				'icon'  => null,
			)
		);
		return $categories;
	}

	/**
	 * Notice for development checkouts without compiled assets.
	 *
	 * @return void
	 */
	public function missing_build_notice(): void {
		if ( self::is_built() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Advercio News Blocks: compiled block files are missing. Install the release ZIP from GitHub Releases, or run "npm ci && npm run build" in a development copy.', 'advercio-news-blocks' ) . '</p></div>';
	}
}
