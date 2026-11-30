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

		// The server rendered the starting variation; catch up only if the picker has already changed.
		const picker = document.querySelector( `ks-variant-picker[data-product-id="${ this.dataset.productId }"]` );
		if ( picker?.lastChange ) {
			this.update( picker.lastChange.variation );
		}
	}

	disconnectedCallback() {
		this.listeners?.abort();
	}

	update( variation ) {
		const state = variation?.inventory?.state || '';
		const text = variation?.inventory?.text || '';

		// It's a live region: rewriting the same text would announce it again.
		if ( this.dataset.state !== state ) {
			this.dataset.state = state;
		}
		if ( this.textContent !== text ) {
			this.textContent = text;
		}
	}
}

if ( ! customElements.get( 'ks-product-inventory' ) ) {
	customElements.define( 'ks-product-inventory', KsProductInventory );
}
