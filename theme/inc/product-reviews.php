<?php
/**
 * Product reviews on the product page: the Review summary block, and wording changes to
 * WooCommerce's Product Reviews title and review form.
 */

/**
 * Registers the Review summary block: the average rating as stars and "4.3 out of 5", or
 * "No reviews yet." for a product without reviews.
 */
function ks_origin_register_review_summary_block() {
	register_block_type(
		'ks-origin/review-summary',
		array(
			'api_version'     => 3,
			'title'           => __( 'Review summary (KS Origin)', 'ks-origin' ),
			'description'     => __( 'The product’s average rating, or a note when it has no reviews yet.', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array(
				'html'       => false,
				'typography' => array( 'fontSize' => true ),
				'spacing'    => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'render_callback' => 'ks_origin_render_review_summary_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_review_summary_block' );

function ks_origin_render_review_summary_block( $attributes, $content, $block ) {
	$product = ks_origin_get_product_form_product( $block );
	if ( ! $product || ! wc_review_ratings_enabled() ) {
		return '';
	}

	if ( ! $product->get_review_count() ) {
		return sprintf(
			'<p %1$s>%2$s</p>',
			get_block_wrapper_attributes( array( 'class' => 'is-empty' ) ),
			esc_html__( 'No reviews yet.', 'ks-origin' )
		);
	}

	$average = (float) $product->get_average_rating();

	// The stars are decorative; the text beside them says the same thing.
	return sprintf(
		'<div %1$s><span class="ks-review-summary-stars" aria-hidden="true"><span style="width:%2$s%%"></span></span><span class="ks-review-summary-average">%3$s</span></div>',
		get_block_wrapper_attributes(),
		esc_attr( round( $average / 5 * 100, 1 ) ),
		/* translators: %s: average rating, such as 4.3. */
		esc_html( sprintf( __( '%s out of 5', 'ks-origin' ), number_format_i18n( $average, 1 ) ) )
	);
}

/**
 * Titles the reviews section "Reviews" in place of "0 reviews" while a product has none.
 *
 * @param string   $block_content Rendered Product Reviews Title markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with the product in its context.
 * @return string
 */
function ks_origin_title_empty_reviews( $block_content, $block, $instance ) {
	// Only a title that counts the reviews would read "0 reviews"; both settings default to on.
	$shows_count = $block['attrs']['showReviewsCount'] ?? true;
	$shows_name  = $block['attrs']['showProductTitle'] ?? true;
	$product     = empty( $instance->context['postId'] ) ? null : wc_get_product( $instance->context['postId'] );
	if ( ! $shows_count || $shows_name || ! $product || $product->get_review_count() ) {
		return $block_content;
	}

	$updated = preg_replace( '#(<h[1-6]\b[^>]*>).*?(</h[1-6]>)#s', '$1' . esc_html__( 'Reviews', 'ks-origin' ) . '$2', $block_content, 1 );
	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_woocommerce/product-reviews-title', 'ks_origin_title_empty_reviews', 10, 3 );

/**
 * Review form wording and size: "Write a review" above the form once the product has reviews
 * (WooCommerce's "Be the first to review …" stays before then), and a five-row review field.
 *
 * @param array $comment_form comment_form() arguments.
 * @return array
 */
function ks_origin_review_form_args( $comment_form ) {
	if ( isset( $comment_form['title_reply'] ) && __( 'Add a review', 'woocommerce' ) === $comment_form['title_reply'] ) {
		$comment_form['title_reply'] = esc_html__( 'Write a review', 'ks-origin' );
	}

	if ( isset( $comment_form['comment_field'] ) ) {
		$comment_form['comment_field'] = str_replace( 'rows="8"', 'rows="5"', $comment_form['comment_field'] );
	}

	return $comment_form;
}
add_filter( 'woocommerce_product_review_comment_form_args', 'ks_origin_review_form_args' );

/**
 * Lists product reviews newest first: page 1 holds the newest reviews, and shoppers land on it.
 *
 * WordPress pages comments oldest first and opens on the newest page (Settings > Discussion), so
 * that page holds only the remainder, such as the latest 4 of 24 reviews. While the Product Reviews
 * block renders, its comment queries run newest first, the first page shows by default, and the
 * order within a page stays as queried (WooCommerce reverses it when `comment_order` is "desc").
 * Blog comments keep the site's settings.
 *
 * @param array $parsed_block Block about to render.
 * @return array The block; the pagination links get labels that match the order.
 */
function ks_origin_newest_reviews_first( $parsed_block ) {
	if ( 'woocommerce/product-reviews' === $parsed_block['blockName'] ) {
		add_action( 'pre_get_comments', 'ks_origin_query_newest_reviews_first' );
		add_filter( 'pre_option_default_comments_page', 'ks_origin_review_default_page' );
		add_filter( 'pre_option_comment_order', 'ks_origin_review_comment_order' );
	}

	// Previous now goes to newer reviews and Next to older ones. A label set in the block stays.
	$labels = array(
		'woocommerce/product-reviews-pagination-previous' => __( 'Newer reviews', 'ks-origin' ),
		'woocommerce/product-reviews-pagination-next'     => __( 'Older reviews', 'ks-origin' ),
	);
	if ( isset( $labels[ $parsed_block['blockName'] ] ) && empty( $parsed_block['attrs']['label'] ) ) {
		$parsed_block['attrs']['label'] = $labels[ $parsed_block['blockName'] ];
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'ks_origin_newest_reviews_first' );

/**
 * @param WP_Comment_Query $query Comment query run by a review block.
 */
function ks_origin_query_newest_reviews_first( $query ) {
	if ( 'comment_date_gmt' === $query->query_vars['orderby'] ) {
		$query->query_vars['order'] = 'DESC';
	}
}

function ks_origin_review_default_page() {
	return 'oldest';
}

function ks_origin_review_comment_order() {
	return 'asc';
}

/**
 * Restores the site's comment settings once the Product Reviews block has rendered.
 *
 * @param string $block_content Rendered block markup.
 * @return string Unchanged markup.
 */
function ks_origin_restore_comment_order( $block_content ) {
	remove_action( 'pre_get_comments', 'ks_origin_query_newest_reviews_first' );
	remove_filter( 'pre_option_default_comments_page', 'ks_origin_review_default_page' );
	remove_filter( 'pre_option_comment_order', 'ks_origin_review_comment_order' );
	return $block_content;
}
add_filter( 'render_block_woocommerce/product-reviews', 'ks_origin_restore_comment_order' );

/**
 * Finds a review's page in the newest-first order, for links to it such as the one WordPress
 * redirects to after a shopper posts a review. WordPress counts pages oldest first.
 *
 * @param int   $page          Page WordPress worked out.
 * @param array $args          Arguments used, including `per_page`.
 * @param array $original_args Arguments as passed.
 * @param int   $comment_id    Comment ID.
 * @return int
 */
function ks_origin_newest_first_review_page( $page, $args, $original_args, $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment || 'review' !== $comment->comment_type || 'product' !== get_post_type( $comment->comment_post_ID ) || empty( $args['per_page'] ) ) {
		return $page;
	}

	// Replies sit on their top-level review's page.
	while ( $comment->comment_parent ) {
		$comment = get_comment( $comment->comment_parent );
	}

	$newer = ( new WP_Comment_Query() )->query(
		array(
			'post_id'    => $comment->comment_post_ID,
			'type'       => 'review',
			'parent'     => 0,
			'status'     => 'approve',
			'count'      => true,
			'date_query' => array(
				array(
					'column' => 'comment_date_gmt',
					'after'  => $comment->comment_date_gmt,
				),
			),
		)
	);

	return (int) floor( (int) $newer / (int) $args['per_page'] ) + 1;
}
add_filter( 'get_page_of_comment', 'ks_origin_newest_first_review_page', 10, 4 );

/**
 * Makes review page links plain links to the reviews title.
 *
 * WooCommerce points them at `#comments`, which isn't on the page, and swaps pages in place with
 * its router, then scrolls to the Product Details tabs the theme doesn't use, so shoppers stayed
 * wherever they clicked. A page load to `#reviews` (the title) lands at the top of the list; the
 * in-place script is in ks_origin_get_removed_scripts().
 *
 * @param string $block_content Rendered Product Reviews Pagination markup.
 * @return string
 */
function ks_origin_review_pagination_links( $block_content ) {
	$tags = new WP_HTML_Tag_Processor( $block_content );
	while ( $tags->next_tag( 'a' ) ) {
		$tags->remove_attribute( 'data-wp-on--click' );
		$href = $tags->get_attribute( 'href' );
		if ( is_string( $href ) ) {
			$tags->set_attribute( 'href', preg_replace( '/#comments$/', '#reviews', $href ) );
		}
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_woocommerce/product-reviews-pagination', 'ks_origin_review_pagination_links' );
