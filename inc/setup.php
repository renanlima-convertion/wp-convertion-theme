<?php
/** Recursos nativos e pontos de extensao. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function convertion_base_setup() {
    load_theme_textdomain( 'convertion-base', CONVERTION_BASE_DIR . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 360, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'align-wide' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/css/editor.css' );
    register_nav_menus( array(
        'header_primary' => __( 'Primary navigation', 'convertion-base' ),
        'header_secondary' => __( 'Secondary navigation', 'convertion-base' ),
        'header_auxiliary' => __( 'Quick links', 'convertion-base' ),
        'mobile_primary' => __( 'Mobile navigation', 'convertion-base' ),
        'sidebar_primary' => __( 'Primary sidebar', 'convertion-base' ),
        'sidebar_secondary' => __( 'Secondary sidebar', 'convertion-base' ),
        'footer_primary' => __( 'Primary footer', 'convertion-base' ),
        'footer_secondary' => __( 'Secondary footer', 'convertion-base' ),
    ) );
}
add_action( 'after_setup_theme', 'convertion_base_setup' );

function convertion_base_content_width() {
    $GLOBALS['content_width'] = apply_filters( 'convertion_base_content_width', 760 );
}
add_action( 'after_setup_theme', 'convertion_base_content_width', 0 );

// Compatibilidade de leitura sem gravar configurações do protótipo.
function cvtb_legacy_locations( $locations ) {
	if ( is_array( $locations ) ) {
		foreach ( array( 'primary' => 'header_primary', 'footer' => 'footer_primary' ) as $old => $new ) {
			if ( ! isset( $locations[ $new ] ) && isset( $locations[ $old ] ) ) {
				$locations[ $new ] = $locations[ $old ];
			}
		}
	}
	return $locations;
}
add_filter( 'theme_mod_nav_menu_locations', 'cvtb_legacy_locations' );

function convertion_base_widgets() {
	register_sidebar( array(
		'name'          => __( 'Blog sidebar', 'convertion-base' ),
		'id'            => 'convertion-base-sidebar',
		'description'   => __( 'Widgets for the blog and article sidebar.', 'convertion-base' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	) );
}
add_action( 'widgets_init', 'convertion_base_widgets' );
