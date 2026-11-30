/*
 * Glides to the reviews when the review count after the product page's stars is clicked
 * (inc/product-card.php), unless the visitor prefers reduced motion. Page loads that open on
 * #reviews, such as review page links, jump straight there as usual.
 */
document.addEventListener( 'click', ( event ) => {
	const link = event.target.closest( '.ks-rating-count a[href^="#"]' );
	const target = link && document.getElementById( decodeURIComponent( link.hash.slice( 1 ) ) );

	if ( ! target || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	event.preventDefault();
	target.scrollIntoView( { behavior: 'smooth' } );
	history.pushState( null, '', link.hash );

	// Keep the keyboard where the page went, as following the link would.
	if ( ! target.hasAttribute( 'tabindex' ) ) {
		target.setAttribute( 'tabindex', '-1' );
	}
	target.focus( { preventScroll: true } );
} );
