<?php
/**
 * Title: Contact page
 * Slug: ks-origin/contact
 * Categories: ks-origin, contact
 * Post Types: page
 * Block Types: core/post-content
 * Description: An intro, a customer support card with email, phone, and opening hours, and a card of quick links to the FAQ, policies, and order tracking.
 *
 * WordPress has no built-in contact form, so the page lists ways to reach the store. A form from a
 * plugin (Jetpack Forms, Contact Form 7) can be added below the cards; forms.css styles its fields.
 */

// Trust badge text is stored as a block attribute, so it is JSON-encoded with HTML characters escaped.
$ks_origin_badge_text = static function ( $html ) {
	return wp_json_encode( $html, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
};

$ks_origin_link = static function ( $url, $label ) {
	return sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $label ) );
};

$ks_origin_email = 'support@example.com';
$ks_origin_phone = '+1 (555) 010-0100';

$ks_origin_contact_badges = array(
	'mail'  => $ks_origin_link( 'mailto:' . $ks_origin_email, $ks_origin_email ),
	'phone' => $ks_origin_link( 'tel:' . preg_replace( '/[^\d+]/', '', $ks_origin_phone ), $ks_origin_phone ),
	'clock' => esc_html__( 'Monday–Friday, 9:00–17:00', 'ks-origin' ),
);

// Quick answers: link the FAQ and policy pages the store has published, and order tracking.
$ks_origin_help_badges = array();
$ks_origin_published_page_url = static function ( $page ) {
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
};

$ks_origin_faq_url = $ks_origin_published_page_url( get_page_by_path( 'faq', OBJECT, 'page' ) );
if ( $ks_origin_faq_url ) {
	$ks_origin_help_badges[] = array( 'help-circle', $ks_origin_link( $ks_origin_faq_url, __( 'Frequently asked questions', 'ks-origin' ) ) );
}

$ks_origin_shipping_url = $ks_origin_published_page_url( get_page_by_path( 'shipping-policy', OBJECT, 'page' ) );
if ( $ks_origin_shipping_url ) {
	$ks_origin_help_badges[] = array( 'truck', $ks_origin_link( $ks_origin_shipping_url, __( 'Shipping policy', 'ks-origin' ) ) );
}

$ks_origin_returns_id  = (int) get_option( 'woocommerce_refund_returns_page_id' );
$ks_origin_returns_url = $ks_origin_returns_id ? $ks_origin_published_page_url( get_post( $ks_origin_returns_id ) ) : '';
if ( $ks_origin_returns_url ) {
	$ks_origin_help_badges[] = array( 'refresh', $ks_origin_link( $ks_origin_returns_url, __( 'Returns and refunds', 'ks-origin' ) ) );
}

if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
	$ks_origin_help_badges[] = array( 'package', $ks_origin_link( wc_get_account_endpoint_url( 'orders' ), __( 'Track your order', 'ks-origin' ) ) );
}
?>
<!-- wp:paragraph {
	"fontSize": "large"
} -->
<p class="has-large-font-size"><?php esc_html_e( 'Have a question about a product, sizing, or an order? Our team is happy to help.', 'ks-origin' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {
	"style": {
		"spacing": {
			"margin": {
				"top": "var:preset|spacing|40"
			},
			"blockGap": "var:preset|spacing|30"
		}
	},
	"layout": {
		"type": "grid",
		"columnCount": 2,
		"minimumColumnWidth": "18rem"
	}
} -->
<div
	class="wp-block-group"
	style="
		margin-top: var(--wp--preset--spacing--40);
	">
	<!-- wp:group {
		"backgroundColor": "surface",
		"style": {
			"border": {
				"radius": "var:preset|border-radius|medium"
			},
			"spacing": {
				"padding": {
					"top": "var:preset|spacing|40",
					"right": "var:preset|spacing|40",
					"bottom": "var:preset|spacing|40",
					"left": "var:preset|spacing|40"
				},
				"blockGap": "var:preset|spacing|20"
			}
		},
		"layout": { "type": "default" }
	} -->
	<div
		class="wp-block-group has-surface-background-color has-background"
		style="
			border-radius: var(--wp--preset--border-radius--medium);
			padding-top: var(--wp--preset--spacing--40);
			padding-right: var(--wp--preset--spacing--40);
			padding-bottom: var(--wp--preset--spacing--40);
			padding-left: var(--wp--preset--spacing--40);
		">
		<!-- wp:heading {
			"fontSize": "x-large"
		} -->
		<h2 class="wp-block-heading has-x-large-font-size"><?php esc_html_e( 'Customer support', 'ks-origin' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph {
			"fontSize": "small"
		} -->
		<p class="has-small-font-size"><?php esc_html_e( 'We typically reply within one business day.', 'ks-origin' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:ks-origin/trust-badges {
			"layout": "vertical",
			"iconSize": 20,
			"fontSize": "medium",
			"style": {
				"spacing": {
					"margin": {
						"top": "var:preset|spacing|30"
					}
				}
			}
		} -->
		<?php foreach ( $ks_origin_contact_badges as $ks_origin_icon => $ks_origin_text ) : ?>
			<!-- wp:ks-origin/trust-badge {
				"icon": <?php echo wp_json_encode( $ks_origin_icon ); ?>,
				"text": <?php echo $ks_origin_badge_text( $ks_origin_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON of escaped HTML. ?>
			} /-->
		<?php endforeach; ?>
		<!-- /wp:ks-origin/trust-badges -->

		<!-- wp:buttons {
			"style": {
				"spacing": {
					"margin": {
						"top": "var:preset|spacing|30"
					}
				}
			}
		} -->
		<div
			class="wp-block-buttons"
			style="
				margin-top: var(--wp--preset--spacing--30);
			">
			<!-- wp:button -->
			<div class="wp-block-button">
				<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'mailto:' . $ks_origin_email ); ?>">
					<?php esc_html_e( 'Email us', 'ks-origin' ); ?>
				</a>
			</div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<?php if ( $ks_origin_help_badges ) : ?>
		<!-- wp:group {
			"style": {
				"border": {
					"radius": "var:preset|border-radius|medium"
				},
				"spacing": {
					"padding": {
						"top": "var:preset|spacing|40",
						"right": "var:preset|spacing|40",
						"bottom": "var:preset|spacing|40",
						"left": "var:preset|spacing|40"
					},
					"blockGap": "var:preset|spacing|20"
				}
			},
			"className": "is-style-outline",
			"layout": { "type": "default" }
		} -->
		<div
			class="wp-block-group is-style-outline"
			style="
				border-radius: var(--wp--preset--border-radius--medium);
				padding-top: var(--wp--preset--spacing--40);
				padding-right: var(--wp--preset--spacing--40);
				padding-bottom: var(--wp--preset--spacing--40);
				padding-left: var(--wp--preset--spacing--40);
			">
			<!-- wp:heading {
				"fontSize": "x-large"
			} -->
			<h2 class="wp-block-heading has-x-large-font-size"><?php esc_html_e( 'Quick answers', 'ks-origin' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {
				"fontSize": "small"
			} -->
			<p class="has-small-font-size"><?php esc_html_e( 'Most questions are already answered here.', 'ks-origin' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:ks-origin/trust-badges {
				"layout": "vertical",
				"iconSize": 20,
				"fontSize": "medium",
				"style": {
					"spacing": {
						"margin": {
							"top": "var:preset|spacing|30"
						}
					}
				}
			} -->
			<?php foreach ( $ks_origin_help_badges as $ks_origin_badge ) : ?>
				<!-- wp:ks-origin/trust-badge {
					"icon": <?php echo wp_json_encode( $ks_origin_badge[0] ); ?>,
					"text": <?php echo $ks_origin_badge_text( $ks_origin_badge[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON of escaped HTML. ?>
				} /-->
			<?php endforeach; ?>
			<!-- /wp:ks-origin/trust-badges -->
		</div>
		<!-- /wp:group -->
	<?php endif; ?>
</div>
<!-- /wp:group -->
