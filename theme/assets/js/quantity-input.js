/*
 * `<ks-quantity-input>`: a number field with − and + buttons, adapted from Shopify KS Origin's
 * quantity input. The buttons step the field within its `min`, `max`, and `step` and fire `change`,
 * and turn off at the limits. Limits can change later (the Buy buttons set a variation's), so the
 * buttons follow the field's attributes. Styled in forms.css; used by the Buy buttons block.
 */

class KsQuantityInput extends HTMLElement {
	connectedCallback() {
		this.input = this.querySelector( 'input[type="number"]' );
		this.decrease = this.querySelector( '[data-ks-quantity-decrease]' );
		this.increase = this.querySelector( '[data-ks-quantity-increase]' );

		if ( ! this.input || ! this.decrease || ! this.increase ) {
			return;
		}

		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		this.decrease.addEventListener( 'click', () => this.step( -1 ), { signal } );
		this.increase.addEventListener( 'click', () => this.step( 1 ), { signal } );
		this.input.addEventListener( 'input', () => this.updateButtons(), { signal } );
		this.input.addEventListener( 'change', () => this.updateButtons(), { signal } );

		this.observer = new MutationObserver( () => this.updateButtons() );
		this.observer.observe( this.input, { attributes: true, attributeFilter: [ 'min', 'max', 'step' ] } );
		this.updateButtons();
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.observer?.disconnect();
	}

	step( direction ) {
		const previous = this.input.value;

		if ( direction > 0 ) {
			this.input.stepUp();
		} else {
			this.input.stepDown();
		}

		if ( this.input.value !== previous ) {
			this.input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}

		this.updateButtons();
	}

	updateButtons() {
		const value = Number( this.input.value );
		const min = '' === this.input.min ? -Infinity : Number( this.input.min );
		const max = '' === this.input.max ? Infinity : Number( this.input.max );

		this.decrease.disabled = value <= min;
		this.increase.disabled = value >= max;
	}
}

if ( ! customElements.get( 'ks-quantity-input' ) ) {
	customElements.define( 'ks-quantity-input', KsQuantityInput );
}
