/*
 * `<ks-cart-drawer>`: slide-out cart drawer on storefront pages (inc/cart.php), adapted from
 * Shopify KS Origin's `cart-dialog`.
 *
 * Uses the native `<dialog class="ks-dialog ks-drawer ks-drawer-right">` controller (dialog.js)
 * and renders its contents from WooCommerce's Store API through `KsCartRenderer` (cart-render.js):
 * - Clicking the header cart button (`[data-ks-cart-toggle]`) opens the drawer and fetches the
 *   latest cart via `KsCart.getCart()`.
 * - Adding an item from Buy buttons or product cards passes the `add-item` response through
 *   `ks-origin:cart-updated` and opens the drawer immediately without an extra network request.
 */

class KsCartDrawer extends HTMLElement {
	connectedCallback() {
		this.dialog = this.querySelector( 'dialog' );
		this.itemsContainer = this.querySelector( '[data-ks-cart-items]' );
		this.alert = this.querySelector( '[data-ks-cart-alert]' );

		if ( ! this.dialog ) {
			return;
		}

		this.listenerController = new AbortController();
		const { signal } = this.listenerController;

		document.addEventListener( 'click', ( event ) => this.onDocumentClick( event ), { signal } );
		document.addEventListener( 'ks-origin:cart-updated', ( event ) => this.onCartUpdated( event ), { signal } );
		this.dialog.addEventListener( 'close', () => this.onDialogClose(), { signal } );

		// Sync immediately if another script already fetched the cart before this element connected.
		if ( window.KsCart?.cart && window.KsCartRenderer ) {
			window.KsCartRenderer.render( this, window.KsCart.cart );
		}
	}

	disconnectedCallback() {
		this.listenerController?.abort();
	}

	async onDocumentClick( event ) {
		const trigger = event.target instanceof Element ? event.target.closest( '[data-ks-cart-toggle]' ) : null;
		if ( ! trigger ) {
			return;
		}

		event.preventDefault();
		this.open( {
			openedBy: 0 === event.detail ? 'keyboard' : 'pointer',
			trigger,
		} );

		await this.refresh();
	}

	onCartUpdated( event ) {
		const cart = event.detail?.cart;
		if ( ! cart || ! window.KsCartRenderer ) {
			return;
		}

		this.clearAlert();
		window.KsCartRenderer.render( this, cart );

		if ( 'add' === event.detail?.action && false !== event.detail?.openDrawer ) {
			this.open( { openedBy: 'pointer' } );
		}
	}

	open( { openedBy = 'pointer', trigger = null } = {} ) {
		if ( ! this.dialog || typeof this.dialog.showModal !== 'function' ) {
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
	}

	async refresh() {
		if ( ! window.KsCart || this.isRefreshing ) {
			return;
		}

		this.isRefreshing = true;
		this.clearAlert();

		if ( this.itemsContainer ) {
			this.itemsContainer.setAttribute( 'aria-busy', 'true' );
		}

		try {
			await window.KsCart.getCart();
		} catch ( error ) {
			this.showAlert( error.message );
		} finally {
			this.isRefreshing = false;
			if ( this.itemsContainer ) {
				this.itemsContainer.removeAttribute( 'aria-busy' );
			}
		}
	}

	onDialogClose() {
		this.setExpanded( false );
		this.clearAlert();

		if ( this.lastTrigger && document.contains( this.lastTrigger ) ) {
			this.lastTrigger.focus();
			this.lastTrigger = null;
		}
	}

	setExpanded( expanded ) {
		document.querySelectorAll( '[data-ks-cart-toggle]' ).forEach( ( el ) => {
			el.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		} );
	}

	showAlert( message ) {
		if ( ! this.alert ) {
			return;
		}

		this.alert.textContent = message;
		this.alert.hidden = ! message;
	}

	clearAlert() {
		this.showAlert( '' );
	}
}

if ( ! customElements.get( 'ks-cart-drawer' ) ) {
	customElements.define( 'ks-cart-drawer', KsCartDrawer );
}
