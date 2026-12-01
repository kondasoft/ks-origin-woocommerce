<?php
/**
 * Registers and renders KS Origin's Cart block (`ks-origin/cart`, `<ks-cart>`) and the shared
 * server-side cart markup helpers reused across the Cart page and Cart drawer.
 *
 * Adapted from Shopify KS Origin's `main-cart`, `cart-items`, and `cart-summary`:
 * - Server-rendered from `WC()->cart` on `/cart/` (WooCommerce marks Cart uncacheable via
 *   `DONOTCACHEPAGE`, so first paint is instant with zero loading flash).
 * - Uses Store API-compatible pricing math (line subtotals before coupons; coupons and fees shown
 *   in the summary; shipping calculated at checkout) so PHP first paint and JS Store API updates
 *   match 1-to-1.
 * - Exposes PHP action hooks (`ks_origin_cart_before_items`, `ks_origin_cart_after_items`,
 *   `ks_origin_cart_before_summary`, `ks_origin_cart_after_summary`) so child and premium themes
 *   can add features like cart goals, upsells, or trust badges cleanly.
 */

/**
 * Registers the `ks-origin/cart` block.
 */
function ks_origin_register_cart_block() {
	register_block_type(
		'ks-origin/cart',
		array(
			'api_version'     => 3,
			'title'           => __( 'Cart (KS Origin)', 'ks-origin' ),
			'description'     => __( 'Displays the shopper’s cart items and order summary.', 'ks-origin' ),
			'category'        => 'woocommerce',
			'supports'        => array(
				'html'    => false,
				'align'   => array( 'wide' ),
				'spacing' => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'render_callback' => 'ks_origin_render_cart_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_cart_block' );

/**
 * Returns the bag icon used in the empty-cart state, matching the header Cart Button icon.
 *
 * @return string Inline SVG markup.
 */
function ks_origin_get_cart_empty_icon() {
	return '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-cart-empty-icon" width="28" height="28" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
}

/**
 * Returns the tax and shipping note shown beneath the cart subtotal, matching the product page's
 * note (inc/product-price.php) and Shopify KS Origin's cart summary.
 *
 * @param WC_Cart $cart Active WooCommerce cart.
 * @return string Safe HTML string, or an empty string when neither tax nor shipping applies.
 */
function ks_origin_get_cart_tax_note( $cart ) {
	$incl_tax       = $cart->display_prices_including_tax();
	$taxes_enabled  = wc_tax_enabled();
	$needs_shipping = wc_shipping_enabled() && $cart->needs_shipping();
	$shipping_url   = function_exists( 'ks_origin_get_shipping_policy_url' ) ? ks_origin_get_shipping_policy_url() : '';

	$sentences = array();

	if ( $taxes_enabled && $incl_tax ) {
		$sentences[] = esc_html__( 'Taxes included.', 'ks-origin' );

		if ( $needs_shipping ) {
			$sentences[] = '' === $shipping_url
				? esc_html__( 'Shipping calculated at checkout.', 'ks-origin' )
				/* translators: %s: shipping policy page URL. */
				: wp_kses_post( sprintf( __( '<a href="%s">Shipping</a> calculated at checkout.', 'ks-origin' ), esc_url( $shipping_url ) ) );
		}
	} elseif ( $taxes_enabled && $needs_shipping ) {
		$sentences[] = '' === $shipping_url
			? esc_html__( 'Taxes and shipping calculated at checkout.', 'ks-origin' )
			/* translators: %s: shipping policy page URL. */
			: wp_kses_post( sprintf( __( 'Taxes and <a href="%s">shipping</a> calculated at checkout.', 'ks-origin' ), esc_url( $shipping_url ) ) );
	} elseif ( $taxes_enabled ) {
		$sentences[] = esc_html__( 'Taxes calculated at checkout.', 'ks-origin' );
	} elseif ( $needs_shipping ) {
		$sentences[] = '' === $shipping_url
			? esc_html__( 'Shipping calculated at checkout.', 'ks-origin' )
			/* translators: %s: shipping policy page URL. */
			: wp_kses_post( sprintf( __( '<a href="%s">Shipping</a> calculated at checkout.', 'ks-origin' ), esc_url( $shipping_url ) ) );
	}

	return implode( ' ', $sentences );
}

/**
 * Extracts chosen variation options and plugin-supplied `item_data` for a cart line item, mirroring
 * Store API's `CartItemSchema`.
 *
 * @param array      $cart_item WooCommerce cart item array.
 * @param WC_Product $product   Cart item product or variation.
 * @return array{options: array<int, array{label: string, value: string}>, item_data: array<int, array{label: string, value: string}>}
 */
function ks_origin_get_cart_item_meta( $cart_item, $product ) {
	$options   = array();
	$item_data = array();

	if ( ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
		foreach ( $cart_item['variation'] as $attr_key => $attr_value ) {
			if ( '' === $attr_value || null === $attr_value ) {
				continue;
			}

			$taxonomy = str_replace( 'attribute_', '', (string) $attr_key );
			$label    = wc_attribute_label( $taxonomy, $product );
			$value    = (string) $attr_value;

			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					$value = $term->name;
				}
			}

			$options[] = array(
				'label' => $label,
				'value' => $value,
			);
		}
	}

	/** This filter is documented in WooCommerce's wc_get_formatted_cart_item_data(). */
	$raw_data = apply_filters( 'woocommerce_get_item_data', array(), $cart_item );

	if ( is_array( $raw_data ) ) {
		foreach ( $raw_data as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			if ( ! empty( $entry['hidden'] ) || ! empty( $entry['__experimental_woocommerce_blocks_hidden'] ) ) {
				continue;
			}

			$label = isset( $entry['key'] ) ? (string) $entry['key'] : ( isset( $entry['name'] ) ? (string) $entry['name'] : '' );
			$value = isset( $entry['display'] ) && '' !== $entry['display'] ? (string) $entry['display'] : ( isset( $entry['value'] ) ? (string) $entry['value'] : '' );

			if ( '' === $label && '' === $value ) {
				continue;
			}

			$item_data[] = array(
				'label' => wp_strip_all_tags( $label ),
				'value' => wp_strip_all_tags( $value ),
			);
		}
	}

	return array(
		'options'   => $options,
		'item_data' => $item_data,
	);
}

/**
 * Formats a WooCommerce price amount as plain text (without WooCommerce's nested `<span class="woocommerce-Price-amount">` markup),
 * matching `KsCart.formatMoney()` on the client.
 *
 * @param float $amount Price amount.
 * @return string Plain formatted price text.
 */
function ks_origin_format_cart_price( $amount ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Renders the empty-cart view shared by the Cart page and Cart drawer.
 *
 * @return string Empty-cart HTML.
 */
function ks_origin_render_cart_empty() {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}

	ob_start();
	?>
	<div class="ks-cart-empty">
		<?php echo ks_origin_get_cart_empty_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
		<p class="ks-cart-empty-text"><?php esc_html_e( 'Your cart is currently empty.', 'ks-origin' ); ?></p>
		<a class="wp-element-button ks-button-text-outline ks-cart-continue" href="<?php echo esc_url( $shop_url ); ?>" data-ks-cart-focus="empty">
			<?php esc_html_e( 'Continue shopping', 'ks-origin' ); ?>
		</a>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Renders one cart line item (`<li>`), matching Shopify KS Origin's `cart-items.liquid` layout.
 *
 * @param string $cart_item_key Cart item key.
 * @param array  $cart_item     Cart item array from `WC()->cart->get_cart()`.
 * @param string $context       Render context: `'page'` or `'drawer'`.
 * @return string Line item HTML, or an empty string if the item is hidden or invalid.
 */
function ks_origin_render_cart_item( $cart_item_key, $cart_item, $context = 'page' ) {
	/** This filter is documented in WooCommerce's templates/cart/cart.php. */
	$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'] ?? null, $cart_item, $cart_item_key );
	/** This filter is documented in WooCommerce's templates/cart/cart.php. */
	$visible = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );

	if ( ! $product instanceof WC_Product || ! $product->exists() || empty( $cart_item['quantity'] ) || ! $visible ) {
		return '';
	}

	/** This filter is documented in WooCommerce's templates/cart/cart.php. */
	$permalink = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
	// Use get_title() so variations show the parent product name while variation options sit below it, matching Store API.
	$title       = $product->get_title();
	$heading_tag = 'drawer' === $context ? 'h3' : 'h2';
	$quantity    = wc_stock_amount( $cart_item['quantity'] );
	$incl_tax    = WC()->cart->display_prices_including_tax();

	// Bundle/composite child lines declared through WooCommerce's Store API filter.
	/** This filter is documented in WooCommerce's StoreApi CartItemSchema. */
	$parent_key = apply_filters( 'woocommerce_store_api_cart_item_parent_item_key', null, $cart_item, $cart_item_key );
	$is_child   = is_string( $parent_key ) && '' !== $parent_key && $parent_key !== $cart_item_key && ! empty( WC()->cart->get_cart_item( $parent_key ) );

	$meta = ks_origin_get_cart_item_meta( $cart_item, $product );

	// Line total before coupons, matching Store API `item.totals.line_subtotal` (+ tax when incl).
	$line_current = (float) $cart_item['line_subtotal'] + ( $incl_tax ? (float) $cart_item['line_subtotal_tax'] : 0.0 );
	$line_regular = 0.0;

	if ( $product->is_on_sale() && is_numeric( $product->get_regular_price() ) ) {
		$regular_unit = $incl_tax
			? (float) wc_get_price_including_tax( $product, array( 'price' => $product->get_regular_price() ) )
			: (float) wc_get_price_excluding_tax( $product, array( 'price' => $product->get_regular_price() ) );
		$line_regular = $regular_unit * (float) $quantity;
	}

	$is_discounted = $line_regular > ( $line_current + 0.0001 );

	$min_qty      = max( 1, (int) $product->get_min_purchase_quantity() );
	$max_qty      = (int) $product->get_max_purchase_quantity();
	/** This filter is documented in WooCommerce's woocommerce_quantity_input(). */
	$step_qty     = max( 1, (int) apply_filters( 'woocommerce_quantity_input_step', 1, $product ) );
	$can_edit_qty = ! $product->is_sold_individually();
	$input_id     = 'ks-cart-qty-' . $context . '-' . sanitize_html_class( $cart_item_key );

	$image_html = $product->get_image(
		'woocommerce_thumbnail',
		array(
			'loading' => 'lazy',
			'sizes'   => '(min-width: 1200px) 120px, 90px',
		)
	);

	ob_start();
	?>
	<li class="ks-cart-item<?php echo $is_child ? ' ks-cart-item-child' : ''; ?>" data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>">
		<?php if ( $permalink ) : ?>
			<a class="ks-cart-item-image-link" href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
				<span class="ks-cart-item-image"><?php echo wp_kses_post( $image_html ); ?></span>
			</a>
		<?php else : ?>
			<span class="ks-cart-item-image"><?php echo wp_kses_post( $image_html ); ?></span>
		<?php endif; ?>

		<div class="ks-cart-item-details">
			<div class="ks-cart-item-header">
				<<?php echo esc_html( $heading_tag ); ?> class="ks-cart-item-title">
					<?php if ( $permalink ) : ?>
						<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $title ); ?>
					<?php endif; ?>
				</<?php echo esc_html( $heading_tag ); ?>>

				<button
					type="button"
					class="ks-cart-item-remove"
					data-ks-cart-remove
					data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>"
					data-ks-cart-focus="remove-<?php echo esc_attr( $cart_item_key ); ?>"
					aria-label="<?php /* translators: %s: product title. */ echo esc_attr( sprintf( __( 'Remove %s from cart', 'ks-origin' ), $title ) ); ?>"
				>
					<span class="ks-cart-item-remove-icon" aria-hidden="true">
						<span class="ks-cart-item-remove-icon-lid"></span>
						<span class="ks-cart-item-remove-icon-bin"></span>
					</span>
				</button>
			</div>

			<?php if ( ! empty( $meta['options'] ) ) : ?>
				<ul class="ks-cart-item-options">
					<?php foreach ( $meta['options'] as $option ) : ?>
						<li><?php echo esc_html( $option['label'] . ': ' . $option['value'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! empty( $meta['item_data'] ) ) : ?>
				<ul class="ks-cart-item-data">
					<?php foreach ( $meta['item_data'] as $entry ) : ?>
						<li>
							<?php
							echo esc_html(
								'' !== $entry['label']
									? $entry['label'] . ': ' . $entry['value']
									: $entry['value']
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $product->backorders_require_notification() && $product->is_on_backorder( $quantity ) ) : ?>
				<p class="ks-cart-item-meta"><?php esc_html_e( 'Available on backorder', 'ks-origin' ); ?></p>
			<?php endif; ?>

			<div class="ks-cart-item-actions">
				<?php if ( $can_edit_qty ) : ?>
					<ks-quantity-input
						class="ks-quantity-input ks-cart-item-quantity ks-input-sm"
						role="group"
						aria-label="<?php /* translators: %s: product title. */ echo esc_attr( sprintf( __( 'Quantity for %s', 'ks-origin' ), $title ) ); ?>"
					>
						<button
							type="button"
							class="ks-quantity-input-button ks-quantity-input-decrease"
							data-ks-quantity-decrease
							aria-label="<?php /* translators: %s: product title. */ echo esc_attr( sprintf( __( 'Decrease quantity for %s', 'ks-origin' ), $title ) ); ?>"
						>
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3.5 8h9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</button>
						<input
							id="<?php echo esc_attr( $input_id ); ?>"
							type="number"
							value="<?php echo esc_attr( (string) $quantity ); ?>"
							min="<?php echo esc_attr( (string) $min_qty ); ?>"
							<?php if ( $max_qty > 0 ) : ?>
								max="<?php echo esc_attr( (string) $max_qty ); ?>"
							<?php endif; ?>
							step="<?php echo esc_attr( (string) $step_qty ); ?>"
							inputmode="numeric"
							autocomplete="off"
							aria-label="<?php /* translators: %s: product title. */ echo esc_attr( sprintf( __( 'Quantity for %s', 'ks-origin' ), $title ) ); ?>"
							data-ks-cart-quantity
							data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>"
							data-ks-cart-focus="quantity-<?php echo esc_attr( $cart_item_key ); ?>"
						>
						<button
							type="button"
							class="ks-quantity-input-button ks-quantity-input-increase"
							data-ks-quantity-increase
							aria-label="<?php /* translators: %s: product title. */ echo esc_attr( sprintf( __( 'Increase quantity for %s', 'ks-origin' ), $title ) ); ?>"
						>
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3.5 8h9M8 3.5v9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</button>
					</ks-quantity-input>
				<?php else : ?>
					<span class="ks-cart-item-quantity-static">
						<?php
						/* translators: %s: item quantity. */
						echo esc_html( sprintf( __( 'Qty: %s', 'ks-origin' ), $quantity ) );
						?>
					</span>
				<?php endif; ?>

				<div class="ks-cart-item-prices">
					<p class="ks-cart-item-price">
						<?php if ( $is_discounted ) : ?>
							<span class="screen-reader-text"><?php esc_html_e( 'Sale price', 'ks-origin' ); ?></span>
							<span class="ks-cart-item-price-current ks-cart-item-price-sale"><?php echo esc_html( ks_origin_format_cart_price( $line_current ) ); ?></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Regular price', 'ks-origin' ); ?></span>
							<s class="ks-cart-item-price-compare"><?php echo esc_html( ks_origin_format_cart_price( $line_regular ) ); ?></s>
						<?php else : ?>
							<span class="screen-reader-text"><?php esc_html_e( 'Price', 'ks-origin' ); ?></span>
							<span class="ks-cart-item-price-current"><?php echo esc_html( ks_origin_format_cart_price( $line_current ) ); ?></span>
						<?php endif; ?>
					</p>
				</div>
			</div>
		</div>
	</li>
	<?php
	return ob_get_clean();
}

/**
 * Renders the cart items list or empty state from `WC()->cart`.
 *
 * @param string $context Render context: `'page'` or `'drawer'`.
 * @return string Cart items HTML.
 */
function ks_origin_render_cart_items( $context = 'page' ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return ks_origin_render_cart_empty();
	}

	$rows = '';
	foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
		$rows .= ks_origin_render_cart_item( $cart_item_key, $cart_item, $context );
	}

	if ( '' === $rows ) {
		return ks_origin_render_cart_empty();
	}

	return sprintf(
		'<ul class="ks-cart-list" aria-label="%1$s">%2$s</ul>',
		esc_attr__( 'Cart items', 'ks-origin' ),
		$rows
	);
}

/**
 * Renders the cart summary (applied coupons, fees, subtotal, tax/shipping note, and checkout
 * button) shared by the Cart page and Cart drawer.
 *
 * @param string $context Render context: `'page'` or `'drawer'`.
 * @return string Summary inner HTML.
 */
function ks_origin_render_cart_summary( $context = 'page' ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}

	$cart           = WC()->cart;
	$incl_tax       = $cart->display_prices_including_tax();
	$items_subtotal = (float) $cart->get_subtotal() + ( $incl_tax ? (float) $cart->get_subtotal_tax() : 0.0 );
	$total_discount = (float) $cart->get_discount_total() + ( $incl_tax ? (float) $cart->get_discount_tax() : 0.0 );
	$total_fees     = (float) $cart->get_fee_total() + ( $incl_tax ? (float) $cart->get_fee_tax() : 0.0 );
	$subtotal_final = max( 0.0, $items_subtotal - $total_discount + $total_fees );
	$coupons        = $cart->get_coupons();
	$fees           = $cart->get_fees();
	$tax_note       = ks_origin_get_cart_tax_note( $cart );
	$has_discount   = $total_discount > 0.0001 && $items_subtotal > $subtotal_final;

	ob_start();
	?>
	<?php if ( ! empty( $coupons ) ) : ?>
		<ul class="ks-cart-summary-discounts" aria-label="<?php esc_attr_e( 'Applied coupons', 'ks-origin' ); ?>">
			<?php foreach ( $coupons as $code => $coupon ) : ?>
				<?php $discount_amount = (float) $cart->get_coupon_discount_amount( $code, ! $incl_tax ); ?>
				<li class="ks-cart-summary-discount">
					<span class="ks-cart-summary-discount-label">
						<?php echo ks_origin_get_icon( 'tag', 'ks-cart-summary-discount-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
						<span><?php echo esc_html( strtoupper( $code ) ); ?></span>
					</span>
					<span><?php echo esc_html( '-' . ks_origin_format_cart_price( $discount_amount ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( ! empty( $fees ) ) : ?>
		<ul class="ks-cart-summary-fees" aria-label="<?php esc_attr_e( 'Fees', 'ks-origin' ); ?>">
			<?php foreach ( $fees as $fee ) : ?>
				<?php $fee_amount = (float) $fee->total + ( $incl_tax ? (float) $fee->tax : 0.0 ); ?>
				<li class="ks-cart-summary-fee">
					<span><?php echo esc_html( $fee->name ); ?></span>
					<span><?php echo esc_html( ks_origin_format_cart_price( $fee_amount ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<div class="ks-cart-summary-subtotal">
		<p class="ks-cart-summary-subtotal-label"><?php esc_html_e( 'Subtotal', 'ks-origin' ); ?></p>
		<p class="ks-cart-summary-subtotal-price">
			<?php if ( $has_discount ) : ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Discounted subtotal', 'ks-origin' ); ?></span>
				<span class="ks-cart-summary-subtotal-current"><?php echo esc_html( ks_origin_format_cart_price( $subtotal_final ) ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Original subtotal', 'ks-origin' ); ?></span>
				<s class="ks-cart-summary-subtotal-compare"><?php echo esc_html( ks_origin_format_cart_price( $items_subtotal ) ); ?></s>
			<?php else : ?>
				<span><?php echo esc_html( ks_origin_format_cart_price( $subtotal_final ) ); ?></span>
			<?php endif; ?>
		</p>
	</div>

	<?php if ( '' !== $tax_note ) : ?>
		<p class="ks-cart-summary-tax-note"><?php echo $tax_note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ks_origin_get_cart_tax_note(). ?></p>
	<?php endif; ?>
	<?php
	return ob_get_clean();
}

/**
 * Renders the static checkout (and drawer "View cart") action links so re-rendering totals never
 * disturbs the coupon collapse or button nodes.
 *
 * @param string $context Render context: `'page'` or `'drawer'`.
 * @return string Action links HTML.
 */
function ks_origin_render_cart_summary_actions( $context = 'page' ) {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}

	ob_start();
	?>
	<div class="ks-cart-summary-actions">
		<a class="wp-element-button ks-cart-checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
			<?php echo ks_origin_get_icon( 'lock', 'ks-cart-checkout-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
			<span><?php esc_html_e( 'Proceed to checkout', 'ks-origin' ); ?></span>
		</a>

		<?php if ( 'drawer' === $context ) : ?>
			<a class="wp-element-button ks-button-surface ks-button-sm ks-cart-secondary-action" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<?php esc_html_e( 'View cart', 'ks-origin' ); ?>
			</a>
		<?php else : ?>
			<a class="wp-element-button ks-button-surface ks-button-sm ks-cart-secondary-action" href="<?php echo esc_url( $shop_url ); ?>">
				<?php esc_html_e( 'Continue shopping', 'ks-origin' ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Renders the collapsible coupon code form and removable applied-coupon chips, shared by the Cart
 * page (inside the summary box) and the Cart drawer (at the bottom of the drawer body).
 *
 * Only rendered when WooCommerce coupons are enabled (`wc_coupons_enabled()`). Uses the theme's
 * `<details data-ks-collapse>` controller (assets/js/collapse.js) for smooth height animation.
 *
 * @param string $context  Render context: `'page'` or `'drawer'`.
 * @param bool   $is_empty Whether the cart is initially empty (always true for the cached drawer shell).
 * @return string Coupon disclosure HTML, or an empty string when coupons are disabled.
 */
function ks_origin_render_cart_coupon( $context = 'page', $is_empty = false ) {
	if ( ! function_exists( 'wc_coupons_enabled' ) || ! wc_coupons_enabled() ) {
		return '';
	}

	$coupons   = ( 'page' === $context && WC()->cart ) ? array_keys( WC()->cart->get_coupons() ) : array();
	$input_id  = 'ks-cart-coupon-' . $context;
	$close_svg = '<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';

	ob_start();
	?>
	<div class="ks-cart-coupon-wrap" data-ks-cart-coupon-wrap<?php echo $is_empty ? ' hidden' : ''; ?>>
		<details class="ks-cart-coupon" data-ks-collapse data-ks-cart-coupon<?php echo ! empty( $coupons ) ? ' open' : ''; ?>>
			<summary class="ks-cart-coupon-summary">
				<?php echo ks_origin_get_icon( 'tag', 'ks-cart-coupon-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
				<span><?php esc_html_e( 'Coupon code', 'ks-origin' ); ?></span>
			</summary>

			<div class="ks-cart-coupon-body">
				<form class="ks-cart-coupon-form" data-ks-cart-coupon-form novalidate>
					<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>">
						<?php esc_html_e( 'Coupon code', 'ks-origin' ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $input_id ); ?>"
						class="ks-input-sm ks-cart-coupon-input"
						type="text"
						name="coupon_code"
						placeholder="<?php esc_attr_e( 'Enter coupon code', 'ks-origin' ); ?>"
						autocapitalize="off"
						autocomplete="off"
						spellcheck="false"
						data-ks-cart-coupon-input
						data-ks-cart-focus="coupon-input"
					>
					<button type="submit" class="wp-element-button ks-button-text-outline ks-button-sm ks-cart-coupon-apply" data-ks-cart-coupon-submit>
						<?php esc_html_e( 'Apply', 'ks-origin' ); ?>
					</button>
				</form>

				<p class="ks-cart-coupon-error" role="alert" data-ks-cart-coupon-error hidden></p>

				<ul
					class="ks-cart-coupon-codes"
					aria-label="<?php esc_attr_e( 'Applied coupons', 'ks-origin' ); ?>"
					data-ks-cart-coupons
					<?php echo empty( $coupons ) ? 'hidden' : ''; ?>
				>
					<?php foreach ( $coupons as $code ) : ?>
						<?php $display_code = strtoupper( (string) $code ); ?>
						<li class="ks-cart-coupon-chip" data-coupon-code="<?php echo esc_attr( (string) $code ); ?>">
							<?php echo ks_origin_get_icon( 'tag', 'ks-cart-coupon-chip-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
							<span><?php echo esc_html( $display_code ); ?></span>
							<button
								type="button"
								class="ks-cart-coupon-remove"
								data-ks-cart-coupon-remove
								data-coupon-code="<?php echo esc_attr( (string) $code ); ?>"
								data-ks-cart-focus="coupon-remove-<?php echo esc_attr( (string) $code ); ?>"
								aria-label="<?php /* translators: %s: coupon code. */ echo esc_attr( sprintf( __( 'Remove coupon %s', 'ks-origin' ), $display_code ) ); ?>"
							>
								<?php echo $close_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</details>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Renders the `ks-origin/cart` block on the Cart page.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block content (unused).
 * @param WP_Block $block      Block instance.
 * @return string Block HTML.
 */
function ks_origin_render_cart_block( $attributes = array(), $content = '', $block = null ) {
	if ( ! function_exists( 'WC' ) ) {
		return '';
	}

	// Ensure cart totals are calculated before reading line items and subtotals.
	if ( WC()->cart ) {
		WC()->cart->calculate_totals();
	}

	$is_empty = ! WC()->cart || WC()->cart->is_empty();

	/**
	 * Signals that KS Origin's own Cart block rendered on this request so inc/scripts.php and
	 * inc/styles.php can drop WooCommerce's classic cart scripts while keeping fallbacks intact
	 * when a merchant uses WooCommerce's Cart block instead.
	 */
	do_action( 'ks_origin_render_cart' );

	ks_origin_enqueue_cart_render_script();
	wp_enqueue_script( 'ks-origin-cart-view' );

	$wrapper_attributes = get_block_wrapper_attributes(
		array(
			'class'        => 'ks-cart',
			'data-context' => 'page',
		)
	);

	ob_start();
	?>
	<ks-cart <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<div class="ks-cart-alert" role="alert" data-ks-cart-alert hidden></div>

		<div class="ks-cart-layout">
			<div class="ks-cart-main">
				<?php
				/**
				 * Fires before the cart line items container (e.g. for a cart goal / free-shipping bar).
				 *
				 * @param string $context Render context: `'page'` or `'drawer'`.
				 */
				do_action( 'ks_origin_cart_before_items', 'page' );
				?>

				<div class="ks-cart-items" data-ks-cart-items>
					<?php echo ks_origin_render_cart_items( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<?php
				/**
				 * Fires after the cart line items container (e.g. for in-cart upsells).
				 *
				 * @param string $context Render context: `'page'` or `'drawer'`.
				 */
				do_action( 'ks_origin_cart_after_items', 'page' );
				?>
			</div>

			<div class="ks-cart-summary" data-ks-cart-summary<?php echo $is_empty ? ' hidden' : ''; ?>>
				<?php
				/**
				 * Fires at the top of the cart summary box.
				 *
				 * @param string $context Render context: `'page'` or `'drawer'`.
				 */
				do_action( 'ks_origin_cart_before_summary', 'page' );
				?>

				<div class="ks-cart-summary-body" data-ks-cart-summary-body>
					<?php echo ks_origin_render_cart_summary( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<?php echo ks_origin_render_cart_coupon( 'page', $is_empty ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php echo ks_origin_render_cart_summary_actions( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php
				/**
				 * Fires at the bottom of the cart summary box (e.g. for trust badges or payment icons).
				 *
				 * @param string $context Render context: `'page'` or `'drawer'`.
				 */
				do_action( 'ks_origin_cart_after_summary', 'page' );
				?>
			</div>
		</div>
	</ks-cart>
	<?php
	return ob_get_clean();
}

/**
 * Whether the current request should output the storefront Cart drawer.
 *
 * Skipped in wp-admin and on Cart/Checkout screens (where the header cart button links directly to
 * `/cart/` rather than opening a drawer).
 *
 * @return bool
 */
function ks_origin_should_render_cart_drawer() {
	if ( is_admin() || ! function_exists( 'WC' ) ) {
		return false;
	}

	if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		return false;
	}

	return true;
}

/**
 * Enqueues the Cart drawer's deferred stylesheets and scripts on storefront pages.
 */
function ks_origin_enqueue_cart_drawer_assets() {
	if ( ! ks_origin_should_render_cart_drawer() ) {
		return;
	}

	wp_enqueue_style( 'ks-origin-cart-drawer-lazy' );
	ks_origin_enqueue_cart_render_script();
	wp_enqueue_script( 'ks-origin-cart-drawer' );
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_cart_drawer_assets' );

/**
 * Outputs the page-cache-safe `<ks-cart-drawer>` shell in `wp_footer`.
 *
 * Items and summary stay empty in the HTML so cached storefront pages never leak or freeze a
 * shopper's cart; `<ks-cart-drawer>` populates them from Store API when opened or after an
 * add-to-cart action.
 */
function ks_origin_render_cart_drawer() {
	if ( ! ks_origin_should_render_cart_drawer() ) {
		return;
	}

	$close_svg = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	?>
	<ks-cart-drawer class="ks-cart ks-cart-drawer-host" data-context="drawer">
		<dialog
			id="ks-cart-drawer"
			class="ks-dialog ks-drawer ks-drawer-right ks-cart-drawer"
			aria-labelledby="ks-cart-drawer-title"
		>
			<div class="ks-dialog-header">
				<h2 id="ks-cart-drawer-title" class="ks-dialog-title">
					<?php esc_html_e( 'Cart', 'ks-origin' ); ?>
				</h2>
				<button
					type="button"
					class="ks-dialog-close"
					data-ks-dialog-close
					aria-label="<?php esc_attr_e( 'Close', 'ks-origin' ); ?>"
				>
					<?php echo $close_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
				</button>
			</div>

			<div class="ks-cart-alert" role="alert" data-ks-cart-alert hidden></div>

			<div class="ks-dialog-body ks-cart-drawer-body">
				<?php
				/** This action is documented in inc/cart.php. */
				do_action( 'ks_origin_cart_before_items', 'drawer' );
				?>

				<div class="ks-cart-items" data-ks-cart-items></div>

				<?php echo ks_origin_render_cart_coupon( 'drawer', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php
				/** This action is documented in inc/cart.php. */
				do_action( 'ks_origin_cart_after_items', 'drawer' );
				?>
			</div>

			<div class="ks-dialog-footer ks-cart-drawer-footer" data-ks-cart-summary hidden>
				<?php
				/** This action is documented in inc/cart.php. */
				do_action( 'ks_origin_cart_before_summary', 'drawer' );
				?>

				<div class="ks-cart-summary-body" data-ks-cart-summary-body></div>

				<?php echo ks_origin_render_cart_summary_actions( 'drawer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php
				/** This action is documented in inc/cart.php. */
				do_action( 'ks_origin_cart_after_summary', 'drawer' );
				?>
			</div>
		</dialog>
	</ks-cart-drawer>
	<?php
}
add_action( 'wp_footer', 'ks_origin_render_cart_drawer' );
