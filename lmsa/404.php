<?php
/**
 * Not found.
 *
 * @package LMSA
 */

get_header();
get_template_part(
	'template-parts/page-header',
	null,
	array( 'intro' => __( 'That page may have moved when the site was updated. Try a search, or start from one of these.', 'lmsa' ) )
);
?>
<div class="wrap page-body">
	<div class="page-article">
		<div class="search-again"><?php get_search_form(); ?></div>
		<ul class="quick-grid quick-grid--compact">
			<?php foreach ( lmsa_quick_links() as $q ) : ?>
				<li class="quick-tile">
					<span class="quick-icon"><?php echo lmsa_icon( $q['icon'], 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h2 class="quick-title"><a class="stretched-link" href="<?php echo esc_url( $q['url'] ); ?>"><?php echo esc_html( $q['title'] ); ?></a></h2>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
<?php
get_footer();
