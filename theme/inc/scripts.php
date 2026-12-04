<?php
/**
 * Front-end scripts: the theme's scripts, the WordPress and WooCommerce scripts the theme replaces
 * or doesn't need, and the theme's console line.
 *
 * Speed is one of KS Origin's core values. Scripts carry behavior, so unlike the stylesheets (which
 * the theme removes wholesale and rebuilds, see inc/styles.php), the theme removes only the scripts
 * listed in `ks_origin_removed_scripts`: ones that load on every page for features the theme doesn't
 * use, and ones the theme has replaced with its own code. Scripts that load only when a merchant
 * uses a block feature (such as the Image block's lightbox or the Accordion block) stay. Review this
 * list with each WordPress and WooCommerce release, since the theme is updated for them anyway.
 *
 * Cart, checkout, and My account pages keep every script: WooCommerce's Cart and Checkout blocks
 * are JavaScript apps, and its account forms use its classic scripts. A removed script still loads
 * when another script that stays depends on it.
 */

/*
 * Theme scripts
 */

/**
 * Registers front-end theme scripts.
 *
 * Registered on `init` because block templates render before `wp_enqueue_scripts` runs, and
 * render-time hooks enqueue each script only when its block/feature appears on the page.
 */
function ks_origin_register_scripts() {
	wp_register_script(
		'ks-origin-sticky-header',
		get_theme_file_uri( 'assets/js/sticky-header.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/sticky-header.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-header-reveal',
		get_theme_file_uri( 'assets/js/header-reveal.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/header-reveal.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-megamenu',
		get_theme_file_uri( 'assets/js/megamenu.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/megamenu.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-mobile-menu',
		get_theme_file_uri( 'assets/js/mobile-menu.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/mobile-menu.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-dialog',
		get_theme_file_uri( 'assets/js/dialog.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/dialog.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-share',
		get_theme_file_uri( 'assets/js/product-share.js' ),
		array( 'ks-origin-dialog' ),
		filemtime( get_theme_file_path( 'assets/js/product-share.js' ) ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	wp_register_script(
		'ks-origin-review-link',
		get_theme_file_uri( 'assets/js/review-link.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/review-link.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-collapse',
		get_theme_file_uri( 'assets/js/collapse.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/collapse.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-carousel',
		get_theme_file_uri( 'assets/js/carousel.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/carousel.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-price-range',
		get_theme_file_uri( 'assets/js/price-range.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/price-range.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-filters',
		get_theme_file_uri( 'assets/js/product-filters.js' ),
		array( 'ks-origin-price-range' ),
		filemtime( get_theme_file_path( 'assets/js/product-filters.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-catalog-sorting',
		get_theme_file_uri( 'assets/js/catalog-sorting.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/catalog-sorting.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-price',
		get_theme_file_uri( 'assets/js/product-price.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-price.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-variant-picker',
		get_theme_file_uri( 'assets/js/variant-picker.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/variant-picker.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-cart',
		get_theme_file_uri( 'assets/js/cart.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/cart.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-cart-render',
		get_theme_file_uri( 'assets/js/cart-render.js' ),
		array( 'ks-origin-cart' ),
		filemtime( get_theme_file_path( 'assets/js/cart-render.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-cart-view',
		get_theme_file_uri( 'assets/js/cart-view.js' ),
		array( 'ks-origin-cart', 'ks-origin-cart-render', 'ks-origin-quantity-input', 'ks-origin-collapse' ),
		filemtime( get_theme_file_path( 'assets/js/cart-view.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-cart-drawer',
		get_theme_file_uri( 'assets/js/cart-drawer.js' ),
		array( 'ks-origin-dialog', 'ks-origin-cart-view' ),
		filemtime( get_theme_file_path( 'assets/js/cart-drawer.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-search-drawer',
		get_theme_file_uri( 'assets/js/search-drawer.js' ),
		array( 'ks-origin-dialog' ),
		filemtime( get_theme_file_path( 'assets/js/search-drawer.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-button',
		get_theme_file_uri( 'assets/js/product-button.js' ),
		array( 'ks-origin-cart' ),
		filemtime( get_theme_file_path( 'assets/js/product-button.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-swatches',
		get_theme_file_uri( 'assets/js/product-swatches.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-swatches.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-quick-view',
		get_theme_file_uri( 'assets/js/quick-view.js' ),
		array( 'ks-origin-dialog', 'ks-origin-cart' ),
		filemtime( get_theme_file_path( 'assets/js/quick-view.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-quantity-input',
		get_theme_file_uri( 'assets/js/quantity-input.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/quantity-input.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-inventory',
		get_theme_file_uri( 'assets/js/product-inventory.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-inventory.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-buy-buttons',
		get_theme_file_uri( 'assets/js/buy-buttons.js' ),
		array( 'ks-origin-cart' ),
		filemtime( get_theme_file_path( 'assets/js/buy-buttons.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-gallery',
		get_theme_file_uri( 'assets/js/product-gallery.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-gallery.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'init', 'ks_origin_register_scripts' );

/**
 * Loads the cart script (`KsCart`) with its Store API settings. Called while a block renders, after
 * WooCommerce has loaded the shopper's session, so the nonce matches it.
 */
function ks_origin_enqueue_cart_script() {
	static $added = false;

	if ( ! $added ) {
		$added = true;

		wp_add_inline_script(
			'ks-origin-cart',
			'var ksOriginCart = ' . wp_json_encode(
				array(
					'storeApiUrl' => rest_url( 'wc/store/v1/' ),
					'nonce'       => wp_create_nonce( 'wc_store_api' ),
					'errorText'   => __( 'Something went wrong updating your cart. Please try again.', 'ks-origin' ),
				)
			) . ';',
			'before'
		);
	}

	wp_enqueue_script( 'ks-origin-cart' );
}

/**
 * Loads the shared Cart DOM renderer (`KsCartRenderer`) with its URLs, tax/shipping flags, and
 * translated strings. Used by both the Cart page (`ks-origin/cart`) and the Cart drawer.
 */
function ks_origin_enqueue_cart_render_script() {
	static $added = false;

	ks_origin_enqueue_cart_script();

	if ( ! $added && function_exists( 'WC' ) ) {
		$added = true;

		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( ! $shop_url ) {
			$shop_url = home_url( '/' );
		}

		wp_add_inline_script(
			'ks-origin-cart-render',
			'var ksOriginCartConfig = ' . wp_json_encode(
				array(
					'shopUrl'                   => $shop_url,
					'cartUrl'                   => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
					'checkoutUrl'               => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
					'shippingPolicyUrl'         => function_exists( 'ks_origin_get_shipping_policy_url' ) ? ks_origin_get_shipping_policy_url() : '',
					'taxesEnabled'              => function_exists( 'wc_tax_enabled' ) && wc_tax_enabled(),
					'displayPricesIncludingTax' => 'incl' === get_option( 'woocommerce_tax_display_cart' ),
					'shippingEnabled'           => function_exists( 'wc_shipping_enabled' ) && wc_shipping_enabled(),
					'i18n'                      => array(
						'empty'                          => __( 'Your cart is currently empty.', 'ks-origin' ),
						'continueShopping'               => __( 'Continue shopping', 'ks-origin' ),
						'cartItems'                      => __( 'Cart items', 'ks-origin' ),
						/* translators: %s: product title. */
						'removeItem'                     => __( 'Remove %s from cart', 'ks-origin' ),
						'backorder'                      => __( 'Available on backorder', 'ks-origin' ),
						/* translators: %s: product title. */
						'qtyLabel'                       => __( 'Quantity for %s', 'ks-origin' ),
						/* translators: %s: product title. */
						'qtyDecrease'                    => __( 'Decrease quantity for %s', 'ks-origin' ),
						/* translators: %s: product title. */
						'qtyIncrease'                    => __( 'Increase quantity for %s', 'ks-origin' ),
						/* translators: %s: item quantity. */
						'qtyStatic'                      => __( 'Qty: %s', 'ks-origin' ),
						'salePrice'                      => __( 'Sale price', 'ks-origin' ),
						'regularPrice'                   => __( 'Regular price', 'ks-origin' ),
						'price'                          => __( 'Price', 'ks-origin' ),
						'appliedCoupons'                 => __( 'Applied coupons', 'ks-origin' ),
						'fees'                           => __( 'Fees', 'ks-origin' ),
						'subtotal'                       => __( 'Subtotal', 'ks-origin' ),
						'discountedSubtotal'             => __( 'Discounted subtotal', 'ks-origin' ),
						'originalSubtotal'               => __( 'Original subtotal', 'ks-origin' ),
						'checkout'                       => __( 'Proceed to checkout', 'ks-origin' ),
						'viewCart'                       => __( 'View cart', 'ks-origin' ),
						'taxesIncluded'                  => __( 'Taxes included.', 'ks-origin' ),
						'taxesAtCheckout'                => __( 'Taxes calculated at checkout.', 'ks-origin' ),
						'shippingAtCheckout'             => __( 'Shipping calculated at checkout.', 'ks-origin' ),
						/* translators: %s: "Shipping" link. */
						'shippingLinkAtCheckout'         => __( '%s calculated at checkout.', 'ks-origin' ),
						'taxesAndShippingAtCheckout'     => __( 'Taxes and shipping calculated at checkout.', 'ks-origin' ),
						/* translators: %s: "shipping" link. */
						'taxesAndShippingLinkAtCheckout' => __( 'Taxes and %s calculated at checkout.', 'ks-origin' ),
						'shippingLinkWord'               => __( 'Shipping', 'ks-origin' ),
						'shippingLinkWordLower'          => __( 'shipping', 'ks-origin' ),
						'dismiss'                        => __( 'Dismiss notice', 'ks-origin' ),
						/* translators: %s: coupon code. */
						'removeCoupon'                   => __( 'Remove coupon %s', 'ks-origin' ),
						'couponRequired'                 => __( 'Please enter a coupon code.', 'ks-origin' ),
					),
				)
			) . ';',
			'before'
		);
	}

	wp_enqueue_script( 'ks-origin-cart-render' );
}

/**
 * Loads the theme's card Add to cart script on pages with a Product Button that adds to the cart
 * (simple products); other products' buttons are links.
 *
 * @param string $block_content Rendered Product Button block markup.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_product_button( $block_content ) {
	if ( str_contains( $block_content, 'ajax_add_to_cart' ) ) {
		ks_origin_enqueue_cart_script();
		wp_enqueue_script( 'ks-origin-product-button' );
	}

	return $block_content;
}
add_filter( 'render_block_woocommerce/product-button', 'ks_origin_enqueue_product_button' );

/**
 * Loads the header reveal script only on pages that render a group with "Hide on scroll down" on.
 *
 * @param string $block_content Rendered block markup.
 * @param array  $block         Parsed block.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_header_reveal( $block_content, $block ) {
	$class_names = explode( ' ', $block['attrs']['className'] ?? '' );

	if ( in_array( 'ks-header-reveal', $class_names, true ) && 'sticky' === ( $block['attrs']['style']['position']['type'] ?? '' ) ) {
		wp_enqueue_script( 'ks-origin-header-reveal' );
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'ks_origin_enqueue_header_reveal', 10, 2 );

/**
 * Loads the script that publishes the sticky header's height (`--ks-sticky-header-height`) on pages
 * that render a sticky group, the header's sticky row.
 *
 * @param string $block_content Rendered block markup.
 * @param array  $block         Parsed block.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_sticky_header( $block_content, $block ) {
	if ( 'sticky' === ( $block['attrs']['style']['position']['type'] ?? '' ) ) {
		wp_enqueue_script( 'ks-origin-sticky-header' );
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'ks_origin_enqueue_sticky_header', 10, 2 );

/**
 * Loads the sorting script on pages that render the Catalog Sorting block.
 *
 * @param string $block_content Rendered block markup.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_catalog_sorting( $block_content ) {
	wp_enqueue_script( 'ks-origin-catalog-sorting' );

	return $block_content;
}
add_filter( 'render_block_woocommerce/catalog-sorting', 'ks_origin_enqueue_catalog_sorting' );

/**
 * Enqueues the theme's Site Editor scripts.
 */
function ks_origin_enqueue_editor_assets() {
	$scripts = array(
		'ks-origin-editor-header-reveal'  => array(
			'path' => 'assets/js/editor/header-reveal.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-header-blocks'  => array(
			'path' => 'assets/js/editor/header-blocks.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-megamenu'       => array(
			'path' => 'assets/js/editor/megamenu.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		// Shared by blocks with an icon setting; ks_origin_get_icons() data is printed before it.
		'ks-origin-editor-icons'          => array(
			'path' => 'assets/js/editor/icons.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-share'       => array(
			'path' => 'assets/js/editor/product-share.js',
			'deps' => array( 'ks-origin-editor-icons', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-collapse'       => array(
			'path' => 'assets/js/editor/collapse.js',
			'deps' => array( 'ks-origin-editor-icons', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-review-summary' => array(
			'path' => 'assets/js/editor/review-summary.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-trust-badges'   => array(
			'path' => 'assets/js/editor/trust-badges.js',
			'deps' => array( 'ks-origin-editor-icons', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-cover'          => array(
			'path' => 'assets/js/editor/cover.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-carousel'       => array(
			'path' => 'assets/js/editor/carousel.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-button' => array(
			'path' => 'assets/js/editor/product-button.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-rating' => array(
			'path' => 'assets/js/editor/product-rating.js',
			'deps' => array( 'wp-core-data', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-category-image' => array(
			'path' => 'assets/js/editor/product-category-image.js',
			'deps' => array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-filters' => array(
			'path' => 'assets/js/editor/product-filters.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-price' => array(
			'path' => 'assets/js/editor/product-price.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-gallery' => array(
			'path' => 'assets/js/editor/product-gallery.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-variant-picker' => array(
			'path' => 'assets/js/editor/variant-picker.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-inventory' => array(
			'path' => 'assets/js/editor/product-inventory.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-buy-buttons'    => array(
			'path' => 'assets/js/editor/buy-buttons.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-cart'           => array(
			'path' => 'assets/js/editor/cart.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-payment-icons'  => array(
			'path' => 'assets/js/editor/payment-icons.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-swatches' => array(
			'path' => 'assets/js/editor/product-swatches.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
	);

	foreach ( $scripts as $handle => $script ) {
		wp_enqueue_script(
			$handle,
			get_theme_file_uri( $script['path'] ),
			$script['deps'],
			filemtime( get_theme_file_path( $script['path'] ) ),
			array( 'in_footer' => true )
		);
		wp_set_script_translations( $handle, 'ks-origin' );
	}

	wp_add_inline_script(
		'ks-origin-editor-icons',
		'window.ksOrigin = window.ksOrigin || {}; window.ksOrigin.icons = ' . wp_json_encode( ks_origin_get_icons() ) . ';',
		'before'
	);

	if ( function_exists( 'ks_origin_get_payment_icons' ) ) {
		wp_add_inline_script(
			'ks-origin-editor-payment-icons',
			'window.ksOriginPaymentIcons = ' . wp_json_encode( ks_origin_get_payment_icons() ) . ';',
			'before'
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'ks_origin_enqueue_editor_assets' );

/*
 * WordPress and WooCommerce scripts
 */

/**
 * Removes WordPress's front-end emoji detection script and styles.
 *
 * Current browsers render emoji natively, so the script only adds an inline script, a request for
 * its loader, and the styles for the images it swaps in. Emoji in feeds and emails still become
 * images through WordPress's other emoji filters, and the admin keeps its emoji support.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Returns the script handles and script module IDs the theme removes on storefront pages.
 *
 * @return string[] Script handles and module IDs.
 */
function ks_origin_get_removed_scripts() {
	/**
	 * Filters the WordPress and WooCommerce scripts and script modules removed on storefront pages.
	 *
	 * Removed by default:
	 * - `woocommerce`: WooCommerce's classic script, with jQuery, blockUI, and js-cookie, on every
	 *   page. On block pages it only submits the classic sort dropdown (the theme's
	 *   catalog-sorting.js does that) and dismisses the demo store notice.
	 * - `wc-add-to-cart`: WooCommerce's classic AJAX add to cart, with jQuery and blockUI, on every
	 *   page when "Enable AJAX add to cart buttons" is on. The Product Button block drops it where
	 *   it renders; elsewhere (blog, pages, search) nothing uses it, and classic shortcode buttons
	 *   still add to the cart through a page load.
	 * - `wc-single-product`: the classic product page's tabs, review stars, and gallery. The theme
	 *   has its own gallery; the product details are next to be restyled.
	 * - `woocommerce/catalog-sorting`: sorting through WooCommerce's router, replaced by the
	 *   theme's catalog-sorting.js.
	 * - `woocommerce/product-collection`: Product Collection's in-place pagination, which
	 *   product-filters.js does when the filters drawer is on the page.
	 * - `@wordpress/block-library/navigation/view`: the Navigation block's script. The theme's header
	 *   opens submenus on hover and focus in CSS, with megamenu.js and the `<ks-mobile-menu>` drawer.
	 * - `woocommerce/product-button`: Add to cart on product cards, replaced by the theme's
	 *   product-button.js. With it go the Interactivity API runtime and WooCommerce's stores, about
	 *   23 KB gzip on every page with product cards.
	 * - `woocommerce/product-elements`, on pages where the theme's Variant picker renders: it swaps in
	 *   the chosen variation's price, SKU, and stock from WooCommerce's private store, which the picker
	 *   doesn't fill; the picker swaps the price itself. Mostly a bundled HTML sanitizer, 11 KB gzip.
	 * - `woocommerce/product-reviews`: review pagination in place through WooCommerce's router. The
	 *   theme makes the page links plain links to the reviews title (inc/product-reviews.php).
	 * - `wc-cart`, `wc-country-select`, `wc-address-i18n`, `selectWoo`, on pages where the theme's
	 *   Cart block (`ks-origin/cart`) renders: classic Cart shortcode scripts WooCommerce enqueues
	 *   automatically whenever `is_cart()` is true (WooCommerce's own Cart block dequeues them too).
	 *
	 * @param string[] $removed Script handles and script module IDs to remove.
	 */
	$removed = array(
		'woocommerce',
		'wc-add-to-cart',
		'wc-single-product',
		'woocommerce/catalog-sorting',
		'woocommerce/product-collection',
		'woocommerce/product-button',
		'woocommerce/product-reviews',
		'@wordpress/block-library/navigation/view',
	);

	if ( did_action( 'ks_origin_render_variant_picker' ) ) {
		$removed[] = 'woocommerce/product-elements';
	}

	if ( did_action( 'ks_origin_render_cart' ) ) {
		array_push( $removed, 'wc-cart', 'wc-country-select', 'wc-address-i18n', 'selectWoo' );
	}

	return (array) apply_filters( 'ks_origin_removed_scripts', $removed );
}

/**
 * Dequeues the removed scripts and script modules before they print.
 *
 * Block templates render before `wp_head`, so the blocks have enqueued their scripts by then. The
 * head pass runs after `wp_enqueue_scripts` and before scripts and modules print; the footer pass
 * catches anything enqueued later.
 */
function ks_origin_dequeue_removed_scripts() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}

	$is_wc_cart = function_exists( 'is_cart' ) && is_cart() && ! did_action( 'ks_origin_render_cart' );
	if ( $is_wc_cart || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		return;
	}

	foreach ( ks_origin_get_removed_scripts() as $handle ) {
		wp_dequeue_script( $handle );
		wp_dequeue_script_module( $handle );
	}

	// WooCommerce's inline script swaps a `woocommerce-no-js` body class the theme doesn't use.
	remove_action( 'wp_footer', 'wc_no_js' );
}
add_action( 'wp_head', 'ks_origin_dequeue_removed_scripts', 2 );
add_action( 'wp_footer', 'ks_origin_dequeue_removed_scripts', 1 );

/**
 * Logs the active theme name and version in the browser console, matching Shopify KS Origin.
 */
function ks_origin_print_theme_console_info() {
	$theme         = wp_get_theme();
	$theme_name    = $theme->get( 'Name' ) ? $theme->get( 'Name' ) : 'KS Origin';
	$theme_version = $theme->get( 'Version' );
	$version_part  = $theme_version ? ' v' . $theme_version : '';

	wp_print_inline_script_tag(
		sprintf(
			'console.info(%s,"background:#020617;color:#f9fafb;padding:2px 8px;border-radius:4px;font-weight:700;","font-weight:700;","","");',
			wp_json_encode( '%c' . $theme_name . ' theme%c' . $version_part . ' %cby KondaSoft%c https://kondasoft.com' )
		),
		array( 'id' => 'ks-origin-theme-info' )
	);
}
add_action( 'wp_footer', 'ks_origin_print_theme_console_info', 99 );
