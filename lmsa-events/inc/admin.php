<?php
/**
 * The plugin's settings page: Settings › LMSA Events (calendar feed, label and link rules,
 * default label, results page), with a "Settings" link to it on the Plugins screen.
 *
 * The form is handled here rather than with register_setting(), because the LMSA theme keeps its
 * own settings in the same option (see inc/settings.php): only this plugin's keys are changed.
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

const LMSA_EVENTS_PAGE  = 'lmsa-events';
const LMSA_EVENTS_CAP   = 'manage_options';
// In the address after saving. Not "updated": WordPress shows its own "Settings saved." for that.
const LMSA_EVENTS_SAVED = 'lmsa-events-saved';

/**
 * The settings page's address.
 *
 * @return string
 */
function lmsa_events_settings_url() {
	return admin_url( 'options-general.php?page=' . LMSA_EVENTS_PAGE );
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links under the plugin's name.
 * @return string[]
 */
function lmsa_events_settings_link( $links ) {
	if ( current_user_can( LMSA_EVENTS_CAP ) ) {
		array_unshift( $links, '<a href="' . esc_url( lmsa_events_settings_url() ) . '">' . esc_html__( 'Settings', 'lmsa-events' ) . '</a>' );
	}
	return $links;
}

/**
 * Add the page to the Settings menu.
 */
function lmsa_events_admin_menu() {
	$hook = add_options_page( __( 'LMSA Events', 'lmsa-events' ), __( 'LMSA Events', 'lmsa-events' ), LMSA_EVENTS_CAP, LMSA_EVENTS_PAGE, 'lmsa_events_settings_page' );
	if ( $hook ) {
		add_action( 'load-' . $hook, 'lmsa_events_settings_load' );
	}
}

/**
 * Before the page is shown: save the form if it was sent, and load the rules editor.
 */
function lmsa_events_settings_load() {
	if ( isset( $_POST['lmsa_events'] ) ) {
		check_admin_referer( 'lmsa_events_settings' );
		if ( ! current_user_can( LMSA_EVENTS_CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'lmsa-events' ), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is cleaned in lmsa_events_settings_save().
		$sent   = array_map( fn( $v ) => is_string( $v ) ? $v : '', (array) wp_unslash( $_POST['lmsa_events'] ) );
		$errors = lmsa_events_settings_save( $sent );
		if ( ! $errors ) {
			wp_safe_redirect( add_query_arg( LMSA_EVENTS_SAVED, '1', lmsa_events_settings_url() ) );
			exit;
		}
		// Nothing was saved: show the form again as it was sent, with what to fix.
		lmsa_events_settings_rejected( array( 'values' => $sent, 'errors' => $errors ) );
	}
	add_action( 'admin_enqueue_scripts', 'lmsa_events_settings_assets' );
	// WordPress takes it out of the address bar, so reloading doesn't show the message again.
	add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( LMSA_EVENTS_SAVED ) ) );
}

/**
 * What was sent and what's wrong with it, when the form couldn't be saved.
 *
 * @param array|null $set Values and errors to remember for this request.
 * @return array{values: array, errors: string[]}
 */
function lmsa_events_settings_rejected( $set = null ) {
	static $rejected = array(
		'values' => array(),
		'errors' => array(),
	);
	if ( null !== $set ) {
		$rejected = $set;
	}
	return $rejected;
}

/**
 * Save the settings, then bring the events, the events file and cached pages up to date.
 *
 * @param array $sent Submitted values (unslashed strings).
 * @return string[] What's wrong; empty when saved. With any error, nothing is saved.
 */
function lmsa_events_settings_save( $sent ) {
	// A field missing from the form keeps its saved value.
	foreach ( array_keys( lmsa_events_defaults() ) as $key ) {
		$sent[ $key ] = trim( (string) ( $sent[ $key ] ?? lmsa_events_opt( $key ) ) );
	}

	$rules  = lmsa_events_calendar_clean_rules( $sent['calendar_rules'] );
	$feed   = lmsa_events_sanitize_link( $sent['calendar_feed'] );
	$page   = lmsa_events_sanitize_link( $sent['results_page'] );
	$errors = $rules['errors'];
	// An address that can't be used comes back empty: say so rather than save it as empty.
	if ( '' === $page && '' !== $sent['results_page'] ) {
		array_unshift( $errors, __( 'Racing results page: enter a path such as /racing-results/ or an address starting with https://', 'lmsa-events' ) );
	}
	if ( '' !== $sent['calendar_feed'] && ! preg_match( '#^(https?|webcal)://#i', $feed ) ) {
		array_unshift( $errors, __( 'Calendar feed: enter an address starting with https://', 'lmsa-events' ) );
	}
	if ( $errors ) {
		return $errors;
	}

	$defaults = lmsa_events_defaults();
	// Same form as the cleaned rules below, so unchanged defaults are recognised.
	$defaults['calendar_rules'] = wp_json_encode( lmsa_events_calendar_clean_rules( $defaults['calendar_rules'] )['rules'] );

	$values = array(
		'calendar_feed'          => $feed,
		'calendar_rules'         => wp_json_encode( $rules['rules'] ),
		'calendar_default_label' => sanitize_text_field( $sent['calendar_default_label'] ),
		'results_page'           => $page,
	);

	// Only this plugin's keys: the theme's settings are in the same option. A setting still at its
	// default isn't stored, so it follows the default if that changes.
	$options = (array) get_option( 'lmsa_options', array() );
	foreach ( $values as $key => $value ) {
		if ( array_key_exists( $key, $options ) || $value !== $defaults[ $key ] ) {
			$options[ $key ] = $value;
		}
	}
	update_option( 'lmsa_options', $options );

	lmsa_events_calendar_refresh();
	lmsa_events_live_write();
	lmsa_events_live_clear_cache( true );
	return array();
}

/**
 * Check the rules on the settings page as they are now, saved or not, and try them on an event
 * title. Uses the same code as saving and as the site itself; nothing is saved.
 */
function lmsa_events_settings_test() {
	check_ajax_referer( 'lmsa_events_test' );
	if ( ! current_user_can( LMSA_EVENTS_CAP ) ) {
		wp_send_json_error( null, 403 );
	}
	$sent = fn( $key ) => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security -- nonce checked above; each value is cleaned where it's used.
	$rows = json_decode( $sent( 'rules' ), true );
	if ( ! is_array( $rows ) ) {
		wp_send_json_error( null, 400 );
	}
	wp_send_json_success( lmsa_events_settings_test_rules( array_values( $rows ), trim( wp_check_invalid_utf8( $sent( 'title' ) ) ), sanitize_text_field( $sent( 'default_label' ) ) ) );
}

/**
 * What's wrong with each rule, and what the rules do with an event title.
 *
 * @param array[] $rows          Rules as submitted, in the page's order.
 * @param string  $title         Event title; empty to only check the rules.
 * @param string  $default_label Label when no rule matches.
 * @return array{errors: array[], notes: array[], result: string[]} Errors (row, field, message) stop the rules being
 *                                                                 saved, notes (row, message) don't; result lines (plain text).
 */
function lmsa_events_settings_test_rules( $rows, $title, $default_label ) {
	$rules  = array();
	$errors = array();
	$notes  = array();
	$broken = array();
	foreach ( $rows as $i => $row ) {
		$clean = lmsa_events_calendar_clean_rule( $row );
		if ( null === $clean ) {
			continue;
		}
		if ( ! $clean['errors'] ) {
			$rule = $clean['rule'];
			if ( $rule['hide'] || '' !== $rule['label'] || '' !== $rule['link'] ) {
				$rules[ $i ] = $rule;
			} else {
				$notes[] = array(
					'row'     => $i,
					'message' => '' !== $default_label
						/* translators: %s: default label. */
						? sprintf( __( 'This rule has no effect yet: matching events already get “%s” unless another rule labels them. Add a label or a link, or tick “Hide these events”.', 'lmsa-events' ), $default_label )
						: __( 'This rule has no effect yet. Add a label or a link, or tick “Hide these events”.', 'lmsa-events' ),
				);
			}
			continue;
		}
		$broken[] = $i + 1;
		foreach ( $clean['errors'] as $field => $message ) {
			$errors[] = array(
				'row'     => $i,
				'field'   => $field,
				'message' => $message,
			);
		}
	}
	if ( '' === $title ) {
		return array(
			'errors' => $errors,
			'notes'  => $notes,
			'result' => array(),
		);
	}

	$by     = lmsa_events_calendar_apply_rules( $rules, $title );
	$result = array();
	if ( null !== $by['hide'] ) {
		/* translators: %d: rule number. */
		$result[] = sprintf( __( 'Hidden (rule %d)', 'lmsa-events' ), $by['hide'] + 1 );
	} else {
		if ( null !== $by['label'] ) {
			$rule = $rules[ $by['label'] ];
			/* translators: 1: label, 2: rule number. */
			$result[] = sprintf( $rule['highlight'] ? __( 'Label: %1$s, highlighted (rule %2$d)', 'lmsa-events' ) : __( 'Label: %1$s (rule %2$d)', 'lmsa-events' ), $rule['label'], $by['label'] + 1 );
		} elseif ( '' !== $default_label ) {
			/* translators: %s: default label. */
			$result[] = sprintf( __( 'Label: %s (no rule gives it one, so the default label is used)', 'lmsa-events' ), $default_label );
		} else {
			$result[] = __( 'Label: none', 'lmsa-events' );
		}
		$result[] = null !== $by['link']
			/* translators: 1: link, 2: rule number. */
			? sprintf( __( 'Link: %1$s (rule %2$d)', 'lmsa-events' ), $rules[ $by['link'] ]['link'], $by['link'] + 1 )
			: __( 'Link: none (unless the calendar description has one)', 'lmsa-events' );

		$unused = array();
		foreach ( $rules as $i => $rule ) {
			if ( ! in_array( $i, array( $by['label'], $by['link'] ), true ) && lmsa_events_calendar_rule_matches( $rule, $title ) ) {
				$unused[] = $i + 1;
			}
		}
		if ( $unused ) {
			/* translators: %s: rule numbers. */
			$result[] = sprintf( __( 'Also matches, but a rule above comes first: %s', 'lmsa-events' ), implode( ', ', $unused ) );
		}
	}
	if ( $broken ) {
		$result[] = sprintf(
			/* translators: %s: rule number, or several. */
			_n( 'Rule %s was left out of this test because it needs fixing. See the message under it.', 'Rules %s were left out of this test because they need fixing. See the messages under them.', count( $broken ), 'lmsa-events' ),
			implode( ', ', $broken )
		);
	}
	return array(
		'errors' => $errors,
		'notes'  => $notes,
		'result' => $result,
	);
}

/**
 * Whether the calendar was read just now, for the message after saving.
 *
 * @return bool
 */
function lmsa_events_settings_feed_ok() {
	$feed = trim( (string) lmsa_events_opt( 'calendar_feed' ) );
	$last = lmsa_events_calendar_last_good( $feed );
	return '' === $feed || ( $last && (int) $last['fetched'] > time() - 5 * MINUTE_IN_SECONDS );
}

/**
 * Styles and script for the rules editor.
 */
function lmsa_events_settings_assets() {
	wp_enqueue_style( 'lmsa-events-settings', plugins_url( 'assets/css/settings.css', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION );
	wp_enqueue_script( 'lmsa-events-rules', plugins_url( 'assets/js/rules.js', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION, true );
	wp_localize_script(
		'lmsa-events-rules',
		'lmsaEventsRules',
		array(
			/* translators: %d: rule number. */
			'rule'         => __( 'Rule %d', 'lmsa-events' ),
			'type'         => __( 'Event title', 'lmsa-events' ),
			'exact'        => __( 'is exactly', 'lmsa-events' ),
			'contains'     => __( 'contains', 'lmsa-events' ),
			'regex'        => __( 'matches regular expression', 'lmsa-events' ),
			'pattern'      => __( 'Text or expression', 'lmsa-events' ),
			'patternHint'  => __( 'e.g. rum race', 'lmsa-events' ),
			'patternExact' => __( 'Whole title', 'lmsa-events' ),
			'exactHint'    => __( 'e.g. Thanksgiving', 'lmsa-events' ),
			'hide'         => __( 'Hide these events', 'lmsa-events' ),
			'hideNote'     => __( 'Careful: this hides every event whose title matches. For holidays, choose “is exactly” so club events like “After Christmas Party” still show.', 'lmsa-events' ),
			'label'        => __( 'Label', 'lmsa-events' ),
			'noLabel'      => __( 'No label', 'lmsa-events' ),
			'highlight'    => __( 'Highlight this label', 'lmsa-events' ),
			'link'         => __( 'Link to', 'lmsa-events' ),
			'linkHint'     => __( '/page-path/ or https://…', 'lmsa-events' ),
			'up'           => __( 'Move up', 'lmsa-events' ),
			'down'         => __( 'Move down', 'lmsa-events' ),
			'remove'       => __( 'Remove rule', 'lmsa-events' ),
			'add'          => __( 'Add rule', 'lmsa-events' ),
			'empty'        => __( 'No rules. Every event is shown with the default label, and only links when its Google Calendar description has a link.', 'lmsa-events' ),
			'test'         => __( 'Test an event title', 'lmsa-events' ),
			'testHint'     => __( 'e.g. LMSA Famous Mother’s Arm Race', 'lmsa-events' ),
			'testNote'     => __( 'Tries the rules as they are above, including changes you haven’t saved.', 'lmsa-events' ),
			'testFailed'   => __( 'The rules couldn’t be checked. Reload the page and try again (copy anything you haven’t saved first).', 'lmsa-events' ),
			'nonce'        => wp_create_nonce( 'lmsa_events_test' ),
		)
	);
}

/**
 * The page.
 */
function lmsa_events_settings_page() {
	$rejected = lmsa_events_settings_rejected();
	$value    = fn( $key ) => (string) ( $rejected['values'][ $key ] ?? lmsa_events_opt( $key ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'LMSA Events', 'lmsa-events' ); ?></h1>

		<?php if ( $rejected['errors'] ) : ?>
			<div class="notice notice-error">
				<p><strong><?php esc_html_e( 'Not saved. Please fix:', 'lmsa-events' ); ?></strong></p>
				<ul class="ul-disc">
					<?php foreach ( $rejected['errors'] as $message ) : ?>
						<li><?php echo esc_html( $message ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php elseif ( isset( $_GET[ LMSA_EVENTS_SAVED ] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only. ?>
			<?php if ( lmsa_events_settings_feed_ok() ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'lmsa-events' ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Settings saved, but the calendar couldn’t be read. Check the calendar feed address. The site tries again every hour.', 'lmsa-events' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>

		<p><?php esc_html_e( 'Events come from the club calendar automatically: add, move or cancel them in Google Calendar and the site updates within an hour.', 'lmsa-events' ); ?></p>

		<form method="post" action="<?php echo esc_url( lmsa_events_settings_url() ); ?>">
			<?php wp_nonce_field( 'lmsa_events_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="lmsa-events-feed"><?php esc_html_e( 'Calendar feed (iCal address)', 'lmsa-events' ); ?></label></th>
					<td>
						<input type="text" class="large-text code" id="lmsa-events-feed" name="lmsa_events[calendar_feed]" value="<?php echo esc_attr( $value( 'calendar_feed' ) ); ?>" aria-describedby="lmsa-events-feed-help">
						<p class="description" id="lmsa-events-feed-help"><?php esc_html_e( 'In Google Calendar: Settings › the club calendar › “Public address in iCal format”. If it can’t be reached, the last copy loaded is shown.', 'lmsa-events' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lmsa-events-default-label"><?php esc_html_e( 'Default label', 'lmsa-events' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="lmsa-events-default-label" name="lmsa_events[calendar_default_label]" value="<?php echo esc_attr( $value( 'calendar_default_label' ) ); ?>" aria-describedby="lmsa-events-default-label-help">
						<p class="description" id="lmsa-events-default-label-help"><?php esc_html_e( 'Used when no matching rule has a label. Leave empty to show none.', 'lmsa-events' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lmsa-events-results"><?php esc_html_e( 'Racing results page', 'lmsa-events' ); ?></label></th>
					<td>
						<input type="text" class="regular-text code" id="lmsa-events-results" name="lmsa_events[results_page]" value="<?php echo esc_attr( $value( 'results_page' ) ); ?>" aria-describedby="lmsa-events-results-help">
						<p class="description" id="lmsa-events-results-help"><?php esc_html_e( 'The latest results list shows the newest links from this page. A path such as /racing-results/ or a full address.', 'lmsa-events' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Event labels and links', 'lmsa-events' ); ?></th>
					<td>
						<div class="lmsa-rules-help">
							<p><?php esc_html_e( 'Each rule looks at the event title and can give the event a label (like “Regatta”), a link, or both, or hide it (for holidays typed into the calendar). A rule with none of these has no effect. Capitals are ignored.', 'lmsa-events' ); ?></p>
							<p><?php esc_html_e( 'Rules are checked from the top: an event gets the label of the first matching rule that has a label, and the link of the first matching rule that has a link. Use the arrows to change the order. Any matching hide rule hides the event, whatever its position. A link in the event’s Google Calendar description always wins.', 'lmsa-events' ); ?></p>
						</div>
						<input type="hidden" id="lmsa-events-rules-value" name="lmsa_events[calendar_rules]" value="<?php echo esc_attr( $value( 'calendar_rules' ) ); ?>">
						<div class="lmsa-rules" id="lmsa-events-rules"></div>
						<noscript><p><?php esc_html_e( 'Turn on JavaScript to edit the rules.', 'lmsa-events' ); ?></p></noscript>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
