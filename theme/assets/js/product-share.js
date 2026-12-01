/* Share the post or product permalink (with only the chosen variation's attributes on products). */
class KsProductShare extends HTMLElement {
	connectedCallback() {
		this.listeners = new AbortController();
		const options = { signal: this.listeners.signal };
		this.input = this.querySelector( 'input' );
		this.dialog = this.querySelector( 'dialog' );
		this.status = this.querySelector( '[role="status"]' );
		this.querySelector( '.ks-share-trigger' ).addEventListener( 'click', () => this.share(), options );
		this.querySelector( '[data-share-copy]' ).addEventListener( 'click', () => this.copy(), options );
	}

	disconnectedCallback() {
		this.listeners.abort();
	}

	async share() {
		const url = new URL( this.input.defaultValue );
		if ( this.dataset.productId ) {
			const picker = document.querySelector( `ks-variant-picker[data-product-id="${ this.dataset.productId }"][data-update-url]` );
			const selection = picker?.lastChange;
			const query = new URLSearchParams( location.search );
			if ( selection?.variation && Object.keys( selection.selected ).some( ( field ) => query.has( field ) ) ) {
				for ( const [ field, value ] of Object.entries( selection.selected ) ) {
					url.searchParams.set( field, value );
				}
			}
		}

		if ( navigator.share ) {
			try {
				await navigator.share( { title: this.dataset.title, url: url.href } );
				return;
			} catch ( error ) {
				if ( error.name === 'AbortError' ) {
					return;
				}
			}
		}

		this.input.value = url.href;
		this.status.textContent = '';
		this.dialog.showModal();
	}

	async copy() {
		try {
			await navigator.clipboard.writeText( this.input.value );
			this.status.textContent = this.dataset.copied;
		} catch {
			this.input.focus();
			this.input.select();
			this.status.textContent = this.dataset.manual;
		}
	}
}

if ( ! customElements.get( 'ks-product-share' ) ) {
	customElements.define( 'ks-product-share', KsProductShare );
}
