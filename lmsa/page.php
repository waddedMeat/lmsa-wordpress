<?php
/**
 * Inner pages. Pages in a section get an "In this section" menu beside the content.
 *
 * @package LMSA
 */

get_header();

while ( have_posts() ) :
	the_post();
	$has_aside = lmsa_section_pages() || is_active_sidebar( 'primary-widget-area' ) || is_active_sidebar( 'secondary-widget-area' );
	?>
	<?php get_template_part( 'template-parts/page-header' ); ?>

	<div class="wrap page-body<?php echo $has_aside ? ' page-body--aside' : ''; ?>">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-article' ); ?>>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="page-featured"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>

			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page', 'lmsa' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php edit_post_link( __( 'Edit this page', 'lmsa' ), '<p class="edit-link">', '</p>' ); ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>

		<?php if ( $has_aside ) : ?>
			<aside class="page-aside" aria-label="<?php esc_attr_e( 'Section', 'lmsa' ); ?>">
				<?php get_template_part( 'template-parts/section-nav' ); ?>
				<?php dynamic_sidebar( 'primary-widget-area' ); ?>
				<?php dynamic_sidebar( 'secondary-widget-area' ); ?>
			</aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
