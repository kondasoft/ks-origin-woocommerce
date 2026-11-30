<?php
/**
 * Front-end styles: WordPress's and WooCommerce's stylesheets, which the theme replaces.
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
 * `ks_origin_kept_woocommerce_styles` filter. The theme's own stylesheets are registered in
 * inc/assets.php.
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
 * Removes WooCommerce's classic stylesheets (woocommerce.css, -layout, -smallscreen).
 */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Dequeues the remaining WooCommerce front-end stylesheets before they print.
 *
 * Covers the block theme stylesheet and the WooCommerce Blocks styles. Block styles are enqueued
 * while the template renders, which in block themes happens before `wp_head`, so they are caught on
 * `wp_print_styles`; the `wp_footer` pass catches any late block styles.
 */
function ks_origin_dequeue_woocommerce_styles() {
	if ( is_admin() || ! defined( 'WC_PLUGIN_FILE' ) ) {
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
