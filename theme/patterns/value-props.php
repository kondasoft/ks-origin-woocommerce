<?php
/**
 * Title: Storefront Benefits
 * Slug: ks-origin/value-props
 * Categories: ks-origin, featured, columns
 * Description: A 3-column storefront trust strip highlighting shipping, returns, and secure checkout.
 */
?>
<!-- wp:group {
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|40",
				"bottom": "var:preset|spacing|40"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull"
	style="
		padding-top: var(--wp--preset--spacing--40);
		padding-bottom: var(--wp--preset--spacing--40);
	">
	<!-- wp:group {
		"align": "wide",
		"style": {
			"spacing": {
				"blockGap": "var:preset|spacing|30"
			}
		},
		"layout": {
			"type": "grid",
			"columnCount": 3,
			"minimumColumnWidth": "15rem"
		}
	} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {
			"backgroundColor": "surface",
			"style": {
				"spacing": {
					"padding": {
						"top": "var:preset|spacing|30",
						"right": "var:preset|spacing|30",
						"bottom": "var:preset|spacing|30",
						"left": "var:preset|spacing|30"
					}
				}
			},
			"layout": { "type": "default" }
		} -->
		<div
			class="wp-block-group has-surface-background-color has-background"
			style="
				padding-top: var(--wp--preset--spacing--30);
				padding-right: var(--wp--preset--spacing--30);
				padding-bottom: var(--wp--preset--spacing--30);
				padding-left: var(--wp--preset--spacing--30);
			">
			<!-- wp:heading {
				"level": 3,
				"fontSize": "large"
			} -->
			<h3 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Fast shipping', 'ks-origin' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {
				"fontSize": "small"
			} -->
			<p class="has-small-font-size"><?php esc_html_e( 'Orders ship quickly with tracking so you always know when your package arrives.', 'ks-origin' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {
			"backgroundColor": "surface",
			"style": {
				"spacing": {
					"padding": {
						"top": "var:preset|spacing|30",
						"right": "var:preset|spacing|30",
						"bottom": "var:preset|spacing|30",
						"left": "var:preset|spacing|30"
					}
				}
			},
			"layout": { "type": "default" }
		} -->
		<div
			class="wp-block-group has-surface-background-color has-background"
			style="
				padding-top: var(--wp--preset--spacing--30);
				padding-right: var(--wp--preset--spacing--30);
				padding-bottom: var(--wp--preset--spacing--30);
				padding-left: var(--wp--preset--spacing--30);
			">
			<!-- wp:heading {
				"level": 3,
				"fontSize": "large"
			} -->
			<h3 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Easy returns', 'ks-origin' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {
				"fontSize": "small"
			} -->
			<p class="has-small-font-size"><?php esc_html_e( 'Simple, hassle-free returns within 30 days if something is not quite right.', 'ks-origin' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {
			"backgroundColor": "surface",
			"style": {
				"spacing": {
					"padding": {
						"top": "var:preset|spacing|30",
						"right": "var:preset|spacing|30",
						"bottom": "var:preset|spacing|30",
						"left": "var:preset|spacing|30"
					}
				}
			},
			"layout": { "type": "default" }
		} -->
		<div
			class="wp-block-group has-surface-background-color has-background"
			style="
				padding-top: var(--wp--preset--spacing--30);
				padding-right: var(--wp--preset--spacing--30);
				padding-bottom: var(--wp--preset--spacing--30);
				padding-left: var(--wp--preset--spacing--30);
			">
			<!-- wp:heading {
				"level": 3,
				"fontSize": "large"
			} -->
			<h3 class="wp-block-heading has-large-font-size"><?php esc_html_e( 'Secure checkout', 'ks-origin' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {
				"fontSize": "small"
			} -->
			<p class="has-small-font-size"><?php esc_html_e( 'Encrypted payments and trusted checkout options to keep every order protected.', 'ks-origin' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
