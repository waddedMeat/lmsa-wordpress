<?php
/**
 * Home hero, default layout: full-bleed photo with a text panel, then a "next race" strip.
 * Child themes replace this file with their own layout.
 *
 * @package LMSA
 */

$next = lmsa_upcoming_events( 1 );
$next = $next ? $next[0] : null;
?>
<section class="hero hero--fullbleed" aria-labelledby="hero-title">
	<?php lmsa_photo( 'hero_image', 'lmsa-hero', 'hero-media', 'eager' ); ?>
	<div class="wrap hero-inner">
		<div class="hero-panel">
			<?php if ( lmsa_opt( 'hero_eyebrow' ) ) : ?>
				<p class="eyebrow hero-eyebrow"><?php echo esc_html( lmsa_opt( 'hero_eyebrow' ) ); ?></p>
			<?php endif; ?>
			<h1 class="hero-title" id="hero-title"><?php echo esc_html( lmsa_opt( 'hero_heading' ) ); ?></h1>
			<?php if ( lmsa_opt( 'hero_text' ) ) : ?>
				<p class="hero-text"><?php echo esc_html( lmsa_opt( 'hero_text' ) ); ?></p>
			<?php endif; ?>
			<?php lmsa_hero_buttons( 'button button--on-dark' ); ?>
		</div>
	</div>
</section>

<?php // Always present, hidden when there's no event, so the live script (inc/live.php) can fill it in. ?>
<div class="next-strip" data-lmsa-live="next"<?php echo $next ? lmsa_live_event_attrs( $next ) : ' hidden'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wrap next-strip-inner">
		<p class="next-strip-text">
			<span class="tag tag--hot"><?php esc_html_e( 'Next up', 'lmsa' ); ?></span>
			<strong class="next-strip-title"><?php echo esc_html( $next['title'] ?? '' ); ?></strong>
			<span class="muted next-strip-range"><?php echo esc_html( $next['range'] ?? '' ); ?></span>
		</p>
		<a class="text-link" href="<?php echo esc_url( lmsa_page_url( 'calendar-2' ) ); ?>"><?php esc_html_e( 'Full calendar', 'lmsa' ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	</div>
</div>
