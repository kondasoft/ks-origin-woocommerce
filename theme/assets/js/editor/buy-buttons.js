/*
 * Site Editor preview and settings for the KS Origin Buy buttons block. Templates have no product to
 * show, so the preview draws the quantity and the Add to cart button.
 */

( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl } = wp.components;

	const SIZE_CLASSES = { sm: 'ks-button-sm ks-input-sm', md: '', lg: 'ks-button-lg ks-input-lg' };

	wp.blocks.registerBlockType( 'ks-origin/buy-buttons', {
		apiVersion: 3,
		title: __( 'Buy Buttons (KS Origin)', 'ks-origin' ),
		description: __( 'The quantity and the Add to cart button.', 'ks-origin' ),
		category: 'theme',
		icon: 'cart',
		usesContext: [ 'postId' ],
		supports: { html: false, spacing: { margin: [ 'top', 'bottom' ], padding: [ 'top', 'bottom' ] } },
		attributes: {
			showQuantity: { type: 'boolean', default: true },
			buttonStyle: { type: 'string', default: 'accent' },
			buttonSize: { type: 'string', default: 'md' },
		},
		edit: ( { attributes, setAttributes } ) => el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Quantity', 'ks-origin' ) },
					el( ToggleControl, {
						label: __( 'Show quantity selector', 'ks-origin' ),
						checked: attributes.showQuantity,
						onChange: ( showQuantity ) => setAttributes( { showQuantity } ),
						__nextHasNoMarginBottom: true,
					} )
				),
				el(
					PanelBody,
					{ title: __( 'Add to cart button', 'ks-origin' ) },
					el( SelectControl, {
						label: __( 'Style', 'ks-origin' ),
						value: attributes.buttonStyle,
						options: [
							{ value: 'accent', label: __( 'Accent solid', 'ks-origin' ) },
							{ value: 'accent-outline', label: __( 'Accent outline', 'ks-origin' ) },
							{ value: 'text', label: __( 'Text solid', 'ks-origin' ) },
							{ value: 'text-outline', label: __( 'Text outline', 'ks-origin' ) },
						],
						onChange: ( buttonStyle ) => setAttributes( { buttonStyle } ),
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label: __( 'Size', 'ks-origin' ),
						value: attributes.buttonSize,
						options: [
							{ value: 'sm', label: __( 'Small', 'ks-origin' ) },
							{ value: 'md', label: __( 'Medium', 'ks-origin' ) },
							{ value: 'lg', label: __( 'Large', 'ks-origin' ) },
						],
						onChange: ( buttonSize ) => setAttributes( { buttonSize } ),
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			el(
				'div',
				useBlockProps( {
					className: SIZE_CLASSES[ attributes.buttonSize ] || '',
					'data-button-style': attributes.buttonStyle,
				} ),
				el(
					'div',
					{ className: 'ks-buy-buttons-row' },
					attributes.showQuantity && el(
						'div',
						{ className: 'ks-quantity-input ks-buy-buttons-quantity', style: { position: 'relative' } },
						el( 'span', { className: 'ks-quantity-input-button ks-quantity-input-decrease', 'aria-hidden': 'true' }, '−' ),
						el( 'input', { type: 'number', value: 1, readOnly: true, tabIndex: -1, style: { height: '100%', paddingInline: '2.5rem', textAlign: 'center' } } ),
						el( 'span', { className: 'ks-quantity-input-button ks-quantity-input-increase', 'aria-hidden': 'true' }, '+' )
					),
					el( 'span', { className: 'wp-element-button ks-buy-buttons-add' }, __( 'Add to cart', 'ks-origin' ) )
				)
			)
		),
		save: () => null,
	} );
} )( window.wp );
