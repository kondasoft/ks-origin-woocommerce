/**
 * Site Editor Responsive panel for `core/cover`:
 * - Desktop alignment (`>= 1200px`) via `ks-desktop-align-*` utility classes.
 * - Optional mobile image (`< 600px`) via the `ksMobileImageId` attribute.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { Button, PanelBody, SelectControl } = wp.components;
	const { useSelect } = wp.data;
	const { __ } = wp.i18n;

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
} )( window.wp );
