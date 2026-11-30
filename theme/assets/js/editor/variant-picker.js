/*
 * Site Editor preview and settings for the KS Origin Variant picker block. Templates have no product
 * to show, so the preview draws sample options.
 */

( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;

	const SAMPLE_OPTIONS = [
		{ label: __( 'Color', 'ks-origin' ), values: [ __( 'Black', 'ks-origin' ), __( 'Blue', 'ks-origin' ), __( 'Green', 'ks-origin' ) ] },
		{ label: __( 'Size', 'ks-origin' ), values: [ __( 'Small', 'ks-origin' ), __( 'Medium', 'ks-origin' ), __( 'Large', 'ks-origin' ) ] },
	];

	const radioPreview = ( option ) => el(
		'fieldset',
		{ className: 'ks-variant-picker-option', key: option.label },
		el( 'legend', { className: 'ks-variant-picker-label' }, `${ option.label }: ${ option.values[ 0 ] }` ),
		el(
			'div',
			{ className: 'ks-variant-picker-choices' },
			option.values.map( ( value, index ) => el(
				'label',
				{ className: 'ks-variant-picker-choice', key: value },
				el( 'input', { className: 'ks-variant-picker-input', type: 'radio', checked: 0 === index, readOnly: true, tabIndex: -1 } ),
				el( 'span', null, value )
			) )
		)
	);

	const selectPreview = ( option ) => el(
		'div',
		{ className: 'ks-variant-picker-option', key: option.label },
		el( 'span', { className: 'ks-variant-picker-label' }, option.label ),
		el(
			'select',
			{ disabled: true },
			el( 'option', null, __( 'Choose an option', 'ks-origin' ) )
		)
	);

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
					} )
				)
			),
			el(
				'div',
				useBlockProps( { style: { display: 'grid', gap: '1rem' } } ),
				SAMPLE_OPTIONS.map( 'select' === attributes.optionStyle ? selectPreview : radioPreview )
			)
		),
		save: () => null,
	} );
} )( window.wp );
