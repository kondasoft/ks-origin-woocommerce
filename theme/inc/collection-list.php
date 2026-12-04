<?php
/**
 * Product category lists built with core's Terms Query and Term Template blocks, such as the
 * Collection list pattern (`ks-origin/collection-list`). Each card's image is the theme's Product
 * Category Image block (inc/collection-header.php).
 */

/**
 * Adds a `columns-{n}` class to a grid Term Template, like Post Template has, so
 * assets/css/blocks/core/term-template.css can keep a one-column grid at one column while
 * collapsing wider grids to two columns below 1200px.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block data.
 * @return string Updated HTML.
 */
function ks_origin_add_term_template_columns_class( $block_content, $block ) {
	$layout = isset( $block['attrs']['layout'] ) && is_array( $block['attrs']['layout'] ) ? $block['attrs']['layout'] : array();

	if ( '' === trim( $block_content ) || ! isset( $layout['type'] ) || 'grid' !== $layout['type'] || empty( $layout['columnCount'] ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if ( ! $processor->next_tag() ) {
		return $block_content;
	}

	$processor->add_class( 'columns-' . (int) $layout['columnCount'] );

	return $processor->get_updated_html();
}
// Before inc/carousel.php wraps the list (priority 10).
add_filter( 'render_block_core/term-template', 'ks_origin_add_term_template_columns_class', 5, 2 );

/**
 * Leaves WooCommerce's default product category ("Uncategorized") out of a Term Template's
 * product category list while it renders, unless the merchant hand-picked categories. Products
 * land there when no category is chosen, so it doesn't belong in a "Shop by category" showcase.
 *
 * @param string|null $pre_render   Pre-rendered content, or null.
 * @param array       $parsed_block Parsed block data.
 * @return string|null Unchanged `$pre_render`.
 */
function ks_origin_start_term_template_default_category_exclusion( $pre_render, $parsed_block ) {
	if ( isset( $parsed_block['blockName'] ) && 'core/term-template' === $parsed_block['blockName'] ) {
		add_filter( 'get_terms_args', 'ks_origin_exclude_default_product_category', 10, 2 );
	}

	return $pre_render;
}
add_filter( 'pre_render_block', 'ks_origin_start_term_template_default_category_exclusion', 10, 2 );

/**
 * Stops leaving out the default product category once the Term Template has rendered.
 *
 * @param string $block_content Rendered block HTML.
 * @return string Unchanged HTML.
 */
function ks_origin_end_term_template_default_category_exclusion( $block_content ) {
	remove_filter( 'get_terms_args', 'ks_origin_exclude_default_product_category', 10 );

	return $block_content;
}
add_filter( 'render_block_core/term-template', 'ks_origin_end_term_template_default_category_exclusion', 1 );

/**
 * Adds the default product category to a product category query's exclusions when the query
 * doesn't name specific categories.
 *
 * @param array    $args       Term query arguments.
 * @param string[] $taxonomies Queried taxonomies.
 * @return array Updated arguments.
 */
function ks_origin_exclude_default_product_category( $args, $taxonomies ) {
	$default_category = (int) get_option( 'default_product_cat', 0 );

	if ( ! $default_category || array( 'product_cat' ) !== array_values( (array) $taxonomies ) || ! empty( $args['include'] ) ) {
		return $args;
	}

	$exclude         = isset( $args['exclude'] ) ? wp_parse_id_list( $args['exclude'] ) : array();
	$exclude[]       = $default_category;
	$args['exclude'] = array_unique( $exclude );

	return $args;
}
