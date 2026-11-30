/*
 * `<ks-variant-picker>`: the `ks-origin/variant-picker` block (inc/variant-picker.php), adapted from
 * Shopify KS Origin's ProductVariantPicker.
 *
 * It finds the variation for the chosen options, slides the button groups' filled block onto the
 * chosen button, marks options that make no available variation, writes the choice into the
 * product page's URL, swaps the Product Price block's price, and fires `ks-origin:variant-change`
 * on itself (it bubbles to the document):
 *
 *   detail: {
 *     productId: number,
 *     selected: { attribute_pa_color: 'blue', … },  // chosen options only
 *     complete: boolean,                            // every option chosen
 *     variation: { id, available, priceHtml, minQuantity, maxQuantity } | null,
 *   }
 *
 * The buy buttons (assets/js/buy-buttons.js) and the product gallery follow it, matching on
 * `productId`. The latest detail stays on the element as `lastChange` for elements that connect later.
 */

class KsVariantPicker extends HTMLElement {
	connectedCallback() {
		this.groups = Array.from( this.querySelectorAll( '[data-ks-option-group]' ) );
		this.productId = Number( this.dataset.productId );

		try {
			this.variations = JSON.parse( this.querySelector( '[data-ks-variations]' )?.textContent || '[]' );
		} catch {
			this.variations = [];
		}

		if ( ! this.groups.length ) {
			return;
		}

		this.listenerController = new AbortController();
		this.addEventListener(
			'change',
			( event ) => {
				if ( event.target.matches( '[data-ks-option]' ) ) {
					this.update( true );
				}
			},
			{ signal: this.listenerController.signal }
		);

		// The first update waits a frame, so elements defined after this one hear it. The button
		// groups' sliding indicator starts animating only after that first placement.
		this.frame = requestAnimationFrame( () => {
			this.update( false );
			this.frame = requestAnimationFrame( () => {
				this.querySelectorAll( '[data-ks-button-group]' ).forEach( ( group ) => {
					group.dataset.ksIndicatorReady = '';
				} );
			} );
		} );

		// Buttons move when the picker's width changes or the fonts finish loading.
		this.resizeObserver = new ResizeObserver( () => this.updateIndicators() );
		this.resizeObserver.observe( this );
		document.fonts?.ready.then( () => this.isConnected && this.updateIndicators() );
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.resizeObserver?.disconnect();
		cancelAnimationFrame( this.frame );
	}

	/**
	 * @return {Object<string, string>} Chosen values keyed by `attribute_*` field name.
	 */
	getSelected() {
		const selected = {};

		for ( const group of this.groups ) {
			const field = group.querySelector( 'select[data-ks-option], input[data-ks-option]:checked' );

			if ( field?.value ) {
				selected[ group.dataset.field ] = field.value;
			}
		}

		return selected;
	}

	/**
	 * Whether a variation fits the chosen values. An empty variation value fits any value.
	 *
	 * @param {Object}                 variation Variation.
	 * @param {Object<string, string>} selected  Chosen values.
	 * @return {boolean}
	 */
	static fits( variation, selected ) {
		return Object.entries( selected ).every( ( [ field, value ] ) => {
			const variationValue = variation.attributes[ field ] ?? '';

			return '' === variationValue || variationValue === value;
		} );
	}

	/**
	 * @param {Object<string, string>} selected Chosen values.
	 * @return {Object|null} The variation for a complete selection, or null.
	 */
	findVariation( selected ) {
		if ( Object.keys( selected ).length < this.groups.length ) {
			return null;
		}

		return this.variations.find( ( variation ) => KsVariantPicker.fits( variation, selected ) ) || null;
	}

	update( fromShopper ) {
		const selected = this.getSelected();
		const complete = Object.keys( selected ).length === this.groups.length;
		const variation = this.findVariation( selected );

		this.updateLegends();
		this.updateAvailability( selected );
		this.updateIndicators();
		this.updatePrice( variation );

		if ( fromShopper && this.hasAttribute( 'data-update-url' ) ) {
			this.updateUrl( selected );
		}

		this.lastChange = { productId: this.productId, selected, complete, variation };
		this.dispatchEvent( new CustomEvent( 'ks-origin:variant-change', { bubbles: true, detail: this.lastChange } ) );
	}

	// Swatch groups name the chosen swatch ("Color: Blue"), or just say "Color" until one is chosen.
	updateLegends() {
		for ( const group of this.groups ) {
			const legend = group.querySelector( '[data-ks-option-legend]' );
			const checked = group.querySelector( 'input[data-ks-option]:checked' );

			if ( ! legend ) {
				continue;
			}

			if ( ! checked ) {
				legend.textContent = legend.dataset.label;
				continue;
			}

			const [ before, after = '' ] = legend.dataset.template.split( '[value]' );
			const value = document.createElement( 'span' );

			value.className = 'ks-variant-picker-value';
			value.textContent = checked.dataset.label;
			legend.replaceChildren( before, value, after );
		}
	}

	// Moves each button group's filled block (CSS `::before`) onto its chosen button.
	updateIndicators() {
		this.querySelectorAll( '[data-ks-button-group]' ).forEach( ( group ) => {
			const chosen = group.querySelector( '.ks-variant-picker-choice:has(input:checked)' );

			if ( ! chosen ) {
				delete group.dataset.ksActiveIndicator;
				return;
			}

			group.style.setProperty( '--ks-active-left', `${ chosen.offsetLeft }px` );
			group.style.setProperty( '--ks-active-top', `${ chosen.offsetTop }px` );
			group.style.setProperty( '--ks-active-width', `${ chosen.offsetWidth }px` );
			group.style.setProperty( '--ks-active-height', `${ chosen.offsetHeight }px` );
			group.dataset.ksActiveIndicator = '';
		} );
	}

	// Strikes through options that, with the other choices, make no variation the shopper can buy.
	updateAvailability( selected ) {
		for ( const group of this.groups ) {
			for ( const input of group.querySelectorAll( 'input[data-ks-option]' ) ) {
				const candidate = { ...selected, [ group.dataset.field ]: input.value };
				const isAvailable = this.variations.some(
					( variation ) => variation.available && KsVariantPicker.fits( variation, candidate )
				);

				input.classList.toggle( 'is-unavailable', ! isAvailable );
			}
		}
	}

	// The Product Price block shows the variation's price, and its own (often a range) otherwise.
	updatePrice( variation ) {
		const prices = document.querySelectorAll(
			`[data-ks-product-price="${ this.productId }"] .wc-block-components-product-price`
		);

		for ( const price of prices ) {
			if ( ! KsVariantPicker.initialPrices.has( price ) ) {
				KsVariantPicker.initialPrices.set( price, price.innerHTML );
			}

			const html = variation?.priceHtml || KsVariantPicker.initialPrices.get( price );

			if ( price.innerHTML !== html ) {
				price.innerHTML = html;
			}
		}
	}

	updateUrl( selected ) {
		const url = new URL( window.location.href );

		for ( const group of this.groups ) {
			url.searchParams.delete( group.dataset.field );
		}

		for ( const [ field, value ] of Object.entries( selected ) ) {
			url.searchParams.set( field, value );
		}

		window.history.replaceState( window.history.state, '', url );
	}
}

// Each price element's server-rendered price, restored when no variation is chosen.
KsVariantPicker.initialPrices = new WeakMap();

if ( ! customElements.get( 'ks-variant-picker' ) ) {
	customElements.define( 'ks-variant-picker', KsVariantPicker );
}
