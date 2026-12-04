<?php
/**
 * KS Origin theme bootstrap.
 *
 * Loads modular theme integrations from `inc/` via `get_theme_file_path()` so child themes can
 * override individual modules when needed.
 */

$ks_origin_includes = array(
	'inc/styles.php',
	'inc/scripts.php',
	'inc/patterns.php',
	'inc/icons.php',
	'inc/blog.php',
	'inc/cover.php',
	'inc/carousel.php',
	'inc/collapse.php',
	'inc/header-blocks.php',
	'inc/megamenu.php',
	'inc/mobile-menu.php',
	'inc/woocommerce.php',
	'inc/product-card.php',
	'inc/product-swatches.php',
	'inc/quick-view.php',
	'inc/collection-header.php',
	'inc/collection-list.php',
	'inc/product-filters.php',
	'inc/product-gallery.php',
	'inc/variant-picker.php',
	'inc/product-inventory.php',
	'inc/buy-buttons.php',
	'inc/product-price.php',
	'inc/product-sku.php',
	'inc/product-share.php',
	'inc/product-reviews.php',
	'inc/trust-badges.php',
	'inc/payment-icons.php',
	'inc/cart.php',
	'inc/search.php',
);

foreach ( $ks_origin_includes as $ks_origin_file ) {
	require_once get_theme_file_path( $ks_origin_file );
}
