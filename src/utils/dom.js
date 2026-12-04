/**
 * Small DOM helpers shared by the front-end scripts.
 */

/**
 * Run a callback once the DOM is ready.
 *
 * @param {() => void} callback Callback.
 */
export function ready( callback ) {
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', callback, {
			once: true,
		} );
	} else {
		callback();
	}
}

/**
 * Initialise every element matching a selector once.
 *
 * @param {string}                    selector Selector.
 * @param {(el: HTMLElement) => void} init     Called with each element.
 */
export function initAll( selector, init ) {
	ready( () => {
		document.querySelectorAll( selector ).forEach( ( el ) => {
			if ( el.dataset.anbReady ) {
				return;
			}
			el.dataset.anbReady = '1';
			init( el );
		} );
	} );
}

/**
 * Whether the visitor prefers reduced motion.
 *
 * @return {boolean} Preference.
 */
export function prefersReducedMotion() {
	return (
		typeof window.matchMedia === 'function' &&
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
	);
}

/**
 * Toggle a play/pause button's state.
 *
 * @param {HTMLElement} button Button with data-label-pause / data-label-play.
 * @param {boolean}     paused Paused state.
 */
export function setPauseButton( button, paused ) {
	if ( ! button ) {
		return;
	}
	button.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
	button.setAttribute(
		'aria-label',
		paused ? button.dataset.labelPlay : button.dataset.labelPause
	);
	const icon = button.querySelector( 'span' );
	if ( icon ) {
		icon.className = paused ? 'anb-icon-play' : 'anb-icon-pause';
	}
}
