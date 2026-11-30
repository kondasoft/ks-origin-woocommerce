/**
 * Site Editor "Sale badge" setting for `woocommerce/product-price`, like Shopify KS Origin's product
 * price block: on the product page (outside product cards) the price is followed by "Save 20%" (the
 * default, no class), "Save $10" (`ks-sale-badge-amount`), or nothing (`ks-sale-badge-hidden`).
 * Stored as a class, like the Product Button's Size; inc/product-price.php renders the badge.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	const BADGE_CLASSES = [ 'ks-sale-badge-amount', 'ks-sale-badge-hidden' ];

	const withSaleBadgeSetting = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'woocommerce/product-price' !== props.name ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );
			const current = BADGE_CLASSES.find( ( className ) => classes.includes( className ) ) || '';

			const setBadge = ( next ) => {
				const nextClasses = classes.filter( ( className ) => ! BADGE_CLASSES.includes( className ) );

				if ( next ) {
					nextClasses.push( next );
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
						{ title: __( 'Sale badge', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Sale badge', 'ks-origin' ),
							help: __( 'Shown beside the price on the product page when the product or selected variation is on sale. Product cards show the Sale badge on the image instead.', 'ks-origin' ),
							value: current,
							options: [
								{ label: __( 'Percentage saved', 'ks-origin' ), value: '' },
								{ label: __( 'Amount saved', 'ks-origin' ), value: 'ks-sale-badge-amount' },
								{ label: __( 'Hidden', 'ks-origin' ), value: 'ks-sale-badge-hidden' },
							],
							onChange: setBadge,
						} )
					)
				)
			);
		},
		'withSaleBadgeSetting'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/product-price-sale-badge', withSaleBadgeSetting );
} )( window.wp );
