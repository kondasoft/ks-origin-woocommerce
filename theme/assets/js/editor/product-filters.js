/*
 * Site Editor preview and filter toggles for the KS Origin Product Filters block.
 */

( function ( wp ) {
	const { createElement: el, Fragment, useEffect, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { Button, PanelBody, ToggleControl } = wp.components;

	const FILTER_GROUPS = {
		categories: { attr: 'showCategories', label: __( 'Categories', 'ks-origin' ) },
		attributes: { attr: 'showAttributes', label: __( 'Attributes', 'ks-origin' ) },
		brands: { attr: 'showBrands', label: __( 'Brands', 'ks-origin' ) },
		rating: { attr: 'showRating', label: __( 'Rating', 'ks-origin' ) },
		availability: { attr: 'showAvailability', label: __( 'Availability', 'ks-origin' ) },
		price: { attr: 'showPrice', label: __( 'Price', 'ks-origin' ) },
	};

	const DEFAULT_ORDER = Object.keys( FILTER_GROUPS );

	function normalizeOrder( rawOrder ) {
		const valid = Array.isArray( rawOrder )
			? rawOrder.filter( ( key, index ) => FILTER_GROUPS[ key ] && rawOrder.indexOf( key ) === index )
			: [];
		for ( const key of DEFAULT_ORDER ) {
			if ( ! valid.includes( key ) ) {
				valid.push( key );
			}
		}
		return valid;
	}

	function renderFacetCard( key, title, content ) {
		return el(
			'details',
			{ key, className: 'ks-facet', open: true },
			el(
				'summary',
				{ className: 'ks-facet-summary', onClick: ( e ) => e.preventDefault() },
				el( 'span', null, title ),
				el(
					'span',
					{ className: 'ks-facet-chevron', 'aria-hidden': 'true' },
					el(
						'svg',
						{ width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round' },
						el( 'path', { d: 'm6 9 6 6 6-6' } )
					)
				)
			),
			el( 'div', { className: 'ks-facet-content' }, content )
		);
	}

	function renderPreviewOptions( items ) {
		return el(
			'ul',
			{ className: 'ks-facet-list' },
			items.map( ( item ) =>
				el(
					'li',
					{ key: item.label },
					el(
						'label',
						{ className: 'ks-facet-option' },
						el( 'input', { type: 'checkbox', disabled: true } ),
						el( 'span', null, item.label ),
						el( 'span', { className: 'ks-facet-option-count' }, item.count )
					)
				)
			)
		);
	}

	function renderPreviewGroup( key ) {
		switch ( key ) {
			case 'availability':
				return renderFacetCard(
					key,
					__( 'Availability', 'ks-origin' ),
					renderPreviewOptions( [
						{ label: __( 'In stock', 'ks-origin' ), count: '12' },
						{ label: __( 'Out of stock', 'ks-origin' ), count: '2' },
					] )
				);

			case 'price':
				return renderFacetCard(
					key,
					__( 'Price', 'ks-origin' ),
					el(
						'div',
						{ className: 'ks-facet-price' },
						el(
							'div',
							{ className: 'ks-facet-price-range' },
							el(
								'label',
								{ className: 'ks-facet-price-field' },
								el( 'span', null, __( 'From', 'ks-origin' ) ),
								el(
									'span',
									{ className: 'ks-facet-price-input' },
									el( 'span', { className: 'ks-facet-price-currency', 'aria-hidden': 'true' }, '$' ),
									el( 'input', { type: 'number', className: 'ks-input-sm', placeholder: '0', disabled: true } )
								)
							),
							el(
								'label',
								{ className: 'ks-facet-price-field' },
								el( 'span', null, __( 'To', 'ks-origin' ) ),
								el(
									'span',
									{ className: 'ks-facet-price-input' },
									el( 'span', { className: 'ks-facet-price-currency', 'aria-hidden': 'true' }, '$' ),
									el( 'input', { type: 'number', className: 'ks-input-sm', placeholder: '199', disabled: true } )
								)
							)
						),
						el(
							'div',
							{ className: 'ks-facet-price-slider' },
							el( 'input', { type: 'range', min: 0, max: 199, defaultValue: 0, disabled: true } ),
							el( 'input', { type: 'range', min: 0, max: 199, defaultValue: 199, disabled: true } )
						)
					)
				);

			case 'categories':
				return renderFacetCard(
					key,
					__( 'Categories', 'ks-origin' ),
					renderPreviewOptions( [
						{ label: __( 'Category 1', 'ks-origin' ), count: '8' },
						{ label: __( 'Category 2', 'ks-origin' ), count: '4' },
					] )
				);

			case 'brands':
				return renderFacetCard(
					key,
					__( 'Brands', 'ks-origin' ),
					renderPreviewOptions( [
						{ label: __( 'Brand 1', 'ks-origin' ), count: '6' },
						{ label: __( 'Brand 2', 'ks-origin' ), count: '5' },
					] )
				);

			case 'attributes':
				return el(
					Fragment,
					{ key },
					renderFacetCard(
						'attribute-color',
						__( 'Color', 'ks-origin' ),
						renderPreviewOptions( [
							{ label: __( 'Black', 'ks-origin' ), count: '7' },
							{ label: __( 'Blue', 'ks-origin' ), count: '5' },
						] )
					),
					renderFacetCard(
						'attribute-size',
						__( 'Size', 'ks-origin' ),
						renderPreviewOptions( [
							{ label: __( 'Small', 'ks-origin' ), count: '6' },
							{ label: __( 'Medium', 'ks-origin' ), count: '8' },
						] )
					)
				);

			case 'rating':
				return renderFacetCard(
					key,
					__( 'Rating', 'ks-origin' ),
					el(
						'ul',
						{ className: 'ks-facet-list' },
						[ 5, 4, 3 ].map( ( stars ) =>
							el(
								'li',
								{ key: stars },
								el(
									'label',
									{ className: 'ks-facet-option' },
									el( 'input', { type: 'checkbox', disabled: true } ),
									el( 'span', { className: 'ks-facet-stars', style: { '--ks-rating': String( stars ) }, 'aria-hidden': 'true' } ),
									el( 'span', { className: 'ks-facet-option-count' }, String( stars * 2 ) )
								)
							)
						)
					)
				);

			default:
				return null;
		}
	}

	wp.blocks.registerBlockType( 'ks-origin/product-filters', {
		apiVersion: 3,
		title: __( 'Product Filters (KS Origin)', 'ks-origin' ),
		description: __( 'Opens KS Origin’s filter drawer for WooCommerce product archives.', 'ks-origin' ),
		category: 'theme',
		icon: 'filter',
		supports: { html: false },
		attributes: {
			showAvailability: { type: 'boolean', default: true },
			showPrice: { type: 'boolean', default: true },
			showCategories: { type: 'boolean', default: true },
			showBrands: { type: 'boolean', default: true },
			showAttributes: { type: 'boolean', default: true },
			showRating: { type: 'boolean', default: true },
			filterOrder: { type: 'array', default: DEFAULT_ORDER },
		},
		edit: ( { attributes, isSelected, setAttributes } ) => {
			const blockProps = useBlockProps();
			const order = normalizeOrder( attributes.filterOrder );
			const [ isDrawerOpen, setIsDrawerOpen ] = useState( false );

			useEffect( () => {
				setIsDrawerOpen( isSelected );
			}, [ isSelected ] );

			const moveGroup = ( index, delta ) => {
				const target = index + delta;
				if ( target < 0 || target >= order.length ) {
					return;
				}
				const nextOrder = [ ...order ];
				[ nextOrder[ index ], nextOrder[ target ] ] = [ nextOrder[ target ], nextOrder[ index ] ];
				setAttributes( { filterOrder: nextOrder } );
			};

			const enabledGroups = order.filter( ( key ) => attributes[ FILTER_GROUPS[ key ].attr ] );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Filters', 'ks-origin' ) },
						order.map( ( key, index ) => {
							const group = FILTER_GROUPS[ key ];
							return el(
								'div',
								{
									key,
									style: {
										display: 'flex',
										alignItems: 'center',
										justifyContent: 'space-between',
										gap: '8px',
										marginBottom: index < order.length - 1 ? '12px' : 0,
									},
								},
								el( ToggleControl, {
									label: group.label,
									checked: attributes[ group.attr ],
									onChange: ( value ) => setAttributes( { [ group.attr ]: value } ),
									__nextHasNoMarginBottom: true,
								} ),
								el(
									'div',
									{ style: { display: 'inline-flex', gap: '2px', flexShrink: 0 } },
									el( Button, {
										size: 'small',
										icon: 'arrow-up-alt2',
										disabled: index === 0,
										label: sprintf( __( 'Move %s up', 'ks-origin' ), group.label ),
										onClick: () => moveGroup( index, -1 ),
									} ),
									el( Button, {
										size: 'small',
										icon: 'arrow-down-alt2',
										disabled: index === order.length - 1,
										label: sprintf( __( 'Move %s down', 'ks-origin' ), group.label ),
										onClick: () => moveGroup( index, 1 ),
									} )
								)
							);
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'button',
						{
							type: 'button',
							className: 'ks-filters-trigger',
							onClick: () => setIsDrawerOpen( true ),
						},
						el( 'span', { className: 'ks-filter-mobile-label' }, __( 'Filters', 'ks-origin' ) ),
						el( 'span', { className: 'ks-filter-desktop-label' }, __( 'Filter products', 'ks-origin' ) )
					),
					isDrawerOpen && el(
						'dialog',
						{
							open: true,
							className: 'ks-dialog ks-drawer ks-drawer-right ks-filters-dialog',
						},
						el(
							'div',
							{ className: 'ks-dialog-header' },
							el( 'h2', { className: 'ks-dialog-title' }, __( 'Filters', 'ks-origin' ) ),
							el(
								'button',
								{
									type: 'button',
									className: 'ks-dialog-close',
									'aria-label': __( 'Close', 'ks-origin' ),
									onClick: ( event ) => {
										event.stopPropagation();
										setIsDrawerOpen( false );
									},
								},
								el(
									'svg',
									{ width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' },
									el( 'path', { d: 'M18 6 6 18M6 6l12 12' } )
								)
							)
						),
						el(
							'div',
							{ className: 'ks-filters-form' },
							el(
								'div',
								{ className: 'ks-dialog-body ks-filters-body' },
								el(
									'div',
									{ className: 'ks-facets-groups' },
									enabledGroups.map( renderPreviewGroup )
								)
							),
							el(
								'div',
								{ className: 'ks-dialog-footer ks-filters-actions' },
								el(
									'button',
									{ type: 'button', className: 'wp-element-button', disabled: true },
									__( 'Show products', 'ks-origin' )
								)
							)
						)
					)
				)
			);
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'ks-origin/active-filters', {
		apiVersion: 3,
		title: __( 'Active Product Filters (KS Origin)', 'ks-origin' ),
		description: __( 'Displays removable chips for active product filters below the toolbar.', 'ks-origin' ),
		category: 'theme',
		icon: 'tag',
		supports: { align: [ 'wide', 'full' ], html: false },
		edit: () => {
			const blockProps = useBlockProps( {
				className: 'ks-active-filters-editor-placeholder',
			} );

			return el( 'div', blockProps, __( 'Active filter chips appear here when filters are selected.', 'ks-origin' ) );
		},
		save: () => null,
	} );
} )( window.wp );
