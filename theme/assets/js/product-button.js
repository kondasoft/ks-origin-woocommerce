/*
 * Add to cart on product cards: the Product Button block's button (WooCommerce's markup, styled in
 * blocks/woocommerce/product-button.css), in place of WooCommerce's script, which inc/scripts.php
 * removes with the Interactivity API it needs.
 *
 * Clicking adds the product through `KsCart` (assets/js/cart.js), which updates the header count
 * and opens `<ks-cart-drawer>`. Any WooCommerce error (such as out of stock) displays below the
 * button. Variable products render a link to the product, which needs no script.
 */

( function () {
	const BUTTON = '.wc-block-components-product-button__button.ajax_add_to_cart[data-product_id]';

	function getContext( button ) {
		try {
			return JSON.parse( button.closest( '[data-wp-context]' )?.dataset.wpContext || '{}' );
		} catch {
			return {};
		}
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
} )();
