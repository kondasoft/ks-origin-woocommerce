<?php
/**
 * Reusable `<ks-carousel>` wrapper and block extensions for `woocommerce/product-template` and
 * `core/post-template`.
 *
 * Keeps WooCommerce's Product Collection and WordPress's Query Loop in charge of querying and
 * editable card inner blocks while replacing the storefront carousel presentation with KS Origin's
 * lightweight `<ks-carousel>` custom element (ported from Shopify KS Origin's `<theme-carousel>`).
 */

/**
 * Block types that support KS Origin's carousel attributes and wrapper.
 *
 * @return string[]
 */
function ks_origin_get_carousel_block_names() {
	return array(
		'woocommerce/product-template',
		'core/post-template',
	);
}

/**
 * Registers KS Origin's carousel attributes on supported template blocks so they survive block
 * serialization and REST rendering in the Site Editor.
 *
 * @param array  $args       Block type registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified arguments.
 */
function ks_origin_register_carousel_block_attributes( $args, $block_type ) {
	if ( ! in_array( $block_type, ks_origin_get_carousel_block_names(), true ) ) {
		return $args;
	}

	if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
		$args['attributes'] = array();
	}

	$args['attributes']['ksCarousel'] = array(
		'type'    => 'boolean',
		'default' => false,
	);

	// 0 means use the block's default mobile columns (2 for products, 1 for posts).
	$args['attributes']['ksCarouselMobileColumns'] = array(
		'type'    => 'integer',
		'default' => 0,
	);

	$args['attributes']['ksCarouselPartialSlideMobile'] = array(
		'type'    => 'boolean',
		'default' => true,
	);

	$args['attributes']['ksCarouselShowNavigation'] = array(
		'type'    => 'boolean',
		'default' => true,
	);

	$args['attributes']['ksCarouselAlignNavigationToMedia'] = array(
		'type'    => 'boolean',
		'default' => true,
	);

	$args['attributes']['ksCarouselShowProgress'] = array(
		'type'    => 'boolean',
		'default' => true,
	);

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_carousel_block_attributes', 10, 2 );

/**
 * Wraps a rendered list/track element in `<ks-carousel>` and enqueues the carousel CSS and JS.
 *
 * Shared helper so theme blocks, template-block filters, and child themes can render identical
 * carousels without duplicating markup.
 *
 * @param string $track_html Rendered `<ul>` (or container) HTML whose direct children are slides.
 * @param array  $args       Optional carousel configuration:
 *                           - `label` (string): Accessible `aria-label` for the carousel region.
 *                           - `mobile_columns` (int): Visible slides below 600px. Default 2.
 *                           - `tablet_columns` (int): Visible slides from 600px to 1199px. Default 2.
 *                           - `desktop_columns` (int): Visible slides from 1200px. Default 4.
 *                           - `partial_slide_mobile` (bool): Peek next slide on mobile. Default true.
 *                           - `show_navigation` (bool): Show prev/next overlay buttons. Default true.
 *                           - `align_navigation_to_media` (bool): Center buttons on card media. Default true.
 *                           - `show_progress` (bool): Show progress bar below track. Default true.
 * @return string Wrapped `<ks-carousel>` HTML, or original HTML if no root element was found.
 */
function ks_origin_wrap_carousel_markup( $track_html, $args = array() ) {
	if ( '' === trim( $track_html ) ) {
		return $track_html;
	}

	$defaults = array(
		'label'                     => __( 'Carousel', 'ks-origin' ),
		'mobile_columns'            => 2,
		'tablet_columns'            => 2,
		'desktop_columns'           => 4,
		'partial_slide_mobile'      => true,
		'show_navigation'           => true,
		'align_navigation_to_media' => true,
		'show_progress'             => true,
	);
	$settings = wp_parse_args( $args, $defaults );

	$mobile_columns  = max( 1, min( 3, (int) $settings['mobile_columns'] ) );
	$desktop_columns = max( 1, min( 6, (int) $settings['desktop_columns'] ) );
	$tablet_columns  = max( 1, min( $desktop_columns, (int) $settings['tablet_columns'] ) );

	$processor = new WP_HTML_Tag_Processor( $track_html );
	if ( ! $processor->next_tag() ) {
		return $track_html;
	}

	$track_id = $processor->get_attribute( 'id' );
	if ( ! is_string( $track_id ) || '' === $track_id ) {
		$track_id = wp_unique_id( 'ks-carousel-track-' );
		$processor->set_attribute( 'id', $track_id );
	}

	$processor->add_class( 'ks-carousel-track' );
	$processor->set_attribute( 'tabindex', '0' );
	$processor->set_attribute( 'data-ks-carousel-track', '' );

	$updated_track = $processor->get_updated_html();

	wp_enqueue_style( 'ks-origin-carousel' );
	wp_enqueue_script( 'ks-origin-carousel' );

	$chevron_left  = '<svg aria-hidden="true" class="ks-carousel-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m12.5 5.5-4.5 4.5 4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	$chevron_right = '<svg aria-hidden="true" class="ks-carousel-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="m7.5 5.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	$style = sprintf(
		'--ks-carousel-columns-mobile: %d; --ks-carousel-columns-tablet: %d; --ks-carousel-columns-desktop: %d;',
		$mobile_columns,
		$tablet_columns,
		$desktop_columns
	);

	ob_start();
	?>
	<ks-carousel
		class="ks-carousel"
		role="region"
		aria-roledescription="<?php echo esc_attr__( 'carousel', 'ks-origin' ); ?>"
		aria-label="<?php echo esc_attr( $settings['label'] ); ?>"
		data-align-navigation-to-media="<?php echo $settings['align_navigation_to_media'] ? 'true' : 'false'; ?>"
		data-partial-slide-mobile="<?php echo $settings['partial_slide_mobile'] ? 'true' : 'false'; ?>"
		style="<?php echo esc_attr( $style ); ?>"
	>
		<div class="ks-carousel-track-wrapper">
			<?php echo $updated_track; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php if ( ! empty( $settings['show_navigation'] ) ) : ?>
				<div class="ks-carousel-controls">
					<button
						type="button"
						class="ks-carousel-control ks-carousel-control-previous"
						aria-label="<?php echo esc_attr__( 'Previous', 'ks-origin' ); ?>"
						aria-controls="<?php echo esc_attr( $track_id ); ?>"
						data-ks-carousel-previous
					>
						<?php echo $chevron_left; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<button
						type="button"
						class="ks-carousel-control ks-carousel-control-next"
						aria-label="<?php echo esc_attr__( 'Next', 'ks-origin' ); ?>"
						aria-controls="<?php echo esc_attr( $track_id ); ?>"
						data-ks-carousel-next
					>
						<?php echo $chevron_right; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $settings['show_progress'] ) ) : ?>
			<div class="ks-carousel-progress" aria-hidden="true">
				<div class="ks-carousel-progress-bar" data-ks-carousel-progress-bar></div>
			</div>
		<?php endif; ?>
	</ks-carousel>
	<?php

	return ob_get_clean();
}

/**
 * Wraps `woocommerce/product-template` in `<ks-carousel>` when KS Origin's carousel toggle is on
 * or when a merchant selects WooCommerce's built-in Carousel layout on Product Collection.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block data.
 * @param WP_Block $instance      Block instance (carries parent `displayLayout` context).
 * @return string Updated HTML.
 */
function ks_origin_render_product_template_carousel( $block_content, $block, $instance ) {
	if ( is_admin() || '' === trim( $block_content ) ) {
		return $block_content;
	}

	$attrs         = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$display       = isset( $instance->context['displayLayout'] ) && is_array( $instance->context['displayLayout'] )
		? $instance->context['displayLayout']
		: array();
	$is_wc_carousel = isset( $display['type'] ) && 'carousel' === $display['type'];

	if ( empty( $attrs['ksCarousel'] ) && ! $is_wc_carousel ) {
		return $block_content;
	}

	$desktop_columns = ! empty( $display['columns'] ) ? (int) $display['columns'] : 4;
	$mobile_columns  = ! empty( $attrs['ksCarouselMobileColumns'] ) ? (int) $attrs['ksCarouselMobileColumns'] : 2;

	return ks_origin_wrap_carousel_markup(
		$block_content,
		array(
			'label'                     => __( 'Products carousel', 'ks-origin' ),
			'mobile_columns'            => $mobile_columns,
			'tablet_columns'            => min( 2, $desktop_columns ),
			'desktop_columns'           => $desktop_columns,
			'partial_slide_mobile'      => ! isset( $attrs['ksCarouselPartialSlideMobile'] ) || (bool) $attrs['ksCarouselPartialSlideMobile'],
			'show_navigation'           => ! isset( $attrs['ksCarouselShowNavigation'] ) || (bool) $attrs['ksCarouselShowNavigation'],
			'align_navigation_to_media' => ! isset( $attrs['ksCarouselAlignNavigationToMedia'] ) || (bool) $attrs['ksCarouselAlignNavigationToMedia'],
			'show_progress'             => ! isset( $attrs['ksCarouselShowProgress'] ) || (bool) $attrs['ksCarouselShowProgress'],
		)
	);
}
add_filter( 'render_block_woocommerce/product-template', 'ks_origin_render_product_template_carousel', 10, 3 );

/**
 * Wraps `core/post-template` in `<ks-carousel>` when KS Origin's carousel toggle is on.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block data.
 * @return string Updated HTML.
 */
function ks_origin_render_post_template_carousel( $block_content, $block ) {
	if ( is_admin() || '' === trim( $block_content ) ) {
		return $block_content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( empty( $attrs['ksCarousel'] ) ) {
		return $block_content;
	}

	$desktop_columns = ! empty( $attrs['layout']['columnCount'] ) ? (int) $attrs['layout']['columnCount'] : 3;
	$mobile_columns  = ! empty( $attrs['ksCarouselMobileColumns'] ) ? (int) $attrs['ksCarouselMobileColumns'] : 1;

	return ks_origin_wrap_carousel_markup(
		$block_content,
		array(
			'label'                     => __( 'Posts carousel', 'ks-origin' ),
			'mobile_columns'            => $mobile_columns,
			'tablet_columns'            => min( 2, $desktop_columns ),
			'desktop_columns'           => $desktop_columns,
			'partial_slide_mobile'      => ! isset( $attrs['ksCarouselPartialSlideMobile'] ) || (bool) $attrs['ksCarouselPartialSlideMobile'],
			'show_navigation'           => ! isset( $attrs['ksCarouselShowNavigation'] ) || (bool) $attrs['ksCarouselShowNavigation'],
			'align_navigation_to_media' => ! isset( $attrs['ksCarouselAlignNavigationToMedia'] ) || (bool) $attrs['ksCarouselAlignNavigationToMedia'],
			'show_progress'             => ! isset( $attrs['ksCarouselShowProgress'] ) || (bool) $attrs['ksCarouselShowProgress'],
		)
	);
}
add_filter( 'render_block_core/post-template', 'ks_origin_render_post_template_carousel', 10, 2 );
