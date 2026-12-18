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

	/**
	 * Limit the hostname-wide WordPress update hook to our actual plugin file.
	 *
	 * @param string $file Main plugin file.
	 */
	public static function init( $file ) {
		$basename = plugin_basename( $file );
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
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return $update;
		}
		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $release ) || false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null ) || ! isset( $release['tag_name'] ) || ! is_string( $release['tag_name'] ) || ! preg_match( '/^v([0-9]+\.[0-9]+\.[0-9]+)$/D', $release['tag_name'], $matches ) ) {
			return $update;
		}
		$version = $matches[1];
		if ( version_compare( $version, $data['Version'], '<' ) || ! is_array( $release['assets'] ?? null ) ) {
			return $update;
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
		return $update;
	}
}
