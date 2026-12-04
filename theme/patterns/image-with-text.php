<?php
/**
 * Title: Image with text
 * Slug: ks-origin/image-with-text
 * Categories: ks-origin, featured, media
 * Description: Pair an image with a short story and a link to the shop or a collection.
 */

$ks_origin_image_url = get_theme_file_uri( 'assets/images/image-with-text.jpg' );
$ks_origin_shop_url  = function_exists( 'wc_get_page_permalink' )
	? wc_get_page_permalink( 'shop' )
	: home_url( '/' );
?>
<!-- wp:group {
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|50",
				"bottom": "var:preset|spacing|30"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull"
	style="
		padding-top: var(--wp--preset--spacing--50);
		padding-bottom: var(--wp--preset--spacing--30);
	">
	<!-- wp:columns {
		"align": "wide",
		"className": "ks-columns-stack-tablet",
		"style": {
			"spacing": {
				"blockGap": {
					"top": "var:preset|spacing|30",
					"left": "var:preset|spacing|40"
				}
			}
		}
	} -->
	<div class="wp-block-columns alignwide ks-columns-stack-tablet">
		<!-- wp:column {
			"verticalAlignment": "center"
		} -->
		<div class="wp-block-column is-vertically-aligned-center">
			<!-- wp:image {
				"aspectRatio": "16/9",
				"scale": "cover",
				"width": "100%",
				"sizeSlug": "full"
			} -->
			<figure class="wp-block-image size-full is-resized">
				<img src="<?php echo esc_url( $ks_origin_image_url ); ?>" alt="<?php esc_attr_e( 'Mist drifting through a forested mountainside', 'ks-origin' ); ?>" style="aspect-ratio:16/9;object-fit:cover;width:100%;height:auto" />
			</figure>
			<!-- /wp:image -->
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
				<?php esc_html_e( 'Pair imagery with content', 'ks-origin' ); ?>
			</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading -->
			<h2 class="wp-block-heading">
				<?php esc_html_e( 'Image with text', 'ks-origin' ); ?>
			</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>
				<?php esc_html_e( 'Combine an image with supporting content and an optional action in a responsive two-column layout.', 'ks-origin' ); ?>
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
