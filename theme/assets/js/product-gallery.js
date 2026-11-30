/*
 * `<ks-product-gallery>`: navigation for the `ks-origin/product-gallery` block, adapted from Shopify
 * KS Origin's ProductGallery: previous/next buttons, thumbnails, arrow keys on the focused stage,
 * touch swipes, the counter, and a screen reader status. The slide transition moves the track; the
 * fade transition is pure CSS on `.is-active`. On variable products it also shows the selected
 * variation's image (see watchVariationForm()).
 *
 * A custom element, so a gallery inserted later (a quick-add modal, markup loaded with fetch) sets
 * itself up. Other scripts, such as variation image switching, call `showImage( index )` or
 * `showImageById( attachmentId )` on the element.
 */

class KsProductGallery extends HTMLElement {
	connectedCallback() {
		this.stage = this.querySelector( '[data-ks-gallery-stage]' );
		this.track = this.querySelector( '[data-ks-gallery-track]' );
		this.slides = Array.from( this.querySelectorAll( '[data-ks-gallery-slide]' ) );
		this.thumbnailList = this.querySelector( '[data-ks-gallery-thumbnails]' );
		this.thumbnails = Array.from( this.querySelectorAll( '[data-ks-gallery-thumbnail]' ) );
		this.counter = this.querySelector( '[data-ks-gallery-counter]' );
		this.status = this.querySelector( '[data-ks-gallery-status]' );

		if ( ! this.stage || ! this.track || this.slides.length < 2 ) {
			return;
		}

		this.currentIndex = Math.max( 0, this.slides.findIndex( ( slide ) => slide.classList.contains( 'is-active' ) ) );
		this.thumbnailWindowStart = 0;
		this.swipe = null;
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		this.addEventListener( 'click', ( event ) => this.onClick( event ), { signal } );
		this.stage.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), { signal } );
		this.stage.addEventListener( 'pointerdown', ( event ) => this.onPointerDown( event ), { signal } );
		this.stage.addEventListener( 'pointerup', ( event ) => this.onPointerEnd( event ), { signal } );
		this.stage.addEventListener( 'pointercancel', ( event ) => this.onPointerEnd( event ), { signal } );

		if ( this.thumbnailList ) {
			this.resizeObserver = new ResizeObserver( () => this.scrollActiveThumbnail( false ) );
			this.resizeObserver.observe( this.thumbnailList );
		}

		this.watchVariationForm();
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.resizeObserver?.disconnect();
		this.formObserver?.disconnect();
		cancelAnimationFrame( this.variationFrame );
	}

	/*
	 * Variation images: follows the `attribute_*` fields of the nearest WooCommerce add-to-cart form,
	 * the Add to Cart + Options block (whose hidden fields its Interactivity API store updates) or the
	 * classic form (selects). These field names are WooCommerce's add-to-cart contract, unlike the
	 * blocks' private stores, which WooCommerce warns will change.
	 */
	watchVariationForm() {
		const data = this.querySelector( '[data-ks-gallery-variations]' );

		try {
			this.variations = data ? JSON.parse( data.textContent ) : [];
		} catch {
			this.variations = [];
		}

		if ( ! this.variations.length ) {
			return;
		}

		// The closest form that shares an ancestor with the gallery: the product page's, or the one
		// in the same quick-add modal.
		let ancestor = this.parentElement;
		let form = null;

		while ( ancestor && ! form ) {
			form = ancestor.querySelector( KsProductGallery.formSelector );
			ancestor = ancestor.parentElement;
		}

		if ( ! form ) {
			return;
		}

		this.variationForm = form;
		this.lastSelection = JSON.stringify( this.getSelectedAttributes() );

		// Native `change` covers selects; the block's choice chips update their hidden fields without
		// events, so their `aria-checked` changes stand in. Reads wait a frame for the store to render.
		const scheduleSync = () => {
			cancelAnimationFrame( this.variationFrame );
			this.variationFrame = requestAnimationFrame( () => this.syncVariationImage() );
		};

		form.addEventListener( 'change', scheduleSync, { signal: this.listenerController.signal } );
		this.formObserver = new MutationObserver( scheduleSync );
		this.formObserver.observe( form, { subtree: true, attributes: true, attributeFilter: [ 'aria-checked', 'value' ] } );
	}

	getSelectedAttributes() {
		const selected = {};

		this.variationForm.querySelectorAll( '[name^="attribute_"]' ).forEach( ( field ) => {
			if ( field.value ) {
				selected[ field.name ] = field.value;
			}
		} );

		return selected;
	}

	syncVariationImage() {
		if ( ! this.variationForm?.isConnected ) {
			return;
		}

		const selected = this.getSelectedAttributes();
		const selection = JSON.stringify( selected );

		// Unrelated form updates (quantity, validation) must not undo images the shopper browsed to.
		if ( selection === this.lastSelection ) {
			return;
		}

		this.lastSelection = selection;

		const imageId = KsProductGallery.matchVariationImage( this.variations, selected );

		if ( imageId ) {
			this.showImageById( imageId, false );
		}
	}

	/**
	 * Finds the image for an attribute selection: when every variation that fits the selection so far
	 * shares one image, that image. Mirrors ks_origin_match_product_gallery_variation_image() in PHP.
	 *
	 * @param {Array<{attributes: Object<string, string>, imageId: number}>} variations Variations.
	 * @param {Object<string, string>}                                         selected   Selected values.
	 * @return {number} Attachment ID, or 0.
	 */
	static matchVariationImage( variations, selected ) {
		const entries = Object.entries( selected );

		if ( ! entries.length ) {
			return 0;
		}

		let imageId = 0;

		for ( const variation of variations ) {
			const fits = entries.every( ( [ name, value ] ) => {
				const variationValue = variation.attributes[ name ] ?? '';

				return '' === variationValue || variationValue === value;
			} );

			if ( ! fits ) {
				continue;
			}

			if ( imageId && imageId !== variation.imageId ) {
				return 0;
			}

			imageId = variation.imageId;
		}

		return imageId;
	}

	onClick( event ) {
		if ( event.target.closest( '[data-ks-gallery-previous]' ) ) {
			this.showImage( this.currentIndex - 1 );
			return;
		}

		if ( event.target.closest( '[data-ks-gallery-next]' ) ) {
			this.showImage( this.currentIndex + 1 );
			return;
		}

		const thumbnail = event.target.closest( '[data-ks-gallery-thumbnail]' );

		if ( thumbnail ) {
			this.showImage( Number.parseInt( thumbnail.dataset.index, 10 ) );
		}
	}

	onKeydown( event ) {
		if ( event.target !== this.stage || ( 'ArrowLeft' !== event.key && 'ArrowRight' !== event.key ) ) {
			return;
		}

		event.preventDefault();
		this.showImage( 'ArrowRight' === event.key ? this.currentIndex + 1 : this.currentIndex - 1 );
	}

	// Touch and pen swipes; `touch-action: pan-y` on the stage leaves vertical scrolling to the page.
	onPointerDown( event ) {
		if ( ! event.isPrimary || 'mouse' === event.pointerType || event.target.closest( 'button, a, input, select, textarea, video[controls]' ) ) {
			return;
		}

		this.swipe = { id: event.pointerId, x: event.clientX, y: event.clientY };
		this.stage.setPointerCapture( event.pointerId );
	}

	onPointerEnd( event ) {
		if ( ! this.swipe || event.pointerId !== this.swipe.id ) {
			return;
		}

		const distanceX = event.clientX - this.swipe.x;
		const distanceY = event.clientY - this.swipe.y;

		this.swipe = null;

		if (
			'pointercancel' === event.type ||
			Math.abs( distanceX ) < KsProductGallery.swipeThreshold ||
			Math.abs( distanceX ) <= Math.abs( distanceY )
		) {
			return;
		}

		this.showImage( distanceX < 0 ? this.currentIndex + 1 : this.currentIndex - 1 );
	}

	showImage( index, announce = true ) {
		if ( ! this.slides || this.slides.length < 2 ) {
			return;
		}

		const nextIndex = ( index + this.slides.length ) % this.slides.length;
		const hasChanged = nextIndex !== this.currentIndex;
		const isJump = hasChanged && Math.abs( nextIndex - this.currentIndex ) > 1 && 'fade' !== this.dataset.transition;

		this.currentIndex = nextIndex;

		// Sliding past several photos (a variation change, a distant thumbnail, wrapping around) looks
		// busy, so only neighbours slide. Longer jumps move the track without a transition and fade
		// the new slide in, as in Shopify KS Origin (kondasoft/ks-origin#201).
		if ( isJump ) {
			this.track.classList.add( 'is-jumping' );
			this.track.style.transform = `translateX(-${ nextIndex * 100 }%)`;
			// Reading layout commits the transform before the transition is restored.
			void this.track.offsetWidth;
			this.track.classList.remove( 'is-jumping' );
			this.fadeIn( this.slides[ nextIndex ] );
		} else {
			this.track.style.transform = `translateX(-${ nextIndex * 100 }%)`;
		}

		this.slides.forEach( ( slide, slideIndex ) => {
			const isActive = slideIndex === nextIndex;

			slide.classList.toggle( 'is-active', isActive );
			slide.inert = ! isActive;

			if ( isActive ) {
				slide.removeAttribute( 'aria-hidden' );
			} else {
				slide.setAttribute( 'aria-hidden', 'true' );
			}
		} );

		this.thumbnails.forEach( ( thumbnail, thumbnailIndex ) => {
			if ( thumbnailIndex === nextIndex ) {
				thumbnail.setAttribute( 'aria-current', 'true' );
			} else {
				thumbnail.removeAttribute( 'aria-current' );
			}
		} );

		if ( this.counter ) {
			this.counter.textContent = `${ nextIndex + 1 } / ${ this.slides.length }`;
		}

		if ( hasChanged ) {
			this.scrollActiveThumbnail( true );
		}

		if ( announce && hasChanged && this.status ) {
			this.status.textContent = this.status.dataset.template
				.replace( '[index]', String( nextIndex + 1 ) )
				.replace( '[count]', String( this.slides.length ) );
		}
	}

	fadeIn( slide ) {
		slide.classList.remove( 'is-entering' );
		// Reading layout restarts the animation when the same slide fades in again.
		void slide.offsetWidth;
		slide.classList.add( 'is-entering' );
		slide.addEventListener( 'animationend', () => slide.classList.remove( 'is-entering' ), {
			once: true,
			signal: this.listenerController.signal,
		} );
	}

	/**
	 * Shows the slide for a WordPress attachment ID.
	 *
	 * @param {number|string} attachmentId Attachment ID.
	 * @param {boolean}       announce     Whether to update the screen reader status.
	 * @return {boolean} Whether the gallery has that image.
	 */
	showImageById( attachmentId, announce = true ) {
		const index = this.slides?.findIndex( ( slide ) => slide.dataset.imageId === String( attachmentId ) ) ?? -1;

		if ( index !== -1 ) {
			this.showImage( index, announce );
		}

		return index !== -1;
	}

	/*
	 * Keeps the active thumbnail visible with one neighbour showing on each side, so shoppers can
	 * see there is more to scroll to, and scrolls only when the active one would leave that window.
	 */
	scrollActiveThumbnail( animate ) {
		const list = this.thumbnailList;

		if ( ! list || list.scrollWidth <= list.clientWidth ) {
			return;
		}

		const item = this.thumbnails[ 0 ].parentElement;
		const gap = Number.parseFloat( getComputedStyle( list ).columnGap ) || 0;
		const visibleCount = Math.max( 1, Math.floor( ( list.clientWidth + gap ) / ( item.offsetWidth + gap ) ) );
		const lastIndex = this.thumbnails.length - 1;
		const maxWindowStart = Math.max( 0, this.thumbnails.length - visibleCount );
		const previousWindowStart = this.thumbnailWindowStart;

		if ( this.currentIndex <= this.thumbnailWindowStart ) {
			this.thumbnailWindowStart = this.currentIndex - 1;
		} else if ( this.currentIndex >= this.thumbnailWindowStart + visibleCount - 1 ) {
			this.thumbnailWindowStart = this.currentIndex < lastIndex
				? this.currentIndex - visibleCount + 2
				: this.currentIndex - visibleCount + 1;
		}

		this.thumbnailWindowStart = Math.max( 0, Math.min( this.thumbnailWindowStart, maxWindowStart ) );

		if ( animate && this.thumbnailWindowStart === previousWindowStart ) {
			return;
		}

		const firstVisible = this.thumbnails[ this.thumbnailWindowStart ].parentElement;

		list.scrollTo( {
			left: firstVisible.offsetLeft - list.firstElementChild.offsetLeft,
			behavior: animate ? 'smooth' : 'instant',
		} );
	}
}

KsProductGallery.swipeThreshold = 40;
KsProductGallery.formSelector = 'form.wc-block-add-to-cart-with-options, form.variations_form';

if ( ! customElements.get( 'ks-product-gallery' ) ) {
	customElements.define( 'ks-product-gallery', KsProductGallery );
}
