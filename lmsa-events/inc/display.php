<?php
/**
 * The plugin's own lists of upcoming events and latest results, for any theme.
 *
 * - With a theme that doesn't show events itself (anything but the LMSA theme, such as the
 *   default theme WordPress falls back on), both lists are added to the top of the home page.
 * - Anywhere: the "LMSA upcoming events" and "LMSA latest results" blocks, or the
 *   [lmsa_events limit="5"] and [lmsa_results limit="4"] shortcodes.
 *
 * Saved copies of pages stay current: a small script reads the same file as the LMSA theme's
 * home page (see inc/live.php) and redraws the lists; events that are over are hidden even if the
 * file can't be read.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the active theme shows the events itself (the LMSA theme declares this).
 *
 * @return bool
 */
function lmsa_events_theme_shows_events() {
	return current_theme_supports( 'lmsa-events' );
}

/**
 * Upcoming events list.
 *
 * @param int $limit Number of events.
 * @return string HTML.
 */
function lmsa_events_list_html( $limit = 5 ) {
	$limit  = max( 1, min( 12, (int) $limit ) ); // The file holds 12, so saved pages can show as many.
	$events = lmsa_events_upcoming( $limit );
	lmsa_events_list_assets();

	$html = '<ul class="lmsa-events-list" data-lmsa-events-list="events" data-limit="' . esc_attr( $limit ) . '">';
	foreach ( $events as $event ) {
		$html .= lmsa_events_item_html( $event );
	}
	$html .= '</ul>';
	$html .= '<p class="lmsa-events-empty"' . ( $events ? ' hidden' : '' ) . '>' . esc_html__( 'No upcoming events right now. New dates are added to the club calendar as they are scheduled.', 'lmsa-events' ) . '</p>';
	return '<div class="lmsa-events">' . $html . '</div>';
}

/**
 * One event in the list. Same markup as the script's (assets/js/list.js).
 *
 * @param array $event Event from lmsa_events_upcoming().
 * @return string HTML.
 */
function lmsa_events_item_html( $event ) {
	$title = esc_html( $event['title'] );
	if ( $event['url'] ) {
		$title = '<a href="' . esc_url( $event['url'] ) . '">' . $title . '</a>';
	}
	return sprintf(
		'<li%1$s><span class="lmsa-events-when">%2$s</span><span class="lmsa-events-title">%3$s</span>%4$s</li>',
		lmsa_events_live_event_attrs( $event ),
		esc_html( $event['range'] ),
		$title,
		$event['tag'] ? '<span class="lmsa-events-tag' . ( $event['is_regatta'] ? ' is-highlighted' : '' ) . '">' . esc_html( $event['tag'] ) . '</span>' : ''
	);
}

/**
 * Latest results list.
 *
 * @param int $limit Number of results.
 * @return string HTML.
 */
function lmsa_events_results_html( $limit = 4 ) {
	$limit   = max( 1, min( 4, (int) $limit ) ); // The file holds 4.
	$results = lmsa_events_latest_results( $limit );
	lmsa_events_list_assets();

	$html = '<ul class="lmsa-events-list" data-lmsa-events-list="results" data-limit="' . esc_attr( $limit ) . '">';
	foreach ( $results as $r ) {
		$html .= sprintf(
			'<li data-live-id="%1$s"><span class="lmsa-events-title"><a href="%2$s">%3$s</a></span>%4$s</li>',
			esc_attr( lmsa_events_live_result( $r )['id'] ),
			esc_url( $r['url'] ),
			esc_html( $r['title'] ),
			$r['is_pdf'] ? '<span class="lmsa-events-tag">PDF</span>' : ''
		);
	}
	$html .= '</ul>';
	$html .= '<p class="lmsa-events-empty"' . ( $results ? ' hidden' : '' ) . '>' . esc_html__( 'Results are posted after each race.', 'lmsa-events' ) . '</p>';
	$all   = lmsa_events_results_url();
	if ( $all ) {
		$html .= '<p class="lmsa-events-more"><a href="' . esc_url( $all ) . '">' . esc_html__( 'All results', 'lmsa-events' ) . '</a></p>';
	}
	return '<div class="lmsa-events">' . $html . '</div>';
}

/**
 * The lists' styles and script, once per page.
 */
function lmsa_events_list_assets() {
	if ( wp_script_is( 'lmsa-events-list', 'enqueued' ) || is_admin() ) {
		return;
	}
	wp_enqueue_style( 'lmsa-events-list', plugins_url( 'assets/css/list.css', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION );
	wp_enqueue_script( 'lmsa-events-list', plugins_url( 'assets/js/list.js', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$config = lmsa_events_live_config();
	if ( $config ) {
		$config['pdf']        = 'PDF';
		$config['noEvents']   = __( 'No upcoming events right now. New dates are added to the club calendar as they are scheduled.', 'lmsa-events' );
		$config['noResults']  = __( 'Results are posted after each race.', 'lmsa-events' );
		wp_add_inline_script( 'lmsa-events-list', 'var lmsaEventsList = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}
}

/**
 * Both lists with headings, for the top of the home page.
 *
 * @return string HTML.
 */
function lmsa_events_home_html() {
	return '<section class="lmsa-events-home" aria-label="' . esc_attr__( 'Club events and results', 'lmsa-events' ) . '">'
		. '<div><h2 class="lmsa-events-heading">' . esc_html__( 'Upcoming events', 'lmsa-events' ) . '</h2>' . lmsa_events_list_html( 5 ) . '</div>'
		. '<div><h2 class="lmsa-events-heading">' . esc_html__( 'Latest results', 'lmsa-events' ) . '</h2>' . lmsa_events_results_html( 4 ) . '</div>'
		. '</section>';
}

/**
 * Add both lists to the top of the home page's content, with themes that don't show events.
 * Not while the page's <head> is being written (some plugins read the content there for a
 * description). Block themes build the page before the <head>, so that can't be the test.
 *
 * @param string $content Content.
 * @return string
 */
function lmsa_events_add_to_home( $content ) {
	static $done = false;
	if ( $done || is_admin() || lmsa_events_theme_shows_events() || ! is_front_page() || 'page' !== get_option( 'show_on_front' )
		|| (int) get_the_ID() !== (int) get_option( 'page_on_front' ) || doing_action( 'wp_head' ) ) {
		return $content;
	}
	$done = true;
	return lmsa_events_home_html() . $content;
}

/**
 * [lmsa_events limit="5"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lmsa_events_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 5 ), $atts, 'lmsa_events' );
	return lmsa_events_skip_on_theme_home() ? '' : lmsa_events_list_html( $atts['limit'] );
}

/**
 * [lmsa_results limit="4"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lmsa_events_results_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 4 ), $atts, 'lmsa_results' );
	return lmsa_events_skip_on_theme_home() ? '' : lmsa_events_results_html( $atts['limit'] );
}

/**
 * On the home page of a theme that shows events itself (the LMSA theme), a list placed in the
 * page would repeat them: leave it out there.
 *
 * @return bool
 */
function lmsa_events_skip_on_theme_home() {
	return lmsa_events_theme_shows_events() && is_front_page() && ! is_admin() && ! wp_is_serving_rest_request();
}

/**
 * The two blocks (rendered on the server; the editor shows a live preview).
 */
function lmsa_events_register_blocks() {
	wp_register_script(
		'lmsa-events-blocks',
		plugins_url( 'assets/js/blocks.js', LMSA_EVENTS_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		LMSA_EVENTS_VERSION,
		true
	);
	wp_register_style( 'lmsa-events-list', plugins_url( 'assets/css/list.css', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION );
	register_block_type(
		'lmsa-events/upcoming',
		array(
			'api_version'     => 3,
			'title'           => __( 'LMSA upcoming events', 'lmsa-events' ),
			'category'        => 'widgets',
			'editor_script'   => 'lmsa-events-blocks',
			'editor_style'    => 'lmsa-events-list',
			'attributes'      => array(
				'limit' => array(
					'type'    => 'number',
					'default' => 5,
				),
			),
			'render_callback' => fn( $atts ) => lmsa_events_skip_on_theme_home() ? '' : lmsa_events_list_html( $atts['limit'] ?? 5 ),
		)
	);
	register_block_type(
		'lmsa-events/results',
		array(
			'api_version'     => 3,
			'title'           => __( 'LMSA latest results', 'lmsa-events' ),
			'category'        => 'widgets',
			'editor_script'   => 'lmsa-events-blocks',
			'editor_style'    => 'lmsa-events-list',
			'attributes'      => array(
				'limit' => array(
					'type'    => 'number',
					'default' => 4,
				),
			),
			'render_callback' => fn( $atts ) => lmsa_events_skip_on_theme_home() ? '' : lmsa_events_results_html( $atts['limit'] ?? 4 ),
		)
	);
}
