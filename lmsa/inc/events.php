<?php
/**
 * Events and results on the home page, from the LMSA Events plugin.
 *
 * The plugin reads the club calendar, applies the label rules, finds the latest results and
 * keeps uploads/lmsa/home.json up to date; the theme shows them in its own design. Without the
 * plugin, the home page shows a link to the calendar instead, and the Dashboard says what's
 * missing.
 *
 * Saved copies of the home page stay current: assets/js/live.js reads the plugin's file and
 * redraws the "Next up" strip, the event cards and the results list. It stays in the theme
 * because it draws the theme's markup (and pages saved before the plugin existed load it from
 * here).
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the LMSA Events plugin is active (and running).
 *
 * @return bool
 */
function lmsa_has_events() {
	return function_exists( 'lmsa_events_upcoming' ) && ! lmsa_events_waiting_for_theme();
}

/**
 * Upcoming events, soonest first.
 *
 * @param int $limit Maximum number.
 * @return array[] Events (see lmsa_events_upcoming() in the plugin); empty without the plugin.
 */
function lmsa_upcoming_events( $limit ) {
	return lmsa_has_events() ? lmsa_events_upcoming( $limit ) : array();
}

/**
 * Latest result links.
 *
 * @param int $limit Maximum number.
 * @return array[] Each: title, url, is_pdf; empty without the plugin.
 */
function lmsa_latest_results( $limit ) {
	return lmsa_has_events() ? lmsa_events_latest_results( $limit ) : array();
}

/**
 * Attributes that mark an event (card or "Next up" strip) for the live script.
 *
 * @param array $event Event from lmsa_upcoming_events().
 * @return string Escaped attributes, with a leading space.
 */
function lmsa_live_event_attrs( $event ) {
	return lmsa_has_events() ? lmsa_events_live_event_attrs( $event ) : '';
}

/**
 * Id that marks a result for the live script.
 *
 * @param array $result Result from lmsa_latest_results().
 * @return string
 */
function lmsa_live_result_id( $result ) {
	return lmsa_has_events() ? lmsa_events_live_result( $result )['id'] : '';
}

/**
 * Whether this page view is the home page with the live parts.
 *
 * @return bool
 */
function lmsa_live_applies() {
	return is_front_page() && 'page' === get_option( 'show_on_front' ) && ! is_paged() && ! is_customize_preview();
}

/**
 * The home page script, with what it needs to know.
 */
function lmsa_live_enqueue() {
	if ( ! lmsa_has_events() || ! lmsa_live_applies() ) {
		return;
	}
	$config = lmsa_events_live_config();
	if ( ! $config ) {
		return;
	}
	wp_enqueue_script( 'lmsa-live', get_template_directory_uri() . '/assets/js/live.js', array(), LMSA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$config += array(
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
 * Dashboard notice when the LMSA Events plugin isn't active.
 */
function lmsa_events_missing_notice() {
	if ( lmsa_has_events() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'themes', 'update-core' ), true ) ) {
		return;
	}
	$installed = file_exists( WP_PLUGIN_DIR . '/lmsa-events/lmsa-events.php' );
	$message   = $installed
		? __( 'The LMSA theme shows the club’s events and results with the LMSA Events plugin, which is installed but not active. Activate it under Plugins.', 'lmsa' )
		: __( 'The LMSA theme shows the club’s events and results with the LMSA Events plugin, which isn’t installed. Download lmsa-events-plugin.zip from the latest LMSA release on GitHub, then upload it under Plugins › Add New › Upload Plugin and activate it.', 'lmsa' );
	echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
}
add_action( 'admin_notices', 'lmsa_events_missing_notice' );
