<?php
/**
 * Title: Article Footer
 * Slug: ks-origin/article-footer
 * Inserter: no
 * Description: Help readers share the article, explore its tags, or continue to the previous or next post.
 */
?>
<!-- wp:post-terms {
	"term": "post_tag",
	"separator": " ",
	"prefix": "<?php echo esc_attr__( 'Tags', 'ks-origin' ); ?>",
	"className": "ks-article-tags"
} /-->

<!-- wp:group {
	"backgroundColor": "surface",
	"style": {
		"border": {
			"radius": "var:preset|border-radius|medium"
		},
		"spacing": {
			"padding": {
				"top": "0.75rem",
				"right": "1rem",
				"bottom": "0.75rem",
				"left": "1rem"
			}
		}
	},
	"layout": { "type": "default" }
} -->
<div
	class="wp-block-group has-surface-background-color has-background"
	style="
		border-radius: var(--wp--preset--border-radius--medium);
		padding-top: 0.75rem;
		padding-right: 1rem;
		padding-bottom: 0.75rem;
		padding-left: 1rem;
	">
	<!-- wp:ks-origin/product-share {
		"alignment": "right",
		"buttonStyle": "text-outline",
		"buttonSize": "sm"
	} /-->
</div>
<!-- /wp:group -->

<!-- wp:group {
	"tagName": "nav",
	"ariaLabel": "<?php echo esc_attr__( 'Post navigation', 'ks-origin' ); ?>",
	"className": "ks-article-navigation",
	"layout": { "type": "default" }
} -->
<nav class="wp-block-group ks-article-navigation" aria-label="<?php esc_attr_e( 'Post navigation', 'ks-origin' ); ?>">
	<!-- wp:post-navigation-link {
		"type": "previous",
		"label": "<?php echo esc_attr__( 'Previous', 'ks-origin' ); ?>",
		"showTitle": true,
		"linkLabel": true,
		"arrow": "none"
	} /-->

	<!-- wp:post-navigation-link {
		"type": "next",
		"label": "<?php echo esc_attr__( 'Next', 'ks-origin' ); ?>",
		"showTitle": true,
		"linkLabel": true,
		"arrow": "none"
	} /-->
</nav>
<!-- /wp:group -->
