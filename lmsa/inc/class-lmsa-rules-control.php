<?php
/**
 * Customizer control for the event rules: one row per rule (title match, label, highlight, link),
 * with reordering, add/remove and a title tester. Saved as JSON; see lmsa_calendar_clean_rules().
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Event rules list control.
 */
class LMSA_Rules_Control extends WP_Customize_Control {

	/**
	 * Control type.
	 *
	 * @var string
	 */
	public $type = 'lmsa_rules';

	/**
	 * Scripts and styles for the control.
	 */
	public function enqueue() {
		$dir = get_template_directory_uri() . '/assets';
		wp_enqueue_style( 'lmsa-rules-control', $dir . '/css/customizer-rules.css', array(), LMSA_VERSION );
		wp_enqueue_script( 'lmsa-rules-control', $dir . '/js/customizer-rules.js', array( 'customize-controls' ), LMSA_VERSION, true );
		wp_localize_script(
			'lmsa-rules-control',
			'lmsaRules',
			array(
				'defaultSetting' => 'lmsa_options[calendar_default_label]',
				'i18n'           => array(
					/* translators: %d: rule number. */
					'rule'         => __( 'Rule %d', 'lmsa' ),
					'type'         => __( 'Event title', 'lmsa' ),
					'exact'        => __( 'is exactly', 'lmsa' ),
					'contains'     => __( 'contains', 'lmsa' ),
					'regex'        => __( 'matches regular expression', 'lmsa' ),
					'pattern'      => __( 'Text or expression', 'lmsa' ),
					'patternHint'  => __( 'e.g. rum race', 'lmsa' ),
					'patternExact' => __( 'Whole title', 'lmsa' ),
					'exactHint'    => __( 'e.g. Thanksgiving', 'lmsa' ),
					'hide'         => __( 'Hide these events', 'lmsa' ),
					'hideNote'     => __( 'Careful: this hides every event whose title matches. For holidays, choose “is exactly” so club events like “After Christmas Party” still show.', 'lmsa' ),
					/* translators: %d: rule number. */
					'testHidden'   => __( 'Hidden (rule %d)', 'lmsa' ),
					'label'        => __( 'Label (optional)', 'lmsa' ),
					'labelHint'    => __( 'e.g. Regatta', 'lmsa' ),
					'highlight'    => __( 'Highlight this label', 'lmsa' ),
					'link'         => __( 'Link to (optional)', 'lmsa' ),
					'linkHint'     => __( '/page-path/ or https://…', 'lmsa' ),
					'up'           => __( 'Move up', 'lmsa' ),
					'down'         => __( 'Move down', 'lmsa' ),
					'remove'       => __( 'Remove rule', 'lmsa' ),
					'add'          => __( 'Add rule', 'lmsa' ),
					'empty'        => __( 'No rules. Every event is shown with the default label below, and only links when its Google Calendar description has a link.', 'lmsa' ),
					'badRegex'     => __( 'Not a valid regular expression.', 'lmsa' ),
					'needOutput'   => __( 'Give this rule a label or a link, or tick “Hide these events”.', 'lmsa' ),
					'test'         => __( 'Test an event title', 'lmsa' ),
					'testHint'     => __( 'e.g. LMSA Famous Mother’s Arm Race', 'lmsa' ),
					/* translators: 1: label, 2: rule number. */
					'testLabel'    => __( 'Label: %1$s (rule %2$d)', 'lmsa' ),
					'testHigh'     => __( 'highlighted', 'lmsa' ),
					/* translators: %s: default label. */
					'testDefault'  => __( 'Label: %s (no rule matched, so the default label is used)', 'lmsa' ),
					'testNoLabel'  => __( 'Label: none', 'lmsa' ),
					/* translators: 1: link, 2: rule number. */
					'testLink'     => __( 'Link: %1$s (rule %2$d)', 'lmsa' ),
					'testNoLink'   => __( 'Link: none (unless the calendar description has one)', 'lmsa' ),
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
