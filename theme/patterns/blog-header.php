<?php
/**
 * Title: Blog Header
 * Slug: ks-origin/blog-header
 * Inserter: no
 * Description: Centered header banner with breadcrumbs and title for the blog index.
 */

$ks_origin_posts_page_id = (int) get_option( 'page_for_posts' );
$ks_origin_blog_title    = $ks_origin_posts_page_id ? get_the_title( $ks_origin_posts_page_id ) : '';
if ( '' === $ks_origin_blog_title ) {
	$ks_origin_blog_title = __( 'Blog', 'ks-origin' );
}
?>
<!-- wp:group {
	"tagName": "header",
	"align": "full",
	"className": "ks-blog-header",
	"backgroundColor": "surface",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|50",
				"bottom": "var:preset|spacing|50"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<header
	class="wp-block-group alignfull ks-blog-header has-surface-background-color has-background"
	style="
		padding-top: var(--wp--preset--spacing--50);
		padding-bottom: var(--wp--preset--spacing--50);
	">
	<!-- wp:group {
		"align": "wide",
		"style": {
			"spacing": { "blockGap": "var:preset|spacing|10" }
		},
		"layout": {
			"type": "flex",
			"orientation": "vertical",
			"justifyContent": "center"
		}
	} -->
	<div class="wp-block-group alignwide">
		<!-- wp:breadcrumbs {
			"fontSize": "small"
		} /-->

		<!-- wp:heading {
			"level": 1,
			"textAlign": "center"
		} -->
		<h1 class="wp-block-heading has-text-align-center">
			<?php echo esc_html( $ks_origin_blog_title ); ?>
		</h1>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->
