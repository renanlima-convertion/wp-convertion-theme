<?php defined( 'ABSPATH' ) || exit; ?>
<aside aria-label="<?php esc_attr_e( 'Conteúdo complementar', 'convertion-wp-tema-base' ); ?>">
<?php
if ( ! cvtb_slot( 'sidebar' ) ) {
	cvtb_menu( 'sidebar_primary' );
	cvtb_menu( 'sidebar_secondary' );
	if ( ! has_nav_menu( 'sidebar_primary' ) && ! has_nav_menu( 'sidebar_secondary' ) ) {
		get_search_form();
	}
}
?>
</aside>
