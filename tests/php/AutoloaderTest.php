<?php
/**
 * Autoloader tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Autoloader;
use Advercio\NewsBlocks\Block_Registration;

/**
 * @covers \Advercio\NewsBlocks\Autoloader
 */
final class AutoloaderTest extends Test_Case {

	public function test_maps_classes_to_files(): void {
		$root = dirname( __DIR__, 2 ) . '/includes/';
		$this->assertSame( $root . 'class-core-integration.php', Autoloader::file_for( 'Advercio\NewsBlocks\Core_Integration' ) );
		$this->assertSame( $root . 'blocks/class-latest-news.php', Autoloader::file_for( 'Advercio\NewsBlocks\Blocks\Latest_News' ) );
	}

	public function test_ignores_foreign_and_malformed_names(): void {
		$this->assertSame( '', Autoloader::file_for( 'Other\Plugin\Thing' ) );
		$this->assertSame( '', Autoloader::file_for( 'Advercio\NewsBlocks\..\Evil' ) );
		$this->assertSame( '', Autoloader::file_for( 'Advercio\NewsBlocks\Blocks\\' ) );
	}

	public function test_every_registered_block_has_a_class_and_block_json(): void {
		$root = dirname( __DIR__, 2 );
		$this->assertCount( 12, Block_Registration::blocks() );
		foreach ( Block_Registration::blocks() as $slug => $class ) {
			$this->assertTrue( class_exists( $class ), $class );
			$this->assertSame( $slug, $class::slug() );
			$json = json_decode( (string) file_get_contents( "$root/src/blocks/$slug/block.json" ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$this->assertIsArray( $json, $slug );
			$this->assertSame( "advercio-news-blocks/$slug", $json['name'] );
			$this->assertSame( 3, $json['apiVersion'] );
			$this->assertSame( 'advercio-news-blocks', $json['textdomain'] );
		}
	}
}
