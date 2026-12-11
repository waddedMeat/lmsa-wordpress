<?php
/**
 * Up-to-date events and results on saved copies of the home page.
 *
 * The host's CDN and visitors' browsers can keep a copy of a page for weeks, and the host
 * replaces any cache header WordPress sends, so the events and results built into a saved home
 * page can be out of date. WordPress keeps a small static file with the upcoming events and the
 * latest results, refreshed every hour in the background. A short script in the home page reads
 * it (the web server sends it without running WordPress) and redraws those parts when they
 * changed. If the file can't be read, the script still hides events that are over.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

const LMSA_LIVE_HOOK    = 'lmsa_live_refresh';
const LMSA_LIVE_EVENTS  = 12; // Events in the file: more than any layout shows, so past ones can drop off.
const LMSA_LIVE_RESULTS = 4;
const LMSA_LIVE_STALE   = 2 * HOUR_IN_SECONDS; // The page asks WordPress to run its scheduled jobs when the file is older.

/**
 * Where the file lives: uploads/lmsa/home.json.
 *
 * @return array{dir: string, file: string, url: string}|null Null if uploads aren't available.
 */
function lmsa_live_location() {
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
 * @param array $event Event from lmsa_upcoming_events().
 * @return array
 */
function lmsa_live_event( $event ) {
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
		'ends'    => ( new DateTimeImmutable( $event['end'], lmsa_event_tz( $event ) ) )->modify( '+1 day' )->getTimestamp(),
	);
	return array( 'id' => substr( md5( wp_json_encode( $item ) ), 0, 12 ) ) + $item;
}

/**
 * A result link as the file and the page's script see it.
 *
 * @param array $result Result from lmsa_latest_results().
 * @return array
 */
function lmsa_live_result( $result ) {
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
function lmsa_live_data() {
	return array(
		'generated' => time(),
		'events'    => null === lmsa_calendar_occurrences() ? null : array_map( 'lmsa_live_event', lmsa_upcoming_events( LMSA_LIVE_EVENTS ) ),
		'results'   => array_map( 'lmsa_live_result', lmsa_latest_results( LMSA_LIVE_RESULTS ) ),
	);
}

/**
 * Write the file (to a temporary file first, so readers never see half a file).
 *
 * @return bool Whether it was written.
 */
function lmsa_live_write() {
	$loc = lmsa_live_location();
	if ( ! $loc || ! wp_mkdir_p( $loc['dir'] ) ) {
		return false;
	}
	$json = wp_json_encode( lmsa_live_data() );
	if ( ! $json ) {
		return false;
	}
	$tmp = $loc['file'] . '.' . wp_generate_password( 8, false ) . '.tmp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file in uploads.
	if ( false === file_put_contents( $tmp, $json, LOCK_EX ) ) {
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
function lmsa_live_queue_write() {
	if ( ! has_action( 'shutdown', 'lmsa_live_write' ) ) {
		add_action( 'shutdown', 'lmsa_live_write' );
	}
}

/**
 * The hourly job: fetch the calendar, then rewrite the file.
 */
function lmsa_live_refresh() {
	lmsa_calendar_refresh();
	lmsa_live_write();
}
add_action( LMSA_LIVE_HOOK, 'lmsa_live_refresh' );

/**
 * Make sure the hourly job is scheduled.
 */
function lmsa_live_schedule() {
	if ( ! wp_next_scheduled( LMSA_LIVE_HOOK ) ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', LMSA_LIVE_HOOK );
	}
}

/**
 * Self-repair on any admin screen (an update installs the theme without "activating" it):
 * schedule the job and create the file if it's missing.
 */
function lmsa_live_check() {
	lmsa_live_schedule();
	$loc = lmsa_live_location();
	if ( $loc && ! file_exists( $loc['file'] ) ) {
		lmsa_live_queue_write();
	}
}
add_action( 'admin_init', 'lmsa_live_check' );

/**
 * Theme activated: start the job and write the file.
 */
function lmsa_live_activate() {
	lmsa_live_schedule();
	lmsa_live_queue_write();
}
add_action( 'after_switch_theme', 'lmsa_live_activate' );

/**
 * Theme switched away: stop the job (the new theme starts it again if it is an LMSA design).
 */
function lmsa_live_deactivate() {
	wp_clear_scheduled_hook( LMSA_LIVE_HOOK );
}
add_action( 'switch_theme', 'lmsa_live_deactivate' );

// Calendar settings saved: rewrite now (after lmsa_calendar_flush, so the feed is read afresh).
add_action( 'customize_save_after', 'lmsa_live_queue_write', 20 );

/**
 * A page was saved: the results page may have changed.
 *
 * @param int $post_id Post ID.
 */
function lmsa_live_on_page_save( $post_id ) {
	if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
		lmsa_live_queue_write();
	}
}
add_action( 'save_post_page', 'lmsa_live_on_page_save', 99 );

/**
 * Whether this page view is the home page with the live parts.
 *
 * @return bool
 */
function lmsa_live_applies() {
	return is_front_page() && 'page' === get_option( 'show_on_front' ) && ! is_paged() && ! is_customize_preview();
}

/**
 * The home page script, with what it needs to know. Also a backup for the hourly job: when the
 * file is missing or more than an hour old, rewrite it at the end of this page view (from what
 * this page view has already loaded).
 */
function lmsa_live_enqueue() {
	if ( ! lmsa_live_applies() ) {
		return;
	}
	$loc = lmsa_live_location();
	if ( ! $loc ) {
		return;
	}
	$age = file_exists( $loc['file'] ) ? time() - (int) filemtime( $loc['file'] ) : PHP_INT_MAX;
	if ( $age > HOUR_IN_SECONDS + 5 * MINUTE_IN_SECONDS ) {
		lmsa_live_queue_write();
	}

	wp_enqueue_script( 'lmsa-live', get_template_directory_uri() . '/assets/js/live.js', array(), LMSA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$config = array(
		'url'      => $loc['url'],
		'cron'     => site_url( 'wp-cron.php' ),
		'stale'    => LMSA_LIVE_STALE,
		'icons'    => array(
			'arrow'    => lmsa_icon( 'arrow', 18 ),
			'download' => lmsa_icon( 'download', 18 ),
		),
		'pdf'      => __( 'PDF', 'lmsa' ),
		'noResult' => __( 'Results are posted after each race.', 'lmsa' ),
	);
	wp_add_inline_script( 'lmsa-live', 'var lmsaLive = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'lmsa_live_enqueue' );

/**
 * Attributes that mark an event (card or "Next up" strip) for the script.
 *
 * @param array $event Event from lmsa_upcoming_events().
 * @return string Escaped attributes, with a leading space.
 */
function lmsa_live_event_attrs( $event ) {
	$item = lmsa_live_event( $event );
	return sprintf( ' data-live-id="%s" data-live-ends="%d"', esc_attr( $item['id'] ), $item['ends'] );
}
