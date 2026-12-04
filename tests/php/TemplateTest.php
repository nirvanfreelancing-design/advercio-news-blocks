<?php
/**
 * Template helper tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Template;
use Brain\Monkey\Functions;

/**
 * @covers \Advercio\NewsBlocks\Template
 */
final class TemplateTest extends Test_Case {

	public function test_style_vars_keeps_only_safe_custom_properties(): void {
		$style = Template::style_vars(
			array(
				'--anb-accent' => '#ED7015',
				'--anb-cols'   => 3,
				'--anb-empty'  => '',
				'--anb-null'   => null,
				'color'        => 'red',
				'--anb-evil'   => 'red;background:url(x)',
				'--anb-quote'  => '"x"',
				'--ANB-upper'  => '1',
			)
		);
		$this->assertSame( '--anb-accent:#ED7015;--anb-cols:3;', $style );
	}

	/**
	 * @dataProvider url_provider
	 *
	 * @param mixed  $input    Input.
	 * @param string $expected Expected.
	 */
	public function test_url( $input, string $expected ): void {
		$this->assertSame( $expected, Template::url( $input ) );
	}

	/**
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public function url_provider(): array {
		return array(
			'https'           => array( ' https://vskawadh.com/news/ ', 'https://vskawadh.com/news/' ),
			'relative'        => array( '/category/desh/', '/category/desh/' ),
			'anchor'          => array( '#top', '#top' ),
			'javascript'      => array( 'javascript:alert(1)', '' ),
			'data'            => array( 'data:text/html,x', '' ),
			'empty'           => array( '   ', '' ),
			'not a string'    => array( 42, '' ),
		);
	}

	public function test_is_external(): void {
		$this->assertTrue( Template::is_external( 'https://www.youtube.com/watch?v=x' ) );
		$this->assertFalse( Template::is_external( 'https://NEWS.example.org/a' ) );
		$this->assertFalse( Template::is_external( '/relative' ) );
	}

	public function test_choice_and_color(): void {
		$this->assertSame( 'list', Template::choice( 'list', array( 'grid', 'list' ), 'grid' ) );
		$this->assertSame( 'grid', Template::choice( 'table', array( 'grid', 'list' ), 'grid' ) );
		$this->assertSame( 'grid', Template::choice( array( 'list' ), array( 'grid', 'list' ), 'grid' ) );
		$this->assertSame( '#fff', Template::color( ' #fff ' ) );
		$this->assertSame( '', Template::color( 'red' ) );
		$this->assertSame( '', Template::color( null ) );
	}

	public function test_display_uses_global_defaults_unless_overridden(): void {
		Functions\when( 'get_option' )->justReturn( array() );
		$global = Template::display( array() );
		$this->assertTrue( $global['showExcerpt'] );

		$own = Template::display(
			array(
				'useGlobalDisplay' => false,
				'showExcerpt'      => false,
				'excerptLength'    => 500,
			)
		);
		$this->assertFalse( $own['showExcerpt'] );
		$this->assertTrue( $own['showImage'], 'Unset toggles fall back to the global default.' );
		$this->assertSame( 80, $own['excerptLength'], 'Excerpt length is clamped.' );
	}

	public function test_aspect(): void {
		Functions\when( 'get_option' )->justReturn( array( 'layout' => array( 'aspect_ratio' => '4/3' ) ) );
		$this->assertSame( '1/1', Template::aspect( '1/1' ) );
		$this->assertSame( '4/3', Template::aspect( 'default' ) );
		$this->assertSame( '4/3', Template::aspect( 'expression(alert(1))' ) );
	}
}
