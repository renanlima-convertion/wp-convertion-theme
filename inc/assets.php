<?php
defined( 'ABSPATH' ) || exit;
function convertion_base_enqueue_assets() {
	wp_enqueue_style( 'convertion-base-layout', get_parent_theme_file_uri( 'style.css' ), array(), CONVERTION_BASE_VERSION );
	if ( is_child_theme() ) {
		wp_enqueue_style( 'convertion-base-child', get_stylesheet_uri(), array( 'convertion-base-layout' ), wp_get_theme()->get( 'Version' ) );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'convertion_base_enqueue_assets' );
