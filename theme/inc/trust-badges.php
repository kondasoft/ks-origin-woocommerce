<?php
/**
 * Trust badges block: a row or stack of icon-and-text badges, such as shipping, secure checkout, and
 * returns. Each badge is its own Trust badge block, so merchants add, remove, and reorder them.
 */

function ks_origin_register_trust_badges_blocks() {
	register_block_type(
		'ks-origin/trust-badges',
		array(
			'api_version'     => 3,
			'title'           => __( 'Trust badges (KS Origin)', 'ks-origin' ),
			'category'        => 'design',
			'supports'        => array(
				'html'       => false,
				'typography' => array( 'fontSize' => true ),
				'spacing'    => array(
					'margin'  => array( 'top', 'bottom' ),
					'padding' => array( 'top', 'bottom' ),
				),
			),
			'attributes'      => array(
				'layout'   => array(
					'type'    => 'string',
					'default' => 'horizontal',
					'enum'    => array( 'horizontal', 'vertical' ),
				),
				'iconSize' => array(
					'type'    => 'number',
					'default' => 24,
				),
			),
			'render_callback' => 'ks_origin_render_trust_badges_block',
		)
	);

	register_block_type(
		'ks-origin/trust-badge',
		array(
			'api_version'     => 3,
			'title'           => __( 'Trust badge (KS Origin)', 'ks-origin' ),
			'category'        => 'design',
			'parent'          => array( 'ks-origin/trust-badges' ),
			'supports'        => array(
				'html'     => false,
				'reusable' => false,
			),
			'attributes'      => array(
				'icon'    => array(
					'type'    => 'string',
					'default' => 'truck',
					'enum'    => ks_origin_get_icon_names(),
				),
				'imageId' => array( 'type' => 'number' ),
				'text'    => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'render_callback' => 'ks_origin_render_trust_badge_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_trust_badges_blocks' );

function ks_origin_render_trust_badges_block( $attributes, $content ) {
	// Every badge rendered empty, so leave no list and no block gap behind.
	if ( '' === trim( $content ) ) {
		return '';
	}

	// The icon size is set in pixels in the editor, like the Shopify reference, and output in rem.
	$icon_size = max( 16, min( 64, (float) $attributes['iconSize'] ) ) / 16;

	// `role="list"` keeps list semantics in Safari, which drops them when list markers are hidden.
	return sprintf(
		'<ul %1$s>%2$s</ul>',
		get_block_wrapper_attributes(
			array(
				'role'        => 'list',
				'data-layout' => $attributes['layout'],
				'style'       => '--ks-trust-badge-icon-size:' . $icon_size . 'rem',
			)
		),
		$content
	);
}

function ks_origin_render_trust_badge_block( $attributes ) {
	$icon = ks_origin_render_icon( $attributes['icon'], $attributes['imageId'] ?? 0 );
	$text = trim( wp_kses_post( $attributes['text'] ) );
	if ( '' === $icon && '' === $text ) {
		return '';
	}

	return sprintf(
		'<li %1$s>%2$s%3$s</li>',
		get_block_wrapper_attributes(),
		$icon,
		'' === $text ? '' : '<span class="ks-trust-badge-text">' . $text . '</span>'
	);
}
