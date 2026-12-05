<?php
/**
 * Plugin Name:       Advercio News Blocks
 * Plugin URI:        https://github.com/nirvanfreelancing-design/advercio-news-blocks
 * Description:       Gutenberg news blocks for WordPress news portals: breaking news ticker, featured slider, latest, category, trending, grid, list, video, gallery, special coverage, advertisements and section headings.
 * Version:           1.0.1
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            Advercio
 * Author URI:        https://github.com/nirvanfreelancing-design
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advercio-news-blocks
 * Domain Path:       /languages
 * Update URI:        https://github.com/nirvanfreelancing-design/advercio-news-blocks
 *
 * @package Advercio\NewsBlocks
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NEWS_BLOCKS_VERSION', '1.0.1' );
define( 'ADVERCIO_NEWS_BLOCKS_FILE', __FILE__ );
define( 'ADVERCIO_NEWS_BLOCKS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ADVERCIO_NEWS_BLOCKS_URL', plugin_dir_url( __FILE__ ) );
define( 'ADVERCIO_NEWS_BLOCKS_BASENAME', plugin_basename( __FILE__ ) );
define( 'ADVERCIO_NEWS_BLOCKS_MIN_PHP', '8.2' );
define( 'ADVERCIO_NEWS_BLOCKS_MIN_WP', '6.6' );

// This file must stay parseable by old PHP versions so the notice below can be shown.
if ( version_compare( PHP_VERSION, ADVERCIO_NEWS_BLOCKS_MIN_PHP, '<' ) || version_compare( get_bloginfo( 'version' ), ADVERCIO_NEWS_BLOCKS_MIN_WP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			printf(
				/* translators: 1: required PHP version, 2: required WordPress version. */
				esc_html__( 'Advercio News Blocks requires PHP %1$s and WordPress %2$s or newer. The plugin is not running.', 'advercio-news-blocks' ),
				esc_html( ADVERCIO_NEWS_BLOCKS_MIN_PHP ),
				esc_html( ADVERCIO_NEWS_BLOCKS_MIN_WP )
			);
			echo '</p></div>';
		}
	);
	return;
}

// Production dependencies (Plugin Update Checker). Optional: the plugin runs without them.
if ( is_readable( ADVERCIO_NEWS_BLOCKS_PATH . 'vendor/autoload.php' ) ) {
	require_once ADVERCIO_NEWS_BLOCKS_PATH . 'vendor/autoload.php';
}

require_once ADVERCIO_NEWS_BLOCKS_PATH . 'includes/class-autoloader.php';
\Advercio\NewsBlocks\Autoloader::register();

register_activation_hook( __FILE__, array( '\Advercio\NewsBlocks\Plugin', 'activate' ) );

// Priority 20: after Advercio News Core (default priority) has booted, so integration checks are reliable.
add_action(
	'plugins_loaded',
	static function () {
		\Advercio\NewsBlocks\Plugin::instance();
	},
	20
);
