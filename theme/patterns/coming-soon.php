<?php
/**
 * Title: Coming soon
 * Slug: ks-origin/coming-soon
 * Inserter: no
 *
 * WooCommerce renders the `coming-soon` template for both of its Site visibility modes. When only
 * the store pages are hidden, the rest of the site is live, so keep the header and footer for
 * navigation. When the entire site is hidden, every link would lead back here, so show only the
 * store name, the message, and a log-in link for the store owner.
 * Description: Tell visitors that the store or site is opening soon.
 */

$ks_origin_store_pages_only = 'yes' === get_option( 'woocommerce_store_pages_only', 'no' );
?>
<?php if ( $ks_origin_store_pages_only ) : ?>
<!-- wp:template-part {
	"slug": "header",
	"tagName": "header"
} /-->
<?php endif; ?>

<!-- wp:group {
	"tagName": "main",
	"className": "ks-coming-soon",
	"layout": { "type": "constrained" }
} -->
<main class="wp-block-group ks-coming-soon">
	<?php if ( ! $ks_origin_store_pages_only ) : ?>
	<!-- wp:site-title {
		"level": 0,
		"textAlign": "center",
		"isLink": false
	} /-->
	<?php endif; ?>

	<!-- wp:heading {
		"textAlign": "center",
		"level": 1
	} -->
	<h1 class="wp-block-heading has-text-align-center"><?php echo $ks_origin_store_pages_only ? esc_html__( 'Our store is opening soon', 'ks-origin' ) : esc_html__( 'Opening soon', 'ks-origin' ); ?></h1>
	<!-- /wp:heading -->

	<!-- wp:paragraph {
		"align": "center"
	} -->
	<p class="has-text-align-center"><?php esc_html_e( "We're getting everything ready. Check back soon.", 'ks-origin' ); ?></p>
	<!-- /wp:paragraph -->

	<?php if ( ! $ks_origin_store_pages_only ) : ?>
	<!-- wp:group {
		"layout": {
			"type": "flex",
			"justifyContent": "center"
		}
	} -->
	<div class="wp-block-group">
		<!-- wp:loginout {
			"fontSize": "small"
		} /-->
	</div>
	<!-- /wp:group -->
	<?php endif; ?>
</main>
<!-- /wp:group -->

<?php if ( $ks_origin_store_pages_only ) : ?>
<!-- wp:template-part {
	"slug": "footer",
	"tagName": "footer"
} /-->
<?php endif; ?>
