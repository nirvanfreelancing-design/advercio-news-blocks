<?php
/**
 * Advercio News List.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Horizontal image + text rows.
 */
class News_List extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'news-list';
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
		$a['postsToShow'] = Query::clamp( $a['postsToShow'] ?? 5, 1, 24, 5 );
		$a['source']      = 'manual' === ( $a['source'] ?? 'query' ) ? 'manual' : 'query';

		$posts = Query::run( $a )['posts'];
		if ( empty( $posts ) ) {
			$message = 'manual' === $a['source']
				? __( 'Choose articles in the block settings.', 'advercio-news-blocks' )
				: __( 'No published articles match these settings.', 'advercio-news-blocks' );
			return Template::empty_state( self::slug(), $message );
		}

		$position = Template::choice( $a['imagePosition'] ?? 'left', array( 'left', 'right' ), 'left' );
		$width    = Template::choice( $a['imageWidth'] ?? 'medium', array( 'small', 'medium', 'large' ), 'medium' );
		$compact  = ! empty( $a['compact'] );
		$classes  = array( 'anb-image-' . $position, 'anb-image-width-' . $width );
		if ( $compact ) {
			$classes[] = 'is-compact';
		}
		if ( ! empty( $a['dividers'] ) ) {
			$classes[] = 'has-dividers';
		}

		$opts = array(
			'variant'       => 'row',
			'image_size'    => Template::choice( $a['imageSize'] ?? 'medium', Template::IMAGE_SIZES, 'medium' ),
			'headline_size' => $compact ? 'small' : Template::choice( $a['headlineSize'] ?? 'medium', Template::HEADLINE_SIZES, 'medium' ),
			'sizes'         => '(max-width: 600px) 35vw, 300px',
		);

		$style = Template::style_vars( self::image_vars( $a ) );
		$html  = '<div ' . Template::wrapper( self::slug(), $classes, $style ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );
		$html .= '<div class="anb-list">' . self::cards( $posts, Template::display( $a ), $opts ) . '</div>';
		return $html . '</div>';
	}
}
