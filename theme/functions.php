<?php

function ks_origin_enqueue_styles() {
    wp_enqueue_style(
        'ks-origin',
        get_stylesheet_uri(),
        array(),
        filemtime( get_stylesheet_directory() . '/style.css' )
    );
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_styles' );
