<?php
/**
 * Site content settings (Appearance › Customize › LMSA Site Content).
 *
 * Settings live in one `lmsa_options` option rather than theme mods, so they don't depend on
 * the theme's folder name. The LMSA Events plugin keeps its settings (calendar feed, rules) in
 * the same option.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values.
 *
 * @return array
 */
function lmsa_option_defaults() {
	// Built once per request (per language): every lmsa_opt() for a key that was never saved reads them.
	static $memo = array();
	$locale = get_locale();
	if ( ! isset( $memo[ $locale ] ) ) {
		$memo[ $locale ] = lmsa_build_option_defaults();
	}
	return $memo[ $locale ];
}

/**
 * Build the default values (see lmsa_option_defaults()).
 *
 * @return array
 */
function lmsa_build_option_defaults() {
	return array(
		'hero_eyebrow'  => __( 'Marina Island · Sanford, Florida', 'lmsa' ),
		'hero_heading'  => __( 'Race, cruise and belong on Lake Monroe.', 'lmsa' ),
		'hero_text'     => __( 'Central Florida’s community sailing club since 1985: weekly racing, annual regattas and a crew finder for sailors of every level.', 'lmsa' ),
		'hero_image'    => 0,
		'hero_image_2'  => 0,
		'cta1_label'    => __( 'See race schedule', 'lmsa' ),
		'cta1_url'      => '/regattas-and-races/',
		'cta2_label'    => __( 'Join LMSA', 'lmsa' ),
		'cta2_url'      => '/membership/',

		'about_heading' => __( 'A nonprofit sailing club since 1985', 'lmsa' ),
		'about_text'    => __( 'LMSA is dedicated to sailing in all its aspects: racing, cruising, seamanship, education, safety and community involvement, and to growing youth sailing on Lake Monroe.', 'lmsa' ),
		'fleets'        => 'San Juan 21, Catalina 22, Lightning, Laser, Flying Scot, Windmill, Hobie Wave',

		'sponsors'      => "Vudu Wave|https://vuduwave.com/lmsa\nThe Breezeway Restaurant and Bar|https://thebreezewayrestaurantandbarfl.com/\nDowntown Sanford Marina|https://downtownsanfordmarina.com/\nReg Garner Photography|https://www.reggarner.com/about/",
		'facebook_url'  => 'https://www.facebook.com/FlaLMSA',
		'instagram_url' => 'https://www.instagram.com/lakemonroesailingassociation/',
		'location'      => __( 'Marina Island, Sanford, Florida', 'lmsa' ),
		'address'       => __( '531 North Palmetto Avenue', 'lmsa' ),
		// Also read by the LMSA Events plugin, for the latest results (same default there).
		'results_page'  => '/2021-racing-results/',
	);
}

/**
 * Read one setting. A key that was never saved uses its default; a key saved empty stays empty,
 * so clearing a field in the Customizer removes it.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function lmsa_opt( $key ) {
	$saved = (array) get_option( 'lmsa_options', array() );
	if ( array_key_exists( $key, $saved ) && null !== $saved[ $key ] ) {
		return $saved[ $key ];
	}
	$defaults = lmsa_option_defaults();
	return $defaults[ $key ] ?? '';
}

/**
 * Resolve a setting URL: site-relative paths ("/membership/") become absolute.
 *
 * @param string $url URL or path.
 * @return string
 */
function lmsa_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Permalink of a page by path, falling back to a home-relative URL.
 *
 * @param string $path Page path, e.g. "membership" or "about/contact-us".
 * @return string
 */
function lmsa_page_url( $path ) {
	$page = get_page_by_path( trim( $path, '/' ) );
	return $page ? get_permalink( $page ) : home_url( '/' . trim( $path, '/' ) . '/' );
}

/**
 * Sponsors parsed from "Name|URL" lines.
 *
 * @return array[] Each: name, url.
 */
function lmsa_sponsors() {
	$list = array();
	foreach ( preg_split( '/\R/', (string) lmsa_opt( 'sponsors' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' === $parts[0] ) {
			continue;
		}
		$list[] = array(
			'name' => $parts[0],
			'url'  => $parts[1] ?? '',
		);
	}
	return $list;
}

/**
 * Fleet names from the comma-separated setting.
 *
 * @return string[]
 */
function lmsa_fleets() {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) lmsa_opt( 'fleets' ) ) ) ) );
}
