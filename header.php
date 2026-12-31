<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#conteudo"><?php esc_html_e( 'Ir para o conteúdo', 'convertion-wp-tema-base' ); ?></a>
<?php do_action( 'convertion_base_before_header' ); ?>
<?php do_action( 'convertion_base_before_region', 'navigation', cvtb_context() ); ?>
<header class="cv-wrap cv-top">
<?php
convertion_base_render_region( 'site_header' );
if ( ! cvtb_slot( 'navigation' ) ) {
	if ( has_custom_logo() ) {
		the_custom_logo();
	} else {
		printf( '<a class="cv-brand" href="%s">%s</a>', esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ?: __( 'Início', 'convertion-wp-tema-base' ) ) );
	}
	foreach ( array( 'header_primary', 'header_secondary', 'header_auxiliary', 'mobile_primary' ) as $menu ) {
		cvtb_menu( $menu );
	}
}
?>
</header>
<?php do_action( 'convertion_base_after_region', 'navigation', cvtb_context() ); ?>
<?php do_action( 'convertion_base_after_header' ); ?>
