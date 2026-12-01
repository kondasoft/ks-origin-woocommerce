/* Site Editor controls and live preview for the `ks-origin/payment-icons` block. */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { CheckboxControl, PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;
	const { __ } = wp.i18n;

	const catalog = window.ksOriginPaymentIcons || {};
	const allSlugs = Object.keys( catalog );

	wp.blocks.registerBlockType( 'ks-origin/payment-icons', {
		apiVersion: 3,
		title: __( 'Payment icons (KS Origin)', 'ks-origin' ),
		description: __( 'Displays accepted payment method badges with an optional caption.', 'ks-origin' ),
		category: 'design',
		icon: 'money-alt',
		edit( { attributes, setAttributes } ) {
			const {
				methods = [ 'visa', 'mastercard', 'amex', 'paypal', 'applepay', 'googlepay' ],
				iconHeight = 18,
				align = 'center',
				showMessage = true,
				message = '',
			} = attributes;

			const toggleMethod = ( slug, checked ) => {
				const next = checked
					? allSlugs.filter( ( key ) => key === slug || methods.includes( key ) )
					: methods.filter( ( key ) => key !== slug );
				setAttributes( { methods: next } );
			};

			const visible = methods.filter( ( slug ) => catalog[ slug ] );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Payment methods', 'ks-origin' ) },
						allSlugs.map( ( slug ) =>
							el( CheckboxControl, {
								key: slug,
								label: catalog[ slug ].label,
								checked: methods.includes( slug ),
								onChange: ( checked ) => toggleMethod( slug, checked ),
								__nextHasNoMarginBottom: true,
							} )
						)
					),
					el(
						PanelBody,
						{ title: __( 'Display', 'ks-origin' ), initialOpen: false },
						el( RangeControl, {
							label: __( 'Icon height (px)', 'ks-origin' ),
							value: iconHeight,
							min: 16,
							max: 32,
							step: 1,
							onChange: ( value ) => setAttributes( { iconHeight: value ?? 18 } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( SelectControl, {
							label: __( 'Alignment', 'ks-origin' ),
							value: align,
							options: [
								{ value: 'start', label: __( 'Left', 'ks-origin' ) },
								{ value: 'center', label: __( 'Center', 'ks-origin' ) },
								{ value: 'end', label: __( 'Right', 'ks-origin' ) },
							],
							onChange: ( value ) => setAttributes( { align: value } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( ToggleControl, {
							label: __( 'Show caption', 'ks-origin' ),
							checked: !! showMessage,
							onChange: ( value ) => setAttributes( { showMessage: value } ),
							__nextHasNoMarginBottom: true,
						} ),
						showMessage &&
							el( TextControl, {
								label: __( 'Caption text', 'ks-origin' ),
								value: message,
								placeholder: __( 'Pay securely with trusted payment methods', 'ks-origin' ),
								onChange: ( value ) => setAttributes( { message: value } ),
								__nextHasNoMarginBottom: true,
								__next40pxDefaultSize: true,
							} )
					)
				),
				el(
					'div',
					useBlockProps( {
						'data-align': align,
						style: { '--ks-payment-icon-height': iconHeight / 16 + 'rem' },
					} ),
					visible.length
						? el(
								'ul',
								{ className: 'ks-payment-icons-list', role: 'list' },
								visible.map( ( slug ) =>
									el(
										'li',
										{ key: slug },
										el( 'img', {
											src: catalog[ slug ].url,
											alt: catalog[ slug ].label,
											width: 38,
											height: 24,
										} )
									)
								)
						  )
						: el(
								'p',
								{ className: 'ks-payment-icons-message' },
								__( 'Select at least one payment method in the block settings.', 'ks-origin' )
						  ),
					showMessage &&
						visible.length > 0 &&
						el(
							'p',
							{ className: 'ks-payment-icons-message' },
							message.trim() || __( 'Pay securely with trusted payment methods', 'ks-origin' )
						)
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
