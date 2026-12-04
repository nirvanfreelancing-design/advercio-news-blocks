<?php
/**
 * Advercio Advertisement.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Ad_Codes;
use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Image advertisement or administrator-approved ad code.
 */
class Advertisement extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'advertisement';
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
		$a    = $attributes;
		$type = Template::choice( $a['adType'] ?? 'image', array( 'image', 'code' ), 'image' );

		if ( 'code' === $type ) {
			$inner = Ad_Codes::code( Query::clamp( $a['codeId'] ?? 0, 0, PHP_INT_MAX, 0 ) );
			if ( '' === $inner ) {
				return Template::empty_state( self::slug(), __( 'Choose a published ad code. Ad codes are created by administrators under Advercio News Blocks → Ad codes.', 'advercio-news-blocks' ) );
			}
			if ( Template::is_editor_preview() ) {
				// Never run third-party ad scripts inside the editor.
				$inner = '<div class="anb-ad__code-preview">' . esc_html__( 'Ad code placeholder (the ad itself is shown on the website).', 'advercio-news-blocks' ) . '</div>';
			}
		} else {
			$inner = self::image_ad( $a );
			if ( '' === $inner ) {
				return Template::empty_state( self::slug(), __( 'Choose an advertisement image.', 'advercio-news-blocks' ) );
			}
		}

		$devices = array(
			'desktop' => ! isset( $a['showOnDesktop'] ) || ! empty( $a['showOnDesktop'] ),
			'tablet'  => ! isset( $a['showOnTablet'] ) || ! empty( $a['showOnTablet'] ),
			'mobile'  => ! isset( $a['showOnMobile'] ) || ! empty( $a['showOnMobile'] ),
		);
		if ( ! in_array( true, $devices, true ) ) {
			return Template::empty_state( self::slug(), __( 'This advertisement is hidden on every device.', 'advercio-news-blocks' ) );
		}

		$classes = array( 'anb-ad', 'anb-ad--' . $type, 'anb-align-' . Template::choice( $a['alignment'] ?? 'center', array( 'left', 'center', 'right' ), 'center' ) );
		foreach ( $devices as $device => $visible ) {
			if ( ! $visible ) {
				$classes[] = 'anb-hide-' . $device;
			}
		}
		$max_width  = Query::clamp( $a['maxWidth'] ?? 0, 0, 2400, 0 );
		$min_height = Query::clamp( $a['minHeight'] ?? 0, 0, 1200, 0 );
		$style      = Template::style_vars(
			array(
				'--anb-ad-max-width'  => $max_width ? $max_width . 'px' : null,
				'--anb-ad-min-height' => $min_height ? $min_height . 'px' : null,
			)
		);

		$label = '';
		if ( ! isset( $a['showAdLabel'] ) || ! empty( $a['showAdLabel'] ) ) {
			$text  = trim( (string) ( $a['adLabel'] ?? '' ) );
			$label = '<span class="anb-ad__label">' . esc_html( '' !== $text ? $text : __( 'Advertisement', 'advercio-news-blocks' ) ) . '</span>';
		}

		return '<aside ' . Template::wrapper( self::slug(), $classes, $style, array( 'aria-label' => __( 'Advertisement', 'advercio-news-blocks' ) ) ) . '>'
			. $label . '<div class="anb-ad__inner">' . $inner . '</div></aside>';
	}

	/**
	 * Image advertisement markup.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return string
	 */
	private static function image_ad( array $a ): string {
		$id = Query::clamp( $a['imageId'] ?? 0, 0, PHP_INT_MAX, 0 );
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$alt = trim( (string) ( $a['imageAlt'] ?? '' ) );
		if ( '' === $alt ) {
			$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
		$img = wp_get_attachment_image(
			$id,
			'full',
			false,
			array(
				'class'    => 'anb-ad__image',
				'loading'  => 'lazy',
				'decoding' => 'async',
				'alt'      => $alt,
			)
		);
		if ( '' === $img ) {
			return '';
		}
		$url = Template::url( $a['linkUrl'] ?? '' );
		if ( '' === $url ) {
			return $img;
		}
		$rel = array();
		if ( ! empty( $a['sponsored'] ) || ! isset( $a['sponsored'] ) ) {
			$rel[] = 'sponsored';
		}
		$target = '';
		if ( ! isset( $a['newTab'] ) || ! empty( $a['newTab'] ) ) {
			$target = ' target="_blank"';
			$rel[]  = 'noopener';
			$rel[]  = 'noreferrer';
		}
		$rel_attr = $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
		return '<a class="anb-ad__link" href="' . esc_url( $url ) . '"' . $target . $rel_attr . '>' . $img . '</a>';
	}
}
