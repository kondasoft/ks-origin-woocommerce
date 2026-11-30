<?php
/**
 * Registers and renders the KS Origin Product Gallery block (`ks-origin/product-gallery`).
 *
 * Replaces WooCommerce's Product Gallery block on the single product template with markup adapted
 * from Shopify KS Origin's `product-gallery` snippet: a stage that shows one image at a time and a
 * row of thumbnails below it. Images come from WooCommerce's public product API (the product image,
 * then the gallery images), so merchants keep managing them in the product editor.
 *
 * The block's wrapper is the `<ks-product-gallery>` custom element from `assets/js/product-gallery.js`,
 * which handles navigation through the `data-ks-gallery-*` attributes. The script loads only when a
 * product has more than one image; without it, the first image still shows.
 */

/**
 * Returns the media aspect ratio options, matching Shopify KS Origin's `gallery_media_ratio`.
 *
 * `adapt` sizes the stage to the first image; the others crop every image to a fixed ratio.
 *
 * @return string[]
 */
function ks_origin_get_product_gallery_ratios() {
	return array( 'adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical' );
}

/**
 * Registers the dynamic Product Gallery block.
 */
function ks_origin_register_product_gallery_block() {
	register_block_type(
		'ks-origin/product-gallery',
		array(
			'api_version'     => 3,
			'title'           => __( 'Product Gallery (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array( 'html' => false ),
			'attributes'      => array(
				'mediaRatio'     => array(
					'type'    => 'string',
					'enum'    => ks_origin_get_product_gallery_ratios(),
					'default' => 'adapt',
				),
				'transition'     => array(
					'type'    => 'string',
					'enum'    => array( 'slide', 'fade' ),
					'default' => 'slide',
				),
				'showNavigation' => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showCounter'    => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showThumbnails' => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			'render_callback' => 'ks_origin_render_product_gallery_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_gallery_block' );

/**
 * Returns the attachment IDs the gallery shows: the product image first, then the gallery images.
 *
 * @param WC_Product $product Product.
 * @return int[]
 */
function ks_origin_get_product_gallery_image_ids( $product ) {
	$image_ids = array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() );
	$image_ids = array_values( array_unique( array_filter( array_map( 'absint', $image_ids ) ) ) );

	/**
	 * Filters the attachment IDs shown in the KS Origin Product Gallery, in display order.
	 *
	 * @param int[]      $image_ids Attachment IDs.
	 * @param WC_Product $product   Product.
	 */
	return array_values( array_filter( array_map( 'absint', (array) apply_filters( 'ks_origin_product_gallery_image_ids', $image_ids, $product ) ) ) );
}

/**
 * Renders the gallery stage and thumbnails for the current product.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content (unused).
 * @param WP_Block $block      Block instance.
 * @return string Block HTML.
 */
function ks_origin_render_product_gallery_block( $attributes, $content, $block ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}

	$product_id = isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
	$product    = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$media_ratio     = isset( $attributes['mediaRatio'] ) && in_array( $attributes['mediaRatio'], ks_origin_get_product_gallery_ratios(), true ) ? $attributes['mediaRatio'] : 'adapt';
	$transition      = isset( $attributes['transition'] ) && 'fade' === $attributes['transition'] ? 'fade' : 'slide';
	$show_navigation = ! isset( $attributes['showNavigation'] ) || (bool) $attributes['showNavigation'];
	$show_counter    = ! isset( $attributes['showCounter'] ) || (bool) $attributes['showCounter'];
	$show_thumbnails = ! isset( $attributes['showThumbnails'] ) || (bool) $attributes['showThumbnails'];
	$image_ids       = ks_origin_get_product_gallery_image_ids( $product );
	$image_count     = count( $image_ids );
	$has_navigation  = $image_count > 1;
	$product_name    = $product->get_name();

	if ( $has_navigation ) {
		wp_enqueue_script( 'ks-origin-product-gallery' );
	}

	$chevron_left  = '<svg aria-hidden="true" class="ks-product-gallery-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m12.5 5.5-4.5 4.5 4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$chevron_right = '<svg aria-hidden="true" class="ks-product-gallery-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m7.5 5.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	// The product template's columns sit side by side from 1200px (`ks-columns-stack-tablet`), and
	// the wide layout stops growing at 1440px.
	$image_sizes = '(min-width: 1440px) 720px, (min-width: 1200px) 50vw, 100vw';

	$wrapper_attributes = array(
		'data-media-ratio' => $media_ratio,
		'data-transition'  => $transition,
	);

	// "Adapt to media" gives the stage the first image's shape, like Shopify KS Origin.
	if ( 'adapt' === $media_ratio && $image_count > 0 ) {
		$first_image = wp_get_attachment_image_src( $image_ids[0], 'full' );

		if ( $first_image && $first_image[1] > 0 && $first_image[2] > 0 ) {
			$wrapper_attributes['style'] = sprintf( '--ks-product-gallery-aspect-ratio: %d / %d;', $first_image[1], $first_image[2] );
		}
	}

	ob_start();
	?>
	<ks-product-gallery <?php echo get_block_wrapper_attributes( $wrapper_attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<div
			class="ks-product-gallery-stage"
			role="region"
			aria-label="<?php esc_attr_e( 'Product gallery', 'ks-origin' ); ?>"
			data-ks-gallery-stage
			<?php if ( $has_navigation ) : ?>
				aria-roledescription="<?php esc_attr_e( 'carousel', 'ks-origin' ); ?>"
				tabindex="0"
			<?php endif; ?>
		>
			<ul class="ks-product-gallery-track" role="list" data-ks-gallery-track>
				<?php if ( 0 === $image_count ) : ?>
					<li class="ks-product-gallery-slide is-active" data-ks-gallery-slide>
						<?php echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'ks-product-gallery-image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</li>
				<?php endif; ?>

				<?php foreach ( $image_ids as $index => $image_id ) : ?>
					<?php
					$is_first   = 0 === $index;
					$image_alt  = trim( wp_strip_all_tags( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) );
					$image_attr = array(
						'class'   => 'ks-product-gallery-image',
						'alt'     => '' !== $image_alt ? $image_alt : $product_name,
						'sizes'   => $image_sizes,
						'loading' => $is_first ? 'eager' : 'lazy',
					);

					if ( $is_first ) {
						$image_attr['fetchpriority'] = 'high';
					}
					?>
					<li
						class="ks-product-gallery-slide<?php echo $is_first ? ' is-active' : ''; ?>"
						data-ks-gallery-slide
						data-image-id="<?php echo esc_attr( (string) $image_id ); ?>"
						<?php if ( ! $is_first ) : ?>
							aria-hidden="true"
							inert
						<?php endif; ?>
					>
						<?php echo wp_get_attachment_image( $image_id, 'full', false, $image_attr ); ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $has_navigation && $show_navigation ) : ?>
				<div class="ks-product-gallery-controls">
					<button
						type="button"
						class="ks-product-gallery-button"
						aria-label="<?php esc_attr_e( 'Previous image', 'ks-origin' ); ?>"
						data-ks-gallery-previous
					>
						<?php echo $chevron_left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<button
						type="button"
						class="ks-product-gallery-button"
						aria-label="<?php esc_attr_e( 'Next image', 'ks-origin' ); ?>"
						data-ks-gallery-next
					>
						<?php echo $chevron_right; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</div>
			<?php endif; ?>

			<?php if ( $has_navigation && $show_counter ) : ?>
				<span class="ks-product-gallery-counter" aria-hidden="true" data-ks-gallery-counter>
					<?php echo esc_html( sprintf( '1 / %d', $image_count ) ); ?>
				</span>
			<?php endif; ?>
		</div>

		<?php if ( $has_navigation ) : ?>
			<span
				class="screen-reader-text"
				aria-live="polite"
				data-ks-gallery-status
				data-template="<?php echo esc_attr( sprintf( /* translators: 1: current image position, 2: number of images. */ __( 'Image %1$s of %2$s', 'ks-origin' ), '[index]', '[count]' ) ); ?>"
			></span>
		<?php endif; ?>

		<?php if ( $show_thumbnails && $has_navigation ) : ?>
			<ul
				class="ks-product-gallery-thumbnails"
				role="list"
				style="--ks-product-gallery-thumbnail-count: <?php echo esc_attr( (string) $image_count ); ?>;"
				data-ks-gallery-thumbnails
			>
				<?php foreach ( $image_ids as $index => $image_id ) : ?>
					<li>
						<button
							type="button"
							class="ks-product-gallery-thumbnail"
							data-ks-gallery-thumbnail
							data-index="<?php echo esc_attr( (string) $index ); ?>"
							data-image-id="<?php echo esc_attr( (string) $image_id ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image position in the gallery. */ __( 'View image %d', 'ks-origin' ), $index + 1 ) ); ?>"
							<?php if ( 0 === $index ) : ?>
								aria-current="true"
							<?php endif; ?>
						>
							<?php
							echo wp_get_attachment_image(
								$image_id,
								'woocommerce_thumbnail',
								false,
								array(
									'class'   => 'ks-product-gallery-thumbnail-image',
									'alt'     => '',
									'sizes'   => '(min-width: 600px) 140px, 56px',
									'loading' => 'lazy',
								)
							);
							?>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</ks-product-gallery>
	<?php
	return ob_get_clean();
}
