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
 * which handles navigation through the `data-ks-gallery-*` attributes and, on variable products,
 * shows the selected variation's image. The optional full-screen viewer is a theme `<dialog>`
 * (`dialog.js` closes it) holding `<ks-product-gallery-viewer>`, styled by the deferred
 * `product-gallery-lazy.css`. Without the script, the initial image still shows.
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
				'mediaRatio'           => array(
					'type'    => 'string',
					'enum'    => ks_origin_get_product_gallery_ratios(),
					'default' => 'adapt',
				),
				'transition'           => array(
					'type'    => 'string',
					'enum'    => array( 'slide', 'fade' ),
					'default' => 'slide',
				),
				'showNavigation'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showCounter'          => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showThumbnails'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'fullScreen'           => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'fullScreenThumbnails' => array(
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
 * Returns a variable product's visible variations that have their own image, with the attribute
 * values that select them (`attribute_pa_color => blue`; an empty value means "any").
 *
 * The keys match the `attribute_*` field names of WooCommerce's add-to-cart forms (the Add to Cart +
 * Options block and the classic form), which the gallery script reads to follow the selection.
 *
 * @param WC_Product $product Product.
 * @return array<int, array{attributes: array<string, string>, imageId: int}>
 */
function ks_origin_get_product_gallery_variations( $product ) {
	if ( ! $product->is_type( 'variable' ) ) {
		return array();
	}

	$variations = array();

	foreach ( $product->get_children() as $variation_id ) {
		$variation = wc_get_product( $variation_id );

		if ( ! $variation instanceof WC_Product_Variation || ! $variation->variation_is_visible() ) {
			continue;
		}

		// `edit` context skips the fallback to the parent's image.
		$image_id = absint( $variation->get_image_id( 'edit' ) );

		if ( $image_id ) {
			$variations[] = array(
				'attributes' => array_map( 'strval', $variation->get_variation_attributes() ),
				'imageId'    => $image_id,
			);
		}
	}

	return $variations;
}

/**
 * Finds the image for an attribute selection: when every variation that fits the selection so far
 * shares one image, that image. Choosing a color can then show its image before a size is chosen,
 * while an attribute that doesn't change the image leaves the gallery alone.
 *
 * Mirrors `matchVariationImage()` in `assets/js/product-gallery.js`.
 *
 * @param array                 $variations Variations from ks_origin_get_product_gallery_variations().
 * @param array<string, string> $selected   Selected values keyed by `attribute_*` field name.
 * @return int Attachment ID, or 0 when the selection doesn't point to one image.
 */
function ks_origin_match_product_gallery_variation_image( $variations, $selected ) {
	$selected = array_filter( array_map( 'strval', $selected ), 'strlen' );

	if ( empty( $selected ) ) {
		return 0;
	}

	$image_id = 0;

	foreach ( $variations as $variation ) {
		foreach ( $selected as $name => $value ) {
			$variation_value = $variation['attributes'][ $name ] ?? '';

			if ( '' !== $variation_value && $variation_value !== $value ) {
				continue 2;
			}
		}

		if ( $image_id && $image_id !== $variation['imageId'] ) {
			return 0;
		}

		$image_id = $variation['imageId'];
	}

	return $image_id;
}

/**
 * Returns the attribute selection the add-to-cart form starts with: `?attribute_…` URL values,
 * otherwise the product's default attributes, as WooCommerce's variation selector does.
 *
 * @param WC_Product $product Variable product.
 * @return array<string, string> Selected values keyed by `attribute_*` field name.
 */
function ks_origin_get_product_gallery_initial_selection( $product ) {
	$selected = array();

	foreach ( $product->get_variation_attributes() as $attribute_name => $options ) {
		$field = wc_variation_attribute_name( $attribute_name );
		$value = $product->get_variation_default_attribute( $attribute_name );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$requested = isset( $_GET[ $field ] ) && is_string( $_GET[ $field ] ) ? sanitize_title( wp_unslash( $_GET[ $field ] ) ) : '';

		if ( '' !== $requested ) {
			foreach ( (array) $options as $option ) {
				if ( sanitize_title( $option ) === $requested ) {
					$value = $option;
					break;
				}
			}
		}

		$selected[ $field ] = (string) $value;
	}

	return $selected;
}

/**
 * Returns the attachment IDs the gallery shows: the product image, the gallery images, then
 * variation images that aren't already among them, so every variation's image has a slide.
 *
 * @param WC_Product $product    Product.
 * @param array|null $variations Variations from ks_origin_get_product_gallery_variations(), when
 *                               already loaded.
 * @return int[]
 */
function ks_origin_get_product_gallery_image_ids( $product, $variations = null ) {
	$variations = null === $variations ? ks_origin_get_product_gallery_variations( $product ) : $variations;
	$image_ids  = array_merge(
		array( $product->get_image_id() ),
		$product->get_gallery_image_ids(),
		wp_list_pluck( $variations, 'imageId' )
	);
	$image_ids  = array_values( array_unique( array_filter( array_map( 'absint', $image_ids ) ) ) );

	/**
	 * Filters the attachment IDs shown in the KS Origin Product Gallery, in display order.
	 *
	 * @param int[]      $image_ids Attachment IDs.
	 * @param WC_Product $product   Product.
	 */
	return array_values( array_filter( array_map( 'absint', (array) apply_filters( 'ks_origin_product_gallery_image_ids', $image_ids, $product ) ) ) );
}

/**
 * Renders the gallery stage, thumbnails, and full-screen viewer for the current product.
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

	$media_ratio            = isset( $attributes['mediaRatio'] ) && in_array( $attributes['mediaRatio'], ks_origin_get_product_gallery_ratios(), true ) ? $attributes['mediaRatio'] : 'adapt';
	$transition             = isset( $attributes['transition'] ) && 'fade' === $attributes['transition'] ? 'fade' : 'slide';
	$show_navigation        = ! isset( $attributes['showNavigation'] ) || (bool) $attributes['showNavigation'];
	$show_counter           = ! isset( $attributes['showCounter'] ) || (bool) $attributes['showCounter'];
	$show_thumbnails        = ! isset( $attributes['showThumbnails'] ) || (bool) $attributes['showThumbnails'];
	$full_screen            = ! isset( $attributes['fullScreen'] ) || (bool) $attributes['fullScreen'];
	$full_screen_thumbnails = ! isset( $attributes['fullScreenThumbnails'] ) || (bool) $attributes['fullScreenThumbnails'];
	$variations             = ks_origin_get_product_gallery_variations( $product );
	$image_ids              = ks_origin_get_product_gallery_image_ids( $product, $variations );
	$image_count            = count( $image_ids );
	$has_navigation         = $image_count > 1;
	$full_screen            = $full_screen && $image_count > 0;
	$product_name           = $product->get_name();

	// Variations whose image the filter removed can't be shown, so the script doesn't need them.
	$variations = array_values(
		array_filter(
			$variations,
			static function ( $variation ) use ( $image_ids ) {
				return in_array( $variation['imageId'], $image_ids, true );
			}
		)
	);

	// Start on the image of the variation the form preselects, so the page doesn't jump on load.
	$initial_index = 0;

	if ( ! empty( $variations ) ) {
		$initial_image = ks_origin_match_product_gallery_variation_image( $variations, ks_origin_get_product_gallery_initial_selection( $product ) );
		$initial_index = $initial_image ? max( 0, (int) array_search( $initial_image, $image_ids, true ) ) : 0;
	}

	// Alt text and full-size dimensions, shared by the stage and the viewer.
	$images = array();

	foreach ( $image_ids as $image_id ) {
		$alt  = trim( wp_strip_all_tags( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) );
		$full = wp_get_attachment_image_src( $image_id, 'full' );

		$images[] = array(
			'id'     => $image_id,
			'alt'    => '' !== $alt ? $alt : $product_name,
			'width'  => $full ? (int) $full[1] : 0,
			'height' => $full ? (int) $full[2] : 0,
		);
	}

	if ( $has_navigation || $full_screen ) {
		wp_enqueue_script( 'ks-origin-product-gallery' );
	}

	if ( $full_screen ) {
		wp_enqueue_script( 'ks-origin-dialog' );
		wp_enqueue_style( 'ks-origin-product-gallery-lazy' );
	}

	$viewer_id     = wp_unique_id( 'ks-product-gallery-viewer-' );
	$chevron_left  = '<svg aria-hidden="true" class="ks-product-gallery-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m12.5 5.5-4.5 4.5 4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$chevron_right = '<svg aria-hidden="true" class="ks-product-gallery-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m7.5 5.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$expand_icon   = '<svg aria-hidden="true" class="ks-product-gallery-expand-icon" width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$close_icon    = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M5 5l10 10M15 5 5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
	$status_text   = sprintf( /* translators: 1: current image position, 2: number of images. */ __( 'Image %1$s of %2$s', 'ks-origin' ), '[index]', '[count]' );

	// The product template's columns sit side by side from 1200px (`ks-columns-stack-tablet`), and
	// the wide layout stops growing at 1440px.
	$image_sizes = '(min-width: 1440px) 720px, (min-width: 1200px) 50vw, 100vw';

	$wrapper_attributes = array(
		'data-media-ratio' => $media_ratio,
		'data-transition'  => $transition,
	);

	// "Adapt to media" gives the stage the initial image's shape, like Shopify KS Origin.
	if ( 'adapt' === $media_ratio && $image_count > 0 && $images[ $initial_index ]['width'] > 0 && $images[ $initial_index ]['height'] > 0 ) {
		$wrapper_attributes['style'] = sprintf( '--ks-product-gallery-aspect-ratio: %d / %d;', $images[ $initial_index ]['width'], $images[ $initial_index ]['height'] );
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
			<ul
				class="ks-product-gallery-track"
				role="list"
				data-ks-gallery-track
				<?php if ( $initial_index > 0 ) : ?>
					style="transform: translateX(-<?php echo esc_attr( (string) ( $initial_index * 100 ) ); ?>%);"
				<?php endif; ?>
			>
				<?php if ( 0 === $image_count ) : ?>
					<li class="ks-product-gallery-slide is-active" data-ks-gallery-slide>
						<?php echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'ks-product-gallery-image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</li>
				<?php endif; ?>

				<?php foreach ( $images as $index => $image ) : ?>
					<?php
					$is_initial = $initial_index === $index;
					$image_attr = array(
						'class'   => 'ks-product-gallery-image',
						'alt'     => $image['alt'],
						'sizes'   => $image_sizes,
						'loading' => $is_initial ? 'eager' : 'lazy',
					);

					if ( $is_initial ) {
						$image_attr['fetchpriority'] = 'high';
					}
					?>
					<li
						class="ks-product-gallery-slide<?php echo $is_initial ? ' is-active' : ''; ?>"
						data-ks-gallery-slide
						data-image-id="<?php echo esc_attr( (string) $image['id'] ); ?>"
						<?php if ( ! $is_initial ) : ?>
							aria-hidden="true"
							inert
						<?php endif; ?>
					>
						<?php echo wp_get_attachment_image( $image['id'], 'full', false, $image_attr ); ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $full_screen ) : ?>
				<button
					type="button"
					class="ks-product-gallery-button ks-product-gallery-expand"
					aria-controls="<?php echo esc_attr( $viewer_id ); ?>"
					aria-haspopup="dialog"
					aria-label="<?php esc_attr_e( 'View full screen', 'ks-origin' ); ?>"
					data-ks-viewer-open
				>
					<?php echo $expand_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			<?php endif; ?>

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
					<?php echo esc_html( sprintf( '%d / %d', $initial_index + 1, $image_count ) ); ?>
				</span>
			<?php endif; ?>
		</div>

		<?php if ( $has_navigation ) : ?>
			<span
				class="screen-reader-text"
				aria-live="polite"
				data-ks-gallery-status
				data-template="<?php echo esc_attr( $status_text ); ?>"
			></span>
		<?php endif; ?>

		<?php if ( $show_thumbnails && $has_navigation ) : ?>
			<ul
				class="ks-product-gallery-thumbnails"
				role="list"
				style="--ks-product-gallery-thumbnail-count: <?php echo esc_attr( (string) $image_count ); ?>;"
				data-ks-gallery-thumbnails
			>
				<?php foreach ( $images as $index => $image ) : ?>
					<li>
						<button
							type="button"
							class="ks-product-gallery-thumbnail"
							data-ks-gallery-thumbnail
							data-index="<?php echo esc_attr( (string) $index ); ?>"
							data-image-id="<?php echo esc_attr( (string) $image['id'] ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image position in the gallery. */ __( 'View image %d', 'ks-origin' ), $index + 1 ) ); ?>"
							<?php if ( $initial_index === $index ) : ?>
								aria-current="true"
							<?php endif; ?>
						>
							<?php
							echo wp_get_attachment_image(
								$image['id'],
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

		<?php if ( $full_screen ) : ?>
			<dialog
				id="<?php echo esc_attr( $viewer_id ); ?>"
				class="ks-dialog ks-product-gallery-viewer"
				aria-label="<?php esc_attr_e( 'Product gallery', 'ks-origin' ); ?>"
			>
				<ks-product-gallery-viewer class="ks-product-gallery-viewer-inner">
					<div class="ks-product-gallery-viewer-toolbar">
						<?php if ( $has_navigation ) : ?>
							<span class="ks-product-gallery-viewer-counter" aria-hidden="true" data-ks-viewer-counter>
								<?php echo esc_html( sprintf( '1 / %d', $image_count ) ); ?>
							</span>
						<?php endif; ?>

						<button
							type="button"
							class="ks-product-gallery-button ks-product-gallery-viewer-close"
							aria-label="<?php esc_attr_e( 'Close', 'ks-origin' ); ?>"
							data-ks-dialog-close
						>
							<?php echo $close_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</div>

					<div class="ks-product-gallery-viewer-stage">
						<ul class="ks-product-gallery-viewer-track" role="list" data-ks-viewer-track>
							<?php foreach ( $images as $index => $image ) : ?>
								<li
									class="ks-product-gallery-viewer-slide"
									data-ks-viewer-slide
									data-image-id="<?php echo esc_attr( (string) $image['id'] ); ?>"
									<?php if ( 0 !== $index ) : ?>
										inert
									<?php endif; ?>
								>
									<div class="ks-product-gallery-viewer-frame" data-ks-viewer-frame>
										<button
											type="button"
											class="ks-product-gallery-viewer-zoom"
											aria-pressed="false"
											aria-label="<?php echo esc_attr( sprintf( /* translators: %s: image description. */ __( 'Zoom image: %s', 'ks-origin' ), $image['alt'] ) ); ?>"
											data-ks-viewer-zoom
											data-media-width="<?php echo esc_attr( (string) $image['width'] ); ?>"
											data-media-ratio="<?php echo esc_attr( $image['height'] > 0 ? (string) round( $image['width'] / $image['height'], 4 ) : '1' ); ?>"
										>
											<?php
											echo wp_get_attachment_image(
												$image['id'],
												'full',
												false,
												array(
													'class'   => 'ks-product-gallery-viewer-image',
													'alt'     => '',
													'sizes'   => '100vw',
													'loading' => 'lazy',
												)
											);
											?>
										</button>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>

						<?php if ( $has_navigation ) : ?>
							<div class="ks-product-gallery-viewer-controls">
								<button
									type="button"
									class="ks-product-gallery-button"
									aria-label="<?php esc_attr_e( 'Previous image', 'ks-origin' ); ?>"
									data-ks-viewer-previous
								>
									<?php echo $chevron_left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</button>
								<button
									type="button"
									class="ks-product-gallery-button"
									aria-label="<?php esc_attr_e( 'Next image', 'ks-origin' ); ?>"
									data-ks-viewer-next
								>
									<?php echo $chevron_right; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</button>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $full_screen_thumbnails && $has_navigation ) : ?>
						<ul class="ks-product-gallery-viewer-thumbnails" role="list" data-ks-viewer-thumbnails>
							<?php foreach ( $images as $index => $image ) : ?>
								<li>
									<button
										type="button"
										class="ks-product-gallery-thumbnail"
										data-ks-viewer-thumbnail
										data-index="<?php echo esc_attr( (string) $index ); ?>"
										aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image position in the gallery. */ __( 'View image %d', 'ks-origin' ), $index + 1 ) ); ?>"
										<?php if ( 0 === $index ) : ?>
											aria-current="true"
										<?php endif; ?>
									>
										<?php
										echo wp_get_attachment_image(
											$image['id'],
											'woocommerce_gallery_thumbnail',
											false,
											array(
												'class'   => 'ks-product-gallery-thumbnail-image',
												'alt'     => '',
												'sizes'   => '56px',
												'loading' => 'lazy',
											)
										);
										?>
									</button>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( $has_navigation ) : ?>
						<span
							class="screen-reader-text"
							aria-live="polite"
							data-ks-viewer-status
							data-template="<?php echo esc_attr( $status_text ); ?>"
						></span>
					<?php endif; ?>
				</ks-product-gallery-viewer>
			</dialog>
		<?php endif; ?>

		<?php if ( $has_navigation && ! empty( $variations ) ) : ?>
			<script type="application/json" data-ks-gallery-variations>
				<?php echo wp_json_encode( $variations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?>
			</script>
		<?php endif; ?>
	</ks-product-gallery>
	<?php
	return ob_get_clean();
}
