<?php
/**
 * Ad code output permission tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Ad_Codes;
use Brain\Monkey\Functions;

/**
 * @covers \Advercio\NewsBlocks\Ad_Codes::code
 */
final class AdCodesTest extends Test_Case {

	/**
	 * Mock an ad code post.
	 *
	 * @param string $type     Post type.
	 * @param string $status   Status.
	 * @param int    $author   Saved-by user.
	 * @param bool   $can_html Whether that user has unfiltered_html.
	 */
	private function mock_ad( string $type = Ad_Codes::POST_TYPE, string $status = 'publish', int $author = 7, bool $can_html = true ): void {
		Functions\when( 'get_post' )->justReturn(
			new \WP_Post(
				array(
					'ID'          => 10,
					'post_type'   => $type,
					'post_status' => $status,
				)
			)
		);
		Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key ) use ( $author ) {
				return Ad_Codes::META_AUTHOR === $key ? (string) $author : '<ins class="ad"></ins>';
			}
		);
		Functions\when( 'user_can' )->alias(
			static fn( $user, $cap ) => 'unfiltered_html' === $cap && $can_html && $author === (int) $user
		);
	}

	public function test_published_code_saved_by_trusted_admin_is_printed(): void {
		$this->mock_ad();
		$this->assertSame( '<ins class="ad"></ins>', Ad_Codes::code( 10 ) );
	}

	public function test_code_is_not_printed_when_saver_lost_unfiltered_html(): void {
		$this->mock_ad( Ad_Codes::POST_TYPE, 'publish', 7, false );
		$this->assertSame( '', Ad_Codes::code( 10 ) );
	}

	public function test_code_without_recorded_saver_is_not_printed(): void {
		$this->mock_ad( Ad_Codes::POST_TYPE, 'publish', 0 );
		$this->assertSame( '', Ad_Codes::code( 10 ) );
	}

	public function test_drafts_and_other_post_types_are_not_printed(): void {
		$this->mock_ad( Ad_Codes::POST_TYPE, 'draft' );
		$this->assertSame( '', Ad_Codes::code( 10 ) );
		$this->mock_ad( 'post' );
		$this->assertSame( '', Ad_Codes::code( 10 ) );
	}

	public function test_invalid_ids(): void {
		$this->assertSame( '', Ad_Codes::code( 0 ) );
		Functions\when( 'get_post' )->justReturn( null );
		$this->assertSame( '', Ad_Codes::code( 123 ) );
	}
}
