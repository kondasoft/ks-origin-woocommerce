/*
 * Site Editor side of the Product Category Image block (rendered on the server by
 * inc/collection-header.php). Inside a Terms Query's Term Template it previews each category's
 * image like the storefront: the category thumbnail, else the newest product's image, both read
 * from WooCommerce's Store API. On the category archive template it shows a placeholder.
 */

( function ( wp ) {
	const { createElement: el, Fragment, useEffect, useState } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, Placeholder, SelectControl } = wp.components;
	const { __ } = wp.i18n;

	const ASPECT_RATIOS = [
		{ label: __( 'Default (16:9)', 'ks-origin' ), value: '' },
		{ label: __( 'Adapt to image', 'ks-origin' ), value: 'auto' },
		{ label: __( 'Square (1:1)', 'ks-origin' ), value: '1' },
		{ label: __( 'Landscape (4:3)', 'ks-origin' ), value: '4/3' },
		{ label: __( 'Classic (3:2)', 'ks-origin' ), value: '3/2' },
		{ label: __( 'Widescreen (16:9)', 'ks-origin' ), value: '16/9' },
		{ label: __( 'Portrait (3:4)', 'ks-origin' ), value: '3/4' },
	];

	// One request per category for the whole editor session: Term Template renders a preview per term.
	const imageRequests = new Map();

	const fetchCategoryImage = ( termId ) => {
		if ( ! imageRequests.has( termId ) ) {
			imageRequests.set(
				termId,
				wp
					.apiFetch( { path: `/wc/store/v1/products/categories/${ termId }` } )
					.then( ( category ) => {
						if ( category?.image?.src ) {
							return category.image;
						}

						return wp
							.apiFetch( {
								path: `/wc/store/v1/products?category=${ termId }&per_page=1&orderby=date&order=desc`,
							} )
							.then( ( products ) => products?.[ 0 ]?.images?.[ 0 ] || null );
					} )
					.catch( () => null )
			);
		}

		return imageRequests.get( termId );
	};

	const useCategoryImage = ( termId ) => {
		const [ image, setImage ] = useState( undefined );

		useEffect( () => {
			let active = true;

			if ( ! termId ) {
				setImage( undefined );
				return undefined;
			}

			fetchCategoryImage( termId ).then( ( result ) => {
				if ( active ) {
					setImage( result );
				}
			} );

			return () => {
				active = false;
			};
		}, [ termId ] );

		return image;
	};

	const Edit = ( { attributes, setAttributes, context } ) => {
		const termId = 'product_cat' === context?.taxonomy ? context?.termId : null;
		const image = useCategoryImage( termId );
		const blockProps = useBlockProps( {
			style: attributes.aspectRatio
				? { '--ks-category-image-aspect-ratio': attributes.aspectRatio }
				: undefined,
		} );

		let preview;

		if ( ! termId ) {
			preview = el( Placeholder, {
				icon: 'format-image',
				label: __( 'Product Category Image', 'ks-origin' ),
				instructions: __(
					'Displays the product category’s thumbnail: the current category on its archive, or each category inside a Terms Query.',
					'ks-origin'
				),
			} );
		} else if ( image?.src ) {
			preview = el( 'img', { src: image.src, alt: image.alt || '' } );
		} else {
			// Loading, or no image anywhere (the storefront shows WooCommerce's placeholder image).
			preview = el( 'div', {
				className: 'ks-product-category-image-placeholder',
				'aria-hidden': true,
			} );
		}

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
						__next40pxDefaultSize: true,
						label: __( 'Aspect ratio', 'ks-origin' ),
						value: attributes.aspectRatio || '',
						options: ASPECT_RATIOS,
						onChange: ( value ) => setAttributes( { aspectRatio: value } ),
					} )
				)
			),
			el( 'figure', blockProps, preview )
		);
	};

	wp.blocks.registerBlockType( 'ks-origin/product-category-image', {
		apiVersion: 3,
		title: __( 'Product Category Image', 'ks-origin' ),
		category: 'theme',
		icon: 'format-image',
		usesContext: [ 'termId', 'taxonomy' ],
		attributes: {
			aspectRatio: {
				type: 'string',
				default: '',
			},
		},
		supports: { html: false },
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
