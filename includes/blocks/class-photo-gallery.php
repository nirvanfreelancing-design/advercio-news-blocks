<?php
/**
 * Advercio Photo Gallery.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Media Library gallery with captions, credits and a lightbox.
 */
class Photo_Gallery extends Block {

	/**
	 * Max images.
	 */
	const MAX_IMAGES = 60;

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'photo-gallery';
	}

	/**
	 * Normalise image items: only existing image attachments are kept.
	 *
	 * Caption: the block's caption, else the attachment caption.
	 *
	 * @param mixed $images Raw images attribute.
	 * @return array<int, array{id: int, caption: string, credit: string}>
	 */
	public static function normalize_images( $images ): array {
		if ( ! is_array( $images ) ) {
			return array();
		}
		$out  = array();
		$seen = array();
		foreach ( array_slice( $images, 0, self::MAX_IMAGES ) as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['id'] ) || ! is_numeric( $item['id'] ) ) {
				continue;
			}
			$id = (int) $item['id'];
			if ( $id <= 0 || isset( $seen[ $id ] ) || ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$caption     = isset( $item['caption'] ) && is_string( $item['caption'] ) ? trim( $item['caption'] ) : '';
			if ( '' === $caption ) {
				$caption = (string) wp_get_attachment_caption( $id );
			}
			$out[] = array(
				'id'      => $id,
				'caption' => sanitize_text_field( $caption ),
				'credit'  => isset( $item['credit'] ) && is_string( $item['credit'] ) ? sanitize_text_field( $item['credit'] ) : '',
			);
		}
		return $out;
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
		$images = self::normalize_images( $a['images'] ?? array() );
		if ( empty( $images ) ) {
			return Template::empty_state( self::slug(), __( 'Add images from the Media Library.', 'advercio-news-blocks' ) );
		}
		_prime_post_caches( array_column( $images, 'id' ), false, true );

		$layout        = Template::choice( $a['layout'] ?? 'grid', array( 'grid', 'featured', 'masonry' ), 'grid' );
		$lightbox      = ! isset( $a['lightbox'] ) || ! empty( $a['lightbox'] );
		$show_captions = ! isset( $a['showCaptions'] ) || ! empty( $a['showCaptions'] );
		$show_credits  = ! isset( $a['showCredits'] ) || ! empty( $a['showCredits'] );
		$size          = Template::choice( $a['imageSize'] ?? 'large', Template::IMAGE_SIZES, 'large' );
		$columns       = Query::clamp( $a['columns'] ?? 0, 0, 6, 0 );

		$vars  = array_merge( Template::column_vars( $a ), self::image_vars( $a ) );
		$style = Template::style_vars( $vars );
		$extra = $lightbox ? array( 'data-anb-lightbox' => '1' ) : array();

		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-layout-' . $layout ), $style, $extra ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );
		$html .= '<ul class="anb-gallery ' . ( 'masonry' === $layout ? 'anb-masonry' : 'anb-grid' ) . '">';

		$total = count( $images );
		foreach ( $images as $index => $image ) {
			$featured = 'featured' === $layout && 0 === $index;
			$alt      = (string) get_post_meta( $image['id'], '_wp_attachment_image_alt', true );
			$img      = wp_get_attachment_image(
				$image['id'],
				$featured ? 'large' : $size,
				false,
				array(
					'class'    => 'anb-image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'alt'      => $alt,
					'sizes'    => $featured ? '(max-width: 782px) 100vw, 66vw' : self::grid_sizes( $columns ? $columns : 3 ),
				)
			);
			if ( '' === $img ) {
				continue;
			}
			$full = wp_get_attachment_image_src( $image['id'], 'full' );

			$html .= '<li class="anb-gallery__item' . ( $featured ? ' is-featured' : '' ) . '"><figure class="anb-gallery__figure">';
			if ( $lightbox && $full ) {
				$html .= sprintf(
					'<a class="anb-gallery__link" href="%1$s" data-anb-index="%2$d" data-anb-caption="%3$s" data-anb-credit="%4$s" data-anb-alt="%5$s" aria-label="%6$s">%7$s</a>',
					esc_url( $full[0] ),
					$index,
					esc_attr( $show_captions ? $image['caption'] : '' ),
					esc_attr( $show_credits ? $image['credit'] : '' ),
					esc_attr( $alt ),
					/* translators: 1: image number, 2: total images. */
					esc_attr( sprintf( __( 'Open image %1$d of %2$d', 'advercio-news-blocks' ), $index + 1, $total ) ),
					$img
				);
			} else {
				$html .= $img;
			}
			$caption = $show_captions ? $image['caption'] : '';
			$credit  = $show_credits ? $image['credit'] : '';
			if ( '' !== $caption || '' !== $credit ) {
				$html .= '<figcaption class="anb-gallery__caption">';
				if ( '' !== $caption ) {
					$html .= '<span class="anb-gallery__caption-text">' . esc_html( $caption ) . '</span>';
				}
				if ( '' !== $credit ) {
					/* translators: %s: photographer or agency. */
					$html .= '<span class="anb-credit">' . esc_html( sprintf( __( 'Photo: %s', 'advercio-news-blocks' ), $credit ) ) . '</span>';
				}
				$html .= '</figcaption>';
			}
			$html .= '</figure></li>';
		}//end foreach
		$html .= '</ul>';
		if ( $lightbox ) {
			// Translated labels for the lightbox dialog built by frontend.js.
			$html .= sprintf(
				'<template class="anb-lightbox-labels" data-close="%1$s" data-prev="%2$s" data-next="%3$s" data-dialog="%4$s" data-counter="%5$s"></template>',
				esc_attr__( 'Close', 'advercio-news-blocks' ),
				esc_attr__( 'Previous image', 'advercio-news-blocks' ),
				esc_attr__( 'Next image', 'advercio-news-blocks' ),
				esc_attr__( 'Image viewer', 'advercio-news-blocks' ),
				/* translators: Keep %1$s and %2$s: current image number and total. */
				esc_attr__( '%1$s of %2$s', 'advercio-news-blocks' )
			);
		}
		return $html . '</div>';
	}
}
