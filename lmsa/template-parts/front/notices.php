<?php
/**
 * Home: the home page's own content, edited in the block editor ("From the club").
 *
 * @package LMSA
 */

if ( ! have_posts() ) {
	return;
}
the_post();

if ( '' === trim( wp_strip_all_tags( get_the_content(), true ) ) && ! has_shortcode( get_the_content(), 'imagely' ) && ! has_block( 'image' ) && ! has_block( 'gallery' ) ) {
	rewind_posts();
	return;
}
?>
<section class="section section--notices" aria-labelledby="notices-title">
	<div class="wrap">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Club news', 'lmsa' ); ?></p>
				<h2 class="section-title" id="notices-title"><?php esc_html_e( 'From the club', 'lmsa' ); ?></h2>
			</div>
			<a class="text-link" href="<?php echo esc_url( lmsa_page_url( 'lmsa-whos-who' ) ); ?>"><?php esc_html_e( 'All news', 'lmsa' ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>
		<div class="entry-content entry-content--home">
			<?php the_content(); ?>
		</div>
		<?php edit_post_link( __( 'Edit this section', 'lmsa' ), '<p class="edit-link">', '</p>' ); ?>
	</div>
</section>
<?php
rewind_posts();
