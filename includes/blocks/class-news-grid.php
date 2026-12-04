<?php
/**
 * Advercio News Grid.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Two/three/four-column article grid with an optional featured first article.
 */
class News_Grid extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'news-grid';
	}

	/**
	 * Render.
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 * @param string               $content    Content.
	 * @param \WP_Block|null       $block      Block.
	 * @return string
	 */
	public function render( array $attributes, string $content = '', $block = null ): string {
		$a                = $attributes;
		$a['postsToShow'] = Query::clamp( $a['postsToShow'] ?? 6, 1, 24, 6 );
		$a['source']      = 'manual' === ( $a['source'] ?? 'query' ) ? 'manual' : 'query';
		$columns          = Query::clamp( $a['columns'] ?? 3, 0, 4, 3 );
		$a['columns']     = $columns;

		$posts = Query::run( $a )['posts'];
		if ( empty( $posts ) ) {
			$message = 'manual' === $a['source']
				? __( 'Choose articles in the block settings.', 'advercio-news-blocks' )
				: __( 'No published articles match these settings.', 'advercio-news-blocks' );
			return Template::empty_state( self::slug(), $message );
		}

		$featured = ! empty( $a['featuredFirst'] ) && count( $posts ) > 1;
		$display  = Template::display( $a );
		$opts     = array(
			'variant'       => 'card',
			'image_size'    => Template::choice( $a['imageSize'] ?? 'medium_large', Template::IMAGE_SIZES, 'medium_large' ),
			'headline_size' => Template::choice( $a['headlineSize'] ?? 'medium', Template::HEADLINE_SIZES, 'medium' ),
			'sizes'         => self::grid_sizes( $columns ? $columns : 3 ),
		);
		if ( $featured ) {
			$opts['first'] = array(
				'variant'       => 'featured',
				'image_size'    => 'large',
				'headline_size' => 'large',
				'heading'       => 'h2',
				'eager'         => false,
				'sizes'         => '(max-width: 600px) 100vw, 66vw',
			);
		}

		$classes = array( 'anb-cols-' . ( $columns ? $columns : 'default' ) );
		if ( $featured ) {
			$classes[] = 'has-featured';
		}
		$style = Template::style_vars( array_merge( self::image_vars( $a ), Template::column_vars( $a ) ) );

		$html  = '<div ' . Template::wrapper( self::slug(), $classes, $style ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );
		$html .= '<div class="anb-grid">' . self::cards( $posts, $display, $opts ) . '</div>';
		return $html . '</div>';
	}
}
