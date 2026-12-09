<?php
/**
 * Footer link columns built from the main menu when no footer menu is assigned.
 *
 * Each top-level item with a submenu becomes a column; the remaining top-level
 * items are gathered into a "Quick links" column.
 *
 * @package LMSA
 */

$locations = get_nav_menu_locations();
$items     = ! empty( $locations['primary'] ) ? wp_get_nav_menu_items( $locations['primary'] ) : array();
if ( ! $items ) {
	return;
}

$top      = array();
$children = array();
foreach ( $items as $item ) {
	if ( (int) $item->menu_item_parent ) {
		$children[ (int) $item->menu_item_parent ][] = $item;
	} else {
		$top[] = $item;
	}
}

$columns = array();
$loose   = array();
foreach ( $top as $item ) {
	if ( isset( $children[ $item->ID ] ) ) {
		$columns[] = array(
			'title' => $item->title,
			'url'   => $item->url,
			'links' => $children[ $item->ID ],
		);
	} else {
		$loose[] = $item;
	}
}
if ( $loose ) {
	array_unshift(
		$columns,
		array(
			'title' => __( 'Quick links', 'lmsa' ),
			'url'   => '',
			'links' => $loose,
		)
	);
}
?>
<div class="footer-columns">
	<?php foreach ( $columns as $col ) : ?>
		<nav class="footer-col" aria-label="<?php echo esc_attr( lmsa_tidy_title( wp_strip_all_tags( $col['title'] ) ) ); ?>">
			<h2 class="footer-col-title">
				<?php if ( $col['url'] ) : ?>
					<a href="<?php echo esc_url( $col['url'] ); ?>"><?php echo esc_html( lmsa_tidy_title( wp_strip_all_tags( $col['title'] ) ) ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $col['title'] ); ?>
				<?php endif; ?>
			</h2>
			<ul>
				<?php foreach ( $col['links'] as $link ) : ?>
					<li><a href="<?php echo esc_url( $link->url ); ?>"><?php echo esc_html( lmsa_tidy_title( wp_strip_all_tags( html_entity_decode( $link->title, ENT_QUOTES, 'UTF-8' ) ) ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endforeach; ?>
</div>
