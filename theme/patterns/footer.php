<?php
/**
 * Title: Store Footer
 * Slug: ks-origin/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Give shoppers store information, social links, navigation, policies, and accepted payment methods in the footer.
 */

$ks_origin_render_nav_links = static function ( $links ) {
	$output = '';

	foreach ( $links as $link ) {
		if ( empty( $link['label'] ) || empty( $link['url'] ) ) {
			continue;
		}

		$output .= sprintf(
			'<!-- wp:navigation-link { "label": %1$s, "url": %2$s } /-->' . "\n",
			wp_json_encode( $link['label'] ),
			wp_json_encode( $link['url'] )
		);
	}

	return $output;
};

// Column 2: Shop (WooCommerce categories when active, otherwise core archive/search links).
$ks_origin_shop_links = array();
if ( function_exists( 'wc_get_page_permalink' ) ) {
	$ks_origin_shop_url = wc_get_page_permalink( 'shop' );
	if ( $ks_origin_shop_url ) {
		$ks_origin_shop_links[] = array(
			'label' => __( 'Shop all', 'ks-origin' ),
			'url'   => $ks_origin_shop_url,
		);
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		$ks_origin_categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'number'     => 5,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		if ( ! is_wp_error( $ks_origin_categories ) ) {
			foreach ( $ks_origin_categories as $ks_origin_cat ) {
				if ( 'uncategorized' === $ks_origin_cat->slug ) {
					continue;
				}
				$ks_origin_cat_url = get_term_link( $ks_origin_cat );
				if ( ! is_wp_error( $ks_origin_cat_url ) ) {
					$ks_origin_shop_links[] = array(
						'label' => $ks_origin_cat->name,
						'url'   => $ks_origin_cat_url,
					);
				}
			}
		}
	}
} else {
	$ks_origin_shop_links[] = array(
		'label' => __( 'Home', 'ks-origin' ),
		'url'   => home_url( '/' ),
	);
	$ks_origin_shop_links[] = array(
		'label' => __( 'Search', 'ks-origin' ),
		'url'   => add_query_arg( 's', '', home_url( '/' ) ),
	);
}

// Column 3: Help (Contact, FAQ, Account, Orders, Cart, plus published shipping/refund policies).
$ks_origin_help_links = array();
foreach ( array( 'contact', 'faq' ) as $ks_origin_help_slug ) {
	$ks_origin_help_page = get_page_by_path( $ks_origin_help_slug, OBJECT, array( 'page' ) );
	if ( $ks_origin_help_page && 'publish' === $ks_origin_help_page->post_status ) {
		$ks_origin_help_links[] = array(
			'label' => get_the_title( $ks_origin_help_page ),
			'url'   => get_permalink( $ks_origin_help_page ),
		);
	}
}

if ( function_exists( 'wc_get_page_permalink' ) ) {
	$ks_origin_account_url = wc_get_page_permalink( 'myaccount' );
	if ( $ks_origin_account_url ) {
		$ks_origin_help_links[] = array(
			'label' => __( 'My account', 'ks-origin' ),
			'url'   => $ks_origin_account_url,
		);
	}

	if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
		$ks_origin_orders_url = wc_get_account_endpoint_url( 'orders' );
		if ( $ks_origin_orders_url ) {
			$ks_origin_help_links[] = array(
				'label' => __( 'Track your order', 'ks-origin' ),
				'url'   => $ks_origin_orders_url,
			);
		}
	}

	if ( function_exists( 'wc_get_cart_url' ) ) {
		$ks_origin_help_links[] = array(
			'label' => __( 'Cart', 'ks-origin' ),
			'url'   => wc_get_cart_url(),
		);
	}
}

$ks_origin_shipping_page = get_page_by_path( 'shipping-policy', OBJECT, array( 'page' ) );
if ( $ks_origin_shipping_page && 'publish' === $ks_origin_shipping_page->post_status ) {
	$ks_origin_help_links[] = array(
		'label' => get_the_title( $ks_origin_shipping_page ),
		'url'   => get_permalink( $ks_origin_shipping_page ),
	);
}

foreach ( array( 'refund_returns', 'refund-policy' ) as $ks_origin_refund_slug ) {
	$ks_origin_refund_page = get_page_by_path( $ks_origin_refund_slug, OBJECT, array( 'page' ) );
	if ( $ks_origin_refund_page && 'publish' === $ks_origin_refund_page->post_status ) {
		$ks_origin_help_links[] = array(
			'label' => get_the_title( $ks_origin_refund_page ),
			'url'   => get_permalink( $ks_origin_refund_page ),
		);
		break;
	}
}

if ( empty( $ks_origin_help_links ) ) {
	$ks_origin_help_links[] = array(
		'label' => __( 'Contact', 'ks-origin' ),
		'url'   => home_url( '/' ),
	);
}

// Column 4: Company (About, Home, Blog, Privacy Policy, Terms).
$ks_origin_company_links = array();
foreach ( array( 'about', 'about-us' ) as $ks_origin_about_slug ) {
	$ks_origin_about_page = get_page_by_path( $ks_origin_about_slug, OBJECT, array( 'page' ) );
	if ( $ks_origin_about_page && 'publish' === $ks_origin_about_page->post_status ) {
		$ks_origin_company_links[] = array(
			'label' => get_the_title( $ks_origin_about_page ),
			'url'   => get_permalink( $ks_origin_about_page ),
		);
		break;
	}
}

$ks_origin_company_links[] = array(
	'label' => __( 'Home', 'ks-origin' ),
	'url'   => home_url( '/' ),
);

$ks_origin_posts_page_id = (int) get_option( 'page_for_posts' );
if ( $ks_origin_posts_page_id > 0 && 'publish' === get_post_status( $ks_origin_posts_page_id ) ) {
	$ks_origin_company_links[] = array(
		'label' => get_the_title( $ks_origin_posts_page_id ),
		'url'   => get_permalink( $ks_origin_posts_page_id ),
	);
}

$ks_origin_privacy_url = get_privacy_policy_url();
if ( $ks_origin_privacy_url ) {
	$ks_origin_privacy_id      = (int) get_option( 'wp_page_for_privacy_policy' );
	$ks_origin_company_links[] = array(
		'label' => $ks_origin_privacy_id ? get_the_title( $ks_origin_privacy_id ) : __( 'Privacy Policy', 'ks-origin' ),
		'url'   => $ks_origin_privacy_url,
	);
}

if ( function_exists( 'wc_terms_and_conditions_page_id' ) ) {
	$ks_origin_terms_id = (int) wc_terms_and_conditions_page_id();
	if ( $ks_origin_terms_id > 0 && 'publish' === get_post_status( $ks_origin_terms_id ) ) {
		$ks_origin_company_links[] = array(
			'label' => get_the_title( $ks_origin_terms_id ),
			'url'   => get_permalink( $ks_origin_terms_id ),
		);
	}
}

$ks_origin_tagline = get_bloginfo( 'description' );
if ( '' === trim( (string) $ks_origin_tagline ) ) {
	$ks_origin_tagline = __( 'Share store details, brand story, or customer care info with your shoppers.', 'ks-origin' );
}
?>
<!-- wp:group {
	"align": "full",
	"className": "ks-footer",
	"backgroundColor": "foreground",
	"textColor": "background",
	"style": {
		"spacing": {
			"padding": {
				"top": "var:preset|spacing|60",
				"bottom": "var:preset|spacing|50"
			}
		}
	},
	"layout": { "type": "constrained" }
} -->
<div
	class="wp-block-group alignfull ks-footer has-background-color has-foreground-background-color has-text-color has-background"
	style="
		padding-top: var(--wp--preset--spacing--60);
		padding-bottom: var(--wp--preset--spacing--50);
	">
	<!-- wp:columns {
		"align": "wide",
		"className": "ks-footer-columns"
	} -->
	<div class="wp-block-columns alignwide ks-footer-columns">
		<!-- wp:column {
			"className": "ks-footer-column ks-footer-brand"
		} -->
		<div class="wp-block-column ks-footer-column ks-footer-brand">
			<!-- wp:group {
				"style": {
					"spacing": { "blockGap": "var:preset|spacing|20" }
				},
				"layout": { "type": "default" }
			} -->
			<div class="wp-block-group">
				<!-- wp:site-title {
					"level": 0,
					"fontSize": "x-large"
				} /-->

				<!-- wp:paragraph {
					"className": "ks-footer-description"
				} -->
				<p class="ks-footer-description">
					<?php echo esc_html( $ks_origin_tagline ); ?>
				</p>
				<!-- /wp:paragraph -->

				<!-- wp:social-links {
					"className": "is-style-logos-only"
				} -->
				<ul class="wp-block-social-links is-style-logos-only">
					<!-- wp:social-link {
						"url": "https://instagram.com",
						"service": "instagram"
					} /-->
					<!-- wp:social-link {
						"url": "https://facebook.com",
						"service": "facebook"
					} /-->
					<!-- wp:social-link {
						"url": "https://x.com",
						"service": "x"
					} /-->
					<!-- wp:social-link {
						"url": "https://youtube.com",
						"service": "youtube"
					} /-->
				</ul>
				<!-- /wp:social-links -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {
			"className": "ks-footer-column"
		} -->
		<div class="wp-block-column ks-footer-column">
			<!-- wp:ks-origin/collapse {
				"heading": <?php echo wp_json_encode( __( 'Shop', 'ks-origin' ) ); ?>,
				"mobileOnly": true,
				"className": "ks-footer-collapse"
			} -->
				<!-- wp:navigation {
					"ariaLabel": <?php echo wp_json_encode( __( 'Shop', 'ks-origin' ) ); ?>,
					"overlayMenu": "never",
					"layout": {
						"type": "flex",
						"orientation": "vertical"
					}
				} -->
					<?php echo $ks_origin_render_nav_links( $ks_origin_shop_links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded block comments. ?>
				<!-- /wp:navigation -->
			<!-- /wp:ks-origin/collapse -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {
			"className": "ks-footer-column"
		} -->
		<div class="wp-block-column ks-footer-column">
			<!-- wp:ks-origin/collapse {
				"heading": <?php echo wp_json_encode( __( 'Help', 'ks-origin' ) ); ?>,
				"mobileOnly": true,
				"className": "ks-footer-collapse"
			} -->
				<!-- wp:navigation {
					"ariaLabel": <?php echo wp_json_encode( __( 'Help', 'ks-origin' ) ); ?>,
					"overlayMenu": "never",
					"layout": {
						"type": "flex",
						"orientation": "vertical"
					}
				} -->
					<?php echo $ks_origin_render_nav_links( $ks_origin_help_links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded block comments. ?>
				<!-- /wp:navigation -->
			<!-- /wp:ks-origin/collapse -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {
			"className": "ks-footer-column"
		} -->
		<div class="wp-block-column ks-footer-column">
			<!-- wp:ks-origin/collapse {
				"heading": <?php echo wp_json_encode( __( 'Company', 'ks-origin' ) ); ?>,
				"mobileOnly": true,
				"className": "ks-footer-collapse"
			} -->
				<!-- wp:navigation {
					"ariaLabel": <?php echo wp_json_encode( __( 'Company', 'ks-origin' ) ); ?>,
					"overlayMenu": "never",
					"layout": {
						"type": "flex",
						"orientation": "vertical"
					}
				} -->
					<?php echo $ks_origin_render_nav_links( $ks_origin_company_links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded block comments. ?>
				<!-- /wp:navigation -->
			<!-- /wp:ks-origin/collapse -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:group {
		"align": "wide",
		"className": "ks-footer-bottom",
		"layout": { "type": "default" }
	} -->
	<div class="wp-block-group alignwide ks-footer-bottom">
		<!-- wp:pattern {
			"slug": "ks-origin/footer-copyright"
		} /-->

		<!-- wp:pattern {
			"slug": "ks-origin/checkout-footer-links"
		} /-->

		<!-- wp:paragraph {
			"className": "ks-footer-credit",
			"fontSize": "small"
		} -->
		<p class="ks-footer-credit has-small-font-size">
			<?php
			printf(
				/* translators: 1: heart symbol, 2: KondaSoft link */
				esc_html__( 'Designed with %1$s by %2$s', 'ks-origin' ),
				'<span class="ks-footer-heart" aria-hidden="true">&#9829;&#xFE0E;</span><span class="screen-reader-text">' . esc_html__( 'love', 'ks-origin' ) . '</span>',
				'<a href="https://kondasoft.com" target="_blank" rel="noopener noreferrer">KondaSoft</a>'
			);
			echo '<span class="ks-footer-credit-separator" aria-hidden="true">&middot;</span>';
			printf(
				/* translators: %s: WordPress link */
				esc_html__( 'Powered by %s', 'ks-origin' ),
				'<a href="https://wordpress.org" target="_blank" rel="noopener noreferrer">WordPress</a>'
			);
			?>
		</p>
		<!-- /wp:paragraph -->

		<!-- wp:ks-origin/payment-icons /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
