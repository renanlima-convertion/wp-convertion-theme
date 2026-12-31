<?php
defined( 'ABSPATH' ) || exit;
do_action( 'convertion_base_before_footer' );
do_action( 'convertion_base_before_region', 'footer', cvtb_context() );
?>
<footer class="cv-wrap cv-bottom">
<?php
convertion_base_render_region( 'site_footer' );
if ( ! cvtb_slot( 'footer' ) ) {
	echo esc_html( get_bloginfo( 'name' ) );
	cvtb_menu( 'footer_primary' );
	cvtb_menu( 'footer_secondary' );
}
?>
</footer>
<?php
do_action( 'convertion_base_after_region', 'footer', cvtb_context() );
do_action( 'convertion_base_after_footer' );
wp_footer();
?>
</body>
</html>
