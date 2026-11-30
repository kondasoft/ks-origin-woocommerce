<?php
/**
 * Adds a "Save 20%" sale badge beside the Product Price block outside product cards (the product
 * page), like Shopify KS Origin's product price block. Product cards keep the Sale badge on the image.
 *
 * The Price block's "Sale badge" setting (assets/js/editor/product-price.js) is stored as a class:
 * none for the percentage (the default), `ks-sale-badge-amount` for the amount saved, or
 * `ks-sale-badge-hidden`.
 *
 * On variable products whose prices vary, the Variant picker (or WooCommerce's Add to Cart + Options
 * block) swaps the price for the selected variation's `get_price_html()`. The badge (`<ks-sale-badge>` in assets/js/product-price.js) sits beside that
 * price, not inside it, and looks up its label by the price's text in a map of each on-sale
 * variation's price text, so it follows the selection without WooCommerce's private stores.
 */

/**
 * Returns the sale badge label for a product, such as "Save 20%" or "Save $10".
 *
 * @param WC_Product $product Product or variation.
 * @param string     $type    `percentage` or `amount`.
 * @return string Plain-text label, or an empty string when the product isn't on sale.
 */
function ks_origin_get_sale_badge_label( $product, $type ) {
	if ( ! $product->is_on_sale() || ! is_numeric( $product->get_regular_price() ) || ! is_numeric( $product->get_price() ) ) {
		return '';
	}

	// Display prices, with or without tax per the store setting, as the price shows them.
	$regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
	$price   = (float) wc_get_price_to_display( $product );
	$savings = $regular - $price;

	if ( $regular <= 0 || $savings <= 0 ) {
		return '';
	}

	if ( 'amount' === $type ) {
		// Whole amounts drop their decimals, like Shopify's `money_without_trailing_zeros`.
		$decimals = floor( $savings ) === $savings ? 0 : wc_get_price_decimals();
		$value    = html_entity_decode( wp_strip_all_tags( wc_price( $savings, array( 'decimals' => $decimals ) ) ), ENT_QUOTES, 'UTF-8' );
	} else {
		$percent = (int) round( $savings / $regular * 100 );

		if ( $percent < 1 ) {
			return '';
		}

		$value = $percent . '%';
	}

	/* translators: %s: amount or percentage saved, such as 20% or $10. */
	return sprintf( __( 'Save %s', 'ks-origin' ), $value );
}

/**
 * Returns the text a price shows, without tags or whitespace, matching `priceKey()` in
 * assets/js/product-price.js.
 *
 * @param string $price_html Price markup.
 * @return string
 */
function ks_origin_get_price_text_key( $price_html ) {
	$text = html_entity_decode( wp_strip_all_tags( $price_html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return (string) preg_replace( '/[\s\x{00A0}]+/u', '', $text );
}

/**
 * Adds the sale badge after the Product Price block's price, outside product cards.
 *
 * @param string   $block_content Rendered Product Price block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string
 */
function ks_origin_add_price_sale_badge( $block_content, $block, $instance ) {
	$classes = explode( ' ', $block['attrs']['className'] ?? '' );

	if (
		! function_exists( 'wc_get_product' ) ||
		ks_origin_in_product_card() ||
		in_array( 'ks-sale-badge-hidden', $classes, true ) ||
		empty( $instance->context['postId'] )
	) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );

	if ( ! $product instanceof WC_Product ) {
		return $block_content;
	}

	$type   = in_array( 'ks-sale-badge-amount', $classes, true ) ? 'amount' : 'percentage';
	$label  = '';
	$labels = array();

	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_available_variations( 'objects' ) as $variation ) {
			$variation_label = ks_origin_get_sale_badge_label( $variation, $type );

			if ( '' !== $variation_label ) {
				$labels[ ks_origin_get_price_text_key( $variation->get_price_html() ) ] = $variation_label;
			}
		}

		// The badge matches the price the page starts with: the initial variation's (see
		// ks_origin_mark_product_price()), or the product's own. A range shows no single price, so
		// the badge waits for a variation; a single price (all variations cost the same) shows its
		// badge straight away.
		$initial = ks_origin_get_initial_variation( $product );
		$shown   = $initial ? $initial['priceHtml'] : $product->get_price_html();
		$label   = $labels[ ks_origin_get_price_text_key( $shown ) ] ?? '';
	} else {
		$label = ks_origin_get_sale_badge_label( $product, $type );
	}

	if ( '' === $label && empty( $labels ) ) {
		return $block_content;
	}

	if ( ! empty( $labels ) ) {
		wp_enqueue_script( 'ks-origin-product-price' );
	}

	$badge = sprintf(
		'<ks-sale-badge class="ks-price-sale-badge"%1$s%2$s>%3$s</ks-sale-badge>',
		empty( $labels ) ? '' : sprintf( ' data-labels="%s"', esc_attr( wp_json_encode( $labels ) ) ),
		'' === $label ? ' hidden' : '',
		esc_html( $label )
	);

	// After the inner price element, which WooCommerce re-renders, and before the wrapper closes.
	$position = strrpos( $block_content, '</div>' );

	return false === $position ? $block_content : substr_replace( $block_content, $badge, $position, 0 );
}
add_filter( 'render_block_woocommerce/product-price', 'ks_origin_add_price_sale_badge', 10, 3 );

/**
 * Marks the Product Price block outside product cards with its product ID, so the Variant picker
 * (assets/js/variant-picker.js) can swap in the chosen variation's price.
 *
 * A variable product whose page starts on a variation (`?attribute_…` URL values or default
 * attributes) shows that variation's price from the server, so it doesn't flicker from the range
 * once the script runs. The product's own price goes in `data-ks-parent-price`, for the picker to
 * restore when the shopper's choice no longer makes a variation.
 *
 * @param string   $block_content Rendered Product Price block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string
 */
function ks_origin_mark_product_price( $block_content, $block, $instance ) {
	if ( empty( $instance->context['postId'] ) || ks_origin_in_product_card() ) {
		return $block_content;
	}

	$product     = function_exists( 'wc_get_product' ) ? wc_get_product( $instance->context['postId'] ) : null;
	$is_variable = $product instanceof WC_Product && $product->is_type( 'variable' );
	$parent_html = $is_variable ? $product->get_price_html() : '';
	$initial     = $is_variable ? ks_origin_get_initial_variation( $product ) : null;

	// WooCommerce's block prints get_price_html() as is inside its price element.
	if ( $initial && '' !== $parent_html ) {
		$position = strpos( $block_content, $parent_html );

		if ( false !== $position ) {
			$block_content = substr_replace( $block_content, $initial['priceHtml'], $position, strlen( $parent_html ) );
		}
	}

	$tags = new WP_HTML_Tag_Processor( $block_content );

	if ( $tags->next_tag() ) {
		$tags->set_attribute( 'data-ks-product-price', (string) absint( $instance->context['postId'] ) );

		if ( $is_variable ) {
			$tags->set_attribute( 'data-ks-parent-price', $parent_html );
		}
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_woocommerce/product-price', 'ks_origin_mark_product_price', 10, 3 );

/**
 * Returns the store's shipping policy page URL, or an empty string. WooCommerce has no shipping
 * policy setting, so the theme uses a published page with the conventional `shipping-policy` slug.
 *
 * @return string
 */
function ks_origin_get_shipping_policy_url() {
	$page = get_page_by_path( 'shipping-policy', OBJECT, array( 'page' ) );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
}

/**
 * Adds a tax and shipping note below the price on the product page, like Shopify KS Origin's Tax
 * information: "Taxes included." when the store shows prices with tax (and has no price suffix of
 * its own, such as "incl. VAT"), then "Shipping calculated at checkout." for products that ship,
 * with "Shipping" linking to the shipping policy page when there is one. The Price block's "Tax
 * and shipping note" setting (assets/js/editor/product-price.js) turns it off with the
 * `ks-price-note-hidden` class. Product cards leave it out.
 *
 * @param string   $block_content Rendered Product Price block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string
 */
function ks_origin_add_price_note( $block_content, $block, $instance ) {
	$classes = explode( ' ', $block['attrs']['className'] ?? '' );

	if (
		! function_exists( 'wc_get_product' ) ||
		ks_origin_in_product_card() ||
		in_array( 'ks-price-note-hidden', $classes, true ) ||
		empty( $instance->context['postId'] )
	) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );
	if ( ! $product instanceof WC_Product ) {
		return $block_content;
	}

	$sentences = array();

	if ( wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_shop' ) && '' === trim( (string) get_option( 'woocommerce_price_display_suffix' ) ) ) {
		$sentences[] = esc_html__( 'Taxes included.', 'ks-origin' );
	}

	if ( wc_shipping_enabled() && $product->needs_shipping() ) {
		$url         = ks_origin_get_shipping_policy_url();
		$sentences[] = '' === $url
			? esc_html__( 'Shipping calculated at checkout.', 'ks-origin' )
			/* translators: %s: shipping policy page URL. */
			: wp_kses_post( sprintf( __( '<a href="%s">Shipping</a> calculated at checkout.', 'ks-origin' ), esc_url( $url ) ) );
	}

	if ( empty( $sentences ) ) {
		return $block_content;
	}

	// Inside the wrapper, after the price and sale badge, which the Variant picker leaves in place.
	$note     = '<p class="ks-price-note">' . implode( ' ', $sentences ) . '</p>';
	$position = strrpos( $block_content, '</div>' );

	return false === $position ? $block_content : substr_replace( $block_content, $note, $position, 0 );
}
add_filter( 'render_block_woocommerce/product-price', 'ks_origin_add_price_note', 11, 3 );
