<?php
/**
 * Sponsor names from the Customizer, used when no logo widgets are set.
 *
 * @package LMSA
 *
 * @var array $args { @type string $class List class. }
 */

$lmsa_class = $args['class'] ?? 'sponsor-grid';
?>
<ul class="<?php echo esc_attr( $lmsa_class ); ?>">
	<?php foreach ( lmsa_sponsors() as $s ) : ?>
		<li class="<?php echo 'sponsor-grid' === $lmsa_class ? 'sponsor' : ''; ?>">
			<?php if ( $s['url'] ) : ?>
				<a<?php echo 'sponsor-grid' === $lmsa_class ? ' class="stretched-link"' : ''; ?> href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['name'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $s['name'] ); ?>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
