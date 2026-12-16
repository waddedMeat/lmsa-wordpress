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
 * Register sections and controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function lmsa_customize_register( $wp_customize ) {
	$defaults = lmsa_option_defaults();

	$add = function ( $key, $section, $label, $type = 'text', $args = array() ) use ( $wp_customize, $defaults ) {
		$sanitize = array(
			'text'     => 'sanitize_text_field',
			'textarea' => 'sanitize_textarea_field',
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
			)
		);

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
			'description' => __( 'Text, photos and links for the site. Links can be full URLs or site paths such as /membership/.', 'lmsa' )
				. ( lmsa_has_events() ? ' ' . __( 'For the event calendar, go to Settings › LMSA Events.', 'lmsa' ) : '' ),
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
	$add( 'hero_image_2', 'lmsa_hero', __( 'Second photo', 'lmsa' ), 'image', array( 'description' => __( 'Shown in the About section on the home page. If empty, the main photo is used.', 'lmsa' ) ) );
	$add( 'cta1_label', 'lmsa_hero', __( 'First button label', 'lmsa' ) );
	$add( 'cta1_url', 'lmsa_hero', __( 'First button link', 'lmsa' ), 'url' );
	$add( 'cta2_label', 'lmsa_hero', __( 'Second button label', 'lmsa' ) );
	$add( 'cta2_url', 'lmsa_hero', __( 'Second button link', 'lmsa' ), 'url' );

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
	if ( ! lmsa_has_events() ) {
		// With the LMSA Events plugin, this setting is on the plugin's page (Settings › LMSA Events).
		$add( 'results_page', 'lmsa_club', __( 'Racing results page', 'lmsa' ), 'url', array( 'description' => __( 'Where the “All results” links go.', 'lmsa' ) ) );
	}
	$add( 'facebook_url', 'lmsa_club', __( 'Facebook page', 'lmsa' ), 'url' );
	$add( 'instagram_url', 'lmsa_club', __( 'Instagram profile', 'lmsa' ), 'url' );
	$add( 'sponsors', 'lmsa_club', __( 'Sponsors', 'lmsa' ), 'textarea', array( 'description' => __( 'One per line: Name|https://link. Only used when no logos are set under Appearance › Widgets › Sponsor logos.', 'lmsa' ) ) );
}
add_action( 'customize_register', 'lmsa_customize_register' );
