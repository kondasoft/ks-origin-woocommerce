<?php
/**
 * WooCommerce integration: storefront styles and breadcrumb markup.
 *
 * KS Origin styles WooCommerce itself, like Shopify KS Origin owns all of its storefront CSS.
 * WooCommerce's own stylesheets are written for any theme and set their own font sizes, borders,
 * spacing, and colors with selectors strong enough to override the theme, so the theme removes them
 * on the front end and restyles the markup with its own tokens. The Site Editor keeps WooCommerce's
 * styles for now so its block previews and controls still work.
 *
 * To restore a stylesheet while a feature is restyled, add its handle to the
 * `ks_origin_kept_woocommerce_styles` filter.
 */

/**
 * Wraps breadcrumb labels and separators so CSS can distinguish links from plain text.
 *
 * @param array $defaults WooCommerce breadcrumb arguments.
 * @return array Breadcrumb arguments with styleable labels and separators.
 */
function ks_origin_breadcrumb_defaults( $defaults ) {
	$defaults['before']    = '<span class="ks-breadcrumb-item">';
	$defaults['after']     = '</span>';
	$defaults['delimiter'] = '<span class="ks-breadcrumb-separator" aria-hidden="true">/</span><wbr>';

	return $defaults;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'ks_origin_breadcrumb_defaults' );

/**
 * Adds a compact "Filters" label for mobile (< 600px) alongside WooCommerce's "Filter products"
 * label so the count, Filters, and Sort controls fit on one row on mobile while desktop keeps
 * WooCommerce's full label.
 *
 * @param string $block_content Rendered block HTML.
 * @return string Updated block HTML.
 */
function ks_origin_product_filters_button_label( $block_content ) {
	if ( ! is_string( $block_content ) || '' === $block_content ) {
		return $block_content;
	}

	wp_enqueue_style( 'ks-origin-filters-lazy' );

	$mobile_label = '<span class="ks-filter-mobile-label">' . esc_html__( 'Filters', 'ks-origin' ) . '</span>';

	return preg_replace(
		'/(<button\b[^>]*wc-block-product-filters__open-overlay[^>]*>.*?)<span>(.*?<\/span>)/s',
		'$1' . $mobile_label . '<span class="ks-filter-desktop-label">$2',
		$block_content,
		1
	);
}
add_filter( 'render_block_woocommerce/product-filters', 'ks_origin_product_filters_button_label' );

/**
 * Adds a translatable compact "Sort" label inside Catalog Sorting for mobile (< 600px), where the
 * native <select> overlays it transparently so tapping opens the OS picker while keeping one row.
 *
 * @param string $block_content Rendered block HTML.
 * @return string Updated block HTML.
 */
function ks_origin_catalog_sorting_mobile_label( $block_content ) {
	if ( ! is_string( $block_content ) || ! str_contains( $block_content, 'woocommerce-ordering' ) ) {
		return $block_content;
	}

	$label = '<span class="ks-sort-mobile-label" aria-hidden="true">' . esc_html__( 'Sort', 'ks-origin' ) . '</span>';

	return preg_replace(
		'/(<form\b[^>]*woocommerce-ordering[^>]*>)/',
		'$1' . $label,
		$block_content,
		1
	);
}
add_filter( 'render_block_woocommerce/catalog-sorting', 'ks_origin_catalog_sorting_mobile_label' );

/**
 * Removes WooCommerce's classic stylesheets (woocommerce.css, -layout, -smallscreen).
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Dequeues the remaining WooCommerce front-end stylesheets before they print.
 *
 * Covers the block theme stylesheet and the WooCommerce Blocks styles (`wc-blocks-*` files and the
 * inline per-block `woocommerce-*-style` handles). Block styles are enqueued while the template
 * renders, which in block themes happens before `wp_head`, so they are caught on `wp_print_styles`;
 * the `wp_footer` pass catches any late block styles.
 */
function ks_origin_dequeue_woocommerce_styles() {
	if ( is_admin() || ! defined( 'WC_PLUGIN_FILE' ) ) {
		return;
	}

	/**
	 * Filters the WooCommerce style handles the theme keeps on the front end.
	 *
	 * `woocommerce-inline` stays by default: it applies the merchant's "Highlight required fields"
	 * checkout setting rather than visual design.
	 *
	 * @param string[] $handles Style handles to keep.
	 */
	$kept    = (array) apply_filters( 'ks_origin_kept_woocommerce_styles', array( 'woocommerce-inline' ) );
	$wc_url  = plugins_url( '/', WC_PLUGIN_FILE );
	$wp_styles = wp_styles();

	foreach ( $wp_styles->queue as $handle ) {
		if ( in_array( $handle, $kept, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
			continue;
		}

		$src = (string) $wp_styles->registered[ $handle ]->src;

		// WooCommerce files, or WooCommerce's src-less handles that only carry inline block CSS.
		$is_woocommerce = $src
			? str_starts_with( $src, $wc_url )
			: ( str_starts_with( $handle, 'woocommerce-' ) || str_starts_with( $handle, 'wc-blocks-' ) );

		if ( $is_woocommerce ) {
			wp_dequeue_style( $handle );
		}
	}
}
add_action( 'wp_print_styles', 'ks_origin_dequeue_woocommerce_styles', 1 );
add_action( 'wp_footer', 'ks_origin_dequeue_woocommerce_styles', 1 );
