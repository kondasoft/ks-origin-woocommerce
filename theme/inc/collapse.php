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
					'enum'    => ks_origin_get_icon_names(),
				),
				'imageId'       => array( 'type' => 'number' ),
				'source'        => array(
					'type'    => 'string',
					'default' => 'custom',
					'enum'    => array( 'custom', 'description', 'additional-information' ),
				),
				'openByDefault' => array( 'type' => 'boolean', 'default' => false ),
				'mobileOnly'    => array( 'type' => 'boolean', 'default' => false ),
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
	$is_mobile_only = ! empty( $attributes['mobileOnly'] );
	$is_open        = $is_mobile_only || ! empty( $attributes['openByDefault'] );

	return sprintf(
		'<details %1$s data-ks-collapse%2$s%3$s><summary class="ks-collapse-heading">%4$s%5$s</summary><div class="ks-collapse-content">%6$s</div></details>',
		get_block_wrapper_attributes(),
		$is_mobile_only ? ' data-ks-collapse-mobile' : '',
		$is_open ? ' open' : '',
		ks_origin_render_icon( $attributes['icon'], $attributes['imageId'] ?? 0 ),
		esc_html( trim( $attributes['heading'] ?? '' ) ?: $heading ),
		$content
	);
}
