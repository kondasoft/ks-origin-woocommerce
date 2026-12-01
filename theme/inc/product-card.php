<?php
/**
 * Product card features that WooCommerce's blocks don't provide.
 */

/**
 * Adds a "Sold out" badge to the Product Image block of out-of-stock products.
 *
 * WooCommerce only offers a Sale badge for product images. Like Shopify KS Origin's product card,
 * out-of-stock products show "Sold out" in the image's badge overlay instead (product-image.css
 * hides the Sale badge next to it). The badge renders wherever the Product Image block does, in
 * product cards and on the product page.
 *
 * @param string   $block_content Rendered Product Image block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string Block markup with the badge added for out-of-stock products.
 */
function ks_origin_add_sold_out_badge( $block_content, $block, $instance ) {
	if ( ! function_exists( 'wc_get_product' ) || empty( $instance->context['postId'] ) ) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );
	if ( ! $product || $product->is_in_stock() ) {
		return $block_content;
	}

	$badge = sprintf(
		'<div class="ks-sold-out-badge">%s</div>',
		esc_html__( 'Sold out', 'ks-origin' )
	);

	// Place the badge first inside the image's overlay container.
	$updated = preg_replace(
		'/(<div\b[^>]*\bclass="[^"]*\bwc-block-components-product-image__inner-container\b[^"]*"[^>]*>)/',
		'$1' . $badge,
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_woocommerce/product-image', 'ks_origin_add_sold_out_badge', 10, 3 );

/**
 * Tracks whether a Product Template (the repeating product card) is rendering.
 *
 * The Product Template renders all of its cards between `pre_render_block` and its own
 * `render_block` filter, so a depth counter tells card-only filters (such as the "From" price)
 * that they run inside a card and not on the product page.
 *
 * @param int|null $change 1 when a Product Template starts, -1 when it ends, null to read.
 * @return bool Whether a Product Template is rendering.
 */
function ks_origin_in_product_card( $change = null ) {
	static $depth = 0;

	if ( null !== $change ) {
		$depth = max( 0, $depth + $change );
	}

	return $depth > 0;
}

/**
 * Marks the start of a Product Template render.
 *
 * @param string|null $pre_render   Short-circuited block markup, passed through unchanged.
 * @param array       $parsed_block Parsed block.
 * @return string|null
 */
function ks_origin_start_product_card( $pre_render, $parsed_block ) {
	if ( null === $pre_render && 'woocommerce/product-template' === ( $parsed_block['blockName'] ?? '' ) ) {
		ks_origin_in_product_card( 1 );
		do_action( 'ks_origin_render_product_cards' );
	}

	return $pre_render;
}
add_filter( 'pre_render_block', 'ks_origin_start_product_card', 10, 2 );

/**
 * Marks the end of a Product Template render.
 *
 * @param string $block_content Rendered Product Template markup, passed through unchanged.
 * @return string
 */
function ks_origin_end_product_card( $block_content ) {
	ks_origin_in_product_card( -1 );

	return $block_content;
}
add_filter( 'render_block_woocommerce/product-template', 'ks_origin_end_product_card' );

/**
 * Shows "From $29" instead of a price range for variable products in product cards.
 *
 * Like Shopify KS Origin's card price: when variations cost different amounts, the card shows the
 * lowest price, with that variation's regular price struck through when it is on sale. The product
 * page keeps WooCommerce's range, which its add-to-cart form narrows to the chosen variation's price.
 *
 * @param string     $price_html Variable product price markup (a range when prices differ).
 * @param WC_Product $product    Variable product.
 * @return string
 */
function ks_origin_variable_price_from( $price_html, $product ) {
	if ( ! ks_origin_in_product_card() ) {
		return $price_html;
	}

	// Display prices (with or without tax, per the store setting), sorted from lowest.
	$prices = $product->get_variation_prices( true );
	if ( empty( $prices['price'] ) || min( $prices['price'] ) === max( $prices['price'] ) ) {
		return $price_html;
	}

	$cheapest_id   = array_key_first( $prices['price'] );
	$price         = $prices['price'][ $cheapest_id ];
	$regular_price = $prices['regular_price'][ $cheapest_id ] ?? $price;

	$amount = (float) $regular_price > (float) $price
		? wc_format_sale_price( $regular_price, $price )
		: wc_price( $price );

	return sprintf(
		/* translators: %s: lowest variation price, such as $29.00. */
		esc_html__( 'From %s', 'ks-origin' ),
		$amount
	) . $product->get_price_suffix();
}
add_filter( 'woocommerce_variable_price_html', 'ks_origin_variable_price_from', 10, 2 );

/**
 * Adds the review count after the stars in product cards, such as "(12)".
 *
 * Inside product grids, WooCommerce's Product Rating block prints only the stars, and nothing for
 * products without reviews. Like Shopify KS Origin's card rating, the count follows the stars;
 * screen readers hear "12 reviews" after the stars' "Rated 4.50 out of 5".
 *
 * @param string   $block_content Rendered Product Rating block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product and query in its context.
 * @return string Block markup with the review count added in product cards.
 */
function ks_origin_add_rating_count( $block_content, $block, $instance ) {
	// WooCommerce prints its own "(12 customer reviews)" link outside product grids.
	if ( ! function_exists( 'wc_get_product' ) || ! isset( $instance->context['queryId'] ) || empty( $instance->context['postId'] ) ) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );
	$count   = $product ? $product->get_review_count() : 0;
	if ( ! $count ) {
		return $block_content;
	}

	$count_html = sprintf(
		'<span class="ks-rating-count"><span aria-hidden="true">(%1$s)</span><span class="screen-reader-text">%2$s</span></span>',
		esc_html( number_format_i18n( $count ) ),
		/* translators: %s: number of reviews. */
		esc_html( sprintf( _n( '%s review', '%s reviews', $count, 'ks-origin' ), number_format_i18n( $count ) ) )
	);

	// Place the count right after the stars element.
	$updated = preg_replace(
		'/(<div\b[^>]*\bclass="[^"]*\bwc-block-components-product-rating__stars\b[^"]*"[^>]*>.*?<\/div>)/s',
		'$1' . $count_html,
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_woocommerce/product-rating', 'ks_origin_add_rating_count', 10, 3 );

/**
 * Shortens the review link after the stars on the product page to "(12)", like product cards.
 *
 * WooCommerce prints "(12 customer reviews)" linked to the reviews section (`#reviews`, the Product
 * Reviews title). Screen readers hear "12 reviews". When reviews are closed on the product, the
 * reviews section doesn't render, so a link to it on the same page becomes plain text.
 *
 * @param string   $block_content Rendered Product Rating block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string Block markup with the shorter review count.
 */
function ks_origin_shorten_review_link( $block_content, $block, $instance ) {
	if ( isset( $instance->context['queryId'] ) || empty( $instance->context['postId'] ) || ! str_contains( $block_content, 'wc-block-components-product-rating__reviews_count' ) ) {
		return $block_content;
	}

	$product = wc_get_product( $instance->context['postId'] );
	$count   = $product ? $product->get_review_count() : 0;
	if ( ! $count ) {
		return $block_content;
	}

	$label = sprintf(
		'<span aria-hidden="true">(%1$s)</span><span class="screen-reader-text">%2$s</span>',
		esc_html( number_format_i18n( $count ) ),
		/* translators: %s: number of reviews. */
		esc_html( sprintf( _n( '%s review', '%s reviews', $count, 'ks-origin' ), number_format_i18n( $count ) ) )
	);

	$updated = preg_replace_callback(
		'#<span class="wc-block-components-product-rating__reviews_count">(.*?)</span>#s',
		static function ( $matches ) use ( $label, $product ) {
			$href = preg_match( '#href="([^"]*)"#', $matches[1], $href_match ) ? html_entity_decode( $href_match[1] ) : '';
			if ( '' !== $href && ( ! str_starts_with( $href, '#' ) || comments_open( $product->get_id() ) ) ) {
				$label = sprintf( '<a class="woocommerce-review-link" href="%1$s">%2$s</a>', esc_url( $href ), $label );
				// Glides to the reviews on the same page (assets/js/review-link.js).
				if ( str_starts_with( $href, '#' ) ) {
					wp_enqueue_script( 'ks-origin-review-link' );
				}
			}
			return '<span class="wc-block-components-product-rating__reviews_count ks-rating-count">' . $label . '</span>';
		},
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_woocommerce/product-rating', 'ks_origin_shorten_review_link', 10, 3 );
