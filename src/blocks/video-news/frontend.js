/**
 * Advercio Video News: load the player only when the visitor clicks play.
 */
import './style.scss';
import { initAll } from '../../utils/dom';

const ALLOWED_HOSTS = [ 'www.youtube-nocookie.com', 'player.vimeo.com' ];

function initVideos( el ) {
	el.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( '.anb-video__play[data-anb-embed]' );
		if ( ! link || ! el.contains( link ) ) {
			return;
		}
		let url;
		try {
			url = new URL( link.dataset.anbEmbed, window.location.href );
		} catch {
			return;
		}
		const provider = link.dataset.anbProvider;
		const sameOrigin = url.origin === window.location.origin;
		if ( url.protocol !== 'https:' && ! sameOrigin ) {
			return;
		}
		if (
			provider !== 'media' &&
			! ALLOWED_HOSTS.includes( url.hostname )
		) {
			return;
		}
		event.preventDefault();

		let player;
		if ( provider === 'media' ) {
			player = document.createElement( 'video' );
			player.src = url.toString();
			player.controls = true;
			player.autoplay = true;
			player.playsInline = true;
		} else {
			player = document.createElement( 'iframe' );
			player.src = url.toString();
			player.allow =
				'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			player.allowFullscreen = true;
			player.referrerPolicy = 'strict-origin-when-cross-origin';
			player.loading = 'eager';
		}
		player.title = link.dataset.anbTitle || '';
		link.replaceWith( player );
		player.focus();
	} );
}

initAll( '.anb-video-news', initVideos );
