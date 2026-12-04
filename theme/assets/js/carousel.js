/**
 * `<ks-carousel>`: horizontal scroll-snap carousel with previous/next controls, media-aligned
 * arrows, keyboard navigation, focus reveal, and progress bar. Ported from Shopify KS Origin's
 * `<theme-carousel>`.
 */
( () => {
	const MEDIA_ALIGNMENT_SELECTOR = [
		'[data-ks-carousel-control-alignment]',
		'.wc-block-components-product-image',
		'.ks-article-card-media',
		'.wp-block-post-featured-image',
		'.wp-block-ks-origin-product-category-image',
		'img',
	].join( ', ' );

	// Links, buttons, and fields inside a card that Tab would reach.
	const FOCUSABLE_SELECTOR = [
		'a[href]',
		'button',
		'input:not([type="hidden"])',
		'select',
		'textarea',
		'summary',
		'iframe',
		'[tabindex]',
	].join( ', ' );

	// Keeps a control's own tabindex while it sits in an off-screen card.
	const SAVED_TABINDEX_ATTRIBUTE = 'data-ks-carousel-tabindex';

	class KsCarousel extends HTMLElement {
		connectedCallback() {
			if ( this.isInitialized ) {
				return;
			}

			this.track = this.querySelector( '[data-ks-carousel-track]' );
			this.items = this.track ? Array.from( this.track.children ) : [];
			this.previousButton = this.querySelector( '[data-ks-carousel-previous]' );
			this.nextButton = this.querySelector( '[data-ks-carousel-next]' );
			this.progressBar = this.querySelector( '[data-ks-carousel-progress-bar]' );
			this.trackWrapper = this.querySelector( '.ks-carousel-track-wrapper' );

			if ( ! this.track || ! this.items.length ) {
				return;
			}

			this.controlAlignmentElement =
				this.dataset.alignNavigationToMedia === 'false'
					? this.items[ 0 ]
					: this.items[ 0 ].querySelector( MEDIA_ALIGNMENT_SELECTOR ) || this.items[ 0 ];

			this.listenerController = new AbortController();
			const { signal } = this.listenerController;
			this.reduceMotionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

			this.addEventListener( 'click', ( event ) => this.onClick( event ), { signal } );
			this.track.addEventListener( 'scroll', () => this.onScroll(), {
				passive: true,
				signal,
			} );
			this.track.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), {
				signal,
			} );
			this.track.addEventListener( 'focusin', ( event ) => this.onFocusIn( event ), {
				signal,
			} );
			window.addEventListener( 'resize', () => this.scheduleUpdate(), { signal } );

			const alignmentImage =
				this.controlAlignmentElement instanceof HTMLImageElement
					? this.controlAlignmentElement
					: this.controlAlignmentElement?.querySelector( 'img' );

			if ( alignmentImage && ! alignmentImage.complete ) {
				alignmentImage.addEventListener( 'load', () => this.scheduleUpdate(), {
					once: true,
					signal,
				} );
			}

			if ( 'ResizeObserver' in window ) {
				this.resizeObserver = new ResizeObserver( () => this.scheduleUpdate() );
				this.resizeObserver.observe( this.track );

				if ( this.controlAlignmentElement ) {
					this.resizeObserver.observe( this.controlAlignmentElement );
				}
			}

			this.isInitialized = true;
			this.scheduleUpdate();
		}

		disconnectedCallback() {
			this.listenerController?.abort();
			this.resizeObserver?.disconnect();
			window.cancelAnimationFrame( this.scrollFrame );
			window.cancelAnimationFrame( this.updateFrame );
			this.isInitialized = false;
		}

		onClick( event ) {
			if ( event.target.closest( '[data-ks-carousel-previous]' ) ) {
				this.goPrevious();
				return;
			}

			if ( event.target.closest( '[data-ks-carousel-next]' ) ) {
				this.goNext();
			}
		}

		onScroll() {
			window.cancelAnimationFrame( this.scrollFrame );
			this.scrollFrame = window.requestAnimationFrame( () => this.update() );
		}

		onKeydown( event ) {
			if ( event.target !== this.track ) {
				return;
			}

			if ( event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' ) {
				return;
			}

			event.preventDefault();

			if ( event.key === 'ArrowRight' ) {
				this.goNext();
			} else {
				this.goPrevious();
			}
		}

		onFocusIn( event ) {
			const item = this.items.find( ( child ) => child.contains( event.target ) );

			if ( ! item ) {
				return;
			}

			const itemBounds = item.getBoundingClientRect();
			const trackBounds = this.track.getBoundingClientRect();

			// Reveal the whole card even when native focus scrolling only reveals its focused link.
			if ( itemBounds.left < trackBounds.left || itemBounds.right > trackBounds.right ) {
				this.goTo( this.items.indexOf( item ), false );
			}
		}

		getCurrentIndex() {
			let closestIndex = 0;
			let closestDistance = Number.POSITIVE_INFINITY;

			this.items.forEach( ( item, index ) => {
				const itemPosition = item.offsetLeft - this.track.offsetLeft;
				const distance = Math.abs( itemPosition - this.track.scrollLeft );

				if ( distance < closestDistance ) {
					closestIndex = index;
					closestDistance = distance;
				}
			} );

			return closestIndex;
		}

		goPrevious() {
			if ( this.track.scrollLeft <= 1 ) {
				this.scrollToPosition( this.getMaxScroll() );
				return;
			}

			this.goTo( this.getCurrentIndex() - 1 );
		}

		goNext() {
			if ( this.track.scrollLeft >= this.getMaxScroll() - 1 ) {
				this.scrollToPosition( 0 );
				return;
			}

			this.goTo( this.getCurrentIndex() + 1 );
		}

		goTo( index, smooth = true ) {
			const nextIndex = Math.max( 0, Math.min( index, this.items.length - 1 ) );
			const item = this.items[ nextIndex ];

			if ( ! item ) {
				return;
			}

			this.scrollToPosition( item.offsetLeft - this.track.offsetLeft, smooth );
		}

		getMaxScroll() {
			return Math.max( 0, this.track.scrollWidth - this.track.clientWidth );
		}

		scrollToPosition( left, smooth = true ) {
			this.track.scrollTo( {
				left,
				behavior: smooth && ! this.reduceMotionQuery.matches ? 'smooth' : 'auto',
			} );
		}

		scheduleUpdate() {
			if ( this.updateFrame ) {
				return;
			}

			this.updateFrame = window.requestAnimationFrame( () => {
				this.updateFrame = null;
				this.update();
			} );
		}

		positionControls() {
			if (
				! this.controlAlignmentElement ||
				! this.previousButton ||
				! this.nextButton ||
				! this.trackWrapper
			) {
				return;
			}

			let offsetTop = 0;
			let offsetElement = this.controlAlignmentElement;

			while ( offsetElement && offsetElement !== this.trackWrapper ) {
				offsetTop += offsetElement.offsetTop;
				offsetElement = offsetElement.offsetParent;
			}

			if ( offsetElement !== this.trackWrapper ) {
				return;
			}

			const controlTop = offsetTop + this.controlAlignmentElement.offsetHeight / 2;

			if ( controlTop <= 0 ) {
				return;
			}

			this.previousButton.style.top = `${ controlTop }px`;
			this.nextButton.style.top = `${ controlTop }px`;
		}

		updateProgress() {
			if ( ! this.progressBar || this.track.scrollWidth <= 0 ) {
				return;
			}

			const maxScroll = this.getMaxScroll();
			const scrollLeft = Math.min( Math.max( this.track.scrollLeft, 0 ), maxScroll );
			const progressWidth = ( this.track.clientWidth / this.track.scrollWidth ) * 100;
			const progressTrackWidth = this.progressBar.parentElement?.clientWidth || 0;
			const progressOffset = progressTrackWidth * ( scrollLeft / this.track.scrollWidth );

			this.progressBar.style.width = `${ progressWidth }%`;
			this.progressBar.style.transform = `translateX(${ progressOffset }px)`;
		}

		/*
		 * Keeps only fully visible cards in the Tab order, so keyboard users pass the carousel in a
		 * few stops and reach the rest with Previous/Next, which come first in the markup (WAI-ARIA
		 * carousel pattern). Off-screen cards stay available to screen readers: this is a product or
		 * post list, not a rotating slideshow, so they are not `aria-hidden`. If focus still lands
		 * in one (a screen reader can focus `tabindex="-1"`), `onFocusIn` scrolls it into view.
		 */
		updateItemFocusability() {
			const trackBounds = this.track.getBoundingClientRect();

			this.items.forEach( ( item ) => {
				const itemBounds = item.getBoundingClientRect();
				const isVisible =
					itemBounds.width === 0 ||
					( itemBounds.left >= trackBounds.left - 1 &&
						itemBounds.right <= trackBounds.right + 1 );

				if ( item.ksCarouselVisible === isVisible ) {
					return;
				}

				item.ksCarouselVisible = isVisible;
				item.querySelectorAll( FOCUSABLE_SELECTOR ).forEach( ( element ) => {
					if ( isVisible ) {
						if ( ! element.hasAttribute( SAVED_TABINDEX_ATTRIBUTE ) ) {
							return;
						}

						const savedTabindex = element.getAttribute( SAVED_TABINDEX_ATTRIBUTE );
						element.removeAttribute( SAVED_TABINDEX_ATTRIBUTE );

						if ( savedTabindex ) {
							element.setAttribute( 'tabindex', savedTabindex );
						} else {
							element.removeAttribute( 'tabindex' );
						}

						return;
					}

					if ( ! element.hasAttribute( SAVED_TABINDEX_ATTRIBUTE ) ) {
						element.setAttribute(
							SAVED_TABINDEX_ATTRIBUTE,
							element.getAttribute( 'tabindex' ) ?? ''
						);
					}

					element.setAttribute( 'tabindex', '-1' );
				} );
			} );
		}

		update() {
			const isScrollable = this.getMaxScroll() > 1;

			this.dataset.scrollable = String( isScrollable );
			this.positionControls();
			this.updateProgress();
			this.updateItemFocusability();
		}
	}

	if ( ! customElements.get( 'ks-carousel' ) ) {
		customElements.define( 'ks-carousel', KsCarousel );
	}
} )();
