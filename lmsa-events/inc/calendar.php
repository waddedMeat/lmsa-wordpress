<?php
/**
 * Upcoming events from the club's public calendar feed (iCal / .ics, e.g. Google Calendar).
 *
 * The feed is fetched once an hour in the background (see inc/live.php) and cached. Repeating
 * events (weekly and monthly series), skipped dates and moved or cancelled single dates are
 * handled. If the feed can't be reached, the last good copy is used.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

// Stored under the LMSA theme's names (up to 1.0.x), so the cached calendar and the last good copy
// carry over when the plugin takes over.
const LMSA_EVENTS_CAL_CACHE      = 'lmsa_calendar_events';
const LMSA_EVENTS_CAL_LAST_GOOD  = 'lmsa_calendar_last_good';
const LMSA_EVENTS_CAL_KEEP       = 90 * MINUTE_IN_SECONDS; // How long a fetched copy is used.
const LMSA_EVENTS_CAL_MAX_BYTES  = 5 * MB_IN_BYTES; // Far more than the club calendar (about 300 KB); a bigger download is refused.
const LMSA_EVENTS_CAL_HORIZON    = '+13 months';
const LMSA_EVENTS_CAL_MAX_EVENTS = 60;

/**
 * Upcoming occurrences from the feed, soonest first.
 *
 * @return array[]|null Raw occurrences (start, end, time, title, text, url), or null when no feed is set or none could ever be loaded.
 */
function lmsa_events_calendar_occurrences() {
	$feed = trim( (string) lmsa_events_opt( 'calendar_feed' ) );
	if ( '' === $feed ) {
		return null;
	}
	$cached = get_transient( lmsa_events_calendar_cache_key( $feed ) );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( 'unavailable' === $cached ) {
		return null;
	}

	// The cached copy is gone. Clearing the host's cache can remove it early, so if the last good
	// copy (kept in the database) is as fresh as a cached one would be, use that: nobody waits.
	$last = lmsa_events_calendar_last_good( $feed );
	$left = $last ? (int) $last['fetched'] + LMSA_EVENTS_CAL_KEEP - time() : 0;
	if ( $left > 0 ) {
		set_transient( lmsa_events_calendar_cache_key( $feed ), $last['events'], $left );
		return $last['events'];
	}
	if ( $last ) {
		// This page view fetches the feed; others in the meantime get the last good copy.
		set_transient( lmsa_events_calendar_cache_key( $feed ), $last['events'], MINUTE_IN_SECONDS );
	}
	return lmsa_events_calendar_load( $feed );
}

/**
 * The last copy of a feed that loaded properly.
 *
 * @param string $feed Feed URL.
 * @return array{feed: string, events: array[], fetched: int}|null
 */
function lmsa_events_calendar_last_good( $feed ) {
	$last = get_option( LMSA_EVENTS_CAL_LAST_GOOD );
	return is_array( $last ) && ( $last['feed'] ?? '' ) === $feed && is_array( $last['events'] ?? null ) && isset( $last['fetched'] ) ? $last : null;
}

/**
 * Cache key for a feed's occurrences.
 *
 * @param string $feed Feed URL.
 * @return string
 */
function lmsa_events_calendar_cache_key( $feed ) {
	return LMSA_EVENTS_CAL_CACHE . '_' . md5( $feed );
}

/**
 * Fetch the feed now and cache what it holds.
 *
 * The cached copy lasts 90 minutes, so the hourly background refresh (see inc/live.php) replaces it
 * before it runs out and visitors never wait for the feed. Without that refresh, the first page
 * view after it runs out fetches the feed, as before.
 *
 * @param string $feed    Feed URL.
 * @param bool   $refresh True for the background refresh: if the feed can't be reached, keep the
 *                        cached copy until it runs out.
 * @return array[]|null Occurrences, or null if none could be loaded.
 */
function lmsa_events_calendar_load( $feed, $refresh = false ) {
	$key    = lmsa_events_calendar_cache_key( $feed );
	$events = lmsa_events_calendar_fetch( $feed );
	if ( is_array( $events ) ) {
		set_transient( $key, $events, LMSA_EVENTS_CAL_KEEP );
		update_option(
			LMSA_EVENTS_CAL_LAST_GOOD,
			array(
				'feed'    => $feed,
				'events'  => $events,
				'fetched' => time(),
			),
			false
		);
		return $events;
	}

	if ( $refresh ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}

	// Feed unavailable: use the last good copy, and wait 10 minutes before trying again.
	$last   = lmsa_events_calendar_last_good( $feed );
	$events = $last ? $last['events'] : null;
	set_transient( $key, $events ?? 'unavailable', 10 * MINUTE_IN_SECONDS );
	return $events;
}

/**
 * Background refresh: fetch the feed whether or not the cached copy has run out.
 */
function lmsa_events_calendar_refresh() {
	$feed = trim( (string) lmsa_events_opt( 'calendar_feed' ) );
	if ( '' !== $feed ) {
		lmsa_events_calendar_load( $feed, true );
	}
}

/**
 * Download and parse the feed.
 *
 * @param string $feed Feed URL (webcal:// is accepted).
 * @return array[]|null Occurrences, or null on failure.
 */
function lmsa_events_calendar_fetch( $feed ) {
	$url      = preg_replace( '#^webcal://#i', 'https://', $feed );
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 8,
			'redirection'         => 3,
			'limit_response_size' => LMSA_EVENTS_CAL_MAX_BYTES + 1,
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	$body = wp_remote_retrieve_body( $response );
	// A whole calendar only: a cut-off download (too big, or the connection dropped) would lose events.
	if ( strlen( $body ) > LMSA_EVENTS_CAL_MAX_BYTES || false === strpos( $body, 'BEGIN:VCALENDAR' ) || false === strpos( $body, 'END:VCALENDAR' ) ) {
		return null;
	}
	return lmsa_events_calendar_parse( $body );
}

/**
 * Parse iCal text into upcoming occurrences between now and the horizon.
 *
 * @param string                  $ics  Calendar text.
 * @param DateTimeImmutable|null $from Start of the window (defaults to the start of today).
 * @return array[]
 */
function lmsa_events_calendar_parse( $ics, $from = null ) {
	// Work in the calendar's own time zone (the club's), not the site setting: repeating events
	// must be expanded in local time, and a 6 pm race should read 6 pm wherever the server is.
	$tz = wp_timezone();
	if ( preg_match( '/^X-WR-TIMEZONE:(.+)$/m', $ics, $zone ) ) {
		try {
			$tz = new DateTimeZone( trim( $zone[1] ) );
		} catch ( Exception $e ) {
			$tz = wp_timezone();
		}
	}
	$from  = $from ? $from->setTimezone( $tz )->setTime( 0, 0 ) : new DateTimeImmutable( 'today', $tz );
	$until = $from->modify( LMSA_EVENTS_CAL_HORIZON );

	// Unfold continuation lines, then split into VEVENT blocks.
	$ics = preg_replace( "/\r?\n[ \t]/", '', str_replace( "\r\n", "\n", $ics ) );
	if ( ! preg_match_all( '/^BEGIN:VEVENT$(.*?)^END:VEVENT$/ms', $ics, $blocks ) ) {
		return array();
	}

	$masters   = array();
	$overrides = array();
	foreach ( $blocks[1] as $block ) {
		$ev = lmsa_events_calendar_read_event( $block, $tz );
		if ( ! $ev ) {
			continue;
		}
		if ( $ev['recurrence_id'] ) {
			$overrides[ $ev['uid'] ][ $ev['recurrence_id'] ] = $ev;
		} else {
			$masters[] = $ev;
		}
	}

	$out = array();
	foreach ( $masters as $ev ) {
		if ( 'CANCELLED' === $ev['status'] ) {
			continue;
		}
		// All-day events last whole days (a day across a clock change is 23 or 25 hours long);
		// timed events last a fixed number of seconds.
		$days     = $ev['all_day'] ? (int) $ev['start']->diff( $ev['end'] )->days : 0;
		$duration = $ev['end']->getTimestamp() - $ev['start']->getTimestamp();
		$starts   = $ev['rrule'] ? lmsa_events_calendar_expand( $ev['start'], $ev['rrule'], $until, $from ) : array( $ev['start'] );

		foreach ( $starts as $start ) {
			$rid = lmsa_events_calendar_key( $start, $ev['all_day'] );
			if ( isset( $ev['exdates'][ $rid ] ) || isset( $overrides[ $ev['uid'] ][ $rid ] ) ) {
				continue;
			}
			$end   = $ev['all_day'] ? $start->modify( '+' . $days . ' days' ) : $start->setTimestamp( $start->getTimestamp() + $duration );
			$out[] = lmsa_events_calendar_occurrence( $ev, $start, $end );
		}
	}
	// Moved or edited single dates of a series.
	foreach ( $overrides as $list ) {
		foreach ( $list as $ev ) {
			if ( 'CANCELLED' !== $ev['status'] ) {
				$out[] = lmsa_events_calendar_occurrence( $ev, $ev['start'], $ev['end'] );
			}
		}
	}

	$today = $from->format( 'Y-m-d' );
	$last  = $until->format( 'Y-m-d' );
	$out   = array_filter( $out, fn( $o ) => $o['end'] >= $today && $o['start'] <= $last );
	usort( $out, fn( $a, $b ) => strcmp( $a['start'] . $a['time_sort'], $b['start'] . $b['time_sort'] ) );

	// Drop exact duplicates (the same event added twice).
	$seen   = array();
	$unique = array();
	foreach ( $out as $o ) {
		$k = $o['start'] . '|' . strtolower( $o['title'] );
		if ( ! isset( $seen[ $k ] ) ) {
			$seen[ $k ] = true;
			$unique[]   = $o;
		}
	}
	return array_slice( $unique, 0, LMSA_EVENTS_CAL_MAX_EVENTS );
}

/**
 * Read one VEVENT block.
 *
 * @param string       $block Lines between BEGIN and END.
 * @param DateTimeZone $tz    Calendar time zone.
 * @return array|null
 */
function lmsa_events_calendar_read_event( $block, $tz ) {
	$props = array();
	foreach ( explode( "\n", trim( $block ) ) as $line ) {
		if ( ! preg_match( '/^([A-Z-]+)((?:;[^:]*)?):(.*)$/', $line, $m ) ) {
			continue;
		}
		$params = array();
		foreach ( array_filter( explode( ';', $m[2] ) ) as $p ) {
			list( $k, $v ) = array_pad( explode( '=', $p, 2 ), 2, '' );
			$params[ strtoupper( $k ) ] = trim( $v, '"' );
		}
		$props[ $m[1] ][] = array(
			'value'  => $m[3],
			'params' => $params,
		);
	}
	if ( empty( $props['DTSTART'] ) || empty( $props['SUMMARY'] ) ) {
		return null;
	}

	$start = lmsa_events_calendar_date( $props['DTSTART'][0], $tz );
	if ( ! $start ) {
		return null;
	}
	$all_day = $start['all_day'];
	$start   = $start['date'];

	$end = ! empty( $props['DTEND'] ) ? lmsa_events_calendar_date( $props['DTEND'][0], $tz ) : null;
	$end = $end ? $end['date'] : ( $all_day ? $start->modify( '+1 day' ) : $start );
	if ( $end < $start ) {
		$end = $start;
	}

	$exdates = array();
	foreach ( $props['EXDATE'] ?? array() as $ex ) {
		foreach ( explode( ',', $ex['value'] ) as $value ) {
			$d = lmsa_events_calendar_date(
				array(
					'value'  => $value,
					'params' => $ex['params'],
				),
				$tz
			);
			if ( $d ) {
				$exdates[ lmsa_events_calendar_key( $d['date'], $all_day ) ] = true;
			}
		}
	}

	$rid = '';
	if ( ! empty( $props['RECURRENCE-ID'] ) ) {
		$d   = lmsa_events_calendar_date( $props['RECURRENCE-ID'][0], $tz );
		$rid = $d ? lmsa_events_calendar_key( $d['date'], $d['all_day'] ) : '';
	}

	$text = fn( $k ) => isset( $props[ $k ] ) ? lmsa_events_calendar_unescape( $props[ $k ][0]['value'] ) : '';

	return array(
		'uid'           => $text( 'UID' ),
		'title'         => trim( preg_replace( '/\s+/u', ' ', $text( 'SUMMARY' ) ) ),
		'description'   => $text( 'DESCRIPTION' ),
		'location'      => $text( 'LOCATION' ),
		'status'        => strtoupper( $text( 'STATUS' ) ),
		'start'         => $start,
		'end'           => $end,
		'all_day'       => $all_day,
		'rrule'         => isset( $props['RRULE'] ) ? lmsa_events_calendar_rrule( $props['RRULE'][0]['value'], $tz ) : null,
		'exdates'       => $exdates,
		'recurrence_id' => $rid,
	);
}

/**
 * Parse a DATE or DATE-TIME property into the calendar time zone. Times without a zone
 * ("floating") are read as calendar-local.
 *
 * @param array        $prop  Property: value + params.
 * @param DateTimeZone $tz    Site time zone.
 * @return array{date: DateTimeImmutable, all_day: bool}|null
 */
function lmsa_events_calendar_date( $prop, $tz ) {
	$value = trim( $prop['value'] );
	if ( preg_match( '/^(\d{8})$/', $value ) ) {
		$d = DateTimeImmutable::createFromFormat( '!Ymd', $value, $tz );
		return $d ? array(
			'date'    => $d,
			'all_day' => true,
		) : null;
	}
	if ( ! preg_match( '/^(\d{8}T\d{6})(Z?)$/', $value, $m ) ) {
		return null;
	}
	$zone = $tz;
	if ( 'Z' === $m[2] ) {
		$zone = new DateTimeZone( 'UTC' );
	} elseif ( ! empty( $prop['params']['TZID'] ) ) {
		try {
			$zone = new DateTimeZone( $prop['params']['TZID'] );
		} catch ( Exception $e ) {
			$zone = $tz;
		}
	}
	$d = DateTimeImmutable::createFromFormat( 'Ymd\THis', $m[1], $zone );
	return $d ? array(
		'date'    => $d->setTimezone( $tz ),
		'all_day' => false,
	) : null;
}

/**
 * Key used to match EXDATE / RECURRENCE-ID values to generated occurrences.
 *
 * @param DateTimeImmutable $d       Date in the site time zone.
 * @param bool              $all_day Whether it is a date without a time.
 * @return string
 */
function lmsa_events_calendar_key( $d, $all_day ) {
	return $all_day ? $d->format( 'Ymd' ) : $d->format( 'Ymd\THi' );
}

/**
 * Unescape iCal text (\n, \, \; \\).
 *
 * @param string $s Text.
 * @return string
 */
function lmsa_events_calendar_unescape( $s ) {
	return strtr(
		$s,
		array(
			'\\n'  => "\n",
			'\\N'  => "\n",
			'\\,'  => ',',
			'\\;'  => ';',
			'\\\\' => '\\',
		)
	);
}

/**
 * Parse an RRULE into its parts.
 *
 * @param string       $rule RRULE value.
 * @param DateTimeZone $tz   Site time zone.
 * @return array|null
 */
function lmsa_events_calendar_rrule( $rule, $tz ) {
	$parts = array();
	foreach ( explode( ';', $rule ) as $p ) {
		list( $k, $v ) = array_pad( explode( '=', $p, 2 ), 2, '' );
		$parts[ strtoupper( $k ) ] = $v;
	}
	$freq = strtoupper( $parts['FREQ'] ?? '' );
	if ( ! in_array( $freq, array( 'DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY' ), true ) ) {
		return null;
	}
	$until = null;
	if ( ! empty( $parts['UNTIL'] ) ) {
		$u     = lmsa_events_calendar_date(
			array(
				'value'  => $parts['UNTIL'],
				'params' => array(),
			),
			$tz
		);
		$until = $u ? ( $u['all_day'] ? $u['date']->modify( '+1 day -1 second' ) : $u['date'] ) : null;
	}
	$byday = array();
	foreach ( array_filter( explode( ',', $parts['BYDAY'] ?? '' ) ) as $d ) {
		if ( preg_match( '/^([+-]?\d{1,2})?(MO|TU|WE|TH|FR|SA|SU)$/i', $d, $m ) ) {
			$byday[] = array( (int) ( $m[1] ?? 0 ), strtoupper( $m[2] ) );
		}
	}
	return array(
		'freq'       => $freq,
		'interval'   => max( 1, (int) ( $parts['INTERVAL'] ?? 1 ) ),
		'until'      => $until,
		'count'      => isset( $parts['COUNT'] ) ? max( 1, (int) $parts['COUNT'] ) : 0,
		'byday'      => $byday,
		'bymonthday' => array_map( 'intval', array_filter( explode( ',', $parts['BYMONTHDAY'] ?? '' ) ) ),
	);
}

/**
 * Generate the start times of a repeating event up to $horizon.
 *
 * Supports DAILY, WEEKLY (with BYDAY), MONTHLY (BYDAY such as 2SA or -1SU, or BYMONTHDAY)
 * and YEARLY, with INTERVAL, UNTIL and COUNT. That covers what Google Calendar's editor produces.
 *
 * A series without COUNT starts generating just before $from instead of at its first date, so a
 * long-running series (a weekly race since 2010, a daily one since 2015) costs no more than a new
 * one, and never runs out of steps before reaching today. Dates before $from may still be
 * returned; the caller drops them.
 *
 * @param DateTimeImmutable      $start   First occurrence.
 * @param array                  $rule    Parsed RRULE.
 * @param DateTimeImmutable      $horizon Stop generating after this.
 * @param DateTimeImmutable|null $from    Start of the window that's wanted (optional).
 * @return DateTimeImmutable[]
 */
function lmsa_events_calendar_expand( $start, $rule, $horizon, $from = null ) {
	$days  = array(
		'SU' => 0,
		'MO' => 1,
		'TU' => 2,
		'WE' => 3,
		'TH' => 4,
		'FR' => 5,
		'SA' => 6,
	);
	$names = array_flip( $days );
	$time  = $start->format( 'H:i:s' );
	$stop  = $rule['until'] && $rule['until'] < $horizon ? $rule['until'] : $horizon;
	$out   = array();
	$n     = 0;

	$emit = function ( $d ) use ( &$out, &$n, $start, $rule, $stop ) {
		if ( $d < $start || $d > $stop ) {
			return $d <= $stop;
		}
		if ( $rule['count'] && $n >= $rule['count'] ) {
			return false;
		}
		$n++;
		$out[] = $d;
		return true;
	};

	// Skip the periods that end before $from. COUNT is counted from the first date, so a series
	// with COUNT is always walked from the start (it is short by definition).
	$first = 0;
	if ( $from && ! $rule['count'] && $from > $start ) {
		$day0  = $start->setTime( 0, 0 );
		$day1  = $from->setTimezone( $start->getTimezone() )->setTime( 0, 0 );
		$steps = match ( $rule['freq'] ) {
			'DAILY'   => (int) $day0->diff( $day1 )->days,
			'WEEKLY'  => intdiv( (int) $day0->modify( '-' . (int) $day0->format( 'w' ) . ' days' )->diff( $day1 )->days, 7 ),
			'MONTHLY' => ( (int) $day1->format( 'Y' ) - (int) $day0->format( 'Y' ) ) * 12 + (int) $day1->format( 'n' ) - (int) $day0->format( 'n' ),
			'YEARLY'  => (int) $day1->format( 'Y' ) - (int) $day0->format( 'Y' ),
			default   => 0,
		};
		// One period of margin, so nothing that overlaps $from is skipped.
		$first = max( 0, intdiv( $steps, $rule['interval'] ) - 1 );
	}
	list( $h, $mi, $s ) = array_map( 'intval', explode( ':', $time ) );

	for ( $i = $first; $i < $first + 2000; $i++ ) {
		$candidates = array();
		switch ( $rule['freq'] ) {
			case 'DAILY':
				$candidates[] = $start->modify( '+' . ( $i * $rule['interval'] ) . ' days' );
				break;

			case 'WEEKLY':
				$week = $start->modify( '-' . (int) $start->format( 'w' ) . ' days' )->modify( '+' . ( $i * $rule['interval'] ) . ' weeks' );
				$list = $rule['byday'] ? array_column( $rule['byday'], 1 ) : array( $names[ (int) $start->format( 'w' ) ] );
				foreach ( $list as $day ) {
					$candidates[] = $week->modify( '+' . $days[ $day ] . ' days' );
				}
				break;

			case 'MONTHLY':
				$month = $start->modify( 'first day of this month' )->modify( '+' . ( $i * $rule['interval'] ) . ' months' );
				if ( $rule['byday'] ) {
					foreach ( $rule['byday'] as list( $ord, $day ) ) {
						$candidates = array_merge( $candidates, lmsa_events_calendar_month_weekdays( $month, $days[ $day ], $ord ) );
					}
				} else {
					foreach ( $rule['bymonthday'] ?: array( (int) $start->format( 'j' ) ) as $md ) {
						$dim = (int) $month->format( 't' );
						$md  = $md < 0 ? $dim + $md + 1 : $md;
						if ( $md >= 1 && $md <= $dim ) {
							$candidates[] = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'm' ), $md );
						}
					}
				}
				break;

			case 'YEARLY':
				$y = (int) $start->format( 'Y' ) + $i * $rule['interval'];
				if ( checkdate( (int) $start->format( 'm' ), (int) $start->format( 'd' ), $y ) ) {
					$candidates[] = $start->setDate( $y, (int) $start->format( 'm' ), (int) $start->format( 'd' ) );
				}
				break;
		}

		usort( $candidates, fn( $a, $b ) => $a <=> $b );
		$more = true;
		foreach ( $candidates as $c ) {
			if ( ! $emit( $c->setTime( $h, $mi, $s ) ) ) {
				$more = false;
				break;
			}
		}
		if ( ! $more ) {
			break;
		}
	}
	return $out;
}

/**
 * Dates of a weekday within a month: all of them (ordinal 0), the nth (1..5) or nth from the end (-1..-5).
 *
 * @param DateTimeImmutable $month   Any date in the month (first day is fine).
 * @param int               $weekday 0 = Sunday.
 * @param int               $ord     Ordinal.
 * @return DateTimeImmutable[]
 */
function lmsa_events_calendar_month_weekdays( $month, $weekday, $ord ) {
	$first = $month->modify( 'first day of this month' );
	$d     = $first->modify( '+' . ( ( $weekday - (int) $first->format( 'w' ) + 7 ) % 7 ) . ' days' );
	$all   = array();
	while ( $d->format( 'm' ) === $first->format( 'm' ) ) {
		$all[] = $d;
		$d     = $d->modify( '+7 days' );
	}
	if ( 0 === $ord ) {
		return $all;
	}
	$idx = $ord > 0 ? $ord - 1 : count( $all ) + $ord;
	return isset( $all[ $idx ] ) ? array( $all[ $idx ] ) : array();
}

/**
 * Turn one occurrence into the stored shape.
 *
 * @param array             $ev    Event.
 * @param DateTimeImmutable $start Occurrence start.
 * @param DateTimeImmutable $end   Occurrence end.
 * @return array
 */
function lmsa_events_calendar_occurrence( $ev, $start, $end ) {
	// All-day DTEND is exclusive; timed events ending at midnight also belong to the previous day.
	$last = ( $ev['all_day'] || ( $end > $start && '00:00' === $end->format( 'H:i' ) ) ) ? $end->modify( '-1 day' ) : $end;
	if ( $last < $start ) {
		$last = $start;
	}

	$desc = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />' ), ' ', $ev['description'] ) ) ) );
	$url  = '';
	if ( preg_match( '#https?://[^\s<>"\']+#i', $ev['description'], $m ) ) {
		$url  = rtrim( $m[0], '.,);' );
		$desc = str_replace( $url, '', $desc );
		$desc = trim( preg_replace( array( '/\s+([.,;:])/u', '/\s{2,}/u', '/^[.,;:\s]+|(?:at|see|info|details)[:\s]*$/iu' ), array( '$1', ' ', '' ), $desc ) );
	}

	return array(
		'tz'        => $start->getTimezone()->getName(),
		'start'     => $start->format( 'Y-m-d' ),
		'end'       => $last->format( 'Y-m-d' ),
		'time'      => $ev['all_day'] ? '' : $start->format( 'H:i' ),
		'time_sort' => $ev['all_day'] ? '' : $start->format( 'Hi' ),
		'title'     => $ev['title'],
		'text'      => $desc,
		'url'       => esc_url_raw( $url ),
		'location'  => $ev['location'],
	);
}

/**
 * Default event rules: the club's current labels and links.
 *
 * @return array[]
 */
function lmsa_events_calendar_default_rules() {
	$r    = fn( $type, $pattern, $label, $highlight, $link ) => compact( 'type', 'pattern', 'label', 'highlight', 'link' ) + array( 'hide' => false );
	$hide = fn( $title ) => array(
		'type'      => 'exact',
		'pattern'   => $title,
		'label'     => '',
		'highlight' => false,
		'link'      => '',
		'hide'      => true,
	);
	return array(
		// Holiday markers typed into the club calendar. Whole titles only, so "After Christmas Party" still shows.
		$hide( 'Daylight Saving Time' ),
		$hide( 'Thanksgiving' ),
		$hide( 'Memorial Weekend' ),
		$hide( 'Memorial Day' ),
		$hide( 'Christmas' ),
		$hide( 'Christmas Day' ),
		$hide( 'New Year’s Day' ),
		$hide( 'Independence Day' ),
		$hide( 'Labor Day' ),
		$hide( 'Easter' ),
		$hide( 'Halloween' ),
		$r( 'contains', 'rum race', 'Series race', false, '/regattas-and-races/2010-wednesday-night-rum-race/' ),
		$r( 'contains', 'club race', 'Series race', false, '/regattas-and-races/club-racing/' ),
		$r( 'contains', 'jameson', 'Race', false, '/regattas-and-races/jager-cup-sailing-instructions/' ),
		$r( 'regex', 'mother.?s arm', 'Regatta', true, '/regattas-and-races/mothers-arms-challenge/' ),
		$r( 'contains', 'trans monroe', 'Regatta', true, '/regattas-and-races/lightning-san-juan-21-winter-race/' ),
		$r( 'contains', 'sailfest', 'Regatta', true, 'https://www.regattanetwork.com/event/31676#_home' ),
		$r( 'regex', 'regatta|challenge|mug race|mount dora|\bcup\b', 'Regatta', true, '' ),
		$r( 'contains', 'series', 'Series race', false, '' ),
		$r( 'regex', '\b(race|racing)\b', 'Race', false, '' ),
		$r( 'regex', '\bmeeting\b', 'Meeting', false, '/membership/' ),
		$r( 'contains', 'membership', '', false, '/membership/' ),
	);
}

/**
 * Clean and check a list of event rules (JSON, from the settings page).
 *
 * Each rule: type ("exact", "contains" or "regex"), pattern, label, highlight, link, hide.
 * Exact-rules match the whole title; contains-rules match anywhere in it; regex-rules are regular
 * expressions (no delimiters). All ignore capitals.
 *
 * @param mixed $value JSON string or array.
 * @return array{rules: array[], errors: string[]}
 */
function lmsa_events_calendar_clean_rules( $value ) {
	$list   = is_string( $value ) ? json_decode( $value, true ) : $value;
	$rules  = array();
	$errors = array();
	if ( ! is_array( $list ) ) {
		return array(
			'rules'  => array(),
			'errors' => '' === trim( (string) $value ) ? array() : array( __( 'The rules could not be read.', 'lmsa-events' ) ),
		);
	}

	$n = 0;
	foreach ( $list as $row ) {
		$clean = lmsa_events_calendar_clean_rule( $row );
		if ( null === $clean ) {
			continue;
		}
		++$n;
		foreach ( $clean['errors'] as $message ) {
			/* translators: 1: rule number, 2: what's wrong with it. */
			$errors[] = sprintf( __( 'Rule %1$d: %2$s', 'lmsa-events' ), $n, $message );
		}
		if ( ! $clean['errors'] ) {
			$rules[] = $clean['rule'];
		}
	}
	return array(
		'rules'  => $rules,
		'errors' => $errors,
	);
}

/**
 * Clean and check one event rule. A rule with no label, link or hide is allowed: it has no effect.
 *
 * @param mixed $row Rule as submitted.
 * @return array{rule: array, errors: array<string, string>}|null The rule and what's wrong with it, by
 *                                                                field; null for an empty row, which is ignored.
 */
function lmsa_events_calendar_clean_rule( $row ) {
	if ( ! is_array( $row ) ) {
		return null;
	}
	$text = fn( $v ) => is_scalar( $v ) ? trim( preg_replace( '/[\x00-\x1F\x7F]/u', '', wp_check_invalid_utf8( (string) $v ) ) ) : '';
	$rule = array(
		'type'      => in_array( $row['type'] ?? '', array( 'exact', 'regex' ), true ) ? $row['type'] : 'contains',
		'pattern'   => $text( $row['pattern'] ?? '' ),
		'label'     => sanitize_text_field( $text( $row['label'] ?? '' ) ),
		'highlight' => ! empty( $row['highlight'] ),
		'link'      => $text( $row['link'] ?? '' ),
		'hide'      => ! empty( $row['hide'] ),
	);
	if ( $rule['hide'] ) {
		// A hidden event shows nothing, so a hide rule's label and link don't apply.
		$rule['label']     = '';
		$rule['link']      = '';
		$rule['highlight'] = false;
	}
	if ( '' === $rule['pattern'] && '' === $rule['label'] && '' === $rule['link'] && ! $rule['hide'] ) {
		return null;
	}

	$errors = array();
	if ( '' === $rule['pattern'] ) {
		$errors['pattern'] = __( 'Enter the text or expression to look for in the event title.', 'lmsa-events' );
	} elseif ( 'regex' === $rule['type'] && false === @preg_match( lmsa_events_calendar_regex( $rule['pattern'] ), '' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- validity test.
		/* translators: %s: expression. */
		$errors['pattern'] = sprintf( __( '“%s” is not a valid regular expression.', 'lmsa-events' ), $rule['pattern'] );
	}
	if ( '' !== $rule['link'] && ! preg_match( '#^(https?://|/)#i', $rule['link'] ) ) {
		$errors['link'] = __( 'The link must start with / (a page on this site) or https://', 'lmsa-events' );
	} else {
		$rule['link'] = lmsa_events_sanitize_link( $rule['link'] );
	}
	return array(
		'rule'   => $rule,
		'errors' => $errors,
	);
}

/**
 * Wrap a rule's expression for preg_match: case-insensitive, Unicode. The \x01 delimiter means
 * slashes and other characters in the expression need no escaping.
 *
 * @param string $pattern Expression without delimiters.
 * @return string
 */
function lmsa_events_calendar_regex( $pattern ) {
	return "\x01" . str_replace( "\x01", '', $pattern ) . "\x01iu";
}

/**
 * The saved event rules (or the defaults), ready to use.
 *
 * @return array[]
 */
function lmsa_events_calendar_rules() {
	static $cache = array();
	$saved = lmsa_events_opt( 'calendar_rules' );
	$key   = md5( is_string( $saved ) ? $saved : wp_json_encode( $saved ) );
	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = lmsa_events_calendar_clean_rules( $saved )['rules'];
	}
	return $cache[ $key ];
}

/**
 * Whether a rule matches a title.
 *
 * @param array  $rule  Rule.
 * @param string $title Event title.
 * @return bool
 */
function lmsa_events_calendar_rule_matches( $rule, $title ) {
	if ( 'exact' === $rule['type'] ) {
		$norm = fn( $s ) => mb_strtolower( trim( preg_replace( '/\s+/u', ' ', str_replace( '\'', '’', $s ) ) ) );
		return $norm( $title ) === $norm( $rule['pattern'] );
	}
	if ( 'regex' === $rule['type'] ) {
		return 1 === @preg_match( lmsa_events_calendar_regex( $rule['pattern'] ), $title ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- checked on save; skip quietly if it ever fails.
	}
	return false !== mb_stripos( $title, $rule['pattern'] );
}

/**
 * Apply rules to an event title. An event is hidden if any hide rule matches it. Otherwise the
 * label and the link are each taken from the first matching rule that sets one, so a rule can
 * give a label, a link, or both.
 *
 * @param array[] $rules Clean rules.
 * @param string  $title Event title.
 * @return array{hide: int|null, label: int|null, link: int|null} Which rule (its key in $rules) does each.
 */
function lmsa_events_calendar_apply_rules( $rules, $title ) {
	$by = array(
		'hide'  => null,
		'label' => null,
		'link'  => null,
	);
	foreach ( $rules as $i => $rule ) {
		if ( $rule['hide'] && lmsa_events_calendar_rule_matches( $rule, $title ) ) {
			$by['hide'] = $i;
			return $by;
		}
	}
	foreach ( $rules as $i => $rule ) {
		$label = null === $by['label'] && '' !== $rule['label'];
		$link  = null === $by['link'] && '' !== $rule['link'];
		if ( $rule['hide'] || ( ! $label && ! $link ) || ! lmsa_events_calendar_rule_matches( $rule, $title ) ) {
			continue;
		}
		if ( $label ) {
			$by['label'] = $i;
		}
		if ( $link ) {
			$by['link'] = $i;
		}
		if ( null !== $by['label'] && null !== $by['link'] ) {
			break;
		}
	}
	return $by;
}

/**
 * Label, link and visibility for an event, from the saved rules. A link in the event's calendar
 * description wins.
 *
 * @param array $o Occurrence (title, url).
 * @return array{tag: string, is_regatta: bool, url: string, hidden: bool}
 */
function lmsa_events_calendar_classify( $o ) {
	$rules = lmsa_events_calendar_rules();
	$by    = lmsa_events_calendar_apply_rules( $rules, $o['title'] );
	if ( null !== $by['hide'] ) {
		return array(
			'tag'        => '',
			'is_regatta' => false,
			'url'        => '',
			'hidden'     => true,
		);
	}
	$url = $o['url'] ?? '';
	if ( '' === $url && null !== $by['link'] ) {
		$url = lmsa_events_url( $rules[ $by['link'] ]['link'] );
	}
	return array(
		'tag'        => null !== $by['label'] ? $rules[ $by['label'] ]['label'] : trim( (string) lmsa_events_opt( 'calendar_default_label' ) ),
		'is_regatta' => null !== $by['label'] && $rules[ $by['label'] ]['highlight'],
		'url'        => $url,
		'hidden'     => false,
	);
}
