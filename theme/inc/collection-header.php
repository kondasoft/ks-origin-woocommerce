<?php
/**
 * Registers and renders the Product Category Image block: a WooCommerce product category's
 * thumbnail, either the current category on its archive (collection header) or each category in a
 * core Terms Query list (Collection list pattern), which passes the category as block context.
 */

/**
 * Aspect ratios offered by the Product Category Image block. An empty value keeps the block's
 * default (16:9).
 *
 * @return string[]
 */
function ks_origin_get_product_category_image_aspect_ratios() {
	return array( '', 'auto', '1', '4/3', '3/2', '16/9', '3/4' );
}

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
			'uses_context'    => array( 'termId', 'taxonomy' ),
			'supports'        => array( 'html' => false ),
			'attributes'      => array(
				'aspectRatio' => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'render_callback' => 'ks_origin_render_product_category_image',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_category_image' );

/**
 * Finds the image of the newest visible product in a category, used when the category has no
 * thumbnail of its own, like Shopify KS Origin's collection cards.
 *
 * @param int $term_id Product category ID.
 * @return int Attachment ID, or 0.
 */
function ks_origin_get_product_category_fallback_image_id( $term_id ) {
	$tax_query = array(
		array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => $term_id,
		),
	);

	if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$visibility_terms = wc_get_product_visibility_term_ids();

		if ( ! empty( $visibility_terms['exclude-from-catalog'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( $visibility_terms['exclude-from-catalog'] ),
				'operator' => 'NOT IN',
			);
		}
	}

	$product_ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	return $product_ids ? (int) get_post_thumbnail_id( $product_ids[0] ) : 0;
}

/**
 * Displays a product category's thumbnail.
 *
 * - In a Terms Query list (`termId` context): the category's thumbnail, else the newest product's
 *   image, else WooCommerce's placeholder image, so every card has media. Loads lazily.
 * - On a product category archive: the current category's thumbnail, loaded eagerly, or nothing,
 *   so the collection header falls back to its text-only layout.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content.
 * @param WP_Block $block      Block instance.
 * @return string Image block markup.
 */
function ks_origin_render_product_category_image( $attributes, $content, $block ) {
	$in_list = $block instanceof WP_Block && ! empty( $block->context['termId'] );

	if ( $in_list ) {
		if ( isset( $block->context['taxonomy'] ) && 'product_cat' !== $block->context['taxonomy'] ) {
			return '';
		}

		$term_id = (int) $block->context['termId'];
	} else {
		if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
			return '';
		}

		$term_id = get_queried_object_id();
	}

	$image_id = absint( get_term_meta( $term_id, 'thumbnail_id', true ) );

	if ( ! $image_id && $in_list ) {
		$image_id = ks_origin_get_product_category_fallback_image_id( $term_id );
	}

	$image_attributes = $in_list
		? array(
			'loading' => 'lazy',
			'sizes'   => '(min-width: 1200px) 33vw, 50vw',
		)
		: array(
			'loading' => 'eager',
			'sizes'   => '(min-width: 1200px) min(33vw, 30rem), calc(100vw - 2rem)',
		);

	$image = $image_id ? wp_get_attachment_image( $image_id, 'large', false, $image_attributes ) : '';

	if ( ! $image && $in_list && function_exists( 'wc_placeholder_img' ) ) {
		$image = wc_placeholder_img( 'large', array( 'loading' => 'lazy' ) );
	}

	if ( ! $image ) {
		return '';
	}

	$aspect_ratio = isset( $attributes['aspectRatio'] ) ? (string) $attributes['aspectRatio'] : '';
	$style        = '';

	if ( '' !== $aspect_ratio && in_array( $aspect_ratio, ks_origin_get_product_category_image_aspect_ratios(), true ) ) {
		$style = '--ks-category-image-aspect-ratio: ' . $aspect_ratio . ';';
	}

	$wrapper_attributes = get_block_wrapper_attributes( $style ? array( 'style' => $style ) : array() );

	return sprintf( '<figure %1$s>%2$s</figure>', $wrapper_attributes, $image );
}
