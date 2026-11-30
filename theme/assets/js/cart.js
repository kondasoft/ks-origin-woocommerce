/*
 * `KsCart`: the theme's cart actions, shared by its scripts (the Buy buttons now, product cards and a
 * cart drawer later). It adds items through WooCommerce's Store API (`cart/add-item`), keeps the
 * header's cart count (`[data-ks-cart-count]`, inc/header-blocks.php) in step, and fires
 * `ks-origin:cart-updated` on the document with the Store API's cart.
 *
 * Settings come from inc/scripts.php as `ksOriginCart`: the Store API URL and the nonce it requires
 * for changes. Each response carries a fresh nonce, which later requests use.
 */

class KsCart {
	/**
	 * Adds an item to the cart.
	 *
	 * @param {Object}                                    item           Item.
	 * @param {number}                                    item.id        Product or variation ID.
	 * @param {number}                                    item.quantity  Quantity.
	 * @param {Array<{attribute: string, value: string}>} item.variation Chosen options (`attribute_pa_color`).
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 * @throws {Error} With WooCommerce's message, such as an out-of-stock notice.
	 */
	static async addItem( item ) {
		return KsCart.request( 'cart/add-item', item );
	}

	static async request( path, body ) {
		const settings = window.ksOriginCart || {};
		const response = await fetch( `${ settings.storeApiUrl }${ path }`, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				Nonce: settings.nonce || '',
			},
			body: JSON.stringify( body ),
		} );

		const nonce = response.headers.get( 'Nonce' );

		if ( nonce ) {
			settings.nonce = nonce;
		}

		const data = await response.json().catch( () => null );

		if ( ! response.ok ) {
			throw new Error( KsCart.decode( data?.message ) || settings.errorText || 'Error' );
		}

		KsCart.updateCount( data.items_count );
		document.dispatchEvent( new CustomEvent( 'ks-origin:cart-updated', { detail: { cart: data } } ) );

		return data;
	}

	// Store API messages are HTML-escaped text, such as `You cannot add &quot;Bag&quot; …`.
	static decode( html ) {
		return html ? new DOMParser().parseFromString( html, 'text/html' ).body.textContent.trim() : '';
	}

	static updateCount( count ) {
		if ( ! Number.isInteger( count ) ) {
			return;
		}

		document.querySelectorAll( '[data-ks-cart-count]' ).forEach( ( badge ) => {
			badge.textContent = String( count );
			badge.dataset.ksCartCount = String( count );
			badge.hidden = 0 === count;

			// The cart link's name includes the count: "Cart (2 items)".
			const link = badge.closest( '[data-label-empty]' );

			if ( link ) {
				const label = 0 === count ? link.dataset.labelEmpty : ( 1 === count ? link.dataset.labelOne : link.dataset.labelOther );

				link.setAttribute( 'aria-label', label.replace( '%d', String( count ) ) );
			}
		} );
	}
}

window.KsCart = KsCart;
