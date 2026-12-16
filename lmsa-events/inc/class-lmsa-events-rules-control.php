<?php
/**
 * Customizer control for the event rules: one row per rule (title match, label, highlight, link),
 * with reordering, add/remove and a title tester. Saved as JSON; see lmsa_events_calendar_clean_rules().
 *
 * @package LMSA_Events
 */

defined( 'ABSPATH' ) || exit;

/**
 * Event rules list control.
 */
class LMSA_Events_Rules_Control extends WP_Customize_Control {

	/**
	 * Control type.
	 *
	 * @var string
	 */
	public $type = 'lmsa_events_rules';

	/**
	 * Scripts and styles for the control.
	 */
	public function enqueue() {
		wp_enqueue_style( 'lmsa-events-rules', plugins_url( 'assets/css/customizer-rules.css', LMSA_EVENTS_FILE ), array(), LMSA_EVENTS_VERSION );
		wp_enqueue_script( 'lmsa-events-rules', plugins_url( 'assets/js/customizer-rules.js', LMSA_EVENTS_FILE ), array( 'customize-controls' ), LMSA_EVENTS_VERSION, true );
		wp_localize_script(
			'lmsa-events-rules',
			'lmsaEventsRules',
			array(
				'defaultSetting' => 'lmsa_options[calendar_default_label]',
				'i18n'           => array(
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
					/* translators: %d: rule number. */
					'testHidden'   => __( 'Hidden (rule %d)', 'lmsa-events' ),
					'label'        => __( 'Label (optional)', 'lmsa-events' ),
					'labelHint'    => __( 'e.g. Regatta', 'lmsa-events' ),
					'highlight'    => __( 'Highlight this label', 'lmsa-events' ),
					'link'         => __( 'Link to (optional)', 'lmsa-events' ),
					'linkHint'     => __( '/page-path/ or https://…', 'lmsa-events' ),
					'up'           => __( 'Move up', 'lmsa-events' ),
					'down'         => __( 'Move down', 'lmsa-events' ),
					'remove'       => __( 'Remove rule', 'lmsa-events' ),
					'add'          => __( 'Add rule', 'lmsa-events' ),
					'empty'        => __( 'No rules. Every event is shown with the default label below, and only links when its Google Calendar description has a link.', 'lmsa-events' ),
					'badRegex'     => __( 'Not a valid regular expression.', 'lmsa-events' ),
					'needOutput'   => __( 'Give this rule a label or a link, or tick “Hide these events”.', 'lmsa-events' ),
					'test'         => __( 'Test an event title', 'lmsa-events' ),
					'testHint'     => __( 'e.g. LMSA Famous Mother’s Arm Race', 'lmsa-events' ),
					/* translators: 1: label, 2: rule number. */
					'testLabel'    => __( 'Label: %1$s (rule %2$d)', 'lmsa-events' ),
					'testHigh'     => __( 'highlighted', 'lmsa-events' ),
					/* translators: %s: default label. */
					'testDefault'  => __( 'Label: %s (no rule matched, so the default label is used)', 'lmsa-events' ),
					'testNoLabel'  => __( 'Label: none', 'lmsa-events' ),
					/* translators: 1: link, 2: rule number. */
					'testLink'     => __( 'Link: %1$s (rule %2$d)', 'lmsa-events' ),
					'testNoLink'   => __( 'Link: none (unless the calendar description has one)', 'lmsa-events' ),
				),
			)
		);
	}

	/**
	 * Markup: the hidden value plus a container the script fills in.
	 */
	protected function render_content() {
		?>
		<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<?php if ( $this->description ) : ?>
			<span class="description customize-control-description"><?php echo wp_kses_post( $this->description ); ?></span>
		<?php endif; ?>
		<input type="hidden" class="lmsa-rules-value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
		<div class="lmsa-rules"></div>
		<?php
	}
}
