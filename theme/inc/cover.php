<?php
/**
 * Cover block enhancements owned by KS Origin.
 */

/**
 * Registers the optional `ksMobileImageId` attribute on `core/cover` for separate mobile art direction.
 *
 * @param array  $args       Block type registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified arguments.
 */
function ks_origin_register_cover_mobile_image_attribute( $args, $block_type ) {
	if ( 'core/cover' !== $block_type ) {
		return $args;
	}

	if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
		$args['attributes'] = array();
	}

	$args['attributes']['ksMobileImageId'] = array(
		'type'    => 'integer',
		'default' => 0,
	);

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_cover_mobile_image_attribute', 10, 2 );

/**
 * Wraps a Cover block's background `<img>` in a `<picture>` with a `< 600px` mobile `<source>`
 * when the merchant selects a separate mobile image in the Responsive panel.
 *
 * @param string $block_content Rendered Cover block HTML.
 * @param array  $block         Parsed block data.
 * @return string Updated HTML.
 */
function ks_origin_render_cover_mobile_image( $block_content, $block ) {
	if ( is_admin() || empty( $block['attrs']['ksMobileImageId'] ) ) {
		return $block_content;
	}

	if ( false === strpos( $block_content, 'wp-block-cover__image-background' ) ) {
		return $block_content;
	}

	$mobile_id  = (int) $block['attrs']['ksMobileImageId'];
	$mobile_url = wp_get_attachment_image_url( $mobile_id, 'full' );
	if ( ! $mobile_url ) {
		return $block_content;
	}

	$mobile_srcset = wp_get_attachment_image_srcset( $mobile_id, 'full' );
	$source_attr   = $mobile_srcset ? $mobile_srcset : $mobile_url;

	$source_tag = sprintf(
		'<source media="(max-width: 599px)" srcset="%s" sizes="100vw">',
		esc_attr( $source_attr )
	);

	return preg_replace(
		'/(<img\b[^>]*\bwp-block-cover__image-background\b[^>]*>)/',
		'<picture class="ks-cover-picture">' . $source_tag . '$1</picture>',
		$block_content,
		1
	);
}
add_filter( 'render_block_core/cover', 'ks_origin_render_cover_mobile_image', 10, 2 );
