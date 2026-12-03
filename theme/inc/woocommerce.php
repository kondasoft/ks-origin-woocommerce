<?php
/**
 * WooCommerce integration: breadcrumb, catalog sorting, and account order status markup.
 * WooCommerce's stylesheets and scripts are handled in inc/styles.php and inc/scripts.php.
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
 * Generates WooCommerce's Product structured data (JSON-LD) on single product pages.
 *
 * WooCommerce builds it on the classic `woocommerce_single_product_summary` hook, which its block
 * template compatibility layer fires only around a `core/post-excerpt` or
 * `woocommerce/product-summary` block. The theme's single product template uses neither, so the
 * data is generated here, before WooCommerce prints it on `wp_footer` (priority 10). SEO plugins
 * can still change or replace it through WooCommerce's `woocommerce_structured_data_*` filters.
 */
function ks_origin_product_structured_data() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'WC' ) || ! isset( WC()->structured_data ) ) {
		return;
	}

	$structured_data = WC()->structured_data;

	// Skip when the hook already ran, such as when a merchant adds a Product Summary block.
	foreach ( $structured_data->get_data() as $node ) {
		if ( isset( $node['@type'] ) && in_array( 'Product', (array) $node['@type'], true ) ) {
			return;
		}
	}

	$product = wc_get_product( get_queried_object_id() );

	if ( $product ) {
		$structured_data->generate_product_data( $product );
	}
}
add_action( 'wp_footer', 'ks_origin_product_structured_data', 9 );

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
 * Wraps the order status text on My Account → Orders in a badge span so it can be styled per
 * status without overriding WooCommerce's `myaccount/orders.php` template.
 *
 * @param WC_Order $order Order being rendered.
 */
function ks_origin_account_order_status_badge( $order ) {
	if ( ! is_object( $order ) || ! method_exists( $order, 'get_status' ) || ! function_exists( 'wc_get_order_status_name' ) ) {
		return;
	}

	$status = $order->get_status();

	printf(
		'<span class="ks-order-status ks-order-status--%s">%s</span>',
		esc_attr( sanitize_html_class( $status ) ),
		esc_html( wc_get_order_status_name( $status ) )
	);
}
add_action( 'woocommerce_my_account_my_orders_column_order-status', 'ks_origin_account_order_status_badge' );
