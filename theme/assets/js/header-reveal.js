/**
 * Header reveal: hides the sticky header while shoppers scroll down and shows it again as soon as
 * they scroll up. Applies to a header template part whose sticky group has the `ks-header-reveal`
 * class (Group block > Position > Sticky > Hide on scroll down). The theme only loads this script
 * on pages that render such a group.
 */
( () => {
	const headers = [ ...document.querySelectorAll( '.wp-site-blocks > header' ) ].filter( ( header ) =>
		header.querySelector( ':scope > .is-position-sticky.ks-header-reveal' )
	);

	if ( ! headers.length ) {
		return;
	}

	let previousScrollY = window.scrollY;
	let frame = null;

	/*
	 * Only the shopper's own scrolling hides the header. A page that opens partway down, at an
	 * anchor such as a review page link's #reviews or where the browser restores the position,
	 * scrolls before any input; reading that as scrolling down showed the header and then slid it
	 * away. Until the first wheel, touch, key, or pointer press the header stays put.
	 */
	let hasUserInput = false;
	const inputEvents = [ 'wheel', 'touchstart', 'keydown', 'pointerdown' ];
	const onInput = () => {
		hasUserInput = true;
		inputEvents.forEach( ( type ) => window.removeEventListener( type, onInput, true ) );
	};
	inputEvents.forEach( ( type ) => window.addEventListener( type, onInput, { capture: true, passive: true } ) );

	const update = () => {
		frame = null;
		const currentScrollY = window.scrollY;

		// iOS reports negative positions while bouncing past the top; the header always shows there.
		if ( currentScrollY <= 0 ) {
			headers.forEach( ( header ) => header.classList.remove( 'ks-header-hidden' ) );
			previousScrollY = 0;
			return;
		}

		if ( currentScrollY === previousScrollY ) {
			return;
		}

		if ( ! hasUserInput ) {
			previousScrollY = currentScrollY;
			return;
		}

		const isScrollingDown = currentScrollY > previousScrollY;

		headers.forEach( ( header ) => {
			// Keyboard users keep the header visible while focus is inside it.
			const hasKeyboardFocus = Boolean( header.querySelector( ':focus-visible' ) );
			const shouldHide = isScrollingDown && currentScrollY > header.offsetHeight && ! hasKeyboardFocus;

			header.classList.toggle( 'ks-header-hidden', shouldHide );
		} );

		previousScrollY = currentScrollY;
	};

	window.addEventListener(
		'scroll',
		() => {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);

	// Tabbing into a hidden header brings it back into view.
	headers.forEach( ( header ) => {
		header.addEventListener( 'focusin', () => {
			if ( header.querySelector( ':focus-visible' ) ) {
				header.classList.remove( 'ks-header-hidden' );
			}
		} );
	} );
} )();
