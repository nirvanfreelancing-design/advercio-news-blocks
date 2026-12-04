<?php
/**
 * Base test case with Brain Monkey set-up and common WordPress function stubs.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Yoast\PHPUnitPolyfills\TestCases\TestCase as PolyfillTestCase;

/**
 * Base class.
 */
abstract class Test_Case extends PolyfillTestCase {

	/**
	 * Set up Brain Monkey and harmless defaults for escaping/sanitizing helpers.
	 */
	protected function set_up(): void {
		parent::set_up();
		Monkey\setUp();
		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();
		Functions\stubs(
			array(
				'wp_unslash'          => static fn( $value ) => $value,
				'sanitize_text_field' => static fn( $value ) => trim( strip_tags( (string) $value ) ),
				'sanitize_hex_color'  => static function ( $color ) {
					return preg_match( '|^#([A-Fa-f0-9]{3}){1,2}$|', (string) $color ) ? $color : null;
				},
				'esc_url_raw'         => static function ( $url, $protocols = null ) {
					$scheme = strtolower( (string) wp_parse_url_scheme( $url ) );
					if ( '' !== $scheme && is_array( $protocols ) && ! in_array( $scheme, $protocols, true ) ) {
						return '';
					}
					if ( '' !== $scheme && ! in_array( $scheme, array( 'http', 'https', 'mailto' ), true ) ) {
						return '';
					}
					return $url;
				},
				'wp_parse_url'        => static fn( $url, $component = -1 ) => parse_url( $url, $component ), // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
				'home_url'            => 'https://news.example.org',
			)
		);
		\Advercio\NewsBlocks\Settings::flush_cache();
		\Advercio\NewsBlocks\Query::reset_displayed();
	}

	/**
	 * Tear down Brain Monkey.
	 */
	protected function tear_down(): void {
		Monkey\tearDown();
		parent::tear_down();
	}
}

/**
 * Scheme of a URL (test helper for the esc_url_raw stub).
 *
 * @param string $url URL.
 * @return string
 */
function wp_parse_url_scheme( $url ): string {
	return (string) parse_url( (string) $url, PHP_URL_SCHEME ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
}
