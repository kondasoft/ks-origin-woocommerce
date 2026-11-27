<?php
/**
 * Block pattern categories owned by KS Origin.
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
