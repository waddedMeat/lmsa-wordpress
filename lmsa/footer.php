<?php
/**
 * Site footer.
 *
 * @package LMSA
 */

// The home page has its own sponsors section; other pages get the strip, with logos if any are set.
$lmsa_logos = ! is_front_page() && lmsa_has_sponsor_logos();
$lmsa_strip = ! is_front_page() && ( $lmsa_logos || lmsa_sponsors() );
?>
</main>

<?php if ( $lmsa_strip ) : ?>
	<section class="sponsor-strip" aria-labelledby="sponsor-strip-title">
		<div class="wrap">
			<h2 class="eyebrow" id="sponsor-strip-title"><?php esc_html_e( 'Thank you to our sponsors', 'lmsa' ); ?></h2>
			<?php
			if ( $lmsa_logos ) {
				get_template_part( 'template-parts/sponsor-logos' );
			} else {
				get_template_part( 'template-parts/sponsor-names', null, array( 'class' => 'sponsor-strip-list' ) );
			}
			?>
		</div>
	</section>
<?php endif; ?>

<footer class="site-footer">
	<div class="wrap">
		<div class="footer-grid">
			<div class="footer-brand">
				<?php lmsa_brand( 'footer' ); ?>
				<address class="footer-address">
					<?php esc_html_e( 'Lake Monroe Sailing Association', 'lmsa' ); ?><br>
					<?php if ( lmsa_opt( 'address' ) ) : ?>
						<?php echo esc_html( lmsa_opt( 'address' ) ); ?><br>
					<?php endif; ?>
					<?php echo esc_html( lmsa_opt( 'location' ) ); ?><br>
					<?php esc_html_e( 'Nonprofit · est. 1985', 'lmsa' ); ?>
				</address>
				<?php lmsa_social_links( 'social-links social-links--footer' ); ?>
			</div>

			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<nav class="footer-nav" aria-label="<?php esc_attr_e( 'Footer', 'lmsa' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'footer-menu',
							'depth'          => 2,
						)
					);
					?>
				</nav>
			<?php else : ?>
				<?php get_template_part( 'template-parts/footer-columns' ); ?>
			<?php endif; ?>
		</div>

		<div class="footer-bottom">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php esc_html_e( 'Lake Monroe Sailing Association, Inc.', 'lmsa' ); ?></span>
			<a href="<?php echo esc_url( lmsa_page_url( 'about/contact-us' ) ); ?>"><?php esc_html_e( 'Contact us', 'lmsa' ); ?></a>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
