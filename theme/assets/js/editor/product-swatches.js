/* Site Editor controls and sample preview for the `ks-origin/product-swatches` block. */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	const sampleColors = [ '#1e3a5f', '#2f6f4e', '#8b5e3c', '#1a1a1a' ];

	wp.blocks.registerBlockType( 'ks-origin/product-swatches', {
		apiVersion: 3,
		title: __( 'Product swatches (KS Origin)', 'ks-origin' ),
		description: __( 'Shows clickable color or image swatches on variable product cards.', 'ks-origin' ),
		category: 'theme',
		icon: 'art',
		edit( { attributes, setAttributes } ) {
			const { swatchSize = 20, align = 'start' } = attributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Swatch settings', 'ks-origin' ) },
						el( RangeControl, {
							label: __( 'Swatch size (px)', 'ks-origin' ),
							value: swatchSize,
							min: 14,
							max: 36,
							step: 2,
							onChange: ( value ) => setAttributes( { swatchSize: value ?? 20 } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( SelectControl, {
							label: __( 'Alignment', 'ks-origin' ),
							value: align,
							options: [
								{ value: 'start', label: __( 'Left', 'ks-origin' ) },
								{ value: 'center', label: __( 'Center', 'ks-origin' ) },
								{ value: 'end', label: __( 'Right', 'ks-origin' ) },
							],
							onChange: ( value ) => setAttributes( { align: value } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} )
					)
				),
				el(
					'div',
					useBlockProps( {
						'data-align': align,
						style: { '--ks-card-swatch-size': swatchSize / 16 + 'rem' },
					} ),
					el(
						'ul',
						{ className: 'ks-product-swatches-list', role: 'list' },
						sampleColors.map( ( color, index ) =>
							el(
								'li',
								{ key: color, className: 'ks-product-swatch-item' },
								el(
									'span',
									{
										className: 'ks-product-swatch',
										style: index === 0 ? { borderColor: 'currentColor' } : undefined,
									},
									el( 'span', {
										className: 'ks-product-swatch-fill',
										style: { '--ks-swatch-color': color },
									} )
								)
							)
						)
					)
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
