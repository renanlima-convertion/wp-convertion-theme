<?php
defined( 'ABSPATH' ) || exit;
get_header();
$layout = cvtb_plan();
do_action( 'convertion_base_before_content' );
do_action( 'convertion_base_before_region', 'body', cvtb_context() );
?>
<div class="cv-wrap cv-grid cv-<?php echo esc_attr( $layout['width'] . ' cv-' . $layout['sidebar'] ); ?>">
<main id="conteudo" tabindex="-1">
<?php
convertion_base_render_region( 'site_main' );
if ( $layout['breadcrumb'] && ! is_front_page() && ! cvtb_slot( 'breadcrumbs' ) ) :
	?>
	<nav aria-label="<?php esc_attr_e( 'Caminho de navegação', 'convertion-wp-tema-base' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'convertion-wp-tema-base' ); ?></a>
	<span aria-current="page"><?php echo esc_html( wp_get_document_title() ); ?></span>
	</nav>
	<?php
endif;
cvtb_slot( 'hero' );
if ( ! cvtb_slot( 'content' ) ) {
	get_template_part( 'loop' );
}
?>
</main>
<?php
if ( 'none' !== $layout['sidebar'] ) {
	get_sidebar();
}
?>
</div>
<?php
do_action( 'convertion_base_after_region', 'body', cvtb_context() );
do_action( 'convertion_base_after_content' );
get_footer();
