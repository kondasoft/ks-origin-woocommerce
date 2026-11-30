<?php
/**
 * Theme setup, stylesheets, scripts, and font preloading.
 */

/**
 * Sets up theme defaults and registers support for WordPress features.
 */
function ks_origin_setup() {
	add_editor_style(
		array_merge(
			array(
				'style.css',
				'assets/css/forms.css',
				'assets/css/notices.css',
				'assets/css/header.css',
				'assets/css/collection.css',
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

	// Form controls appear site-wide (search, account, reviews, checkout), so load them on every page.
	wp_enqueue_style(
		'ks-origin-forms',
		get_theme_file_uri( 'assets/css/forms.css' ),
		array( 'ks-origin' ),
		filemtime( get_theme_file_path( 'assets/css/forms.css' ) )
	);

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

	// Collection header and toolbar layout: only on WooCommerce product archives and product search.
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
		wp_enqueue_style(
			'ks-origin-collection',
			get_theme_file_uri( 'assets/css/collection.css' ),
			array( 'ks-origin' ),
			filemtime( get_theme_file_path( 'assets/css/collection.css' ) )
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

/**
 * Removes WordPress's front-end emoji detection script and styles.
 *
 * Current browsers render emoji natively, so the script only adds an inline script, a request for
 * its loader, and the styles for the images it swaps in. Emoji in feeds and emails still become
 * images through WordPress's other emoji filters, and the admin keeps its emoji support.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Registers front-end theme scripts.
 *
 * Registered on `init` because block templates render before `wp_enqueue_scripts` runs, and
 * render-time hooks enqueue each script only when its block/feature appears on the page.
 */
function ks_origin_register_scripts() {
	wp_register_script(
		'ks-origin-sticky-header',
		get_theme_file_uri( 'assets/js/sticky-header.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/sticky-header.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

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

	wp_register_script(
		'ks-origin-dialog',
		get_theme_file_uri( 'assets/js/dialog.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/dialog.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-collapse',
		get_theme_file_uri( 'assets/js/collapse.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/collapse.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-price-range',
		get_theme_file_uri( 'assets/js/price-range.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/price-range.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-filters',
		get_theme_file_uri( 'assets/js/product-filters.js' ),
		array( 'ks-origin-price-range' ),
		filemtime( get_theme_file_path( 'assets/js/product-filters.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-price',
		get_theme_file_uri( 'assets/js/product-price.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-price.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_register_script(
		'ks-origin-product-gallery',
		get_theme_file_uri( 'assets/js/product-gallery.js' ),
		array(),
		filemtime( get_theme_file_path( 'assets/js/product-gallery.js' ) ),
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
 * Loads the script that publishes the sticky header's height (`--ks-sticky-header-height`) on pages
 * that render a sticky group, the header's sticky row.
 *
 * @param string $block_content Rendered block markup.
 * @param array  $block         Parsed block.
 * @return string Unchanged block markup.
 */
function ks_origin_enqueue_sticky_header( $block_content, $block ) {
	if ( 'sticky' === ( $block['attrs']['style']['position']['type'] ?? '' ) ) {
		wp_enqueue_script( 'ks-origin-sticky-header' );
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'ks_origin_enqueue_sticky_header', 10, 2 );

/**
 * Enqueues the theme's Site Editor scripts.
 */
function ks_origin_enqueue_editor_assets() {
	$scripts = array(
		'ks-origin-editor-header-reveal'  => array(
			'path' => 'assets/js/editor/header-reveal.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-header-blocks'  => array(
			'path' => 'assets/js/editor/header-blocks.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-megamenu'       => array(
			'path' => 'assets/js/editor/megamenu.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-cover'          => array(
			'path' => 'assets/js/editor/cover.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-button' => array(
			'path' => 'assets/js/editor/product-button.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-rating' => array(
			'path' => 'assets/js/editor/product-rating.js',
			'deps' => array( 'wp-core-data', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-category-image' => array(
			'path' => 'assets/js/editor/product-category-image.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-filters' => array(
			'path' => 'assets/js/editor/product-filters.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
		'ks-origin-editor-product-price' => array(
			'path' => 'assets/js/editor/product-price.js',
			'deps' => array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
		),
		'ks-origin-editor-product-gallery' => array(
			'path' => 'assets/js/editor/product-gallery.js',
			'deps' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		),
	);

	foreach ( $scripts as $handle => $script ) {
		wp_enqueue_script(
			$handle,
			get_theme_file_uri( $script['path'] ),
			$script['deps'],
			filemtime( get_theme_file_path( $script['path'] ) ),
			array( 'in_footer' => true )
		);
		wp_set_script_translations( $handle, 'ks-origin' );
	}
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
 * Logs the active theme name and version in the browser console, matching Shopify KS Origin.
 */
function ks_origin_print_theme_console_info() {
	$theme         = wp_get_theme();
	$theme_name    = $theme->get( 'Name' ) ? $theme->get( 'Name' ) : 'KS Origin';
	$theme_version = $theme->get( 'Version' );
	$version_part  = $theme_version ? ' v' . $theme_version : '';

	printf(
		'<script>console.info(%s,"background:#020617;color:#f9fafb;padding:2px 8px;border-radius:4px;font-weight:700;","font-weight:700;","","");</script>' . "\n",
		wp_json_encode( '%c' . $theme_name . ' theme%c' . $version_part . ' %cby KondaSoft%c https://kondasoft.com' )
	);
}
add_action( 'wp_footer', 'ks_origin_print_theme_console_info', 99 );
