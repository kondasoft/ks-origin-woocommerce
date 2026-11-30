/**
 * Publishes the sticky header's height as `--ks-sticky-header-height` on the root element, so other
 * sticky content (such as the product gallery) can sit below it. The theme loads this script only on
 * pages whose header has a sticky group (Group block > Position > Sticky).
 */
( () => {
	const header = document.querySelector( '.wp-site-blocks > header:has(> .is-position-sticky)' );

	if ( ! header ) {
		return;
	}

	const update = () => {
		document.documentElement.style.setProperty( '--ks-sticky-header-height', `${ header.offsetHeight }px` );
	};

	new ResizeObserver( update ).observe( header );
	update();
} )();
