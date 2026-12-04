<?php
/**
 * Title: Latest Posts
 * Slug: ks-origin/latest-posts
 * Categories: ks-origin, posts, featured
 * Description: A 3-column latest posts carousel with section heading and a link to the full blog.
 */

$ks_origin_posts_page_id = (int) get_option( 'page_for_posts' );
$ks_origin_blog_url      = $ks_origin_posts_page_id
	? get_permalink( $ks_origin_posts_page_id )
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
		<!-- wp:heading -->
		<h2 class="wp-block-heading"><?php esc_html_e( 'From the blog', 'ks-origin' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button {
				"className": "ks-button-text-outline ks-button-sm"
			} -->
			<div class="wp-block-button ks-button-text-outline ks-button-sm">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $ks_origin_blog_url ); ?>">
					<?php esc_html_e( 'View all', 'ks-origin' ); ?>
				</a>
			</div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:query {
		"align": "wide",
		"query": {
			"perPage": 6,
			"pages": 1,
			"offset": 0,
			"postType": "post",
			"order": "desc",
			"orderBy": "date",
			"author": "",
			"search": "",
			"exclude": [],
			"sticky": "",
			"inherit": false
		}
	} -->
	<div class="wp-block-query alignwide">
		<!-- wp:post-template {
			"ksCarousel": true,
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
				"level": 3,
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
	</div>
	<!-- /wp:query -->
</div>
<!-- /wp:group -->
