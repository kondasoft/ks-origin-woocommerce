<?php
/**
 * The theme's line icons, shared by the Icon block and blocks with an icon setting.
 *
 * The storefront renders each chosen icon as inline SVG, so a page carries only the icons it uses;
 * the Site Editor receives the same set through `assets/js/editor/icons.js`. Icons draw with the
 * text color (`currentColor`).
 */

/**
 * Lists the icons in the order the editor offers them.
 *
 * @return array<string, array{label: string, viewBox: string, body: string}> Icons keyed by name.
 */
function ks_origin_get_icons() {
	static $icons = null;
	if ( null !== $icons ) {
		return $icons;
	}

	$icons = array(
		'share'        => array(
			'label' => __( 'Share', 'ks-origin' ),
			'body'  => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.82 3.98M15.41 6.51 8.59 10.49"/>',
		),
		'truck'        => array(
			'label' => __( 'Shipping', 'ks-origin' ),
			'body'  => '<path d="M10 17h4V5H2v12h3m15 0h2v-5l-3-4h-5v9h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
		),
		'package'      => array(
			'label' => __( 'Package', 'ks-origin' ),
			'body'  => '<path d="m16.5 9.4-9-5.19M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="M3.27 6.96 12 12.01l8.73-5.05M12 22.08V12"/>',
		),
		'refresh'      => array(
			'label' => __( 'Returns', 'ks-origin' ),
			'body'  => '<path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5M4 13a8.1 8.1 0 0 0 15.5 2m.5 5v-5h-5"/>',
		),
		'return'       => array(
			'label' => __( 'Return arrow', 'ks-origin' ),
			'body'  => '<path d="m8 4-5 5 5 5M3 9h11a6 6 0 0 1 0 12h-3"/>',
		),
		'lock'         => array(
			'label' => __( 'Secure checkout', 'ks-origin' ),
			'body'  => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
		),
		'shield'       => array(
			'label' => __( 'Protection', 'ks-origin' ),
			'body'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
		),
		'credit-card'  => array(
			'label' => __( 'Payment', 'ks-origin' ),
			'body'  => '<rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>',
		),
		'award'        => array(
			'label' => __( 'Warranty', 'ks-origin' ),
			'body'  => '<circle cx="12" cy="8" r="7"/><path d="m8.21 13.89-1.21 8 5-3 5 3-1.21-8"/>',
		),
		'gift'         => array(
			'label' => __( 'Gift', 'ks-origin' ),
			'body'  => '<path d="M20 12v10H4V12M2 7h20v5H2Z"/><path d="M12 22V7m0 0H7.5A2.5 2.5 0 1 1 10 4.5C10 7 12 7 12 7Zm0 0h4.5A2.5 2.5 0 1 0 14 4.5C14 7 12 7 12 7Z"/>',
		),
		'tag'          => array(
			'label' => __( 'Offer', 'ks-origin' ),
			'body'  => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><path d="M7 7h.01"/>',
		),
		'heart'        => array(
			'label'   => __( 'Heart', 'ks-origin' ),
			'viewBox' => '0 0 20 20',
			'body'    => '<path d="M10 17 3.5 10.5C-1 6 5.5 0 10 5c4.5-5 11 1 6.5 5.5Z"/>',
		),
		'star-outline' => array(
			'label' => __( 'Star', 'ks-origin' ),
			'body'  => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01Z"/>',
		),
		'clock'        => array(
			'label' => __( 'Clock', 'ks-origin' ),
			'body'  => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		),
		'map-pin'      => array(
			'label' => __( 'Store location', 'ks-origin' ),
			'body'  => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0Z"/><circle cx="12" cy="10" r="3"/>',
		),
		'phone'        => array(
			'label' => __( 'Phone', 'ks-origin' ),
			'body'  => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z"/>',
		),
		'mail'         => array(
			'label' => __( 'Email', 'ks-origin' ),
			'body'  => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2Z"/><path d="m22 6-10 7L2 6"/>',
		),
		'help-circle'  => array(
			'label' => __( 'Help', 'ks-origin' ),
			'body'  => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 1 1 5.83 1c0 2-3 2-3 4m.08 4h.01"/>',
		),
		'file-text'    => array(
			'label' => __( 'Document', 'ks-origin' ),
			'body'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8ZM14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
		),
		'list'         => array(
			'label' => __( 'List', 'ks-origin' ),
			'body'  => '<path d="M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1"/>',
		),
		'ruler'        => array(
			'label' => __( 'Ruler', 'ks-origin' ),
			'body'  => '<g transform="rotate(45 12 12)"><path d="m16 2 6 6L8 22l-6-6Zm-8.5 8.5 2 2m1-5 2 2m1-5 2 2m-11 7 2 2"/></g>',
		),
	);

	foreach ( $icons as $name => $icon ) {
		$icons[ $name ]['viewBox'] = $icon['viewBox'] ?? '0 0 24 24';
	}

	return $icons;
}

/**
 * Icon names a block attribute accepts: `none`, the theme's icons, and `custom` (an uploaded image).
 *
 * @return string[]
 */
function ks_origin_get_icon_names() {
	return array_merge( array( 'none' ), array_keys( ks_origin_get_icons() ), array( 'custom' ) );
}

/**
 * Renders a block's icon setting: a theme icon by name, or the uploaded image when it is `custom`.
 *
 * @param string $name     Icon name, `custom`, or `none`.
 * @param int    $image_id Attachment ID used when `$name` is `custom`.
 * @param string $class    Extra classes for the icon element.
 * @return string Icon markup, or an empty string.
 */
function ks_origin_render_icon( $name, $image_id = 0, $class = '' ) {
	return 'custom' === $name ? ks_origin_get_custom_icon( (int) $image_id, $class ) : ks_origin_get_icon( $name, $class );
}

/**
 * Registers the Icon block used in Storefront Benefits.
 */
function ks_origin_register_icon_block() {
	register_block_type(
		'ks-origin/icon',
		array(
			'api_version'     => 3,
			'title'           => __( 'Icon (KS Origin)', 'ks-origin' ),
			'category'        => 'design',
			'supports'        => array( 'html' => false ),
			'attributes'      => array(
				'icon'    => array(
					'type'    => 'string',
					'default' => 'package',
					'enum'    => ks_origin_get_icon_names(),
					'role'    => 'content',
				),
				'imageId' => array(
					'type' => 'number',
					'role' => 'content',
				),
			),
			'render_callback' => 'ks_origin_render_icon_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_icon_block' );

/**
 * Renders the selected icon with the block wrapper used for layout and styles.
 *
 * @param array $attributes Block attributes.
 * @return string Icon markup.
 */
function ks_origin_render_icon_block( $attributes ) {
	$icon = ks_origin_render_icon( $attributes['icon'], $attributes['imageId'] ?? 0 );

	return '' === $icon ? '' : sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $icon );
}

/**
 * Renders one icon as decorative inline SVG.
 *
 * @param string $name  Icon name from ks_origin_get_icons().
 * @param string $class Extra classes for the `<svg>`.
 * @return string SVG markup, or an empty string for `none` or an unknown name.
 */
function ks_origin_get_icon( $name, $class = '' ) {
	$icons = ks_origin_get_icons();
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	// The icon bodies are fixed theme markup, so they are printed as is (wp_kses_post() would strip SVG).
	return sprintf(
		'<svg class="%1$s" xmlns="http://www.w3.org/2000/svg" viewBox="%2$s" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( trim( 'ks-icon ' . $class ) ),
		esc_attr( $icons[ $name ]['viewBox'] ),
		$icons[ $name ]['body']
	);
}

/**
 * Renders an uploaded icon. An SVG is inlined, cleaned, and recolored to the text color, like the
 * Shopify reference's `data-transform-svg-inline` images, but on the server: no extra request, no
 * script, and no black flash before it changes color. Other images, and SVGs that can't be read from
 * disk (such as media offloaded to a CDN), render as a plain `<img>`.
 *
 * WordPress doesn't accept SVG uploads on its own; merchants enable them with a plugin such as Safe
 * SVG. The theme doesn't, because untrusted SVG is a script risk.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $class         Extra classes for the icon element.
 * @return string Icon markup, or an empty string when the attachment isn't an image.
 */
function ks_origin_get_custom_icon( $attachment_id, $class = '' ) {
	$mime = $attachment_id ? (string) get_post_mime_type( $attachment_id ) : '';
	if ( ! str_starts_with( $mime, 'image/' ) ) {
		return '';
	}

	$class = trim( 'ks-icon ks-icon-custom ' . $class );
	$alt   = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

	if ( 'image/svg+xml' === $mime ) {
		$svg = ks_origin_get_inline_svg( $attachment_id );
		if ( '' !== $svg ) {
			$tags = new WP_HTML_Tag_Processor( $svg );
			$tags->next_tag();
			$tags->set_attribute( 'class', $class );
			$tags->set_attribute( 'focusable', 'false' );
			if ( '' === $alt ) {
				$tags->set_attribute( 'aria-hidden', 'true' );
			} else {
				$tags->set_attribute( 'role', 'img' );
				$tags->set_attribute( 'aria-label', $alt );
			}
			return $tags->get_updated_html();
		}

		$url = wp_get_attachment_url( $attachment_id );
		return $url ? sprintf( '<img class="%1$s" src="%2$s" alt="%3$s" loading="lazy" decoding="async">', esc_attr( $class ), esc_url( $url ), esc_attr( $alt ) ) : '';
	}

	// Icons show at 4rem at most, so the medium size covers high-density screens without cropping logos.
	return wp_get_attachment_image(
		$attachment_id,
		'medium',
		false,
		array(
			'class'   => $class,
			'alt'     => $alt,
			'loading' => 'lazy',
			'sizes'   => '8rem',
		)
	);
}

/**
 * Reads an uploaded SVG from disk and returns it cleaned and recolored, or an empty string.
 *
 * @param int $attachment_id SVG attachment ID.
 * @return string
 */
function ks_origin_get_inline_svg( $attachment_id ) {
	static $cache = array();
	if ( isset( $cache[ $attachment_id ] ) ) {
		return $cache[ $attachment_id ];
	}

	$file   = get_attached_file( $attachment_id );
	$markup = $file && is_readable( $file ) && filesize( $file ) <= 100 * KB_IN_BYTES ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload.

	$cache[ $attachment_id ] = '' === $markup ? '' : ks_origin_sanitize_svg( $markup );
	return $cache[ $attachment_id ];
}

/**
 * Keeps only SVG drawing markup and points its colors at `currentColor`.
 *
 * Anyone who can upload media (Authors, too) can supply the file, and inline SVG runs event
 * attributes such as `onload`, so the markup passes an allowlist first: shapes, groups, gradients,
 * clip paths, and masks, with no scripts, styles, links, `<use>`, `<image>`, or `on*` attributes.
 * Embedded `<style>` rules are dropped, so shapes colored only by a stylesheet draw in the text color.
 *
 * @param string $markup SVG file contents.
 * @return string Cleaned `<svg>` markup, or an empty string.
 */
function ks_origin_sanitize_svg( $markup ) {
	$start = stripos( $markup, '<svg' );
	$end   = strripos( $markup, '</svg>' );
	if ( false === $start || false === $end || $end < $start ) {
		return '';
	}

	$presentation = array_fill_keys(
		array( 'id', 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'clip-path', 'mask', 'opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'transform', 'vector-effect' ),
		true
	);
	$allowed      = array(
		'svg'            => $presentation + array( 'viewbox' => true, 'width' => true, 'height' => true, 'preserveaspectratio' => true, 'xmlns' => true ),
		'g'              => $presentation,
		'defs'           => array(),
		'title'          => array(),
		'desc'           => array(),
		'path'           => $presentation + array( 'd' => true, 'pathlength' => true ),
		'circle'         => $presentation + array( 'cx' => true, 'cy' => true, 'r' => true ),
		'ellipse'        => $presentation + array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ),
		'rect'           => $presentation + array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ),
		'line'           => $presentation + array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
		'polyline'       => $presentation + array( 'points' => true ),
		'polygon'        => $presentation + array( 'points' => true ),
		'clippath'       => $presentation + array( 'clippathunits' => true ),
		'mask'           => $presentation + array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'maskunits' => true, 'maskcontentunits' => true ),
		'lineargradient' => array( 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'gradientunits' => true, 'gradienttransform' => true ),
		'radialgradient' => array( 'id' => true, 'cx' => true, 'cy' => true, 'r' => true, 'fx' => true, 'fy' => true, 'gradientunits' => true, 'gradienttransform' => true ),
		'stop'           => array( 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ),
	);

	// wp_kses() removes disallowed tags but keeps their text, so drop these elements whole first.
	$svg = preg_replace( '#<(script|style|foreignObject|title)\b.*?</\1\s*>|<!\[CDATA\[.*?\]\]>#is', '', substr( $markup, $start, $end - $start + 6 ) );
	$svg = trim( wp_kses( (string) $svg, $allowed, array() ) );
	if ( ! str_starts_with( strtolower( $svg ), '<svg' ) ) {
		return '';
	}

	$tags       = new WP_HTML_Tag_Processor( $svg );
	$root       = true;
	$mask_depth = 0;
	while ( $tags->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
		// A mask's colors set what shows through (white shows, black hides), so they stay as drawn.
		if ( 'MASK' === $tags->get_tag() ) {
			$mask_depth += $tags->is_tag_closer() ? -1 : 1;
			continue;
		}
		if ( $tags->is_tag_closer() || $mask_depth > 0 ) {
			continue;
		}

		if ( $root ) {
			$root = false;
			// Size the icon in CSS: keep the drawing area, drop the fixed size.
			$width  = (float) $tags->get_attribute( 'width' );
			$height = (float) $tags->get_attribute( 'height' );
			if ( null === $tags->get_attribute( 'viewBox' ) && $width > 0 && $height > 0 ) {
				$tags->set_attribute( 'viewBox', "0 0 $width $height" );
			}
			$tags->remove_attribute( 'width' );
			$tags->remove_attribute( 'height' );
			// Shapes with no fill of their own draw in black by default; draw them in the text color.
			if ( null === $tags->get_attribute( 'fill' ) ) {
				$tags->set_attribute( 'fill', 'currentColor' );
			}
		}

		foreach ( array( 'fill', 'stroke' ) as $attribute ) {
			$color = $tags->get_attribute( $attribute );
			if ( is_string( $color ) && '' !== trim( $color ) && 'none' !== strtolower( trim( $color ) ) ) {
				$tags->set_attribute( $attribute, 'currentColor' );
			}
		}
	}

	return $tags->get_updated_html();
}
