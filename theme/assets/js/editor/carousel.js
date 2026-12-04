/**
 * Site Editor Carousel panel, placed beside each platform's own layout setting:
 * - `woocommerce/product-collection`: shown while WooCommerce's Layout is set to Carousel, which is
 *   the switch. The options are Product Collection attributes; the server passes them to Product
 *   Template through block context.
 * - `core/post-template` and `core/term-template`: a "Display as carousel" toggle plus the options,
 *   since core keeps its List/Grid setting there. Post Template controls also appear on `core/query`.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl, ToggleControl } = wp.components;
	const { useDispatch, useSelect } = wp.data;
	const { __ } = wp.i18n;

	const OPTION_ATTRIBUTES = {
		// 0 means use the block's default mobile columns (2 for products and categories, 1 for posts).
		ksCarouselMobileColumns: {
			type: 'integer',
			default: 0,
		},
		ksCarouselPartialSlideMobile: {
			type: 'boolean',
			default: true,
		},
		ksCarouselShowNavigation: {
			type: 'boolean',
			default: true,
		},
		ksCarouselAlignNavigationToMedia: {
			type: 'boolean',
			default: true,
		},
		ksCarouselShowProgress: {
			type: 'boolean',
			default: true,
		},
	};

	const TEMPLATE_ATTRIBUTES = {
		ksCarousel: {
			type: 'boolean',
			default: false,
		},
		...OPTION_ATTRIBUTES,
	};

	const BLOCK_ATTRIBUTES = {
		'woocommerce/product-collection': OPTION_ATTRIBUTES,
		'core/post-template': TEMPLATE_ATTRIBUTES,
		'core/term-template': TEMPLATE_ATTRIBUTES,
	};

	// Template blocks with the toggle and their default mobile columns.
	const TEMPLATES = {
		'core/post-template': { defaultMobileColumns: 1 },
		'core/term-template': { defaultMobileColumns: 2 },
	};

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'ks-origin/carousel-attributes',
		( settings, name ) => {
			if ( ! BLOCK_ATTRIBUTES[ name ] ) {
				return settings;
			}

			return {
				...settings,
				attributes: {
					...settings.attributes,
					...BLOCK_ATTRIBUTES[ name ],
				},
			};
		}
	);

	const findDescendantByName = ( blocks, targetName ) => {
		for ( const block of blocks || [] ) {
			if ( block.name === targetName ) {
				return block;
			}
			const found = findDescendantByName( block.innerBlocks, targetName );
			if ( found ) {
				return found;
			}
		}
		return null;
	};

	/**
	 * Option controls shared by products and posts.
	 *
	 * @param {Object}   attrs                Attributes holding the options.
	 * @param {Function} setAttrs             Saves changed options.
	 * @param {number}   defaultMobileColumns Mobile columns when none are set.
	 * @return {Object} Element.
	 */
	const optionControls = ( attrs, setAttrs, defaultMobileColumns ) => {
		const showNavigation = false !== attrs.ksCarouselShowNavigation;

		return el(
			Fragment,
			null,
			el( RangeControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: __( 'Mobile columns', 'ks-origin' ),
				help: __(
					'Tablet layouts use up to 2 columns; desktop uses the block column count.',
					'ks-origin'
				),
				min: 1,
				max: 3,
				value: attrs.ksCarouselMobileColumns || defaultMobileColumns,
				onChange: ( value ) =>
					setAttrs( { ksCarouselMobileColumns: value || defaultMobileColumns } ),
			} ),
			el( ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Show part of next slide on mobile', 'ks-origin' ),
				checked: false !== attrs.ksCarouselPartialSlideMobile,
				onChange: ( value ) => setAttrs( { ksCarouselPartialSlideMobile: value } ),
			} ),
			el( ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Show navigation buttons', 'ks-origin' ),
				checked: showNavigation,
				onChange: ( value ) => setAttrs( { ksCarouselShowNavigation: value } ),
			} ),
			showNavigation &&
				el( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Align navigation to media', 'ks-origin' ),
					help: __(
						'Centers the arrows against the card image instead of the full card.',
						'ks-origin'
					),
					checked: false !== attrs.ksCarouselAlignNavigationToMedia,
					onChange: ( value ) =>
						setAttrs( { ksCarouselAlignNavigationToMedia: value } ),
				} ),
			el( ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Show progress bar', 'ks-origin' ),
				checked: false !== attrs.ksCarouselShowProgress,
				onChange: ( value ) => setAttrs( { ksCarouselShowProgress: value } ),
			} )
		);
	};

	const carouselPanel = ( initialOpen, children ) =>
		el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{
					title: __( 'Carousel', 'ks-origin' ),
					initialOpen,
				},
				children
			)
		);

	/**
	 * Product Collection: the options show only while WooCommerce's Layout is Carousel.
	 *
	 * @param {Object} props Block edit props.
	 * @return {Object} Element.
	 */
	const ProductCollectionControls = ( props ) => {
		if ( 'carousel' !== props.attributes?.displayLayout?.type ) {
			return null;
		}

		return carouselPanel( true, optionControls( props.attributes, props.setAttributes, 2 ) );
	};

	/**
	 * Carousel toggle and options saved on Post Template or Term Template. Query Loop also shows
	 * the controls for its Post Template.
	 *
	 * @param {Object} props Block edit props.
	 * @return {Object|null} Element.
	 */
	const TemplateControls = ( props ) => {
		const isTemplate = Boolean( TEMPLATES[ props.name ] );
		const templateName = isTemplate ? props.name : 'core/post-template';
		const { updateBlockAttributes } = useDispatch( 'core/block-editor' );

		const template = useSelect(
			( select ) => {
				if ( isTemplate ) {
					return null;
				}

				return findDescendantByName(
					select( 'core/block-editor' ).getBlock( props.clientId )?.innerBlocks,
					templateName
				);
			},
			[ props.clientId, isTemplate, templateName ]
		);

		const attrs = isTemplate ? props.attributes : template?.attributes;

		if ( ! attrs ) {
			return null;
		}

		const setAttrs = ( next ) =>
			isTemplate ? props.setAttributes( next ) : updateBlockAttributes( template.clientId, next );
		const isCarousel = Boolean( attrs.ksCarousel );

		return carouselPanel(
			isCarousel,
			el(
				Fragment,
				null,
				el( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Display as carousel', 'ks-origin' ),
					help: __(
						'Turns the grid into a horizontal scroll-snap carousel on the storefront.',
						'ks-origin'
					),
					checked: isCarousel,
					onChange: ( value ) => setAttrs( { ksCarousel: value } ),
				} ),
				isCarousel &&
					optionControls( attrs, setAttrs, TEMPLATES[ templateName ].defaultMobileColumns )
			)
		);
	};

	const CONTROLS = {
		'woocommerce/product-collection': ProductCollectionControls,
		'core/post-template': TemplateControls,
		'core/query': TemplateControls,
		'core/term-template': TemplateControls,
	};

	const withCarouselControls = wp.compose.createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			const Controls = CONTROLS[ props.name ];

			if ( ! Controls ) {
				return el( BlockEdit, props );
			}

			return el( Fragment, null, el( BlockEdit, props ), el( Controls, props ) );
		},
		'withCarouselControls'
	);

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'ks-origin/carousel-controls',
		withCarouselControls
	);

	/*
	 * Canvas preview. The editor draws Product Template, Post Template, and Term Template in
	 * JavaScript, so the server's `<ks-carousel>` wrapper never appears there. Instead, the template's list gets the
	 * track class, the column variables, and the option flags, and carousel.css lays it out like the
	 * storefront (see its "Site Editor preview" section).
	 */
	const clampColumns = ( value, min, max ) => Math.max( min, Math.min( max, value ) );

	const usePreviewSettings = ( name, clientId, attributes ) =>
		useSelect(
			( select ) => {
				if ( TEMPLATES[ name ] ) {
					if ( ! attributes.ksCarousel ) {
						return null;
					}

					return {
						options: attributes,
						desktopColumns: attributes.layout?.columnCount || 3,
						defaultMobileColumns: TEMPLATES[ name ].defaultMobileColumns,
					};
				}

				if ( 'woocommerce/product-template' !== name ) {
					return null;
				}

				const editor = select( 'core/block-editor' );
				const parents = editor.getBlockParentsByBlockName(
					clientId,
					'woocommerce/product-collection'
				);
				const collection = parents.length
					? editor.getBlockAttributes( parents[ parents.length - 1 ] )
					: null;

				if ( 'carousel' !== collection?.displayLayout?.type ) {
					return null;
				}

				return {
					options: collection,
					desktopColumns: collection.displayLayout.columns || 4,
					defaultMobileColumns: 2,
				};
			},
			[ name, clientId, attributes ]
		);

	const PREVIEW_BLOCKS = [ 'woocommerce/product-template', 'core/post-template', 'core/term-template' ];
	const MEDIA_SELECTOR =
		'.wc-block-components-product-image, .ks-article-card-media, .wp-block-post-featured-image, .wp-block-ks-origin-product-category-image, img';

	const chevron = ( path ) =>
		el(
			'svg',
			{
				'aria-hidden': true,
				className: 'ks-carousel-chevron',
				width: 20,
				height: 20,
				viewBox: '0 0 20 20',
				fill: 'none',
			},
			el( 'path', {
				d: path,
				stroke: 'currentColor',
				strokeWidth: 1.5,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
			} )
		);

	/**
	 * Measures the preview like `<ks-carousel>` does on the storefront: whether the cards overflow
	 * the track, and the arrows' vertical position (centre of the first card's media, or of the
	 * first card when "Align navigation to media" is off).
	 *
	 * @param {Object}  wrapperRef   Ref to the track wrapper.
	 * @param {boolean} alignToMedia Whether arrows align to the card media.
	 * @return {{scrollable: boolean, controlTop: (number|null), progress: number}} Measurements;
	 *         `progress` is the visible share of the cards, in percent.
	 */
	const usePreviewMeasurements = ( wrapperRef, alignToMedia ) => {
		const [ state, setState ] = wp.element.useState( {
			scrollable: true,
			controlTop: null,
			progress: 0,
		} );

		wp.element.useEffect( () => {
			const wrapper = wrapperRef.current;
			const view = wrapper?.ownerDocument?.defaultView;

			if ( ! wrapper || ! view ) {
				return undefined;
			}

			const measure = () => {
				const track = wrapper.querySelector( '[data-ks-carousel-preview]' );
				const firstItem = track?.firstElementChild;

				if ( ! track || ! firstItem ) {
					return;
				}

				const target =
					( alignToMedia && firstItem.querySelector( MEDIA_SELECTOR ) ) || firstItem;
				const wrapperBounds = wrapper.getBoundingClientRect();
				const targetBounds = target.getBoundingClientRect();
				const controlTop =
					targetBounds.height > 0
						? Math.round( targetBounds.top - wrapperBounds.top + targetBounds.height / 2 )
						: null;
				const scrollable = track.scrollWidth - track.clientWidth > 1;
				const progress =
					track.scrollWidth > 0
						? Math.round( ( track.clientWidth / track.scrollWidth ) * 100 )
						: 0;

				setState( ( previous ) =>
					previous.scrollable === scrollable &&
					previous.controlTop === controlTop &&
					previous.progress === progress
						? previous
						: { scrollable, controlTop, progress }
				);
			};

			let frame = 0;
			const scheduleMeasure = () => {
				view.cancelAnimationFrame( frame );
				frame = view.requestAnimationFrame( measure );
			};

			// Card media loads after the first layout and resizes the wrapper; editing the cards
			// (adding or removing inner blocks) changes the first card's layout.
			const observer = new view.ResizeObserver( scheduleMeasure );
			observer.observe( wrapper );
			const mutations = new view.MutationObserver( scheduleMeasure );
			mutations.observe( wrapper, { childList: true, subtree: true } );
			scheduleMeasure();

			return () => {
				view.cancelAnimationFrame( frame );
				observer.disconnect();
				mutations.disconnect();
			};
		}, [ wrapperRef, alignToMedia ] );

		return state;
	};

	/**
	 * Editor stand-in for `<ks-carousel>`: the template's list as the track, plus decorative
	 * arrows and a static progress bar with the storefront's classes.
	 *
	 * @param {Object} props Preview props.
	 * @return {Object} Element.
	 */
	const CarouselPreviewFrame = ( { options, children } ) => {
		const wrapperRef = wp.element.useRef( null );
		const showNavigation = false !== options.ksCarouselShowNavigation;
		const showProgress = false !== options.ksCarouselShowProgress;
		const { scrollable, controlTop, progress } = usePreviewMeasurements(
			wrapperRef,
			false !== options.ksCarouselAlignNavigationToMedia
		);
		const controlStyle = null === controlTop ? undefined : { top: `${ controlTop }px` };

		return el(
			'div',
			{ className: 'ks-carousel ks-carousel-editor-preview' },
			el(
				'div',
				{ className: 'ks-carousel-track-wrapper', ref: wrapperRef },
				children,
				showNavigation &&
					scrollable &&
					el(
						'div',
						{ className: 'ks-carousel-controls', 'aria-hidden': true },
						el(
							'span',
							{
								className: 'ks-carousel-control ks-carousel-control-previous',
								style: controlStyle,
							},
							chevron( 'm12.5 5.5-4.5 4.5 4.5 4.5' )
						),
						el(
							'span',
							{
								className: 'ks-carousel-control ks-carousel-control-next',
								style: controlStyle,
							},
							chevron( 'm7.5 5.5 4.5 4.5-4.5 4.5' )
						)
					)
			),
			showProgress &&
				scrollable &&
				el(
					'div',
					{ className: 'ks-carousel-progress', 'aria-hidden': true },
					el( 'div', {
						className: 'ks-carousel-progress-bar',
						style: { width: `${ progress }%` },
					} )
				)
		);
	};

	const CarouselPreviewBlock = ( { BlockListBlock, ...props } ) => {
		const settings = usePreviewSettings( props.name, props.clientId, props.attributes );

		if ( ! settings ) {
			return el( BlockListBlock, props );
		}

		const { options, defaultMobileColumns } = settings;
		const desktopColumns = clampColumns( settings.desktopColumns, 1, 6 );
		const mobileColumns = clampColumns(
			options.ksCarouselMobileColumns || defaultMobileColumns,
			1,
			3
		);
		const wrapperProps = props.wrapperProps || {};

		return el(
			CarouselPreviewFrame,
			{ options },
			el( BlockListBlock, {
				...props,
				wrapperProps: {
					...wrapperProps,
					className: [ wrapperProps.className, 'ks-carousel-track' ]
						.filter( Boolean )
						.join( ' ' ),
					style: {
						...wrapperProps.style,
						'--ks-carousel-columns-mobile': mobileColumns,
						'--ks-carousel-columns-tablet': Math.min( 2, desktopColumns ),
						'--ks-carousel-columns-desktop': desktopColumns,
					},
					'data-ks-carousel-preview': '',
					'data-partial-slide-mobile': String(
						false !== options.ksCarouselPartialSlideMobile
					),
				},
			} )
		);
	};

	const withCarouselPreview = wp.compose.createHigherOrderComponent(
		( BlockListBlock ) => ( props ) =>
			PREVIEW_BLOCKS.includes( props.name )
				? el( CarouselPreviewBlock, { ...props, BlockListBlock } )
				: el( BlockListBlock, props ),
		'withCarouselPreview'
	);

	wp.hooks.addFilter(
		'editor.BlockListBlock',
		'ks-origin/carousel-preview',
		withCarouselPreview
	);
} )( window.wp );
