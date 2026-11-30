/*
 * `<ks-buy-buttons>`: the add-to-cart form of the `ks-origin/buy-buttons` block
 * (inc/buy-buttons.php), adapted from Shopify KS Origin's buy buttons. On variable products it
 * follows the Variant picker (`ks-origin:variant-change`, assets/js/variant-picker.js): it sets the
 * form's `variation_id`, the quantity limits, and the button ("Add to cart", "Sold out", or
 * "Unavailable"). Simple products need no script.
 */

class KsBuyButtons extends HTMLElement {
	connectedCallback() {
		this.variationInput = this.querySelector( '[data-ks-variation-id]' );
		this.button = this.querySelector( '[data-ks-add-to-cart]' );
		this.quantity = this.querySelector( '[data-ks-quantity]' );

		if ( ! this.variationInput || ! this.button ) {
			return;
		}

		this.listenerController = new AbortController();
		document.addEventListener(
			'ks-origin:variant-change',
			( event ) => {
				if ( String( event.detail?.productId ) === this.dataset.productId ) {
					this.onVariantChange( event.detail );
				}
			},
			{ signal: this.listenerController.signal }
		);

		// A picker that announced its choice before this element connected keeps it.
		const picker = document.querySelector( `ks-variant-picker[data-product-id="${ this.dataset.productId }"]` );

		if ( picker?.lastChange ) {
			this.onVariantChange( picker.lastChange );
		}
	}

	disconnectedCallback() {
		this.listenerController?.abort();
	}

	onVariantChange( { complete, variation } ) {
		let text = this.dataset.addToCartText;

		if ( complete && ! variation ) {
			text = this.dataset.unavailableText;
		} else if ( variation && ! variation.available ) {
			text = this.dataset.soldOutText;
		}

		// An incomplete choice keeps the button enabled: the picker's required options explain what's missing.
		this.variationInput.value = variation?.available ? variation.id : '';
		this.button.disabled = complete && ! variation?.available;
		this.button.textContent = text;

		if ( this.quantity && variation ) {
			this.quantity.min = variation.minQuantity;

			if ( variation.maxQuantity ) {
				this.quantity.max = variation.maxQuantity;
			} else {
				this.quantity.removeAttribute( 'max' );
			}
		}
	}
}

if ( ! customElements.get( 'ks-buy-buttons' ) ) {
	customElements.define( 'ks-buy-buttons', KsBuyButtons );
}
