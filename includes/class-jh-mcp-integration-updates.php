<?php
/**
 * Discover stable installation packages through WordPress's native update API.
 *
 * @package JHMCPIntegration
 */

defined( 'ABSPATH' ) || exit;

final class JH_MCP_Integration_Updates {
	const REPOSITORY = 'https://github.com/jobayerhossan/wordpress-ai-mcp-integration';
	const API = 'https://api.github.com/repos/jobayerhossan/wordpress-ai-mcp-integration/releases/latest';
	const ACTION = 'jh_mcp_check_plugin_update';
	const BASENAME = 'wordpress-ai-mcp-integration/wordpress-ai-mcp-integration.php';
	private static $basename = self::BASENAME;

	/**
	 * Limit the hostname-wide WordPress update hook to our actual plugin file.
	 *
	 * @param string $file Main plugin file.
	 */
	public static function init( $file ) {
		$basename = plugin_basename( $file );
		self::$basename = $basename;
		add_filter( 'plugin_action_links_' . $basename, array( __CLASS__, 'action_link' ) );
		add_filter( 'network_admin_plugin_action_links_' . $basename, array( __CLASS__, 'action_link' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'manual_check' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'notice' ) );
		add_filter(
			'update_plugins_github.com',
			static function ( $update, $data, $plugin_file ) use ( $basename ) {
				if ( $basename !== $plugin_file || self::REPOSITORY !== ( $data['UpdateURI'] ?? '' ) ) {
					return $update;
				}
				return self::check( $update, $data );
			},
			10,
			3
		);
	}

	/**
	 * Ask GitHub for a stable release. WordPress caches update results itself.
	 *
	 * @param array|false $update Current update result.
	 * @param array       $data Installed plugin headers.
	 * @return array|false
	 */
	public static function check( $update, $data ) {
		if ( empty( $data['Version'] ) ) {
			return $update;
		}
		$latest = self::fetch_latest();
		if ( is_wp_error( $latest ) || version_compare( $latest['version'], $data['Version'], '<' ) ) {
			return $update;
		}
		return $latest;
	}

	/**
	 * Obtain a validated stable release or an explicit failure.
	 *
	 * @return array|WP_Error
	 */
	public static function fetch_latest() {
		$response = wp_safe_remote_get(
			self::API,
			array(
				'timeout'             => 8,
				'redirection'         => 0,
				'limit_response_size' => 262144,
				'headers'             => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WordPress-AI-MCP-Integration/' . JH_MCP_INTEGRATION_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'jh_mcp_update_network', __( 'Could not reach GitHub. Check your hosting connection and try again.', 'wordpress-ai-mcp-integration' ) );
		}
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'jh_mcp_update_http', __( 'GitHub did not return a release (it may be temporarily unavailable or rate limited). Try again later.', 'wordpress-ai-mcp-integration' ) );
		}
		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $release ) || false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null ) || ! isset( $release['tag_name'] ) || ! is_string( $release['tag_name'] ) || ! preg_match( '/^v([0-9]+\.[0-9]+\.[0-9]+)$/D', $release['tag_name'], $matches ) ) {
			return new WP_Error( 'jh_mcp_update_release', __( 'GitHub did not return a valid stable release.', 'wordpress-ai-mcp-integration' ) );
		}
		$version = $matches[1];
		if ( ! is_array( $release['assets'] ?? null ) ) {
			return new WP_Error( 'jh_mcp_update_asset', __( 'The release does not contain a valid installation package.', 'wordpress-ai-mcp-integration' ) );
		}
		$filename = 'wordpress-ai-mcp-integration-' . $version . '.zip';
		$package  = self::REPOSITORY . '/releases/download/v' . $version . '/' . $filename;
		foreach ( $release['assets'] as $asset ) {
			if ( is_array( $asset ) && $filename === ( $asset['name'] ?? '' ) && 'uploaded' === ( $asset['state'] ?? '' ) && $package === ( $asset['browser_download_url'] ?? '' ) && ! empty( $asset['size'] ) ) {
				return array(
					'id'           => self::REPOSITORY,
					'slug'         => 'wordpress-ai-mcp-integration',
					'version'      => $version,
					'url'          => self::REPOSITORY . '/releases/tag/v' . $version,
					'package'      => $package,
					'requires_php' => '7.4',
					'requires'     => '6.9',
				);
			}
		}
		return new WP_Error( 'jh_mcp_update_asset', __( 'The release does not contain a valid installation package.', 'wordpress-ai-mcp-integration' ) );
	}

	/**
	 * URL for an authenticated, nonce-protected check (never installs an update).
	 *
	 * @param string $destination Where to return after checking.
	 * @return string
	 */
	public static function check_url( $destination = 'plugins' ) {
		return wp_nonce_url(
			add_query_arg(
				array( 'action' => self::ACTION, 'jh_mcp_return' => $destination ),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * Add a manual check to the installed plugins list.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public static function action_link( $links ) {
		if ( current_user_can( 'update_plugins' ) ) {
			$destination = is_network_admin() ? 'network' : 'plugins';
			$links['jh_mcp_update'] = '<a href="' . esc_url( self::check_url( $destination ) ) . '">' . esc_html__( 'Check for updates', 'wordpress-ai-mcp-integration' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Refresh only this plugin's native update entry; preserve other entries.
	 *
	 * @param array $latest Validated release.
	 * @return void
	 */
	public static function cache_release( $latest ) {
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) ) {
			$updates = new stdClass();
		}
		foreach ( array( 'response', 'no_update', 'checked' ) as $field ) {
			if ( ! isset( $updates->$field ) || ! is_array( $updates->$field ) ) {
				$updates->$field = array();
			}
		}
		$plugin = self::$basename;
		$entry = (object) array_merge( $latest, array( 'plugin' => $plugin, 'new_version' => $latest['version'] ) );
		unset( $updates->response[ $plugin ], $updates->no_update[ $plugin ] );
		if ( version_compare( $latest['version'], JH_MCP_INTEGRATION_VERSION, '>' ) ) {
			$updates->response[ $plugin ] = $entry;
		} else {
			$updates->no_update[ $plugin ] = $entry;
		}
		$updates->checked[ $plugin ] = JH_MCP_INTEGRATION_VERSION;
		set_site_transient( 'update_plugins', $updates );
	}

	/**
	 * Refresh update information immediately and return to the originating screen.
	 *
	 * @return void
	 */
	public static function manual_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to check plugin updates.', 'wordpress-ai-mcp-integration' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		$destination = isset( $_GET['jh_mcp_return'] ) && is_string( $_GET['jh_mcp_return'] ) ? sanitize_key( wp_unslash( $_GET['jh_mcp_return'] ) ) : 'plugins';
		$latest = self::fetch_latest();
		if ( is_wp_error( $latest ) ) {
			$result = array( 'type' => 'error', 'message' => $latest->get_error_message() );
		} else {
			self::cache_release( $latest );
			$available = version_compare( $latest['version'], JH_MCP_INTEGRATION_VERSION, '>' );
			$result = array(
				'type' => 'success',
				'message' => $available
					? sprintf( __( 'Version %s is available. Use the standard WordPress update action to install it.', 'wordpress-ai-mcp-integration' ), $latest['version'] )
					: sprintf( __( 'You are up to date. Installed version: %s; latest public release: %s.', 'wordpress-ai-mcp-integration' ), JH_MCP_INTEGRATION_VERSION, $latest['version'] ),
			);
		}
		set_transient( 'jh_mcp_update_notice_' . get_current_user_id(), $result, 2 * MINUTE_IN_SECONDS );
		$url = 'settings' === $destination ? admin_url( 'options-general.php?page=wordpress-ai-mcp-integration' ) : ( 'network' === $destination && is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Show the result to the administrator who requested the check.
	 *
	 * @return void
	 */
	public static function notice() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network', 'settings_page_wordpress-ai-mcp-integration' ), true ) ) {
			return;
		}
		$key = 'jh_mcp_update_notice_' . get_current_user_id();
		$result = get_transient( $key );
		if ( ! is_array( $result ) || empty( $result['message'] ) ) {
			return;
		}
		delete_transient( $key );
		$class = 'error' === $result['type'] ? 'notice notice-error' : 'notice notice-success';
		printf( '<div class="%s is-dismissible"><p>%s</p></div>', esc_attr( $class ), esc_html( $result['message'] ) );
	}
}
