<?php
/**
 * WordPress integration tests: run inside a real (throwaway) WordPress install
 * prepared with setup.php.
 *
 * Usage: php tests/integration/run.php /path/to/wordpress --core=0|1
 *
 * Each check prints PASS or FAIL; the exit code is the number of failures.
 *
 * @package Advercio\NewsBlocks
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.DevelopmentFunctions, WordPress.Security.EscapeOutput, WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.GlobalVariablesOverride

if ( PHP_SAPI !== 'cli' || empty( $argv[1] ) ) {
	exit( "Usage: php run.php /path/to/wordpress --core=0|1\n" );
}
$expect_core = in_array( '--core=1', $argv, true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8890';
require rtrim( $argv[1], '/' ) . '/wp-load.php';

if ( 'Advercio Blocks Test' !== get_option( 'blogname' ) ) {
	exit( "Refusing to run: this is not the throwaway test site.\n" );
}

$failures = 0;
$passes   = 0;

/**
 * Record a check.
 *
 * @param bool   $ok    Result.
 * @param string $label Description.
 * @param string $info  Extra info on failure.
 */
function check( bool $ok, string $label, string $info = '' ): void {
	global $failures, $passes;
	if ( $ok ) {
		++$passes;
		echo "PASS  $label\n";
	} else {
		++$failures;
		echo "FAIL  $label" . ( '' !== $info ? "\n      $info" : '' ) . "\n";
	}
}

/**
 * Render a block from attributes, as the front end does.
 *
 * @param string               $slug  Block slug.
 * @param array<string, mixed> $attrs Attributes.
 * @return string
 */
function render( string $slug, array $attrs = array() ): string {
	$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE ) : '';
	return do_blocks( "<!-- wp:advercio-news-blocks/$slug$json /-->" );
}

/**
 * Plain text of HTML.
 *
 * @param string $html HTML.
 * @return string
 */
function text( string $html ): string {
	return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Whether HTML parses without libxml errors (well-formed enough for browsers).
 *
 * @param string $html HTML.
 * @return string Empty when fine, else the first error.
 */
function html_errors( string $html ): string {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR );
	$errors = array_filter(
		libxml_get_errors(),
		// Unknown HTML5 tags (section, figure, svg, dialog, template…) are fine.
		static fn( $e ) => ! str_contains( $e->message, 'invalid in Entity' ) && ! str_contains( $e->message, 'Tag ' )
	);
	libxml_clear_errors();
	if ( preg_match( '/<\s|<\/\s*>|<>/', $html, $m ) ) {
		return 'Broken tag near: ' . $m[0];
	}
	return $errors ? trim( reset( $errors )->message ) : '';
}

$ids     = array_map( 'intval', (array) get_option( 'anb_test_ids' ) );
$cats    = (array) get_option( 'anb_test_cats' );
$gallery = array_map( 'intval', (array) get_option( 'anb_test_gallery' ) );
$hidden  = 'HIDDEN-';
wp_set_current_user( 0 ); // Front end: anonymous visitor.

echo '== Environment: WordPress ' . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . ', core plugin ' . ( defined( 'ADVERCIO_NEWS_CORE_VERSION' ) ? ADVERCIO_NEWS_CORE_VERSION : 'not active' ) . " ==\n";

// 1. Boot and registration.
check( defined( 'ADVERCIO_NEWS_BLOCKS_VERSION' ), 'Plugin is loaded' );
check( \Advercio\NewsBlocks\Core_Integration::is_active() === $expect_core, 'Core integration detected as ' . ( $expect_core ? 'active' : 'inactive' ) );
$registry = WP_Block_Type_Registry::get_instance();
$slugs    = array_keys( \Advercio\NewsBlocks\Block_Registration::blocks() );
check( 12 === count( $slugs ), '12 blocks are declared' );
foreach ( $slugs as $slug ) {
	$type = $registry->get_registered( "advercio-news-blocks/$slug" );
	check( $type instanceof WP_Block_Type && is_callable( $type->render_callback ), "Block $slug is registered with a render callback" );
	if ( $type ) {
		check( in_array( 'advercio-news-blocks-editor', (array) $type->editor_script_handles, true ), "Block $slug uses the shared editor script" );
	}
}
$categories = wp_list_pluck( get_default_block_categories(), 'slug' );
$filtered   = apply_filters( 'block_categories_all', get_default_block_categories(), new WP_Block_Editor_Context() );
check( in_array( 'advercio-news-blocks', wp_list_pluck( $filtered, 'slug' ), true ), 'Block category "advercio-news-blocks" is added' );

// 2. Every block renders on the front end without notices, with valid markup, and never shows hidden posts.
$attrs = array(
	'breaking-news'   => array(),
	'featured-news'   => array( 'source' => $expect_core ? 'core' : 'latest' ),
	'latest-news'     => array(),
	'category-news'   => array( 'category' => $cats['desh'] ),
	'trending-news'   => array(),
	'news-grid'       => array( 'featuredFirst' => true ),
	'news-list'       => array(),
	'video-news'      => array(
		'videos' => array(
			array(
				'url'      => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
				'title'    => 'परीक्षण वीडियो',
				'duration' => '3:32',
			),
			array( 'url' => 'https://vimeo.com/76979871' ),
		),
	),
	'photo-gallery'   => array(
		'images' => array(
			array(
				'id'     => $gallery[0],
				'credit' => 'फोटो: परीक्षण',
			),
			array(
				'id'      => $gallery[1],
				'caption' => 'ब्लॉक कैप्शन',
			),
			array( 'id' => $gallery[2] ),
		),
	),
	'special-news'    => array(
		'source'      => 'category',
		'categories'  => array( $cats['rajniti'] ),
		'bannerTitle' => 'विशेष कवरेज',
	),
	'advertisement'   => array(
		'imageId' => (int) get_option( 'anb_test_ad_image' ),
		'linkUrl' => 'https://example.org/sponsor',
	),
	'section-heading' => array(
		'title'      => 'ताज़ा खबरें',
		'icon'       => 'news',
		'viewAllUrl' => '/category/desh/',
	),
);
$before_log = (string) @file_get_contents( WP_CONTENT_DIR . '/debug.log' );
foreach ( $attrs as $slug => $a ) {
	\Advercio\NewsBlocks\Query::reset_displayed();
	$html = render( $slug, $a );
	check( '' !== trim( $html ), "Front end: $slug renders output" );
	check( str_contains( $html, 'wp-block-advercio-news-blocks-' . $slug ) && str_contains( $html, 'anb-' . $slug ), "Front end: $slug has block wrapper classes" );
	check( ! str_contains( $html, $hidden ), "Front end: $slug shows no draft/private/password/future posts" );
	$err = html_errors( $html );
	check( '' === $err, "Front end: $slug markup parses cleanly", $err );
	check( ! str_contains( $html, 'anb-empty' ), "Front end: $slug shows no editor-only empty state" );
}
$after_log = (string) @file_get_contents( WP_CONTENT_DIR . '/debug.log' );
$new_log   = substr( $after_log, strlen( $before_log ) );
check( '' === trim( $new_log ), 'No PHP notices, warnings or errors while rendering', substr( $new_log, 0, 600 ) );

// 3. Default attributes (block inserted and never configured) render or stay silent, without errors.
foreach ( $slugs as $slug ) {
	$html = render( $slug );
	check( ! str_contains( $html, $hidden ) && '' === html_errors( $html ), "Defaults: $slug renders safely" );
}

// 4. Breaking news.
$html = render( 'breaking-news', array( 'label' => 'ब्रेकिंग' ) );
if ( $expect_core ) {
	check( str_contains( $html, 'CORE-BREAKING:' ) && str_contains( $html, 'CORE-BREAKING-2' ), 'Breaking: headlines come from Advercio News Core' );
	check( ! str_contains( $html, 'CORE-BREAKING-DISABLED' ), 'Breaking: disabled core headlines are not shown' );
	// The core orders by priority ascending (menu_order): priority 5 comes before priority 10.
	check( strpos( $html, 'CORE-BREAKING-2' ) < strpos( $html, 'CORE-BREAKING:' ), 'Breaking: core priority order is kept' );
} else {
	check( str_contains( text( $html ), 'परीक्षण खबर 14' ), 'Breaking: without the core, latest posts are used' );
}
check( str_contains( $html, 'data-anb-mode="scroll"' ) && str_contains( $html, 'ब्रेकिंग' ), 'Breaking: scroll mode and custom label are output' );
$manual = render(
	'breaking-news',
	array(
		'source'        => 'manual',
		'selectedPosts' => array( $ids[3], $ids[0] ),
		'mode'          => 'static',
	)
);
$t      = text( $manual );
check( strpos( $t, 'परीक्षण खबर 04' ) !== false && strpos( $t, 'परीक्षण खबर 04' ) < strpos( $t, 'परीक्षण खबर 01' ) && str_contains( $manual, 'data-anb-mode="static"' ), 'Breaking: manual headline selection keeps order; static mode' );

// 5. Featured news.
$html = render( 'featured-news', array( 'source' => 'core' ) );
$t    = text( $html );
if ( $expect_core ) {
	$a = strpos( $t, 'परीक्षण खबर 08' );
	$b = strpos( $t, 'परीक्षण खबर 04' );
	$c = strpos( $t, 'परीक्षण खबर 11' );
	check( false !== $a && false !== $b && false !== $c && $a < $b && $b < $c, 'Featured: core featured list in editorial order' );
	check( 3 === preg_match_all( '/class="anb-slide[ "]/', $html ), 'Featured: only the 3 core featured posts are shown' );
} else {
	check( str_contains( $t, 'परीक्षण खबर 03' ) && strpos( $t, 'परीक्षण खबर 03' ) < strpos( $t, 'परीक्षण खबर 14' ), 'Featured: without the core, sticky post comes first' );
}
check( str_contains( $html, 'anb-slider__dots' ) || str_contains( $html, 'anb-slider__dot' ), 'Featured: navigation dots are output' );
$first_img = preg_match( '/<img[^>]+>/', $html, $m ) ? $m[0] : '';
check( '' !== $first_img && ! str_contains( $first_img, 'loading="lazy"' ), 'Featured: first slide image is not lazy-loaded (LCP)' );

// 6. Latest news, pagination and the public REST endpoint.
$html = render(
	'latest-news',
	array(
		'postsToShow'    => 4,
		'pagination'     => 'loadMore',
		'showFilterTabs' => true,
		'categories'     => array( $cats['rajniti'], $cats['khel'] ),
	)
);
check( str_contains( $html, 'data-anb-endpoint=' ) && str_contains( $html, 'data-anb-query=' ), 'Latest: load-more data attributes are output' );
check( str_contains( $html, 'aria-pressed' ), 'Latest: filter tabs are output' );
$request = new WP_REST_Request( 'GET', '/advercio-news-blocks/v1/latest' );
$request->set_param( 'page', 2 );
$request->set_param( 'query', wp_json_encode( array( 'postsToShow' => 4 ) ) );
$response = rest_do_request( $request );
$data     = $response->get_data();
check( 200 === $response->get_status() && ! empty( $data['html'] ) && 2 === $data['page'], 'REST /latest page 2 returns HTML' );
check( isset( $data['pages'] ) && $data['pages'] >= 3, 'REST /latest reports the page count', wp_json_encode( $data['pages'] ?? null ) );
check( str_contains( text( $data['html'] ?? '' ), 'परीक्षण खबर 10' ) && ! str_contains( text( $data['html'] ?? '' ), 'परीक्षण खबर 14' ), 'REST /latest page 2 has the next posts, not page 1' );
check( 'public, max-age=300' === ( $response->get_headers()['Cache-Control'] ?? '' ), 'REST /latest is cacheable' );
check( ! str_contains( (string) ( $data['html'] ?? '' ), $hidden ), 'REST /latest never returns hidden posts' );
$request->set_param( 'query', wp_json_encode( array( 'source' => 'manual', 'selectedPosts' => array( (int) get_page_by_path( 'hidden-draft', OBJECT, 'post' )->ID ) ) ) );
$request->set_param( 'page', 1 );
$data = rest_do_request( $request )->get_data();
check( ! str_contains( (string) ( $data['html'] ?? '' ), $hidden ), 'REST /latest ignores attempts to request a draft by id' );
$bad = new WP_REST_Request( 'GET', '/advercio-news-blocks/v1/latest' );
$bad->set_param( 'page', 0 );
check( 400 === rest_do_request( $bad )->get_status(), 'REST /latest rejects an invalid page' );
$bad->set_param( 'page', 1 );
$bad->set_param( 'query', str_repeat( 'x', 3000 ) );
check( 400 === rest_do_request( $bad )->get_status(), 'REST /latest rejects an oversized query' );
$cat = new WP_REST_Request( 'GET', '/advercio-news-blocks/v1/latest' );
$cat->set_param( 'category', $cats['khel'] );
$cat->set_param( 'query', '{"postsToShow":10}' );
$t = text( (string) rest_do_request( $cat )->get_data()['html'] );
check( str_contains( $t, 'कबड्डी' ) && ! str_contains( $t, 'विधानसभा' ), 'REST /latest filter tab returns only that category' );
$numbers = render( 'latest-news', array( 'postsToShow' => 4, 'pagination' => 'numbers' ) );
check( str_contains( $numbers, 'anb-pagination' ), 'Latest: numbered pagination is output' );

// 7. Category news: description, children, view-all link.
$html = render(
	'category-news',
	array(
		'category'        => $cats['desh'],
		'showDescription' => true,
		'postsToShow'     => 10,
	)
);
$t    = text( $html );
check( str_contains( $t, 'देश' ) && str_contains( $t, 'लखनऊ' ), 'Category: includes posts from child categories' );
check( str_contains( $html, get_category_link( $cats['desh'] ) ), 'Category: view-all link points to the category' );
check( ! str_contains( $t, 'कबड्डी' ), 'Category: no posts from other categories' );

// 8. Trending.
$html = render( 'trending-news', array( 'period' => 'all', 'postsToShow' => 3 ) );
$t    = text( $html );
if ( $expect_core ) {
	check( strpos( $t, 'परीक्षण खबर 12' ) !== false && strpos( $t, 'परीक्षण खबर 12' ) < strpos( $t, 'परीक्षण खबर 06' ), 'Trending (all time): core view ranking order' );
	check( str_contains( $html, 'anb-views' ) || str_contains( $t, '40' ), 'Trending: view counts from the core are shown' );
	$day = text( render( 'trending-news', array( 'period' => 'day', 'postsToShow' => 5 ) ) );
	check( str_contains( $day, 'परीक्षण खबर 12' ) && ! str_contains( $day, 'परीक्षण खबर 06' ), 'Trending (today): views older than the period are excluded' );
} else {
	check( strpos( $t, 'परीक्षण खबर 05' ) !== false && strpos( $t, 'परीक्षण खबर 05' ) < strpos( $t, 'परीक्षण खबर 10' ), 'Trending: without the core, most-commented ranking' );
	check( ! str_contains( $html, 'anb-views' ), 'Trending: without the core, no view counts are shown' );
}
check( str_contains( $html, 'anb-rank' ), 'Trending: ranking numbers are shown' );
$tabs = render( 'trending-news', array( 'showTabs' => true ) );
check( str_contains( $tabs, 'role="tablist"' ) && str_contains( $tabs, 'role="tabpanel"' ), 'Trending: period tabs have ARIA roles' );
check( ! str_contains( render( 'trending-news', array( 'fallback' => 'none' ) ), 'anb-card' ) || $expect_core, 'Trending: fallback "none" shows nothing without the core' );

// 9. Grid / list layout options.
$grid = render( 'news-grid', array( 'columns' => 4, 'featuredFirst' => true, 'imageAspectRatio' => '1/1' ) );
check( str_contains( $grid, '--anb-cols:4' ) && str_contains( $grid, 'anb-card--featured' ) && str_contains( $grid, '--anb-card-aspect:1/1' ), 'Grid: columns, featured first article and aspect ratio' );
$list = render( 'news-list', array( 'imagePosition' => 'right', 'compact' => true ) );
check( str_contains( $list, 'image-right' ) || str_contains( $list, 'anb-image-right' ), 'List: image on the right' );
$noimg = render( 'news-grid', array( 'useGlobalDisplay' => false, 'showImage' => false ) );
check( ! str_contains( $noimg, '<img' ), 'Grid: image visibility toggle hides images' );
$imgs = render( 'news-grid', array( 'postsToShow' => 6 ) );
check( (bool) preg_match( '/<img[^>]+srcset=/', $imgs ) && (bool) preg_match( '/<img[^>]+loading="lazy"/', $imgs ), 'Grid: responsive srcset and lazy loading' );

// 10. Labels and reporter (core only).
$html = render( 'news-grid', array( 'postsToShow' => 14 ) );
if ( $expect_core ) {
	check( str_contains( $html, 'anb-label' ) && str_contains( $html, '#A51D16' ), 'Labels: core editorial label with its colour' );
	$special = render( 'special-news', array( 'source' => 'label', 'labelTerm' => (int) get_option( 'anb_test_label' ) ) );
	check( str_contains( text( $special ), 'परीक्षण खबर 02' ) && ! str_contains( text( $special ), 'परीक्षण खबर 01' ), 'Special: posts selected by core label' );
	$author = render( 'news-list', array( 'useGlobalDisplay' => false, 'showAuthor' => true, 'postsToShow' => 14 ) );
	check( str_contains( $author, 'परीक्षण संवाददाता' ), 'Author: core reporter name is used' );
} else {
	check( ! str_contains( $html, 'anb-label' ), 'Labels: hidden without the core' );
	check( '' === trim( render( 'special-news', array( 'source' => 'label', 'labelTerm' => 5 ) ) ), 'Special: label source renders nothing on the front end without the core' );
}

// 11. Video: privacy-enhanced embeds, no embed before click.
$html = render( 'video-news', $attrs['video-news'] );
check( str_contains( $html, 'youtube-nocookie.com/embed/dQw4w9WgXcQ' ) && str_contains( $html, 'dnt=1' ), 'Video: YouTube nocookie and Vimeo dnt embed URLs' );
check( ! str_contains( $html, '<iframe' ), 'Video: no iframe until the visitor clicks play' );
check( str_contains( $html, '3:32' ), 'Video: duration is shown' );
$evil = render( 'video-news', array( 'videos' => array( array( 'url' => 'javascript:alert(1)', 'title' => '<script>x</script>' ) ) ) );
check( ! str_contains( $evil, 'javascript:' ) && ! str_contains( $evil, '<script>x' ), 'Video: unsafe URLs and titles are dropped/escaped' );

// 12. Gallery.
$html = render( 'photo-gallery', $attrs['photo-gallery'] );
check( 3 === substr_count( $html, '<figure' ), 'Gallery: three images' );
check( str_contains( $html, 'मीडिया लाइब्रेरी कैप्शन' ) && str_contains( $html, 'ब्लॉक कैप्शन' ) && str_contains( $html, 'फोटो: परीक्षण' ), 'Gallery: attachment caption, block caption and credit' );
check( (bool) preg_match( '/<img[^>]+alt=/', $html ), 'Gallery: images have alt attributes' );
check( '' === trim( render( 'photo-gallery', array( 'images' => array( array( 'id' => $ids[0] ) ) ) ) ), 'Gallery: non-image ids are ignored' );

// 13. Advertisement: image ad and ad codes.
$html = render( 'advertisement', $attrs['advertisement'] );
check( str_contains( $html, 'rel="sponsored noopener' ) || ( str_contains( $html, 'sponsored' ) && str_contains( $html, 'noopener' ) ), 'Ad: sponsored, noopener link' );
$ad_id = (int) get_option( 'anb_test_ad_code' );
check( 1 === (int) get_post_meta( $ad_id, '_advercio_ad_code_saved_by', true ), 'Ad code: saved through the admin save handler with the saver recorded' );
$code = render( 'advertisement', array( 'adType' => 'code', 'codeId' => $ad_id ) );
check( str_contains( $code, 'TEST AD CODE' ), 'Ad code: approved code is printed on the front end' );
$deny = static function ( $allcaps, $caps, $args ) {
	if ( isset( $args[0] ) && 'unfiltered_html' === $args[0] ) {
		$allcaps['unfiltered_html'] = false;
	}
	return $allcaps;
};
add_filter( 'user_has_cap', $deny, 10, 3 );
check( ! str_contains( render( 'advertisement', array( 'adType' => 'code', 'codeId' => $ad_id ) ), 'TEST AD CODE' ), 'Ad code: not printed once the saver loses unfiltered_html' );
remove_filter( 'user_has_cap', $deny, 10 );
$hidden_ad = render( 'advertisement', array_merge( $attrs['advertisement'], array( 'showOnMobile' => false ) ) );
check( str_contains( $hidden_ad, 'anb-hide-mobile' ), 'Ad: device visibility class' );
$editor = get_user_by( 'login', 'test-editor' );
if ( ! $editor ) {
	$editor = get_user_by( 'id', wp_insert_user( array( 'user_login' => 'test-editor', 'user_pass' => wp_generate_password(), 'role' => 'editor', 'user_email' => 'editor@example.org' ) ) );
}
wp_set_current_user( $editor->ID );
check( ! current_user_can( 'edit_post', $ad_id ) && ! current_user_can( 'edit_posts_advercio_ad_code' ), 'Ad code: editors cannot edit ad codes' );
$_POST['advercio_news_blocks_ad_code_nonce'] = wp_create_nonce( 'advercio_news_blocks_ad_code' );
$_POST['advercio_ad_code']                   = '<script>evil()</script>';
do_action( 'save_post_advercio_ad_code', $ad_id, get_post( $ad_id ), true );
unset( $_POST['advercio_news_blocks_ad_code_nonce'], $_POST['advercio_ad_code'] );
check( ! str_contains( (string) get_post_meta( $ad_id, '_advercio_ad_code', true ), 'evil' ), 'Ad code: an editor cannot change the code through the save handler' );
$pt = get_post_type_object( 'advercio_ad_code' );
check( ! $pt->public && ! $pt->publicly_queryable && ! $pt->show_in_rest, 'Ad code post type is private and not in the REST API' );

// 14. Editor preview (block renderer) uses the REST context and permissions.
// A real editor preview is an HTTP REST request, which defines REST_REQUEST; rest_do_request() in CLI does not.
if ( ! defined( 'REST_REQUEST' ) ) {
	define( 'REST_REQUEST', true );
}
wp_set_current_user( 0 );
$preview = new WP_REST_Request( 'POST', '/wp/v2/block-renderer/advercio-news-blocks/latest-news' );
$preview->set_param( 'context', 'edit' );
$preview->set_param( 'attributes', array( 'postsToShow' => 2 ) );
$status = rest_do_request( $preview )->get_status();
check( in_array( $status, array( 401, 403 ), true ), 'Editor preview: anonymous visitors are refused', (string) $status );
wp_set_current_user( 1 );
$preview->set_param( 'attributes', array( 'adType' => 'code', 'codeId' => $ad_id ) );
$preview_ad = new WP_REST_Request( 'POST', '/wp/v2/block-renderer/advercio-news-blocks/advertisement' );
$preview_ad->set_param( 'context', 'edit' );
$preview_ad->set_param( 'attributes', array( 'adType' => 'code', 'codeId' => $ad_id ) );
$out = rest_do_request( $preview_ad );
check( 200 === $out->get_status() && ! str_contains( (string) ( $out->get_data()['rendered'] ?? '' ), 'TEST AD CODE' ), 'Editor preview: ad code is never run inside the editor' );
$preview_ok = new WP_REST_Request( 'POST', '/wp/v2/block-renderer/advercio-news-blocks/latest-news' );
$preview_ok->set_param( 'context', 'edit' );
$preview_ok->set_param( 'attributes', array( 'postsToShow' => 2 ) );
$out = rest_do_request( $preview_ok );
check( 200 === $out->get_status() && str_contains( (string) $out->get_data()['rendered'], 'anb-card' ), 'Editor preview: admin gets the server-rendered preview' );
$empty = new WP_REST_Request( 'POST', '/wp/v2/block-renderer/advercio-news-blocks/photo-gallery' );
$empty->set_param( 'context', 'edit' );
$out = rest_do_request( $empty );
check( str_contains( (string) ( $out->get_data()['rendered'] ?? '' ), 'anb-empty' ), 'Editor preview: unconfigured block shows a helpful message' );
wp_set_current_user( 0 );

// 15. Settings: sanitizing on save and CSS variables.
$saved = get_option( 'advercio_news_blocks_settings' );
update_option(
	'advercio_news_blocks_settings',
	array(
		'colors' => array(
			'preset'  => 'custom',
			'primary' => 'red;}</style><script>',
			'accent'  => '#123456',
		),
	)
);
\Advercio\NewsBlocks\Settings::flush_cache();
$css = \Advercio\NewsBlocks\Settings::css_variables();
check( str_contains( $css, '--anb-color-accent:#123456' ) && ! str_contains( $css, 'script' ), 'Settings: values are validated before output' );
update_option( 'advercio_news_blocks_settings', $saved );
\Advercio\NewsBlocks\Settings::flush_cache();

// 16. Admin notice about the core plugin.
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'dashboard' );
ob_start();
( new \Advercio\NewsBlocks\Core_Integration() )->missing_core_notice();
$notice = ob_get_clean();
if ( $expect_core ) {
	check( '' === $notice, 'Admin notice: hidden when the core plugin is active' );
} else {
	check( str_contains( $notice, 'Advercio News Core is not active' ), 'Admin notice: shown on the dashboard when the core plugin is missing' );
}

$final_log = (string) @file_get_contents( WP_CONTENT_DIR . '/debug.log' );
$ours      = array_filter( explode( "\n", substr( $final_log, strlen( $before_log ) ) ), static fn( $l ) => str_contains( $l, 'advercio-news-blocks' ) );
check( ! $ours, 'debug.log has no entries from this plugin', implode( "\n      ", array_slice( $ours, 0, 5 ) ) );

echo "\n$passes passed, $failures failed\n";
exit( min( 255, $failures ) );
