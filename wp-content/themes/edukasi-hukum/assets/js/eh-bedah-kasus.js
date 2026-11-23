/**
 * Progressive enhancement for the Bedah Kasus explorer.
 * Uses the public WordPress REST API; the server-rendered list remains usable
 * when JavaScript or the REST API is unavailable.
 */
( function () {
	'use strict';

	var config = window.ehCaseExplorer || {};
	var root = document.querySelector( '[data-eh-case-explorer]' );

	if ( ! root || ! config.casesEndpoint || ! window.fetch ) {
		return;
	}

	var form = root.querySelector( '[data-eh-case-search]' );
	var searchInput = root.querySelector( '[data-eh-search-input]' );
	var searchField = root.querySelector( '[data-eh-search-field]' );
	var statusSelect = root.querySelector( '[data-eh-status-filter]' );
	var filters = Array.prototype.slice.call( root.querySelectorAll( '[data-eh-field-filter]' ) );
	var featuredRegion = root.querySelector( '[data-eh-case-featured]' );
	var grid = root.querySelector( '[data-eh-case-grid]' );
	var emptyState = root.querySelector( '[data-eh-case-empty]' );
	var statusRegion = root.querySelector( '[data-eh-case-status]' );
	var pagination = root.querySelector( '[data-eh-case-pagination]' );
	var state = {
		field: Number( root.getAttribute( 'data-selected-field' ) || 0 ),
		status: Number( root.getAttribute( 'data-selected-status' ) || 0 ),
		search: searchInput ? searchInput.value.trim() : '',
		page: Number( root.getAttribute( 'data-current-page' ) || 1 )
	};
	var activeController = null;
	var requestSequence = 0;
	var searchTimer = null;

	/** Convert WordPress rendered HTML into safe plain text. */
	function plainText( value ) {
		var parser = new DOMParser();
		var documentValue = parser.parseFromString( value || '', 'text/html' );
		return ( documentValue.body.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	}

	/** Accept only same-origin URLs returned by this WordPress site. */
	function safeLocalUrl( value ) {
		try {
			var url = new URL( value, window.location.origin );
			return url.origin === window.location.origin ? url.href : '#';
		} catch ( error ) {
			return '#';
		}
	}

	function makeElement( tag, className, text ) {
		var element = document.createElement( tag );
		if ( className ) {
			element.className = className;
		}
		if ( typeof text === 'string' ) {
			element.textContent = text;
		}
		return element;
	}

	function caseTerms( item, taxonomy ) {
		var groups = item && item._embedded && item._embedded[ 'wp:term' ] ? item._embedded[ 'wp:term' ] : [];
		var result = [];
		groups.forEach( function ( group ) {
			(group || []).forEach( function ( term ) {
				if ( term && term.taxonomy === taxonomy ) {
					result.push( term );
				}
			} );
		} );
		return result;
	}

	function caseDate( value ) {
		var date = new Date( value );
		if ( Number.isNaN( date.getTime() ) ) {
			return '';
		}
		return new Intl.DateTimeFormat( 'id-ID', {
			day: 'numeric',
			month: 'long',
			year: 'numeric'
		} ).format( date );
	}

	function createMedia( item, title, featured ) {
		var mediaLink = makeElement( 'a', 'eh-case-card__media' );
		mediaLink.href = safeLocalUrl( item.link );
		mediaLink.setAttribute( 'aria-label', 'Baca analisis: ' + title );

		var media = item._embedded && item._embedded[ 'wp:featuredmedia' ] ? item._embedded[ 'wp:featuredmedia' ][ 0 ] : null;
		var imageUrl = media && media.source_url ? safeLocalUrl( media.source_url ) : '#';

		if ( media && imageUrl !== '#' ) {
			var image = makeElement( 'img', 'eh-case-card__image' );
			image.src = imageUrl;
			image.alt = media.alt_text || title;
			image.loading = featured ? 'eager' : 'lazy';
			image.decoding = 'async';
			mediaLink.appendChild( image );
		} else {
			var placeholder = makeElement( 'span', 'eh-case-card__placeholder' );
			placeholder.setAttribute( 'aria-hidden', 'true' );
			placeholder.appendChild( makeElement( 'span', 'eh-case-card__placeholder-mark', 'EH' ) );
			placeholder.appendChild( makeElement( 'span', 'eh-case-card__placeholder-label', 'Analisis kasus' ) );
			mediaLink.appendChild( placeholder );
		}

		return mediaLink;
	}

	function createCard( item, featured ) {
		var title = plainText( item.title && item.title.rendered );
		var excerpt = plainText( item.excerpt && item.excerpt.rendered );
		var terms = caseTerms( item, 'bidang_hukum' );
		var statuses = caseTerms( item, 'status_kasus' );
		var article = makeElement( 'article', featured ? 'eh-case-card eh-case-card--featured' : 'eh-case-card' );
		article.setAttribute( 'data-case-id', String( item.id ) );
		article.appendChild( createMedia( item, title, featured ) );

		var body = makeElement( 'div', 'eh-case-card__body' );
		var eyebrow = makeElement( 'div', 'eh-case-card__eyebrow' );
		if ( featured ) {
			eyebrow.appendChild( makeElement( 'span', 'eh-case-card__feature-mark', ( config.strings && config.strings.latest ) || 'Sorotan terbaru' ) );
		}
		terms.slice( 0, 2 ).forEach( function ( term ) {
			var tag = makeElement( 'span', 'eh-case-card__tag', term.name );
			eyebrow.appendChild( tag );
		} );
		if ( statuses.length ) {
			eyebrow.appendChild( makeElement( 'span', 'eh-case-card__status', statuses[ 0 ].name ) );
		}
		body.appendChild( eyebrow );

		var heading = makeElement( 'h3', 'eh-case-card__title' );
		var titleLink = makeElement( 'a', '', title );
		titleLink.href = safeLocalUrl( item.link );
		heading.appendChild( titleLink );
		body.appendChild( heading );

		if ( excerpt ) {
			body.appendChild( makeElement( 'p', 'eh-case-card__excerpt', excerpt ) );
		}

		var footer = makeElement( 'div', 'eh-case-card__footer' );
		var date = makeElement( 'time', 'eh-case-card__date', caseDate( item.date ) );
		date.dateTime = item.date || '';
		footer.appendChild( date );
		var read = makeElement( 'a', 'eh-case-card__read' );
		read.href = safeLocalUrl( item.link );
		read.appendChild( document.createTextNode( ( config.strings && config.strings.read ) || 'Baca analisis' ) );
		read.appendChild( makeElement( 'span', '', ' →' ) );
		footer.appendChild( read );
		body.appendChild( footer );
		article.appendChild( body );

		return article;
	}

	function renderPagination( totalPages, currentPage ) {
		pagination.replaceChildren();
		if ( totalPages < 2 ) {
			pagination.hidden = true;
			return;
		}

		pagination.hidden = false;
		for ( var page = 1; page <= totalPages; page += 1 ) {
			var link = makeElement( 'a', page === currentPage ? 'is-current' : '', String( page ) );
			link.href = makePageUrl( page );
			link.setAttribute( 'data-eh-case-page', String( page ) );
			if ( page === currentPage ) {
				link.setAttribute( 'aria-current', 'page' );
			}
			pagination.appendChild( link );
		}
	}

	function makePageUrl( page ) {
		var url = new URL( window.location.href );
		url.searchParams.set( 'eh_case_page', String( page ) );
		return url.href;
	}

	function updateUrl() {
		var url = new URL( window.location.href );
		if ( state.field ) {
			var activeFilter = filters.find( function ( filter ) {
				return Number( filter.getAttribute( 'data-term-id' ) ) === state.field;
			} );
			var fieldSlug = activeFilter ? new URL( activeFilter.href ).searchParams.get( 'eh_bidang' ) : '';
			if ( fieldSlug ) {
				url.searchParams.set( 'eh_bidang', fieldSlug );
			}
		} else {
			url.searchParams.delete( 'eh_bidang' );
		}

		if ( searchInput && state.search ) {
			url.searchParams.set( 'eh_case_search', state.search );
		} else {
			url.searchParams.delete( 'eh_case_search' );
		}

		if ( statusSelect && statusSelect.value ) {
			url.searchParams.set( 'eh_status', statusSelect.value );
		} else {
			url.searchParams.delete( 'eh_status' );
		}
		if ( state.page > 1 ) {
			url.searchParams.set( 'eh_case_page', String( state.page ) );
		} else {
			url.searchParams.delete( 'eh_case_page' );
		}
		window.history.replaceState( {}, '', url.href );
		if ( searchField ) {
			var fieldUrl = filters.find( function ( filter ) {
				return Number( filter.getAttribute( 'data-term-id' ) ) === state.field;
			} );
			searchField.value = fieldUrl ? new URL( fieldUrl.href ).searchParams.get( 'eh_bidang' ) || '' : '';
		}
	}

	function updateFilterState() {
		filters.forEach( function ( filter ) {
			var selected = Number( filter.getAttribute( 'data-term-id' ) ) === state.field;
			filter.classList.toggle( 'is-active', selected );
			if ( selected ) {
				filter.setAttribute( 'aria-current', 'true' );
			} else {
				filter.removeAttribute( 'aria-current' );
			}
		} );
	}

	function renderCases( items, total, totalPages ) {
		featuredRegion.replaceChildren();
		grid.replaceChildren();

		var featured = null;
		var cards = items.slice();
		if ( state.page === 1 && cards.length ) {
			featured = cards.shift();
		}
		if ( featured ) {
			featuredRegion.hidden = false;
			featuredRegion.appendChild( createCard( featured, true ) );
		} else {
			featuredRegion.hidden = true;
		}

		cards.forEach( function ( item ) {
			grid.appendChild( createCard( item, false ) );
		} );

		var hasItems = items.length > 0;
		emptyState.hidden = hasItems;
		grid.hidden = ! hasItems;
		if ( statusRegion ) {
			statusRegion.textContent = hasItems
				? ( ( config.strings && config.strings.results ) || '%1$s dari %2$s kasus' ).replace( '%1$s', String( items.length ) ).replace( '%2$s', String( total ) )
				: ( config.strings && config.strings.noResults ) || 'Belum ada kasus yang sesuai.';
		}
		renderPagination( totalPages, state.page );
	}

	async function loadCases( fallbackUrl ) {
		requestSequence += 1;
		var thisRequest = requestSequence;
		if ( activeController ) {
			activeController.abort();
		}
		activeController = new AbortController();
		root.setAttribute( 'aria-busy', 'true' );
		if ( statusRegion ) {
			statusRegion.textContent = ( config.strings && config.strings.loading ) || 'Memuat kasus…';
		}

		var url = new URL( config.casesEndpoint, window.location.origin );
		url.searchParams.set( 'per_page', String( config.perPage || 10 ) );
		url.searchParams.set( 'page', String( state.page ) );
		url.searchParams.set( 'orderby', 'date' );
		url.searchParams.set( 'order', 'desc' );
		url.searchParams.set( '_embed', '1' );
		url.searchParams.set( '_fields', 'id,date,link,title,excerpt,featured_media,bidang_hukum,status_kasus,_embedded' );
		if ( state.search ) {
			url.searchParams.set( 'search', state.search );
		}
		if ( state.field ) {
			url.searchParams.set( 'bidang_hukum', String( state.field ) );
		}
		if ( state.status ) {
			url.searchParams.set( 'status_kasus', String( state.status ) );
		}

		try {
			var response = await fetch( url.href, {
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' },
				signal: activeController.signal
			} );
			if ( ! response.ok ) {
				throw new Error( 'REST request failed: ' + response.status );
			}
			var items = await response.json();
			if ( thisRequest !== requestSequence ) {
				return;
			}
			var total = Number( response.headers.get( 'X-WP-Total' ) || items.length );
			var totalPages = Number( response.headers.get( 'X-WP-TotalPages' ) || 1 );
			renderCases( items, total, totalPages );
			updateFilterState();
			updateUrl();
		} catch ( error ) {
			if ( error.name === 'AbortError' || thisRequest !== requestSequence ) {
				return;
			}
			if ( statusRegion ) {
				statusRegion.textContent = ( config.strings && config.strings.error ) || 'Filter interaktif tidak tersedia.';
			}
			if ( fallbackUrl ) {
				window.location.href = fallbackUrl;
			}
		} finally {
			if ( thisRequest === requestSequence ) {
				root.removeAttribute( 'aria-busy' );
			}
		}
	}

	filters.forEach( function ( filter ) {
		filter.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			state.field = Number( filter.getAttribute( 'data-term-id' ) || 0 );
			state.page = 1;
			loadCases( filter.href );
		} );
	} );

	if ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			state.search = searchInput ? searchInput.value.trim() : '';
			state.status = statusSelect && statusSelect.selectedOptions.length
				? Number( statusSelect.selectedOptions[ 0 ].getAttribute( 'data-term-id' ) || 0 )
				: 0;
			state.page = 1;
			loadCases( form.action + '?' + new URLSearchParams( new FormData( form ) ).toString() );
		} );
	}

	if ( searchInput ) {
		searchInput.addEventListener( 'input', function () {
			window.clearTimeout( searchTimer );
			searchTimer = window.setTimeout( function () {
				state.search = searchInput.value.trim();
				state.page = 1;
				loadCases();
			}, Number( config.searchDelay || 320 ) );
		} );
	}

	if ( statusSelect ) {
		statusSelect.addEventListener( 'change', function () {
			state.status = statusSelect.selectedOptions.length
				? Number( statusSelect.selectedOptions[ 0 ].getAttribute( 'data-term-id' ) || 0 )
				: 0;
			state.page = 1;
			loadCases();
		} );
	}

	if ( pagination ) {
		pagination.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( '[data-eh-case-page]' );
			if ( ! link ) {
				return;
			}
			event.preventDefault();
			state.page = Number( link.getAttribute( 'data-eh-case-page' ) || 1 );
			loadCases( link.href );
			root.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
		} );
	}

	window.addEventListener( 'popstate', function () {
		var url = new URL( window.location.href );
		var fieldSlug = url.searchParams.get( 'eh_bidang' ) || '';
		var fieldFilter = filters.find( function ( filter ) {
			return new URL( filter.href ).searchParams.get( 'eh_bidang' ) === fieldSlug && fieldSlug !== '';
		} );
		state.field = fieldFilter ? Number( fieldFilter.getAttribute( 'data-term-id' ) ) : 0;
		state.search = url.searchParams.get( 'eh_case_search' ) || '';
		state.page = Math.max( 1, Number( url.searchParams.get( 'eh_case_page' ) || 1 ) );
		if ( searchInput ) {
			searchInput.value = state.search;
		}
		var statusSlug = url.searchParams.get( 'eh_status' ) || '';
		if ( statusSelect ) {
			statusSelect.value = statusSlug;
			state.status = statusSelect.selectedOptions.length
				? Number( statusSelect.selectedOptions[ 0 ].getAttribute( 'data-term-id' ) || 0 )
				: 0;
		}
		updateFilterState();
		loadCases();
	} );
}() );
