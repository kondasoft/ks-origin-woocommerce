<?php
/**
 * Title: Storefront Hero
 * Slug: ks-origin/hero
 * Categories: ks-origin, featured, banner
 * Description: A full-width cover hero with background image or video support, overlay, heading, intro, and shop button.
 */

$ks_origin_shop_url   = function_exists( 'wc_get_page_permalink' )
	? wc_get_page_permalink( 'shop' )
	: home_url( '/' );
$ks_origin_hero_image = get_theme_file_uri( 'assets/images/hero.jpg' );
?>
<!-- wp:cover {
	"url": "<?php echo esc_url( $ks_origin_hero_image ); ?>",
	"dimRatio": 40,
	"overlayColor": "foreground",
	"isUserOverlayColor": true,
	"minHeight": 65,
	"minHeightUnit": "svh",
	"contentPosition": "center center",
	"align": "full",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|60",
				"bottom": "var:preset|spacing|60"
			}
		},
		"elements": {
			"link": {
				"color": {
					"text": "var:preset|color|background"
				}
			}
		}
	},
	"textColor": "background",
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-cover alignfull has-background-color has-text-color has-link-color"
	style="
		padding-top: var(--wp--preset--spacing--60);
		padding-bottom: var(--wp--preset--spacing--60);
		min-height: 65svh;
	">
	<span aria-hidden="true" class="wp-block-cover__background has-foreground-background-color has-background-dim-40 has-background-dim"></span>
	<img class="wp-block-cover__image-background" alt="" src="<?php echo esc_url( $ks_origin_hero_image ); ?>" data-object-fit="cover"/>
	<div class="wp-block-cover__inner-container">
		<!-- wp:paragraph {
			"align": "center",
			"className": "is-style-subheading",
			"style": {
				"color": {
					"text": "#66a5cb"
				}
			}
		} -->
		<p class="has-text-align-center is-style-subheading has-text-color" style="color:#66a5cb"><?php esc_html_e( 'New collection', 'ks-origin' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {
			"textAlign": "center",
			"level": 1,
			"style": {
				"spacing": {
					"margin": {
						"top": "var:preset|spacing|20"
					}
				}
			}
		} -->
		<h1 class="wp-block-heading has-text-align-center" style="margin-top:var(--wp--preset--spacing--20)"><?php esc_html_e( 'Essentials built for everyday use', 'ks-origin' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {
			"align": "center",
			"style": {
				"spacing": {
					"margin": {
						"top": "var:preset|spacing|20"
					}
				}
			}
		} -->
		<p class="has-text-align-center" style="margin-top:var(--wp--preset--spacing--20)"><?php esc_html_e( 'Introduce your brand, highlight a seasonal collection, or guide shoppers straight to your catalog.', 'ks-origin' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons {
			"layout": {
				"type": "flex",
				"justifyContent": "center"
			},
			"style": {
				"spacing": {
					"margin": {
						"top": "var:preset|spacing|40"
					}
				}
			}
		} -->
		<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
			<!-- wp:button {
				"backgroundColor": "background",
				"textColor": "foreground"
			} -->
			<div class="wp-block-button"><a class="wp-block-button__link has-foreground-color has-background-background-color has-text-color has-background wp-element-button" href="<?php echo esc_url( $ks_origin_shop_url ); ?>"><?php esc_html_e( 'Shop now', 'ks-origin' ); ?></a></div>
			<!-- /wp:button -->

			<!-- wp:button {
				"textColor": "background",
				"className": "is-style-outline"
			} -->
			<div class="wp-block-button is-style-outline"><a class="wp-block-button__link has-background-color has-text-color wp-element-button" href="<?php echo esc_url( $ks_origin_shop_url ); ?>"><?php esc_html_e( 'Best sellers', 'ks-origin' ); ?></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
</div>
<!-- /wp:cover -->
