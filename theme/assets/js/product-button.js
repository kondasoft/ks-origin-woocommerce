/*
 * Add to cart on product cards: the Product Button block's button (WooCommerce's markup, styled in
 * blocks/woocommerce/product-button.css), in place of WooCommerce's script, which inc/scripts.php
 * removes with the Interactivity API it needs.
 *
 * Clicking adds the product through `KsCart` (assets/js/cart.js). The label then says how many are in
 * the cart ("2 in cart", WooCommerce's text from the block's context) with the block's slide, and
 * the block's "View cart" link appears. Labels also follow cart changes made elsewhere on the page,
 * such as the product page's Buy buttons. Variable products show a link to the product, which needs
 * no script.
 */

( function () {
	const BUTTON = '.wc-block-components-product-button__button.ajax_add_to_cart[data-product_id]';

	// The block's settings: `quantityToAdd` and `inTheCartText` ("### in cart").
	function getContext( button ) {
		try {
			return JSON.parse( button.closest( '[data-wp-context]' )?.dataset.wpContext || '{}' );
		} catch {
			return {};
		}
	}

	function setLabel( button, text ) {
		const label = button.querySelector( 'span' ) || button;

		if ( label.textContent.trim() === text ) {
			return;
		}

		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			label.textContent = text;
			return;
		}

		label.classList.add( 'wc-block-slide-out' );
		label.addEventListener(
			'animationend',
			() => {
				label.textContent = text;
				label.classList.replace( 'wc-block-slide-out', 'wc-block-slide-in' );
				label.addEventListener( 'animationend', () => label.classList.remove( 'wc-block-slide-in' ), { once: true } );
			},
			{ once: true }
		);
	}

	function showError( button, message ) {
		const block = button.closest( '.wc-block-components-product-button' );
		let error = block?.querySelector( '.ks-product-button-error' );

		if ( ! block ) {
			return;
		}

		if ( ! error ) {
			error = document.createElement( 'span' );
			error.className = 'ks-product-button-error';
			error.setAttribute( 'role', 'status' );
			block.append( error );
		}

		error.textContent = message;
		error.hidden = ! message;
	}

	// "2 in cart" on every card button for a product in the cart, and the "View cart" links.
	function syncWithCart( cart ) {
		const quantities = new Map();

		for ( const item of cart?.items || [] ) {
			const id = String( item.id );

			quantities.set( id, ( quantities.get( id ) || 0 ) + item.quantity );
		}

		document.querySelectorAll( BUTTON ).forEach( ( button ) => {
			const quantity = quantities.get( button.dataset.product_id ) || 0;
			const context = getContext( button );

			if ( quantity > 0 && context.inTheCartText ) {
				setLabel( button, context.inTheCartText.replace( '###', String( quantity ) ) );
			} else if ( context.addToCartText ) {
				setLabel( button, context.addToCartText );
			}

			const viewCart = button.parentElement.querySelector( '.added_to_cart' )?.parentElement;

			if ( viewCart ) {
				viewCart.hidden = 0 === quantity;
			}
		} );
	}

	document.addEventListener( 'click', async ( event ) => {
		const button = event.target instanceof Element ? event.target.closest( BUTTON ) : null;

		if ( ! button || ! window.KsCart || button.classList.contains( 'loading' ) ) {
			return;
		}

		event.preventDefault();

		const context = getContext( button );

		button.classList.add( 'loading' );
		button.setAttribute( 'aria-busy', 'true' );
		showError( button, '' );

		try {
			await window.KsCart.addItem( {
				id: Number( button.dataset.product_id ),
				quantity: Number( context.quantityToAdd ) || 1,
			} );
		} catch ( error ) {
			showError( button, error.message );
		} finally {
			button.classList.remove( 'loading' );
			button.setAttribute( 'aria-busy', 'false' );
		}
	} );

	document.addEventListener( 'ks-origin:cart-updated', ( event ) => syncWithCart( event.detail?.cart ) );
} )();
