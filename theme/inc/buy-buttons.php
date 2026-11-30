<?php
/**
 * Registers and renders KS Origin's Buy buttons block (`ks-origin/buy-buttons`, `<ks-buy-buttons>`),
 * which with the Variant picker (inc/variant-picker.php) replaces WooCommerce's Add to Cart + Options
 * block on the product page. Adapted from Shopify KS Origin's Buy buttons block: the quantity and the
 * Add to cart button.
 *
 * The form's fields follow WooCommerce's add-to-cart contract (`add-to-cart`, `variation_id`,
 * `quantity`), so WooCommerce's form handler adds the product; the picker's option fields join the
 * form through their `form` attribute. On variable products assets/js/buy-buttons.js sets the
 * variation and the button from the picker's `ks-origin:variant-change` event. Grouped products keep
 * WooCommerce's Add to Cart + Options block for now.
 */

/**
 * Registers the Buy buttons block.
 */
function ks_origin_register_buy_buttons_block() {
	register_block_type(
		'ks-origin/buy-buttons',
		array(
			'api_version'     => 3,
			'title'           => __( 'Buy Buttons (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array( 'html' => false ),
			'render_callback' => 'ks_origin_render_buy_buttons_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_buy_buttons_block' );

/**
 * Renders the Buy buttons: the add-to-cart form for simple and variable products, the merchant's
 * link for external products, and WooCommerce's Add to Cart + Options block for grouped products.
 *
 * @param array    $attributes Block attributes (unused).
 * @param string   $content    Block content (unused).
 * @param WP_Block $block      Block instance.
 * @return string Block HTML.
 */
function ks_origin_render_buy_buttons_block( $attributes, $content, $block ) {
	$product = ks_origin_get_product_form_product( $block );

	if ( ! $product ) {
		return '';
	}

	if ( $product->is_type( 'grouped' ) ) {
		return do_blocks( '<!-- wp:woocommerce/add-to-cart-with-options /-->' );
	}

	if ( $product->is_type( 'external' ) ) {
		if ( ! $product->get_product_url() ) {
			return '';
		}

		return sprintf(
			'<div %1$s><a class="wp-element-button ks-buy-buttons-add" href="%2$s" rel="nofollow">%3$s</a></div>',
			get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_url( $product->get_product_url() ),
			esc_html( $product->single_add_to_cart_text() )
		);
	}

	if ( ! $product->is_purchasable() ) {
		return '';
	}

	$is_variable  = $product->is_type( 'variable' );
	$form_id      = ks_origin_get_product_form_id( $product );
	$quantity_id  = $form_id . '-quantity';
	$min_quantity = $product->get_min_purchase_quantity();
	$max_quantity = $product->get_max_purchase_quantity();
	/** This filter is documented in WooCommerce's woocommerce_quantity_input(). */
	$step         = (int) apply_filters( 'woocommerce_quantity_input_step', 1, $product );
	$add_text     = $product->single_add_to_cart_text();
	$sold_out     = __( 'Sold out', 'ks-origin' );
	$unavailable  = __( 'Unavailable', 'ks-origin' );
	$in_stock     = $product->is_in_stock();

	// On variable products the script sets the button for the chosen variation.
	if ( $is_variable ) {
		wp_enqueue_script( 'ks-origin-buy-buttons' );
	}

	$wrapper_attributes = array(
		'data-product-id'       => $product->get_id(),
		'data-add-to-cart-text' => $add_text,
		'data-sold-out-text'    => $sold_out,
		'data-unavailable-text' => $unavailable,
	);

	ob_start();
	?>
	<ks-buy-buttons <?php echo get_block_wrapper_attributes( $wrapper_attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<form
			id="<?php echo esc_attr( $form_id ); ?>"
			class="ks-buy-buttons-form"
			action="<?php echo esc_url( $product->get_permalink() ); ?>"
			method="post"
			enctype="multipart/form-data"
		>
			<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">

			<?php if ( $is_variable ) : ?>
				<input type="hidden" name="variation_id" value="" data-ks-variation-id>
			<?php endif; ?>

			<div class="ks-buy-buttons-row">
				<?php if ( $product->is_sold_individually() ) : ?>
					<input type="hidden" name="quantity" value="1">
				<?php else : ?>
					<label class="screen-reader-text" for="<?php echo esc_attr( $quantity_id ); ?>">
						<?php
						/* translators: %s: product name. */
						echo esc_html( sprintf( __( '%s quantity', 'ks-origin' ), $product->get_name() ) );
						?>
					</label>
					<input
						id="<?php echo esc_attr( $quantity_id ); ?>"
						class="ks-buy-buttons-quantity"
						type="number"
						name="quantity"
						value="<?php echo esc_attr( (string) $min_quantity ); ?>"
						min="<?php echo esc_attr( (string) $min_quantity ); ?>"
						<?php if ( $max_quantity > 0 ) : ?>
							max="<?php echo esc_attr( (string) $max_quantity ); ?>"
						<?php endif; ?>
						step="<?php echo esc_attr( (string) max( 1, $step ) ); ?>"
						inputmode="numeric"
						autocomplete="off"
						data-ks-quantity
					>
				<?php endif; ?>

				<button
					type="submit"
					class="wp-element-button ks-buy-buttons-add"
					data-ks-add-to-cart
					<?php disabled( ! $in_stock ); ?>
				>
					<?php echo esc_html( $in_stock ? $add_text : $sold_out ); ?>
				</button>
			</div>
		</form>
	</ks-buy-buttons>
	<?php
	return ob_get_clean();
}
