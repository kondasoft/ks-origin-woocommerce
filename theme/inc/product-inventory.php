<?php
/**
 * Product Inventory block. WooCommerce supplies the availability wording and low-stock threshold.
 */

function ks_origin_get_product_inventory( $product ) {
	$availability = $product->get_availability();
	$text         = wp_strip_all_tags( $availability['availability'] );
	$state        = 'in-stock';

	if ( ! $product->is_in_stock() ) {
		$state = 'out-of-stock';
	} elseif ( $product->is_on_backorder( 1 ) && '' !== $text ) {
		$state = 'backorder';
	} elseif ( $product->managing_stock() && ! $product->is_on_backorder( 1 ) && $product->get_stock_quantity() <= wc_get_low_stock_amount( $product ) ) {
		$state = 'low-stock';
	}

	// WooCommerce can omit the label for available items, including silent backorders.
	return array(
		'text'  => '' === $text && $product->is_in_stock() ? __( 'In stock', 'ks-origin' ) : $text,
		'state' => $state,
	);
}

function ks_origin_register_product_inventory_block() {
	register_block_type(
		'ks-origin/product-inventory',
		array(
			'api_version'     => 3,
			'title'           => __( 'Inventory (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array(
				'html'       => false,
				'typography' => array( 'fontSize' => true ),
				'spacing'    => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'render_callback' => 'ks_origin_render_product_inventory_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_inventory_block' );

function ks_origin_render_product_inventory_block( $attributes, $content, $block ) {
	$product = ks_origin_get_product_form_product( $block );
	if ( ! $product ) {
		return '';
	}

	$wrapper = array( 'role' => 'status' );
	$text    = '';
	if ( $product->is_type( 'variable' ) ) {
		wp_enqueue_script( 'ks-origin-product-inventory' );
		$wrapper['data-product-id'] = (string) $product->get_id();

		// The variation the page starts on, rendered here so the script has nothing to change on load.
		$initial = ks_origin_get_initial_variation( $product );
		if ( $initial ) {
			$wrapper['data-state'] = $initial['inventory']['state'];
			$text                  = $initial['inventory']['text'];
		}
	} else {
		$inventory             = ks_origin_get_product_inventory( $product );
		$wrapper['data-state'] = $inventory['state'];
		$text                  = $inventory['text'];
	}

	return sprintf(
		'<ks-product-inventory %s>%s</ks-product-inventory>',
		get_block_wrapper_attributes( $wrapper ),
		esc_html( $text )
	);
}
