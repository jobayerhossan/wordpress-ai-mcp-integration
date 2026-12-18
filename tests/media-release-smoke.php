<?php
/**
 * Verify featured images, category append, and GitHub update discovery on disposable WordPress.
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
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
$assert( ! empty( $admins ), 'Administrator required.' );
$old_user = get_current_user_id();
$old_options = get_option( JH_MCP_Integration_Admin::OPTION, array() );
wp_set_current_user( $admins[0]->ID );
$ability = wp_get_ability( 'wordpress-ai-mcp-integration/set-featured-image' );
$assert( $ability && true !== $ability->check_permissions( array() ), 'Featured-image write must default to disabled.' );
update_option( JH_MCP_Integration_Admin::OPTION, array( 'set-featured-image', 'create-taxonomy-term', 'assign-post-terms' ) );
$post_id = wp_insert_post( array( 'post_title' => 'Temporary media smoke', 'post_status' => 'draft' ), true );
$assert( ! is_wp_error( $post_id ) && $post_id, 'Draft creation failed.' );
$upload = wp_upload_bits( 'jh-mcp-smoke.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jZ1sAAAAASUVORK5CYII=' ) );
$assert( empty( $upload['error'] ), 'Test image upload failed.' );
$image = wp_insert_attachment( array( 'post_title' => 'Smoke image', 'post_mime_type' => 'image/png', 'guid' => $upload['url'] ), $upload['file'], $post_id, true );
$assert( ! is_wp_error( $image ) && $image, 'Test attachment failed.' );
$input = array( 'post_id' => $post_id, 'attachment_id' => $image, 'expected_featured_image_id' => 0 );
$result = $ability->execute( $input );
$assert( ! is_wp_error( $result ) && $image === (int) get_post_thumbnail_id( $post_id ), 'Featured image assignment failed.' );
$assert( is_wp_error( $ability->execute( $input ) ), 'Stale featured-image input must be denied.' );
$input['expected_featured_image_id'] = $image;
$input['attachment_id'] = $post_id;
$assert( is_wp_error( $ability->execute( $input ) ), 'Non-image attachment must be denied.' );
$read = wp_get_ability( 'wordpress-ai-mcp-integration/get-content' )->execute( array( 'post_id' => $post_id ) );
$assert( $image === $read['data']['featured_image_id'] && 'draft' === $read['data']['status'], 'Featured image read or draft status incorrect.' );
$term = wp_get_ability( 'wordpress-ai-mcp-integration/create-taxonomy-term' )->execute( array( 'taxonomy' => 'category', 'name' => 'MCP category smoke ' . wp_generate_uuid4() ) );
$assert( ! is_wp_error( $term ), 'Category creation failed.' );
$term_id = $term['data']['term']['term_id'];
$state = JH_MCP_Integration_Taxonomies::get_post_terms( array( 'post_id' => $post_id, 'taxonomy' => 'category' ) );
$old_ids = $state['data']['term_ids'];
$assigned = wp_get_ability( 'wordpress-ai-mcp-integration/assign-post-terms' )->execute( array( 'post_id' => $post_id, 'taxonomy' => 'category', 'term_ids' => array( $term_id ), 'expected_revision' => $state['data']['revision'], 'mode' => 'append' ) );
$assert( ! is_wp_error( $assigned ) && in_array( $term_id, $assigned['data']['term_ids'], true ) && ! array_diff( $old_ids, $assigned['data']['term_ids'] ), 'Category append failed.' );
wp_delete_attachment( $image, true );
wp_delete_post( $post_id, true );
wp_delete_term( $term_id, 'category' );
update_option( JH_MCP_Integration_Admin::OPTION, $old_options );
wp_set_current_user( $old_user );

$repo = JH_MCP_Integration_Updates::REPOSITORY;
$asset = 'wordpress-ai-mcp-integration-9.0.0.zip';
$release = array(
	'tag_name' => 'v9.0.0',
	'draft' => false,
	'prerelease' => false,
	'assets' => array( array( 'name' => $asset, 'state' => 'uploaded', 'size' => 100, 'browser_download_url' => $repo . '/releases/download/v9.0.0/' . $asset ) ),
);
$mock = static function ( $pre, $args, $url ) use ( &$release ) {
	if ( JH_MCP_Integration_Updates::API !== $url ) {
		return $pre;
	}
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $release ) );
};
add_filter( 'pre_http_request', $mock, 10, 3 );
$installed = array( 'Version' => JH_MCP_INTEGRATION_VERSION );
$update = JH_MCP_Integration_Updates::check( false, $installed );
$assert( '9.0.0' === $update['version'] && $release['assets'][0]['browser_download_url'] === $update['package'], 'Stable release detection failed.' );
$cached = get_site_transient( 'update_plugins' );
$unrelated = (object) array( 'new_version' => '99.0.0' );
set_site_transient( 'update_plugins', (object) array( 'last_checked' => 123, 'response' => array( 'unrelated/unrelated.php' => $unrelated ), 'checked' => array( 'unrelated/unrelated.php' => '1.0.0' ), 'no_update' => array() ) );
JH_MCP_Integration_Updates::cache_release( $update );
$manual = get_site_transient( 'update_plugins' );
$own = JH_MCP_Integration_Updates::BASENAME;
$assert( '9.0.0' === $manual->response[ $own ]->new_version && $own === $manual->response[ $own ]->plugin, 'Manual update did not populate native update entry.' );
$assert( '99.0.0' === $manual->response['unrelated/unrelated.php']->new_version && 123 === $manual->last_checked, 'Manual update changed unrelated update data.' );
$current = $update;
$current['version'] = JH_MCP_INTEGRATION_VERSION;
JH_MCP_Integration_Updates::cache_release( $current );
$manual = get_site_transient( 'update_plugins' );
$assert( ! isset( $manual->response[ $own ] ) && JH_MCP_INTEGRATION_VERSION === $manual->no_update[ $own ]->new_version, 'Current version must be recorded without an available update.' );
if ( false === $cached ) {
	delete_site_transient( 'update_plugins' );
} else {
	set_site_transient( 'update_plugins', $cached );
}
wp_set_current_user( $admins[0]->ID );
$links = JH_MCP_Integration_Updates::action_link( array() );
$assert( isset( $links['jh_mcp_update'] ) && false !== strpos( $links['jh_mcp_update'], '_wpnonce=' ), 'Admin manual check link must have nonce.' );
wp_set_current_user( 0 );
$assert( array() === JH_MCP_Integration_Updates::action_link( array() ), 'Anonymous update link must be hidden.' );
wp_set_current_user( $old_user );
$release['prerelease'] = true;
$assert( false === JH_MCP_Integration_Updates::check( false, $installed ), 'Prerelease must not be offered.' );
$release['prerelease'] = false;
$release['assets'][0]['browser_download_url'] = 'https://example.com/untrusted.zip';
$assert( false === JH_MCP_Integration_Updates::check( false, $installed ), 'Untrusted asset URL must be denied.' );
$assert( is_wp_error( JH_MCP_Integration_Updates::fetch_latest() ), 'Manual check should report invalid package as an error, not up to date.' );
remove_filter( 'pre_http_request', $mock, 10 );
WP_CLI::success( 'Featured image, category append and GitHub update checks passed.' );
