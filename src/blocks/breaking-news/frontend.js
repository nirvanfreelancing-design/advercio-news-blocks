/**
 * Advercio Breaking News: scrolling and rotating ticker.
 */
import './style.scss';
import { initAll, prefersReducedMotion, setPauseButton } from '../../utils/dom';

function initTicker( el ) {
	const viewport = el.querySelector( '.anb-ticker__viewport' );
	const track = el.querySelector( '.anb-ticker__track' );
	if ( ! viewport || ! track || ! track.children.length ) {
		return;
	}
	const originals = Array.from( track.children );
	const toggle = el.querySelector( '.anb-ticker__toggle' );

	let mode = el.dataset.anbMode === 'static' ? 'static' : 'scroll';
	if ( mode === 'scroll' && prefersReducedMotion() ) {
		mode = 'static';
		el.classList.remove( 'anb-mode-scroll' );
		el.classList.add( 'anb-mode-static' );
	}
	let paused = false;
	let hovering = false;

	const setPaused = ( value ) => {
		paused = value;
		el.classList.toggle( 'is-paused', paused );
		setPauseButton( toggle, paused );
	};

	if ( toggle ) {
		toggle.hidden = false;
		toggle.addEventListener( 'click', () => setPaused( ! paused ) );
	}

	if ( mode === 'scroll' ) {
		const speed = Math.max( 10, parseInt( el.dataset.anbSpeed, 10 ) || 50 );
		const cloneOf = ( item ) => {
			const clone = item.cloneNode( true );
			clone.classList.add( 'is-clone' );
			clone.classList.remove( 'is-active' );
			clone.setAttribute( 'aria-hidden', 'true' );
			clone
				.querySelectorAll( 'a, button' )
				.forEach( ( link ) => link.setAttribute( 'tabindex', '-1' ) );
			return clone;
		};
		const build = () => {
			el.classList.remove( 'is-running' );
			track
				.querySelectorAll( '.is-clone' )
				.forEach( ( c ) => c.remove() );
			// First half: originals repeated until wider than the viewport.
			let half = track.scrollWidth;
			const width = viewport.clientWidth;
			let guard = 0;
			while ( half < width && guard < 20 ) {
				originals.forEach( ( item ) =>
					track.appendChild( cloneOf( item ) )
				);
				half = track.scrollWidth;
				guard++;
			}
			// Second half: an exact copy, so translateX(-50%) loops seamlessly.
			Array.from( track.children ).forEach( ( item ) =>
				track.appendChild( cloneOf( item ) )
			);
			el.style.setProperty(
				'--anb-ticker-duration',
				`${ Math.max( 5, half / speed ).toFixed( 2 ) }s`
			);
			el.classList.add( 'is-running' );
		};
		build();
		let resizeTimer;
		let lastWidth = viewport.clientWidth;
		window.addEventListener( 'resize', () => {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( () => {
				if ( viewport.clientWidth !== lastWidth ) {
					lastWidth = viewport.clientWidth;
					build();
				}
			}, 250 );
		} );
		return;
	}

	// Static mode: rotate one headline at a time.
	if ( originals.length < 2 ) {
		if ( toggle ) {
			toggle.hidden = true;
		}
		return;
	}
	const interval =
		Math.max( 2, parseInt( el.dataset.anbInterval, 10 ) || 5 ) * 1000;
	const pauseOnHover = el.classList.contains( 'anb-pause-on-hover' );
	let index = originals.findIndex( ( item ) =>
		item.classList.contains( 'is-active' )
	);
	index = index < 0 ? 0 : index;

	el.addEventListener( 'mouseenter', () => ( hovering = pauseOnHover ) );
	el.addEventListener( 'mouseleave', () => ( hovering = false ) );

	setInterval( () => {
		if (
			paused ||
			hovering ||
			document.hidden ||
			el.contains( el.ownerDocument.activeElement )
		) {
			return;
		}
		originals[ index ].classList.remove( 'is-active' );
		index = ( index + 1 ) % originals.length;
		originals[ index ].classList.add( 'is-active' );
	}, interval );
}

initAll( '.anb-ticker[data-anb-mode]', initTicker );
