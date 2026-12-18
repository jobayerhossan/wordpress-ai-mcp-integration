<?php
/**
 * Disposable WordPress publication status integration checks.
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
$slugs = array( 'publish-content', 'unpublish-content', 'schedule-content' );
foreach ( $slugs as $slug ) {
	$ability = wp_get_ability( 'wordpress-ai-mcp-integration/' . $slug );
	$assert( $ability && true !== $ability->check_permissions( array() ), 'Publication permission must default to disabled: ' . $slug );
}
update_option( JH_MCP_Integration_Admin::OPTION, $slugs );
$call = static function ( $slug, $args ) {
	return wp_get_ability( 'wordpress-ai-mcp-integration/' . $slug )->execute( $args );
};
foreach ( array( 'post', 'page' ) as $type ) {
	$id = wp_insert_post(
		array(
			'post_type' => $type,
			'post_status' => 'draft',
			'post_title' => 'Temporary publication smoke',
			'post_content' => '<p>Preserve this content.</p>',
			'post_excerpt' => 'Preserve this excerpt.',
		),
		true
	);
	$assert( ! is_wp_error( $id ) && $id, 'Test draft creation failed.' );
	$before = $call( 'get-content', array( 'post_id' => $id ) );
	$args = array( 'post_id' => $id, 'expected_revision' => $before['data']['revision'] );
	$published = $call( 'publish-content', $args );
	$assert( ! is_wp_error( $published ) && 'publish' === get_post_status( $id ), 'Publish failed for ' . $type );
	$assert( is_wp_error( $call( 'unpublish-content', $args ) ), 'Stale publication revision must be denied.' );
	$args['expected_revision'] = $published['data']['revision'];
	$draft = $call( 'unpublish-content', $args );
	$assert( ! is_wp_error( $draft ) && 'draft' === get_post_status( $id ), 'Unpublish failed for ' . $type );
	$args['expected_revision'] = $draft['data']['revision'];
	$args['publish_at'] = '2000-01-01T00:00:00Z';
	$assert( is_wp_error( $call( 'schedule-content', $args ) ), 'Past schedule must be denied.' );
	$args['publish_at'] = '2030-02-30T10:00:00Z';
	$assert( is_wp_error( $call( 'schedule-content', $args ) ), 'Invalid calendar date must be denied.' );
	$time = time() + DAY_IN_SECONDS;
	$args['publish_at'] = gmdate( 'Y-m-d\TH:i:s\Z', $time );
	$future = $call( 'schedule-content', $args );
	$assert( ! is_wp_error( $future ) && 'future' === get_post_status( $id ), 'Scheduling failed for ' . $type );
	$assert( gmdate( 'Y-m-d H:i:s', $time ) === get_post( $id )->post_date_gmt, 'Scheduled UTC date mismatch.' );
	$assert( $time === wp_next_scheduled( 'publish_future_post', array( $id ) ), 'Native cron publication was not scheduled.' );
	$cancel = $call( 'unpublish-content', array( 'post_id' => $id, 'expected_revision' => $future['data']['revision'] ) );
	$assert( ! is_wp_error( $cancel ) && 'draft' === get_post_status( $id ), 'Cancel schedule failed.' );
	$assert( false === wp_next_scheduled( 'publish_future_post', array( $id ) ), 'Scheduled publication was not cancelled.' );
	$final = $call( 'get-content', array( 'post_id' => $id ) );
	foreach ( array( 'title', 'content', 'excerpt', 'post_type' ) as $key ) {
		$assert( $before['data'][ $key ] === $final['data'][ $key ], 'Unexpected content change: ' . $key );
	}
	wp_delete_post( $id, true );
}
wp_set_current_user( 0 );
foreach ( $slugs as $slug ) {
	$assert( true !== wp_get_ability( 'wordpress-ai-mcp-integration/' . $slug )->check_permissions( array() ), 'Anonymous publication must be denied.' );
}
update_option( JH_MCP_Integration_Admin::OPTION, $old_options );
wp_set_current_user( $old_user );
WP_CLI::success( 'Post/page publish, unpublish, scheduling, date validation, revision checks, cron cancellation and permissions passed.' );
