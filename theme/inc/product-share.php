<?php
/**
 * Content sharing with a native share sheet and a copy-link dialog.
 *
 * Works on WooCommerce products (forwarding the chosen variation's URL attributes) and falls back
 * to the current post or page so articles and pages reuse the same Share block and script.
 */

function ks_origin_register_product_share() {
	register_block_type(
		'ks-origin/product-share',
		array(
			'api_version'     => 3,
			'title'           => __( 'Share (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'uses_context'    => array( 'postId' ),
			'supports'        => array( 'html' => false, 'spacing' => array( 'margin' => true, 'padding' => true ) ),
			'attributes'      => array(
				'alignment'   => array( 'type' => 'string', 'enum' => array( 'left', 'center', 'right' ), 'default' => 'left' ),
				'buttonStyle' => array( 'type' => 'string', 'enum' => ks_origin_get_buy_buttons_styles(), 'default' => 'text-outline' ),
				'buttonSize'  => array( 'type' => 'string', 'enum' => array( 'sm', 'md', 'lg' ), 'default' => 'sm' ),
			),
			'render_callback' => 'ks_origin_render_product_share',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_share' );

function ks_origin_render_product_share( $attributes, $content, $block ) {
	$product = function_exists( 'ks_origin_get_product_form_product' )
		? ks_origin_get_product_form_product( $block )
		: null;

	if ( $product ) {
		$product_id  = (string) $product->get_id();
		$title       = $product->get_name();
		$permalink   = $product->get_permalink();
		$input_label = __( 'Product link', 'ks-origin' );
	} else {
		$post = get_post( $block->context['postId'] ?? get_the_ID() );
		if ( ! $post ) {
			return '';
		}

		$product_id  = '';
		$title       = wp_strip_all_tags( get_the_title( $post ) );
		$permalink   = get_permalink( $post );
		$input_label = __( 'Page link', 'ks-origin' );
	}

	if ( ! $permalink ) {
		return '';
	}

	wp_enqueue_script( 'ks-origin-product-share' );
	wp_enqueue_style( 'ks-origin-dialog-lazy' );

	$title_id     = wp_unique_id( 'ks-share-title-' );
	$wrapper_attr = array(
		'data-title'     => $title,
		'data-alignment' => $attributes['alignment'],
		'data-copied'    => __( 'Link copied.', 'ks-origin' ),
		'data-manual'    => __( 'Select and copy the link.', 'ks-origin' ),
	);
	if ( '' !== $product_id ) {
		$wrapper_attr['data-product-id'] = $product_id;
	}
	$wrapper = get_block_wrapper_attributes( $wrapper_attr );

	ob_start();
	?>
	<ks-product-share <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<button type="button" class="ks-share-trigger wp-element-button ks-button-<?php echo esc_attr( $attributes['buttonSize'] ); ?>" data-style="<?php echo esc_attr( $attributes['buttonStyle'] ); ?>">
			<?php echo ks_origin_get_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Share', 'ks-origin' ); ?>
		</button>
		<dialog class="ks-dialog ks-share-dialog" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
			<div class="ks-dialog-header">
				<h2 class="ks-dialog-title" id="<?php echo esc_attr( $title_id ); ?>">
					<?php esc_html_e( 'Share', 'ks-origin' ); ?>
				</h2>
				<button type="button" class="ks-dialog-close" data-ks-dialog-close aria-label="<?php esc_attr_e( 'Close', 'ks-origin' ); ?>">&times;</button>
			</div>
			<div class="ks-dialog-body">
				<input type="url" readonly aria-label="<?php echo esc_attr( $input_label ); ?>" value="<?php echo esc_url( $permalink ); ?>">
			</div>
			<div class="ks-dialog-footer">
				<button type="button" class="wp-element-button" data-share-copy><?php esc_html_e( 'Copy link', 'ks-origin' ); ?></button>
				<span role="status"></span>
			</div>
		</dialog>
	</ks-product-share>
	<?php
	return ob_get_clean();
}
