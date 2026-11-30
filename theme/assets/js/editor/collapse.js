/* Site Editor controls and editable inner blocks for a Collapse row. */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, InnerBlocks, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;
	const { __ } = wp.i18n;
	const sources = [
		{ value: 'custom', label: __( 'Custom content', 'ks-origin' ) },
		{ value: 'description', label: __( 'Product description', 'ks-origin' ) },
		{ value: 'additional-information', label: __( 'Additional information', 'ks-origin' ) },
	];

	wp.blocks.registerBlockType( 'ks-origin/collapse', {
		apiVersion: 3,
		title: __( 'Collapse (KS Origin)', 'ks-origin' ),
		category: 'design',
		icon: 'arrow-down-alt2',
		edit( { attributes, setAttributes } ) {
			const { source = 'custom', heading = '', icon = 'none', openByDefault } = attributes;
			const headings = {
				custom: __( 'Details', 'ks-origin' ),
				description: __( 'Product details', 'ks-origin' ),
				'additional-information': __( 'Additional information', 'ks-origin' ),
			};
			return el( Fragment, null,
				el( InspectorControls, null,
					el( PanelBody, { title: __( 'Collapse settings', 'ks-origin' ) },
						el( TextControl, {
							label: __( 'Heading', 'ks-origin' ), value: heading, placeholder: headings[ source ],
							onChange: ( value ) => setAttributes( { heading: value } ),
						} ),
						el( SelectControl, {
							label: __( 'Icon', 'ks-origin' ), value: icon,
							options: [
								{ value: 'none', label: __( 'None', 'ks-origin' ) },
								{ value: 'file-text', label: __( 'File text', 'ks-origin' ) },
								{ value: 'list', label: __( 'List', 'ks-origin' ) },
								{ value: 'ruler', label: __( 'Ruler', 'ks-origin' ) },
								{ value: 'truck', label: __( 'Truck', 'ks-origin' ) },
								{ value: 'credit-card', label: __( 'Credit card', 'ks-origin' ) },
								{ value: 'refresh', label: __( 'Refresh', 'ks-origin' ) },
								{ value: 'return', label: __( 'Return', 'ks-origin' ) },
							],
							onChange: ( value ) => setAttributes( { icon: value } ),
						} ),
						el( SelectControl, {
							label: __( 'Content source', 'ks-origin' ), value: source, options: sources,
							onChange: ( value ) => setAttributes( { source: value } ),
						} ),
						el( ToggleControl, {
							label: __( 'Open by default', 'ks-origin' ), checked: !! openByDefault,
							onChange: ( value ) => setAttributes( { openByDefault: value } ),
						} )
					)
				),
				el( 'div', useBlockProps( { 'data-ks-collapse-icon': icon === 'none' ? undefined : icon } ),
					el( 'div', { className: 'ks-collapse-heading' }, heading || headings[ source ] ),
					el( 'div', { className: 'ks-collapse-content' },
						source === 'custom' ? el( InnerBlocks ) : el( 'p', null, source === 'description'
							? __( 'Displays the current product’s full description.', 'ks-origin' )
							: __( 'Displays the current product’s visible attributes, weight, and dimensions.', 'ks-origin' ) )
					)
				)
			);
		},
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
