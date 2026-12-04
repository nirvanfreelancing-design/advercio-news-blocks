<?php
/**
 * Shared markup helpers. All escaping for post cards happens here.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Template helpers.
 */
final class Template {

	/**
	 * Allowed aspect ratio attribute values ("default" = global setting).
	 */
	const ASPECTS = array( 'default', '16/9', '4/3', '3/2', '1/1', '3/4', '21/9', 'auto' );

	/**
	 * Allowed headline sizes.
	 */
	const HEADLINE_SIZES = array( 'small', 'medium', 'large', 'xlarge' );

	/**
	 * Image sizes offered in the editor.
	 */
	const IMAGE_SIZES = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' );

	/**
	 * Resolve display flags: global defaults or the block's own toggles.
	 *
	 * @param array<string, mixed> $a Attributes.
	 * @return array{showImage: bool, showExcerpt: bool, showDate: bool, showAuthor: bool, showCategory: bool, showLabel: bool, excerptLength: int}
	 */
	public static function display( array $a ): array {
		$defaults = Settings::display_defaults();
		if ( ! array_key_exists( 'useGlobalDisplay', $a ) || ! empty( $a['useGlobalDisplay'] ) ) {
			return $defaults;
		}
		$flag = static fn( string $key ): bool => array_key_exists( $key, $a ) ? (bool) $a[ $key ] : (bool) $defaults[ $key ];
		return array(
			'showImage'     => $flag( 'showImage' ),
			'showExcerpt'   => $flag( 'showExcerpt' ),
			'showDate'      => $flag( 'showDate' ),
			'showAuthor'    => $flag( 'showAuthor' ),
			'showCategory'  => $flag( 'showCategory' ),
			'showLabel'     => $flag( 'showLabel' ),
			'excerptLength' => Query::clamp( $a['excerptLength'] ?? $defaults['excerptLength'], 5, 80, $defaults['excerptLength'] ),
		);
	}

	/**
	 * Aspect ratio for images: attribute or global setting.
	 *
	 * @param mixed $value Attribute value.
	 * @return string CSS aspect-ratio value.
	 */
	public static function aspect( $value ): string {
		if ( is_string( $value ) && 'default' !== $value && in_array( $value, self::ASPECTS, true ) ) {
			return $value;
		}
		return (string) Settings::get( 'layout', 'aspect_ratio', '16/9' );
	}

	/**
	 * Allowed value or default.
	 *
	 * @param mixed    $value   Raw value.
	 * @param string[] $allowed Allowed values.
	 * @param string   $fallback Value used when $value is not allowed.
	 * @return string
	 */
	public static function choice( $value, array $allowed, string $fallback ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Sanitize a colour attribute (hex only; empty when invalid).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function color( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$color = sanitize_hex_color( trim( $value ) );
		return $color ? $color : '';
	}

	/**
	 * Build a safe inline style string from CSS custom properties.
	 *
	 * @param array<string, string|int|null> $vars Property => value (empty values skipped).
	 * @return string
	 */
	public static function style_vars( array $vars ): string {
		$out = '';
		foreach ( $vars as $name => $value ) {
			if ( null === $value || '' === $value ) {
				continue;
			}
			$value = (string) $value;
			if ( ! preg_match( '/^--anb-[a-z0-9-]+$/', (string) $name ) || preg_match( '/[<>{};"\\\\]/', $value ) ) {
				continue;
			}
			$out .= $name . ':' . $value . ';';
		}
		return $out;
	}

	/**
	 * Wrapper attributes for a block root element.
	 *
	 * Uses get_block_wrapper_attributes() while a block is rendering (so block
	 * supports such as spacing, colour, alignment and className apply), and a
	 * plain class/style string otherwise (REST "load more" responses).
	 *
	 * @param string                $slug    Block slug, e.g. "latest-news".
	 * @param string[]              $classes Extra classes.
	 * @param string                $style   Inline style (already safe, from style_vars()).
	 * @param array<string, string> $extra Extra attributes (name => value, escaped here).
	 * @return string
	 */
	public static function wrapper( string $slug, array $classes = array(), string $style = '', array $extra = array() ): string {
		$classes = array_merge( array( 'anb-block', 'anb-' . $slug ), $classes );
		$classes = implode( ' ', array_filter( array_map( 'sanitize_html_class', $classes ) ) );
		$attrs   = array( 'class' => $classes );
		if ( '' !== $style ) {
			$attrs['style'] = $style;
		}
		foreach ( $extra as $name => $value ) {
			$attrs[ $name ] = (string) $value;
		}
		if ( class_exists( '\WP_Block_Supports' ) && null !== \WP_Block_Supports::$block_to_render && function_exists( 'get_block_wrapper_attributes' ) ) {
			return get_block_wrapper_attributes( $attrs );
		}
		$html = '';
		foreach ( $attrs as $name => $value ) {
			$html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}
		return trim( $html );
	}

	/**
	 * Whether output is an editor preview (ServerSideRender request by a user who can edit).
	 *
	 * @return bool
	 */
	public static function is_editor_preview(): bool {
		return defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' );
	}

	/**
	 * Empty state: a helpful message in the editor, nothing on the website.
	 *
	 * @param string $slug    Block slug.
	 * @param string $message Message.
	 * @return string
	 */
	public static function empty_state( string $slug, string $message ): string {
		if ( ! self::is_editor_preview() ) {
			return '';
		}
		return '<div class="anb-empty anb-empty--' . esc_attr( $slug ) . '"><span class="anb-empty__icon" aria-hidden="true">i</span><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Section header used by blocks that have a title.
	 *
	 * @param string $title     Title text.
	 * @param string $link      Optional "view all" URL.
	 * @param string $link_text Link text.
	 * @param string $level     Heading tag (h2–h4).
	 * @return string
	 */
	public static function section_header( string $title, string $link = '', string $link_text = '', string $level = 'h2' ): string {
		if ( '' === trim( $title ) ) {
			return '';
		}
		$level = in_array( $level, array( 'h2', 'h3', 'h4' ), true ) ? $level : 'h2';
		$html  = '<div class="anb-section-header"><' . $level . ' class="anb-section-header__title">' . esc_html( $title ) . '</' . $level . '>';
		$link  = self::url( $link );
		if ( '' !== $link ) {
			$html .= '<a class="anb-section-header__link" href="' . esc_url( $link ) . '">' . esc_html( '' !== $link_text ? $link_text : __( 'View all', 'advercio-news-blocks' ) ) . '<span aria-hidden="true"> &rsaquo;</span></a>';
		}
		return $html . '</div>';
	}

	/**
	 * Validate a URL attribute: http(s), relative paths and anchors only.
	 *
	 * @param mixed $value Raw URL.
	 * @return string Clean URL or empty string.
	 */
	public static function url( $value ): string {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( preg_match( '#^(/(?!/)|\#)#', $value ) ) {
			return esc_url_raw( $value );
		}
		$clean = esc_url_raw( $value, array( 'http', 'https' ) );
		return (string) $clean;
	}

	/**
	 * Whether a URL points outside this site.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_external( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host ) {
			return false;
		}
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		return strtolower( (string) $host ) !== strtolower( (string) $home );
	}

	/**
	 * Primary category of a post.
	 *
	 * @param \WP_Post $post Post.
	 * @return \WP_Term|null
	 */
	public static function primary_category( \WP_Post $post ): ?\WP_Term {
		$terms = get_the_terms( $post, 'category' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return null;
		}
		/**
		 * Filters the category shown on a post card (for example a SEO plugin's primary category).
		 *
		 * @param \WP_Term $term  First category.
		 * @param \WP_Post $post  Post.
		 * @param \WP_Term[] $terms All categories.
		 */
		$term = apply_filters( 'advercio_news_blocks_primary_category', reset( $terms ), $post, $terms );
		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * Category badge HTML.
	 *
	 * @param \WP_Post $post Post.
	 * @param bool     $link Link to the category archive.
	 * @return string
	 */
	public static function category_badge( \WP_Post $post, bool $link = true ): string {
		$term = self::primary_category( $post );
		if ( ! $term ) {
			return '';
		}
		$name = esc_html( $term->name );
		if ( $link ) {
			$url = get_term_link( $term );
			if ( ! is_wp_error( $url ) ) {
				return '<a class="anb-cat" href="' . esc_url( $url ) . '">' . $name . '</a>';
			}
		}
		return '<span class="anb-cat">' . $name . '</span>';
	}

	/**
	 * Editorial label badge from Advercio News Core.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function label_badge( \WP_Post $post ): string {
		$label = Core_Integration::label( $post );
		if ( ! $label ) {
			return '';
		}
		$style = '' !== $label['color'] ? ' style="' . esc_attr( '--anb-label-color:' . $label['color'] ) . '"' : '';
		return '<span class="anb-label anb-label--' . esc_attr( $label['slug'] ) . '"' . $style . '>' . esc_html( $label['name'] ) . '</span>';
	}

	/**
	 * Publication date HTML.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function date( \WP_Post $post ): string {
		$iso = get_the_date( DATE_W3C, $post );
		if ( 'relative' === Settings::get( 'display', 'date_format', 'site' ) ) {
			$timestamp = (int) get_post_time( 'U', true, $post );
			$diff      = time() - $timestamp;
			if ( $timestamp > 0 && $diff >= 0 && $diff < WEEK_IN_SECONDS ) {
				/* translators: %s: human-readable time difference, e.g. "2 hours". */
				$text = sprintf( __( '%s ago', 'advercio-news-blocks' ), human_time_diff( $timestamp, time() ) );
			}
		}
		if ( ! isset( $text ) ) {
			$text = get_the_date( '', $post );
		}
		return '<time class="anb-date" datetime="' . esc_attr( (string) $iso ) . '">' . esc_html( (string) $text ) . '</time>';
	}

	/**
	 * Author name: the core plugin's "reporter" field when set, else the WordPress author.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function author( \WP_Post $post ): string {
		$name = Core_Integration::meta( $post, 'reporter' );
		if ( '' === $name ) {
			$name = (string) get_the_author_meta( 'display_name', (int) $post->post_author );
		}
		return '' !== $name ? '<span class="anb-author">' . esc_html( $name ) . '</span>' : '';
	}

	/**
	 * Plain-text excerpt limited to a word count (works for Devanagari).
	 *
	 * @param \WP_Post $post  Post.
	 * @param int      $words Max words.
	 * @return string Unescaped text.
	 */
	public static function excerpt_text( \WP_Post $post, int $words ): string {
		$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		$text = strip_shortcodes( (string) $text );
		$text = excerpt_remove_blocks( $text );
		$text = wp_strip_all_tags( $text, true );
		return wp_trim_words( $text, max( 5, $words ), '…' );
	}

	/**
	 * Featured image HTML with responsive srcset and lazy loading.
	 *
	 * @param \WP_Post $post   Post.
	 * @param string   $size   Image size.
	 * @param bool     $eager  Load eagerly with high priority (first slide/hero).
	 * @param string   $sizes  "sizes" attribute.
	 * @return string Empty string when the post has no image.
	 */
	public static function image( \WP_Post $post, string $size = 'medium_large', bool $eager = false, string $sizes = '' ): string {
		$thumb = (int) get_post_thumbnail_id( $post );
		if ( ! $thumb ) {
			return '';
		}
		$attr = array(
			'class'    => 'anb-image',
			'loading'  => $eager ? 'eager' : 'lazy',
			'decoding' => 'async',
			'alt'      => (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ),
		);
		if ( $eager ) {
			$attr['fetchpriority'] = 'high';
		}
		if ( '' !== $sizes ) {
			$attr['sizes'] = $sizes;
		}
		$size = in_array( $size, self::IMAGE_SIZES, true ) ? $size : 'medium_large';
		return (string) wp_get_attachment_image( $thumb, $size, false, $attr );
	}

	/**
	 * A post card.
	 *
	 * @param \WP_Post             $post    Post.
	 * @param array<string, mixed> $display Display flags from display().
	 * @param array<string, mixed> $opts    Options: variant, heading, image_size, eager, sizes, rank, views, headline_size, show_meta_image.
	 * @return string
	 */
	public static function card( \WP_Post $post, array $display, array $opts = array() ): string {
		$variant   = (string) ( $opts['variant'] ?? 'card' );
		$heading   = in_array( $opts['heading'] ?? 'h3', array( 'h2', 'h3', 'h4' ), true ) ? $opts['heading'] : 'h3';
		$url       = (string) get_permalink( $post );
		$title     = get_the_title( $post );
		$image     = ! empty( $display['showImage'] ) ? self::image( $post, (string) ( $opts['image_size'] ?? 'medium_large' ), ! empty( $opts['eager'] ), (string) ( $opts['sizes'] ?? '' ) ) : '';
		$classes   = array( 'anb-card', 'anb-card--' . $variant );
		$classes[] = '' !== $image ? 'has-image' : 'no-image';
		if ( ! empty( $opts['headline_size'] ) ) {
			$classes[] = 'anb-headline--' . self::choice( $opts['headline_size'], self::HEADLINE_SIZES, 'medium' );
		}

		$html = '<article class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ) . '">';

		if ( isset( $opts['rank'] ) ) {
			$html .= '<span class="anb-rank" aria-hidden="true">' . esc_html( number_format_i18n( (int) $opts['rank'] ) ) . '</span>';
		}

		if ( '' !== $image ) {
			$html .= '<a class="anb-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>';
		}

		$html .= '<div class="anb-card__body">';

		$badges = '';
		if ( ! empty( $display['showLabel'] ) ) {
			$badges .= self::label_badge( $post );
		}
		if ( ! empty( $display['showCategory'] ) ) {
			$badges .= self::category_badge( $post );
		}
		if ( '' !== $badges ) {
			$html .= '<div class="anb-card__badges">' . $badges . '</div>';
		}

		$html .= '<' . $heading . ' class="anb-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( wp_strip_all_tags( $title ) ) . '</a></' . $heading . '>';

		if ( ! empty( $display['showExcerpt'] ) ) {
			$excerpt = self::excerpt_text( $post, (int) ( $display['excerptLength'] ?? 22 ) );
			if ( '' !== $excerpt ) {
				$html .= '<p class="anb-card__excerpt">' . esc_html( $excerpt ) . '</p>';
			}
		}

		$meta = array();
		if ( ! empty( $display['showDate'] ) ) {
			$meta[] = self::date( $post );
		}
		if ( ! empty( $display['showAuthor'] ) ) {
			$author = self::author( $post );
			if ( '' !== $author ) {
				$meta[] = $author;
			}
		}
		if ( isset( $opts['views'] ) && null !== $opts['views'] ) {
			$meta[] = '<span class="anb-views">' . esc_html(
				sprintf(
					/* translators: %s: number of views. */
					_n( '%s view', '%s views', (int) $opts['views'], 'advercio-news-blocks' ),
					number_format_i18n( (int) $opts['views'] )
				)
			) . '</span>';
		}
		if ( $meta ) {
			$html .= '<div class="anb-card__meta">' . implode( '<span class="anb-sep" aria-hidden="true">•</span>', $meta ) . '</div>';
		}

		$html .= '</div></article>';
		return $html;
	}

	/**
	 * Numbered pagination links for a block instance.
	 *
	 * @param string $query_var Query variable for this block instance.
	 * @param int    $current   Current page.
	 * @param int    $pages     Total pages.
	 * @return string
	 */
	public static function pagination( string $query_var, int $current, int $pages ): string {
		if ( $pages < 2 ) {
			return '';
		}
		$links = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( $query_var, '%#%' ) ),
				'format'    => '',
				'current'   => $current,
				'total'     => min( $pages, 1000 ),
				'type'      => 'array',
				'prev_text' => '<span aria-hidden="true">&lsaquo;</span><span class="screen-reader-text">' . esc_html__( 'Previous page', 'advercio-news-blocks' ) . '</span>',
				'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next page', 'advercio-news-blocks' ) . '</span><span aria-hidden="true">&rsaquo;</span>',
				'mid_size'  => 1,
			)
		);
		if ( empty( $links ) || ! is_array( $links ) ) {
			return '';
		}
		return '<nav class="anb-pagination" aria-label="' . esc_attr__( 'Pagination', 'advercio-news-blocks' ) . '">' . implode( '', $links ) . '</nav>';
	}

	/**
	 * CSS grid column variables (0 = global setting).
	 *
	 * @param array<string, mixed> $a Attributes with columns, columnsTablet, columnsMobile.
	 * @return array<string, string|null>
	 */
	public static function column_vars( array $a ): array {
		$desktop = Query::clamp( $a['columns'] ?? 0, 0, 6, 0 );
		$tablet  = Query::clamp( $a['columnsTablet'] ?? 0, 0, 4, 0 );
		$mobile  = Query::clamp( $a['columnsMobile'] ?? 0, 0, 2, 0 );
		return array(
			'--anb-cols'        => $desktop ? (string) $desktop : null,
			'--anb-cols-tablet' => $tablet ? (string) $tablet : null,
			'--anb-cols-mobile' => $mobile ? (string) $mobile : null,
		);
	}
}
