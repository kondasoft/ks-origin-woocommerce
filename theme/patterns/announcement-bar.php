<?php
/**
 * Title: Announcement Bar
 * Slug: ks-origin/announcement-bar
 * Categories: ks-origin, header
 * Block Types: core/template-part/header
 * Description: Keep shoppers informed with a banner for promotions, shipping updates, or other store announcements.
 */
?>
<!-- wp:group {
	"align": "full",
	"className": "ks-announcement-bar",
	"style": {
		"elements": {
			"link": {
				"color": {
					"text": "var:preset|color|background"
				}
			}
		},
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|10",
				"bottom": "var:preset|spacing|10"
			}
		}
	},
	"backgroundColor": "foreground",
	"textColor": "background",
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull ks-announcement-bar has-background-color has-foreground-background-color has-text-color has-background has-link-color"
	style="
		padding-top: var(--wp--preset--spacing--10);
		padding-bottom: var(--wp--preset--spacing--10);
	">
	<!-- wp:paragraph {
		"align": "center",
		"style": {
			"typography": {
				"letterSpacing": "0.03em",
				"lineHeight": "1.2"
			}
		},
		"fontSize": "small"
	} -->
	<p class="has-text-align-center has-small-font-size" style="letter-spacing:0.03em;line-height:1.2"><?php esc_html_e( 'Announce something important here', 'ks-origin' ); ?></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
