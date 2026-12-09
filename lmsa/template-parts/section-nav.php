<?php
/**
 * "In this section" menu for pages that have a parent or children.
 *
 * @package LMSA
 */

$section = lmsa_section_pages();
if ( ! $section ) {
	return;
}
$current = get_queried_object_id();
$pages   = array_merge( array( $section['parent'] ), $section['children'] );
?>
<nav class="section-nav card" aria-labelledby="section-nav-title">
	<h2 class="section-nav-title" id="section-nav-title"><?php esc_html_e( 'In this section', 'lmsa' ); ?></h2>
	<ul>
		<?php foreach ( $pages as $i => $p ) : ?>
			<?php $is_current = $p->ID === $current; ?>
			<li class="<?php echo 0 === $i ? 'is-parent' : ''; ?><?php echo $is_current ? ' is-current' : ''; ?>">
				<a href="<?php echo esc_url( get_permalink( $p ) ); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>>
					<span><?php echo esc_html( 0 === $i ? sprintf( /* translators: %s: section name. */ __( '%s overview', 'lmsa' ), get_the_title( $p ) ) : get_the_title( $p ) ); ?></span>
					<?php echo lmsa_icon( 'chevron', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
