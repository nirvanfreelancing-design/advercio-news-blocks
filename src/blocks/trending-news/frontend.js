/**
 * Advercio Trending News: period tabs (WAI-ARIA tabs pattern).
 */
import './style.scss';
import { initAll } from '../../utils/dom';

function initTabs( el ) {
	const tabs = Array.from( el.querySelectorAll( '[role="tab"]' ) );
	if ( tabs.length < 2 ) {
		return;
	}
	const select = ( tab, focus ) => {
		tabs.forEach( ( t ) => {
			const active = t === tab;
			t.classList.toggle( 'is-active', active );
			t.setAttribute( 'aria-selected', active ? 'true' : 'false' );
			t.tabIndex = active ? 0 : -1;
			const panel = el.ownerDocument.getElementById(
				t.getAttribute( 'aria-controls' )
			);
			if ( panel ) {
				panel.hidden = ! active;
			}
		} );
		if ( focus ) {
			tab.focus();
		}
	};
	tabs.forEach( ( tab, index ) => {
		tab.addEventListener( 'click', () => select( tab, false ) );
		tab.addEventListener( 'keydown', ( event ) => {
			let target = null;
			if ( event.key === 'ArrowRight' ) {
				target = tabs[ ( index + 1 ) % tabs.length ];
			} else if ( event.key === 'ArrowLeft' ) {
				target = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
			} else if ( event.key === 'Home' ) {
				target = tabs[ 0 ];
			} else if ( event.key === 'End' ) {
				target = tabs[ tabs.length - 1 ];
			}
			if ( target ) {
				event.preventDefault();
				select( target, true );
			}
		} );
	} );
}

initAll( '.anb-trending-news', initTabs );
