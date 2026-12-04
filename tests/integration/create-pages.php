<?php
/**
 * Create the "all blocks" test page and a page with only one block (asset loading check).
 *
 * Usage: php tests/integration/create-pages.php /path/to/wordpress
 *
 * @package Advercio\NewsBlocks
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.DevelopmentFunctions, WordPress.Security.EscapeOutput, WordPress.NamingConventions.PrefixAllGlobals

$_SERVER['HTTP_HOST'] = '127.0.0.1:8890';
require rtrim( $argv[1], '/' ) . '/wp-load.php';
if ( 'Advercio Blocks Test' !== get_option( 'blogname' ) ) {
	exit( "Refusing to run: this is not the throwaway test site.\n" );
}
wp_set_current_user( 1 );
$cats    = (array) get_option( 'anb_test_cats' );
$gallery = array_map( 'intval', (array) get_option( 'anb_test_gallery' ) );
$core    = defined( 'ADVERCIO_NEWS_CORE_VERSION' );

/**
 * Serialized block.
 *
 * @param string               $slug  Slug.
 * @param array<string, mixed> $attrs Attributes.
 * @return string
 */
function anb_block( string $slug, array $attrs = array() ): string {
	return '<!-- wp:advercio-news-blocks/' . $slug . ( $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) . " /-->\n\n";
}

$content  = anb_block( 'breaking-news', array( 'label' => 'ब्रेकिंग न्यूज़' ) );
$content .= anb_block( 'featured-news', array( 'source' => 'core', 'postsToShow' => 4 ) );
$content .= anb_block( 'section-heading', array( 'title' => 'ताज़ा खबरें', 'subtitle' => 'प्रदेश और देश की प्रमुख खबरें', 'icon' => 'news', 'viewAllUrl' => '/?cat=' . $cats['desh'], 'viewAllText' => 'सभी देखें' ) );
$content .= anb_block( 'latest-news', array( 'postsToShow' => 3, 'pagination' => 'loadMore', 'showFilterTabs' => true, 'categories' => array( $cats['rajniti'], $cats['khel'], $cats['desh'] ), 'queryId' => 1 ) );
$content .= anb_block( 'category-news', array( 'category' => $cats['desh'], 'showDescription' => true ) );
$content .= anb_block( 'trending-news', array( 'showTabs' => true, 'title' => 'ट्रेंडिंग' ) );
$content .= anb_block( 'news-grid', array( 'columns' => 4, 'featuredFirst' => true, 'title' => 'न्यूज़ ग्रिड', 'postsToShow' => 5 ) );
$content .= anb_block( 'news-list', array( 'title' => 'न्यूज़ लिस्ट', 'postsToShow' => 4, 'imagePosition' => 'right' ) );
$content .= anb_block(
	'video-news',
	array(
		'title'  => 'वीडियो',
		'layout' => 'featured',
		'videos' => array(
			array( 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'परीक्षण वीडियो एक', 'duration' => '3:32' ),
			array( 'url' => 'https://youtu.be/jNQXAC9IVRw', 'title' => 'परीक्षण वीडियो दो', 'duration' => '0:19' ),
			array( 'url' => 'https://vimeo.com/76979871', 'title' => 'परीक्षण वीडियो तीन' ),
		),
	)
);
$content .= anb_block(
	'photo-gallery',
	array(
		'title'  => 'फोटो गैलरी',
		'images' => array(
			array( 'id' => $gallery[0], 'credit' => 'फोटो: परीक्षण' ),
			array( 'id' => $gallery[1], 'caption' => 'ब्लॉक कैप्शन' ),
			array( 'id' => $gallery[2] ),
		),
	)
);
$content .= anb_block( 'special-news', $core ? array( 'source' => 'label', 'labelTerm' => (int) get_option( 'anb_test_label' ), 'bannerTitle' => 'विशेष कवरेज', 'bannerSubtitle' => 'परीक्षण अभियान', 'sectionBackground' => '#142B45', 'sectionText' => '#FFFFFF', 'specialLabel' => 'विशेष' ) : array( 'source' => 'category', 'categories' => array( $cats['rajniti'] ), 'bannerTitle' => 'विशेष कवरेज' ) );
$content .= anb_block( 'advertisement', array( 'imageId' => (int) get_option( 'anb_test_ad_image' ), 'linkUrl' => 'https://example.org/sponsor', 'imageAlt' => 'परीक्षण विज्ञापन' ) );
$content .= anb_block( 'advertisement', array( 'adType' => 'code', 'codeId' => (int) get_option( 'anb_test_ad_code' ) ) );

$pages = array(
	'all-blocks' => array( 'Advercio blocks test page', $content ),
	'one-block'  => array( 'One block test page', anb_block( 'news-list', array( 'postsToShow' => 2 ) ) ),
	'no-blocks'  => array( 'No blocks test page', '<!-- wp:paragraph --><p>Plain page.</p><!-- /wp:paragraph -->' ),
);
foreach ( $pages as $slug => $page ) {
	$existing = get_page_by_path( $slug );
	$id       = wp_insert_post(
		array(
			'ID'           => $existing ? $existing->ID : 0,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page[0],
			'post_name'    => $slug,
			'post_content' => $page[1],
		)
	);
	echo "$slug=" . $id . "\n";
}
