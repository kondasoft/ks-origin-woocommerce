<?php
/**
 * Title: Featured Products
 * Slug: ks-origin/featured-products
 * Categories: ks-origin, featured
 * Description: A 4-column product carousel with a section heading, a short subtitle, and a link to the full shop.
 */

$ks_origin_shop_url = function_exists( 'wc_get_page_permalink' )
	? wc_get_page_permalink( 'shop' )
	: home_url( '/' );
?>
<!-- wp:group {
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|40",
				"bottom": "var:preset|spacing|40"
			},
			"blockGap": "var:preset|spacing|40"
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
			"type": "flex",
			"flexWrap": "nowrap",
			"justifyContent": "space-between",
			"verticalAlignment": "center"
		}
	} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {
			"style": {
				"spacing": {
					"blockGap": "var:preset|spacing|10"
				}
			},
			"layout": { "type": "default" }
		} -->
		<div class="wp-block-group">
			<!-- wp:heading -->
			<h2 class="wp-block-heading">
				<?php esc_html_e( 'Featured products', 'ks-origin' ); ?>
			</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>
				<?php esc_html_e( 'Explore featured new arrivals, customer favorites, and everyday essentials.', 'ks-origin' ); ?>
			</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button {
				"className": "ks-button-text-outline ks-button-sm"
			} -->
			<div class="wp-block-button ks-button-text-outline ks-button-sm">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $ks_origin_shop_url ); ?>">
					<?php esc_html_e( 'View all', 'ks-origin' ); ?>
				</a>
			</div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:woocommerce/product-collection {
		"align": "wide",
		"queryId": 0,
		"query": {
			"perPage": 8,
			"pages": 1,
			"offset": 0,
			"postType": "product",
			"order": "desc",
			"orderBy": "date",
			"search": "",
			"exclude": [],
			"inherit": false,
			"taxQuery": {},
			"isProductCollectionBlock": true,
			"featured": false,
			"woocommerceOnSale": false,
			"woocommerceStockStatus": ["instock", "onbackorder"],
			"woocommerceAttributes": [],
			"woocommerceHandPickedProducts": [],
			"filterable": false
		},
		"tagName": "div",
		"displayLayout": {
			"type": "carousel",
			"columns": 4,
			"shrinkColumns": true
		},
		"dimensions": { "widthType": "fill" },
		"queryContextIncludes": ["collection"]
	} -->
	<div class="wp-block-woocommerce-product-collection alignwide">
		<!-- wp:woocommerce/product-template {
			"layout": {
				"type": "flex",
				"justifyContent": "left",
				"verticalAlignment": "top",
				"flexWrap": "nowrap",
				"orientation": "horizontal"
			}
		} -->
			<!-- wp:woocommerce/product-image {
				"showProductLink":false,
				"showSaleBadge":false,
				"imageSizing":"thumbnail"
			} -->
				<!-- wp:woocommerce/product-sale-badge {
					"align": "right"
				} /-->
			<!-- /wp:woocommerce/product-image -->
			<!-- wp:post-title {
				"level": 3,
				"isLink": true,
				"fontSize": "medium",
				"__woocommerceNamespace": "woocommerce/product-collection/product-title"
			} /-->
			<!-- wp:woocommerce/product-rating {
				"isDescendentOfQueryLoop": true,
				"fontSize": "small"
			} /-->
			<!-- wp:woocommerce/product-price /-->
			<!-- wp:ks-origin/product-swatches /-->
			<!-- wp:woocommerce/product-button {
				"width": 100
			} /-->
		<!-- /wp:woocommerce/product-template -->
	</div>
	<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
