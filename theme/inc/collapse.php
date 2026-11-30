<?php
/**
 * Repeatable disclosure row with merchant-authored blocks or WooCommerce product content.
 */

function ks_origin_register_collapse_block() {
	register_block_type(
		'ks-origin/collapse',
		array(
			'api_version'     => 3,
			'title'           => __( 'Collapse (KS Origin)', 'ks-origin' ),
			'category'        => 'design',
			'uses_context'    => array( 'postId' ),
			'supports'        => array( 'html' => false ),
			'attributes'      => array(
				'heading'       => array( 'type' => 'string' ),
				'icon'          => array(
					'type'    => 'string',
					'default' => 'none',
					'enum'    => array( 'none', 'file-text', 'list', 'ruler', 'truck', 'return', 'refresh', 'credit-card' ),
				),
				'source'        => array(
					'type'    => 'string',
					'default' => 'custom',
					'enum'    => array( 'custom', 'description', 'additional-information' ),
				),
				'openByDefault' => array( 'type' => 'boolean', 'default' => false ),
			),
			'render_callback' => 'ks_origin_render_collapse_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_collapse_block' );

function ks_origin_render_collapse_block( $attributes, $content, $block ) {
	$heading = __( 'Details', 'ks-origin' );
	if ( 'custom' !== $attributes['source'] ) {
		$product = ks_origin_get_product_form_product( $block );
		if ( ! $product || post_password_required( $product->get_id() ) ) {
			return '';
		}

		if ( 'description' === $attributes['source'] ) {
			$heading = __( 'Product details', 'ks-origin' );
			// A product description can itself contain a Collapse block.
			static $rendering = array();
			$id = $product->get_id();
			if ( isset( $rendering[ $id ] ) || '' === trim( $product->get_description() ) ) {
				return '';
			}
			$rendering[ $id ] = true;
			try {
				$content = apply_filters( 'the_content', $product->get_description() );
			} finally {
				unset( $rendering[ $id ] );
			}
		} else {
			$heading = __( 'Additional information', 'ks-origin' );
			ob_start();
			wc_display_product_attributes( $product );
			$content = ob_get_clean();
		}
	}

	if ( '' === trim( $content ) ) {
		return '';
	}

	wp_enqueue_script( 'ks-origin-collapse' );
	return sprintf(
		'<details %1$s data-ks-collapse%2$s><summary class="ks-collapse-heading">%3$s</summary><div class="ks-collapse-content">%4$s</div></details>',
		get_block_wrapper_attributes( 'none' === $attributes['icon'] ? array() : array( 'data-ks-collapse-icon' => $attributes['icon'] ) ),
		$attributes['openByDefault'] ? ' open' : '',
		esc_html( trim( $attributes['heading'] ?? '' ) ?: $heading ),
		$content
	);
}
