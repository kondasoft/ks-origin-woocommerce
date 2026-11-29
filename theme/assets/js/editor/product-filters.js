/*
 * Site Editor preview and filter toggles for the KS Origin Product Filters block.
 */

( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, ToggleControl } = wp.components;

	wp.blocks.registerBlockType( 'ks-origin/product-filters', {
		apiVersion: 3,
		title: __( 'Product Filters (KS Origin)', 'ks-origin' ),
		description: __( 'Opens KS Origin’s filter drawer for WooCommerce product archives.', 'ks-origin' ),
		category: 'theme',
		icon: 'filter',
		supports: { html: false },
		attributes: {
			showAvailability: { type: 'boolean', default: true },
			showPrice: { type: 'boolean', default: true },
			showCategories: { type: 'boolean', default: true },
			showBrands: { type: 'boolean', default: true },
			showAttributes: { type: 'boolean', default: true },
			showRating: { type: 'boolean', default: true },
		},
		edit: ( { attributes, setAttributes } ) => {
			const blockProps = useBlockProps();

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Filters', 'ks-origin' ) },
						el( ToggleControl, {
							label: __( 'Availability', 'ks-origin' ),
							checked: attributes.showAvailability,
							onChange: ( value ) => setAttributes( { showAvailability: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Price', 'ks-origin' ),
							checked: attributes.showPrice,
							onChange: ( value ) => setAttributes( { showPrice: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Categories', 'ks-origin' ),
							checked: attributes.showCategories,
							onChange: ( value ) => setAttributes( { showCategories: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Brands', 'ks-origin' ),
							checked: attributes.showBrands,
							onChange: ( value ) => setAttributes( { showBrands: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Attributes', 'ks-origin' ),
							checked: attributes.showAttributes,
							onChange: ( value ) => setAttributes( { showAttributes: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Rating', 'ks-origin' ),
							checked: attributes.showRating,
							onChange: ( value ) => setAttributes( { showRating: value } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'button',
						{
							type: 'button',
							className: 'ks-filters-trigger',
							disabled: true,
						},
						el( 'span', { className: 'ks-filter-mobile-label' }, __( 'Filters', 'ks-origin' ) ),
						el( 'span', { className: 'ks-filter-desktop-label' }, __( 'Filter products', 'ks-origin' ) )
					)
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
