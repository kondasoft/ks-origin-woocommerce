<?php
/**
 * Core block stylesheet ownership.
 *
 * KS Origin writes its own storefront CSS instead of building on WordPress's default block styles,
 * the same way it replaces WooCommerce's stylesheets (see `inc/woocommerce.php`). On the front end
 * the theme removes the shared block library styles (`wp-block-library`), the per-block styles
 * (`wp-block-{name}`), and the template skip link styles. The essentials the theme still needs from
 * them, such as `.screen-reader-text` and text alignment classes, are rebuilt in `style.css`.
 *
 * Styles generated from theme.json and block settings stay: `global-styles`, `core-block-supports`,
 * and block style variations. So do behavior styles (image auto-sizes, Interactivity API router
 * animations). The Site Editor keeps core styles so its previews and controls still work.
 *
 * To restore a core stylesheet while a block is restyled, add its handle to the
 * `ks_origin_kept_core_block_styles` filter.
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

add_action( 'wp_print_styles', 'ks_origin_dequeue_core_block_styles', 1 );
add_action( 'wp_print_footer_scripts', 'ks_origin_dequeue_core_block_styles', 1 );
