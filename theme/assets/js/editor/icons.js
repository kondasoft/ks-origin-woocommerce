/*
 * Site Editor side of the theme's icon set, shared by blocks with an icon setting (Trust badges,
 * Collapse). `inc/icons.php` defines the icons and prints them before this script as
 * `ksOrigin.icons`. Blocks use `ksOrigin.Icon` to preview an icon and `ksOrigin.IconControl` to pick
 * one: a theme icon, none, or a custom image from the media library.
 */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { BaseControl, Button, SelectControl } = wp.components;
	const { useSelect } = wp.data;
	const { __ } = wp.i18n;
	const ksOrigin = ( window.ksOrigin = window.ksOrigin || {} );
	const icons = ksOrigin.icons || {};

	const useMedia = ( id ) => useSelect( ( select ) => ( id ? select( 'core' ).getMedia( id, { context: 'view' } ) : null ), [ id ] );

	/*
	 * Previews an icon like ks_origin_render_icon(). The storefront inlines an uploaded SVG and
	 * recolors it; the preview masks it with the text color instead, which looks the same for
	 * single-color icons without putting an unchecked upload into the editor's page.
	 */
	ksOrigin.Icon = function Icon( { name, imageId, className = '' } ) {
		const media = useMedia( name === 'custom' ? imageId : 0 );
		const classes = ( 'ks-icon ' + className ).trim();

		if ( name === 'custom' ) {
			if ( ! media || ! media.source_url ) {
				return null;
			}
			if ( media.mime_type === 'image/svg+xml' ) {
				return el( 'span', {
					className: classes + ' ks-icon-custom',
					'aria-hidden': true,
					style: {
						display: 'inline-block',
						aspectRatio: '1',
						backgroundColor: 'currentColor',
						mask: `url("${ media.source_url }") center / contain no-repeat`,
					},
				} );
			}
			return el( 'img', { className: classes + ' ks-icon-custom', src: media.source_url, alt: media.alt_text || '' } );
		}

		const icon = icons[ name ];
		if ( ! icon ) {
			return null;
		}
		return el( 'svg', {
			className: classes,
			xmlns: 'http://www.w3.org/2000/svg',
			viewBox: icon.viewBox,
			fill: 'none',
			stroke: 'currentColor',
			strokeWidth: 1.5,
			strokeLinecap: 'round',
			strokeLinejoin: 'round',
			'aria-hidden': true,
			focusable: false,
			dangerouslySetInnerHTML: { __html: icon.body },
		} );
	};

	// Icon setting for a block's sidebar: writes `icon` and, for a custom image, `imageId`.
	ksOrigin.IconControl = function IconControl( { icon, imageId, onChange } ) {
		const media = useMedia( icon === 'custom' ? imageId : 0 );
		const options = [
			{ value: 'none', label: __( 'None', 'ks-origin' ) },
			...Object.keys( icons ).map( ( name ) => ( { value: name, label: icons[ name ].label } ) ),
			{ value: 'custom', label: __( 'Custom image', 'ks-origin' ) },
		];

		return el( Fragment, null,
			el( SelectControl, {
				label: __( 'Icon', 'ks-origin' ),
				value: icon,
				options,
				onChange: ( value ) => onChange( { icon: value } ),
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} ),
			icon === 'custom' && el( MediaUploadCheck, null,
				el( BaseControl, {
					help: __( 'Upload an SVG to draw the icon in the text color. WordPress accepts SVG uploads only with a plugin, such as Safe SVG; other images show as they are.', 'ks-origin' ),
				},
					el( 'div', { style: { display: 'flex', gap: '8px', alignItems: 'center', marginTop: '12px' } },
						media && media.source_url && el( 'img', { src: media.source_url, alt: '', style: { width: '40px', height: '40px', objectFit: 'contain' } } ),
						el( MediaUpload, {
							allowedTypes: [ 'image' ],
							value: imageId,
							onSelect: ( item ) => onChange( { imageId: item.id } ),
							render: ( { open } ) => el( Button, { variant: 'secondary', onClick: open }, imageId ? __( 'Replace image', 'ks-origin' ) : __( 'Choose image', 'ks-origin' ) ),
						} ),
						imageId && el( Button, { variant: 'tertiary', isDestructive: true, onClick: () => onChange( { imageId: undefined } ) }, __( 'Remove', 'ks-origin' ) )
					)
				)
			)
		);
	};
} )( window.wp );
