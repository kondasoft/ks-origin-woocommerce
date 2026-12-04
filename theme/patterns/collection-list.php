<?php
/**
 * Title: Collection list
 * Slug: ks-origin/collection-list
 * Categories: ks-origin, featured
 * Keywords: categories, collections, shop by category
 * Description: A "Shop by category" section on a surface background: a heading, text, and a 3-column grid of product category cards with image, name, and product count.
 *
 * Built on core's Terms Query, like Shopify KS Origin's Collection list section. Merchants choose
 * the categories, their order, and how many in the Terms Query settings; WooCommerce's default
 * category ("Uncategorized") is left out unless picked (inc/collection-list.php). Each card image
 * is the category thumbnail, else its newest product's image (inc/collection-header.php).
 */
?>
<!-- wp:group {
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|60",
				"bottom": "var:preset|spacing|60"
			},
			"blockGap": "var:preset|spacing|40"
		}
	},
	"backgroundColor": "surface",
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull has-surface-background-color has-background"
	style="
		padding-top: var(--wp--preset--spacing--60);
		padding-bottom: var(--wp--preset--spacing--60);
	">
	<!-- wp:group {
		"align": "wide",
		"style": {
			"spacing": {
				"blockGap": "var:preset|spacing|10"
			}
		},
		"layout": { "type": "default" }
	} -->
	<div class="wp-block-group alignwide">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">
			<?php esc_html_e( 'Shop by category', 'ks-origin' ); ?>
		</h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph -->
		<p>
			<?php esc_html_e( 'Explore our categories to find the products that suit you best.', 'ks-origin' ); ?>
		</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:terms-query {
		"termQuery": {
			"perPage": 6,
			"taxonomy": "product_cat",
			"order": "asc",
			"orderBy": "name",
			"include": [],
			"hideEmpty": true,
			"showNested": false,
			"inherit": false
		},
		"align": "wide"
	} -->
	<div class="wp-block-terms-query alignwide">
		<!-- wp:term-template {
			"layout": {
				"type": "grid",
				"columnCount": 3
			}
		} -->
			<!-- wp:group {
				"style": {
					"spacing": {
						"padding": {
							"top": "var:preset|spacing|20",
							"right": "var:preset|spacing|20",
							"bottom": "var:preset|spacing|20",
							"left": "var:preset|spacing|20"
						},
						"blockGap": "var:preset|spacing|10"
					},
					"border": {
						"radius": "var:preset|border-radius|medium"
					}
				},
				"backgroundColor": "background",
				"layout": { "type": "default" }
			} -->
			<div
				class="wp-block-group has-background-background-color has-background"
				style="
					border-radius: var(--wp--preset--border-radius--medium);
					padding-top: var(--wp--preset--spacing--20);
					padding-right: var(--wp--preset--spacing--20);
					padding-bottom: var(--wp--preset--spacing--20);
					padding-left: var(--wp--preset--spacing--20);
				">
				<!-- wp:ks-origin/product-category-image {
					"aspectRatio": "4/3"
				} /-->

				<!-- wp:group {
					"style": {
						"spacing": {
							"blockGap": "0.375rem"
						}
					},
					"layout": {
						"type": "flex",
						"flexWrap": "wrap",
						"verticalAlignment": "center"
					}
				} -->
				<div class="wp-block-group">
					<!-- wp:term-name {
						"level": 3,
						"isLink": true,
						"fontSize": "medium"
					} /-->

					<!-- wp:term-count {
						"fontSize": "medium"
					} /-->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		<!-- /wp:term-template -->
	</div>
	<!-- /wp:terms-query -->
</div>
<!-- /wp:group -->
