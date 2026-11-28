<?php
/**
 * Title: Collection Header
 * Slug: ks-origin/collection-header
 * Categories: ks-origin
 * Description: Breadcrumbs, title, description, and an optional thumbnail for WooCommerce product archives.
 */
?>
<!-- wp:group {
	"tagName": "header",
	"align": "full",
	"className": "ks-collection-header",
	"backgroundColor": "surface",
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
<header class="wp-block-group alignfull ks-collection-header has-surface-background-color has-background" style="
	padding-top: var(--wp--preset--spacing--40);
	padding-bottom: var(--wp--preset--spacing--40);
">
	<!-- wp:group {
		"align": "wide",
		"className": "ks-collection-header-layout",
		"style": {
			"spacing": { "blockGap": "var:preset|spacing|40" }
		},
		"layout": {
			"type": "flex",
			"orientation": "vertical"
		}
	} -->
	<div class="wp-block-group alignwide ks-collection-header-layout">
		<!-- wp:group {
			"style": {
				"spacing": { "blockGap": "var:preset|spacing|10" }
			},
			"layout": { "type": "default" }
		} -->
		<div class="wp-block-group">
			<!-- wp:woocommerce/breadcrumbs /-->
			<!-- wp:query-title {
				"type": "archive",
				"showPrefix": false
			} /-->
				<!-- wp:term-description {
					"style": {
						"spacing": {
							"margin": { "top": "var:preset|spacing|20" }
						}
					}
				} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:ks-origin/product-category-image /-->
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->
