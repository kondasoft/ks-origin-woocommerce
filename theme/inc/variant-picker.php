<?php
/**
 * Registers and renders KS Origin's Variant picker block (`ks-origin/variant-picker`,
 * `<ks-variant-picker>`), which with the Buy buttons (inc/buy-buttons.php) replaces WooCommerce's Add
 * to Cart + Options block on the product page. Adapted from Shopify KS Origin's Variant picker block:
 * a group per variation attribute, as radio buttons (styled as buttons) or a select, with the chosen
 * value beside the attribute name. Attributes of WooCommerce's "Color / image" type (its "Color
 * swatches for attributes" feature) show round swatches of each term's color or image.
 *
 * The picker's fields join the buy form through `form="…"`, so they post with it wherever the two
 * blocks sit in the template, under WooCommerce's add-to-cart field names (`attribute_pa_color`).
 * When an option changes, assets/js/variant-picker.js fires `ks-origin:variant-change` with the
 * selection and the matching variation, which the buy buttons and the product gallery follow, and
 * swaps the Product Price block's price. This file also holds the helpers both blocks share.
 */

/**
 * Registers the Variant picker block.
 */
function ks_origin_register_variant_picker_block() {
	register_block_type(
		'ks-origin/variant-picker',
		array(
			'api_version'     => 3,
			'title'           => __( 'Variant Picker (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array(
				'html'    => false,
				// The Dimensions panel: top and bottom margin and padding from the theme's spacing presets.
				'spacing' => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'attributes'      => array(
				'optionStyle' => array(
					'type'    => 'string',
					'enum'    => array( 'radio', 'select' ),
					'default' => 'radio',
				),
				'swatchSize'  => array(
					'type'    => 'integer',
					'default' => 28,
				),
			),
			'render_callback' => 'ks_origin_render_variant_picker_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_variant_picker_block' );

/**
 * Returns the product the Variant picker or Buy buttons block renders for.
 *
 * @param WP_Block $block Block instance.
 * @return WC_Product|null
 */
function ks_origin_get_product_form_product( $block ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}

	$product_id = isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
	$product    = wc_get_product( $product_id );

	return $product instanceof WC_Product ? $product : null;
}

/**
 * Returns the ID of a product's buy form, which the picker's fields point to.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function ks_origin_get_product_form_id( $product ) {
	return 'ks-product-form-' . $product->get_id();
}

/**
 * Returns the attribute selection a variable product starts with: `?attribute_…` URL values,
 * otherwise the product's default attributes, as WooCommerce's variation selector does.
 *
 * @param WC_Product $product Variable product.
 * @return array<string, string> Selected values keyed by `attribute_*` field name; empty when unset.
 */
function ks_origin_get_variation_initial_selection( $product ) {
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
 * Returns the variation a variable product's page starts on: the first one that fits a complete
 * initial selection, as `findVariation()` in assets/js/variant-picker.js finds it. The price, sale
 * badge, inventory, and SKU blocks render it on the server, so the page doesn't change (or flicker)
 * when the picker's script runs; the script only follows later changes.
 *
 * @param WC_Product $product Product.
 * @return array|null The variation's entry from ks_origin_get_variant_picker_variations(), or null
 *                    when the product isn't variable or the selection is incomplete or fits none.
 */
function ks_origin_get_initial_variation( $product ) {
	static $initial = array();

	if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
		return null;
	}

	$product_id = $product->get_id();

	if ( array_key_exists( $product_id, $initial ) ) {
		return $initial[ $product_id ];
	}

	$initial[ $product_id ] = null;
	$selected               = ks_origin_get_variation_initial_selection( $product );

	if ( ! $selected || in_array( '', $selected, true ) ) {
		return null;
	}

	foreach ( ks_origin_get_variant_picker_variations( $product ) as $variation ) {
		foreach ( $selected as $field => $value ) {
			$variation_value = $variation['attributes'][ $field ] ?? '';

			// An empty variation value fits any value ("Any Size").
			if ( '' !== $variation_value && $variation_value !== $value ) {
				continue 2;
			}
		}

		$initial[ $product_id ] = $variation;
		break;
	}

	return $initial[ $product_id ];
}

/**
 * Returns a variable product's attributes with their values in the merchant's order, as WooCommerce's
 * variation selector lists them.
 *
 * @param WC_Product $product Variable product.
 * Choices of a "Color / image" attribute carry a `swatch`: the term's image URL, or its color.
 *
 * @param WC_Product $product Variable product.
 * @return array<int, array{field: string, label: string, swatches: bool, choices: array<int, array{value: string, label: string, swatch?: array{image?: string, color?: string}}>}>
 */
function ks_origin_get_variant_picker_options( $product ) {
	$options = array();

	foreach ( $product->get_variation_attributes() as $attribute_name => $values ) {
		$values   = array_map( 'strval', (array) $values );
		$choices  = array();
		$swatches = false;

		if ( taxonomy_exists( $attribute_name ) ) {
			$is_visual = ks_origin_is_visual_attribute( $attribute_name );
			$terms     = wc_get_product_terms( $product->get_id(), $attribute_name, array( 'fields' => 'all' ) );

			if ( $is_visual ) {
				update_meta_cache( 'term', wp_list_pluck( $terms, 'term_id' ) );
			}

			// Terms in the attribute's sort order (custom, name, or ID), filtered to this product's values.
			foreach ( $terms as $term ) {
				if ( ! in_array( $term->slug, $values, true ) ) {
					continue;
				}

				$choice = array(
					'value' => $term->slug,
					/** This filter is documented in WooCommerce's wc_dropdown_variation_attribute_options(). */
					'label' => (string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute_name, $product ),
				);

				$swatch = $is_visual ? ks_origin_get_term_swatch( $term->term_id ) : array();

				if ( $swatch ) {
					$choice['swatch'] = $swatch;
					$swatches         = true;
				}

				$choices[] = $choice;
			}
		} else {
			foreach ( $values as $value ) {
				$choices[] = array(
					'value' => $value,
					/** This filter is documented in WooCommerce's wc_dropdown_variation_attribute_options(). */
					'label' => (string) apply_filters( 'woocommerce_variation_option_name', $value, null, $attribute_name, $product ),
				);
			}
		}

		if ( $choices ) {
			$options[] = array(
				'field'    => wc_variation_attribute_name( $attribute_name ),
				'label'    => wc_attribute_label( $attribute_name, $product ),
				'swatches' => $swatches,
				'choices'  => $choices,
			);
		}
	}

	return $options;
}

/**
 * Whether an attribute taxonomy is of WooCommerce's "Color / image" type.
 *
 * @param string $taxonomy Attribute taxonomy, such as `pa_color`.
 * @return bool
 */
function ks_origin_is_visual_attribute( $taxonomy ) {
	$attribute = wc_get_attribute( wc_attribute_taxonomy_id_by_name( $taxonomy ) );

	return $attribute && 'wc-visual' === $attribute->type;
}

/**
 * Returns a term's swatch from the fields WooCommerce's "Color / image" attributes add to their
 * terms: the image (`image` term meta, an attachment ID) when set, otherwise the color (`color`).
 *
 * @param int $term_id Attribute term ID.
 * @return array{image?: string, color?: string} Empty when the term has neither.
 */
function ks_origin_get_term_swatch( $term_id ) {
	$image_id = absint( get_term_meta( $term_id, 'image', true ) );
	$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

	if ( $image ) {
		return array( 'image' => $image );
	}

	$color = sanitize_hex_color( (string) get_term_meta( $term_id, 'color', true ) );

	return $color ? array( 'color' => $color ) : array();
}

/**
 * Returns what the picker needs to know about each variation the shopper can see. An empty attribute
 * value means the variation fits any value of that attribute.
 *
 * @param WC_Product $product Variable product.
 * @return array<int, array{id: int, attributes: array<string, string>, available: bool, sku: string, inventory: array{text: string, state: string}, priceHtml: string, minQuantity: int, maxQuantity: int|null}>
 */
function ks_origin_get_variant_picker_variations( $product ) {
	$variations = array();

	// Visible variations, without out-of-stock ones when the store hides them.
	foreach ( $product->get_available_variations( 'objects' ) as $variation ) {
		$max = $variation->get_max_purchase_quantity();

		$variations[] = array(
			'id'          => $variation->get_id(),
			'attributes'  => array_map( 'strval', $variation->get_variation_attributes() ),
			'available'   => $variation->is_in_stock() && $variation->is_purchasable(),
			'sku'         => $variation->get_sku(),
			'inventory'   => ks_origin_get_product_inventory( $variation ),
			'priceHtml'   => $variation->get_price_html(),
			'minQuantity' => $variation->get_min_purchase_quantity(),
			'maxQuantity' => $max > 0 ? $max : null,
		);
	}

	return $variations;
}

/**
 * Renders the Variant picker for a variable product. Other products render nothing.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content (unused).
 * @param WP_Block $block      Block instance.
 * @return string Block HTML.
 */
function ks_origin_render_variant_picker_block( $attributes, $content, $block ) {
	$product = ks_origin_get_product_form_product( $block );

	if ( ! $product || ! $product->is_type( 'variable' ) || ! $product->is_purchasable() ) {
		return '';
	}

	$options = ks_origin_get_variant_picker_options( $product );

	if ( ! $options ) {
		return '';
	}

	$option_style = isset( $attributes['optionStyle'] ) && 'select' === $attributes['optionStyle'] ? 'select' : 'radio';
	$swatch_size  = isset( $attributes['swatchSize'] ) ? min( 48, max( 16, (int) $attributes['swatchSize'] ) ) : 28;
	$selected     = ks_origin_get_variation_initial_selection( $product );
	$form_id      = ks_origin_get_product_form_id( $product );
	$picker_id    = wp_unique_id( 'ks-variant-picker-' );

	wp_enqueue_script( 'ks-origin-variant-picker' );

	/**
	 * Fires when the Variant picker renders, so inc/scripts.php can drop WooCommerce's
	 * `product-elements` module: the picker swaps the price itself.
	 *
	 * @param WC_Product $product Product.
	 */
	do_action( 'ks_origin_render_variant_picker', $product );

	$wrapper_attributes = array(
		'data-product-id'   => $product->get_id(),
		'data-option-style' => $option_style,
	);

	if ( in_array( true, wp_list_pluck( $options, 'swatches' ), true ) ) {
		$wrapper_attributes['style'] = sprintf( '--ks-swatch-size: %dpx;', $swatch_size );
	}

	// Only the product's own page keeps the selection in its URL, not a product shown elsewhere.
	if ( is_product() && get_queried_object_id() === $product->get_id() ) {
		$wrapper_attributes['data-update-url'] = '';
	}

	/* translators: 1: attribute name, such as Color; 2: the chosen value, such as Blue. */
	$legend_format = __( '%1$s: %2$s', 'ks-origin' );

	ob_start();
	?>
	<ks-variant-picker <?php echo get_block_wrapper_attributes( $wrapper_attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php foreach ( $options as $option_index => $option ) : ?>
			<?php
			$group_id       = $picker_id . '-' . $option_index;
			$selected_value = $selected[ $option['field'] ] ?? '';
			$selected_label = '';

			foreach ( $option['choices'] as $choice ) {
				if ( $choice['value'] === $selected_value ) {
					$selected_label = $choice['label'];
				}
			}
			?>
			<?php // Swatches stay swatches in the Select fields style, as in Shopify KS Origin. ?>
			<?php if ( 'select' === $option_style && ! $option['swatches'] ) : ?>
				<div class="ks-variant-picker-option" data-ks-option-group data-field="<?php echo esc_attr( $option['field'] ); ?>">
					<label class="ks-variant-picker-label" for="<?php echo esc_attr( $group_id ); ?>">
						<?php echo esc_html( $option['label'] ); ?>
					</label>
					<select
						id="<?php echo esc_attr( $group_id ); ?>"
						name="<?php echo esc_attr( $option['field'] ); ?>"
						form="<?php echo esc_attr( $form_id ); ?>"
						required
						data-ks-option
					>
						<option value=""><?php esc_html_e( 'Choose an option', 'ks-origin' ); ?></option>
						<?php foreach ( $option['choices'] as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice['value'] ); ?>" <?php selected( $choice['value'], $selected_value ); ?>>
								<?php echo esc_html( $choice['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php else : ?>
				<fieldset class="ks-variant-picker-option" data-ks-option-group data-field="<?php echo esc_attr( $option['field'] ); ?>">
					<legend class="ks-variant-picker-label">
						<?php if ( $option['swatches'] ) : ?>
							<?php
							// Swatches show no text, so the legend names the chosen one, like Shopify KS Origin:
							// "Color: Blue", with the value in a softer color.
							$legend_template      = sprintf( $legend_format, $option['label'], '[value]' );
							list( $before, $after ) = array_pad( explode( '[value]', $legend_template, 2 ), 2, '' );
							?>
							<span
								data-ks-option-legend
								data-label="<?php echo esc_attr( $option['label'] ); ?>"
								data-template="<?php echo esc_attr( $legend_template ); ?>"
							><?php if ( '' !== $selected_label ) : ?><?php echo esc_html( $before ); ?><span class="ks-variant-picker-value"><?php echo esc_html( $selected_label ); ?></span><?php echo esc_html( $after ); ?><?php else : ?><?php echo esc_html( $option['label'] ); ?><?php endif; ?></span>
						<?php else : ?>
							<?php echo esc_html( $option['label'] ); ?>
						<?php endif; ?>
					</legend>
					<div class="ks-variant-picker-choices"<?php echo $option['swatches'] ? '' : ' data-ks-button-group'; ?>>
						<?php foreach ( $option['choices'] as $choice_index => $choice ) : ?>
							<?php $swatch = $choice['swatch'] ?? array(); ?>
							<label
								class="ks-variant-picker-choice<?php echo $swatch ? ' ks-variant-picker-swatch' : ''; ?>"
								<?php if ( $swatch ) : ?>
									title="<?php echo esc_attr( $choice['label'] ); ?>"
								<?php endif; ?>
							>
								<input
									class="ks-variant-picker-input"
									type="radio"
									name="<?php echo esc_attr( $option['field'] ); ?>"
									value="<?php echo esc_attr( $choice['value'] ); ?>"
									form="<?php echo esc_attr( $form_id ); ?>"
									data-label="<?php echo esc_attr( $choice['label'] ); ?>"
									data-ks-option
									<?php checked( $choice['value'], $selected_value ); ?>
									<?php if ( 0 === $choice_index ) : ?>
										required
									<?php endif; ?>
								>
								<?php if ( ! empty( $swatch['image'] ) ) : ?>
									<span class="ks-variant-picker-swatch-fill" style="background-image: url('<?php echo esc_url( $swatch['image'] ); ?>');" aria-hidden="true"></span>
								<?php elseif ( ! empty( $swatch['color'] ) ) : ?>
									<span class="ks-variant-picker-swatch-fill" style="background-color: <?php echo esc_attr( $swatch['color'] ); ?>;" aria-hidden="true"></span>
								<?php endif; ?>
								<span<?php echo $swatch ? ' class="screen-reader-text"' : ''; ?>><?php echo esc_html( $choice['label'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>
		<?php endforeach; ?>

		<script type="application/json" data-ks-variations>
			<?php echo wp_json_encode( ks_origin_get_variant_picker_variations( $product ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?>
		</script>
	</ks-variant-picker>
	<?php
	return ob_get_clean();
}
