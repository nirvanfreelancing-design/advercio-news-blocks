<?php
/**
 * Advercio Trending News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Core_Integration;
use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Most-read articles ranked by Advercio News Core view counts.
 *
 * This block never counts views itself. Without the core plugin it can fall
 * back to the most-commented articles of the period (clearly not view-based,
 * so view counts are never shown in that case).
 */
class Trending_News extends Block {

	/**
	 * Periods and their length in days (0 = all time).
	 */
	const PERIODS = array(
		'day'   => 1,
		'week'  => 7,
		'month' => 30,
		'all'   => 0,
	);

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'trending-news';
	}

	/**
	 * Tab labels.
	 *
	 * @return array<string, string>
	 */
	public static function period_labels(): array {
		return array(
			'day'   => __( 'Today', 'advercio-news-blocks' ),
			'week'  => __( 'Last 7 days', 'advercio-news-blocks' ),
			'month' => __( 'Last 30 days', 'advercio-news-blocks' ),
			'all'   => __( 'All time', 'advercio-news-blocks' ),
		);
	}

	/**
	 * Ranked rows for a period.
	 *
	 * @param string $period   Period key.
	 * @param int    $count    Number of articles.
	 * @param int    $category Category id (0 = all).
	 * @param string $fallback "comments" or "none".
	 * @return array{rows: array<int, array{post: \WP_Post, views: int|null}>, source: string}
	 */
	public static function rows( string $period, int $count, int $category, string $fallback ): array {
		$core = Core_Integration::trending( $period, $count, $category );
		if ( null !== $core ) {
			$rows = array();
			foreach ( $core as $row ) {
				$rows[] = array(
					'post'  => $row['post'],
					'views' => (int) $row['views'],
				);
			}
			return array(
				'rows'   => $rows,
				'source' => 'core',
			);
		}
		if ( 'comments' !== $fallback ) {
			return array(
				'rows'   => array(),
				'source' => 'none',
			);
		}

		$args = array(
			'postsToShow'    => $count,
			'orderBy'        => 'comment_count',
			'order'          => 'desc',
			'excludeCurrent' => false,
		);
		if ( $category ) {
			$args['categories'] = array( $category );
		}
		$extra = array();
		$days  = self::PERIODS[ $period ] ?? 7;
		if ( $days > 0 ) {
			$extra['date_query'] = array(
				array(
					'after'     => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
					'column'    => 'post_date_gmt',
					'inclusive' => true,
				),
			);
		}
		$rows = array();
		foreach ( Query::run( $args, 1, false, $extra )['posts'] as $post ) {
			$rows[] = array(
				'post'  => $post,
				'views' => null,
			);
		}
		return array(
			'rows'   => $rows,
			'source' => 'comments',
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
		$a        = $attributes;
		$period   = Template::choice( $a['period'] ?? 'week', array_keys( self::PERIODS ), 'week' );
		$count    = Query::clamp( $a['postsToShow'] ?? 5, 1, 20, 5 );
		$category = Query::clamp( $a['category'] ?? 0, 0, PHP_INT_MAX, 0 );
		$fallback = Template::choice( $a['fallback'] ?? 'comments', array( 'comments', 'none' ), 'comments' );
		$layout   = Template::choice( $a['layout'] ?? 'numbered', array( 'numbered', 'list', 'grid' ), 'numbered' );
		$tabs     = ! empty( $a['showTabs'] );
		$periods  = $tabs ? array_keys( self::PERIODS ) : array( $period );

		$panels = array();
		$source = 'none';
		foreach ( $periods as $key ) {
			$result         = self::rows( $key, $count, $category, $fallback );
			$panels[ $key ] = $result['rows'];
			$source         = $result['source'];
		}

		if ( 'none' === $source ) {
			return Template::empty_state( self::slug(), __( 'Trending needs Advercio News Core (view counts). Activate it, or choose the "most commented" fallback.', 'advercio-news-blocks' ) );
		}
		if ( ! array_filter( $panels ) ) {
			return Template::empty_state(
				self::slug(),
				'core' === $source
					? __( 'No views recorded for this period yet.', 'advercio-news-blocks' )
					: __( 'No commented articles in this period yet.', 'advercio-news-blocks' )
			);
		}

		$display    = Template::display( $a );
		$opts       = array(
			'variant'       => 'grid' === $layout ? 'card' : ( 'numbered' === $layout ? 'ranked' : 'row' ),
			'image_size'    => Template::choice( $a['imageSize'] ?? 'thumbnail', Template::IMAGE_SIZES, 'thumbnail' ),
			'headline_size' => Template::choice( $a['headlineSize'] ?? 'small', Template::HEADLINE_SIZES, 'small' ),
			'sizes'         => 'grid' === $layout ? self::grid_sizes( 3 ) : '120px',
		);
		$show_rank  = ! isset( $a['showRank'] ) || ! empty( $a['showRank'] );
		$show_views = 'core' === $source && ( ! isset( $a['showViews'] ) || ! empty( $a['showViews'] ) );

		$style = Template::style_vars( array_merge( self::image_vars( $a ), Template::column_vars( $a ) ) );
		$uid   = wp_unique_id( 'anb-trending-' );
		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-layout-' . $layout, 'anb-source-' . $source ), $style ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );

		if ( $tabs ) {
			$labels = self::period_labels();
			$html  .= '<div class="anb-tabs" role="tablist" aria-label="' . esc_attr__( 'Trending period', 'advercio-news-blocks' ) . '">';
			foreach ( $periods as $key ) {
				$selected = $key === $period;
				$html    .= sprintf(
					'<button type="button" role="tab" class="anb-tab%1$s" id="%2$s-tab-%3$s" aria-controls="%2$s-panel-%3$s" aria-selected="%4$s" tabindex="%5$s">%6$s</button>',
					$selected ? ' is-active' : '',
					esc_attr( $uid ),
					esc_attr( $key ),
					$selected ? 'true' : 'false',
					$selected ? '0' : '-1',
					esc_html( $labels[ $key ] )
				);
			}
			$html .= '</div>';
		}

		foreach ( $panels as $key => $rows ) {
			$attrs = $tabs
				? sprintf( ' role="tabpanel" id="%1$s-panel-%2$s" aria-labelledby="%1$s-tab-%2$s" tabindex="0"%3$s', esc_attr( $uid ), esc_attr( $key ), $key === $period ? '' : ' hidden' )
				: '';
			$html .= '<div class="anb-trending-panel"' . $attrs . '>';
			if ( empty( $rows ) ) {
				$html .= '<p class="anb-muted">' . esc_html__( 'No articles for this period yet.', 'advercio-news-blocks' ) . '</p>';
			} else {
				$html .= '<ol class="' . ( 'grid' === $layout ? 'anb-grid' : 'anb-list' ) . ' anb-ranked-list">';
				foreach ( $rows as $index => $row ) {
					$card_opts = $opts;
					if ( $show_rank ) {
						$card_opts['rank'] = $index + 1;
					}
					if ( $show_views ) {
						$card_opts['views'] = $row['views'];
					}
					$html .= '<li>' . Template::card( $row['post'], $display, $card_opts ) . '</li>';
				}
				$html .= '</ol>';
			}
			$html .= '</div>';
		}//end foreach
		Query::mark_displayed( array_column( $panels[ $period ] ?? array(), 'post' ) );

		return $html . '</div>';
	}
}
