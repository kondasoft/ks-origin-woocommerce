/*
 * `<ks-quick-view>`: modal Quick View for variable product cards (inc/quick-view.php), adapted
 * from Shopify KS Origin's `quick-add.js`.
 *
 * Intercepts clicks on variable product card "Select options" buttons, lazily loads the PDP block
 * stylesheets and custom-element scripts on first open, fetches product markup from the theme's
 * Quick View REST endpoint (forwarding any `attribute_*` params from card swatches), and closes
 * cleanly when the shopper adds an item to the cart so `<ks-cart-drawer>` can open.
 */

class KsQuickView extends HTMLElement {
	connectedCallback() {
		if ( this.isInitialized ) {
			return;
		}

		this.dialog = this.querySelector( 'dialog' );
		this.content = this.querySelector( '[data-ks-quick-view-content]' );
		if ( ! this.dialog || ! this.content ) {
			return;
		}

		this.config = window.ksOriginQuickViewConfig || {};
		this.i18n = this.config.i18n || {};
		this.cache = new Map();
		this.assetsPromise = null;
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		document.addEventListener( 'click', ( event ) => this.onDocumentClick( event ), { signal } );
		document.addEventListener( 'ks-origin:cart-updated', ( event ) => this.onCartUpdated( event ), { signal } );
		this.dialog.addEventListener( 'close', () => this.onDialogClose(), { signal } );

		this.isInitialized = true;
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.requestController?.abort();
		this.isInitialized = false;
	}

	onDocumentClick( event ) {
		if (
			event.defaultPrevented ||
			0 !== event.button ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}

		const trigger =
			event.target instanceof Element
				? event.target.closest( '.wc-block-components-product-button__button.product_type_variable[data-product_id]' )
				: null;

		if ( ! trigger ) {
			return;
		}

		event.preventDefault();
		this.load( trigger, 0 === event.detail ? 'keyboard' : 'pointer' );
	}

	onCartUpdated( event ) {
		// Clear cached HTML when cart quantities change (stock/max quantity can shift).
		this.cache.clear();

		if ( 'add' === event.detail?.action && this.dialog.open ) {
			// Skip restoring focus to the card button when Cart drawer is about to open.
			this.skipReturnFocus = true;
			this.dialog.close();
		}
	}

	onDialogClose() {
		this.requestController?.abort();
		this.content.textContent = '';

		const shouldReturnFocus = ! this.skipReturnFocus;
		this.skipReturnFocus = false;

		if ( shouldReturnFocus && this.lastTrigger && document.contains( this.lastTrigger ) ) {
			this.lastTrigger.focus();
		}
		this.lastTrigger = null;
	}

	setTriggerLoading( trigger, isLoading ) {
		trigger.classList.toggle( 'loading', isLoading );
		trigger.setAttribute( 'aria-busy', isLoading ? 'true' : 'false' );
	}

	buildEndpointUrl( trigger ) {
		const productId = trigger.dataset.product_id;
		const endpoint = this.config.endpoint;
		if ( ! productId || ! endpoint ) {
			return '';
		}

		const url = new URL( `${ endpoint }${ encodeURIComponent( productId ) }`, window.location.origin );

		// Forward any `attribute_*` query parameters added when the shopper clicked a card swatch.
		if ( trigger.href ) {
			try {
				const linkUrl = new URL( trigger.href, window.location.origin );
				linkUrl.searchParams.forEach( ( value, key ) => {
					if ( key.startsWith( 'attribute_' ) && value ) {
						url.searchParams.set( key, value );
					}
				} );
			} catch {
				// Ignore malformed URLs.
			}
		}

		return url.toString();
	}

	ensureAssets() {
		if ( this.assetsPromise ) {
			return this.assetsPromise;
		}

		const styles = Array.isArray( this.config.styles ) ? this.config.styles : [];
		const scripts = Array.isArray( this.config.scripts ) ? this.config.scripts : [];

		const stylePromises = styles.map( ( entry ) => {
			if ( ! entry?.url ) {
				return Promise.resolve();
			}
			// Skip if WordPress already inlined or linked this block's stylesheet on the page.
			if (
				document.getElementById( `${ entry.id }-inline-css` ) ||
				document.getElementById( `${ entry.id }-css` ) ||
				document.querySelector( `link[data-ks-qv-style="${ entry.id }"]` )
			) {
				return Promise.resolve();
			}

			return new Promise( ( resolve ) => {
				const link = document.createElement( 'link' );
				link.rel = 'stylesheet';
				link.href = entry.url;
				link.dataset.ksQvStyle = entry.id;
				link.onload = () => resolve();
				link.onerror = () => resolve();
				document.head.appendChild( link );
			} );
		} );

		// Load scripts sequentially only for custom elements not yet defined on this page.
		const scriptPromise = scripts.reduce( ( chain, entry ) => {
			return chain.then( () => {
				if ( ! entry?.url ) {
					return;
				}
				if ( entry.element && customElements.get( entry.element ) ) {
					return;
				}
				if ( document.querySelector( `script[data-ks-qv-script="${ entry.element }"]` ) ) {
					return;
				}

				return new Promise( ( resolve ) => {
					const script = document.createElement( 'script' );
					script.src = entry.url;
					script.dataset.ksQvScript = entry.element || entry.url;
					script.onload = () => resolve();
					script.onerror = () => resolve();
					document.head.appendChild( script );
				} );
			} );
		}, Promise.resolve() );

		this.assetsPromise = Promise.all( [ ...stylePromises, scriptPromise ] );
		return this.assetsPromise;
	}

	async fetchProductHtml( url ) {
		if ( this.cache.has( url ) ) {
			return this.cache.get( url );
		}

		this.requestController?.abort();
		this.requestController = new AbortController();

		const response = await fetch( url, {
			headers: { Accept: 'application/json' },
			signal: this.requestController.signal,
		} );

		if ( ! response.ok ) {
			throw new Error( String( response.status ) );
		}

		const data = await response.json();
		if ( ! data || 'string' !== typeof data.html ) {
			throw new Error( 'Invalid Quick View response' );
		}

		this.cache.set( url, data.html );
		return data.html;
	}

	openDialog( trigger, openedBy ) {
		if ( typeof this.dialog.showModal !== 'function' ) {
			return;
		}

		this.lastTrigger = trigger;
		const body = this.content.closest( '.ks-dialog-body' );
		if ( body ) {
			body.scrollTop = 0;
		}

		if ( ! this.dialog.open ) {
			this.dialog.dataset.openedBy = openedBy;
			this.dialog.showModal();
		}
	}

	async load( trigger, openedBy ) {
		const url = this.buildEndpointUrl( trigger );
		if ( ! url ) {
			if ( trigger.href ) {
				window.location.assign( trigger.href );
			}
			return;
		}

		this.setTriggerLoading( trigger, true );

		try {
			const [ , html ] = await Promise.all( [
				this.ensureAssets(),
				this.fetchProductHtml( url ),
			] );

			this.content.innerHTML = html;
			this.openDialog( trigger, openedBy );
		} catch ( error ) {
			if ( 'AbortError' === error.name ) {
				return;
			}

			this.content.textContent = '';
			const msg = document.createElement( 'p' );
			msg.className = 'ks-quick-view-status';
			msg.setAttribute( 'role', 'alert' );
			msg.textContent = this.i18n.unavailable || 'Unable to load product options right now.';
			this.content.appendChild( msg );
			this.openDialog( trigger, openedBy );
		} finally {
			this.setTriggerLoading( trigger, false );
		}
	}
}

if ( ! customElements.get( 'ks-quick-view' ) ) {
	customElements.define( 'ks-quick-view', KsQuickView );
}
