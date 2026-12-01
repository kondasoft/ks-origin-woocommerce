/*
 * `<ks-cart-drawer>`: slide-out cart drawer on storefront pages (inc/cart.php), adapted from
 * Shopify KS Origin's `cart-dialog`.
 *
 * Extends `KsCartElement` (cart-view.js) so quantity changes, item removal, error alerts, and focus
 * restoration work identically in the Cart drawer and the Cart page. Adds only the `<dialog>`
 * open/close lifecycle, header button toggle, initial Store API fetch, and auto-open on add-to-cart.
 */

class KsCartDrawer extends window.KsCartElement {
	connectedCallback() {
		this.dialog = this.querySelector( 'dialog' );
		if ( ! this.dialog ) {
			return;
		}

		super.connectedCallback();

		const { signal } = this.listenerController;

		document.addEventListener( 'click', ( event ) => this.onDocumentClick( event ), { signal } );
		this.dialog.addEventListener( 'close', () => this.onDialogClose(), { signal } );

		// Sync immediately if another script already fetched the cart before this element connected.
		if ( window.KsCart?.cart && window.KsCartRenderer ) {
			window.KsCartRenderer.render( this, window.KsCart.cart );
		}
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
		super.onCartUpdated( event );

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
		this.clearCouponError();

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
}

if ( ! customElements.get( 'ks-cart-drawer' ) ) {
	customElements.define( 'ks-cart-drawer', KsCartDrawer );
}
