/**
 * Site Editor controls owned by KS Origin.
 *
 * Adds a "Hide on scroll down" toggle to the Position panel of sticky Group blocks. The toggle
 * stores the `ks-header-reveal` class, which assets/js/header-reveal.js picks up on the storefront.
 * Written as a plain script against the `wp` globals so the theme needs no build step.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { ToggleControl } = wp.components;
	const { __ } = wp.i18n;

	const REVEAL_CLASS = 'ks-header-reveal';

	const withHeaderReveal = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/group' !== props.name || 'sticky' !== props.attributes.style?.position?.type ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );

			const setReveal = ( isEnabled ) => {
				const nextClasses = classes.filter( ( className ) => REVEAL_CLASS !== className );

				if ( isEnabled ) {
					nextClasses.push( REVEAL_CLASS );
				}

				props.setAttributes( { className: nextClasses.length ? nextClasses.join( ' ' ) : undefined } );
			};

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					{ group: 'position' },
					// The Position panel stacks fills without spacing, so separate the toggle from the select.
					el(
						'div',
						{ style: { marginTop: '16px' } },
						el( ToggleControl, {
							__nextHasNoMarginBottom: true,
							label: __( 'Hide on scroll down', 'ks-origin' ),
							help: __(
								'Slides the sticky header out of view while shoppers scroll down and brings it back when they scroll up.',
								'ks-origin'
							),
							checked: classes.includes( REVEAL_CLASS ),
							onChange: setReveal,
						} )
					)
				)
			);
		},
		'withHeaderReveal'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/header-reveal', withHeaderReveal );
} )( window.wp );
