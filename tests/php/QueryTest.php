<?php
/**
 * Query builder tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Query;
use Brain\Monkey\Functions;

/**
 * @covers \Advercio\NewsBlocks\Query
 */
final class QueryTest extends Test_Case {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'is_singular' )->justReturn( false );
	}

	public function test_only_published_public_posts_are_queried(): void {
		$args = Query::args( array() );
		$this->assertSame( 'publish', $args['post_status'] );
		$this->assertSame( 'post', $args['post_type'] );
		$this->assertFalse( $args['has_password'] );
		$this->assertTrue( $args['no_found_rows'] );
		$this->assertTrue( $args['ignore_sticky_posts'] );
	}

	public function test_counts_are_bounded(): void {
		$this->assertSame( Query::MAX_POSTS, Query::args( array( 'postsToShow' => 10000 ) )['posts_per_page'] );
		$this->assertSame( 1, Query::args( array( 'postsToShow' => -5 ) )['posts_per_page'] );
		$this->assertSame( 6, Query::args( array( 'postsToShow' => 'abc' ) )['posts_per_page'] );
	}

	public function test_paging_is_computed_into_the_offset(): void {
		$args = Query::args(
			array(
				'postsToShow' => 5,
				'offset'      => 2,
			),
			3,
			true
		);
		$this->assertSame( 12, $args['offset'] );
		$this->assertFalse( $args['no_found_rows'] );
	}

	public function test_taxonomy_and_order_whitelists(): void {
		$args = Query::args(
			array(
				'categories' => array( 3, '7', array( 'id' => 9 ), 'x', -1, 3 ),
				'tags'       => array( 4 ),
				'orderBy'    => 'meta_value; DROP TABLE',
				'order'      => 'asc',
			)
		);
		$this->assertSame( array( 3, 7, 9 ), $args['category__in'] );
		$this->assertSame( array( 4 ), $args['tag__in'] );
		$this->assertSame( 'date', $args['orderby'] );
		$this->assertSame( 'ASC', $args['order'] );
	}

	public function test_manual_selection_keeps_editor_order(): void {
		$args = Query::args(
			array(
				'source'        => 'manual',
				'selectedPosts' => array( 30, 10, 20 ),
				'postsToShow'   => 2,
			)
		);
		$this->assertSame( array( 30, 10, 20 ), $args['post__in'] );
		$this->assertSame( 'post__in', $args['orderby'] );
		$this->assertSame( 2, $args['posts_per_page'] );
		$this->assertSame( 'publish', $args['post_status'] );
	}

	public function test_manual_selection_without_posts_returns_nothing(): void {
		$args = Query::args( array( 'source' => 'manual' ) );
		$this->assertSame( array( 0 ), $args['post__in'] );
	}

	public function test_exclusions(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'get_queried_object_id' )->justReturn( 42 );
		Query::mark_displayed( array( new \WP_Post( array( 'ID' => 5 ) ), new \WP_Post( array( 'ID' => 6 ) ) ) );

		$args = Query::args(
			array(
				'excludeCurrent'   => true,
				'excludeDisplayed' => true,
				'excludeIds'       => array( 42, 99, 100, 101, 102, 103, 104 ),
			)
		);
		$this->assertSame( array( 42, 5, 6, 99, 100, 101, 102 ), $args['post__not_in'] );
	}

	public function test_no_exclusions_by_default(): void {
		Query::mark_displayed( array( new \WP_Post( array( 'ID' => 5 ) ) ) );
		$this->assertArrayNotHasKey( 'post__not_in', Query::args( array() ) );
	}

	public function test_ids_and_clamp(): void {
		$this->assertSame( array(), Query::ids( 'not-an-array' ) );
		$this->assertSame( array( 1, 2 ), Query::ids( array( 1, 2, 3 ), 2 ) );
		$this->assertSame( 10, Query::clamp( 99, 1, 10, 5 ) );
		$this->assertSame( 5, Query::clamp( null, 1, 10, 5 ) );
	}
}
