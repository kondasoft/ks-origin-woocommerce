/* Site Editor controls for the product Share button. */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	wp.blocks.registerBlockType( 'ks-origin/product-share', {
		apiVersion: 3,
		title: __( 'Share (KS Origin)', 'ks-origin' ),
		category: 'theme',
		icon: 'share',
		edit( { attributes, setAttributes } ) {
			const control = ( key, label, options ) => el( SelectControl, {
				label, options, value: attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
			} );
			return el( Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: __( 'Button settings', 'ks-origin' ) },
					control( 'alignment', __( 'Alignment', 'ks-origin' ), [
						{ value: 'left', label: __( 'Left', 'ks-origin' ) },
						{ value: 'center', label: __( 'Center', 'ks-origin' ) },
						{ value: 'right', label: __( 'Right', 'ks-origin' ) },
					] ),
					control( 'buttonStyle', __( 'Style', 'ks-origin' ), [
						{ value: 'accent', label: __( 'Accent solid', 'ks-origin' ) },
						{ value: 'accent-outline', label: __( 'Accent outline', 'ks-origin' ) },
						{ value: 'text', label: __( 'Text solid', 'ks-origin' ) },
						{ value: 'text-outline', label: __( 'Text outline', 'ks-origin' ) },
					] ),
					control( 'buttonSize', __( 'Size', 'ks-origin' ), [
						{ value: 'sm', label: __( 'Small', 'ks-origin' ) },
						{ value: 'md', label: __( 'Medium', 'ks-origin' ) },
						{ value: 'lg', label: __( 'Large', 'ks-origin' ) },
					] )
				) ),
				el( 'div', useBlockProps( { 'data-alignment': attributes.alignment } ),
					el( 'span', { className: 'wp-element-button ks-share-trigger ks-button-' + attributes.buttonSize, 'data-style': attributes.buttonStyle },
						el( window.ksOrigin.Icon, { name: 'share' } ), __( 'Share', 'ks-origin' ) )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
