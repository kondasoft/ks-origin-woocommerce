<?php
/**
 * Title: Checkout Footer Legal Links
 * Slug: ks-origin/checkout-footer-links
 * Categories: ks-origin, footer
 * Inserter: false
 * Description: Renders published store legal and policy links for the Checkout footer.
 */

$ks_origin_legal_links = array();
$ks_origin_seen_urls   = array();

$ks_origin_add_legal_link = static function ( $label, $url ) use ( &$ks_origin_legal_links, &$ks_origin_seen_urls ) {
	$url = (string) $url;
	if ( '' === $url || isset( $ks_origin_seen_urls[ $url ] ) ) {
		return;
	}

	$ks_origin_seen_urls[ $url ] = true;
	$ks_origin_legal_links[]     = array(
		'label' => $label,
		'url'   => $url,
	);
};

// Privacy Policy (WordPress Settings > Privacy).
$ks_origin_privacy_url = get_privacy_policy_url();
if ( $ks_origin_privacy_url ) {
	$ks_origin_privacy_id    = (int) get_option( 'wp_page_for_privacy_policy' );
	$ks_origin_privacy_title = $ks_origin_privacy_id ? get_the_title( $ks_origin_privacy_id ) : __( 'Privacy Policy', 'ks-origin' );
	$ks_origin_add_legal_link( $ks_origin_privacy_title, $ks_origin_privacy_url );
}

// Terms and Conditions (WooCommerce Settings > Advanced > Page setup).
if ( function_exists( 'wc_terms_and_conditions_page_id' ) ) {
	$ks_origin_terms_id = (int) wc_terms_and_conditions_page_id();
	if ( $ks_origin_terms_id && 'publish' === get_post_status( $ks_origin_terms_id ) ) {
		$ks_origin_add_legal_link( get_the_title( $ks_origin_terms_id ), get_permalink( $ks_origin_terms_id ) );
	}
}

// Refund and Returns Policy (WooCommerce's default `refund_returns` or `refund-policy` slug).
foreach ( array( 'refund_returns', 'refund-policy' ) as $ks_origin_refund_slug ) {
	$ks_origin_refund_page = get_page_by_path( $ks_origin_refund_slug, OBJECT, array( 'page' ) );
	if ( $ks_origin_refund_page && 'publish' === $ks_origin_refund_page->post_status ) {
		$ks_origin_add_legal_link( get_the_title( $ks_origin_refund_page ), get_permalink( $ks_origin_refund_page ) );
		break;
	}
}

// Shipping Policy (`shipping-policy` slug, matching inc/product-price.php).
if ( function_exists( 'ks_origin_get_shipping_policy_url' ) ) {
	$ks_origin_shipping_url = ks_origin_get_shipping_policy_url();
	if ( '' !== $ks_origin_shipping_url ) {
		$ks_origin_shipping_page  = get_page_by_path( 'shipping-policy', OBJECT, array( 'page' ) );
		$ks_origin_shipping_title = $ks_origin_shipping_page ? get_the_title( $ks_origin_shipping_page ) : __( 'Shipping Policy', 'ks-origin' );
		$ks_origin_add_legal_link( $ks_origin_shipping_title, $ks_origin_shipping_url );
	}
}

if ( empty( $ks_origin_legal_links ) ) {
	return;
}
?>
<!-- wp:group {
	"className": "ks-footer-policy-links",
	"style": {
		"spacing": {
			"blockGap": {
				"top": "var:preset|spacing|10",
				"left": "var:preset|spacing|20"
			}
		},
		"elements": {
			"link": {
				"color": {
					"text": "var:preset|color|foreground"
				}
			}
		}
	},
	"layout": {
		"type": "flex",
		"flexWrap": "wrap"
	}
} -->
<div class="wp-block-group ks-footer-policy-links has-link-color">
	<?php foreach ( $ks_origin_legal_links as $ks_origin_link ) : ?>
		<!-- wp:paragraph {
			"fontSize": "small"
		} -->
		<p class="has-small-font-size">
			<a href="<?php echo esc_url( $ks_origin_link['url'] ); ?>">
				<?php echo esc_html( $ks_origin_link['label'] ); ?>
			</a>
		</p>
		<!-- /wp:paragraph -->
	<?php endforeach; ?>
</div>
<!-- /wp:group -->
