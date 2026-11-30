/* Site Editor controls for the Trust badges block and the Trust badge blocks inside it. */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, InnerBlocks, RichText, useBlockProps, useInnerBlocksProps } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl } = wp.components;
	const { __ } = wp.i18n;
	const { Icon, IconControl } = window.ksOrigin;

	const badge = ( icon, text ) => [ 'ks-origin/trust-badge', { icon, text } ];

	wp.blocks.registerBlockType( 'ks-origin/trust-badges', {
		apiVersion: 3,
		title: __( 'Trust badges (KS Origin)', 'ks-origin' ),
		description: __( 'A row of badges with an icon and a short line of text, such as shipping, secure checkout, and returns.', 'ks-origin' ),
		category: 'design',
		icon: 'shield',
		edit( { attributes, setAttributes } ) {
			const { layout = 'horizontal', iconSize = 24 } = attributes;
			const innerBlocksProps = useInnerBlocksProps(
				useBlockProps( {
					role: 'list',
					'data-layout': layout,
					style: { '--ks-trust-badge-icon-size': iconSize / 16 + 'rem' },
				} ),
				{
					allowedBlocks: [ 'ks-origin/trust-badge' ],
					defaultBlock: { name: 'ks-origin/trust-badge', attributes: { icon: 'truck' } },
					directInsert: true,
					orientation: layout === 'vertical' ? 'vertical' : 'horizontal',
					template: [
						badge( 'truck', __( 'Fast shipping', 'ks-origin' ) ),
						badge( 'lock', __( 'Secure checkout', 'ks-origin' ) ),
						badge( 'refresh', __( 'Easy returns', 'ks-origin' ) ),
					],
				}
			);

			return el( Fragment, null,
				el( InspectorControls, null,
					el( PanelBody, { title: __( 'Trust badges settings', 'ks-origin' ) },
						el( SelectControl, {
							label: __( 'Layout', 'ks-origin' ),
							value: layout,
							options: [
								{ value: 'horizontal', label: __( 'Horizontal', 'ks-origin' ) },
								{ value: 'vertical', label: __( 'Vertical', 'ks-origin' ) },
							],
							onChange: ( value ) => setAttributes( { layout: value } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( RangeControl, {
							label: __( 'Icon size (px)', 'ks-origin' ),
							value: iconSize,
							min: 16,
							max: 64,
							step: 2,
							onChange: ( value ) => setAttributes( { iconSize: value ?? 24 } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} )
					)
				),
				el( 'ul', innerBlocksProps )
			);
		},
		save: () => el( InnerBlocks.Content ),
	} );

	wp.blocks.registerBlockType( 'ks-origin/trust-badge', {
		apiVersion: 3,
		title: __( 'Trust badge (KS Origin)', 'ks-origin' ),
		description: __( 'One badge: an icon and a short line of text.', 'ks-origin' ),
		category: 'design',
		parent: [ 'ks-origin/trust-badges' ],
		icon: 'yes-alt',
		supports: { html: false, reusable: false },
		edit( { attributes, setAttributes } ) {
			const { icon = 'truck', imageId, text = '' } = attributes;

			return el( Fragment, null,
				el( InspectorControls, null,
					el( PanelBody, { title: __( 'Badge settings', 'ks-origin' ) },
						el( IconControl, { icon, imageId, onChange: setAttributes } )
					)
				),
				el( 'li', useBlockProps(),
					el( Icon, { name: icon, imageId } ),
					el( RichText, {
						tagName: 'span',
						className: 'ks-trust-badge-text',
						value: text,
						placeholder: __( 'Badge text', 'ks-origin' ),
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						onChange: ( value ) => setAttributes( { text: value } ),
					} )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
