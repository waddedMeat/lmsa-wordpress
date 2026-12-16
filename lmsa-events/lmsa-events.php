<?php
/**
 * Plugin Name: LMSA Events
 * Description: Upcoming events from the club's Google Calendar (with labels, links and hidden holidays) and the latest racing results, kept up to date on cached pages. The LMSA theme shows them on its home page; with any other theme they're added to the top of the home page, and blocks and shortcodes put them anywhere.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Tested up to: 7.2
 * Requires PHP: 8.1
 * Author: Lake Monroe Sailing Association
 * License: GPL-2.0-or-later
 * Text Domain: lmsa-events
 * Update URI: https://github.com/waddedMeat/lmsa-wordpress
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

const LMSA_EVENTS_FILE = __FILE__;
define( 'LMSA_EVENTS_VERSION', get_file_data( __FILE__, array( 'v' => 'Version' ) )['v'] );

require_once __DIR__ . '/class-lmsa-github-updater.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/calendar.php';
require_once __DIR__ . '/inc/events.php';
require_once __DIR__ . '/inc/live.php';
require_once __DIR__ . '/inc/display.php';

// Updates come from GitHub Releases (the Update URI above), not wordpress.org.
if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	LMSA_GitHub_Updater::register( 'plugin', plugin_basename( __FILE__ ), get_file_data( __FILE__, array( 'uri' => 'Update URI' ) )['uri'] );
}

/**
 * Whether the active theme is an LMSA theme from before this plugin (up to 1.0.x), which reads
 * the calendar and writes the events file itself. The plugin then waits, so the two don't both
 * do it; it starts once the theme is updated.
 *
 * @return bool
 */
function lmsa_events_waiting_for_theme() {
	return function_exists( 'lmsa_calendar_occurrences' );
}

/**
 * Start up, once the theme is loaded (plugins load first, so this can see which theme it is).
 */
function lmsa_events_boot() {
	if ( lmsa_events_waiting_for_theme() ) {
		add_action( 'admin_notices', 'lmsa_events_waiting_notice' );
		return;
	}

	// The hourly job and the events file.
	add_action( LMSA_EVENTS_LIVE_HOOK, 'lmsa_events_live_refresh' );
	add_action( 'admin_init', 'lmsa_events_live_check' );
	add_action( 'save_post_page', 'lmsa_events_live_on_page_save', 99 );
	add_action( 'template_redirect', 'lmsa_events_live_backup' );

	// The settings page (not needed on the site itself).
	if ( is_admin() ) {
		require_once __DIR__ . '/inc/admin.php';
		add_action( 'admin_menu', 'lmsa_events_admin_menu' );
		add_action( 'wp_ajax_lmsa_events_test', 'lmsa_events_settings_test' );
		add_filter( 'plugin_action_links_' . plugin_basename( LMSA_EVENTS_FILE ), 'lmsa_events_settings_link' );
	}

	// The plugin's own lists: home page (themes that don't show events), shortcodes and blocks.
	add_filter( 'the_content', 'lmsa_events_add_to_home', 12 ); // After paragraphs and shortcodes are done.
	add_shortcode( 'lmsa_events', 'lmsa_events_shortcode' );
	add_shortcode( 'lmsa_results', 'lmsa_events_results_shortcode' );
	add_action( 'init', 'lmsa_events_register_blocks' );
}
add_action( 'after_setup_theme', 'lmsa_events_boot', 99 );

/**
 * Admin notice while the plugin waits for the theme update.
 */
function lmsa_events_waiting_notice() {
	if ( ! current_user_can( 'update_themes' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'LMSA Events is installed and starts when the LMSA theme is updated to 1.1 (Dashboard › Updates). Until then, the theme shows the events itself, as before.', 'lmsa-events' ) . '</p></div>';
}

/**
 * Activated: start the hourly job and write the events file (unless waiting for the theme).
 */
function lmsa_events_activate() {
	if ( ! lmsa_events_waiting_for_theme() ) {
		lmsa_events_live_activate();
	}
}
register_activation_hook( __FILE__, 'lmsa_events_activate' );

/**
 * Deactivated: stop the hourly job (unless the old theme runs it).
 */
function lmsa_events_deactivate() {
	if ( ! lmsa_events_waiting_for_theme() ) {
		lmsa_events_live_deactivate();
	}
}
register_deactivation_hook( __FILE__, 'lmsa_events_deactivate' );
