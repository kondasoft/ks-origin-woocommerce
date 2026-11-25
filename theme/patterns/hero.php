<?php
/**
 * Title: Storefront Hero
 * Slug: ks-origin/hero
 * Categories: ks-origin, featured, banner
 * Description: A full-width storefront hero with heading, short intro, and primary shop button.
 */

$ks_origin_shop_url = function_exists( 'wc_get_page_permalink' )
	? wc_get_page_permalink( 'shop' )
	: home_url( '/' );
?>
<!-- wp:group {
	"align": "wide",
	"backgroundColor": "surface",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|60",
				"right": "var:preset|spacing|40",
				"bottom": "var:preset|spacing|60",
				"left": "var:preset|spacing|40"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignwide has-surface-background-color has-background"
	style="
		padding-top:var(--wp--preset--spacing--60);
		padding-right:var(--wp--preset--spacing--40);
		padding-bottom:var(--wp--preset--spacing--60);
		padding-left:var(--wp--preset--spacing--40)
	">
	<!-- wp:heading {
		"textAlign": "center",
		"level": 1
	} -->
	<h1 class="wp-block-heading has-text-align-center">
		<?php esc_html_e( 'Essentials built for everyday use', 'ks-origin' ); ?>
	</h1>
	<!-- /wp:heading -->

	<!-- wp:paragraph {
		"align": "center"
	} -->
	<p class="has-text-align-center">
		<?php esc_html_e( 'Introduce your brand, highlight a seasonal collection, or guide shoppers straight to your catalog.', 'ks-origin' ); ?>
	</p>
	<!-- /wp:paragraph -->

	<!-- wp:buttons {
		"layout": {
			"type": "flex",
			"justifyContent": "center"
		}
	} -->
	<div class="wp-block-buttons">
		<!-- wp:button -->
		<div class="wp-block-button">
			<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $ks_origin_shop_url ); ?>">
				<?php esc_html_e( 'Shop now', 'ks-origin' ); ?>
			</a>
		</div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
