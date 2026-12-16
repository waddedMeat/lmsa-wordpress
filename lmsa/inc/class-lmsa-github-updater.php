<?php
/**
 * Updates from GitHub Releases, shown in Dashboard › Updates like any other update.
 *
 * The plugin or theme names its repository in an "Update URI: https://github.com/OWNER/REPO" header.
 * WordPress then asks the update_plugins_github.com / update_themes_github.com filters for updates
 * instead of wordpress.org. This class answers from the repository's latest release, which must have
 * a tag like v1.2.0 and an attached zip named FOLDER-theme.zip or FOLDER-plugin.zip
 * (lmsa-theme.zip, lmsa-notices-plugin.zip, lmsa-events-plugin.zip). The folder inside the zip is the
 * plain folder name.
 *
 * For a private repository, define a read-only token in wp-config.php:
 *     define( 'LMSA_GITHUB_TOKEN', 'github_pat_...' );
 * (a fine-grained token with "Contents: Read-only" access to the repository).
 *
 * This same file ships in the LMSA theme and the LMSA Notices and LMSA Events plugins; whichever loads
 * first is used.
 * Keep the copies identical (scripts/check-versions.sh checks).
 *
 * @package LMSA
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LMSA_GitHub_Updater' ) ) :

	/**
	 * GitHub Releases updater for LMSA plugins and themes.
	 */
	final class LMSA_GitHub_Updater {

		/**
		 * Registered items: folder/file => array{type: string, repo: string, asset: string}.
		 *
		 * @var array<string, array{type: string, repo: string, asset: string}>
		 */
		private static $items = array();

		/**
		 * Whether the shared hooks are in place.
		 *
		 * @var bool
		 */
		private static $hooked = false;

		/**
		 * Register a plugin or theme for updates.
		 *
		 * @param string $type 'plugin' or 'theme'.
		 * @param string $id   Plugin basename (lmsa-notices/lmsa-notices.php) or theme folder (lmsa).
		 * @param string $uri  The item's Update URI header, https://github.com/OWNER/REPO.
		 */
		public static function register( $type, $id, $uri ) {
			if ( ! preg_match( '#^https://github\.com/([\w.-]+/[\w.-]+?)/?$#', $uri, $m ) ) {
				return;
			}
			$folder               = 'plugin' === $type ? dirname( $id ) : $id;
			self::$items[ $id ]   = array(
				'type'  => $type,
				'repo'  => $m[1],
				'asset' => $folder . ( 'plugin' === $type ? '-plugin' : '-theme' ) . '.zip',
			);

			if ( self::$hooked ) {
				return;
			}
			self::$hooked = true;
			add_filter( 'update_plugins_github.com', array( __CLASS__, 'plugin_update' ), 10, 3 );
			add_filter( 'update_themes_github.com', array( __CLASS__, 'theme_update' ), 10, 3 );
			add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 10, 3 );
			add_filter( 'upgrader_pre_download', array( __CLASS__, 'download' ), 10, 2 );
			add_action( 'wp_ajax_lmsa_update_details', array( __CLASS__, 'theme_details' ) );
			// Before core's own plugin/theme checks on the same hook (priority 10).
			add_action( 'load-update-core.php', array( __CLASS__, 'force_check' ), 1 );
		}

		/**
		 * Make "Check again" in Dashboard › Updates check plugins and themes too.
		 *
		 * Core's force-check only covers WordPress itself; plugins and themes are skipped when
		 * they were checked less than a minute ago, e.g. by loading the Updates screen just before.
		 * Clearing the last results makes core check them now, and latest() skips its cache.
		 */
		public static function force_check() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by core's "Check again" link.
			if ( isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) {
				delete_site_transient( 'update_plugins' );
				delete_site_transient( 'update_themes' );
			}
		}

		/**
		 * Answer WordPress's plugin update check.
		 *
		 * @param array|false $update      Update data from another filter, or false.
		 * @param array       $plugin_data Plugin headers.
		 * @param string      $plugin_file Plugin basename.
		 * @return array|false
		 */
		public static function plugin_update( $update, $plugin_data, $plugin_file ) {
			if ( $update || ! isset( self::$items[ $plugin_file ] ) ) {
				return $update;
			}
			$release = self::release( $plugin_file );
			if ( ! $release ) {
				return false;
			}
			return array(
				'id'           => $plugin_data['UpdateURI'],
				'slug'         => dirname( $plugin_file ),
				'version'      => $release['version'],
				'url'          => $release['url'],
				'package'      => $release['package'],
				'requires'     => $plugin_data['RequiresWP'] ?? '',
				'requires_php' => $plugin_data['RequiresPHP'] ?? '',
				'tested'       => self::tested( WP_PLUGIN_DIR . '/' . $plugin_file ),
			) + self::images( $plugin_file );
		}

		/**
		 * Answer WordPress's theme update check.
		 *
		 * @param array|false $update     Update data from another filter, or false.
		 * @param array       $theme_data Theme headers.
		 * @param string      $stylesheet Theme folder.
		 * @return array|false
		 */
		public static function theme_update( $update, $theme_data, $stylesheet ) {
			if ( $update || ! isset( self::$items[ $stylesheet ] ) ) {
				return $update;
			}
			$release = self::release( $stylesheet );
			if ( ! $release ) {
				return false;
			}
			return array(
				'theme'   => $stylesheet,
				'version' => $release['version'],
				// WordPress opens this in a popup frame, which GitHub's pages refuse; see theme_details().
				'url'     => add_query_arg(
					array(
						'action' => 'lmsa_update_details',
						'theme'  => rawurlencode( $stylesheet ),
					),
					admin_url( 'admin-ajax.php' )
				),
				'package' => $release['package'],
			);
		}

		/**
		 * The "View details" popup for the plugin.
		 *
		 * @param false|object|array $result Result so far.
		 * @param string             $action plugins_api action.
		 * @param object             $args   Request arguments.
		 * @return false|object|array
		 */
		public static function plugin_info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) ) {
				return $result;
			}
			foreach ( self::$items as $id => $item ) {
				if ( 'plugin' !== $item['type'] || dirname( $id ) !== $args->slug ) {
					continue;
				}
				$release = self::release( $id );
				if ( ! $release ) {
					return $result;
				}
				$data   = get_plugin_data( WP_PLUGIN_DIR . '/' . $id, false, false );
				$images = self::images( $id );
				return (object) array(
					'name'          => $data['Name'],
					'slug'          => $args->slug,
					'version'       => $release['version'],
					'author'        => $data['Author'],
					'homepage'      => $release['url'],
					'requires'      => $data['RequiresWP'],
					'requires_php'  => $data['RequiresPHP'],
					'tested'        => self::tested( WP_PLUGIN_DIR . '/' . $id ),
					'last_updated'  => $release['date'],
					'download_link' => $release['package'],
					'icons'         => $images['icons'] ?? array(),
					'banners'       => $images['banners'] ?? array(),
					'sections'      => array(
						'description' => esc_html( $data['Description'] ),
						'changelog'   => self::notes_html( $release['notes'] ),
					),
				);
			}
			return $result;
		}

		/**
		 * The "View version … details" popup for a theme: the release notes, as a small page from
		 * this site (WordPress shows the theme's update URL in a frame, and GitHub refuses frames).
		 */
		public static function theme_details() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page.
			$id = isset( $_GET['theme'] ) ? sanitize_text_field( wp_unslash( $_GET['theme'] ) ) : '';
			if ( ! isset( self::$items[ $id ] ) || 'theme' !== self::$items[ $id ]['type'] || ! current_user_can( 'update_themes' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to view this page.', 'lmsa' ), 403 );
			}
			$release = self::release( $id );
			$name    = wp_get_theme( $id )->get( 'Name' );
			$date    = $release && $release['date'] ? strtotime( $release['date'] ) : false;
			nocache_headers();
			header( 'Content-Type: text/html; charset=utf-8' );
			?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $name ); ?></title>
<style>
body{margin:0;padding:24px 32px;font:14px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;color:#1d2327;background:#fff}
h1{margin:0 0 4px;font-size:23px;font-weight:400;line-height:1.3}
.meta{margin:0 0 20px;color:#646970}
h2,h3,h4{margin:1.5em 0 .5em;font-size:16px}
ul{padding-left:1.5em}li{margin:.35em 0}
code{background:#f0f0f1;padding:1px 4px;border-radius:3px;font-size:13px}
a{color:#2271b1}
.source{margin-top:28px;padding-top:12px;border-top:1px solid #dcdcde}
</style>
</head>
<body>
			<?php if ( $release ) : ?>
<h1><?php echo esc_html( $name . ' ' . $release['version'] ); ?></h1>
				<?php if ( $date ) : ?>
<p class="meta">
					<?php
					/* translators: %s: release date. */
					echo esc_html( sprintf( __( 'Released %s', 'lmsa' ), wp_date( get_option( 'date_format' ), $date ) ) );
					?>
</p>
				<?php endif; ?>
				<?php echo self::notes_html( $release['notes'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
<p class="source"><a href="<?php echo esc_url( $release['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View this release on GitHub', 'lmsa' ); ?></a></p>
			<?php else : ?>
<h1><?php echo esc_html( $name ); ?></h1>
<p><?php esc_html_e( 'The release details could not be loaded from GitHub. Please try again later.', 'lmsa' ); ?></p>
			<?php endif; ?>
</body>
</html>
			<?php
			exit;
		}

		/**
		 * Icon and banner for a plugin, from image files in its assets/ folder (any that exist).
		 * WordPress shows the icon in Dashboard › Updates and the banner in "View details",
		 * the way it does for plugins from wordpress.org.
		 *
		 * @param string $plugin_file Plugin basename.
		 * @return array{icons?: array<string, string>, banners?: array<string, string>}
		 */
		private static function images( $plugin_file ) {
			$files = array(
				'icons'   => array(
					'svg' => 'icon.svg',
					'2x'  => 'icon-256x256.png',
					'1x'  => 'icon-128x128.png',
				),
				'banners' => array(
					'low'  => 'banner-772x250.jpg',
					'high' => 'banner-1544x500.jpg',
				),
			);
			$main   = WP_PLUGIN_DIR . '/' . $plugin_file;
			$images = array();
			foreach ( $files as $kind => $set ) {
				foreach ( $set as $size => $name ) {
					if ( file_exists( dirname( $main ) . '/assets/' . $name ) ) {
						$images[ $kind ][ $size ] = plugins_url( 'assets/' . $name, $main );
					}
				}
			}
			return $images;
		}

		/**
		 * The "Tested up to" header of an installed plugin or theme file.
		 *
		 * Like wordpress.org, a major.minor value ("7.1") counts for every point release of that
		 * version: WordPress compares it with its exact version (7.1.4) and would otherwise report
		 * the update as not tested.
		 *
		 * @param string $file Main plugin file or theme style.css.
		 * @return string
		 */
		private static function tested( $file ) {
			$tested  = trim( (string) get_file_data( $file, array( 'tested' => 'Tested up to' ) )['tested'] );
			$current = (string) get_bloginfo( 'version' );
			if ( preg_match( '/^\d+\.\d+$/', $tested ) && ( $current === $tested || str_starts_with( $current, $tested . '.' ) ) ) {
				return $current;
			}
			return $tested;
		}

		/**
		 * Release notes (GitHub Markdown) as simple HTML for the "View details" changelog:
		 * headings, bullet lists, bold, inline code and links. Anything else stays plain text.
		 *
		 * @param string $markdown Release notes.
		 * @return string
		 */
		private static function notes_html( $markdown ) {
			$link = static function ( $url, $text ) {
				return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . $text . '</a>';
			};
			$inline = static function ( $text ) use ( $link ) {
				$parts = preg_split( '/(\[[^\]]+\]\(https?:\/\/[^\s)]+\)|https?:\/\/[^\s<>()]+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
				$html  = '';
				foreach ( $parts as $i => $part ) {
					if ( 0 === $i % 2 ) {
						$part = esc_html( $part );
						$part = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $part );
						$html .= preg_replace( '/`([^`]+)`/', '<code>$1</code>', $part );
					} elseif ( preg_match( '/^\[([^\]]+)\]\((.+)\)$/', $part, $m ) ) {
						$html .= $link( $m[2], esc_html( $m[1] ) );
					} else {
						$html .= $link( $part, esc_html( $part ) );
					}
				}
				return $html;
			};

			$html    = '';
			$in_list = false;
			foreach ( preg_split( '/\R/', trim( (string) $markdown ) ) as $line ) {
				$line    = rtrim( $line );
				$is_item = (bool) preg_match( '/^\s*[*-]\s+(.*)$/', $line, $item );
				if ( $in_list && ! $is_item ) {
					$html   .= '</ul>';
					$in_list = false;
				}
				if ( $is_item ) {
					$html   .= ( $in_list ? '' : '<ul>' ) . '<li>' . $inline( $item[1] ) . '</li>';
					$in_list = true;
				} elseif ( preg_match( '/^#{1,6}\s+(.*)$/', $line, $h ) ) {
					$html .= '<h4>' . $inline( $h[1] ) . '</h4>';
				} elseif ( '' !== $line ) {
					$html .= '<p>' . $inline( $line ) . '</p>';
				}
			}
			$html .= $in_list ? '</ul>' : '';
			return '' !== $html ? $html : '<p>' . esc_html__( 'No release notes.', 'lmsa' ) . '</p>';
		}

		/**
		 * The latest release for an item, if it has the item's zip attached.
		 *
		 * @param string $id Item ID.
		 * @return array{version: string, url: string, package: string, date: string, notes: string}|null
		 */
		private static function release( $id ) {
			$item = self::$items[ $id ];
			$data = self::latest( $item['repo'] );
			if ( ! $data ) {
				return null;
			}
			foreach ( $data['assets'] as $asset ) {
				if ( $asset['name'] === $item['asset'] ) {
					return array(
						'version' => $data['version'],
						'url'     => $data['url'],
						// A private repository's files are only reachable through the API, with the token.
						'package' => self::token() ? $asset['api_url'] : $asset['download_url'],
						'date'    => $data['date'],
						'notes'   => $data['notes'],
					);
				}
			}
			return null;
		}

		/**
		 * The repository's latest release, cached for six hours (one hour after a failure).
		 * "Check again" in Dashboard › Updates skips the cache.
		 *
		 * @param string $repo OWNER/REPO.
		 * @return array|null
		 */
		private static function latest( $repo ) {
			static $memo = array();
			if ( array_key_exists( $repo, $memo ) ) {
				return $memo[ $repo ];
			}
			$key = 'lmsa_gh_release_' . md5( $repo );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by core's "Check again" link.
			$force  = is_admin() && isset( $_GET['force-check'] );
			$cached = $force ? false : get_site_transient( $key );
			if ( is_array( $cached ) ) {
				$memo[ $repo ] = $cached['release'];
				return $memo[ $repo ];
			}

			$release  = null;
			$response = wp_remote_get(
				"https://api.github.com/repos/{$repo}/releases/latest",
				array(
					'timeout' => 10,
					'headers' => self::headers( 'application/vnd.github+json' ),
				)
			);
			if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
				$json = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $json ) && ! empty( $json['tag_name'] ) && empty( $json['draft'] ) && empty( $json['prerelease'] ) ) {
					$release = array(
						'version' => ltrim( (string) $json['tag_name'], 'vV' ),
						'url'     => (string) ( $json['html_url'] ?? "https://github.com/{$repo}/releases" ),
						'date'    => (string) ( $json['published_at'] ?? '' ),
						'notes'   => (string) ( $json['body'] ?? '' ),
						'assets'  => array(),
					);
					foreach ( (array) ( $json['assets'] ?? array() ) as $asset ) {
						if ( isset( $asset['name'], $asset['url'], $asset['browser_download_url'] ) ) {
							$release['assets'][] = array(
								'name'         => (string) $asset['name'],
								'api_url'      => (string) $asset['url'],
								'download_url' => (string) $asset['browser_download_url'],
							);
						}
					}
				}
			}

			set_site_transient( $key, array( 'release' => $release ), $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
			$memo[ $repo ] = $release;
			return $release;
		}

		/**
		 * Download a private release asset: the API answers with a redirect to a signed URL,
		 * which must be fetched without the token.
		 *
		 * @param bool|string|WP_Error $reply   Result so far.
		 * @param string               $package Package URL.
		 * @return bool|string|WP_Error
		 */
		public static function download( $reply, $package ) {
			if ( false !== $reply || ! self::token() || ! preg_match( '#^https://api\.github\.com/repos/([\w.-]+/[\w.-]+)/releases/assets/\d+$#', $package, $m ) ) {
				return $reply;
			}
			if ( ! in_array( $m[1], wp_list_pluck( self::$items, 'repo' ), true ) ) {
				return $reply;
			}
			$response = wp_remote_get(
				$package,
				array(
					'timeout'     => 15,
					'redirection' => 0,
					'headers'     => self::headers( 'application/octet-stream' ),
				)
			);
			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( ! $location ) {
				return new WP_Error( 'lmsa_github_download', __( 'Could not download the update from GitHub. Check the LMSA_GITHUB_TOKEN in wp-config.php.', 'lmsa' ) );
			}
			return download_url( is_array( $location ) ? end( $location ) : $location );
		}

		/**
		 * Request headers for the GitHub API.
		 *
		 * @param string $accept Accept header.
		 * @return array<string, string>
		 */
		private static function headers( $accept ) {
			$headers = array(
				'Accept'               => $accept,
				'X-GitHub-Api-Version' => '2022-11-28',
			);
			if ( self::token() ) {
				$headers['Authorization'] = 'Bearer ' . self::token();
			}
			return $headers;
		}

		/**
		 * The GitHub token from wp-config.php, if any.
		 *
		 * @return string
		 */
		private static function token() {
			return defined( 'LMSA_GITHUB_TOKEN' ) && is_string( LMSA_GITHUB_TOKEN ) ? LMSA_GITHUB_TOKEN : '';
		}
	}

endif;
