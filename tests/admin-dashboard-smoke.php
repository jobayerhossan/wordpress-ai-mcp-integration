<?php
/**
 * Basic admin dashboard integration checks on disposable WordPress.
 *
 * @package JHMCPIntegration
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$assert = static function ( $ok, $message ) {
	if ( ! $ok ) {
		WP_CLI::error( $message );
	}
};

$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => array( 'ID' ) ) );
$assert( ! empty( $admin ), 'An administrator account is required.' );
$previous_user = get_current_user_id();
$previous_writes = get_option( JH_MCP_Integration_Admin::OPTION, array() );
$previous_server = get_option( JH_MCP_Integration_Server::OPTION, '0' );
$previous_oauth = get_option( JH_MCP_Integration_OAuth::OPTION, '0' );
$previous_debug = get_option( 'jh_mcp_oauth_debug_enabled', '0' );

wp_set_current_user( $admin[0]->ID );
update_option( JH_MCP_Integration_Admin::OPTION, array( 'create-draft' ) );

ob_start();
JH_MCP_Integration_Admin::render();
$markup = ob_get_clean();

foreach ( array(
	'id="jh-mcp-admin"',
	'id="jh-panel-overview"',
	'id="jh-panel-connections"',
	'id="jh-panel-abilities"',
	'id="jh-panel-diagnostics"',
	'id="jh-panel-activity"',
	'name="jh_mcp_abilities_disabled_reads[]"',
	'Export CSV',
	'Clear history',
	'id="jh-mcp-server-url"',
	'id="jh-claude-oauth-url"',
	'ChatGPT',
	'Claude',
	'name="jh_mcp_abilities_enabled_writes[]"',
	'name="jh_mcp_standalone_enabled"',
	'name="jh_mcp_oauth_enabled"',
	'name="jh_mcp_oauth_debug_enabled"',
	'checked=',
) as $expected ) {
	$assert( false !== strpos( $markup, $expected ), 'Admin dashboard markup missing: ' . $expected );
}

$assert( 1 === substr_count( $markup, 'id="jh-mcp-admin"' ), 'Dashboard rendered twice.' );
$assert( false === strpos( $markup, 'id="jh-tab-claude"' ), 'Unnecessary standalone Claude tab remains.' );
$assert( false === strpos( $markup, 'Download Claude Extension' ), 'Legacy extension download should not appear in the dashboard.' );
$assert( false === strpos( $markup, 'Settings saved successfully.' ), 'Duplicate success notice should not be rendered.' );
$assert( 1 === substr_count( $markup, 'id="jh-panel-connections"' ), 'Connections panel should appear once.' );
$assert( false === strpos( $markup, '/wp-json/mcp/mcp-oauth-server' ), 'Claude must not display a provider URL that WordPress AI MCP Integration does not register.' );
$assert( false !== strpos( $markup, 'ChatGPT and Claude use the same MCP endpoint.' ), 'Built-in shared MCP URL guidance missing.' );

$assert( false !== strpos( $markup, 'Manage AI connections, permissions, and activity for your WordPress website.' ), 'Client-facing dashboard heading is missing.' );
$assert( false !== strpos( $markup, 'The connection indicator reflects your saved settings.' ), 'Connection status must explain that it is configuration, not live authorization.' );
foreach ( array( 'Developer preview', 'development preview', 'staging', 'Ready to test', 'test a read-only ability', 'Download Claude Extension', 'First Claude prompt:', 'demo website' ) as $forbidden ) {
	$assert( false === stripos( $markup, $forbidden ), 'Development or demonstration copy visible in the settings dashboard: ' . $forbidden );
}


$assert( isset( JH_MCP_Integration_Admin::writable_abilities()['create-draft'] ), 'Original ability registration missing.' );

update_option( JH_MCP_Integration_Admin::OPTION, $previous_writes );
update_option( JH_MCP_Integration_Server::OPTION, $previous_server );
update_option( JH_MCP_Integration_OAuth::OPTION, $previous_oauth );
update_option( 'jh_mcp_oauth_debug_enabled', $previous_debug );
wp_set_current_user( $previous_user );

WP_CLI::success( 'Unified ChatGPT and Claude OAuth connections, no duplicate success banner, and preserved Settings API forms passed.' );
