<?php
/**
 * Advercio Video News.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Blocks;

use Advercio\NewsBlocks\Query;
use Advercio\NewsBlocks\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Video grid. Videos are embedded from their platform (privacy-enhanced YouTube
 * and Vimeo players, loaded only after a click) or played from the Media
 * Library. Nothing is downloaded or copied.
 */
class Video_News extends Block {

	/**
	 * Max manual videos.
	 */
	const MAX_VIDEOS = 24;

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public static function slug(): string {
		return 'video-news';
	}

	/**
	 * YouTube video id from a URL, or empty string.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function youtube_id( string $url ): string {
		$pattern = '~^(?:https?:)?//(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtube-nocookie\.com/embed/|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';
		return preg_match( $pattern, trim( $url ), $m ) ? $m[1] : '';
	}

	/**
	 * Vimeo video id from a URL, or empty string.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function vimeo_id( string $url ): string {
		return preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{6,12})(?:[/?#].*)?$~', trim( $url ), $m ) ? $m[1] : '';
	}

	/**
	 * Duration "m:ss" or "h:mm:ss" (anything else is dropped).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function duration( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^(\d{1,2}:)?\d{1,2}:\d{2}$/', $value ) ? $value : '';
	}

	/**
	 * Normalise one manual video item.
	 *
	 * @param mixed $item Raw item.
	 * @return array{provider: string, id: string, url: string, embed: string, title: string, duration: string, thumb_id: int, thumb_url: string}|null
	 */
	public static function normalize_video( $item ): ?array {
		if ( ! is_array( $item ) ) {
			return null;
		}
		$url      = is_string( $item['url'] ?? null ) ? trim( $item['url'] ) : '';
		$media_id = isset( $item['mediaId'] ) && is_numeric( $item['mediaId'] ) ? (int) $item['mediaId'] : 0;
		$thumb_id = isset( $item['thumbnailId'] ) && is_numeric( $item['thumbnailId'] ) ? (int) $item['thumbnailId'] : 0;
		$base     = array(
			'title'     => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
			'duration'  => self::duration( $item['duration'] ?? '' ),
			'thumb_id'  => $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ? $thumb_id : 0,
			'thumb_url' => '',
		);

		$youtube = self::youtube_id( $url );
		if ( '' !== $youtube ) {
			return array_merge(
				$base,
				array(
					'provider'  => 'youtube',
					'id'        => $youtube,
					'url'       => 'https://www.youtube.com/watch?v=' . $youtube,
					'embed'     => 'https://www.youtube-nocookie.com/embed/' . $youtube . '?autoplay=1&rel=0',
					'thumb_url' => 'https://i.ytimg.com/vi/' . $youtube . '/hqdefault.jpg',
				)
			);
		}
		$vimeo = self::vimeo_id( $url );
		if ( '' !== $vimeo ) {
			return array_merge(
				$base,
				array(
					'provider' => 'vimeo',
					'id'       => $vimeo,
					'url'      => 'https://vimeo.com/' . $vimeo,
					'embed'    => 'https://player.vimeo.com/video/' . $vimeo . '?autoplay=1&dnt=1',
				)
			);
		}
		if ( $media_id > 0 && 0 === strpos( (string) get_post_mime_type( $media_id ), 'video/' ) ) {
			$file = wp_get_attachment_url( $media_id );
			if ( $file ) {
				return array_merge(
					$base,
					array(
						'provider' => 'media',
						'id'       => (string) $media_id,
						'url'      => $file,
						'embed'    => $file,
					)
				);
			}
		}
		$link = Template::url( $url );
		if ( '' !== $link && 0 === strpos( $link, 'http' ) ) {
			// Any other platform: thumbnail + link out (no embed).
			return array_merge(
				$base,
				array(
					'provider' => 'link',
					'id'       => '',
					'url'      => $link,
					'embed'    => '',
				)
			);
		}
		return null;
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
		$a          = $attributes;
		$source     = Template::choice( $a['source'] ?? 'manual', array( 'manual', 'posts' ), 'manual' );
		$layout     = Template::choice( $a['layout'] ?? 'grid', array( 'grid', 'featured' ), 'grid' );
		$play_mode  = Template::choice( $a['playMode'] ?? 'inline', array( 'inline', 'link' ), 'inline' );
		$show_title = ! isset( $a['showTitle'] ) || ! empty( $a['showTitle'] );
		$show_time  = ! isset( $a['showDuration'] ) || ! empty( $a['showDuration'] );

		$items = '';
		if ( 'posts' === $source ) {
			$a['postsToShow'] = Query::clamp( $a['postsToShow'] ?? 4, 1, 24, 4 );
			$posts            = Query::run( $a )['posts'];
			foreach ( $posts as $index => $post ) {
				$items .= self::post_item( $post, $show_title, 'featured' === $layout && 0 === $index );
			}
			Query::mark_displayed( $posts );
		} else {
			$videos = is_array( $a['videos'] ?? null ) ? array_slice( $a['videos'], 0, self::MAX_VIDEOS ) : array();
			$index  = 0;
			foreach ( $videos as $raw ) {
				$video = self::normalize_video( $raw );
				if ( $video ) {
					$items .= self::video_item( $video, $play_mode, $show_title, $show_time, 'featured' === $layout && 0 === $index );
					++$index;
				}
			}
		}

		if ( '' === $items ) {
			return Template::empty_state(
				self::slug(),
				'posts' === $source
					? __( 'No published articles match these settings.', 'advercio-news-blocks' )
					: __( 'Add YouTube, Vimeo or Media Library videos in the block settings.', 'advercio-news-blocks' )
			);
		}

		$style = Template::style_vars( Template::column_vars( $a ) );
		$html  = '<div ' . Template::wrapper( self::slug(), array( 'anb-layout-' . $layout ), $style ) . '>';
		$html .= Template::section_header( (string) ( $a['title'] ?? '' ), (string) ( $a['viewAllUrl'] ?? '' ), (string) ( $a['viewAllText'] ?? '' ) );
		$html .= '<div class="anb-grid anb-video-grid' . ( 'featured' === $layout ? ' has-featured' : '' ) . '">' . $items . '</div>';
		return $html . '</div>';
	}

	/**
	 * One manual video.
	 *
	 * @param array<string, mixed> $video      Normalised video.
	 * @param string               $play_mode  inline|link.
	 * @param bool                 $show_title Show title.
	 * @param bool                 $show_time  Show duration.
	 * @param bool                 $featured   Large first item.
	 * @return string
	 */
	private static function video_item( array $video, string $play_mode, bool $show_title, bool $show_time, bool $featured ): string {
		$title = '' !== $video['title'] ? $video['title'] : __( 'Video', 'advercio-news-blocks' );
		if ( $video['thumb_id'] ) {
			$thumb = wp_get_attachment_image(
				$video['thumb_id'],
				$featured ? 'large' : 'medium_large',
				false,
				array(
					'class'    => 'anb-image',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'alt'      => '',
				)
			);
		} elseif ( '' !== $video['thumb_url'] ) {
			$thumb = '<img class="anb-image" src="' . esc_url( $video['thumb_url'] ) . '" alt="" loading="lazy" decoding="async" width="480" height="360" />';
		} else {
			$thumb = '<span class="anb-video__placeholder" aria-hidden="true"></span>';
		}

		$inline = 'inline' === $play_mode && '' !== $video['embed'];
		$attrs  = '';
		if ( $inline ) {
			$attrs = sprintf(
				' data-anb-provider="%1$s" data-anb-embed="%2$s" data-anb-title="%3$s"',
				esc_attr( $video['provider'] ),
				esc_url( $video['embed'] ),
				esc_attr( $title )
			);
		}
		$external = 'media' !== $video['provider'];

		$html  = '<figure class="anb-video' . ( $featured ? ' is-featured' : '' ) . '">';
		$html .= '<div class="anb-video__frame">';
		$html .= '<a class="anb-video__play" href="' . esc_url( $video['url'] ) . '"' . $attrs . ( $external ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>';
		$html .= $thumb;
		/* translators: %s: video title. */
		$html .= '<span class="anb-video__button"><span class="screen-reader-text">' . esc_html( sprintf( __( 'Play video: %s', 'advercio-news-blocks' ), $title ) ) . '</span></span>';
		if ( $show_time && '' !== $video['duration'] ) {
			$html .= '<span class="anb-video__duration">' . esc_html( $video['duration'] ) . '</span>';
		}
		$html .= '</a></div>';
		if ( $show_title && '' !== $video['title'] ) {
			$html .= '<figcaption class="anb-video__title">' . esc_html( $video['title'] ) . '</figcaption>';
		}
		return $html . '</figure>';
	}

	/**
	 * One article shown as a video card (links to the article).
	 *
	 * @param \WP_Post $post       Post.
	 * @param bool     $show_title Show title.
	 * @param bool     $featured   Large first item.
	 * @return string
	 */
	private static function post_item( \WP_Post $post, bool $show_title, bool $featured ): string {
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$thumb = Template::image( $post, $featured ? 'large' : 'medium_large' );
		if ( '' === $thumb ) {
			$thumb = '<span class="anb-video__placeholder" aria-hidden="true"></span>';
		}
		$html  = '<figure class="anb-video' . ( $featured ? ' is-featured' : '' ) . '"><div class="anb-video__frame">';
		$html .= '<a class="anb-video__play" href="' . esc_url( (string) get_permalink( $post ) ) . '">' . $thumb;
		/* translators: %s: article title. */
		$html .= '<span class="anb-video__button"><span class="screen-reader-text">' . esc_html( sprintf( __( 'Watch: %s', 'advercio-news-blocks' ), $title ) ) . '</span></span></a></div>';
		if ( $show_title ) {
			$html .= '<figcaption class="anb-video__title"><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( $title ) . '</a></figcaption>';
		}
		return $html . '</figure>';
	}
}
