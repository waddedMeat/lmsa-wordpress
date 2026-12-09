<?php
/**
 * Home: Crew Finder call to action.
 *
 * @package LMSA
 */

$crew = lmsa_page_url( 'lmsa-crew-finder' );
?>
<section class="band" aria-labelledby="crew-band-title">
	<div class="wrap band-inner">
		<div class="band-text">
			<p class="eyebrow band-eyebrow"><?php esc_html_e( 'Crew Finder', 'lmsa' ); ?></p>
			<h2 class="section-title band-title" id="crew-band-title"><?php esc_html_e( 'Need crew? Want to sail?', 'lmsa' ); ?></h2>
			<p class="band-lead"><?php esc_html_e( 'Skippers post open spots and sailors post when they can sail. Free for everyone; members’ listings stay up for six months.', 'lmsa' ); ?></p>
		</div>
		<div class="button-row">
			<a class="button button--band" href="<?php echo esc_url( $crew ); ?>"><?php esc_html_e( 'Browse listings', 'lmsa' ); ?></a>
			<a class="button button--band-outline" href="<?php echo esc_url( lmsa_page_url( 'about/crew' ) ); ?>"><?php esc_html_e( 'How crewing works', 'lmsa' ); ?></a>
		</div>
	</div>
</section>
