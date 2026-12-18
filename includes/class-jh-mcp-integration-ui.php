<?php
/**
 * Accessible settings dashboard for WordPress AI MCP Integration.
 *
 * @package JHMCPIntegration
 */

defined( 'ABSPATH' ) || exit;

/**
 * View-only administration. All settings continue using the original
 * WordPress Settings API registrations, sanitizers, and permission checks.
 */
final class JH_MCP_Integration_UI {

	/**
	 * Render one human-readable connection status without claiming a live probe.
	 *
	 * @param bool $enabled Whether the feature is enabled in configuration.
	 * @return void
	 */
	private static function status( $enabled ) {
		printf(
			'<span class="jh-status %1$s"><span class="jh-status-dot" aria-hidden="true"></span>%2$s</span>',
			$enabled ? 'jh-status-on' : 'jh-status-off',
			esc_html( $enabled ? __( 'Enabled', 'wordpress-ai-mcp-integration' ) : __( 'Disabled', 'wordpress-ai-mcp-integration' ) )
		);
	}


	/**
	 * Return a friendly, translatable label for each available editing action.
	 *
	 * Keep the underlying ability slug visible separately for technical users.
	 *
	 * @param string $slug First-party ability slug.
	 * @return string
	 */
	private static function write_ability_label( $slug ) {
		$labels = array(
			'create-draft'              => __( 'Create a draft', 'wordpress-ai-mcp-integration' ),
			'publish-content'           => __( 'Publish posts or pages', 'wordpress-ai-mcp-integration' ),
			'unpublish-content'         => __( 'Unpublish posts or pages', 'wordpress-ai-mcp-integration' ),
			'schedule-content'          => __( 'Schedule publication', 'wordpress-ai-mcp-integration' ),
			'update-content'            => __( 'Edit a post or page', 'wordpress-ai-mcp-integration' ),
			'restore-revision'          => __( 'Restore an earlier version', 'wordpress-ai-mcp-integration' ),
			'elementor-update-text'     => __( 'Edit Elementor text', 'wordpress-ai-mcp-integration' ),
			'elementor-undo'            => __( 'Undo Elementor changes', 'wordpress-ai-mcp-integration' ),
			'wc-update-stock'           => __( 'Update WooCommerce stock', 'wordpress-ai-mcp-integration' ),
			'create-taxonomy-term'      => __( 'Create categories or tags', 'wordpress-ai-mcp-integration' ),
			'assign-post-terms'         => __( 'Assign categories or tags', 'wordpress-ai-mcp-integration' ),
			'create-menu'               => __( 'Create a navigation menu', 'wordpress-ai-mcp-integration' ),
			'add-menu-item'             => __( 'Add a menu item', 'wordpress-ai-mcp-integration' ),
			'rank-math-update'          => __( 'Update Rank Math SEO', 'wordpress-ai-mcp-integration' ),
			'yoast-seo-update'          => __( 'Update Yoast SEO', 'wordpress-ai-mcp-integration' ),
			'wc-update-prices'          => __( 'Edit WooCommerce prices', 'wordpress-ai-mcp-integration' ),
			'upload-image'              => __( 'Import an image', 'wordpress-ai-mcp-integration' ),
			'set-featured-image'        => __( 'Set featured image', 'wordpress-ai-mcp-integration' ),
			'update-media-alt'          => __( 'Edit image alt text', 'wordpress-ai-mcp-integration' ),
			'create-custom-draft'       => __( 'Create a custom content draft', 'wordpress-ai-mcp-integration' ),
			'update-custom-content'     => __( 'Edit custom content', 'wordpress-ai-mcp-integration' ),
			'elementor-create-document' => __( 'Create an Elementor draft', 'wordpress-ai-mcp-integration' ),
			'elementor-update-settings' => __( 'Edit Elementor settings', 'wordpress-ai-mcp-integration' ),
			'elementor-add-element'     => __( 'Add an Elementor element', 'wordpress-ai-mcp-integration' ),
			'elementor-delete-element'  => __( 'Remove an Elementor element', 'wordpress-ai-mcp-integration' ),
			'elementor-move-element'    => __( 'Move an Elementor element', 'wordpress-ai-mcp-integration' ),
			'elementor-regenerate-css'  => __( 'Refresh Elementor styles', 'wordpress-ai-mcp-integration' ),
		);
		return isset( $labels[ $slug ] ) ? $labels[ $slug ] : ucwords( str_replace( '-', ' ', $slug ) );
	}

	/**
	 * Render a permission group with searchable controls.
	 *
	 * @param string $title Group title.
	 * @param array  $slugs Registered ability keys.
	 * @param array  $abilities All registered writable abilities.
	 * @return void
	 */
	private static function ability_group( $title, $slugs, $abilities ) {
		$available = array_intersect_key( $abilities, array_flip( $slugs ) );
		if ( ! $available ) {
			return;
		}
		?>
		<section class="jh-permission-group" data-jh-group>
			<div class="jh-group-heading">
				<h3><?php echo esc_html( $title ); ?></h3>
				<span><?php echo esc_html( sprintf( /* translators: %d: number of permissions. */ _n( '%d permission', '%d permissions', count( $available ), 'wordpress-ai-mcp-integration' ), count( $available ) ) ); ?></span>
			</div>
			<div class="jh-permission-list">
				<?php foreach ( $available as $slug => $description ) : ?>
					<?php $enabled = JH_MCP_Integration_Admin::is_enabled( $slug ); ?>
					<label class="jh-permission" data-jh-permission data-jh-search-text="<?php echo esc_attr( strtolower( self::write_ability_label( $slug ) . ' ' . $slug . ' ' . $description ) ); ?>">
						<span class="jh-permission-copy">
							<strong><?php echo esc_html( self::write_ability_label( $slug ) ); ?></strong>
							<span class="jh-permission-description"><?php echo esc_html( $description ); ?></span>
							<code><?php echo esc_html( 'wordpress-ai-mcp-integration/' . $slug ); ?></code>
						</span>
						<span class="jh-switch">
							<input type="checkbox" name="<?php echo esc_attr( JH_MCP_Integration_Admin::OPTION ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $enabled ); ?> />
							<span class="jh-switch-track" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: ability name. */ __( 'Allow %s', 'wordpress-ai-mcp-integration' ), $slug ) ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Render the WordPress Settings API backed connection form.
	 *
	 * @return void
	 */
	private static function connections() {
		$server_on    = JH_MCP_Integration_Server::enabled();
		$oauth_on     = '1' === (string) get_option( JH_MCP_Integration_OAuth::OPTION, '0' );
		$debug_on     = '1' === (string) get_option( 'jh_mcp_oauth_debug_enabled', '0' );
		$endpoint     = JH_MCP_Integration_Server::endpoint();
		$claude_oauth = $endpoint;
		?>
		<div class="jh-section-header">
			<div>
				<p class="jh-eyebrow"><?php esc_html_e( 'Connection settings', 'wordpress-ai-mcp-integration' ); ?></p>
				<h2><?php esc_html_e( 'Connections', 'wordpress-ai-mcp-integration' ); ?></h2>
				<p><?php esc_html_e( 'Connect your WordPress website with supported AI assistants and manage how they access your content.', 'wordpress-ai-mcp-integration' ); ?></p>
			</div>
			<?php self::status( $server_on && $oauth_on && is_ssl() ); ?>
		</div>
		<?php if ( ! is_ssl() ) : ?>
			<div class="jh-alert jh-alert-danger"><?php esc_html_e( 'A secure HTTPS connection is required. Enable HTTPS on your website to use WordPress sign-in.', 'wordpress-ai-mcp-integration' ); ?></div>
		<?php endif; ?>
		<?php self::compatibility_notices(); ?>
		<div class="jh-card">
			<div class="jh-card-title"><h3><?php esc_html_e( 'Connection preferences', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Choose how AI assistants can connect to your WordPress website.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<form method="post" action="options.php">
				<?php settings_fields( 'jh_mcp_connections' ); ?>
				<input type="hidden" name="<?php echo esc_attr( JH_MCP_Integration_Server::OPTION ); ?>" value="0" />
				<input type="hidden" name="<?php echo esc_attr( JH_MCP_Integration_OAuth::OPTION ); ?>" value="0" />
				<input type="hidden" name="jh_mcp_oauth_debug_enabled" value="0" />
				<label class="jh-setting-row">
					<span><strong><?php esc_html_e( 'Enable MCP connection', 'wordpress-ai-mcp-integration' ); ?></strong><small><?php esc_html_e( 'Allow supported AI assistants to communicate securely with your website.', 'wordpress-ai-mcp-integration' ); ?></small></span>
					<span class="jh-switch"><input type="checkbox" name="<?php echo esc_attr( JH_MCP_Integration_Server::OPTION ); ?>" value="1" <?php checked( $server_on ); ?> /><span class="jh-switch-track" aria-hidden="true"></span></span>
				</label>
				<label class="jh-setting-row">
					<span><strong><?php esc_html_e( 'Secure WordPress sign-in', 'wordpress-ai-mcp-integration' ); ?></strong><small><?php esc_html_e( 'Allow users to sign in with WordPress and approve access when connecting an AI assistant. Turning this or the MCP connection off disconnects every connected assistant.', 'wordpress-ai-mcp-integration' ); ?></small></span>
					<span class="jh-switch"><input type="checkbox" name="<?php echo esc_attr( JH_MCP_Integration_OAuth::OPTION ); ?>" value="1" <?php checked( $oauth_on ); ?> <?php disabled( ! is_ssl() ); ?> /><span class="jh-switch-track" aria-hidden="true"></span></span>
				</label>
				<label class="jh-setting-row">
					<span><strong><?php esc_html_e( 'Connection troubleshooting', 'wordpress-ai-mcp-integration' ); ?></strong><small><?php esc_html_e( 'Record limited connection events to help diagnose issues. Records expire after 24 hours and are deleted when this option is turned off.', 'wordpress-ai-mcp-integration' ); ?></small></span>
					<span class="jh-switch"><input type="checkbox" name="jh_mcp_oauth_debug_enabled" value="1" <?php checked( $debug_on ); ?> /><span class="jh-switch-track" aria-hidden="true"></span></span>
				</label>
				<div class="jh-form-actions">
					<?php submit_button( __( 'Save connection settings', 'wordpress-ai-mcp-integration' ), 'primary', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<div class="jh-client-grid">
			<div class="jh-card jh-client-card">
				<div class="jh-client-heading">
					<span class="jh-client-logo" aria-hidden="true">GPT</span>
					<div><p class="jh-eyebrow"><?php esc_html_e( 'WordPress connection', 'wordpress-ai-mcp-integration' ); ?></p><h3><?php esc_html_e( 'ChatGPT', 'wordpress-ai-mcp-integration' ); ?></h3></div>
				</div>
				<p class="jh-client-description"><?php esc_html_e( 'Connect ChatGPT to your website using your WordPress account and secure authorization.', 'wordpress-ai-mcp-integration' ); ?></p>
				<label class="jh-client-field-label" for="jh-mcp-server-url"><?php esc_html_e( 'MCP server URL', 'wordpress-ai-mcp-integration' ); ?></label>
				<div class="jh-copy-field">
					<input id="jh-mcp-server-url" type="text" value="<?php echo esc_attr( $endpoint ); ?>" readonly aria-label="<?php esc_attr_e( 'ChatGPT MCP server URL', 'wordpress-ai-mcp-integration' ); ?>" />
					<button class="button jh-copy-button" type="button" data-jh-copy="jh-mcp-server-url"><?php esc_html_e( 'Copy URL', 'wordpress-ai-mcp-integration' ); ?></button>
				</div>
				<ol class="jh-steps">
					<li><?php esc_html_e( 'Turn on MCP connection and secure WordPress sign-in above.', 'wordpress-ai-mcp-integration' ); ?></li>
					<li><?php esc_html_e( 'In ChatGPT, add a custom MCP connection and enter the URL shown here.', 'wordpress-ai-mcp-integration' ); ?></li>
					<li><?php esc_html_e( 'Sign in to WordPress and approve the requested access to complete the connection.', 'wordpress-ai-mcp-integration' ); ?></li>
				</ol>
			</div>
			<div class="jh-card jh-client-card">
				<div class="jh-client-heading">
					<span class="jh-client-logo jh-client-logo-claude" aria-hidden="true">C</span>
					<div><p class="jh-eyebrow"><?php esc_html_e( 'WordPress connection', 'wordpress-ai-mcp-integration' ); ?></p><h3><?php esc_html_e( 'Claude', 'wordpress-ai-mcp-integration' ); ?></h3></div>
				</div>
				<p class="jh-client-description"><?php esc_html_e( 'Connect Claude using the built-in Jobayer MCP connection and your WordPress account.', 'wordpress-ai-mcp-integration' ); ?></p>
				<label class="jh-client-field-label" for="jh-claude-oauth-url"><?php esc_html_e( 'Claude connection URL', 'wordpress-ai-mcp-integration' ); ?></label>
				<div class="jh-copy-field">
					<input id="jh-claude-oauth-url" type="text" value="<?php echo esc_attr( $claude_oauth ); ?>" readonly aria-label="<?php esc_attr_e( 'Claude MCP server URL', 'wordpress-ai-mcp-integration' ); ?>" />
					<button class="button jh-copy-button" type="button" data-jh-copy="jh-claude-oauth-url"><?php esc_html_e( 'Copy URL', 'wordpress-ai-mcp-integration' ); ?></button>
				</div>
				<ol class="jh-steps">
					<li><?php esc_html_e( 'Turn on MCP connection and secure WordPress sign-in above.', 'wordpress-ai-mcp-integration' ); ?></li>
					<li><?php esc_html_e( 'In Claude, add a remote custom connector and use the URL shown above.', 'wordpress-ai-mcp-integration' ); ?></li>
					<li><?php esc_html_e( 'Sign in to WordPress and approve Claude when prompted.', 'wordpress-ai-mcp-integration' ); ?></li>
				</ol>
				<p class="jh-client-note"><?php esc_html_e( 'ChatGPT and Claude use the same MCP endpoint. MCP Adapter is not required for this built-in connection.', 'wordpress-ai-mcp-integration' ); ?></p>
			</div>
		</div>
		<?php self::connected_assistants(); ?>
		<p class="jh-muted"><?php esc_html_e( 'These settings control the built-in ChatGPT and Claude OAuth connections. WordPress Abilities and a separately installed MCP Adapter may also expose approved actions through other authentication methods. Hide read-only actions and disable editing permissions under Abilities & permissions to restrict access across connection methods.', 'wordpress-ai-mcp-integration' ); ?></p>
		<p class="jh-muted"><?php esc_html_e( 'The connection indicator reflects your saved settings. It does not confirm that an external AI assistant is connected.', 'wordpress-ai-mcp-integration' ); ?></p>
		<?php
	}

	/**
	 * Warn about site configurations that prevent OAuth discovery.
	 *
	 * @return void
	 */
	private static function compatibility_notices() {
		if ( ! is_ssl() && 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			echo '<div class="jh-alert jh-alert-danger">' . esc_html__( 'Your site address uses HTTPS, but WordPress does not detect HTTPS for this request. If your site is behind a proxy, load balancer or CDN, configure WordPress to trust the forwarded HTTPS header (for example X-Forwarded-Proto).', 'wordpress-ai-mcp-integration' ) . '</div>';
		}
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			printf(
				'<div class="jh-alert jh-alert-danger">%s <a href="%s">%s</a></div>',
				esc_html__( 'The ChatGPT connection needs pretty permalinks. With plain permalinks, the sign-in and discovery addresses cannot be reached.', 'wordpress-ai-mcp-integration' ),
				esc_url( admin_url( 'options-permalink.php' ) ),
				esc_html__( 'Change permalink settings', 'wordpress-ai-mcp-integration' )
			);
		}
		$path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== trim( $path, '/' ) ) {
			echo '<div class="jh-alert">' . esc_html__( 'This website is installed in a subdirectory. Assistants that only look for OAuth discovery documents at the domain root may not connect. ChatGPT follows the discovery link this plugin sends, so test the connection after setup.', 'wordpress-ai-mcp-integration' ) . '</div>';
		}
	}

	/**
	 * List approved AI connections with revoke controls.
	 *
	 * @return void
	 */
	private static function connected_assistants() {
		$grants  = JH_MCP_Integration_OAuth::all_grants();
		$clients = JH_MCP_Integration_OAuth::clients();
		$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$action  = admin_url( 'admin-post.php' );
		?>
		<div class="jh-card">
			<div class="jh-card-title"><h3><?php esc_html_e( 'Connected assistants', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Each approval a WordPress user gave an AI assistant. Revoking one ends its access immediately. Changing a user\'s password or role also disconnects that user.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php if ( ! $grants ) : ?>
				<div class="jh-empty"><strong><?php esc_html_e( 'No assistants are connected', 'wordpress-ai-mcp-integration' ); ?></strong></div>
			<?php else : ?>
				<div class="jh-table-scroll"><table class="widefat jh-events"><thead><tr>
					<th><?php esc_html_e( 'WordPress user', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Assistant', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Connected', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Last used', 'wordpress-ai-mcp-integration' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wordpress-ai-mcp-integration' ); ?></span></th>
				</tr></thead><tbody>
				<?php foreach ( $grants as $grant ) : ?>
					<?php
					$user   = get_userdata( $grant['user_id'] );
					$client = isset( $clients[ $grant['client'] ] ) ? $clients[ $grant['client'] ] : null;
					?>
					<tr>
						<td><?php echo esc_html( $user ? $user->display_name . ' (' . $user->user_login . ')' : '#' . $grant['user_id'] ); ?></td>
						<td><?php echo esc_html( $client ? (string) ( $client['client_name'] ?? '' ) : __( 'Removed client', 'wordpress-ai-mcp-integration' ) ); ?></td>
						<td><?php echo esc_html( $grant['created_at'] ? wp_date( $format, $grant['created_at'] ) : '—' ); ?></td>
						<td><?php echo esc_html( $grant['last_used_at'] ? wp_date( $format, $grant['last_used_at'] ) : '—' ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( $action ); ?>">
								<input type="hidden" name="action" value="jh_mcp_oauth_revoke_grant" />
								<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $grant['user_id'] ); ?>" />
								<input type="hidden" name="grant_id" value="<?php echo esc_attr( $grant['grant_id'] ); ?>" />
								<?php wp_nonce_field( 'jh_mcp_oauth_revoke_grant' ); ?>
								<?php submit_button( __( 'Revoke', 'wordpress-ai-mcp-integration' ), 'secondary small', 'submit', false ); ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<p class="jh-muted">
				<?php
				printf(
					/* translators: 1: number of registered OAuth clients, 2: maximum. */
					esc_html__( 'Registered assistant clients: %1$d of %2$d. Unused registrations are removed automatically.', 'wordpress-ai-mcp-integration' ),
					(int) count( $clients ),
					(int) JH_MCP_Integration_OAuth::MAX_CLIENTS
				);
				?>
			</p>
			<form method="post" action="<?php echo esc_url( $action ); ?>" data-jh-revoke-all>
				<input type="hidden" name="action" value="jh_mcp_oauth_revoke_all" />
				<?php wp_nonce_field( 'jh_mcp_oauth_revoke_all' ); ?>
				<?php submit_button( __( 'Disconnect all assistants', 'wordpress-ai-mcp-integration' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Display bounded sanitized diagnostic history.
	 *
	 * @return void
	 */
	private static function diagnostics() {
		$enabled = '1' === (string) get_option( 'jh_mcp_oauth_debug_enabled', '0' );
		$events  = get_option( 'jh_mcp_oauth_debug_events', array() );
		$events  = is_array( $events ) ? array_reverse( array_slice( $events, -JH_MCP_Integration_OAuth::DEBUG_MAX_EVENTS ) ) : array();
		?>
		<div class="jh-section-header">
			<div><p class="jh-eyebrow"><?php esc_html_e( 'Troubleshooting', 'wordpress-ai-mcp-integration' ); ?></p><h2><?php esc_html_e( 'Connection activity', 'wordpress-ai-mcp-integration' ); ?></h2><p><?php esc_html_e( 'View recent connection events without exposing passwords, access tokens, or message content.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php self::status( $enabled ); ?>
		</div>
		<div class="jh-card">
			<div class="jh-card-title"><h3><?php esc_html_e( 'Recent events', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Up to 50 recent events are kept for 24 hours, with the newest shown first.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php if ( ! $enabled ) : ?>
				<div class="jh-empty"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><strong><?php esc_html_e( 'Connection logging is off', 'wordpress-ai-mcp-integration' ); ?></strong><p><?php esc_html_e( 'Enable connection troubleshooting under Connections to see recent connection events.', 'wordpress-ai-mcp-integration' ); ?></p><button type="button" class="button" data-jh-goto="connections"><?php esc_html_e( 'Open connection settings', 'wordpress-ai-mcp-integration' ); ?></button></div>
			<?php elseif ( empty( $events ) ) : ?>
				<div class="jh-empty"><strong><?php esc_html_e( 'No events yet', 'wordpress-ai-mcp-integration' ); ?></strong><p><?php esc_html_e( 'Connection events will appear here when an assistant connects to your website.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php else : ?>
				<div class="jh-table-scroll"><table class="widefat jh-events"><thead><tr>
					<th><?php esc_html_e( 'Time (UTC)', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Stage', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Result', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'MCP method', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Authorization', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Detail', 'wordpress-ai-mcp-integration' ); ?></th>
				</tr></thead><tbody>
					<?php foreach ( $events as $event ) : ?>
						<?php
						if ( ! is_array( $event ) || empty( $event['time'] ) || time() - absint( $event['time'] ) >= DAY_IN_SECONDS ) {
							continue;
						}
						?>
						<tr>
							<td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', absint( $event['time'] ) ) ); ?></td>
							<td><?php echo esc_html( sanitize_key( (string) ( $event['event'] ?? '' ) ) ); ?></td>
							<td><?php echo esc_html( sanitize_key( (string) ( $event['result'] ?? '' ) ) ); ?></td>
							<td><code><?php echo esc_html( (string) ( $event['method'] ?? '' ) ); ?></code></td>
							<td><?php echo esc_html( (string) ( $event['auth'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $event['detail'] ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<p class="jh-muted"><?php esc_html_e( 'Turn off connection troubleshooting when it is no longer needed. Saved events will be deleted.', 'wordpress-ai-mcp-integration' ); ?></p>
		</div>
		<?php
	}


	/**
	 * Render a transparent inventory of registered read-only operations.
	 *
	 * @return void
	 */
	private static function read_only_catalog() {
		$items = JH_MCP_Integration::read_catalog();
		?>
		<details class="jh-card jh-readonly-catalog">
			<summary>
				<span><strong><?php esc_html_e( 'Read-only access', 'wordpress-ai-mcp-integration' ); ?></strong><small><?php esc_html_e( 'Choose which read-only actions are available to connected AI assistants.', 'wordpress-ai-mcp-integration' ); ?></small></span>
				<span class="jh-readonly-number"><?php echo esc_html( sprintf( /* translators: %d: number of read-only actions. */ _n( '%d read-only action', '%d read-only actions', count( $items ), 'wordpress-ai-mcp-integration' ), count( $items ) ) ); ?></span>
			</summary>
			<form method="post" action="options.php" class="jh-read-exposure-form">
				<?php settings_fields( 'jh_mcp_read_abilities' ); ?>
				<input type="hidden" name="<?php echo esc_attr( JH_MCP_Integration_Admin::READ_DISABLED_OPTION ); ?>[]" value="" />
				<p class="jh-muted"><?php esc_html_e( 'Select an action to hide it from connected assistants. Read-only actions are available by default to users with the appropriate WordPress permissions. You can change these choices at any time.', 'wordpress-ai-mcp-integration' ); ?></p>
				<div class="jh-readonly-list">
					<?php foreach ( $items as $slug => $item ) : ?>
						<label class="jh-read-toggle">
							<span><strong><?php echo esc_html( $item['label'] ); ?></strong><code><?php echo esc_html( 'wordpress-ai-mcp-integration/' . $slug ); ?></code><small><?php echo esc_html( $item['description'] ); ?></small></span>
							<span class="jh-switch">
								<input type="checkbox" name="<?php echo esc_attr( JH_MCP_Integration_Admin::READ_DISABLED_OPTION ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( JH_MCP_Integration_Admin::is_read_disabled( $slug ) ); ?> />
								<span class="jh-switch-track" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: ability label. */ __( 'Hide %s from AI clients', 'wordpress-ai-mcp-integration' ), $item['label'] ) ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="jh-form-actions"><?php submit_button( __( 'Save read-only settings', 'wordpress-ai-mcp-integration' ), 'primary', 'submit', false ); ?></div>
			</form>
		</details>
		<?php
	}

	/**
	 * Show limited, privacy-preserving execution history.
	 *
	 * @return void
	 */
	private static function activity() {
		$events = array_reverse( JH_MCP_Integration_Audit::recent() );
		?>
		<div class="jh-section-header">
			<div><p class="jh-eyebrow"><?php esc_html_e( 'Activity records', 'wordpress-ai-mcp-integration' ); ?></p><h2><?php esc_html_e( 'Activity history', 'wordpress-ai-mcp-integration' ); ?></h2><p><?php esc_html_e( 'Review up to 100 recent actions from the past seven days, including who performed them and whether they succeeded.', 'wordpress-ai-mcp-integration' ); ?></p></div>
		</div>
		<div class="jh-card">
			<div class="jh-card-title"><h3><?php esc_html_e( 'Recent actions', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Activity history records action details only. Prompts, passwords, access tokens, and response content are not saved.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php if ( ! $events ) : ?>
				<div class="jh-empty"><strong><?php esc_html_e( 'No activity yet', 'wordpress-ai-mcp-integration' ); ?></strong><p><?php esc_html_e( 'Actions performed through connected assistants will appear here when they occur.', 'wordpress-ai-mcp-integration' ); ?></p></div>
			<?php else : ?>
				<div class="jh-table-scroll">
					<table class="widefat jh-events"><thead><tr><th><?php esc_html_e( 'Time (UTC)', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'WordPress user', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Ability', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Type', 'wordpress-ai-mcp-integration' ); ?></th><th><?php esc_html_e( 'Outcome', 'wordpress-ai-mcp-integration' ); ?></th></tr></thead><tbody>
						<?php foreach ( $events as $event ) : ?>
							<tr>
								<td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', $event['time'] ) ); ?></td>
								<td><?php echo esc_html( '#' . $event['user_id'] ); ?></td>
								<td><code><?php echo esc_html( $event['ability'] ); ?></code></td>
								<td><?php echo esc_html( 'write' === $event['kind'] ? __( 'Edit', 'wordpress-ai-mcp-integration' ) : __( 'Read', 'wordpress-ai-mcp-integration' ) ); ?></td>
								<td><?php echo esc_html( 'error' === $event['outcome'] ? __( 'Failed', 'wordpress-ai-mcp-integration' ) : __( 'Completed', 'wordpress-ai-mcp-integration' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody></table>
				</div>
			<?php endif; ?>
			<div class="jh-activity-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="jh_mcp_export_activity" />
					<?php wp_nonce_field( 'jh_mcp_export_activity' ); ?>
					<?php submit_button( __( 'Export CSV', 'wordpress-ai-mcp-integration' ), 'secondary', 'submit', false ); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-jh-clear-activity>
					<input type="hidden" name="action" value="jh_mcp_clear_activity" />
					<?php wp_nonce_field( 'jh_mcp_clear_activity' ); ?>
					<?php submit_button( __( 'Clear history', 'wordpress-ai-mcp-integration' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the dashboard.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$writes  = JH_MCP_Integration_Admin::writable_abilities();
		$enabled = array_filter( array_keys( $writes ), array( 'JH_MCP_Integration_Admin', 'is_enabled' ) );
		$total   = 0;
		if ( function_exists( 'wp_get_abilities' ) ) {
			foreach ( (array) wp_get_abilities() as $ability ) {
				if ( is_object( $ability ) && method_exists( $ability, 'get_name' ) && 0 === strpos( $ability->get_name(), 'wordpress-ai-mcp-integration/' ) ) {
					++$total;
				}
			}
		}
		$server_on = JH_MCP_Integration_Server::enabled();
		$oauth_on  = JH_MCP_Integration_OAuth::enabled();
		$groups    = array(
			__( 'Content & posts', 'wordpress-ai-mcp-integration' )    => array( 'create-draft', 'update-content', 'publish-content', 'unpublish-content', 'schedule-content', 'restore-revision', 'create-custom-draft', 'update-custom-content' ),
			__( 'Elementor', 'wordpress-ai-mcp-integration' )          => array( 'elementor-update-text', 'elementor-undo', 'elementor-create-document', 'elementor-update-settings', 'elementor-add-element', 'elementor-delete-element', 'elementor-move-element', 'elementor-regenerate-css' ),
			__( 'WooCommerce', 'wordpress-ai-mcp-integration' )        => array( 'wc-update-stock', 'wc-update-prices' ),
			__( 'Taxonomies & menus', 'wordpress-ai-mcp-integration' ) => array( 'create-taxonomy-term', 'assign-post-terms', 'create-menu', 'add-menu-item' ),
			__( 'SEO & media', 'wordpress-ai-mcp-integration' )        => array( 'rank-math-update', 'yoast-seo-update', 'upload-image', 'set-featured-image', 'update-media-alt' ),
		);

		$grouped = array();
		foreach ( $groups as $slugs ) {
			$grouped = array_merge( $grouped, $slugs );
		}
		$other = array_diff( array_keys( $writes ), $grouped );
		if ( $other ) {
			$groups[ __( 'Additional permissions', 'wordpress-ai-mcp-integration' ) ] = $other;
		}
		?>
		<div class="wrap jh-mcp-admin" id="jh-mcp-admin">
			<div class="jh-hero">
				<div class="jh-hero-brand"><div class="jh-brand-mark" aria-hidden="true">JH</div><span><?php esc_html_e( 'by Jobayer Hossan', 'wordpress-ai-mcp-integration' ); ?></span></div>
				<div class="jh-hero-row">
					<div><h1><?php esc_html_e( 'MCP Abilities', 'wordpress-ai-mcp-integration' ); ?></h1><p><?php esc_html_e( 'Manage AI connections, permissions, and activity for your WordPress website.', 'wordpress-ai-mcp-integration' ); ?></p></div>
					<div class="jh-hero-version"><span><?php echo esc_html( 'v' . JH_MCP_INTEGRATION_VERSION ); ?></span></div>
				</div>
			</div>
			<div class="jh-layout">
				<nav class="jh-sidebar" role="tablist" aria-label="<?php esc_attr_e( 'MCP settings sections', 'wordpress-ai-mcp-integration' ); ?>" aria-orientation="vertical">
					<p class="jh-sidebar-label"><?php esc_html_e( 'WORKSPACE', 'wordpress-ai-mcp-integration' ); ?></p>
					<button type="button" role="tab" class="jh-tab is-active" id="jh-tab-overview" data-jh-tab="overview" aria-controls="jh-panel-overview" aria-selected="true"><span class="dashicons dashicons-dashboard" aria-hidden="true"></span><?php esc_html_e( 'Overview', 'wordpress-ai-mcp-integration' ); ?></button>
					<button type="button" role="tab" class="jh-tab" id="jh-tab-connections" data-jh-tab="connections" aria-controls="jh-panel-connections" aria-selected="false"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php esc_html_e( 'Connections', 'wordpress-ai-mcp-integration' ); ?></button>
					<button type="button" role="tab" class="jh-tab" id="jh-tab-abilities" data-jh-tab="abilities" aria-controls="jh-panel-abilities" aria-selected="false"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e( 'Abilities & permissions', 'wordpress-ai-mcp-integration' ); ?></button>
					<button type="button" role="tab" class="jh-tab" id="jh-tab-activity" data-jh-tab="activity" aria-controls="jh-panel-activity" aria-selected="false"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><?php esc_html_e( 'Activity history', 'wordpress-ai-mcp-integration' ); ?></button>
					<button type="button" role="tab" class="jh-tab" id="jh-tab-diagnostics" data-jh-tab="diagnostics" aria-controls="jh-panel-diagnostics" aria-selected="false"><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e( 'Diagnostics', 'wordpress-ai-mcp-integration' ); ?></button>
					<div class="jh-sidebar-footer"><span class="dashicons dashicons-lock" aria-hidden="true"></span><span><?php esc_html_e( 'Website changes are disabled by default. WordPress user permissions always apply.', 'wordpress-ai-mcp-integration' ); ?></span></div>
				</nav>
				<main class="jh-workspace">
					<section class="jh-tab-panel" id="jh-panel-overview" role="tabpanel" aria-labelledby="jh-tab-overview">
						<div class="jh-section-header"><div><p class="jh-eyebrow"><?php esc_html_e( 'Overview', 'wordpress-ai-mcp-integration' ); ?></p><h2><?php esc_html_e( 'Your website at a glance', 'wordpress-ai-mcp-integration' ); ?></h2><p><?php esc_html_e( 'See your available actions, manage access, and review connection activity in one place.', 'wordpress-ai-mcp-integration' ); ?></p></div></div>
						<div class="jh-stats">
							<div class="jh-stat"><span class="jh-stat-icon dashicons dashicons-admin-network" aria-hidden="true"></span><strong><?php echo esc_html( (string) $total ); ?></strong><span><?php esc_html_e( 'Available actions', 'wordpress-ai-mcp-integration' ); ?></span></div>
							<div class="jh-stat"><span class="jh-stat-icon dashicons dashicons-lock" aria-hidden="true"></span><strong><?php echo esc_html( (string) count( $enabled ) ); ?> <small>/ <?php echo esc_html( (string) count( $writes ) ); ?></small></strong><span><?php esc_html_e( 'Enabled editing actions', 'wordpress-ai-mcp-integration' ); ?></span></div>
							<div class="jh-stat"><span class="jh-stat-icon dashicons dashicons-admin-links" aria-hidden="true"></span><strong><?php echo esc_html( $server_on && $oauth_on ? __( 'Configured', 'wordpress-ai-mcp-integration' ) : __( 'Not configured', 'wordpress-ai-mcp-integration' ) ); ?></strong><span><?php esc_html_e( 'Connection settings', 'wordpress-ai-mcp-integration' ); ?></span></div>
						</div>
						<div class="jh-overview-grid">
							<div class="jh-card">
								<div class="jh-card-title"><h3><?php esc_html_e( 'Connection status', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'This section shows which connection settings are enabled on your website.', 'wordpress-ai-mcp-integration' ); ?></p></div>
								<div class="jh-overview-row"><span><?php esc_html_e( 'MCP endpoint', 'wordpress-ai-mcp-integration' ); ?></span><?php self::status( $server_on ); ?></div>
								<div class="jh-overview-row"><span><?php esc_html_e( 'OAuth authorization', 'wordpress-ai-mcp-integration' ); ?></span><?php self::status( $oauth_on ); ?></div>
								<div class="jh-overview-row"><span><?php esc_html_e( 'HTTPS website', 'wordpress-ai-mcp-integration' ); ?></span><?php self::status( is_ssl() ); ?></div>
								<button type="button" class="button jh-outline-button" data-jh-goto="connections"><?php esc_html_e( 'Manage connections', 'wordpress-ai-mcp-integration' ); ?></button>
							</div>
							<div class="jh-card jh-card-accent">
								<div class="jh-card-title"><h3><?php esc_html_e( 'Manage access', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Read-only actions follow WordPress user permissions. Website changes must be enabled separately by an administrator.', 'wordpress-ai-mcp-integration' ); ?></p></div>
								<p class="jh-spotlight-number"><?php echo esc_html( (string) count( $writes ) ); ?></p>
								<p class="jh-muted"><?php esc_html_e( 'Available editing permissions', 'wordpress-ai-mcp-integration' ); ?></p>
								<button type="button" class="button button-primary" data-jh-goto="abilities"><?php esc_html_e( 'Manage abilities', 'wordpress-ai-mcp-integration' ); ?></button>
							</div>
						</div>
						<?php if ( current_user_can( 'update_plugins' ) ) : ?>
							<div class="jh-card">
								<div class="jh-card-title"><h3><?php esc_html_e( 'Plugin updates', 'wordpress-ai-mcp-integration' ); ?></h3><p><?php esc_html_e( 'Check GitHub for a new stable release without waiting for the automatic WordPress update check.', 'wordpress-ai-mcp-integration' ); ?></p></div>
								<div class="jh-overview-row"><span><?php esc_html_e( 'Installed version', 'wordpress-ai-mcp-integration' ); ?></span><strong><?php echo esc_html( JH_MCP_INTEGRATION_VERSION ); ?></strong></div>
								<a class="button button-secondary" href="<?php echo esc_url( JH_MCP_Integration_Updates::check_url( 'settings' ) ); ?>"><?php esc_html_e( 'Check for updates', 'wordpress-ai-mcp-integration' ); ?></a>
								<a class="button button-secondary" href="<?php echo esc_url( is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'View installed plugins', 'wordpress-ai-mcp-integration' ); ?></a>
							</div>
						<?php endif; ?>
						<div class="jh-alert"><span class="dashicons dashicons-info" aria-hidden="true"></span><p><?php esc_html_e( 'For security, enable only the actions you need. Connected assistants can make changes to your website when you grant editing access.', 'wordpress-ai-mcp-integration' ); ?></p></div>
					</section>
					<section class="jh-tab-panel" id="jh-panel-connections" role="tabpanel" aria-labelledby="jh-tab-connections"><?php self::connections(); ?></section>
					<section class="jh-tab-panel" id="jh-panel-abilities" role="tabpanel" aria-labelledby="jh-tab-abilities">
						<div class="jh-section-header"><div><p class="jh-eyebrow"><?php esc_html_e( 'Access controls', 'wordpress-ai-mcp-integration' ); ?></p><h2><?php esc_html_e( 'Abilities & permissions', 'wordpress-ai-mcp-integration' ); ?></h2><p><?php esc_html_e( 'Choose which website changes connected AI assistants are allowed to make.', 'wordpress-ai-mcp-integration' ); ?></p></div></div>
						<div class="jh-alert"><span class="dashicons dashicons-shield" aria-hidden="true"></span><p><?php esc_html_e( 'Enabling an action allows authorized WordPress users to perform it through connected assistants. No changes are made simply by enabling an action.', 'wordpress-ai-mcp-integration' ); ?></p></div>
						<?php self::read_only_catalog(); ?>
						<div class="jh-card">
							<form method="post" action="options.php" id="jh-permissions-form">
								<?php settings_fields( 'jh_mcp_abilities' ); ?>
								<input type="hidden" name="<?php echo esc_attr( JH_MCP_Integration_Admin::OPTION ); ?>" value="" />
								<div class="jh-permissions-toolbar">
									<div class="jh-search-wrap"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" data-jh-search placeholder="<?php esc_attr_e( 'Search abilities…', 'wordpress-ai-mcp-integration' ); ?>" aria-label="<?php esc_attr_e( 'Search write abilities', 'wordpress-ai-mcp-integration' ); ?>" /></div>
									<span class="jh-count"><strong data-jh-enabled-count><?php echo esc_html( (string) count( $enabled ) ); ?></strong> / <?php echo esc_html( (string) count( $writes ) ); ?> <?php esc_html_e( 'enabled', 'wordpress-ai-mcp-integration' ); ?></span>
								</div>
								<?php foreach ( $groups as $title => $slugs ) : ?>
									<?php self::ability_group( $title, $slugs, $writes ); ?>
								<?php endforeach; ?>
								<p class="jh-search-empty" data-jh-no-results hidden><?php esc_html_e( 'No matching permissions found.', 'wordpress-ai-mcp-integration' ); ?></p>
								<div class="jh-sticky-actions"><p><?php esc_html_e( 'Changes take effect after you save these permissions.', 'wordpress-ai-mcp-integration' ); ?></p><?php submit_button( __( 'Save permissions', 'wordpress-ai-mcp-integration' ), 'primary', 'submit', false ); ?></div>
							</form>
						</div>
					</section>
					<section class="jh-tab-panel" id="jh-panel-activity" role="tabpanel" aria-labelledby="jh-tab-activity"><?php self::activity(); ?></section>
					<section class="jh-tab-panel" id="jh-panel-diagnostics" role="tabpanel" aria-labelledby="jh-tab-diagnostics"><?php self::diagnostics(); ?></section>
				</main>
			</div>
		</div>
		<?php
	}
}
