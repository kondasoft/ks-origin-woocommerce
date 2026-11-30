/* Keep the inventory label in sync with this product's variation picker. */
class KsProductInventory extends HTMLElement {
	connectedCallback() {
		if ( ! this.dataset.productId ) {
			return;
		}

		this.listeners = new AbortController();
		document.addEventListener( 'ks-origin:variant-change', ( event ) => {
			if ( String( event.detail.productId ) === this.dataset.productId ) {
				this.update( event.detail.variation );
			}
		}, { signal: this.listeners.signal } );

		const picker = document.querySelector( `ks-variant-picker[data-product-id="${ this.dataset.productId }"]` );
		this.update( picker?.lastChange?.variation );
	}

	disconnectedCallback() {
		this.listeners?.abort();
	}

	update( variation ) {
		this.dataset.state = variation?.inventory?.state || '';
		this.textContent = variation?.inventory?.text || '';
	}
}

if ( ! customElements.get( 'ks-product-inventory' ) ) {
	customElements.define( 'ks-product-inventory', KsProductInventory );
}
