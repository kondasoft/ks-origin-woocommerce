<?php
/**
 * Title: Related Products
 * Slug: ks-origin/related-products
 * Inserter: no
 * Description: Recommend products that share categories or tags with the product being viewed.
 */
?>
<!-- wp:woocommerce/product-collection {
	"queryId": 0,
	"query": {
		"perPage": 8,
		"pages": 1,
		"offset": 0,
		"postType": "product",
		"order": "asc",
		"orderBy": "title",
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
		"filterable": false,
		"relatedBy": {
			"categories": true,
			"tags": true
		}
	},
	"tagName": "div",
	"displayLayout": {
		"type": "carousel",
		"columns": 4,
		"shrinkColumns": true
	},
	"dimensions": { "widthType": "fill" },
	"collection": "woocommerce/product-collection/related",
	"hideControls": ["inherit"],
	"queryContextIncludes": ["collection"],
	"align": "wide"
} -->
<div class="wp-block-woocommerce-product-collection alignwide">
	<!-- wp:heading -->
	<h2 class="wp-block-heading"><?php esc_html_e( 'Related products', 'ks-origin' ); ?></h2>
	<!-- /wp:heading -->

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
			"showProductLink": false,
			"showSaleBadge": false,
			"imageSizing": "thumbnail"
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
