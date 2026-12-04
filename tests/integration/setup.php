<?php
/**
 * Integration test fixtures for a THROWAWAY WordPress install.
 *
 * Usage: php tests/integration/setup.php /path/to/wordpress [--with-core]
 *
 * Activates the plugin (and Advercio News Core with --with-core) and creates
 * clearly labelled test content. It refuses to run unless the site title is
 * "Advercio Blocks Test", so it cannot touch a real site by accident.
 *
 * @package Advercio\NewsBlocks
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.DevelopmentFunctions, WordPress.Security.EscapeOutput, WordPress.NamingConventions.PrefixAllGlobals

if ( PHP_SAPI !== 'cli' || empty( $argv[1] ) ) {
	exit( "Usage: php setup.php /path/to/wordpress [--with-core]\n" );
}
$with_core = in_array( '--with-core', $argv, true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8890';
require rtrim( $argv[1], '/' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

if ( 'Advercio Blocks Test' !== get_option( 'blogname' ) ) {
	exit( "Refusing to run: this is not the throwaway test site.\n" );
}

wp_set_current_user( 1 );
update_option( 'permalink_structure', '' );

$activated = false;
foreach ( array_filter( array( $with_core ? 'advercio-news-core/advercio-news-core.php' : '', 'advercio-news-blocks/advercio-news-blocks.php' ) ) as $plugin ) {
	if ( is_plugin_active( $plugin ) ) {
		continue;
	}
	$result = activate_plugin( $plugin );
	if ( is_wp_error( $result ) ) {
		exit( 'Activation failed for ' . $plugin . ': ' . $result->get_error_message() . "\n" );
	}
	echo "Activated $plugin\n";
	$activated = true;
}
if ( $activated ) {
	// Plugins activated in this process have not booted; create fixtures in a fresh process.
	passthru( escapeshellarg( PHP_BINARY ) . ' ' . implode( ' ', array_map( 'escapeshellarg', $argv ) ), $code );
	exit( (int) $code );
}

/**
 * Create a solid-colour JPEG attachment (test image, generated locally).
 *
 * @param string $name  File name.
 * @param int[]  $rgb   Colour.
 * @param int    $w     Width.
 * @param int    $h     Height.
 * @param int    $parent Parent post.
 * @return int Attachment id.
 */
function anb_test_image( string $name, array $rgb, int $w = 1200, int $h = 675, int $parent = 0 ): int {
	$img = imagecreatetruecolor( $w, $h );
	imagefill( $img, 0, 0, imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] ) );
	$light = imagecolorallocate( $img, min( 255, $rgb[0] + 60 ), min( 255, $rgb[1] + 60 ), min( 255, $rgb[2] + 60 ) );
	imagefilledrectangle( $img, (int) ( $w * 0.1 ), (int) ( $h * 0.6 ), (int) ( $w * 0.9 ), (int) ( $h * 0.75 ), $light );
	$tmp = wp_tempnam( $name );
	imagejpeg( $img, $tmp, 80 );
	$id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		$parent,
		'Test image ' . $name
	);
	if ( is_wp_error( $id ) ) {
		exit( 'Image failed: ' . $id->get_error_message() . "\n" );
	}
	return (int) $id;
}

// Categories (Hindi names, as on a Hindi news portal).
$cats = array();
foreach ( array(
	'rajniti' => 'राजनीति',
	'khel'    => 'खेल',
	'desh'    => 'देश',
) as $slug => $name ) {
	$term          = term_exists( $slug, 'category' ) ? get_term_by( 'slug', $slug, 'category' ) : null;
	$cats[ $slug ] = $term ? (int) $term->term_id : (int) wp_insert_term( $name, 'category', array( 'slug' => $slug ) )['term_id'];
}
$child = term_exists( 'uttar-pradesh', 'category' );
$cats['uttar-pradesh'] = $child ? (int) $child['term_id'] : (int) wp_insert_term( 'उत्तर प्रदेश', 'category', array( 'slug' => 'uttar-pradesh', 'parent' => $cats['desh'] ) )['term_id'];
wp_update_term( $cats['rajniti'], 'category', array( 'description' => 'राजनीति से जुड़ी परीक्षण खबरें (test fixture).' ) );

$titles = array(
	array( 'rajniti', 'परीक्षण खबर 01: विधानसभा सत्र में बजट पर लंबी चर्चा हुई' ),
	array( 'rajniti', 'परीक्षण खबर 02: नगर निगम चुनाव की तैयारियाँ तेज़' ),
	array( 'khel', 'परीक्षण खबर 03: राज्य स्तरीय कबड्डी प्रतियोगिता का शुभारंभ' ),
	array( 'khel', 'परीक्षण खबर 04: युवा खिलाड़ियों के लिए नया प्रशिक्षण केंद्र' ),
	array( 'desh', 'परीक्षण खबर 05: रेल यात्रियों के लिए नई सुविधाएँ शुरू' ),
	array( 'uttar-pradesh', 'परीक्षण खबर 06: अयोध्या में स्वच्छता अभियान को मिला जनसमर्थन' ),
	array( 'uttar-pradesh', 'परीक्षण खबर 07: लखनऊ में पुस्तक मेले का आयोजन' ),
	array( 'rajniti', 'परीक्षण खबर 08: बहुत लंबा शीर्षक जो छोटे मोबाइल स्क्रीन पर कई पंक्तियों में टूटना चाहिए ताकि लेआउट की जाँच हो सके' ),
	array( 'khel', 'परीक्षण खबर 09: फुटबॉल लीग के फाइनल की तारीख घोषित' ),
	array( 'desh', 'परीक्षण खबर 10: किसानों के लिए मौसम सलाह जारी' ),
	array( 'desh', 'परीक्षण खबर 11: डिजिटल साक्षरता कार्यशाला सम्पन्न' ),
	array( 'uttar-pradesh', 'परीक्षण खबर 12: गोमती तट पर दीपोत्सव की तैयारी' ),
	array( 'rajniti', 'परीक्षण खबर 13: पंचायत प्रतिनिधियों का प्रशिक्षण शिविर' ),
	array( 'khel', 'परीक्षण खबर 14: स्कूली खेल सप्ताह में रिकॉर्ड भागीदारी' ),
);
$colors = array( array( 20, 43, 69 ), array( 237, 112, 21 ), array( 165, 29, 22 ), array( 40, 110, 80 ), array( 90, 60, 140 ) );
$tag    = term_exists( 'ayodhya', 'post_tag' ) ? get_term_by( 'slug', 'ayodhya', 'post_tag' )->term_id : wp_insert_term( 'अयोध्या', 'post_tag', array( 'slug' => 'ayodhya' ) )['term_id'];

// Remove the default "Hello world!" post so ordering checks are deterministic.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello ) {
	wp_delete_post( $hello->ID, true );
}

$ids = array();
foreach ( $titles as $i => $row ) {
	$existing = get_page_by_path( 'test-news-' . ( $i + 1 ), OBJECT, 'post' );
	if ( $existing ) {
		$ids[] = $existing->ID;
		continue;
	}
	$id = wp_insert_post(
		array(
			'post_title'    => $row[1],
			'post_name'     => 'test-news-' . ( $i + 1 ),
			'post_content'  => '<!-- wp:paragraph --><p>यह एक परीक्षण लेख है। इसका उपयोग केवल प्लगइन की जाँच के लिए किया जा रहा है। (Test article for plugin verification.)</p><!-- /wp:paragraph -->',
			'post_excerpt'  => 'यह परीक्षण सारांश है जिसमें हिंदी पाठ की पठनीयता और पंक्ति टूटने की जाँच की जाती है।',
			'post_status'   => 'publish',
			'post_author'   => 1,
			'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', time() - ( 15 - $i ) * 3600 ) ),
			'post_category' => array( $cats[ $row[0] ] ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		exit( $id->get_error_message() . "\n" );
	}
	if ( 6 === $i + 1 ) {
		wp_set_post_tags( $id, array( (int) $tag ) );
	}
	if ( 0 !== ( $i + 1 ) % 5 ) { // Every fifth post has no image, to test that state.
		set_post_thumbnail( $id, anb_test_image( "test-news-$i.jpg", $colors[ $i % 5 ], 1200, 675, $id ) );
	}
	$ids[] = $id;
}
echo 'Posts: ' . count( $ids ) . "\n";
stick_post( $ids[2] );

// Posts that must never appear on the website.
foreach ( array(
	'draft'    => array( 'post_status' => 'draft' ),
	'private'  => array( 'post_status' => 'private' ),
	'password' => array(
		'post_status'   => 'publish',
		'post_password' => 'secret',
	),
	'future'   => array(
		'post_status' => 'future',
		'post_date'   => gmdate( 'Y-m-d H:i:s', time() + 86400 * 30 ),
	),
) as $kind => $extra ) {
	if ( ! get_page_by_path( "hidden-$kind", OBJECT, 'post' ) ) {
		wp_insert_post(
			array_merge(
				array(
					'post_title'    => "HIDDEN-$kind-SHOULD-NOT-APPEAR",
					'post_name'     => "hidden-$kind",
					'post_content'  => 'x',
					'post_category' => array( $cats['rajniti'] ),
				),
				$extra
			)
		);
	}
}

// Comments (WordPress-only trending fallback ranks by comment count).
if ( ! get_comments( array( 'count' => true ) ) || get_comments( array( 'count' => true ) ) < 5 ) {
	foreach ( array( 4 => 5, 9 => 3, 1 => 1 ) as $index => $count ) {
		for ( $c = 0; $c < $count; $c++ ) {
			wp_insert_comment(
				array(
					'comment_post_ID'  => $ids[ $index ],
					'comment_content'  => 'परीक्षण टिप्पणी',
					'comment_approved' => 1,
					'comment_author'   => 'Test',
				)
			);
		}
	}
}

// Gallery images.
$gallery = get_option( 'anb_test_gallery' );
if ( ! $gallery ) {
	$gallery = array(
		anb_test_image( 'gallery-1.jpg', array( 20, 43, 69 ), 1600, 1067 ),
		anb_test_image( 'gallery-2.jpg', array( 237, 112, 21 ), 1067, 1600 ),
		anb_test_image( 'gallery-3.jpg', array( 165, 29, 22 ), 1600, 900 ),
	);
	wp_update_post(
		array(
			'ID'           => $gallery[0],
			'post_excerpt' => 'मीडिया लाइब्रेरी कैप्शन (attachment caption)',
		)
	);
	update_option( 'anb_test_gallery', $gallery, false );
}
$ad_image = get_option( 'anb_test_ad_image' );
if ( ! $ad_image ) {
	$ad_image = anb_test_image( 'ad-banner.jpg', array( 237, 112, 21 ), 728, 90 );
	update_option( 'anb_test_ad_image', $ad_image, false );
}

// Ad code saved through the real save handler, as an administrator.
$ad_code = get_page_by_path( 'test-ad-code', OBJECT, 'advercio_ad_code' );
if ( ! $ad_code ) {
	$_POST['advercio_news_blocks_ad_code_nonce'] = wp_create_nonce( 'advercio_news_blocks_ad_code' );
	$_POST['advercio_ad_code']                   = '<div class="test-ad-code" data-test="1">TEST AD CODE</div>';
	$ad_id = wp_insert_post(
		array(
			'post_type'   => 'advercio_ad_code',
			'post_title'  => 'Test ad code',
			'post_name'   => 'test-ad-code',
			'post_status' => 'publish',
		)
	);
	unset( $_POST['advercio_news_blocks_ad_code_nonce'], $_POST['advercio_ad_code'] );
} else {
	$ad_id = $ad_code->ID;
}
update_option( 'anb_test_ad_code', $ad_id, false );

if ( $with_core ) {
	// Core data created through the core plugin's own functions.
	\Advercio\NewsCore\Breaking_News::save_item(
		\Advercio\NewsCore\Breaking_News::sanitize_item( array(
			'headline' => 'CORE-BREAKING: कोर प्लगइन की ब्रेकिंग खबर (परीक्षण)',
			'post_id'  => $ids[0],
			'enabled'  => true,
			'priority' => 10,
		) )
	);
	\Advercio\NewsCore\Breaking_News::save_item(
		\Advercio\NewsCore\Breaking_News::sanitize_item( array(
			'headline' => 'CORE-BREAKING-2: बाहरी लिंक वाली परीक्षण खबर',
			'url'      => 'https://example.org/breaking',
			'enabled'  => true,
			'priority' => 5,
		) )
	);
	\Advercio\NewsCore\Breaking_News::save_item(
		\Advercio\NewsCore\Breaking_News::sanitize_item( array(
			'headline' => 'CORE-BREAKING-DISABLED: should not appear',
			'enabled'  => false,
		) )
	);
	foreach ( array( 7, 3, 10 ) as $index ) {
		\Advercio\NewsCore\Featured_News::add( $ids[ $index ], 0 );
	}
	// Views: post 12 most viewed today, post 6 most viewed overall.
	for ( $v = 0; $v < 40; $v++ ) {
		\Advercio\NewsCore\Trending_News::record( $ids[11] );
	}
	for ( $v = 0; $v < 25; $v++ ) {
		\Advercio\NewsCore\Trending_News::record( $ids[5], gmdate( 'Y-m-d', strtotime( '-20 days' ) ) );
	}
	for ( $v = 0; $v < 10; $v++ ) {
		\Advercio\NewsCore\Trending_News::record( $ids[8] );
	}
	// Editorial label (taxonomy and colour meta of the core plugin).
	$label = get_terms(
		array(
			'taxonomy'   => 'advercio_label',
			'hide_empty' => false,
			'number'     => 1,
		)
	);
	if ( ! $label ) {
		$label = array( get_term( wp_insert_term( 'विशेष समाचार', 'advercio_label' )['term_id'], 'advercio_label' ) );
	}
	update_term_meta( $label[0]->term_id, 'advercio_label_color', '#A51D16' );
	foreach ( array( 1, 5, 12 ) as $index ) {
		wp_set_object_terms( $ids[ $index ], array( (int) $label[0]->term_id ), 'advercio_label' );
	}
	update_post_meta( $ids[0], '_advercio_reporter', 'परीक्षण संवाददाता' );
	update_option( 'anb_test_label', $label[0]->term_id, false );
	\Advercio\NewsCore\Trending_News::flush_cache();
	echo "Core fixtures created\n";
}

update_option( 'anb_test_ids', $ids, false );
update_option( 'anb_test_cats', $cats, false );
echo "Fixtures ready\n";
