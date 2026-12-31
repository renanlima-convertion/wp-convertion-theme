<?php
defined( "ABSPATH" ) || exit;
if ( post_password_required() ) { return; }
if ( have_comments() ) : ?>
<section id="comments" class="comments-area"><h2><?php esc_html_e( 'Comentários', 'convertion-wp-tema-base' ); ?></h2><ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true ) ); ?></ol><?php the_comments_navigation(); ?></section>
<?php endif; if ( comments_open() ) { comment_form(); }
