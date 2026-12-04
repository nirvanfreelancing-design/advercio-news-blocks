<?php
/**
 * Section Heading icon set tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Blocks\Section_Heading;

/**
 * @covers \Advercio\NewsBlocks\Blocks\Section_Heading::icons
 */
final class SectionHeadingTest extends Test_Case {

	public function test_php_and_editor_icon_sets_match(): void {
		$js = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/blocks/section-heading/icons.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		preg_match_all( "/^\t([a-z-]+):\s*'([^']+)'/m", $js, $m, PREG_SET_ORDER );
		$from_js = array();
		foreach ( $m as $match ) {
			$from_js[ $match[1] ] = $match[2];
		}
		$this->assertNotEmpty( $from_js );
		$this->assertSame( Section_Heading::icons(), $from_js );
	}

	public function test_icon_paths_are_plain_path_data(): void {
		foreach ( Section_Heading::icons() as $name => $path ) {
			$this->assertMatchesRegularExpression( '/^[MmLlHhVvCcSsQqTtAaZz0-9 .,-]+$/', $path, $name );
		}
	}
}
