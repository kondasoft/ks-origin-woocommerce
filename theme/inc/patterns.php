<?php
/**
 * Block pattern categories owned by KS Origin, and the block styles its patterns use.
 */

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

/**
 * Registers the Group block's "Outline" style: a card with a thin border in the theme's border
 * strength instead of a background (styled in blocks/core/group.css). The Contact page pattern uses it.
 */
function ks_origin_register_group_styles() {
	register_block_style(
		'core/group',
		array(
			'name'  => 'outline',
			'label' => __( 'Outline', 'ks-origin' ),
		)
	);
}
add_action( 'init', 'ks_origin_register_group_styles' );
