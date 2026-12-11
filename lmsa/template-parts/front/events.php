<?php
/**
 * Home: upcoming events beside the latest results.
 *
 * @package LMSA
 */

$events       = lmsa_upcoming_events( 4 );
$show_results = apply_filters( 'lmsa_events_show_results', true );
?>
<section class="section section--alt section--events" aria-labelledby="events-title">
	<div class="wrap">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'On the water', 'lmsa' ); ?></p>
				<h2 class="section-title" id="events-title"><?php esc_html_e( 'Upcoming races and events', 'lmsa' ); ?></h2>
			</div>
			<a class="text-link" href="<?php echo esc_url( lmsa_page_url( 'calendar-2' ) ); ?>"><?php esc_html_e( 'Full calendar', 'lmsa' ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>

		<div class="events-layout<?php echo $show_results ? '' : ' events-layout--full'; ?>">
			<div class="events-grid" data-lmsa-live="events" data-limit="4">
				<?php foreach ( $events as $event ) : ?>
					<?php lmsa_event_card( $event ); ?>
				<?php endforeach; ?>
				<div class="card empty-state"<?php echo $events ? ' hidden' : ''; ?>>
					<p><?php esc_html_e( 'New dates are on the way. The club calendar has races, socials and meetings as they are scheduled.', 'lmsa' ); ?></p>
					<a class="button button--secondary" href="<?php echo esc_url( lmsa_page_url( 'calendar-2' ) ); ?>"><?php esc_html_e( 'Open the calendar', 'lmsa' ); ?></a>
				</div>
			</div>

			<?php if ( $show_results ) : ?>
			<aside class="card results-card" aria-labelledby="results-title">
				<p class="eyebrow"><?php esc_html_e( 'Latest results', 'lmsa' ); ?></p>
				<h3 class="card-title" id="results-title"><?php esc_html_e( 'Sailwave results', 'lmsa' ); ?></h3>
				<div data-lmsa-live="results"><?php lmsa_results_list( 4 ); ?></div>
				<a class="button button--secondary button--block" href="<?php echo esc_url( lmsa_url( lmsa_opt( 'results_page' ) ) ); ?>"><?php esc_html_e( 'All results', 'lmsa' ); ?></a>
			</aside>
			<?php endif; ?>
		</div>
	</div>
</section>
