/**
 * Advercio Photo Gallery: lightbox built on the native <dialog> element
 * (focus trap and Escape handling come from the browser).
 */
import './style.scss';
import { initAll } from '../../utils/dom';

function format( template, current, total ) {
	return ( template || '%1$s / %2$s' )
		.replace( '%1$s', String( current ) )
		.replace( '%2$s', String( total ) );
}

function initGallery( el ) {
	const links = Array.from( el.querySelectorAll( '.anb-gallery__link' ) );
	if ( ! links.length || typeof window.HTMLDialogElement !== 'function' ) {
		return; // Without <dialog> support, links simply open the full image.
	}
	const labels = el.querySelector( '.anb-lightbox-labels' );
	const text = ( key, fallback ) =>
		( labels && labels.dataset[ key ] ) || fallback;

	const dialog = document.createElement( 'dialog' );
	dialog.className = 'anb-lightbox';
	dialog.setAttribute( 'aria-label', text( 'dialog', 'Image viewer' ) );
	dialog.innerHTML =
		'<div class="anb-lightbox__bar"><span class="anb-lightbox__counter" aria-live="polite"></span>' +
		'<button type="button" class="anb-lightbox__close"><span aria-hidden="true">&times;</span></button></div>' +
		'<div class="anb-lightbox__stage"><button type="button" class="anb-lightbox__prev"><span aria-hidden="true">&lsaquo;</span></button>' +
		'<img alt="" /><button type="button" class="anb-lightbox__next"><span aria-hidden="true">&rsaquo;</span></button></div>' +
		'<div class="anb-lightbox__caption"></div>';
	document.body.appendChild( dialog );

	const img = dialog.querySelector( 'img' );
	const caption = dialog.querySelector( '.anb-lightbox__caption' );
	const counter = dialog.querySelector( '.anb-lightbox__counter' );
	const close = dialog.querySelector( '.anb-lightbox__close' );
	const prev = dialog.querySelector( '.anb-lightbox__prev' );
	const next = dialog.querySelector( '.anb-lightbox__next' );
	close.setAttribute( 'aria-label', text( 'close', 'Close' ) );
	prev.setAttribute( 'aria-label', text( 'prev', 'Previous image' ) );
	next.setAttribute( 'aria-label', text( 'next', 'Next image' ) );
	if ( links.length < 2 ) {
		prev.hidden = true;
		next.hidden = true;
	}

	let index = 0;
	let opener = null;

	const show = ( i ) => {
		index = ( i + links.length ) % links.length;
		const link = links[ index ];
		img.src = link.href;
		img.alt = link.dataset.anbAlt || '';
		caption.textContent = '';
		if ( link.dataset.anbCaption ) {
			caption.appendChild(
				document.createTextNode( link.dataset.anbCaption )
			);
		}
		if ( link.dataset.anbCredit ) {
			const credit = document.createElement( 'span' );
			credit.className = 'anb-credit';
			credit.textContent = link.dataset.anbCredit;
			caption.appendChild( credit );
		}
		counter.textContent = format(
			text( 'counter', '' ),
			index + 1,
			links.length
		);
	};

	links.forEach( ( link, i ) => {
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			opener = link;
			show( i );
			document.documentElement.classList.add( 'anb-lightbox-open' );
			dialog.showModal();
			close.focus();
		} );
	} );

	prev.addEventListener( 'click', () => show( index - 1 ) );
	next.addEventListener( 'click', () => show( index + 1 ) );
	close.addEventListener( 'click', () => dialog.close() );
	dialog.addEventListener( 'close', () => {
		document.documentElement.classList.remove( 'anb-lightbox-open' );
		img.removeAttribute( 'src' );
		if ( opener ) {
			opener.focus();
		}
	} );
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target === dialog ) {
			dialog.close(); // Click on the backdrop area.
		}
	} );
	dialog.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'ArrowLeft' ) {
			show( index - 1 );
		} else if ( event.key === 'ArrowRight' ) {
			show( index + 1 );
		} else if ( event.key === 'Home' ) {
			show( 0 );
		} else if ( event.key === 'End' ) {
			show( links.length - 1 );
		}
	} );

	// Swipe on touch screens.
	let startX = null;
	img.addEventListener(
		'pointerdown',
		( event ) => ( startX = event.clientX )
	);
	img.addEventListener( 'pointerup', ( event ) => {
		if ( startX === null ) {
			return;
		}
		const delta = event.clientX - startX;
		startX = null;
		if ( Math.abs( delta ) > 40 ) {
			show( index + ( delta < 0 ? 1 : -1 ) );
		}
	} );
}

initAll( '.anb-photo-gallery[data-anb-lightbox]', initGallery );
