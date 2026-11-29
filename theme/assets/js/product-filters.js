/*
 * Serializes the KS Origin product filters form into WooCommerce's clean URL query parameters
 * (joining multi-select values with commas, e.g. `filter_stock_status=instock,onbackorder`, and
 * omitting empty price inputs).
 */

( function () {
	document.addEventListener( 'submit', ( event ) => {
		const form = event.target.closest( '[data-ks-filters-form]' );
		if ( ! form ) {
			return;
		}

		event.preventDefault();

		const url = new URL( form.action, window.location.origin );
		const params = new URLSearchParams( url.search );
		const grouped = new Map();

		for ( const field of form.elements ) {
			if ( ! field.name || field.disabled ) {
				continue;
			}

			if ( field.type === 'checkbox' ) {
				const key = field.dataset.ksFilterParam || field.name;
				params.delete( key );
				if ( ! field.checked ) {
					continue;
				}
				if ( ! grouped.has( key ) ) {
					grouped.set( key, [] );
				}
				grouped.get( key ).push( field.value );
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
		}

		url.search = params.toString();
		window.location.assign( url.toString() );
	} );
} )();
