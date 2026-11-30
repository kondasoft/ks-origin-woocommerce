/*
 * `<ks-buy-buttons>`: the add-to-cart form of the `ks-origin/buy-buttons` block
 * (inc/buy-buttons.php), adapted from Shopify KS Origin's buy buttons.
 *
 * Submitting adds the product through `KsCart` (assets/js/cart.js) without leaving the page, then
 * says so below the button with a link to the cart, or goes to the cart when the store's "Redirect
 * to the cart page after successful addition" setting is on. WooCommerce's messages, such as not
 * enough stock, show in the same place.
 *
 * On variable products it follows the Variant picker (`ks-origin:variant-change`,
 * assets/js/variant-picker.js): it sets the form's `variation_id`, the quantity limits, and the
 * button ("Add to cart", "Sold out", or "Unavailable").
 */

class KsBuyButtons extends HTMLElement {
	connectedCallback() {
		this.form = this.querySelector( 'form' );
		this.variationInput = this.querySelector( '[data-ks-variation-id]' );
		this.button = this.querySelector( '[data-ks-add-to-cart]' );
		this.buttonText = this.querySelector( '[data-ks-add-to-cart-text]' );
		this.quantity = this.querySelector( '[data-ks-quantity]' );
		this.message = this.querySelector( '[data-ks-buy-message]' );

		if ( ! this.form || ! this.button ) {
			return;
		}

		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		this.form.addEventListener( 'submit', ( event ) => this.onSubmit( event ), { signal } );

		if ( ! this.variationInput ) {
			return;
		}

		document.addEventListener(
			'ks-origin:variant-change',
			( event ) => {
				if ( String( event.detail?.productId ) === this.dataset.productId ) {
					this.onVariantChange( event.detail );
				}
			},
			{ signal }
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

	/*
	 * Adding to the cart
	 */
	async onSubmit( event ) {
		if ( ! window.KsCart ) {
			return; // The form posts to WooCommerce as a plain form.
		}

		event.preventDefault();

		if ( this.busy || this.button.disabled ) {
			return;
		}

		// The picker's options belong to this form through their `form` attribute.
		const data = new FormData( this.form );
		const item = {
			id: Number( data.get( 'variation_id' ) || data.get( 'add-to-cart' ) ),
			quantity: Number( data.get( 'quantity' ) || 1 ),
			variation: [],
		};

		for ( const [ name, value ] of data ) {
			if ( name.startsWith( 'attribute_' ) ) {
				item.variation.push( { attribute: name, value: String( value ) } );
			}
		}

		this.setBusy( true );
		this.showMessage( '' );

		try {
			await window.KsCart.addItem( item );

			if ( this.hasAttribute( 'data-redirect-to-cart' ) ) {
				window.location.assign( this.dataset.cartUrl );
				return;
			}

			this.showMessage( this.dataset.addedText, false, true );
		} catch ( error ) {
			this.showMessage( error.message, true );
		} finally {
			this.setBusy( false );
		}
	}

	setBusy( isBusy ) {
		this.busy = isBusy;
		this.button.classList.toggle( 'is-loading', isBusy );
		this.button.setAttribute( 'aria-busy', String( isBusy ) );
	}

	/**
	 * Shows a status line below the button, or hides it when the text is empty.
	 *
	 * @param {string}  text         Message.
	 * @param {boolean} isError      Whether it reports a problem.
	 * @param {boolean} withCartLink Whether to add the "View cart" link.
	 */
	showMessage( text, isError = false, withCartLink = false ) {
		if ( ! this.message ) {
			return;
		}

		this.message.replaceChildren();
		this.message.hidden = ! text;
		this.message.classList.toggle( 'is-error', isError );

		if ( ! text ) {
			return;
		}

		this.message.append( text );

		if ( withCartLink ) {
			const link = document.createElement( 'a' );

			link.href = this.dataset.cartUrl;
			link.textContent = this.dataset.viewCartText;
			this.message.append( ' ', link );
		}
	}

	/*
	 * Variations
	 */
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
		( this.buttonText || this.button ).textContent = text;
		this.showMessage( '' );

		if ( this.quantity && variation ) {
			this.quantity.min = variation.minQuantity;

			if ( variation.maxQuantity ) {
				this.quantity.max = variation.maxQuantity;
			} else {
				this.quantity.removeAttribute( 'max' );
			}

			// Keep the chosen quantity within the new variation's limits.
			const quantity = Number( this.quantity.value );

			if ( quantity < variation.minQuantity || ( variation.maxQuantity && quantity > variation.maxQuantity ) ) {
				this.quantity.value = String( Math.min( Math.max( quantity, variation.minQuantity ), variation.maxQuantity || Infinity ) );
				this.quantity.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		}
	}
}

if ( ! customElements.get( 'ks-buy-buttons' ) ) {
	customElements.define( 'ks-buy-buttons', KsBuyButtons );
}
