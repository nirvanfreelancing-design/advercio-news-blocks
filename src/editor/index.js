/**
 * Editor bundle: registers every Advercio News Blocks block.
 *
 * All blocks are dynamic (rendered by PHP), so save() returns null and markup
 * changes never cause block validation errors.
 */
import { registerBlockType } from '@wordpress/blocks';
import './editor.scss';

import * as breakingNews from '../blocks/breaking-news';
import * as featuredNews from '../blocks/featured-news';
import * as latestNews from '../blocks/latest-news';
import * as categoryNews from '../blocks/category-news';
import * as trendingNews from '../blocks/trending-news';
import * as newsGrid from '../blocks/news-grid';
import * as newsList from '../blocks/news-list';
import * as videoNews from '../blocks/video-news';
import * as photoGallery from '../blocks/photo-gallery';
import * as specialNews from '../blocks/special-news';
import * as advertisement from '../blocks/advertisement';
import * as sectionHeading from '../blocks/section-heading';

[
	breakingNews,
	featuredNews,
	latestNews,
	categoryNews,
	trendingNews,
	newsGrid,
	newsList,
	videoNews,
	photoGallery,
	specialNews,
	advertisement,
	sectionHeading,
].forEach( ( { metadata, settings } ) => {
	registerBlockType( metadata.name, {
		...metadata,
		...settings,
		save: () => null,
	} );
} );
