/*
 * Catalog Sorting: choosing a sort order reloads the results, in place of WooCommerce's script
 * (removed in inc/scripts.php). The new URL keeps the current filters and goes back to page one.
 * When the Product Filters block is on the page, product-filters.js takes the
 * `ks-origin:collection-navigate` event and swaps the results in place; otherwise the page loads.
 * Without JavaScript the form submits as a plain GET request.
 */

document.addEventListener( 'change', ( event ) => {
	const select = event.target instanceof Element ? event.target.closest( '.woocommerce-ordering select[name="orderby"]' ) : null;

	if ( ! select ) {
		return;
	}

	const url = new URL( window.location.href );

	url.searchParams.set( 'orderby', select.value );
	url.searchParams.delete( 'paged' );
	url.pathname = url.pathname.replace( /\/page\/\d+\/?$/, '/' );

	// Product Collection pages through `query-{id}-page` parameters.
	for ( const key of Array.from( url.searchParams.keys() ) ) {
		if ( /^query-\d+-page$/.test( key ) ) {
			url.searchParams.delete( key );
		}
	}

	const navigate = new CustomEvent( 'ks-origin:collection-navigate', {
		cancelable: true,
		detail: { url: url.toString() },
	} );

	if ( document.dispatchEvent( navigate ) ) {
		window.location.assign( url.toString() );
	}
} );
