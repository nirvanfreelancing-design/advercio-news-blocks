/**
 * Advercio Featured News: accessible, touch-friendly slider built on CSS scroll snapping.
 */
import './style.scss';
import { initAll, prefersReducedMotion, setPauseButton } from '../../utils/dom';

function initSlider( el ) {
	const viewport = el.querySelector( '.anb-slider__viewport' );
	const slides = Array.from( el.querySelectorAll( '.anb-slide' ) );
	if ( ! viewport || slides.length < 2 ) {
		return;
	}
	const dots = Array.from( el.querySelectorAll( '.anb-slider__dot' ) );
	const prev = el.querySelector( '.anb-slider__prev' );
	const next = el.querySelector( '.anb-slider__next' );
	const toggle = el.querySelector( '.anb-slider__toggle' );
	const reduce = prefersReducedMotion();
	let index = 0;

	const update = ( i ) => {
		index = i;
		slides.forEach( ( slide, n ) =>
			slide.classList.toggle( 'is-active', n === i )
		);
		dots.forEach( ( dot, n ) => {
			dot.classList.toggle( 'is-active', n === i );
			if ( n === i ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
		} );
	};

	const go = ( i ) => {
		const target = ( i + slides.length ) % slides.length;
		const rtl = window.getComputedStyle( viewport ).direction === 'rtl';
		const left = slides[ target ].offsetLeft - slides[ 0 ].offsetLeft;
		viewport.scrollTo( {
			left: rtl ? -Math.abs( left ) : left,
			behavior: reduce ? 'auto' : 'smooth',
		} );
		update( target );
	};

	// Keep indicators in sync with swipes and scrolling.
	if ( 'IntersectionObserver' in window ) {
		const observer = new window.IntersectionObserver(
			( entries ) => {
				entries.forEach( ( entry ) => {
					if (
						entry.isIntersecting &&
						entry.intersectionRatio >= 0.6
					) {
						update( slides.indexOf( entry.target ) );
					}
				} );
			},
			{ root: viewport, threshold: [ 0.6 ] }
		);
		slides.forEach( ( slide ) => observer.observe( slide ) );
	}

	if ( prev ) {
		prev.addEventListener( 'click', () => go( index - 1 ) );
	}
	if ( next ) {
		next.addEventListener( 'click', () => go( index + 1 ) );
	}
	dots.forEach( ( dot ) =>
		dot.addEventListener( 'click', () =>
			go( parseInt( dot.dataset.anbSlide, 10 ) || 0 )
		)
	);
	el.addEventListener( 'keydown', ( event ) => {
		if ( event.target.closest( 'input, textarea, select' ) ) {
			return;
		}
		if ( event.key === 'ArrowLeft' ) {
			go( index - 1 );
		} else if ( event.key === 'ArrowRight' ) {
			go( index + 1 );
		}
	} );

	// Autoplay: never for reduced-motion visitors; pauses on hover, focus and hidden tabs.
	if ( el.dataset.anbAutoplay === '1' && ! reduce ) {
		const delay =
			Math.max( 3, parseInt( el.dataset.anbInterval, 10 ) || 6 ) * 1000;
		let userPaused = false;
		let hover = false;
		setInterval( () => {
			if (
				userPaused ||
				hover ||
				document.hidden ||
				el.contains( el.ownerDocument.activeElement )
			) {
				return;
			}
			go( index + 1 );
		}, delay );
		el.addEventListener( 'mouseenter', () => ( hover = true ) );
		el.addEventListener( 'mouseleave', () => ( hover = false ) );
		if ( toggle ) {
			toggle.addEventListener( 'click', () => {
				userPaused = ! userPaused;
				setPauseButton( toggle, userPaused );
			} );
		}
	} else if ( toggle ) {
		toggle.hidden = true;
	}

	el.classList.add( 'is-ready' );
}

initAll( '.anb-slider', initSlider );
