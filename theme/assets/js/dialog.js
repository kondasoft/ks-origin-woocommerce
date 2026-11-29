/*
 * Reusable native <dialog> drawer and modal controller, adapted from Shopify KS Origin's
 * theme-dialog. Handles opening via `[data-ks-dialog-open="<id>"]`, closing via
 * `[data-ks-dialog-close]`, backdrop clicks, and Escape with smooth close transitions.
 */

( function () {
	const prefersReducedMotion = () =>
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function closeDialog( dialog ) {
		if ( ! dialog || ! dialog.open || dialog.classList.contains( 'is-closing' ) ) {
			return;
		}

		if ( prefersReducedMotion() ) {
			dialog.close();
			return;
		}

		dialog.classList.add( 'is-closing' );

		let finished = false;
		const finish = () => {
			if ( finished ) {
				return;
			}
			finished = true;
			dialog.classList.remove( 'is-closing' );
			if ( dialog.open ) {
				dialog.close();
			}
		};

		dialog.addEventListener( 'transitionend', ( event ) => {
			if ( event.target === dialog ) {
				finish();
			}
		}, { once: true } );

		window.setTimeout( finish, 300 );
	}

	document.addEventListener( 'click', ( event ) => {
		const trigger = event.target.closest( '[data-ks-dialog-open]' );
		if ( trigger ) {
			const dialog = document.getElementById( trigger.dataset.ksDialogOpen );
			if ( dialog && typeof dialog.showModal === 'function' && ! dialog.open ) {
				dialog.dataset.openedBy = event.detail === 0 ? 'keyboard' : 'pointer';
				dialog.showModal();
			}
			return;
		}

		const closeBtn = event.target.closest( '[data-ks-dialog-close]' );
		if ( closeBtn ) {
			closeDialog( closeBtn.closest( 'dialog.ks-dialog' ) );
			return;
		}

		// Native <dialog> receives click events on itself when the user clicks the ::backdrop.
		if ( event.target instanceof HTMLDialogElement && event.target.classList.contains( 'ks-dialog' ) ) {
			closeDialog( event.target );
		}
	} );

	document.addEventListener( 'cancel', ( event ) => {
		if ( event.target instanceof HTMLDialogElement && event.target.classList.contains( 'ks-dialog' ) ) {
			event.preventDefault();
			closeDialog( event.target );
		}
	}, true );
} )();
