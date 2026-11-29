/*
 * Live-updates WooCommerce product archive results from the KS Origin Product Filters drawer.
 * Serializes form inputs into WooCommerce's clean URL query parameters (comma-separated
 * multi-select values, omitting empty price inputs), fetches the filtered archive HTML in the
 * background, swaps the product grid/toolbar/drawer counts in place while keeping the `<dialog>`
 * open, and falls back to full navigation if the request fails.
 */

( function () {
	const PRICE_DEBOUNCE_MS = 350;
	const prefersReducedMotion = () =>
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	let activeController = null;
	let debounceTimer = null;
	let lastLoadedUrl = window.location.href;
	let needsScrollOnClose = false;

	function buildUrlFromForm( form ) {
		const url = new URL( form.action, window.location.origin );
		const params = new URLSearchParams( url.search );
		const grouped = new Map();
		const queryTypes = new Map();

		for ( const field of form.elements ) {
			if ( ! field.name || field.disabled ) {
				continue;
			}

			if ( field.type === 'checkbox' ) {
				const key = field.dataset.ksFilterParam || field.name;
				const queryTypeKey = field.dataset.ksFilterQueryType;
				params.delete( key );
				if ( queryTypeKey ) {
					params.delete( queryTypeKey );
				}
				if ( ! field.checked ) {
					continue;
				}
				if ( ! grouped.has( key ) ) {
					grouped.set( key, [] );
				}
				grouped.get( key ).push( field.value );
				if ( queryTypeKey ) {
					queryTypes.set( key, queryTypeKey );
				}
				continue;
			}

			const value = field.value.trim();
			if ( value !== '' ) {
				params.set( field.name, value );
			} else {
				params.delete( field.name );
			}
		}

		for ( const [ key, values ] of grouped ) {
			params.set( key, values.join( ',' ) );
			if ( values.length > 1 && queryTypes.has( key ) ) {
				params.set( queryTypes.get( key ), 'or' );
			}
		}

		url.search = params.toString();
		return url.toString();
	}

	function setLoading( form, isLoading ) {
		form.classList.toggle( 'is-loading', isLoading );
		const collection = document.querySelector( '.wp-block-woocommerce-product-collection' );
		if ( collection ) {
			collection.classList.toggle( 'is-loading', isLoading );
			if ( isLoading ) {
				collection.setAttribute( 'aria-busy', 'true' );
			} else {
				collection.removeAttribute( 'aria-busy' );
			}
		}
	}

	function swapInnerHtml( currentEl, nextEl ) {
		if ( currentEl && nextEl ) {
			currentEl.innerHTML = nextEl.innerHTML;
		}
	}

	function syncPriceRange( priceRange, activeRangeType = null, updateNumberInputs = false ) {
		if ( ! priceRange ) {
			return;
		}

		const minInput = priceRange.querySelector( '[data-ks-price-input="min"]' );
		const maxInput = priceRange.querySelector( '[data-ks-price-input="max"]' );
		const minRange = priceRange.querySelector( '[data-ks-range-type="min"]' );
		const maxRange = priceRange.querySelector( '[data-ks-range-type="max"]' );

		if ( ! minInput || ! maxInput || ! minRange || ! maxRange ) {
			return;
		}

		const minAllowed = Number( priceRange.dataset.ksPriceMin ) || 0;
		const maxAllowed = Number( priceRange.dataset.ksPriceMax ) || 0;
		if ( maxAllowed <= minAllowed ) {
			return;
		}

		const parseVal = ( input, fallback ) => {
			const raw = input.value.trim();
			if ( raw === '' ) {
				return fallback;
			}
			const parsed = Number( raw );
			return Number.isNaN( parsed ) ? fallback : parsed;
		};

		let minVal = activeRangeType === 'min'
			? parseVal( minRange, minAllowed )
			: parseVal( minInput, minAllowed );
		let maxVal = activeRangeType === 'max'
			? parseVal( maxRange, maxAllowed )
			: parseVal( maxInput, maxAllowed );

		minVal = Math.min( Math.max( minVal, minAllowed ), maxAllowed );
		maxVal = Math.min( Math.max( maxVal, minAllowed ), maxAllowed );

		if ( minVal > maxVal ) {
			if ( activeRangeType === 'min' ) {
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

		if ( updateNumberInputs && activeRangeType === 'min' ) {
			minInput.value = minVal <= minAllowed ? '' : String( minVal );
		}
		if ( updateNumberInputs && activeRangeType === 'max' ) {
			maxInput.value = maxVal >= maxAllowed ? '' : String( maxVal );
		}
	}

	function resetFormFields( form ) {
		for ( const field of form.elements ) {
			if ( ! field.name || field.type === 'hidden' ) {
				continue;
			}
			if ( field.type === 'checkbox' || field.type === 'radio' ) {
				field.checked = false;
			} else {
				field.value = '';
			}
		}

		for ( const priceRange of form.querySelectorAll( '[data-ks-price-range]' ) ) {
			syncPriceRange( priceRange );
		}
	}

	function scrollToCollectionResults( onlyIfBelow = false ) {
		const stickyHeader = document.querySelector( '.wp-site-blocks > header:has(> .is-position-sticky)' );
		const adminBar = document.getElementById( 'wpadminbar' );
		const stickyOffset = ( stickyHeader ? stickyHeader.offsetHeight : 0 ) + ( adminBar ? adminBar.offsetHeight : 0 );

		const collectionHeader = document.querySelector( '.ks-collection-header' );
		const toolbar = document.querySelector( '.ks-collection-toolbar' );
		const targetTop = collectionHeader
			? Math.max( 0, collectionHeader.getBoundingClientRect().bottom + window.scrollY - stickyOffset )
			: toolbar
				? Math.max( 0, toolbar.getBoundingClientRect().top + window.scrollY - stickyOffset - 16 )
				: 0;

		if ( onlyIfBelow && window.scrollY <= targetTop ) {
			return;
		}

		window.scrollTo( {
			top: targetTop,
			behavior: prefersReducedMotion() ? 'auto' : 'smooth',
		} );
	}

	function scrollToCollectionResults( onlyIfBelow = false ) {
		const collectionHeader = document.querySelector( '.ks-collection-header' );
		const toolbar = document.querySelector( '.ks-collection-toolbar' );
		const targetTop = collectionHeader
			? Math.max( 0, collectionHeader.getBoundingClientRect().bottom + window.scrollY - stickyOffset )
			: toolbar
				? Math.max( 0, toolbar.getBoundingClientRect().top + window.scrollY - stickyOffset - 16 )
				: 0;

		if ( onlyIfBelow && window.scrollY <= targetTop ) {
			return;
		}

		window.scrollTo( {
			top: targetTop,
			behavior: prefersReducedMotion() ? 'auto' : 'smooth',
		} );
	}

	function closeParentDialog( form ) {
		const dialog = form.closest( 'dialog.ks-dialog' );
		if ( ! dialog || ! dialog.open ) {
			return;
		}
		const closeBtn = dialog.querySelector( '[data-ks-dialog-close]' );
		if ( closeBtn ) {
			closeBtn.click();
		} else {
			dialog.close();
		}
	}

	function syncMissingStyles( nextDoc ) {
		for ( const style of nextDoc.head.querySelectorAll( 'style[id], link[rel="stylesheet"][id]' ) ) {
			if ( ! document.getElementById( style.id ) ) {
				document.head.appendChild( document.importNode( style, true ) );
			}
		}
	}

	function syncFormFieldsFromDoc( form, nextDoc ) {
		const nextForm = nextDoc.querySelector( '[data-ks-filters-form]' );
		if ( ! nextForm ) {
			return;
		}

		for ( const field of form.elements ) {
			if ( ! field.name || field.type === 'hidden' ) {
				continue;
			}
			if ( field.type === 'checkbox' ) {
				const nextField = nextForm.querySelector(
					`input[type="checkbox"][name="${ CSS.escape( field.name ) }"][value="${ CSS.escape( field.value ) }"]`
				);
				if ( nextField ) {
					field.checked = nextField.checked;
				}
			} else if ( field.type === 'number' ) {
				const nextField = nextForm.querySelector(
					`input[type="number"][name="${ CSS.escape( field.name ) }"]`
				);
				if ( nextField ) {
					field.value = nextField.value;
				}
			}
		}
	}

	function applyDocumentUpdate( form, nextDoc, url, options = {} ) {
		syncMissingStyles( nextDoc );

		if ( options.syncForm ) {
			syncFormFieldsFromDoc( form, nextDoc );
		}

		swapInnerHtml(
			document.querySelector( '.wp-block-woocommerce-product-collection' ),
			nextDoc.querySelector( '.wp-block-woocommerce-product-collection' )
		);

		swapInnerHtml(
			document.querySelector( '.wc-block-product-results-count' ),
			nextDoc.querySelector( '.wc-block-product-results-count' )
		);

		// Keep WooCommerce's catalog sorting hidden filter inputs in sync so subsequent sorts preserve active filters.
		swapInnerHtml(
			document.querySelector( '.wp-block-woocommerce-catalog-sorting' ),
			nextDoc.querySelector( '.wp-block-woocommerce-catalog-sorting' )
		);

		const currentChips = document.querySelector( '[data-ks-active-filters]' );
		const nextChips = nextDoc.querySelector( '[data-ks-active-filters]' );
		if ( currentChips && nextChips ) {
			currentChips.innerHTML = nextChips.innerHTML;
			currentChips.hidden = nextChips.hidden;
		}

		const currentWrapper = form.closest( '.wp-block-ks-origin-product-filters' );
		const nextWrapper = nextDoc.querySelector( '.wp-block-ks-origin-product-filters' );
		if ( currentWrapper && nextWrapper ) {
			swapInnerHtml(
				currentWrapper.querySelector( '.ks-filters-trigger' ),
				nextWrapper.querySelector( '.ks-filters-trigger' )
			);

			swapInnerHtml(
				currentWrapper.querySelector( '.ks-filters-actions' ),
				nextWrapper.querySelector( '.ks-filters-actions' )
			);

			for ( const facet of currentWrapper.querySelectorAll( '[data-ks-facet]' ) ) {
				const key = facet.dataset.ksFacet;
				const nextFacet = nextWrapper.querySelector( `[data-ks-facet="${ CSS.escape( key ) }"]` );
				if ( ! nextFacet ) {
					continue;
				}

				swapInnerHtml(
					facet.querySelector( '[data-ks-facet-label]' ),
					nextFacet.querySelector( '[data-ks-facet-label]' )
				);

				// Sync option counts and disabled states in place so focused checkboxes keep focus.
				for ( const option of facet.querySelectorAll( '.ks-facet-option' ) ) {
					const input = option.querySelector( 'input[type="checkbox"]' );
					if ( ! input ) {
						continue;
					}
					const nextInput = nextFacet.querySelector(
						`input[type="checkbox"][name="${ CSS.escape( input.name ) }"][value="${ CSS.escape( input.value ) }"]`
					);
					if ( ! nextInput ) {
						continue;
					}
					input.disabled = ! input.checked && nextInput.disabled;
					swapInnerHtml(
						option.querySelector( '.ks-facet-option-count' ),
						nextInput.closest( '.ks-facet-option' )?.querySelector( '.ks-facet-option-count' )
					);
				}

				for ( const priceInput of facet.querySelectorAll( 'input[type="number"][name]' ) ) {
					const nextPriceInput = nextFacet.querySelector(
						`input[type="number"][name="${ CSS.escape( priceInput.name ) }"]`
					);
					if ( nextPriceInput ) {
						priceInput.placeholder = nextPriceInput.placeholder;
					}
				}

				const priceRange = facet.querySelector( '[data-ks-price-range]' );
				const nextPriceRange = nextFacet.querySelector( '[data-ks-price-range]' );
				if ( priceRange && nextPriceRange ) {
					priceRange.dataset.ksPriceMin = nextPriceRange.dataset.ksPriceMin;
					priceRange.dataset.ksPriceMax = nextPriceRange.dataset.ksPriceMax;
					syncPriceRange( priceRange );
				}
			}
		}

		if ( nextDoc.title ) {
			document.title = nextDoc.title;
		}

		window.history.replaceState( null, '', url );
		lastLoadedUrl = url;

		const dialog = form.closest( 'dialog.ks-filters-dialog' );
		if ( dialog && dialog.open ) {
			needsScrollOnClose = true;
		}

		document.dispatchEvent(
			new CustomEvent( 'ks-origin:filters-updated', {
				detail: { url, form },
			} )
		);
	}

	async function fetchAndUpdate( form, url, options = {} ) {
		if ( activeController ) {
			activeController.abort();
		}

		const controller = new AbortController();
		activeController = controller;
		setLoading( form, true );

		try {
			const response = await fetch( url, {
				signal: controller.signal,
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
				},
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const html = await response.text();
			if ( controller.signal.aborted ) {
				return false;
			}

			const parser = new DOMParser();
			const nextDoc = parser.parseFromString( html, 'text/html' );
			if ( ! nextDoc.querySelector( '.wp-block-woocommerce-product-collection' ) ) {
				throw new Error( 'Missing product collection in response' );
			}

			applyDocumentUpdate( form, nextDoc, url, options );
			return true;
		} catch ( error ) {
			if ( error.name === 'AbortError' ) {
				return false;
			}
			window.location.assign( url );
			return false;
		} finally {
			if ( activeController === controller ) {
				activeController = null;
				setLoading( form, false );
			}
		}
	}

	function clearDebounce() {
		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
			debounceTimer = null;
		}
	}

	document.addEventListener( 'change', ( event ) => {
		const form = event.target.closest( '[data-ks-filters-form]' );
		if ( ! form ) {
			return;
		}

		if ( event.target.type === 'checkbox' ) {
			clearDebounce();
			fetchAndUpdate( form, buildUrlFromForm( form ) );
			return;
		}

		if ( event.target.type === 'number' || event.target.type === 'range' ) {
			const priceRange = event.target.closest( '[data-ks-price-range]' );
			if ( priceRange ) {
				syncPriceRange(
					priceRange,
					event.target.dataset.ksRangeType || null,
					event.target.type === 'range'
				);
			}
			clearDebounce();
			const nextUrl = buildUrlFromForm( form );
			if ( nextUrl !== lastLoadedUrl ) {
				fetchAndUpdate( form, nextUrl );
			}
		}
	} );

	document.addEventListener( 'input', ( event ) => {
		const form = event.target.closest( '[data-ks-filters-form]' );
		if ( ! form || ( event.target.type !== 'number' && event.target.type !== 'range' ) ) {
			return;
		}

		const priceRange = event.target.closest( '[data-ks-price-range]' );
		if ( priceRange ) {
			syncPriceRange(
				priceRange,
				event.target.dataset.ksRangeType || null,
				event.target.type === 'range'
			);
		}

		clearDebounce();
		debounceTimer = window.setTimeout( () => {
			debounceTimer = null;
			const nextUrl = buildUrlFromForm( form );
			if ( nextUrl !== lastLoadedUrl ) {
				fetchAndUpdate( form, nextUrl );
			}
		}, PRICE_DEBOUNCE_MS );
	} );

	document.addEventListener( 'click', ( event ) => {
		const clearLink = event.target.closest( '.ks-filters-clear' );
		if ( clearLink ) {
			const form = clearLink.closest( '[data-ks-filters-form]' );
			if ( ! form ) {
				return;
			}

			event.preventDefault();
			clearDebounce();
			resetFormFields( form );
			fetchAndUpdate( form, clearLink.href );
			return;
		}

		// Removable active-filter chips and "Clear all" link below the toolbar.
		const removeChip = event.target.closest( '[data-ks-filter-remove]' );
		if ( removeChip ) {
			const form = document.querySelector( '[data-ks-filters-form]' );
			if ( ! form ) {
				return;
			}

			event.preventDefault();
			clearDebounce();
			fetchAndUpdate( form, removeChip.href, { syncForm: true } ).then( ( updated ) => {
				if ( updated ) {
					scrollToCollectionResults( true );
				}
			} );
			return;
		}

		// WooCommerce's "clearing any filters" link inside the no-results state.
		const emptyClearLink = event.target.closest( '.wc-link-clear-any-filters' );
		if ( emptyClearLink ) {
			const form = document.querySelector( '[data-ks-filters-form]' );
			if ( ! form ) {
				return;
			}

			event.preventDefault();
			clearDebounce();
			resetFormFields( form );
			fetchAndUpdate( form, buildUrlFromForm( form ) ).then( ( updated ) => {
				if ( updated ) {
					scrollToCollectionResults( true );
				}
			} );
		}
	} );

	// Scroll to the bottom of the collection header when closing the filter drawer after a filter change.
	document.addEventListener( 'close', ( event ) => {
		if ( event.target instanceof HTMLDialogElement && event.target.classList.contains( 'ks-filters-dialog' ) && needsScrollOnClose ) {
			needsScrollOnClose = false;
			scrollToCollectionResults( true );
		}
	}, true );

	// Handle pagination inside Product Collection in capture phase so it doesn't double-fetch
	// with WooCommerce's Interactivity router, stays live after filter swaps, and scrolls to top.
	document.addEventListener( 'click', async ( event ) => {
		if ( event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}

		const pageLink = event.target.closest( '.wp-block-woocommerce-product-collection .wp-block-query-pagination a[href]' );
		if ( ! pageLink ) {
			return;
		}

		const form = document.querySelector( '[data-ks-filters-form]' );
		if ( ! form ) {
			return;
		}

		event.preventDefault();
		event.stopImmediatePropagation();
		clearDebounce();

		const updated = await fetchAndUpdate( form, pageLink.href );
		if ( updated ) {
			scrollToCollectionResults( false );
		}
	}, true );

	document.addEventListener( 'submit', async ( event ) => {
		const form = event.target.closest( '[data-ks-filters-form]' );
		if ( ! form ) {
			return;
		}

		event.preventDefault();
		clearDebounce();

		const nextUrl = buildUrlFromForm( form );
		if ( nextUrl === lastLoadedUrl && ! activeController ) {
			closeParentDialog( form );
			return;
		}

		const updated = await fetchAndUpdate( form, nextUrl );
		if ( updated ) {
			closeParentDialog( form );
		}
	} );
} )();
