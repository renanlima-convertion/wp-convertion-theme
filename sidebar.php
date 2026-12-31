<?php defined( 'ABSPATH' ) || exit; ?>
<aside aria-label="<?php esc_attr_e( 'Complementary content', 'convertion-base' ); ?>">
<?php
if ( ! cvtb_slot( 'sidebar' ) ) {
	cvtb_menu( 'sidebar_primary' );
	cvtb_menu( 'sidebar_secondary' );
	if ( is_active_sidebar( 'convertion-base-sidebar' ) ) {
		dynamic_sidebar( 'convertion-base-sidebar' );
	} elseif ( ! has_nav_menu( 'sidebar_primary' ) && ! has_nav_menu( 'sidebar_secondary' ) ) {
		get_search_form();
	}
}
?>
</aside>
