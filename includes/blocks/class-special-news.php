<?php
/**
 * Advercio Special News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Core_Integration;
use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Settings;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Special coverage: campaign banner + article collection.
 */
class Special_News extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'special-news';
	}

	/**
	 * Posts for the collection.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array{posts: \WP_Post[], error: string}
	 */
	public static function posts( array $a ): array {
		$source = Template::choice( $a['source'] ?? 'label', array( 'label', 'category', 'tag', 'manual' ), 'label' );
		$query  = array(
			'postsToShow'      => Query::clamp( $a['postsToShow'] ?? 4, 1, 24, 4 ),
			'orderBy'          => $a['orderBy'] ?? 'date',
			'order'            => $a['order'] ?? 'desc',
			'excludeCurrent'   => $a['excludeCurrent'] ?? true,
			'excludeDisplayed' => $a['excludeDisplayed'] ?? false,
		);
		$extra  = array();

		switch ( $source ) {
			case 'label':
				$term = Query::clamp( $a['labelTerm'] ?? 0, 0, PHP_INT_MAX, 0 );
				if ( ! Core_Integration::features()['labels'] ) {
					return array(
						'posts' => array(),
						'error' => __( 'Editorial labels come from Advercio News Core, which is not active. Choose a category, tag or manual selection instead.', 'advercio-news-blocks' ),
					);
				}
				if ( ! $term ) {
					return array(
						'posts' => array(),
						'error' => __( 'Choose an editorial label in the block settings.', 'advercio-news-blocks' ),
					);
				}
				$extra['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Single indexed term lookup.
					array(
						'taxonomy' => Core_Integration::LABEL_TAXONOMY,
						'field'    => 'term_id',
						'terms'    => array( $term ),
					),
				);
				break;
			case 'category':
				$query['categories'] = $a['categories'] ?? array();
				if ( empty( Query::ids( $query['categories'] ) ) ) {
					return array(
						'posts' => array(),
						'error' => __( 'Choose at least one category.', 'advercio-news-blocks' ),
					);
				}
				break;
			case 'tag':
				$query['tags'] = $a['tags'] ?? array();
				if ( empty( Query::ids( $query['tags'] ) ) ) {
					return array(
						'posts' => array(),
						'error' => __( 'Choose at least one tag.', 'advercio-news-blocks' ),
					);
				}
				break;
			case 'manual':
				$query['source']        = 'manual';
				$query['selectedPosts'] = $a['selectedPosts'] ?? array();
				break;
		}//end switch

		$posts = Query::run( $query, 1, false, $extra )['posts'];
		return array(
			'posts' => $posts,
			'error' => $posts ? '' : __( 'No published articles match this collection yet.', 'advercio-news-blocks' ),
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
		$banner = self::banner( $a );
		if ( empty( $result['posts'] ) && '' === $banner ) {
			return Template::empty_state( self::slug(), $result['error'] );
		}

		$layout  = Template::choice( $a['layout'] ?? 'grid', array( 'grid', 'lead', 'list' ), 'grid' );
		$columns = Query::clamp( $a['columns'] ?? 0, 0, 4, 0 );
		$style   = Template::style_vars(
			array_merge(
				self::image_vars( $a ),
				Template::column_vars( $a ),
				array(
					'--anb-special-bg'     => Template::color( $a['sectionBackground'] ?? '' ),
					'--anb-special-text'   => Template::color( $a['sectionText'] ?? '' ),
					'--anb-section-accent' => Template::color( $a['accentColor'] ?? '' ),
				)
			)
		);
		$classes = array( 'anb-layout-' . $layout );
		if ( '' !== Template::color( $a['sectionBackground'] ?? '' ) ) {
			$classes[] = 'has-section-background';
		}

		$html  = '<section ' . Template::wrapper( self::slug(), $classes, $style ) . '>';
		$html .= $banner;

		$special = trim( (string) ( $a['specialLabel'] ?? '' ) );
		if ( $result['posts'] ) {
			$display = Template::display( $a );
			$opts    = array(
				'variant'       => 'list' === $layout ? 'row' : 'card',
				'image_size'    => Template::choice( $a['imageSize'] ?? 'medium_large', Template::IMAGE_SIZES, 'medium_large' ),
				'headline_size' => Template::choice( $a['headlineSize'] ?? 'medium', Template::HEADLINE_SIZES, 'medium' ),
				'sizes'         => self::grid_sizes( $columns ? $columns : (int) Settings::get( 'layout', 'columns_desktop', 3 ) ),
			);
			if ( 'lead' === $layout ) {
				$opts['first'] = array(
					'variant'       => 'featured',
					'image_size'    => 'large',
					'headline_size' => 'large',
					'sizes'         => '(max-width: 782px) 100vw, 66vw',
				);
			}
			$cards = self::cards( $result['posts'], $display, $opts );
			if ( '' !== $special ) {
				// Add the special badge to every card in this collection.
				$badge = '<span class="anb-special-badge">' . esc_html( $special ) . '</span>';
				$cards = str_replace( '<div class="anb-card__body">', '<div class="anb-card__body">' . $badge, $cards );
			}
			$html .= '<div class="' . ( 'list' === $layout ? 'anb-list' : 'anb-grid' ) . ( 'lead' === $layout ? ' has-featured' : '' ) . '">' . $cards . '</div>';
		}//end if

		return $html . '</section>';
	}

	/**
	 * Campaign banner.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return string
	 */
	private static function banner( array $a ): string {
		$title    = trim( (string) ( $a['bannerTitle'] ?? '' ) );
		$subtitle = trim( (string) ( $a['bannerSubtitle'] ?? '' ) );
		$image_id = Query::clamp( $a['bannerImageId'] ?? 0, 0, PHP_INT_MAX, 0 );
		$image    = $image_id && wp_attachment_is_image( $image_id )
			? wp_get_attachment_image(
				$image_id,
				'full',
				false,
				array(
					'class'    => 'anb-special-banner__image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => '100vw',
					'alt'      => '',
				)
			)
			: '';
		if ( '' === $title && '' === $subtitle && '' === $image ) {
			return '';
		}
		$link      = Template::url( $a['bannerLink'] ?? '' );
		$link_text = trim( (string) ( $a['bannerLinkText'] ?? '' ) );

		$html = '<div class="anb-special-banner' . ( '' !== $image ? ' has-image' : '' ) . '">' . $image . '<div class="anb-special-banner__content">';
		if ( '' !== trim( (string) ( $a['specialLabel'] ?? '' ) ) ) {
			$html .= '<span class="anb-special-badge">' . esc_html( (string) $a['specialLabel'] ) . '</span>';
		}
		if ( '' !== $title ) {
			$html .= '<h2 class="anb-special-banner__title">' . esc_html( $title ) . '</h2>';
		}
		if ( '' !== $subtitle ) {
			$html .= '<p class="anb-special-banner__subtitle">' . esc_html( $subtitle ) . '</p>';
		}
		if ( '' !== $link ) {
			$external = Template::is_external( $link );
			$html    .= '<a class="anb-button anb-special-banner__link" href="' . esc_url( $link ) . '"' . ( $external ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( '' !== $link_text ? $link_text : __( 'Read the full coverage', 'advercio-news-blocks' ) ) . '</a>';
		}
		return $html . '</div></div>';
	}
}
