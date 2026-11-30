/*
 * Site Editor preview for the KS Origin Buy buttons block. Templates have no product to show, so the
 * preview draws the quantity and the Add to cart button.
 */

( function ( wp ) {
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps } = wp.blockEditor;

	wp.blocks.registerBlockType( 'ks-origin/buy-buttons', {
		apiVersion: 3,
		title: __( 'Buy Buttons (KS Origin)', 'ks-origin' ),
		description: __( 'The quantity and the Add to cart button.', 'ks-origin' ),
		category: 'theme',
		icon: 'cart',
		usesContext: [ 'postId' ],
		supports: { html: false },
		edit: () => el(
			'div',
			useBlockProps(),
			el(
				'div',
				{ className: 'ks-buy-buttons-row' },
				el( 'input', { className: 'ks-buy-buttons-quantity', type: 'number', value: 1, readOnly: true, tabIndex: -1 } ),
				el( 'span', { className: 'wp-element-button ks-buy-buttons-add' }, __( 'Add to cart', 'ks-origin' ) )
			)
		),
		save: () => null,
	} );
} )( window.wp );
