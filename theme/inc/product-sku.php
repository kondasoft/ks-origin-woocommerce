<?php
/**
 * Connects WooCommerce's Product SKU block to the theme's variant picker.
 */

function ks_origin_mark_product_sku( $content, $block, $instance ) {
	if ( empty( $instance->context['postId'] ) || ks_origin_in_product_card() ) {
		return $content;
	}

	$product = ks_origin_get_product_form_product( $instance );
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return $content;
	}

	// WooCommerce omits the entire block when the parent has no SKU of its own.
	if ( '' === $content ) {
		$attrs  = $block['attrs'];
		$styles = Automattic\WooCommerce\Blocks\Utils\StyleAttributesUtils::get_classes_and_styles_by_attributes( $attrs );
		$prefix = $attrs['prefix'] ?? __( 'SKU: ', 'woocommerce' );
		$suffix = $attrs['suffix'] ?? '';
		$content = sprintf(
			'<div class="wc-block-components-product-sku wc-block-grid__product-sku wp-block-woocommerce-product-sku product_meta wp-block-post-terms %s" style="%s">%s<span class="sku"></span>%s</div>',
			esc_attr( $styles['classes'] ),
			esc_attr( $styles['styles'] ?? '' ),
			'' === $prefix ? '' : '<span class="wp-block-post-terms__prefix">' . wp_kses_post( $prefix ) . '</span> ',
			'' === $suffix ? '' : ' <span class="wp-block-post-terms__suffix">' . wp_kses_post( $suffix ) . '</span>'
		);
	}

	// The SKU the page starts with: the initial variation's (it falls back to the parent's), or the parent's.
	$initial = ks_origin_get_initial_variation( $product );
	$sku     = $initial ? $initial['sku'] : $product->get_sku();
	$content = preg_replace_callback(
		'#(<span class="sku">)[^<]*(</span>)#',
		static function ( $matches ) use ( $sku ) {
			return $matches[1] . esc_html( $sku ) . $matches[2];
		},
		$content,
		1
	);

	$tags = new WP_HTML_Tag_Processor( $content );
	if ( $tags->next_tag( array( 'class_name' => 'wp-block-woocommerce-product-sku' ) ) ) {
		$tags->set_attribute( 'data-ks-product-sku', (string) $product->get_id() );
		$tags->set_attribute( 'data-parent-sku', $product->get_sku() );
		if ( '' === $sku ) {
			$tags->set_attribute( 'hidden', true );
		}
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_woocommerce/product-sku', 'ks_origin_mark_product_sku', 10, 3 );
