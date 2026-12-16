<?php
/**
 * Settings: the calendar feed, the event rules, the default label and the results page.
 *
 * They're stored in the `lmsa_options` option, where the LMSA theme kept them up to 1.0.x, so
 * nothing moves when the plugin takes over. The LMSA theme keeps its own settings in the same
 * option (and also uses the results page, for its links).
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for this plugin's settings.
 *
 * @return array
 */
function lmsa_events_defaults() {
	static $memo = array();
	$locale = get_locale();
	if ( ! isset( $memo[ $locale ] ) ) {
		$memo[ $locale ] = array(
			'calendar_feed'          => 'https://calendar.google.com/calendar/ical/fla.lmsa%40gmail.com/public/basic.ics',
			'calendar_rules'         => wp_json_encode( lmsa_events_calendar_default_rules() ),
			'calendar_default_label' => __( 'Club event', 'lmsa-events' ),
			// Same default as the LMSA theme's (it links to this page too).
			'results_page'           => '/2021-racing-results/',
		);
	}
	return $memo[ $locale ];
}

/**
 * Read one setting. A key that was never saved uses its default; a key saved empty stays empty.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function lmsa_events_opt( $key ) {
	$saved = (array) get_option( 'lmsa_options', array() );
	if ( array_key_exists( $key, $saved ) && null !== $saved[ $key ] ) {
		return $saved[ $key ];
	}
	return lmsa_events_defaults()[ $key ] ?? '';
}

/**
 * Resolve a setting URL: site-relative paths ("/membership/") become absolute.
 *
 * @param string $url URL or path.
 * @return string
 */
function lmsa_events_url( $url ) {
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
 * Sanitize a URL or a site-relative path.
 *
 * @param string $value URL or path.
 * @return string
 */
function lmsa_events_sanitize_link( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( str_starts_with( $value, '/' ) && ! str_starts_with( $value, '//' ) ) {
		return '/' . ltrim( sanitize_text_field( $value ), '/' );
	}
	return esc_url_raw( $value );
}

/**
 * The racing results page's address.
 *
 * @return string
 */
function lmsa_events_results_url() {
	return lmsa_events_url( lmsa_events_opt( 'results_page' ) );
}
