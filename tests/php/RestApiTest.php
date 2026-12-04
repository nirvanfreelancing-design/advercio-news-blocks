<?php
/**
 * Load-more endpoint input handling tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Rest_Api;

/**
 * @covers \Advercio\NewsBlocks\Rest_Api
 * @covers \Advercio\NewsBlocks\Blocks\Latest_News::normalize
 */
final class RestApiTest extends Test_Case {

	public function test_only_whitelisted_attributes_pass(): void {
		$a = Rest_Api::parse_query(
			(string) wp_json_encode_for_test(
				array(
					'postsToShow'   => 4,
					'source'        => 'manual',
					'selectedPosts' => array( 1, 2 ),
					'post_status'   => 'draft',
					'headingHtml'   => '<script>x</script>',
				)
			)
		);
		$this->assertSame( 4, $a['postsToShow'] );
		$this->assertArrayNotHasKey( 'source', $a );
		$this->assertArrayNotHasKey( 'selectedPosts', $a );
		$this->assertArrayNotHasKey( 'post_status', $a );
		$this->assertArrayNotHasKey( 'headingHtml', $a );
	}

	public function test_page_dependent_flags_are_forced_off(): void {
		$a = Rest_Api::parse_query( '{"excludeCurrent":true,"excludeDisplayed":true}' );
		$this->assertFalse( $a['excludeCurrent'] );
		$this->assertFalse( $a['excludeDisplayed'] );
	}

	public function test_values_are_normalised(): void {
		$a = Rest_Api::parse_query( '{"postsToShow":9999,"layout":["x"],"orderBy":"rand","showImage":"yes","categories":["5","bad"]}', 8 );
		$this->assertLessThanOrEqual( 50, $a['postsToShow'] );
		$this->assertSame( 'grid', $a['layout'] );
		$this->assertSame( 'date', $a['orderBy'], 'Random order cannot be paged.' );
		$this->assertTrue( $a['showImage'] );
		$this->assertSame( array( 8 ), $a['categories'], 'The filter tab overrides categories.' );
	}

	public function test_invalid_json_gives_defaults(): void {
		$a = Rest_Api::parse_query( 'not json' );
		$this->assertSame( 6, $a['postsToShow'] );
		$this->assertSame( array(), $a['categories'] );
	}
}

/**
 * JSON encode helper (wp_json_encode is not loaded in unit tests).
 *
 * @param mixed $data Data.
 * @return string|false
 */
function wp_json_encode_for_test( $data ) {
	return json_encode( $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
}
