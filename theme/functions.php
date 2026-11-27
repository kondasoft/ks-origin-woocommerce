<?php

/**
 * Sets up theme defaults and registers support for WordPress features.
 */
function ks_origin_setup() {
	add_editor_style(
		array(
			'style.css',
			'assets/css/header.css',
			'assets/css/cover.css',
			'assets/css/product-card.css',
		)
	);
}
add_action( 'after_setup_theme', 'ks_origin_setup' );

/**
 * Enqueues front-end theme styles.
 */
function ks_origin_enqueue_styles() {
	wp_enqueue_style(
		'ks-origin',
		get_stylesheet_uri(),
		array(),
		filemtime( get_stylesheet_directory() . '/style.css' )
	);

	wp_enqueue_style(
		'ks-origin-header',
		get_theme_file_uri( 'assets/css/header.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/header.css' ) )
	);

	wp_enqueue_style(
		'ks-origin-header-lazy',
		get_theme_file_uri( 'assets/css/header-lazy.css' ),
		array( 'ks-origin-header' ),
		filemtime( get_theme_file_path( 'assets/css/header-lazy.css' ) )
	);
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_styles' );

/**
 * Loads block-specific stylesheets only on pages that render those blocks.
 *
 * Passing `path` allows WordPress to inline small block stylesheets directly into `<head>` instead
 * of adding an extra HTTP request.
 */
function ks_origin_enqueue_block_styles() {
	wp_enqueue_block_style(
		'core/cover',
		array(
			'handle' => 'ks-origin-cover',
			'src'    => get_theme_file_uri( 'assets/css/cover.css' ),
			'path'   => get_theme_file_path( 'assets/css/cover.css' ),
			'ver'    => filemtime( get_theme_file_path( 'assets/css/cover.css' ) ),
		)
	);

	wp_enqueue_block_style(
		'woocommerce/product-template',
		array(
			'handle' => 'ks-origin-product-card',
			'src'    => get_theme_file_uri( 'assets/css/product-card.css' ),
			'path'   => get_theme_file_path( 'assets/css/product-card.css' ),
			'ver'    => filemtime( get_theme_file_path( 'assets/css/product-card.css' ) ),
		)
	);
}
add_action( 'init', 'ks_origin_enqueue_block_styles' );

/**
 * Registers the optional `ksMobileImageId` attribute on `core/cover` for separate mobile art direction.
 *
 * @param array  $args       Block type registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified arguments.
 */
function ks_origin_register_cover_mobile_image_attribute( $args, $block_type ) {
	if ( 'core/cover' !== $block_type ) {
		return $args;
	}

	if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
		$args['attributes'] = array();
	}

	$args['attributes']['ksMobileImageId'] = array(
		'type'    => 'integer',
		'default' => 0,
	);

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_cover_mobile_image_attribute', 10, 2 );

/**
 * Wraps a Cover block's background `<img>` in a `<picture>` with a `< 600px` mobile `<source>`
 * when the merchant selects a separate mobile image in the Responsive panel.
 *
 * @param string $block_content Rendered Cover block HTML.
 * @param array  $block         Parsed block data.
 * @return string Updated HTML.
 */
function ks_origin_render_cover_mobile_image( $block_content, $block ) {
	if ( is_admin() || empty( $block['attrs']['ksMobileImageId'] ) ) {
		return $block_content;
	}

	if ( false === strpos( $block_content, 'wp-block-cover__image-background' ) ) {
		return $block_content;
	}

	$mobile_id  = (int) $block['attrs']['ksMobileImageId'];
	$mobile_url = wp_get_attachment_image_url( $mobile_id, 'full' );
	if ( ! $mobile_url ) {
		return $block_content;
	}

	$mobile_srcset = wp_get_attachment_image_srcset( $mobile_id, 'full' );
	$source_attr   = $mobile_srcset ? $mobile_srcset : $mobile_url;

	$source_tag = sprintf(
		'<source media="(max-width: 599px)" srcset="%s" sizes="100vw">',
		esc_attr( $source_attr )
	);

	return preg_replace(
		'/(<img\b[^>]*\bwp-block-cover__image-background\b[^>]*>)/',
		'<picture class="ks-cover-picture">' . $source_tag . '$1</picture>',
		$block_content,
		1
	);
}
add_filter( 'render_block_core/cover', 'ks_origin_render_cover_mobile_image', 10, 2 );

/**
 * Defers interactive-only overlay stylesheets so they do not block initial page rendering.
 *
 * Mirrors Shopify KS Origin's `lazy-styles.css` pattern for elements that start `hidden` until
 * triggered by the shopper (mobile menu, and upcoming cart and search drawers).
 *
 * @param string $html   Link tag HTML for the enqueued style.
 * @param string $handle Registered stylesheet handle.
 * @return string Modified link tag with `media="print"` + `onload` swap and `<noscript>` fallback.
 */
function ks_origin_defer_overlay_styles( $html, $handle ) {
	$deferred_handles = array(
		'ks-origin-header-lazy',
	);

	if ( is_admin() || ! in_array( $handle, $deferred_handles, true ) ) {
		return $html;
	}

	$deferred = str_replace(
		array( "media='all'", 'media="all"' ),
		array( "media='print' onload=\"this.media='all'\"", 'media="print" onload="this.media=\'all\'"' ),
		$html
	);

	if ( $deferred === $html ) {
		return $html;
	}

	return $deferred . '<noscript>' . $html . '</noscript>';
}
add_filter( 'style_loader_tag', 'ks_origin_defer_overlay_styles', 10, 2 );

/**
 * Registers front-end theme scripts.
 *
 * Registered on `init` because block templates render before `wp_enqueue_scripts` runs, and
 * render-time hooks enqueue each script only when its block/feature appears on the page.
 */
function ks_origin_register_scripts() {
	wp_register_script(
		'ks-origin-header-reveal',
		get_theme_file_uri( 'assets/js/header-reveal.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/header-reveal.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-megamenu',
		get_theme_file_uri( 'assets/js/megamenu.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/megamenu.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-mobile-menu',
		get_theme_file_uri( 'assets/js/mobile-menu.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/mobile-menu.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'init', 'ks_origin_register_scripts' );

/**
 * Loads the header reveal script only on pages that render a group with "Hide on scroll down" on.
 *
 * @param string $block_content Rendered block markup.
 * @param array  $block         Parsed block.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_header_reveal( $block_content, $block ) {
	$class_names = explode( ' ', $block['attrs']['className'] ?? '' );

	if ( in_array( 'ks-header-reveal', $class_names, true ) && 'sticky' === ( $block['attrs']['style']['position']['type'] ?? '' ) ) {
		wp_enqueue_script( 'ks-origin-header-reveal' );
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'ks_origin_enqueue_header_reveal', 10, 2 );

/**
 * Enqueues the theme's Site Editor controls.
 */
function ks_origin_enqueue_editor_assets() {
	wp_enqueue_script(
		'ks-origin-editor',
		get_theme_file_uri( 'assets/js/editor.js' ),
		array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/editor.js' ) ),
		array( 'in_footer' => true )
	);
	wp_set_script_translations( 'ks-origin-editor', 'ks-origin' );
}
add_action( 'enqueue_block_editor_assets', 'ks_origin_enqueue_editor_assets' );

/**
 * Preloads the font files used for body text and headings.
 *
 * WordPress prints theme.json and Font Library @font-face rules inline but never preloads the
 * files, so the browser only requests a font once it has parsed the CSS and laid out text.
 * Merchants choose the body and heading fonts in Styles > Typography, so resolve those choices
 * from global styles and preload the one file each needs for its regular (non-italic) weight.
 */
function ks_origin_preload_fonts() {
	foreach ( ks_origin_get_preload_font_urls() as $url ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( $url )
		);
	}
}
add_action( 'wp_head', 'ks_origin_preload_fonts', 1 );

/**
 * Returns the WOFF2 URLs for the body and heading fonts selected in global styles.
 *
 * @return string[] Unique font file URLs, at most one per role.
 */
function ks_origin_get_preload_font_urls() {
	$presets = array();
	foreach ( (array) wp_get_global_settings( array( 'typography', 'fontFamilies' ) ) as $origin_presets ) {
		foreach ( (array) $origin_presets as $preset ) {
			if ( isset( $preset['slug'] ) ) {
				$presets[ $preset['slug'] ] = $preset;
			}
		}
	}

	$body_slug    = ks_origin_get_font_preset_slug( wp_get_global_styles( array( 'typography', 'fontFamily' ) ) );
	$heading_slug = ks_origin_get_font_preset_slug( wp_get_global_styles( array( 'elements', 'heading', 'typography', 'fontFamily' ) ) );

	// Headings inherit the body font when no heading font is set.
	$roles = array(
		array( $body_slug, wp_get_global_styles( array( 'typography', 'fontWeight' ) ) ),
		array( $heading_slug ? $heading_slug : $body_slug, wp_get_global_styles( array( 'elements', 'heading', 'typography', 'fontWeight' ) ) ),
	);

	$urls = array();
	foreach ( $roles as list( $slug, $weight ) ) {
		if ( ! $slug || empty( $presets[ $slug ]['fontFace'] ) ) {
			continue; // System fonts have no files to preload.
		}

		$url = ks_origin_find_font_face_url( $presets[ $slug ]['fontFace'], is_numeric( $weight ) ? (int) $weight : 400 );
		if ( $url ) {
			$urls[] = $url;
		}
	}

	return array_values( array_unique( $urls ) );
}

/**
 * Extracts a font family preset slug from a global styles value.
 *
 * Global styles store presets as `var:preset|font-family|<slug>` or as the resolved
 * `var(--wp--preset--font-family--<slug>)` CSS variable.
 *
 * @param mixed $value Global styles font family value.
 * @return string Preset slug, or an empty string for custom values.
 */
function ks_origin_get_font_preset_slug( $value ) {
	if ( is_string( $value ) && preg_match( '/font-family(?:\||--)([a-z0-9-]+)/', $value, $matches ) ) {
		return $matches[1];
	}

	return '';
}

/**
 * Finds the WOFF2 file of a font face list that renders the given weight in normal style.
 *
 * Faces split by unicode range (such as Latin and Latin Extended) only qualify when they
 * cover basic Latin, which every storefront page uses.
 *
 * @param array $font_faces Font face definitions from a font family preset.
 * @param int   $weight     Font weight to match.
 * @return string Font file URL, or an empty string when no face matches.
 */
function ks_origin_find_font_face_url( $font_faces, $weight ) {
	foreach ( $font_faces as $face ) {
		if ( isset( $face['fontStyle'] ) && 'normal' !== $face['fontStyle'] ) {
			continue;
		}

		if ( ! empty( $face['unicodeRange'] ) && false === stripos( $face['unicodeRange'], 'U+0000-00FF' ) ) {
			continue;
		}

		// Font weights are a single value ("400", "bold") or a variable range ("200 800").
		$range = explode( ' ', trim( strtr( (string) ( $face['fontWeight'] ?? '400' ), array( 'normal' => '400', 'bold' => '700' ) ) ) );
		if ( $weight < (int) $range[0] || $weight > (int) end( $range ) ) {
			continue;
		}

		foreach ( (array) $face['src'] as $src ) {
			if ( '.woff2' === substr( (string) wp_parse_url( $src, PHP_URL_PATH ), -6 ) ) {
				return str_starts_with( $src, 'file:./' ) ? get_theme_file_uri( substr( $src, 7 ) ) : $src;
			}
		}
	}

	return '';
}

/**
 * Registers theme-owned dynamic blocks.
 *
 * `ks-origin/search-button`, `ks-origin/account-button`, and `ks-origin/cart-button` own the
 * header icon triggers so the Site Editor and storefront render the same KS Origin icon set while
 * staying editable in the header template part.
 */
function ks_origin_register_blocks() {
	register_block_type(
		'ks-origin/search-button',
		array(
			'title'           => __( 'Search Button', 'ks-origin' ),
			'category'        => 'theme',
			'description'     => __( 'Displays the KS Origin search button that opens the search drawer.', 'ks-origin' ),
			'render_callback' => 'ks_origin_render_search_button',
		)
	);

	register_block_type(
		'ks-origin/account-button',
		array(
			'title'           => __( 'Account Button', 'ks-origin' ),
			'category'        => 'woocommerce',
			'description'     => __( 'Displays the KS Origin account icon linking to the My Account page.', 'ks-origin' ),
			'render_callback' => 'ks_origin_render_account_button',
		)
	);

	register_block_type(
		'ks-origin/cart-button',
		array(
			'title'           => __( 'Cart Button', 'ks-origin' ),
			'category'        => 'woocommerce',
			'description'     => __( 'Displays the KS Origin cart button with a live item count badge.', 'ks-origin' ),
			'attributes'      => array(
				'icon' => array(
					'type'    => 'string',
					'default' => 'bag',
					'enum'    => array( 'bag', 'cart' ),
				),
			),
			'render_callback' => 'ks_origin_render_cart_button',
		)
	);
}
add_action( 'init', 'ks_origin_register_blocks' );

/**
 * Suppresses WooCommerce's auto-injected Customer Account and Mini-Cart blocks in the header.
 *
 * WooCommerce uses the Block Hooks API to insert `woocommerce/customer-account` and
 * `woocommerce/mini-cart` after `core/navigation` whenever a header template part omits them.
 * KS Origin provides its own header icon blocks instead, so prevent duplicate injections while
 * keeping WooCommerce's blocks available if added manually.
 *
 * @param string[] $hooked_block_types List of hooked block types.
 * @return string[] Filtered list without WooCommerce's auto-hooked header blocks.
 */
function ks_origin_unhook_wc_header_blocks( $hooked_block_types ) {
	return array_values(
		array_diff(
			$hooked_block_types,
			array(
				'woocommerce/customer-account',
				'woocommerce/mini-cart',
			)
		)
	);
}
add_filter( 'hooked_block_types', 'ks_origin_unhook_wc_header_blocks', 20 );

/**
 * Renders the header search button with the KS Origin search icon.
 *
 * Links to the search results URL as a no-JS fallback, with drawer toggle attributes for the
 * search drawer script to enhance.
 *
 * @return string Rendered block markup.
 */
function ks_origin_render_search_button() {
	$search_url = function_exists( 'WC' )
		? add_query_arg(
			array(
				's'         => '',
				'post_type' => 'product',
			),
			home_url( '/' )
		)
		: add_query_arg( 's', '', home_url( '/' ) );

	$icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="9" cy="9" r="4.75" stroke="currentColor" stroke-width="1.5"/><path d="m12.5 12.5 3.25 3.25" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';

	return sprintf(
		'<div class="wp-block-ks-origin-search-button"><a class="ks-header-icon-button ks-search-button" href="%1$s" aria-label="%2$s" data-ks-search-toggle aria-controls="ks-search-drawer" aria-expanded="false" aria-haspopup="dialog">%3$s</a></div>',
		esc_url( $search_url ),
		esc_attr__( 'Search', 'ks-origin' ),
		$icon
	);
}

/**
 * Renders the header account button with the KS Origin account icon.
 *
 * @return string Rendered block markup, or an empty string when WooCommerce is inactive.
 */
function ks_origin_render_account_button() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return '';
	}

	$account_url = wc_get_page_permalink( 'myaccount' );
	if ( ! $account_url ) {
		$account_url = wp_login_url();
	}

	$label = is_user_logged_in()
		? __( 'My account', 'ks-origin' )
		: __( 'Log in', 'ks-origin' );

	$icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="6.5" r="2.75" stroke="currentColor" stroke-width="1.5"/><path d="m5.172 14.591-.437.786a.588.588 0 0 0 .514.873h9.502a.588.588 0 0 0 .514-.873l-.437-.786a5.523 5.523 0 0 0-9.656 0" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';

	return sprintf(
		'<div class="wp-block-ks-origin-account-button"><a class="ks-header-icon-button ks-account-button" href="%1$s" aria-label="%2$s">%3$s</a></div>',
		esc_url( $account_url ),
		esc_attr( $label ),
		$icon
	);
}

/**
 * Renders the header cart button with the chosen KS Origin icon and live item count badge.
 *
 * Links directly to the Cart page as a no-JS fallback (and on Cart/Checkout pages), while adding
 * drawer toggle attributes on other storefront pages for the cart drawer script to enhance.
 *
 * @param array $attributes Block attributes.
 * @return string Rendered block markup, or an empty string when WooCommerce is inactive.
 */
function ks_origin_render_cart_button( $attributes = array() ) {
	if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_cart_url' ) ) {
		return '';
	}

	$count          = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url       = wc_get_cart_url();
	$is_cart_screen = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
	$icon_style     = isset( $attributes['icon'] ) && 'cart' === $attributes['icon'] ? 'cart' : 'bag';

	$icons = array(
		'bag'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M3.392 6.875h13.216v8.016c0 .567-.224 1.112-.624 1.513-.4.402-.941.627-1.506.627H5.522a2.13 2.13 0 0 1-1.506-.627 2.15 2.15 0 0 1-.624-1.513zM8.818 2.969h2.333c.618 0 1.211.247 1.649.686a2.35 2.35 0 0 1 .683 1.658v1.562H6.486V5.313c0-.622.246-1.218.683-1.658a2.33 2.33 0 0 1 1.65-.686" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>',
		'cart' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" class="ks-header-icon-button__icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 3.75h2.083l1.75 7.875a1.5 1.5 0 0 0 1.464 1.175h6.636a1.5 1.5 0 0 0 1.454-1.136l1.113-4.454H5.35" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/><circle cx="8" cy="16.25" r="1.125" stroke="currentColor" stroke-width="1.5"/><circle cx="14.5" cy="16.25" r="1.125" stroke="currentColor" stroke-width="1.5"/></svg>',
	);

	$label = $count > 0
		? sprintf(
			/* translators: %d: number of items in the cart. */
			_n( 'Cart (%d item)', 'Cart (%d items)', $count, 'ks-origin' ),
			$count
		)
		: __( 'Cart', 'ks-origin' );

	$drawer_attrs = $is_cart_screen
		? ''
		: ' data-ks-cart-toggle aria-controls="ks-cart-drawer" aria-expanded="false" aria-haspopup="dialog"';

	$badge_hidden = 0 === $count ? ' hidden' : '';

	return sprintf(
		'<div class="wp-block-ks-origin-cart-button"><a class="ks-header-icon-button ks-cart-button" href="%1$s" aria-label="%2$s"%3$s>%4$s<span class="ks-cart-count-badge" data-ks-cart-count="%5$d"%6$s>%5$d</span></a></div>',
		esc_url( $cart_url ),
		esc_attr( $label ),
		$drawer_attrs,
		$icons[ $icon_style ],
		$count,
		$badge_hidden
	);
}

/**
 * Registers theme block styles.
 *
 * "Mega menu" turns a top-level Navigation Submenu into a full-width panel on desktop, with its
 * second-level items as column headings and their children as links (styled in style.css).
 */
function ks_origin_register_block_styles() {
	register_block_style(
		'core/navigation-submenu',
		array(
			'name'  => 'mega-menu',
			'label' => __( 'Mega menu', 'ks-origin' ),
		)
	);
}
add_action( 'init', 'ks_origin_register_block_styles' );

/**
 * Marks direct child links of a Mega menu submenu via block context so they can render as image
 * cards on the storefront.
 *
 * Uses `render_block_context` instead of `render_block_data` because `core/navigation` renders
 * saved `wp_navigation` post inner blocks directly without running `render_block_data` on them.
 *
 * @param array         $context      Block context.
 * @param array         $parsed_block Parsed block data.
 * @param WP_Block|null $parent_block Direct parent block instance.
 * @return array Modified block context.
 */
function ks_origin_megamenu_link_context( $context, $parsed_block, $parent_block ) {
	if ( 'core/navigation' === ( $parsed_block['blockName'] ?? '' ) && $parent_block && 'core/group' === $parent_block->name ) {
		$parent_classes = explode( ' ', $parent_block->attributes['className'] ?? '' );
		if ( in_array( 'ks-header-inner', $parent_classes, true ) ) {
			$context['ksOriginHeaderNav'] = true;
		}
	}

	if ( ! $parent_block || 'core/navigation-submenu' !== $parent_block->name ) {
		return $context;
	}

	$class_names = explode( ' ', $parent_block->attributes['className'] ?? '' );
	if ( ! in_array( 'is-style-mega-menu', $class_names, true ) ) {
		return $context;
	}

	wp_enqueue_script( 'ks-origin-megamenu' );

	if ( 'core/navigation-link' === ( $parsed_block['blockName'] ?? '' ) && empty( $parsed_block['innerBlocks'] ) ) {
		$context['ksOriginMegaMenuCard'] = true;
	}

	return $context;
}
add_filter( 'render_block_context', 'ks_origin_megamenu_link_context', 10, 3 );

/**
 * Registers the optional `ksImageId` attribute and Mega menu context on `core/navigation-link`
 * so merchants can pick a custom Media Library image for Mega menu cards in the Site Editor.
 *
 * @param array  $args       Block registration arguments.
 * @param string $block_type Block type name.
 * @return array Modified registration arguments.
 */
function ks_origin_register_nav_link_image_attribute( $args, $block_type ) {
	if ( 'core/navigation' === $block_type ) {
		$args['uses_context']   = isset( $args['uses_context'] ) ? (array) $args['uses_context'] : array();
		$args['uses_context'][] = 'ksOriginHeaderNav';
		return $args;
	}

	if ( 'core/navigation-link' !== $block_type ) {
		return $args;
	}

	$args['attributes']['ksImageId'] = array(
		'type'    => 'integer',
		'default' => 0,
	);

	$args['uses_context']   = isset( $args['uses_context'] ) ? (array) $args['uses_context'] : array();
	$args['uses_context'][] = 'ksOriginMegaMenuCard';

	return $args;
}
add_filter( 'register_block_type_args', 'ks_origin_register_nav_link_image_attribute', 10, 2 );

/**
 * Resolves the attachment ID for a Mega menu leaf link.
 *
 * Uses the merchant's custom `ksImageId` when set, otherwise falls back to the WooCommerce product
 * category thumbnail or product featured image.
 *
 * @param array $attrs Navigation Link block attributes.
 * @return int Attachment ID, or 0 when no image applies.
 */
function ks_origin_get_megamenu_link_image_id( $attrs ) {
	if ( ! empty( $attrs['ksImageId'] ) ) {
		return (int) $attrs['ksImageId'];
	}

	$id   = isset( $attrs['id'] ) ? (int) $attrs['id'] : 0;
	$type = $attrs['type'] ?? '';

	if ( $id <= 0 ) {
		return 0;
	}

	if ( 'product_cat' === $type ) {
		return (int) get_term_meta( $id, 'thumbnail_id', true );
	}

	if ( 'product' === $type ) {
		return (int) get_post_thumbnail_id( $id );
	}

	return 0;
}

/**
 * Prepends the featured image inside level-2 Mega menu links that resolve to an image.
 *
 * @param string   $block_content Rendered Navigation Link markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with resolved context.
 * @return string Filtered block markup.
 */
function ks_origin_render_megamenu_image_link( $block_content, $block, $instance ) {
	if ( empty( $instance->context['ksOriginMegaMenuCard'] ) ) {
		return $block_content;
	}

	$image_id = ks_origin_get_megamenu_link_image_id( $block['attrs'] );
	if ( $image_id <= 0 ) {
		return $block_content;
	}

	$image_html = wp_get_attachment_image(
		$image_id,
		'medium_large',
		false,
		array(
			'alt'     => '',
			'loading' => 'lazy',
		)
	);

	if ( '' === $image_html ) {
		return $block_content;
	}

	$media = '<span class="ks-megamenu-image">' . $image_html . '</span>';

	return (string) preg_replace(
		'/(<a\b[^>]*\bclass=")([^"]*\bwp-block-navigation-item__content\b[^"]*)("[^>]*>)/',
		'$1$2 ks-megamenu-image-link$3' . $media,
		$block_content,
		1
	);
}
add_filter( 'render_block_core/navigation-link', 'ks_origin_render_megamenu_image_link', 10, 3 );

/**
 * Replaces the header Navigation block's mobile toggle icon with KS Origin's 3-line menu icon and
 * captures its resolved menu items so the KS Origin mobile drill-down drawer can render in the footer.
 *
 * @param string   $block_content Rendered Navigation block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with resolved context.
 * @return string Filtered block markup.
 */
function ks_origin_enhance_header_navigation( $block_content, $block, $instance ) {
	if ( empty( $instance->context['ksOriginHeaderNav'] ) || '' === trim( $block_content ) || ! class_exists( 'DOMDocument' ) ) {
		return $block_content;
	}

	$items = ks_origin_extract_mobile_nav_items( $block_content );
	if ( empty( $items ) ) {
		return $block_content;
	}

	$GLOBALS['ks_origin_mobile_menu_items'] = $items;
	wp_enqueue_script( 'ks-origin-mobile-menu' );

	$toggle_button = sprintf(
		'<button type="button" class="wp-block-navigation__responsive-container-open ks-mobile-menu-button" aria-controls="ks-mobile-menu-panel" aria-expanded="false" aria-haspopup="dialog" aria-label="%s" data-ks-mobile-menu-toggle><svg aria-hidden="true" class="ks-mobile-menu-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/><line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/></svg></button>',
		esc_attr__( 'Menu', 'ks-origin' )
	);

	return (string) preg_replace(
		'/<button\b[^>]*\bclass="[^"]*\bwp-block-navigation__responsive-container-open\b[^"]*"[^>]*>.*?<\/button>/s',
		$toggle_button,
		$block_content,
		1
	);
}
add_filter( 'render_block_core/navigation', 'ks_origin_enhance_header_navigation', 10, 3 );

/**
 * Extracts a recursive menu item tree from the rendered `core/navigation` container HTML.
 *
 * Parsing the rendered container preserves WordPress's resolved URLs, block bindings, fallback
 * page lists, and `current-menu-item` active states without duplicating menu resolution logic.
 *
 * @param string $block_content Rendered `core/navigation` HTML.
 * @return array List of menu item arrays (`label`, `url`, `current`, `active`, `target`, `rel`, `children`).
 */
function ks_origin_extract_mobile_nav_items( $block_content ) {
	$previous_errors = libxml_use_internal_errors( true );
	$dom             = new DOMDocument();
	$loaded          = $dom->loadHTML( '<?xml encoding="UTF-8">' . $block_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous_errors );

	if ( ! $loaded ) {
		return array();
	}

	$xpath = new DOMXPath( $dom );
	$lists = $xpath->query( '//ul[contains(concat(" ", normalize-space(@class), " "), " wp-block-navigation__container ")]' );
	if ( ! $lists || 0 === $lists->length ) {
		return array();
	}

	$root_ul = $lists->item( 0 );
	return $root_ul instanceof DOMElement ? ks_origin_parse_mobile_nav_ul( $root_ul ) : array();
}

/**
 * Recursively parses direct `<li>` elements of a navigation `<ul>` into mobile menu item arrays.
 *
 * @param DOMElement $ul Navigation list element.
 * @return array Parsed items.
 */
function ks_origin_parse_mobile_nav_ul( DOMElement $ul ) {
	$items = array();

	foreach ( $ul->childNodes as $child ) {
		if ( ! ( $child instanceof DOMElement ) || 'li' !== strtolower( $child->tagName ) ) {
			continue;
		}

		$content_el = null;
		$sub_ul     = null;

		foreach ( $child->childNodes as $node ) {
			if ( ! ( $node instanceof DOMElement ) ) {
				continue;
			}
			$tag   = strtolower( $node->tagName );
			$class = ' ' . $node->getAttribute( 'class' ) . ' ';

			if ( null === $content_el && in_array( $tag, array( 'a', 'button', 'span' ), true ) && ( false !== strpos( $class, ' wp-block-navigation-item__content ' ) || false !== strpos( $class, ' wp-block-pages-list__item__link ' ) ) ) {
				$content_el = $node;
			} elseif ( 'ul' === $tag ) {
				$sub_ul = $node;
			}
		}

		if ( ! $content_el ) {
			continue;
		}

		$label = trim( preg_replace( '/\s+/', ' ', $content_el->textContent ) );
		if ( '' === $label ) {
			continue;
		}

		$children     = $sub_ul ? ks_origin_parse_mobile_nav_ul( $sub_ul ) : array();
		$li_class     = ' ' . $child->getAttribute( 'class' ) . ' ';
		$is_current   = 'page' === $content_el->getAttribute( 'aria-current' );
		$is_active    = $is_current || false !== strpos( $li_class, ' current-menu-item ' );
		$child_active = false;

		foreach ( $children as $sub_item ) {
			if ( ! empty( $sub_item['active'] ) ) {
				$child_active = true;
				break;
			}
		}

		$items[] = array(
			'label'    => $label,
			'url'      => 'a' === strtolower( $content_el->tagName ) ? $content_el->getAttribute( 'href' ) : '',
			'current'  => $is_current,
			'active'   => $is_active || $child_active,
			'target'   => $content_el->getAttribute( 'target' ),
			'rel'      => $content_el->getAttribute( 'rel' ),
			'children' => $children,
		);
	}

	return $items;
}

/**
 * Outputs the KS Origin mobile drill-down menu drawer in the footer when header nav items exist.
 */
function ks_origin_render_mobile_menu() {
	$items = $GLOBALS['ks_origin_mobile_menu_items'] ?? array();
	if ( empty( $items ) ) {
		return;
	}
	?>
	<div class="ks-mobile-menu" data-ks-mobile-menu>
		<div class="ks-mobile-menu-backdrop" data-ks-mobile-menu-backdrop aria-hidden="true" hidden></div>
		<nav id="ks-mobile-menu-panel" class="ks-mobile-menu-panel" data-ks-mobile-menu-panel aria-label="<?php esc_attr_e( 'Mobile navigation', 'ks-origin' ); ?>" hidden>
			<div class="ks-mobile-menu-body">
				<ul class="ks-mobile-menu-list">
					<?php echo ks_origin_render_mobile_menu_items( $items, 'ks-mobile-submenu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside ks_origin_render_mobile_menu_items(). ?>
				</ul>
			</div>
		</nav>
	</div>
	<?php
}
add_action( 'wp_footer', 'ks_origin_render_mobile_menu' );

/**
 * Recursively renders `<li>` items and slide-in drill-down submenus for the KS Origin mobile menu.
 *
 * @param array  $items     Parsed menu items.
 * @param string $id_prefix Unique ID prefix for nested `aria-controls` submenu lists.
 * @return string Escaped HTML markup.
 */
function ks_origin_render_mobile_menu_items( $items, $id_prefix ) {
	$arrow_right = '<svg aria-hidden="true" class="ks-mobile-menu-arrow" width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
	$arrow_left  = '<svg aria-hidden="true" class="ks-mobile-menu-arrow" width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M16 10H5m4-4-4 4 4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
	$html        = '';

	foreach ( $items as $index => $item ) {
		$active_class = ! empty( $item['active'] ) ? ' is-active' : '';
		$html        .= '<li>';

		if ( empty( $item['children'] ) ) {
			$extra_attrs = '';
			if ( ! empty( $item['current'] ) ) {
				$extra_attrs .= ' aria-current="page"';
			}
			if ( ! empty( $item['target'] ) ) {
				$extra_attrs .= ' target="' . esc_attr( $item['target'] ) . '"';
			}
			if ( ! empty( $item['rel'] ) ) {
				$extra_attrs .= ' rel="' . esc_attr( $item['rel'] ) . '"';
			}

			$html .= sprintf(
				'<a class="ks-mobile-menu-link%1$s" href="%2$s"%3$s>%4$s</a>',
				$active_class,
				esc_url( $item['url'] ? $item['url'] : '#' ),
				$extra_attrs,
				esc_html( $item['label'] )
			);
		} else {
			$submenu_id = sprintf( '%s-%d', $id_prefix, $index + 1 );
			$back_label = sprintf(
				/* translators: %s: parent submenu title. */
				__( 'Back to %s', 'ks-origin' ),
				$item['label']
			);

			$html .= sprintf(
				'<button class="ks-mobile-menu-link%1$s" type="button" aria-controls="%2$s" aria-expanded="false" data-ks-submenu-toggle><span>%3$s</span>%4$s</button>',
				$active_class,
				esc_attr( $submenu_id ),
				esc_html( $item['label'] ),
				$arrow_right
			);

			$html .= sprintf(
				'<ul id="%1$s" class="ks-mobile-menu-submenu" hidden><li><button class="ks-mobile-menu-link ks-mobile-menu-back" type="button" data-ks-submenu-back aria-label="%2$s">%3$s<span>%4$s</span></button></li>%5$s</ul>',
				esc_attr( $submenu_id ),
				esc_attr( $back_label ),
				$arrow_left,
				esc_html( $item['label'] ),
				ks_origin_render_mobile_menu_items( $item['children'], $submenu_id )
			);
		}

		$html .= '</li>';
	}

	return $html;
}

/**
 * Registers the KS Origin block pattern category.
 */
function ks_origin_register_pattern_categories() {
	register_block_pattern_category(
		'ks-origin',
		array(
			'label' => __( 'KS Origin', 'ks-origin' ),
		)
	);
}
add_action( 'init', 'ks_origin_register_pattern_categories' );
