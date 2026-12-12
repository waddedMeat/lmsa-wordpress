<?php
/**
 * Plugin Name: LMSA Notices
 * Description: Site-wide notices for race cancellations and urgent club news. Add them under Notices (or from the Dashboard), set an optional link and an end date, and they disappear by themselves. Works with any theme.
 * Version: 1.0.3
 * Requires at least: 6.5
 * Tested up to: 7.1
 * Requires PHP: 8.1
 * Author: Lake Monroe Sailing Association
 * License: GPL-2.0-or-later
 * Text Domain: lmsa-notices
 * Update URI: https://github.com/waddedMeat/lmsa-wordpress
 *
 * @package LMSA_Notices
 */

defined( 'ABSPATH' ) || exit;

const LMSA_NOTICE_TYPE = 'lmsa_notice';

require_once __DIR__ . '/class-lmsa-github-updater.php';

// Updates come from GitHub Releases (the Update URI above), not wordpress.org.
if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	LMSA_GitHub_Updater::register( 'plugin', plugin_basename( __FILE__ ), get_file_data( __FILE__, array( 'uri' => 'Update URI' ) )['uri'] );
}

/**
 * Notice types: label shown before the message, and whether it uses the urgent style.
 *
 * @return array<string, array{label: string, urgent: bool}>
 */
function lmsa_notice_types() {
	$types = apply_filters(
		'lmsa_notice_types',
		array(
			'race'         => array(
				'label'  => __( 'Race notice', 'lmsa-notices' ),
				'urgent' => false,
			),
			'cancellation' => array(
				'label'  => __( 'Cancelled', 'lmsa-notices' ),
				'urgent' => true,
			),
			'weather'      => array(
				'label'  => __( 'Weather', 'lmsa-notices' ),
				'urgent' => true,
			),
			'club'         => array(
				'label'  => __( 'Club news', 'lmsa-notices' ),
				'urgent' => false,
			),
		)
	);

	// A filter may drop types or return incomplete entries: keep only usable ones, and never return none.
	$clean = array();
	foreach ( is_array( $types ) ? $types : array() as $key => $t ) {
		$key = sanitize_key( (string) $key );
		if ( '' === $key || ! is_array( $t ) ) {
			continue;
		}
		$clean[ $key ] = array(
			'label'  => isset( $t['label'] ) && is_string( $t['label'] ) && '' !== $t['label'] ? $t['label'] : $key,
			'urgent' => ! empty( $t['urgent'] ),
		);
	}
	if ( ! $clean ) {
		$clean['notice'] = array(
			'label'  => __( 'Notice', 'lmsa-notices' ),
			'urgent' => false,
		);
	}
	return $clean;
}

/**
 * The type used when a notice has none, or one that no longer exists: "race" if available, else the first type.
 *
 * @return string
 */
function lmsa_notice_default_type() {
	$types = lmsa_notice_types();
	return isset( $types['race'] ) ? 'race' : (string) array_key_first( $types );
}

/**
 * A valid type key for a stored or submitted value.
 *
 * @param mixed $type Type key.
 * @return string
 */
function lmsa_notice_type_key( $type ) {
	return is_string( $type ) && isset( lmsa_notice_types()[ $type ] ) ? $type : lmsa_notice_default_type();
}

/**
 * A stored "Hide after" value as "Y-m-d H:i" in the site's time zone, or "" for none.
 *
 * Notices saved before 1.0.2 store a date only ("Y-m-d"), meaning the end of that day.
 *
 * @param mixed $until Stored or submitted value ("Y-m-d", "Y-m-d H:i" or "Y-m-dTH:i").
 * @return string
 */
function lmsa_notice_until( $until ) {
	$until = is_string( $until ) ? trim( $until ) : '';
	if ( preg_match( '/^(\d{4}-\d{2}-\d{2})$/', $until, $m ) ) {
		return $m[1] . ' 23:59';
	}
	if ( preg_match( '/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/', $until, $m ) ) {
		return $m[1] . ' ' . $m[2];
	}
	return '';
}

/**
 * Whether a notice's "Hide after" time has passed.
 *
 * @param mixed $until Stored value.
 * @return bool
 */
function lmsa_notice_ended( $until ) {
	$until = lmsa_notice_until( $until );
	return '' !== $until && $until < current_time( 'Y-m-d H:i' );
}

/**
 * The permission needed to add, edit or remove notices. A notice shows on every page, so by
 * default only Editors and Administrators (who can edit other people's posts) manage them;
 * Authors and Contributors can't. Change it with the `lmsa_notices_capability` filter, e.g. to
 * a custom capability given to chosen roles.
 *
 * @return string
 */
function lmsa_notices_capability() {
	$cap = apply_filters( 'lmsa_notices_capability', 'edit_others_posts' );
	return is_string( $cap ) && '' !== $cap ? $cap : 'edit_others_posts';
}

/**
 * The notice type's capabilities: every action needs lmsa_notices_capability(). WordPress maps
 * actions on single notices (edit_post, delete_post …) onto these.
 *
 * @return array<string, string>
 */
function lmsa_notices_capabilities() {
	$cap = lmsa_notices_capability();
	return array(
		'edit_posts'             => $cap,
		'edit_others_posts'      => $cap,
		'edit_published_posts'   => $cap,
		'edit_private_posts'     => $cap,
		'publish_posts'          => $cap,
		'delete_posts'           => $cap,
		'delete_others_posts'    => $cap,
		'delete_published_posts' => $cap,
		'delete_private_posts'   => $cap,
		'read_private_posts'     => $cap,
		'create_posts'           => $cap,
	);
}

/**
 * Whether the current user can manage notices.
 *
 * @return bool
 */
function lmsa_notices_user_can() {
	return current_user_can( lmsa_notices_capability() );
}

/**
 * Register the Notice content type and its fields.
 */
function lmsa_notices_register() {
	register_post_type(
		LMSA_NOTICE_TYPE,
		array(
			'labels'          => array(
				'name'                  => __( 'Notices', 'lmsa-notices' ),
				'singular_name'         => __( 'Notice', 'lmsa-notices' ),
				'add_new'               => __( 'Add notice', 'lmsa-notices' ),
				'add_new_item'          => __( 'Add notice', 'lmsa-notices' ),
				'edit_item'             => __( 'Edit notice', 'lmsa-notices' ),
				'new_item'              => __( 'New notice', 'lmsa-notices' ),
				'search_items'          => __( 'Search notices', 'lmsa-notices' ),
				'not_found'             => __( 'No notices yet.', 'lmsa-notices' ),
				'not_found_in_trash'    => __( 'No notices in the trash.', 'lmsa-notices' ),
				'all_items'             => __( 'All notices', 'lmsa-notices' ),
				'menu_name'             => __( 'Notices', 'lmsa-notices' ),
				'name_admin_bar'        => __( 'Notice', 'lmsa-notices' ),
				'item_published'        => __( 'Notice is live.', 'lmsa-notices' ),
				'item_scheduled'        => __( 'Notice scheduled.', 'lmsa-notices' ),
				'item_updated'          => __( 'Notice updated.', 'lmsa-notices' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_admin_bar' => true,
			'show_in_rest'    => false,
			'menu_position'   => 3,
			'menu_icon'       => 'dashicons-megaphone',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => lmsa_notices_capabilities(),
			'map_meta_cap'    => true,
		)
	);

	foreach ( array( '_lmsa_notice_url', '_lmsa_notice_until', '_lmsa_notice_type' ) as $key ) {
		register_post_meta(
			LMSA_NOTICE_TYPE,
			$key,
			array(
				'type'          => 'string',
				'single'        => true,
				'auth_callback' => 'lmsa_notices_user_can',
			)
		);
	}
}
add_action( 'init', 'lmsa_notices_register' );

/**
 * Notices showing right now, newest first.
 *
 * A notice shows from its publish date (schedule it for later with the usual Publish box)
 * until its "Hide after" time. With none it shows until it's removed.
 *
 * Asked for more than once per page (the theme's body class, then the bar itself), so the
 * answer is kept for the rest of the request; notices end on the minute, so it's per minute.
 *
 * @return array[] Each: id, message, url, label, urgent.
 */
function lmsa_get_notices() {
	static $memo = array();
	$now = current_time( 'Y-m-d H:i' );
	if ( ! isset( $memo[ $now ] ) ) {
		$memo = array( $now => lmsa_query_notices() );
	}
	return $memo[ $now ];
}

/**
 * Query the notices showing right now (see lmsa_get_notices()).
 *
 * @return array[]
 */
function lmsa_query_notices() {
	$today = current_time( 'Y-m-d' );
	$posts = get_posts(
		array(
			'post_type'        => LMSA_NOTICE_TYPE,
			'post_status'      => 'publish',
			'has_password'     => false,
			'posts_per_page'   => 10,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a handful of notices at most.
			'meta_query'       => array(
				'relation' => 'OR',
				array(
					'key'     => '_lmsa_notice_until',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_lmsa_notice_until',
					'value' => '',
				),
				array(
					'key'     => '_lmsa_notice_until',
					'value'   => $today,
					'compare' => '>=',
					'type'    => 'DATE',
				),
			),
		)
	);

	$types = lmsa_notice_types();
	return array_map(
		function ( $p ) use ( $types ) {
			$type = lmsa_notice_type_key( get_post_meta( $p->ID, '_lmsa_notice_type', true ) );
			return array(
				'id'      => $p->ID,
				'message' => get_the_title( $p ),
				'url'     => (string) get_post_meta( $p->ID, '_lmsa_notice_url', true ),
				'label'   => $types[ $type ]['label'],
				'urgent'  => $types[ $type ]['urgent'],
			);
		},
		array_slice(
			array_filter(
				$posts,
				function ( $p ) {
					return ! lmsa_notice_ended( get_post_meta( $p->ID, '_lmsa_notice_until', true ) );
				}
			),
			0,
			5
		)
	);
}

/**
 * Print the notice bar. LMSA themes call this from their header; other themes get it at the top of the page.
 */
function lmsa_notices_render() {
	$notices = lmsa_get_notices();
	// Printed even when empty (hidden), so the live update script has a place to add notices
	// that were posted after this page was cached.
	?>
	<div class="notice-bar lmsa-notices" role="region" aria-label="<?php esc_attr_e( 'Club notices', 'lmsa-notices' ); ?>"<?php echo $notices ? '' : ' hidden'; ?>>
		<?php foreach ( $notices as $n ) : ?>
			<div class="notice-bar-item<?php echo $n['urgent'] ? ' is-urgent' : ''; ?>">
				<div class="wrap notice-bar-inner">
					<strong class="notice-label"><?php echo esc_html( $n['label'] ); ?>:</strong>
					<span class="notice-text"><?php echo esc_html( $n['message'] ); ?></span>
					<?php if ( $n['url'] ) : ?>
						<a class="notice-link" href="<?php echo esc_url( $n['url'] ); ?>"><?php esc_html_e( 'Details', 'lmsa-notices' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * For themes that don't place the bar themselves, show it at the top of the page with basic styles.
 */
function lmsa_notices_fallback() {
	if ( current_theme_supports( 'lmsa-notices' ) ) {
		return;
	}
	echo '<style>.lmsa-notices{font:15px/1.4 system-ui,sans-serif}.lmsa-notices .notice-bar-item{background:#fff1e8;color:#7a2906;padding:8px 16px}.lmsa-notices .notice-bar-item.is-urgent{background:#9a1b1b;color:#fff}.lmsa-notices .notice-bar-inner{max-width:1240px;margin:0 auto;display:flex;flex-wrap:wrap;gap:4px 10px}.lmsa-notices a{color:inherit;font-weight:700}</style>';
	lmsa_notices_render();
}
add_action( 'wp_body_open', 'lmsa_notices_fallback', 5 );

/* ---------- Live updates for cached pages ---------- */

/*
 * The site's pages can be cached for weeks (by the host's CDN and by browsers), so the notice
 * bar in a cached page can be out of date. WordPress keeps a small static file listing the
 * live and scheduled notices, rewritten whenever a notice changes. A short script in each page
 * reads it (the web server sends it without running WordPress) and updates the bar. If the
 * file can't be read, the bar stays as the page delivered it.
 */

/**
 * Where the notices file lives: uploads/lmsa-notices/notices.json.
 *
 * @return array{dir: string, file: string, url: string}|null Null if uploads aren't available.
 */
function lmsa_notices_feed_location() {
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return null;
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'lmsa-notices';
	return array(
		'dir'  => $dir,
		'file' => $dir . '/notices.json',
		'url'  => set_url_scheme( trailingslashit( $uploads['baseurl'] ) . 'lmsa-notices/notices.json' ),
	);
}

/**
 * Contents of the notices file: live and scheduled notices with their start and end times.
 *
 * Times are Unix timestamps; "until" is the last second of the "Hide after" minute, or null.
 *
 * @return array
 */
function lmsa_notices_feed_data() {
	$posts = get_posts(
		array(
			'post_type'        => LMSA_NOTICE_TYPE,
			'post_status'      => array( 'publish', 'future' ),
			'has_password'     => false,
			'posts_per_page'   => 50,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
			'cache_results'    => false,
		)
	);
	$types   = lmsa_notice_types();
	$now     = time();
	$notices = array();
	foreach ( $posts as $p ) {
		$until = lmsa_notice_until( get_post_meta( $p->ID, '_lmsa_notice_until', true ) );
		$end   = null;
		if ( '' !== $until ) {
			$when = date_create_immutable_from_format( 'Y-m-d H:i', $until, wp_timezone() );
			$end  = $when ? $when->getTimestamp() + 59 : null;
			if ( null !== $end && $end < $now ) {
				continue; // Already over.
			}
		}
		$type      = lmsa_notice_type_key( get_post_meta( $p->ID, '_lmsa_notice_type', true ) );
		$notices[] = array(
			'id'      => $p->ID,
			'message' => html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ),
			'url'     => esc_url_raw( (string) get_post_meta( $p->ID, '_lmsa_notice_url', true ) ),
			'label'   => $types[ $type ]['label'],
			'urgent'  => $types[ $type ]['urgent'],
			'from'    => (int) get_post_time( 'U', true, $p ),
			'until'   => $end,
		);
	}
	return array(
		'generated' => $now,
		'notices'   => $notices,
	);
}

/**
 * Write the notices file (to a temporary file first, so readers never see half a file).
 *
 * @return bool Whether it was written.
 */
function lmsa_notices_write_feed() {
	$loc = lmsa_notices_feed_location();
	if ( ! $loc || ! wp_mkdir_p( $loc['dir'] ) ) {
		return false;
	}
	$json = wp_json_encode( lmsa_notices_feed_data() );
	if ( ! $json ) {
		return false;
	}
	$tmp = $loc['file'] . '.' . wp_generate_password( 8, false ) . '.tmp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file in uploads, written on save.
	if ( false === file_put_contents( $tmp, $json, LOCK_EX ) ) {
		return false;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- atomic replace.
	if ( ! rename( $tmp, $loc['file'] ) ) {
		wp_delete_file( $tmp );
		return false;
	}
	return true;
}

/**
 * Rewrite the file once, at the end of the request, after WordPress has finished saving
 * and clearing its caches (several changes in one request make one write).
 */
function lmsa_notices_queue_feed() {
	if ( ! has_action( 'shutdown', 'lmsa_notices_write_feed' ) ) {
		add_action( 'shutdown', 'lmsa_notices_write_feed' );
	}
}

/**
 * A notice was saved (its fields included).
 *
 * @param int $post_id Post ID.
 */
function lmsa_notices_feed_on_save( $post_id ) {
	if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
		lmsa_notices_queue_feed();
	}
}
add_action( 'save_post_' . LMSA_NOTICE_TYPE, 'lmsa_notices_feed_on_save', 99 );

/**
 * Status changes (trash, restore, a scheduled notice going live).
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Post.
 */
function lmsa_notices_feed_on_status( $new_status, $old_status, $post ) {
	if ( $new_status !== $old_status && LMSA_NOTICE_TYPE === $post->post_type ) {
		lmsa_notices_queue_feed();
	}
}
add_action( 'transition_post_status', 'lmsa_notices_feed_on_status', 10, 3 );

/**
 * Permanently deleted notices.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function lmsa_notices_feed_on_delete( $post_id, $post ) {
	if ( $post instanceof WP_Post && LMSA_NOTICE_TYPE === $post->post_type ) {
		lmsa_notices_queue_feed();
	}
}
add_action( 'deleted_post', 'lmsa_notices_feed_on_delete', 10, 2 );

/**
 * Self-repair: on any admin screen, recreate the file if it's missing, and make sure the
 * daily refresh is scheduled.
 */
function lmsa_notices_feed_check() {
	$loc = lmsa_notices_feed_location();
	if ( $loc && ! file_exists( $loc['file'] ) ) {
		lmsa_notices_write_feed();
	}
	if ( ! wp_next_scheduled( 'lmsa_notices_daily_feed' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lmsa_notices_daily_feed' );
	}
}
add_action( 'admin_init', 'lmsa_notices_feed_check' );
add_action( 'lmsa_notices_daily_feed', 'lmsa_notices_write_feed' );

register_activation_hook( __FILE__, 'lmsa_notices_write_feed' );

/**
 * Deactivation: stop the daily refresh.
 */
function lmsa_notices_deactivate() {
	wp_clear_scheduled_hook( 'lmsa_notices_daily_feed' );
}
register_deactivation_hook( __FILE__, 'lmsa_notices_deactivate' );

/**
 * Uninstall: remove the notices file (the notices themselves stay in the database).
 */
function lmsa_notices_uninstall() {
	wp_clear_scheduled_hook( 'lmsa_notices_daily_feed' );
	$loc = lmsa_notices_feed_location();
	if ( $loc ) {
		wp_delete_file( $loc['file'] );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- our own folder, only if empty.
		@rmdir( $loc['dir'] );
	}
}
register_uninstall_hook( __FILE__, 'lmsa_notices_uninstall' );

/**
 * The script that brings the notice bar up to date on cached pages.
 */
function lmsa_notices_live_script() {
	$loc = lmsa_notices_feed_location();
	if ( ! $loc ) {
		return;
	}
	$config = wp_json_encode(
		array(
			'url'     => $loc['url'],
			'details' => __( 'Details', 'lmsa-notices' ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
	);
	?>
<script>
(function () {
	var bar = document.querySelector('.lmsa-notices');
	if (!bar || !window.fetch || !Array.isArray) { return; }
	var cfg = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HTML characters escaped. ?>;
	// A new address every minute, so no cache can serve a copy older than that.
	// Same-origin cookies are sent (the browser default): some hosts and tunnels need them.
	fetch(cfg.url + '?m=' + Math.floor(Date.now() / 60000), { cache: 'no-store', credentials: 'same-origin' })
		.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
		.then(function (data) {
			if (!data || !Array.isArray(data.notices)) { return; }
			var now = Date.now() / 1000;
			var list = data.notices.filter(function (n) {
				return n && typeof n.message === 'string' && (!n.from || n.from <= now) && (n.until == null || now <= n.until);
			}).slice(0, 5);
			var key = function (items) {
				return items.map(function (i) { return [i.urgent ? 1 : 0, i.label, i.message, i.url || ''].join('|'); }).join('\n');
			};
			var shown = Array.prototype.map.call(bar.querySelectorAll('.notice-bar-item'), function (el) {
				var label = el.querySelector('.notice-label'), text = el.querySelector('.notice-text'), link = el.querySelector('.notice-link');
				return { urgent: el.classList.contains('is-urgent'), label: label ? label.textContent.replace(/:\s*$/, '') : '', message: text ? text.textContent : '', url: link ? link.getAttribute('href') : '' };
			});
			if (key(shown) === key(list)) { return; }
			while (bar.firstChild) { bar.removeChild(bar.firstChild); }
			list.forEach(function (n) {
				var item = document.createElement('div');
				item.className = 'notice-bar-item' + (n.urgent ? ' is-urgent' : '');
				var inner = document.createElement('div');
				inner.className = 'wrap notice-bar-inner';
				var label = document.createElement('strong');
				label.className = 'notice-label';
				label.textContent = n.label + ':';
				var text = document.createElement('span');
				text.className = 'notice-text';
				text.textContent = n.message;
				inner.appendChild(label);
				inner.appendChild(document.createTextNode(' '));
				inner.appendChild(text);
				if (n.url && /^(https?:)?\//i.test(n.url)) {
					var link = document.createElement('a');
					link.className = 'notice-link';
					link.href = n.url;
					link.textContent = cfg.details;
					inner.appendChild(document.createTextNode(' '));
					inner.appendChild(link);
				}
				item.appendChild(inner);
				bar.appendChild(item);
			});
			bar.hidden = !list.length;
			document.body.classList.toggle('has-notice', list.length > 0);
		})
		.catch(function () { /* Keep the bar as the page delivered it. */ });
})();
</script>
	<?php
}
add_action( 'wp_footer', 'lmsa_notices_live_script', 20 );

/* ---------- Edit screen ---------- */

/**
 * Title placeholder: the title is the message.
 *
 * @param string  $text Placeholder.
 * @param WP_Post $post Post.
 * @return string
 */
function lmsa_notices_title_placeholder( $text, $post ) {
	return LMSA_NOTICE_TYPE === $post->post_type ? __( 'Message, e.g. Saturday’s club race is cancelled due to high winds.', 'lmsa-notices' ) : $text;
}
add_filter( 'enter_title_here', 'lmsa_notices_title_placeholder', 10, 2 );

/**
 * Fields box under the message.
 */
function lmsa_notices_meta_box() {
	add_meta_box( 'lmsa-notice-fields', __( 'Notice details', 'lmsa-notices' ), 'lmsa_notices_meta_box_html', LMSA_NOTICE_TYPE, 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'lmsa_notices_meta_box' );

/**
 * Shared field markup for the edit screen and the dashboard widget.
 *
 * @param string $type  Selected type.
 * @param string $url   Link.
 * @param string $until Hide-after time.
 * @param string $id    ID prefix.
 */
function lmsa_notices_fields( $type, $url, $until, $id = 'lmsa-notice' ) {
	?>
	<p>
		<label for="<?php echo esc_attr( $id ); ?>-type"><strong><?php esc_html_e( 'Type', 'lmsa-notices' ); ?></strong></label><br>
		<select id="<?php echo esc_attr( $id ); ?>-type" name="lmsa_notice_type">
			<?php foreach ( lmsa_notice_types() as $key => $t ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $t['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="<?php echo esc_attr( $id ); ?>-until"><strong><?php esc_html_e( 'Hide after', 'lmsa-notices' ); ?></strong></label><br>
		<input type="datetime-local" id="<?php echo esc_attr( $id ); ?>-until" name="lmsa_notice_until" value="<?php echo esc_attr( str_replace( ' ', 'T', lmsa_notice_until( $until ) ) ); ?>">
		<br><span class="description"><?php esc_html_e( 'The notice disappears at this time. Leave empty to keep it until you remove it.', 'lmsa-notices' ); ?></span>
	</p>
	<p>
		<label for="<?php echo esc_attr( $id ); ?>-url"><strong><?php esc_html_e( 'Details link (optional)', 'lmsa-notices' ); ?></strong></label><br>
		<input type="url" id="<?php echo esc_attr( $id ); ?>-url" name="lmsa_notice_url" value="<?php echo esc_attr( $url ); ?>" class="large-text" placeholder="https://">
		<br><span class="description"><?php esc_html_e( 'A page, PDF or Facebook post with more information.', 'lmsa-notices' ); ?></span>
	</p>
	<?php
}

/**
 * Meta box contents.
 *
 * @param WP_Post $post Notice.
 */
function lmsa_notices_meta_box_html( $post ) {
	wp_nonce_field( 'lmsa_notice_save', 'lmsa_notice_nonce' );
	lmsa_notices_fields(
		lmsa_notice_type_key( get_post_meta( $post->ID, '_lmsa_notice_type', true ) ),
		(string) get_post_meta( $post->ID, '_lmsa_notice_url', true ),
		(string) get_post_meta( $post->ID, '_lmsa_notice_until', true )
	);
	echo '<p class="description">' . esc_html__( 'To show it later, click Edit next to the date in the Publish box and pick a date and time.', 'lmsa-notices' ) . '</p>';
}

/**
 * Save the fields from a request.
 *
 * @param int $post_id Notice ID.
 */
function lmsa_notices_save_fields( $post_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by callers.
	$type  = isset( $_POST['lmsa_notice_type'] ) ? sanitize_key( wp_unslash( $_POST['lmsa_notice_type'] ) ) : '';
	$until = isset( $_POST['lmsa_notice_until'] ) ? sanitize_text_field( wp_unslash( $_POST['lmsa_notice_until'] ) ) : '';
	$url   = isset( $_POST['lmsa_notice_url'] ) && is_string( $_POST['lmsa_notice_url'] ) ? esc_url_raw( wp_unslash( $_POST['lmsa_notice_url'] ) ) : '';
	// phpcs:enable

	update_post_meta( $post_id, '_lmsa_notice_type', lmsa_notice_type_key( $type ) );
	update_post_meta( $post_id, '_lmsa_notice_until', lmsa_notice_until( $until ) );
	update_post_meta( $post_id, '_lmsa_notice_url', $url );
}

/**
 * Save from the edit screen.
 *
 * @param int $post_id Notice ID.
 */
function lmsa_notices_save( $post_id ) {
	if ( ! isset( $_POST['lmsa_notice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lmsa_notice_nonce'] ) ), 'lmsa_notice_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	lmsa_notices_save_fields( $post_id );
}
add_action( 'save_post_' . LMSA_NOTICE_TYPE, 'lmsa_notices_save' );

/* ---------- Notices list ---------- */

/**
 * List columns.
 *
 * @param array $cols Columns.
 * @return array
 */
function lmsa_notices_columns( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'title'        => __( 'Message', 'lmsa-notices' ),
		'lmsa_state'   => __( 'Showing', 'lmsa-notices' ),
		'lmsa_type'    => __( 'Type', 'lmsa-notices' ),
		'lmsa_until'   => __( 'Hide after', 'lmsa-notices' ),
		'date'         => __( 'From', 'lmsa-notices' ),
	);
}
add_filter( 'manage_' . LMSA_NOTICE_TYPE . '_posts_columns', 'lmsa_notices_columns' );

/**
 * Column values.
 *
 * @param string $col     Column.
 * @param int    $post_id Notice ID.
 */
function lmsa_notices_column( $col, $post_id ) {
	$until = (string) get_post_meta( $post_id, '_lmsa_notice_until', true );
	switch ( $col ) {
		case 'lmsa_state':
			$status = get_post_status( $post_id );
			if ( 'future' === $status ) {
				esc_html_e( 'Scheduled', 'lmsa-notices' );
			} elseif ( 'publish' !== $status ) {
				$status_object = get_post_status_object( $status );
				echo esc_html( $status_object ? $status_object->label : __( 'Draft', 'lmsa-notices' ) );
			} elseif ( '' !== (string) get_post_field( 'post_password', $post_id ) ) {
				esc_html_e( 'Hidden (password)', 'lmsa-notices' );
			} elseif ( lmsa_notice_ended( $until ) ) {
				esc_html_e( 'Ended', 'lmsa-notices' );
			} else {
				echo '<strong style="color:#008a20">' . esc_html__( 'Live', 'lmsa-notices' ) . '</strong>';
			}
			break;
		case 'lmsa_type':
			echo esc_html( lmsa_notice_types()[ lmsa_notice_type_key( get_post_meta( $post_id, '_lmsa_notice_type', true ) ) ]['label'] );
			break;
		case 'lmsa_until':
			$when = lmsa_notice_until( $until ) ? date_create_immutable_from_format( 'Y-m-d H:i', lmsa_notice_until( $until ), wp_timezone() ) : false;
			/* translators: 1: date, 2: time. */
			echo $when ? esc_html( sprintf( __( '%1$s at %2$s', 'lmsa-notices' ), wp_date( get_option( 'date_format' ), $when->getTimestamp() ), wp_date( get_option( 'time_format' ), $when->getTimestamp() ) ) ) : '&mdash;';
			break;
	}
}
add_action( 'manage_' . LMSA_NOTICE_TYPE . '_posts_custom_column', 'lmsa_notices_column', 10, 2 );

/* ---------- Visibility ---------- */

/**
 * Notices list: no Quick Edit. WordPress's Quick Edit is built for posts (password, private,
 * separate date fields) and has none of the notice fields; "Edit" opens the full notice form.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function lmsa_notices_row_actions( $actions, $post ) {
	if ( LMSA_NOTICE_TYPE === $post->post_type ) {
		unset( $actions['inline hide-if-no-js'] );
	}
	return $actions;
}
add_filter( 'post_row_actions', 'lmsa_notices_row_actions', 10, 2 );

/**
 * Bulk Edit: no "Private" status for notices (WordPress 6.9+; older versions save it as a draft).
 *
 * @param array  $statuses  Status => label.
 * @param string $post_type Post type of the list.
 * @return array
 */
function lmsa_notices_bulk_statuses( $statuses, $post_type ) {
	if ( LMSA_NOTICE_TYPE === $post_type ) {
		unset( $statuses['private'] );
	}
	return $statuses;
}
add_filter( 'quick_edit_statuses', 'lmsa_notices_bulk_statuses', 10, 2 );

/**
 * Edit screen: the Publish box's date ("Publish immediately" › Edit) as one date-and-time
 * picker. WordPress's own fields stay (hidden) and are what gets saved.
 *
 * @param string $hook Admin page.
 */
function lmsa_notices_edit_script( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || LMSA_NOTICE_TYPE !== get_current_screen()->post_type ) {
		return;
	}
	wp_add_inline_script(
		'post',
		<<<'JS'
(function ($) {
	var box = $('#timestampdiv');
	var wrap = box.find('.timestamp-wrap');
	if (!wrap.length) { return; }
	var pad = function (n) { return ('0' + n).slice(-2); };
	var picker = $('<input type="datetime-local" id="lmsa-show-from" required>').attr('aria-label', box.find('legend').text() || 'Date');
	wrap.hide().after(picker);
	var fill = function () {
		picker.val($('#aa').val() + '-' + $('#mm').val() + '-' + pad($('#jj').val()) + 'T' + pad($('#hh').val()) + ':' + pad($('#mn').val()));
	};
	fill();
	$('a.edit-timestamp').on('click', fill);
	picker.on('input change', function () {
		var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(this.value);
		if (!m) { return; }
		$('#aa').val(m[1]);
		$('#mm').val(m[2]);
		$('#jj').val(m[3]);
		$('#hh').val(m[4]);
		$('#mn').val(m[5]);
	});
})(jQuery);
JS
	);
}
add_action( 'admin_enqueue_scripts', 'lmsa_notices_edit_script' );

/**
 * Edit screen: hide Visibility in the Publish box (a notice is either showing or a draft).
 */
function lmsa_notices_edit_screen_css() {
	$screen = get_current_screen();
	if ( $screen && 'post' === $screen->base && LMSA_NOTICE_TYPE === $screen->post_type ) {
		echo '<style>#visibility{display:none}</style>';
	}
}
add_action( 'admin_head', 'lmsa_notices_edit_screen_css' );

/**
 * Notices are never private or password protected, whichever screen saves them. A
 * private notice becomes a draft, so it stays off the site.
 *
 * @param array $data Post data about to be saved.
 * @return array
 */
function lmsa_notices_no_visibility( $data ) {
	if ( isset( $data['post_type'] ) && LMSA_NOTICE_TYPE === $data['post_type'] ) {
		$data['post_password'] = '';
		if ( isset( $data['post_status'] ) && 'private' === $data['post_status'] ) {
			$data['post_status'] = 'draft';
		}
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'lmsa_notices_no_visibility' );

/* ---------- Dashboard quick post ---------- */

/**
 * Dashboard widget: post a notice in one step.
 */
function lmsa_notices_dashboard() {
	if ( lmsa_notices_user_can() ) {
		wp_add_dashboard_widget( 'lmsa_notices_quick', __( 'Post a site notice', 'lmsa-notices' ), 'lmsa_notices_dashboard_html' );
	}
}
add_action( 'wp_dashboard_setup', 'lmsa_notices_dashboard' );

/**
 * Dashboard widget contents: live notices plus a quick form.
 */
function lmsa_notices_dashboard_html() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$posted   = isset( $_GET['lmsa_notice_posted'] ) ? sanitize_key( wp_unslash( $_GET['lmsa_notice_posted'] ) ) : '';
	$messages = array(
		'live'  => array( 'success', __( 'Notice posted. It’s showing on the site now.', 'lmsa-notices' ) ),
		'ended' => array( 'warning', __( 'Notice saved, but its “Hide after” time has already passed, so it isn’t showing on the site. Edit it to change the time.', 'lmsa-notices' ) ),
		'empty' => array( 'error', __( 'Nothing was posted: the message was empty.', 'lmsa-notices' ) ),
		'error' => array( 'error', __( 'The notice couldn’t be saved. Please try again.', 'lmsa-notices' ) ),
	);
	if ( isset( $messages[ $posted ] ) ) {
		printf( '<div class="notice notice-%1$s inline"><p>%2$s</p></div>', esc_attr( $messages[ $posted ][0] ), esc_html( $messages[ $posted ][1] ) );
	}
	$live = lmsa_get_notices();
	if ( $live ) {
		echo '<p><strong>' . esc_html__( 'Showing now:', 'lmsa-notices' ) . '</strong></p><ul>';
		foreach ( $live as $n ) {
			printf( '<li>%1$s <a href="%2$s">%3$s</a></li>', esc_html( $n['message'] ), esc_url( get_edit_post_link( $n['id'] ) ), esc_html__( 'Edit or remove', 'lmsa-notices' ) );
		}
		echo '</ul><hr>';
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lmsa_notice_quick">
		<?php wp_nonce_field( 'lmsa_notice_quick', 'lmsa_notice_quick_nonce' ); ?>
		<p>
			<label for="lmsa-quick-message"><strong><?php esc_html_e( 'Message', 'lmsa-notices' ); ?></strong></label><br>
			<input type="text" id="lmsa-quick-message" name="lmsa_notice_message" class="large-text" required placeholder="<?php esc_attr_e( 'Saturday’s club race is cancelled due to high winds.', 'lmsa-notices' ); ?>">
		</p>
		<?php lmsa_notices_fields( lmsa_notice_default_type(), '', current_time( 'Y-m-d' ) . ' 23:59', 'lmsa-quick' ); ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Post notice', 'lmsa-notices' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . LMSA_NOTICE_TYPE ) ); ?>" style="margin-left:8px"><?php esc_html_e( 'All notices', 'lmsa-notices' ); ?></a></p>
	</form>
	<?php
}

/**
 * Handle the dashboard form.
 */
function lmsa_notices_quick_post() {
	if ( ! lmsa_notices_user_can() || ! isset( $_POST['lmsa_notice_quick_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lmsa_notice_quick_nonce'] ) ), 'lmsa_notice_quick' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to post notices.', 'lmsa-notices' ), 403 );
	}
	$message = isset( $_POST['lmsa_notice_message'] ) ? sanitize_text_field( wp_unslash( $_POST['lmsa_notice_message'] ) ) : '';
	$result  = 'empty';
	if ( '' !== $message ) {
		$id = wp_insert_post(
			array(
				'post_type'   => LMSA_NOTICE_TYPE,
				'post_title'  => $message,
				'post_status' => 'publish',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			lmsa_notices_save_fields( $id );
			lmsa_notices_queue_feed();
			$until  = (string) get_post_meta( $id, '_lmsa_notice_until', true );
			$result = lmsa_notice_ended( $until ) ? 'ended' : 'live';
		} else {
			$result = 'error';
		}
	}
	wp_safe_redirect( add_query_arg( 'lmsa_notice_posted', $result, admin_url( 'index.php' ) ) );
	exit;
}
add_action( 'admin_post_lmsa_notice_quick', 'lmsa_notices_quick_post' );
