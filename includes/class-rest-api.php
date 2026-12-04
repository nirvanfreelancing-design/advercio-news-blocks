<?php
/**
 * Public read-only REST endpoint for "load more" and category filter tabs.
 *
 * GET /wp-json/advercio-news-blocks/v1/latest?page=2&query={...}&category=0
 *
 * Only published, non-password posts are returned. Every query attribute is
 * whitelisted and clamped again here, so the endpoint cannot be used to read
 * private data or run expensive queries.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

use Advercio\NewsBlocks\Blocks\Latest_News;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes.
 */
final class Rest_Api {

	/**
	 * Namespace.
	 */
	const NAMESPACE_V1 = 'advercio-news-blocks/v1';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/latest',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'latest' ),
				// Public by design: returns only content anyone can already read on the website.
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 1,
					),
					'category' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
					'query'    => array(
						'type'      => 'string',
						'default'   => '{}',
						'maxLength' => 2000,
					),
				),
			)
		);
	}

	/**
	 * Parse and whitelist the attributes sent by the browser.
	 *
	 * @param string $json     JSON object.
	 * @param int    $category Optional category override (filter tab).
	 * @return array<string, mixed>
	 */
	public static function parse_query( string $json, int $category = 0 ): array {
		$raw = json_decode( $json, true );
		$raw = is_array( $raw ) ? $raw : array();
		$a   = array_intersect_key( $raw, array_flip( Latest_News::public_attribute_keys() ) );
		foreach ( array( 'useGlobalDisplay', 'showImage', 'showExcerpt', 'showDate', 'showAuthor', 'showCategory', 'showLabel' ) as $key ) {
			if ( isset( $a[ $key ] ) ) {
				$a[ $key ] = (bool) $a[ $key ];
			}
		}
		foreach ( array( 'orderBy', 'order', 'layout', 'imageSize', 'headlineSize' ) as $key ) {
			if ( isset( $a[ $key ] ) && ! is_string( $a[ $key ] ) ) {
				unset( $a[ $key ] );
			}
		}
		if ( isset( $a['orderBy'] ) && 'rand' === $a['orderBy'] ) {
			$a['orderBy'] = 'date';
			// Random order cannot be paged consistently.
		}
		if ( $category > 0 ) {
			$a['categories'] = array( $category );
		}
		$a['excludeCurrent']   = false;
		$a['excludeDisplayed'] = false;
		return Latest_News::normalize( $a );
	}

	/**
	 * GET /latest.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function latest( $request ) {
		$attributes = self::parse_query( (string) $request['query'], (int) $request['category'] );
		$page       = (int) $request['page'];
		$result     = Latest_News::render_items( $attributes, $page );
		$response   = new \WP_REST_Response(
			array(
				'html'  => $result['html'],
				'page'  => $page,
				'pages' => $result['pages'],
			)
		);
		$response->header( 'Cache-Control', 'public, max-age=300' );
		return $response;
	}
}
