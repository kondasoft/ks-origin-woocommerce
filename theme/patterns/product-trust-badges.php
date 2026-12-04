<?php
/**
 * Title: Product trust badges
 * Slug: ks-origin/product-trust-badges
 * Categories: ks-origin
 * Description: Highlight shipping, secure checkout, and returns with short labels and customizable icons.
 */

$ks_origin_badges = array(
	'truck'   => __( 'Fast shipping', 'ks-origin' ),
	'lock'    => __( 'Secure checkout', 'ks-origin' ),
	'refresh' => __( 'Easy returns', 'ks-origin' ),
);
?>
<!-- wp:ks-origin/trust-badges -->
<?php foreach ( $ks_origin_badges as $ks_origin_icon => $ks_origin_text ) : ?>
	<!-- wp:ks-origin/trust-badge {
		"icon": <?php echo wp_json_encode( $ks_origin_icon ); ?>,
		"text": <?php echo wp_json_encode( esc_html( $ks_origin_text ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>
	} /-->
<?php endforeach; ?>
<!-- /wp:ks-origin/trust-badges -->
