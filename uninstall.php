<?php
/**
 * Remove only configuration, credentials and temporary recovery snapshots owned by this plugin.
 *
 * WordPress posts, media, product data, and third-party SEO fields are retained.
 *
 * @package JHMCPIntegration
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete this plugin's data from the current site.
 *
 * @return void
 */
function jh_mcp_abilities_uninstall_site() {
	global $wpdb;

	foreach ( array(
		'jh_mcp_abilities_enabled_writes',
		'jh_mcp_abilities_disabled_reads',
		'jh_mcp_abilities_activity',
		'jh_mcp_standalone_enabled',
		'jh_mcp_oauth_enabled',
		'jh_mcp_oauth_registered_clients',
		'jh_mcp_oauth_rewrite_version',
		'jh_mcp_oauth_debug_enabled',
		'jh_mcp_oauth_debug_events',
	) as $option ) {
		delete_option( $option );
	}

	wp_clear_scheduled_hook( 'jh_mcp_prune_activity' );
	wp_unschedule_hook( 'jh_mcp_oauth_remove_lock' );

	// Authorization codes, access/refresh tokens, rate limits, PageSpeed
	// cache and single-use locks. Sites with a persistent object cache keep
	// transients outside the database; those expire on their own.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time prefix cleanup on uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_jh_mcp_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_jh_mcp_' ) . '%',
			$wpdb->esc_like( 'jh_mcp_used_' ) . '%',
			$wpdb->esc_like( 'jh_mcp_oauth_credential_jh_mcp_' ) . '%'
		)
	);

	// Per-site OAuth grants stored as user options.
	delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . 'jh_mcp_oauth_grants', '', true );

	delete_post_meta_by_key( '_jh_mcp_abilities_elementor_undo' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $jh_mcp_site_id ) {
		switch_to_blog( $jh_mcp_site_id );
		jh_mcp_abilities_uninstall_site();
		restore_current_blog();
	}
} else {
	jh_mcp_abilities_uninstall_site();
}
