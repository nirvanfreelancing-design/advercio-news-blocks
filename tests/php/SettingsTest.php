<?php
/**
 * Settings tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Advercio\NewsBlocks\Settings;
use Brain\Monkey\Functions;
use Brain\Monkey\Filters;

/**
 * @covers \Advercio\NewsBlocks\Settings
 */
final class SettingsTest extends Test_Case {

	public function test_defaults_use_the_vsk_awadh_palette(): void {
		$defaults = Settings::defaults();
		$this->assertSame( 'vsk-awadh', $defaults['colors']['preset'] );
		$this->assertSame( '#142B45', $defaults['colors']['primary'] );
		$this->assertSame( '#ED7015', $defaults['colors']['accent'] );
		$this->assertSame( '#A51D16', $defaults['colors']['highlight'] );
		$this->assertSame( '#FFFFFF', $defaults['colors']['background'] );
		$this->assertSame( '#F7F8FA', $defaults['colors']['surface'] );
	}

	public function test_every_schema_default_survives_its_own_sanitizer(): void {
		foreach ( Settings::schema() as $section => $fields ) {
			foreach ( $fields as $key => $field ) {
				$this->assertSame( $field['default'], Settings::sanitize_field( $field, $field['default'] ), "$section.$key" );
			}
		}
	}

	public function test_validate_fills_missing_values_and_rejects_bad_ones(): void {
		$clean = Settings::validate(
			array(
				'colors'     => array(
					'primary' => 'red; background:url(x)',
					'accent'  => '#abcdef',
				),
				'typography' => array(
					'base_size'    => '500',
					'heading_font' => 'Mukta, "Noto Sans Devanagari"; } body{display:none',
				),
				'layout'     => array(
					'aspect_ratio' => '99/1',
					'columns_mobile' => 'abc',
				),
				'unknown'    => array( 'x' => 1 ),
			)
		);
		$this->assertSame( '#142B45', $clean['colors']['primary'], 'Invalid colour falls back to default.' );
		$this->assertSame( '#ABCDEF', $clean['colors']['accent'], 'Valid colours are normalised to upper case.' );
		$this->assertSame( 24, $clean['typography']['base_size'], 'Integers are clamped to max.' );
		$this->assertSame( 'Mukta, "Noto Sans Devanagari" bodydisplaynone', $clean['typography']['heading_font'] );
		$this->assertSame( '16/9', $clean['layout']['aspect_ratio'] );
		$this->assertSame( 1, $clean['layout']['columns_mobile'] );
		$this->assertArrayNotHasKey( 'unknown', $clean );
		$this->assertTrue( $clean['display']['show_image'] );
	}

	public function test_sanitize_applies_preset_and_treats_unchecked_boxes_as_false(): void {
		$clean = Settings::sanitize(
			array(
				'_form'   => '1',
				'colors'  => array(
					'preset'  => 'neutral',
					'primary' => '#000000',
				),
				'display' => array( 'show_image' => '1' ),
			)
		);
		$this->assertSame( '#1F2937', $clean['colors']['primary'], 'A preset overrides custom colours.' );
		$this->assertTrue( $clean['display']['show_image'] );
		$this->assertFalse( $clean['display']['show_excerpt'], 'Missing checkbox on a form submit means off.' );
		$this->assertArrayNotHasKey( '_form', $clean );
	}

	public function test_custom_preset_keeps_custom_colours(): void {
		$clean = Settings::sanitize(
			array(
				'colors' => array(
					'preset'  => 'custom',
					'primary' => '#000000',
				),
			)
		);
		$this->assertSame( '#000000', $clean['colors']['primary'] );
		$this->assertTrue( $clean['display']['show_excerpt'], 'Without the form marker missing booleans keep defaults.' );
	}

	public function test_sanitize_rejects_non_arrays(): void {
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'nope' ) );
	}

	/**
	 * @dataProvider aspect_provider
	 *
	 * @param mixed  $input    Input.
	 * @param string $expected Expected.
	 */
	public function test_sanitize_aspect( $input, string $expected ): void {
		$this->assertSame( $expected, Settings::sanitize_aspect( $input ) );
	}

	/**
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public function aspect_provider(): array {
		return array(
			'standard'   => array( '4/3', '4/3' ),
			'spaces'     => array( ' 16 / 9 ', '16/9' ),
			'auto'       => array( 'auto', 'auto' ),
			'zero'       => array( '0/9', '16/9' ),
			'too large'  => array( '33/1', '16/9' ),
			'css inject' => array( '1/1;color:red', '16/9' ),
			'not string' => array( array(), '16/9' ),
		);
	}

	public function test_css_variables_from_stored_option(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				'colors'     => array(
					'preset'  => 'custom',
					'primary' => '#111111',
				),
				'typography' => array( 'body_font' => 'Mukta' ),
				'layout'     => array( 'content_width' => 1200 ),
			)
		);
		$css = Settings::css_variables();
		$this->assertStringStartsWith( ':root{', $css );
		$this->assertStringContainsString( '--anb-color-primary:#111111;', $css );
		$this->assertStringContainsString( '--anb-font-body:Mukta;', $css );
		$this->assertStringContainsString( '--anb-font-heading:inherit;', $css );
		$this->assertStringContainsString( '--anb-line-height:1.60;', $css );
		$this->assertStringContainsString( '--anb-content-width:1200px;', $css );
		$this->assertStringContainsString( '--anb-aspect:16/9;', $css );
	}

	public function test_css_variables_filter_cannot_inject_css(): void {
		Functions\when( 'get_option' )->justReturn( array() );
		Filters\expectApplied( 'advercio_news_blocks_css_variables' )->once()->andReturnUsing(
			static function ( array $vars ) {
				$vars['--anb-extra']        = '4px';
				$vars['--anb-bad']          = 'red;}body{display:none';
				$vars['color']              = 'red';
				$vars['--anb-script']       = '</style><script>';
				return $vars;
			}
		);
		$css = Settings::css_variables();
		$this->assertStringContainsString( '--anb-extra:4px;', $css );
		$this->assertStringNotContainsString( 'display:none', $css );
		$this->assertStringNotContainsString( 'color:red', $css );
		$this->assertStringNotContainsString( '<', $css );
		$this->assertSame( 1, substr_count( $css, '}' ) );
	}

	public function test_display_defaults_shape(): void {
		Functions\when( 'get_option' )->justReturn( array( 'display' => array( 'excerpt_length' => 30 ) ) );
		$d = Settings::display_defaults();
		$this->assertSame( 30, $d['excerptLength'] );
		$this->assertFalse( $d['showAuthor'] );
		$this->assertTrue( $d['showImage'] );
	}
}
