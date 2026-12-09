<?php
/**
 * Home page. Sections come from template-parts/front/; a design can override any of them.
 *
 * When the home page is set to show latest posts, this falls back to the blog index.
 *
 * @package LMSA
 */

if ( 'posts' === get_option( 'show_on_front' ) ) {
	get_template_part( 'index' );
	return;
}

get_header();

$sections = apply_filters(
	'lmsa_front_sections',
	array( 'hero', 'quick-links', 'events', 'conditions', 'notices', 'about', 'crew-band', 'sponsors' )
);

foreach ( $sections as $section ) {
	if ( 'hero' === $section ) {
		get_template_part( 'template-parts/hero' );
	} else {
		get_template_part( 'template-parts/front/' . $section );
	}
}

get_footer();
