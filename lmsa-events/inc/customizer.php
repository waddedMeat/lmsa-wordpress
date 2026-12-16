<?php
/**
 * Customizer section for the events: the calendar feed, the label and link rules, the default
 * label and (when the theme doesn't already offer it) the results page.
 *
 * With the LMSA theme it sits in the theme's "LMSA Site Content" panel, as before; with any other
 * theme it's a section of its own.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clean the event rules for saving (JSON).
 *
 * @param string $value Submitted JSON.
 * @return string
 */
function lmsa_events_sanitize_rules( $value ) {
	$clean = lmsa_events_calendar_clean_rules( $value );
	// Keep invalid rules too (validation blocks the save anyway), so nothing typed is lost.
	return wp_json_encode( $clean['errors'] ? ( json_decode( (string) $value, true ) ?: array() ) : $clean['rules'] );
}

/**
 * Check the event rules before they're saved; problems are shown under the list.
 *
 * @param WP_Error $validity Validity object.
 * @param string   $value    Submitted rules.
 * @return WP_Error
 */
function lmsa_events_validate_rules( $validity, $value ) {
	foreach ( lmsa_events_calendar_clean_rules( $value )['errors'] as $i => $message ) {
		$validity->add( 'lmsa_calendar_rules_' . $i, $message );
	}
	return $validity;
}

/**
 * Register the section and its controls. Runs after the theme's own Customizer setup, so the
 * theme's panel (and its results page setting, if any) already exist.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function lmsa_events_customize_register( $wp_customize ) {
	require_once __DIR__ . '/class-lmsa-events-rules-control.php';
	$defaults = lmsa_events_defaults();

	$setting = function ( $key, $sanitize, $validate = null ) use ( $wp_customize, $defaults ) {
		$wp_customize->add_setting(
			"lmsa_options[{$key}]",
			array(
				'type'              => 'option',
				'default'           => $defaults[ $key ],
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => $sanitize,
				'validate_callback' => $validate,
				'transport'         => 'refresh',
			)
		);
	};

	$in_theme_panel = (bool) $wp_customize->get_panel( 'lmsa_content' );
	$wp_customize->add_section(
		'lmsa_events',
		array(
			'title'       => $in_theme_panel ? __( 'Home page: upcoming events', 'lmsa-events' ) : __( 'LMSA events', 'lmsa-events' ),
			'panel'       => $in_theme_panel ? 'lmsa_content' : '',
			'priority'    => $in_theme_panel ? 20 : 160,
			'description' => __( 'Events come from the club calendar automatically: add, move or cancel them in Google Calendar and the site updates within an hour.', 'lmsa-events' ),
		)
	);

	$setting( 'calendar_feed', 'lmsa_events_sanitize_link' );
	$wp_customize->add_control(
		'lmsa_options[calendar_feed]',
		array(
			'label'       => __( 'Calendar feed (iCal address)', 'lmsa-events' ),
			'section'     => 'lmsa_events',
			'type'        => 'text',
			'description' => __( 'In Google Calendar: Settings › the club calendar › “Public address in iCal format”. If it can’t be reached, the last copy loaded is shown.', 'lmsa-events' ),
		)
	);

	$setting( 'calendar_rules', 'lmsa_events_sanitize_rules', 'lmsa_events_validate_rules' );
	$wp_customize->add_control(
		new LMSA_Events_Rules_Control(
			$wp_customize,
			'lmsa_options[calendar_rules]',
			array(
				'label'       => __( 'Event labels and links', 'lmsa-events' ),
				'section'     => 'lmsa_events',
				'description' => __( 'Each rule looks at the event title and can give the event a label (like “Regatta”), a link, or both, or hide it (for holidays typed into the calendar). Rules are checked from the top: an event gets the label of the first matching rule that has a label, and the link of the first matching rule that has a link. Use the arrows to change the order. Any matching hide rule hides the event, whatever its position. A link in the event’s Google Calendar description always wins. Capitals are ignored.', 'lmsa-events' ),
			)
		)
	);

	$setting( 'calendar_default_label', 'sanitize_text_field' );
	$wp_customize->add_control(
		'lmsa_options[calendar_default_label]',
		array(
			'label'       => __( 'Label when no rule matches', 'lmsa-events' ),
			'section'     => 'lmsa_events',
			'type'        => 'text',
			'description' => __( 'Leave empty to show no label on those events.', 'lmsa-events' ),
		)
	);

	// The LMSA theme has this under "Club details" (it links to the page too); otherwise add it here.
	if ( ! $wp_customize->get_setting( 'lmsa_options[results_page]' ) ) {
		$setting( 'results_page', 'lmsa_events_sanitize_link' );
		$wp_customize->add_control(
			'lmsa_options[results_page]',
			array(
				'label'       => __( 'Racing results page', 'lmsa-events' ),
				'section'     => 'lmsa_events',
				'type'        => 'text',
				'description' => __( 'The latest results list shows the newest links from this page.', 'lmsa-events' ),
			)
		);
	}
}

/**
 * Settings saved in the Customizer: fetch the calendar afresh, then rewrite the file (after the
 * cached feed is cleared).
 */
function lmsa_events_customize_saved() {
	lmsa_events_calendar_flush();
	lmsa_events_live_queue_write();
}
