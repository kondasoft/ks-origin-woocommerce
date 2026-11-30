/**
 * `<ks-sale-badge>`: keeps the product page's "Save 20%" badge (inc/product-price.php) in step with
 * the price beside it. WooCommerce swaps that price for the selected variation's; the badge looks up
 * the new price text in its `data-labels` map (price text → label) and hides when it finds none,
 * such as for a price range or a variation that isn't on sale.
 */
class KsSaleBadge extends HTMLElement {
	connectedCallback() {
		this.price = this.parentElement?.querySelector( '.wc-block-components-product-price' );

		try {
			this.labels = JSON.parse( this.dataset.labels || '{}' );
		} catch {
			this.labels = {};
		}

		if ( ! this.price || ! Object.keys( this.labels ).length ) {
			return;
		}

		this.observer = new MutationObserver( () => this.update() );
		this.observer.observe( this.price, { childList: true, subtree: true, characterData: true } );
		this.update();
	}

	disconnectedCallback() {
		this.observer?.disconnect();
	}

	update() {
		const label = this.labels[ KsSaleBadge.priceKey( this.price.textContent ) ];

		this.hidden = ! label;

		if ( label && this.textContent !== label ) {
			this.textContent = label;
		}
	}

	// Matches ks_origin_get_price_text_key() in PHP: the price's text without whitespace.
	static priceKey( text ) {
		return text.replace( /\s+/g, '' );
	}
}

if ( ! customElements.get( 'ks-sale-badge' ) ) {
	customElements.define( 'ks-sale-badge', KsSaleBadge );
}
