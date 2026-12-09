<?php
/**
 * Home: lake conditions (the weather or wind map widget).
 *
 * @package LMSA
 */

if ( ! is_active_sidebar( 'secondary-widget-area' ) ) {
	return;
}
?>
<section class="section section--conditions" aria-labelledby="conditions-title">
	<div class="wrap">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Before you rig', 'lmsa' ); ?></p>
				<h2 class="section-title" id="conditions-title"><?php esc_html_e( 'Lake conditions', 'lmsa' ); ?></h2>
			</div>
			<a class="text-link" href="<?php echo esc_url( lmsa_page_url( 'wind' ) ); ?>"><?php esc_html_e( 'Wind forecast', 'lmsa' ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>
		<div class="conditions-widgets">
			<?php dynamic_sidebar( 'secondary-widget-area' ); ?>
		</div>
	</div>
</section>
