/**
 * Browser checks for the "all blocks" test page (Playwright, Chromium).
 *
 * Usage: node tests/integration/browser-check.js http://127.0.0.1:8890 [screenshot-dir]
 *
 * Checks horizontal overflow from 320px to 1440px, minimum text sizes for
 * Hindi text, JavaScript errors, and the interactive behaviour of the ticker,
 * slider, load more, filter tabs, trending tabs, video and gallery lightbox.
 * Prints PASS/FAIL lines; the exit code is the number of failures.
 */
const { chromium } = require( 'playwright' );

const base = process.argv[ 2 ] || 'http://127.0.0.1:8890';
const shots = process.argv[ 3 ] || '';
const url = `${ base }/?pagename=all-blocks`;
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

async function open( browser, width, options = {} ) {
	const context = await browser.newContext( {
		viewport: { width, height: 900 },
		deviceScaleFactor: 1,
		...options,
	} );
	const page = await context.newPage();
	const errors = [];
	page.on( 'pageerror', ( e ) => errors.push( e.message ) );
	page.on( 'console', ( m ) => {
		if (
			m.type() === 'error' &&
			! /Failed to load resource/.test( m.text() )
		) {
			errors.push( m.text() );
		}
	} );
	await page.goto( url, { waitUntil: 'load' } );
	await page.waitForTimeout( 400 );
	return { context, page, errors };
}

( async () => {
	const browser = await chromium.launch(
		process.env.CHROMIUM_PATH
			? { executablePath: process.env.CHROMIUM_PATH }
			: {}
	);

	// 1. Responsive layout.
	for ( const width of [
		320, 360, 375, 414, 430, 600, 768, 1024, 1280, 1440, 1920,
	] ) {
		const { context, page, errors } = await open( browser, width );
		const result = await page.evaluate( () => {
			const doc = document.documentElement;
			const offenders = [];
			document
				.querySelectorAll( '.anb-block, .anb-block *' )
				.forEach( ( el ) => {
					const r = el.getBoundingClientRect();
					if ( r.width === 0 || r.right <= doc.clientWidth + 1 ) {
						return;
					}
					// Content clipped by an overflow container (ticker track, slider track) is fine.
					let p = el.parentElement;
					while ( p && p !== document.body ) {
						const s = getComputedStyle( p );
						if (
							[ 'hidden', 'clip', 'auto', 'scroll' ].includes(
								s.overflowX
							)
						) {
							const pr = p.getBoundingClientRect();
							if ( pr.right <= doc.clientWidth + 1 ) {
								return;
							}
						}
						p = p.parentElement;
					}
					offenders.push(
						`${ el.tagName.toLowerCase() }.${ String( el.className ).split( ' ' ).slice( 0, 2 ).join( '.' ) } right=${ Math.round( r.right ) }`
					);
				} );
			const small = [];
			document
				.querySelectorAll(
					'.anb-card__title, .anb-card__excerpt, .anb-ticker__item, .anb-heading__title, .anb-gallery__caption'
				)
				.forEach( ( el ) => {
					const size = parseFloat( getComputedStyle( el ).fontSize );
					if ( el.offsetParent && size < 13 ) {
						small.push( `${ el.className } ${ size }px` );
					}
				} );
			return {
				scroll: doc.scrollWidth,
				client: doc.clientWidth,
				offenders: offenders.slice( 0, 5 ),
				small: small.slice( 0, 5 ),
				blocks: document.querySelectorAll( '.anb-block' ).length,
			};
		} );
		check(
			result.scroll <= result.client,
			`${ width }px: no horizontal page scroll`,
			`scrollWidth ${ result.scroll } > ${ result.client }`
		);
		check(
			result.offenders.length === 0,
			`${ width }px: no block content past the viewport edge`,
			result.offenders.join( '; ' )
		);
		const tabsFit = await page.$$eval( '.anb-tabs .anb-tab', ( tabs ) =>
			tabs.every( ( t ) => {
				const r = t.getBoundingClientRect();
				return (
					r.left >= 0 &&
					r.right <= document.documentElement.clientWidth
				);
			} )
		);
		check( tabsFit, `${ width }px: every tab is fully visible` );
		check(
			result.small.length === 0,
			`${ width }px: Hindi headline/excerpt text is at least 13px`,
			result.small.join( '; ' )
		);
		check(
			result.blocks >= 13,
			`${ width }px: all blocks present (${ result.blocks })`
		);
		check(
			errors.length === 0,
			`${ width }px: no JavaScript errors`,
			errors.join( ' | ' )
		);
		if ( shots && [ 375, 768, 1440 ].includes( width ) ) {
			// Scroll through the page so lazy-loaded images load before the full-page screenshot.
			await page.evaluate( async () => {
				for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
					window.scrollTo( 0, y );
					await new Promise( ( r ) => setTimeout( r, 60 ) );
				}
				window.scrollTo( 0, 0 );
			} );
			await page.waitForTimeout( 500 );
			await page.screenshot( {
				path: `${ shots }/all-blocks-${ width }.png`,
				fullPage: true,
			} );
		}
		await context.close();
	}

	// 2. Interactions (desktop).
	const { context, page, errors } = await open( browser, 1280 );

	// Ticker scrolls, pauses with the button.
	const pos = () =>
		page.$eval(
			'.anb-ticker__track',
			( el ) => new DOMMatrix( getComputedStyle( el ).transform ).m41
		);
	const p1 = await pos();
	await page.waitForTimeout( 700 );
	const p2 = await pos();
	check( p1 !== p2, 'Ticker: headlines scroll' );
	await page.click( '.anb-ticker__toggle' );
	check(
		( await page.getAttribute( '.anb-ticker__toggle', 'aria-pressed' ) ) ===
			'true',
		'Ticker: pause button sets aria-pressed'
	);
	// Let the compositor settle on the paused frame before measuring.
	await page.waitForTimeout( 250 );
	const p3 = await pos();
	await page.waitForTimeout( 500 );
	check( p3 === ( await pos() ), 'Ticker: paused ticker stops' );

	// Slider arrows must not cover the headline.
	const overlap = await page.evaluate( () => {
		const title = document.querySelector(
			'.anb-slide.is-active .anb-card__title'
		);
		return [ ...document.querySelectorAll( '.anb-slider__arrow' ) ].some(
			( arrow ) => {
				const a = arrow.getBoundingClientRect();
				const t = title.getBoundingClientRect();
				return (
					a.left < t.right &&
					a.right > t.left &&
					a.top < t.bottom &&
					a.bottom > t.top
				);
			}
		);
	} );
	check( ! overlap, 'Slider: arrows do not cover the headline' );

	// Slider next / dots.
	const activeIndex = () =>
		page.$$eval( '.anb-featured-news .anb-slide', ( s ) =>
			s.findIndex( ( el ) => el.classList.contains( 'is-active' ) )
		);
	check( ( await activeIndex() ) === 0, 'Slider: first slide active' );
	await page.click( '.anb-slider__next' );
	await page.waitForTimeout( 900 );
	check(
		( await activeIndex() ) === 1,
		'Slider: next arrow moves to slide 2'
	);
	await page.click( '.anb-slider__dot >> nth=2' );
	await page.waitForTimeout( 900 );
	check( ( await activeIndex() ) === 2, 'Slider: dot 3 moves to slide 3' );
	await page.focus( '.anb-slider__viewport' ).catch( () => {} );

	// Load more.
	const latest = page.locator( '.anb-latest-news' ).first();
	const count = () => latest.locator( '.anb-items > *' ).count();
	const before = await count();
	await latest.locator( '.anb-load-more__button' ).click();
	await page
		.waitForFunction(
			( n ) =>
				document.querySelectorAll( '.anb-latest-news .anb-items > *' )
					.length > n,
			before,
			{ timeout: 5000 }
		)
		.catch( () => {} );
	const after = await count();
	check(
		after === before + 3,
		`Load more: adds the next 3 articles (${ before } → ${ after })`
	);
	const titles = await latest.locator( '.anb-card__title' ).allInnerTexts();
	check(
		new Set( titles ).size === titles.length,
		'Load more: no duplicated articles'
	);

	// Filter tab.
	const tab = latest.locator( '.anb-filter-tabs .anb-tab' ).nth( 2 );
	await tab.click();
	await page.waitForTimeout( 1200 );
	check(
		( await tab.getAttribute( 'aria-pressed' ) ) === 'true',
		'Filter tabs: clicked tab becomes pressed'
	);
	const tabTitles = await latest
		.locator( '.anb-card__title' )
		.allInnerTexts();
	check(
		tabTitles.length > 0 && tabTitles.length <= 3,
		`Filter tabs: shows the first page of that category (${ tabTitles.length })`
	);

	// Trending tabs.
	const tabs = page.locator( '.anb-trending-news [role="tab"]' );
	if ( await tabs.count() ) {
		await tabs.nth( 0 ).click();
		check(
			( await tabs.nth( 0 ).getAttribute( 'aria-selected' ) ) === 'true',
			'Trending: tab click selects it'
		);
		await tabs.nth( 0 ).press( 'ArrowRight' );
		check(
			( await tabs.nth( 1 ).getAttribute( 'aria-selected' ) ) === 'true',
			'Trending: arrow keys move between tabs'
		);
		const visiblePanels = await page.$$eval(
			'.anb-trending-news [role="tabpanel"]',
			( p ) => p.filter( ( el ) => ! el.hidden ).length
		);
		check( visiblePanels === 1, 'Trending: exactly one panel visible' );
	}

	// Video click-to-play.
	check(
		( await page.locator( '.anb-video-news iframe' ).count() ) === 0,
		'Video: no iframe before play'
	);
	await page.locator( '.anb-video__play' ).first().click();
	await page.waitForTimeout( 300 );
	const src = await page
		.locator( '.anb-video-news iframe' )
		.first()
		.getAttribute( 'src' )
		.catch( () => '' );
	check(
		/^https:\/\/www\.youtube-nocookie\.com\/embed\//.test( src || '' ),
		'Video: play inserts a youtube-nocookie iframe',
		src
	);

	// Gallery lightbox.
	await page.locator( '.anb-gallery__link' ).first().click();
	await page.waitForTimeout( 300 );
	const dialogOpen = () =>
		page.evaluate(
			() =>
				!! document.querySelector(
					'dialog.anb-lightbox[open], .anb-lightbox[open]'
				)
		);
	check( await dialogOpen(), 'Gallery: click opens the lightbox dialog' );
	const counter = () =>
		page
			.locator( '.anb-lightbox__counter' )
			.innerText()
			.catch( () => '' );
	const c1 = await counter();
	await page.keyboard.press( 'ArrowRight' );
	await page.waitForTimeout( 200 );
	const c2 = await counter();
	check(
		c1 !== c2,
		`Gallery: ArrowRight shows the next image (${ c1 } → ${ c2 })`
	);
	const focusInside = await page.evaluate(
		() => !! document.activeElement?.closest( '.anb-lightbox' )
	);
	check( focusInside, 'Gallery: focus is inside the lightbox' );
	await page.keyboard.press( 'Escape' );
	await page.waitForTimeout( 200 );
	check( ! ( await dialogOpen() ), 'Gallery: Escape closes the lightbox' );
	const focusBack = await page.evaluate(
		() =>
			!! document.activeElement?.closest(
				'.anb-gallery__link, .anb-photo-gallery'
			)
	);
	check( focusBack, 'Gallery: focus returns to the gallery' );

	check(
		errors.length === 0,
		'Interactions: no JavaScript errors',
		errors.join( ' | ' )
	);
	await context.close();

	// 3. Reduced motion: ticker does not scroll.
	const rm = await open( browser, 1024, { reducedMotion: 'reduce' } );
	const mode = await rm.page.getAttribute( '.anb-ticker', 'class' );
	check(
		/anb-mode-static/.test( mode ),
		'Reduced motion: ticker switches to static mode'
	);
	await rm.context.close();

	// 4. No-JS: content is still readable.
	const nojs = await browser.newContext( {
		javaScriptEnabled: false,
		viewport: { width: 375, height: 800 },
	} );
	const np = await nojs.newPage();
	await np.goto( url );
	const visibleTitles = await np.$$eval(
		'.anb-card__title a',
		( a ) => a.filter( ( el ) => el.offsetParent ).length
	);
	check(
		visibleTitles >= 10,
		`No JavaScript: article links still visible (${ visibleTitles })`
	);
	const nojsScroll = await np.evaluate(
		() =>
			document.documentElement.scrollWidth <=
			document.documentElement.clientWidth
	);
	check( nojsScroll, 'No JavaScript: no horizontal scroll at 375px' );
	await nojs.close();

	await browser.close();
	console.log( `\n${ passes } passed, ${ failures } failed` );
	process.exit( Math.min( failures, 255 ) );
} )();
