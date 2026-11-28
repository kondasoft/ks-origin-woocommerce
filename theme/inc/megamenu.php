<?php
/**
 * Desktop Mega menu block style, navigation context, and image card rendering.
 */

/**
 * Registers theme block styles.
 *
 * "Mega menu" turns a top-level Navigation Submenu into a full-width panel on desktop, with its
 * second-level items as column headings and their children as links (styled in header-lazy.css).
 */
function ks_origin_register_block_styles() {
	register_block_style(
		'core/navigation-submenu',
		array(
			'name'  => 'mega-menu',
			'label' => __( 'Mega menu', 'ks-origin' ),
		)
	);
}
add_action( 'init', 'ks_origin_register_block_styles' );

/**
 * Marks direct child links of a Mega menu submenu via block context so they can render as image
 * cards on the storefront.
 *
 * Uses `render_block_context` instead of `render_block_data` because `core/navigation` renders
 * saved `wp_navigation` post inner blocks directly without running `render_block_data` on them.
 *
 * @param array         $context      Block context.
 * @param array         $parsed_block Parsed block data.
 * @param WP_Block|null $parent_block Direct parent block instance.
 * @return array Modified block context.
 */
function ks_origin_megamenu_link_context( $context, $parsed_block, $parent_block ) {
	if ( 'core/navigation' === ( $parsed_block['blockName'] ?? '' ) && $parent_block && 'core/group' === $parent_block->name ) {
		$parent_classes = explode( ' ', $parent_block->attributes['className'] ?? '' );
		if ( in_array( 'ks-header-inner', $parent_classes, true ) ) {
			$context['ksOriginHeaderNav'] = true;
		}
	}

	if ( ! $parent_block || 'core/navigation-submenu' !== $parent_block->name ) {
		return $context;
	}

	$class_names = explode( ' ', $parent_block->attributes['className'] ?? '' );
	if ( ! in_array( 'is-style-mega-menu', $class_names, true ) ) {
		return $context;
	}

	wp_enqueue_script( 'ks-origin-megamenu' );

	if ( 'core/navigation-link' === ( $parsed_block['blockName'] ?? '' ) && empty( $parsed_block['innerBlocks'] ) ) {
		$context['ksOriginMegaMenuCard'] = true;
	}

	return $context;
}
add_filter( 'render_block_context', 'ks_origin_megamenu_link_context', 10, 3 );

/**
 * Registers the optional `ksImageId` attribute and Mega menu context on `core/navigation-link`
 * so merchants can pick a custom Media Library image for Mega menu cards in the Site Editor.
 *
 * @param array  $args       Block registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified registration arguments.
 */
function ks_origin_register_nav_link_image_attribute( $args, $block_type ) {
	if ( 'core/navigation' === $block_type ) {
		$args['uses_context']   = isset( $args['uses_context'] ) ? (array) $args['uses_context'] : array();
		$args['uses_context'][] = 'ksOriginHeaderNav';
		return $args;
	}

	if ( 'core/navigation-link' !== $block_type ) {
		return $args;
	}

	$args['attributes']['ksImageId'] = array(
		'type'    => 'integer',
		'default' => 0,
	);

	$args['uses_context']   = isset( $args['uses_context'] ) ? (array) $args['uses_context'] : array();
	$args['uses_context'][] = 'ksOriginMegaMenuCard';

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_nav_link_image_attribute', 10, 2 );

/**
 * Resolves the attachment ID for a Mega menu leaf link.
 *
 * Uses the merchant's custom `ksImageId` when set, otherwise falls back to the WooCommerce product
 * category thumbnail or product featured image.
 *
 * @param array $attrs Navigation Link block attributes.
 * @return int Attachment ID, or 0 when no image applies.
 */
function ks_origin_get_megamenu_link_image_id( $attrs ) {
	if ( ! empty( $attrs['ksImageId'] ) ) {
		return (int) $attrs['ksImageId'];
	}

	$id   = isset( $attrs['id'] ) ? (int) $attrs['id'] : 0;
	$type = $attrs['type'] ?? '';

	if ( $id <= 0 ) {
		return 0;
	}

	if ( 'product_cat' === $type ) {
		return (int) get_term_meta( $id, 'thumbnail_id', true );
	}

	if ( 'product' === $type ) {
		return (int) get_post_thumbnail_id( $id );
	}

	return 0;
}

/**
 * Prepends the featured image inside level-2 Mega menu links that resolve to an image.
 *
 * @param string   $block_content Rendered Navigation Link markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with resolved context.
 * @return string Filtered block markup.
 */
function ks_origin_render_megamenu_image_link( $block_content, $block, $instance ) {
	if ( empty( $instance->context['ksOriginMegaMenuCard'] ) ) {
		return $block_content;
	}

	$image_id = ks_origin_get_megamenu_link_image_id( $block['attrs'] );
	if ( $image_id <= 0 ) {
		return $block_content;
	}

	$image_html = wp_get_attachment_image(
		$image_id,
		'medium_large',
		false,
		array(
			'alt'     => '',
			'loading' => 'lazy',
		)
	);

	if ( '' === $image_html ) {
		return $block_content;
	}

	$media = '<span class="ks-megamenu-image">' . $image_html . '</span>';

	return (string) preg_replace(
		'/(<a\b[^>]*\bclass=")([^"]*\bwp-block-navigation-item__content\b[^"]*)("[^>]*>)/',
		'$1$2 ks-megamenu-image-link$3' . $media,
		$block_content,
		1
	);
}
add_filter( 'render_block_core/navigation-link', 'ks_origin_render_megamenu_image_link', 10, 3 );
