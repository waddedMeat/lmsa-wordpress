<?php
/**
 * Upcoming events (from the calendar feed, with the rules applied) and the latest results.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upcoming events from the club calendar feed, soonest first. Past events drop off by themselves.
 * Empty when no feed is set or it has never loaded.
 *
 * @param int $limit Maximum number to return; 0 for all.
 * @return array[] Each: start, end, timestamp, time, title, tag, text, url, month, day, weekday, range, is_regatta.
 */
function lmsa_events_upcoming( $limit = 0 ) {
	// Drop events that are over, then hidden ones, and only then build the display fields, for
	// just the events that are returned (the home page asks for one, then four, of up to 60).
	$today  = array();
	$events = array();
	foreach ( (array) lmsa_events_calendar_occurrences() as $o ) {
		$tz   = lmsa_events_tz( $o );
		$name = $tz->getName();
		$today[ $name ] ??= ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
		if ( $o['end'] < $today[ $name ] ) {
			continue;
		}
		$o = array_merge( $o, lmsa_events_calendar_classify( $o ) );
		if ( ! $o['hidden'] ) {
			$o['timestamp'] = ( new DateTimeImmutable( $o['start'] . ' ' . ( $o['time'] ?: '00:00' ), $tz ) )->getTimestamp();
			$events[]       = $o;
		}
	}
	usort( $events, fn( $a, $b ) => $a['timestamp'] <=> $b['timestamp'] );

	return array_map( 'lmsa_events_format', $limit ? array_slice( $events, 0, $limit ) : $events );
}

/**
 * Time zone an event's dates are written in: the calendar's, falling back to the site's.
 *
 * @param array $o Event.
 * @return DateTimeZone
 */
function lmsa_events_tz( $o ) {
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
function lmsa_events_format( $o ) {
	$tz    = lmsa_events_tz( $o );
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
 * Most recent result links, read from the Racing Results page so the home page never needs separate upkeep.
 *
 * Takes list items in page order (the page lists newest first) and keeps those with a link.
 *
 * @param int $limit Number of results.
 * @return array[] Each: title, url, is_pdf.
 */
function lmsa_events_latest_results( $limit = 4 ) {
	$path = trim( wp_parse_url( lmsa_events_url( lmsa_events_opt( 'results_page' ) ), PHP_URL_PATH ) ?? '', '/' );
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
