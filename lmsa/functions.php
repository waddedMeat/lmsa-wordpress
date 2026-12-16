<?php
/**
 * LMSA theme setup.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

define( 'LMSA_VERSION', '1.0.3' );

// The theme's fonts (Archivo and Inter), served from the theme itself.
const LMSA_FONTS = 'assets/css/fonts.css';

require get_template_directory() . '/inc/options.php';
require get_template_directory() . '/inc/events.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/class-lmsa-github-updater.php';

// Updates come from GitHub Releases (the Update URI in style.css), not wordpress.org.
if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	LMSA_GitHub_Updater::register( 'theme', get_template(), (string) wp_get_theme( get_template() )->get( 'UpdateURI' ) );
}

/**
 * Theme supports, menus and image sizes.
 */
function lmsa_setup() {
	load_theme_textdomain( 'lmsa', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 96,
			'width'       => 96,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	// The block editor shows content with the site's fonts and content styles.
	add_theme_support( 'editor-styles' );
	add_editor_style( array( LMSA_FONTS, 'assets/css/editor.css' ) );

	// The LMSA Notices plugin's bar is placed by header.php rather than at the top of <body>.
	add_theme_support( 'lmsa-notices' );

	// The home page shows the LMSA Events plugin's events and results itself (see inc/events.php),
	// so the plugin doesn't add its own lists there.
	add_theme_support( 'lmsa-events' );

	register_nav_menus(
		array(
			'primary' => __( 'Main menu', 'lmsa' ),
			'footer'  => __( 'Footer menu', 'lmsa' ),
		)
	);
}
add_action( 'after_setup_theme', 'lmsa_setup' );

/**
 * Widget areas. The IDs match Twenty Ten's (the theme the site used before), so WordPress keeps
 * every widget in place when switching between the old theme and this one, in either direction.
 */
function lmsa_widgets_init() {
	$card = array(
		'before_widget' => '<section id="%1$s" class="widget card %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);
	register_sidebar(
		array_merge(
			$card,
			array(
				'name'        => __( 'Page sidebar', 'lmsa' ),
				'id'          => 'primary-widget-area',
				'description' => __( 'Shown beside page content, under the section menu.', 'lmsa' ),
			)
		)
	);
	register_sidebar(
		array_merge(
			$card,
			array(
				'name'        => __( 'Lake conditions', 'lmsa' ),
				'id'          => 'secondary-widget-area',
				'description' => __( 'For the weather or wind map. Shown on the home page and beside page content.', 'lmsa' ),
			)
		)
	);
	foreach ( lmsa_sponsor_areas() as $i => $id ) {
		register_sidebar(
			array(
				/* translators: %d: area number. */
				'name'          => sprintf( __( 'Sponsor logos %d', 'lmsa' ), $i + 1 ),
				'id'            => $id,
				'description'   => __( 'Add each sponsor’s logo as an Image block (link it to their website if you like). All four areas are shown together as one row of logos on every page.', 'lmsa' ),
				'before_widget' => '<li id="%1$s" class="sponsor-logo %2$s">',
				'after_widget'  => '</li>',
				'before_title'  => '<span class="screen-reader-text">',
				'after_title'   => '</span>',
			)
		);
	}
}

/**
 * Widget areas that hold sponsor logos (Twenty Ten's four footer areas).
 *
 * @return string[]
 */
function lmsa_sponsor_areas() {
	return array( 'first-footer-widget-area', 'second-footer-widget-area', 'third-footer-widget-area', 'fourth-footer-widget-area' );
}

/**
 * Whether any sponsor logo widgets are set.
 *
 * @return bool
 */
function lmsa_has_sponsor_logos() {
	foreach ( lmsa_sponsor_areas() as $id ) {
		if ( is_active_sidebar( $id ) ) {
			return true;
		}
	}
	return false;
}
add_action( 'widgets_init', 'lmsa_widgets_init' );

/**
 * Styles and scripts. All the theme's styles are in assets/css/theme.css (style.css only names the theme).
 */
function lmsa_enqueue_assets() {
	// The font rules are small, so they go in the page itself: one file fewer that the browser must
	// download before it can show anything. The block editor still loads fonts.css (see lmsa_setup()).
	wp_register_style( 'lmsa-fonts', false, array(), LMSA_VERSION );
	wp_add_inline_style( 'lmsa-fonts', lmsa_fonts_css() );
	wp_enqueue_style( 'lmsa', get_template_directory_uri() . '/assets/css/theme.css', array( 'lmsa-fonts' ), LMSA_VERSION );

	wp_enqueue_script( 'lmsa-navigation', get_template_directory_uri() . '/assets/js/navigation.js', array(), LMSA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'lmsa-navigation',
		'lmsaNav',
		array(
			/* translators: %s: menu item label. */
			'expand' => __( 'Show submenu for %s', 'lmsa' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'lmsa_enqueue_assets' );

/**
 * The @font-face rules from fonts.css, with comments removed and the font addresses made absolute
 * (they are relative to the CSS file, which no longer applies once the rules are in the page).
 *
 * @return string
 */
function lmsa_fonts_css() {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local theme file.
	$css = (string) file_get_contents( get_template_directory() . '/' . LMSA_FONTS );
	$css = str_replace( 'url("../fonts/', 'url("' . get_template_directory_uri() . '/assets/fonts/', $css );
	return trim( preg_replace( array( '#/\*.*?\*/#s', '/\s+/' ), array( '', ' ' ), $css ) );
}

/**
 * Start downloading the two font files every page uses (body text and headings, Latin letters)
 * straight away, instead of after the stylesheets have loaded.
 */
function lmsa_preload_fonts() {
	foreach ( array( 'inter-latin.woff2', 'archivo-latin.woff2' ) as $file ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/' . $file ) );
	}
}
add_action( 'wp_head', 'lmsa_preload_fonts', 2 );

/**
 * Drop WordPress's emoji script and styles from the site's pages (about 15 KB on every page).
 * Every current browser draws emoji itself; the dashboard keeps them.
 */
function lmsa_disable_emoji() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'lmsa_disable_emoji' );

/**
 * Several imported titles pad a date with runs of spaces; collapse them on the front end.
 *
 * @param string $title Title.
 * @return string
 */
function lmsa_tidy_title( $title ) {
	if ( is_admin() || ! is_string( $title ) ) {
		return $title;
	}
	return trim( preg_replace( '/(\s|&nbsp;)+/u', ' ', $title ) );
}
add_filter( 'the_title', 'lmsa_tidy_title' );
add_filter( 'nav_menu_item_title', 'lmsa_tidy_title' );

/**
 * Body classes used by the stylesheet.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function lmsa_body_classes( $classes ) {
	if ( is_page() && lmsa_section_pages() ) {
		$classes[] = 'has-section-nav';
	}
	if ( function_exists( 'lmsa_get_notices' ) && lmsa_get_notices() ) {
		$classes[] = 'has-notice';
	}
	return $classes;
}
add_filter( 'body_class', 'lmsa_body_classes' );

/**
 * Wrap tables and legacy embeds in page content so they scroll instead of widening the page.
 *
 * @param string $content Post content.
 * @return string
 */
function lmsa_wrap_wide_content( $content ) {
	if ( is_admin() || false === stripos( $content, '<table' ) ) {
		return $content;
	}
	return preg_replace(
		array( '#<table(?![^>]*wp-block-table)#i', '#</table>#i' ),
		array( '<div class="table-scroll"><table', '</table></div>' ),
		$content
	);
}
add_filter( 'the_content', 'lmsa_wrap_wide_content', 20 );

/**
 * Drop empty spacer elements (paragraphs and headings holding only &nbsp;) left by the old editor,
 * which otherwise open large gaps in the new layout.
 *
 * @param string $content Post content.
 * @return string
 */
function lmsa_strip_spacers( $content ) {
	if ( is_admin() ) {
		return $content;
	}
	return preg_replace( '#<(p|h[1-6])\b[^>]*>(?:\s|&nbsp;|&\#160;|\xC2\xA0|<br\s*/?>|<b>(?:\s|&nbsp;)*</b>|<strong>(?:\s|&nbsp;)*</strong>)*</\1>#iu', '', $content );
}
add_filter( 'the_content', 'lmsa_strip_spacers', 21 );

/**
 * Primary menu fallback when no menu is assigned: top-level pages.
 */
function lmsa_menu_fallback() {
	echo '<ul class="menu">';
	wp_list_pages(
		array(
			'depth'    => 2,
			'title_li' => '',
		)
	);
	echo '</ul>';
}
