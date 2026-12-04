<?php
/**
 * Advercio Breaking News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Core_Integration;
use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Breaking news ticker. Headlines come from Advercio News Core (which manages
 * scheduling and priority) or, without it, from published articles.
 */
class Breaking_News extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'breaking-news';
	}

	/**
	 * Headline items.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array{items: array<int, array{headline: string, url: string}>, source: string}
	 */
	public static function items( array $a ): array {
		$count  = Query::clamp( $a['postsToShow'] ?? 10, 1, 30, 10 );
		$source = Template::choice( $a['source'] ?? 'core', array( 'core', 'posts', 'manual' ), 'core' );

		if ( 'core' === $source ) {
			$core = Core_Integration::breaking_items( $count );
			if ( null !== $core ) {
				return array(
					'items'  => array_map(
						static fn( $item ) => array(
							'headline' => $item['headline'],
							'url'      => Template::url( $item['url'] ),
						),
						$core
					),
					'source' => 'core',
				);
			}
			$source = 'posts';
			// Core plugin missing: latest articles.
		}

		$query = array(
			'postsToShow'      => $count,
			'categories'       => $a['categories'] ?? array(),
			'excludeCurrent'   => false,
			'excludeDisplayed' => false,
		);
		if ( 'manual' === $source ) {
			$query['source']        = 'manual';
			$query['selectedPosts'] = $a['selectedPosts'] ?? array();
		}
		$items = array();
		foreach ( Query::run( $query )['posts'] as $post ) {
			$items[] = array(
				'headline' => wp_strip_all_tags( get_the_title( $post ) ),
				'url'      => (string) get_permalink( $post ),
			);
		}
		return array(
			'items'  => $items,
			'source' => $source,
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
		$result = self::items( $a );
		if ( empty( $result['items'] ) ) {
			return Template::empty_state(
				self::slug(),
				'core' === $result['source']
					? __( 'No live breaking news right now. Headlines added in Advercio News Core appear here automatically.', 'advercio-news-blocks' )
					: __( 'No articles to show in the ticker.', 'advercio-news-blocks' )
			);
		}

		$mode     = Template::choice( $a['mode'] ?? 'scroll', array( 'scroll', 'static' ), 'scroll' );
		$speed    = Query::clamp( $a['speed'] ?? 50, 10, 300, 50 );
		$interval = Query::clamp( $a['interval'] ?? 5, 2, 60, 5 );
		$label    = trim( (string) ( $a['label'] ?? '' ) );
		$label    = '' !== $label ? $label : __( 'Breaking News', 'advercio-news-blocks' );

		$style   = Template::style_vars(
			array(
				'--anb-ticker-bg'         => Template::color( $a['tickerBackground'] ?? '' ),
				'--anb-ticker-text'       => Template::color( $a['tickerText'] ?? '' ),
				'--anb-ticker-label-bg'   => Template::color( $a['labelBackground'] ?? '' ),
				'--anb-ticker-label-text' => Template::color( $a['labelText'] ?? '' ),
			)
		);
		$classes = array( 'anb-ticker', 'anb-mode-' . $mode );
		if ( ! isset( $a['pauseOnHover'] ) || ! empty( $a['pauseOnHover'] ) ) {
			$classes[] = 'anb-pause-on-hover';
		}
		$extra = array(
			'role'              => 'region',
			'aria-label'        => $label,
			'data-anb-mode'     => $mode,
			'data-anb-speed'    => (string) $speed,
			'data-anb-interval' => (string) $interval,
		);

		$html  = '<div ' . Template::wrapper( self::slug(), $classes, $style, $extra ) . '>';
		$html .= '<div class="anb-ticker__label">';
		if ( ! isset( $a['showLabelIcon'] ) || ! empty( $a['showLabelIcon'] ) ) {
			$html .= '<span class="anb-ticker__icon" aria-hidden="true"></span>';
		}
		$html .= '<span class="anb-ticker__label-text">' . esc_html( $label ) . '</span></div>';
		$html .= '<div class="anb-ticker__viewport"><ul class="anb-ticker__track">';
		foreach ( $result['items'] as $index => $item ) {
			$html .= '<li class="anb-ticker__item' . ( 0 === $index ? ' is-active' : '' ) . '">';
			if ( '' !== $item['url'] ) {
				$external = Template::is_external( $item['url'] );
				$html    .= '<a href="' . esc_url( $item['url'] ) . '"' . ( $external ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $item['headline'] ) . '</a>';
			} else {
				$html .= '<span>' . esc_html( $item['headline'] ) . '</span>';
			}
			$html .= '</li>';
		}
		$html .= '</ul></div>';
		$html .= '<button type="button" class="anb-ticker__toggle" aria-pressed="false" data-label-pause="' . esc_attr__( 'Pause breaking news', 'advercio-news-blocks' ) . '" data-label-play="' . esc_attr__( 'Play breaking news', 'advercio-news-blocks' ) . '" aria-label="' . esc_attr__( 'Pause breaking news', 'advercio-news-blocks' ) . '" hidden><span class="anb-icon-pause" aria-hidden="true"></span></button>';
		return $html . '</div>';
	}
}
