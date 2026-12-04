<?php
/**
 * Advercio Featured News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Core_Integration;
use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Hero slider of featured articles.
 */
class Featured_News extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'featured-news';
	}

	/**
	 * Posts for the slider.
	 *
	 * Source "core" uses the featured list managed in Advercio News Core; when that
	 * plugin is missing it falls back to sticky posts, then to the latest posts.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array{posts: \WP_Post[], source: string}
	 */
	public static function posts( array $a ): array {
		$count    = Query::clamp( $a['postsToShow'] ?? 5, 1, 12, 5 );
		$source   = Template::choice( $a['source'] ?? 'core', array( 'core', 'manual', 'sticky', 'latest' ), 'core' );
		$category = Query::ids( $a['categories'] ?? array(), 1 );
		$query    = array(
			'postsToShow'      => $count,
			'categories'       => $category,
			'excludeCurrent'   => false,
			'excludeDisplayed' => false,
		);

		if ( 'core' === $source ) {
			$posts = Core_Integration::featured_posts( $count, $category[0] ?? 0 );
			if ( null !== $posts ) {
				Query::prime( $posts );
				return array(
					'posts'  => $posts,
					'source' => 'core',
				);
			}
			$source = 'sticky';
		}

		if ( 'manual' === $source ) {
			$query['source']        = 'manual';
			$query['selectedPosts'] = $a['selectedPosts'] ?? array();
			return array(
				'posts'  => Query::run( $query )['posts'],
				'source' => 'manual',
			);
		}

		if ( 'sticky' === $source ) {
			$sticky = Query::ids( get_option( 'sticky_posts', array() ), 50 );
			$posts  = $sticky ? Query::run( $query, 1, false, array( 'post__in' => $sticky ) )['posts'] : array();
			if ( $posts ) {
				// Fill the remaining slides with the latest posts.
				$missing = $count - count( $posts );
				if ( $missing > 0 ) {
					$query['postsToShow'] = $missing;
					$latest               = Query::run( $query, 1, false, array( 'post__not_in' => wp_list_pluck( $posts, 'ID' ) ) )['posts'];
					$posts                = array_merge( $posts, $latest );
				}
				return array(
					'posts'  => $posts,
					'source' => 'sticky',
				);
			}
		}

		return array(
			'posts'  => Query::run( $query )['posts'],
			'source' => 'latest',
		);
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
		$a      = $attributes;
		$result = self::posts( $a );
		$posts  = $result['posts'];
		if ( empty( $posts ) ) {
			$message = 'manual' === $result['source']
				? __( 'Choose articles in the block settings.', 'advercio-news-blocks' )
				: __( 'No featured articles to show. Add articles to the featured list in Advercio News Core, or choose another source.', 'advercio-news-blocks' );
			return Template::empty_state( self::slug(), $message );
		}

		$layout   = Template::choice( $a['layout'] ?? 'overlay', array( 'overlay', 'split' ), 'overlay' );
		$autoplay = ! empty( $a['autoplay'] ) && count( $posts ) > 1;
		$interval = Query::clamp( $a['autoplayInterval'] ?? 6, 3, 20, 6 );
		$display  = Template::display( $a );
		$uid      = wp_unique_id( 'anb-slider-' );
		$total    = count( $posts );

		$style = Template::style_vars(
			array_merge(
				self::image_vars( $a ),
				array( '--anb-overlay-color' => Template::color( $a['overlayColor'] ?? '' ) )
			)
		);
		$extra = array(
			'role'                 => 'region',
			'aria-roledescription' => __( 'carousel', 'advercio-news-blocks' ),
			'aria-label'           => __( 'Featured news', 'advercio-news-blocks' ),
			'data-anb-autoplay'    => $autoplay ? '1' : '0',
			'data-anb-interval'    => (string) $interval,
		);

		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-slider', 'anb-layout-' . $layout, $total > 1 ? 'has-multiple' : 'is-single' ), $style, $extra ) . '>';
		$html .= '<div class="anb-slider__viewport" id="' . esc_attr( $uid ) . '-viewport"><ul class="anb-slider__track">';
		foreach ( array_values( $posts ) as $index => $post ) {
			$html .= sprintf(
				'<li class="anb-slide%1$s" role="group" aria-roledescription="%2$s" aria-label="%3$s">',
				0 === $index ? ' is-active' : '',
				esc_attr__( 'slide', 'advercio-news-blocks' ),
				/* translators: 1: slide number, 2: total slides. */
				esc_attr( sprintf( __( '%1$d of %2$d', 'advercio-news-blocks' ), $index + 1, $total ) )
			);
			$html .= Template::card(
				$post,
				$display,
				array(
					'variant'       => 'hero',
					'heading'       => 'h2',
					'image_size'    => Template::choice( $a['imageSize'] ?? 'large', Template::IMAGE_SIZES, 'large' ),
					'headline_size' => Template::choice( $a['headlineSize'] ?? 'large', Template::HEADLINE_SIZES, 'large' ),
					'eager'         => 0 === $index,
					'sizes'         => 'split' === $layout ? '(max-width: 782px) 100vw, 60vw' : '100vw',
				)
			);
			$html .= '</li>';
		}//end foreach
		$html .= '</ul></div>';

		if ( $total > 1 ) {
			$html .= '<div class="anb-slider__controls">';
			if ( ! isset( $a['showArrows'] ) || ! empty( $a['showArrows'] ) ) {
				$html .= '<button type="button" class="anb-slider__arrow anb-slider__prev" aria-controls="' . esc_attr( $uid ) . '-viewport" aria-label="' . esc_attr__( 'Previous slide', 'advercio-news-blocks' ) . '"><span aria-hidden="true">&lsaquo;</span></button>';
			}
			if ( ! isset( $a['showDots'] ) || ! empty( $a['showDots'] ) ) {
				$html .= '<div class="anb-slider__dots">';
				for ( $i = 0; $i < $total; $i++ ) {
					$html .= sprintf(
						'<button type="button" class="anb-slider__dot%1$s" data-anb-slide="%2$d" aria-label="%3$s"%4$s></button>',
						0 === $i ? ' is-active' : '',
						$i,
						/* translators: %d: slide number. */
						esc_attr( sprintf( __( 'Go to slide %d', 'advercio-news-blocks' ), $i + 1 ) ),
						0 === $i ? ' aria-current="true"' : ''
					);
				}
				$html .= '</div>';
			}
			if ( ! isset( $a['showArrows'] ) || ! empty( $a['showArrows'] ) ) {
				$html .= '<button type="button" class="anb-slider__arrow anb-slider__next" aria-controls="' . esc_attr( $uid ) . '-viewport" aria-label="' . esc_attr__( 'Next slide', 'advercio-news-blocks' ) . '"><span aria-hidden="true">&rsaquo;</span></button>';
			}
			if ( $autoplay ) {
				$html .= '<button type="button" class="anb-slider__toggle" aria-pressed="false" data-label-pause="' . esc_attr__( 'Pause slideshow', 'advercio-news-blocks' ) . '" data-label-play="' . esc_attr__( 'Play slideshow', 'advercio-news-blocks' ) . '" aria-label="' . esc_attr__( 'Pause slideshow', 'advercio-news-blocks' ) . '"><span aria-hidden="true" class="anb-icon-pause"></span></button>';
			}
			$html .= '</div>';
		}//end if
		Query::mark_displayed( $posts );
		return $html . '</div>';
	}
}
