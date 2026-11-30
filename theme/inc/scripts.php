<?php
/**
 * Front-end scripts: WordPress and WooCommerce scripts the theme replaces or doesn't need, and the
 * theme's console line. The theme's own scripts are registered in inc/assets.php.
 *
 * Speed is one of KS Origin's core values. Scripts carry behavior, so unlike the stylesheets (which
 * the theme removes wholesale and rebuilds), the theme removes only the scripts listed here: ones
 * that load on every page for features the theme doesn't use, and ones the theme has replaced with
 * its own code. Scripts that load only when a merchant uses a block feature (such as the Image
 * block's lightbox or the Accordion block) stay. Review this list with each WordPress and
 * WooCommerce release, since the theme is updated for them anyway.
 *
 * Cart, checkout, and My account pages keep every script: WooCommerce's Cart and Checkout blocks
 * are JavaScript apps, and its account forms use its classic scripts. A removed script still loads
 * when another script that stays depends on it.
 */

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
	 * - `wc-single-product`: the classic product page's tabs, review stars, and gallery. The theme
	 *   has its own gallery; the product details are next to be restyled.
	 * - `woocommerce/catalog-sorting`: sorting through WooCommerce's router, replaced by the
	 *   theme's catalog-sorting.js.
	 * - `woocommerce/product-collection`: Product Collection's in-place pagination, which
	 *   product-filters.js does when the filters drawer is on the page.
	 * - `@wordpress/block-library/navigation/view`: the Navigation block's script. The theme's header
	 *   opens submenus on hover and focus in CSS, with megamenu.js and the `<ks-mobile-menu>` drawer.
	 *
	 * @param string[] $removed Script handles and script module IDs to remove.
	 */
	return (array) apply_filters(
		'ks_origin_removed_scripts',
		array(
			'woocommerce',
			'wc-single-product',
			'woocommerce/catalog-sorting',
			'woocommerce/product-collection',
			'@wordpress/block-library/navigation/view',
		)
	);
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

	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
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
