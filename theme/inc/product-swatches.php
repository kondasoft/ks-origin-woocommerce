<?php
/**
 * Product card color/image swatches block (`ks-origin/product-swatches`, `<ks-product-swatches>`),
 * adapted from Shopify KS Origin's `_product-card-swatches.liquid`.
 *
 * Reads WooCommerce's native "Color / image" (`wc-visual`) attribute term meta via the helpers in
 * `inc/variant-picker.php`. Clicking a swatch swaps the card's thumbnail to that variation's image
 * (stored inside a lazy `<template>` so hidden variation images are not fetched until clicked) and
 * updates the card's product URL (`?attribute_pa_color=...`) so the product page opens preselected
 * on that color.
 */

/**
 * Registers the `ks-origin/product-swatches` dynamic block.
 */
function ks_origin_register_product_swatches_block() {
	register_block_type(
		'ks-origin/product-swatches',
		array(
			'api_version'     => 3,
			'title'           => __( 'Product swatches (KS Origin)', 'ks-origin' ),
			'description'     => __( 'Shows clickable color or image swatches on variable product cards.', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array(
				'html'    => false,
				'spacing' => array(
					'margin' => array( 'top', 'bottom' ),
				),
			),
			'attributes'      => array(
				'swatchSize' => array(
					'type'    => 'integer',
					'default' => 20,
				),
				'align'      => array(
					'type'    => 'string',
					'default' => 'start',
					'enum'    => array( 'start', 'center', 'end' ),
				),
			),
			'render_callback' => 'ks_origin_render_product_swatches_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_swatches_block' );

/**
 * Returns swatch data for a variable product's first visual (`wc-visual`) attribute.
 *
 * Uses lightweight variation meta lookups (`get_children()` + `get_post_meta()` +
 * `get_post_thumbnail_id()`) instead of instantiating every variation object on archive grids.
 *
 * @param WC_Product $product Variable product.
 * @return array{taxonomy: string, label: string, items: array<int, array{slug: string, name: string, swatch: array, url: string, image_id: int, selected: bool}>}|null
 */
function ks_origin_get_product_card_swatches( $product ) {
	if ( ! $product || ! $product->is_type( 'variable' ) || ! function_exists( 'ks_origin_is_visual_attribute' ) ) {
		return null;
	}

	$variation_attributes = $product->get_variation_attributes();
	if ( empty( $variation_attributes ) ) {
		return null;
	}

	$visual_taxonomy = '';
	$visual_values   = array();

	foreach ( $variation_attributes as $attribute_name => $values ) {
		if ( ! taxonomy_exists( $attribute_name ) || ! ks_origin_is_visual_attribute( $attribute_name ) ) {
			continue;
		}
		$visual_taxonomy = $attribute_name;
		$visual_values   = array_values( array_filter( array_map( 'strval', (array) $values ) ) );
		break;
	}

	if ( '' === $visual_taxonomy || empty( $visual_values ) ) {
		return null;
	}

	$terms = wc_get_product_terms( $product->get_id(), $visual_taxonomy, array( 'fields' => 'all' ) );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}

	$meta_key    = wc_variation_attribute_name( $visual_taxonomy );
	$image_by_val = array();
	$children    = $product->get_children();

	foreach ( $children as $variation_id ) {
		if ( 'publish' !== get_post_status( $variation_id ) ) {
			continue;
		}
		$value = (string) get_post_meta( $variation_id, $meta_key, true );
		if ( '' === $value || isset( $image_by_val[ $value ] ) ) {
			continue;
		}
		$thumb_id = (int) get_post_thumbnail_id( $variation_id );
		if ( $thumb_id > 0 ) {
			$image_by_val[ $value ] = $thumb_id;
		}
	}

	$product_url      = $product->get_permalink();
	$default_value    = (string) $product->get_variation_default_attribute( $visual_taxonomy );
	$product_image_id = (int) $product->get_image_id();
	$items            = array();
	$has_selected     = false;

	foreach ( $terms as $term ) {
		if ( ! in_array( $term->slug, $visual_values, true ) ) {
			continue;
		}

		$swatch = ks_origin_get_term_swatch( $term->term_id );
		if ( empty( $swatch ) ) {
			continue;
		}

		$image_id = $image_by_val[ $term->slug ] ?? 0;
		$selected = '' !== $default_value && $default_value === $term->slug;
		if ( $selected ) {
			$has_selected = true;
		}

		$items[] = array(
			'slug'     => $term->slug,
			'name'     => $term->name,
			'swatch'   => $swatch,
			'url'      => add_query_arg( $meta_key, $term->slug, $product_url ),
			'image_id' => $image_id,
			'selected' => $selected,
		);
	}

	if ( empty( $items ) ) {
		return null;
	}

	// If no explicit default attribute is set, mark the swatch whose image matches the card thumbnail.
	if ( ! $has_selected && $product_image_id > 0 ) {
		foreach ( $items as &$item ) {
			if ( $item['image_id'] === $product_image_id ) {
				$item['selected'] = true;
				break;
			}
		}
		unset( $item );
	}

	return array(
		'taxonomy' => $visual_taxonomy,
		'label'    => wc_attribute_label( $visual_taxonomy, $product ),
		'items'    => $items,
	);
}

/**
 * Renders the `ks-origin/product-swatches` block on the storefront.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content (unused).
 * @param WP_Block $block      Block instance.
 * @return string Rendered HTML.
 */
function ks_origin_render_product_swatches_block( $attributes, $content, $block ) {
	if ( ! function_exists( 'ks_origin_get_product_form_product' ) ) {
		return '';
	}

	$product = ks_origin_get_product_form_product( $block );
	$data    = ks_origin_get_product_card_swatches( $product );

	if ( ! $data ) {
		return '';
	}

	wp_enqueue_script( 'ks-origin-product-swatches' );

	$size_px    = max( 14, min( 36, (int) ( $attributes['swatchSize'] ?? 20 ) ) );
	$size_rem   = $size_px / 16;
	$align      = in_array( $attributes['align'] ?? 'start', array( 'start', 'center', 'end' ), true )
		? $attributes['align']
		: 'start';
	$radio_name = wp_unique_id( 'ks-card-swatch-' . $product->get_id() . '-' );

	ob_start();
	?>
	<ks-product-swatches
		<?php
		echo get_block_wrapper_attributes(
			array(
				'data-align' => $align,
				'style'      => '--ks-card-swatch-size:' . $size_rem . 'rem',
			)
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	>
		<ul
			class="ks-product-swatches-list"
			role="list"
			aria-label="<?php echo esc_attr( $data['label'] ); ?>"
		>
			<?php foreach ( $data['items'] as $item ) : ?>
				<li class="ks-product-swatch-item">
					<label
						class="ks-product-swatch"
						title="<?php echo esc_attr( $item['name'] ); ?>"
					>
						<input
							class="ks-product-swatch-input"
							type="radio"
							name="<?php echo esc_attr( $radio_name ); ?>"
							value="<?php echo esc_attr( $item['slug'] ); ?>"
							data-ks-card-swatch
							data-variant-url="<?php echo esc_url( $item['url'] ); ?>"
							<?php checked( $item['selected'] ); ?>
						>
						<?php if ( ! empty( $item['swatch']['image'] ) ) : ?>
							<span class="ks-product-swatch-fill">
								<img
									class="ks-product-swatch-image"
									src="<?php echo esc_url( $item['swatch']['image'] ); ?>"
									alt=""
									width="<?php echo esc_attr( (string) $size_px ); ?>"
									height="<?php echo esc_attr( (string) $size_px ); ?>"
									loading="lazy"
									decoding="async"
								>
							</span>
						<?php else : ?>
							<span
								class="ks-product-swatch-fill"
								style="--ks-swatch-color: <?php echo esc_attr( $item['swatch']['color'] ); ?>"
							></span>
						<?php endif; ?>
						<span class="screen-reader-text"><?php echo esc_html( $item['name'] ); ?></span>
					</label>

					<?php if ( $item['image_id'] > 0 ) : ?>
						<template data-ks-card-swatch-image>
							<?php
							echo wp_get_attachment_image(
								$item['image_id'],
								'woocommerce_thumbnail',
								false,
								array(
									'loading'  => 'lazy',
									'decoding' => 'async',
								)
							);
							?>
						</template>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</ks-product-swatches>
	<?php
	return ob_get_clean();
}
