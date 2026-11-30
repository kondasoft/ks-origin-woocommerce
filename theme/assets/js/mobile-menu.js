/**
 * `<ks-mobile-menu>`: the mobile navigation drawer for KS Origin (< 1200px), rendered in the footer
 * by inc/mobile-menu.php and opened by the header's menu button (`[data-ks-mobile-menu-toggle]`).
 *
 * Mirrors Shopify KS Origin's MobileMenuDialog: opens a full-height panel directly below the
 * header, morphs the 3-line menu button into a close icon via `aria-expanded`, locks page scroll,
 * sets `inert` on background content and inactive drill-down layers, and handles multi-level
 * horizontal submenu navigation and Escape/resize cleanup. Removing the element closes the menu
 * and restores the page.
 */
class KsMobileMenu extends HTMLElement {
	connectedCallback() {
		this.panel = this.querySelector( '[data-ks-mobile-menu-panel]' );
		this.backdrop = this.querySelector( '[data-ks-mobile-menu-backdrop]' );
		this.trigger = this.panel?.id
			? document.querySelector( `[data-ks-mobile-menu-toggle][aria-controls="${ CSS.escape( this.panel.id ) }"]` )
			: null;

		if ( ! this.panel || ! this.backdrop || ! this.trigger ) {
			return;
		}

		this.closeTimer = 0;
		this.backgroundControls = [];
		this.listenerController = new AbortController();

		const { signal } = this.listenerController;

		this.trigger.addEventListener( 'click', ( event ) => this.onTriggerClick( event ), { signal } );
		this.backdrop.addEventListener( 'click', () => this.close( true ), { signal } );
		this.panel.addEventListener( 'click', ( event ) => this.onPanelClick( event ), { signal } );
		this.panel.addEventListener(
			'transitionend',
			( event ) => {
				if ( 'transform' === event.propertyName && ! this.isOpen() ) {
					this.hidePanel();
				}
			},
			{ signal }
		);
		document.addEventListener( 'keydown', ( event ) => this.onKeydown( event ), { signal } );
		window.matchMedia( '(min-width: 1200px)' ).addEventListener(
			'change',
			( event ) => {
				if ( event.matches ) {
					this.close( false, true );
				}
			},
			{ signal }
		);
	}

	disconnectedCallback() {
		if ( this.isOpen() ) {
			this.close( false, true );
		}

		this.listenerController?.abort();
		window.clearTimeout( this.closeTimer );
	}

	isOpen() {
		return 'true' === this.dataset.open;
	}

	/*
	 * Opening and closing
	 */
	onTriggerClick( event ) {
		event.preventDefault();

		if ( this.isOpen() ) {
			this.close( true );
		} else {
			this.open();
		}
	}

	open() {
		if ( this.isOpen() ) {
			return;
		}

		window.clearTimeout( this.closeTimer );
		this.closeTimer = 0;
		document.querySelector( '.wp-site-blocks > header' )?.classList.remove( 'ks-header-hidden' );
		this.updatePanelTop();
		this.panel.hidden = false;
		this.backdrop.hidden = false;
		this.setPageInteractive( false );
		document.body.dataset.ksMobileMenuOpen = 'true';
		document.body.style.overflow = 'hidden';
		// Reading layout commits the hidden state, so the panel transitions in.
		this.panel.getBoundingClientRect();
		this.dataset.open = 'true';
		this.trigger.setAttribute( 'aria-expanded', 'true' );
	}

	close( returnFocus = false, immediate = false ) {
		if ( ! this.isOpen() && this.panel.hidden ) {
			return;
		}

		delete this.dataset.open;
		delete document.body.dataset.ksMobileMenuOpen;
		document.body.style.overflow = '';
		this.trigger.setAttribute( 'aria-expanded', 'false' );
		this.resetSubmenus();
		this.setPageInteractive( true );

		if ( returnFocus ) {
			this.trigger.focus();
		}

		if ( immediate || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			this.hidePanel();
			return;
		}

		window.clearTimeout( this.closeTimer );
		this.closeTimer = window.setTimeout( () => this.hidePanel(), KsMobileMenu.closeDuration );
	}

	hidePanel() {
		if ( this.isOpen() ) {
			return;
		}

		window.clearTimeout( this.closeTimer );
		this.closeTimer = 0;
		this.panel.hidden = true;
		this.backdrop.hidden = true;
	}

	// The panel opens directly below the header, wherever it currently ends.
	updatePanelTop() {
		const header = document.querySelector( '.wp-site-blocks > header' );
		const bottom = Math.max( header?.getBoundingClientRect().bottom || 0, 0 );

		this.style.setProperty( '--ks-mobile-menu-top', `${ bottom }px` );
	}

	// While open, everything but the menu and its button is inert, including other header controls.
	setPageInteractive( isInteractive ) {
		// On product pages WooCommerce wraps `<main>` in a group, so make that top-level wrapper inert.
		const main = document.querySelector( '.wp-site-blocks main' )?.closest( '.wp-site-blocks > *' );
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

			this.backgroundControls = Array.from( headerControls )
				.filter( ( el ) => el !== this.trigger && ! this.panel.contains( el ) )
				.map( ( el ) => ( { el, wasInert: el.inert } ) );

			this.backgroundControls.forEach( ( { el } ) => {
				el.inert = true;
			} );
			return;
		}

		this.backgroundControls.forEach( ( { el, wasInert } ) => {
			if ( el.isConnected ) {
				el.inert = wasInert;
			}
		} );
		this.backgroundControls = [];
	}

	/*
	 * Submenus: each level slides over the one before it; the covered level is inert.
	 */
	onPanelClick( event ) {
		const target = event.target instanceof Element ? event.target : null;

		if ( ! target ) {
			return;
		}

		const toggle = target.closest( '[data-ks-submenu-toggle]' );

		if ( toggle && this.panel.contains( toggle ) ) {
			this.toggleSubmenu( toggle, 0 === event.detail );
			return;
		}

		const backButton = target.closest( '[data-ks-submenu-back]' );

		if ( backButton && this.panel.contains( backButton ) ) {
			this.closeSubmenu( backButton.closest( '.ks-mobile-menu-submenu' ) );
		}
	}

	toggleSubmenu( toggle, fromKeyboard ) {
		const submenu = document.getElementById( toggle.getAttribute( 'aria-controls' ) || '' );

		if ( ! submenu ) {
			return;
		}

		const expanded = 'true' === toggle.getAttribute( 'aria-expanded' );

		if ( ! expanded ) {
			const parentScroller = toggle.closest( '.ks-mobile-menu-submenu' ) || this.panel.querySelector( '.ks-mobile-menu-body' );

			if ( parentScroller ) {
				parentScroller.scrollTop = 0;
			}
		}

		toggle.setAttribute( 'aria-expanded', String( ! expanded ) );
		submenu.hidden = expanded;

		if ( expanded ) {
			this.setLayerInteractive( toggle, true );
			return;
		}

		this.setLayerInteractive( toggle, false );

		// Keyboard users land on the submenu's first link once it has slid in.
		if ( fromKeyboard ) {
			window.setTimeout( () => {
				if ( ! submenu.hidden ) {
					submenu.querySelector( 'a, button' )?.focus();
				}
			}, KsMobileMenu.submenuOpenDuration );
		} else {
			toggle.blur();
		}
	}

	closeSubmenu( submenu ) {
		const toggle = submenu?.previousElementSibling;

		if ( ! toggle?.matches( '[data-ks-submenu-toggle]' ) ) {
			return;
		}

		this.setLayerInteractive( toggle, true );
		toggle.setAttribute( 'aria-expanded', 'false' );
		submenu.hidden = true;
		toggle.focus();
	}

	setLayerInteractive( toggle, isInteractive ) {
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
	}

	resetSubmenus() {
		this.panel.querySelectorAll( '[data-ks-submenu-toggle]' ).forEach( ( toggle ) => {
			toggle.setAttribute( 'aria-expanded', 'false' );
			toggle.removeAttribute( 'aria-hidden' );
			toggle.removeAttribute( 'tabindex' );
		} );
		this.panel.querySelectorAll( '.ks-mobile-menu-submenu' ).forEach( ( submenu ) => {
			submenu.hidden = true;
		} );
		this.panel.querySelectorAll( '[inert]' ).forEach( ( el ) => {
			el.inert = false;
		} );
	}

	// Escape closes the open submenu first, then the menu.
	onKeydown( event ) {
		if ( 'Escape' !== event.key || ! this.isOpen() ) {
			return;
		}

		const activeSubmenu = event.target instanceof Element ? event.target.closest( '.ks-mobile-menu-submenu' ) : null;

		event.preventDefault();

		if ( activeSubmenu ) {
			event.stopPropagation();
			this.closeSubmenu( activeSubmenu );
		} else {
			this.close( true );
		}
	}
}

KsMobileMenu.closeDuration = 200;
KsMobileMenu.submenuOpenDuration = 300;

if ( ! customElements.get( 'ks-mobile-menu' ) ) {
	customElements.define( 'ks-mobile-menu', KsMobileMenu );
}
