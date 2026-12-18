<?php
/**
 * Run in a NEW WordPress process after disabling list-taxonomies in the DB.
 *
 * @package JHMCPIntegration
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$disabled = get_option( JH_MCP_Integration_Admin::READ_DISABLED_OPTION, array() );
if ( ! is_array( $disabled ) || ! in_array( 'list-taxonomies', $disabled, true ) ) {
	WP_CLI::error( 'The read ability must be disabled in a previous WordPress process.' );
}
if ( wp_get_ability( 'wordpress-ai-mcp-integration/list-taxonomies' ) ) {
	WP_CLI::error( 'Hidden read ability was still registered and discoverable.' );
}
if ( ! isset( JH_MCP_Integration::read_catalog()['list-taxonomies'] ) ) {
	WP_CLI::error( 'Hidden ability is not present in the re-enable catalog.' );
}
if ( JH_MCP_Integration::can_read( 'list-taxonomies' ) ) {
	WP_CLI::error( 'Denied read ability still passes direct permission check.' );
}
if ( ! wp_get_ability( 'wordpress-ai-mcp-integration/site-info' ) ) {
	WP_CLI::error( 'Unrelated read ability should remain available.' );
}
WP_CLI::success( 'Read exposure denylist hides exactly the selected ability on a fresh WordPress request.' );
