/* Site Editor preview for the `ks-origin/cart` block. */
( function () {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody } = wp.components;

	wp.blocks.registerBlockType( 'ks-origin/cart', {
		apiVersion: 3,
		title: __( 'Cart (KS Origin)', 'ks-origin' ),
		description: __( 'Displays the shopper’s cart items and order summary.', 'ks-origin' ),
		category: 'woocommerce',
		icon: 'cart',
		supports: {
			html: false,
			align: [ 'wide' ],
			spacing: {
				margin: [ 'top', 'bottom' ],
				padding: [ 'top', 'bottom' ],
			},
		},
		edit: function Edit() {
			const blockProps = useBlockProps( {
				className: 'ks-cart',
				'data-context': 'page',
			} );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Compatibility', 'ks-origin' ), initialOpen: true },
						el(
							'p',
							null,
							__(
								'This lightweight cart powers KS Origin’s Cart page through WooCommerce’s Store API. If your store needs Express Checkout buttons or Subscriptions recurring totals on the Cart page, replace this block with the Post Content block to use WooCommerce’s Cart block instead.',
								'ks-origin'
							)
						)
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'ks-cart-layout' },
						el(
							'div',
							{ className: 'ks-cart-main' },
							el(
								'div',
								{ className: 'ks-cart-items' },
								el(
									'ul',
									{ className: 'ks-cart-list' },
									el(
										'li',
										{ className: 'ks-cart-item' },
										el( 'span', { className: 'ks-cart-item-image' } ),
										el(
											'div',
											{ className: 'ks-cart-item-details' },
											el(
												'div',
												{ className: 'ks-cart-item-header' },
												el( 'h2', { className: 'ks-cart-item-title' }, __( 'Sample product', 'ks-origin' ) )
											),
											el(
												'ul',
												{ className: 'ks-cart-item-options' },
												el( 'li', null, __( 'Color: Blue', 'ks-origin' ) ),
												el( 'li', null, __( 'Size: Medium', 'ks-origin' ) )
											),
											el(
												'div',
												{ className: 'ks-cart-item-actions' },
												el( 'span', { className: 'ks-cart-item-quantity-static' }, __( 'Qty: 1', 'ks-origin' ) ),
												el(
													'div',
													{ className: 'ks-cart-item-prices' },
													el( 'p', { className: 'ks-cart-item-price' }, '$49.00' )
												)
											)
										)
									)
								)
							)
						),
						el(
							'div',
							{ className: 'ks-cart-summary' },
							el(
								'div',
								{ className: 'ks-cart-summary-subtotal' },
								el( 'p', { className: 'ks-cart-summary-subtotal-label' }, __( 'Subtotal', 'ks-origin' ) ),
								el( 'p', { className: 'ks-cart-summary-subtotal-price' }, '$49.00' )
							),
							el(
								'p',
								{ className: 'ks-cart-summary-tax-note' },
								__( 'Shipping calculated at checkout.', 'ks-origin' )
							),
							el(
								'span',
								{ className: 'wp-element-button ks-cart-checkout' },
								__( 'Proceed to checkout', 'ks-origin' )
							)
						)
					)
				)
			);
		},
		save: () => null,
	} );
} )();
