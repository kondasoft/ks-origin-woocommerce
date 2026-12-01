/*
 * Reusable animated `<details>` collapse controller, adapted from Shopify KS Origin's
 * ThemeCollapse. Smoothly animates height on any `<details data-ks-collapse>` when its
 * direct `<summary>` is clicked, respecting `prefers-reduced-motion`.
 */

( function () {
	const prefersReducedMotion = () =>
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	const desktopQuery = window.matchMedia( '(min-width: 1200px)' );

	const syncMobileCollapses = () => {
		const isDesktop = desktopQuery.matches;
		document.querySelectorAll( 'details[data-ks-collapse-mobile]' ).forEach( ( details ) => {
			details.open = isDesktop;
			details.classList.remove( 'is-closing' );
			details.style.height = '';
			details.style.overflow = '';
			delete details.dataset.animating;

			const summary = details.querySelector( ':scope > summary' );
			if ( summary ) {
				if ( isDesktop ) {
					summary.setAttribute( 'tabindex', '-1' );
				} else {
					summary.removeAttribute( 'tabindex' );
				}
			}
		} );
	};

	syncMobileCollapses();
	desktopQuery.addEventListener( 'change', syncMobileCollapses );

	document.addEventListener( 'click', ( event ) => {
		const summary = event.target.closest( 'summary' );
		if ( ! summary ) {
			return;
		}

		const details = summary.parentElement;
		if ( ! ( details instanceof HTMLDetailsElement ) || ! details.hasAttribute( 'data-ks-collapse' ) ) {
			return;
		}

		event.preventDefault();

		if ( details.hasAttribute( 'data-ks-collapse-mobile' ) && desktopQuery.matches ) {
			return;
		}

		if ( details.dataset.animating === 'true' ) {
			return;
		}

		const isOpen = details.open;

		if ( prefersReducedMotion() ) {
			details.open = ! isOpen;
			return;
		}

		const startHeight = details.offsetHeight;

		if ( ! isOpen ) {
			details.open = true;
		} else {
			details.classList.add( 'is-closing' );
		}

		const endHeight = isOpen ? summary.offsetHeight : details.scrollHeight;

		details.dataset.animating = 'true';
		details.style.height = `${ startHeight }px`;
		details.style.overflow = 'hidden';

		window.requestAnimationFrame( () => {
			details.style.height = `${ endHeight }px`;
		} );

		let finished = false;
		let fallbackTimer = null;

		const cleanup = () => {
			if ( finished ) {
				return;
			}
			finished = true;

			if ( isOpen ) {
				details.open = false;
			}

			details.classList.remove( 'is-closing' );
			details.style.height = '';
			details.style.overflow = '';
			delete details.dataset.animating;
			details.removeEventListener( 'transitionend', onTransitionEnd );
			window.clearTimeout( fallbackTimer );
		};

		const onTransitionEnd = ( transitionEvent ) => {
			if ( transitionEvent.target !== details || transitionEvent.propertyName !== 'height' ) {
				return;
			}
			cleanup();
		};

		details.addEventListener( 'transitionend', onTransitionEnd );
		fallbackTimer = window.setTimeout( cleanup, 350 );
	} );
} )();
