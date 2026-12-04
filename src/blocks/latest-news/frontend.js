/**
 * Advercio Latest News: "load more" button and category filter tabs.
 * Uses the public read-only endpoint GET /advercio-news-blocks/v1/latest.
 */
import './style.scss';
import { initAll } from '../../utils/dom';

function initLatest( el ) {
	const endpoint = el.dataset.anbEndpoint;
	const items = el.querySelector( '.anb-items' );
	if ( ! endpoint || ! items ) {
		return;
	}
	const button = el.querySelector( '.anb-load-more__button' );
	const wrap = button ? button.parentElement : null;
	const tabs = Array.from(
		el.querySelectorAll( '.anb-filter-tabs .anb-tab' )
	);
	const state = {
		page: 1,
		pages: parseInt( el.dataset.anbPages, 10 ) || 1,
		category: 0,
		busy: false,
	};

	const fetchPage = async ( page ) => {
		const url = new URL( endpoint, window.location.href );
		url.searchParams.set( 'page', String( page ) );
		url.searchParams.set( 'category', String( state.category ) );
		url.searchParams.set( 'query', el.dataset.anbQuery || '{}' );
		const response = await window.fetch( url.toString(), {
			credentials: 'same-origin',
			headers: { Accept: 'application/json' },
		} );
		if ( ! response.ok ) {
			throw new Error( String( response.status ) );
		}
		return response.json();
	};

	const syncButton = () => {
		if ( wrap ) {
			wrap.hidden = state.page >= state.pages;
		}
	};

	const setBusy = ( busy ) => {
		state.busy = busy;
		items.classList.toggle( 'is-loading', busy );
		items.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
		if ( button ) {
			button.disabled = busy;
			button.classList.toggle( 'is-loading', busy );
		}
	};

	if ( button ) {
		button.addEventListener( 'click', async () => {
			if ( state.busy ) {
				return;
			}
			setBusy( true );
			try {
				const data = await fetchPage( state.page + 1 );
				const before = items.children.length;
				// Markup is built and escaped by the plugin's own endpoint on this site.
				items.insertAdjacentHTML( 'beforeend', data.html || '' );
				state.page = data.page || state.page + 1;
				state.pages = data.pages || state.pages;
				const first = items.children[ before ];
				const link =
					first && first.querySelector( '.anb-card__title a' );
				if ( link ) {
					link.focus();
				}
			} catch {
				// Keep the button so the visitor can try again.
			}
			setBusy( false );
			syncButton();
		} );
	}

	tabs.forEach( ( tab ) => {
		tab.addEventListener( 'click', async () => {
			if ( state.busy || tab.getAttribute( 'aria-pressed' ) === 'true' ) {
				return;
			}
			tabs.forEach( ( t ) => {
				const active = t === tab;
				t.classList.toggle( 'is-active', active );
				t.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			state.category = parseInt( tab.dataset.anbCategory, 10 ) || 0;
			setBusy( true );
			try {
				const data = await fetchPage( 1 );
				items.innerHTML = data.html || '';
				state.page = 1;
				state.pages = data.pages || 1;
			} catch {
				// Leave the current articles in place.
			}
			setBusy( false );
			syncButton();
		} );
	} );

	syncButton();
}

initAll( '.anb-latest-news[data-anb-endpoint]', initLatest );
