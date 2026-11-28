/*
 * Mirrors the storefront's compact review count in WooCommerce's product card preview.
 */

( function ( wp ) {
	const { createElement, createPortal, useEffect, useRef, useState } = wp.element;
	const { _n, sprintf } = wp.i18n;

	function ProductRatingPreview( { BlockEdit, blockProps } ) {
		const productId = blockProps.context.postId;
		const count = wp.data.useSelect( ( select ) => {
			// Reuse the product entity that WooCommerce already loads for the stars.
			const product = select( wp.coreData.store ).getEditedEntityRecord( 'root', 'product', productId );
			return Number( product?.review_count ?? product?.rating_count ?? 0 );
		}, [ productId ] );
		const preview = useRef( null );
		const [ container, setContainer ] = useState( null );

		useEffect( () => {
			const root = preview.current;
			// WooCommerce can render or replace the stars after the block has mounted.
			const findContainer = () => setContainer(
				root.querySelector( '.wc-block-components-product-rating__stars' )?.parentElement ?? null
			);
			const observer = new MutationObserver( findContainer );
			observer.observe( root, { childList: true, subtree: true } );
			findContainer();
			return () => observer.disconnect();
		}, [] );

		const formattedCount = count.toLocaleString( container?.ownerDocument.documentElement.lang || undefined );
		return createElement(
			'div',
			{ className: 'ks-rating-preview', ref: preview },
			createElement( BlockEdit, blockProps ),
			container && count > 0 && createPortal(
				createElement(
					'span',
					{ className: 'ks-rating-count' },
					createElement( 'span', { 'aria-hidden': true }, `(${ formattedCount })` ),
					createElement(
						'span',
						{ className: 'screen-reader-text' },
						/* translators: %s: number of reviews. */
						sprintf( _n( '%s review', '%s reviews', count, 'ks-origin' ), formattedCount )
					)
				),
				container
			)
		);
	}

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/product-rating-preview', ( BlockEdit ) => ( props ) => {
		if ( 'woocommerce/product-rating' === props.name && Number.isFinite( props.context?.queryId ) && props.context.postId ) {
			return createElement( ProductRatingPreview, { BlockEdit, blockProps: props } );
		}
		return createElement( BlockEdit, props );
	} );
} )( window.wp );
