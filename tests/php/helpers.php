<?php
/**
 * Helper functions for unit tests.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks\Tests;

/**
 * Scheme of a URL (test helper for the esc_url_raw stub).
 *
 * @param string $url URL.
 * @return string
 */
function wp_parse_url_scheme( $url ): string {
	return (string) parse_url( (string) $url, PHP_URL_SCHEME ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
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
