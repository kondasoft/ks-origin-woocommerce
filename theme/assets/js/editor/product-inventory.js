/* Site Editor preview for the product Inventory block. */
wp.blocks.registerBlockType( 'ks-origin/product-inventory', {
	apiVersion: 3,
	title: wp.i18n.__( 'Inventory (KS Origin)', 'ks-origin' ),
	category: 'theme',
	icon: 'archive',
	edit: () => wp.element.createElement(
		'div',
		wp.blockEditor.useBlockProps( { 'data-state': 'in-stock' } ),
		wp.i18n.__( 'In stock', 'ks-origin' )
	),
	save: () => null,
} );
