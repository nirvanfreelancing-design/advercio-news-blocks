<?php
/**
 * Video News parsing tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Blocks\Video_News;
use Brain\Monkey\Functions;

/**
 * @covers \Advercio\NewsBlocks\Blocks\Video_News
 */
final class VideoNewsTest extends Test_Case {

	/**
	 * @dataProvider youtube_provider
	 *
	 * @param string $url      URL.
	 * @param string $expected Id.
	 */
	public function test_youtube_id( string $url, string $expected ): void {
		$this->assertSame( $expected, Video_News::youtube_id( $url ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function youtube_provider(): array {
		return array(
			'watch'           => array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'watch extra'     => array( 'https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=10', 'dQw4w9WgXcQ' ),
			'short link'      => array( 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ' ),
			'shorts'          => array( 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'live'            => array( 'https://www.youtube.com/live/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'embed'           => array( 'https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'nocookie'        => array( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'mobile'          => array( 'https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ' ),
			'look-alike host' => array( 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', '' ),
			'too short'       => array( 'https://youtu.be/abc', '' ),
			'not a url'       => array( 'dQw4w9WgXcQ', '' ),
		);
	}

	public function test_vimeo_id(): void {
		$this->assertSame( '76979871', Video_News::vimeo_id( 'https://vimeo.com/76979871' ) );
		$this->assertSame( '76979871', Video_News::vimeo_id( 'https://player.vimeo.com/video/76979871?h=x' ) );
		$this->assertSame( '', Video_News::vimeo_id( 'https://vimeo.com.evil.example/76979871' ) );
		$this->assertSame( '', Video_News::vimeo_id( 'http://vimeo.com/abc' ) );
	}

	public function test_duration(): void {
		$this->assertSame( '4:05', Video_News::duration( '4:05' ) );
		$this->assertSame( '1:02:03', Video_News::duration( ' 1:02:03 ' ) );
		$this->assertSame( '', Video_News::duration( '4 minutes' ) );
		$this->assertSame( '', Video_News::duration( '<b>4:05</b>' ) );
		$this->assertSame( '', Video_News::duration( 245 ) );
	}

	public function test_normalize_youtube_item_uses_privacy_enhanced_embed(): void {
		Functions\when( 'wp_attachment_is_image' )->justReturn( false );
		$item = Video_News::normalize_video(
			array(
				'url'      => 'https://youtu.be/dQw4w9WgXcQ',
				'title'    => '<b>Title</b>',
				'duration' => '3:33',
			)
		);
		$this->assertIsArray( $item );
		$this->assertSame( 'youtube', $item['provider'] );
		$this->assertSame( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', $item['embed'] );
		$this->assertSame( 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $item['thumb_url'] );
		$this->assertSame( 'Title', $item['title'] );
		$this->assertSame( '3:33', $item['duration'] );
	}

	public function test_normalize_vimeo_item_sets_do_not_track(): void {
		Functions\when( 'wp_attachment_is_image' )->justReturn( false );
		$item = Video_News::normalize_video( array( 'url' => 'https://vimeo.com/76979871' ) );
		$this->assertIsArray( $item );
		$this->assertSame( 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1', $item['embed'] );
	}

	public function test_normalize_rejects_unsafe_or_empty_items(): void {
		Functions\when( 'wp_attachment_is_image' )->justReturn( false );
		Functions\when( 'get_post_mime_type' )->justReturn( false );
		$this->assertNull( Video_News::normalize_video( 'https://youtu.be/dQw4w9WgXcQ' ) );
		$this->assertNull( Video_News::normalize_video( array( 'url' => 'javascript:alert(1)' ) ) );
		$this->assertNull( Video_News::normalize_video( array( 'url' => '' ) ) );
	}
}
