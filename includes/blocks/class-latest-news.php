<?php
/**
 * Advercio Latest News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Settings;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Latest articles with layouts, filter tabs, pagination and load more.
 */
class Latest_News extends Block {

	/**
	 * Max articles per page.
	 */
	const MAX = 24;

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'latest-news';
	}

	/**
	 * Attributes accepted from the public "load more" endpoint (everything else is ignored).
	 *
	 * @return string[]
	 */
	public static function public_attribute_keys(): array {
		return array(
			'postsToShow',
			'offset',
			'categories',
			'tags',
			'orderBy',
			'order',
			'layout',
			'useGlobalDisplay',
			'showImage',
			'showExcerpt',
			'showDate',
			'showAuthor',
			'showCategory',
			'showLabel',
			'excerptLength',
			'imageSize',
			'headlineSize',
			'columns',
			'excludeIds',
		);
	}

	/**
	 * Normalise attributes (also used for untrusted REST input).
	 *
	 * @param array<string, mixed> $a Raw attributes.
	 * @return array<string, mixed>
	 */
	public static function normalize( array $a ): array {
		$a['postsToShow']  = Query::clamp( $a['postsToShow'] ?? 6, 1, self::MAX, 6 );
		$a['layout']       = Template::choice( $a['layout'] ?? 'grid', array( 'grid', 'list', 'compact' ), 'grid' );
		$a['pagination']   = Template::choice( $a['pagination'] ?? 'none', array( 'none', 'numbers', 'loadMore' ), 'none' );
		$a['imageSize']    = Template::choice( $a['imageSize'] ?? 'medium_large', Template::IMAGE_SIZES, 'medium_large' );
		$a['headlineSize'] = Template::choice( $a['headlineSize'] ?? 'medium', Template::HEADLINE_SIZES, 'medium' );
		$a['categories']   = Query::ids( $a['categories'] ?? array(), 50 );
		$a['tags']         = Query::ids( $a['tags'] ?? array(), 50 );
		$a['columns']      = Query::clamp( $a['columns'] ?? 0, 0, 6, 0 );
		return $a;
	}

	/**
	 * Card options for a layout.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array<string, mixed>
	 */
	public static function card_options( array $a ): array {
		$variant = array(
			'grid'    => 'card',
			'list'    => 'row',
			'compact' => 'compact',
		)[ $a['layout'] ];
		$columns = $a['columns'] ? $a['columns'] : (int) Settings::get( 'layout', 'columns_desktop', 3 );
		return array(
			'variant'       => $variant,
			'image_size'    => 'compact' === $a['layout'] ? 'thumbnail' : $a['imageSize'],
			'headline_size' => $a['headlineSize'],
			'sizes'         => 'grid' === $a['layout'] ? self::grid_sizes( $columns ) : '(max-width: 600px) 40vw, 320px',
		);
	}

	/**
	 * Render only the items (used by the block and by the REST endpoint).
	 *
	 * @param array<string, mixed> $a    Normalised attributes.
	 * @param int                  $page Page.
	 * @return array{html: string, pages: int}
	 */
	public static function render_items( array $a, int $page ): array {
		$result = Query::run( $a, $page, true );
		return array(
			'html'  => self::cards( $result['posts'], Template::display( $a ), self::card_options( $a ) ),
			'pages' => $result['pages'],
		);
	}

	/**
	 * Query variable for numbered pagination of this block instance.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return string
	 */
	public static function page_var( array $a ): string {
		return 'anb-page-' . absint( $a['queryId'] ?? 0 );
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
		$a        = self::normalize( $attributes );
		$page_var = self::page_var( $a );
		$page     = 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public pagination.
		if ( 'numbers' === $a['pagination'] && isset( $_GET[ $page_var ] ) ) {
			$page = Query::clamp( wp_unslash( $_GET[ $page_var ] ), 1, 1000, 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Clamped to an integer.
		}

		$items = self::render_items( $a, $page );
		if ( '' === $items['html'] ) {
			return Template::empty_state( self::slug(), __( 'No published articles match these settings.', 'advercio-news-blocks' ) );
		}

		$style = Template::style_vars( array_merge( self::image_vars( $a ), Template::column_vars( $a ) ) );

		$extra = array();
		if ( 'loadMore' === $a['pagination'] || ! empty( $a['showFilterTabs'] ) ) {
			$public = array_intersect_key( $a, array_flip( self::public_attribute_keys() ) );
			if ( ! empty( $a['excludeCurrent'] ) && is_singular() ) {
				$public['excludeIds'] = array( (int) get_queried_object_id() );
			}
			$extra = array(
				'data-anb-endpoint' => esc_url_raw( rest_url( 'advercio-news-blocks/v1/latest' ) ),
				'data-anb-query'    => (string) wp_json_encode( $public ),
				'data-anb-pages'    => (string) $items['pages'],
			);
		}

		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-layout-' . $a['layout'] ), $style, $extra ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );

		if ( ! empty( $a['showFilterTabs'] ) && count( $a['categories'] ) > 1 ) {
			$html .= self::filter_tabs( $a['categories'] );
		}

		$list_class = 'grid' === $a['layout'] ? 'anb-grid' : 'anb-list';
		$html      .= '<div class="' . esc_attr( $list_class ) . ' anb-items" aria-live="polite">' . $items['html'] . '</div>';

		if ( 'numbers' === $a['pagination'] ) {
			$html .= Template::pagination( $page_var, $page, $items['pages'] );
		} elseif ( 'loadMore' === $a['pagination'] && $items['pages'] > 1 ) {
			$text  = '' !== trim( (string) ( $a['loadMoreText'] ?? '' ) ) ? (string) $a['loadMoreText'] : __( 'Load more', 'advercio-news-blocks' );
			$html .= '<div class="anb-load-more"><button type="button" class="anb-button anb-load-more__button" data-anb-page="1">' . esc_html( $text ) . '</button></div>';
		}

		return $html . '</div>';
	}

	/**
	 * Category filter tabs (All + each selected category).
	 *
	 * @param int[] $category_ids Category ids.
	 * @return string
	 */
	private static function filter_tabs( array $category_ids ): string {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'include'    => $category_ids,
				'orderby'    => 'include',
				'hide_empty' => false,
			)
		);
		if ( ! is_array( $terms ) || count( $terms ) < 2 ) {
			return '';
		}
		$html  = '<div class="anb-tabs anb-filter-tabs" role="group" aria-label="' . esc_attr__( 'Filter by category', 'advercio-news-blocks' ) . '">';
		$html .= '<button type="button" class="anb-tab is-active" aria-pressed="true" data-anb-category="0">' . esc_html__( 'All', 'advercio-news-blocks' ) . '</button>';
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$html .= '<button type="button" class="anb-tab" aria-pressed="false" data-anb-category="' . esc_attr( (string) $term->term_id ) . '">' . esc_html( $term->name ) . '</button>';
			}
		}
		return $html . '</div>';
	}
}
