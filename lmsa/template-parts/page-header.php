<?php
/**
 * Inner page header: breadcrumbs, title and optional intro.
 *
 * @package LMSA
 *
 * @var array $args { @type string $intro Optional intro line. }
 */

$intro   = $args['intro'] ?? '';
$section = is_page() ? lmsa_section_pages() : null;
$eyebrow = '';
if ( $section && $section['parent']->ID !== get_queried_object_id() ) {
	$eyebrow = get_the_title( $section['parent'] );
}
?>
<header class="page-header">
	<div class="wrap">
		<?php lmsa_breadcrumbs(); ?>
		<?php if ( $eyebrow ) : ?>
			<p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
		<?php endif; ?>
		<h1 class="page-title"><?php echo esc_html( lmsa_current_title() ); ?></h1>
		<?php if ( $intro ) : ?>
			<p class="lead"><?php echo wp_kses_post( $intro ); ?></p>
		<?php endif; ?>
	</div>
</header>
