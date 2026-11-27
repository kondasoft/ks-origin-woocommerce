/**
 * Mobile navigation drawer for KS Origin (< 1200px).
 *
 * Mirrors Shopify KS Origin's MobileMenuDialog: opens a full-height panel directly below the
 * header, morphs the 3-line menu button into a close icon via `aria-expanded`, locks page scroll,
 * sets `inert` on background content and inactive drill-down layers, and handles multi-level
 * horizontal submenu navigation and Escape/resize cleanup.
 */
( () => {
	const root = document.querySelector( '[data-ks-mobile-menu]' );
	const panel = root?.querySelector( '[data-ks-mobile-menu-panel]' );
	const backdrop = root?.querySelector( '[data-ks-mobile-menu-backdrop]' );
	const trigger = document.querySelector( '[data-ks-mobile-menu-toggle]' );

	if ( ! root || ! panel || ! backdrop || ! trigger ) {
		return;
	}

	const CLOSE_DURATION_MS = 200;
	const SUBMENU_OPEN_DURATION_MS = 300;
	const desktopQuery = window.matchMedia( '(min-width: 1200px)' );
	let closeTimer = 0;
	let backgroundControls = [];

	const isOpen = () => 'true' === root.dataset.open;

	const updatePanelTop = () => {
		const header = document.querySelector( '.wp-site-blocks > header' );
		const bottom = Math.max( header?.getBoundingClientRect().bottom || 0, 0 );
		root.style.setProperty( '--ks-mobile-menu-top', `${ bottom }px` );
	};

	const setPageInteractive = ( isInteractive ) => {
		const main = document.querySelector( '.wp-site-blocks > main' );
		const footer = document.querySelector( '.wp-site-blocks > footer' );

		if ( main ) {
			main.inert = ! isInteractive;
		}
		if ( footer ) {
			footer.inert = ! isInteractive;
		}

		if ( ! isInteractive ) {
			const headerControls = document.querySelectorAll(
				'.wp-site-blocks > header a, .wp-site-blocks > header button, .wp-site-blocks > header input, ' +
				'.wp-site-blocks > header select, .wp-site-blocks > header textarea, .wp-site-blocks > header [tabindex], .skip-link'
			);
			backgroundControls = Array.from( headerControls )
				.filter( ( el ) => el !== trigger && ! panel.contains( el ) )
				.map( ( el ) => ( { el, wasInert: el.inert } ) );

			backgroundControls.forEach( ( { el } ) => {
				el.inert = true;
			} );
			return;
		}

		backgroundControls.forEach( ( { el, wasInert } ) => {
			if ( el.isConnected ) {
				el.inert = wasInert;
			}
		} );
		backgroundControls = [];
	};

	const setLayerInteractive = ( toggle, isInteractive ) => {
		const item = toggle.closest( 'li' );
		const list = item?.parentElement;
		if ( ! item || ! list ) {
			return;
		}

		Array.from( list.children ).forEach( ( sibling ) => {
			if ( sibling !== item ) {
				sibling.inert = ! isInteractive;
			}
		} );

		if ( isInteractive ) {
			toggle.removeAttribute( 'aria-hidden' );
			toggle.removeAttribute( 'tabindex' );
		} else {
			toggle.setAttribute( 'aria-hidden', 'true' );
			toggle.setAttribute( 'tabindex', '-1' );
		}
	};

	const resetSubmenus = () => {
		panel.querySelectorAll( '[data-ks-submenu-toggle]' ).forEach( ( toggle ) => {
			toggle.setAttribute( 'aria-expanded', 'false' );
			toggle.removeAttribute( 'aria-hidden' );
			toggle.removeAttribute( 'tabindex' );
		} );
		panel.querySelectorAll( '.ks-mobile-menu-submenu' ).forEach( ( submenu ) => {
			submenu.hidden = true;
		} );
		panel.querySelectorAll( '[inert]' ).forEach( ( el ) => {
			el.inert = false;
		} );
	};

	const hidePanel = () => {
		if ( isOpen() ) {
			return;
		}
		window.clearTimeout( closeTimer );
		closeTimer = 0;
		panel.hidden = true;
		backdrop.hidden = true;
	};

	const openMenu = () => {
		if ( isOpen() ) {
			return;
		}

		window.clearTimeout( closeTimer );
		closeTimer = 0;
		document.querySelector( '.wp-site-blocks > header' )?.classList.remove( 'ks-header-hidden' );
		updatePanelTop();
		panel.hidden = false;
		backdrop.hidden = false;
		setPageInteractive( false );
		document.body.dataset.ksMobileMenuOpen = 'true';
		document.body.style.overflow = 'hidden';
		panel.getBoundingClientRect();
		root.dataset.open = 'true';
		trigger.setAttribute( 'aria-expanded', 'true' );
	};

	const closeMenu = ( returnFocus = false, immediate = false ) => {
		if ( ! isOpen() && panel.hidden ) {
			return;
		}

		delete root.dataset.open;
		delete document.body.dataset.ksMobileMenuOpen;
		document.body.style.overflow = '';
		trigger.setAttribute( 'aria-expanded', 'false' );
		resetSubmenus();
		setPageInteractive( true );

		if ( returnFocus ) {
			trigger.focus();
		}

		if ( immediate || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			hidePanel();
			return;
		}

		window.clearTimeout( closeTimer );
		closeTimer = window.setTimeout( hidePanel, CLOSE_DURATION_MS );
	};

	const closeSubmenu = ( submenu ) => {
		const toggle = submenu?.previousElementSibling;
		if ( ! toggle?.matches( '[data-ks-submenu-toggle]' ) ) {
			return;
		}

		setLayerInteractive( toggle, true );
		toggle.setAttribute( 'aria-expanded', 'false' );
		submenu.hidden = true;
		toggle.focus();
	};

	trigger.addEventListener( 'click', ( event ) => {
		event.preventDefault();
		if ( isOpen() ) {
			closeMenu( true );
		} else {
			openMenu();
		}
	} );

	backdrop.addEventListener( 'click', () => closeMenu( true ) );

	panel.addEventListener( 'transitionend', ( event ) => {
		if ( 'transform' === event.propertyName && ! isOpen() ) {
			hidePanel();
		}
	} );

	panel.addEventListener( 'click', ( event ) => {
		const target = event.target instanceof Element ? event.target : null;
		if ( ! target ) {
			return;
		}

		const toggle = target.closest( '[data-ks-submenu-toggle]' );
		if ( toggle && panel.contains( toggle ) ) {
			const submenu = document.getElementById( toggle.getAttribute( 'aria-controls' ) || '' );
			if ( ! submenu ) {
				return;
			}

			const expanded = 'true' === toggle.getAttribute( 'aria-expanded' );
			if ( ! expanded ) {
				const parentScroller = toggle.closest( '.ks-mobile-menu-submenu' ) || panel.querySelector( '.ks-mobile-menu-body' );
				if ( parentScroller ) {
					parentScroller.scrollTop = 0;
				}
			}
			toggle.setAttribute( 'aria-expanded', String( ! expanded ) );
			submenu.hidden = expanded;

			if ( expanded ) {
				setLayerInteractive( toggle, true );
			} else {
				setLayerInteractive( toggle, false );
				if ( 0 === event.detail ) {
					window.setTimeout( () => {
						if ( ! submenu.hidden ) {
							submenu.querySelector( 'a, button' )?.focus();
						}
					}, SUBMENU_OPEN_DURATION_MS );
				} else {
					toggle.blur();
				}
			}
			return;
		}

		const backBtn = target.closest( '[data-ks-submenu-back]' );
		if ( backBtn && panel.contains( backBtn ) ) {
			closeSubmenu( backBtn.closest( '.ks-mobile-menu-submenu' ) );
		}
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' !== event.key || ! isOpen() ) {
			return;
		}

		const activeSubmenu = event.target instanceof Element ? event.target.closest( '.ks-mobile-menu-submenu' ) : null;
		event.preventDefault();
		if ( activeSubmenu ) {
			event.stopPropagation();
			closeSubmenu( activeSubmenu );
		} else {
			closeMenu( true );
		}
	} );

	desktopQuery.addEventListener( 'change', ( event ) => {
		if ( event.matches ) {
			closeMenu( false, true );
		}
	} );
} )();
