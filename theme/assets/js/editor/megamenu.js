/**
 * Site Editor controls for KS Origin desktop Mega menus:
 * - Image aspect ratio setting on Mega menu Navigation Submenus.
 * - Optional custom Media Library image picker (`ksImageId`) on Mega menu leaf links.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { Button, PanelBody, SelectControl } = wp.components;
	const { useSelect } = wp.data;
	const { __ } = wp.i18n;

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
} )( window.wp );
