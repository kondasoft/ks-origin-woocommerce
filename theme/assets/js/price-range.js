/**
 * `<ks-price-range>`: a price filter's From/To number fields and dual-thumb slider, kept in step.
 *
 * Dragging a thumb fills its number field (empty at the range's end, meaning "no limit"); typing a
 * price moves the thumb; the thumbs never cross, and each one's `min`/`max` stops at the other.
 * The range comes from `data-ks-price-min` and `data-ks-price-max`; when the filters script copies
 * new bounds over after a live update, the element re-syncs itself.
 *
 * It syncs on `input` and `change` before those events reach the document, so the filters script
 * (product-filters.js), which listens there, reads already-synced fields.
 */
class KsPriceRange extends HTMLElement {
	static get observedAttributes() {
		return [ 'data-ks-price-min', 'data-ks-price-max' ];
	}

	connectedCallback() {
		this.minInput = this.querySelector( '[data-ks-price-input="min"]' );
		this.maxInput = this.querySelector( '[data-ks-price-input="max"]' );
		this.minRange = this.querySelector( '[data-ks-range-type="min"]' );
		this.maxRange = this.querySelector( '[data-ks-range-type="max"]' );
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;
		const onEdit = ( event ) => {
			if ( 'number' === event.target.type || 'range' === event.target.type ) {
				this.sync( event.target.dataset.ksRangeType || null, 'range' === event.target.type );
			}
		};

		this.addEventListener( 'input', onEdit, { signal } );
		this.addEventListener( 'change', onEdit, { signal } );
		this.sync();
	}

	disconnectedCallback() {
		this.listenerController?.abort();
	}

	attributeChangedCallback() {
		if ( this.listenerController ) {
			this.sync();
		}
	}

	/**
	 * Clamps both values to the range, keeps them from crossing, and updates the slider.
	 *
	 * @param {string|null} activeRangeType    `min` or `max` when a thumb is being dragged.
	 * @param {boolean}     updateNumberInputs Whether to copy the dragged thumb's value to its field.
	 */
	sync( activeRangeType = null, updateNumberInputs = false ) {
		const { minInput, maxInput, minRange, maxRange } = this;

		if ( ! minInput || ! maxInput || ! minRange || ! maxRange ) {
			return;
		}

		const minAllowed = Number( this.dataset.ksPriceMin ) || 0;
		const maxAllowed = Number( this.dataset.ksPriceMax ) || 0;

		if ( maxAllowed <= minAllowed ) {
			return;
		}

		const parse = ( input, fallback ) => {
			const raw = input.value.trim();
			const parsed = Number( raw );

			return '' === raw || Number.isNaN( parsed ) ? fallback : parsed;
		};

		let minVal = parse( 'min' === activeRangeType ? minRange : minInput, minAllowed );
		let maxVal = parse( 'max' === activeRangeType ? maxRange : maxInput, maxAllowed );

		minVal = Math.min( Math.max( minVal, minAllowed ), maxAllowed );
		maxVal = Math.min( Math.max( maxVal, minAllowed ), maxAllowed );

		if ( minVal > maxVal ) {
			if ( 'min' === activeRangeType ) {
				maxVal = minVal;
			} else {
				minVal = maxVal;
			}
		}

		minRange.min = String( minAllowed );
		minRange.max = String( maxVal );
		minRange.value = String( minVal );

		maxRange.min = String( minVal );
		maxRange.max = String( maxAllowed );
		maxRange.value = String( maxVal );

		if ( updateNumberInputs && 'min' === activeRangeType ) {
			minInput.value = minVal <= minAllowed ? '' : String( minVal );
		}

		if ( updateNumberInputs && 'max' === activeRangeType ) {
			maxInput.value = maxVal >= maxAllowed ? '' : String( maxVal );
		}
	}
}

if ( ! customElements.get( 'ks-price-range' ) ) {
	customElements.define( 'ks-price-range', KsPriceRange );
}
