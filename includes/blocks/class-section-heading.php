<?php
/**
 * Advercio Section Heading.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Section title with subtitle, accent line, icon and view-all link.
 */
class Section_Heading extends Block {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'section-heading';
	}

	/**
	 * Inline SVG icons (24×24, currentColor). Kept in sync with src/blocks/section-heading/icons.js.
	 *
	 * @return array<string, string>
	 */
	public static function icons(): array {
		return array(
			'news'      => 'M4 5h13v14H5a1 1 0 0 1-1-1V5Zm13 4h3v9a1 1 0 0 1-1 1h-2V9ZM7 8v3h7V8H7Zm0 5v1.5h7V13H7Zm0 3v1.5h5V16H7Z',
			'flame'     => 'M12 2c1 3.5 5 5.5 5 10.5A5 5 0 0 1 7 12.5c0-2.2 1.2-3.8 2.5-5 .2 1.6.9 2.8 2 3.4C11.4 7.5 11.2 4.6 12 2Zm0 19a3 3 0 0 1-3-3c0-1.6 1.2-2.6 2-3.5.2 1 .8 1.7 1.6 2 .4-.8.5-1.6.4-2.5 1.2.9 2 2.2 2 4a3 3 0 0 1-3 3Z',
			'video'     => 'M3 6a1 1 0 0 1 1-1h11a1 1 0 0 1 1 1v3.5l5-3v11l-5-3V18a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6Zm5 2.5v7l5-3.5-5-3.5Z',
			'camera'    => 'M8.5 4h7l1.5 2H20a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3l1.5-2ZM12 8.5a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm0 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z',
			'star'      => 'M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8L12 2.5Z',
			'megaphone' => 'M18 4v14l-6-3H8l1 5H6.5L5 15H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1h8l6-4Zm2 5.5a2.5 2.5 0 0 1 0 3V9.5Z',
			'flag'      => 'M5 3h2v18H5V3Zm3 1h11l-2.5 4L19 12H8V4Z',
			'globe'     => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm6.9 8h-3a14 14 0 0 0-1.3-5.4A7 7 0 0 1 18.9 11ZM12 5.1c.9 1.2 1.8 3.3 2 5.9h-4c.2-2.6 1.1-4.7 2-5.9ZM9.4 5.6A14 14 0 0 0 8.1 11h-3a7 7 0 0 1 4.3-5.4ZM5.1 13h3a14 14 0 0 0 1.3 5.4A7 7 0 0 1 5.1 13Zm6.9 5.9c-.9-1.2-1.8-3.3-2-5.9h4c-.2 2.6-1.1 4.7-2 5.9Zm2.6-.5a14 14 0 0 0 1.3-5.4h3a7 7 0 0 1-4.3 5.4Z',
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
		$a     = $attributes;
		$title = trim( (string) ( $a['title'] ?? '' ) );
		if ( '' === $title ) {
			return Template::empty_state( self::slug(), __( 'Type a section title.', 'advercio-news-blocks' ) );
		}
		$level    = Template::choice( $a['level'] ?? 'h2', array( 'h2', 'h3', 'h4' ), 'h2' );
		$accent   = Template::choice( $a['accentStyle'] ?? 'bar', array( 'bar', 'underline', 'left', 'none' ), 'bar' );
		$align    = Template::choice( $a['textAlign'] ?? 'left', array( 'left', 'center', 'right' ), 'left' );
		$icon_key = Template::choice( $a['icon'] ?? 'none', array_merge( array( 'none' ), array_keys( self::icons() ) ), 'none' );
		$subtitle = trim( (string) ( $a['subtitle'] ?? '' ) );
		$link     = Template::url( $a['viewAllUrl'] ?? '' );

		$style = Template::style_vars(
			array(
				'--anb-heading-accent'   => Template::color( $a['accentColor'] ?? '' ),
				'--anb-heading-color'    => Template::color( $a['titleColor'] ?? '' ),
				'--anb-subheading-color' => Template::color( $a['subtitleColor'] ?? '' ),
			)
		);

		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-accent-' . $accent, 'anb-text-' . $align ), $style ) . '>';
		$html .= '<div class="anb-heading__main">';
		$html .= '<' . $level . ' class="anb-heading__title">';
		if ( 'none' !== $icon_key ) {
			$html .= '<svg class="anb-heading__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . esc_attr( self::icons()[ $icon_key ] ) . '"/></svg>';
		}
		$html .= '<span>' . esc_html( $title ) . '</span></' . $level . '>';
		if ( '' !== $subtitle ) {
			$html .= '<p class="anb-heading__subtitle">' . esc_html( $subtitle ) . '</p>';
		}
		$html .= '</div>';
		if ( '' !== $link ) {
			$text  = trim( (string) ( $a['viewAllText'] ?? '' ) );
			$html .= '<a class="anb-heading__link" href="' . esc_url( $link ) . '">' . esc_html( '' !== $text ? $text : __( 'View all', 'advercio-news-blocks' ) ) . '<span aria-hidden="true"> &rsaquo;</span></a>';
		}
		return $html . '</div>';
	}
}
