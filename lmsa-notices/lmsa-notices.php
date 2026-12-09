<?php
/**
 * Plugin Name: LMSA Notices
 * Description: Site-wide notices for race cancellations and urgent club news. Add them under Notices (or from the Dashboard), set an optional link and an end date, and they disappear by themselves. Works with any theme.
 * Version: 1.0.2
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
				'auth_callback' => fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
}
add_action( 'init', 'lmsa_notices_register' );

/**
 * Notices showing right now, newest first.
 *
 * A notice shows from its publish date (schedule it for later with the usual Publish box)
 * until the end of its "Hide after" date. With no date it shows until it's removed.
 *
 * @return array[] Each: id, message, url, label, urgent.
 */
function lmsa_get_notices() {
	$today = current_time( 'Y-m-d' );
	$posts = get_posts(
		array(
			'post_type'        => LMSA_NOTICE_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => 5,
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
		$posts
	);
}

/**
 * Print the notice bar. LMSA themes call this from their header; other themes get it at the top of the page.
 */
function lmsa_notices_render() {
	$notices = lmsa_get_notices();
	if ( ! $notices ) {
		return;
	}
	?>
	<div class="notice-bar lmsa-notices" role="region" aria-label="<?php esc_attr_e( 'Club notices', 'lmsa-notices' ); ?>">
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
 * @param string $until Hide-after date.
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
		<input type="date" id="<?php echo esc_attr( $id ); ?>-until" name="lmsa_notice_until" value="<?php echo esc_attr( $until ); ?>">
		<br><span class="description"><?php esc_html_e( 'The notice disappears at the end of this day. Leave empty to keep it until you remove it.', 'lmsa-notices' ); ?></span>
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
	echo '<p class="description">' . esc_html__( 'To show it later, change “Publish immediately” in the Publish box to a date and time.', 'lmsa-notices' ) . '</p>';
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
	update_post_meta( $post_id, '_lmsa_notice_until', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ? $until : '' );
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
				esc_html_e( 'Draft', 'lmsa-notices' );
			} elseif ( $until && $until < current_time( 'Y-m-d' ) ) {
				esc_html_e( 'Ended', 'lmsa-notices' );
			} else {
				echo '<strong style="color:#008a20">' . esc_html__( 'Live', 'lmsa-notices' ) . '</strong>';
			}
			break;
		case 'lmsa_type':
			echo esc_html( lmsa_notice_types()[ lmsa_notice_type_key( get_post_meta( $post_id, '_lmsa_notice_type', true ) ) ]['label'] );
			break;
		case 'lmsa_until':
			// A plain calendar date: format it in UTC so no time-zone shift can move it a day.
			echo $until ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $until . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) : '&mdash;';
			break;
	}
}
add_action( 'manage_' . LMSA_NOTICE_TYPE . '_posts_custom_column', 'lmsa_notices_column', 10, 2 );

/* ---------- Dashboard quick post ---------- */

/**
 * Dashboard widget: post a notice in one step.
 */
function lmsa_notices_dashboard() {
	if ( current_user_can( 'publish_posts' ) ) {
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
		'ended' => array( 'warning', __( 'Notice saved, but its “Hide after” date has already passed, so it isn’t showing on the site. Edit it to change the date.', 'lmsa-notices' ) ),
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
		<?php lmsa_notices_fields( lmsa_notice_default_type(), '', current_time( 'Y-m-d' ), 'lmsa-quick' ); ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Post notice', 'lmsa-notices' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . LMSA_NOTICE_TYPE ) ); ?>" style="margin-left:8px"><?php esc_html_e( 'All notices', 'lmsa-notices' ); ?></a></p>
	</form>
	<?php
}

/**
 * Handle the dashboard form.
 */
function lmsa_notices_quick_post() {
	if ( ! current_user_can( 'publish_posts' ) || ! isset( $_POST['lmsa_notice_quick_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lmsa_notice_quick_nonce'] ) ), 'lmsa_notice_quick' ) ) {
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
			$until  = (string) get_post_meta( $id, '_lmsa_notice_until', true );
			$result = ( $until && $until < current_time( 'Y-m-d' ) ) ? 'ended' : 'live';
		} else {
			$result = 'error';
		}
	}
	wp_safe_redirect( add_query_arg( 'lmsa_notice_posted', $result, admin_url( 'index.php' ) ) );
	exit;
}
add_action( 'admin_post_lmsa_notice_quick', 'lmsa_notices_quick_post' );
