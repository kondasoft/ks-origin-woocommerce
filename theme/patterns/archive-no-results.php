<?php
/**
 * Title: No archive posts
 * Slug: ks-origin/archive-no-results
 * Inserter: no
 * Description: Show a short message when a blog archive has no posts to display.
 */
?>
<!-- wp:paragraph {
	"align": "center",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|60",
				"bottom": "var:preset|spacing|60"
			}
		}
	}
} -->
<p
	class="has-text-align-center"
	style="
		padding-top: var(--wp--preset--spacing--60);
		padding-bottom: var(--wp--preset--spacing--60);
	">
	<?php esc_html_e( 'No posts found.', 'ks-origin' ); ?>
</p>
<!-- /wp:paragraph -->
