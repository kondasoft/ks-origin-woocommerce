<?php
/**
 * Title: Blog Query
 * Slug: ks-origin/blog-query
 * Inserter: no
 * Description: Help readers browse blog posts with article cards, a post count, a category filter, and pagination.
 */
?>
<!-- wp:query {
	"align": "wide",
	"query": {
		"inherit": true
	},
	"style": {
		"spacing": {
			"margin": {
				"top": "var:preset|spacing|40"
			}
		}
	}
} -->
<div
	class="wp-block-query alignwide"
	style="
		margin-top: var(--wp--preset--spacing--40);
	">
	<!-- wp:group {
		"className": "ks-blog-toolbar",
		"style": {
			"spacing": {
				"blockGap": "var:preset|spacing|20"
			}
		},
		"layout": {
			"type": "flex",
			"flexWrap": "wrap",
			"justifyContent": "space-between",
			"verticalAlignment": "center"
		}
	} -->
	<div class="wp-block-group ks-blog-toolbar">
		<!-- wp:query-total {
			"displayType": "total-results",
			"fontSize": "small"
		} /-->

		<!-- wp:categories {
			"displayAsDropdown": true,
			"showLabel": false,
			"className": "ks-input-sm"
		} /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:post-template {
		"layout": {
			"type": "grid",
			"columnCount": 3
		}
	} -->
		<!-- wp:group {
			"className": "ks-article-card-media",
			"layout": { "type": "default" }
		} -->
		<div class="wp-block-group ks-article-card-media">
			<!-- wp:post-featured-image {
				"isLink": false,
				"aspectRatio": "4/3",
				"scale": "cover"
			} /-->

			<!-- wp:post-terms {
				"term": "category",
				"separator": " "
			} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:post-title {
			"level": 2,
			"isLink": true,
			"fontSize": "large"
		} /-->

		<!-- wp:group {
			"className": "ks-article-meta",
			"style": {
				"spacing": { "blockGap": "0.35rem" }
			},
			"layout": {
				"type": "flex",
				"flexWrap": "wrap",
				"verticalAlignment": "center"
			}
		} -->
		<div class="wp-block-group ks-article-meta">
			<!-- wp:post-date {
				"fontSize": "small"
			} /-->

			<!-- wp:post-author-name {
				"fontSize": "small"
			} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:post-excerpt {
			"showMoreOnNewLine": false,
			"excerptLength": 35
		} /-->

		<!-- wp:read-more /-->
	<!-- /wp:post-template -->

	<!-- wp:query-pagination {
		"layout": {
			"type": "flex",
			"justifyContent": "center"
		}
	} -->
		<!-- wp:query-pagination-previous /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next /-->
	<!-- /wp:query-pagination -->

	<!-- wp:query-no-results -->
		<!-- wp:pattern {
			"slug": "ks-origin/archive-no-results"
		} /-->
	<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
