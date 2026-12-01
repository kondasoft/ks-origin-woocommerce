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

		this.viewer = this.querySelector( 'ks-product-gallery-viewer' );
		this.expandButton = this.querySelector( '[data-ks-viewer-open]' );

		// A single image still opens the full-screen viewer; navigation needs two or more.
		if ( ! this.stage || ! this.track || ( this.slides.length < 2 && ! this.viewer ) ) {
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

		if ( this.slides.length > 1 ) {
			this.watchVariationForm();
		}
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.resizeObserver?.disconnect();
		this.formObserver?.disconnect();
		cancelAnimationFrame( this.variationFrame );
	}

	/*
	 * Variation images: follows the theme's Variant picker through its `ks-origin:variant-change`
	 * event (assets/js/variant-picker.js), and otherwise the `attribute_*` fields of the nearest
	 * WooCommerce add-to-cart form, the Add to Cart + Options block (whose hidden fields its
	 * Interactivity API store updates) or the classic form (selects). These field names are
	 * WooCommerce's add-to-cart contract, unlike the blocks' private stores, which WooCommerce warns
	 * will change.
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

		document.addEventListener(
			'ks-origin:variant-change',
			( event ) => {
				if ( String( event.detail?.productId ) === this.dataset.productId ) {
					this.applySelection( event.detail.selected );
				}
			},
			{ signal: this.listenerController.signal }
		);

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

		this.applySelection( this.getSelectedAttributes() );
	}

	/**
	 * Shows the image for an attribute selection, when it changed and points to one image.
	 *
	 * @param {Object<string, string>} selected Selected values keyed by `attribute_*` field name.
	 */
	applySelection( selected ) {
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
		// The viewer's dialog sits inside the gallery; it handles its own clicks. Check
		// `this.contains( dialog )` so a parent dialog (such as Quick View) does not block clicks.
		const dialog = event.target.closest( 'dialog' );
		if ( dialog && this.contains( dialog ) ) {
			return;
		}

		if ( event.target.closest( '[data-ks-gallery-previous]' ) ) {
			this.showImage( this.currentIndex - 1 );
			return;
		}

		if ( event.target.closest( '[data-ks-gallery-next]' ) ) {
			this.showImage( this.currentIndex + 1 );
			return;
		}

		const expandButton = event.target.closest( '[data-ks-viewer-open]' );

		if ( expandButton ) {
			this.viewer?.open( expandButton, 0 !== event.detail );
			return;
		}

		const thumbnail = event.target.closest( '[data-ks-gallery-thumbnail]' );

		if ( thumbnail ) {
			this.showImage( Number.parseInt( thumbnail.dataset.index, 10 ) );
			return;
		}

		this.openViewerFromImage( event );
	}

	openViewerFromImage( event ) {
		if ( ! this.viewer || ! this.expandButton || ! event.target.closest( '[data-ks-gallery-slide]' ) ) {
			return;
		}

		// A touch swipe can still end in a click on the image, which must not open the viewer.
		if ( Math.hypot( event.clientX - this.pointerDownX, event.clientY - this.pointerDownY ) > 10 ) {
			return;
		}

		// The expand button stands in as the trigger, so focus returns to it when the viewer closes.
		this.viewer.open( this.expandButton, true );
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
		if ( ! event.isPrimary ) {
			return;
		}

		this.pointerDownX = event.clientX;
		this.pointerDownY = event.clientY;

		if ( 'mouse' === event.pointerType || this.slides.length < 2 || event.target.closest( 'button, a, input, select, textarea, video[controls]' ) ) {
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

/*
 * `<ks-product-gallery-viewer>`: the full-screen viewer inside the gallery's `<dialog>`, adapted from
 * Shopify KS Origin's ProductGalleryViewer. The gallery opens it on the image it shows; it preloads
 * that full-size image first (with a spinner on the trigger after 150ms), then shows the dialog.
 * Shoppers swipe or use the buttons, arrow keys, and thumbnails (which fade between images, whatever
 * the gallery's Transition setting), and click an image to zoom and pan.
 * `dialog.js` animates the close (button, Escape); on close the gallery shows the viewer's image.
 */
class KsProductGalleryViewer extends HTMLElement {
	connectedCallback() {
		this.dialog = this.closest( 'dialog' );
		this.gallery = this.closest( 'ks-product-gallery' );
		this.track = this.querySelector( '[data-ks-viewer-track]' );
		this.slides = Array.from( this.querySelectorAll( '[data-ks-viewer-slide]' ) );
		this.thumbnails = Array.from( this.querySelectorAll( '[data-ks-viewer-thumbnail]' ) );
		this.counter = this.querySelector( '[data-ks-viewer-counter]' );
		this.status = this.querySelector( '[data-ks-viewer-status]' );

		if ( ! this.dialog || ! this.track || ! this.slides.length ) {
			return;
		}

		this.currentIndex = 0;
		this.openRequest = 0;
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		this.addEventListener( 'click', ( event ) => this.onClick( event ), { signal } );
		this.addEventListener( 'pointermove', ( event ) => this.onPointerMove( event ), { signal } );
		this.dialog.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), { signal } );
		this.dialog.addEventListener( 'close', () => this.onClose(), { signal } );
		this.track.addEventListener( 'scroll', () => this.onScroll(), { passive: true, signal } );
		window.addEventListener( 'resize', () => this.onResize(), { signal } );
	}

	disconnectedCallback() {
		this.listenerController?.abort();
		this.openRequest += 1;
		this.cancelPreload();
		cancelAnimationFrame( this.scrollFrame );
		this.stopFade();
	}

	/*
	 * Opening
	 */
	async open( trigger, openedByPointer ) {
		if ( ! this.slides?.length || this.dialog.open || 'true' === trigger.getAttribute( 'aria-busy' ) ) {
			return;
		}

		const imageId = this.gallery?.querySelector( '[data-ks-gallery-slide].is-active' )?.dataset.imageId;
		const index = Math.max( 0, this.slides.findIndex( ( slide ) => slide.dataset.imageId === imageId ) );
		const image = this.slides[ index ].querySelector( 'img' );
		const requestId = ++this.openRequest;

		if ( image ) {
			this.preloadTrigger = trigger;
			this.loadingTimer = window.setTimeout( () => trigger.classList.add( 'is-loading' ), 150 );
			trigger.setAttribute( 'aria-busy', 'true' );
			image.loading = 'eager';
			this.preloadController = new AbortController();

			await Promise.race( [
				this.waitForImage( image, this.preloadController.signal ),
				new Promise( ( resolve ) => window.setTimeout( resolve, KsProductGalleryViewer.preloadTimeout ) ),
			] );

			if ( requestId !== this.openRequest ) {
				return;
			}

			this.cancelPreload();
		}

		if ( this.dialog.open || ! trigger.isConnected ) {
			return;
		}

		// A swipe or variation change may have moved the gallery while the image loaded.
		if ( this.gallery?.querySelector( '[data-ks-gallery-slide].is-active' )?.dataset.imageId !== imageId ) {
			this.open( trigger, openedByPointer );
			return;
		}

		this.returnFocus = trigger;
		this.setCurrent( index, false );
		this.dialog.dataset.openedBy = openedByPointer ? 'pointer' : 'keyboard';
		this.dialog.showModal();
		this.show( index, false );
	}

	async waitForImage( image, signal ) {
		if ( ! image.complete ) {
			await new Promise( ( resolve ) => {
				image.addEventListener( 'load', resolve, { once: true, signal } );
				image.addEventListener( 'error', resolve, { once: true, signal } );
			} );
		}

		try {
			await image.decode();
		} catch {
			// A failed decode still lets the browser display the loaded image.
		}
	}

	cancelPreload() {
		this.preloadController?.abort();
		window.clearTimeout( this.loadingTimer );
		this.preloadTrigger?.classList.remove( 'is-loading' );
		this.preloadTrigger?.removeAttribute( 'aria-busy' );
		this.preloadTrigger = null;
	}

	/*
	 * Closing: covers the close button, Escape, and script closes alike.
	 */
	onClose() {
		this.openRequest += 1;
		this.resetZoom();
		this.stopFade();
		cancelAnimationFrame( this.scrollFrame );
		this.gallery?.showImageById( this.slides[ this.currentIndex ].dataset.imageId, false );
		// An image click opens the viewer without focusing anything, so focus goes to the expand button.
		this.returnFocus?.focus( { preventScroll: true } );
	}

	/*
	 * Interaction
	 */
	onClick( event ) {
		if ( event.target.closest( '[data-ks-viewer-previous]' ) ) {
			this.show( this.currentIndex - 1 );
			return;
		}

		if ( event.target.closest( '[data-ks-viewer-next]' ) ) {
			this.show( this.currentIndex + 1 );
			return;
		}

		const thumbnail = event.target.closest( '[data-ks-viewer-thumbnail]' );

		if ( thumbnail ) {
			this.show( Number.parseInt( thumbnail.dataset.index, 10 ) );
			return;
		}

		const zoomButton = event.target.closest( '[data-ks-viewer-zoom]' );

		if ( zoomButton ) {
			this.toggleZoom( zoomButton, event );
		}
	}

	onKeydown( event ) {
		if ( ( 'ArrowLeft' !== event.key && 'ArrowRight' !== event.key ) || this.slides.length < 2 ) {
			return;
		}

		event.preventDefault();
		this.show( 'ArrowRight' === event.key ? this.currentIndex + 1 : this.currentIndex - 1 );
	}

	onResize() {
		if ( ! this.dialog.open ) {
			return;
		}

		this.resetZoom();
		this.show( this.currentIndex, false );
	}

	// Swipes scroll the track natively; the slide that settles in view becomes current.
	onScroll() {
		cancelAnimationFrame( this.scrollFrame );
		this.scrollFrame = requestAnimationFrame( () => {
			if ( ! this.track.clientWidth ) {
				return;
			}

			const index = Math.round( Math.abs( this.track.scrollLeft ) / this.track.clientWidth );

			if ( index !== this.currentIndex && this.slides[ index ] ) {
				this.setCurrent( index );
			}
		} );
	}

	onPointerMove( event ) {
		const frame = 'mouse' === event.pointerType && event.target.closest( '[data-ks-viewer-frame].is-zoomed' );

		if ( frame ) {
			this.panTo( frame, event.clientX, event.clientY );
		}
	}

	/*
	 * Slides: buttons, arrow keys, and thumbnails switch instantly and fade the new image in, which
	 * reads calmer than sliding a full-screen photo. Swipes still move with the finger (native scroll).
	 */
	show( index, animate = true ) {
		const nextIndex = ( index + this.slides.length ) % this.slides.length;
		const nextSlide = this.slides[ nextIndex ];
		const canAnimate = animate && ! KsProductGalleryViewer.prefersReducedMotion();

		this.resetZoom();
		this.stopFade();
		this.track.scrollTo( { left: nextSlide.offsetLeft, behavior: 'instant' } );

		if ( canAnimate ) {
			this.fadeIn( nextSlide );
		}

		this.setCurrent( nextIndex, canAnimate );
	}

	stopFade() {
		this.slides?.forEach( ( slide ) => slide.classList.remove( 'is-entering' ) );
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

	setCurrent( index, animate = ! KsProductGalleryViewer.prefersReducedMotion() ) {
		const hasChanged = index !== this.currentIndex;

		this.currentIndex = index;
		this.slides.forEach( ( slide, slideIndex ) => {
			slide.inert = slideIndex !== index;
		} );

		if ( this.counter ) {
			this.counter.textContent = `${ index + 1 } / ${ this.slides.length }`;
		}

		this.thumbnails.forEach( ( thumbnail, thumbnailIndex ) => {
			if ( thumbnailIndex === index ) {
				thumbnail.setAttribute( 'aria-current', 'true' );
				this.scrollThumbnailIntoView( thumbnail, animate );
			} else {
				thumbnail.removeAttribute( 'aria-current' );
			}
		} );

		if ( hasChanged && this.status ) {
			this.status.textContent = this.status.dataset.template
				.replace( '[index]', String( index + 1 ) )
				.replace( '[count]', String( this.slides.length ) );
		}
	}

	scrollThumbnailIntoView( thumbnail, animate ) {
		const list = thumbnail.closest( '[data-ks-viewer-thumbnails]' );

		if ( ! list || list.scrollWidth <= list.clientWidth ) {
			return;
		}

		const item = thumbnail.parentElement;

		list.scrollTo( {
			left: item.offsetLeft - list.firstElementChild.offsetLeft - ( list.clientWidth - item.offsetWidth ) / 2,
			behavior: animate ? 'smooth' : 'instant',
		} );
	}

	/*
	 * Zoom: the image grows to 1.5–2.5 times its fitted width (up to its full size) inside a frame
	 * that scrolls; the mouse pans it, and touch screens scroll it.
	 */
	toggleZoom( button, event ) {
		const frame = button.closest( '[data-ks-viewer-frame]' );

		if ( frame.classList.contains( 'is-zoomed' ) ) {
			this.resetZoom();
			return;
		}

		const ratio = Number.parseFloat( button.dataset.mediaRatio ) || 1;
		const mediaWidth = Number.parseFloat( button.dataset.mediaWidth ) || 0;
		const fittedWidth = Math.min( frame.clientWidth, frame.clientHeight * ratio );
		const zoomWidth = Math.round( Math.min( fittedWidth * 2.5, Math.max( mediaWidth, fittedWidth * 1.5 ) ) );
		const image = button.querySelector( 'img' );

		if ( image ) {
			image.sizes = `${ zoomWidth }px`;
		}

		button.style.width = `${ zoomWidth }px`;
		button.style.height = `${ Math.round( zoomWidth / ratio ) }px`;
		button.setAttribute( 'aria-pressed', 'true' );
		frame.classList.add( 'is-zoomed' );
		this.track.classList.add( 'is-locked' );

		// Keyboard activation reports no pointer position, so zoom toward the center.
		const bounds = frame.getBoundingClientRect();
		const hasPointer = 0 !== event.detail;

		this.panTo(
			frame,
			hasPointer ? event.clientX : bounds.left + bounds.width / 2,
			hasPointer ? event.clientY : bounds.top + bounds.height / 2
		);
	}

	panTo( frame, clientX, clientY ) {
		const bounds = frame.getBoundingClientRect();
		const ratioX = Math.min( Math.max( ( clientX - bounds.left ) / bounds.width, 0 ), 1 );
		const ratioY = Math.min( Math.max( ( clientY - bounds.top ) / bounds.height, 0 ), 1 );

		frame.scrollLeft = ratioX * ( frame.scrollWidth - frame.clientWidth );
		frame.scrollTop = ratioY * ( frame.scrollHeight - frame.clientHeight );
	}

	resetZoom() {
		this.track?.classList.remove( 'is-locked' );
		this.querySelectorAll( '[data-ks-viewer-frame].is-zoomed' ).forEach( ( frame ) => {
			const button = frame.querySelector( '[data-ks-viewer-zoom]' );

			frame.classList.remove( 'is-zoomed' );
			frame.scrollTo( 0, 0 );
			button.style.removeProperty( 'width' );
			button.style.removeProperty( 'height' );
			button.setAttribute( 'aria-pressed', 'false' );
		} );
	}

	static prefersReducedMotion() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}
}

KsProductGalleryViewer.preloadTimeout = 4000;

if ( ! customElements.get( 'ks-product-gallery-viewer' ) ) {
	customElements.define( 'ks-product-gallery-viewer', KsProductGalleryViewer );
}
