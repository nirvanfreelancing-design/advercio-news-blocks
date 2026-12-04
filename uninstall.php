<?php
/**
 * Uninstall: removes data only when "Delete plugin settings and ad codes when
 * the plugin is deleted" is enabled. Posts and media are never touched.
 *
 * @package Advercio\NewsBlocks
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this plugin's data from the current site.
 *
 * @return void
 */
function advercio_news_blocks_uninstall_site() {
	$settings = get_option( 'advercio_news_blocks_settings', array() );
	if ( empty( $settings['advanced']['delete_on_uninstall'] ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'advercio_ad_code',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}
	delete_option( 'advercio_news_blocks_settings' );
	delete_option( 'advercio_news_blocks_version' );
	delete_transient( 'advercio_news_blocks_breaking' );
	// Trending rankings are cached per period/count/category under one prefix.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_advercio_news_blocks_trending_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_advercio_news_blocks_trending_' ) . '%'
		)
	);
	delete_metadata( 'user', 0, 'advercio_news_blocks_core_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	$advercio_news_blocks_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $advercio_news_blocks_sites as $advercio_news_blocks_site ) {
		switch_to_blog( (int) $advercio_news_blocks_site );
		advercio_news_blocks_uninstall_site();
		restore_current_blog();
	}
} else {
	advercio_news_blocks_uninstall_site();
}
