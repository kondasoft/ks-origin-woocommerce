<?php
/**
 * Title: Storefront Benefits
 * Slug: ks-origin/value-props
 * Categories: ks-origin, featured, columns
 * Description: Highlight store benefits with icons, headings, and short descriptions.
 */

$ks_origin_benefits = array(
	array(
		'icon'        => 'truck',
		'title'       => __( 'Fast shipping', 'ks-origin' ),
		'description' => __( 'Orders ship quickly with tracking so you always know when your package arrives.', 'ks-origin' ),
	),
	array(
		'icon'        => 'refresh',
		'title'       => __( 'Easy returns', 'ks-origin' ),
		'description' => __( 'Simple, hassle-free returns within 30 days if something is not quite right.', 'ks-origin' ),
	),
	array(
		'icon'        => 'lock',
		'title'       => __( 'Secure checkout', 'ks-origin' ),
		'description' => __( 'Encrypted payments and trusted checkout options to keep every order protected.', 'ks-origin' ),
	),
);
?>
<!-- wp:group {
	"align": "full",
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
<div
	class="wp-block-group alignfull"
	style="
		padding-top: var(--wp--preset--spacing--50);
		padding-bottom: var(--wp--preset--spacing--50);
	">
	<!-- wp:group {
		"align": "wide",
		"style": {
			"spacing": {
				"blockGap": "var:preset|spacing|30"
			}
		},
		"layout": {
			"type": "grid",
			"columnCount": 3,
			"minimumColumnWidth": "15rem"
		}
	} -->
	<div class="wp-block-group alignwide">
		<?php foreach ( $ks_origin_benefits as $ks_origin_benefit ) : ?>
		<!-- wp:group {
			"backgroundColor": "surface",
			"style": {
				"spacing": {
					"padding": {
						"top": "var:preset|spacing|30",
						"right": "var:preset|spacing|30",
						"bottom": "var:preset|spacing|30",
						"left": "var:preset|spacing|30"
					},
					"blockGap": "var:preset|spacing|20"
				}
			},
			"layout": {
				"type": "flex",
				"flexWrap": "nowrap",
				"verticalAlignment": "top"
			}
		} -->
		<div
			class="wp-block-group has-surface-background-color has-background"
			style="
				padding-top: var(--wp--preset--spacing--30);
				padding-right: var(--wp--preset--spacing--30);
				padding-bottom: var(--wp--preset--spacing--30);
				padding-left: var(--wp--preset--spacing--30);
			">
			<!-- wp:ks-origin/icon {
				"icon": <?php echo wp_json_encode( $ks_origin_benefit['icon'] ); ?>
			} /-->

			<!-- wp:group {
				"style": {
					"spacing": {
						"blockGap": "var:preset|spacing|10"
					}
				},
				"layout": { "type": "default" }
			} -->
			<div class="wp-block-group">
				<!-- wp:heading {
					"level": 3,
					"fontSize": "large"
				} -->
				<h3 class="wp-block-heading has-large-font-size">
					<?php echo esc_html( $ks_origin_benefit['title'] ); ?>
				</h3>
				<!-- /wp:heading -->

				<!-- wp:paragraph {
					"fontSize": "small"
				} -->
				<p class="has-small-font-size">
					<?php echo esc_html( $ks_origin_benefit['description'] ); ?>
				</p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
