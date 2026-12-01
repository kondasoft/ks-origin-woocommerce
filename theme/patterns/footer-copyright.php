<?php
/**
 * Title: Footer Copyright
 * Slug: ks-origin/footer-copyright
 * Categories: ks-origin, footer
 * Inserter: false
 * Description: Displays the copyright line with the current year and store name.
 */
?>
<!-- wp:paragraph {
	"fontSize": "small"
} -->
<p class="has-small-font-size">
	<?php
	printf(
		/* translators: 1: current year, 2: site name. */
		esc_html__( '© %1$s %2$s. All rights reserved.', 'ks-origin' ),
		esc_html( wp_date( 'Y' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
	?>
</p>
<!-- /wp:paragraph -->
