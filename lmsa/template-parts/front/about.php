<?php
/**
 * Home: about the club.
 *
 * @package LMSA
 */

$fleets = lmsa_fleets();
?>
<section class="section section--alt section--about" aria-labelledby="about-title">
	<div class="wrap about-grid">
		<?php lmsa_photo( lmsa_opt( 'hero_image_2' ) ? 'hero_image_2' : 'hero_image', 'large', 'photo about-photo', 'lazy', '(min-width: 900px) 600px, 100vw' ); ?>
		<div class="about-body">
			<p class="eyebrow"><?php esc_html_e( 'About the club', 'lmsa' ); ?></p>
			<h2 class="section-title" id="about-title"><?php echo esc_html( lmsa_opt( 'about_heading' ) ); ?></h2>
			<p class="lead"><?php echo esc_html( lmsa_opt( 'about_text' ) ); ?></p>
			<?php if ( $fleets ) : ?>
				<p class="eyebrow eyebrow--spaced"><?php esc_html_e( 'Fleets on the lake', 'lmsa' ); ?></p>
				<ul class="tag-list">
					<?php foreach ( $fleets as $fleet ) : ?>
						<li class="tag"><?php echo esc_html( $fleet ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="button-row">
				<a class="button button--secondary" href="<?php echo esc_url( lmsa_page_url( 'about' ) ); ?>"><?php esc_html_e( 'About LMSA', 'lmsa' ); ?></a>
				<a class="text-link" href="<?php echo esc_url( lmsa_page_url( 'about/directions' ) ); ?>"><?php esc_html_e( 'Directions and parking', 'lmsa' ); ?> <?php echo lmsa_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
		</div>
	</div>
</section>
