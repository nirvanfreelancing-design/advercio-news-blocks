<?php
/**
 * Base class for block renderers.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Block renderer.
 */
abstract class Block {

	/**
	 * Block slug (directory name and the part after "advercio-news-blocks/").
	 *
	 * @return string
	 */
	abstract public static function slug(): string;

	/**
	 * Render the block.
	 *
	 * @param array<string, mixed> $attributes Attributes (types already validated by WordPress against block.json).
	 * @param string               $content    Inner content (unused: every block is dynamic).
	 * @param \WP_Block|null       $block      Block instance.
	 * @return string
	 */
	abstract public function render( array $attributes, string $content = '', $block = null ): string;

	/**
	 * Full block name.
	 *
	 * @return string
	 */
	public static function name(): string {
		return 'advercio-news-blocks/' . static::slug();
	}

	/**
	 * Render a list of post cards in a grid/list container.
	 *
	 * @param \WP_Post[]           $posts   Posts.
	 * @param array<string, mixed> $display Display flags.
	 * @param array<string, mixed> $opts    Card options (see Template::card()), plus "first" options for the first card.
	 * @return string
	 */
	protected static function cards( array $posts, array $display, array $opts ): string {
		$html = '';
		foreach ( $posts as $index => $post ) {
			$card_opts = $opts;
			if ( 0 === $index && ! empty( $opts['first'] ) && is_array( $opts['first'] ) ) {
				$card_opts = array_merge( $opts, $opts['first'] );
			}
			unset( $card_opts['first'] );
			$html .= Template::card( $post, $display, $card_opts );
		}
		Query::mark_displayed( $posts );
		return $html;
	}

	/**
	 * Common style variables for blocks with images.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array<string, string|null>
	 */
	protected static function image_vars( array $a ): array {
		$aspect = Template::aspect( $a['imageAspectRatio'] ?? 'default' );
		return array(
			'--anb-card-aspect' => $aspect,
		);
	}

	/**
	 * Sizes attribute for images in a grid with the given desktop columns.
	 *
	 * @param int $columns Desktop columns.
	 * @return string
	 */
	protected static function grid_sizes( int $columns ): string {
		$columns = max( 1, $columns );
		return sprintf( '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, %dvw', (int) ceil( 100 / $columns ) );
	}
}
