<?php
/**
 * Product sharing with a native share sheet and a copy-link dialog.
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
	$product = ks_origin_get_product_form_product( $block );
	if ( ! $product ) {
		return '';
	}

	wp_enqueue_script( 'ks-origin-product-share' );
	wp_enqueue_style( 'ks-origin-dialog-lazy' );
	$title_id = wp_unique_id( 'ks-share-title-' );
	$wrapper  = get_block_wrapper_attributes( array(
		'data-product-id' => (string) $product->get_id(),
		'data-title'      => $product->get_name(),
		'data-alignment'  => $attributes['alignment'],
		'data-copied'     => __( 'Link copied.', 'ks-origin' ),
		'data-manual'     => __( 'Select and copy the link.', 'ks-origin' ),
	) );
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
				<input type="url" readonly aria-label="<?php esc_attr_e( 'Product link', 'ks-origin' ); ?>" value="<?php echo esc_url( $product->get_permalink() ); ?>">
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
