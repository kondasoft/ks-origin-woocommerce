/*
 * Site Editor placeholder for the current category's storefront thumbnail.
 */

( function ( wp ) {
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	wp.blocks.registerBlockType( 'ks-origin/product-category-image', {
		apiVersion: 3,
		title: __( 'Product Category Image', 'ks-origin' ),
		category: 'theme',
		icon: 'format-image',
		supports: { html: false },
		edit: () => el(
			'div',
			wp.blockEditor.useBlockProps(),
			el( wp.components.Placeholder, {
				icon: 'format-image',
				label: __( 'Product Category Image', 'ks-origin' ),
				instructions: __( 'Displays the current product category’s thumbnail when one is assigned.', 'ks-origin' ),
			} )
		),
		save: () => null,
	} );
} )( window.wp );
