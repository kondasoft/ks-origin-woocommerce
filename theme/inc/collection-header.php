<?php
/**
 * Registers and renders the current WooCommerce product category's thumbnail.
 */

/**
 * Registers the dynamic Product Category Image block.
 */
function ks_origin_register_product_category_image() {
	register_block_type(
		'ks-origin/product-category-image',
		array(
			'api_version'     => 3,
			'title'           => __( 'Product Category Image', 'ks-origin' ),
			'category'        => 'theme',
			'supports'        => array( 'html' => false ),
			'render_callback' => 'ks_origin_render_product_category_image',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_category_image' );

/**
 * Displays the current product category thumbnail when one has been assigned.
 *
 * @return string Image block markup.
 */
function ks_origin_render_product_category_image() {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return '';
	}

	$image_id = absint( get_term_meta( get_queried_object_id(), 'thumbnail_id', true ) );
	if ( ! $image_id ) {
		return '';
	}

	$image = wp_get_attachment_image(
		$image_id,
		'large',
		false,
		array(
			'loading' => 'eager',
			'sizes'   => '(min-width: 1200px) min(33vw, 30rem), calc(100vw - 2rem)',
		)
	);

	if ( ! $image ) {
		return '';
	}

	return sprintf( '<figure %1$s>%2$s</figure>', get_block_wrapper_attributes(), $image );
}
