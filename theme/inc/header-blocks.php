<?php
/**
 * Theme-owned header icon blocks and WooCommerce Block Hooks suppression.
 */

/**
 * Registers theme-owned dynamic blocks.
 *
 * `ks-origin/search-button`, `ks-origin/account-button`, and `ks-origin/cart-button` own the
 * header icon triggers so the Site Editor and storefront render the same KS Origin icon set while
 * staying editable in the header template part.
 */
function ks_origin_register_blocks() {
	register_block_type(
		'ks-origin/search-button',
		array(
			'title'           => __( 'Search Button', 'ks-origin' ),
			'category'        => 'theme',
			'description'     => __( 'Displays the KS Origin search button that opens the search drawer.', 'ks-origin' ),
			'render_callback' => 'ks_origin_render_search_button',
		)
	);

	register_block_type(
		'ks-origin/account-button',
		array(
			'title'           => __( 'Account Button', 'ks-origin' ),
			'category'        => 'woocommerce',
			'description'     => __( 'Displays the KS Origin account icon linking to the My Account page.', 'ks-origin' ),
			'render_callback' => 'ks_origin_render_account_button',
		)
	);

	register_block_type(
		'ks-origin/cart-button',
		array(
			'title'           => __( 'Cart Button', 'ks-origin' ),
			'category'        => 'woocommerce',
			'description'     => __( 'Displays the KS Origin cart button with a live item count badge.', 'ks-origin' ),
			'attributes'      => array(
				'icon' => array(
					'type'    => 'string',
					'default' => 'bag',
					'enum'    => array( 'bag', 'cart' ),
				),
			),
			'render_callback' => 'ks_origin_render_cart_button',
		)
	);
}
add_action( 'init', 'ks_origin_register_blocks' );

/**
 * Suppresses WooCommerce's auto-injected Customer Account and Mini-Cart blocks in the header.
 *
 * WooCommerce uses the Block Hooks API to insert `woocommerce/customer-account` and
 * `woocommerce/mini-cart` after `core/navigation` whenever a header template part omits them.
 * KS Origin provides its own header icon blocks instead, so prevent duplicate injections while
 * keeping WooCommerce's blocks available if added manually.
 *
 * @param string[] $hooked_block_types List of hooked block types.
 * @return string[] Filtered list without WooCommerce's auto-hooked header blocks.
 */
function ks_origin_unhook_wc_header_blocks( $hooked_block_types ) {
	return array_values(
		array_diff(
			$hooked_block_types,
			array(
				'woocommerce/customer-account',
				'woocommerce/mini-cart',
			)
		)
	);
}
add_filter( 'hooked_block_types', 'ks_origin_unhook_wc_header_blocks', 20 );

/**
 * Renders the header search button with the KS Origin search icon.
 *
 * Links to the search results URL as a no-JS fallback, with drawer toggle attributes for the
 * search drawer script to enhance.
 *
 * @return string Rendered block markup.
 */
function ks_origin_render_search_button() {
	do_action( 'ks_origin_render_search_button' );

	$search_url = function_exists( 'WC' )
		? add_query_arg(
			array(
				's'         => '',
				'post_type' => 'product',
			),
			home_url( '/' )
		)
		: add_query_arg( 's', '', home_url( '/' ) );

	$icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="9" cy="9" r="4.75" stroke="currentColor" stroke-width="1.5"/><path d="m12.5 12.5 3.25 3.25" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';

	return sprintf(
		'<div class="wp-block-ks-origin-search-button"><a class="ks-header-icon-button ks-search-button" href="%1$s" aria-label="%2$s" data-ks-search-toggle aria-controls="ks-search-drawer" aria-expanded="false" aria-haspopup="dialog">%3$s</a></div>',
		esc_url( $search_url ),
		esc_attr__( 'Search', 'ks-origin' ),
		$icon
	);
}

/**
 * Renders the header account button with the KS Origin account icon.
 *
 * @return string Rendered block markup, or an empty string when WooCommerce is inactive.
 */
function ks_origin_render_account_button() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return '';
	}

	$account_url = wc_get_page_permalink( 'myaccount' );
	if ( ! $account_url ) {
		$account_url = wp_login_url();
	}

	$label = is_user_logged_in()
		? __( 'My account', 'ks-origin' )
		: __( 'Log in', 'ks-origin' );

	$icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="6.5" r="2.75" stroke="currentColor" stroke-width="1.5"/><path d="m5.172 14.591-.437.786a.588.588 0 0 0 .514.873h9.502a.588.588 0 0 0 .514-.873l-.437-.786a5.523 5.523 0 0 0-9.656 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';

	return sprintf(
		'<div class="wp-block-ks-origin-account-button"><a class="ks-header-icon-button ks-account-button" href="%1$s" aria-label="%2$s">%3$s</a></div>',
		esc_url( $account_url ),
		esc_attr( $label ),
		$icon
	);
}

/**
 * Renders the header cart button with the chosen KS Origin icon and live item count badge.
 *
 * Links directly to the Cart page as a no-JS fallback (and on Cart/Checkout pages), while adding
 * drawer toggle attributes on other storefront pages for the cart drawer script to enhance.
 *
 * @param array $attributes Block attributes.
 * @return string Rendered block markup, or an empty string when WooCommerce is inactive.
 */
function ks_origin_render_cart_button( $attributes = array() ) {
	if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_cart_url' ) ) {
		return '';
	}

	$count          = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url       = wc_get_cart_url();
	$is_cart_screen = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
	$icon_style     = isset( $attributes['icon'] ) && 'cart' === $attributes['icon'] ? 'cart' : 'bag';

	$icons = array(
		'bag'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>',
		'cart' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 3.75h2.083l1.75 7.875a1.5 1.5 0 0 0 1.464 1.175h6.636a1.5 1.5 0 0 0 1.454-1.136l1.113-4.454H5.35" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/><circle cx="8" cy="16.25" r="1.125" stroke="currentColor" stroke-width="1.5"/><circle cx="14.5" cy="16.25" r="1.125" stroke="currentColor" stroke-width="1.5"/></svg>',
	);

	$label = $count > 0
		? sprintf(
			/* translators: %d: number of items in the cart. */
			_n( 'Cart (%d item)', 'Cart (%d items)', $count, 'ks-origin' ),
			$count
		)
		: __( 'Cart', 'ks-origin' );

	$drawer_attrs = $is_cart_screen
		? ''
		: ' data-ks-cart-toggle aria-controls="ks-cart-drawer" aria-expanded="false" aria-haspopup="dialog"';

	$badge_hidden = 0 === $count ? ' hidden' : '';

	// The label's forms for assets/js/cart.js, which updates the count after adding to the cart.
	$label_attrs = sprintf(
		' data-label-empty="%1$s" data-label-one="%2$s" data-label-other="%3$s"',
		esc_attr__( 'Cart', 'ks-origin' ),
		/* translators: %d: number of items in the cart. */
		esc_attr( _n( 'Cart (%d item)', 'Cart (%d items)', 1, 'ks-origin' ) ),
		/* translators: %d: number of items in the cart. */
		esc_attr( _n( 'Cart (%d item)', 'Cart (%d items)', 2, 'ks-origin' ) )
	);

	return sprintf(
		'<div class="wp-block-ks-origin-cart-button"><a class="ks-header-icon-button ks-cart-button" href="%1$s" aria-label="%2$s"%3$s%7$s>%4$s<span class="ks-cart-count-badge" data-ks-cart-count="%5$d"%6$s>%5$d</span></a></div>',
		esc_url( $cart_url ),
		esc_attr( $label ),
		$drawer_attrs,
		$icons[ $icon_style ],
		$count,
		$badge_hidden,
		$label_attrs
	);
}
