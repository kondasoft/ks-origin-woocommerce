<?php
/**
 * Title: Video with text
 * Slug: ks-origin/video-with-text
 * Categories: ks-origin, featured, media
 * Description: Show a product or collection in use with a video and supporting text.
 */

$ks_origin_video_url    = get_theme_file_uri( 'assets/videos/video-with-text.mp4' );
$ks_origin_video_poster = get_theme_file_uri( 'assets/images/video-with-text-poster.jpg' );
$ks_origin_shop_url     = function_exists( 'wc_get_page_permalink' )
	? wc_get_page_permalink( 'shop' )
	: home_url( '/' );
?>
<!-- wp:group {
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|30",
				"bottom": "var:preset|spacing|60"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull"
	style="
		padding-top: var(--wp--preset--spacing--30);
		padding-bottom: var(--wp--preset--spacing--60);
	">
	<!-- wp:columns {
		"align": "wide",
		"className": "ks-columns-stack-tablet ks-columns-media-right",
		"style": {
			"spacing": {
				"blockGap": {
					"top": "var:preset|spacing|30",
					"left": "var:preset|spacing|40"
				}
			}
		}
	} -->
	<div class="wp-block-columns alignwide ks-columns-stack-tablet ks-columns-media-right">
		<!-- wp:column {
			"verticalAlignment": "center"
		} -->
		<div class="wp-block-column is-vertically-aligned-center">
			<!-- wp:video {
				"width": 1280,
				"height": 720
			} -->
			<figure class="wp-block-video">
				<video controls playsinline preload="none" poster="<?php echo esc_url( $ks_origin_video_poster ); ?>" src="<?php echo esc_url( $ks_origin_video_url ); ?>" width="1280" height="720" style="aspect-ratio:1280 / 720"></video>
			</figure>
			<!-- /wp:video -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {
			"verticalAlignment": "center",
			"style": {
				"spacing": {
					"blockGap": "var:preset|spacing|20"
				}
			},
			"layout": { "type": "default" }
		} -->
		<div class="wp-block-column is-vertically-aligned-center">
			<!-- wp:paragraph {
				"className": "is-style-subheading"
			} -->
			<p class="is-style-subheading">
				<?php esc_html_e( 'Pair video with content', 'ks-origin' ); ?>
			</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading -->
			<h2 class="wp-block-heading">
				<?php esc_html_e( 'Video with text', 'ks-origin' ); ?>
			</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>
				<?php esc_html_e( 'Combine an uploaded or external video with supporting content and an optional action in a responsive two-column layout.', 'ks-origin' ); ?>
			</p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button -->
				<div class="wp-block-button">
					<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $ks_origin_shop_url ); ?>">
						<?php esc_html_e( 'Learn more', 'ks-origin' ); ?>
					</a>
				</div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
