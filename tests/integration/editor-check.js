/**
 * Block editor and admin checks in a real browser (Playwright, Chromium).
 *
 * Usage: node tests/integration/editor-check.js http://127.0.0.1:8890 <admin-user> <password> [screenshot-dir]
 *
 * Logs in, opens a new post in the block editor, inserts all 12 blocks with
 * the WordPress block API, waits for each server-rendered preview, checks the
 * inserter category and the absence of JavaScript errors, saves the post and
 * checks the settings screen. Use only against a throwaway test site.
 */
const { chromium } = require( 'playwright' );

const [
	,
	,
	base = 'http://127.0.0.1:8890',
	user = 'admin',
	pass = '',
	shots = '',
] = process.argv;
let failures = 0;
let passes = 0;

function check( ok, label, info = '' ) {
	if ( ok ) {
		passes++;
		console.log( `PASS  ${ label }` );
	} else {
		failures++;
		console.log( `FAIL  ${ label }${ info ? `\n      ${ info }` : '' }` );
	}
}

( async () => {
	const browser = await chromium.launch(
		process.env.CHROMIUM_PATH
			? { executablePath: process.env.CHROMIUM_PATH }
			: {}
	);
	const context = await browser.newContext( {
		viewport: { width: 1440, height: 1000 },
	} );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( e ) => errors.push( e.message ) );
	page.on( 'console', ( m ) => {
		if (
			m.type() === 'error' &&
			! /Failed to load resource|ytimg|youtube|vimeo/.test( m.text() )
		) {
			errors.push( m.text() );
		}
	} );

	await page.goto( `${ base }/wp-login.php` );
	await page.fill( '#user_login', user );
	await page.fill( '#user_pass', pass );
	await Promise.all( [
		page.waitForNavigation(),
		page.click( '#wp-submit' ),
	] );
	check( /wp-admin/.test( page.url() ), 'Login as administrator' );

	// Settings screen.
	await page.goto( `${ base }/wp-admin/admin.php?page=advercio-news-blocks` );
	check(
		( await page.locator( 'form[action="options.php"]' ).count() ) === 1,
		'Settings screen renders its form'
	);
	await page
		.selectOption(
			'select[name="advercio_news_blocks_settings[colors][preset]"]',
			'custom'
		)
		.catch( () => {} );
	const accent = page.locator(
		'input[name="advercio_news_blocks_settings[colors][accent]"]'
	);
	await accent.evaluate( ( el ) => {
		el.value = '#C2410C';
	} );
	await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );
	check(
		( await page
			.locator( '.notice-success, #setting-error-settings_updated' )
			.count() ) > 0,
		'Settings save shows a success notice'
	);
	check(
		( await accent.inputValue().catch( () => '' ) ).toUpperCase() ===
			'#C2410C',
		'Settings: saved colour is kept'
	);
	if ( shots ) {
		await page.screenshot( {
			path: `${ shots }/settings.png`,
			fullPage: true,
		} );
	}

	// Block editor.
	await page.goto( `${ base }/wp-admin/post-new.php` );
	await page.waitForFunction(
		() =>
			window.wp?.data?.select( 'core/block-editor' ) &&
			window.wp.blocks.getBlockTypes().length > 0,
		null,
		{ timeout: 30000 }
	);
	await page.evaluate( () => {
		const guide = window.wp.data.select( 'core/preferences' );
		if ( guide?.get( 'core/edit-post', 'welcomeGuide' ) ) {
			window.wp.data
				.dispatch( 'core/preferences' )
				.set( 'core/edit-post', 'welcomeGuide', false );
		}
	} );
	const types = await page.evaluate( () =>
		window.wp.blocks
			.getBlockTypes()
			.filter( ( t ) => t.name.startsWith( 'advercio-news-blocks/' ) )
			.map( ( t ) => ( { name: t.name, category: t.category } ) )
	);
	check(
		types.length === 12,
		`Editor: 12 blocks registered (${ types.length })`
	);
	check(
		types.every( ( t ) => t.category === 'advercio-news-blocks' ),
		'Editor: all blocks in the "Advercio News Blocks" category'
	);
	const editorData = await page.evaluate(
		() => window.advercioNewsBlocksEditor || null
	);
	check(
		!! editorData && typeof editorData.core === 'object',
		'Editor: integration data is available to the editor'
	);
	check(
		! JSON.stringify( editorData || {} ).includes( 'TEST AD CODE' ),
		'Editor: ad code content is never sent to the editor'
	);

	const slugs = types.map( ( t ) => t.name.split( '/' )[ 1 ] );
	await page.evaluate( ( list ) => {
		const attrs = {
			'section-heading': { title: 'परीक्षण शीर्षक' },
			'video-news': {
				videos: [
					{
						url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
						title: 'वीडियो',
					},
				],
			},
		};
		const blocks = list.map( ( slug ) =>
			window.wp.blocks.createBlock(
				`advercio-news-blocks/${ slug }`,
				attrs[ slug ] || {}
			)
		);
		window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( blocks );
	}, slugs );

	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const hasIframe =
		( await page.locator( 'iframe[name="editor-canvas"]' ).count() ) > 0;
	const root = hasIframe ? canvas : page;
	for ( const slug of slugs ) {
		const block = root
			.locator( `[data-type="advercio-news-blocks/${ slug }"]` )
			.first();
		const rendered = await block
			.locator(
				'.anb-block, .anb-empty, .components-placeholder, .anb-ad-placeholder'
			)
			.first()
			.waitFor( { timeout: 20000 } )
			.then( () => true )
			// Section Heading is edited inline: anb-block is on the block element itself.
			.catch( async () =>
				/\banb-block\b/.test(
					( await block.getAttribute( 'class' ) ) || ''
				)
			);
		check( rendered, `Editor: ${ slug } shows a preview or placeholder` );
	}
	const adPreview = await root
		.locator( '[data-type="advercio-news-blocks/advertisement"]' )
		.first()
		.innerText();
	check(
		! adPreview.includes( 'TEST AD CODE' ),
		'Editor: ad code is not executed in the editor'
	);

	// A duplicated Latest News block must get its own page parameter.
	const ids = await page.evaluate( async () => {
		const editor = window.wp.data.select( 'core/block-editor' );
		const original = editor
			.getBlocks()
			.find( ( b ) => b.name === 'advercio-news-blocks/latest-news' );
		await window.wp.data
			.dispatch( 'core/block-editor' )
			.duplicateBlocks( [ original.clientId ] );
		await new Promise( ( r ) => setTimeout( r, 1000 ) );
		return editor
			.getBlocks()
			.filter( ( b ) => b.name === 'advercio-news-blocks/latest-news' )
			.map( ( b ) => b.attributes.queryId );
	} );
	check(
		ids.length === 2 &&
			ids[ 0 ] > 0 &&
			ids[ 1 ] > 0 &&
			ids[ 0 ] !== ids[ 1 ],
		`Editor: duplicated Latest News gets its own page id (${ ids.join( ', ' ) })`
	);
	await page.evaluate( () => {
		const editor = window.wp.data.select( 'core/block-editor' );
		const copies = editor
			.getBlocks()
			.filter( ( b ) => b.name === 'advercio-news-blocks/latest-news' );
		window.wp.data
			.dispatch( 'core/block-editor' )
			.removeBlocks( [ copies[ 1 ].clientId ], false );
	} );

	// Select a block and open its settings.
	await root
		.locator( '[data-type="advercio-news-blocks/latest-news"]' )
		.first()
		.click( { position: { x: 5, y: 5 } } );
	await page.waitForTimeout( 500 );
	const panels = await page
		.locator( '.block-editor-block-inspector .components-panel__body' )
		.count();
	check(
		panels >= 3,
		`Editor: Latest News inspector has setting panels (${ panels })`
	);
	if ( shots ) {
		await page.screenshot( { path: `${ shots }/editor.png` } );
	}

	// Save as draft; reload; blocks must be valid (no "unexpected content" warnings).
	await page.evaluate( () =>
		window.wp.data
			.dispatch( 'core/editor' )
			.editPost( { title: 'Editor test post' } )
	);
	await page.evaluate( () =>
		window.wp.data.dispatch( 'core/editor' ).savePost()
	);
	await page.waitForFunction(
		() =>
			! window.wp.data.select( 'core/editor' ).isSavingPost() &&
			window.wp.data.select( 'core/editor' ).getCurrentPostId() > 0,
		null,
		{ timeout: 20000 }
	);
	const postId = await page.evaluate( () =>
		window.wp.data.select( 'core/editor' ).getCurrentPostId()
	);
	await page.goto(
		`${ base }/wp-admin/post.php?post=${ postId }&action=edit`
	);
	await page.waitForFunction(
		() =>
			window.wp?.data?.select( 'core/block-editor' )?.getBlocks().length >
			0,
		null,
		{ timeout: 30000 }
	);
	const invalid = await page.evaluate( () =>
		window.wp.data
			.select( 'core/block-editor' )
			.getBlocks()
			.filter( ( b ) => ! b.isValid )
			.map( ( b ) => b.name )
	);
	const count = await page.evaluate(
		() => window.wp.data.select( 'core/block-editor' ).getBlocks().length
	);
	check(
		count === 12 && invalid.length === 0,
		`Editor: saved blocks reload as valid (${ count } blocks, invalid: ${ invalid.join( ',' ) || 'none' })`
	);

	check(
		errors.length === 0,
		'Editor and admin: no JavaScript errors',
		errors.slice( 0, 5 ).join( ' | ' )
	);
	await browser.close();
	console.log( `\n${ passes } passed, ${ failures } failed` );
	process.exit( Math.min( failures, 255 ) );
} )();
