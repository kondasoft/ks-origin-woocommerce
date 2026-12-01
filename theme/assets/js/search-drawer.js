/*
 * `<ks-search-drawer>`: slide-out predictive search drawer (inc/search.php), adapted from Shopify
 * KS Origin's `predictive-search.js` and `search-dialog.liquid`.
 *
 * Owns `<dialog>` open/close lifecycle, debounced REST requests (`/wp-json/ks-origin/v1/search`),
 * in-memory query caching, skeleton/spinner loading state, safe DOM result rendering, and ARIA
 * combobox keyboard navigation.
 */

class KsSearchDrawer extends HTMLElement {
	connectedCallback() {
		if ( this.isInitialized ) {
			return;
		}

		this.dialog = this.querySelector( 'dialog' );
		this.form = this.querySelector( '.ks-search-form' );
		this.input = this.querySelector( '.ks-search-input' );
		this.resetButton = this.querySelector( '.ks-search-reset' );
		this.submitIcon = this.querySelector( '[data-ks-search-submit-icon]' );
		this.spinner = this.querySelector( '[data-ks-search-spinner]' );
		this.loading = this.querySelector( '[data-ks-search-loading]' );
		this.results = this.querySelector( '[data-ks-search-results]' );
		this.status = this.querySelector( '[data-ks-search-status]' );
		this.footer = this.querySelector( '[data-ks-search-footer]' );
		this.footerLabel = this.querySelector( '[data-ks-search-footer-label]' );

		if (
			! this.dialog ||
			! this.form ||
			! this.input ||
			! this.resetButton ||
			! this.submitIcon ||
			! this.spinner ||
			! this.loading ||
			! this.results ||
			! this.status ||
			! this.footer ||
			! this.footerLabel
		) {
			return;
		}

		this.config = window.ksOriginSearchConfig || {};
		this.i18n = this.config.i18n || {};
		this.cache = new Map();
		this.currentIndex = -1;
		this.searchVersion = 0;
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		document.addEventListener( 'click', ( event ) => this.onDocumentClick( event ), { signal } );
		this.dialog.addEventListener( 'close', () => this.onDialogClose(), { signal } );
		this.input.addEventListener( 'input', () => this.onInput(), { signal } );
		this.input.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), { signal } );
		this.form.addEventListener( 'reset', () => this.onReset(), { signal } );
		this.form.addEventListener( 'submit', ( event ) => this.onSubmit( event ), { signal } );

		this.isInitialized = true;
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.requestController?.abort();
		window.clearTimeout( this.inputTimer );
		this.isInitialized = false;
	}

	onDocumentClick( event ) {
		const trigger = event.target instanceof Element ? event.target.closest( '[data-ks-search-toggle]' ) : null;
		if ( ! trigger ) {
			return;
		}

		event.preventDefault();
		this.open( {
			openedBy: 0 === event.detail ? 'keyboard' : 'pointer',
			trigger,
		} );
	}

	open( { openedBy = 'pointer', trigger = null } = {} ) {
		if ( typeof this.dialog.showModal !== 'function' ) {
			return;
		}

		if ( trigger ) {
			this.lastTrigger = trigger;
		}

		if ( ! this.dialog.open ) {
			this.dialog.dataset.openedBy = openedBy;
			this.dialog.showModal();
			this.setExpanded( true );
		}

		window.requestAnimationFrame( () => this.input.focus() );
	}

	onDialogClose() {
		this.setExpanded( false );
		this.cancelPendingSearch();
		this.input.value = '';
		this.resetButton.hidden = true;
		this.clearResults();
		this.setLoading( false );

		if ( this.lastTrigger && document.contains( this.lastTrigger ) ) {
			this.lastTrigger.focus();
			this.lastTrigger = null;
		}
	}

	setExpanded( expanded ) {
		document.querySelectorAll( '[data-ks-search-toggle]' ).forEach( ( el ) => {
			el.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		} );
	}

	onInput() {
		const query = this.input.value.trim();

		this.cancelPendingSearch();
		this.resetButton.hidden = 0 === query.length;
		this.clearResults();
		this.setLoading( false );

		if ( ! query ) {
			return;
		}

		this.updateFooter( query );
		const searchVersion = this.searchVersion;

		this.inputTimer = window.setTimeout( () => this.fetchResults( query, searchVersion ), 250 );
	}

	onReset() {
		this.cancelPendingSearch();
		this.setLoading( false );

		window.requestAnimationFrame( () => {
			this.resetButton.hidden = true;
			this.clearResults();
			this.input.focus();
		} );
	}

	onSubmit( event ) {
		const query = this.input.value.trim();
		if ( ! query ) {
			event.preventDefault();
			this.input.focus();
			return;
		}

		this.input.value = query;
	}

	onKeydown( event ) {
		const options = this.getOptions();

		if ( 'ArrowDown' === event.key ) {
			if ( ! options.length ) {
				return;
			}
			event.preventDefault();
			const nextIndex = this.currentIndex < options.length - 1 ? this.currentIndex + 1 : 0;
			this.selectOption( nextIndex, options );
			return;
		}

		if ( 'ArrowUp' === event.key ) {
			if ( ! options.length ) {
				return;
			}
			event.preventDefault();
			const prevIndex = this.currentIndex > 0 ? this.currentIndex - 1 : options.length - 1;
			this.selectOption( prevIndex, options );
			return;
		}

		if ( 'Enter' === event.key && this.currentIndex >= 0 && options[ this.currentIndex ] ) {
			const link = options[ this.currentIndex ].querySelector( 'a[href]' );
			if ( link ) {
				event.preventDefault();
				window.location.assign( link.href );
			}
		}
	}

	cancelPendingSearch() {
		this.searchVersion += 1;
		window.clearTimeout( this.inputTimer );
		this.requestController?.abort();
		this.requestController = null;
	}

	clearResults() {
		this.currentIndex = -1;
		this.results.textContent = '';
		this.results.hidden = true;
		this.footer.hidden = true;
		this.status.textContent = '';
		this.input.setAttribute( 'aria-expanded', 'false' );
		this.input.removeAttribute( 'aria-activedescendant' );
	}

	updateFooter( query ) {
		const template = this.i18n.viewAll || 'Search for “%s”';
		this.footerLabel.textContent = template.replace( '%s', query );
		this.footer.hidden = false;
	}

	setLoading( isLoading ) {
		this.submitIcon.hidden = isLoading;
		this.spinner.hidden = ! isLoading;
		this.loading.hidden = ! isLoading;

		if ( isLoading ) {
			this.status.textContent = this.i18n.searching || 'Searching…';
		}
	}

	async fetchResults( query, searchVersion ) {
		const cacheKey = query.toLowerCase();
		if ( this.cache.has( cacheKey ) ) {
			this.renderResults( this.cache.get( cacheKey ) );
			return;
		}

		if ( ! this.config.endpoint ) {
			return;
		}

		this.setLoading( true );
		this.requestController = new AbortController();

		try {
			const url = new URL( this.config.endpoint, window.location.origin );
			url.searchParams.set( 'q', query );

			const response = await fetch( url.toString(), {
				headers: { Accept: 'application/json' },
				signal: this.requestController.signal,
			} );

			if ( ! response.ok ) {
				throw new Error( String( response.status ) );
			}

			const data = await response.json();

			if ( ! this.isConnected || this.searchVersion !== searchVersion ) {
				return;
			}

			this.cache.set( cacheKey, data );
			this.setLoading( false );
			this.renderResults( data );
		} catch ( error ) {
			if ( 'AbortError' === error.name || ! this.isConnected || this.searchVersion !== searchVersion ) {
				return;
			}

			this.setLoading( false );
			this.renderMessage( this.i18n.errorText || 'Search is temporarily unavailable.' );
		} finally {
			this.requestController = null;
		}
	}

	renderMessage( message ) {
		this.results.textContent = '';
		const empty = document.createElement( 'p' );
		empty.className = 'ks-search-empty';
		empty.textContent = message;
		this.results.appendChild( empty );
		this.results.hidden = false;
		this.status.textContent = message;
		this.input.setAttribute( 'aria-expanded', 'true' );
	}

	renderResults( data ) {
		const products = Array.isArray( data.products ) ? data.products : [];
		const categories = Array.isArray( data.categories ) ? data.categories : [];
		const posts = Array.isArray( data.posts ) ? data.posts : [];
		const pages = Array.isArray( data.pages ) ? data.pages : [];
		const totalCount = products.length + categories.length + posts.length + pages.length;

		this.currentIndex = -1;
		this.input.removeAttribute( 'aria-activedescendant' );
		this.results.textContent = '';

		if ( 0 === totalCount ) {
			const template = this.i18n.noResults || 'No results found for “%s”.';
			this.renderMessage( template.replace( '%s', data.query || this.input.value.trim() ) );
			return;
		}

		const content = document.createElement( 'div' );
		content.className = 'ks-search-content';

		if ( products.length ) {
			content.appendChild( this.buildProductsGroup( products ) );
		}

		if ( categories.length ) {
			content.appendChild(
				this.buildLinksGroup(
					'categories',
					this.i18n.categories || 'Categories',
					categories.map( ( term ) => ( { label: term.name, url: term.url } ) )
				)
			);
		}

		if ( posts.length ) {
			content.appendChild(
				this.buildLinksGroup(
					'posts',
					this.i18n.posts || 'Posts',
					posts.map( ( item ) => ( { label: item.title, url: item.url } ) )
				)
			);
		}

		if ( pages.length ) {
			content.appendChild(
				this.buildLinksGroup(
					'pages',
					this.i18n.pages || 'Pages',
					pages.map( ( item ) => ( { label: item.title, url: item.url } ) )
				)
			);
		}

		this.results.appendChild( content );
		this.results.hidden = false;
		this.input.setAttribute( 'aria-expanded', 'true' );

		if ( 1 === totalCount ) {
			this.status.textContent = this.i18n.oneResult || '1 result found';
		} else {
			this.status.textContent = ( this.i18n.resultsFound || '%d results found' ).replace( '%d', String( totalCount ) );
		}
	}

	buildProductsGroup( products ) {
		const group = document.createElement( 'div' );
		group.className = 'ks-search-group';

		const headingId = 'ks-search-group-products';
		const heading = document.createElement( 'h3' );
		heading.id = headingId;
		heading.className = 'ks-search-heading';
		heading.textContent = this.i18n.products || 'Products';
		group.appendChild( heading );

		const list = document.createElement( 'ul' );
		list.className = 'ks-search-product-list';
		list.setAttribute( 'role', 'group' );
		list.setAttribute( 'aria-labelledby', headingId );

		products.forEach( ( product, index ) => {
			const item = document.createElement( 'li' );
			item.id = `ks-search-option-product-${ index }`;
			item.className = 'ks-search-option ks-search-product-option';
			item.setAttribute( 'role', 'option' );
			item.setAttribute( 'aria-selected', 'false' );
			item.dataset.ksSearchOption = '';

			const card = document.createElement( 'article' );
			card.className = 'ks-search-product-card';

			const media = document.createElement( 'div' );
			media.className = 'ks-search-product-media';

			if ( product.image ) {
				const img = document.createElement( 'img' );
				img.className = 'ks-search-product-image';
				img.src = product.image;
				img.alt = '';
				img.width = 64;
				img.height = 64;
				img.loading = 'lazy';
				media.appendChild( img );
			} else {
				media.appendChild( this.buildPlaceholderIcon() );
			}

			const body = document.createElement( 'div' );
			body.className = 'ks-search-product-content';

			const title = document.createElement( 'h4' );
			title.className = 'ks-search-product-title';

			const link = document.createElement( 'a' );
			link.href = product.url;
			link.tabIndex = -1;
			link.textContent = product.title;
			title.appendChild( link );
			body.appendChild( title );

			if ( product.price ) {
				const price = document.createElement( 'p' );
				price.className = 'ks-search-product-price';

				const priceText = product.priceVaries
					? ( this.i18n.fromPrice || 'From %s' ).replace( '%s', product.price )
					: product.price;

				price.appendChild( document.createTextNode( priceText ) );

				if ( product.comparePrice ) {
					const compare = document.createElement( 's' );
					compare.textContent = product.comparePrice;
					price.appendChild( compare );
				}

				body.appendChild( price );
			}

			card.appendChild( media );
			card.appendChild( body );
			item.appendChild( card );
			list.appendChild( item );
		} );

		group.appendChild( list );
		return group;
	}

	buildLinksGroup( slug, label, items ) {
		const group = document.createElement( 'div' );
		group.className = 'ks-search-group';

		const headingId = `ks-search-group-${ slug }`;
		const heading = document.createElement( 'h3' );
		heading.id = headingId;
		heading.className = 'ks-search-heading';
		heading.textContent = label;
		group.appendChild( heading );

		const list = document.createElement( 'ul' );
		list.className = 'ks-search-list';
		list.setAttribute( 'role', 'group' );
		list.setAttribute( 'aria-labelledby', headingId );

		items.forEach( ( entry, index ) => {
			const item = document.createElement( 'li' );
			item.id = `ks-search-option-${ slug }-${ index }`;
			item.className = 'ks-search-option';
			item.setAttribute( 'role', 'option' );
			item.setAttribute( 'aria-selected', 'false' );
			item.dataset.ksSearchOption = '';

			const link = document.createElement( 'a' );
			link.className = 'ks-search-link';
			link.href = entry.url;
			link.tabIndex = -1;
			link.textContent = entry.label;

			item.appendChild( link );
			list.appendChild( item );
		} );

		group.appendChild( list );
		return group;
	}

	buildPlaceholderIcon() {
		const ns = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'width', '24' );
		svg.setAttribute( 'height', '24' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '1.5' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );

		const rect = document.createElementNS( ns, 'rect' );
		rect.setAttribute( 'width', '18' );
		rect.setAttribute( 'height', '18' );
		rect.setAttribute( 'x', '3' );
		rect.setAttribute( 'y', '3' );
		rect.setAttribute( 'rx', '2' );
		svg.appendChild( rect );

		const circle = document.createElementNS( ns, 'circle' );
		circle.setAttribute( 'cx', '9' );
		circle.setAttribute( 'cy', '9' );
		circle.setAttribute( 'r', '2' );
		svg.appendChild( circle );

		const path = document.createElementNS( ns, 'path' );
		path.setAttribute( 'd', 'm21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21' );
		svg.appendChild( path );

		return svg;
	}

	getOptions() {
		return Array.from( this.results.querySelectorAll( '[data-ks-search-option]' ) );
	}

	selectOption( index, options ) {
		options.forEach( ( option, i ) => {
			option.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
		} );

		this.currentIndex = index;
		const active = options[ index ];
		if ( active ) {
			this.input.setAttribute( 'aria-activedescendant', active.id );
			active.scrollIntoView( { block: 'nearest' } );
		}
	}
}

if ( ! customElements.get( 'ks-search-drawer' ) ) {
	customElements.define( 'ks-search-drawer', KsSearchDrawer );
}
