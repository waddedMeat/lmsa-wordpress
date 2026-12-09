<?php
/**
 * Fallback for posts, archives and search results.
 *
 * @package LMSA
 */

get_header();
get_template_part( 'template-parts/page-header' );
?>
<div class="wrap page-body">
	<div class="page-article">
		<?php if ( is_search() ) : ?>
			<div class="search-again"><?php get_search_form(); ?></div>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<?php if ( is_singular() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
						<p class="small post-date"><?php echo esc_html( get_the_date() ); ?></p>
						<?php if ( has_post_thumbnail() ) : ?>
							<figure class="page-featured"><?php the_post_thumbnail( 'large' ); ?></figure>
						<?php endif; ?>
						<div class="entry-content"><?php the_content(); ?></div>
						<?php edit_post_link( __( 'Edit', 'lmsa' ), '<p class="edit-link">', '</p>' ); ?>
						<?php
						if ( comments_open() || get_comments_number() ) {
							comments_template();
						}
						?>
					</article>
				<?php endwhile; ?>
			<?php else : ?>
				<ul class="post-list">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<li class="post-item">
							<p class="small"><?php echo esc_html( 'page' === get_post_type() ? __( 'Page', 'lmsa' ) : get_the_date() ); ?></p>
							<h2 class="post-item-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
						</li>
					<?php endwhile; ?>
				</ul>
				<?php
				the_posts_pagination(
					array(
						'prev_text' => __( 'Newer', 'lmsa' ),
						'next_text' => __( 'Older', 'lmsa' ),
					)
				);
				?>
			<?php endif; ?>
		<?php else : ?>
			<div class="card empty-state">
				<p><?php esc_html_e( 'Nothing matched. Try different words, or use the menu above.', 'lmsa' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
