<?php
/** Recursos nativos e pontos de extensao. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function convertion_base_setup() {
    load_theme_textdomain( 'convertion-wp-tema-base', CONVERTION_BASE_DIR . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 360, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'align-wide' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'assets/css/editor.css' );
    register_nav_menus( array(
        'header_primary' => __( 'Navegação principal', 'convertion-wp-tema-base' ),
        'header_secondary' => __( 'Navegação secundária', 'convertion-wp-tema-base' ),
        'header_auxiliary' => __( 'Atalhos', 'convertion-wp-tema-base' ),
        'mobile_primary' => __( 'Navegação móvel', 'convertion-wp-tema-base' ),
        'sidebar_primary' => __( 'Lateral principal', 'convertion-wp-tema-base' ),
        'sidebar_secondary' => __( 'Lateral secundária', 'convertion-wp-tema-base' ),
        'footer_primary' => __( 'Rodapé principal', 'convertion-wp-tema-base' ),
        'footer_secondary' => __( 'Rodapé secundário', 'convertion-wp-tema-base' ),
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
