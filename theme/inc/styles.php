<?php
/**
 * Front-end styles: the theme's stylesheets and font preloading, and the removal of WordPress's and
 * WooCommerce's stylesheets, which the theme replaces.
 *
 * KS Origin writes its own storefront CSS, like Shopify KS Origin owns all of its storefront CSS,
 * instead of building on the platform's default styles. Those are written for any theme and set
 * their own font sizes, borders, spacing, and colors with selectors strong enough to override the
 * theme, so on the front end the theme removes:
 *
 * - WordPress's shared block library styles (`wp-block-library`), the per-block styles
 *   (`wp-block-{name}`), and the template skip link styles. The essentials the theme still needs
 *   from them, such as `.screen-reader-text` and text alignment classes, are rebuilt in `style.css`.
 * - WooCommerce's classic stylesheets, its block theme stylesheet, and the WooCommerce Blocks
 *   styles (`wc-blocks-*` files and the inline per-block `woocommerce-*-style` handles).
 * - WordPress's default color, gradient, duotone, and shadow presets.
 *
 * Styles generated from theme.json and block settings stay: `global-styles`, `core-block-supports`,
 * and block style variations. So do behavior styles (image auto-sizes, Interactivity API router
 * animations). The Site Editor keeps the platform styles so its previews and controls still work.
 *
 * Unlike scripts (inc/scripts.php, which removes only a list), every platform stylesheet goes: a
 * block or WooCommerce feature the theme hasn't restyled yet renders unstyled. To restore a
 * stylesheet while it's restyled, add its handle to the `ks_origin_kept_core_block_styles` or
 * `ks_origin_kept_woocommerce_styles` filter.
 */

/*
 * Theme stylesheets
 */

/**
 * Loads the theme's stylesheets in the Site Editor, including every block stylesheet.
 */
function ks_origin_setup() {
	add_editor_style(
		array_merge(
			array(
				'style.css',
				'assets/css/forms.css',
				'assets/css/notices.css',
				'assets/css/header.css',
				'assets/css/footer.css',
				'assets/css/collection.css',
				'assets/css/order-confirmation.css',
				// Lays out the carousel preview of Product Template and Post Template.
				'assets/css/carousel.css',
				// The editor has no first paint to protect, so it loads the deferred overlay styles too.
				'assets/css/header-lazy.css',
				'assets/css/dialog-lazy.css',
				'assets/css/filters-lazy.css',
			),
			array_keys( ks_origin_get_block_stylesheets() )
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

	// Form controls appear site-wide (search, account, reviews, cart coupons), except on
	// WooCommerce's Block Checkout and Block Cart apps, which own and style their own React fields.
	if ( ! ks_origin_is_wc_block_cart_or_checkout() ) {
		wp_enqueue_style(
			'ks-origin-forms',
			get_theme_file_uri( 'assets/css/forms.css' ),
			array( 'ks-origin' ),
			filemtime( get_theme_file_path( 'assets/css/forms.css' ) )
		);
	}

	// Store notices appear inside and outside blocks (cart messages, account errors), so load them everywhere.
	wp_enqueue_style(
		'ks-origin-notices',
		get_theme_file_uri( 'assets/css/notices.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/notices.css' ) )
	);

	wp_enqueue_style(
		'ks-origin-header',
		get_theme_file_uri( 'assets/css/header.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/header.css' ) )
	);

	wp_enqueue_style(
		'ks-origin-footer',
		get_theme_file_uri( 'assets/css/footer.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/footer.css' ) )
	);

	// Collection header and toolbar layout: only on WooCommerce product archives and product search.
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
		wp_enqueue_style(
			'ks-origin-collection',
			get_theme_file_uri( 'assets/css/collection.css' ),
			array( 'ks-origin' ),
			filemtime( get_theme_file_path( 'assets/css/collection.css' ) )
		);
	}

	// My Account layout, navigation, auth forms, orders, and addresses: only on My Account endpoints.
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		wp_enqueue_style(
			'ks-origin-account',
			get_theme_file_uri( 'assets/css/account.css' ),
			array( 'ks-origin', 'ks-origin-forms' ),
			filemtime( get_theme_file_path( 'assets/css/account.css' ) )
		);
	}

	// Order Confirmation receipt layout, tables, and address cards: only on the order-received endpoint.
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		wp_enqueue_style(
			'ks-origin-order-confirmation',
			get_theme_file_uri( 'assets/css/order-confirmation.css' ),
			array( 'ks-origin', 'ks-origin-forms' ),
			filemtime( get_theme_file_path( 'assets/css/order-confirmation.css' ) )
		);
	}

	wp_enqueue_style(
		'ks-origin-header-lazy',
		get_theme_file_uri( 'assets/css/header-lazy.css' ),
		array( 'ks-origin-header' ),
		filemtime( get_theme_file_path( 'assets/css/header-lazy.css' ) )
	);
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_styles' );

/**
 * Registers feature-specific deferred stylesheets so render-time block hooks can enqueue them
 * only on pages that actually render the feature.
 */
function ks_origin_register_lazy_styles() {
	wp_register_style(
		'ks-origin-dialog-lazy',
		get_theme_file_uri( 'assets/css/dialog-lazy.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/dialog-lazy.css' ) )
	);

	wp_register_style(
		'ks-origin-filters-lazy',
		get_theme_file_uri( 'assets/css/filters-lazy.css' ),
		array( 'ks-origin-dialog-lazy' ),
		filemtime( get_theme_file_path( 'assets/css/filters-lazy.css' ) )
	);

	wp_register_style(
		'ks-origin-product-gallery-lazy',
		get_theme_file_uri( 'assets/css/product-gallery-lazy.css' ),
		array( 'ks-origin-dialog-lazy' ),
		filemtime( get_theme_file_path( 'assets/css/product-gallery-lazy.css' ) )
	);

	// Reuses the shared Cart block stylesheet deferred on non-cart pages for the Cart drawer.
	wp_register_style(
		'ks-origin-cart-lazy',
		get_theme_file_uri( 'assets/css/blocks/ks-origin/cart.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/blocks/ks-origin/cart.css' ) )
	);

	wp_register_style(
		'ks-origin-cart-drawer-lazy',
		get_theme_file_uri( 'assets/css/cart-drawer-lazy.css' ),
		array( 'ks-origin-dialog-lazy', 'ks-origin-cart-lazy' ),
		filemtime( get_theme_file_path( 'assets/css/cart-drawer-lazy.css' ) )
	);

	wp_register_style(
		'ks-origin-search-drawer-lazy',
		get_theme_file_uri( 'assets/css/search-drawer-lazy.css' ),
		array( 'ks-origin-dialog-lazy' ),
		filemtime( get_theme_file_path( 'assets/css/search-drawer-lazy.css' ) )
	);

	wp_register_style(
		'ks-origin-quick-view-lazy',
		get_theme_file_uri( 'assets/css/quick-view-lazy.css' ),
		array( 'ks-origin-dialog-lazy' ),
		filemtime( get_theme_file_path( 'assets/css/quick-view-lazy.css' ) )
	);

	// Above-the-fold feature stylesheet (not `-lazy`), enqueued only when `<ks-carousel>` renders.
	wp_register_style(
		'ks-origin-carousel',
		get_theme_file_uri( 'assets/css/carousel.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/carousel.css' ) )
	);
}
add_action( 'init', 'ks_origin_register_lazy_styles' );

/**
 * Lists the theme's per-block stylesheets: `assets/css/blocks/{namespace}/{block}.css` styles the
 * `{namespace}/{block}` block, such as `blocks/core/cover.css` for `core/cover`.
 *
 * Files from a child theme and the parent theme are merged, and get_theme_file_path() later
 * resolves each one, so a child theme can override or add a single block's stylesheet.
 *
 * @return array<string, string> Block names keyed by theme-relative stylesheet path.
 */
function ks_origin_get_block_stylesheets() {
	$stylesheets = array();

	foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $directory ) {
		foreach ( (array) glob( $directory . '/assets/css/blocks/*/*.css' ) as $file ) {
			$block_name               = basename( dirname( $file ) ) . '/' . basename( $file, '.css' );
			$relative                 = 'assets/css/blocks/' . $block_name . '.css';
			$stylesheets[ $relative ] = $block_name;
		}
	}

	ksort( $stylesheets );

	return $stylesheets;
}

/**
 * Loads each block stylesheet only on pages that render its block.
 *
 * Passing `path` allows WordPress to inline small block stylesheets directly into `<head>` instead
 * of adding an extra HTTP request.
 */
function ks_origin_enqueue_block_styles() {
	foreach ( ks_origin_get_block_stylesheets() as $relative => $block_name ) {
		wp_enqueue_block_style(
			$block_name,
			array(
				'handle' => 'ks-origin-block-' . str_replace( '/', '-', $block_name ),
				'src'    => get_theme_file_uri( $relative ),
				'path'   => get_theme_file_path( $relative ),
				'ver'    => filemtime( get_theme_file_path( $relative ) ),
			)
		);
	}
}
add_action( 'init', 'ks_origin_enqueue_block_styles' );

/**
 * Defers interactive-only overlay stylesheets (`ks-origin-*-lazy`) so they do not block initial
 * page rendering.
 *
 * Mirrors Shopify KS Origin's `lazy-styles.css` pattern for elements that start hidden until
 * triggered by the shopper (header menus, filter drawer, and upcoming cart/search drawers).
 *
 * @param string $html   Link tag HTML for the enqueued style.
 * @param string $handle Registered stylesheet handle.
 * @return string Modified link tag with `media="print"` + `onload` swap and `<noscript>` fallback.
 */
function ks_origin_defer_overlay_styles( $html, $handle ) {
	if ( is_admin() || ! str_starts_with( $handle, 'ks-origin-' ) || ! str_ends_with( $handle, '-lazy' ) ) {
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

/*
 * Fonts
 */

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

/*
 * WordPress and WooCommerce stylesheets
 */

/**
 * Dequeues WordPress's core block stylesheets on the front end before they print.
 *
 * Block themes render templates before `wp_head`, so per-block styles are already enqueued when
 * `wp_print_styles` runs. WordPress enqueues some styles again late in the page (`wp-block-library`
 * among them) and prints them through `print_late_styles()`, so a last pass runs on
 * `wp_print_footer_scripts` just before that.
 */
function ks_origin_dequeue_core_block_styles() {
	if ( is_admin() ) {
		return;
	}

	/**
	 * Filters the core block style handles the theme keeps on the front end.
	 *
	 * @param string[] $handles Style handles to keep, such as `wp-block-navigation`.
	 */
	$kept      = (array) apply_filters( 'ks_origin_kept_core_block_styles', array() );
	$wp_styles = wp_styles();

	foreach ( $wp_styles->queue as $handle ) {
		if ( ! in_array( $handle, $kept, true ) && ks_origin_is_core_block_style( $handle ) ) {
			wp_dequeue_style( $handle );
			continue;
		}

		// A kept style that lists a removed one as a dependency would print it anyway, as
		// `block-style-variation-styles` does with `wp-block-library`, so drop those dependencies.
		if ( isset( $wp_styles->registered[ $handle ] ) ) {
			$style       = $wp_styles->registered[ $handle ];
			$style->deps = array_values(
				array_filter(
					$style->deps,
					static fn( $dep ) => in_array( $dep, $kept, true ) || ! ks_origin_is_core_block_style( $dep )
				)
			);
		}
	}
}
add_action( 'wp_print_styles', 'ks_origin_dequeue_core_block_styles', 1 );
add_action( 'wp_print_footer_scripts', 'ks_origin_dequeue_core_block_styles', 1 );

/**
 * Whether a style handle is one of WordPress's core block stylesheets.
 *
 * @param string $handle Style handle.
 * @return bool True for `wp-block-library` and core `wp-block-{name}` styles.
 */
function ks_origin_is_core_block_style( $handle ) {
	$wp_styles = wp_styles();

	if ( ( 'wp-block-library' !== $handle && ! str_starts_with( $handle, 'wp-block-' ) ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
		return false;
	}

	// Only WordPress's own files (or src-less core handles), never a plugin's `wp-block-` handle.
	$src = (string) $wp_styles->registered[ $handle ]->src;

	return ! $src || str_starts_with( $src, includes_url() ) || str_starts_with( $src, '/wp-includes/' );
}

/**
 * Whether the current request renders WooCommerce's React Checkout or Cart block (as opposed to
 * KS Origin's `ks-origin/cart`, Order Confirmation, or a classic shortcode page).
 *
 * @return bool
 */
function ks_origin_is_wc_block_cart_or_checkout() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			return false;
		}

		return has_block( 'woocommerce/checkout' );
	}

	return function_exists( 'is_cart' ) && is_cart() && ! did_action( 'ks_origin_render_cart' ) && has_block( 'woocommerce/cart' );
}

/**
 * Whether the current request renders WooCommerce's own Checkout app or Cart block/shortcode
 * fallback (as opposed to KS Origin's `ks-origin/cart` block).
 *
 * On those screens, WooCommerce's stylesheets stay loaded so Checkout and the Cart fallback remain
 * properly styled out of the box.
 *
 * @return bool
 */
function ks_origin_keep_woocommerce_app_styles() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		// Order Confirmation renders server-side blocks that KS Origin styles in order-confirmation.css.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			return false;
		}

		return true;
	}

	return function_exists( 'is_cart' ) && is_cart() && ! did_action( 'ks_origin_render_cart' );
}

/**
 * Removes WooCommerce's classic stylesheets (woocommerce.css, -layout, -smallscreen) on storefront
 * pages and on Block Checkout / Block Cart pages. Classic stylesheets stay only when a classic
 * shortcode Cart or Checkout page is used (no `woocommerce/checkout`, `woocommerce/cart`, or
 * `ks-origin/cart` block).
 *
 * @param array $styles Classic WooCommerce stylesheets.
 * @return array
 */
function ks_origin_filter_woocommerce_classic_styles( $styles ) {
	if ( ! ks_origin_keep_woocommerce_app_styles() || ks_origin_is_wc_block_cart_or_checkout() ) {
		return array();
	}

	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'ks_origin_filter_woocommerce_classic_styles' );

/**
 * Dequeues the remaining WooCommerce front-end stylesheets before they print.
 *
 * Covers the block theme stylesheet and the WooCommerce Blocks styles. Block styles are enqueued
 * while the template renders, which in block themes happens before `wp_head`, so they are caught on
 * `wp_print_styles`; the `wp_footer` pass catches any late block styles.
 */
function ks_origin_dequeue_woocommerce_styles() {
	if ( is_admin() || ! defined( 'WC_PLUGIN_FILE' ) || ks_origin_keep_woocommerce_app_styles() ) {
		return;
	}

	/**
	 * Filters the WooCommerce style handles the theme keeps on the front end.
	 *
	 * `woocommerce-inline` stays by default: it applies the merchant's "Highlight required fields"
	 * checkout setting rather than visual design.
	 * Keep the Add to Cart + Options stylesheets until the theme styles their interactive controls.
	 *
	 * @param string[] $handles Style handles to keep.
	 */
	$kept      = (array) apply_filters(
		'ks_origin_kept_woocommerce_styles',
		array(
			'woocommerce-inline',
			'woocommerce-add-to-cart-with-options-style',
			'woocommerce-add-to-cart-with-options-grouped-product-item-style',
			'woocommerce-add-to-cart-with-options-grouped-product-item-selector-style',
			'woocommerce-add-to-cart-with-options-variation-selector-attribute-style',
			'woocommerce-add-to-cart-with-options-variation-selector-attribute-name-style',
		)
	);
	$wc_url    = plugins_url( '/', WC_PLUGIN_FILE );
	$wp_styles = wp_styles();

	foreach ( $wp_styles->queue as $handle ) {
		if ( in_array( $handle, $kept, true ) || ! isset( $wp_styles->registered[ $handle ] ) ) {
			continue;
		}

		$src = (string) $wp_styles->registered[ $handle ]->src;

		// WooCommerce files, or WooCommerce's src-less handles that only carry inline block CSS.
		$is_woocommerce = $src
			? str_starts_with( $src, $wc_url )
			: ( str_starts_with( $handle, 'woocommerce-' ) || str_starts_with( $handle, 'wc-blocks-' ) );

		if ( $is_woocommerce ) {
			wp_dequeue_style( $handle );
		}
	}
}
add_action( 'wp_print_styles', 'ks_origin_dequeue_woocommerce_styles', 1 );
add_action( 'wp_footer', 'ks_origin_dequeue_woocommerce_styles', 1 );

/**
 * Removes WordPress's default color palette, gradients, duotone filters, and shadows.
 *
 * theme.json `defaultPalette`, `defaultGradients`, `defaultDuotone`, and `shadow.defaultPresets`
 * only hide these presets from the editor; WordPress still prints their CSS variables and
 * `.has-*` classes on every page so content from other themes keeps its colors. KS Origin
 * offers only its own presets, so it removes them from core's default theme.json data.
 * Aspect ratios and button widths stay: they power the Image, Cover, and Button block options.
 *
 * @param WP_Theme_JSON_Data $theme_json Core's default theme.json data.
 * @return WP_Theme_JSON_Data Default data without those presets.
 */
function ks_origin_remove_default_presets( $theme_json ) {
	$data = $theme_json->get_data();

	unset(
		$data['settings']['color']['palette'],
		$data['settings']['color']['gradients'],
		$data['settings']['color']['duotone'],
		$data['settings']['shadow']['presets']
	);

	return new WP_Theme_JSON_Data( $data, 'default' );
}
add_filter( 'wp_theme_json_data_default', 'ks_origin_remove_default_presets' );
