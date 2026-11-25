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
