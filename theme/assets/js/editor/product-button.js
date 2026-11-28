/**
 * Site Editor Size setting for `woocommerce/product-button` (Add to cart in product cards), like
 * Shopify KS Origin's card button size: Small (the default, no class) or Medium (`ks-button-md`).
 * The choice is stored as a class, so the storefront needs no PHP; product-button.css sets the size.
 * A setting rather than a block style, because the block's Styles panel already holds Fill and Outline.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	const SIZE_CLASSES = [ 'ks-button-md' ];

	const withProductButtonSize = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'woocommerce/product-button' !== props.name ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );
			const currentSize = SIZE_CLASSES.find( ( className ) => classes.includes( className ) ) || '';

			const setSize = ( nextSize ) => {
				const nextClasses = classes.filter( ( className ) => ! SIZE_CLASSES.includes( className ) );
				if ( nextSize ) {
					nextClasses.push( nextSize );
				}

				props.setAttributes( { className: nextClasses.length ? nextClasses.join( ' ' ) : undefined } );
			};

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Size', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Button size', 'ks-origin' ),
							value: currentSize,
							options: [
								{ label: __( 'Small', 'ks-origin' ), value: '' },
								{ label: __( 'Medium', 'ks-origin' ), value: 'ks-button-md' },
							],
							onChange: setSize,
						} )
					)
				)
			);
		},
		'withProductButtonSize'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/product-button-size', withProductButtonSize );
} )( window.wp );
