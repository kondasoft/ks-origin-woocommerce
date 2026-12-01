/*
 * `KsCart`: the theme's shared Store API cart client (used by Buy buttons, product cards, the Cart
 * page, and the Cart drawer). It reads and updates the cart through WooCommerce's Store API
 * (`wc/store/v1/cart*`), keeps the header's cart count (`[data-ks-cart-count]`,
 * inc/header-blocks.php) in step, caches the latest cart on `KsCart.cart`, and fires
 * `ks-origin:cart-updated` on the document with `{ cart, action }`.
 *
 * Settings come from inc/scripts.php as `ksOriginCart`: the Store API URL and the nonce it requires
 * for changes. Each response carries a fresh nonce, which later requests use.
 */

class KsCart {
	/**
	 * Fetches the current cart from the Store API.
	 *
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 */
	static async getCart() {
		return KsCart.request( 'cart', null, { method: 'GET', action: 'get' } );
	}

	/**
	 * Adds an item to the cart.
	 *
	 * @param {Object}                                    item               Item.
	 * @param {number}                                    item.id            Product or variation ID.
	 * @param {number}                                    item.quantity      Quantity.
	 * @param {Array<{attribute: string, value: string}>} item.variation     Chosen options (`attribute_pa_color`).
	 * @param {Object}                                    options            Options.
	 * @param {boolean}                                   options.openDrawer Whether the Cart drawer should open.
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 * @throws {Error} With WooCommerce's message, such as an out-of-stock notice.
	 */
	static async addItem( item, { openDrawer = true } = {} ) {
		return KsCart.request( 'cart/add-item', item, { action: 'add', openDrawer } );
	}

	/**
	 * Updates the quantity of an existing cart line item.
	 *
	 * @param {string} key      Cart item key.
	 * @param {number} quantity New quantity (0 removes the item).
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 */
	static async updateItem( key, quantity ) {
		return KsCart.request( 'cart/update-item', { key, quantity }, { action: 'update' } );
	}

	/**
	 * Removes a line item from the cart.
	 *
	 * @param {string} key Cart item key.
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 */
	static async removeItem( key ) {
		return KsCart.request( 'cart/remove-item', { key }, { action: 'remove' } );
	}

	/**
	 * Applies a coupon code to the cart.
	 *
	 * @param {string} code Coupon code.
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 */
	static async applyCoupon( code ) {
		return KsCart.request( 'cart/apply-coupon', { code: String( code ?? '' ).trim() }, { action: 'apply-coupon' } );
	}

	/**
	 * Removes an applied coupon code from the cart.
	 *
	 * @param {string} code Coupon code.
	 * @return {Promise<Object>} The cart, as the Store API returns it.
	 */
	static async removeCoupon( code ) {
		return KsCart.request( 'cart/remove-coupon', { code: String( code ?? '' ).trim() }, { action: 'remove-coupon' } );
	}

	/**
	 * Sends a Store API request, refreshes the nonce, syncs the header count, and announces the
	 * updated cart.
	 *
	 * @param {string}      path            Endpoint path relative to `storeApiUrl`.
	 * @param {Object|null} body            JSON payload for write requests, or null for GET.
	 * @param {Object}      options         Request options.
	 * @param {string}      options.method  HTTP method (`GET` or `POST`).
	 * @param {string}      options.action  Action name attached to `ks-origin:cart-updated`.
	 * @return {Promise<Object>} Parsed Store API cart response.
	 */
	static async request( path, body = null, { method = 'POST', action = '', openDrawer = false } = {} ) {
		const settings = window.ksOriginCart || {};
		const headers = {};
		const options = {
			method,
			credentials: 'same-origin',
			cache: 'no-store',
			headers,
		};

		if ( 'GET' !== method ) {
			headers[ 'Content-Type' ] = 'application/json';
			headers.Nonce = settings.nonce || '';
			options.body = JSON.stringify( body ?? {} );
		}

		const response = await fetch( `${ settings.storeApiUrl }${ path }`, options );

		const nonce = response.headers.get( 'Nonce' );

		if ( nonce ) {
			settings.nonce = nonce;
		}

		const data = await response.json().catch( () => null );

		if ( ! response.ok ) {
			throw new Error( KsCart.decode( data?.message ) || settings.errorText || 'Error' );
		}

		KsCart.cart = data;
		KsCart.updateCount( data.items_count );
		document.dispatchEvent(
			new CustomEvent( 'ks-origin:cart-updated', { detail: { cart: data, action, openDrawer } } )
		);

		return data;
	}

	/**
	 * Formats a Store API minor-unit monetary amount using the currency metadata attached to Store
	 * API `totals` or `prices` objects.
	 *
	 * @param {string|number} amount   Integer amount in the currency's smallest unit (e.g. `"2499"`).
	 * @param {Object}        currency Store API object holding `currency_*` fields.
	 * @return {string} Formatted price string (e.g. `"$24.99"` or `"-€5,00"`).
	 */
	static formatMoney( amount, currency = {} ) {
		if ( null === amount || undefined === amount || '' === amount ) {
			return '';
		}

		const numeric = Number( amount );

		if ( ! Number.isFinite( numeric ) ) {
			return '';
		}

		const minorUnit = Number.isInteger( currency?.currency_minor_unit ) ? currency.currency_minor_unit : 2;
		const decimalSeparator = currency?.currency_decimal_separator ?? '.';
		const thousandSeparator = currency?.currency_thousand_separator ?? ',';
		const prefix = KsCart.decode( currency?.currency_prefix ?? '', { trim: false } );
		const suffix = KsCart.decode( currency?.currency_suffix ?? '', { trim: false } );

		const isNegative = numeric < 0;
		const abs = Math.round( Math.abs( numeric ) );

		let whole;
		let fraction = '';

		if ( minorUnit > 0 ) {
			const digits = String( abs ).padStart( minorUnit + 1, '0' );
			whole = digits.slice( 0, -minorUnit );
			fraction = digits.slice( -minorUnit );
		} else {
			whole = String( abs );
		}

		const groupedWhole = thousandSeparator
			? whole.replace( /\B(?=(\d{3})+(?!\d))/g, thousandSeparator )
			: whole;

		const numberText = fraction ? `${ groupedWhole }${ decimalSeparator }${ fraction }` : groupedWhole;

		return `${ isNegative ? '-' : '' }${ prefix }${ numberText }${ suffix }`;
	}

	// Store API messages and currency affixes can carry HTML entities (e.g. `&quot;`, `&euro;`).
	static decode( html, { trim = true } = {} ) {
		if ( ! html ) {
			return '';
		}

		const text = /[&<]/.test( html )
			? new DOMParser().parseFromString( html, 'text/html' ).body.textContent
			: String( html );

		return trim ? text.trim() : text;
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

KsCart.cart = null;
window.KsCart = KsCart;
