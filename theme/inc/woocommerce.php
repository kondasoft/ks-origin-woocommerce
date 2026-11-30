<?php
/**
 * WooCommerce integration: breadcrumb and catalog sorting markup. WooCommerce's stylesheets and
 * scripts are handled in inc/styles.php and inc/scripts.php.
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
