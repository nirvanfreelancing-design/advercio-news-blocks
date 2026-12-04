<?php
/**
 * Post queries for the news blocks.
 *
 * Converts (already type-checked) block attributes into bounded, efficient
 * WP_Query arguments. Only published posts are ever returned.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Query builder.
 */
final class Query {

	/**
	 * Hard upper bound for posts per block.
	 */
	const MAX_POSTS = 50;

	/**
	 * Allowed orderby values.
	 */
	const ORDER_BY = array( 'date', 'modified', 'title', 'comment_count', 'rand' );

	/**
	 * Post ids already shown by blocks on this page (for "skip posts shown above").
	 *
	 * @var int[]
	 */
	private static array $displayed = array();

	/**
	 * Clean a list of ids.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Max entries.
	 * @return int[]
	 */
	public static function ids( $value, int $max = 100 ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$ids = array();
		foreach ( $value as $id ) {
			if ( is_array( $id ) && isset( $id['id'] ) ) {
				$id = $id['id'];
			}
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$ids[] = (int) $id;
			}
		}
		return array_slice( array_values( array_unique( $ids ) ), 0, $max );
	}

	/**
	 * Clamp an integer.
	 *
	 * @param mixed $value   Raw value.
	 * @param int   $min     Min.
	 * @param int   $max     Max.
	 * @param int   $fallback Value used when $value is not numeric.
	 * @return int
	 */
	public static function clamp( $value, int $min, int $max, int $fallback ): int {
		$value = is_numeric( $value ) ? (int) $value : $fallback;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * Build WP_Query arguments.
	 *
	 * Recognised attributes: postsToShow, offset, categories, tags, orderBy, order,
	 * selectedPosts (+ source "manual"), excludeCurrent, excludeDisplayed, excludeIds.
	 *
	 * @param array<string, mixed> $a       Attributes.
	 * @param int                  $page    Page number (1-based).
	 * @param bool                 $paged   Whether total counts are needed (pagination).
	 * @param array<string, mixed> $extra   Extra WP_Query args merged last (internal use only).
	 * @return array<string, mixed>
	 */
	public static function args( array $a, int $page = 1, bool $paged = false, array $extra = array() ): array {
		$per_page = self::clamp( $a['postsToShow'] ?? 6, 1, self::MAX_POSTS, 6 );
		$offset   = self::clamp( $a['offset'] ?? 0, 0, 100, 0 );
		$page     = max( 1, min( 1000, $page ) );

		$args = array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => $per_page,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => ! $paged,
			'has_password'           => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'suppress_filters'       => false,
		);

		$manual = ( $a['source'] ?? '' ) === 'manual';
		if ( $manual ) {
			$ids = self::ids( $a['selectedPosts'] ?? array(), self::MAX_POSTS );
			if ( empty( $ids ) ) {
				$ids = array( 0 );
				// Nothing selected: return nothing.
			}
			$args['post__in']       = $ids;
			$args['orderby']        = 'post__in';
			$args['posts_per_page'] = min( $per_page, count( $ids ) );
			return array_merge( $args, $extra );
		}

		$categories = self::ids( $a['categories'] ?? array(), 50 );
		if ( $categories ) {
			$args['category__in'] = $categories;
		}
		$tags = self::ids( $a['tags'] ?? array(), 50 );
		if ( $tags ) {
			$args['tag__in'] = $tags;
		}

		$order_by        = isset( $a['orderBy'] ) && in_array( $a['orderBy'], self::ORDER_BY, true ) ? $a['orderBy'] : 'date';
		$args['orderby'] = $order_by;
		$args['order']   = isset( $a['order'] ) && 'asc' === strtolower( (string) $a['order'] ) ? 'ASC' : 'DESC';

		// Offset and paging: WordPress ignores "paged" when "offset" is set, so compute the offset ourselves.
		$args['offset'] = $offset + ( $page - 1 ) * $per_page;

		$exclude = array();
		if ( ! empty( $a['excludeCurrent'] ) && is_singular() ) {
			$exclude[] = (int) get_queried_object_id();
		}
		if ( ! empty( $a['excludeDisplayed'] ) ) {
			$exclude = array_merge( $exclude, self::$displayed );
		}
		// Explicit exclusions (used by "load more" requests to keep excluding the article being viewed).
		$exclude = array_merge( $exclude, self::ids( $a['excludeIds'] ?? array(), 5 ) );
		$exclude = array_values( array_filter( array_unique( $exclude ) ) );
		if ( $exclude ) {
			$args['post__not_in'] = $exclude;
		}

		return array_merge( $args, $extra );
	}

	/**
	 * Run a query.
	 *
	 * @param array<string, mixed> $a     Attributes.
	 * @param int                  $page  Page.
	 * @param bool                 $paged Need totals.
	 * @param array<string, mixed> $extra Extra args.
	 * @return array{posts: \WP_Post[], pages: int}
	 */
	public static function run( array $a, int $page = 1, bool $paged = false, array $extra = array() ): array {
		$args  = self::args( $a, $page, $paged, $extra );
		$query = new \WP_Query( $args );
		$posts = array_values( array_filter( $query->posts, static fn( $p ) => $p instanceof \WP_Post ) );
		$pages = 1;
		if ( $paged ) {
			$offset = self::clamp( $a['offset'] ?? 0, 0, 100, 0 );
			$total  = max( 0, (int) $query->found_posts - $offset );
			$pages  = (int) max( 1, ceil( $total / max( 1, (int) $args['posts_per_page'] ) ) );
		}
		self::prime( $posts );
		return array(
			'posts' => $posts,
			'pages' => $pages,
		);
	}

	/**
	 * Prime caches for thumbnails of a list of posts (one query instead of N).
	 *
	 * @param \WP_Post[] $posts Posts.
	 * @return void
	 */
	public static function prime( array $posts ): void {
		if ( $posts && function_exists( 'update_post_thumbnail_cache' ) ) {
			$query        = new \WP_Query();
			$query->posts = $posts;
			update_post_thumbnail_cache( $query );
		}
	}

	/**
	 * Remember posts shown on this page.
	 *
	 * @param \WP_Post[] $posts Posts.
	 * @return void
	 */
	public static function mark_displayed( array $posts ): void {
		foreach ( $posts as $post ) {
			self::$displayed[] = (int) $post->ID;
		}
	}

	/**
	 * Ids shown so far.
	 *
	 * @return int[]
	 */
	public static function displayed(): array {
		return self::$displayed;
	}

	/**
	 * Reset the displayed list (tests).
	 *
	 * @return void
	 */
	public static function reset_displayed(): void {
		self::$displayed = array();
	}
}
