<?php
/**
 * Home: four task shortcuts.
 *
 * @package LMSA
 */

?>
<section class="section section--quick" aria-label="<?php esc_attr_e( 'Popular pages', 'lmsa' ); ?>">
	<div class="wrap">
		<ul class="quick-grid">
			<?php foreach ( lmsa_quick_links() as $q ) : ?>
				<li class="quick-tile">
					<span class="quick-icon"><?php echo lmsa_icon( $q['icon'], 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<h2 class="quick-title"><a class="stretched-link" href="<?php echo esc_url( $q['url'] ); ?>"><?php echo esc_html( $q['title'] ); ?></a></h2>
					<p class="small"><?php echo esc_html( $q['text'] ); ?></p>
					<span class="quick-go" aria-hidden="true"><?php echo esc_html( $q['cta'] ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
