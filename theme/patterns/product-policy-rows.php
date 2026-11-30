<?php
/**
 * Title: Product policy rows
 * Slug: ks-origin/product-policy-rows
 * Inserter: no
 */

// WooCommerce has no assigned shipping policy page. Use the conventional slug when published.
$ks_origin_shipping_page = get_page_by_path( 'shipping-policy', OBJECT, array( 'page' ) );
$ks_origin_refund_id     = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'refund_returns' ) : 0;

$ks_origin_rows = array(
	array(
		'heading' => __( 'Shipping information', 'ks-origin' ),
		'icon'    => 'truck',
		'text'    => __( '<strong>Fast, reliable delivery.</strong> Orders are processed promptly, and available shipping methods, costs, and estimated delivery times are shown at checkout.', 'ks-origin' ),
		'url'     => $ks_origin_shipping_page && 'publish' === $ks_origin_shipping_page->post_status ? get_permalink( $ks_origin_shipping_page ) : '',
		/* translators: %s: policy page URL. */
		'link'    => __( 'For more details, view our <a href="%s">shipping policy</a>.', 'ks-origin' ),
	),
	array(
		'heading' => __( 'Returns and refunds', 'ks-origin' ),
		'icon'    => 'refresh',
		'text'    => __( '<strong>Changed your mind?</strong> Eligible items can be returned within the stated return period, provided they are unused and in their original condition.', 'ks-origin' ),
		'url'     => $ks_origin_refund_id > 0 && 'publish' === get_post_status( $ks_origin_refund_id ) ? get_permalink( $ks_origin_refund_id ) : '',
		/* translators: %s: policy page URL. */
		'link'    => __( 'Review our <a href="%s">refund policy</a> for full instructions and exclusions.', 'ks-origin' ),
	),
	array(
		'heading' => __( 'Payment information', 'ks-origin' ),
		'icon'    => 'credit-card',
		'text'    => __( '<strong>Safe and secure checkout.</strong> Payments are encrypted and processed securely using the payment methods available for your location at checkout.', 'ks-origin' ),
		'url'     => get_privacy_policy_url(),
		/* translators: %s: policy page URL. */
		'link'    => __( 'Learn how we protect your information in our <a href="%s">privacy policy</a>.', 'ks-origin' ),
	),
);

foreach ( $ks_origin_rows as $ks_origin_row ) :
	?>
<!-- wp:ks-origin/collapse {
	"heading": <?php echo wp_json_encode( $ks_origin_row['heading'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>,
	"icon": <?php echo wp_json_encode( $ks_origin_row['icon'] ); ?>
} -->
	<!-- wp:paragraph -->
	<p>
		<?php echo wp_kses_post( $ks_origin_row['text'] ); ?>
	</p>
	<!-- /wp:paragraph -->
	<?php if ( $ks_origin_row['url'] ) : ?>
	<!-- wp:paragraph -->
	<p>
		<?php echo wp_kses_post( sprintf( $ks_origin_row['link'], esc_url( $ks_origin_row['url'] ) ) ); ?>
	</p>
	<!-- /wp:paragraph -->
	<?php endif; ?>
<!-- /wp:ks-origin/collapse -->
	<?php
endforeach;
