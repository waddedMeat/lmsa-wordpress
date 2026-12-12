<?php
/**
 * Site content settings (Appearance › Customize › LMSA Site Content).
 *
 * Settings live in one `lmsa_options` option rather than theme mods, so they don't depend on
 * the theme's folder name.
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
		'results_page'  => '/2021-racing-results/',

		'calendar_feed'    => 'https://calendar.google.com/calendar/ical/fla.lmsa%40gmail.com/public/basic.ics',
		'calendar_rules'   => wp_json_encode( lmsa_calendar_default_rules() ),
		'calendar_default_label' => __( 'Club event', 'lmsa' ),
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
 * Upcoming events from the club calendar feed, soonest first. Past events drop off by themselves.
 * Empty when no feed is set or it has never loaded.
 *
 * @param int $limit Maximum number to return; 0 for all.
 * @return array[] Each: start, end, timestamp, time, title, tag, text, url, month, day, weekday, range, is_regatta.
 */
function lmsa_upcoming_events( $limit = 0 ) {
	// Drop events that are over, then hidden ones, and only then build the display fields, for
	// just the events that are returned (the home page asks for one, then four, of up to 60).
	$today  = array();
	$events = array();
	foreach ( (array) lmsa_calendar_occurrences() as $o ) {
		$tz   = lmsa_event_tz( $o );
		$name = $tz->getName();
		$today[ $name ] ??= ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
		if ( $o['end'] < $today[ $name ] ) {
			continue;
		}
		$o = array_merge( $o, lmsa_calendar_classify( $o ) );
		if ( ! $o['hidden'] ) {
			$o['timestamp'] = ( new DateTimeImmutable( $o['start'] . ' ' . ( $o['time'] ?: '00:00' ), $tz ) )->getTimestamp();
			$events[]       = $o;
		}
	}
	usort( $events, fn( $a, $b ) => $a['timestamp'] <=> $b['timestamp'] );

	return array_map( 'lmsa_format_event', $limit ? array_slice( $events, 0, $limit ) : $events );
}

/**
 * Time zone an event's dates are written in: the calendar's, falling back to the site's.
 *
 * @param array $o Event.
 * @return DateTimeZone
 */
function lmsa_event_tz( $o ) {
	if ( ! empty( $o['tz'] ) ) {
		try {
			return new DateTimeZone( $o['tz'] );
		} catch ( Exception $e ) {
			return wp_timezone();
		}
	}
	return wp_timezone();
}

/**
 * Add display fields (date box, weekday, range, time) to an event.
 *
 * @param array $o Event with start, end (Y-m-d) and optional time (H:i).
 * @return array
 */
function lmsa_format_event( $o ) {
	$tz    = lmsa_event_tz( $o );
	$s     = new DateTimeImmutable( $o['start'] . ' ' . ( $o['time'] ?: '00:00' ), $tz );
	$e     = new DateTimeImmutable( $o['end'], $tz );
	$multi = $o['end'] !== $o['start'];
	$time  = $o['time'] ? wp_date( get_option( 'time_format' ) ?: 'g:i a', $s->getTimestamp(), $tz ) : '';
	$d     = fn( $format, $date ) => wp_date( $format, $date->getTimestamp(), $tz );

	return array_merge(
		$o,
		array(
			'timestamp'  => $s->getTimestamp(),
			'time_label' => $time,
			'month'      => $d( 'M', $s ),
			'day'        => $multi && $s->format( 'm' ) === $e->format( 'm' )
				? $s->format( 'j' ) . '–' . $e->format( 'j' )
				: $s->format( 'j' ),
			'weekday'    => $multi
				? $d( 'D', $s ) . ' – ' . $d( 'D', $e )
				: $d( 'l', $s ),
			'range'      => $multi
				? $d( 'M j', $s ) . ' – ' . $d( $s->format( 'm' ) === $e->format( 'm' ) ? 'j, Y' : 'M j, Y', $e )
				: $d( 'l, M j, Y', $s ) . ( $time ? ' · ' . $time : '' ),
		)
	);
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

/**
 * Most recent result links, read from the Racing Results page so the home page never needs separate upkeep.
 *
 * Takes list items in page order (the page lists newest first) and keeps those with a link.
 *
 * @param int $limit Number of results.
 * @return array[] Each: title, url, is_pdf.
 */
function lmsa_latest_results( $limit = 4 ) {
	$path = trim( wp_parse_url( lmsa_url( lmsa_opt( 'results_page' ) ), PHP_URL_PATH ) ?? '', '/' );
	$page = $path ? get_page_by_path( $path ) : null;
	if ( ! $page ) {
		return array();
	}

	$cache_key = 'lmsa_results_' . $page->ID . '_' . md5( $page->post_modified_gmt ) . '_' . $limit;
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$results = array();
	if ( preg_match_all( '#<li[^>]*>(.*?)</li>#is', $page->post_content, $items ) ) {
		foreach ( $items[1] as $item ) {
			if ( ! preg_match( '#<a\s[^>]*href=("|\')([^"\']+)\1[^>]*>(.*?)</a>#is', $item, $link ) ) {
				continue;
			}
			$title = trim( html_entity_decode( wp_strip_all_tags( $link[3] ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $title ) {
				continue;
			}
			$results[] = array(
				'title'  => $title,
				'url'    => $link[2],
				'is_pdf' => (bool) preg_match( '/\.pdf($|\?)/i', $link[2] ),
			);
			if ( count( $results ) >= $limit ) {
				break;
			}
		}
	}

	set_transient( $cache_key, $results, DAY_IN_SECONDS );
	return $results;
}
