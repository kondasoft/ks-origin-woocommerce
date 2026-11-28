<?php
/**
 * Product card features that WooCommerce's blocks don't provide.
 */

/**
 * Adds a "Sold out" badge to the Product Image block of out-of-stock products.
 *
 * WooCommerce only offers a Sale badge for product images. Like Shopify KS Origin's product card,
 * out-of-stock products show "Sold out" in the image's badge overlay instead (product-image.css
 * hides the Sale badge next to it). The badge renders wherever the Product Image block does, in
 * product cards and on the product page.
 *
 * @param string   $block_content Rendered Product Image block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string Block markup with the badge added for out-of-stock products.
 */
function ks_origin_add_sold_out_badge( $block_content, $block, $instance ) {
	if ( ! function_exists( 'wc_get_product' ) || empty( $instance->context['postId'] ) ) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );
	if ( ! $product || $product->is_in_stock() ) {
		return $block_content;
	}

	$badge = sprintf(
		'<div class="ks-sold-out-badge">%s</div>',
		esc_html__( 'Sold out', 'ks-origin' )
	);

	// Place the badge first inside the image's overlay container.
	$updated = preg_replace(
		'/(<div\b[^>]*\bclass="[^"]*\bwc-block-components-product-image__inner-container\b[^"]*"[^>]*>)/',
		'$1' . $badge,
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_woocommerce/product-image', 'ks_origin_add_sold_out_badge', 10, 3 );
