/**
 * Site Editor controls and theme blocks owned by KS Origin.
 *
 * 1. Adds a "Hide on scroll down" toggle to the Position panel of sticky Group blocks. The toggle
 *    stores the `ks-header-reveal` class, which assets/js/header-reveal.js picks up on the storefront.
 * 2. Registers the editor preview for the dynamic `ks-origin/cart-button` block so the Site Editor
 *    displays the same KS Origin shopping bag icon rendered on the storefront.
 *
 * Written as a plain script against the `wp` globals so the theme needs no build step.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } = wp.blockEditor;
	const { registerBlockType } = wp.blocks;
	const { Button, PanelBody, SelectControl, ToggleControl } = wp.components;
	const { useSelect } = wp.data;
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

	const MEGA_MENU_CLASS = 'is-style-mega-menu';
	const RATIO_CLASSES = [
		'ks-megamenu-ratio-square',
		'ks-megamenu-ratio-landscape',
		'ks-megamenu-ratio-portrait',
	];

	const withMegaMenuRatio = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/navigation-submenu' !== props.name ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );
			if ( ! classes.includes( MEGA_MENU_CLASS ) ) {
				return el( BlockEdit, props );
			}

			const currentRatio = RATIO_CLASSES.find( ( className ) => classes.includes( className ) ) || '';

			const setRatio = ( nextRatio ) => {
				const nextClasses = classes.filter( ( className ) => ! RATIO_CLASSES.includes( className ) );
				if ( nextRatio ) {
					nextClasses.push( nextRatio );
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
						{ title: __( 'Mega menu', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							label: __( 'Image aspect ratio', 'ks-origin' ),
							value: currentRatio,
							options: [
								{ label: __( 'Adapt to image', 'ks-origin' ), value: '' },
								{ label: __( 'Square (1:1)', 'ks-origin' ), value: 'ks-megamenu-ratio-square' },
								{ label: __( 'Landscape (4:3)', 'ks-origin' ), value: 'ks-megamenu-ratio-landscape' },
								{ label: __( 'Portrait (3:4)', 'ks-origin' ), value: 'ks-megamenu-ratio-portrait' },
							],
							onChange: setRatio,
						} )
					)
				)
			);
		},
		'withMegaMenuRatio'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/megamenu-ratio', withMegaMenuRatio );

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'ks-origin/megamenu-link-image-attr',
		( settings, name ) => {
			if ( 'core/navigation-link' !== name ) {
				return settings;
			}

			return {
				...settings,
				attributes: {
					...settings.attributes,
					ksImageId: {
						type: 'integer',
						default: 0,
					},
				},
			};
		}
	);

	const withMegaMenuLinkImage = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/navigation-link' !== props.name ) {
				return el( BlockEdit, props );
			}

			const imageId = props.attributes.ksImageId || 0;

			const { isMegaMenuChild, imageUrl } = useSelect(
				( select ) => {
					const blockEditor = select( 'core/block-editor' );
					const parents = blockEditor.getBlockParents( props.clientId );
					const directParent = parents.length ? blockEditor.getBlock( parents[ parents.length - 1 ] ) : null;
					const parentClasses = ( directParent?.attributes?.className || '' ).split( /\s+/ );
					const inMegaMenu =
						'core/navigation-submenu' === directParent?.name &&
						parentClasses.includes( MEGA_MENU_CLASS );

					let url = '';
					if ( inMegaMenu && imageId ) {
						const media = select( 'core' ).getMedia( imageId );
						url = media?.media_details?.sizes?.medium?.source_url || media?.source_url || '';
					}

					return { isMegaMenuChild: inMegaMenu, imageUrl: url };
				},
				[ props.clientId, imageId ]
			);

			if ( ! isMegaMenuChild ) {
				return el( BlockEdit, props );
			}

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Mega menu image', 'ks-origin' ) },
						imageUrl &&
							el( 'img', {
								src: imageUrl,
								alt: '',
								style: {
									display: 'block',
									width: '100%',
									height: 'auto',
									marginBottom: '12px',
									borderRadius: '4px',
								},
							} ),
						el(
							MediaUploadCheck,
							null,
							el( MediaUpload, {
								onSelect: ( media ) => props.setAttributes( { ksImageId: media?.id || 0 } ),
								allowedTypes: [ 'image' ],
								value: imageId || undefined,
								render: ( { open } ) =>
									el(
										'div',
										{ style: { display: 'flex', gap: '8px', flexWrap: 'wrap' } },
										el(
											Button,
											{ variant: 'secondary', onClick: open },
											imageId
												? __( 'Replace image', 'ks-origin' )
												: __( 'Select image', 'ks-origin' )
										),
										imageId > 0 &&
											el(
												Button,
												{
													variant: 'link',
													isDestructive: true,
													onClick: () => props.setAttributes( { ksImageId: 0 } ),
												},
												__( 'Remove', 'ks-origin' )
											)
									),
							} )
						),
						el(
							'p',
							{ className: 'components-base-control__help', style: { marginTop: '8px', marginBottom: 0 } },
							__( 'Overrides the automatic product or category image in the desktop Mega menu.', 'ks-origin' )
						)
					)
				)
			);
		},
		'withMegaMenuLinkImage'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/megamenu-link-image', withMegaMenuLinkImage );

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'ks-origin/cover-mobile-image-attr',
		( settings, name ) => {
			if ( 'core/cover' !== name ) {
				return settings;
			}

			return {
				...settings,
				attributes: {
					...settings.attributes,
					ksMobileImageId: {
						type: 'integer',
						default: 0,
					},
				},
			};
		}
	);

	const DESKTOP_ALIGN_CLASSES = [
		'ks-desktop-align-left',
		'ks-desktop-align-center',
		'ks-desktop-align-right',
	];

	const withCoverResponsive = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/cover' !== props.name ) {
				return el( BlockEdit, props );
			}

			const classes = ( props.attributes.className || '' ).split( /\s+/ ).filter( Boolean );
			const currentAlign = DESKTOP_ALIGN_CLASSES.find( ( className ) => classes.includes( className ) ) || '';
			const mobileImageId = props.attributes.ksMobileImageId || 0;
			const isVideoCover = 'video' === props.attributes.backgroundType;

			const mobileImageUrl = useSelect(
				( select ) => {
					if ( ! mobileImageId || isVideoCover ) {
						return '';
					}

					const media = select( 'core' ).getMedia( mobileImageId );
					return media?.media_details?.sizes?.medium?.source_url || media?.source_url || '';
				},
				[ mobileImageId, isVideoCover ]
			);

			const setDesktopAlign = ( nextAlign ) => {
				const nextClasses = classes.filter( ( className ) => ! DESKTOP_ALIGN_CLASSES.includes( className ) );
				if ( nextAlign ) {
					nextClasses.push( nextAlign );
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
						{ title: __( 'Responsive', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							label: __( 'Desktop alignment', 'ks-origin' ),
							help: __( 'Overrides text and button alignment at 1200px and wider.', 'ks-origin' ),
							value: currentAlign,
							options: [
								{ label: __( 'Same as mobile', 'ks-origin' ), value: '' },
								{ label: __( 'Left', 'ks-origin' ), value: 'ks-desktop-align-left' },
								{ label: __( 'Center', 'ks-origin' ), value: 'ks-desktop-align-center' },
								{ label: __( 'Right', 'ks-origin' ), value: 'ks-desktop-align-right' },
							],
							onChange: setDesktopAlign,
						} ),
						! isVideoCover &&
							el(
								'div',
								{ style: { marginTop: '16px' } },
								el(
									'p',
									{
										className: 'components-base-control__label',
										style: { marginTop: 0, marginBottom: '8px', display: 'block', fontSize: '11px', fontWeight: 500, textTransform: 'uppercase' },
									},
									__( 'Mobile image', 'ks-origin' )
								),
								mobileImageUrl &&
									el( 'img', {
										src: mobileImageUrl,
										alt: '',
										style: {
											display: 'block',
											width: '100%',
											height: 'auto',
											marginBottom: '12px',
											borderRadius: '4px',
										},
									} ),
								el(
									MediaUploadCheck,
									null,
									el( MediaUpload, {
										onSelect: ( media ) => props.setAttributes( { ksMobileImageId: media?.id || 0 } ),
										allowedTypes: [ 'image' ],
										value: mobileImageId || undefined,
										render: ( { open } ) =>
											el(
												'div',
												{ style: { display: 'flex', gap: '8px', flexWrap: 'wrap' } },
												el(
													Button,
													{ variant: 'secondary', onClick: open },
													mobileImageId
														? __( 'Replace mobile image', 'ks-origin' )
														: __( 'Select mobile image', 'ks-origin' )
												),
												mobileImageId > 0 &&
													el(
														Button,
														{
															variant: 'link',
															isDestructive: true,
															onClick: () => props.setAttributes( { ksMobileImageId: 0 } ),
														},
														__( 'Remove', 'ks-origin' )
													)
											),
									} )
								),
								el(
									'p',
									{ className: 'components-base-control__help', style: { marginTop: '8px', marginBottom: 0 } },
									__( 'Optional image shown below 600px. Uses the main Cover image on wider screens.', 'ks-origin' )
								)
							)
					)
				)
			);
		},
		'withCoverResponsive'
	);

	wp.hooks.addFilter( 'editor.BlockEdit', 'ks-origin/cover-responsive', withCoverResponsive );

	const searchIcon = el(
		'svg',
		{
			xmlns: 'http://www.w3.org/2000/svg',
			fill: 'none',
			className: 'ks-header-icon-button__icon',
			viewBox: '0 0 20 20',
			'aria-hidden': true,
		},
		el( 'circle', {
			cx: '9',
			cy: '9',
			r: '4.75',
			stroke: 'currentColor',
			strokeWidth: '1.5',
		} ),
		el( 'path', {
			d: 'm12.5 12.5 3.25 3.25',
			stroke: 'currentColor',
			strokeLinecap: 'round',
			strokeLinejoin: 'round',
			strokeWidth: '1.5',
		} )
	);

	registerBlockType( 'ks-origin/search-button', {
		title: __( 'Search Button', 'ks-origin' ),
		category: 'theme',
		icon: searchIcon,
		edit: () => {
			const blockProps = useBlockProps();
			return el(
				'div',
				blockProps,
				el( 'span', { className: 'ks-header-icon-button ks-search-button', 'aria-hidden': true }, searchIcon )
			);
		},
		save: () => null,
	} );

	const accountIcon = el(
		'svg',
		{
			xmlns: 'http://www.w3.org/2000/svg',
			fill: 'none',
			className: 'ks-header-icon-button__icon',
			viewBox: '0 0 20 20',
			'aria-hidden': true,
		},
		el( 'circle', {
			cx: '10',
			cy: '6.5',
			r: '2.75',
			stroke: 'currentColor',
			strokeWidth: '1.5',
		} ),
		el( 'path', {
			d: 'm5.172 14.591-.437.786a.588.588 0 0 0 .514.873h9.502a.588.588 0 0 0 .514-.873l-.437-.786a5.523 5.523 0 0 0-9.656 0',
			stroke: 'currentColor',
			strokeLinecap: 'round',
			strokeLinejoin: 'round',
			strokeWidth: '1.5',
		} )
	);

	registerBlockType( 'ks-origin/account-button', {
		title: __( 'Account Button', 'ks-origin' ),
		category: 'woocommerce',
		icon: accountIcon,
		edit: () => {
			const blockProps = useBlockProps();
			return el(
				'div',
				blockProps,
				el( 'span', { className: 'ks-header-icon-button ks-account-button', 'aria-hidden': true }, accountIcon )
			);
		},
		save: () => null,
	} );

	const cartIcons = {
		bag: el(
			'svg',
			{
				xmlns: 'http://www.w3.org/2000/svg',
				fill: 'none',
				className: 'ks-header-icon-button__icon',
				viewBox: '0 0 20 20',
				'aria-hidden': true,
			},
			el( 'path', {
				d: 'M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686',
				stroke: 'currentColor',
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				strokeWidth: '1.5',
			} )
		),
		cart: el(
			'svg',
			{
				xmlns: 'http://www.w3.org/2000/svg',
				fill: 'none',
				className: 'ks-header-icon-button__icon',
				viewBox: '0 0 20 20',
				'aria-hidden': true,
			},
			el( 'path', {
				d: 'M2.5 3.75h2.083l1.75 7.875a1.5 1.5 0 0 0 1.464 1.175h6.636a1.5 1.5 0 0 0 1.454-1.136l1.113-4.454H5.35',
				stroke: 'currentColor',
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				strokeWidth: '1.5',
			} ),
			el( 'circle', {
				cx: '8',
				cy: '16.25',
				r: '1.125',
				stroke: 'currentColor',
				strokeWidth: '1.5',
			} ),
			el( 'circle', {
				cx: '14.5',
				cy: '16.25',
				r: '1.125',
				stroke: 'currentColor',
				strokeWidth: '1.5',
			} )
		),
	};

	registerBlockType( 'ks-origin/cart-button', {
		title: __( 'Cart Button', 'ks-origin' ),
		category: 'woocommerce',
		icon: cartIcons.bag,
		attributes: {
			icon: {
				type: 'string',
				default: 'bag',
			},
		},
		edit: ( props ) => {
			const blockProps = useBlockProps();
			const iconStyle = 'cart' === props.attributes.icon ? 'cart' : 'bag';

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Settings', 'ks-origin' ) },
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							label: __( 'Icon style', 'ks-origin' ),
							value: iconStyle,
							options: [
								{ label: __( 'Bag', 'ks-origin' ), value: 'bag' },
								{ label: __( 'Cart', 'ks-origin' ), value: 'cart' },
							],
							onChange: ( icon ) => props.setAttributes( { icon } ),
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( 'span', { className: 'ks-header-icon-button ks-cart-button', 'aria-hidden': true }, cartIcons[ iconStyle ] )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
