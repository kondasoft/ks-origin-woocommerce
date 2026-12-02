/**
 * Site Editor Carousel panel for `woocommerce/product-template` and `core/post-template` (and
 * surfaced on their parent `woocommerce/product-collection` and `core/query` blocks so merchants
 * find the controls on whichever block they click first).
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl, ToggleControl } = wp.components;
	const { useDispatch, useSelect } = wp.data;
	const { __ } = wp.i18n;

	const TEMPLATE_BLOCKS = [ 'woocommerce/product-template', 'core/post-template' ];
	const WRAPPER_TO_TEMPLATE = {
		'woocommerce/product-collection': 'woocommerce/product-template',
		'core/query': 'core/post-template',
	};

	const CAROUSEL_ATTRIBUTES = {
		ksCarousel: {
			type: 'boolean',
			default: false,
		},
		ksCarouselMobileColumns: {
			type: 'integer',
			default: 0,
		},
		ksCarouselPartialSlideMobile: {
			type: 'boolean',
			default: true,
		},
		ksCarouselShowNavigation: {
			type: 'boolean',
			default: true,
		},
		ksCarouselAlignNavigationToMedia: {
			type: 'boolean',
			default: true,
		},
		ksCarouselShowProgress: {
			type: 'boolean',
			default: true,
		},
	};

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'ks-origin/carousel-attributes',
		( settings, name ) => {
			if ( ! TEMPLATE_BLOCKS.includes( name ) ) {
				return settings;
			}

			return {
				...settings,
				attributes: {
					...settings.attributes,
					...CAROUSEL_ATTRIBUTES,
				},
			};
		}
	);

	const findDescendantByName = ( blocks, targetName ) => {
		for ( const block of blocks || [] ) {
			if ( block.name === targetName ) {
				return block;
			}
			const found = findDescendantByName( block.innerBlocks, targetName );
			if ( found ) {
				return found;
			}
		}
		return null;
	};

	const withCarouselControls = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			const isTemplate = TEMPLATE_BLOCKS.includes( props.name );
			const targetTemplateName = WRAPPER_TO_TEMPLATE[ props.name ] || null;

			if ( ! isTemplate && ! targetTemplateName ) {
				return el( BlockEdit, props );
			}

			const { updateBlockAttributes } = useDispatch( 'core/block-editor' );

			const { targetClientId, targetName, targetAttrs, isWcCarousel } = useSelect(
				( select ) => {
					const editor = select( 'core/block-editor' );

					if ( isTemplate ) {
						let wcCarousel = false;
						if ( 'woocommerce/product-template' === props.name ) {
							const parents = editor.getBlockParentsByBlockName(
								props.clientId,
								'woocommerce/product-collection'
							);
							const parentBlock = parents.length
								? editor.getBlock( parents[ parents.length - 1 ] )
								: null;
							wcCarousel = 'carousel' === parentBlock?.attributes?.displayLayout?.type;
						}

						return {
							targetClientId: props.clientId,
							targetName: props.name,
							targetAttrs: props.attributes,
							isWcCarousel: wcCarousel,
						};
					}

					const ownBlock = editor.getBlock( props.clientId );
					const templateBlock = findDescendantByName(
						ownBlock?.innerBlocks,
						targetTemplateName
					);

					return {
						targetClientId: templateBlock?.clientId || null,
						targetName: targetTemplateName,
						targetAttrs: templateBlock?.attributes || null,
						isWcCarousel:
							'woocommerce/product-collection' === props.name &&
							'carousel' === props.attributes?.displayLayout?.type,
					};
				},
				[ props.clientId, props.name, props.attributes, isTemplate, targetTemplateName ]
			);

			if ( ! targetClientId || ! targetAttrs ) {
				return el( BlockEdit, props );
			}

			const setTargetAttrs = ( next ) => {
				if ( isTemplate ) {
					props.setAttributes( next );
				} else {
					updateBlockAttributes( targetClientId, next );
				}
			};

			const defaultMobileColumns = 'woocommerce/product-template' === targetName ? 2 : 1;
			const isCarouselActive = Boolean( targetAttrs.ksCarousel ) || isWcCarousel;
			const mobileColumns = targetAttrs.ksCarouselMobileColumns || defaultMobileColumns;
			const partialSlideMobile = false !== targetAttrs.ksCarouselPartialSlideMobile;
			const showNavigation = false !== targetAttrs.ksCarouselShowNavigation;
			const alignNavigationToMedia = false !== targetAttrs.ksCarouselAlignNavigationToMedia;
			const showProgress = false !== targetAttrs.ksCarouselShowProgress;

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{
							title: __( 'Carousel', 'ks-origin' ),
							initialOpen: isCarouselActive,
						},
						isWcCarousel
							? el(
									'p',
									{
										className: 'components-base-control__help',
										style: { marginTop: 0 },
									},
									__(
										'Carousel layout is active from the Product Collection display settings.',
										'ks-origin'
									)
								)
							: el( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: __( 'Display as carousel', 'ks-origin' ),
									help: __(
										'Turns the grid into a horizontal scroll-snap carousel on the storefront.',
										'ks-origin'
									),
									checked: Boolean( targetAttrs.ksCarousel ),
									onChange: ( value ) => setTargetAttrs( { ksCarousel: value } ),
								} ),
						isCarouselActive &&
							el(
								Fragment,
								null,
								el( RangeControl, {
									__nextHasNoMarginBottom: true,
									__next40pxDefaultSize: true,
									label: __( 'Mobile columns', 'ks-origin' ),
									help: __( 'Tablet layouts use up to 2 columns; desktop uses the block column count.', 'ks-origin' ),
									min: 1,
									max: 3,
									value: mobileColumns,
									onChange: ( value ) =>
										setTargetAttrs( {
											ksCarouselMobileColumns: value || defaultMobileColumns,
										} ),
								} ),
								el( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: __( 'Show part of next slide on mobile', 'ks-origin' ),
									checked: partialSlideMobile,
									onChange: ( value ) =>
										setTargetAttrs( { ksCarouselPartialSlideMobile: value } ),
								} ),
								el( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: __( 'Show navigation buttons', 'ks-origin' ),
									checked: showNavigation,
									onChange: ( value ) =>
										setTargetAttrs( { ksCarouselShowNavigation: value } ),
								} ),
								showNavigation &&
									el( ToggleControl, {
										__nextHasNoMarginBottom: true,
										label: __( 'Align navigation to media', 'ks-origin' ),
										help: __(
											'Centers the arrows against the card image instead of the full card.',
											'ks-origin'
										),
										checked: alignNavigationToMedia,
										onChange: ( value ) =>
											setTargetAttrs( {
												ksCarouselAlignNavigationToMedia: value,
											} ),
									} ),
								el( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: __( 'Show progress bar', 'ks-origin' ),
									checked: showProgress,
									onChange: ( value ) =>
										setTargetAttrs( { ksCarouselShowProgress: value } ),
								} )
							)
					)
				)
			);
		},
		'withCarouselControls'
	);

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'ks-origin/carousel-controls',
		withCarouselControls
	);
} )( window.wp );
