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

	function buttonSettings( attributes, setAttributes, styleKey, sizeKey ) {
		return el( Fragment, null,
			el( SelectControl, {
				label: __( 'Style', 'ks-origin' ),
				value: attributes[ styleKey ],
				options: [
					{ value: 'accent', label: __( 'Accent solid', 'ks-origin' ) },
					{ value: 'accent-outline', label: __( 'Accent outline', 'ks-origin' ) },
					{ value: 'text', label: __( 'Text solid', 'ks-origin' ) },
					{ value: 'text-outline', label: __( 'Text outline', 'ks-origin' ) },
				],
				onChange: ( value ) => setAttributes( { [ styleKey ]: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( SelectControl, {
				label: __( 'Size', 'ks-origin' ),
				value: attributes[ sizeKey ],
				options: [
					{ value: 'sm', label: __( 'Small', 'ks-origin' ) },
					{ value: 'md', label: __( 'Medium', 'ks-origin' ) },
					{ value: 'lg', label: __( 'Large', 'ks-origin' ) },
				],
				onChange: ( value ) => setAttributes( { [ sizeKey ]: value } ),
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	wp.blocks.registerBlockType( 'ks-origin/buy-buttons', {
		apiVersion: 3,
		title: __( 'Buy Buttons (KS Origin)', 'ks-origin' ),
		description: __( 'Quantity, Add to cart, and an optional Buy it now button.', 'ks-origin' ),
		category: 'theme',
		icon: 'cart',
		usesContext: [ 'postId' ],
		supports: { html: false, spacing: { margin: [ 'top', 'bottom' ], padding: [ 'top', 'bottom' ] } },
		attributes: {
			showBuyNow: { type: 'boolean', default: false },
			buyNowStyle: { type: 'string', default: 'text-outline' },
			buyNowSize: { type: 'string', default: 'md' },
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
					buttonSettings( attributes, setAttributes, 'buttonStyle', 'buttonSize' )
				),
				el(
					PanelBody,
					{ title: __( 'Buy it now', 'ks-origin' ) },
					el( ToggleControl, {
						label: __( 'Show Buy it now', 'ks-origin' ),
						checked: attributes.showBuyNow,
						onChange: ( showBuyNow ) => setAttributes( { showBuyNow } ),
					} ),
					attributes.showBuyNow && buttonSettings( attributes, setAttributes, 'buyNowStyle', 'buyNowSize' )
				)
			),
			el(
				'div',
				useBlockProps(),
				el(
					'div',
					{ className: 'ks-buy-buttons-row ' + SIZE_CLASSES[ attributes.buttonSize ], 'data-button-style': attributes.buttonStyle },
					attributes.showQuantity && el(
						'div',
						{ className: 'ks-quantity-input ks-buy-buttons-quantity', style: { position: 'relative' } },
						el( 'span', { className: 'ks-quantity-input-button ks-quantity-input-decrease', 'aria-hidden': 'true' }, '−' ),
						el( 'input', { type: 'number', value: 1, readOnly: true, tabIndex: -1, style: { height: '100%', paddingInline: '2.5rem', textAlign: 'center' } } ),
						el( 'span', { className: 'ks-quantity-input-button ks-quantity-input-increase', 'aria-hidden': 'true' }, '+' )
					),
					el( 'span', { className: 'wp-element-button ks-buy-buttons-add' }, __( 'Add to cart', 'ks-origin' ) )
				),
				attributes.showBuyNow && el(
					'div',
					{ className: 'ks-buy-now-row', 'data-button-style': attributes.buyNowStyle },
					el( 'span', { className: 'wp-element-button ks-buy-buttons-add ks-button-' + attributes.buyNowSize }, __( 'Buy it now', 'ks-origin' ) )
				)
			)
		),
		save: () => null,
	} );
} )( window.wp );
