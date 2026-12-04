<?php
/**
 * Signatures of the Advercio News Core public API used by this plugin, for
 * static analysis only. Copied from advercio-news-core 1.0.0
 * (includes/functions.php, includes/class-featured-news.php). Never loaded at runtime.
 *
 * @package Advercio\NewsBlocks
 */

/**
 * Article meta value.
 *
 * @param string           $key  Key without the "_advercio_" prefix.
 * @param int|WP_Post|null $post Post.
 * @return string|int Empty string when unknown or not set.
 */
function advercio_news_core_get_meta( $key, $post = null ) {
	return '';
}

/**
 * Stored view count.
 *
 * @param int|WP_Post|null $post Post.
 * @return int
 */
function advercio_news_core_get_views( $post = null ) {
	return 0;
}

/**
 * Editorial label term.
 *
 * @param int|WP_Post|null $post Post.
 * @return WP_Term|null
 */
function advercio_news_core_get_label( $post = null ) {
	return null;
}
