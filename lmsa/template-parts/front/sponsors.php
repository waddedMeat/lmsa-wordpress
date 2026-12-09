<?php
/**
 * Home: sponsors. Logo widgets if any are set, otherwise the names from the Customizer.
 *
 * @package LMSA
 */

$lmsa_logos = lmsa_has_sponsor_logos();
if ( ! $lmsa_logos && ! lmsa_sponsors() ) {
	return;
}
?>
<section class="section section--sponsors" aria-labelledby="sponsors-title">
	<div class="wrap">
		<h2 class="eyebrow eyebrow--center" id="sponsors-title"><?php esc_html_e( 'Thank you to our sponsors', 'lmsa' ); ?></h2>
		<?php get_template_part( $lmsa_logos ? 'template-parts/sponsor-logos' : 'template-parts/sponsor-names' ); ?>
	</div>
</section>
