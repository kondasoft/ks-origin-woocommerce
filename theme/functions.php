<?php

/**
 * Sets up theme defaults and registers support for WordPress features.
 */
function ks_origin_setup() {
	add_editor_style( 'style.css' );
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
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_styles' );

/**
 * Registers the header reveal script.
 *
 * Registered on `init` because block templates render before `wp_enqueue_scripts` runs, and
 * ks_origin_enqueue_header_reveal() enqueues it while the header renders.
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
		array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-element', 'wp-hooks', 'wp-i18n' ),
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
