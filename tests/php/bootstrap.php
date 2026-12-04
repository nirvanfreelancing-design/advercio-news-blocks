<?php
/**
 * PHPUnit bootstrap: unit tests run without WordPress. WordPress functions are
 * mocked per test with Brain Monkey; the few WordPress classes the code under
 * test type-hints are replaced by minimal stand-ins.
 *
 * These are unit tests. They do not prove that the plugin works inside
 * WordPress; see docs/TESTING.md for the integration test procedure.
 *
 * @package Advercio\NewsBlocks
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

define( 'ABSPATH', __DIR__ . '/' );
define( 'ADVERCIO_NEWS_BLOCKS_VERSION', '1.0.0' );
define( 'ADVERCIO_NEWS_BLOCKS_FILE', dirname( __DIR__, 2 ) . '/advercio-news-blocks.php' );
define( 'ADVERCIO_NEWS_BLOCKS_PATH', dirname( __DIR__, 2 ) . '/' );
define( 'ADVERCIO_NEWS_BLOCKS_URL', 'https://example.org/wp-content/plugins/advercio-news-blocks/' );
define( 'ADVERCIO_NEWS_BLOCKS_BASENAME', 'advercio-news-blocks/advercio-news-blocks.php' );
define( 'MINUTE_IN_SECONDS', 60 );

require_once __DIR__ . '/stubs/wp-classes.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/class-test-case.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-autoloader.php';
\Advercio\NewsBlocks\Autoloader::register();
