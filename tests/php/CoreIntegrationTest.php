<?php
/**
 * Advercio News Core integration tests (adapter behaviour; the core itself is not loaded).
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Core_Integration;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

/**
 * @covers \Advercio\NewsBlocks\Core_Integration
 */
final class CoreIntegrationTest extends Test_Case {

	public function test_inactive_without_the_core_plugin(): void {
		Functions\when( 'taxonomy_exists' )->justReturn( false );
		$this->assertFalse( Core_Integration::is_active() );
		$this->assertSame( '', Core_Integration::version() );
		$this->assertSame(
			array(
				'active'   => false,
				'breaking' => false,
				'trending' => false,
				'featured' => false,
				'labels'   => false,
				'views'    => false,
				'meta'     => false,
			),
			Core_Integration::features()
		);
	}

	public function test_every_core_feature_returns_null_when_inactive(): void {
		$post = new \WP_Post( array( 'ID' => 1 ) );
		$this->assertNull( Core_Integration::breaking_items( 5 ) );
		$this->assertNull( Core_Integration::featured_posts( 5 ) );
		$this->assertNull( Core_Integration::trending( 'week', 5 ) );
		$this->assertNull( Core_Integration::label( $post ) );
		$this->assertNull( Core_Integration::views( $post ) );
		$this->assertSame( '', Core_Integration::meta( $post, 'reporter' ) );
	}

	public function test_breaking_items_are_served_from_cache_and_limited(): void {
		Filters\expectApplied( 'advercio_news_blocks_core_active' )->andReturn( true );
		$cached = array(
			array(
				'id'       => 1,
				'headline' => 'One',
				'url'      => '',
			),
			array(
				'id'       => 2,
				'headline' => 'Two',
				'url'      => '',
			),
			array(
				'id'       => 3,
				'headline' => 'Three',
				'url'      => '',
			),
		);
		Functions\expect( 'get_transient' )->once()->with( Core_Integration::BREAKING_CACHE )->andReturn( $cached );
		Functions\expect( 'rest_do_request' )->never();
		$this->assertSame( array_slice( $cached, 0, 2 ), Core_Integration::breaking_items( 2 ) );
	}

	public function test_trending_uses_cached_ranking_and_keeps_core_order(): void {
		Filters\expectApplied( 'advercio_news_blocks_core_active' )->andReturn( true );
		Functions\when( 'get_transient' )->justReturn(
			array(
				array(
					'id'    => 20,
					'views' => 900,
				),
				array(
					'id'    => 10,
					'views' => 500,
				),
			)
		);
		Functions\expect( 'get_posts' )->once()->andReturnUsing(
			function ( array $args ) {
				$this->assertSame( array( 20, 10 ), $args['post__in'] );
				$this->assertSame( 'post__in', $args['orderby'] );
				$this->assertSame( 'publish', $args['post_status'] );
				return array( new \WP_Post( array( 'ID' => 20 ) ), new \WP_Post( array( 'ID' => 10 ) ) );
			}
		);
		$rows = Core_Integration::trending( 'invalid-period', 99 );
		$this->assertIsArray( $rows );
		$this->assertSame( 900, $rows[0]['views'] );
		$this->assertSame( 10, $rows[1]['post']->ID );
	}
}
