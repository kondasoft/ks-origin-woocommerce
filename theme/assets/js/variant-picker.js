/*
 * `<ks-variant-picker>`: the `ks-origin/variant-picker` block (inc/variant-picker.php), adapted from
 * Shopify KS Origin's ProductVariantPicker.
 *
 * It finds the variation for the chosen options, slides the button groups' filled block onto the
 * chosen button, marks options that make no available variation with the options above them,
 * moves the options below a choice onto an available variation when the choice leaves none,
 * writes the choice into the product page's URL, updates the product price and SKU, and fires
 * `ks-origin:variant-change` on itself (it bubbles to the document):
 *
 *   detail: {
 *     productId: number,
 *     selected: { attribute_pa_color: 'blue', … },  // chosen options only
 *     complete: boolean,                            // every option chosen
 *     variation: { id, available, sku, inventory, priceHtml, minQuantity, maxQuantity } | null,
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
					this.selectAvailableAfter( event.target.closest( '[data-ks-option-group]' ) );
					this.update( true );
				}
			},
			{ signal: this.listenerController.signal }
		);

		// Wait a frame so elements defined after the picker hear its initial selection.
		this.frame = requestAnimationFrame( () => this.update( false ) );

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
		this.updateIndicators( fromShopper );
		this.updatePrice( variation );
		this.updateSku( variation );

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
	// Only slides when `animate` is true (a shopper change), never on initial load, font load, or resize.
	updateIndicators( animate = false ) {
		this.querySelectorAll( '[data-ks-button-group]' ).forEach( ( group ) => {
			const chosen = group.querySelector( '.ks-variant-picker-choice:has(input:checked)' );

			// Slide only from an existing selection. The first choice has no starting position.
			group.toggleAttribute( 'data-ks-indicator-ready', animate && !! chosen && group.hasAttribute( 'data-ks-active-indicator' ) );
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

	/**
	 * The choices in the option groups before a group (the options above it).
	 *
	 * @param {Object<string, string>} selected Chosen values.
	 * @param {number}                 index    Position of the group.
	 * @return {Object<string, string>}
	 */
	getSelectedBefore( selected, index ) {
		const before = {};

		for ( const group of this.groups.slice( 0, index ) ) {
			if ( group.dataset.field in selected ) {
				before[ group.dataset.field ] = selected[ group.dataset.field ];
			}
		}

		return before;
	}

	// Strikes through options that, with the choices above them, make no variation the shopper can
	// buy, like Shopify's `option_value.available`. Only earlier options count: a later choice never
	// crosses out an earlier option, since picking it moves the later options (selectAvailableAfter()).
	// With a "License" and a "Support" option where 3 stores comes only with 3 or 12 months,
	// "3 stores" stays open while "1 month" is chosen, and "1 month" is crossed out under "3 stores".
	updateAvailability( selected ) {
		this.groups.forEach( ( group, index ) => {
			const before = this.getSelectedBefore( selected, index );

			for ( const input of group.querySelectorAll( 'input[data-ks-option]' ) ) {
				const candidate = { ...before, [ group.dataset.field ]: input.value };
				const isAvailable = this.variations.some(
					( variation ) => variation.available && KsVariantPicker.fits( variation, candidate )
				);

				input.classList.toggle( 'is-unavailable', ! isAvailable );
			}
		} );
	}

	/**
	 * When the shopper's choice leaves the full selection with no available variation, moves the
	 * options after the changed group onto the first available variation that keeps the choices up to
	 * and including it, as a Shopify option value links to its first available variant.
	 *
	 * @param {HTMLElement|null} changedGroup The option group the shopper changed.
	 */
	selectAvailableAfter( changedGroup ) {
		const index = this.groups.indexOf( changedGroup );
		const selected = this.getSelected();

		if (
			index < 0 ||
			Object.keys( selected ).length < this.groups.length ||
			this.variations.some( ( variation ) => variation.available && KsVariantPicker.fits( variation, selected ) )
		) {
			return;
		}

		const kept = this.getSelectedBefore( selected, index + 1 );
		const variation = this.variations.find(
			( candidate ) => candidate.available && KsVariantPicker.fits( candidate, kept )
		);

		if ( ! variation ) {
			return;
		}

		for ( const group of this.groups.slice( index + 1 ) ) {
			// An empty variation value fits any choice, so that option keeps the shopper's choice.
			const value = variation.attributes[ group.dataset.field ] ?? '';

			if ( '' === value ) {
				continue;
			}

			const select = group.querySelector( 'select[data-ks-option]' );

			if ( select ) {
				select.value = value;
				continue;
			}

			const input = Array.from( group.querySelectorAll( 'input[data-ks-option]' ) ).find(
				( option ) => option.value === value
			);

			if ( input ) {
				input.checked = true;
			}
		}
	}

	// The Product Price block shows the variation's price, and the product's own (often a range,
	// in `data-ks-parent-price`) otherwise. The server already rendered the starting variation's
	// price, so prices whose text already matches stay untouched: the element is a live region.
	updatePrice( variation ) {
		for ( const block of document.querySelectorAll( `[data-ks-product-price="${ this.productId }"]` ) ) {
			const price = block.querySelector( '.wc-block-components-product-price' );
			const html = variation?.priceHtml || block.dataset.ksParentPrice;

			if ( ! price || ! html ) {
				continue;
			}

			const next = document.createElement( 'template' );
			next.innerHTML = html;

			if ( KsVariantPicker.priceKey( next.content.textContent ) !== KsVariantPicker.priceKey( price.textContent ) ) {
				price.replaceChildren( next.content );
			}
		}
	}

	// A price's text without whitespace, as ks_origin_get_price_text_key() in inc/product-price.php.
	static priceKey( text ) {
		return text.replace( /\s+/g, '' );
	}

	updateSku( variation ) {
		for ( const block of document.querySelectorAll( `[data-ks-product-sku="${ this.productId }"]` ) ) {
			const value = block.querySelector( '.sku' );
			if ( value ) {
				const sku = variation?.sku ?? block.dataset.parentSku;
				value.textContent = sku;
				block.hidden = ! sku;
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

if ( ! customElements.get( 'ks-variant-picker' ) ) {
	customElements.define( 'ks-variant-picker', KsVariantPicker );
}
