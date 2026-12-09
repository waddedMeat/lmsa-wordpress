<?php
/**
 * Updates from GitHub Releases, shown in Dashboard › Updates like any other update.
 *
 * The plugin or theme names its repository in an "Update URI: https://github.com/OWNER/REPO" header.
 * WordPress then asks the update_plugins_github.com / update_themes_github.com filters for updates
 * instead of wordpress.org. This class answers from the repository's latest release, which must have
 * a tag like v1.2.0 and an attached zip named FOLDER-theme.zip or FOLDER-plugin.zip
 * (lmsa-theme.zip, lmsa-notices-plugin.zip). The folder inside the zip is the plain folder name.
 *
 * For a private repository, define a read-only token in wp-config.php:
 *     define( 'LMSA_GITHUB_TOKEN', 'github_pat_...' );
 * (a fine-grained token with "Contents: Read-only" access to the repository).
 *
 * This same file ships in the LMSA theme and the LMSA Notices plugin; whichever loads first is used.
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
			);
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
				'url'     => $release['url'],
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
				$data = get_plugin_data( WP_PLUGIN_DIR . '/' . $id, false, false );
				return (object) array(
					'name'          => $data['Name'],
					'slug'          => $args->slug,
					'version'       => $release['version'],
					'author'        => $data['Author'],
					'homepage'      => $release['url'],
					'requires'      => $data['RequiresWP'],
					'requires_php'  => $data['RequiresPHP'],
					'last_updated'  => $release['date'],
					'download_link' => $release['package'],
					'sections'      => array(
						'description' => esc_html( $data['Description'] ),
						'changelog'   => '<pre style="white-space:pre-wrap">' . esc_html( $release['notes'] ) . '</pre>',
					),
				);
			}
			return $result;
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
