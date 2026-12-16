<?php
/**
 * Template helpers.
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline stroke icon. Decorative unless a label is given.
 *
 * @param string $name  Icon name.
 * @param int    $size  Pixel size.
 * @param string $label Accessible label; empty hides the icon from assistive tech.
 * @return string
 */
function lmsa_icon( $name, $size = 20, $label = '' ) {
	$paths = array(
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'chevron'  => '<path d="M9 6l6 6-6 6"/>',
		'down'     => '<path d="M6 9l6 6 6-6"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
		'download' => '<path d="M12 4v12M6 10l6 6 6-6M5 20h14"/>',
		'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'trophy'   => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
		'crew'     => '<circle cx="9" cy="8" r="3"/><path d="M3 20c.8-3.5 3-5 6-5s5.2 1.5 6 5"/><path d="M19 8v6M16 11h6"/>',
		'flag'     => '<path d="M5 21V4"/><path d="M5 4l13 4-13 4"/>',
		'pin'      => '<path d="M12 21s-7-6.3-7-12a7 7 0 0 1 14 0c0 5.7-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'check'    => '<path d="M5 12l5 5 9-10"/>',
		'sail'     => '<path d="M11 2v17"/><path d="M11 3 4 16h7"/><path d="M13 6l6 10h-6"/><path d="M3 19h18l-2 3H5z"/>',
		'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	$a11y = $label ? 'role="img" aria-label="' . esc_attr( $label ) . '"' : 'aria-hidden="true" focusable="false"';
	return sprintf(
		'<svg class="icon icon-%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" %3$s>%4$s</svg>',
		esc_attr( $name ),
		(int) $size,
		$a11y,
		$paths[ $name ]
	);
}

/**
 * Club burgee mark used beside the site name when no custom logo is set.
 *
 * @return string
 */
function lmsa_burgee() {
	return '<svg class="brand-mark" width="34" height="38" viewBox="0 0 34 38" fill="none" aria-hidden="true" focusable="false"><path d="M4 2v34" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/><path class="brand-mark-flag" d="M6 4 L32 12 L6 20 Z"/></svg>';
}

/**
 * Logo attachment: the custom logo if one is set, otherwise the site icon
 * (Settings › General › Site Icon), which holds the club badge and is shared by every theme.
 *
 * @return int Attachment ID, or 0 for none.
 */
function lmsa_logo_id() {
	$id = has_custom_logo() ? (int) get_theme_mod( 'custom_logo' ) : (int) get_option( 'site_icon' );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * Site brand: logo (or burgee mark), short name and full name.
 *
 * @param string $context "header" or "footer".
 */
function lmsa_brand( $context = 'header' ) {
	$name  = get_bloginfo( 'name' );
	$short = 'LMSA';
	$full  = __( 'Lake Monroe Sailing Association', 'lmsa' );
	// The dev export has a placeholder title; use the club name unless a real one is set.
	if ( $name && ! preg_match( '/^LMSA(\s*\(dev\))?$/i', $name ) ) {
		$full = $name;
	}

	$is_home_link = 'header' === $context && ( is_front_page() && ! is_paged() );
	?>
	<a class="brand brand--<?php echo esc_attr( $context ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"<?php echo $is_home_link ? ' aria-current="page"' : ''; ?>>
		<?php
		$logo_id = lmsa_logo_id();
		if ( $logo_id ) {
			// Shown 48-56px in the header and 72px in the footer; both sizes pick the same file, so it
			// downloads once. Not a priority download (that's the banner photo), and the footer copy
			// waits until it's scrolled near.
			$header = 'header' === $context;
			echo wp_get_attachment_image(
				$logo_id,
				'medium',
				false,
				array(
					'class'         => 'brand-logo' . ( has_custom_logo() ? '' : ' brand-logo--badge' ),
					'alt'           => '',
					'loading'       => $header ? 'eager' : 'lazy',
					'fetchpriority' => 'auto',
					'sizes'         => $header ? '56px' : '72px',
				)
			);
		} else {
			echo lmsa_burgee(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		}
		?>
		<span class="brand-text">
			<span class="brand-short"><?php echo esc_html( $short ); ?></span>
			<span class="brand-full"><?php echo esc_html( $full ); ?></span>
		</span>
	</a>
	<?php
}

/**
 * The two hero call-to-action buttons.
 *
 * @param string $second_class Class for the second button.
 */
function lmsa_hero_buttons( $second_class = 'button button--secondary' ) {
	$buttons = array(
		array( lmsa_opt( 'cta1_label' ), lmsa_url( lmsa_opt( 'cta1_url' ) ), 'button button--primary' ),
		array( lmsa_opt( 'cta2_label' ), lmsa_url( lmsa_opt( 'cta2_url' ) ), $second_class ),
	);
	$buttons = array_filter( $buttons, fn( $b ) => $b[0] && $b[1] );
	if ( ! $buttons ) {
		return;
	}
	echo '<div class="button-row">';
	foreach ( $buttons as $b ) {
		printf( '<a class="%1$s" href="%2$s">%3$s</a>', esc_attr( $b[2] ), esc_url( $b[1] ), esc_html( $b[0] ) );
	}
	echo '</div>';
}

/**
 * Image from a Customizer image setting, or a labelled placeholder.
 *
 * Uses the photo's own proportions (WordPress's standard sizes), so the browser can pick the
 * smallest copy that fills the space; the layout crops it to fit.
 *
 * @param string $key     Setting key (hero_image, hero_image_2).
 * @param string $size    Image size for browsers that ignore srcset.
 * @param string $class   Class for the wrapper.
 * @param string $loading "eager" for the first hero image.
 * @param string $sizes   How wide the photo is shown, for the browser's choice of copy.
 */
function lmsa_photo( $key, $size = 'full', $class = 'photo', $loading = 'lazy', $sizes = '100vw' ) {
	$id = (int) lmsa_opt( $key );
	echo '<div class="' . esc_attr( $class ) . '">';
	if ( $id && wp_attachment_is_image( $id ) ) {
		echo wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'loading'       => $loading,
				'fetchpriority' => 'eager' === $loading ? 'high' : 'auto',
				'sizes'         => $sizes,
			)
		);
	} else {
		echo '<span class="photo-placeholder">' . lmsa_icon( 'sail', 72 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div>';
}

/**
 * Pages in the current page's section: the top-level ancestor and its children.
 *
 * @return array{parent: WP_Post, children: WP_Post[]}|null Null when the page has no section.
 */
function lmsa_section_pages() {
	static $cache = array();
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return null;
	}
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}

	$ancestors = get_post_ancestors( $post );
	$top       = $ancestors ? get_post( end( $ancestors ) ) : $post;
	$children  = get_pages(
		array(
			'parent'      => $top->ID,
			'sort_column' => 'menu_order,post_title',
			'post_status' => 'publish',
		)
	);

	$cache[ $post->ID ] = $children ? array(
		'parent'   => $top,
		'children' => $children,
	) : null;

	return $cache[ $post->ID ];
}

/**
 * Breadcrumb trail for pages.
 */
function lmsa_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$items = array( array( __( 'Home', 'lmsa' ), home_url( '/' ) ) );
	if ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
			$items[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
	}
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'lmsa' ) . '"><ol>';
	foreach ( $items as $item ) {
		printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $item[1] ), esc_html( $item[0] ) );
	}
	printf( '<li><span aria-current="page">%s</span></li>', esc_html( lmsa_current_title() ) );
	echo '</ol></nav>';
}

/**
 * Heading text for the current view.
 *
 * @return string
 */
function lmsa_current_title() {
	if ( is_search() ) {
		/* translators: %s: search terms. */
		return sprintf( __( 'Search results for “%s”', 'lmsa' ), get_search_query() );
	}
	if ( is_404() ) {
		return __( 'Page not found', 'lmsa' );
	}
	if ( is_home() ) {
		return get_the_title( (int) get_option( 'page_for_posts' ) ) ?: __( 'News', 'lmsa' );
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	$title = get_the_title( get_queried_object_id() );
	return '' !== $title ? $title : __( 'Untitled', 'lmsa' );
}

/**
 * Social links list.
 *
 * @param string $class List class.
 */
function lmsa_social_links( $class = 'social-links' ) {
	$links = array(
		'facebook'  => array( __( 'Facebook', 'lmsa' ), lmsa_url( lmsa_opt( 'facebook_url' ) ) ),
		'instagram' => array( __( 'Instagram', 'lmsa' ), lmsa_url( lmsa_opt( 'instagram_url' ) ) ),
	);
	$links = array_filter( $links, fn( $l ) => $l[1] );
	if ( ! $links ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $links as $icon => $l ) {
		printf(
			'<li><a href="%1$s">%2$s<span>%3$s</span></a></li>',
			esc_url( $l[1] ),
			lmsa_icon( $icon, 20 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $l[0] )
		);
	}
	echo '</ul>';
}

/**
 * The four task shortcuts on the home page.
 *
 * @return array[] Each: title, text, url, cta, icon.
 */
function lmsa_quick_links() {
	return array(
		array(
			'title' => __( 'Race schedule', 'lmsa' ),
			'text'  => __( 'Wednesday rum races, monthly club races and LMSA regattas.', 'lmsa' ),
			'url'   => lmsa_page_url( 'regattas-and-races' ),
			'cta'   => __( 'Regattas & races', 'lmsa' ),
			'icon'  => 'flag',
		),
		array(
			'title' => __( 'Results', 'lmsa' ),
			'text'  => __( 'Sailwave results for every race and series.', 'lmsa' ),
			'url'   => lmsa_url( lmsa_opt( 'results_page' ) ),
			'cta'   => __( 'Racing results', 'lmsa' ),
			'icon'  => 'trophy',
		),
		array(
			'title' => __( 'Crew Finder', 'lmsa' ),
			'text'  => __( 'Skippers seeking crew and sailors seeking a boat.', 'lmsa' ),
			'url'   => lmsa_page_url( 'lmsa-crew-finder' ),
			'cta'   => __( 'Find a match', 'lmsa' ),
			'icon'  => 'crew',
		),
		array(
			'title' => __( 'Membership', 'lmsa' ),
			'text'  => __( 'Race for prizes, vote, and join the monthly meetings.', 'lmsa' ),
			'url'   => lmsa_page_url( 'membership' ),
			'cta'   => __( 'Dues and application', 'lmsa' ),
			'icon'  => 'check',
		),
	);
}

/**
 * One event card.
 *
 * @param array $event Event from lmsa_upcoming_events().
 */
function lmsa_event_card( $event ) {
	?>
	<article class="event-card<?php echo $event['is_regatta'] ? ' is-regatta' : ''; ?>"<?php echo lmsa_live_event_attrs( $event ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<div class="event-top">
			<time class="date-box" datetime="<?php echo esc_attr( $event['start'] ); ?>">
				<span class="date-box-month"><?php echo esc_html( $event['month'] ); ?></span>
				<span class="date-box-day"><?php echo esc_html( $event['day'] ); ?></span>
			</time>
			<div class="event-meta">
				<?php if ( $event['tag'] ) : ?>
					<span class="tag<?php echo $event['is_regatta'] ? ' tag--hot' : ''; ?>"><?php echo esc_html( $event['tag'] ); ?></span>
				<?php endif; ?>
				<span class="small"><?php echo esc_html( $event['weekday'] ); ?></span>
				<?php if ( ! empty( $event['time_label'] ) ) : ?>
					<span class="small event-time"><?php echo esc_html( $event['time_label'] ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<h3 class="event-title">
			<?php if ( $event['url'] ) : ?>
				<a class="stretched-link" href="<?php echo esc_url( $event['url'] ); ?>"><?php echo esc_html( $event['title'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $event['title'] ); ?>
			<?php endif; ?>
		</h3>
		<?php if ( $event['text'] ) : ?>
			<p class="small"><?php echo esc_html( $event['text'] ); ?></p>
		<?php endif; ?>
	</article>
	<?php
}

/**
 * Results list used on the home page.
 *
 * @param int $limit Number of results.
 */
function lmsa_results_list( $limit = 4 ) {
	if ( ! lmsa_has_events() ) {
		return; // The LMSA Events plugin finds the results; without it the card just links to the page.
	}
	$results = lmsa_latest_results( $limit );
	if ( ! $results ) {
		echo '<p class="small">' . esc_html__( 'Results are posted after each race.', 'lmsa' ) . '</p>';
		return;
	}
	echo '<ul class="result-list">';
	foreach ( $results as $r ) {
		printf(
			'<li data-live-id="%5$s"><a href="%1$s"><span>%2$s</span>%3$s%4$s</a></li>',
			esc_url( $r['url'] ),
			esc_html( $r['title'] ),
			$r['is_pdf'] ? '<span class="result-type">PDF</span>' : '',
			lmsa_icon( $r['is_pdf'] ? 'download' : 'arrow', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_attr( lmsa_live_result_id( $r ) )
		);
	}
	echo '</ul>';
}
