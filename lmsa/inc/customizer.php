<?php
/**
 * Customizer panel: Appearance › Customize › LMSA Site Content.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize a URL or a site-relative path.
 *
 * @param string $value URL or path.
 * @return string
 */
function lmsa_sanitize_link( $value ) {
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
 * Clean the event rules for saving (JSON).
 *
 * @param string $value Submitted JSON.
 * @return string
 */
function lmsa_sanitize_calendar_rules( $value ) {
	$clean = lmsa_calendar_clean_rules( $value );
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
function lmsa_validate_calendar_rules( $validity, $value ) {
	foreach ( lmsa_calendar_clean_rules( $value )['errors'] as $i => $message ) {
		$validity->add( 'lmsa_calendar_rules_' . $i, $message );
	}
	return $validity;
}

/**
 * Register sections and controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function lmsa_customize_register( $wp_customize ) {
	require_once get_template_directory() . '/inc/class-lmsa-rules-control.php';
	$defaults = lmsa_option_defaults();

	$add = function ( $key, $section, $label, $type = 'text', $args = array() ) use ( $wp_customize, $defaults ) {
		$validate = $args['validate_callback'] ?? null;
		unset( $args['validate_callback'] );
		$sanitize = array(
			'text'     => 'sanitize_text_field',
			'textarea' => 'sanitize_textarea_field',
			'rules'    => 'lmsa_sanitize_calendar_rules',
			'url'      => 'lmsa_sanitize_link',
			'image'    => 'absint',
		);
		$wp_customize->add_setting(
			"lmsa_options[{$key}]",
			array(
				'type'              => 'option',
				'default'           => $defaults[ $key ] ?? '',
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => $sanitize[ $type ] ?? 'sanitize_text_field',
				'transport'         => 'refresh',
				'validate_callback' => $validate,
			)
		);

		if ( 'rules' === $type ) {
			$wp_customize->add_control(
				new LMSA_Rules_Control(
					$wp_customize,
					"lmsa_options[{$key}]",
					array_merge(
						array(
							'label'   => $label,
							'section' => $section,
						),
						$args
					)
				)
			);
			return;
		}

		if ( 'image' === $type ) {
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					"lmsa_options[{$key}]",
					array_merge(
						array(
							'label'     => $label,
							'section'   => $section,
							'mime_type' => 'image',
						),
						$args
					)
				)
			);
			return;
		}

		$wp_customize->add_control(
			"lmsa_options[{$key}]",
			array_merge(
				array(
					'label'   => $label,
					'section' => $section,
					'type'    => 'url' === $type ? 'text' : $type,
				),
				$args
			)
		);
	};

	$wp_customize->add_panel(
		'lmsa_content',
		array(
			'title'       => __( 'LMSA Site Content', 'lmsa' ),
			'description' => __( 'These settings are shared by all five LMSA designs, so switching designs keeps your content. Links can be full URLs or site paths such as /membership/.', 'lmsa' ),
			'priority'    => 25,
		)
	);


	// Hero.
	$wp_customize->add_section(
		'lmsa_hero',
		array(
			'title' => __( 'Home page: top banner', 'lmsa' ),
			'panel' => 'lmsa_content',
		)
	);
	$add( 'hero_eyebrow', 'lmsa_hero', __( 'Small line above the heading', 'lmsa' ) );
	$add( 'hero_heading', 'lmsa_hero', __( 'Heading', 'lmsa' ) );
	$add( 'hero_text', 'lmsa_hero', __( 'Intro text', 'lmsa' ), 'textarea' );
	$add( 'hero_image', 'lmsa_hero', __( 'Main photo', 'lmsa' ), 'image', array( 'description' => __( 'A wide, landscape photo of at least 2000 px.', 'lmsa' ) ) );
	$add( 'hero_image_2', 'lmsa_hero', __( 'Second photo', 'lmsa' ), 'image', array( 'description' => __( 'Used by designs that show more than one photo.', 'lmsa' ) ) );
	$add( 'hero_image_3', 'lmsa_hero', __( 'Third photo', 'lmsa' ), 'image' );
	$add( 'cta1_label', 'lmsa_hero', __( 'First button label', 'lmsa' ) );
	$add( 'cta1_url', 'lmsa_hero', __( 'First button link', 'lmsa' ), 'url' );
	$add( 'cta2_label', 'lmsa_hero', __( 'Second button label', 'lmsa' ) );
	$add( 'cta2_url', 'lmsa_hero', __( 'Second button link', 'lmsa' ), 'url' );

	// Events.
	$wp_customize->add_section(
		'lmsa_events',
		array(
			'title'       => __( 'Home page: upcoming events', 'lmsa' ),
			'panel'       => 'lmsa_content',
			'description' => __( 'Events come from the club calendar automatically: add, move or cancel them in Google Calendar and the site updates within an hour.', 'lmsa' ),
		)
	);
	$add( 'calendar_feed', 'lmsa_events', __( 'Calendar feed (iCal address)', 'lmsa' ), 'url', array( 'description' => __( 'In Google Calendar: Settings › the club calendar › “Public address in iCal format”. If it can’t be reached, the last copy loaded is shown.', 'lmsa' ) ) );
	$add(
		'calendar_rules',
		'lmsa_events',
		__( 'Event labels and links', 'lmsa' ),
		'rules',
		array(
			'description'       => __( 'Each rule looks at the event title and can give the event a label (like “Regatta”), a link, or both, or hide it (for holidays typed into the calendar). Rules are checked from the top: an event gets the label of the first matching rule that has a label, and the link of the first matching rule that has a link. Use the arrows to change the order. Any matching hide rule hides the event, whatever its position. A link in the event’s Google Calendar description always wins. Capitals are ignored.', 'lmsa' ),
			'validate_callback' => 'lmsa_validate_calendar_rules',
		)
	);
	$add( 'calendar_default_label', 'lmsa_events', __( 'Label when no rule matches', 'lmsa' ), 'text', array( 'description' => __( 'Leave empty to show no label on those events.', 'lmsa' ) ) );

	// About + club details.
	$wp_customize->add_section(
		'lmsa_club',
		array(
			'title' => __( 'Club details', 'lmsa' ),
			'panel' => 'lmsa_content',
		)
	);
	$add( 'about_heading', 'lmsa_club', __( 'Home page: about heading', 'lmsa' ) );
	$add( 'about_text', 'lmsa_club', __( 'Home page: about text', 'lmsa' ), 'textarea' );
	$add( 'fleets', 'lmsa_club', __( 'Fleets on the lake (comma-separated)', 'lmsa' ) );
	$add( 'location', 'lmsa_club', __( 'Location line', 'lmsa' ) );
	$add( 'address', 'lmsa_club', __( 'Street address (footer)', 'lmsa' ) );
	$add( 'results_page', 'lmsa_club', __( 'Racing results page', 'lmsa' ), 'url', array( 'description' => __( 'The home page lists the newest links from this page.', 'lmsa' ) ) );
	$add( 'facebook_url', 'lmsa_club', __( 'Facebook page', 'lmsa' ), 'url' );
	$add( 'instagram_url', 'lmsa_club', __( 'Instagram profile', 'lmsa' ), 'url' );
	$add( 'sponsors', 'lmsa_club', __( 'Sponsors', 'lmsa' ), 'textarea', array( 'description' => __( 'One per line: Name|https://link. Only used when no logos are set under Appearance › Widgets › Sponsor logos.', 'lmsa' ) ) );
}
add_action( 'customize_register', 'lmsa_customize_register' );
