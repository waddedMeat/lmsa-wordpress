<?php
/**
 * Site header: notice bar, brand, main navigation.
 *
 * @package LMSA
 */

?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.classList.replace('no-js','js');</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'lmsa' ); ?></a>

<?php get_template_part( 'template-parts/notice-bar' ); ?>

<header class="site-header" id="site-header">
	<div class="header-bar">
		<div class="wrap header-bar-inner">
			<?php lmsa_brand( 'header' ); ?>

			<div class="header-actions">
				<?php lmsa_social_links( 'social-links social-links--header' ); ?>
				<a class="button button--primary header-cta" href="<?php echo esc_url( lmsa_page_url( 'membership' ) ); ?>"><?php esc_html_e( 'Join LMSA', 'lmsa' ); ?></a>
				<button class="menu-toggle" type="button" aria-controls="primary-nav" aria-expanded="false">
					<span class="menu-toggle-open"><?php echo lmsa_icon( 'menu', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="menu-toggle-close"><?php echo lmsa_icon( 'close', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="menu-toggle-label"><?php esc_html_e( 'Menu', 'lmsa' ); ?></span>
				</button>
			</div>
		</div>
	</div>

	<nav class="primary-nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Main', 'lmsa' ); ?>">
		<div class="wrap primary-nav-inner">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 2,
					'fallback_cb'    => 'lmsa_menu_fallback',
				)
			);
			?>
			<div class="primary-nav-extra">
				<a class="button button--primary" href="<?php echo esc_url( lmsa_page_url( 'membership' ) ); ?>"><?php esc_html_e( 'Join LMSA', 'lmsa' ); ?></a>
				<?php lmsa_social_links(); ?>
			</div>
		</div>
	</nav>
</header>

<main id="content" class="site-main" tabindex="-1">
