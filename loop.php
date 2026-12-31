<?php
defined( 'ABSPATH' ) || exit;
if ( is_404() ) {
	echo '<h1>' . esc_html__( 'Página não encontrada', 'convertion-wp-tema-base' ) . '</h1>';
	get_search_form();
	return;
}
if ( is_search() ) {
	echo '<h1>' . esc_html__( 'Resultados da pesquisa', 'convertion-wp-tema-base' ) . ' — ' . esc_html( get_search_query( false ) ) . '</h1>';
} elseif ( is_archive() ) {
	the_archive_title( '<h1>', '</h1>' );
	the_archive_description();
} elseif ( ! is_singular() ) {
	$blog = (int) get_option( 'page_for_posts' );
	echo '<h1>' . esc_html( $blog ? get_the_title( $blog ) : __( 'Publicações', 'convertion-wp-tema-base' ) ) . '</h1>';
}
if ( ! have_posts() ) {
	echo '<p>' . esc_html__( 'Nenhum resultado encontrado.', 'convertion-wp-tema-base' ) . '</p>';
	get_search_form();
}
while ( have_posts() ) :
	the_post();
	$title = get_the_title() ?: __( 'Sem título', 'convertion-wp-tema-base' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<?php if ( is_singular() ) : ?>
		<h1><?php echo esc_html( $title ); ?></h1>
	<?php else : ?>
		<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( $title ); ?></a></h2>
	<?php endif; ?>
	<?php
	if ( 'post' === get_post_type() ) {
		echo '<time datetime="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . esc_html( get_the_date() ) . '</time> ';
		the_author_posts_link();
		echo " · ";
		the_category( ', ' );
		the_tags( '<p>', ', ', '</p>' );
	}
	if ( ! post_password_required() ) {
		the_post_thumbnail( is_singular() ? 'large' : 'medium_large' );
	}
	if ( is_singular() ) {
		the_content();
		wp_link_pages();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	} else {
		the_excerpt();
	}
	?>
	</article>
	<?php
endwhile;
if ( ! is_singular() ) {
	the_posts_pagination();
}
