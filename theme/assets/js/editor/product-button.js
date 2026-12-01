/**
 * Site Editor Size and Style settings for `woocommerce/product-button` (Add to cart / Select
 * options in product cards), matching Shopify KS Origin's card button controls. Choices are stored
 * as classes (`ks-button-md` and the shared `.ks-button-*` classes in `style.css`), so the
 * storefront needs no PHP.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	const SIZE_CLASSES = [ 'ks-button-md' ];
	const STYLE_CLASSES = [
		'ks-button-accent-outline',
		'ks-button-text',
		'ks-button-text-outline',
		'ks-button-surface',
	];

	const withProductButtonControls = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'woocommerce/product-button' !== props.name ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );
			const currentSize = SIZE_CLASSES.find( ( className ) => classes.includes( className ) ) || '';
			const currentStyle = STYLE_CLASSES.find( ( className ) => classes.includes( className ) ) || '';

			const updateGroupClass = ( group, nextValue ) => {
				const nextClasses = classes.filter( ( className ) => ! group.includes( className ) );
				if ( nextValue ) {
					nextClasses.push( nextValue );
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
						{ title: __( 'Button appearance', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Button style', 'ks-origin' ),
							value: currentStyle,
							options: [
								{ label: __( 'Accent solid', 'ks-origin' ), value: '' },
								{ label: __( 'Accent outline', 'ks-origin' ), value: 'ks-button-accent-outline' },
								{ label: __( 'Text solid', 'ks-origin' ), value: 'ks-button-text' },
								{ label: __( 'Text outline', 'ks-origin' ), value: 'ks-button-text-outline' },
								{ label: __( 'Surface', 'ks-origin' ), value: 'ks-button-surface' },
							],
							onChange: ( value ) => updateGroupClass( STYLE_CLASSES, value ),
						} ),
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Button size', 'ks-origin' ),
							value: currentSize,
							options: [
								{ label: __( 'Small', 'ks-origin' ), value: '' },
								{ label: __( 'Medium', 'ks-origin' ), value: 'ks-button-md' },
							],
							onChange: ( value ) => updateGroupClass( SIZE_CLASSES, value ),
						} )
					)
				)
			);
		},
		'withProductButtonControls'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/product-button-controls', withProductButtonControls );
} )( window.wp );
