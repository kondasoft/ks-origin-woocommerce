/*
 * Site Editor preview and settings for the KS Origin Product Gallery block. Templates have no
 * product to show, so the preview draws empty frames in the chosen aspect ratio.
 */

( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl } = wp.components;

	const PREVIEW_THUMBNAILS = 4;

	const RATIO_OPTIONS = [
		{ value: 'adapt', label: __( 'Adapt to media', 'ks-origin' ) },
		{ value: 'square', label: __( 'Square (1:1)', 'ks-origin' ) },
		{ value: 'landscape', label: __( 'Landscape (4:3)', 'ks-origin' ) },
		{ value: 'widescreen', label: __( 'Widescreen (16:9)', 'ks-origin' ) },
		{ value: 'portrait', label: __( 'Portrait (3:4)', 'ks-origin' ) },
		{ value: 'vertical', label: __( 'Vertical (9:16)', 'ks-origin' ) },
	];

	const previewFrame = {
		background: 'color-mix(in srgb, currentColor 6%, transparent)',
	};

	const chevron = ( path ) => el(
		'svg',
		{ className: 'ks-product-gallery-chevron', width: 20, height: 20, viewBox: '0 0 20 20', fill: 'none', 'aria-hidden': 'true' },
		el( 'path', { d: path, stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round' } )
	);

	wp.blocks.registerBlockType( 'ks-origin/product-gallery', {
		apiVersion: 3,
		title: __( 'Product Gallery (KS Origin)', 'ks-origin' ),
		description: __( 'Shows the product’s images one at a time, with thumbnails below.', 'ks-origin' ),
		category: 'theme',
		icon: 'format-gallery',
		usesContext: [ 'postId' ],
		supports: { html: false, spacing: { margin: [ 'top', 'bottom' ], padding: [ 'top', 'bottom' ] } },
		attributes: {
			mediaRatio: { type: 'string', default: 'adapt' },
			transition: { type: 'string', default: 'slide' },
			showNavigation: { type: 'boolean', default: true },
			showCounter: { type: 'boolean', default: true },
			showThumbnails: { type: 'boolean', default: true },
			fullScreen: { type: 'boolean', default: true },
			fullScreenThumbnails: { type: 'boolean', default: true },
		},
		edit: ( { attributes, setAttributes } ) => {
			const blockProps = useBlockProps( { 'data-media-ratio': attributes.mediaRatio } );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Gallery', 'ks-origin' ) },
						el( SelectControl, {
							label: __( 'Media aspect ratio', 'ks-origin' ),
							help: __( 'Adapt to media sizes the gallery to the first image. The other ratios crop every image to fill the gallery.', 'ks-origin' ),
							value: attributes.mediaRatio,
							options: RATIO_OPTIONS,
							onChange: ( value ) => setAttributes( { mediaRatio: value } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( 'div', { style: { height: '16px' } } ),
						el( SelectControl, {
							label: __( 'Transition', 'ks-origin' ),
							help: __( 'The full-screen gallery always fades between images.', 'ks-origin' ),
							value: attributes.transition,
							options: [
								{ value: 'slide', label: __( 'Slide', 'ks-origin' ) },
								{ value: 'fade', label: __( 'Fade', 'ks-origin' ) },
							],
							onChange: ( value ) => setAttributes( { transition: value } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( 'div', { style: { height: '16px' } } ),
						el( ToggleControl, {
							label: __( 'Show navigation buttons', 'ks-origin' ),
							checked: attributes.showNavigation,
							onChange: ( value ) => setAttributes( { showNavigation: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( 'div', { style: { height: '16px' } } ),
						el( ToggleControl, {
							label: __( 'Show image counter', 'ks-origin' ),
							checked: attributes.showCounter,
							onChange: ( value ) => setAttributes( { showCounter: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( 'div', { style: { height: '16px' } } ),
						el( ToggleControl, {
							label: __( 'Show thumbnails', 'ks-origin' ),
							checked: attributes.showThumbnails,
							onChange: ( value ) => setAttributes( { showThumbnails: value } ),
							__nextHasNoMarginBottom: true,
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Full-screen gallery', 'ks-origin' ) },
						el( ToggleControl, {
							label: __( 'Enable full-screen gallery', 'ks-origin' ),
							help: __( 'Shoppers open it from an image or the expand button, then click an image to zoom.', 'ks-origin' ),
							checked: attributes.fullScreen,
							onChange: ( value ) => setAttributes( { fullScreen: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						attributes.fullScreen && el( 'div', { style: { height: '16px' } } ),
						attributes.fullScreen && el( ToggleControl, {
							label: __( 'Show thumbnails', 'ks-origin' ),
							checked: attributes.fullScreenThumbnails,
							onChange: ( value ) => setAttributes( { fullScreenThumbnails: value } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'ks-product-gallery-stage', style: previewFrame },
						attributes.fullScreen && el(
							'span',
							{ className: 'ks-product-gallery-button ks-product-gallery-expand', style: { opacity: 1 } },
							el(
								'svg',
								{ width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', 'aria-hidden': 'true' },
								el( 'path', { d: 'M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round' } )
							)
						),
						attributes.showNavigation && el(
							'div',
							{ className: 'ks-product-gallery-controls' },
							el( 'span', { className: 'ks-product-gallery-button' }, chevron( 'm12.5 5.5-4.5 4.5 4.5 4.5' ) ),
							el( 'span', { className: 'ks-product-gallery-button' }, chevron( 'm7.5 5.5 4.5 4.5-4.5 4.5' ) )
						),
						attributes.showCounter && el(
							'span',
							{ className: 'ks-product-gallery-counter' },
							`1 / ${ PREVIEW_THUMBNAILS }`
						)
					),
					attributes.showThumbnails && el(
						'ul',
						{
							className: 'ks-product-gallery-thumbnails',
							role: 'list',
							style: { '--ks-product-gallery-thumbnail-count': PREVIEW_THUMBNAILS },
						},
						Array.from( { length: PREVIEW_THUMBNAILS }, ( _, index ) =>
							el(
								'li',
								{ key: index },
								el( 'span', {
									className: 'ks-product-gallery-thumbnail',
									'aria-current': 0 === index ? 'true' : undefined,
									style: previewFrame,
								} )
							)
						)
					)
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
