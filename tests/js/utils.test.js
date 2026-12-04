/**
 * Unit tests for editor utilities.
 */
import { describe, expect, it } from 'vitest';
import { youtubeId, youtubeThumbnail } from '../../src/utils/youtube';
import { moveItem, updateItem } from '../../src/utils/attributes';

describe( 'youtubeId', () => {
	it.each( [
		[ 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
		[ 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ' ],
		[ 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
		[ 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
		[ 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', '' ],
		[ 'https://youtu.be/abc', '' ],
		[ null, '' ],
	] )( '%s → %s', ( url, expected ) => {
		expect( youtubeId( url ) ).toBe( expected );
	} );

	it( 'builds thumbnail URLs only for ids', () => {
		expect( youtubeThumbnail( 'dQw4w9WgXcQ' ) ).toBe(
			'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'
		);
		expect( youtubeThumbnail( '' ) ).toBe( '' );
	} );
} );

describe( 'moveItem', () => {
	const list = [ 'a', 'b', 'c' ];

	it( 'moves without mutating', () => {
		expect( moveItem( list, 0, 2 ) ).toEqual( [ 'b', 'c', 'a' ] );
		expect( list ).toEqual( [ 'a', 'b', 'c' ] );
	} );

	it( 'ignores out-of-range targets', () => {
		expect( moveItem( list, 0, -1 ) ).toBe( list );
		expect( moveItem( list, 2, 3 ) ).toBe( list );
	} );
} );

describe( 'updateItem', () => {
	it( 'merges changes into one item only', () => {
		const list = [ { id: 1 }, { id: 2 } ];
		expect( updateItem( list, 1, { caption: 'x' } ) ).toEqual( [
			{ id: 1 },
			{ id: 2, caption: 'x' },
		] );
		expect( list[ 1 ] ).toEqual( { id: 2 } );
	} );
} );
