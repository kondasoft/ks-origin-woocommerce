<?php
/**
 * Registers and renders KS Origin's Variant picker block (`ks-origin/variant-picker`,
 * `<ks-variant-picker>`), which with the Buy buttons (inc/buy-buttons.php) replaces WooCommerce's Add
 * to Cart + Options block on the product page. Adapted from Shopify KS Origin's Variant picker block:
 * a group per variation attribute, as radio buttons (styled as buttons) or a select, with the chosen
 * value beside the attribute name.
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
 * Returns a variable product's attributes with their values in the merchant's order, as WooCommerce's
 * variation selector lists them.
 *
 * @param WC_Product $product Variable product.
 * @return array<int, array{field: string, label: string, choices: array<int, array{value: string, label: string}>}>
 */
function ks_origin_get_variant_picker_options( $product ) {
	$options = array();

	foreach ( $product->get_variation_attributes() as $attribute_name => $values ) {
		$values  = array_map( 'strval', (array) $values );
		$choices = array();

		if ( taxonomy_exists( $attribute_name ) ) {
			// Terms in the attribute's sort order (custom, name, or ID), filtered to this product's values.
			foreach ( wc_get_product_terms( $product->get_id(), $attribute_name, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $values, true ) ) {
					$choices[] = array(
						'value' => $term->slug,
						/** This filter is documented in WooCommerce's wc_dropdown_variation_attribute_options(). */
						'label' => (string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute_name, $product ),
					);
				}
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
				'field'   => wc_variation_attribute_name( $attribute_name ),
				'label'   => wc_attribute_label( $attribute_name, $product ),
				'choices' => $choices,
			);
		}
	}

	return $options;
}

/**
 * Returns what the picker needs to know about each variation the shopper can see. An empty attribute
 * value means the variation fits any value of that attribute.
 *
 * @param WC_Product $product Variable product.
 * @return array<int, array{id: int, attributes: array<string, string>, available: bool, priceHtml: string, minQuantity: int, maxQuantity: int|null}>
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
			<?php if ( 'select' === $option_style ) : ?>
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
						<span
							data-ks-option-legend
							data-label="<?php echo esc_attr( $option['label'] ); ?>"
							data-template="<?php echo esc_attr( sprintf( $legend_format, $option['label'], '[value]' ) ); ?>"
						>
							<?php echo esc_html( '' !== $selected_label ? sprintf( $legend_format, $option['label'], $selected_label ) : $option['label'] ); ?>
						</span>
					</legend>
					<div class="ks-variant-picker-choices">
						<?php foreach ( $option['choices'] as $choice_index => $choice ) : ?>
							<label class="ks-variant-picker-choice">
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
								<span><?php echo esc_html( $choice['label'] ); ?></span>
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
