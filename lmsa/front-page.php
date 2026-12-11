<?php
/**
 * Home page: the hero, then the sections in template-parts/front/ in this order.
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

get_template_part( 'template-parts/hero' );
foreach ( array( 'quick-links', 'events', 'conditions', 'notices', 'about', 'crew-band', 'sponsors' ) as $section ) {
	get_template_part( 'template-parts/front/' . $section );
}

get_footer();
