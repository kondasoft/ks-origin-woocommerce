<?php
/**
 * Result Count
 *
 * Overrides WooCommerce's `loop/result-count.php` to show a concise product count
 * ("1 product", "24 products") matching Shopify KS Origin, so the count fits beside
 * the Filters and Sort controls on a single mobile row.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package KS_Origin
 * @version 10.8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$total = isset( $total ) ? (int) $total : 0;
?>
<p class="woocommerce-result-count" role="status" aria-relevant="all" <?php echo ( empty( $orderedby ) || 1 === $total ) ? '' : 'data-is-sorted-by="true"'; ?>>
	<?php
	/* translators: %s: total number of products. */
	echo esc_html( sprintf( _n( '%s product', '%s products', $total, 'ks-origin' ), number_format_i18n( $total ) ) );

	if ( ! empty( $orderedby ) && 1 !== $total ) {
		echo ' <span class="screen-reader-text">' . esc_html( $orderedby ) . '</span>';
	}
	?>
</p>
