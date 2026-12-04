/**
 * Extract a YouTube video id from common URL forms.
 * Mirrors Advercio\NewsBlocks\Blocks\Video_News::youtube_id() in PHP.
 *
 * @param {string} url URL.
 * @return {string} 11-character id or empty string.
 */
export function youtubeId( url ) {
	if ( typeof url !== 'string' ) {
		return '';
	}
	const match = url
		.trim()
		.match(
			/^(?:https?:)?\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/)|youtube-nocookie\.com\/embed\/|youtu\.be\/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$/
		);
	return match ? match[ 1 ] : '';
}

/**
 * Thumbnail URL for a YouTube id.
 *
 * @param {string} id Video id.
 * @return {string} URL.
 */
export function youtubeThumbnail( id ) {
	return id ? `https://i.ytimg.com/vi/${ id }/hqdefault.jpg` : '';
}
