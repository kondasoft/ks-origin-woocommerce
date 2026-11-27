/**
 * Skips the Mega menu open/close animation when moving directly between two Mega menus.
 */
( () => {
	const header = document.querySelector( '.ks-header-inner' );
	const items = header ? Array.from( header.querySelectorAll( '.wp-block-navigation-item.is-style-mega-menu' ) ) : [];

	if ( items.length < 2 ) {
		return;
	}

	items.forEach( ( item ) => {
		item.addEventListener( 'pointerenter', ( event ) => {
			const fromMegaMenu = event.relatedTarget instanceof Element && Boolean( event.relatedTarget.closest( '.is-style-mega-menu' ) );
			const anotherVisible = items.some( ( other ) => {
				const panel = other !== item ? other.querySelector( ':scope > .wp-block-navigation__submenu-container' ) : null;
				return Boolean( panel && 'visible' === window.getComputedStyle( panel ).visibility );
			} );
			header.classList.toggle( 'ks-megamenu-instant', fromMegaMenu || anotherVisible );
		} );

		item.addEventListener( 'pointerleave', ( event ) => {
			if ( ! ( event.relatedTarget instanceof Element ) || ! event.relatedTarget.closest( '.is-style-mega-menu' ) ) {
				header.classList.remove( 'ks-megamenu-instant' );
			}
		} );
	} );
} )();
