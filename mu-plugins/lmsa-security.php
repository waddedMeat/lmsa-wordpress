<?php
/**
 * Plugin Name: LMSA Security
 * Description: Basic browser protections and hides the site's usernames from visitors. Always on, whatever the theme.
 * Version: 1.0.0
 * Author: Lake Monroe Sailing Association
 * License: GPL-2.0-or-later
 *
 * A must-use plugin: upload this file to wp-content/mu-plugins/ (create the folder if it isn't there).
 * WordPress loads it on every request; it can't be switched off from the dashboard. To remove it, delete the file.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/*
 * Headers on every page WordPress builds for visitors. (The login page and the dashboard send their
 * own; the REST API already sends nosniff.)
 * - nosniff: browsers use the file type the server gives instead of guessing it.
 * - Referrer-Policy: other sites are told only "flalmsa.org", not which page a visitor came from.
 * - X-Frame-Options: other sites can't show these pages inside a frame (the Customizer still can).
 */
add_action(
	'send_headers',
	static function () {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-Frame-Options: SAMEORIGIN' );
	}
);

/*
 * Usernames. WordPress shows them to anyone in several places; close each one.
 */

// The REST API's user list (/wp-json/wp/v2/users): only for people who can write, as the editor needs it.
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( current_user_can( 'edit_posts' ) ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}
);

// Author pages (/author/name/, /?author=1, /?author_name=name): "Page not found". Runs before WordPress
// would redirect /?author=1 to /author/name/, which gives the username away.
add_action(
	'template_redirect',
	static function () {
		global $wp_query;
		if ( ! is_author() && ! isset( $_GET['author'] ) && ! isset( $_GET['author_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
			return;
		}
		remove_action( 'template_redirect', 'redirect_canonical' );
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	},
	1
);

// Author links point nowhere now; send them to the home page instead of a "Page not found".
add_filter( 'author_link', static fn() => home_url( '/' ) );

// The sitemap's list of authors (/wp-sitemap-users-1.xml).
add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

// Link previews other sites fetch (/wp-json/oembed/…) include the author's name and page.
add_filter(
	'oembed_response_data',
	static function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);

// Comments by members carry a "comment-author-username" class.
add_filter(
	'comment_class',
	static fn( $classes ) => array_values( array_filter( $classes, static fn( $c ) => 0 !== strpos( $c, 'comment-author-' ) ) )
);
