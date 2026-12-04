<?php
/**
 * Reusable `<ks-carousel>` wrapper and block extensions for `woocommerce/product-template`,
 * `core/post-template`, and `core/term-template`.
 *
 * Keeps WooCommerce's Product Collection and WordPress's Query Loop in charge of querying and
 * editable card inner blocks while replacing the storefront carousel presentation with KS Origin's
 * lightweight `<ks-carousel>` custom element (ported from Shopify KS Origin's `<theme-carousel>`).
 *
 * The carousel switch sits beside each platform's own layout setting:
 * - Products: WooCommerce's Layout → Carousel on `woocommerce/product-collection`
 *   (`displayLayout.type: "carousel"`) is the switch. The carousel options are attributes of the
 *   Product Collection block too, passed to `woocommerce/product-template` through block context.
 * - Posts and categories: core's Query Loop and Terms Query have no carousel layout and keep their
 *   List/Grid setting on `core/post-template` and `core/term-template`, so the `ksCarousel` toggle
 *   and the options live on those template blocks.
 */

/**
 * Carousel option attributes shared by Product Collection and Post Template, with their block
 * context names (used by Product Collection to pass them to Product Template).
 *
 * @return array<string, array{context: string, schema: array}>
 */
function ks_origin_get_carousel_option_attributes() {
	return array(
		// 0 means use the block's default mobile columns (2 for products, 1 for posts).
		'ksCarouselMobileColumns'          => array(
			'context' => 'ks-origin/carouselMobileColumns',
			'schema'  => array(
				'type'    => 'integer',
				'default' => 0,
			),
		),
		'ksCarouselPartialSlideMobile'     => array(
			'context' => 'ks-origin/carouselPartialSlideMobile',
			'schema'  => array(
				'type'    => 'boolean',
				'default' => true,
			),
		),
		'ksCarouselShowNavigation'         => array(
			'context' => 'ks-origin/carouselShowNavigation',
			'schema'  => array(
				'type'    => 'boolean',
				'default' => true,
			),
		),
		'ksCarouselAlignNavigationToMedia' => array(
			'context' => 'ks-origin/carouselAlignNavigationToMedia',
			'schema'  => array(
				'type'    => 'boolean',
				'default' => true,
			),
		),
		'ksCarouselShowProgress'           => array(
			'context' => 'ks-origin/carouselShowProgress',
			'schema'  => array(
				'type'    => 'boolean',
				'default' => true,
			),
		),
	);
}

/**
 * Registers KS Origin's carousel attributes and context so they survive block serialization and
 * REST rendering in the Site Editor:
 * - `woocommerce/product-collection`: the option attributes, provided as block context.
 * - `woocommerce/product-template`: uses that context.
 * - `core/post-template` and `core/term-template`: the `ksCarousel` toggle and the option
 *   attributes.
 *
 * @param array  $args       Block type registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified arguments.
 */
function ks_origin_register_carousel_block_attributes( $args, $block_type ) {
	$options = ks_origin_get_carousel_option_attributes();

	if ( 'woocommerce/product-template' === $block_type ) {
		$uses_context         = isset( $args['uses_context'] ) && is_array( $args['uses_context'] ) ? $args['uses_context'] : array();
		$args['uses_context'] = array_values( array_unique( array_merge( $uses_context, wp_list_pluck( $options, 'context' ) ) ) );

		return $args;
	}

	if ( ! in_array( $block_type, array( 'woocommerce/product-collection', 'core/post-template', 'core/term-template' ), true ) ) {
		return $args;
	}

	if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
		$args['attributes'] = array();
	}

	if ( 'woocommerce/product-collection' !== $block_type ) {
		$args['attributes']['ksCarousel'] = array(
			'type'    => 'boolean',
			'default' => false,
		);
	}

	foreach ( $options as $attribute => $option ) {
		$args['attributes'][ $attribute ] = $option['schema'];
	}

	if ( 'woocommerce/product-collection' === $block_type ) {
		$provides_context = isset( $args['provides_context'] ) && is_array( $args['provides_context'] ) ? $args['provides_context'] : array();

		foreach ( $options as $attribute => $option ) {
			$provides_context[ $option['context'] ] = $attribute;
		}

		$args['provides_context'] = $provides_context;
	}

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_carousel_block_attributes', 10, 2 );

/**
 * Reads the carousel options from block attributes (Post Template) or block context (Product
 * Template), falling back to each option's default when it isn't set.
 *
 * @param array $values                 Attribute values keyed by attribute name, or context values
 *                                      keyed by context name.
 * @param bool  $from_context           Whether `$values` holds block context.
 * @param int   $default_mobile_columns Mobile columns when the merchant hasn't set them.
 * @return array Settings for `ks_origin_wrap_carousel_markup()`, without columns and label.
 */
function ks_origin_get_carousel_settings( $values, $from_context, $default_mobile_columns ) {
	$read = array();

	foreach ( ks_origin_get_carousel_option_attributes() as $attribute => $option ) {
		$key                = $from_context ? $option['context'] : $attribute;
		$read[ $attribute ] = array_key_exists( $key, $values ) ? $values[ $key ] : $option['schema']['default'];
	}

	return array(
		'mobile_columns'            => (int) $read['ksCarouselMobileColumns'] > 0 ? (int) $read['ksCarouselMobileColumns'] : $default_mobile_columns,
		'partial_slide_mobile'      => (bool) $read['ksCarouselPartialSlideMobile'],
		'show_navigation'           => (bool) $read['ksCarouselShowNavigation'],
		'align_navigation_to_media' => (bool) $read['ksCarouselAlignNavigationToMedia'],
		'show_progress'             => (bool) $read['ksCarouselShowProgress'],
	);
}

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
			<?php
			// Previous/Next come before the cards in the Tab order (WAI-ARIA carousel pattern), so
			// keyboard users can page through without tabbing past every card. carousel.js keeps
			// only fully visible cards tabbable. The controls are positioned over the track in CSS.
			?>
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

			<?php echo $updated_track; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
 * Whether a block sits in a Product Collection whose Layout is set to Carousel.
 *
 * @param WP_Block $instance Block instance using the `displayLayout` context.
 * @return bool
 */
function ks_origin_is_product_collection_carousel( $instance ) {
	$display = $instance instanceof WP_Block && isset( $instance->context['displayLayout'] ) && is_array( $instance->context['displayLayout'] )
		? $instance->context['displayLayout']
		: array();

	return isset( $display['type'] ) && 'carousel' === $display['type'];
}

/**
 * Wraps `woocommerce/product-template` in `<ks-carousel>` when the parent Product Collection's
 * Layout is set to Carousel. The options come from Product Collection through block context.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block data.
 * @param WP_Block $instance      Block instance (carries Product Collection's context).
 * @return string Updated HTML.
 */
function ks_origin_render_product_template_carousel( $block_content, $block, $instance ) {
	if ( is_admin() || '' === trim( $block_content ) || ! ks_origin_is_product_collection_carousel( $instance ) ) {
		return $block_content;
	}

	$desktop_columns = ! empty( $instance->context['displayLayout']['columns'] ) ? (int) $instance->context['displayLayout']['columns'] : 4;

	return ks_origin_wrap_carousel_markup(
		$block_content,
		array_merge(
			ks_origin_get_carousel_settings( $instance->context, true, 2 ),
			array(
				'label'           => __( 'Products carousel', 'ks-origin' ),
				'tablet_columns'  => min( 2, $desktop_columns ),
				'desktop_columns' => $desktop_columns,
			)
		)
	);
}
add_filter( 'render_block_woocommerce/product-template', 'ks_origin_render_product_template_carousel', 10, 3 );

/**
 * Drops WooCommerce's Next/Previous Buttons block from Product Collection. WooCommerce inserts it
 * when a merchant picks the Carousel layout, but its actions run in the `woocommerce/product-collection`
 * script module, which the theme removes (see `ks_origin_removed_scripts`): `<ks-carousel>` renders
 * its own arrows instead. The Product Gallery's use of the block is left alone.
 *
 * @param string   $block_content Rendered block HTML.
 * @param array    $block         Parsed block data.
 * @param WP_Block $instance      Block instance (carries the `iapi/provider` context).
 * @return string Updated HTML.
 */
function ks_origin_remove_product_collection_next_previous_buttons( $block_content, $block, $instance ) {
	if ( is_admin() ) {
		return $block_content;
	}

	$provider = $instance instanceof WP_Block && isset( $instance->context['iapi/provider'] ) ? $instance->context['iapi/provider'] : '';

	return 'woocommerce/product-collection' === $provider ? '' : $block_content;
}
add_filter( 'render_block_woocommerce/product-gallery-large-image-next-previous', 'ks_origin_remove_product_collection_next_previous_buttons', 10, 3 );

/**
 * Wraps `core/post-template` or `core/term-template` in `<ks-carousel>` when KS Origin's carousel
 * toggle is on.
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
	$is_terms        = isset( $block['blockName'] ) && 'core/term-template' === $block['blockName'];

	return ks_origin_wrap_carousel_markup(
		$block_content,
		array_merge(
			// Category cards are small, so two show on phones, like Shopify KS Origin's collection list.
			ks_origin_get_carousel_settings( $attrs, false, $is_terms ? 2 : 1 ),
			array(
				'label'           => $is_terms ? __( 'Categories carousel', 'ks-origin' ) : __( 'Posts carousel', 'ks-origin' ),
				'tablet_columns'  => min( 2, $desktop_columns ),
				'desktop_columns' => $desktop_columns,
			)
		)
	);
}
add_filter( 'render_block_core/post-template', 'ks_origin_render_post_template_carousel', 10, 2 );
add_filter( 'render_block_core/term-template', 'ks_origin_render_post_template_carousel', 10, 2 );
