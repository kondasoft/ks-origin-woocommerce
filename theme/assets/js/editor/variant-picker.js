/*
 * Site Editor preview and settings for the KS Origin Variant picker block. Templates have no product
 * to show, so the preview draws sample options: color swatches and sizes.
 */

( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl } = wp.components;

	const SAMPLE_COLORS = [
		{ label: __( 'Black', 'ks-origin' ), color: '#1a1a1a' },
		{ label: __( 'Blue', 'ks-origin' ), color: '#2f5fb3' },
		{ label: __( 'Green', 'ks-origin' ), color: '#3f7d4e' },
	];

	const SAMPLE_SIZES = [ __( 'Small', 'ks-origin' ), __( 'Medium', 'ks-origin' ), __( 'Large', 'ks-origin' ) ];

	const sampleInput = ( checked ) => el( 'input', { className: 'ks-variant-picker-input', type: 'radio', checked, readOnly: true, tabIndex: -1 } );

	// Swatches look the same in both option styles, as on the storefront.
	const colorPreview = () => el(
		'fieldset',
		{ className: 'ks-variant-picker-option', key: 'color' },
		el(
			'legend',
			{ className: 'ks-variant-picker-label' },
			`${ __( 'Color', 'ks-origin' ) }: `,
			el( 'span', { className: 'ks-variant-picker-value' }, SAMPLE_COLORS[ 0 ].label )
		),
		el(
			'div',
			{ className: 'ks-variant-picker-choices' },
			SAMPLE_COLORS.map( ( sample, index ) => el(
				'label',
				{ className: 'ks-variant-picker-choice ks-variant-picker-swatch', key: sample.label, title: sample.label },
				sampleInput( 0 === index ),
				el( 'span', { className: 'ks-variant-picker-swatch-fill', style: { backgroundColor: sample.color } } )
			) )
		)
	);

	const sizePreview = ( optionStyle ) => {
		if ( 'select' === optionStyle ) {
			return el(
				'div',
				{ className: 'ks-variant-picker-option', key: 'size' },
				el( 'span', { className: 'ks-variant-picker-label' }, __( 'Size', 'ks-origin' ) ),
				el( 'select', { disabled: true }, el( 'option', null, __( 'Choose an option', 'ks-origin' ) ) )
			);
		}

		return el(
			'fieldset',
			{ className: 'ks-variant-picker-option', key: 'size' },
			el( 'legend', { className: 'ks-variant-picker-label' }, __( 'Size', 'ks-origin' ) ),
			el(
				'div',
				{ className: 'ks-variant-picker-choices' },
				SAMPLE_SIZES.map( ( size, index ) => el(
					'label',
					{ className: 'ks-variant-picker-choice', key: size },
					sampleInput( 0 === index ),
					el( 'span', null, size )
				) )
			)
		);
	};

	wp.blocks.registerBlockType( 'ks-origin/variant-picker', {
		apiVersion: 3,
		title: __( 'Variant Picker (KS Origin)', 'ks-origin' ),
		description: __( 'Lets shoppers choose a variable product’s options, such as color and size.', 'ks-origin' ),
		category: 'theme',
		icon: 'screenoptions',
		usesContext: [ 'postId' ],
		supports: { html: false, spacing: { margin: [ 'top', 'bottom' ], padding: [ 'top', 'bottom' ] } },
		attributes: {
			optionStyle: { type: 'string', default: 'radio' },
			swatchSize: { type: 'integer', default: 28 },
		},
		edit: ( { attributes, setAttributes } ) => el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Settings', 'ks-origin' ) },
					el( SelectControl, {
						label: __( 'Option style', 'ks-origin' ),
						value: attributes.optionStyle,
						options: [
							{ value: 'radio', label: __( 'Radio buttons', 'ks-origin' ) },
							{ value: 'select', label: __( 'Select fields', 'ks-origin' ) },
						],
						onChange: ( optionStyle ) => setAttributes( { optionStyle } ),
						__nextHasNoMarginBottom: true,
					} ),
					el( RangeControl, {
						label: __( 'Swatch size', 'ks-origin' ),
						help: __( 'For attributes of the “Color / image” type, which show color or image swatches.', 'ks-origin' ),
						value: attributes.swatchSize,
						min: 16,
						max: 48,
						step: 2,
						onChange: ( swatchSize ) => setAttributes( { swatchSize } ),
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			el(
				'div',
				useBlockProps( { style: { display: 'grid', gap: '1rem', '--ks-swatch-size': `${ attributes.swatchSize }px` } } ),
				colorPreview(),
				sizePreview( attributes.optionStyle )
			)
		),
		save: () => null,
	} );
} )( window.wp );
