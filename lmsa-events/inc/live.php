<?php
/**
 * Up-to-date events and results on saved copies of pages.
 *
 * The host's CDN and visitors' browsers can keep a copy of a page for weeks, and the host
 * replaces any cache header WordPress sends, so the events and results built into a saved page
 * can be out of date. WordPress keeps a small static file with the upcoming events and the
 * latest results, refreshed every hour in the background. A short script in the page (the LMSA
 * theme's, or this plugin's for its own lists) reads it (the web server sends it without running
 * WordPress) and redraws those parts when they changed. If the file can't be read, the script
 * still hides events that are over.
 *
 * The file's address, the job's name and the file's contents are the same as when the LMSA theme
 * did this itself (up to 1.0.x), so pages saved back then keep updating.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

const LMSA_EVENTS_LIVE_HOOK    = 'lmsa_live_refresh'; // The theme's name for it up to 1.0.x: a job already scheduled carries on.
const LMSA_EVENTS_LIVE_EVENTS  = 12; // Events in the file: more than any layout shows, so past ones can drop off.
const LMSA_EVENTS_LIVE_RESULTS = 4;
const LMSA_EVENTS_LIVE_SHOWN   = 'lmsa_events_cached_version'; // Option: the events and results when the site cache was last cleared for them.
const LMSA_EVENTS_LIVE_STALE   = 2 * HOUR_IN_SECONDS; // The page asks WordPress to run its scheduled jobs when the file is older.

/**
 * Where the file lives: uploads/lmsa/home.json.
 *
 * @return array{dir: string, file: string, url: string}|null Null if uploads aren't available.
 */
function lmsa_events_live_location() {
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return null;
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'lmsa';
	return array(
		'dir'  => $dir,
		'file' => $dir . '/home.json',
		'url'  => set_url_scheme( trailingslashit( $uploads['baseurl'] ) . 'lmsa/home.json' ),
	);
}

/**
 * An event as the file and the page's script see it.
 *
 * "ends" is when the event is over (midnight after its last day, in its time zone); "id" changes
 * whenever anything shown changes, so the script can tell whether the page needs redrawing.
 *
 * @param array $event Event from lmsa_events_upcoming().
 * @return array
 */
function lmsa_events_live_event( $event ) {
	$item = array(
		'title'   => (string) $event['title'],
		'url'     => esc_url_raw( (string) $event['url'] ),
		'tag'     => (string) $event['tag'],
		'regatta' => (bool) $event['is_regatta'],
		'start'   => (string) $event['start'],
		'month'   => (string) $event['month'],
		'day'     => (string) $event['day'],
		'weekday' => (string) $event['weekday'],
		'time'    => (string) ( $event['time_label'] ?? '' ),
		'text'    => (string) $event['text'],
		'range'   => (string) $event['range'],
		'ends'    => ( new DateTimeImmutable( $event['end'], lmsa_events_tz( $event ) ) )->modify( '+1 day' )->getTimestamp(),
	);
	return array( 'id' => substr( md5( wp_json_encode( $item ) ), 0, 12 ) ) + $item;
}

/**
 * A result link as the file and the page's script see it.
 *
 * @param array $result Result from lmsa_events_latest_results().
 * @return array
 */
function lmsa_events_live_result( $result ) {
	$item = array(
		'title' => (string) $result['title'],
		'url'   => esc_url_raw( (string) $result['url'] ),
		'pdf'   => (bool) $result['is_pdf'],
	);
	return array( 'id' => substr( md5( wp_json_encode( $item ) ), 0, 12 ) ) + $item;
}

/**
 * Contents of the file. "events" is null when there's no calendar to read (no feed set, or it
 * has never loaded): the script then leaves the page's events as they are, apart from hiding
 * past ones.
 *
 * @return array
 */
function lmsa_events_live_data() {
	return array(
		'generated' => time(),
		'events'    => null === lmsa_events_calendar_occurrences() ? null : array_map( 'lmsa_events_live_event', lmsa_events_upcoming( LMSA_EVENTS_LIVE_EVENTS ) ),
		'results'   => array_map( 'lmsa_events_live_result', lmsa_events_latest_results( LMSA_EVENTS_LIVE_RESULTS ) ),
	);
}

/**
 * Write the file (to a temporary file first, so readers never see half a file).
 *
 * @return bool Whether it was written.
 */
function lmsa_events_live_write() {
	$loc = lmsa_events_live_location();
	if ( ! $loc || ! wp_mkdir_p( $loc['dir'] ) ) {
		return false;
	}
	$json = wp_json_encode( lmsa_events_live_data() );
	if ( ! $json ) {
		return false;
	}
	$tmp = $loc['file'] . '.' . wp_generate_password( 8, false ) . '.tmp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file in uploads.
	if ( false === file_put_contents( $tmp, $json, LOCK_EX ) ) {
		wp_delete_file( $tmp ); // A partly written file (disk full), if any.
		return false;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic replace.
	if ( ! rename( $tmp, $loc['file'] ) ) {
		wp_delete_file( $tmp );
		return false;
	}
	return true;
}

/**
 * Rewrite the file once, at the end of the request, after WordPress has finished saving and
 * clearing its caches (several changes in one request make one write).
 */
function lmsa_events_live_queue_write() {
	if ( ! has_action( 'shutdown', 'lmsa_events_live_write' ) ) {
		add_action( 'shutdown', 'lmsa_events_live_write' );
	}
}

/**
 * The hourly job: fetch the calendar, rewrite the file, and clear the site cache if anything
 * shown changed.
 */
function lmsa_events_live_refresh() {
	lmsa_events_calendar_refresh();
	lmsa_events_live_write();
	lmsa_events_live_clear_cache();
}

/**
 * Clear the host's page cache (GoDaddy's gateway and its CDN) when the events or results differ
 * from those it was last cleared for: an event added, edited, moved, cancelled or over, or new
 * results. Changes to events too far ahead to be in any list don't count.
 *
 * This is what "Flush Cache" in wp-admin does, through GoDaddy's own plugin; on other hosts it
 * does nothing. GoDaddy clears at the end of the request and may skip it (it limits how often),
 * so the new version is only remembered once it reports that it cleared: otherwise the next
 * hourly run tries again. The version isn't compared with home.json, which page views and page
 * saves rewrite too.
 *
 * @param bool $always Clear even if the events and results are the same (the settings were saved).
 */
function lmsa_events_live_clear_cache( $always = false ) {
	$host = $GLOBALS['wpaas_cache_class'] ?? null;
	if ( ! is_object( $host ) || ! is_callable( array( $host, 'do_ban' ) ) ) {
		return;
	}
	$data = lmsa_events_live_data();
	if ( null === $data['events'] && ! $always ) {
		return; // The calendar has never loaded, so there's nothing to compare.
	}
	$version = md5( wp_json_encode( array( array_column( (array) $data['events'], 'id' ), array_column( $data['results'], 'id' ) ) ) );
	if ( ! $always && get_option( LMSA_EVENTS_LIVE_SHOWN ) === $version ) {
		return;
	}
	add_action(
		'wpaas_cache_banned',
		static function () use ( $version ) {
			update_option( LMSA_EVENTS_LIVE_SHOWN, $version, false );
		}
	);
	$host->do_ban();
}

/**
 * Make sure the hourly job is scheduled.
 */
function lmsa_events_live_schedule() {
	if ( ! wp_next_scheduled( LMSA_EVENTS_LIVE_HOOK ) ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', LMSA_EVENTS_LIVE_HOOK );
	}
}

/**
 * Self-repair on any admin screen (an update installs the plugin without "activating" it):
 * schedule the job and create the file if it's missing.
 */
function lmsa_events_live_check() {
	lmsa_events_live_schedule();
	$loc = lmsa_events_live_location();
	if ( $loc && ! file_exists( $loc['file'] ) ) {
		lmsa_events_live_queue_write();
	}
}

/**
 * Plugin activated (or woken up): start the job and write the file.
 */
function lmsa_events_live_activate() {
	lmsa_events_live_schedule();
	lmsa_events_live_queue_write();
}

/**
 * Plugin deactivated: stop the job (activating it again starts it).
 */
function lmsa_events_live_deactivate() {
	wp_clear_scheduled_hook( LMSA_EVENTS_LIVE_HOOK );
}

/**
 * A page was saved: the results page may have changed.
 *
 * @param int $post_id Post ID.
 */
function lmsa_events_live_on_page_save( $post_id ) {
	if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
		lmsa_events_live_queue_write();
	}
}

/**
 * Backup for the hourly job: when someone views the home page and the file is missing or more
 * than an hour old, rewrite it at the end of that page view. Also puts the job back if it's
 * missing, so it doesn't wait for someone to open wp-admin.
 */
function lmsa_events_live_backup() {
	if ( ! is_front_page() || is_paged() || is_customize_preview() ) {
		return;
	}
	lmsa_events_live_schedule();
	$loc = lmsa_events_live_location();
	if ( ! $loc ) {
		return;
	}
	$age = file_exists( $loc['file'] ) ? time() - (int) filemtime( $loc['file'] ) : PHP_INT_MAX;
	if ( $age > HOUR_IN_SECONDS + 5 * MINUTE_IN_SECONDS ) {
		lmsa_events_live_queue_write();
	}
}

/**
 * What a page script needs to read the file: its address, WordPress's scheduled-jobs address
 * (asked to run when the file is old) and how old is too old.
 *
 * @return array{url: string, cron: string, stale: int}|null Null if uploads aren't available.
 */
function lmsa_events_live_config() {
	$loc = lmsa_events_live_location();
	if ( ! $loc ) {
		return null;
	}
	return array(
		'url'   => $loc['url'],
		'cron'  => site_url( 'wp-cron.php' ),
		'stale' => LMSA_EVENTS_LIVE_STALE,
	);
}

/**
 * Attributes that mark an event for a page script: its id and when it's over.
 *
 * @param array $event Event from lmsa_events_upcoming().
 * @return string Escaped attributes, with a leading space.
 */
function lmsa_events_live_event_attrs( $event ) {
	$item = lmsa_events_live_event( $event );
	return sprintf( ' data-live-id="%s" data-live-ends="%d"', esc_attr( $item['id'] ), $item['ends'] );
}
