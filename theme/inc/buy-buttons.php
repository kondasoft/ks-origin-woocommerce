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
 * Returns the Add to cart button styles, matching Shopify KS Origin's buy buttons: the accent color
 * or the text color, filled or outlined.
 *
 * @return string[]
 */
function ks_origin_get_buy_buttons_styles() {
	return array( 'accent', 'accent-outline', 'text', 'text-outline' );
}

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
			'supports'        => array(
				'html'    => false,
				// The Dimensions panel: top and bottom margin and padding from the theme's spacing presets.
				'spacing' => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'attributes'      => array(
				'showQuantity' => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'buttonStyle'  => array(
					'type'    => 'string',
					'enum'    => ks_origin_get_buy_buttons_styles(),
					'default' => 'accent',
				),
				'buttonSize'   => array(
					'type'    => 'string',
					'enum'    => array( 'sm', 'md', 'lg' ),
					'default' => 'md',
				),
				'showBuyNow'   => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'buyNowStyle'  => array(
					'type'    => 'string',
					'enum'    => ks_origin_get_buy_buttons_styles(),
					'default' => 'text-outline',
				),
				'buyNowSize'   => array(
					'type'    => 'string',
					'enum'    => array( 'sm', 'md', 'lg' ),
					'default' => 'md',
				),
			),
			'render_callback' => 'ks_origin_render_buy_buttons_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_buy_buttons_block' );

/**
 * Renders the Buy buttons: the add-to-cart form for simple and variable products, the merchant's
 * link for external products, and WooCommerce's Add to Cart + Options block for grouped products.
 *
 * @param array    $attributes Block attributes.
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
		return sprintf(
			'<div %1$s>%2$s</div>',
			get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			do_blocks( '<!-- wp:woocommerce/add-to-cart-with-options /-->' )
		);
	}

	if ( $product->is_type( 'external' ) ) {
		if ( ! $product->get_product_url() ) {
			return '';
		}

		return sprintf(
			'<div %1$s><a class="wp-element-button ks-buy-buttons-add" href="%2$s" rel="nofollow">%3$s</a></div>',
			get_block_wrapper_attributes( ks_origin_get_buy_buttons_wrapper_attributes( $attributes ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
	$show_qty     = ( ! isset( $attributes['showQuantity'] ) || (bool) $attributes['showQuantity'] ) && ! $product->is_sold_individually();
	// Options still to choose: the button looks unavailable from the first paint (buy-buttons.js).
	$incomplete   = $is_variable && in_array( '', ks_origin_get_variation_initial_selection( $product ), true );

	wp_enqueue_script( 'ks-origin-buy-buttons' );
	ks_origin_enqueue_cart_script();

	if ( $show_qty ) {
		wp_enqueue_script( 'ks-origin-quantity-input' );
	}

	$add_attributes     = ks_origin_get_buy_buttons_wrapper_attributes( $attributes );
	$wrapper_attributes = array(
		'data-product-id'       => $product->get_id(),
		'data-add-to-cart-text' => $add_text,
		'data-sold-out-text'    => $sold_out,
		'data-unavailable-text' => $unavailable,
		'data-incomplete-text'  => __( 'Choose your options before adding to cart.', 'ks-origin' ),
		'data-added-text'       => __( 'Added to your cart.', 'ks-origin' ),
		'data-view-cart-text'   => __( 'View cart', 'ks-origin' ),
		'data-cart-url'         => wc_get_cart_url(),
	);

	// The store's "Redirect to the cart page after successful addition" setting.
	if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
		$wrapper_attributes['data-redirect-to-cart'] = '';
	}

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

			<div class="ks-buy-buttons-row <?php echo esc_attr( $add_attributes['class'] ); ?>" data-button-style="<?php echo esc_attr( $add_attributes['data-button-style'] ); ?>">
				<?php if ( ! $show_qty ) : ?>
					<input type="hidden" name="quantity" value="<?php echo esc_attr( (string) $min_quantity ); ?>">
				<?php else : ?>
					<label class="screen-reader-text" for="<?php echo esc_attr( $quantity_id ); ?>">
						<?php
						/* translators: %s: product name. */
						echo esc_html( sprintf( __( '%s quantity', 'ks-origin' ), $product->get_name() ) );
						?>
					</label>
					<ks-quantity-input class="ks-quantity-input ks-buy-buttons-quantity">
						<button
							type="button"
							class="ks-quantity-input-button ks-quantity-input-decrease"
							aria-label="<?php esc_attr_e( 'Decrease quantity', 'ks-origin' ); ?>"
							data-ks-quantity-decrease
						>
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3.5 8h9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</button>
						<input
							id="<?php echo esc_attr( $quantity_id ); ?>"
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
						<button
							type="button"
							class="ks-quantity-input-button ks-quantity-input-increase"
							aria-label="<?php esc_attr_e( 'Increase quantity', 'ks-origin' ); ?>"
							data-ks-quantity-increase
						>
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3.5 8h9M8 3.5v9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</button>
					</ks-quantity-input>
				<?php endif; ?>

				<button
					type="submit"
					class="wp-element-button ks-buy-buttons-add"
					data-ks-add-to-cart
					<?php disabled( ! $in_stock ); ?>
					<?php if ( $in_stock && $incomplete ) : ?>
						aria-disabled="true"
					<?php endif; ?>
				>
					<span class="ks-buy-buttons-add-text" data-ks-add-to-cart-text><?php echo esc_html( $in_stock ? $add_text : $sold_out ); ?></span>
				</button>
			</div>

			<?php if ( ! empty( $attributes['showBuyNow'] ) && $product->is_type( array( 'simple', 'variable' ) ) ) : ?>
				<div class="ks-buy-now-row" data-button-style="<?php echo esc_attr( $attributes['buyNowStyle'] ); ?>">
					<button
						type="submit"
						name="ks_origin_buy_now"
						value="1"
						class="wp-element-button ks-buy-buttons-add ks-button-<?php echo esc_attr( $attributes['buyNowSize'] ); ?>"
						data-checkout-url="<?php echo esc_url( wc_get_checkout_url() ); ?>"
						<?php disabled( ! $in_stock ); ?>
						<?php if ( $in_stock && $incomplete ) : ?>
							aria-disabled="true"
						<?php endif; ?>
					>
						<span class="ks-buy-buttons-add-text"><?php esc_html_e( 'Buy it now', 'ks-origin' ); ?></span>
					</button>
				</div>
			<?php endif; ?>

			<p class="ks-buy-buttons-message" role="status" data-ks-buy-message hidden></p>
		</form>
	</ks-buy-buttons>
	<?php
	return ob_get_clean();
}

/**
 * Returns the wrapper attributes for the Buy buttons' style and size settings. Sizes reuse the
 * theme's button and field size classes (style.css, forms.css), so the quantity stays as tall as
 * the button.
 *
 * @param array $attributes Block attributes.
 * @return array<string, string>
 */
function ks_origin_get_buy_buttons_wrapper_attributes( $attributes ) {
	$style = isset( $attributes['buttonStyle'] ) && in_array( $attributes['buttonStyle'], ks_origin_get_buy_buttons_styles(), true ) ? $attributes['buttonStyle'] : 'accent';
	$size  = $attributes['buttonSize'] ?? 'md';

	return array(
		'class'             => 'sm' === $size ? 'ks-button-sm ks-input-sm' : ( 'lg' === $size ? 'ks-button-lg ks-input-lg' : '' ),
		'data-button-style' => $style,
	);
}

/**
 * WooCommerce runs this filter after a successful plain-form addition.
 */
function ks_origin_buy_now_redirect( $url, $product ) {
	if ( $product && isset( $_POST['ks_origin_buy_now'] ) && '1' === $_POST['ks_origin_buy_now'] ) {
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'ks_origin_buy_now_redirect', 10, 2 );
