/*
 * `<ks-cart>` (`KsCartElement`): shared interactive cart behavior for both the Cart page
 * (`ks-origin/cart`) and the Cart drawer (`<ks-cart-drawer>`, which extends `KsCartElement`).
 *
 * Handles quantity changes, item removal, per-row busy states, focus preservation across
 * Store API re-renders, and dismissible error alerts.
 */

class KsCartElement extends HTMLElement {
	connectedCallback() {
		this.itemsContainer = this.querySelector( '[data-ks-cart-items]' );
		this.alert = this.querySelector( '[data-ks-cart-alert]' );
		this.busyKeys = new Set();
		this.pendingFocus = null;

		this.listenerController = new AbortController();
		const { signal } = this.listenerController;

		this.addEventListener( 'click', ( event ) => this.onClick( event ), { signal } );
		this.addEventListener( 'change', ( event ) => this.onChange( event ), { signal } );
		this.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), { signal } );
		this.addEventListener( 'submit', ( event ) => this.onSubmit( event ), { signal } );
		document.addEventListener( 'ks-origin:cart-updated', ( event ) => this.onCartUpdated( event ), { signal } );
	}

	disconnectedCallback() {
		this.listenerController?.abort();
	}

	onKeydown( event ) {
		if ( 'Enter' !== event.key ) {
			return;
		}

		const input = event.target instanceof Element ? event.target.closest( '[data-ks-cart-quantity]' ) : null;
		if ( input ) {
			event.preventDefault();
			input.blur();
		}
	}

	async onClick( event ) {
		if ( ! ( event.target instanceof Element ) ) {
			return;
		}

		if ( event.target.closest( '[data-ks-cart-alert-close]' ) ) {
			this.clearAlert();
			return;
		}

		const removeCouponBtn = event.target.closest( '[data-ks-cart-coupon-remove]' );
		if ( removeCouponBtn ) {
			await this.handleRemoveCoupon( removeCouponBtn );
			return;
		}

		const removeBtn = event.target.closest( '[data-ks-cart-remove]' );
		if ( removeBtn ) {
			await this.handleRemove( removeBtn );
		}
	}

	async onSubmit( event ) {
		const couponForm = event.target instanceof Element ? event.target.closest( '[data-ks-cart-coupon-form]' ) : null;
		if ( ! couponForm ) {
			return;
		}

		event.preventDefault();
		await this.handleApplyCoupon( couponForm );
	}

	async onChange( event ) {
		const input = event.target instanceof Element ? event.target.closest( '[data-ks-cart-quantity]' ) : null;
		if ( ! input ) {
			return;
		}

		await this.handleQuantityChange( input );
	}

	async handleQuantityChange( input ) {
		if ( ! window.KsCart ) {
			return;
		}

		const key = input.dataset.cartItemKey || '';
		if ( ! key || this.busyKeys.has( key ) ) {
			return;
		}

		const previousValue = input.dataset.lastValue || input.defaultValue || '1';
		const raw = Number( input.value );

		if ( ! Number.isFinite( raw ) ) {
			this.revertInput( input, previousValue );
			return;
		}

		const quantity = Math.floor( raw );
		if ( String( quantity ) === previousValue ) {
			input.value = previousValue;
			return;
		}

		const row = input.closest( '.ks-cart-item' );

		if ( quantity <= 0 ) {
			this.pendingFocus = this.getRemoveFocusTarget( row );
		} else {
			this.pendingFocus = this.getQuantityFocusTarget( key );
		}

		this.setRowBusy( key, row, true );
		this.clearAlert();

		try {
			if ( quantity <= 0 ) {
				await window.KsCart.removeItem( key );
			} else {
				await window.KsCart.updateItem( key, quantity );
			}
		} catch ( error ) {
			this.pendingFocus = null;
			this.revertInput( input, previousValue );
			this.showAlert( error.message );
		} finally {
			this.setRowBusy( key, row, false );
		}
	}

	async handleRemove( button ) {
		if ( ! window.KsCart ) {
			return;
		}

		const key = button.dataset.cartItemKey || '';
		if ( ! key || this.busyKeys.has( key ) ) {
			return;
		}

		const row = button.closest( '.ks-cart-item' );
		this.pendingFocus = this.getRemoveFocusTarget( row );
		this.setRowBusy( key, row, true );
		this.clearAlert();

		try {
			await window.KsCart.removeItem( key );
		} catch ( error ) {
			this.pendingFocus = null;
			this.showAlert( error.message );
		} finally {
			this.setRowBusy( key, row, false );
		}
	}

	async handleApplyCoupon( form ) {
		if ( ! window.KsCart || this.couponBusy ) {
			return;
		}

		const input = form.querySelector( '[data-ks-cart-coupon-input]' );
		const code = ( input?.value || '' ).trim();

		if ( ! code ) {
			this.showCouponError( window.ksOriginCartConfig?.i18n?.couponRequired || 'Please enter a coupon code.' );
			input?.focus();
			return;
		}

		const details = form.closest( '[data-ks-cart-coupon]' );
		const submitBtn = form.querySelector( '[data-ks-cart-coupon-submit]' );

		this.couponBusy = true;
		this.pendingFocus = { focusId: 'coupon-input' };
		this.clearCouponError();
		this.setCouponBusy( details, submitBtn, true );

		try {
			await window.KsCart.applyCoupon( code );
			if ( input ) {
				input.value = '';
			}
		} catch ( error ) {
			this.pendingFocus = null;
			this.showCouponError( error.message );
			input?.focus();
		} finally {
			this.couponBusy = false;
			this.setCouponBusy( details, submitBtn, false );
		}
	}

	async handleRemoveCoupon( button ) {
		if ( ! window.KsCart || this.couponBusy ) {
			return;
		}

		const code = button.dataset.couponCode || '';
		if ( ! code ) {
			return;
		}

		const chip = button.closest( '.ks-cart-coupon-chip' );
		const sibling = chip?.nextElementSibling || chip?.previousElementSibling;
		const siblingCode = sibling?.dataset?.couponCode;
		const details = button.closest( '[data-ks-cart-coupon]' );
		const submitBtn = details?.querySelector( '[data-ks-cart-coupon-submit]' );

		this.couponBusy = true;
		this.pendingFocus = { focusId: siblingCode ? `coupon-remove-${ siblingCode }` : 'coupon-input' };
		this.clearCouponError();
		this.setCouponBusy( details, submitBtn, true );

		try {
			await window.KsCart.removeCoupon( code );
		} catch ( error ) {
			this.pendingFocus = null;
			this.showCouponError( error.message );
		} finally {
			this.couponBusy = false;
			this.setCouponBusy( details, submitBtn, false );
		}
	}

	setCouponBusy( details, submitBtn, busy ) {
		if ( details ) {
			if ( busy ) {
				details.setAttribute( 'aria-busy', 'true' );
			} else {
				details.removeAttribute( 'aria-busy' );
			}
		}

		if ( submitBtn ) {
			submitBtn.disabled = busy;
		}
	}

	showCouponError( message ) {
		const errorEl = this.querySelector( '[data-ks-cart-coupon-error]' );
		if ( ! errorEl ) {
			return;
		}

		errorEl.textContent = message || '';
		errorEl.hidden = ! message;
	}

	clearCouponError() {
		this.showCouponError( '' );
	}

	onCartUpdated( event ) {
		const cart = event.detail?.cart;
		if ( ! cart || ! window.KsCartRenderer ) {
			return;
		}

		this.clearAlert();
		this.clearCouponError();
		window.KsCartRenderer.render( this, cart );

		const errors = Array.isArray( cart.errors ) ? cart.errors : [];
		if ( errors.length > 0 && errors[ 0 ]?.message ) {
			this.showAlert( window.KsCart.decode( errors[ 0 ].message ) );
		}

		this.restoreFocus();
	}

	getQuantityFocusTarget( key ) {
		const active = document.activeElement;
		if ( active instanceof Element && this.contains( active ) ) {
			if ( active.matches( '[data-ks-quantity-increase]' ) ) {
				return { key, role: 'increase' };
			}
			if ( active.matches( '[data-ks-quantity-decrease]' ) ) {
				return { key, role: 'decrease' };
			}
		}
		return { key, role: 'input' };
	}

	getRemoveFocusTarget( row ) {
		const sibling = row?.nextElementSibling || row?.previousElementSibling;
		const siblingKey = sibling?.dataset?.cartItemKey;
		if ( siblingKey ) {
			return { focusId: `remove-${ siblingKey }` };
		}
		return { focusId: 'empty' };
	}

	restoreFocus() {
		if ( ! this.pendingFocus ) {
			return;
		}

		const target = this.pendingFocus;
		this.pendingFocus = null;

		let el = null;

		if ( target.key ) {
			const row = this.querySelector( `.ks-cart-item[data-cart-item-key="${ CSS.escape( target.key ) }"]` );
			if ( row ) {
				if ( 'increase' === target.role ) {
					el = row.querySelector( '[data-ks-quantity-increase]:not(:disabled)' );
				} else if ( 'decrease' === target.role ) {
					el = row.querySelector( '[data-ks-quantity-decrease]:not(:disabled)' );
				}
				if ( ! el ) {
					el = row.querySelector( '[data-ks-cart-quantity]' );
				}
			}
		} else if ( target.focusId ) {
			el = this.querySelector( `[data-ks-cart-focus="${ CSS.escape( target.focusId ) }"]` );
		}

		if ( ! el ) {
			el = this.querySelector( '[data-ks-cart-focus="empty"]' );
		}

		if ( el instanceof HTMLElement ) {
			el.focus();
		}
	}

	setRowBusy( key, row, busy ) {
		if ( busy ) {
			this.busyKeys.add( key );
		} else {
			this.busyKeys.delete( key );
		}

		if ( row && row.isConnected ) {
			if ( busy ) {
				row.setAttribute( 'aria-busy', 'true' );
			} else {
				row.removeAttribute( 'aria-busy' );
			}
		}
	}

	revertInput( input, value ) {
		input.value = value;
		input.dispatchEvent( new Event( 'input' ) );
	}

	showAlert( message ) {
		if ( ! this.alert ) {
			return;
		}

		if ( ! message ) {
			this.alert.replaceChildren();
			this.alert.hidden = true;
			return;
		}

		const text = document.createElement( 'span' );
		text.className = 'ks-cart-alert-message';
		text.textContent = message;

		const close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'ks-cart-alert-close';
		close.dataset.ksCartAlertClose = '';
		close.setAttribute( 'aria-label', window.ksOriginCartConfig?.i18n?.dismiss || 'Dismiss notice' );

		if ( window.KsCartRenderer ) {
			close.append(
				window.KsCartRenderer.createSvg( '0 0 24 24', 16, 16, '', [
					[
						'path',
						{
							d: 'M18 6 6 18M6 6l12 12',
							stroke: 'currentColor',
							'stroke-width': '1.75',
							'stroke-linecap': 'round',
							'stroke-linejoin': 'round',
						},
					],
				] )
			);
		} else {
			close.textContent = '×';
		}

		this.alert.replaceChildren( text, close );
		this.alert.hidden = false;
	}

	clearAlert() {
		this.showAlert( '' );
	}
}

window.KsCartElement = KsCartElement;

if ( ! customElements.get( 'ks-cart' ) ) {
	customElements.define( 'ks-cart', KsCartElement );
}
