<?php
/**
 * Advercio Category News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Settings;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * One category as a styled section.
 */
class Category_News extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'category-news';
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
		$a        = $attributes;
		$term_id  = Query::clamp( $a['category'] ?? 0, 0, PHP_INT_MAX, 0 );
		$category = $term_id ? get_term( $term_id, 'category' ) : null;
		if ( ! $category instanceof \WP_Term ) {
			return Template::empty_state( self::slug(), __( 'Choose a category in the block settings.', 'advercio-news-blocks' ) );
		}

		$a['postsToShow'] = Query::clamp( $a['postsToShow'] ?? 5, 1, 24, 5 );
		$extra            = ! isset( $a['includeChildren'] ) || ! empty( $a['includeChildren'] )
			? array( 'cat' => $category->term_id )
			: array( 'category__in' => array( $category->term_id ) );
		unset( $a['categories'], $a['tags'] );

		$posts = Query::run( $a, 1, false, $extra )['posts'];
		if ( empty( $posts ) ) {
			return Template::empty_state( self::slug(), __( 'This category has no published articles yet.', 'advercio-news-blocks' ) );
		}

		$layout  = Template::choice( $a['layout'] ?? 'lead', array( 'lead', 'grid', 'list' ), 'lead' );
		$display = Template::display( $a );
		$columns = Query::clamp( $a['columns'] ?? 0, 0, 4, 0 );
		$opts    = array(
			'variant'       => 'list' === $layout ? 'row' : 'card',
			'image_size'    => Template::choice( $a['imageSize'] ?? 'medium_large', Template::IMAGE_SIZES, 'medium_large' ),
			'headline_size' => Template::choice( $a['headlineSize'] ?? 'medium', Template::HEADLINE_SIZES, 'medium' ),
			'sizes'         => self::grid_sizes( $columns ? $columns : (int) Settings::get( 'layout', 'columns_desktop', 3 ) ),
		);

		$title = '' !== trim( (string) ( $a['customTitle'] ?? '' ) ) ? (string) $a['customTitle'] : $category->name;
		$link  = get_term_link( $category );
		$link  = ( ! empty( $a['showViewAll'] ) && ! is_wp_error( $link ) ) ? $link : '';

		$style = Template::style_vars(
			array_merge(
				self::image_vars( $a ),
				Template::column_vars( $a ),
				array( '--anb-section-accent' => Template::color( $a['accentColor'] ?? '' ) )
			)
		);

		$html = '<section ' . Template::wrapper( self::slug(), array( 'anb-layout-' . $layout ), $style, array( 'aria-label' => $title ) ) . '>';
		if ( ! isset( $a['showTitle'] ) || ! empty( $a['showTitle'] ) ) {
			$html .= Template::section_header( $title, $link, (string) ( $a['viewAllText'] ?? '' ) );
		}
		if ( ! empty( $a['showDescription'] ) && '' !== trim( $category->description ) ) {
			$html .= '<p class="anb-section-description">' . esc_html( wp_strip_all_tags( $category->description ) ) . '</p>';
		}

		if ( 'lead' === $layout && count( $posts ) > 1 ) {
			$lead  = array_shift( $posts );
			$html .= '<div class="anb-lead-layout"><div class="anb-lead-layout__main">';
			$html .= self::cards(
				array( $lead ),
				$display,
				array_merge(
					$opts,
					array(
						'variant'       => 'featured',
						'image_size'    => 'large',
						'headline_size' => 'large',
						'sizes'         => '(max-width: 782px) 100vw, 50vw',
					)
				)
			);
			$html .= '</div><div class="anb-lead-layout__side anb-list">';
			$side  = $display;
			// Side items stay compact: no excerpt.
			$side['showExcerpt'] = false;
			$html               .= self::cards(
				$posts,
				$side,
				array_merge(
					$opts,
					array(
						'variant'       => 'row',
						'image_size'    => 'medium',
						'headline_size' => 'small',
						'sizes'         => '120px',
					)
				)
			);
			$html               .= '</div></div>';
		} else {
			$html .= '<div class="' . ( 'list' === $layout ? 'anb-list' : 'anb-grid' ) . '">' . self::cards( $posts, $display, $opts ) . '</div>';
		}//end if

		return $html . '</section>';
	}
}
