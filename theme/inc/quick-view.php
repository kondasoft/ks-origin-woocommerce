<?php
/**
 * Quick View modal (`<ks-quick-view>`) for variable product cards, adapted from Shopify KS Origin's
 * `quick-add` modal.
 *
 * - Clicking "Select options" on a variable product card fetches rendered product markup from
 *   `GET /wp-json/ks-origin/v1/quick-view/{id}` (passing any `attribute_*` query parameters from
 *   card swatch selection so the modal opens preselected on that color).
 * - Reuses the theme's existing custom-element blocks (`ks-origin/product-gallery`,
 *   `woocommerce/product-price`, `ks-origin/variant-picker`, `ks-origin/product-inventory`,
 *   `ks-origin/buy-buttons`), which initialize automatically on DOM insertion.
 * - Loads PDP stylesheets and scripts on demand on first click, adding zero KB to initial paint.
 */

/**
 * Registers the public Quick View REST endpoint.
 */
function ks_origin_register_quick_view_rest_route() {
	register_rest_route(
		'ks-origin/v1',
		'/quick-view/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ks_origin_rest_quick_view',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'type'              => 'integer',
					'required'          => true,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ks_origin_register_quick_view_rest_route' );

/**
 * Renders a single block string in the given product's post context.
 *
 * @param string $markup     Serialized block markup.
 * @param int    $product_id Product post ID.
 * @return string Rendered HTML.
 */
function ks_origin_render_quick_view_blocks( $markup, $product_id ) {
	$parsed  = parse_blocks( $markup );
	$context = array(
		'postId'   => $product_id,
		'postType' => 'product',
	);
	$output  = '';

	foreach ( $parsed as $block ) {
		if ( empty( $block['blockName'] ) ) {
			continue;
		}
		$instance = new WP_Block( $block, $context );
		$output  .= $instance->render();
	}

	return $output;
}

/**
 * Handles `GET /wp-json/ks-origin/v1/quick-view/{id}`.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error Quick View HTML payload.
 */
function ks_origin_rest_quick_view( $request ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return new WP_Error( 'ks_origin_no_wc', __( 'WooCommerce is not active.', 'ks-origin' ), array( 'status' => 404 ) );
	}

	$product_id = absint( $request->get_param( 'id' ) );
	$product    = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
		return new WP_Error( 'ks_origin_not_found', __( 'Product not found.', 'ks-origin' ), array( 'status' => 404 ) );
	}

	global $post;
	$previous_post = $post;
	$post          = get_post( $product_id );
	if ( $post ) {
		setup_postdata( $post );
	}

	$gallery_html = ks_origin_render_quick_view_blocks(
		'<!-- wp:ks-origin/product-gallery { "mediaRatio": "square", "showThumbnails": false, "fullScreen": false } /-->',
		$product_id
	);

	$price_html = ks_origin_render_quick_view_blocks(
		'<!-- wp:woocommerce/product-price { "fontSize": "large" } /-->',
		$product_id
	);

	$picker_html = ks_origin_render_quick_view_blocks(
		'<!-- wp:ks-origin/variant-picker /-->',
		$product_id
	);

	$inventory_html = ks_origin_render_quick_view_blocks(
		'<!-- wp:ks-origin/product-inventory /-->',
		$product_id
	);

	$buy_html = ks_origin_render_quick_view_blocks(
		'<!-- wp:ks-origin/buy-buttons { "showQuantity": true } /-->',
		$product_id
	);

	$rating_html = '';
	$review_count = (int) $product->get_review_count();
	if ( wc_review_ratings_enabled() && $review_count > 0 ) {
		$average = (float) $product->get_average_rating();
		$rating_html = sprintf(
			'<div class="ks-quick-view-rating"><span class="ks-quick-view-stars" aria-hidden="true"><span style="width:%1$s%%"></span></span><span class="ks-quick-view-rating-count"><span aria-hidden="true">(%2$s)</span><span class="screen-reader-text">%3$s</span></span></div>',
			esc_attr( (string) round( $average / 5 * 100, 1 ) ),
			esc_html( number_format_i18n( $review_count ) ),
			/* translators: 1: average rating, 2: review count. */
			esc_html( sprintf( _n( 'Rated %1$s out of 5 based on %2$s review', 'Rated %1$s out of 5 based on %2$s reviews', $review_count, 'ks-origin' ), number_format_i18n( $average, 1 ), number_format_i18n( $review_count ) ) )
		);
	}

	ob_start();
	?>
	<div class="ks-quick-view-product" data-ks-quick-view-product data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
		<div class="ks-quick-view-media">
			<?php echo $gallery_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered core/theme block. ?>
		</div>

		<div class="ks-quick-view-details">
			<h3 class="ks-quick-view-title">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php echo esc_html( $product->get_name() ); ?>
				</a>
			</h3>

			<?php echo $rating_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<div class="ks-quick-view-price">
				<?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php if ( '' !== trim( $picker_html ) ) : ?>
				<div class="ks-quick-view-picker">
					<?php echo $picker_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== trim( $inventory_html ) ) : ?>
				<div class="ks-quick-view-inventory">
					<?php echo $inventory_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>

			<div class="ks-quick-view-buy">
				<?php echo $buy_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<p class="ks-quick-view-more">
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php esc_html_e( 'View full details', 'ks-origin' ); ?>
				</a>
			</p>
		</div>
	</div>
	<?php
	$html = ob_get_clean();

	$post = $previous_post;
	if ( $post ) {
		setup_postdata( $post );
	} else {
		wp_reset_postdata();
	}

	return rest_ensure_response(
		array(
			'id'    => $product_id,
			'title' => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
			'html'  => $html,
		)
	);
}

/**
 * Whether the Quick View modal shell and script should load on the current page.
 *
 * @return bool
 */
function ks_origin_should_render_quick_view() {
	if ( is_admin() || ! function_exists( 'WC' ) ) {
		return false;
	}

	return did_action( 'ks_origin_render_product_cards' ) > 0;
}

/**
 * Builds the versioned URL for a theme asset file.
 *
 * @param string $relative_path Path relative to `theme/`.
 * @return string Versioned asset URL.
 */
function ks_origin_versioned_asset_url( $relative_path ) {
	$path = get_theme_file_path( $relative_path );
	$uri  = get_theme_file_uri( $relative_path );

	return file_exists( $path ) ? add_query_arg( 'ver', filemtime( $path ), $uri ) : $uri;
}

/**
 * Enqueues the deferred Quick View modal CSS and script on pages that render product cards.
 */
function ks_origin_enqueue_quick_view_assets() {
	if ( ! ks_origin_should_render_quick_view() ) {
		return;
	}

	wp_enqueue_style( 'ks-origin-quick-view-lazy' );
	ks_origin_enqueue_cart_script();
	wp_enqueue_script( 'ks-origin-quick-view' );

	$config = array(
		'endpoint' => esc_url_raw( rest_url( 'ks-origin/v1/quick-view/' ) ),
		// PDP block CSS and custom-element scripts loaded on demand on the first Quick View click.
		'styles'   => array(
			array(
				'id'  => 'ks-origin-block-ks-origin-product-gallery',
				'url' => ks_origin_versioned_asset_url( 'assets/css/blocks/ks-origin/product-gallery.css' ),
			),
			array(
				'id'  => 'ks-origin-block-ks-origin-variant-picker',
				'url' => ks_origin_versioned_asset_url( 'assets/css/blocks/ks-origin/variant-picker.css' ),
			),
			array(
				'id'  => 'ks-origin-block-ks-origin-product-inventory',
				'url' => ks_origin_versioned_asset_url( 'assets/css/blocks/ks-origin/product-inventory.css' ),
			),
			array(
				'id'  => 'ks-origin-block-ks-origin-buy-buttons',
				'url' => ks_origin_versioned_asset_url( 'assets/css/blocks/ks-origin/buy-buttons.css' ),
			),
			array(
				'id'  => 'ks-origin-block-woocommerce-product-price',
				'url' => ks_origin_versioned_asset_url( 'assets/css/blocks/woocommerce/product-price.css' ),
			),
		),
		'scripts'  => array(
			array(
				'element' => 'ks-quantity-input',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/quantity-input.js' ),
			),
			array(
				'element' => 'ks-product-gallery',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/product-gallery.js' ),
			),
			array(
				'element' => 'ks-sale-badge',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/product-price.js' ),
			),
			array(
				'element' => 'ks-product-inventory',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/product-inventory.js' ),
			),
			array(
				'element' => 'ks-variant-picker',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/variant-picker.js' ),
			),
			array(
				'element' => 'ks-buy-buttons',
				'url'     => ks_origin_versioned_asset_url( 'assets/js/buy-buttons.js' ),
			),
		),
		'i18n'     => array(
			'title'       => __( 'Choose options', 'ks-origin' ),
			'loading'     => __( 'Loading options…', 'ks-origin' ),
			'unavailable' => __( 'Unable to load product options right now.', 'ks-origin' ),
		),
	);

	wp_add_inline_script(
		'ks-origin-quick-view',
		'window.ksOriginQuickViewConfig = ' . wp_json_encode( $config ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_quick_view_assets' );

/**
 * Outputs the `<ks-quick-view>` `<dialog>` shell in `wp_footer`.
 */
function ks_origin_render_quick_view_dialog() {
	if ( ! ks_origin_should_render_quick_view() ) {
		return;
	}

	$close_svg = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	?>
	<ks-quick-view class="ks-quick-view-host">
		<dialog
			id="ks-quick-view-dialog"
			class="ks-dialog ks-modal ks-quick-view-dialog"
			aria-labelledby="ks-quick-view-title"
		>
			<div class="ks-dialog-header">
				<h2 id="ks-quick-view-title" class="ks-dialog-title">
					<?php esc_html_e( 'Choose options', 'ks-origin' ); ?>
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

			<div class="ks-dialog-body ks-quick-view-body">
				<div class="ks-quick-view-content" data-ks-quick-view-content></div>
			</div>
		</dialog>
	</ks-quick-view>
	<?php
}
add_action( 'wp_footer', 'ks_origin_render_quick_view_dialog' );
