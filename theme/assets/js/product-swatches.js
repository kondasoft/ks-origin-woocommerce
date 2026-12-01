/*
 * `<ks-product-swatches>`: interactive color/image swatches on product cards
 * (inc/product-swatches.php), adapted from Shopify KS Origin's `product-card.js`.
 *
 * Selecting a swatch clones its lazy `<template>` variation image into the card's Product Image
 * block and updates the card's title and "Select options" links to preselect that variation on the
 * product page.
 */

class KsProductSwatches extends HTMLElement {
	connectedCallback() {
		if ( this.isInitialized ) {
			return;
		}

		this.card = this.closest( '.wc-block-product' );
		if ( ! this.card ) {
			return;
		}

		this.listenerController = new AbortController();
		this.addEventListener( 'change', ( event ) => this.onChange( event ), {
			signal: this.listenerController.signal,
		} );

		this.isInitialized = true;
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.isInitialized = false;
	}

	onChange( event ) {
		const swatch = event.target instanceof Element ? event.target.closest( '[data-ks-card-swatch]' ) : null;
		if ( ! swatch ) {
			return;
		}

		this.updateImage( swatch );
		this.updateLinks( swatch.dataset.variantUrl );
	}

	updateImage( swatch ) {
		const imageBox = this.card.querySelector( '.wc-block-components-product-image' );
		const currentImage = imageBox?.querySelector( 'img:not(.ks-product-hover-image)' );
		const template = swatch.closest( '.ks-product-swatch-item' )?.querySelector( '[data-ks-card-swatch-image]' );
		const nextImage = template?.content.querySelector( 'img' )?.cloneNode( true );

		if ( ! currentImage || ! nextImage ) {
			return;
		}

		nextImage.className = currentImage.className;
		if ( currentImage.getAttribute( 'style' ) ) {
			nextImage.setAttribute( 'style', currentImage.getAttribute( 'style' ) );
		}
		if ( ! nextImage.alt && currentImage.alt ) {
			nextImage.alt = currentImage.alt;
		}

		currentImage.replaceWith( nextImage );
		imageBox.dataset.ksSwatchActive = 'true';
	}

	updateLinks( variantUrl ) {
		if ( ! variantUrl ) {
			return;
		}

		const titleLink = this.card.querySelector( '.wp-block-post-title a[href]' );
		if ( titleLink ) {
			titleLink.setAttribute( 'href', variantUrl );
		}

		const imageLink = this.card.querySelector( '.wc-block-components-product-image a[href]' );
		if ( imageLink ) {
			imageLink.setAttribute( 'href', variantUrl );
		}

		// Update "Select options" links, leaving AJAX simple-product add-to-cart links untouched.
		this.card.querySelectorAll( '.wp-block-woocommerce-product-button a[href]:not(.ajax_add_to_cart)' ).forEach( ( link ) => {
			link.setAttribute( 'href', variantUrl );
		} );
	}
}

if ( ! customElements.get( 'ks-product-swatches' ) ) {
	customElements.define( 'ks-product-swatches', KsProductSwatches );
}
